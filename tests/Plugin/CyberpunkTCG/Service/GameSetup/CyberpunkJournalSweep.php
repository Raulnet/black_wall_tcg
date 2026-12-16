<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use PHPUnit\Framework\Assert;

/**
 * <a id="balayage"></a>
 * The sweep of a journal served to one seat — cyberpunk E9/4.3: what `CyberpunkJournalTest` checks on the plugin's
 * answer and `GameSessionCyberpunkJournalTest` on the HTTP response, computed from the states alone (who sees a card,
 * `CyberpunkHiddenCards`), never from the mask it checks.
 */
final readonly class CyberpunkJournalSweep
{
    public function __construct(private Abilities $abilities, private TrackedPrintedCorpus $corpus)
    {
    }

    /**
     * The stored lines a seat receives (ADR 0822): every accepted line, and the refusals of its own only — the other
     * seat's refusals are not served to it at all; the ranks stay those stored.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    public static function rowsFor(array $rows, int $seat): array
    {
        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => 'accepted' === $row['outcome'] || $seat === $row['seat'],
        ));
    }

    /**
     * No identity hidden to `$seat` in BOTH states around the line, and no printed name of such a card unless a card
     * the seat sees there has it too, is in what the seat is served of the line.
     *
     * @param array<string, mixed>   $row
     * @param array<string, mixed>   $line
     * @param array<int, GameState> $states
     */
    public function line(string $slug, array $row, array $line, array $states, int $seat): void
    {
        $after = $states[$row['sequence']];
        $before = 'accepted' === $row['outcome'] ? $states[$row['sequence'] - 1] : $after;
        $hiddenBefore = $this->hidden($before, $seat);
        $hiddenAfter = $this->hidden($after, $seat);
        $served = (string) json_encode($line, JSON_UNESCAPED_UNICODE);
        $corpus = $this->corpus;
        $seen = [];
        $hidden = [];
        foreach ([$before, $after] as $state) {
            foreach ($state->seats as $holder) {
                foreach ($holder->allCards() as $card) {
                    $name = $corpus->card($card->card)->name;
                    if ($hiddenBefore->hides($card->id) && $hiddenAfter->hides($card->id)) {
                        $hidden[$card->id] = $name;
                    } else {
                        $seen[$name] = true;
                    }
                }
            }
        }
        $effect = $row['detail']['effect'] ?? null;
        if (\is_array($effect) && !isset($hidden[$effect['source']])) { // a Program resolving is in no zone: played
            $seen[$corpus->card((string) $effect['card'])->name] = true;
        }
        $where = sprintf('%s, line %d, seat %d', $slug, $row['sequence'], $seat);
        foreach ($hidden as $id => $name) {
            Assert::assertDoesNotMatchRegularExpression('/(?<![\w-])' . preg_quote($id, '/') . '(?![\w-])/', $served, $where);
            if (!isset($seen[$name])) { // as a word: « V » (V: Streetkid) is in « Vend » (E9/5.39)
                $word = '/(?<![\p{L}\p{N}])' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/u';
                Assert::assertDoesNotMatchRegularExpression($word, $served, $where . ': ' . $id);
            }
        }
    }

    /**
     * An identity the seat sees at no rank of the game is nowhere in its journal.
     *
     * @param list<array<string, mixed>> $served
     * @param array<int, GameState>     $states
     */
    public function never(string $slug, array $served, array $states, int $seat): void
    {
        $never = null;
        foreach ($states as $state) {
            $hidden = [];
            foreach ($state->seats as $holder) {
                foreach ($holder->allCards() as $card) {
                    if ($this->hidden($state, $seat)->hides($card->id)) {
                        $hidden[$card->id] = true;
                    }
                }
            }
            $never = null === $never ? $hidden : array_intersect_key($never, $hidden);
        }
        $json = (string) json_encode($served);
        Assert::assertNotEmpty($never, $slug);
        foreach (array_keys((array) $never) as $id) {
            Assert::assertDoesNotMatchRegularExpression(
                '/(?<![\w-])' . preg_quote((string) $id, '/') . '(?![\w-])/',
                $json,
                sprintf('%s: %s, never seen by seat %d', $slug, $id, $seat),
            );
        }
    }

    private function hidden(GameState $state, int $seat): CyberpunkHiddenCards
    {
        return CyberpunkHiddenCards::for(
            $state,
            $seat,
            Sights::of($state, $this->abilities),
        );
    }
}
