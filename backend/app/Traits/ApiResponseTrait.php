<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;

/**
 * Gives every API reply the same shape: success, message, data and errors, plus meta for lists.
 */
trait ApiResponseTrait
{
    /** @param array<string, mixed>|null $meta */
    protected function success(mixed $data = null, string $message = 'OK', ?array $meta = null): JsonResponse
    {
        return $this->respond(200, $message, data: $data, meta: $meta);
    }

    /**
     * A page of a list, with its paging details in meta.
     *
     * @param  LengthAwarePaginator<int, Model>  $page
     * @param  class-string<JsonResource>  $resource
     * @param  array<string, mixed>  $extraMeta
     */
    protected function paginated(LengthAwarePaginator $page, string $resource, array $extraMeta = []): JsonResponse
    {
        return $this->success($resource::collection($page->items()), meta: [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            ...$extraMeta,
        ]);
    }

    protected function created(mixed $data = null, string $message = 'Created.'): JsonResponse
    {
        return $this->respond(201, $message, data: $data);
    }

    protected function accepted(mixed $data = null, string $message = 'Received and processing.'): JsonResponse
    {
        return $this->respond(202, $message, data: $data);
    }

    protected function noContent(): Response
    {
        return response()->noContent();
    }

    protected function badRequest(string $message = 'The request could not be understood.'): JsonResponse
    {
        return $this->respond(400, $message);
    }

    protected function unauthorized(string $message = 'Please sign in.'): JsonResponse
    {
        return $this->respond(401, $message);
    }

    protected function forbidden(string $message = 'You are not allowed to do this.'): JsonResponse
    {
        return $this->respond(403, $message);
    }

    protected function notFound(string $message = 'Not found.'): JsonResponse
    {
        return $this->respond(404, $message);
    }

    protected function conflict(string $message): JsonResponse
    {
        return $this->respond(409, $message);
    }

    /** @param array<string, list<string>> $errors */
    protected function validationError(array $errors, string $message = 'Please check the highlighted fields.'): JsonResponse
    {
        return $this->respond(422, $message, errors: $errors);
    }

    protected function tooManyRequests(string $message = 'Too many attempts. Please wait a minute and try again.'): JsonResponse
    {
        return $this->respond(429, $message);
    }

    protected function serverError(string $message = 'Something went wrong on our side.'): JsonResponse
    {
        return $this->respond(500, $message);
    }

    /**
     * @param  array<string, list<string>>|null  $errors
     * @param  array<string, mixed>|null  $meta
     */
    protected function respond(int $status, string $message, mixed $data = null, ?array $errors = null, ?array $meta = null): JsonResponse
    {
        $body = [
            'success' => $status < 400,
            'message' => $message,
            'data' => $data,
            'errors' => $errors,
        ];

        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }
}
