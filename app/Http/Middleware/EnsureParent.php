<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isParent()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Acesso restrito aos Pais.'], 403);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
