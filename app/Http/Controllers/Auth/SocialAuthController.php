<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\Auth;

class SocialAuthController extends Controller
{
    /**
     * Redirect to Google OAuth page.
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google OAuth callback.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleGoogleCallback(Request $request)
    {
        return $this->handleSocialCallback($request, 'google');
    }

    /**
     * Redirect to Facebook OAuth page.
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function redirectToFacebook()
    {
        return Socialite::driver('facebook')->redirect();
    }

    /**
     * Handle Facebook OAuth callback.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleFacebookCallback(Request $request)
    {
        return $this->handleSocialCallback($request, 'facebook');
    }

    /**
     * Handle social OAuth callback for any provider.
     *
     * @param Request $request
     * @param string $provider
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function handleSocialCallback(Request $request, string $provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->user();

            // Buscar usuario por provider ID
            $user = \App\Models\User::where("{$provider}_id", $socialUser->getId())
                ->first();

            if ($user) {
                // Usuario existe - login directo
                Auth::login($user);
                return redirect()->route('vendor.console');
            }

            // Buscar por email
            $existingUser = \App\Models\User::where('email', $socialUser->getEmail())
                ->first();

            if ($existingUser) {
                // Vincular cuenta social a usuario existente
                $existingUser->update([
                    "{$provider}_id" => $socialUser->getId(),
                    'avatar' => $socialUser->getAvatar(),
                    'provider' => $provider,
                ]);
                Auth::login($existingUser);
                return redirect()->route('vendor.console');
            }

            // Nuevo usuario - guardar datos en sesión y mostrar formulario completo
            $nameParts = explode(' ', $socialUser->getName(), 2);
            session([
                'social_user' => [
                    'provider' => $provider,
                    'id' => $socialUser->getId(),
                    'email' => $socialUser->getEmail(),
                    'name' => $socialUser->getName(),
                    'avatar' => $socialUser->getAvatar(),
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                ]
            ]);

            return redirect()->route('auth.register.complete');
        } catch (\Exception $e) {
            return redirect()->route('auth.login')
                ->with('error', 'Error al autenticar con ' . ucfirst($provider) . ': ' . $e->getMessage());
        }
    }
}
