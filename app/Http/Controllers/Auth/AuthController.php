<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Display login view.
     */
    public function loginPage()
    {
        return view('auth.login');
    }

    /**
     * Show login form (alias for loginPage).
     */
    public function showLoginForm()
    {
        return $this->loginPage();
    }

    /**
     * Authenticate user based on post form data.
     */
    public function login(Request $request)
    {
        return $this->processLogin($request);
    }

    /**
     * Authenticate user based on post form data.
     */
    public function processLogin(Request $request)
    {
        // Get raw input and decode if needed
        $email = $request->input('email');
        $password = $request->input('password');

        // Log for debugging (can be removed later)
        \Log::info('Login attempt', [
            'email' => $email,
            'has_password' => !empty($password),
            'all_input' => $request->all(),
            'raw_post' => $request->getContent(),
        ]);

        // Validate that fields are present
        if (empty($email) || empty($password)) {
            // If this is an AJAX request, return JSON
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'reaction' => 2,
                    'message' => __tr('Please provide email and password.'),
                    'show_message' => true,
                    'errors' => [
                        'email' => [__('validation.required', ['attribute' => 'email'])],
                        'password' => [__('validation.required', ['attribute' => 'password'])],
                    ],
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors([
                    'email' => __tr('Please provide email and password.'),
                    'password' => __tr('Please provide email and password.'),
                ]);
        }

        // Build credentials - try email first, then username
        $credentials = [
            'password' => $password,
        ];

        // Check if input is email
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $credentials['email'] = $email;
        } else {
            $credentials['username'] = $email;
        }

        $processReaction = $this->authService->login($credentials, $request->filled('remember'));

        // Check if login was successful (reaction_code == 1 means success)
        if (isset($processReaction['reaction_code']) && $processReaction['reaction_code'] === 1) {
            // Check if this is an AJAX request
            if ($request->ajax() || $request->wantsJson()) {
                // Determine redirect URL based on user role
                if (hasCentralAccess()) {
                    $redirectUrl = route('central.console');
                } elseif (hasVendorAccess()) {
                    $redirectUrl = route('vendor.console');
                } else {
                    $redirectUrl = route('home');
                }

                return response()->json([
                    'reaction' => 21, // Redirect reaction code
                    'message' => __tr('Login successful, redirecting...'),
                    'data' => [
                        'redirectUrl' => $redirectUrl,
                    ]
                ]);
            }

            // Redirect based on user role (non-AJAX)
            if (hasCentralAccess()) {
                return redirect()->route('central.console');
            } elseif (hasVendorAccess()) {
                return redirect()->route('vendor.console');
            } else {
                return redirect()->route('home');
            }
        }

        // Login failed - convert reaction_code to reaction for AJAX
        if ($request->ajax() || $request->wantsJson()) {
            $responseData = $processReaction;
            if (isset($responseData['reaction_code'])) {
                $responseData['reaction'] = $responseData['reaction_code'];
                unset($responseData['reaction_code']);
            }
            return response()->json($responseData);
        }

        return back()
            ->withInput()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Invalid credentials'),
            ]);
    }

    /**
     * Display password reset link request view.
     */
    public function forgotPasswordPage()
    {
        return view('auth.forgot-password');
    }

    /**
     * Show link request form (alias for forgotPasswordPage).
     */
    public function showLinkRequestForm()
    {
        return $this->forgotPasswordPage();
    }

    /**
     * Handle an incoming password reset link request.
     */
    public function sendResetLinkEmail(Request $request)
    {
        return $this->processForgotPasswordRequest($request);
    }

    /**
     * Handle an incoming password reset link request.
     */
    public function processForgotPasswordRequest(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $processReaction = $this->authService->sendPasswordResetLink($request->email);

        if ($processReaction['success']) {
            return redirect()->route('auth.login')
                ->with([
                    'success' => 'true',
                    'message' => __tr('Link sent successfully to reset password'),
                ]);
        }

        return back()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Something went wrong'),
            ]);
    }

    /**
     * Display password reset view.
     */
    public function resetPasswordPage(Request $request)
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Show reset form (alias for resetPasswordPage).
     */
    public function showResetForm(Request $request, $token = null)
    {
        return $this->resetPasswordPage($request);
    }

    /**
     * Handle an incoming new password request.
     */
    public function reset(Request $request)
    {
        return $this->processPasswordReset($request);
    }

    /**
     * Handle an incoming new password request.
     */
    public function processPasswordReset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|confirmed|min:8',
        ]);

        $processReaction = $this->authService->resetPassword($request->all());

        if ($processReaction['success']) {
            return redirect()->route('auth.login')
                ->with([
                    'success' => 'true',
                    'message' => __tr('Password reset successful, you can now login with new password.'),
                ]);
        }

        return back()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Something went wrong'),
            ]);
    }

    /**
     * Show the confirm password view.
     */
    public function confirmPasswordPage()
    {
        return view('auth.confirm-password');
    }

    /**
     * Confirm the user's password.
     */
    public function processConfirmPassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $processReaction = $this->authService->confirmPassword($request->all());

        if ($processReaction['success']) {
            return redirect()->intended(config('app.home_url', '/'));
        }

        return back()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Something went wrong'),
            ]);
    }

    /**
     * Show the simple registration view (email/password + social buttons).
     */
    public function registrationPage()
    {
        return view('auth.register-simple');
    }

    /**
     * Show registration form (alias for registrationPage).
     */
    public function showRegistrationForm()
    {
        return $this->registrationPage();
    }

    /**
     * Process simple registration (email/password only).
     * Stores data in session and redirects to complete registration.
     */
    public function registerSimple(Request $request)
    {
        if (!getAppSettings('enable_vendor_registration')) {
            return back()
                ->with([
                    'error' => 'true',
                    'message' => __tr('Vendor Registrations are closed now.'),
                ]);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6', 'confirmed'],
        ]);

        // Store email in session for complete registration
        session([
            'registration_email' => $data['email'],
            'registration_password' => $data['password'],
        ]);

        return redirect()->route('auth.register.complete');
    }

    /**
     * Show the complete registration form.
     */
    public function showCompleteRegistrationForm()
    {
        if (!session('registration_email') && !session('social_user')) {
            return redirect()->route('auth.register');
        }

        return view('auth.register-complete');
    }

    /**
     * Process complete registration (creates user, vendor, and credit).
     */
    public function registerComplete(Request $request)
    {
        if (!getAppSettings('enable_vendor_registration')) {
            return back()
                ->with([
                    'error' => 'true',
                    'message' => __tr('Vendor Registrations are closed now.'),
                ]);
        }

        // Check if coming from social login or email registration
        $isSocial = session('social_user') !== null;

        $data = $request->validate([
            'vendor_title' => ['required', 'string', 'max:255'],
            'username' => ['required', 'unique:users,username'],
            'first_name' => ['required'],
            'last_name' => ['required'],
            'mobile_number' => ['nullable'],
        ]);

        if ($isSocial) {
            // Social login flow
            $socialUser = session('social_user');
            $registrationData = array_merge($data, [
                'email' => $socialUser['email'],
                'password' => \Illuminate\Support\Str::random(16),
                'provider' => $socialUser['provider'],
                "{$socialUser['provider']}_id" => $socialUser['id'],
                'avatar' => $socialUser['avatar'],
                'plan' => 'free',
            ]);

            $processReaction = $this->authService->registerSocialUser($registrationData);

            if ($processReaction['success']) {
                session()->forget('social_user');
                return redirect()->route('vendor.console')
                    ->with([
                        'success' => 'true',
                        'message' => __tr('Your account has been created successfully'),
                    ]);
            }
        } else {
            // Email registration flow
            $email = session('registration_email');
            $password = session('registration_password');

            if (!$email || !$password) {
                return redirect()->route('auth.register');
            }

            $registrationData = array_merge($data, [
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
                'plan' => 'free',
            ]);

            $processReaction = $this->authService->register($registrationData);

            if ($processReaction['success']) {
                session()->forget(['registration_email', 'registration_password']);
                return redirect()->route('vendor.console')
                    ->with([
                        'success' => 'true',
                        'message' => __tr('Your account has been created successfully'),
                    ]);
            }
        }

        return back()
            ->withInput()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Something went wrong'),
            ]);
    }

    /**
     * Authenticate user based on post form data.
     */
    public function register(Request $request)
    {
        if (!getAppSettings('enable_vendor_registration')) {
            return back()
                ->with([
                    'error' => 'true',
                    'message' => __tr('Vendor Registrations are closed now.'),
                ]);
        }

        $data = $request->validate([
            'vendor_title' => ['required', 'string', 'max:255'],
            'username' => ['required', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6', 'confirmed'],
            'first_name' => ['required'],
            'last_name' => ['required'],
            'mobile_number' => ['nullable'],
            'plan' => ['nullable', 'in:free,plan_1,plan_2'],
        ]);

        $processReaction = $this->authService->register($data);

        if ($processReaction['success']) {
            // User is already logged in by AuthService, redirect to vendor console
            return redirect()->route('vendor.console')
                ->with([
                    'success' => 'true',
                    'message' => __tr('Your account has been created successfully'),
                ]);
        }

        return back()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Something went wrong'),
            ]);
    }

    /**
     * Activation Required For New Vendor Registration
     */
    public function activationRequiredRegister(Request $request)
    {
        $data = $request->validate([
            'vendor_title' => ['required', 'string', 'max:255'],
            'username' => ['required', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6', 'confirmed'],
            'first_name' => ['required'],
            'last_name' => ['required'],
            'mobile_number' => ['nullable'],
            'plan' => ['nullable', 'in:free,plan_1,plan_2'],
        ]);

        $data['status'] = 0;

        $processReaction = $this->authService->register($data);

        if ($processReaction['success']) {
            return redirect()->route('auth.login')
                ->with([
                    'success' => 'true',
                    'message' => __tr('Your account has been created successfully, to activate your account please check your email.'),
                ]);
        }

        return back()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Something went wrong'),
            ]);
    }

    /**
     * Account Activation Route
     */
    public function accountActivation(Request $request, $userUid)
    {
        if (!$request->hasValidSignature()) {
            abort(401);
        }

        $processReaction = $this->authService->activateAccount($userUid);

        if ($processReaction['success']) {
            return redirect()->route('auth.login')
                ->with([
                    'success' => 'true',
                    'message' => __tr('Your account has been activated successfully'),
                ]);
        }

        return redirect()->route('auth.login')
            ->with([
                'error' => 'true',
                'message' => __tr('Account Activation fail. Please try again later.'),
            ]);
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request)
    {
        $processReaction = $this->authService->logout();

        // Check if this is an AJAX request
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'reaction' => 21, // Redirect reaction code
                'message' => __tr('You have been logged out successfully'),
                'data' => [
                    'redirectUrl' => route('auth.login'),
                    'reloadPage' => true,
                ]
            ]);
        }

        return redirect()->route('auth.login')
            ->with([
                'success' => 'true',
                'message' => __tr('You have been logged out successfully'),
            ]);
    }

    /**
     * Display the email verification prompt.
     */
    public function verifyEmailView(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->intended(config('app.home_url', '/'))
            : view('auth.verify-email');
    }

    /**
     * Mark the authenticated user's email address as verified.
     */
    public function verifyEmail(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(config('app.home_url', '/?verified=1'));
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new \Illuminate\Auth\Events\Verified($request->user()));
        }

        return redirect()->intended(config('app.home_url', '/?verified=1'));
    }

    /**
     * Send a new email verification notification.
     */
    public function emailVerificationNotification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(config('app.home_url', '/'));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * Update password for authenticated user.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'old_password' => ['required', 'min:6'],
            'password' => ['required', 'min:6', 'confirmed', 'different:old_password'],
            'password_confirmation' => ['required', 'min:6'],
        ]);

        $processReaction = $this->authService->updatePassword($request->all());

        // Check if this is an AJAX request
        if ($request->ajax() || $request->wantsJson()) {
            // Convert reaction_code to reaction for frontend
            $responseData = $processReaction;
            if (isset($responseData['reaction_code'])) {
                $responseData['reaction'] = $responseData['reaction_code'];
                unset($responseData['reaction_code']);
            }
            return response()->json($responseData);
        }

        if ($processReaction['success']) {
            return back()->with([
                'success' => 'true',
                'message' => __tr('Password updated successfully'),
            ]);
        }

        return back()->with([
            'error' => 'true',
            'message' => $processReaction['message'] ?? __tr('Something went wrong'),
        ]);
    }
}
