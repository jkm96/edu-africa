<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * An error whose message is written for API clients and safe to show them.
 */
class ApiException extends HttpException
{
    public static function conflict(string $message): self
    {
        return new self(409, $message);
    }
}
