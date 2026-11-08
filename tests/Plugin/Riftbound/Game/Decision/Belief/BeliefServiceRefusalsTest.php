<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Exception\InvalidPublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Belief\DrawProbabilityCalculator;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\OwnOutOfDeck;
use App\Plugin\Riftbound\Game\Decision\Belief\PlanHypothesis;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCardsCounter;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\TestCase;

/**
 * `BeliefService` (fiche 3.8) — les refus nommés, la Connaissance sans niveau 2, le relevé de soi, et le `grep` qui
 * tient « *le snapshot de jeu ne stocke ni Connaissance ni Projection* » (guideline §3.1). Sans base : des masques
 * écrits à la main, réduits aux clefs que le service lit. L'égalité des deux modes sur une partie jouée est
 * `BeliefServiceTest`.
 */
final class BeliefServiceRefusalsTest extends TestCase
{
    private const GAME = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game';

    public function testFullStateIsRefused(): void
    {
        $this->expectException(InformationBoxesException::class);
        $this->service()->rebuild(
            $this->history(),
            InformationBoxes::fromLevel(InformationLevel::Three, false),
            $this->composition('mine'),
            $this->composition('theirs'),
        );
    }

    public function testACheckedOpponentDecklistWithoutAListIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('opponent_decklist');
        $this->service()->rebuild(
            $this->history(),
            InformationBoxes::fromLevel(InformationLevel::Two, true),
            $this->composition('mine'),
            null,
        );
    }

    public function testAKnowledgeTheServiceDidNotProduceDoesNotExtend(): void
    {
        $this->expectException(\LogicException::class);
        $this->service()->extend(Knowledge::empty(), $this->step(1));
    }

    public function testAStepAtOrBeforeTheLastRankIsNotTheNextStep(): void
    {
        $knowledge = $this->levelOne($this->history());

        $refusals = [1 => InvalidPublicHistory::DUPLICATE_RANK, 0 => InvalidPublicHistory::OUT_OF_ORDER];
        foreach ($refusals as $rank => $code) {
            try {
                $this->service()->extend($knowledge, $this->step($rank));
                self::fail(sprintf('rank %d was accepted', $rank));
            } catch (InvalidPublicHistory $refused) {
                self::assertSame($code, $refused->refusal);
            }
        }
    }

    public function testAStepSeenByTheOtherSeatIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('seen by seat 1');
        $this->service()->extend($this->levelOne($this->history()), $this->step(2, viewer: 1));
    }

    /** Aucune case du niveau 2 : `has()` faux et l'accesseur refuse, mais les trois familles sont là. */
    public function testWithoutLevelTwoNothingOfItIsCarriedButThePlansAre(): void
    {
        foreach ([InformationBoxes::forPlay(), InformationBoxes::fromLevel(InformationLevel::One, true)] as $boxes) {
            $knowledge = $this->service()->rebuild($this->history(), $boxes, $this->composition('mine'), null);

            foreach ([InformationBox::SeenCardsCount, InformationBox::OpponentDecklist,
                InformationBox::DrawProbabilities] as $box) {
                self::assertFalse($knowledge->has($box));
            }
            self::assertEquals(PlanHypothesis::all(), $knowledge->opponentPlans());
            try {
                $knowledge->seenCards();
                self::fail('seen cards were readable without their box');
            } catch (InformationNotChecked) {
            }
        }
    }

    /** Une liste adverse fournie sans sa case n'entre pas : la case décide, pas l'appelant (RFT-IA-003). */
    public function testAnOpponentDecklistWithoutItsBoxIsLeftOut(): void
    {
        $knowledge = $this->levelOne($this->history(), $this->composition('theirs'));

        self::assertFalse($knowledge->has(InformationBox::OpponentDecklist));
        self::assertTrue($knowledge->has(InformationBox::PublicInformation));
        self::assertSame(3, $knowledge->publicFacts()->seat(0)->handSize);
    }

    /**
     * Le relevé de soi : main, Trash et Champion Zone comptent, la carte révélée reste dans le deck (425.1.a.2), le
     * Champion choisi est retiré une fois (103.3.a.1), une carte hors du deck principal n'a pas de ligne.
     */
    public function testTheOwnOutOfDeckReadsTheMaskAndSetsTheChampionAside(): void
    {
        $out = (new OwnOutOfDeck(new SeenCardsCounter()))->of(
            $this->projection(0, 3),
            0,
            $this->composition('mine', champion: 'mine-a'),
        );

        self::assertSame(['mine-a' => 1, 'mine-b' => 1], $out);
    }

    /** §3.1 — aucun `jsonSerialize()` de `Game/` ne nomme la Connaissance : aucun snapshot ne peut la porter. */
    public function testNoJsonSerializeOfGameNamesTheKnowledge(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::GAME));
        $serializers = 0;
        foreach ($files as $file) {
            if (!$file->isFile() || 'php' !== $file->getExtension()) {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            if (!str_contains($source, 'function jsonSerialize')) {
                continue;
            }
            ++$serializers;
            $pattern = '/\bKnowledge\b|BeliefTrail|SeenTally/';
            self::assertDoesNotMatchRegularExpression($pattern, $source, $file->getPathname());
        }

        self::assertGreaterThan(10, $serializers, 'the scan found the serializers of Game/');
    }

    private function levelOne(PublicHistory $history, ?RiftboundDeckComposition $opponent = null): Knowledge
    {
        return $this->service()->rebuild(
            $history,
            InformationBoxes::fromLevel(InformationLevel::One, true),
            $this->composition('mine'),
            $opponent,
        );
    }

    private function history(): PublicHistory
    {
        return new PublicHistory(0, [$this->step(0), $this->step(1)]);
    }

    private function step(int $rank, int $viewer = 0): PublicStep
    {
        return new PublicStep($rank, $this->projection($viewer, 3));
    }

    /** @return array<string, mixed> */
    private function projection(int $viewer, int $handCount): array
    {
        $card = static fn (string $instance, string $cardId): array => ['instanceId' => $instance, 'cardId' => $cardId];

        return [
            'viewerSeat' => $viewer,
            'turn' => ['n' => 1, 'player' => 0, 'phase' => 'main'],
            'battlefields' => [],
            'chain' => ['items' => []],
            'shown' => [['kind' => 'reveal', 'seat' => 0, 'cards' => [$card('p0:mine-b:2', 'mine-b')]]],
            'seats' => [
                [
                    'index' => 0, 'handCount' => $handCount, 'mainDeckCount' => 30, 'runeDeckCount' => 10,
                    'hand' => 0 === $viewer ? [$card('p0:mine-a:1', 'mine-a'), $card('p0:token:0', 'token')] : null,
                    'trash' => [$card('p0:mine-b:0', 'mine-b')],
                    'champion' => $card('p0:mine-a:0', 'mine-a'),
                    'hasMulliganed' => true,
                    'points' => 0,
                ],
                [
                    'index' => 1, 'points' => 0, 'handCount' => 4, 'mainDeckCount' => 31, 'runeDeckCount' => 10,
                    'hand' => null,
                ],
            ],
        ];
    }

    private function composition(string $prefix, ?string $champion = null): RiftboundDeckComposition
    {
        $cards = [];
        foreach (['a', 'b', 'c'] as $suffix) {
            $card = (new CardRiftbound())->setName("{$prefix} {$suffix}");
            $card->setOriginId("{$prefix}-{$suffix}");
            $cards["{$prefix}-{$suffix}"] = ['card' => $card, 'quantity' => 3];
        }

        return new RiftboundDeckComposition(
            $cards,
            39,
            [],
            12,
            chosenChampion: null === $champion ? null : $cards[$champion]['card'],
        );
    }

    private function service(): BeliefService
    {
        $counter = new SeenCardsCounter();

        return new BeliefService(
            $counter,
            new DrawProbabilityCalculator(new Hypergeometric()),
            new PublicFactsReader(),
            new OwnOutOfDeck($counter),
        );
    }
}
