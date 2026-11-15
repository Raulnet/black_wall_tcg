<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutationRefused;
use App\Plugin\OnePieceCardGame\Deck\Build\State\OnePieceDeckSerializer;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Repository\DeckRepository;
use App\User\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * What the two controllers of the One Piece deck builder share (one-piece E2/4.2): resolving a deck of THIS game, the
 * envelope of `.agent/conventions.md`, and the translation of a refusal of the plugin into a status and a code.
 *
 * It decides nothing about the game: the state is the serializer's (3.5), a refusal carries its own status and rule
 * (`OnePieceDeckMutationRefusal::httpStatus()`, `rule()`), and its code is its value in capitals — the form
 * `DeckBuildController` gives `IMPORTED_DECK`.
 */
final readonly class OnePieceDeckResponses
{
    public function __construct(
        private DeckRepository $decks,
        private OnePieceDeckSerializer $serializer,
    ) {
    }

    /** The deck, when it exists and is a One Piece deck; `null` answers 404 either way. */
    public function deck(int $id): ?Deck
    {
        $deck = $this->decks->find($id);

        return $deck instanceof Deck && $deck->getGame()?->getSlug() === OnePieceGame::SLUG ? $deck : null;
    }

    /** The full state of the deck, the answer of every read and every write that went through. */
    public function state(Deck $deck, Request $request): JsonResponse
    {
        return new JsonResponse([
            'success' => true,
            'data' => $this->serializer->serialize($deck, $this->format($request))->toArray(),
            'meta' => ['revision' => $deck->getRevision()],
        ]);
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
     * @param array<string, mixed>|null $data  what a refusal carries besides its error (as the 409 of the generic API)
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

    public function refused(OnePieceDeckMutationRefused $refusal): JsonResponse
    {
        return $this->failure(
            strtoupper($refusal->reason->value),
            $refusal->getMessage(),
            $refusal->reason->httpStatus(),
            ['rule' => $refusal->reason->rule(), 'card' => $refusal->cardNumber],
        );
    }

    public function unknownDeck(): JsonResponse
    {
        return $this->failure('UNKNOWN_DECK', 'No One Piece deck has this id.', Response::HTTP_NOT_FOUND);
    }

    public function notAuthenticated(): JsonResponse
    {
        return $this->failure('NOT_AUTHENTICATED', 'Sign in to edit a deck.', Response::HTTP_UNAUTHORIZED);
    }

    /** The user a write needs; `null` answers 401 (a `User` is the only kind of account the firewall loads). */
    public function user(mixed $user): ?User
    {
        return $user instanceof User ? $user : null;
    }

    /**
     * The JSON object of the body; `null` answers 400 `MALFORMED_BODY`.
     *
     * @return array<mixed>|null
     */
    public function body(Request $request): ?array
    {
        $payload = json_decode($request->getContent(), true);

        return is_array($payload) ? $payload : null;
    }

    public function malformed(string $message = 'The request body is not a JSON object.'): JsonResponse
    {
        return $this->failure('MALFORMED_BODY', $message, Response::HTTP_BAD_REQUEST);
    }

    /** `?format=` — the format the legality reads (3.1), passed through; absent or empty, none. */
    private function format(Request $request): ?string
    {
        $format = $request->query->get('format');

        return is_string($format) && $format !== '' ? $format : null;
    }
}
