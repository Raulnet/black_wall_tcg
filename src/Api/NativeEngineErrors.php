<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Ce qu'une route `/api/` répond quand le moteur natif d'un jeu ne la sert pas (cyberpunk E12/4.1).
 *
 * <a id="deux-pannes"></a>
 * **Deux pannes, jamais un `422`** : une panne n'est pas une règle qui refuse.
 *
 * | Statut | `error.code` | Ce qui s'est passé |
 * |---|---|---|
 * | `503` | `ENGINE_UNAVAILABLE` | le moteur ne répond pas, tarde trop, ou répond hors de son contrat |
 * | `502` | `ENGINE_FAILED` | le moteur a répondu qu'il ne sait pas servir la demande, ou qu'il a échoué |
 *
 * Un seul endroit et non un `catch` par contrôleur : toute route de session peut atteindre un moteur natif, et une route
 * oubliée rendrait une page HTML d'erreur à un client qui lit du JSON. Rang négatif : l'erreur est journalisée d'abord.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -10)]
final class NativeEngineErrors
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }
        $failure = $event->getThrowable();
        [$code, $status] = match (true) {
            $failure instanceof NativeGameEngineUnavailable => ['ENGINE_UNAVAILABLE', Response::HTTP_SERVICE_UNAVAILABLE],
            $failure instanceof NativeGameEngineFailed => ['ENGINE_FAILED', Response::HTTP_BAD_GATEWAY],
            default => [null, 0],
        };
        if (null === $code) {
            return;
        }

        $event->setResponse(new JsonResponse(
            ['success' => false, 'error' => ['code' => $code, 'message' => $failure->getMessage()]],
            $status,
        ));
    }
}
