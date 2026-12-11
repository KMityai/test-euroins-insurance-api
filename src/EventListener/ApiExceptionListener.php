<?php

namespace App\EventListener;

use App\Exception\CurrencyRateUnavailableException;
use App\Exception\UnsupportedCoverageException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener]
final class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof UnsupportedCoverageException) {
            $event->setResponse(new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY));
            return;
        }

        if ($exception instanceof CurrencyRateUnavailableException) {
            $event->setResponse(new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_GATEWAY));
            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $previous = $exception->getPrevious();
            if ($previous instanceof ValidationFailedException) {
                $errors = [];
                foreach ($previous->getViolations() as $violation) {
                    $errors[$violation->getPropertyPath()] = $violation->getMessage();
                }

                $event->setResponse(new JsonResponse([
                    'error' => 'Ошибка валидации входных данных.',
                    'details' => $errors,
                ], Response::HTTP_UNPROCESSABLE_ENTITY));
                return;
            }

            if ($exception->getStatusCode() >= 400 && $exception->getStatusCode() < 500) {
                $event->setResponse(new JsonResponse(['error' => $exception->getMessage()], $exception->getStatusCode()));
            }
        }
    }
}
