# Changelog

## 2.1.3 - 2026-12-28

### Changed
- Updated the minimum Auth requirement to `2.2.1`.
- Updated Plugin Kit to 2.6.2 and the frontend build toolchain to Vite 8.4.6.

### Fixed
- Fixed a user and photo being left behind when a `beforeRegister` listener stops a registration, or the registration fails, with a photo field mapped.
- Fixed the StackExchange provider being unable to connect. It also needs your app’s key, which you can set with `config.key` for the provider in `config/social-login.php`.

## 2.1.2 - 2026-12-19

### Changed
- People who are required to reset their password now have to do that before they can sign in with a provider or connect one.
- Updating now adds Auth’s new index to its token table, so finding a connected account’s token stays fast on sites with many stored tokens.
- Update the minimum Auth requirement to `2.2.0`.

### Fixed
- Fixed a low-severity vulnerability.
- Fixed the Trello provider being unable to connect. It now uses Trello’s OAuth 2 (through Auth), so create a new Trello app with an OAuth 2.0 client, replace the client ID and secret, and have users connect again, as described in the [Trello docs](https://verbb.io/craft-plugins/social-login/docs/v2/providers/all-providers#trello).
- Fixed the Telegram provider being unable to connect. It now uses Telegram’s OpenID Connect login (through Auth), so add your URLs to your bot’s **Login Widget** settings in BotFather, and replace the client ID and secret with the ones shown there, as described in the [Telegram docs](https://verbb.io/craft-plugins/social-login/docs/v2/providers/all-providers#telegram).
- Fixed a user’s full name not updating when a provider syncs their first and last names, or their first and last names not updating when it syncs their full name. ([#32](https://github.com/verbb/social-login/issues/32))

## 2.1.1 - 2026-12-11

### Changed
- The Facebook provider now uses Meta’s Graph API v26.0, as Meta no longer supports v3.3. Set `config.graphApiVersion` for the provider to use a different version.

### Fixed
- Fixed the Instagram provider being unable to connect, as Meta retired the Instagram Basic Display API. It now uses Instagram API with Instagram Login (through Auth), which needs an Instagram professional account. Add the **Instagram** product to your Meta app, enter its Instagram app ID and secret, and have users connect again, as described in the [Instagram docs](https://verbb.io/craft-plugins/social-login/docs/v2/providers/instagram).

## 2.1.0 - 2026-11-29

### Added
- Added a **None of these users** choice to the **Review Account Connections** page, which removes a provider account’s connection from every listed user.

### Changed
- Signing in with a provider that matches an account by email now waits for an administrator on the **Review Account Connections** page when Social Login registered that account from an email its provider didn’t verify. The provider account that registered it waits for review too.

### Fixed
- Fixed a moderate-severity vulnerability.

## 2.0.31 - 2026-11-24

### Added
- Added a notice to General Settings when no provider is configured and enabled, with a link to set one up.

### Changed
- The Review Account Connections page now shows an empty state when no connections need review.

## 2.0.30 - 2026-11-05

### Fixed
- Fixed an error when logging in with Reddit.
- Fixed account connection reviews being impossible to resolve when the only connected user had been deleted.
- Fixed returning users with an inactive account seeing a generic error instead of being told their account must be activated.

## 2.0.29 - 2026-11-01

### Changed
- Force Activation now activates new users when the provider does not report whether their email is verified. Disable the setting if these users should complete Craft's activation flow, especially if new accounts receive control panel access. ([#63](https://github.com/verbb/social-login/issues/63))
- Bump `verbb/auth` to 2.0.57 to respect configured Azure prompt options.

### Fixed
- Fixed deleted users being unable to register again through the same provider account. ([#64](https://github.com/verbb/social-login/issues/64))
- Fixed the Field Mapping tab listing Full Name twice, which discarded the mapping chosen in the first row.

## 2.0.28 - 2026-10-22

### Changed
- Updated the frontend build toolchain to Vite 8.3.4.

## 2.0.27 - 2026-10-17

### Fixed
- Fixed authentication provider class references that could fail on case-sensitive filesystems.

## 2.0.26 - 2026-10-15

### Changed
- Hardened email-based account matching.
- Updated Craft API usage to avoid deprecated calls.

### Fixed
- Fixed a medium-severity authentication vulnerability. ([GHSA-6539-wv2w-6mhx](https://github.com/verbb/social-login/security/advisories/GHSA-6539-wv2w-6mhx))

## 2.0.25 - 2026-10-08

### Added
- Add provider connection controls to your own Craft account screen. ([#52](https://github.com/verbb/social-login/issues/52))
- Add opt-in Microsoft Entra tenant email matching for managed members in explicitly allowed, tenant-verified domains.
- Add a control-panel notice and account ownership review for provider accounts connected to multiple Craft users. ([#60](https://github.com/verbb/social-login/issues/60))

### Fixed
- Fix inactive duplicate users being created when an existing account cannot be matched to a provider email. ([#52](https://github.com/verbb/social-login/issues/52))
- Fix provider callback feedback not appearing when returning to the control panel. ([#52](https://github.com/verbb/social-login/issues/52))
- Fix legacy provider connection conflicts blocking plugin updates. Migrations preserve ambiguous connections for administrator review, including on previously upgraded sites, while unaffected accounts continue to sign in. ([#60](https://github.com/verbb/social-login/issues/60))

## 2.0.24 - 2026-10-07

### Changed
- Require Verbb Base 3.0.20 or later so shared control-panel layouts use the current asset bundle namespace. ([verbb-base#3](https://github.com/verbb/verbb-base/issues/3))

## 2.0.23 - 2026-10-05

### Fixed
- Fixed a medium-severity resource exhaustion vulnerability.
- Fixed a low-severity information exposure vulnerability.
- Fixed a low-severity sensitive data exposure vulnerability.

## 2.0.22 - 2026-10-02

### Changed
- Updated the required version of `verbb/base` to 3.0.19.
- Shopify is now connection-only and can no longer be used for login or registration. Sites relying on Shopify login must provide another login method.

### Fixed
- Fixed a medium-severity authentication vulnerability.
- Fixed a low-severity path traversal vulnerability.
- Fixed a low-severity request integrity vulnerability.
- Fixed a low-severity server-side request forgery vulnerability.
- Fixed a low-severity sensitive information exposure vulnerability.

## 2.0.21 - 2026-09-30

### Changed
- Identify returning users by their provider connection, and limit first-time account matching to a verified email or provider ID.
- Enforce one Craft user per provider account. Existing cross-user connection conflicts must be resolved before the plugin migration can finish.
- Require a specific Azure or Microsoft Entra tenant, or an expected Salesforce organization, for automatic administrator registration.
- Restrict provider configuration to administrators, and require `allowAdminChanges` for updates.
- Route plugin settings through the plugin’s authorized settings controller.

### Fixed
- Fixed a high-severity account-linking vulnerability.
- Fixed a high-severity authorization vulnerability.
- Fixed the provider identity migration failing when the plugin connection table does not exist.
- Fixed OAuth callback transaction validation.
- Fixed OAuth login and disconnect accepting unsigned external return URLs.

## 2.0.20 - 2026-09-14

### Changed
- Align documentation filenames with page titles and update internal links.
- Updated documentation for clearer, more consistent guidance.
- Clarified optional PHP configuration with focused examples and linkable setting details.

### Fixed
- Fix the providers admin table after settings normalization.

## 2.0.19 - 2026-09-13

### Changed
- Normalize plugin settings.

## 2.0.18 - 2026-09-04

### Fixed
- Fix SSO buttons being clipped in Craft’s session-expired login modal by resizing the Garnish modal after inject. #58.

## 2.0.17 - 2026-08-29

### Added
- Add `enableCpElevatedLogin` config setting to opt back into SSO buttons in Craft’s elevated-session “Confirm your identity” modal. #58.

### Fixed
- Fix SSO buttons still appearing in Craft’s elevated-session “Confirm your identity” modal (including after validation errors and during MFA). #58.

## 2.0.16 - 2026-08-20

### Fixed
- Fix control panel social login not respecting the “Stay signed in” checkbox.
- Fix SSO buttons appearing in Craft’s elevated-session “Confirm your identity” modal. #58.

## 2.0.15 - 2026-07-15

### Changed
- Bump `verbb/auth`.

### Fixed
- Fix front-end login failing on detached CP installs.

## 2.0.14 - 2026-05-03

### Changed
- Bump `verbb/auth` to allow `firebase/php-jwt` 7.x.

## 2.0.13 - 2026-03-28

### Added
- Add the ability for some providers to allow admin registration.
- Add the ability to override the default Redirect URI as a plugin setting.

### Fixed
- Fix an error when trying to resume a session for a user.

## 2.0.12 - 2025-11-29

### Changed
- Bump `verbb/auth`.

### Fixed
- Fix inactive users being able to login.

## 2.0.11 - 2025-11-06

### Changed
- Bump `verbb/auth`.

## 2.0.10 - 2025-07-18

### Changed
- Update English translations.

## 2.0.9 - 2025-05-01

### Fixed
- Fix an error when logging errors for unsupported email providers.
- Fix status indicator for various UI elements.
- Fix compatibility with Craft 5.2+ and the session-expired login modal.

## 2.0.8 - 2025-04-12

### Fixed
- Fix compatibility with Craft 5.2+ and the session-expired login modal.
- Fix an error for some providers (GitHub, GitLab, PayPal).

## 2.0.7 - 2024-09-14

### Added
- Add Microsoft Entra provider.

## 2.0.6 - 2024-09-07

### Added
- Add the ability to set the endpoint version for Azure provider.

## 2.0.5 - 2024-08-11

### Changed
- CP Login templates now are wrapped with a `.social-login-cp-container` div.
- Update `syncProfile` to be disabled by default.
- Update English translations.

### Fixed
- Fix custom CP login template not resolving correctly.
- Fix HubSpot default scopes.

## 2.0.4 - 2024-07-17

### Fixed
- Fix an error with Amazon Cognito provider.

## 2.0.3 - 2024-07-15

### Added
- Add `sendActivationEmail` plugin setting.
- Add the ability to set `data` for a login request, where users might want to store extra information.
- Add Amazon Cognito provider.

### Changed
- Revert callback URI change for `cpTrigger = null` (for detached CPs).

### Fixed
- Fix race conditions with plugin initialization. (thanks @nfourtythree).
- Fix activation email logic.

## 2.0.2 - 2024-05-29

### Added
- Added a new Plugin setting for syncing user profiles for existing accounts (thanks @SwiseWeb).
- Add the ability to set `data` for a login request, where users might want to store extra information.

### Changed
- Update English translations.

### Fixed
- Fix URL normalization for headless redirect URI.
- Fix an error with `headlessMode` and CP-based logins.
- Fix LinkedIn provider and the v2 API.
- Fix an error when using “Name” as a value for matching an existing user. This is now “Full Name”.
- Fix control panel login not working correctly.

## 2.0.1 - 2024-05-14

### Fixed
- Fix an error with Salesforce.

## 2.0.0 - 2024-05-13

### Added
- Add improved session-handling for authorization and callback methods, to improve failed sessions in some cases.
- Add IdentityServer4 provider.
- Add Salesforce provider.
- Add logging when a provider cannot be saved.

### Changed
- Now requires PHP `8.2.0+`.
- Now requires Craft `5.0.0+`.

### Fixed
- Fix an error when uninstalling the plugin.
- Fix Salesforce provider.
- Fix Apple provider not saving.

## 1.0.25 - 2026-05-03

### Changed
- Bump `verbb/auth` to allow `firebase/php-jwt` 7.x.

## 1.0.24 - 2025-11-29

### Changed
- Bump `verbb/auth`.

### Fixed
- Fix inactive users being able to login.

## 1.0.23 - 2025-11-06

### Changed
- Bump `verbb/auth`.

## 1.0.22 - 2025-07-18

### Changed
- Update English translations.

## 1.0.21 - 2025-05-01

### Fixed
- Fix an error when logging errors for unsupported email providers.

## 1.0.20 - 2024-09-14

### Added
- Add Microsoft Entra provider.

## 1.0.19 - 2024-09-07

### Added
- Add the ability to set the endpoint version for Azure provider.

## 1.0.18 - 2024-08-11

### Changed
- CP Login templates now are wrapped with a `.social-login-cp-container` div.
- Update `syncProfile` to be disabled by default.
- Update English translations.

### Fixed
- Fix custom CP login template not resolving correctly.
- Fix HubSpot default scopes.

## 1.0.17 - 2024-07-17

### Fixed
- Fix an error with Amazon Cognito provider.

## 1.0.16 - 2024-07-15

### Added
- Add `sendActivationEmail` plugin setting.
- Add the ability to set `data` for a login request, where users might want to store extra information.
- Add Amazon Cognito provider.

### Changed
- Now requires Craft 4.3.5+.
- Revert callback URI change for `cpTrigger = null` (for detached CPs).

### Fixed
- Fix race conditions with plugin initialization. (thanks @nfourtythree).
- Fix activation email logic.

## 1.0.15 - 2024-05-29

### Added
- Added a new Plugin setting for syncing user profiles for existing accounts (thanks @SwiseWeb).

### Changed
- Update English translations.

### Fixed
- Fix URL normalization for headless redirect URI.
- Fix an error with `headlessMode` and CP-based logins.
- Fix LinkedIn provider and the v2 API.

## 1.0.14 - 2024-04-29

### Added
- Add support for `headlessMode` redirect URIs.

### Changed
- Update English translations.

## 1.0.13 - 2024-04-05

### Added
- Add improved session-handling for authorization and callback methods, to improve failed sessions in some cases.

## 1.0.12 - 2024-04-04

### Fixed
- Fix an error when uninstalling the plugin.
- Fix Salesforce provider.

## 1.0.11 - 2024-03-26

### Added
- Add Salesforce provider.
- Add logging when a provider cannot be saved.

### Fixed
- Fix Apple provider not saving.

## 1.0.10 - 2024-03-22

### Added
- Add IdentityServer4 provider.

## 1.0.9 - 2023-12-08

### Added
- Control Panel registrations are now enabled.
- Add `forceActivate` plugin setting to override Craft’s user verification handling and login users immediately and automatically.
- Add support for “Remember Me” handling, as per your Craft config settings, and when providing a `rememberMe` param for login.
- Add full name as a user field. (thanks @kennethormandy).
- Add session errors for fatal errors when processing login callback.

### Fixed
- Fix an error when calling `Provider::getToken()` for unauthenticated users.
- Fix callback URI when Craft’s `cpTrigger` is null (for detached CPs).
- Fix an error when saving plugin settings, overwriting provider settings.
- Fix Google offline access type.

## 1.0.8 - 2023-10-25

### Fixed
- Fix an issue where providers were flagging an error when email values from were returning anything other than `email`.
- Fix some duplicated user profile field handles for some clients.

## 1.0.7 - 2023-10-05

> {warning} If you are using LinkedIn, your LinkedIn app will need to now include the **Sign In with LinkedIn using OpenID Connect** product.

### Added
- Add FreeAgent provider.
- Add Telegram provider.
- Add “Use Sandbox” setting for PayPal.

### Changed
- Change LinkedIn to use new OpenID Connect API.

### Fixed
- Fix Shopify provider not including a configurable “Shop” setting.

## 1.0.6 - 2023-07-12

### Fixed
- Fix scopes when merging array values.

## 1.0.5 - 2023-07-11

### Fixed
- Fix scopes when merging array values.

## 1.0.4 - 2023-05-27

### Added
- Add current site support to Redirect URI for multi-sites.
- Add support for Azure for custom tenants.

## 1.0.3 - 2023-04-25

### Fixed
- Fix an incorrect foreign key constraint with connections.

## 1.0.2 - 2023-04-12

### Fixed
- Fix an error when setting custom scopes for providers.

## 1.0.1 - 2023-04-07

### Added
- Add Neon CRM as a provider.
- Add “Custom Domain” setting to Auth0 provider.

### Fixed
- Fix Redirect URI not working correctly for multi-sites.

## 1.0.0 - 2023-02-01

### Added
- Initial release
