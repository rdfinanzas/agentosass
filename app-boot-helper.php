<?php

// Load essential functions helpers FIRST
if (file_exists(__DIR__ . '/app/Helpers/functions.php')) {
    require_once __DIR__ . '/app/Helpers/functions.php';
}

// Start of session if not already started (only during HTTP requests, not during autoload)
if (php_sapi_name() !== 'cli' && session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (! function_exists('changeAppLocale')) {
    function changeAppLocale($localeId = null, $localeConfig = null)
    {
        // define constants for locale
        if (! defined('LOCALE_DIR')) {
            define('LOCALE_DIR', base_path('locale'));
        }
        if (! $localeConfig) {
            $localeConfig = config('locale');
        }

        $availableLocale = (getAppSettings('translation_languages'));

        if (__isEmpty($availableLocale)) {
            $availableLocale = [];
        }

        $availableLocale['en'] = [
            'id' => 'en',
            'name' => 'English',
            'is_rtl' => false,
            'status' => true,
        ];

        $availableLocale[config('__tech.default_translation_language.id', 'en')] = configItem('default_translation_language');

        // Default locale from config
        $locale = config('app.locale', 'es');

        // PRIORITY 1: User explicitly changing language via parameter
        if ($localeId and array_key_exists($localeId, $availableLocale)) {
            $locale = $localeId;
            // set current locale in session (Laravel session)
            session(['CURRENT_LOCALE' => $locale]);
            // Set cookie for guests (expires in 30 days)
            if (!Auth::check()) {
                setcookie('app_locale', $locale, time() + (86400 * 30), '/');
            }

            // Save preferred locale to database for authenticated users
            if (Auth::check()) {
                $user = Auth::user();
                if ($user) {
                    try {
                        $user->preferred_locale = substr($locale, 0, 5);
                        $user->saveQuietly(); // Save without triggering events
                        \Log::info('Preferred locale saved for user:', [
                            'user_id' => $user->_id,
                            'locale' => $locale
                        ]);
                    } catch (\Exception $e) {
                        \Log::error('Failed to save preferred locale:', [
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            \Log::info('Locale changed to:', ['localeId' => $localeId, 'locale' => $locale]);
        }
        // PRIORITY 2: Authenticated user's preferred locale from database
        elseif (Auth::check() && !empty(Auth::user()->preferred_locale)) {
            $userLocale = Auth::user()->preferred_locale;
            if (array_key_exists($userLocale, $availableLocale)) {
                $locale = $userLocale;
                // Sync session with DB
                session(['CURRENT_LOCALE' => $locale]);
                \Log::info('Locale loaded from user DB:', ['locale' => $locale]);
            }
        }
        // PRIORITY 3: Cookie for guest users
        elseif (isset($_COOKIE['app_locale']) && array_key_exists($_COOKIE['app_locale'], $availableLocale)) {
            $locale = $_COOKIE['app_locale'];
            session(['CURRENT_LOCALE' => $locale]);
            \Log::info('Locale loaded from cookie:', ['locale' => $locale]);
        }
        // PRIORITY 4: Session
        elseif (session()->has('CURRENT_LOCALE')) {
            $locale = session('CURRENT_LOCALE');
            \Log::info('Locale restored from session:', ['locale' => $locale]);
        }
        // PRIORITY 5: Browser language detection
        elseif (isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) && function_exists('locale_accept_from_http')) {
            $userBrowserLocale = locale_accept_from_http($_SERVER['HTTP_ACCEPT_LANGUAGE']);
            if ($userBrowserLocale && array_key_exists($userBrowserLocale, $availableLocale)) {
                $locale = $userBrowserLocale;
                \Log::info('Locale detected from browser:', ['locale' => $locale]);
            }
        }
        // PRIORITY 6: App default locale (already set above)

        // define constant for current locale
        $direction = 'ltr';
        if (
            isset($availableLocale[$locale])
            and $availableLocale[$locale]['is_rtl'] == true
        ) {
            $direction = 'rtl';
        }
        $domain = 'messages';
        putenv('LC_ALL='.$locale.'.utf8');
        T_setlocale(LC_ALL, $locale.'.utf8');
        T_bindtextdomain($domain, LOCALE_DIR);
        T_bind_textdomain_codeset($domain, 'UTF-8');
        T_textdomain($domain);
        \Illuminate\Support\Facades\View::share('CURRENT_LOCALE_DIRECTION', $direction);

        // Only set locale if app is fully booted (translator service is available)
        if (app()->bound('translator')) {
            \App::setLocale(substr($locale, 0, 2));
        } else {
            // Set config directly instead of using the translator service
            config(['app.locale' => substr($locale, 0, 2)]);
        }

        \Carbon\Carbon::setLocale($locale, 'UTF-8');
        // reinit configs for translations
        config([
            '__tech' => require config_path('__tech.php'),
            '__settings' => require config_path('__settings.php'),
            '__vendor-settings' => require config_path('__vendor-settings.php'),
            'lw-plans' => require config_path('lw-plans.php'),
        ]);
    }
}
