<?php

namespace App\Exceptions;

use RuntimeException;

abstract class ApiException extends RuntimeException
{
    protected int $status = 400;
    protected array $data = [];

    public function status(): int
    {
        return $this->status;
    }

    public function data(): array
    {
        return $this->data;
    }
}
