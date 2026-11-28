<?php
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

RedirectIfAuthenticated::redirectUsing(fn() => route('inicio'));
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Páginas de error con el estilo del sistema (403 y 404 siempre; 500 y 503 fuera de local)
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $codigo = $response->getStatusCode();
            $mostrar = in_array($codigo, [403, 404])
                || (in_array($codigo, [500, 503]) && ! app()->environment(['local', 'testing']));

            if ($mostrar) {
                return Inertia::render('Error', ['status' => $codigo])
                    ->toResponse($request)
                    ->setStatusCode($codigo);
            }

            return $response;
        });
    })->create();
