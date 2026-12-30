<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HeadAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()->isHeadAdmin(), 403, 'Only the Head Admin can access this page.');
        return $next($request);
    }
}
