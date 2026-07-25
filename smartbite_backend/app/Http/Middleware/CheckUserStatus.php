<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    // Rejects requests from a Resigned staff member.
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->User_Status === 'Resigned') {
            abort(403, 'Your account has been deactivated. Please contact your manager.');
        }

        return $next($request);
    }
}
