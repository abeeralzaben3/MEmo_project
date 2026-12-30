<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || ! $this->app->environment('local')
            || ! $this->app->runningInConsole() || ($_SERVER['argv'][1] ?? '') !== 'serve'
            || config('memo.livekit.url') !== 'ws://127.0.0.1:7880') {
            return;
        }

        $script = str_replace("'", "''", base_path('scripts/watch-local-media.cjs'));
        $command = "Start-Process -FilePath 'node' -ArgumentList @('\"".$script."\"', '".getmypid()."') -WindowStyle Hidden";
        $process = proc_open(['powershell.exe', '-NoProfile', '-Command', $command], [
            0 => ['file', 'NUL', 'r'],
            1 => ['file', 'NUL', 'a'],
            2 => ['file', storage_path('logs/media-watch-start.log'), 'a'],
        ], $pipes);
        if (is_resource($process)) {
            proc_close($process);
        }
    }
}
