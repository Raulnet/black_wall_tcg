<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutationRefused;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckSerializer;
use App\Repository\DeckRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * What the controllers of the Cyberpunk deck builder share (cyberpunk E4/4.2, path B of E4/0.1, ADR 0564): resolving
 * a deck of THIS game, the envelope of `.agent/conventions.md`, the full state with its `ETag`, and the translation of
 * a refusal of the plugin into a status and a code.
 *
 * It decides nothing about the game: the state is the serializer's (E4/3.5), a refusal carries its own status and
 * rule (`CyberpunkDeckMutationRefusal::httpStatus()`, `rule()`), and its code is its value in capitals.
 */
final readonly class CyberpunkDeckResponses
{
    public function __construct(
        private DeckRepository $decks,
        private CyberpunkDeckSerializer $serializer,
    ) {
    }

    /** The deck, when it exists and is a Cyberpunk deck; `null` answers 404 either way. */
    public function deck(int $id): ?Deck
    {
        $deck = $this->decks->find($id);

        return $deck instanceof Deck && $deck->getGame()?->getSlug() === CyberpunkGame::SLUG ? $deck : null;
    }

    /**
     * The full state of the deck, its `ETag` in the header too: the answer of every read, of every write that went
     * through, and — with an error and `409` — of a write sent on a stale version.
     *
     * @param array{code: string, message: string}|null $error
     */
    public function state(Deck $deck, Request $request, ?array $error = null, int $status = 200): JsonResponse
    {
        $state = $this->serializer->serialize($deck, $this->format($request));
        $body = ['success' => $error === null, 'data' => $state->toArray()];
        if ($error !== null) {
            $body['error'] = $error;
        }
        $body['meta'] = ['revision' => $deck->getRevision()];

        return new JsonResponse($body, $status, ['ETag' => $state->etag]);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $meta
     */
    public function success(array $data, array $meta = []): JsonResponse
    {
        return new JsonResponse(['success' => true, 'data' => $data, 'meta' => $meta]);
    }

    /**
     * @param array<string, mixed>      $extra keys added to `error`, the `null` ones dropped
     * @param array<string, mixed>|null $data  what a refusal carries besides its error (a review, a state)
     */
    public function failure(
        string $code,
        string $message,
        int $status,
        array $extra = [],
        ?array $data = null,
    ): JsonResponse {
        $body = ['success' => false];
        if ($data !== null) {
            $body['data'] = $data;
        }
        $body['error'] = ['code' => $code, 'message' => $message]
            + array_filter($extra, static fn (mixed $value): bool => $value !== null);

        return new JsonResponse($body, $status);
    }

    public function refused(CyberpunkDeckMutationRefused $refusal): JsonResponse
    {
        return $this->failure(
            strtoupper($refusal->reason->value),
            $refusal->getMessage(),
            $refusal->reason->httpStatus(),
            ['rule' => $refusal->rule(), 'card' => $refusal->cardId],
        );
    }

    public function unknownDeck(): JsonResponse
    {
        return $this->failure('UNKNOWN_DECK', 'No Cyberpunk deck has this id.', Response::HTTP_NOT_FOUND);
    }

    public function notAuthenticated(): JsonResponse
    {
        return $this->failure('NOT_AUTHENTICATED', 'Sign in to edit a deck.', Response::HTTP_UNAUTHORIZED);
    }

    /**
     * The JSON object of the body; `null` when it is not one. An empty body is an empty object.
     *
     * @return array<mixed>|null
     */
    public function body(Request $request): ?array
    {
        $content = $request->getContent();
        if (trim($content) === '') {
            return [];
        }
        $payload = json_decode($content, true);

        return is_array($payload) ? $payload : null;
    }

    public function malformed(string $message = 'The request body is not a JSON object.'): JsonResponse
    {
        return $this->failure('MALFORMED_BODY', $message, Response::HTTP_BAD_REQUEST);
    }

    /** `?format=` — the format the checklist reads (E4/3.1), passed through; absent or empty, `standard`. */
    private function format(Request $request): ?string
    {
        $format = $request->query->get('format');

        return is_string($format) && $format !== '' ? $format : null;
    }
}
