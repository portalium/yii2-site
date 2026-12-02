<?php

namespace portalium\site\helpers;

use Yii;

class Route
{
    /**
     * Absolute URL of a web page, also when called from the API app (mails and notifications sent by an API request).
     * Only the API app's own base path ('/api', '/<folder>/api') is removed; the host, the route and the parameters
     * are kept, so a host like "api.example.com" or a route containing "api" stays intact.
     */
    public static function createUrlWeb($route, $params = [])
    {
        $urlManager = Yii::$app->urlManager;
        $url = $urlManager->createAbsoluteUrl(array_merge([$route], $params));
        $baseUrl = rtrim($urlManager->getBaseUrl(), '/');

        if (substr($baseUrl, -4) !== '/api') {
            return $url;
        }

        $prefix = $urlManager->getHostInfo() . $baseUrl;
        $rest = substr($url, strlen($prefix));
        if (strpos($url, $prefix) !== 0 || ($rest !== '' && strpos('/?#', $rest[0]) === false)) {
            return $url;
        }

        return $urlManager->getHostInfo() . substr($baseUrl, 0, -4) . $rest;
    }
}
