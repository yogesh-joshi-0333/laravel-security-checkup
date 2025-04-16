<?php

namespace SecurityCheckup;

use Illuminate\Support\ServiceProvider;
use SecurityCheckup\Commands\SecurityCheckupCommand;

class SecurityCheckupServiceProvider extends ServiceProvider
{
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SecurityCheckupCommand::class,
            ]);
        }

        $this->publishes([
            __DIR__ . '/../config/security-checkup.php' => config_path('security-checkup.php'),
        ], 'security-checkup-config');
    }

    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/security-checkup.php',
            'security-checkup'
        );
    }
}
