<?php

namespace App\Support;

use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The base of every service: ServiceResponse helpers and a guarded execute()
 * that turns thrown exceptions into error responses.
 */
abstract class BaseService
{
    protected function success(
        mixed $data = null,
        ?string $message = 'Success',
        array $meta = []
    ): ServiceResponse {
        return ServiceResponse::success($data, $message, $meta);
    }

    protected function error(
        string $message,
        array $errors = [],
        array $meta = []
    ): ServiceResponse {
        return ServiceResponse::error($message, $errors, $meta);
    }

    /**
     * Runs $callback and wraps its result in a successful ServiceResponse,
     * unless it already returns one. Expected failures keep their own message
     * and HTTP status (in meta); anything else is logged and returned as
     * $defaultErrorMessage, without details.
     */
    protected function execute(
        callable $callback,
        string $defaultErrorMessage,
        ?string $successMessage = 'Success',
    ): ServiceResponse {
        try {
            $result = $callback();

            return $result instanceof ServiceResponse ? $result : $this->success($result, $successMessage);
        } catch (ModelNotFoundException $e) {
            return $this->error(class_basename($e->getModel()).' not found', meta: ['status' => 404]);
        } catch (ValidationException $e) {
            return $this->error('Some fields are not valid.', $e->errors(), ['status' => $e->status]);
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), meta: ['status' => $e->getStatusCode()]);
        } catch (Throwable $e) {
            report($e);

            return $this->error($defaultErrorMessage, meta: ['status' => 500]);
        }
    }
}
