<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EventOccurredConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-212, T1 — les faits du tour et les conditions de déclenchement** : `Hold 'Em` (356.4.a / 383.1.b : « *This
 * costs [2] less if you've played a unit or gear to a battlefield this turn* »), `Siren's Song` (421.1 : « *Move an
 * enemy unit that moved this turn* »), `Momentary Companion` (304 / 816.1.b : « *if it's not your turn, give me
 * [Temporary]* »), `Titanic Shrine` (710 / 204.1.c : « *When you play a unit with Might greater than each other unit on
 * the board, exhaust me to draw 1* ») et `The Waters' Wage` (811 / 420.1.a : « *If it's your turn and you played this
 * from face down, play three ready Gold gear tokens instead* »).
 */
final class RadianceTurnFactsAndOriginTest extends KernelTestCase
{
    private const HOLD_EM = 'rad-070-167';

    private const SHRINE = 'rad-089-167';

    private const COMPANION = 'rad-095-167';

    private const SIREN = 'rad-098-167';

    private const WAGE = 'rad-100-167';

    private const RESTORATIONIST = 'rad-120-167';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const UNIT = 'ogn-175-298';

    /** `Mega-Mech` — une unité sans texte, 8 [M], [7]. */
    private const MIGHTY = 'ogn-088-298';

    public function test_the_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::HOLD_EM, self::SHRINE, self::COMPANION, self::SIREN, self::WAGE, self::RESTORATIONIST] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_hold_em_reads_where_the_permanent_was_played(): void
    {
        $this->skipWithoutArtifacts();

        $ast = $this->service(RiftboundCardAstReader::class)->read(self::HOLD_EM);
        self::assertNotNull($ast);
        $condition = $ast['abilities'][1]['effect']['steps'][0]['condition'];
        $predicate = EventOccurredConditionShape::read($condition, $this->service(RiftboundPrintedCharacteristics::class));

        $board = $this->board();
        $unit = new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:unit', facts: EventFacts::none()->with(EventFact::At, 'base:0')));
        self::assertFalse($predicate->isSatisfiedBy($board, 0, null), 'rule 355.2 : posée à la Base, pas à un Battlefield');

        $other = new CardInstance('p0:other', self::UNIT, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($other);
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:other', facts: EventFacts::none()->with(EventFact::At, 'battlefield:0')));
        self::assertTrue($predicate->isSatisfiedBy($board, 0, null), 'rule 383.1.b : une unité posée à un Battlefield ce tour');
        self::assertFalse($predicate->isSatisfiedBy($board, 1, null), 'rule 740.1.a : « you’ve played » — le siège qui demande');

        $board->battlefieldAt(0)->units->remove('p0:other');
        $board->player(0)->base->add($other);
        self::assertTrue($predicate->isSatisfiedBy($board, 0, null), 'le lieu du FAIT, jamais celui où l’objet est ensuite');
    }

    public function test_siren_song_designates_only_an_enemy_unit_that_moved_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SIREN)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertInstanceOf(TargetRequirement::class, $requirement);
        self::assertTrue($requirement->movedThisTurn, 'rule 420.1 : « that moved this turn »');
        self::assertSame(TargetController::Enemy, $requirement->controller);

        $board = $this->board();
        $still = new CardInstance('p1:still', self::UNIT, 1, 1, ZoneId::Battlefield);
        $moved = new CardInstance('p1:moved', self::UNIT, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($still);
        $board->battlefieldAt(0)->units->add($moved);
        $board->emit(new EmittedEvent(GameEvent::MoveCompleted, 1, 'p1:moved'));

        self::assertTrue($requirement->admitsCombat($board, $moved), 'le registre du tour porte son Move');
        self::assertFalse($requirement->admitsCombat($board, $still), 'aucun Move ce tour');
    }

    public function test_the_companion_gets_temporary_only_off_its_controllers_turn(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([0 => false, 1 => true] as $turnPlayer => $temporary) {
            $board = Boardgame::newDuel('m-212-t1', 'Alice', 'Bo', rngSeed: 212, firstPlayerIndex: $turnPlayer);
            $board->markMulliganed(0);
            $board->markMulliganed(1);
            $board->setPhase(Phase::Main);
            $board->openMainPhase();
            $board->setBattlefields([new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone))]);
            $companion = new CardInstance('p0:companion', self::COMPANION, 0, 0, ZoneId::Base);
            $board->player(0)->base->add($companion);

            $effect = $this->compiler()->compileAbility(self::COMPANION, 1)->effect;
            self::assertNotNull($effect);
            $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:companion');

            self::assertSame(
                $temporary,
                $board->activeEffectsOn('p0:companion') !== [],
                $temporary ? 'rule 304 : ce n’est pas son tour, elle gagne [Temporary]' : 'son tour : rien',
            );
        }
    }

    public function test_the_shrine_hears_a_unit_mightier_than_each_other_and_pays_by_exhausting(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compileAbility(self::SHRINE, 0);
        self::assertNotNull($compilation->baseCost, 'rule 204.3.a : « exhaust me to » en tête est le coût de base');
        self::assertSame(ExecutableEffect::Exhaust, $compilation->baseCost->steps[0]->effect);

        $board = $this->board();
        $shrine = new CardInstance('p0:shrine', self::SHRINE, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($shrine);
        $board->player(1)->base->add(new CardInstance('p1:mech', self::MIGHTY, 1, 1, ZoneId::Base));
        $board->player(0)->mainDeck->add(new CardInstance('p0:deck', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->drainEvents();

        $board->player(0)->base->add(new CardInstance('p0:small', self::UNIT, 0, 0, ZoneId::Base));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:small', playedFrom: ZoneId::Hand));
        self::assertSame([], $this->detector()->detect($board), 'rule 710 : 3 [M] n’est pas au-dessus de 8');

        $board->player(0)->base->add(new CardInstance('p0:drake', 'ogn-142-298', 0, 0, ZoneId::Base));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake', playedFrom: ZoneId::Hand));
        self::assertCount(1, $this->detector()->detect($board), 'rule 710 : 10 [M] au-dessus de chaque autre unité');

        $this->finalize($board);
        self::assertTrue($shrine->isExhausted(), 'rule 383.3.b.1 : payé pour finaliser');

        $board->player(0)->base->remove('p0:drake');
        $board->player(0)->base->add(new CardInstance('p0:drake2', 'ogn-142-298', 0, 0, ZoneId::Base));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:drake2', playedFrom: ZoneId::Hand));
        while ($board->chain()->pop() !== null) {
        }
        self::assertCount(1, $this->detector()->detect($board));
        $this->finalize($board);
        self::assertTrue($board->chainIsEmpty(), 'rule 414.1.c : déjà épuisée, elle ne paie rien — la capacité est retirée');
    }

    public function test_the_wage_plays_three_ready_gold_from_face_down_on_its_turn_and_one_exhausted_otherwise(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::WAGE)->effect;
        self::assertNotNull($effect);

        foreach ([[ZoneId::FacedownZone, 3, false], [ZoneId::Hand, 1, true]] as [$origin, $count, $exhausted]) {
            $board = $this->board();
            $board->player(0)->hand->add(new CardInstance('p0:wage', self::WAGE, 0, 0, ZoneId::Hand));
            $board->pushChainItem(new ChainItem('p0:wage', 0, ChainItemKind::Spell, origin: $origin));

            $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:wage');

            $gold = array_values(array_filter(
                $board->player(0)->base->cards(),
                static fn (CardInstance $card): bool => $card->isToken,
            ));
            self::assertCount($count, $gold, sprintf('rule 811 : joué depuis %s', $origin->value));
            self::assertSame($exhausted, $gold[0]->isExhausted(), $exhausted ? '« exhausted »' : '« three READY »');
        }
    }

    private function finalize(Boardgame $board): void
    {
        $this->service(RiftboundPlayCardAction::class)->pendingAbility($board);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-212-t1', 'Alice', 'Bo', rngSeed: 212, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);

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

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::HOLD_EM) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
