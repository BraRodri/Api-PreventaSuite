<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response as BaseResponse;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'                 => RoleMiddleware::class,
            'permission'           => PermissionMiddleware::class,
            'role_or_permission'   => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (BaseResponse $response, \Throwable $e, Request $request) {
            // SIN condiciones: siempre JSON
            $status  = $response->getStatusCode() ?: 500;
            $message = $e->getMessage() ?: 'Server Error';
            $errors  = null;

            if ($e instanceof ValidationException) {
                $status  = 422;
                $message = 'Validation failed';
                $errors  = $e->errors();
            } elseif ($e instanceof AuthenticationException) {
                $status  = 401;
                $message = 'Unauthenticated';
            } elseif ($e instanceof MethodNotAllowedHttpException) {
                $status  = 405;
                $message = 'Method Not Allowed';
            } elseif ($e instanceof NotFoundHttpException) {
                $status  = 404;
                $message = 'Not Found';
            }

            return response()->json([
                'status'  => $status,
                'message' => $message,
                'errors'  => $errors,
            ], $status, $response->headers->allPreserveCase());
        });
    })->create();
