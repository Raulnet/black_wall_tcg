<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Context;

use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\TestCase;

/**
 * Le contexte de jeu d'un siège, contre la fiche 1.6 et la guideline §2.1 — construit depuis des compositions
 * de fixture, sans snapshot ni partie.
 */
final class PlayGameContextTest extends TestCase
{
    private const FORBIDDEN = [Boardgame::class, Player::class, Zone::class];

    public function testAtLevelOneTheOpponentDecklistIsRefusedNamingItsBox(): void
    {
        $context = $this->context(InformationBoxes::fromLevel(InformationLevel::One, true));

        self::assertFalse($context->has(InformationBox::OpponentDecklist));

        try {
            $context->opponentDecklist();
            self::fail('opponent_decklist is not checked at level 1');
        } catch (InformationNotChecked $e) {
            self::assertSame(InformationBox::OpponentDecklist, $e->box);
            self::assertStringContainsString('opponent_decklist', $e->getMessage());
        }
    }

    public function testAtLevelTwoTheOpponentDecklistIsGiven(): void
    {
        $opponent = $this->composition(41);
        $context = $this->context(InformationBoxes::fromLevel(InformationLevel::Two, true), $opponent);

        self::assertTrue($context->has(InformationBox::OpponentDecklist));
        self::assertSame($opponent, $context->opponentDecklist());
    }

    /** `has()` répond sans rien lire, et suit l'ensemble coché. */
    public function testHasAnswersBeforeReading(): void
    {
        $boxes = InformationBoxes::fromLevel(InformationLevel::One, true);
        $context = $this->context($boxes);

        foreach (InformationBox::cases() as $box) {
            self::assertSame($boxes->has($box), $context->has($box), $box->value);
        }
        self::assertFalse($context->has(InformationBox::FullState));
    }

    /** L'ensemble ne retient pas son chemin (`InformationBoxes#deux-chemins`) : c'est le contexte qui refuse. */
    public function testASetHoldingFullStateIsRefusedByTheContext(): void
    {
        try {
            $this->context(InformationBoxes::forAnalysis(InformationBox::FullState));
            self::fail('a play context never holds full_state');
        } catch (InformationBoxesException $e) {
            self::assertSame(InformationBox::FullState, $e->box);
            self::assertStringContainsString('full_state', $e->getMessage());
        }
    }

    /** Absent, jamais vide ni nul (RFT-IA-003) : la composition adverse sans sa case est refusée. */
    public function testAnOpponentDecklistWithoutItsBoxIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('opponent_decklist');

        $this->context(InformationBoxes::fromLevel(InformationLevel::One, true), $this->composition(40));
    }

    public function testACheckedOpponentDecklistMustBeGiven(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('opponent_decklist');

        $this->context(InformationBoxes::fromLevel(InformationLevel::Two, true));
    }

    public function testItIsBuiltWithoutASnapshot(): void
    {
        $own = $this->composition(39);
        $context = $this->context(InformationBoxes::fromLevel(InformationLevel::One, true), own: $own);

        self::assertSame(1, $context->seatIndex);
        self::assertSame($own, $context->ownDecklist);
        self::assertEquals(Knowledge::empty(), $context->knowledge);
        self::assertEquals(Projection::none(), $context->projection);
    }

    /** Ni paramètre public ni propriété de `Boardgame`, `Player` ou `Zone` — la partie n'est pas atteignable. */
    public function testNothingPublicTakesOrHoldsTheBoard(): void
    {
        foreach ([PlayGameContext::class, Knowledge::class, Projection::class] as $class) {
            $reflection = new \ReflectionClass($class);
            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getParameters() as $parameter) {
                    self::assertNotContains($this->typeName($parameter->getType()), self::FORBIDDEN, sprintf(
                        '%s::%s($%s)',
                        $class,
                        $method->getName(),
                        $parameter->getName(),
                    ));
                }
            }
            foreach ($reflection->getProperties() as $property) {
                self::assertNotContains(
                    $this->typeName($property->getType()),
                    self::FORBIDDEN,
                    $class . '::$' . $property->getName(),
                );
            }
        }
    }

    private function typeName(?\ReflectionType $type): ?string
    {
        return $type instanceof \ReflectionNamedType ? $type->getName() : null;
    }

    private function context(
        InformationBoxes $boxes,
        ?RiftboundDeckComposition $opponent = null,
        ?RiftboundDeckComposition $own = null,
    ): PlayGameContext {
        return new PlayGameContext(
            1,
            $boxes,
            $own ?? $this->composition(39),
            Knowledge::empty(),
            Projection::none(),
            $opponent,
        );
    }

    private function composition(int $mainDeckSize): RiftboundDeckComposition
    {
        return new RiftboundDeckComposition([], $mainDeckSize, ['fury' => 12], 12);
    }
}
