<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives the employee portal its own session cookie, separate from the admin panel.
 * It must run before StartSession.
 */
class UsePortalSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $cookie = (string) config('hr.portal_session_cookie', 'basma_portal_session');

        if ($cookie !== '') {
            config(['session.cookie' => $cookie]);
        }

        return $next($request);
    }
}
