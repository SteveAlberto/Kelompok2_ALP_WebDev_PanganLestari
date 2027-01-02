<?php

use App\Services\DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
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
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'UNAUTHENTICATED',
                    'message' => 'Silakan masuk terlebih dahulu.',
                ], 401);
            }

            return null;
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'TOO_MANY_REQUESTS',
                    'message' => 'Terlalu banyak percobaan. Silakan tunggu sebentar dan coba lagi.',
                ], 429, $e->getHeaders());
            }

            return null;
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'NOT_FOUND',
                    'message' => 'Alamat atau data yang diminta tidak ditemukan.',
                ], 404);
            }

            return null;
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'METHOD_NOT_ALLOWED',
                    'message' => 'Metode permintaan tidak diizinkan untuk alamat ini.',
                ], 405, $e->getHeaders());
            }

            return null;
        });

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'PAYLOAD_TOO_LARGE',
                    'message' => 'Ukuran data atau berkas yang dikirim terlalu besar.',
                ], 413);
            }

            return null;
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! ($request->is('api/*') || $request->expectsJson())) {
                return null;
            }

            if (
                $e instanceof AuthenticationException
                || $e instanceof AuthorizationException
                || $e instanceof ValidationException
                || $e instanceof DomainException
            ) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                if ($status === 413) {
                    return response()->json([
                        'status' => 'error',
                        'error_code' => 'PAYLOAD_TOO_LARGE',
                        'message' => 'Ukuran data atau berkas yang dikirim terlalu besar.',
                    ], 413);
                }
                if ($status === 503) {
                    return response()->json([
                        'status' => 'error',
                        'error_code' => 'SERVICE_UNAVAILABLE',
                        'message' => 'Layanan sedang dalam pemeliharaan. Silakan coba lagi sebentar lagi.',
                    ], 503, $e->getHeaders());
                }
                if ($status >= 500) {
                    return response()->json([
                        'status' => 'error',
                        'error_code' => 'SERVER_ERROR',
                        'message' => 'Terjadi gangguan pada server. Silakan coba lagi nanti.',
                    ], $status, $e->getHeaders());
                }

                return null;
            }

            return response()->json([
                'status' => 'error',
                'error_code' => 'SERVER_ERROR',
                'message' => 'Terjadi gangguan pada server. Silakan coba lagi nanti.',
            ], 500);
        });
    })->create();
