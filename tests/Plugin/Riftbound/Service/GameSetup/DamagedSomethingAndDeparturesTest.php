<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-154 T1 — trois lectures sans nouvelle question**, sur les artefacts réels.
 *
 * - `Warwick, Hunter` (ogn-159-298) — « *kill all DAMAGED enemy units here* » : un état LU (142.2),
 *   jamais l'historique du tour ({@see TargetState} `#blessee-est-un-etat-lu`) ;
 * - `Miss Fortune, Captain` (ogn-162-298) — « *ready SOMETHING ELSE that's exhausted* » : une cible
 *   sans classification, bornée par l'état (416.1, 355.9.a, 355.9.a.4) ;
 * - `Stealthy Pursuer` (ogn-177-298) et `Back-Alley Bar` (ogn-277-298) — « *moves FROM here* » : la
 *   Location QUITTÉE, portée par le cri (421.1, `EventFact` `#dou-part-le-move`).
 */
final class DamagedSomethingAndDeparturesTest extends KernelTestCase
{
    private const WARWICK = 'ogn-159-298';

    private const MISS_FORTUNE = 'ogn-162-298';

    private const PURSUER = 'ogn-177-298';

    private const BAR = 'ogn-277-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    private const LEGEND = 'unl-189-219';

    private const RUNE = 'ogn-126-298';

    public function test_the_five_impressions_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::WARWICK, self::MISS_FORTUNE, 'ogn-162a-298', self::PURSUER, self::BAR] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_warwick_kills_the_damaged_enemy_units_here_and_no_other(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $warwick = $this->at($board, 0, new CardInstance('p0:warwick', self::WARWICK, 0, 0, ZoneId::Battlefield));
        $damaged = $this->at($board, 0, new CardInstance('p1:hurt', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $damaged->markDamage(1);
        $healthy = $this->at($board, 0, new CardInstance('p1:fine', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $elsewhere = $this->at($board, 1, new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $elsewhere->markDamage(1);
        $friend = $this->at($board, 0, new CardInstance('p0:friend', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $friend->markDamage(1);

        $compiled = $this->compiler()->compileAbility(self::WARWICK, 1);
        self::assertNotNull($compiled->effect, (string) $compiled->detail);
        $this->executor()->execute($board, 0, $compiled->effect, sourceInstanceId: $warwick->instanceId);

        self::assertTrue($board->player(1)->trash->contains('p1:hurt'), 'rule 142.2 : des dégâts marqués, ici, ennemie');
        self::assertSame('battlefield:0', $board->locationOf($healthy->instanceId), 'aucun dégât : pas « damaged »');
        self::assertSame('battlefield:1', $board->locationOf($elsewhere->instanceId), 'rule 359.3.f.1 : pas « here »');
        self::assertSame('battlefield:0', $board->locationOf($friend->instanceId), 'amie : pas « enemy »');
    }

    public function test_miss_fortune_readies_any_exhausted_object_but_herself(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::MISS_FORTUNE, 2);
        self::assertNotNull($compiled->effect, (string) $compiled->detail);
        $requirement = $compiled->effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(['unit', 'gear', 'rune', 'legend'], $requirement->cardTypeIds, 'rule 416.1 / 355.9.a');
        self::assertSame(TargetState::Exhausted, $requirement->state);

        $board = $this->board();
        $mf = new CardInstance('p0:mf', self::MISS_FORTUNE, 0, 0, ZoneId::Base);
        $mf->setExhausted(true);
        $board->player(0)->base->add($mf);
        $rune = new CardInstance('p0:rune', self::RUNE, 0, 0, ZoneId::Base);
        $rune->setExhausted(true);
        $board->player(0)->base->add($rune);
        $legend = new CardInstance('p0:legend', self::LEGEND, 0, 0, ZoneId::LegendZone);
        $legend->setExhausted(true);
        $board->player(0)->legendZone->add($legend);
        $ready = new CardInstance('p1:ready', self::VANILLA, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($ready);

        $candidates = array_column($this->targetView()->legalFor($board, 0, $requirement, 'p0:mf'), 'instanceId');
        sort($candidates);

        self::assertSame(['p0:legend', 'p0:rune'], $candidates, 'rule 355.9.b « else » ; 416.2 : prêt n’est pas candidat');
    }

    public function test_a_move_carries_the_location_it_left(): void
    {
        $board = $this->board();
        $unit = $this->at($board, 0, new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::Battlefield));

        $this->standardMove()->byInstruction($board, $unit, PlayLocation::base());

        $moves = array_values(array_filter(
            $board->turnLedger()->entries(),
            static fn ($entry): bool => $entry->event === GameEvent::MoveCompleted,
        ));
        self::assertCount(1, $moves);
        self::assertSame('battlefield:0', $moves[0]->facts->movedFrom(), 'rule 421.1 : la Location QUITTÉE');
        self::assertSame(EventFact::MovedFrom->rule(), '421.1');
    }

    public function test_stealthy_pursuer_is_moved_with_the_unit_it_follows(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $pursuer = $this->at($board, 0, new CardInstance('p0:pursuer', self::PURSUER, 0, 0, ZoneId::Battlefield));
        $followed = $this->at($board, 0, new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $this->standardMove()->byInstruction($board, $followed, PlayLocation::battlefield(1));

        $compiled = $this->compiler()->compileAbility(self::PURSUER, 0);
        self::assertNotNull($compiled->effect, (string) $compiled->detail);
        self::assertTrue($compiled->effect->steps[0]->isOptional(), 'rule 383.3.a.3 : « I MAY be moved »');
        self::assertTrue($compiled->effect->steps[0]->movesWithEventObject);

        $this->executor()->performOptionalStep(
            $board,
            0,
            $compiled->effect,
            0,
            [],
            $pursuer->instanceId,
            new EventIdentity(0, $followed->instanceId),
        );

        self::assertSame('battlefield:1', $board->locationOf($pursuer->instanceId), 'rule 421.1 : là où l’unité est arrivée');
    }

    private function at(Boardgame $board, int $battlefield, CardInstance $card): CardInstance
    {
        $board->battlefieldAt($battlefield)->units->add($card);

        return $card;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-154-t1', 'Alice', 'Bo', rngSeed: 154, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BAR, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BAR, 1, 1, ZoneId::Battlefield)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function targetView(): RiftboundTargetView
    {
        $service = static::getContainer()->get(RiftboundTargetView::class);
        \assert($service instanceof RiftboundTargetView);

        return $service;
    }

    private function standardMove(): StandardMove
    {
        $service = static::getContainer()->get(StandardMove::class);
        \assert($service instanceof StandardMove);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::WARWICK) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
