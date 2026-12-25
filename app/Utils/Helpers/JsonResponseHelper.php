<?php

namespace App\Utils\Helpers;

use App\Support\ServiceResponse;
use Illuminate\Http\JsonResponse;

class JsonResponseHelper
{
    public static function success(
        mixed $data = null,
        string $message = 'Operation successful',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
            'meta' => $meta,
        ], $status);
    }

    public static function error(
        mixed $errors = null,
        string $message = 'Something went wrong',
        int $status = 400,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
            'meta' => $meta,
        ], $status);
    }

    /**
     * Renders a ServiceResponse in the API's JSON envelope. A failed response's
     * status code comes from its meta['status'] (falling back to $errorCode);
     * the status key itself is not echoed back in the meta block.
     *
     * $data overrides the response's payload, e.g. to wrap models in a resource.
     */
    public static function fromServiceResponse(
        ServiceResponse $response,
        mixed $data = null,
        int $successCode = 200,
        int $errorCode = 500
    ): JsonResponse {
        $meta = $response->meta;
        $status = $meta['status'] ?? null;
        unset($meta['status']);

        if ($response->failed()) {
            return self::error(
                errors: $response->errors,
                message: $response->message ?? 'Something went wrong',
                status: $status ?? $errorCode,
                meta: $meta
            );
        }

        return self::success(
            data: $data ?? $response->data,
            message: $response->message ?? 'Operation successful',
            status: $successCode,
            meta: $meta
        );
    }
}
