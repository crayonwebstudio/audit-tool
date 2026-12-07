<?php

namespace App\Http\Middleware;

use Closure;

// Crayonweb customisation: this app is an internal audit tool and must
// never be indexed by Google or any search engine.
class NoIndexMiddleware
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        if (method_exists($response, 'header')) {
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }
        return $response;
    }
}
