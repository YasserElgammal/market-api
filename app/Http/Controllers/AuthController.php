<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;

class AuthController extends Controller
{
    use ApiResponse;


    /**
     * Create a new AuthController instance.
     *
     * @param AuthService $authService
     * @return void
     */
    public function __construct(private AuthService $authService) {}

    /**
     * Register a User.
     *
     * @param RegisterRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(RegisterRequest $request)
    {
        $result = $this->authService->register($request->validated());

        return $this->responseWithToken($result['token'], $result['user']);
    }

    /**
     * Get a JWT via given credentials.
     *
     * @param LoginRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (! $token = $this->authService->login($credentials)) {
            return $this->failResponse('Unauthorized', null, 401);
        }

        return $this->responseWithToken($token, $this->authService->me());
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        return $this->successReponse('User profile', UserResource::make($this->authService->me()));
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        $this->authService->logout();

        return $this->successReponse('Successfully logged out');
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return $this->responseWithToken($this->authService->refresh(), $this->authService->me());
    }

    /**
     * Get the token array structure.
     *
     * @param  string $token
     * @param  mixed $user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function responseWithToken($token, $user)
    {
        return $this->successReponse('Success', [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->authService->getTTL(),
            'user' => UserResource::make($user)
        ]);
    }
}
