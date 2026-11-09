<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Game\Decision\Belief\DrawProbabilities;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\OpponentPlanFamily;
use App\Plugin\Riftbound\Game\Decision\Belief\PlanHypothesis;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCard;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCards;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * La Connaissance aux niveaux 1 et 2, contre la fiche 1.12 : chaque accesseur refuse sans sa case et répond
 * avec elle, `empty()` ne porte rien, et un champ sans sa case (ou l'inverse) est refusé à la construction ; et
 * contre la fiche 1.13 : les hypothèses de plans adverses sont là à tout niveau, jamais vides.
 */
final class KnowledgeTest extends TestCase
{
    /** @return iterable<string, array{InformationBox, \Closure(Knowledge): mixed}> */
    public static function accessors(): iterable
    {
        yield 'publicFacts' => [InformationBox::PublicInformation, static fn (Knowledge $k) => $k->publicFacts()];
        yield 'seenCards' => [InformationBox::SeenCardsCount, static fn (Knowledge $k) => $k->seenCards()];
        yield 'opponentDecklist' => [
            InformationBox::OpponentDecklist,
            static fn (Knowledge $k) => $k->opponentDecklist(),
        ];
        yield 'drawProbabilities' => [
            InformationBox::DrawProbabilities,
            static fn (Knowledge $k) => $k->drawProbabilities(),
        ];
    }

    /** @param \Closure(Knowledge): mixed $read */
    #[DataProvider('accessors')]
    public function testEmptyRefusesEveryAccessorNamingItsBox(InformationBox $box, \Closure $read): void
    {
        $knowledge = Knowledge::empty();

        self::assertSame([], $knowledge->boxes->ids());
        self::assertFalse($knowledge->has($box));
        $this->assertRefused($box, static fn () => $read($knowledge));
    }

    /** @param \Closure(Knowledge): mixed $read */
    #[DataProvider('accessors')]
    public function testLevelTwoAnswersEveryAccessor(InformationBox $box, \Closure $read): void
    {
        $knowledge = $this->levelTwo();

        self::assertTrue($knowledge->has($box));
        self::assertIsObject($read($knowledge));
    }

    public function testLevelOneAnswersPublicFactsAndRefusesTheRest(): void
    {
        $facts = $this->publicFacts();
        $knowledge = new Knowledge(InformationBoxes::fromLevel(InformationLevel::One, true), $facts);

        self::assertSame($facts, $knowledge->publicFacts());
        $this->assertRefused(InformationBox::SeenCardsCount, static fn () => $knowledge->seenCards());
        $this->assertRefused(InformationBox::OpponentDecklist, static fn () => $knowledge->opponentDecklist());
        $this->assertRefused(InformationBox::DrawProbabilities, static fn () => $knowledge->drawProbabilities());
    }

    public function testLevelTwoReturnsWhatItWasGiven(): void
    {
        $facts = $this->publicFacts();
        $seen = $this->seenCards();
        $decklist = $this->composition();
        $draws = new DrawProbabilities(['ogn-001' => 0.4], ['ogn-777' => 0.25]);

        $knowledge = new Knowledge(
            InformationBoxes::fromLevel(InformationLevel::Two, true),
            $facts,
            $seen,
            $decklist,
            $draws,
        );

        self::assertSame($facts, $knowledge->publicFacts());
        self::assertSame($seen, $knowledge->seenCards());
        self::assertSame($decklist, $knowledge->opponentDecklist());
        self::assertSame($draws, $knowledge->drawProbabilities());
        self::assertSame(['ogn-777' => 0.25], $knowledge->drawProbabilities()->opponent());
    }

    public function testAFieldWithoutItsBoxIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"seen_cards_count" is not checked');

        new Knowledge(
            InformationBoxes::fromLevel(InformationLevel::One, true),
            $this->publicFacts(),
            $this->seenCards(),
        );
    }

    public function testACheckedBoxWithoutItsFieldIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"public_information" is checked');

        new Knowledge(InformationBoxes::fromLevel(InformationLevel::One, true));
    }

    public function testCheckedOpponentDecklistWithoutItsDrawProbabilitiesIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('opponent_decklist');

        new Knowledge(
            InformationBoxes::fromLevel(InformationLevel::Two, true),
            $this->publicFacts(),
            $this->seenCards(),
            $this->composition(),
            new DrawProbabilities(['ogn-001' => 0.4]),
        );
    }

    public function testOpponentDrawProbabilitiesWithoutTheOpponentDecklistAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('opponent_decklist');

        new Knowledge(
            InformationBoxes::forPlay(
                InformationBox::OwnDecklist,
                InformationBox::PublicInformation,
                InformationBox::SeenCardsCount,
                InformationBox::DrawProbabilities,
            ),
            $this->publicFacts(),
            $this->seenCards(),
            null,
            new DrawProbabilities(['ogn-001' => 0.4], ['ogn-777' => 0.25]),
        );
    }

    /** Sans la decklist adverse, les probabilités ne portent que la sienne, et celles d'en face refusent. */
    public function testWithoutTheOpponentDecklistOnlyOwnDrawProbabilitiesAreCarried(): void
    {
        $knowledge = new Knowledge(
            InformationBoxes::forPlay(
                InformationBox::OwnDecklist,
                InformationBox::PublicInformation,
                InformationBox::SeenCardsCount,
                InformationBox::DrawProbabilities,
            ),
            $this->publicFacts(),
            $this->seenCards(),
            null,
            new DrawProbabilities(['ogn-001' => 0.4]),
        );

        self::assertSame(['ogn-001' => 0.4], $knowledge->drawProbabilities()->own());
        self::assertFalse($knowledge->drawProbabilities()->hasOpponent());
        $this->assertRefused(
            InformationBox::OpponentDecklist,
            static fn () => $knowledge->drawProbabilities()->opponent(),
        );
    }

    public function testEmptyCarriesTheThreeFamiliesUnsupported(): void
    {
        $plans = Knowledge::empty()->opponentPlans();

        self::assertEquals(PlanHypothesis::all(), $plans);
        self::assertSame(
            OpponentPlanFamily::cases(),
            array_map(static fn (PlanHypothesis $h): OpponentPlanFamily => $h->family, $plans),
        );
        foreach ($plans as $hypothesis) {
            self::assertNull($hypothesis->plausibility->value);
        }
    }

    /** Les plans adverses ne sont derrière aucune case : niveaux 1 et 2 les portent aussi. */
    public function testOpponentPlansArePresentAtEveryLevel(): void
    {
        $levelOne = new Knowledge(InformationBoxes::fromLevel(InformationLevel::One, true), $this->publicFacts());

        self::assertEquals(PlanHypothesis::all(), $levelOne->opponentPlans());
        self::assertEquals(PlanHypothesis::all(), $this->levelTwo()->opponentPlans());
    }

    public function testGivenOpponentPlansAreReturned(): void
    {
        $plans = [PlanHypothesis::unsupported(OpponentPlanFamily::DelayedCombo)];
        $knowledge = new Knowledge(InformationBoxes::forPlay(), opponentPlans: $plans);

        self::assertSame($plans, $knowledge->opponentPlans());
    }

    public function testEmptyOpponentPlansAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('never empty');

        new Knowledge(InformationBoxes::forPlay(), opponentPlans: []);
    }

    private function assertRefused(InformationBox $box, \Closure $read): void
    {
        try {
            $read();
            self::fail(sprintf('"%s" is not checked: reading it must refuse', $box->value));
        } catch (InformationNotChecked $e) {
            self::assertSame($box, $e->box);
            self::assertStringContainsString($box->value, $e->getMessage());
        }
    }

    private function levelTwo(): Knowledge
    {
        return new Knowledge(
            InformationBoxes::fromLevel(InformationLevel::Two, true),
            $this->publicFacts(),
            $this->seenCards(),
            $this->composition(),
            new DrawProbabilities(['ogn-001' => 0.4], ['ogn-777' => 0.25]),
        );
    }

    private function publicFacts(): PublicFacts
    {
        $seat = new SeatPublicFacts(4, 30, 10, [], [], [], [], [], [], [], [], [], 0, 0, [], [], []);

        return new PublicFacts([0 => $seat, 1 => $seat], [], [], new PublicTurn(1, 0, 'main'), []);
    }

    private function seenCards(): SeenCards
    {
        return new SeenCards([1 => [new SeenCard('ogn-777', 1, ZoneId::Chain)]]);
    }

    private function composition(): RiftboundDeckComposition
    {
        return new RiftboundDeckComposition([], 39, ['fury' => 12], 12);
    }
}
