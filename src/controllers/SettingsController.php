<?php
namespace verbb\sociallogin\controllers;

use verbb\sociallogin\SocialLogin;
use verbb\sociallogin\models\Settings;

use Craft;
use craft\web\Controller;

use yii\web\Response;

class SettingsController extends Controller
{
    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $this->requireCpRequest();

        // Locked environments may inspect plugin settings, but only writable environments may change them.
        $this->requireAdmin($action->id !== 'index');

        return true;
    }

    public function actionIndex(): Response
    {
        $settings = SocialLogin::$plugin->getSettings();

        return $this->renderTemplate('social-login/settings', [
            'settings' => $settings,
        ]);
    }

    public function actionSaveSettings(): ?Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();

        /* @var Settings $settings */
        $settings = SocialLogin::$plugin->getSettings();
        $settings->setAttributes($request->getParam('settings'), false);

        // Ensure we don't override provider settings
        $settings->providers = SocialLogin::$plugin->getSettings()->getProviderSettings();

        if (!$settings->validate()) {
            Craft::$app->getSession()->setError(Craft::t('social-login', 'Couldn’t save settings.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'settings' => $settings,
            ]);

            return null;
        }

        $pluginSettingsSaved = Craft::$app->getPlugins()->savePluginSettings(SocialLogin::$plugin, $settings->toArray());

        if (!$pluginSettingsSaved) {
            Craft::$app->getSession()->setError(Craft::t('social-login', 'Couldn’t save settings.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'settings' => $settings,
            ]);

            return null;
        }

        Craft::$app->getSession()->setNotice(Craft::t('social-login', 'Settings saved.'));

        return $this->redirectToPostedUrl();
    }

}
