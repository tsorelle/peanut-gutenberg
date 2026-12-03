<?php
/**
 * Created by PhpStorm.
 * User: Terry
 * Date: 3/9/2019
 * Time: 4:56 AM
 */

namespace Tops\mail;


use Tops\sys\TConfiguration;
use Tops\sys\TIniSettings;
use Tops\sys\TPath;
use function PHPUnit\Framework\fileExists;

class TMailgunConfiguration
{
    /**
     * @var TMailgunConfiguration
     */
    private static TMailgunConfiguration $instance;

    public bool $valid;
    public string $domain;
    public string $apikey;
    public string $webhookkey;
    public string $validationKey;
    public string $error = '';
    public bool $sendEnabled;
    public bool $validationsEnabled;
    public bool $smtpEnabled;
    public string $smtpUser;
    public string $smtpPwd;
    public array $options;

    public array $warnings = [];


    public static function GetSettings(): TMailgunConfiguration
    {
        if (!isset(self::$instance)) {
            $config = self::readIni();
            if (!$config->valid) {
                return $config; // try again later
            }
            self::$instance =  $config;
        }
        return self::$instance;
    }

    /**
     * @return TMailgunConfiguration
     */
    private static function readIni(): TMailgunConfiguration
    {

        // todo: add support for SMTP credentials

        $result = new TMailgunConfiguration;
        $result->options = [];
        $result->valid = false;
        $result->sendEnabled = false;
        if (!class_exists('Mailgun\Mailgun')) {
            $result->error = 'Mailgun API is not installed.';
            return $result;
        }

        $configPath = TPath::getConfigPath();
        $config = TIniSettings::Create('mailgun.ini',$configPath);
        if (!$config) {
            $result->error = 'Mailgun settings not found';
            return $result;
        }

        $result->sendEnabled = $config->getBoolean('send','settings',true);
        if (!$result->sendEnabled) {
            $result->warnings[] = 'Sending is disabled';
            return $result;
        }

        // $result->validationEnabled = $config->getBoolean('settings','validate',true);

        $value = $config->getValue('domain','settings');
        if (!$value) {
            $result->error = 'No domain in Mailgun settings.';
            return $result;
        }
        $result->domain = $value;

        $apikey = $config->getValue('apikey','settings');
        if ($apikey) {
            $result->warnings[] = 'Mailgun API key stored in config settings';
            $configPath = TPath::getConfigPath();
            if (!file_exists($configPath."/.htaccess")) {
                $result->warnings[] = 'NO .htaccess file in config directory: '.$configPath;
            }
            else {
                $result->warnings[] = 'Verify .htaccess file protection in config directory.';
            }
        }

        $account = $config->getValue('account','settings','default');
        if ($account === 'default') {
            $result->warnings[] = 'No Mailgun account specified';
        }
        $validationKey = $config->getValue('validationkey','settings');
        $secureConfig = TConfiguration::GetSecureSettings('mailgun.ini');
        if ($secureConfig) {
            $apikey = $secureConfig->getValue('apikey',$account,$apikey);
            $validationKey = $secureConfig->getValue('validationkey',$account,$validationKey);
            $result->webhookkey = $secureConfig->getValue('webhookkey', $account,
                // legacy versions use api key as webhook key
                $apikey);
        }
        else {
            $result->webhookkey = $config->getValue('webhookkey','settings',
                // legacy versions use api key as webhook key
                $apikey);
            $result->warnings[] = 'Mailgun secure settings file not found';
        }

        //$apikey = $config->getValue('apikey','settings');

        if (!($apikey || $validationKey)) {
            $result->error = 'No authentication keys in Mailgun settings';
            return $result;
        }

        $result->valid = true;
        if ($apikey)  {
            $result->apikey = $apikey;
            $result->sendEnabled = $config->getBoolean('send','settings',true);
        }
        if ($validationKey) {
            $result->validationKey = $validationKey;
            $result->validationsEnabled = $config->getBoolean('validate','settings',true);
        }

        $smtpUser = $config->getValue('smtp-user','settings');
        $smtpPwd  = $config->getValue('smtp-pwd','settings');
        if ($smtpUser && $smtpPwd) {
            $result->smtpUser = $smtpUser;
            $result->smtpPwd = $smtpPwd;
            $result->smtpEnabled = true;
        }

        $options = $config->getSection('options');
        $result->options = $options ? : [];

        return $result;
    }
}
