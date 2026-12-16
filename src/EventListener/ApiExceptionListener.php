<?php

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Transforme toute erreur non gérée sur /api (403, 404, 405, 500...) en réponse JSON simple.
 * Sans lui, Symfony renverrait la trace complète de l'erreur (chemins des fichiers, classes...) :
 * des infos sensibles que la consigne interdit d'exposer. Le détail part dans les logs.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
class ApiExceptionListener
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();

        // Les exceptions HTTP (403, 404, 405...) portent leur propre code ; le reste est une erreur 500
        $statusCode = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : Response::HTTP_INTERNAL_SERVER_ERROR;

        $this->logger->error($exception->getMessage(), ['status' => $statusCode]);

        // Message générique : le texte standard du code HTTP (ex. "Forbidden", "Not Found")
        $event->setResponse(new JsonResponse(
            ['error' => Response::$statusTexts[$statusCode] ?? 'Error'],
            $statusCode
        ));
    }
}
