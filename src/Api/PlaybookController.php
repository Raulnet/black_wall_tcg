<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Contract\PlaybookInterface;
use App\Core\Deck\Playbook\PlaybookRefusal;
use App\Core\Deck\Playbook\PlaybookRefused;
use App\Core\Deck\Service\PlaybookService;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Le livre d'un jeu : le playbook d'une liste, et un play à travers les listes (cyberpunk E17/4.2).
 *
 * Le contrôleur trouve le jeu, demande à son plugin et traduit un refus : il ne lit ni la question ni la réponse. Un
 * compte est demandé, comme pour les campagnes dont un livre sort, et refusé en JSON : `fetch()` suivrait une
 * redirection vers `/login`.
 */
#[Route('/api/{gameSlug}', requirements: ['gameSlug' => '[a-z0-9_-]+'])]
final class PlaybookController extends AbstractController
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly PlaybookService $playbooks,
    ) {
    }

    /** Une liste peut être rangée dans un sous-dossier : `community/…`. */
    #[Route(
        '/playbooks/{list}',
        name: 'api_playbook_show',
        requirements: ['list' => '[a-z0-9_-]+(?:/[a-z0-9_-]+)*'],
        methods: ['GET'],
    )]
    public function show(string $gameSlug, string $list, Request $request): JsonResponse
    {
        $question = $request->query->all();

        return $this->answer(
            $gameSlug,
            static fn (PlaybookInterface $book): array => $book->playbook($list, $question),
        );
    }

    #[Route('/plays/{play}', name: 'api_playbook_play', requirements: ['play' => '[a-z0-9_-]+'], methods: ['GET'])]
    public function play(string $gameSlug, string $play): JsonResponse
    {
        return $this->answer($gameSlug, static fn (PlaybookInterface $book): array => $book->play($play));
    }

    /** @param \Closure(PlaybookInterface): array<string, mixed> $ask */
    private function answer(string $gameSlug, \Closure $ask): JsonResponse
    {
        if (null === $this->getUser()) {
            return self::failure(
                'UNAUTHENTICATED',
                'Le livre d\'un jeu demande un compte.',
                Response::HTTP_UNAUTHORIZED,
            );
        }
        $game = $this->games->findOneBy(['slug' => $gameSlug]);
        if (null === $game) {
            return self::failure('UNKNOWN_GAME', sprintf('Aucun jeu « %s ».', $gameSlug), Response::HTTP_NOT_FOUND);
        }
        $book = $this->playbooks->provider($game);
        if (null === $book) {
            return self::failure(
                'UNSUPPORTED_GAME',
                sprintf('Le jeu « %s » ne sert pas de livre.', $gameSlug),
                Response::HTTP_NOT_FOUND,
            );
        }
        try {
            return new JsonResponse(['success' => true, 'data' => $ask($book)]);
        } catch (PlaybookRefused $refused) {
            return self::failure(
                strtoupper($refused->refusal->value),
                $refused->getMessage(),
                match ($refused->refusal) {
                    PlaybookRefusal::InvalidQuestion => Response::HTTP_UNPROCESSABLE_ENTITY,
                    PlaybookRefusal::InconsistentBook => Response::HTTP_CONFLICT,
                    default => Response::HTTP_NOT_FOUND,
                },
            );
        }
    }

    private static function failure(string $code, string $message, int $status): JsonResponse
    {
        return new JsonResponse(['success' => false, 'error' => ['code' => $code, 'message' => $message]], $status);
    }
}
