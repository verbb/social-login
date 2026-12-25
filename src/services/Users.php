<?php
namespace verbb\sociallogin\services;

use verbb\sociallogin\SocialLogin;
use verbb\sociallogin\base\Provider;
use verbb\sociallogin\events\UserEvent;
use verbb\sociallogin\helpers\AssetHelper;
use verbb\sociallogin\models\Connection;
use verbb\sociallogin\models\UserField;

use Craft;
use craft\base\Component;
use craft\db\Query;
use craft\db\Table;
use craft\elements\User;
use craft\enums\CmsEdition;
use craft\helpers\ArrayHelper;
use craft\helpers\Db;
use craft\helpers\Json;

use RuntimeException;
use Throwable;

use verbb\auth\helpers\Session;
use verbb\auth\models\Token;
use verbb\auth\models\UserProfile;

class Users extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_LOGIN = 'beforeLogin';
    public const EVENT_AFTER_LOGIN = 'afterLogin';
    public const EVENT_BEFORE_REGISTER = 'beforeRegister';
    public const EVENT_AFTER_REGISTER = 'afterRegister';


    // Public Methods
    // =========================================================================

    public function loginOrRegisterUser(Provider $provider, Token $token, ?int $initiatingUserId = null, bool $isConnect = false): bool
    {
        if (!$isConnect && !$provider::supportsLogin()) {
            SocialLogin::error('Provider “{provider}” cannot be used to log in.', ['provider' => $provider->handle]);

            return false;
        }

        $userProfile = $provider->getUserProfile($token);
        $identifier = $this->_profileIdentifier($userProfile->id);

        if ($identifier === null) {
            SocialLogin::error('Provider “{provider}” did not return a stable account identifier.', ['provider' => $provider->handle]);

            return false;
        }

        $currentUser = Craft::$app->getUser()->getIdentity();

        if ($currentUser && $initiatingUserId && $currentUser->id !== $initiatingUserId) {
            SocialLogin::error('OAuth login was started by a different Craft user.');

            return false;
        }

        $isNewUser = false;
        $connections = SocialLogin::$plugin->getConnections()->getAllConnectionsByProviderIdentifier($provider->handle, $identifier);

        // Pending ownership reviews survive participant removal and must precede all account changes.
        if (array_filter($connections, fn(Connection $connection) => $connection->identityKey === null)
            || count(array_unique(array_map(fn(Connection $connection) => $connection->userId, $connections))) > 1) {
            Session::setError('social-login', Craft::t('social-login', 'This provider account requires an ownership review. Contact a site administrator to review its connections.'));

            return false;
        }

        $trashedConnections = [];

        // Soft-deleted users retain their connections, but must not reserve an otherwise undisputed identity.
        // Only release them once a new owner is ready, as a failed attempt must not strip a user who may be restored.
        if ($connections && User::find()->id($connections[0]->userId)->status(null)->trashed(true)->exists()) {
            $trashedConnections = $connections;
            $connections = [];
        }

        if ($isConnect) {
            if (!$currentUser || !$initiatingUserId || $currentUser->id !== $initiatingUserId) {
                SocialLogin::error('A provider connection must be completed by the Craft user who started it.');

                return false;
            }

            if ($connections && $connections[0]->userId !== $currentUser->id) {
                Session::setError('social-login', Craft::t('social-login', 'This provider account is already connected to another Craft user.'));

                return false;
            }

            $user = $currentUser;
        } else {
            if ($connections) {
                $user = $connections[0]->getUser();
            } else {
                if ($currentUser || $initiatingUserId) {
                    SocialLogin::error('Use the connect action to link a provider to a signed-in Craft user.');

                    return false;
                }

                $result = $this->_getOrCreateUser($provider, $userProfile, $identifier);

                if (!$result) {
                    return false;
                }

                [$user, $isNewUser] = $result;
            }
        }

        if (!$user) {
            SocialLogin::error('Unable to find the Craft user for this provider connection.');

            return false;
        }

        if (!$isNewUser && !$this->_canLogin($user)) {
            // This person authenticated as the account's owner, so can be told how to proceed. Other restrictions stay generic.
            if (in_array($user->getStatus(), [User::STATUS_PENDING, User::STATUS_INACTIVE], true)) {
                Session::setError('social-login', Craft::t('social-login', 'Your account must be activated before you can sign in.'));
            }

            $this->_logBlockedUser($user);

            return false;
        }

        $settings = SocialLogin::$plugin->getSettings();

        if (!$isNewUser && $settings->populateProfile && $settings->syncProfile) {
            $this->_syncUserProfile($provider, $user, $userProfile);

            if (!Craft::$app->getElements()->saveElement($user)) {
                SocialLogin::error('Unable to synchronize the Craft user profile.');

                return false;
            }
        }

        if (!$isConnect && ($loginName = Session::get('loginName'))) {
            $resumingUser = Craft::$app->getUsers()->getUserByUsernameOrEmail($loginName);

            if (!$resumingUser || $resumingUser->id !== $user->id) {
                SocialLogin::error('Tried to resume session for “{expected}”, but authenticated as “{actual}”.', [
                    'expected' => $resumingUser?->email ?? $loginName,
                    'actual' => $user->email,
                ]);

                return false;
            }
        }

        foreach ($trashedConnections as $trashedConnection) {
            if (!SocialLogin::$plugin->getConnections()->deleteConnection($trashedConnection)) {
                return false;
            }
        }

        $connection = new Connection([
            'userId' => $user->id,
            'providerHandle' => $provider->handle,
            'identifier' => $identifier,
            'unverifiedRegistration' => $isNewUser && $userProfile->getEmailVerified() !== true,
        ]);

        if (!SocialLogin::$plugin->getConnections()->upsertConnection($connection, $token)) {
            SocialLogin::error('Unable to save login connection.');

            return false;
        }

        if ($isConnect) {
            return true;
        }

        if (!$this->_canLogin($user)) {
            Session::setError('social-login', Craft::t('social-login', 'Your account must be activated before you can sign in.'));
            $this->_logBlockedUser($user);

            return false;
        }

        $event = new UserEvent([
            'user' => $user,
            'userProfile' => $userProfile,
            'provider' => $provider,
        ]);

        $this->trigger(self::EVENT_BEFORE_LOGIN, $event);

        if (!$event->isValid) {
            SocialLogin::error('User login cancelled by event.');

            return false;
        }

        $user = $event->user;
        $generalConfig = Craft::$app->getConfig()->getGeneral();
        $rememberMe = (bool)Session::get('rememberMe');
        $duration = $rememberMe && $generalConfig->rememberedUserSessionDuration !== 0
            ? $generalConfig->rememberedUserSessionDuration
            : $generalConfig->userSessionDuration;

        if (!Craft::$app->getUser()->login($user, $duration)) {
            Session::setError('social-login', Craft::t('social-login', 'Unable to login.'));

            return false;
        }

        $this->trigger(self::EVENT_AFTER_LOGIN, new UserEvent([
            'user' => $user,
            'userProfile' => $userProfile,
            'provider' => $provider,
        ]));

        return true;
    }


    // Private Methods
    // =========================================================================

    private function _getOrCreateUser(Provider $provider, UserProfile $userProfile, string $identifier): ?array
    {
        $user = $this->_matchExistingUser($provider, $userProfile);

        // Whoever registered this user never proved they own its email, so a later match by that email could be the
        // address's real owner. Signing them in would share the account with the registration's provider account.
        if ($user && $provider->matchUserSource === 'email' && $this->_hasUnverifiedRegistration($user)) {
            SocialLogin::$plugin->getConnections()->requireUnverifiedRegistrationReview($user->id, $provider->handle, $identifier);
            Session::setError('social-login', Craft::t('social-login', 'This provider account requires an ownership review. Contact a site administrator to review its connections.'));

            return null;
        }

        if ($user) {
            return [$user, false];
        }

        $settings = SocialLogin::$plugin->getSettings();

        if (!$settings->enableRegistration) {
            SocialLogin::error('User registration is disabled and no existing provider connection was found.');

            return null;
        }

        Craft::$app->requireEdition(CmsEdition::Pro);

        $user = $this->_createUser($provider, $userProfile);
        $event = new UserEvent([
            'user' => $user,
            'userProfile' => $userProfile,
            'provider' => $provider,
        ]);

        $this->trigger(self::EVENT_BEFORE_REGISTER, $event);

        if (!$event->isValid) {
            SocialLogin::error('User registration cancelled by event.');

            return null;
        }

        $user = $event->user;

        if (!$user->email) {
            SocialLogin::error('Provider “{provider}” does not support emails, unable to create user.', ['provider' => $provider->handle]);

            return null;
        }

        // A refused email match does not mean the account is new. Check all statuses, but never
        // treat the existence of an email address as permission to sign into that account.
        if (!$user->id && User::find()->status(null)->email(Db::escapeParam($user->email))->exists()) {
            Session::setError('social-login', Craft::t('social-login', 'Unable to sign in with this provider. Sign in using another method, then connect this provider from your account.'));

            return null;
        }

        // Inactive users skip Craft's uniqueness rules in the default scenario. Validate the
        // registration identity, then preserve the caller's scenario for profile-field validation.
        $scenario = $user->getScenario();
        $user->setScenario(User::SCENARIO_REGISTRATION);

        try {
            $validRegistration = $user->validate(['username', 'email']);
        } finally {
            $user->setScenario($scenario);
        }

        if (!$validRegistration || !Craft::$app->getElements()->saveElement($user)) {
            $error = Craft::t('social-login', 'Unable to register user: {json}.', ['json' => Json::encode($user->getErrors())]);
            Session::setError('social-login', $error);
            SocialLogin::error($error);

            return null;
        }

        // A photo set by a `beforeRegister` listener takes precedence over the mapped one
        if ($settings->populateProfile && !$user->photoId) {
            $this->_syncUserProfile($provider, $user, $userProfile, true);
        }

        // Forced activation is the site's policy for new accounts when a provider doesn't report email verification,
        // but it must not override a provider stating that the email is unverified.
        if ($settings->forceActivate && $userProfile->getEmailVerified() !== false) {
            Craft::$app->getUsers()->activateUser($user);
        }

        $userGroupIds = [];

        foreach ($settings->userGroups as $userGroupUid) {
            if ($userGroup = Craft::$app->getUserGroups()->getGroupByUid($userGroupUid)) {
                $userGroupIds[] = $userGroup->id;
            }
        }

        Craft::$app->getUsers()->assignUserToGroups($user->id, $userGroupIds);

        if ($settings->sendActivationEmail && !$this->_canLogin($user)) {
            Craft::$app->getUsers()->sendActivationEmail($user);
        }

        $this->trigger(self::EVENT_AFTER_REGISTER, new UserEvent([
            'user' => $user,
            'userProfile' => $userProfile,
            'provider' => $provider,
        ]));

        return [$user, true];
    }

    private function _createUser(Provider $provider, UserProfile $userProfile): User
    {
        $settings = SocialLogin::$plugin->getSettings();
        $email = $this->_profileString($userProfile->email);
        $user = new User([
            'username' => $email,
            'email' => $email,
        ]);

        if ($settings->populateProfile) {
            $this->_syncUserProfile($provider, $user, $userProfile);
        }

        if (Session::get('isCpRequest') && $provider->canRegisterAdmin($userProfile)) {
            $user->admin = true;
        }

        return $user;
    }

    private function _syncUserProfile(Provider $provider, User $user, UserProfile $userProfile, bool $photoOnly = false): User
    {
        $userFields = $provider->getCraftUserFields();
        $syncedAttributes = [];

        foreach (array_filter($provider->fieldMapping) as $attribute => $profile) {
            // Craft saves the user along with their photo, so a new user's photo has to wait until they've been registered
            if ($attribute === 'photo' ? !$user->id : $photoOnly) {
                continue;
            }

            $value = null;

            try {
                if ($attribute === 'email' && $userProfile->getEmailVerified() !== true) {
                    continue;
                }

                $value = $userProfile->$profile;
                $userField = ArrayHelper::firstWhere($userFields, 'handle', $attribute) ?? UserField::TYPE_STRING;
                $value = $this->_getFieldMappingValue($user, $userField, $value);

                if (!$value) {
                    continue;
                }

                $isField = str_starts_with($attribute, 'field:');
                $attribute = str_replace('field:', '', $attribute);

                if ($isField) {
                    $user->setFieldValue($attribute, $value);
                } else {
                    $user->$attribute = $value;
                    $syncedAttributes[] = $attribute;
                }
            } catch (Throwable $e) {
                SocialLogin::error('Error mapping field “{field}:{profile}” for “{provider}”: {exception} {file}:{line}', [
                    'field' => $attribute,
                    'profile' => $profile,
                    'provider' => $provider->handle,
                    'exception' => $e::class,
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
            }
        }

        // Craft only works out the names that aren't set, so clear any the provider didn't give us
        $syncedFullName = in_array('fullName', $syncedAttributes, true);
        $syncedNames = array_intersect(['firstName', 'lastName'], $syncedAttributes);

        if ($syncedNames && !$syncedFullName) {
            $user->fullName = null;
        } elseif ($syncedFullName && !$syncedNames) {
            $user->firstName = $user->lastName = null;
        }

        return $user;
    }

    private function _matchExistingUser(Provider $provider, UserProfile $userProfile): ?User
    {
        $source = $provider->matchUserSource;

        if ($source === 'email' && !$provider->canMatchEmail($userProfile)) {
            SocialLogin::info('Skipping initial email match for “{provider}” because the email matching policy was not satisfied.', ['provider' => $provider->handle]);

            return null;
        }

        if (!in_array($source, ['email', 'id'], true)) {
            throw new RuntimeException("Provider {$provider->handle} cannot automatically match Craft users by $source.");
        }

        $value = $source === 'id'
            ? $this->_profileIdentifier($userProfile->id)
            : $this->_profileString($userProfile->email);

        if ($value === null) {
            return null;
        }

        $destination = $provider->matchUserDestination;
        $allowedDestinations = array_map(fn(UserField $field) => $field->handle, $provider->getCraftUserFields());

        if (!in_array($destination, $allowedDestinations, true)) {
            throw new RuntimeException("Provider {$provider->handle} has an invalid Craft user match destination.");
        }

        $destinationHandle = str_replace('field:', '', $destination);
        $query = User::find()
            ->status(null)
            ->$destinationHandle(Db::escapeParam($value));

        if ($source === 'id') {
            $users = array_values(array_filter($query->all(), function(User $user) use ($destination, $destinationHandle, $value) {
                $candidate = str_starts_with($destination, 'field:')
                    ? $user->getFieldValue($destinationHandle)
                    : $user->$destinationHandle;

                $isScalarIdentifier = is_string($candidate) || is_int($candidate) || (is_float($candidate) && is_finite($candidate));

                return $isScalarIdentifier && (string)$candidate === $value;
            }));
        } else {
            $users = $query->limit(2)->all();
        }

        if (count($users) > 1) {
            throw new RuntimeException("Provider {$provider->handle} matched more than one Craft user.");
        }

        $user = $users[0] ?? null;

        // Database collations can equate different email spellings.
        if ($user && $source === 'email' && $destination === 'email'
            && strcasecmp($user->email, $value) !== 0) {
            return null;
        }

        if ($user && $source === 'email' && !$provider->canMatchEmail($userProfile, $user)) {
            return null;
        }

        return $user;
    }

    private function _hasUnverifiedRegistration(User $user): bool
    {
        foreach (SocialLogin::$plugin->getConnections()->getAllConnectionsForUser($user->id) as $connection) {
            if ($connection->unverifiedRegistration) {
                return true;
            }
        }

        return false;
    }

    private function _canLogin(User $user): bool
    {
        return $user->getStatus() === User::STATUS_ACTIVE && !$user->locked && !$this->_isPasswordResetRequired($user);
    }

    private function _isPasswordResetRequired(User $user): bool
    {
        // Craft's user queries don't select this column, so the property is always false on a loaded user.
        return (new Query())
            ->from(Table::USERS)
            ->where(['id' => $user->id, 'passwordResetRequired' => true])
            ->exists();
    }

    private function _logBlockedUser(User $user): void
    {
        SocialLogin::error('User “{email}” is not allowed to login. status: {status}, isLocked: {locked}, passwordResetRequired: {passwordResetRequired}', [
            'email' => $user->email,
            'status' => $user->getStatus(),
            'locked' => $user->locked,
            'passwordResetRequired' => $this->_isPasswordResetRequired($user),
        ]);
    }

    private function _profileString(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $value = trim((string)$value);

        return $value !== '' ? $value : null;
    }

    private function _profileIdentifier(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $value = (string)$value;

        return trim($value) !== '' ? $value : null;
    }

    private function _getFieldMappingValue(User $user, UserField $userField, mixed $providerValue): ?string
    {
        if ($userField->getType() === UserField::TYPE_FILE_UPLOAD) {
            if ($photoUrl = AssetHelper::fetchRemoteImage($user, $providerValue, 'user-photo')) {
                Craft::$app->getUsers()->saveUserPhoto($photoUrl, $user, basename($photoUrl));
            }

            return null;
        }

        if (is_array($providerValue)) {
            return Json::encode($providerValue);
        }

        return (string)$providerValue;
    }
}
