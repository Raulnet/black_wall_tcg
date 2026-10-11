<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundModeActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-227 — les refus de Radiance (1/3) : cinq grammaires, et « *this battlefield* » vu de la source.**
 *
 * | Carte | Ce qui l'ouvre |
 * |---|---|
 * | `Hush` | le PLANCHER du coût en Power IMPRIMÉ d'un sort sur la Chain (131.3, ⚖️ n°1 en A) |
 * | `Demon Shade` | une désignation suivie de modes, et un mode GARDÉ servi non sélectionnable (355.3, ⚖️ n°2 en A) |
 */
final class RadianceRefusalsFiveGrammarsTest extends KernelTestCase
{
    private const HUSH = 'rad-041-167';

    private const DEMON_SHADE = 'rad-102-167';

    private const VANILLA = 'ogn-175-298';

    /** @return iterable<string, array{string}> */
    public static function entering(): iterable
    {
        yield 'Hush' => [self::HUSH];
        yield 'Demon Shade' => [self::DEMON_SHADE];
    }

    #[DataProvider('entering')]
    public function test_the_card_compiles(string $cardId): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile($cardId);

        self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->refusal?->value . ' ' . $compiled->detail);
    }

    /**
     * **131.3 — « *a spell with Power cost [A][A] or more* » compte les symboles de Power IMPRIMÉS**, un `[A]` valant un
     * quel que soit le domaine ; un sort sans Power imprimé vaut zéro.
     */
    public function test_hush_floors_the_printed_power_cost_of_a_spell_on_the_chain(): void
    {
        $this->skipWithoutArtifacts();

        $requirement = $this->compiler()->compile(self::HUSH)->effect?->steps[0]->requirement;

        self::assertNotNull($requirement);
        self::assertTrue($requirement->onChain, '355.9.a.2 — un sort sur la Chain');
        self::assertTrue($requirement->admitsPrintedCost(1, 2), '[A][A] — ciblable');
        self::assertTrue($requirement->admitsPrintedCost(0, 3), 'trois symboles — ciblable');
        self::assertFalse($requirement->admitsPrintedCost(5, 1), '[A] seul — non');
        self::assertFalse($requirement->admitsPrintedCost(4, null), 'aucun Power imprimé — non');
    }

    /**
     * **355.3 — avec une case OUVERTE, le second mode est servi NON SÉLECTIONNABLE**, sa raison avec lui ; le choisir
     * est refusé, et le premier déplace l'unité choisie vers la case ouverte.
     */
    public function test_demon_shade_serves_the_guarded_mode_unselectable_when_a_battlefield_is_open(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(openSecond: true);
        $this->play($board, self::DEMON_SHADE);

        $detail = $this->action()->modeDetail($board);
        self::assertNotNull($detail, '355.3 — la question est posée, un mode grisé compris');
        self::assertCount(2, $detail['modes']);
        self::assertArrayNotHasKey('selectable', $detail['modes'][0], 'le Move est offert');
        self::assertFalse($detail['modes'][1]['selectable'] ?? null, 'le Ganking est servi, non sélectionnable');
        self::assertStringContainsString('170.11.c', $detail['modes'][1]['reason'] ?? '');
        self::assertSame(['mode:0:0'], array_column($this->action()->pendingModes($board), 'id'), 'une seule action offerte');

        try {
            $this->action()->chooseMode($board, 0, RiftboundModeActions::actionId(0, 1), $this->base($board, 0));
            self::fail('355.3 — un mode non sélectionnable ne se choisit pas');
        } catch (SessionActionRefusedException $refusal) {
            self::assertSame('355.3', $refusal->rule);
        }

        $this->action()->chooseMode($board, 0, RiftboundModeActions::actionId(0, 0), $this->base($board, 0));
        $this->action()->resolve($board);

        $locations = $this->action()->pendingLocations($board);
        self::assertSame(['battlefield:1'], array_column($locations, 'locationId'), '170.11.c — la seule case ouverte');
        $this->action()->chooseLocation($board, 0, (string) $locations[0]['id']);
        $this->action()->resumeResolution($board);

        self::assertCount(1, $board->battlefieldAt(1)->units->cards(), '421 — l’unité est à la case ouverte');
        self::assertSame('p0:unit', $board->battlefieldAt(1)->units->cards()[0]->instanceId);
    }

    /** **355.3 — sans case ouverte, la condition tient** : les deux modes sont offerts, rien n'est grisé. */
    public function test_demon_shade_offers_both_modes_when_no_battlefield_is_open(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(openSecond: false);
        $this->play($board, self::DEMON_SHADE);

        $detail = $this->action()->modeDetail($board);
        self::assertNotNull($detail);
        foreach ($detail['modes'] as $mode) {
            self::assertArrayNotHasKey('selectable', $mode);
        }
        self::assertSame(['mode:0:0', 'mode:0:1'], array_column($this->action()->pendingModes($board), 'id'));

        $this->action()->chooseMode($board, 0, RiftboundModeActions::actionId(0, 1), $this->base($board, 0));
        $this->resolveAll($board);

        self::assertTrue($board->chainIsEmpty(), 'le Ganking est donné, le sort résolu');
    }

    /**
     * **359.3.e.6 — sans case ouverte, le Move n'a pas de destination** : le premier mode reste choisissable (aucune
     * règle ne rend non sélectionnable un Move sans destination — la 355.8 borne les CIBLES), et sa résolution ne déplace
     * rien.
     */
    public function test_demon_shade_moves_nothing_when_no_battlefield_is_open(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(openSecond: false);
        $this->play($board, self::DEMON_SHADE);
        $this->action()->chooseMode($board, 0, RiftboundModeActions::actionId(0, 0), $this->base($board, 0));
        $this->action()->resolve($board);

        self::assertSame([], $this->action()->pendingLocations($board), 'aucune case ouverte, aucune question');
        while (!$board->chainIsEmpty()) {
            $this->action()->resolve($board);
        }
        self::assertTrue($board->player(0)->base->contains('p0:unit'), '359.3.e.6 — l’unité reste à sa Base');
    }

    private function board(bool $openSecond): Boardgame
    {
        $board = Boardgame::newDuel('m-227', 'Alice', 'Bo', rngSeed: 227);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone), 1),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone), $openSecond ? null : 1),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));

        return $board;
    }

    private function play(Boardgame $board, string $cardId): void
    {
        $board->player(0)->hand->add(new CardInstance('p0:spell', $cardId, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(9);
        $this->action()->play($board, 0, 'p0:spell', $this->base($board, 0));
    }

    private function resolveAll(Boardgame $board): void
    {
        while (!$board->chainIsEmpty()) {
            $this->action()->resolve($board);
        }
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board, int $seat): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, $seat)['base'];

        return $base;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::HUSH) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
