<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ModeratorSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Gate::allows('moderate')) {
            return $next($request);
        }
        if ($request->user()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Требуется вход модератора.'], 401)
            : redirect()->route('login');
    }
}
