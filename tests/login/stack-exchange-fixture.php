<?php
// Connects a real Craft user with a mock Stack Exchange profile; requires an isolated issue-52 database.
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
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Token\AccessToken;
use verbb\auth\models\Token;
use verbb\sociallogin\providers\StackExchange;
use verbb\sociallogin\SocialLogin;

if (!preg_match('/;dbname=social_login_issue52(?:;|$)/', $app->getDb()->dsn)) {
    throw new RuntimeException('This fixture requires a disposable database named social_login_issue52.');
}
function stackExchangeCheck(string $label, bool $ok): void
{
    if (!$ok) { throw new RuntimeException('Failed: ' . $label); }
    echo "PASS: $label\n";
}
function stackExchangeConnect(User $user, array $profile): bool
{
    $provider = new StackExchange(['clientId' => 'id', 'clientSecret' => 'secret', 'config' => ['key' => 'fixture-key']]);
    $handler = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], json_encode($profile))]);
    $provider->getOAuthProvider()->setHttpClient(new Client(['handler' => $handler]));

    $token = new Token(['ownerHandle' => 'social-login', 'providerType' => verbb\auth\providers\StackExchange::class, 'tokenType' => Token::TOKEN_TYPE_OAUTH2, 'accessToken' => 'synthetic']);
    $token->setToken(new AccessToken(['access_token' => 'synthetic']));

    $connected = SocialLogin::$plugin->getUsers()->loginOrRegisterUser($provider, $token, $user->id, true);
    parse_str($handler->getLastRequest()->getUri()->getQuery(), $query);
    stackExchangeCheck('the profile request includes the key', $query['key'] === 'fixture-key');

    return $connected;
}
$app->getSession()->open();
$originalEdition = $app->getEdition();
$app->setEdition(craft\enums\CmsEdition::Pro);
$transaction = $app->getDb()->beginTransaction();
try {
    $email = 'stack-' . bin2hex(random_bytes(6)) . '@example.test';
    $user = new User(['username' => $email, 'email' => $email]);
    stackExchangeCheck('create a Craft user', $app->getElements()->saveElement($user));
    $app->getUsers()->activateUser($user);
    $app->getUser()->setIdentity($user);

    stackExchangeCheck('a profile without a user does not connect', !stackExchangeConnect($user, ['items' => []]));
    stackExchangeCheck('a signed-in user can connect', stackExchangeConnect($user, ['items' => [['user_id' => 22656, 'display_name' => 'Jane']]]));
    $connection = SocialLogin::$plugin->getConnections()->getConnectionByUserAndProvider($user->id, 'stackExchange');
    stackExchangeCheck('the connection uses the Stack Exchange user ID', $connection?->identifier === '22656');
} finally {
    $transaction->rollBack();
    $app->setEdition($originalEdition);
}
