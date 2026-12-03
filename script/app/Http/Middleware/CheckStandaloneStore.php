<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Auth;

class CheckStandaloneStore
{
    /**
     * Handle an incoming request for standalone store frontend.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // 1. If standalone store is explicitly ON, allow storefront access
        if (get_option('standalone_store_status') === 'on') {
            return $next($request);
        }

        // 2. If it's an AJAX / JSON request, return 403
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'status'  => 'error',
                'message' => __('Standalone store is currently unavailable.'),
            ], 403);
        }

        // 3. Standalone store is OFF: redirect visitor to the club's Booostr listing page
        $clubSlug = function_exists('tenant') ? trim((string) (tenant('id') ?? ''), '/') : '';

        if ($clubSlug !== '') {
            return redirect()->away('https://booostr.co/listing/' . $clubSlug . '/');
        }

        // Fallback if tenant slug is unavailable
        return redirect()->away('https://booostr.co');
    }
}

