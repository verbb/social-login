<?php
namespace verbb\sociallogin\providers;

use verbb\sociallogin\base\OAuthProvider;

use verbb\auth\models\Token;
use verbb\auth\models\UserProfile;
use verbb\auth\providers\StackExchange as StackExchangeProvider;

class StackExchange extends OAuthProvider
{
    // Static Methods
    // =========================================================================

    public static function supportsLogin(): bool
    {
        return false;
    }

    public static function getOAuthProviderClass(): string
    {
        return StackExchangeProvider::class;
    }


    // Properties
    // =========================================================================

    public static string $handle = 'stackExchange';


    // Public Methods
    // =========================================================================

    public function getUserProfile(Token $token): UserProfile
    {
        $userProfile = parent::getUserProfile($token);

        // Stack Exchange returns a list of users, even when asking for just the connected one
        if (is_array($userProfile->data['id'])) {
            $userProfile->data['id'] = $userProfile->data['id'][0] ?? null;
        }

        return $userProfile;
    }

}
