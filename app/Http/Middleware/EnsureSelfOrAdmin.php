<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSelfOrAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $id = $request->route('id');

        if ($user->role === UserRole::Admin || (string) $user->id === (string) $id) {
            return $next($request);
        }

        return response()->json(['message' => 'Forbidden.'], 403);
    }
}
