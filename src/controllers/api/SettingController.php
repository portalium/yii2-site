<?php

namespace portalium\site\controllers\api;

use portalium\site\models\Setting;
use portalium\site\Module;
use Yii;
use yii\web\HttpException;
use portalium\user\models\User;
use portalium\site\models\SignupForm;
use portalium\site\models\LoginForm;
use portalium\rest\ActiveController as RestActiveController;
use portalium\site\models\Form;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;

class SettingController extends RestActiveController
{
    private const MAX_SETTINGS = 100;

    public $modelClass = 'portalium\site\models\Setting';
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        return $behaviors;
    }
    public function actions()
    {
        $actions = parent::actions();
        $actions['index']['dataFilter'] = [
            'class' => \yii\data\ActiveDataFilter::class,
            'searchModel' => $this->modelClass,
        ];
        $actions['index']['prepareDataProvider'] = function ($action) {
            if(!Yii::$app->user->can('siteAPISettingIndex'))
                throw new ForbiddenHttpException('You are not allowed to access this page.');

            $model = new $this->modelClass;
            $query = $model::find();
            $dataProvider = new \portalium\data\ActiveDataProvider([
                'query' => $query,
            ]);

            return $dataProvider;
        };
        return $actions;
    }

    /**
     * Access control for the inherited view/create/update/delete actions. checkAccess() was
     * previously empty, letting any user change settings (e.g. site::user_role) to escalate privileges.
     */
    public function checkAccess($action, $model = null, $params = [])
    {
        if ($action === 'index') {
            return;
        }
        $allowed = $action === 'view'
            ? Yii::$app->user->can('siteAPISettingIndex') || Yii::$app->user->can('siteWebSettingIndex')
            : Yii::$app->user->can('siteWebSettingUpdate');
        if (!$allowed) {
            throw new ForbiddenHttpException('You are not allowed to access this page.');
        }
    }

    protected function verbs()
    {
        return array_merge(parent::verbs(), [
            'privacy' => ['GET'],
            'support' => ['GET'],
            'app-info' => ['GET'],
            'settings' => ['GET', 'POST'],
        ]);
    }

    /**
     * privacy, support and app-info are open to every authenticated user (e.g. the mobile app),
     * unlike the admin-only CRUD actions above. checkAccess() is not called for them on purpose.
     */
    public function actionPrivacy()
    {
        return [
            'privacy_policy_url' => $this->getSettingValue('site::privacy_policy_url'),
        ];
    }

    public function actionSupport()
    {
        return [
            'support_url' => $this->getSettingValue('site::support_url'),
        ];
    }

    public function actionAppInfo()
    {
        return [
            'privacy_policy_url' => $this->getSettingValue('site::privacy_policy_url'),
            'support_url' => $this->getSettingValue('site::support_url'),
        ];
    }

    /**
     * GET or POST /site/setting/settings with settings = ["name", ...] (body, or query as an array or a
     * comma-separated list): the values of several settings at once, as name => value.
     *
     * Open to every signed-in user, so it only returns what the user may read: an administrator
     * (siteAPISettingIndex) any setting, everyone else the user preference settings (is_preference = 1) and the
     * names listed in the site module's $apiPublicSettings. Password-type settings are never returned. A name that
     * is not allowed or does not exist reads as null.
     */
    public function actionSettings()
    {
        $names = Yii::$app->request->getBodyParam('settings', Yii::$app->request->get('settings'));
        if (is_string($names)) {
            $names = explode(',', $names);
        }
        if (!is_array($names)) {
            throw new BadRequestHttpException('Null or empty settings param!');
        }
        $names = array_values(array_unique(array_filter(array_map(
            fn ($name) => is_string($name) ? trim($name) : '',
            $names
        ), fn ($name) => $name !== '')));
        if ($names === []) {
            throw new BadRequestHttpException('Null or empty settings param!');
        }
        if (count($names) > self::MAX_SETTINGS) {
            throw new BadRequestHttpException('At most ' . self::MAX_SETTINGS . ' settings can be read at once.');
        }

        $isAdmin = Yii::$app->user->can('siteAPISettingIndex');
        $public = (array) (Yii::$app->getModule('site')->apiPublicSettings ?? []);
        $settings = Setting::find()->where(['name' => $names])->indexBy('name')->all();

        $result = [];
        foreach ($names as $name) {
            $setting = $settings[$name] ?? null;
            $readable = $setting !== null
                && (int) $setting->type !== Form::TYPE_INPUTPASSWORD
                && ($isAdmin || (int) $setting->is_preference === 1 || in_array($name, $public, true));
            $result[$name] = $readable ? $this->getSettingValue($name) : null;
        }

        return $result;
    }

    private function getSettingValue($name)
    {
        try {
            $value = Yii::$app->setting->getValue($name);
        } catch (\Throwable $e) {
            Yii::warning("Setting '{$name}' could not be read: " . $e->getMessage(), __METHOD__);
            return null;
        }

        return ($value === '' || $value === null) ? null : $value;
    }
}
