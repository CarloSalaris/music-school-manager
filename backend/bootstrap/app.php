<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Requests from the SPA's origin (SANCTUM_STATEFUL_DOMAINS) get the
        // session cookie and CSRF protection
        $middleware->statefulApi();

        // No login page here (Laravel's default redirects to route('login')):
        // a guest gets a 401, and the SPA shows its own login page
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The API never answers with an HTML error page
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));

        // Italian messages in the `error` key the frontend reads, instead of
        // Laravel's English `message` (which for a 404 names the model class)
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['error' => 'Sessione scaduta: accedi di nuovo.'], 401)
            : null);
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['error' => 'Non hai i permessi per questa operazione.'], 403)
            : null);
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['error' => 'Elemento non trovato.'], 404)
            : null);
        $exceptions->render(fn (ThrottleRequestsException $e, Request $request) => $request->is('api/*')
            ? response()->json(['error' => 'Troppi tentativi: riprova tra un minuto.'], 429, $e->getHeaders())
            : null);
    })->create();
