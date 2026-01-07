<?php

namespace App\Exceptions;

use Illuminate\Http\Response;

class ResourceNotFoundException extends ApiException
{
    protected int $status = Response::HTTP_NOT_FOUND;
}
