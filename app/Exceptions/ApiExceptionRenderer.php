<?php

namespace App\Exceptions;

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
 * Renders every API error as RFC 9457 problem details. The original exception
 * is still logged, but its details never reach the client.
 */
class ApiExceptionRenderer
{
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') || $e instanceof HttpResponseException) {
            return null;
        }

        if ($e instanceof ValidationException) {
            return $this->problem($e->status, 'Some fields are not valid.', ['errors' => $e->errors()]);
        }

        if ($e instanceof AuthenticationException) {
            return $this->problem(401, 'A valid API token is required.', headers: ['WWW-Authenticate' => 'Bearer']);
        }

        // Laravel wraps ModelNotFoundException before render callbacks run.
        if ($e->getPrevious() instanceof ModelNotFoundException) {
            return $this->problem(404, class_basename($e->getPrevious()->getModel()).' not found');
        }

        if ($e instanceof ApiException) {
            return $this->problem($e->getStatusCode(), $e->getMessage());
        }

        return $e instanceof HttpExceptionInterface
            ? $this->problem($e->getStatusCode(), headers: $e->getHeaders())
            : $this->problem(500, 'Something went wrong. Please try again later.');
    }

    private function problem(int $status, ?string $detail = null, array $extra = [], array $headers = []): JsonResponse
    {
        $title = Response::$statusTexts[$status] ?? 'Error';

        return new JsonResponse([
            'type' => 'about:blank',
            'title' => $title,
            'status' => $status,
            'detail' => $detail ?? $title,
        ] + $extra, $status, ['Content-Type' => 'application/problem+json'] + $headers);
    }
}
