# Configuration

You can customise Social Login’s settings using a PHP configuration file. This is optional: each setting has a default, so you only need to include the values you want to change.

To override a setting, create `social-login.php` in your Craft project’s `/config` directory and return an array of setting names and values. For example, the following will disable social login in the control panel:

```php
<?php

return [
    'enableCpLogin' => false,
];
```

All other settings keep their defaults. Add any further settings you want to change to the same array. The options below explain the available settings and their defaults. You can also manage many of these settings in the control panel under **Settings → Social Login**.

## Configuration Options

::: reference
### `enableLogin`

**Type:** `bool` · **Default:** `true`

Whether to enable social login for the front-end.
:::

::: reference
### `enableCpLogin`

**Type:** `bool` · **Default:** `true`

Whether to enable social login for the control panel.
:::

::: reference
### `enableCpElevatedLogin`

**Type:** `bool` · **Default:** `false`

Whether to show social login in the “Confirm your identity” modal, which Craft opens before sensitive changes such as setting a new password. Signing in with a provider account that’s connected to the same user confirms their identity. It’s disabled by default because going to the provider leaves the page, so unsaved changes are lost and the change has to be started again. Enable it if people need to confirm their identity through a provider instead of their password or a passkey.
:::

::: reference
### `cpLoginTemplate`

**Type:** `string` · **Default:** `''`

Provide a custom template to render the social login icons for the control panel. Leave empty to use the default.
:::

::: reference
### `redirectUri`

**Type:** `string|null` · **Default:** `null`

Optionally override the OAuth redirect URI for detached or multi-domain setups. This applies to all providers.
:::

::: reference
### `enableRegistration`

**Type:** `bool` · **Default:** `true`

Whether new users should be created if they don‘t already exist in Craft.
:::

::: reference
### `forceActivate`

**Type:** `bool` · **Default:** `true`

Whether new users should be automatically activated, overriding Craft's account activation requirements. This applies when the provider does not report whether their email is verified. New users whose email the provider reports as unverified still follow Craft's activation flow. Disable this setting to require Craft's activation flow for every new user, including whenever new users receive control panel access. It does not activate existing inactive accounts or change the verification requirements for matching existing users by email.
:::

::: reference
### `sendActivationEmail`

**Type:** `bool` · **Default:** `true`

'Whether an activation email should be sent to the user.
:::

::: reference
### `userGroups`

**Type:** `array` · **Default:** `[]`

Choose which user groups to assign new users to.
:::

::: reference
### `populateProfile`

**Type:** `bool` · **Default:** `true`

Whether new users have their profile populated from providers. This can be fine-tuned with field mapping for each provider.
:::

::: reference
### `syncProfile`

**Type:** `bool` · **Default:** `false`

Whether existing users have their mapped profile fields updated from the provider each time they log in or connect. This only applies when `populateProfile` is enabled, and replaces any changes made to those fields in Craft.
:::

::: reference
### `providers`

**Type:** `array` · **Default:** `[]`

A collection of settings for a provider.
:::

::: reference
### `trustedRemoteImageHosts`

**Type:** `array` · **Default:** `[]`

Exact host names for intentionally trusted private profile image servers. Public HTTP and HTTPS image URLs do not need to be listed. Add only host names, without a scheme or path; if a redirect targets another private host, that host needs its own entry.
:::


### User Groups
A collection of User Group UIDs should be provided.

```php
'userGroups' => [
    '2a99c0a5-3066-45dc-8168-ec7572041f2e',
],
```

### Redirect URI Override
By default, Social Login builds its callback URI from the `social-login/auth/callback` route. If you need a different callback URI, such as for detached domains or an `/actions/...` callback, set `redirectUri` at the plugin level.

```php
'redirectUri' => 'https://craft.example.com/actions/social-login/auth/callback',
```

### Trusted Private Image Hosts
Private profile image servers are blocked by default. If a mapped provider image is intentionally hosted on a private server, add its exact host name in `social-login.php`:

```php
'trustedRemoteImageHosts' => [
    'profile-images.example.test',
],
```

## Provider Settings
Provider settings can contain authentication credentials, so only Craft administrators can access them. Saving changes also requires Craft’s `allowAdminChanges` setting to be enabled.

You can set provider settings by adding the `handle` of a provider, and passing in any setting specific to that provider. Typically, this will be OAuth settings.

```php
return [
    '*' => [
        // ...
        'providers' => [
            'facebook' => [
                'enabled' => true,
                'loginEnabled' => true,
                'cpLoginEnabled' => true,

                // Matching registration fields (provider-side, Craft-side)
                'matchUserSource' => 'email',
                'matchUserDestination' => 'email',

                // Field mapping
                'fieldMapping' => [
                    'username' => 'email',
                    'email' => 'email',
                    'field:myFieldHandle' => 'description',
                    'field:text' => 'response',
                ],

                // OAuth settings
                'clientId' => '••••••••••••••••••••••••••••',
                'clientSecret' => '••••••••••••••••••••••••••••',

                // Add in any additional OAuth scopes
                'scopes' => [
                     'user_birthday',
                 ],

                 // Add in any additional OAuth authorization options, used when redirecting
                 // to the provider to start the OAuth authorization process
                 'authorizationOptions' => [
                    'extra' => 'value',
                 ],

                 // Add in any additional provider-based fields to map from
                 // (depends on the provider API with what's available)
                 'customProfileFields' => [
                     'birthday',
                 ],

                 // Facebook only returns the fields you ask for, so request any additional ones here.
                 // This replaces the default list of fields
                 'config' => [
                     'fields' => [
                         'id',
                         'name',
                         'first_name',
                         'last_name',
                         'email',
                         'picture.type(large){url,is_silhouette}',
                         'birthday',
                     ],
                 ],
            ],
        ],
    ],
];
```

PayPal, Salesforce and FreeAgent also have a `useSandbox` setting, which is `false` by default. Set it to `true` when you're using credentials for a sandbox account.

First-time matching accepts `email` only when the provider confirms ownership of that address. Use `id` for providers where you deliberately map the provider's stable account identifier to a Craft user field. Returning users are identified by the stored provider connection.

When enabling automatic administrator registration for Azure or Microsoft Entra, configure a specific tenant rather than `common`, `organizations`, or `consumers`. Salesforce requires its `expectedOrganizationId` provider setting so an account from another organization cannot create a Craft administrator.
