<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\SubjectCondition;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-157, T2** — l'état d'une CIBLE (`Solari Chief`, 424), la position de la SOURCE (`Peak
 * Guardian`, 359.3.f.1), l'état Buffed noté au moment de la mort (`Vanguard Helm`, 705 /
 * 359.3.f.3, schéma 1.65) et une retardée qui écoute les dégâts (`Imperial Decree`, 418 / 391.2).
 */
final class StateConditionsAndDamageTriggerTest extends KernelTestCase
{
    private const SOLARI_CHIEF = 'ogn-225-298';

    private const PEAK_GUARDIAN = 'ogn-223-298';

    private const VANGUARD_HELM = 'ogn-228-298';

    private const IMPERIAL_DECREE = 'ogn-221-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    private const BATTLEFIELD = 'ogn-278-298';

    public function test_solari_chief_kills_a_stunned_target_and_stuns_an_unstunned_one(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::SOLARI_CHIEF, 0)->effect;
        self::assertNotNull($effect);
        $conditional = $effect->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertSame(0, $conditional->subjectStep, 'rule 359.3.e.14 : l’état de la cible');

        $board = $this->board();
        $stunned = new CardInstance('p1:stunned', self::VANILLA, 1, 1, ZoneId::Base);
        $stunned->stun();
        $fresh = new CardInstance('p1:fresh', self::VANILLA, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($stunned);
        $board->player(1)->base->add($fresh);

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:stunned']);
        $this->executor()->execute($board, 0, $effect, [0 => 'p1:fresh']);

        self::assertNotNull($board->player(1)->trash->find('p1:stunned'), 'rule 428 : « If it is stunned, kill it »');
        self::assertTrue($board->player(1)->base->find('p1:fresh')?->isStunned(), 'rule 423 : « Otherwise, stun it »');
    }

    public function test_peak_guardian_buffs_the_others_only_at_its_own_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::PEAK_GUARDIAN, 0)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:guardian', self::PEAK_GUARDIAN, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:away', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));

        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:guardian');

        self::assertTrue($board->findCard('p0:guardian')?->isBuffed(), 'rule 426 : « buff me »');
        self::assertTrue($board->findCard('p0:there')?->isBuffed(), 'rule 359.3.f.1 : « there »');
        self::assertFalse($board->findCard('p0:away')?->isBuffed());
        self::assertFalse($board->findCard('p0:home')?->isBuffed());

        // 359.3.f.1 — à la Base, la condition est fausse : seule la source est buffée.
        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:guardian', self::PEAK_GUARDIAN, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));

        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:guardian');

        self::assertTrue($board->findCard('p0:guardian')?->isBuffed());
        self::assertFalse($board->findCard('p0:home')?->isBuffed(), '« if I am at a battlefield »');
    }

    /** 705 / 359.3.f.3 — l'état Buffed se lit dans la charge utile du fait, comme Stunned. */
    public function test_vanguard_helm_reads_the_buff_the_death_noted(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compileAbility(self::VANGUARD_HELM, 0)->isExecutable);
        self::assertTrue(SubjectCondition::Buffed->isRecordedByTheFact([GameEvent::PermanentKilled]));

        $dead = new CardInstance('p0:dead', self::VANILLA, 0, 0, ZoneId::Trash);
        self::assertTrue(SubjectCondition::Buffed->admits($dead, EventFacts::none()->with(EventFact::Buffed, true)));
        self::assertFalse(SubjectCondition::Buffed->admits($dead, EventFacts::none()), 'rule 705 : aucun Buff noté');
        self::assertSame(['buffed' => true], EventFacts::fromArray(['buffed' => true])->jsonSerialize(), 'schéma 1.65');
    }

    public function test_a_kill_notes_the_buff_before_it_falls(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $unit = new CardInstance('p0:buffed', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $unit->placeBuff();

        $effect = $this->compiler()->compileAbility(self::SOLARI_CHIEF, 0)->effect;
        self::assertNotNull($effect);
        $unit->stun();
        $this->executor()->execute($board, 1, $effect, [0 => 'p0:buffed']);

        $killed = array_values(array_filter(
            $board->turnLedger()->entries(),
            static fn ($entry): bool => $entry->event === GameEvent::PermanentKilled,
        ));
        self::assertCount(1, $killed);
        self::assertTrue($killed[0]->facts->flag(EventFact::Buffed), 'rule 705 : noté avant la sortie');
    }

    /** 418 / 391.2 — « *When any unit takes damage this turn, kill it* » : chaque unité blessée. */
    public function test_imperial_decree_kills_the_unit_that_takes_damage(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:hit', self::VANILLA, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:spared', self::VANILLA, 1, 1, ZoneId::Base));

        $effect = $this->compiler()->compile(self::IMPERIAL_DECREE)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect);
        self::assertCount(1, $board->delayedAbilities(), 'rule 390.2 : la retardée est inscrite');

        $this->executor()->dealSplit($board, ['p1:hit' => 1], 0);
        $this->detector()->detect($board);

        $item = $board->chain()->oldestPending() ?? $board->chain()->top();
        self::assertNotNull($item, 'rule 390.2 : la retardée part');
        self::assertSame('p1:hit', $item->identity->instanceId, 'rule 383.4.a : l’objet du fait');

        $this->action()->resolve($board);

        self::assertNotNull($board->player(1)->trash->find('p1:hit'), 'rule 428 : « kill it »');
        self::assertNotNull($board->player(1)->base->find('p1:spared'));
        self::assertCount(1, $board->delayedAbilities(), 'rule 390.2 : « each » — elle reste pour le tour');
    }

    /** 740.3.a (T3) — le corpus porte la forme, et le 3d la lit par le MÊME lecteur que le compilateur. */
    public function test_symbol_of_the_solari_is_read_from_the_corpus(): void
    {
        $this->skipWithoutArtifacts();

        $printed = static::getContainer()->get(RiftboundPrintedCharacteristics::class);
        \assert($printed instanceof RiftboundPrintedCharacteristics);

        self::assertTrue($printed->recallsAllUnitsOnATie('ogn-227-298'), 'rule 740.3.a');
        self::assertFalse($printed->recallsAllUnitsOnATie(self::VANILLA));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-157-t2', 'Alice', 'Bo', rngSeed: 157, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::Battlefield)),
        ]);

        return $board;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function detector(): RiftboundTriggerDetector
    {
        $service = static::getContainer()->get(RiftboundTriggerDetector::class);
        \assert($service instanceof RiftboundTriggerDetector);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::SOLARI_CHIEF) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
