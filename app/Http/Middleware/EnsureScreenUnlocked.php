<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureScreenUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) $request->session()->get('screen_locked', false)) {
            return $next($request);
        }

        if ($request->routeIs('screen-lock.lock', 'screen-lock.unlock')) {
            return $next($request);
        }

        if ($request->isMethodSafe()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'النظام مقفل. افتح القفل للمتابعة.'], 423);
        }

        return response('النظام مقفل. افتح القفل للمتابعة.', 423);
    }
}
