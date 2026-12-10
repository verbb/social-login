# Instagram
Follow the below steps to connect to the Instagram API.

Social Login uses Instagram API with Instagram Login, which only works with Instagram professional accounts (business or creator accounts). Personal Instagram accounts can't connect. Meta has retired the Instagram Basic Display API, so a Meta app set up with the **Instagram Basic Display** product needs the **Instagram** product added, and its Instagram app ID and secret entered in Social Login. Users then need to connect their Instagram account again.

### Connect to the Instagram API
1. Go to the <a href="https://developers.facebook.com/apps/" target="_blank">Meta for Developers</a> page.
1. Click the **Create App** button.
1. Select **I don’t want to connect a business portfolio yet.** and click the **Next** button.
1. Select **Other** and click the **Next** button.
1. Select **Business** and click the **Next** button.
1. Fill in the **App Name** and **App Contact Email**. The **Business Portfolio** is optional.

### Set Up Instagram Login
1. Once created, in the left-hand sidebar, click the **Add Product** button and click **Set up** for **Instagram**.
1. Select **API setup with Instagram login**.
1. Under **Set up Instagram business login**, click **Business login settings**.
1. For the **OAuth redirect URIs** setting, enter the value from the **Redirect URI** field in Social Login, and save the settings.
1. Navigate to **App Roles** → **Roles** in the left-hand sidebar.
1. Under the **Instagram Testers** section, click the **Add People** button and provide your Instagram account’s username(s).
    - Go to <a href="https://instagram.com/" target="_blank">Instagram</a> and login to the account you just invited.
    - Navigate to **Settings** → **Website permissions** → **Apps and Websites**.
    - Under the **Tester Invites** tab, accept the invitation.
1. Back in the **Instagram** product, copy the **Instagram app ID** and paste in the **Client ID** field in Social Login.
1. Copy the **Instagram app secret** and paste in the **Client Secret** field in Social Login.

The Instagram app ID and secret are different from the Meta app's **App ID** and **App Secret** under **App Settings** → **Basic**, so make sure you copy them from the **Instagram** product.

While your app is in development mode, only the Instagram testers you've added can connect. To let any Instagram professional account connect, complete Meta's App Review for the `instagram_business_basic` permission and switch the **App Mode** to **Live**.

### Login and Registration
Instagram can't be used to login or register an account. It can be used to [connect](docs:feature-tour/connecting) user accounts, but it requires an existing Craft user to link it to.
