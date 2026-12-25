<?php
// Real Craft users and assets with synthetic provider profiles; requires an isolated issue-52 database.
$appPath = getenv('VERBB_SOCIAL_LOGIN_TEST_APP');
if (!$appPath || !is_file($appPath . '/bootstrap.php')) {
    throw new RuntimeException('Set VERBB_SOCIAL_LOGIN_TEST_APP to the disposable Craft application.');
}
define('YII_ENABLE_ERROR_HANDLER', false);
require $appPath . '/bootstrap.php';
$_SERVER['SCRIPT_FILENAME'] = $appPath . '/web/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SERVER_NAME'] = 'issue52.example.test';
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/web.php';

use craft\elements\Asset;
use craft\elements\User;
use craft\fs\Local;
use craft\helpers\FileHelper;
use craft\models\Volume;
use craft\services\Config;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use verbb\auth\clients\microsoftentra\provider\MicrosoftEntraResourceOwner;
use verbb\auth\models\Token;
use verbb\auth\models\UserProfile;
use verbb\sociallogin\events\UserEvent;
use verbb\sociallogin\helpers\RemoteImageUrl;
use verbb\sociallogin\providers\MicrosoftEntra;
use verbb\sociallogin\services\Users;
use verbb\sociallogin\SocialLogin;

if (!preg_match('/;dbname=social_login_issue52(?:;|$)/', $app->getDb()->dsn)) {
    throw new RuntimeException('This fixture requires a disposable database named social_login_issue52.');
}
final class PhotoFixtureWebUser extends craft\web\User
{
    public function login(yii\web\IdentityInterface $identity, $duration = 0): bool
    {
        return true;
    }
}
final class PhotoFixtureProvider extends MicrosoftEntra
{
    public UserProfile $profile;
    public function getUserProfile(Token $token): UserProfile
    {
        return $this->profile;
    }
}
// Serves the profile image without a network request.
final class PhotoFixtureConfig extends Config
{
    public string $image = '';
    public function getConfigFromFile(string $filename): array|callable|craft\config\BaseConfig
    {
        if ($filename === 'guzzle') {
            return ['handler' => new MockHandler([new Response(200, ['Content-Type' => 'image/png'], $this->image)])];
        }

        return parent::getConfigFromFile($filename);
    }
}
function photoCheck(string $label, bool $ok): void
{
    if (!$ok) { throw new RuntimeException('Failed: ' . $label); }
    echo "PASS: $label\n";
}
function photoSignIn(string $email): bool
{
    $provider = new PhotoFixtureProvider();
    $provider->fieldMapping = ['firstName' => 'firstName', 'photo' => 'photoUrl'];
    $provider->profile = new UserProfile(new MicrosoftEntraResourceOwner(['id' => $email, 'mail' => $email, 'userPrincipalName' => $email]));
    $provider->profile->data = array_merge($provider->profile->data, ['emailVerified' => true, 'firstName' => 'Jane', 'photoUrl' => 'https://images.example.test/photo']);

    return SocialLogin::$plugin->getUsers()->loginOrRegisterUser($provider, new Token(['ownerHandle' => 'social-login', 'providerType' => verbb\auth\providers\MicrosoftEntra::class, 'tokenType' => Token::TOKEN_TYPE_OAUTH2, 'accessToken' => 'synthetic-' . bin2hex(random_bytes(6))]));
}
function photoCounts(): array
{
    return [(int)User::find()->status(null)->count(), (int)Asset::find()->status(null)->count()];
}
function photoUser(string $email): ?User
{
    return User::find()->email($email)->status(null)->one();
}

$originalConfig = $app->getConfig();
$app->set('config', new PhotoFixtureConfig(['env' => $originalConfig->env, 'configDir' => $originalConfig->configDir, 'appDefaultsDir' => $originalConfig->appDefaultsDir]));
$app->getConfig()->image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
RemoteImageUrl::setResolver(fn(): array => ['93.184.216.34']);

$settings = SocialLogin::$plugin->getSettings();
$settings->enableRegistration = true;
$settings->forceActivate = true;
$settings->sendActivationEmail = false;
$settings->populateProfile = true;
$settings->syncProfile = false;
$app->set('user', new PhotoFixtureWebUser(['identityClass' => User::class, 'enableSession' => false]));
$app->getSession()->open();
$app->getProjectConfig()->writeYamlAutomatically = false;
$originalEdition = $app->getEdition();
$app->setEdition(craft\enums\CmsEdition::Pro);
$fsPath = $appPath . '/web/social-login-photos-' . bin2hex(random_bytes(6));
$transaction = $app->getDb()->beginTransaction();
$handler = null;

try {
    $handle = 'photos' . bin2hex(random_bytes(4));
    FileHelper::createDirectory($fsPath);
    photoCheck('create the user photo filesystem', $app->getFs()->saveFilesystem(new Local(['name' => $handle, 'handle' => $handle, 'path' => $fsPath, 'hasUrls' => false])));
    $volume = new Volume(['name' => $handle, 'handle' => $handle]);
    $volume->setFsHandle($handle);
    photoCheck('create the user photo volume', $app->getVolumes()->saveVolume($volume));
    $app->getProjectConfig()->set('users.photoVolumeUid', $volume->uid);

    // A listener should be able to stop the registration before anything is saved.
    $received = null;
    $handler = function(UserEvent $event) use (&$received) {
        $received = $event->user;
        $event->isValid = false;
    };
    $before = photoCounts();
    SocialLogin::$plugin->getUsers()->on(Users::EVENT_BEFORE_REGISTER, $handler);
    $email = 'cancelled-' . bin2hex(random_bytes(6)) . '@example.test';
    photoCheck('a cancelled registration does not sign in', !photoSignIn($email));
    SocialLogin::$plugin->getUsers()->off(Users::EVENT_BEFORE_REGISTER, $handler);
    photoCheck('listeners receive an unsaved user with mapped fields', $received && !$received->id && $received->firstName === 'Jane');
    photoCheck('a cancelled registration leaves no user or photo behind', photoCounts() === $before);

    $email = 'registered-' . bin2hex(random_bytes(6)) . '@example.test';
    photoCheck('registration signs in', photoSignIn($email));
    $user = photoUser($email);
    photoCheck('a new user gets their mapped photo', $user && $user->photoId && $user->getPhoto() !== null);
    photoCheck('a new user is active with mapped fields', $user->getStatus() === User::STATUS_ACTIVE && $user->firstName === 'Jane');
    photoCheck('only one user and photo are created', photoCounts() === [$before[0] + 1, $before[1] + 1]);

    // A photo chosen by a listener should win over the mapped one.
    $photoId = $user->photoId;
    $handler = function(UserEvent $event) use ($photoId) {
        $event->user->photoId = $photoId;
    };
    SocialLogin::$plugin->getUsers()->on(Users::EVENT_BEFORE_REGISTER, $handler);
    $email = 'listener-' . bin2hex(random_bytes(6)) . '@example.test';
    photoCheck('registration with a listener’s photo signs in', photoSignIn($email));
    SocialLogin::$plugin->getUsers()->off(Users::EVENT_BEFORE_REGISTER, $handler);
    photoCheck('a photo set by a listener is kept', photoUser($email)?->photoId === $photoId);

    // Existing users still get their photo when profiles sync.
    $settings->syncProfile = true;
    $email = 'existing-' . bin2hex(random_bytes(6)) . '@example.test';
    $user = new User(['username' => $email, 'email' => $email]);
    photoCheck('create an existing user', $app->getElements()->saveElement($user));
    $app->getUsers()->activateUser($user);
    photoCheck('existing user signs in', photoSignIn($email));
    $user = photoUser($email);
    photoCheck('an existing user’s photo and fields sync', $user->photoId && $user->firstName === 'Jane');
} finally {
    $transaction->rollBack();
    $app->setEdition($originalEdition);
    RemoteImageUrl::setResolver(null);
    FileHelper::removeDirectory($fsPath);
}
