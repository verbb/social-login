<?php
// Real Craft users with synthetic provider profiles; requires an isolated issue-52 database.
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

use craft\elements\User;
use verbb\auth\clients\microsoftentra\provider\MicrosoftEntraResourceOwner;
use verbb\auth\models\Token;
use verbb\auth\models\UserProfile;
use verbb\sociallogin\providers\MicrosoftEntra;
use verbb\sociallogin\SocialLogin;

if (!preg_match('/;dbname=social_login_issue52(?:;|$)/', $app->getDb()->dsn)) {
    throw new RuntimeException('This fixture requires a disposable database named social_login_issue52.');
}
final class ProfileFixtureWebUser extends craft\web\User
{
    public function login(yii\web\IdentityInterface $identity, $duration = 0): bool
    {
        return true;
    }
}
final class ProfileFixtureProvider extends MicrosoftEntra
{
    public UserProfile $profile;
    public function getUserProfile(Token $token): UserProfile
    {
        return $this->profile;
    }
}
function profileCheck(string $label, bool $ok): void
{
    if (!$ok) { throw new RuntimeException('Failed: ' . $label); }
    echo "PASS: $label\n";
}
// Signs an existing user in through a provider, and returns their full, first and last names afterwards.
function profileSync(array $names, array $profile, array $mapped, bool $sync = true): array
{
    SocialLogin::$plugin->getSettings()->syncProfile = $sync;
    $email = 'sync-' . bin2hex(random_bytes(6)) . '@example.test';
    $user = new User(['username' => $email, 'email' => $email] + $names);
    if (!Craft::$app->getElements()->saveElement($user)) { throw new RuntimeException('Unable to create the user.'); }
    Craft::$app->getUsers()->activateUser($user);

    $provider = new ProfileFixtureProvider();
    $provider->fieldMapping = array_combine($mapped, $mapped);
    $provider->profile = new UserProfile(new MicrosoftEntraResourceOwner(['id' => $email, 'mail' => $email, 'userPrincipalName' => $email]));
    $provider->profile->data = array_merge($provider->profile->data, ['emailVerified' => true, 'firstName' => null, 'lastName' => null, 'fullName' => null], $profile);
    $token = new Token(['ownerHandle' => 'social-login', 'providerType' => verbb\auth\providers\MicrosoftEntra::class, 'tokenType' => Token::TOKEN_TYPE_OAUTH2, 'accessToken' => 'synthetic-' . bin2hex(random_bytes(6))]);
    if (!SocialLogin::$plugin->getUsers()->loginOrRegisterUser($provider, $token)) { throw new RuntimeException('Unable to sign in.'); }

    $user = User::find()->id($user->id)->status(null)->one();

    return [$user->fullName, $user->firstName, $user->lastName];
}
$plugin = SocialLogin::$plugin;
$settings = $plugin->getSettings();
$settings->populateProfile = true;
$app->set('user', new ProfileFixtureWebUser(['identityClass' => User::class, 'enableSession' => false]));
$app->getSession()->open();
$originalEdition = $app->getEdition();
$app->setEdition(craft\enums\CmsEdition::Pro);
$transaction = $app->getDb()->beginTransaction();
$failures = 0;
try {
    $checks = [
        'issue #32: synced first and last names update the full name' => [
            profileSync(['fullName' => 'Old Name'], ['firstName' => 'Jane', 'lastName' => 'Smith'], ['firstName', 'lastName']),
            ['Jane Smith', 'Jane', 'Smith'],
        ],
        'a full name left behind by an earlier sync is corrected' => [
            profileSync(['fullName' => 'Old Name', 'firstName' => 'Jane', 'lastName' => 'Smith'], ['firstName' => 'Jane', 'lastName' => 'Smith'], ['firstName', 'lastName']),
            ['Jane Smith', 'Jane', 'Smith'],
        ],
        'a first name on its own keeps the existing last name' => [
            profileSync(['fullName' => 'Old Name'], ['firstName' => 'Jane'], ['firstName', 'lastName']),
            ['Jane Name', 'Jane', 'Name'],
        ],
        'a synced full name updates the first and last names' => [
            profileSync(['fullName' => 'Old Name'], ['fullName' => 'Jane Smith'], ['fullName']),
            ['Jane Smith', 'Jane', 'Smith'],
        ],
        'a mapped full name is kept as the provider sent it' => [
            profileSync(['fullName' => 'Old Name'], ['fullName' => 'Dr Jane Smith', 'firstName' => 'Jane', 'lastName' => 'Smith'], ['fullName', 'firstName', 'lastName']),
            ['Dr Jane Smith', 'Jane', 'Smith'],
        ],
        'a mapped full name the provider left out comes from the first and last names' => [
            profileSync(['fullName' => 'Old Name'], ['firstName' => 'Jane', 'lastName' => 'Smith'], ['fullName', 'firstName', 'lastName']),
            ['Jane Smith', 'Jane', 'Smith'],
        ],
        'names the provider doesn’t send are kept' => [
            profileSync(['fullName' => 'Dr Old Name', 'firstName' => 'Old', 'lastName' => 'Name'], [], ['fullName', 'firstName', 'lastName']),
            ['Dr Old Name', 'Old', 'Name'],
        ],
        'names aren’t changed when none are mapped' => [
            profileSync(['fullName' => 'Dr Old Name', 'firstName' => 'Old', 'lastName' => 'Name'], ['firstName' => 'Jane', 'lastName' => 'Smith'], ['username']),
            ['Dr Old Name', 'Old', 'Name'],
        ],
        'names aren’t changed when profiles don’t sync' => [
            profileSync(['fullName' => 'Old Name'], ['firstName' => 'Jane', 'lastName' => 'Smith'], ['firstName', 'lastName'], false),
            ['Old Name', 'Old', 'Name'],
        ],
    ];

    foreach ($checks as $label => [$actual, $expected]) {
        if ($actual !== $expected) {
            $failures++;
            echo "FAIL: $label, got " . json_encode($actual) . "\n";
            continue;
        }
        profileCheck($label, true);
    }
} finally {
    $transaction->rollBack();
    $app->setEdition($originalEdition);
}
exit($failures ? 1 : 0);
