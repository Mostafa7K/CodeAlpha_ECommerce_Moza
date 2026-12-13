<?php

use App\Http\Controllers\ProductImageController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Uploaded product images, served from the database outside the web
        // group: no session or cookies, so browsers can cache them.
        then: function () {
            Route::get('/media/products/{id}', [ProductImageController::class, 'show'])
                ->whereUuid('id')
                ->name('products.image');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render terminates HTTPS at its proxy; trust it so URLs and secure
        // cookies use https.
        $middleware->trustProxies(at: '*');
        // The login page sends people back to ?redirect= after signing in.
        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route('login', ['redirect' => $request->getRequestUri()]));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
