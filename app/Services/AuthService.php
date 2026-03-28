<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\LoginLog;

class AuthService
{
    /**
     * Authenticate user based on credentials.
     *
     * @param array $credentials
     * @param bool $remember
     * @return array
     */
    public function login(array $credentials, $remember = false): array
    {
        try {
            // Extract email/username and password
            $password = $credentials['password'];
            $emailOrUsername = null;

            if (isset($credentials['email'])) {
                $emailOrUsername = $credentials['email'];
            } elseif (isset($credentials['username'])) {
                $emailOrUsername = $credentials['username'];
            } elseif (isset($credentials['mobile_number'])) {
                $emailOrUsername = $credentials['mobile_number'];
            }

            // Find user by email, username, or mobile number
            $user = null;
            if (filter_var($emailOrUsername, FILTER_VALIDATE_EMAIL)) {
                $user = User::where('email', $emailOrUsername)->first();
            } elseif (is_numeric($emailOrUsername)) {
                $user = User::where('mobile_number', $emailOrUsername)->first();
            } else {
                $user = User::where('username', $emailOrUsername)->first();
            }

            if (! $user) {
                return [
                    'reaction' => false,
                    'reaction_code' => 2,
                    'message' => __tr('Invalid credentials'),
                    'show_message' => true,
                ];
            }

            // Verify password
            if (! Hash::check($password, $user->password)) {
                return [
                    'reaction' => false,
                    'reaction_code' => 2,
                    'message' => __tr('Invalid credentials'),
                    'show_message' => true,
                ];
            }

            // Ensure vendor user has a vendor and subscription (for existing users without one)
            if ($user->user_roles__id == 2 && empty($user->vendors__id)) {
                $this->ensureVendorForUser($user);
            }

            // Logout any existing user first to prevent session conflicts
            if (Auth::check()) {
                \Log::info('Logging out existing user before login', [
                    'existing_user_id' => Auth::id(),
                    'new_user_id' => $user->_id,
                ]);
                // Clear any cached user auth info
                Cache::forget('flash_cache_user_auth_info');
                Auth::logout();
                session()->invalidate();
                session()->regenerateToken();
            }

            // Clear any cached user auth info before new login
            Cache::forget('flash_cache_user_auth_info');

            // Login the user
            Auth::login($user, $remember);

            // Load user's preferred locale if saved
            $localeToLoad = null;
            if (!empty($user->preferred_locale)) {
                $localeToLoad = $user->preferred_locale;
            }
            // For vendors, check if they have a default_language configured
            elseif ($user->user_roles__id == 2 || $user->user_roles__id == 3) { // Vendor or Vendor User
                $vendorDefaultLanguage = getVendorSettings('default_language');
                if (!empty($vendorDefaultLanguage)) {
                    $localeToLoad = $vendorDefaultLanguage;
                    // Sync with user's preferred_locale for future logins
                    try {
                        $user->preferred_locale = $vendorDefaultLanguage;
                        $user->saveQuietly();
                    } catch (\Exception $e) {
                        \Log::error('Failed to sync vendor locale:', [
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            if (!empty($localeToLoad)) {
                changeAppLocale($localeToLoad);
                \Log::info('User preferred locale loaded:', [
                    'user_id' => $user->_id,
                    'locale' => $localeToLoad,
                    'source' => !empty($user->preferred_locale) ? 'user_db' : 'vendor_settings'
                ]);
            }

            // Log successful login
            \Log::info('User logged in successfully', [
                'user_id' => $user->_id,
                'email' => $user->email,
                'name' => $user->full_name,
                'role' => $user->user_roles__id,
                'auth_check' => Auth::check(),
                'auth_id' => Auth::id(),
                'preferred_locale' => $user->preferred_locale ?? null,
            ]);

            // Check user status
            if ($user->status != 1) {
                Auth::logout();
                return [
                    'reaction' => false,
                    'reaction_code' => 2,
                    'message' => __tr('Your account is inactive'),
                    'show_message' => true,
                ];
            }

            // Store login log
            LoginLog::create([
                'user_id' => $user->_id,
                'email' => $user->email,
                'role' => $user->user_roles__id,
                'ip_address' => request()->ip(),
            ]);

            return [
                'reaction' => true,
                'reaction_code' => 1,
                'message' => __tr('Welcome, you are logged in successfully.'),
                'show_message' => true,
            ];
        } catch (\Exception $e) {
            return [
                'reaction' => false,
                'reaction_code' => 2,
                'message' => __tr('Login failed: ') . $e->getMessage(),
                'show_message' => true,
            ];
        }
    }

    /**
     * Register a new user with vendor and initial credit.
     *
     * @param array $data
     * @return array
     */
    public function register(array $data): array
    {
        try {
            // Determine the selected plan (default to 'free')
            $selectedPlan = $data['plan'] ?? 'free';

            // Create Vendor first
            $vendor = \App\Models\Vendor::create([
                'title' => $data['vendor_title'] ?? 'My Business',
                'slug' => \Illuminate\Support\Str::slug($data['vendor_title'] ?? 'My Business') . '-' . time(),
                'status' => 1,
            ]);

            // Create User linked to Vendor
            $user = User::create([
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'first_name' => $data['first_name'] ?? '',
                'last_name' => $data['last_name'] ?? '',
                'mobile_number' => $data['mobile_number'] ?? null,
                'user_roles__id' => $data['role_id'] ?? 2, // Vendor role
                'vendors__id' => $vendor->_id,
                'status' => $data['status'] ?? 1,
            ]);

            // Initialize default vendor settings
            $this->initializeDefaultVendorSettings($vendor->_id);

            // Create initial credit of $5 for the vendor
            $vendorCreditService = app(\App\Services\VendorCreditService::class);
            $vendorCreditService->addCredit(
                $vendor,
                5.00, // $5 de crédito inicial (Free tier)
                'registration_bonus',
                'Crédito de bienvenida por registro',
                ['registration' => true, 'plan' => $selectedPlan]
            );

            Auth::login($user);

            return [
                'success' => true,
                'data' => [
                    'user' => $user,
                    'vendor' => $vendor,
                    'plan' => $selectedPlan,
                ],
                'message' => 'Registration successful.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Initialize default vendor settings.
     *
     * @param int $vendorId
     * @return void
     */
    protected function initializeDefaultVendorSettings(int $vendorId): void
    {
        $defaultSettings = [
            ['vendors__id' => $vendorId, 'name' => 'enable_ai_agents', 'value' => '1'],
            ['vendors__id' => $vendorId, 'name' => 'default_language', 'value' => 'es'],
            ['vendors__id' => $vendorId, 'name' => 'timezone', 'value' => 'America/Argentina/Buenos_Aires'],
        ];

        foreach ($defaultSettings as $setting) {
            \App\Models\VendorSettings::firstOrCreate($setting);
        }
    }

    /**
     * Register a new user from social login.
     *
     * @param array $data
     * @return array
     */
    public function registerSocialUser(array $data): array
    {
        try {
            $provider = $data['provider'];
            $providerId = $data["{$provider}_id"];

            // Create Vendor first
            $vendor = \App\Models\Vendor::create([
                'title' => $data['vendor_title'] ?? 'My Business',
                'slug' => \Illuminate\Support\Str::slug($data['vendor_title'] ?? 'My Business') . '-' . time(),
                'status' => 1,
            ]);

            // Create User linked to Vendor
            $user = User::create([
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'first_name' => $data['first_name'] ?? '',
                'last_name' => $data['last_name'] ?? '',
                'mobile_number' => $data['mobile_number'] ?? null,
                'user_roles__id' => 2, // Vendor role
                'vendors__id' => $vendor->_id,
                'status' => 1,
                $provider . '_id' => $providerId,
                'avatar' => $data['avatar'] ?? null,
                'provider' => $provider,
            ]);

            // Initialize default vendor settings
            $this->initializeDefaultVendorSettings($vendor->_id);

            // Create initial credit of $5
            $vendorCreditService = app(\App\Services\VendorCreditService::class);
            $vendorCreditService->addCredit(
                $vendor,
                5.00,
                'registration_bonus',
                'Crédito de bienvenida por registro',
                ['registration' => true, 'provider' => $provider]
            );

            Auth::login($user);

            return [
                'success' => true,
                'data' => [
                    'user' => $user,
                    'vendor' => $vendor,
                ],
                'message' => 'Registration successful.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Logout the current user.
     *
     * @return array
     */
    public function logout(): array
    {
        try {
            // Get user info before logout for logging
            $user = Auth::user();
            \Log::info('User logout', [
                'user_id' => $user?->_id,
                'email' => $user?->email,
            ]);

            // Clear any cached user auth info to prevent showing wrong data to next user
            Cache::forget('flash_cache_user_auth_info');

            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();

            // Clear all session data
            session()->flush();

            return [
                'reaction' => true,
                'reaction_code' => 1,
                'message' => __tr('Logged out successfully.'),
                'show_message' => true,
            ];
        } catch (\Exception $e) {
            return [
                'reaction' => false,
                'reaction_code' => 2,
                'message' => __tr('Logout failed: ') . $e->getMessage(),
                'show_message' => true,
            ];
        }
    }

    /**
     * Send password reset link.
     *
     * @param string $email
     * @return array
     */
    public function sendPasswordResetLink(string $email): array
    {
        try {
            $status = Password::sendResetLink(['email' => $email]);

            if ($status === Password::RESET_LINK_SENT) {
                return [
                    'success' => true,
                    'message' => 'Password reset link sent successfully.',
                ];
            }

            return [
                'success' => false,
                'message' => 'Unable to send reset link.',
                'status' => 400,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to send reset link: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Reset user password.
     *
     * @param array $credentials
     * @return array
     */
    public function resetPassword(array $credentials): array
    {
        try {
            $status = Password::reset($credentials, function ($user, $password) {
                $user->password = Hash::make($password);
                $user->setRememberToken(Str::random(60));
                $user->save();

                event(new PasswordReset($user));
            });

            if ($status === Password::PASSWORD_RESET) {
                return [
                    'success' => true,
                    'message' => 'Password reset successfully.',
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to reset password.',
                'status' => 400,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Password reset failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Update user password.
     *
     * @param array $data
     * @return array
     */
    public function updatePassword(array $data): array
    {
        try {
            $user = Auth::user();

            if (! Hash::check($data['current_password'], $user->password)) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect.',
                    'status' => 400,
                ];
            }

            $user->update(['password' => Hash::make($data['password'])]);

            return [
                'success' => true,
                'message' => 'Password updated successfully.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Password update failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Activate user account.
     *
     * @param string $userUid
     * @return array
     */
    public function activateAccount(string $userUid): array
    {
        try {
            $user = User::where('_uid', $userUid)->first();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found.',
                    'status' => 404,
                ];
            }

            $user->status = 1;
            $user->email_verified_at = now();
            $user->save();

            return [
                'success' => true,
                'message' => 'Account activated successfully.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Account activation failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Get user auth info.
     *
     * @param User $user
     * @return array
     */
    private function getUserAuthInfo(User $user): array
    {
        return [
            'id' => $user->_id,
            'uuid' => $user->_uid ?? null,
            'role_id' => $user->user_roles__id,
            'email' => $user->email,
            'username' => $user->username,
            'full_name' => $user->full_name,
            'status' => $user->status,
        ];
    }

    /**
     * Confirm user password.
     *
     * @param array $data
     * @return array
     */
    public function confirmPassword(array $data): array
    {
        try {
            $user = Auth::user();

            if (! Hash::check($data['password'], $user->password)) {
                return [
                    'success' => false,
                    'message' => 'Password is incorrect.',
                    'status' => 400,
                ];
            }

            session()->put('password_confirmed_at', time());

            return [
                'success' => true,
                'message' => 'Password confirmed.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Password confirmation failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Ensure user has a vendor and credit (for existing users)
     * Called during login for vendor users without vendors__id
     *
     * @param User $user
     * @return void
     */
    protected function ensureVendorForUser(User $user): void
    {
        try {
            // Check if user already has a vendor
            if (!empty($user->vendors__id)) {
                return;
            }

            // Create Vendor with default name from user
            $vendorTitle = trim($user->first_name . ' ' . $user->last_name . "'s Business");
            if (empty(trim($user->first_name . $user->last_name))) {
                $vendorTitle = 'My Business';
            }

            $vendor = \App\Models\Vendor::create([
                'title' => $vendorTitle,
                'slug' => \Illuminate\Support\Str::slug($vendorTitle) . '-' . time(),
                'status' => 1,
            ]);

            // Create initial credit of $5 for the vendor
            $vendorCreditService = app(\App\Services\VendorCreditService::class);
            $vendorCreditService->addCredit(
                $vendor,
                5.00,
                'registration_bonus',
                'Crédito de bienvenida para usuario existente',
                ['registration' => true, 'existing_user' => true]
            );

            // Update user with vendor ID
            $user->vendors__id = $vendor->_id;
            $user->saveQuietly(); // Save without firing events

            // Initialize default vendor settings
            $this->initializeDefaultVendorSettings($vendor->_id);

            \Log::info('Vendor and credit created for existing user', [
                'user_id' => $user->_id,
                'vendor_id' => $vendor->_id,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create vendor for existing user', [
                'user_id' => $user->_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}