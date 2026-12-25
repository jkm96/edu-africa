<?php

namespace App\Http\Controllers;

use App\Support\ServiceResponse;
use App\Utils\Helpers\JsonResponseHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class Controller
{
    /**
     * Renders a service's answer, with its models wrapped in $resource.
     *
     * @param  class-string<JsonResource>|null  $resource
     */
    protected function respond(ServiceResponse $response, ?string $resource = null, int $successCode = 200): JsonResponse
    {
        $data = $response->data;

        if ($data instanceof LengthAwarePaginator) {
            $response->meta['pagination'] = [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'page_size' => $data->perPage(),
                'total_count' => $data->total(),
                'from' => $data->firstItem(),
                'to' => $data->lastItem(),
            ];
            $data = $data->items();
        }

        if ($resource !== null && $data !== null) {
            $data = is_iterable($data) ? $resource::collection($data) : new $resource($data);
        }

        return JsonResponseHelper::fromServiceResponse($response, $data, $successCode);
    }
}
