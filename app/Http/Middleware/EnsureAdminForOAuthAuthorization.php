<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminForOAuthAuthorization
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('passport.authorizations.authorize', 'passport.authorizations.approve')) {
            $user = $request->user(config('passport.guard'));

            if ($user !== null) {
                abort_unless($user->role === 'Admin', 403);
            }
        }

        return $next($request);
    }
}
