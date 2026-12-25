<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Service\SimulationCampaignService;
use App\Repository\GameRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Ce que les routes des simulations partagent (cyberpunk E14/4.1) : le compte et le jeu qu'elles demandent, et
 * l'enveloppe de `.agent/conventions.md`. Un compte partout, lectures comprises, refusé en JSON : une redirection
 * vers `/login` serait suivie par `fetch()`.
 */
final readonly class SimulationResponses
{
    public function __construct(private GameRepository $games, private SimulationCampaignService $campaigns)
    {
    }

    /** Le jeu dont ce compte peut lire les simulations, ou le refus. */
    public function game(string $slug, ?UserInterface $user): Game|JsonResponse
    {
        if (null === $user) {
            return $this->failure(
                'UNAUTHENTICATED',
                'Les simulations demandent un compte.',
                Response::HTTP_UNAUTHORIZED,
            );
        }
        $game = $this->games->findOneBy(['slug' => $slug]);

        return match (true) {
            null === $game => $this->failure(
                'UNKNOWN_GAME',
                sprintf('Aucun jeu « %s ».', $slug),
                Response::HTTP_NOT_FOUND,
            ),
            !$this->campaigns->supports($game) => $this->failure(
                'UNSUPPORTED_GAME',
                sprintf('Le jeu « %s » n\'a pas de campagnes de simulations.', $slug),
                Response::HTTP_NOT_FOUND,
            ),
            default => $game,
        };
    }

    /**
     * L'objet JSON que le corps porte sous `$key`, à côté de clefs connues seulement ; sinon `null`.
     *
     * @param list<string> $optional
     *
     * @return array<string, mixed>|null le corps entier
     */
    public function body(Request $request, string $key, array $optional = []): ?array
    {
        $body = json_decode($request->getContent(), true);

        return \is_array($body)
            && \is_array($body[$key] ?? null)
            && [] === array_diff(array_keys($body), [$key, ...$optional]) ? $body : null;
    }

    /** @param array<array-key, mixed> $data */
    public function success(array $data, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse(['success' => true, 'data' => $data], $status);
    }

    /** @param list<array<string, string>> $violations les lignes refusées, quand il y en a */
    public function failure(string $code, string $message, int $status, array $violations = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        return new JsonResponse(
            ['success' => false, 'error' => [] === $violations ? $error : [...$error, 'violations' => $violations]],
            $status,
        );
    }
}
