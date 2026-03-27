<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\JsonResponse;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Standard API Response
     */
    protected function apiResponse(
        $data = [],
        $message = null,
        $statusCode = 200,
        $success = true
    ): JsonResponse {
        $response = [
            'success' => $success,
            'data' => $data,
            'message' => $message,
        ];

        return response()->json($response, $statusCode);
    }

    /**
     * Success response
     */
    protected function successResponse(
        $data = [],
        $message = 'Success',
        $statusCode = 200
    ): JsonResponse {
        return $this->apiResponse($data, $message, $statusCode, true);
    }

    /**
     * Error response
     */
    protected function errorResponse(
        $message = 'Error',
        $statusCode = 400,
        $data = []
    ): JsonResponse {
        return $this->apiResponse($data, $message, $statusCode, false);
    }

    /**
     * Validation error response
     */
    protected function validationError($errors, $message = 'Validation failed'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], 422);
    }

    /**
     * Load view with data
     *
     * @param  string  $view
     * @param  array  $data
     * @param  array  $mergeData
     * @return \Illuminate\View\View
     */
    protected function loadView($view, $data = [], $mergeData = [])
    {
        return view($view, $data, $mergeData);
    }

    /**
     * Load manage view
     *
     * @param  string  $view
     * @param  array  $data
     * @return \Illuminate\View\View
     */
    protected function loadManageView($view, $data = [])
    {
        return $this->loadView($view, $data);
    }

    /**
     * Process Response
     *
     * @param  mixed  $processReaction
     * @param  array  $data
     * @param  array  $options
     * @param  bool  $showError
     * @return array
     */
    protected function processResponse($processReaction, $data = [], $options = [], $showError = false)
    {
        // Handle array response (from services)
        if (is_array($processReaction)) {
            return [
                'reaction' => $processReaction['reaction_code'] ?? 2,
                'data' => $processReaction['data'] ?? $data,
                'message' => $processReaction['message'] ?? null,
            ];
        }

        // Handle EngineResponse object
        return [
            'reaction' => $processReaction->reaction(),
            'data' => $processReaction->data() ?? $data,
            'message' => $processReaction->message() ?? null,
        ];
    }

    /**
     * Response Action - Prepare response with action type
     *
     * @param  mixed  $processResponse
     * @param  array  $typeResponse
     * @return \Illuminate\Http\JsonResponse
     */
    protected function responseAction($processResponse, $typeResponse = [])
    {
        $responseData = [];

        // Handle array response
        if (is_array($processResponse)) {
            $responseData = $processResponse;
        }
        // Handle object response
        elseif (is_object($processResponse)) {
            $responseData = json_decode(json_encode($processResponse), true);
        }

        // Merge with type response
        $responseData['response_action'] = array_merge([
            'type' => null, // redirect, replace, append, prepend
            'target' => null, // replacement element identifier or redirect url
            'content' => null,
            'url' => null,
        ], $typeResponse);

        return response()->json($responseData);
    }

    /**
     * Redirect To Helper
     *
     * @param  string  $routeOrUrl
     * @param  array  $parameters
     * @param  string|array  $message
     * @return array
     */
    protected function redirectTo($routeOrUrl, $parameters = [], $message = '')
    {
        if (!$parameters) {
            $parameters = [];
        }

        if ($message && is_array($message)) {
            session()->flash('alertMessage', $message[0] ?? '');
            session()->flash('alertMessageType', $message[1] ?? 'info');
        } elseif ($message) {
            session()->flash('alertMessage', $message);
        }

        return [
            'type' => 'redirect',
            'url' => \Illuminate\Support\Str::startsWith($routeOrUrl, 'http')
                ? $routeOrUrl
                : route($routeOrUrl, $parameters),
        ];
    }
}
