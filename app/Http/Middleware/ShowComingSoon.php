<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShowComingSoon
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('testing')) {
            return $next($request);
        }

        if ($request->query('bypass') === 'yes') {
            $request->session()->put('coming_soon_bypass', true);
        }

        if ($request->session()->get('coming_soon_bypass') === true) {
            return $next($request);
        }

        return response()->view('coming-soon', [], Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
