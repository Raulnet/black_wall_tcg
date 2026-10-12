<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AppliedMoveCosts;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundMoveView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundReplacementChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **204.4 / 204.4.b / 204.4.c — `Gravity Field`** (task-229, T4) : « *Opponents must pay [1][A] to move one or more
 * units to this battlefield.* » La taxe d'un Move vers le Battlefield du gear, payée par le siège qui CAUSE le Move
 * (⚖️ n°2 en B précisé) : à l'offre et au geste du Standard Move, et au Move par effet — un paiement par cause.
 */
final class GravityFieldTest extends KernelTestCase
{
    private const GRAVITY_FIELD = 'rad-062-167';

    /** `Shipyard Skulker` — 3 Might, sans texte. */
    private const VANILLA = 'ogn-175-298';

    private const RIDE_THE_WIND = 'ogn-173-298';

    private const FAE_PORTER = 'sfd-125-221';

    private const BATTLEFIELD = 'ogn-278-298';

    public function test_it_compiles(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->service(RiftboundEffectCompiler::class)->compile(self::GRAVITY_FIELD);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
    }

    public function test_an_opponent_with_an_empty_pool_is_not_offered_the_taxed_battlefield(): void
    {
        $board = $this->board();
        $unit = $this->atBase($board, 'p1:unit', 1);

        self::assertSame(['battlefield:1'], $this->destinations($board, 1, $unit), 'rule 204.4.c : impayée, absente');
    }

    public function test_an_opponent_whose_pool_covers_moves_and_pays(): void
    {
        $board = $this->board();
        $unit = $this->atBase($board, 'p1:unit', 1);
        $this->fill($board, 1);

        self::assertSame(['battlefield:0', 'battlefield:1'], $this->destinations($board, 1, $unit));
        $move = array_values(array_filter(
            $this->service(RiftboundMoveView::class)->of($board, 1),
            static fn (array $offered): bool => $offered['instanceId'] === 'p1:unit',
        ))[0];
        self::assertSame(['battlefield:0' => ['energy' => 1, 'power' => 0, 'domains' => [], 'anyPower' => 1]], $move['costs'] ?? null, 'la destination porte son prix');

        $this->move()->perform($board, 1, 'p1:unit', PlayLocation::battlefield(0));

        self::assertSame('battlefield:0', $board->locationOf('p1:unit'));
        self::assertSame(0, $board->player(1)->energy(), 'rule 445.1 : [1] payé');
        self::assertSame(0, $board->player(1)->powerAvailable('fury'), 'rule 445.1 : [A] payé');
        $moved = $this->lastMove($board);
        self::assertSame('battlefield:0', $moved?->facts->appliedCostPaidAt(), 'rule 204.4.b : le fait note la taxe payée');
    }

    public function test_two_units_one_after_the_other_pay_twice(): void
    {
        $board = $this->board();
        $this->atBase($board, 'p1:one', 1);
        $two = $this->atBase($board, 'p1:two', 1);
        $board->player(1)->setEnergy(2);
        $board->player(1)->addPower('fury', 2);

        $this->move()->perform($board, 1, 'p1:one', PlayLocation::battlefield(0));
        self::assertContains('battlefield:0', $this->destinations($board, 1, $two), 'le pool couvre encore');
        $this->move()->perform($board, 1, 'p1:two', PlayLocation::battlefield(0));

        self::assertSame(0, $board->player(1)->energy(), '⚖️ n°3 en A : deux actions, deux taxes (144.3 écartée)');
        self::assertSame(0, $board->player(1)->powerAvailable('fury'));
    }

    public function test_the_controller_moves_for_free_and_another_battlefield_is_free(): void
    {
        $board = $this->board(turnSeat: 0);
        $mine = $this->atBase($board, 'p0:mine', 0);

        self::assertSame(['battlefield:0', 'battlefield:1'], $this->destinations($board, 0, $mine), '740.1.b : « Opponents »');

        $board = $this->board();
        $theirs = $this->atBase($board, 'p1:theirs', 1);
        $this->move()->perform($board, 1, $theirs->instanceId, PlayLocation::battlefield(1));
        self::assertSame('battlefield:1', $board->locationOf('p1:theirs'), 'un autre Battlefield ne paie rien');
        self::assertNull($this->lastMove($board)?->facts->appliedCostPaidAt());
    }

    public function test_a_dead_gravity_field_taxes_nothing_more_and_its_deathknell_goes_off(): void
    {
        $board = $this->board();
        $unit = $this->atBase($board, 'p1:unit', 1);
        $field = $board->findCard('p0:field');
        self::assertNotNull($field);

        $this->service(Kill::class)->byInstruction($board, $field);
        $killed = array_values(array_filter(
            $board->pendingEvents(),
            static fn ($event): bool => $event->event === GameEvent::PermanentKilled,
        ));
        self::assertSame('p0:field', $killed[0]->sourceInstanceId ?? null, 'rule 808.1.d.2 : « [Deathknell] Draw 1 »');

        self::assertSame(['battlefield:0', 'battlefield:1'], $this->destinations($board, 1, $unit), 'rule 363 : plus de source, plus de taxe');
    }

    public function test_ride_the_wind_of_an_opponent_stops_to_ask_then_pays_and_readies(): void
    {
        [$board, $effect] = $this->rideTheWind();

        $required = $this->required($board, $effect);
        self::assertSame(ReplacementSite::AppliedCost, $required->site);
        self::assertSame(1, $required->seatIndex, 'le payeur est le siège qui cause le Move');
        self::assertSame('p0:field', $required->sourceInstanceId);

        $choice = $this->service(RiftboundReplacementChoice::class);
        self::assertTrue($choice->pose($board, $required, null, null), 'rule 445.2.c : des runes à taper');
        self::assertSame('204.4.c', $choice->rule($board));
        $ids = array_column($choice->outstanding($board)['actions'] ?? [], 'id');
        self::assertNotContains(RiftboundReplacementChoice::acceptActionId($required->instanceId), $ids, 'le pool ne couvre pas encore');
        self::assertContains(RiftboundReplacementChoice::declineActionId($required->instanceId), $ids);

        $this->fill($board, 1);
        $ids = array_column($choice->outstanding($board)['actions'] ?? [], 'id');
        self::assertContains(RiftboundReplacementChoice::acceptActionId($required->instanceId), $ids, 'rule 204.4.b : couverte');
        $choice->answer($board, 1, RiftboundReplacementChoice::acceptActionId($required->instanceId));

        $this->resume($board, $effect);
        $unit = $board->findCard('p1:unit');
        self::assertSame('battlefield:0', $board->locationOf('p1:unit'));
        self::assertFalse($unit?->isExhausted(), '« and ready it »');
        self::assertSame(0, $board->player(1)->energy(), 'rule 445.1');
    }

    public function test_ride_the_wind_refused_does_not_move_and_still_readies(): void
    {
        [$board, $effect] = $this->rideTheWind();
        $required = $this->required($board, $effect);
        $board->replacementChoices()->decide($required->instanceId, false);

        $this->resume($board, $effect);

        self::assertSame(ZoneId::Base->value . ':1', $board->locationOf('p1:unit'), 'rule 204.4.c : le Move tombe');
        self::assertFalse($board->findCard('p1:unit')?->isExhausted(), 'rule 359.3.e.6 : le reste continue');
    }

    public function test_the_controller_s_moonfall_moves_an_enemy_unit_there_for_free(): void
    {
        $board = $this->board();
        $enemy = $this->atBattlefield($board, 'p1:enemy', 1, 1);

        self::assertTrue($this->move()->byInstruction($board, $enemy, PlayLocation::battlefield(0), causedBy: 0), 'Moonfall : la cause est le contrôleur du gear');
        self::assertSame('battlefield:0', $board->locationOf('p1:enemy'), 'personne ne paie, et le contrôleur de l’unité n’a aucun veto');
    }

    public function test_fae_porter_paid_covers_the_move_its_trigger_instructs_even_after_a_snapshot(): void
    {
        $board = $this->board(turnSeat: 1);
        $this->atBase($board, 'p1:porter', 1, self::FAE_PORTER);
        $this->atBase($board, 'p1:friend', 1);
        $this->fill($board, 1);
        $board->drainEvents();

        $this->move()->perform($board, 1, 'p1:porter', PlayLocation::battlefield(0));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertSame('battlefield:0', $board->chain()->items()[0]->facts->appliedCostPaidAt(), 'rule 204.4.b : le fait voyage');

        /** @var array<string, mixed> $state */
        $state = json_decode((string) json_encode($board), true);
        $board = Boardgame::fromArray($state);
        $board->player(1)->addPower('chaos', 1);

        $action = $this->service(RiftboundPlayCardAction::class);
        self::assertSame('chain:await_target', $action->pendingAbility($board)?->actionId);
        $target = array_values(array_filter($action->pendingTargets($board), static fn (array $t): bool => ($t['instanceId'] ?? null) === 'p1:friend'))[0] ?? null;
        self::assertNotNull($target, 'rule 355.8 : « a unit you control »');
        $action->chooseTarget($board, 1, (string) $target['id'], $this->service(RiftboundBaseView::class)->of($board, 1));
        self::assertSame('chain:await_optional_cost', $action->pendingAbility($board)?->actionId, 'rule 383.3.a : « you may pay [Chaos] »');
        $action->payOptionalBaseCost($board, 1, new ActivationCosts(new CardCost(0, 1, ['chaos'])));
        self::assertSame('chain:finalize_ability', $action->pendingAbility($board)?->actionId);
        $action->resolve($board);

        self::assertSame('battlefield:0', $board->locationOf('p1:friend'), 'un seul « must pay » : le Move du déclencheur est couvert');
        self::assertTrue($board->replacementChoices()->isEmpty(), 'aucune question de taxe');
    }

    /** @return array{Boardgame, \App\Plugin\Riftbound\Game\Effect\CompiledEffect} */
    private function rideTheWind(): array
    {
        $board = $this->board();
        $unit = $this->atBase($board, 'p1:unit', 1);
        $unit->setExhausted(true);
        foreach (['p1:rune:0', 'p1:rune:1'] as $rune) {
            $board->player(1)->base->add(new CardInstance($rune, 'ogn-007-298', 1, 1, ZoneId::Base));
        }
        $effect = $this->service(RiftboundEffectCompiler::class)->compile(self::RIDE_THE_WIND)->effect;
        self::assertNotNull($effect);

        return [$board, $effect];
    }

    private function required(Boardgame $board, \App\Plugin\Riftbound\Game\Effect\CompiledEffect $effect): ReplacementChoiceRequired
    {
        try {
            $this->resume($board, $effect);
        } catch (ReplacementChoiceRequired $required) {
            self::assertSame(AppliedMoveCosts::decisionKey($board->findCard('p1:unit') ?? throw new \LogicException(), PlayLocation::battlefield(0)), $required->instanceId);

            return $required;
        }

        self::fail('rule 204.4.c : le payeur décide, le moteur ne paie pas à sa place');
    }

    /** « *Move a friendly unit and ready it* » — la case nommée (451.1), puis le reste du texte. */
    private function resume(Boardgame $board, \App\Plugin\Riftbound\Game\Effect\CompiledEffect $effect): void
    {
        $executor = $this->service(EffectExecutor::class);
        $executor->moveToChosenLocation($board, $effect, 0, [0 => 'p1:unit'], 'p1:ride', PlayLocation::battlefield(0), seatIndex: 1);
        $executor->execute($board, 1, $effect, [0 => 'p1:unit', 1 => 'p1:unit'], 1, 'p1:ride');
    }

    private function board(int $turnSeat = 1): Boardgame
    {
        $this->skipWithoutArtifacts();

        $board = Boardgame::newDuel('m-229-gf', 'Alice', 'Bo', rngSeed: 229, firstPlayerIndex: $turnSeat);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:field', self::GRAVITY_FIELD, 0, 0, ZoneId::Battlefield));

        return $board;
    }

    private function atBase(Boardgame $board, string $instanceId, int $seat, string $cardId = self::VANILLA): CardInstance
    {
        $unit = new CardInstance($instanceId, $cardId, $seat, $seat, ZoneId::Base);
        $board->player($seat)->base->add($unit);

        return $unit;
    }

    private function atBattlefield(Boardgame $board, string $instanceId, int $seat, int $index): CardInstance
    {
        $unit = new CardInstance($instanceId, self::VANILLA, $seat, $seat, ZoneId::Battlefield);
        $board->battlefieldAt($index)->units->add($unit);

        return $unit;
    }

    /** `[1][Fury]` au pool — de quoi couvrir `[1][A]`. */
    private function fill(Boardgame $board, int $seat): void
    {
        $board->player($seat)->setEnergy(1);
        $board->player($seat)->addPower('fury', 1);
    }

    /** @return list<string> */
    private function destinations(Boardgame $board, int $seat, CardInstance $unit): array
    {
        return array_map(static fn (PlayLocation $l): string => $l->id(), $this->move()->destinations($board, $seat, $unit));
    }

    private function lastMove(Boardgame $board): ?\App\Plugin\Riftbound\Game\Trigger\EmittedEvent
    {
        $moves = array_values(array_filter(
            $board->pendingEvents(),
            static fn ($event): bool => $event->event === GameEvent::MoveCompleted,
        ));

        return $moves === [] ? null : $moves[count($moves) - 1];
    }

    private function move(): StandardMove
    {
        return $this->service(StandardMove::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::GRAVITY_FIELD) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
