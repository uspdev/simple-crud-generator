<?php

namespace Uspdev\SimpleCrudGenerator;

use Illuminate\Support\ServiceProvider;
use Uspdev\SimpleCrudGenerator\Console\Commands\MakeCrudCommand;

class SimpleCrudGeneratorServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {$this->commands([
                MakeCrudCommand::class,
            ]);
        }
    }

    public function register(): void
    {
        //
    }
}