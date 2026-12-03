<?php

namespace App\Providers;

use App\Services\Drafting\LocalRuleDrafter;
use App\Services\Drafting\OpenAiCompatibleDrafter;
use App\Services\Drafting\WorkflowDrafter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WorkflowDrafter::class, function ($app) {
            $driver = config('workflows.drafter');

            return $driver === 'http'
                ? $app->make(OpenAiCompatibleDrafter::class)
                : $app->make(LocalRuleDrafter::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
