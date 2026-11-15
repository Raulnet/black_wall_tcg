<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\OnePieceCardGame\Deck\Legality\DeckVerdictState;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceDeckVerdict;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDeckVerdict` (one-piece E2/2.3, design spec §5.1): three states in their order of priority, the counts of
 * checks, the failing subjects and the culprit cards — and « to check » is never « legal ».
 */
final class OnePieceDeckVerdictTest extends TestCase
{
    public function test_a_checklist_that_passes_everywhere_is_legal(): void
    {
        $verdict = (new OnePieceDeckVerdict())->of([$this->pass('leaderCount'), $this->pass('deckSize')]);

        self::assertSame(DeckVerdictState::Legal, $verdict->state);
        self::assertSame([0, 0, [], []], [
            $verdict->failingCount, $verdict->openCount, $verdict->failingSubjects, $verdict->culpritCardIds,
        ]);
        self::assertSame('Legal', $verdict->label());
    }

    /** The two checks that are OPEN by construction (format, 5.1.2.4) keep the deck out of « Legal ». */
    public function test_no_failure_and_open_points_is_to_check_and_never_legal(): void
    {
        $verdict = (new OnePieceDeckVerdict())->of([
            $this->pass('deckSize'),
            $this->check('formatLegality', LegalityCheck::OPEN, [7]),
            $this->check('constructionOverrides', LegalityCheck::OPEN, [9]),
            $this->check('constructionOverrides', LegalityCheck::OPEN, [11]),
        ]);

        self::assertSame(DeckVerdictState::ToCheck, $verdict->state);
        self::assertNotSame(DeckVerdictState::Legal, $verdict->state);
        self::assertSame(3, $verdict->openCount);
        self::assertSame(0, $verdict->failingCount);
        self::assertSame([], $verdict->culpritCardIds, 'an open point accuses no card');
        self::assertSame('Construction holds — 3 points to check by hand', $verdict->label());
    }

    public function test_one_open_point_is_singular(): void
    {
        $verdict = (new OnePieceDeckVerdict())->of([$this->check('formatLegality', LegalityCheck::OPEN)]);

        self::assertSame('Construction holds — 1 point to check by hand', $verdict->label());
    }

    /** One FAIL outweighs any number of OPEN: priority, and the open points are still counted. */
    public function test_a_single_failure_outweighs_open_points(): void
    {
        $verdict = (new OnePieceDeckVerdict())->of([
            $this->check('formatLegality', LegalityCheck::OPEN),
            $this->check('deckSize', LegalityCheck::FAIL),
            $this->check('constructionOverrides', LegalityCheck::OPEN),
        ]);

        self::assertSame(DeckVerdictState::NotLegal, $verdict->state);
        self::assertSame([1, 2], [$verdict->failingCount, $verdict->openCount]);
        self::assertSame(['deckSize'], $verdict->failingSubjects);
        self::assertSame([], $verdict->culpritCardIds, 'a deck of the wrong size accuses no card');
        self::assertSame('Not legal — 1 check failing', $verdict->label());
    }

    /** Culprits come from the FAIL lines only, once each, in checklist order; subjects likewise. */
    public function test_failing_subjects_and_culprits_are_deduplicated_in_checklist_order(): void
    {
        $verdict = (new OnePieceDeckVerdict())->of([
            $this->check('deckCategories', LegalityCheck::FAIL, [42, 5]),
            $this->pass('deckSize'),
            $this->check('formatLegality', LegalityCheck::OPEN, [99]),
            $this->check('deckColours', LegalityCheck::FAIL, [5, 17]),
            $this->check('copiesByNumber', LegalityCheck::FAIL, [17, 3, 3]),
        ]);

        self::assertSame(DeckVerdictState::NotLegal, $verdict->state);
        self::assertSame(3, $verdict->failingCount);
        self::assertSame(1, $verdict->openCount);
        self::assertSame(['deckCategories', 'deckColours', 'copiesByNumber'], $verdict->failingSubjects);
        self::assertSame([42, 5, 17, 3], $verdict->culpritCardIds);
        self::assertSame('Not legal — 3 checks failing', $verdict->label());
    }

    public function test_an_empty_checklist_has_no_verdict(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new OnePieceDeckVerdict())->of([]);
    }

    public function test_an_unknown_status_is_refused_not_read_as_a_pass(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new OnePieceDeckVerdict())->of([$this->pass('deckSize'), $this->check('deckSize', 'warning')]);
    }

    private function pass(string $subject): LegalityCheck
    {
        return $this->check($subject, LegalityCheck::PASS);
    }

    /** @param list<int> $cardIds */
    private function check(string $subject, string $status, array $cardIds = []): LegalityCheck
    {
        return new LegalityCheck($subject, $status, '5.1.2', $cardIds, $subject);
    }
}
