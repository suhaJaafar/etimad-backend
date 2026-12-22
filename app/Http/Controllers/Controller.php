<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller as BaseController;

/**
 * Controllers declare their permission middleware in the constructor; the routes carry only the guard.
 */
abstract class Controller extends BaseController
{
    /**
     * A successful response. A resource keeps its own data, links and meta keys.
     * Failures are thrown as HTTP exceptions and rendered in bootstrap/app.php.
     */
    protected function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        $payload = $data instanceof JsonResource ? $data->response()->getData(true) : ['data' => $data];

        return response()->json(['success' => true, 'message' => $message] + $payload, $status);
    }
}
