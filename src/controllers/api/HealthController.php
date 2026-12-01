<?php

namespace portalium\site\controllers\api;

use portalium\rest\Controller;

/**
 * GET /site/health/status: liveness check for clients (the mobile app calls it before signing in). Needs no token.
 */
class HealthController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['except'] = ['status'];

        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'status' => ['GET', 'HEAD'],
        ];
    }

    public function actionStatus()
    {
        return [
            'status' => 'ok',
        ];
    }
}
