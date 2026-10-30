<?php

namespace OctopusTeam\Waapi\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use OctopusTeam\Waapi\WaapiServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app)
    {
        return [
            WaapiServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('waapi.app_url', 'https://waapi.octopusteam.net/api/create-message');
        $app['config']->set('waapi.app_key', 'test_app_key');
        $app['config']->set('waapi.auth_key', 'test_auth_key');
        $app['config']->set('waapi.webhook.enabled', true);
        $app['config']->set('waapi.webhook.auto_register', false);
    }
}
