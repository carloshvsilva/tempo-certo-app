<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole() || $this->app->runningUnitTests()) {
            return;
        }

        $lockFile = storage_path('app/installed_v3.lock');
        if (file_exists($lockFile)) {
            return;
        }

        try {
            if (!Schema::hasTable('currencies') || !Schema::hasTable('sessions') || !Schema::hasColumn('users', 'role') || !Schema::hasColumn('rewards', 'daily_max_minutes')) {
                Artisan::call('migrate', ['--force' => true]);
            }
            Artisan::call('db:seed', ['--class' => 'TimeBankSeeder', '--force' => true]);
            @file_put_contents($lockFile, now()->toIso8601String());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
