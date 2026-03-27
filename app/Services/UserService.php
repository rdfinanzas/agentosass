<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserService
{
    /**
     * Get user profile.
     */
    public function getProfile(): array
    {
        try {
            $user = Auth::user()->load('role', 'vendor');

            return [
                'success' => true,
                'data' => $user,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Update user profile.
     */
    public function updateProfile(array $data): array
    {
        try {
            $user = Auth::user();

            $user->update([
                'first_name' => $data['first_name'] ?? $user->first_name,
                'last_name' => $data['last_name'] ?? $user->last_name,
                'email' => $data['email'] ?? $user->email,
                'mobile_number' => $data['mobile_number'] ?? $user->mobile_number,
                'username' => $data['username'] ?? $user->username,
            ]);

            if (!empty($data['password'])) {
                $user->update([
                    'password' => Hash::make($data['password']),
                ]);
            }

            return [
                'success' => true,
                'data' => $user->fresh(),
                'message' => 'Profile updated successfully.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update profile: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Get users datatable.
     */
    public function getDatatable($perPage = 15): array
    {
        try {
            $users = \App\Models\User::with(['role', 'vendor'])
                ->orderBy('_id', 'desc')
                ->paginate($perPage);

            return [
                'success' => true,
                'data' => $users->items(),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Delete user.
     */
    public function delete($userId): array
    {
        try {
            $user = \App\Models\User::findOrFail($userId);
            $user->delete();

            return [
                'success' => true,
                'message' => 'User deleted successfully.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to delete user: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Process profile update request.
     */
    public function processUpdateProfile($requestData): array
    {
        try {
            $user = Auth::user();

            $updateData = [
                'first_name' => $requestData['first_name'],
                'last_name' => $requestData['last_name'],
                'mobile_number' => $requestData['mobile_number'],
                'email' => $requestData['email'],
            ];

            $user->update($updateData);

            return [
                'success' => true,
                'message' => __tr('Your Profile has been updated successfully'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => __tr('Failed to update profile') . ': ' . $e->getMessage(),
            ];
        }
    }

    /**
     * User datatable source.
     */
    public function prepareUserDataTableSource(): array
    {
        try {
            $vendorId = getVendorId();

            $users = \App\Models\User::where('vendors__id', $vendorId)
                ->with(['role'])
                ->orderBy('_id', 'desc')
                ->get()
                ->map(function ($user) {
                    return [
                        '_id' => $user->_id,
                        '_uid' => $user->_uid,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'mobile_number' => $user->mobile_number,
                        'status' => $user->status == 0 ? 'Inactive' : configItem('status_codes', $user->status),
                        'user_roles__id' => $user->user_roles__id,
                        'user_role' => $user->role ? $user->role->title : '',
                        'created_at' => formatDate($user->created_at),
                    ];
                });

            return [
                'success' => true,
                'data' => $users,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * User delete process.
     */
    public function processUserDelete($userIdOrUid): array
    {
        try {
            $user = \App\Models\User::where(function ($query) use ($userIdOrUid) {
                $query->where('_id', $userIdOrUid)
                    ->orWhere('_uid', $userIdOrUid);
            })->first();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => __tr('User not found'),
                ];
            }

            $vendorId = getVendorId();

            if ($user->vendors__id != $vendorId) {
                return [
                    'success' => false,
                    'message' => __tr('Invalid user'),
                ];
            }

            $user->delete();

            return [
                'success' => true,
                'message' => __tr('User deleted successfully'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => __tr('Failed to delete User'),
            ];
        }
    }

    /**
     * User create process.
     */
    public function processUserCreate($inputData): array
    {
        try {
            $vendorId = getVendorId();

            $vendorPlanDetails = vendorPlanDetails('system_users', \App\Models\User::where('vendors__id', $vendorId)->count(), $vendorId);
            if (!$vendorPlanDetails['is_limit_available']) {
                return [
                    'success' => false,
                    'message' => $vendorPlanDetails['message'],
                ];
            }

            $inputData['status'] = 1;
            $inputData['user_roles__id'] = 3;
            $inputData['vendors__id'] = $vendorId;
            $inputData['permissions'] = $inputData['permissions'] ?? [];

            $permissions = [];
            foreach (getListOfPermissions() as $permissionKey => $permission) {
                if (array_key_exists($permissionKey, $inputData['permissions'])) {
                    $permissions[$permissionKey] = 'allow';
                } else {
                    $permissions[$permissionKey] = 'deny';
                }
            }
            $inputData['permissions'] = $permissions;

            DB::beginTransaction();

            $newUser = \App\Models\User::create($inputData);

            if ($newUser) {
                DB::commit();
                return [
                    'success' => true,
                    'data' => $newUser,
                    'message' => __tr('User created'),
                ];
            }

            DB::rollBack();
            return [
                'success' => false,
                'message' => __tr('Failed to create user'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process login as for Team Member.
     */
    public function processLoginAs($userIdOrUid): array
    {
        try {
            if (isDemo() and isDemoVendorAccount()) {
                return [
                    'success' => false,
                    'message' => __tr('Functionality is disabled for demo'),
                ];
            }

            $vendorId = getVendorId();
            $user = \App\Models\User::where(function ($query) use ($userIdOrUid) {
                $query->where('_id', $userIdOrUid)
                    ->orWhere('_uid', $userIdOrUid);
            })->first();

            if ($user->vendors__id != $vendorId) {
                return [
                    'success' => false,
                    'message' => __tr('Invalid user'),
                ];
            }

            if ($user->_id == getUserID()) {
                return [
                    'success' => false,
                    'message' => __tr('You can not logged in to your own account.'),
                ];
            }

            session([
                'loggedByVendor' => [
                    'id' => getUserID(),
                    'name' => getUserAuthInfo('profile.full_name'),
                ]
            ]);

            Auth::loginUsingId($user->_id);

            return [
                'success' => true,
                'message' => __tr('Welcome, you are logged as __userName__ successfully.', ['__userName__' => $user->full_name]),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process logout as for Team Member.
     */
    public function processLogoutAs(): array
    {
        try {
            Auth::logout();
            Auth::loginUsingId(session('loggedByVendor.id'));
            $hasSuperAdminLogin = session('loggedBySuperAdmin');
            session()->forget('loggedByVendor');
            if ($hasSuperAdminLogin) {
                session([
                    'loggedBySuperAdmin' => $hasSuperAdminLogin
                ]);
            }

            return [
                'success' => true,
                'message' => __tr('Welcome, back to your account.'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * User prepare Team member update data.
     */
    public function prepareUserUpdateData($userIdOrUid): array
    {
        try {
            $user = \App\Models\User::where(function ($query) use ($userIdOrUid) {
                $query->where('_id', $userIdOrUid)
                    ->orWhere('_uid', $userIdOrUid);
            })->first();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => __tr('User not found.'),
                ];
            }

            $vendorId = getVendorId();

            if ($user->vendors__id != $vendorId) {
                return [
                    'success' => false,
                    'message' => __tr('Invalid user'),
                ];
            }

            return [
                'success' => true,
                'data' => $user->toArray(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * User process update.
     */
    public function processUserUpdate($userIdOrUid, $request): array
    {
        try {
            $user = \App\Models\User::where(function ($query) use ($userIdOrUid) {
                $query->where('_id', $userIdOrUid)
                    ->orWhere('_uid', $userIdOrUid);
            })->first();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => __tr('User not found.'),
                ];
            }

            $vendorId = getVendorId();

            if ($user->vendors__id != $vendorId) {
                return [
                    'success' => false,
                    'message' => __tr('Invalid user'),
                ];
            }

            $inputData = $request;
            $updateData = [
                'first_name' => $inputData['first_name'],
                'last_name' => $inputData['last_name'],
                'mobile_number' => $inputData['mobile_number'],
                'email' => $inputData['email'],
                'status' => formSwitchValue($inputData['status']),
            ];

            if (isset($inputData['password']) && $inputData['password']) {
                $updateData['password'] = $inputData['password'];
            }

            $inputData['permissions'] = $inputData['permissions'] ?? [];
            $permissions = [];

            foreach (getListOfPermissions() as $permissionKey => $permission) {
                if (array_key_exists($permissionKey, $inputData['permissions'])) {
                    $permissions[$permissionKey] = 'allow';
                } else {
                    $permissions[$permissionKey] = 'deny';
                }
            }
            $inputData['permissions'] = $permissions;
            $inputData['vendors__id'] = getVendorId();

            DB::beginTransaction();

            if ($user->update($updateData)) {
                DB::commit();
                return [
                    'success' => true,
                    'message' => __tr('User updated'),
                ];
            }

            DB::rollBack();
            return [
                'success' => false,
                'message' => __tr('No updates'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}