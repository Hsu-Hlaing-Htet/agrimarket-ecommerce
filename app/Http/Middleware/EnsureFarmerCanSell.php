<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFarmerCanSell
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canSell(), 403, 'An active account, verified email, approved KYC and selling permission are required.');
        return $next($request);
    }
}
