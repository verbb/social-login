<?php
namespace verbb\sociallogin\providers;

use verbb\sociallogin\base\OAuthProvider;

use Craft;
use craft\helpers\App;

use verbb\auth\models\UserProfile;
use verbb\auth\providers\MicrosoftEntra as MicrosoftEntraProvider;

class MicrosoftEntra extends OAuthProvider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('social-login', 'Microsoft Entra');
    }

    public static function supportsLogin(): bool
    {
        return true;
    }

    public static function getOAuthProviderClass(): string
    {
        return MicrosoftEntraProvider::class;
    }


    // Properties
    // =========================================================================

    public static string $handle = 'microsoftEntra';
    public ?string $tenant = 'common';


    // Public Methods
    // =========================================================================

    public function getTenant(): ?string
    {
        return App::parseEnv($this->tenant);
    }

    public function canMatchEmail(UserProfile $userProfile): bool
    {
        if (!parent::canMatchEmail($userProfile)) {
            return false;
        }

        // A specific tenant is the site's own directory, so its administrators' email values are trusted as before.
        if ($this->_hasSpecificTenant()) {
            return true;
        }

        // On a shared tenant, any organisation's administrators can set `mail` to any address. A sign-in name (UPN)
        // must use a domain the user's own tenant has verified, and a domain can only be verified in one tenant.
        // So only trust the email when it's on the same domain as the sign-in name of a member, not a guest.
        $email = $userProfile->email;
        $upn = $userProfile->upn;

        if (!is_string($email) || !is_string($upn) || stripos($upn, '#EXT#') !== false) {
            return false;
        }

        $emailDomain = $this->_getDomain($email);

        return $emailDomain !== null && $emailDomain === $this->_getDomain($upn);
    }

    public function getOAuthProviderConfig(): array
    {
        $config = parent::getOAuthProviderConfig();
        $config['tenant'] = $this->getTenant();

        return $config;
    }

    public function getAuthorizationUrlOptions(): array
    {
        $options = parent::getAuthorizationUrlOptions();

        $options['scope'] = [
            'User.Read',
        ];

        return $options;
    }

    public function getUserProfileFields(): array
    {
        return [
            'fullName',
            'firstName',
            'lastName',
            'upn',
            'jobTitle',
            'mobilePhone',
            'businessPhone',
        ];
    }


    // Private Methods
    // =========================================================================

    private function _getDomain(string $address): ?string
    {
        $parts = explode('@', $address);

        // Anything other than a single `@` with text on both sides isn't treated as an address.
        if (count($parts) !== 2 || $parts[0] === '' || trim($parts[1]) === '') {
            return null;
        }

        return strtolower(trim($parts[1]));
    }

    private function _hasSpecificTenant(): bool
    {
        $tenant = strtolower(trim((string)$this->getTenant()));

        // These authorities accept accounts from any organisation or personal accounts, including the consumer
        // directory's own tenant ID.
        return !in_array($tenant, ['', 'common', 'organizations', 'consumers', '9188040d-6c67-4c5b-b112-36a304b66dad'], true);
    }

}
