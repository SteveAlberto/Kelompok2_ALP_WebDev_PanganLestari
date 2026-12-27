<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'UNAUTHENTICATED',
                    'message' => 'Silakan masuk terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $user->loadMissing('role');

        if (! $user->hasRole(...$roles)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'FORBIDDEN_ROLE',
                    'message' => 'Anda tidak memiliki akses untuk fitur ini.',
                ], 403);
            }

            return match ($user->roleName()) {
                'seller' => redirect()->route('seller.dashboard')->with('error', 'Halaman ini tidak tersedia untuk akun penjual.'),
                'admin' => redirect()->route('admin.reports')->with('error', 'Halaman ini tidak tersedia untuk akun admin.'),
                default => redirect()->route('catalog.index')->with('error', 'Anda tidak memiliki izin mengakses halaman tersebut.'),
            };
        }

        return $next($request);
    }
}
