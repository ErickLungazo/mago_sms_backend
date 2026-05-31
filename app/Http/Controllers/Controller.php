<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Return a standardized success response
     *
     * @param mixed $data The data to be returned in the response.
     * @param string $message A descriptive success message.
     * @param int $statusCode The HTTP status code for the response.
     * @return JsonResponse
     */
    protected function successResponse(mixed $data = null, string $message = 'Operation successful', int $statusCode = 200): JsonResponse
    {
        // Ensure $data is an empty object if null, for consistent frontend parsing
        $data = $data ?? new \stdClass();

        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ], $statusCode);
    }

    /**
     * Return a standardized error response
     *
     * @param string $message A descriptive error message.
     * @param array $errors An array of specific error details.
     * @param int $statusCode The HTTP status code for the response.
     * @return JsonResponse
     */
    protected function errorResponse(string $message, array $errors = [], int $statusCode = 400): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Check if user has any of the given roles
     *
     * @param string|array $roles A single role string or an array of role strings.
     * @return bool
     */
    protected function hasRole(string|array $roles): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole($roles) ?? false;
    }

    /**
     * Check if user has all of the given roles
     *
     * @param string|array $roles A single role string or an array of role strings.
     * @return bool
     */
    protected function hasAllRoles(string|array $roles): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return $user?->hasAllRoles($roles) ?? false;
    }

    /**
     * Authorize user for specific roles
     * Throws an HttpResponseException to instantly return clean JSON to React.
     *
     * @param string|array $roles A single role string or an array of role strings.
     * @return void
     * @throws HttpResponseException
     */
    protected function authorizeRoles(string|array $roles): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (!$user) {
            throw new HttpResponseException(
                $this->errorResponse('Unauthorized access. Please log in.', [], 401)
            );
        }

        // Grant full access to anyone with the 'admin' or 'dean' role
        if ($user->hasRole('admin') || $user->hasRole('dean')) {
            return;
        }

        // Broaden checks: if roles is string, convert to array
        $rolesArray = is_array($roles) ? $roles : [$roles];

        if (!$user->hasAnyRole($rolesArray)) {
            // Log for debugging (in a real app, use Log::warning)
            // Error out if no match
            throw new HttpResponseException(
                $this->errorResponse('Forbidden. Required: ' . implode(',', $rolesArray), [], 403)
            );
        }
    }
}
