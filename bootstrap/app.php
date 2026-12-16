<?php

use App\Http\Middleware\ModeratorSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['moderator' => ModeratorSession::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, ModeratorSession::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->expectsJson() && $request->routeIs('adverts.status')) {
                return response()->view('errors.transition', [
                    'messages' => $exception->validator->errors()->all(),
                    'advert' => $request->route('advert'),
                ], 422);
            }
        });
    })->create();
