<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-169 — SFD, rangs 160 à 190** (et le reliquat de la 167, `Akshan` et `Bard`) : chaque texte
 * par la forme qu'il ouvre, jamais par un cas écrit pour lui.
 */
final class SpiritforgedRanksOneSixtyToOneNinetyTest extends KernelTestCase
{
    private const DEATHGRIP = 'sfd-163-221';

    private const RALLY = 'sfd-166-221';

    private const SORAKA = 'sfd-173-221';

    private const XIN_ZHAO = 'sfd-176-221';

    private const RELENTLESS = 'sfd-184-221';

    private const FORGEFIRE = 'sfd-190-221';

    private const RABADON = 'sfd-191-221';

    private const SHURELYA = 'sfd-192-221';

    private const AKSHAN = 'sfd-109-221';

    private const BARD = 'sfd-079-221';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Mega-Mech` — une unité sans texte, 8 [M]. */
    private const MEGA_MECH = 'ogn-088-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 825.4 — `[Unique]` n'a aucun effet en partie : la carte entre, son Effect Text décide de l'[Equip]. */
    public function test_unique_has_no_effect_during_gameplay(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::FORGEFIRE, self::RABADON, self::SHURELYA] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId . ' — rule 825.4');
        }

        self::assertTrue($this->compiler()->effectTextIsHonoured(self::FORGEFIRE), 'rule 718.3 : « When I attack or defend »');
        // task-170 — leur Effect Text est appliqué sous attachement (`EffectTextPassive`), donc leur
        // `[Equip]` est offert (`SpiritforgedRanksOneNinetyOneToTwoHundredSixTest`).
        self::assertTrue($this->compiler()->effectTextIsHonoured(self::RABADON), 'rule 718.3 : 713');
        self::assertTrue($this->compiler()->effectTextIsHonoured(self::SHURELYA), 'rule 718.3 : 810');
    }

    /** 369.3 / 141.1.a.1 — « *if you have two or more other units in your base* », lu à l'entrée. */
    public function test_xin_zhao_enters_ready_with_two_other_units_in_its_controllers_base(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $xin = new CardInstance('p0:xin', self::XIN_ZHAO, 0, 0, ZoneId::Base);
        $board->player(0)->base->add(new CardInstance('p0:a', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:far', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Base));

        self::assertNull($this->entry()->writtenFor($board, 0, $xin, false), 'rule 141.1.a.1 : une seule dans SA Base');

        $board->player(0)->base->add(new CardInstance('p0:b', self::VANILLA, 0, 0, ZoneId::Base));
        self::assertTrue($this->entry()->writtenFor($board, 0, $xin, false), 'rule 369.3 : deux autres');
    }

    /** 355.16 / 808.1.d.3 — l'unité tuée n'est pas une cible ; l'autre ne peut pas être elle. */
    public function test_deathgrip_gives_the_might_of_the_killed_unit_to_another(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::DEATHGRIP)->effect;
        self::assertNotNull($effect);
        self::assertSame(0, $effect->steps[1]->requirement?->excludes?->ofStep, 'rule 355.16 : « another » que l’unité tuée');
        self::assertNotNull($effect->targetRequirements()[0]->colocated, 'rule 355.16 : la seule unité amie ne se désigne pas au premier rang');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:big', self::MEGA_MECH, 0, 0, ZoneId::Base));
        $other = new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($other);
        $hand = $board->player(0)->hand->count();

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:big', 1 => 'p0:other'], sourceInstanceId: 'p0:deathgrip');

        self::assertTrue($board->player(0)->trash->contains('p0:big'), 'rule 428');
        self::assertSame(11, $this->might()->of($board, $other), 'rule 808.1.d.3 : la Might notée, 8');
        self::assertSame($hand + 1, $board->player(0)->hand->count(), 'Draw 1');
    }

    /** 391.2 / 359.3.f.3 — « *When a friendly unit is played this turn, buff it* » : l'unité jouée. */
    public function test_rally_the_troops_buffs_the_friendly_unit_played_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::RALLY)->effect;
        self::assertNotNull($effect);
        $delayed = $effect->steps[0]->effect;
        self::assertInstanceOf(DelayedInstruction::class, $delayed);
        self::assertSame(GameEvent::CardPlayed, $delayed->event, 'rule 419.4.a');

        $triggered = $delayed->triggered;
        self::assertNotNull($triggered);
        self::assertTrue($triggered->steps[0]->onEventObject, 'rule 359.3.f.3 : « it » est l’unité jouée');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:played', self::VANILLA, 0, 0, ZoneId::Base));
        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:rally');
        self::assertCount(1, $board->delayedAbilities(), 'rule 390.2');

        $board->drainEvents();
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:played'));
        self::assertCount(1, $this->detector()->detect($board), 'rule 390.2 : une unité amie jouée');

        $board->drainEvents();
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p0:played'));
        $board->player(1)->base->add(new CardInstance('p1:foe', self::VANILLA, 1, 1, ZoneId::Base));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p1:foe'));
        self::assertCount(1, $this->detector()->detect($board), 'rule 740.1.a : l’ennemie n’en est pas');
    }

    /** 370.4 / 370.1.c — une autre unité amie ICI, de Might strictement inférieure : soignée, épuisée, rappelée. */
    public function test_soraka_replaces_the_death_of_a_weaker_friendly_unit_here(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::SORAKA, 'sfd-239-221', 'sfd-239-star-221'] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:soraka', self::SORAKA, 0, 0, ZoneId::Battlefield));
        $weak = new CardInstance('p0:weak', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $strong = new CardInstance('p0:strong', self::MEGA_MECH, 0, 0, ZoneId::Battlefield);
        $away = new CardInstance('p0:away', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($weak);
        $board->battlefieldAt(0)->units->add($strong);
        $board->battlefieldAt(1)->units->add($away);

        $this->kill()->byInstruction($board, $weak);
        self::assertTrue($board->player(0)->base->contains('p0:weak'), 'rule 370.1.b : rappelée');
        self::assertTrue($weak->isExhausted(), 'exhaust it');

        $this->kill()->byInstruction($board, $strong);
        self::assertTrue($board->player(0)->trash->contains('p0:strong'), 'rule 370.4 : 8 n’est pas moins que sa Might');

        $this->kill()->byInstruction($board, $away);
        self::assertTrue($board->player(0)->trash->contains('p0:away'), 'rule 359.3.f.1 : pas ici');
    }

    /** 435 / 479.3.a — l'attache optionnelle, puis la capacité accordée pour le tour, écoutée et relue. */
    public function test_relentless_pursuit_grants_its_quoted_ability_for_the_turn(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::RELENTLESS)->effect;
        self::assertNotNull($effect);
        self::assertTrue($effect->steps[1]->isOptional(), 'rule 383.3.a.3 : « You may attach »');
        self::assertSame(0, $effect->steps[1]->attachesToStep, 'rule 434 : à l’unité déplacée');
        self::assertSame(0, $effect->steps[1]->requirement?->controllerOfStep, 'rule 740.1 : « with the same controller »');

        $board = $this->board();
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($unit);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:unit'], fromStep: 2, sourceInstanceId: 'p0:pursuit');

        $granted = array_values(array_filter(
            $board->activeEffects(),
            static fn (ActiveEffect $active): bool => $active->operation === ModifierOperation::GrantAbility,
        ));
        self::assertCount(1, $granted, 'rule 477.2.a');
        self::assertSame([self::RELENTLESS, 2, EffectDuration::ThisTurn], [$granted[0]->grantedCardId, $granted[0]->grantedIndex, $granted[0]->duration]);
        self::assertEquals($granted[0], ActiveEffect::fromArray(json_decode((string) json_encode($granted[0]), true)), 'schéma 1.73');

        $board->drainEvents();
        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf:0', ['p0:unit']));
        self::assertSame([self::VANILLA], array_column($this->detector()->detect($board), 'cardId'), 'rule 383.4.c : l’unité a la capacité');

        $item = $board->topChainItem();
        self::assertNotNull($item);
        self::assertSame([AbilitySection::Granted, self::RELENTLESS], [$item->sourceAbilitySection, $item->borrowedCardId]);
        $address = $item->effectAddress($board);
        self::assertInstanceOf(EffectAddress::class, $address);
        $resolved = $this->compiler()->compileAt($address)->effect;
        self::assertNotNull($resolved);
        self::assertTrue($resolved->steps[0]->isOptional(), 'rule 383.3.a.3 : « you may move me »');
        self::assertTrue($resolved->steps[0]->onSource, '« me » est l’unité');
    }

    /** 451.1 / 479.2.a / 391.5.b — le gear ennemi vient chez Akshan, s'attache, et repart avec lui. */
    public function test_akshan_controls_an_enemy_gear_until_he_leaves_the_board(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::AKSHAN, 2)->effect;
        self::assertNotNull($effect);
        self::assertTrue($effect->steps[0]->movesToControllersBase, 'rule 449.1 : « to your base »');
        self::assertTrue($effect->steps[1]->controlsWhileSourceOnBoard, 'rule 390.5.b');

        $board = $this->board();
        $akshan = new CardInstance('p0:akshan', self::AKSHAN, 0, 0, ZoneId::Base);
        $cape = new CardInstance('p1:cape', self::FORGEFIRE, 1, 1, ZoneId::Base);
        $board->player(0)->base->add($akshan);
        $board->player(1)->base->add($cape);

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:cape'], sourceInstanceId: 'p0:akshan');

        self::assertTrue($board->player(0)->base->contains('p1:cape'), 'rule 449.1 : la Base du lanceur');
        self::assertSame(0, $cape->controllerIndex(), 'rule 477.1.a');
        self::assertSame('p0:akshan', $cape->attachedToInstanceId(), 'rule 434 : « attach it to me »');

        $board->player(0)->base->remove('p0:akshan');
        $akshan->moveTo(ZoneId::Trash);
        $board->player(0)->trash->add($akshan);
        $this->cleanup()->becomesOutstanding($board, CleanupTrigger::MoveCompleted);

        self::assertSame(1, $cape->controllerIndex(), 'rule 390.5.b : rendu');
        self::assertTrue($board->player(1)->base->contains('p1:cape'), 'rule 323.7 : rappelé chez son contrôleur');
    }

    /** 170.11.c / 355.13 — UN battlefield open pour toutes les unités désignées. */
    public function test_bard_moves_any_number_of_units_to_one_open_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::BARD, 1)->effect;
        self::assertNotNull($effect);
        self::assertTrue($effect->steps[0]->destinationIsOpen, 'rule 170.11.c');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:a', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:b', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $where = array_map(
            static fn (PlayLocation $location): string => $location->id(),
            $this->executor()->destinationsForStep($board, $effect, 0, [0 => 'p0:a'], 'p0:bard', 0),
        );
        self::assertSame(['battlefield:1'], $where, 'rule 170.11.a : l’occupé n’est pas open');

        $this->executor()->moveToChosenLocation($board, $effect, 0, [0 => 'p0:a'], 'p0:bard', PlayLocation::battlefield(1), [0 => ['p0:a', 'p0:b']]);
        self::assertTrue($board->battlefieldAt(1)->units->contains('p0:a'), 'rule 355.13');
        self::assertTrue($board->battlefieldAt(1)->units->contains('p0:b'), 'rule 355.13 : la case était open quand elle a été nommée');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-169', 'Alice', 'Bo', rngSeed: 169, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function might(): UnitMight
    {
        return $this->service(UnitMight::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
    }

    private function entry(): EntryStateResolver
    {
        return $this->service(EntryStateResolver::class);
    }

    private function kill(): Kill
    {
        return $this->service(Kill::class);
    }

    private function cleanup(): Cleanup
    {
        return $this->service(Cleanup::class);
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
        $reader = $this->service(RiftboundCardAstReader::class);

        if ($reader->read(self::RELENTLESS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
