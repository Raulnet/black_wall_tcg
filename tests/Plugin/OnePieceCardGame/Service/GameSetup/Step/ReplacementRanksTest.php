<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2.5 — the imposed ranks AROUND a replacement in a battle (`DamageSteps#demande`, `#repris`,
 * `ReplacementSteps::asked()`, `TriggerSteps#refuse`), on a real rank of each sub-case the survey of the fiche named,
 * taken in the seventy games as a session writes them (`DraftRanks`): served without `partial`, with the artefacts and
 * without them; the same kinds to both seats and to a reader without a seat; the lines by their templates.
 *
 * - R1 — the request of the replacement of a damage posed (« If you would take damage, you may trash this Character
 *   instead », EB05-052): `clash` alone, from the Damage, the Attack and the Counter step;
 * - R2 — the request of the replacement of a K.O. in battle posed, each seat defending: `clash` alone;
 * - R3 — the damage resumed after a refusal, the Life card asking its `[Déclenchement]`: nothing moves;
 * - R4 — the answer to that `[Déclenchement]`, declined: the Life card to the hand;
 * - R5 — the End after the replacement settled: applied (nothing, or the `expire` of this battle), declined (the Life
 *   card to the hand), the card of a `[Déclenchement]` done placed on the trash.
 */
final class ReplacementRanksTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';

    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    private const string ROBIN = 'robin_dalen_11_12_2026';

    private const string KOALA = 'koala_hand_cream_11_10_2026';

    /**
     * @return array<string, array{string, string, int, int, string, list<string>, list<array{string, int}>}> game,
     *                                                    rank, the genre, the kinds served, the lines and their seats
     */
    public static function cases(): array
    {
        $clash0 = [['battle.clash', 0]];

        return [
            'R1. damage replacement asked, Damage step' => [self::TEACH, self::ROBIN, 1, 90, 'imposed:damage',
                ['clash'], $clash0],
            'R1. damage replacement asked, from the Attack step' => [self::KOALA, self::ROBIN, 3, 177,
                'imposed:battle_step', ['clash'], $clash0],
            'R1. damage replacement asked, from the Counter step' => [self::KOALA, self::ROBIN, 1, 198,
                'imposed:battle_step', ['clash'], $clash0],
            'R2. K.O. replacement asked, seat 2 defends' => [self::TEACH, self::KAIDO, 8, 450, 'imposed:damage',
                ['clash'], $clash0],
            'R2. K.O. replacement asked, seat 1 defends' => [self::KAIDO, self::ROBIN, 7, 321, 'imposed:damage',
                ['clash'], [['battle.clash', 1]]],
            'R3. damage resumed, a [Déclenchement] asked' => [self::TEACH, self::ROBIN, 1, 92, 'imposed:damage', [], []],
            'R4. the [Déclenchement] declined' => [self::TEACH, self::ROBIN, 1, 93, 'fact:respond_to_trigger',
                ['move'], [['battle.damage', 1]]],
            'R5. the End, the replacement applied' => [self::TEACH, self::ROBIN, 1, 94, 'imposed:battle_end', [], []],
            'R5. the End, applied, an effect of this battle ends' => [self::TEACH, self::ROBIN, 1, 361,
                'imposed:battle_end', ['expire'], []],
            'R5. the End, the replacement declined' => [self::KAIDO, self::ROBIN, 1, 176, 'imposed:battle_end',
                ['move'], [['battle.damage', 1]]],
            'R5. the End, a [Déclenchement] done to the trash' => [self::TEACH, self::ROBIN, 7, 485,
                'imposed:battle_end', ['move'], []],
        ];
    }

    /**
     * @param list<string>              $kinds
     * @param list<array{string, int}> $lines
     */
    #[DataProvider('cases')]
    public function test_the_rank_around_a_replacement_is_said_in_full(
        string $first,
        string $second,
        int $seed,
        int $index,
        string $genre,
        array $kinds,
        array $lines,
    ): void {
        $rank = self::rank($first, $second, $seed, $index);
        self::assertSame($genre, StepGenre::of($rank->before, $rank->after, $rank->fact), $rank->at);
        // E5/5.2.6: a [Déclenchement] asked or done in a battle whose replacement is settled is the `trigger` family's
        $family = in_array([$seed, $index], [[1, 92], [7, 485]], true) && self::TEACH === $first ? 'trigger'
            : 'replacement';
        self::assertSame($family, PartialCause::of($rank)[0], $rank->at . ': a rank of the family');
        $moves = $rank->read();
        self::assertFalse($moves->partial, $rank->at);
        self::assertFalse($rank->plain()->partial, $rank->at . ': no artefact is read');
        $kind = static fn (array $move): string => $move['kind'];
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame($kinds, array_map($kind, $moves->served(new StepNames($viewer))), $rank->at);
        }
        $written = RankLines::of(1, $rank->before, $moves, $rank->fact, ['Player 1', 'Player 2'], $rank->after);
        self::assertSame($lines, array_map(
            static fn (JournalEntry $line): array => [$line->key, $line->seat],
            $written,
        ), $rank->at);
        foreach ($written as $line) {
            self::assertNotNull($line->template(), $rank->at . ': ' . $line->key);
        }
    }

    /** R1 and R2: the comparison is read on the state before, and the attack passes — what waits is its consequence. */
    public function test_the_request_of_a_replacement_follows_the_comparison(): void
    {
        foreach ([[self::TEACH, self::ROBIN, 1, 90, 'asked'], [self::TEACH, self::KAIDO, 8, 450, null]] as $case) {
            [$first, $second, $seed, $index, $replacement] = $case;
            $rank = self::rank($first, $second, $seed, $index);
            $clash = $rank->read()->served(new StepNames(null))[0];
            self::assertTrue($clash['won'], $rank->at);
            self::assertSame($rank->before->battle?->attacker, $clash['attacker'], $rank->at);
            self::assertSame($replacement, $rank->after->battle?->replacement, $rank->at);
            self::assertSame(null === $replacement, null !== $rank->after->resolution->knockOut, $rank->at);
        }
    }

    /** R4: the Life card taken to the hand is named by its place to the seat that does not see it. */
    public function test_the_life_card_declined_stays_secret_to_the_other_seat(): void
    {
        $rank = self::rank(self::TEACH, self::ROBIN, 1, 93);
        $seat = (int) $rank->fact?->seat;
        $own = $rank->read()->served(new StepNames($seat))[0];
        $other = $rank->read()->served(new StepNames(1 - $seat))[0];
        self::assertSame($rank->fact?->cards[0], $own['card']);
        self::assertArrayNotHasKey('hidden', $own);
        self::assertTrue($other['hidden']);
        self::assertNotSame($own['card'], $other['card']);
    }

    /** A rank read twice gives the same bytes to every reader. */
    public function test_a_reading_is_pure(): void
    {
        $rank = self::rank(self::KAIDO, self::ROBIN, 7, 321);
        $again = self::rank(self::KAIDO, self::ROBIN, 7, 321);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                json_encode($rank->read()->served(new StepNames($viewer))),
                json_encode($again->read()->served(new StepNames($viewer))),
            );
        }
    }

    private static function rank(string $first, string $second, int $seed, int $index): DraftRank
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        foreach (DraftRanks::game($first, $second, $seed) as $at => [$before, $after, $fact]) {
            if ($index === $at + 1) {
                return new DraftRank(
                    sprintf('%s / %s #%d, rank %d', $first, $second, $seed, $index),
                    $before,
                    $after,
                    $fact,
                    $power,
                    $texts,
                );
            }
        }
        self::fail(sprintf('%s / %s #%d has no rank %d', $first, $second, $seed, $index));
    }
}
