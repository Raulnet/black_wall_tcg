<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What the games of ONE behaviour came to and what they exercised, summed on the PHP side (cyberpunk E12/3.1).
 *
 * <a id="l-empreinte-du-lot"></a>
 * **The fingerprint of the lot** is the SHA-256 of the full fingerprints of its games, in their order: the games are
 * not tracked, this names them all, and a lot played again must give it back.
 */
final class SeedsTally
{
    public int $games = 0;

    public int $identical = 0;

    /** @var list<SeedsFinding> */
    public array $findings = [];

    /** @var array<string, array<string, int>> family => line => occurrences */
    public array $exercised = ['step' => [], 'verb' => [], 'action' => [], 'request' => []];

    /** @var array<string, int> cause of the end => games */
    public array $ends = [];

    /** @var array<string, int> winner (`siège 0`, `siège 1`, `nulle`) => games */
    public array $winners = [];

    /** @var list<int> */
    public array $ranks = [];

    /** @var list<int> */
    public array $lastTurns = [];

    public int $longestTurn = 0;

    /** @var array<string, true> the printed cards of the decks played */
    public array $played = [];

    /** @var array<string, true> the printed cards one of whose effects was finished */
    public array $resolved = [];

    private \HashContext $hash;

    public function __construct(public readonly string $behaviour)
    {
        $this->hash = hash_init('sha256');
    }

    public function add(?PhpGame $game, ?SeedsFinding $finding): void
    {
        ++$this->games;
        null === $finding ? ++$this->identical : $this->findings[] = $finding;
        if (null === $game) {
            return;
        }
        $end = $game->replay->state;
        hash_update($this->hash, $game->replay->fingerprint());
        $this->ranks[] = $game->replay->rank;
        $this->lastTurns[] = $end->turn;
        $this->longestTurn = max($this->longestTurn, $game->longestTurn);
        self::increment($this->ends, (string) $end->result?->cause->value);
        self::increment($this->winners, match ($end->result?->winner) {
            null => 'nulle',
            default => 'siège ' . $end->result->winner,
        });
        foreach ($game->exercised as $family => $lines) {
            foreach ($lines as $line => $count) {
                self::increment($this->exercised[$family], $line, $count);
            }
        }
        $this->resolved += $game->resolved;
        foreach ($end->seats as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    $this->played[$card->card] = true;
                }
            }
        }
    }

    public function fingerprint(): string
    {
        return hash_final(hash_copy($this->hash));
    }

    /** How many times this line was exercised, zero included; the family `end` counts the games by cause. */
    public function count(string $family, string $line): int
    {
        return ('end' === $family ? $this->ends[$line] ?? null : $this->exercised[$family][$line] ?? null) ?? 0;
    }

    /** @param array<string, int> $counts */
    private static function increment(array &$counts, string $key, int $by = 1): void
    {
        $counts[$key] = ($counts[$key] ?? 0) + $by;
    }
}
