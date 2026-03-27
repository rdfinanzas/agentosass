<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Load php-gettext library for translation support (already exists in app/Libraries)
        if (file_exists(app_path('Libraries/php-gettext/gettext.inc'))) {
            require_once app_path('Libraries/php-gettext/gettext.inc');
        }

        // Load app-boot-helper which contains changeAppLocale function
        // This MUST be loaded after Laravel is fully initialized
        if (file_exists(base_path('app-boot-helper.php'))) {
            require_once base_path('app-boot-helper.php');
        }

        // Set locale based on query parameter or session
        if (function_exists('changeAppLocale')) {
            if (isset($_GET['lang']) and $_GET['lang']) {
                changeAppLocale($_GET['lang']);
            } else {
                changeAppLocale();
            }
        }

        return $next($request);
    }
}
