<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromSession
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Restore locale from session if it exists
        if (session()->has('CURRENT_LOCALE')) {
            $locale = session('CURRENT_LOCALE');
            app()->setLocale(substr($locale, 0, 2));
        }

        return $next($request);
    }
}
