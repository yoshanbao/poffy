<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (['weather' => 30, 'starts' => 15] as $name => $perMinute) {
            RateLimiter::for($name, function (Request $request) use ($perMinute) {
                $player = $request->user()?->id ?? $request->session()->getId();
                return Limit::perMinute($perMinute)->by($player);
            });
        }

        RateLimiter::for('accounts', function (Request $request) {
            $email = $request->input('email');
            return [
                Limit::perMinute(6)->by($request->ip().'|'.(is_string($email) ? strtolower($email) : '')),
                Limit::perMinute(100)->by('network|'.$request->ip()),
            ];
        });
    }
}
