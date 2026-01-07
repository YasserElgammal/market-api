<?php

namespace App\Services;

use App\Models\User;

class AuthService
{
    /**
     * Register a new user and generate a JWT token.
     *
     * @return array
     */
    public function register(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
        ]);

        $token = auth('api')->login($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Attempt to login with credentials and return a token.
     *
     * @return string|bool
     */
    public function login(array $credentials)
    {
        if (! $token = auth('api')->attempt($credentials)) {
            return false;
        }

        return $token;
    }

    /**
     * Get the authenticated user.
     *
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function me()
    {
        return auth('api')->user();
    }

    /**
     * Logout the user (Invalidate the token).
     *
     * @return void
     */
    public function logout()
    {
        auth('api')->logout();
    }

    /**
     * Refresh the token.
     *
     * @return string
     */
    public function refresh()
    {
        return auth('api')->refresh();
    }

    /**
     * Get the token TTL.
     *
     * @return int
     */
    public function getTTL()
    {
        return auth('api')->factory()->getTTL() * 60;
    }
}
