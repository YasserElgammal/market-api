<?php

namespace App\Exceptions;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    use ApiResponse;

    protected $dontReport = [];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->renderable(function (ApiException $e, $request) {
            if ($request->expectsJson()) {
                return $this->failResponse(
                    message: $e->getMessage(),
                    data: $e->data(),
                    code: $e->status()
                );
            }
        });
    }
}
