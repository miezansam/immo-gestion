<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastLogin
{
    /**
     * Met à jour la dernière activité au plus une fois toutes les 5 minutes,
     * pour éviter une écriture en base à chaque requête.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();

        if ($user && (! $user->last_login || $user->last_login->lt(now()->subMinutes(5)))) {
            $user->forceFill(['last_login' => now()])->saveQuietly();
        }

        return $response;
    }
}
