<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\InstructionOutcome;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-225 — les textes changés de RUP5, six relectures du moteur.** Un test par tranche, qui fige la lecture de
 * la révision 2026-10-09 ; un test qui passe du premier coup est la preuve que la lecture était déjà tenue
 * (`docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#livree`).
 */
final class RulebookRup5ReadingsTest extends KernelTestCase
{
    /** `Mysterious Chronomancer` — `[Disarm 2]`, 4 [M]. */
    private const CHRONOMANCER = 'rad-050-167';

    /** `Shipyard Skulker` — 3 [M], sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Undercover Agent` — « *[Deathknell] — Discard 2, then draw 2.* » */
    private const UNDERCOVER_AGENT = 'ogn-178-298';

    /** `Hidden Blade` — « *Kill a unit at a battlefield. Its controller draws 2.* » */
    private const HIDDEN_BLADE = 'ogn-213-298';

    /** `Bellows Breath` — « *Deal 1 to up to three units at the same location.* » */
    private const BELLOWS_BREATH = 'sfd-080-221';

    /** `Grove of the God-Willow` — « *When you hold here, draw 1.* » */
    private const GROVE = 'ogn-280-298';

    /** `Otterpus` — « *If a player would score 1 point from conquering or holding during their first or second turn,
     * they draw 1 instead.* » */
    private const OTTERPUS = 'ven-053-166';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    /**
     * **T1 — 466.1 (seconde voie) / 466.2.c.1 / 466.2.c.1.b / 466.2.d / 323.13** : un Non-Combat Showdown ouvert, une
     * unité adverse amenée au Battlefield par un effet, le Cleanup promeut le Showdown en Combat.
     */
    public function test_t1_a_showdown_promoted_to_a_combat_keeps_the_focus_and_opens_the_combat(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(1)->units->add($this->unit('p0:chrono', self::CHRONOMANCER, 0));
        $board->battlefieldAt(1)->applyContested(0);

        $combat = $this->service(CombatProcess::class);
        $showdown = $combat->open($board, 1, false);
        self::assertNotNull($showdown);
        self::assertFalse($showdown->isCombat(), 'rule 344 : un Non-Combat Showdown, une seule partie présente');
        self::assertSame(0, $board->focusIndex(), 'rule 345');

        $combat->passFocus($board, 0);
        self::assertSame(1, $board->focusIndex(), 'rule 347.2.b : le Focus passe');
        $board->drainEvents();

        // 451 — un Move par effet pendant le Showdown : l'unité de B arrive au Battlefield du Showdown.
        $board->battlefieldAt(1)->units->add($this->unit('p1:arrived', self::VANILLA, 1));
        $report = $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::MoveCompleted);
        $events = $board->pendingEvents();

        self::assertTrue($showdown->isCombat(), 'rule 323.13 : le Showdown devient un Combat Showdown');
        self::assertTrue($report->promoted, 'rule 322 : la promotion est un changement que le point fixe compte');
        self::assertSame(1, $board->focusIndex(), 'rule 466.2.c.1.b : le joueur qui a le Focus le garde');
        self::assertSame(0, $showdown->attackerIndex(), 'rule 466.2.c.1 : l’Attacker est celui qui a appliqué Contested');
        self::assertSame(0, $board->battlefieldAt(1)->contestedBy());
        self::assertSame(1, $showdown->defenderIndex(), 'rule 466.2.c.2');

        $opened = array_values(array_filter($events, static fn (EmittedEvent $e): bool => $e->event === GameEvent::CombatOpened));
        self::assertCount(1, $opened, 'rule 466.1 : la seconde voie crie le même fait (⚖️ n°1 de la task-225, option A)');
        self::assertSame(0, $opened[0]->seatIndex, 'le siège qui conteste');
        self::assertSame('bf:b', $opened[0]->sourceInstanceId, 'rule 107.2 : la source est le carton du Battlefield');
        self::assertSame(['p0:chrono', 'p1:arrived'], $opened[0]->participantInstanceIds);

        $designations = [];
        foreach ($events as $event) {
            if (in_array($event->event, [GameEvent::GainsAttackerDesignation, GameEvent::GainsDefenderDesignation], true)) {
                $designations[$event->event->value] = $event->sourceInstanceId;
            }
        }
        self::assertSame([
            GameEvent::GainsAttackerDesignation->value => 'p0:chrono',
            GameEvent::GainsDefenderDesignation->value => 'p1:arrived',
        ], $designations, 'rule 323.2 / 466.2.c.3 : posées au tour de boucle suivant (322)');

        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertSame(['p0:chrono'], array_column($placed, 'instanceId'), 'rule 466.2.d : `[Disarm]` se déclenche');
        $items = $board->chain()->items();
        self::assertSame(TriggeredKeyword::Disarm, end($items) === false ? null : end($items)->sourceKeyword);

        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);
        self::assertSame([], array_filter(
            $board->drainEvents(),
            static fn (EmittedEvent $e): bool => $e->event === GameEvent::CombatOpened,
        ), 'rule 323.13 : idempotente, un Combat ne s’ouvre qu’une fois');
    }

    /**
     * **T2 — 423.4 / 359.3.e.11 (mesure d'abord)** : `Undercover Agent`, « *[Deathknell] — Discard 2, then draw 2* »,
     * l'exemple que la 423.4 prend. MESURÉ AVANT : la défausse de tête était lue comme le coût de base de la 383.3.b,
     * donc une main vide retirait la capacité (`chain:base_cost_unpaid`) et personne ne piochait. RUP5 : la défausse
     * est NIÉE, la pioche a lieu.
     */
    public function test_t2_undercover_agent_with_an_empty_hand_still_draws_two(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->service(RiftboundEffectCompiler::class)
            ->compileAt(new EffectAddress(self::UNDERCOVER_AGENT, AbilitySection::RulesText, 0));
        self::assertNull($compilation->baseCost, 'rule 423.4 : la défausse est une instruction, pas un coût de base (383.3.b)');
        self::assertSame(
            [ExecutableEffect::Discard, ExecutableEffect::Draw],
            array_map(static fn (EffectStep $step): mixed => $step->effect, $compilation->effect->steps ?? []),
        );

        $board = $this->board();
        $this->deck($board, 0, 4);
        $board->player(0)->trash->add($this->unit('p0:agent', self::UNDERCOVER_AGENT, 0, ZoneId::Trash));
        $board->pushChainItem(new ChainItem('p0:agent', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->service(RiftboundPlayCardAction::class)->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 423.4 : une main vide n’ouvre aucune question');
        self::assertSame(2, $board->player(0)->hand->count(), 'rule 423.4 : « Regardless of how many cards they discard, they then draw 2 »');
    }

    /**
     * **T2 — 359.3.e.14.a** : `Hidden Blade`, « *Kill a unit at a battlefield. Its controller draws 2* », l'exemple
     * de la
     * règle. La cible quitte le Board en réaction : le Kill est IGNORÉ, la pioche liée aussi. MESURÉ AVANT : tenu (le
     * contrôleur était lu sur un objet absent). Et l'issue à trois valeurs (⚖️ n°2 en A) : après une niée, la liée
     * s'exécute sauf si elle référence l'action (359.3.e.14.b).
     */
    public function test_t2_hidden_blade_ignored_kill_ignores_the_linked_draw(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->service(RiftboundEffectCompiler::class)->compile(self::HIDDEN_BLADE)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $this->deck($board, 1, 4);
        $board->player(1)->hand->add($this->unit('p1:fled', self::VANILLA, 1, ZoneId::Hand));
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [0 => 'p1:fled']);
        self::assertSame(1, $board->player(1)->hand->count(), 'rule 359.3.e.14.a : le Kill ignoré, la pioche liée aussi');

        $board = $this->board();
        $this->deck($board, 1, 4);
        $board->battlefieldAt(0)->units->add($this->unit('p1:target', self::VANILLA, 1));
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [0 => 'p1:target']);
        self::assertSame(ZoneId::Trash, $board->findCard('p1:target')?->zone(), 'rule 429');
        self::assertSame(2, $board->player(1)->hand->count(), 'rule 359.3.e.14 : « Its controller draws 2 »');

        self::assertTrue(InstructionOutcome::Executed->letsALinkedInstructionRun());
        self::assertFalse(InstructionOutcome::Ignored->letsALinkedInstructionRun(), 'rule 359.3.e.14.a');
        self::assertTrue(InstructionOutcome::Negated->letsALinkedInstructionRun(), 'rule 359.3.e.14.b');
        self::assertFalse(InstructionOutcome::Negated->letsALinkedInstructionRun(referencesTheAction: true), 'rule 359.3.e.14.b : « if you do »');
    }

    /**
     * **T3 — 355.9.a / 355.9.a.2** : « *"Spell" and "ability" refer to FINALIZED objects on the Chain* ». Un contre
     * offert pendant qu'un autre sort est encore en cours de jeu (Pending) ne voit que les items finalisés — par
     * CONSTRUCTION (`RiftboundTargetView::onTheChain()` saute tout item non finalisé). MESURÉ : déjà tenu.
     */
    public function test_t3_only_a_finalized_spell_is_a_spell_on_the_chain(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->chain()->zone->add($this->unit('p1:finalized', self::HIDDEN_BLADE, 1, ZoneId::Chain));
        $finalized = new ChainItem('p1:finalized', 1, ChainItemKind::Spell, origin: ZoneId::Hand);
        $finalized->finalize();
        $board->pushChainItem($finalized);
        $board->chain()->zone->add($this->unit('p1:being-played', self::HIDDEN_BLADE, 1, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p1:being-played', 1, ChainItemKind::Spell, origin: ZoneId::Hand));

        $legal = $this->service(RiftboundTargetView::class)
            ->legalFor($board, 0, new TargetRequirement(['spell'], onChain: true), 'p0:counter');

        self::assertSame(['p1:finalized'], array_column($legal, 'instanceId'), 'rule 355.9.a.2 : FINALIZED');
    }

    /**
     * **T4 — 355.11.b / 355.11.b.1** : `Bellows Breath` (« *Deal 1 to up to three units at the same location* »), trois
     * unités au Battlefield, UNE rappelée en Base en réaction. RELU AVANT : aucune question — la 355.11.b ne se
     * posait que sur une somme de Might (`Fox-Fire`), et le sort frappait à deux lieux. RUP5 : le sous-ensemble se
     * rechoisit, et il est MAXIMAL — les deux restantes sont obligatoires, s'arrêter en-deçà est refusé
     * (`action_not_offered` sous la 355.11.b.1). La Base n'est pas offerte : le compilateur lit « *at the same location* » comme « *at a
     * battlefield* » (`atBattlefield`), l'écart nommé de la task-225 (`#t4-sous-ensemble`).
     */
    public function test_t4_bellows_breath_subset_must_be_maximal(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->bellowsOnTheChain();
        $fled = $board->battlefieldAt(0)->units->remove('p1:b') ?? self::fail('p1:b');
        $fled->moveTo(ZoneId::Base);
        $board->player(1)->base->add($fled);

        $action = $this->service(RiftboundPlayCardAction::class);
        $action->resolve($board);
        self::assertSame(SuspensionStage::Subset, $board->suspendedResolution()?->stage, 'rule 355.11.b : le lieu unique');
        self::assertSame(
            [RiftboundTargetActions::actionId(0, 'p1:a'), RiftboundTargetActions::actionId(0, 'p1:c')],
            array_column($action->pendingTargets($board), 'id'),
            'rule 355.11.b.1 : zéro n’est pas maximal, s’arrêter n’est pas offert',
        );

        $action->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'p1:a'), $this->runes($board));
        self::assertSame(
            [RiftboundTargetActions::actionId(0, 'p1:c')],
            array_column($action->pendingTargets($board), 'id'),
            'rule 355.11.b.1 : la seconde restante est obligatoire',
        );

        try {
            $action->chooseTarget($board, 0, RiftboundTargetActions::doneId(0), $this->runes($board));
            self::fail('rule 355.11.b.1 : s’arrêter en-deçà du maximum est refusé');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::ActionNotOffered->value, $refusal->refusalCode);
            self::assertSame('355.11.b.1', $refusal->rule);
        }

        $action->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'p1:c'), $this->runes($board));
        self::assertTrue($action->resumableResolution($board));
        $action->resumeResolution($board);

        self::assertSame(1, $board->findCard('p1:a')?->damage(), 'rule 355.11.b : le sous-ensemble choisi');
        self::assertSame(1, $board->findCard('p1:c')?->damage());
        self::assertSame(0, $board->findCard('p1:b')?->damage(), 'hors du sous-ensemble');
    }

    /**
     * **T5 — 470.1 / 470.2 / 470.3 / 383.4.d.2.b** : Scoring ≠ Gaining Points. Le point d'un Hold remplacé par une
     * pioche (`Otterpus`) laisse le Hold avoir lieu, donc « *When you hold here, draw 1* » (`Grove of the God-Willow`)
     * part quand même. MESURÉ : déjà tenu — `ScoreHolds` crie `held` hors de la branche du point. Et le corpus
     * sépare les deux formes : « *Score N points* » est une Game Action `gain_point` (470.2), « *when you score* »
     * un déclencheur sur le Conquer ou le Hold (470.3).
     */
    public function test_t5_a_replaced_point_still_holds_and_the_corpus_separates_score_from_gain(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:grove', self::GROVE, 0, 0, ZoneId::BattlefieldZone), controllerIndex: 0),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add($this->unit('p0:holder', self::VANILLA, 0));
        $board->player(1)->base->add($this->unit('p1:otterpus', self::OTTERPUS, 1, ZoneId::Base));
        $this->deck($board, 0, 3);
        $board->drainEvents();

        $this->service(ScoreHolds::class)->forTurnPlayer($board);

        self::assertSame(0, $board->player(0)->points(), 'rule 473.1 remplacée : aucun point gagné');
        self::assertSame(1, $board->player(0)->hand->count(), '« they draw 1 instead »');
        $held = array_values(array_filter($board->pendingEvents(), static fn (EmittedEvent $e): bool => $e->event === GameEvent::Held));
        self::assertCount(1, $held, 'rule 470.1 : le Scoring a lieu, distinct du Gain');
        self::assertSame(['bf:grove'], array_column($this->service(RiftboundTriggerDetector::class)->detect($board), 'instanceId'), 'rule 383.4.d.2.b');

        [$gains, $scorings] = $this->scoreFormsOfTheCorpus();
        self::assertGreaterThan(0, $gains, 'rule 470.2 : « Score X points » est un Gain');
        self::assertGreaterThan(0, $scorings, 'rule 470.3 : « score » sans nombre est le Scoring');
    }

    /**
     * **T6 — 811.6** : « *A card that is Hidden gains Reaction the turn after it is hidden* ». Cachée au tour N, pas
     * de `[Reaction]` au tour N ; dès le tour N+1 du compteur — celui de l'adversaire compris (⚖️ n°3 en A, `turn >
     * hiddenAtTurn`). RELU AVANT : la lecture ne datait pas (« être dans une Facedown Zone ») et n'était juste que
     * parce que l'offre depuis la face cachée attend elle-même le tour suivant (811.1.b).
     */
    public function test_t6_a_hidden_card_gains_reaction_the_turn_after(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $compiler = $this->service(RiftboundEffectCompiler::class);
        $now = $board->turnNumber();

        self::assertFalse($compiler->isReaction(self::HIDDEN_BLADE), 'rule 811.3 : `[Hidden]` imprimé ne donne pas `[Reaction]`');
        self::assertFalse($compiler->wouldHaveReaction(self::HIDDEN_BLADE, $board, 0, null, hiddenAtTurn: $now), 'rule 811.6 : pas le tour même');
        self::assertTrue($compiler->wouldHaveReaction(self::HIDDEN_BLADE, $board, 0, null, hiddenAtTurn: $now - 1), 'rule 811.6 : le tour suivant');

        $board->advanceToNextTurn();
        self::assertSame(1, $board->turnPlayerIndex(), 'le tour de l’adversaire');
        self::assertTrue(
            $compiler->wouldHaveReaction(self::HIDDEN_BLADE, $board, 0, null, hiddenAtTurn: $now),
            'rule 811.6 : « the turn after » est le tour suivant du compteur, pas « your next turn » (⚖️ n°3 en A)',
        );
        self::assertFalse($compiler->wouldHaveReaction(self::HIDDEN_BLADE, $board, 0, null), 'hors d’une Facedown Zone');
    }

    /**
     * Les deux formes de « *score* » au corpus compilé : les Game Actions `gain_point` (470.2) et les déclencheurs
     * sur le Conquer ET le Hold (470.3, « *when you score* »).
     *
     * @return array{int, int}
     */
    private function scoreFormsOfTheCorpus(): array
    {
        $gains = $scorings = 0;
        $root = static::getContainer()->getParameter('kernel.project_dir');
        \assert(is_string($root));
        $directory = $root . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        foreach (glob($directory . '/*.json') ?: [] as $file) {
            $json = (string) file_get_contents($file);
            $gains += substr_count($json, '"effectId": "gain_point"') + substr_count($json, '"effectId":"gain_point"');
            $scorings += preg_match_all('/"events":\s*\[\s*"conquered",\s*"held"\s*\]/', $json);
        }

        return [$gains, $scorings];
    }

    /** `Bellows Breath` finalisé sur trois unités ennemies au Battlefield 0. */
    private function bellowsOnTheChain(): Boardgame
    {
        $board = $this->board();
        foreach (['p1:a', 'p1:b', 'p1:c'] as $id) {
            $board->battlefieldAt(0)->units->add($this->unit($id, self::VANILLA, 1));
        }
        $board->chain()->zone->add($this->unit('p0:breath', self::BELLOWS_BREATH, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p0:breath',
            0,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [
                ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p1:a',
                ChainItem::TARGET_CHOICE_PREFIX . ':0:1' => 'p1:b',
                ChainItem::TARGET_CHOICE_PREFIX . ':0:2' => 'p1:c',
                ChainItem::TARGET_CHOICE_PREFIX . ':0:done' => true,
            ],
            origin: ZoneId::Hand,
        ));

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function runes(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function deck(Boardgame $board, int $seat, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $board->player($seat)->mainDeck->add($this->unit(sprintf('p%d:deck%d', $seat, $i), self::VANILLA, $seat, ZoneId::MainDeck));
        }
    }

    private function unit(string $instanceId, string $cardId, int $seat, ZoneId $zone = ZoneId::Battlefield): CardInstance
    {
        return new CardInstance($instanceId, $cardId, $seat, $seat, $zone);
    }

    /** Deux Battlefields sans contrôleur, Main Phase du siège 0. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-225', 'Alice', 'Bo', rngSeed: 225, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::CHRONOMANCER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
