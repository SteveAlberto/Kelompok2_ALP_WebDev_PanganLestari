<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        $response = $next($request);

        if ($response instanceof JsonResponse && $response->getStatusCode() >= 400) {
            $data = $response->getData(true);

            if (is_array($data) && (($data['status'] ?? null) !== 'error')) {
                $defaultCode = match ($response->getStatusCode()) {
                    401 => 'UNAUTHENTICATED',
                    403 => 'FORBIDDEN',
                    404 => 'NOT_FOUND',
                    409 => 'CONFLICT',
                    422 => 'VALIDATION_ERROR',
                    429 => 'TOO_MANY_REQUESTS',
                    default => 'SERVER_ERROR',
                };

                $normalized = [
                    'status' => 'error',
                    'error_code' => $data['error_code'] ?? $defaultCode,
                    'message' => $data['message'] ?? 'Permintaan tidak dapat diproses.',
                ];

                if (isset($data['errors'])) {
                    $normalized['errors'] = $data['errors'];
                }

                $response->setData($normalized);
            }
        }

        return $response;
    }
}
