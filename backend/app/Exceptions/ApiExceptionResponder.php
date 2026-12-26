<?php

namespace App\Exceptions;

use App\Traits\ApiResponseTrait;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns any exception thrown during an API request into the standard reply. Registered in bootstrap/app.php.
 */
class ApiExceptionResponder
{
    use ApiResponseTrait;

    public function __invoke(Throwable $exception): Response
    {
        return match (true) {
            $exception instanceof HttpResponseException => $exception->getResponse(),
            $exception instanceof ValidationException => $this->validationError($exception->errors()),
            $exception instanceof AuthenticationException => $this->unauthorized(),
            $exception instanceof ConflictException => $this->conflict($exception->getMessage()),
            $exception instanceof HttpExceptionInterface => $this->fromHttpException($exception),
            default => $this->serverError(),
        };
    }

    private function fromHttpException(HttpExceptionInterface $exception): JsonResponse
    {
        $response = match ($status = $exception->getStatusCode()) {
            400 => $this->badRequest(),
            401 => $this->unauthorized(),
            403 => $this->forbidden(),
            404 => $this->notFound(),
            419 => $this->respond(419, 'Your session has expired. Please try again.'),
            429 => $this->tooManyRequests(),
            500 => $this->serverError(),
            default => $this->respond($status, Response::$statusTexts[$status] ?? 'Request failed.'),
        };

        return $response->withHeaders($exception->getHeaders());
    }
}
