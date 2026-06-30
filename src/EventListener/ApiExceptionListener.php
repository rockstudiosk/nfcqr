<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Exception\ApiException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener(event: 'kernel.exception')]
class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();

        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $throwable = $event->getThrowable();

        if ($throwable instanceof ApiException) {
            $event->setResponse(new JsonResponse([
                'error_code' => $throwable->errorCode(),
                'message' => $throwable->getMessage(),
            ], $throwable->status()));

            return;
        }

        if ($throwable instanceof ValidationFailedException) {
            $errors = [];
            foreach ($throwable->getViolations() as $violation) {
                $errors[$violation->getPropertyPath()][] = (string) $violation->getMessage();
            }

            $event->setResponse(new JsonResponse([
                'error_code' => 'VALIDATION_FAILED',
                'message' => 'The given data was invalid.',
                'errors' => $errors,
            ], 422));

            return;
        }

        if ($throwable instanceof HttpExceptionInterface) {
            $event->setResponse(new JsonResponse([
                'error_code' => 'HTTP_'.$throwable->getStatusCode(),
                'message' => $throwable->getMessage() ?: 'Request failed.',
            ], $throwable->getStatusCode()));
        }
    }
}
