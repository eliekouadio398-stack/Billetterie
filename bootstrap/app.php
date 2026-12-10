<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $isValidationError = $exception instanceof ValidationException;
            $status = match (true) {
                $isValidationError => 422,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                $exception instanceof HttpResponseException => $exception->getResponse()->getStatusCode(),
                $exception instanceof AuthenticationException => 401,
                default => 500,
            };

            [$errorType, $title, $detail] = match ($status) {
                401 => ['unauthorized', 'Non authentifié', 'Une authentification est requise pour accéder à cette ressource.'],
                403 => ['forbidden', 'Accès interdit', 'Vous n’êtes pas autorisé à accéder à cette ressource.'],
                404 => ['not-found', 'Ressource introuvable', 'La ressource demandée est introuvable.'],
                405 => ['method-not-allowed', 'Méthode non autorisée', 'La méthode HTTP utilisée n’est pas autorisée pour cette ressource.'],
                422 => ['validation-error', 'Erreur de validation', 'Les données fournies sont invalides.'],
                429 => ['too-many-requests', 'Trop de requêtes', 'Le nombre de requêtes autorisé a été dépassé.'],
                500 => ['internal-server-error', 'Erreur interne', 'Une erreur interne est survenue.'],
                default => ["http-error-{$status}", 'Erreur HTTP', 'La requête n’a pas pu être traitée.'],
            };

            $problem = [
                'type' => "https://api.tickethub.test/errors/{$errorType}",
                'title' => $title,
                'status' => $status,
                'detail' => $detail,
            ];

            if ($isValidationError) {
                $problem['errors'] = $exception->errors();
            }

            return response()->json($problem, $status, ['Content-Type' => 'application/problem+json']);
        });
    })->create();
