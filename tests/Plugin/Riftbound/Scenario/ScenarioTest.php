<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioConfidence;
use App\Plugin\Riftbound\Scenario\ScenarioLine;
use App\Plugin\Riftbound\Scenario\ScenarioOutcome;
use App\Plugin\Riftbound\Scenario\ScenarioPosition;
use App\Plugin\Riftbound\Scenario\ScenarioPositionKind;
use App\Plugin\Riftbound\Scenario\ScenarioRevision;
use App\Plugin\Riftbound\Scenario\ScenarioSource;
use App\Plugin\Riftbound\Scenario\ScenarioSourceKind;
use App\Plugin\Riftbound\Scenario\ScenarioVerdict;
use App\Plugin\Riftbound\Scenario\SeatUnderTest;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task 1.11 — un `Scenario` valide se construit à la main pour chacune des deux formes de position, et chaque
 * invariant refuse avec son chemin et son refus nommé (`Scenario` `#invariants`).
 */
final class ScenarioTest extends TestCase
{
    public function testAScenarioFromTheStartIsBuiltByHand(): void
    {
        $scenario = self::scenario(position: self::fromStart());

        self::assertSame('utrecht-a', $scenario->slug);
        self::assertSame(ScenarioPositionKind::FromStart, $scenario->position->kind);
        self::assertSame(['Lux Proving Grounds', 'Garen Proving Grounds'], $scenario->position->decks());
        self::assertSame(['OGN-001', 'OGN-002'], $scenario->position->orders()['shuffle:main_deck:0']);
        self::assertSame(['turn_order' => 1, 'battlefield_selection:0' => 2], $scenario->position->picks());
        self::assertSame(['hold', 'commit'], $scenario->lineNames());
        self::assertSame('commit', $scenario->expectedLine()->name);
        self::assertSame(ScenarioConfidence::Medium, $scenario->verdict->confidence);
        self::assertSame('2026-11-07', $scenario->revisions[0]->iso());
        self::assertSame(['own_decklist', 'own_hand', 'public_information'], $scenario->seatUnderTest->boxes->ids());
        self::assertSame(['reaction' => ['pass']], $scenario->opponentAnswers);
        self::assertNull($scenario->source->locator);
    }

    public function testAScenarioFromASnapshotIsBuiltByHand(): void
    {
        $scenario = self::scenario(position: ScenarioPosition::fromSnapshot(12, 0));

        self::assertSame(ScenarioPositionKind::FromSnapshot, $scenario->position->kind);
        self::assertSame(12, $scenario->position->session());
        self::assertSame(0, $scenario->position->rank());
    }

    public function testAFieldOfTheOtherPositionFormIsAProgrammingError(): void
    {
        $this->expectException(LogicException::class);

        ScenarioPosition::fromSnapshot(12, 3)->decks();
    }

    public function testTheSeatBoxesAreAnInformationBoxesForPlay(): void
    {
        $seat = SeatUnderTest::fromIds(1, 'deck_plan', ['own_decklist', 'public_information', 'seen_cards_count', 'draw_probabilities']);

        self::assertTrue($seat->boxes->has(InformationBox::DrawProbabilities));
        self::assertSame(1, $seat->index);
    }

    /**
     * @return iterable<string, array{\Closure(): mixed, string, string}>
     */
    public static function refusals(): iterable
    {
        yield 'one line' => [
            static fn () => self::scenario(lines: [self::line('commit')]),
            'lines',
            InvalidScenario::TOO_FEW_LINES,
        ];
        yield 'duplicate line name' => [
            static fn () => self::scenario(lines: [self::line('hold'), self::line('commit'), self::line('hold')]),
            'lines[2].name',
            InvalidScenario::DUPLICATE_LINE,
        ];
        yield 'expected line names no line' => [
            static fn () => self::scenario(verdict: new ScenarioVerdict('bluff', ScenarioConfidence::High)),
            'verdict.expected_line',
            InvalidScenario::UNKNOWN_EXPECTED_LINE,
        ];
        yield 'no revision' => [
            static fn () => self::scenario(revisions: []),
            'revisions',
            InvalidScenario::NO_REVISION,
        ];
        yield 'date not ISO' => [
            static fn () => ScenarioRevision::fromIso('07/11/2026', 'création', 'premier jet'),
            'revisions[*].date',
            InvalidScenario::INVALID_DATE,
        ];
        yield 'date that does not exist' => [
            static fn () => ScenarioRevision::fromIso('2026-02-30', 'création', 'premier jet'),
            'revisions[*].date',
            InvalidScenario::INVALID_DATE,
        ];
        yield 'slug off the pattern' => [
            static fn () => self::scenario(slug: 'Utrecht A'),
            'slug',
            InvalidScenario::PATTERN,
        ];
        yield 'line name off the pattern' => [
            static fn () => self::line('Commit!'),
            'lines[*].name',
            InvalidScenario::PATTERN,
        ];
        yield 'line without action' => [
            static fn () => new ScenarioLine('hold', [], self::outcome(), self::outcome(), self::outcome()),
            'lines[*].actions',
            InvalidScenario::EMPTY,
        ];
        yield 'empty title' => [
            static fn () => self::scenario(title: ' '),
            'title',
            InvalidScenario::EMPTY,
        ];
        yield 'empty outcome condition' => [
            static fn () => new ScenarioOutcome('gagne le combat', '', 'lines[*].punitive'),
            'lines[*].punitive.condition',
            InvalidScenario::EMPTY,
        ];
        yield 'empty source summary' => [
            static fn () => new ScenarioSource(ScenarioSourceKind::Vod, 'https://example.test/vod', ''),
            'source.summary',
            InvalidScenario::EMPTY,
        ];
        yield 'one deck' => [
            static fn () => ScenarioPosition::fromStart(['Lux Proving Grounds'], [], []),
            'position.from_start.decks',
            InvalidScenario::DECK_COUNT,
        ];
        yield 'three decks' => [
            static fn () => ScenarioPosition::fromStart(['a', 'b', 'c'], [], []),
            'position.from_start.decks',
            InvalidScenario::DECK_COUNT,
        ];
        yield 'seat index 2' => [
            static fn () => SeatUnderTest::fromIds(2, 'deck_plan', []),
            'seat_under_test.index',
            InvalidScenario::SEAT_INDEX,
        ];
        yield 'order on a third seat' => [
            static fn () => ScenarioPosition::fromStart(['a', 'b'], ['shuffle:main_deck:2' => ['OGN-001']], []),
            'position.from_start.orders.shuffle:main_deck:2',
            InvalidScenario::UNKNOWN_OPERATION,
        ];
        yield 'pick under an order name' => [
            static fn () => ScenarioPosition::fromStart(['a', 'b'], ['turn_order' => ['OGN-001']], []),
            'position.from_start.orders.turn_order',
            InvalidScenario::UNKNOWN_OPERATION,
        ];
        yield 'order under a pick name' => [
            static fn () => ScenarioPosition::fromStart(['a', 'b'], [], ['shuffle:rune_deck:0' => 0]),
            'position.from_start.picks.shuffle:rune_deck:0',
            InvalidScenario::UNKNOWN_OPERATION,
        ];
        yield 'recycle without its reason' => [
            static fn () => ScenarioPosition::fromStart(['a', 'b'], ['recycle:0' => ['OGN-001']], []),
            'position.from_start.orders.recycle:0',
            InvalidScenario::UNKNOWN_OPERATION,
        ];
        yield 'card named by its name' => [
            static fn () => ScenarioPosition::fromStart(['a', 'b'], ['shuffle:main_deck:1' => ['Jinx']], []),
            'position.from_start.orders.shuffle:main_deck:1[0]',
            InvalidScenario::PATTERN,
        ];
        yield 'negative pick' => [
            static fn () => ScenarioPosition::fromStart(['a', 'b'], [], ['battlefield_selection:1' => -1]),
            'position.from_start.picks.battlefield_selection:1',
            InvalidScenario::OUT_OF_RANGE,
        ];
        yield 'session zero' => [
            static fn () => ScenarioPosition::fromSnapshot(0, 0),
            'position.from_snapshot.session',
            InvalidScenario::OUT_OF_RANGE,
        ];
        yield 'negative rank' => [
            static fn () => ScenarioPosition::fromSnapshot(4, -1),
            'position.from_snapshot.rank',
            InvalidScenario::OUT_OF_RANGE,
        ];
        yield 'full state in play' => [
            static fn () => SeatUnderTest::fromIds(0, 'deck_plan', ['full_state']),
            'seat_under_test.boxes',
            InvalidScenario::INVALID_BOXES,
        ];
        yield 'full state through the typed constructor' => [
            static fn () => new SeatUnderTest(0, 'deck_plan', InformationBoxes::forAnalysis(InformationBox::FullState)),
            'seat_under_test.boxes',
            InvalidScenario::INVALID_BOXES,
        ];
        yield 'box without its dependency' => [
            static fn () => SeatUnderTest::fromIds(0, 'deck_plan', ['draw_probabilities']),
            'seat_under_test.boxes',
            InvalidScenario::INVALID_BOXES,
        ];
        yield 'box listed twice' => [
            static fn () => SeatUnderTest::fromIds(0, 'deck_plan', ['own_hand', 'own_hand']),
            'seat_under_test.boxes',
            InvalidScenario::INVALID_BOXES,
        ];
        yield 'unknown awaiting kind in the answers' => [
            static fn () => self::scenario(opponentAnswers: ['bluff' => ['pass']]),
            'opponent_answers',
            InvalidScenario::INVALID_ANSWERS,
        ];
    }

    /**
     * @param \Closure(): mixed $build
     */
    #[DataProvider('refusals')]
    public function testAnInvalidScenarioCannotExist(\Closure $build, string $path, string $refusal): void
    {
        try {
            $build();
        } catch (InvalidScenario $invalid) {
            self::assertSame($path, $invalid->path);
            self::assertSame($refusal, $invalid->refusal);
            self::assertStringContainsString($path, $invalid->getMessage());

            return;
        }

        self::fail(sprintf('Expected the refusal "%s" at "%s".', $refusal, $path));
    }

    /**
     * @param array<string, list<string>>|null $opponentAnswers
     * @param list<ScenarioLine>|null          $lines
     * @param list<ScenarioRevision>|null      $revisions
     */
    private static function scenario(
        string $slug = 'utrecht-a',
        string $title = 'Utrecht A — tenir ou engager',
        ?ScenarioPosition $position = null,
        ?array $opponentAnswers = null,
        ?array $lines = null,
        ?ScenarioVerdict $verdict = null,
        ?array $revisions = null,
    ): Scenario {
        return new Scenario(
            $slug,
            $title,
            new ScenarioSource(ScenarioSourceKind::Sheet, 'fiche utrecht-a', 'deux lignes au tour 3, en nos mots'),
            $position ?? self::fromStart(),
            SeatUnderTest::fromIds(0, 'deck_plan', ['own_decklist', 'own_hand', 'public_information']),
            $opponentAnswers ?? ['reaction' => ['pass']],
            $lines ?? [self::line('hold'), self::line('commit')],
            'une position de tempo qui profite au siège 0',
            "l'adversaire n'a pas de réaction à deux",
            "une réaction à deux en main d'en face",
            $verdict ?? new ScenarioVerdict('commit', ScenarioConfidence::Medium),
            $revisions ?? [ScenarioRevision::fromIso('2026-11-07', 'création', 'premier jet')],
        );
    }

    private static function fromStart(): ScenarioPosition
    {
        return ScenarioPosition::fromStart(
            ['Lux Proving Grounds', 'Garen Proving Grounds'],
            ['shuffle:main_deck:0' => ['OGN-001', 'OGN-002'], 'recycle:mulligan:1' => ['SFD-R12a*']],
            ['turn_order' => 1, 'battlefield_selection:0' => 2],
        );
    }

    private static function line(string $name): ScenarioLine
    {
        return new ScenarioLine($name, ['play:' . $name], self::outcome(), self::outcome(), self::outcome());
    }

    private static function outcome(): ScenarioOutcome
    {
        return new ScenarioOutcome('le siège garde la main', "l'adversaire passe");
    }
}
