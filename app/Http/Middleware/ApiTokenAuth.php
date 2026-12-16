<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');
        $token = str_starts_with($header, 'Bearer ')
            ? substr($header, 7)
            : ($request->header('X-API-TOKEN') ?: $request->query('api_token'));

        if (!$token) {
            return response()->json(['message' => 'Token autentikasi tidak ditemukan.'], 401);
        }

        $record = ApiToken::with('user')->where('token', hash('sha256', $token))->first();
        if (!$record || !$record->user) {
            return response()->json(['message' => 'Token tidak valid atau telah kedaluwarsa.'], 401);
        }

        $record->update(['last_used_at' => now()]);
        $request->setUserResolver(fn () => $record->user);
        auth()->setUser($record->user);

        return $next($request);
    }
}
