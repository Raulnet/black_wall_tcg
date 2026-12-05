<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutationRefused;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutator;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The Cyberpunk deck under construction — read it, write its composition, empty it, rename it, delete it (cyberpunk
 * E4/4.2, path B of E4/0.1, ADR 0564).
 *
 * **Every write answers with the FULL STATE** (`CyberpunkDeckSerializer`, E4/3.5) and its `ETag`: the screen redraws
 * from it and computes no check. The writes are the mutator's (E4/3.4), through {@see CyberpunkDeckWrites} —
 * `If-Match`, `Idempotency-Key`, the flush; this controller reads the body and names the gesture. A refusal keeps the
 * mutator's status (`403` for who writes, `422` for what is written) and its value in capitals for code.
 *
 * Reading needs no account (the deck pages are public); every write needs one — `401` JSON, never a redirection a
 * `fetch()` would follow. A deck of another game answers `404 UNKNOWN_DECK`.
 */
#[Route('/api/cyberpunk/decks/{id}', requirements: ['id' => '\d+'])]
final class CyberpunkDeckBuildController extends AbstractController
{
    public function __construct(
        private readonly CyberpunkDeckResponses $responses,
        private readonly CyberpunkDeckWrites $writes,
        private readonly CyberpunkDeckMutator $mutator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_cyberpunk_deck_show', methods: ['GET'])]
    public function show(int $id, Request $request): JsonResponse
    {
        $deck = $this->responses->deck($id);

        return $deck === null ? $this->responses->unknownDeck() : $this->responses->state($deck, $request);
    }

    /**
     * `POST /api/cyberpunk/decks/42/cards` with `{cardId, section, delta}` or `{cardId, section, quantity}`: a delta
     * adds (positive) or removes (negative) copies, a quantity is the total of the line, `0` removing it. `cardId` is
     * any printing of the card; the line holds its default printing.
     */
    #[Route('/cards', name: 'api_cyberpunk_deck_cards', methods: ['POST'])]
    public function cards(int $id, Request $request): JsonResponse
    {
        $body = $this->responses->body($request);

        return $this->writes->run($id, $request, $this->getUser(), function (Deck $deck, User $user) use ($body) {
            $cardId = $body['cardId'] ?? null;
            $delta = $body['delta'] ?? null;
            $quantity = $body['quantity'] ?? null;
            if (!is_int($cardId) || (is_int($delta) === is_int($quantity))) {
                return $this->responses->malformed(
                    'Send {"cardId": <integer>, "section": "<section>"} and either "delta" or "quantity".',
                );
            }
            $section = self::section($body['section'] ?? null);
            if ($section === null) {
                return $this->unknownSection();
            }
            match (true) {
                is_int($quantity) => $this->mutator->setQuantity($deck, $user, $cardId, $section, $quantity),
                $delta < 0 => $this->mutator->remove($deck, $user, $cardId, $section, (int) -$delta),
                default => $this->mutator->add($deck, $user, $cardId, $section, (int) $delta),
            };

            return null;
        });
    }

    /** `POST /api/cyberpunk/decks/42/clear`, optionally `{section}` — without it, the whole deck. */
    #[Route('/clear', name: 'api_cyberpunk_deck_clear', methods: ['POST'])]
    public function clear(int $id, Request $request): JsonResponse
    {
        $body = $this->responses->body($request);

        return $this->writes->run($id, $request, $this->getUser(), function (Deck $deck, User $user) use ($body) {
            if ($body === null) {
                return $this->responses->malformed();
            }
            $name = $body['section'] ?? null;
            $section = self::section($name);
            if ($name !== null && $section === null) {
                return $this->unknownSection();
            }
            $this->mutator->clear($deck, $user, $section);

            return null;
        });
    }

    /** `PATCH /api/cyberpunk/decks/42` with `{name}` — trimmed, 1 to 255 characters (the mutator's `rename()`). */
    #[Route('', name: 'api_cyberpunk_deck_rename', methods: ['PATCH'])]
    public function rename(int $id, Request $request): JsonResponse
    {
        $body = $this->responses->body($request);

        return $this->writes->run($id, $request, $this->getUser(), function (Deck $deck, User $user) use ($body) {
            $name = $body['name'] ?? null;
            if (!is_string($name)) {
                return $this->responses->malformed('Send {"name": "<the name>"}.');
            }
            $this->mutator->rename($deck, $user, $name);

            return null;
        });
    }

    /** `DELETE /api/cyberpunk/decks/42` — irreversible; its lines go with it (`orphanRemoval`). */
    #[Route('', name: 'api_cyberpunk_deck_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->responses->notAuthenticated();
        }
        try {
            $this->mutator->refuseUnwritable($deck, $user);
        } catch (CyberpunkDeckMutationRefused $refusal) {
            return $this->responses->refused($refusal);
        }
        $this->entityManager->remove($deck);
        $this->entityManager->flush();

        return $this->responses->success(['deleted' => true, 'redirect' => $this->generateUrl('app_deck_index')]);
    }

    private function unknownSection(): JsonResponse
    {
        return $this->responses->failure(
            'UNKNOWN_SECTION',
            'A section is "legends", "main" or "sideboard".',
            Response::HTTP_BAD_REQUEST,
        );
    }

    private static function section(mixed $name): ?CyberpunkDeckSection
    {
        return is_string($name) ? CyberpunkDeckSection::tryFrom($name) : null;
    }
}
