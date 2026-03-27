<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiUserController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Login process for API.
     */
    public function loginProcess(Request $request)
    {
        $result = $this->authService->login($request->only(['email', 'password']), $request->get('remember', false));

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 401);
    }

    /**
     * Prepare sign up data.
     */
    public function prepareSignUp()
    {
        try {
            return $this->successResponse([
                'countries' => config('__currencies.countries', []),
            ], 'Sign up data retrieved successfully.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Process sign up.
     */
    public function processSignUp(Request $request)
    {
        $result = $this->authService->register($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Logout.
     */
    public function logout()
    {
        Auth::logout();
        return $this->successResponse([], 'Logged out successfully.');
    }
}
