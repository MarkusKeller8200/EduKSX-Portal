<?php

namespace App\Http\Middleware;

use App\Support\Sprachen;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SpracheSetzen
{
    public function handle(Request $request, Closure $next): Response
    {
        Sprachen::apply($request);

        return $next($request);
    }
}
