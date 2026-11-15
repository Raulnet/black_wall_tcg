<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutationRefused;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutator;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The One Piece deck under construction — read it, write its composition, rename it, delete it (one-piece E2/4.2).
 *
 * **Every write answers with the FULL STATE** (`OnePieceDeckSerializer`, `DeckBuildState.schema.json`): the screen
 * redraws from it and computes no check (design specification §5.2). The writes are the mutator's (3.4); this
 * controller reads the body, calls it, flushes, and turns its refusal into a status — `403` for who writes (an
 * imported deck, another player's), `422` for what is written, the code being the refusal's value in capitals.
 *
 * Renaming and deleting are served HERE and not by `PATCH`/`DELETE /api/decks/{id}`: that rename answers with a
 * state the Riftbound serializer builds. Both refuse through the mutator's own `refuseUnwritable()`.
 *
 * A quantity is ABSOLUTE (`PUT`), so a double send writes the same thing twice: no `Idempotency-Key` is needed here.
 * Reading needs no account (the deck pages are public); every write needs one — `401` JSON written by hand, as in
 * `DeckBuildController`, never a redirection a `fetch()` would follow.
 */
#[Route('/api/onepiece/decks/{id}', requirements: ['id' => '\d+'])]
final class OnePieceDeckBuildController extends AbstractController
{
    public function __construct(
        private readonly OnePieceDeckResponses $responses,
        private readonly OnePieceDeckMutator $mutator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_onepiece_deck_show', methods: ['GET'])]
    public function show(int $id, Request $request): JsonResponse
    {
        $deck = $this->responses->deck($id);

        return $deck === null ? $this->responses->unknownDeck() : $this->responses->state($deck, $request);
    }

    /** `PUT /api/onepiece/decks/42/cards/OP16-019` with `{quantity}` — the total of the number; `0` removes it. */
    #[Route(
        '/cards/{number}',
        name: 'api_onepiece_deck_quantity',
        requirements: ['number' => '[^/]+'],
        methods: ['PUT'],
    )]
    public function setQuantity(int $id, string $number, Request $request): JsonResponse
    {
        $quantity = $this->responses->body($request)['quantity'] ?? null;

        return $this->write($id, $request, function (Deck $deck, User $user) use ($quantity, $number): ?JsonResponse {
            if (!is_int($quantity)) {
                return $this->responses->malformed('Send {"quantity": <integer>}.');
            }
            $this->mutator->setQuantity($deck, $user, $number, $quantity);

            return null;
        });
    }

    /** `PUT /api/onepiece/decks/42/leader` with `{number}` — places the Leader, or changes it; no card is removed. */
    #[Route('/leader', name: 'api_onepiece_deck_leader', methods: ['PUT'])]
    public function setLeader(int $id, Request $request): JsonResponse
    {
        $number = $this->responses->body($request)['number'] ?? null;

        return $this->write($id, $request, function (Deck $deck, User $user) use ($number): ?JsonResponse {
            if (!is_string($number) || $number === '') {
                return $this->responses->malformed('Send {"number": "<card number>"}.');
            }
            $this->mutator->setLeader($deck, $user, $number);

            return null;
        });
    }

    #[Route('/leader', name: 'api_onepiece_deck_leader_remove', methods: ['DELETE'])]
    public function removeLeader(int $id, Request $request): JsonResponse
    {
        return $this->write($id, $request, function (Deck $deck, User $user): ?JsonResponse {
            $this->mutator->removeLeader($deck, $user);

            return null;
        });
    }

    /** `POST /api/onepiece/decks/42/clear`, optionally `{section: "leader"|"main"}` — without it, the whole deck. */
    #[Route('/clear', name: 'api_onepiece_deck_clear', methods: ['POST'])]
    public function clear(int $id, Request $request): JsonResponse
    {
        $name = $this->responses->body($request)['section'] ?? null;
        $section = is_string($name) ? OnePieceDeckSection::tryFrom($name) : null;

        return $this->write($id, $request, function (Deck $deck, User $user) use ($name, $section): ?JsonResponse {
            if ($name !== null && $section === null) {
                return $this->responses->failure(
                    'UNKNOWN_SECTION',
                    'A section is "leader" or "main".',
                    Response::HTTP_BAD_REQUEST,
                );
            }
            $this->mutator->clear($deck, $user, $section);

            return null;
        });
    }

    /** `PATCH /api/onepiece/decks/42` with `{name}` — bounded and not empty, as `DeckBuildController::rename`. */
    #[Route('', name: 'api_onepiece_deck_rename', methods: ['PATCH'])]
    public function rename(int $id, Request $request): JsonResponse
    {
        $name = $this->responses->body($request)['name'] ?? null;
        $name = is_string($name) ? trim($name) : '';

        return $this->write($id, $request, function (Deck $deck, User $user) use ($name): ?JsonResponse {
            $this->mutator->refuseUnwritable($deck, $user);
            if ($name === '') {
                return $this->responses->failure('EMPTY_NAME', 'A deck needs a name.', 422);
            }
            $deck->setName(mb_substr($name, 0, 255));
            $deck->touch();

            return null;
        });
    }

    /** `DELETE /api/onepiece/decks/42` — irreversible; its lines go with it (`orphanRemoval`). */
    #[Route('', name: 'api_onepiece_deck_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        $user = $this->responses->user($this->getUser());
        if ($user === null) {
            return $this->responses->notAuthenticated();
        }
        try {
            $this->mutator->refuseUnwritable($deck, $user);
        } catch (OnePieceDeckMutationRefused $refusal) {
            return $this->responses->refused($refusal);
        }
        $this->entityManager->remove($deck);
        $this->entityManager->flush();

        return $this->responses->success(['deleted' => true, 'redirect' => $this->generateUrl('app_deck_index')]);
    }

    /**
     * The path of every write: the deck, the account, the operation, the flush, the full state. The operation returns
     * a response to refuse a malformed request, `null` once it has written; a refusal of the plugin writes nothing, so
     * nothing is flushed.
     *
     * @param \Closure(Deck, User): ?JsonResponse $operation
     */
    private function write(int $id, Request $request, \Closure $operation): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        $user = $this->responses->user($this->getUser());
        if ($user === null) {
            return $this->responses->notAuthenticated();
        }
        try {
            $refused = $operation($deck, $user);
        } catch (OnePieceDeckMutationRefused $refusal) {
            return $this->responses->refused($refusal);
        }
        if ($refused !== null) {
            return $refused;
        }
        $this->entityManager->flush();

        return $this->responses->state($deck, $request);
    }
}
