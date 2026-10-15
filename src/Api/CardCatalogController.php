<?php

declare(strict_types=1);

namespace App\Api;

use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Query\RiftboundCardCatalog;
use App\Plugin\Riftbound\Query\RiftboundCatalogFilter;
use App\Plugin\Riftbound\Query\RiftboundCatalogSerializer;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The deck builder catalogue — `GET /api/riftbound/cards?domain[]=6&cost[]=2&page=2`, or by mechanic:
 * `?mechanic=return&whose=friendly&to=hand`.
 *
 * Keyed by **game slug** like `/api/rules/{gameSlug}/{index}`, and for the same reason: a
 * caller knows the game it is building for, never the row id. Only Riftbound answers today,
 * and the route says so rather than pretending otherwise — a second game gets its own
 * catalogue service, not a generic one guessed from this one (`.agent/plugin.md`).
 *
 * Response shape is the project's envelope (`.agent/conventions.md`): `{success, data,
 * meta}`. The deck builder guideline drafted a flat `{page, items, …}` body; adopting it
 * would have put a second serialization convention in `src/Api`, which its own §0.3-8
 * forbids. The drafted contract is what `data` carries.
 */
#[Route('/api/{gameSlug}/cards', requirements: ['gameSlug' => '[a-z0-9_-]+'])]
final class CardCatalogController extends AbstractController
{
    /** The only plugin with a catalogue service; every other slug is a 404, not an empty list. */
    private const SUPPORTED = 'riftbound';

    #[Route('', name: 'api_card_catalog', methods: ['GET'])]
    public function index(
        string $gameSlug,
        Request $request,
        GameRepository $gameRepository,
        RiftboundCardCatalog $catalog,
        RiftboundCatalogSerializer $serializer,
        InteractionIndex $index,
    ): JsonResponse {
        if ($gameSlug !== self::SUPPORTED) {
            return $this->error(
                'UNSUPPORTED_GAME',
                sprintf('No card catalogue for "%s" — only %s has one.', $gameSlug, self::SUPPORTED),
            );
        }

        $game = $gameRepository->findOneBy(['slug' => $gameSlug]);
        if ($game === null) {
            return $this->error('UNKNOWN_GAME', sprintf('No game with slug "%s".', $gameSlug));
        }

        // The mechanic criteria (`mechanic`, `as`, `whose`, `what`, `from`, `to`) are checked against the values the
        // interaction index publishes — task-234, `Ast/Index/MechanicFacet#facette`.
        $filter = RiftboundCatalogFilter::fromQuery($request->query->all(), $index->mechanicValues());
        $page = $catalog->search($game, $filter);

        return $this->json([
            'success' => true,
            'data' => [
                'items' => $serializer->cards($page->items),
                'page' => $page->page,
                'perPage' => $page->perPage,
                'pageCount' => $page->pageCount(),
                // `filtered` is what the criteria kept, `total` the whole corpus: the
                // counter reads "Cards 38 of 1181", and a filter that keeps everything is
                // visibly different from one that was never applied.
                'filtered' => $page->total,
                'total' => $catalog->totalCards($game),
                'firstRank' => $page->firstRank(),
                'lastRank' => $page->lastRank(),
            ],
            'meta' => [
                'game' => $gameSlug,
                // The sanitized criteria, not the raw query string: the client re-writes the
                // url from this, so a hand-edited `?sort=drop+table` comes back as the
                // default rather than being echoed.
                'filter' => $filter->toQuery(),
            ],
        ]);
    }

    private function error(string $code, string $message): JsonResponse
    {
        return $this->json(
            ['success' => false, 'error' => ['code' => $code, 'message' => $message]],
            Response::HTTP_NOT_FOUND,
        );
    }
}
