<?php

namespace portalium\site\components;

use Yii;
use portalium\components\Mailer as CoreMailer;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class Mailer extends CoreMailer
{
    public function init(): void
    {
        parent::init();
        $transport = [
            'class' => SmtpTransport::class,
            'host' => Yii::$app->setting->getValue('smtp::server'),
            'username' => Yii::$app->setting->getValue('smtp::username'),
            'password' => Yii::$app->setting->getValue('smtp::password'),
            'port' => Yii::$app->setting->getValue('smtp::port'),
            'encryption' => Yii::$app->setting->getValue('smtp::encryption'),
            'scheme' => 'smtp'
        ];

        $this->setTransport($transport);
    }
    public function send($message)
    {
        try {
            return parent::send($message);
        } catch (TransportExceptionInterface $e) {
            // Only the message: getDebug() would carry the SMTP AUTH exchange.
            Yii::error('SMTP send failed: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }
}
