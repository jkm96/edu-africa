<?php

namespace App\Exceptions;

use App\Utils\Helpers\ResponseHelpers;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every API error in the standard envelope. The original exception is
 * still logged, but its details never reach the client.
 */
class ApiExceptionRenderer
{
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') || $e instanceof HttpResponseException) {
            return null;
        }

        if ($e instanceof ValidationException) {
            return ResponseHelpers::ConvertToJsonResponseWrapper(
                ['errors' => $e->errors()],
                'Validation failed',
                422
            );
        }

        [$status, $message, $headers] = match (true) {
            $e instanceof AuthenticationException => [401, 'You are not authenticated', []],
            // Laravel wraps ModelNotFoundException before render callbacks run.
            $e->getPrevious() instanceof ModelNotFoundException => [
                404, class_basename($e->getPrevious()->getModel()).' not found', [],
            ],
            $e instanceof ApiException => [$e->getStatusCode(), $e->getMessage(), []],
            $e instanceof HttpExceptionInterface => [
                $e->getStatusCode(),
                Response::$statusTexts[$e->getStatusCode()] ?? 'Request failed',
                $e->getHeaders(),
            ],
            default => [500, 'Something went wrong. Please try again later.', []],
        };

        return ResponseHelpers::ConvertToJsonResponseWrapper(null, $message, $status)->withHeaders($headers);
    }
}
