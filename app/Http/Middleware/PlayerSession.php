<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlayerSession
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->session()->has('guest_id')) {
            $request->session()->put('guest_id', (string) Str::uuid());
        }

        return $next($request);
    }
}
