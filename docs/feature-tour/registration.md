# Registration
In addition to allowing your users to login to the _existing_ accounts with your website, what happens when the user doesn't exist? We can configure Social Login to create (register) the Craft User account if it doesn't exist. It'll then go through the regular [login](docs:feature-tour/login) process, instead creating the user account in Craft if it doesn't already exist.

This requires Craft Pro, which adds support for multiple users.

:::warning
Not all providers support authenticating a user to allow them to register on your site. This is due to provider API limitations or their T&C's for using their APIs. Instead, you can use them to [connect](docs:feature-tour/connecting) an existing Craft account.
:::

## Front-End Registration
You don't need to adjust anything to your front-end templates. When the user returns from the offsite provider, a new User element will be created and populated by their user profile. When [Force Activation](docs:get-started/configuration#forceactivate) is enabled, Social Login activates the new account and allows immediate sign-in, including when the provider does not report whether their email is verified. If the provider reports the email as unverified, the account must complete Craft's activation flow. Existing inactive accounts also require activation before they can sign in.

Social Login remembers when it registered an account from an email the provider didn't verify. If someone later signs in with a provider that matches that account by email, Social Login doesn't sign them in. Their provider account and the one that registered the account wait on the **Review Account Connections** page in the control panel, where an administrator confirms who owns each one or chooses **None of these users** to remove it.

Disable Force Activation if every new account should complete Craft's activation flow. We recommend this for any provider that lets people sign in with an email address they haven't confirmed and doesn't report that to Social Login.

## Control Panel Registration
Registration is allowed for the control panel, but it won't work out of the box, as new users will require the "Access the control panel" user permission. But as you can assign a user group to be assigned to new registrations, you can create one that has control panel access.

Automatic administrator registration is available only for providers that can be restricted to an organization controlled by the site. Azure and Microsoft Entra require a specific tenant rather than `common`, `organizations`, or `consumers`. Salesforce also requires the expected organization ID in its provider settings.

If new accounts receive control panel access, through either a user group or automatic administrator registration, it is **highly** recommended you turn off [Force Activation](docs:get-started/configuration#forceactivate) and ensure your Craft User settings verify new registrations. Otherwise, accounts that are activated when they register receive that access as soon as they sign in.

:::danger
Please read the above carefully if you wish to enable control panel registration, so as not to compromise your install.
:::

## User Mapping
You can also populate the new Craft user's details from their social media profile. Commonly, you would pull in the user's first/last name, or even their avatar.

You can map the user's username, email, full name, first name, last name and photo, along with many text-based custom fields. Photos are downloaded from the provider.

:::warning
The bare-minimum mapping required is to map the user **email**. This is because Craft users require an email.
:::

Managing your user mapping is done via the provider settings.

![Social Login user field mapping settings](../../screenshots/social-login-field-mapping.png)

## User Matching
Social Login uses the provider's permanent account ID after the first successful login or explicit connection, so a later email change at the provider does not move the connection to another Craft user.

For the first login only, the default matching rule compares a provider-verified email with the Craft user email. You can instead configure the provider's stable ID as the source and a Craft attribute or custom field as the destination. Other provider profile fields cannot automatically select an existing Craft account; the user must sign in locally and use [Connecting](docs:feature-tour/connecting).

## User Groups
You can also select any default User Groups newly registered users should be included to. Social Login only assigns the groups you select here. Craft's **Default User Group** setting applies to Craft's own public registration, so select that group here too if new social users should be in it.

## Test a New Account

Use a provider account whose email does not already belong to a Craft user. Follow the login link from a logged-out browser, approve the provider request and return to the site. Check the new user in Craft: its email, mapped fields, group membership and activation status should match your settings.

Sign out and repeat with the same provider account. This should find the existing user rather than create another one. Test account connection separately while signed in, using [Connecting](docs:feature-tour/connecting); it should attach the provider to that user. These checks cover three different outcomes even though all three may visit the provider's authorisation screen.
