<?php
/**
 * Created by PhpStorm.
 * User: Terry
 * Date: 9/12/2017
 * Time: 10:01 AM
 */

namespace PeanutTest\scripts;


use Tops\mail\TMailgunConfiguration;

class MailgunconfigTest extends TestScript
{

    public function execute()
    {
        $mailgunSettings = TMailgunConfiguration::GetSettings();
        $actual = $mailgunSettings->sendEnabled;
        print $actual ? 'Enabled' : 'Disabled';
        print "\nVerifing configuration security\n";
        $siteDomain = \Tops\sys\TWebSite::GetDomain();
        print " for $siteDomain\n";
        $this->assert(!empty($actual),'No mailgun settings found.');
        foreach ($mailgunSettings->warnings as $warning) {
            print 'WARNING: '.$warning."\n";
        }
    }
}