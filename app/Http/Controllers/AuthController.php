<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function store(LoginRequest $request)
    {
        [$column, $identity] = $request->identity();
        $key = 'moderator:'.hash('sha256', $identity.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, config('geek.login_attempts'))) {
            $left = RateLimiter::availableIn($key);
            $message = sprintf('Повторите вход через %d мин %02d сек.', intdiv($left, 60), $left % 60);

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429)->header('Retry-After', $left)
                : response()->view('login', ['lockMessage' => $message], 429)->header('Retry-After', $left);
        }

        $user = User::where($column, $identity)->first();
        $hash = $user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        if (! Hash::check($request->validated('password'), $hash) || ! $user || ! Gate::forUser($user)->allows('moderate')) {
            $decay = config('geek.login_minutes') * 60;
            if (RateLimiter::hit($key, $decay) === config('geek.login_attempts')) {
                RateLimiter::clear($key);
                RateLimiter::increment($key, $decay, config('geek.login_attempts'));
            }
            throw ValidationException::withMessages(['login' => LoginRequest::ERROR]);
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();

        return $request->expectsJson()
            ? response()->json(['id' => $user->id, 'csrf_token' => $request->session()->token()])
            : redirect()->route('home');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->noContent() : redirect()->route('login');
    }
}
