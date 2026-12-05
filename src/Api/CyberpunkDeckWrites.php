<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutationRefused;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckSerializer;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * The path of every write of the Cyberpunk deck builder (cyberpunk E4/4.2): the deck, the account, the version, the
 * operation, the flush, the full state. It carries the HTTP form of `/api/decks/{id}`, never its code (ADR 0064):
 *
 * - **`If-Match`** carries the `ETag` the state served (`data.etag`, header `ETag`; `*` matches any). A write sent on
 *   another version answers `409 STALE_VERSION` WITH the current state, so the screen re-synchronises without a second
 *   request. Without the header, the write goes through.
 * - **`Idempotency-Key`** replays the first answer for five minutes — status, body and `ETag` — so a double send
 *   adds one card, not two. The key is per deck, method and path: one key reused on another gesture is another gesture.
 * - **A refusal of the plugin writes nothing**, so nothing is flushed: the mutator throws before it writes.
 *
 * The operation returns a response to refuse a malformed request, `null` once it has written.
 */
final readonly class CyberpunkDeckWrites
{
    /** Long enough to cover a retry storm, short enough not to become a second deck store. */
    private const int IDEMPOTENCY_TTL = 300;

    public function __construct(
        private CyberpunkDeckResponses $responses,
        private CyberpunkDeckSerializer $serializer,
        private EntityManagerInterface $entityManager,
        private CacheInterface $cache,
    ) {
    }

    /** @param \Closure(Deck, User): ?JsonResponse $operation */
    public function run(int $id, Request $request, mixed $user, \Closure $operation): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        if (!$user instanceof User) {
            return $this->responses->notAuthenticated();
        }
        $key = $request->headers->get('Idempotency-Key');
        if ($key === null || $key === '') {
            return $this->attempt($deck, $user, $request, $operation);
        }

        $cacheKey = 'cyberpunk-deck-write-' . hash('sha256', implode("\n", [
            (int) $deck->getId(), $request->getMethod(), $request->getPathInfo(), $key,
        ]));
        /** @var array{status: int, content: string, etag: string|null} $first */
        $first = $this->cache->get(
            $cacheKey,
            function (ItemInterface $item) use ($deck, $user, $request, $operation): array {
                $item->expiresAfter(self::IDEMPOTENCY_TTL);
                $response = $this->attempt($deck, $user, $request, $operation);

                return [
                    'status' => $response->getStatusCode(),
                    'content' => (string) $response->getContent(),
                    'etag' => $response->headers->get('ETag'),
                ];
            },
        );

        return JsonResponse::fromJsonString(
            $first['content'],
            $first['status'],
            $first['etag'] === null ? [] : ['ETag' => $first['etag']],
        );
    }

    /** @param \Closure(Deck, User): ?JsonResponse $operation */
    private function attempt(Deck $deck, User $user, Request $request, \Closure $operation): JsonResponse
    {
        $expected = $request->headers->get('If-Match');
        if ($expected !== null && !$this->matches($expected, $this->serializer->serialize($deck)->etag)) {
            return $this->responses->state($deck, $request, [
                'code' => 'STALE_VERSION',
                'message' => sprintf('The deck moved to revision %d: read its state and replay.', $deck->getRevision()),
            ], Response::HTTP_CONFLICT);
        }
        try {
            $refused = $operation($deck, $user);
        } catch (CyberpunkDeckMutationRefused $refusal) {
            return $this->responses->refused($refusal);
        }
        if ($refused !== null) {
            return $refused;
        }
        $this->entityManager->flush();

        return $this->responses->state($deck, $request);
    }

    /** `If-Match` as RFC 9110 writes it: `*`, or a list of entity tags, weak ones compared by their value. */
    private function matches(string $header, string $etag): bool
    {
        foreach (explode(',', $header) as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '*') {
                return true;
            }
            if (str_starts_with($candidate, 'W/')) {
                $candidate = substr($candidate, 2);
            }
            if (trim($candidate, '"') === trim($etag, '"')) {
                return true;
            }
        }

        return false;
    }
}
