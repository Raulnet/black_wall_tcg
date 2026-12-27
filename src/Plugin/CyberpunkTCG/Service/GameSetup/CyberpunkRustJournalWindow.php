<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Repository\GameSnapshotRepository;
use Psr\Cache\CacheItemPoolInterface;

/**
 * What a session keeps of the journal the Rust engine already read to it, and the window it asks for the rest —
 * cyberpunk E12/4.2.
 *
 * <a id="une-fenetre"></a>
 * **A line depends on two states only**, the one of its rank and the one before
 * ([the window](../../document/engine/http.md#journal-fenetre)), and a stored rank never changes: once read, its line is
 * read for good. A reading asks the ranks it has not read yet, at most `RANKS` per request — in a game played, the last
 * one —, instead of sending the whole game over the network at every step.
 *
 * <a id="ce-qui-est-garde"></a>
 * **Kept in the cache of the application, never in the database**: a reading, derived, which an empty cache asks again. A
 * key names the rank by its snapshot and the hour it was written, so a database rebuilt with the same identifiers reads
 * nothing of the one before; a line is kept a day.
 *
 * <a id="la-version-du-contenu"></a>
 * **The name of what is kept carries the version of the content the service declares** (`GET /health`, the `content` of
 * every envelope — ADR 0902, point 4): a service that declares another version reads every line again. It protects only
 * if the version goes up when a reading changes. It is asked at every reading, so a journal kept whole is not served
 * without the service either.
 */
final readonly class CyberpunkRustJournalWindow
{
    /** The ranks one request carries at most: two states each, some 30 KB a state. */
    public const int RANKS = 25;

    private const int KEPT = 86_400;

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private CacheItemPoolInterface $cache,
        private NativeEngineClient $engine,
    ) {
    }

    /**
     * @param list<array{id: int, sequence: int, rolledBackFrom: int|null, createdAt: \DateTimeImmutable}> $ranks
     *
     * @return array<int, string> what names each rank in a key, by sequence
     */
    public static function stamps(array $ranks): array
    {
        $stamps = [];
        foreach ($ranks as $rank) {
            $stamps[$rank['sequence']] = $rank['id'] . '@' . $rank['createdAt']->format('U');
        }

        return $stamps;
    }

    /** @return array<int, string> the {@see stamps()} of every rank of the session */
    public function stampsOf(GameSession $session): array
    {
        return self::stamps($this->snapshots->ranksOf($session));
    }

    /**
     * What each key reads, those the cache does not hold asked by windows.
     *
     * @template T
     *
     * @param string                                                         $kind what the lines are, and to whom
     * @param array<string, int>                                             $asked the rank of each key, in their order
     * @param \Closure(array<int, CyberpunkStatePayload>, list<string>): array<string, T> $read  one window: the states
     *                                                                       its ranks are read against, its keys
     *
     * @return array<string, T>
     */
    public function lines(GameSession $session, string $kind, array $asked, \Closure $read): array
    {
        $item = $this->cache->getItem(sprintf(
            'cyberpunk.journal.%s.%s.%d',
            $this->engine->content(),
            $kind,
            (int) $session->getId(),
        ));
        $kept = $item->isHit() ? (array) $item->get() : [];
        $missing = array_diff_key($asked, $kept);
        foreach (array_chunk($missing, self::RANKS, true) as $window) {
            $kept = [...$kept, ...$read($this->states($session, array_values($window)), array_keys($window))];
        }
        if ([] !== $missing) {
            $this->cache->save($item->set($kept)->expiresAfter(self::KEPT));
        }

        return array_intersect_key($kept, $asked);
    }

    /**
     * The states of these ranks and of the rank before each.
     *
     * @param list<int> $ranks
     *
     * @return array<int, CyberpunkStatePayload>
     */
    private function states(GameSession $session, array $ranks): array
    {
        $wanted = [];
        foreach ($ranks as $rank) {
            $wanted[$rank] = $rank;
            $wanted[$rank - 1] = $rank - 1;
        }
        $states = [];
        $found = $this->snapshots->findBy(['session' => $session, 'sequence' => array_values($wanted)]);
        foreach ($found as $snapshot) {
            if (isset($wanted[$snapshot->getSequence()])) {
                $states[$snapshot->getSequence()] = CyberpunkStatePayload::of($snapshot);
            }
        }

        return $states;
    }
}
