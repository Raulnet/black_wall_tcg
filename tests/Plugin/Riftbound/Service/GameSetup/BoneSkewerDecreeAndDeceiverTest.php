<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\LimitedPlayDestination;
use App\Plugin\Riftbound\Game\Play\TargetRelationKind;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundOptionalBaseCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-208 — `Bone Skewer`, `Decree of Focus` et `Deceiver`** : le jeu par l'AUTRE siège vers un Battlefield désigné
 * et la déclenchée qu'il engendre (419.3, 411.1, 355.2.b, 390.5), la disjonction de deux relations sur une cible
 * (355.9.b), le coût optionnel composé en résolution (383.3.a.3) et la source de copie désignée. Ces parties
 * scénarisées tiennent lieu de mesure pour ce qu'aucune liste ne joue (`docs/tasks/task-208-*.md`).
 */
final class BoneSkewerDecreeAndDeceiverTest extends KernelTestCase
{
    private const BONE_SKEWER = 'unl-139-219';

    /** `Mega-Mech` — une unité sans texte, 8 [M]. */
    private const VANILLA = 'ogn-088-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const OTHER_VANILLA = 'ogn-175-298';

    private const DECREE_OF_FOCUS = 'ven-040-166';

    /** `Blazing Scorcher` — une unité Fury. */
    private const FURY_UNIT = 'ogn-001-298';

    /** `Disintegrate` — un sort Fury qui désigne une unité. */
    private const FURY_SPELL = 'ogn-005-298';

    /** `Charm` — un sort Calm qui désigne une unité. */
    private const CALM_SPELL = 'ogn-043-298';

    private const DECEIVER = 'unl-199-219';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 424.3.a / 411.1 / 485 / 355.12 / 355.2.b / 390.5 — la forme compilée : la main révélée par l'adversaire (un
     * rôle), « *you may choose* » lu « *up to one* », le jeu par le propriétaire vers le Battlefield désigné sans
     * aucun coût, puis la déclenchée liée à ce jeu, dont l'objet est la carte jouée.
     */
    public function test_bone_skewer_compiles_the_play_by_the_opponent_and_its_linked_trigger(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::BONE_SKEWER);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        $steps = $compiled->effect->steps;
        self::assertCount(5, $steps);
        self::assertTrue($steps[1]->byOpponent, 'rule 411.1 : « an opponent reveals »');
        self::assertSame(1, $steps[2]->requirement?->maximum, 'rule 355.13 : « you may choose » admet zéro');
        $play = $steps[3]->play;
        self::assertNotNull($play);
        self::assertTrue($play->byOwner, 'rule 411.1 : « they play »');
        self::assertSame(LimitedPlayDestination::DesignatedBattlefield, $play->destination);
        self::assertSame(0, $play->locationOfStep, 'rule 355.2.b : « that battlefield »');
        $linked = $steps[4]->effect;
        self::assertInstanceOf(ReflexiveTriggerInstruction::class, $linked);
        self::assertSame(3, $linked->playedAtStep, 'rule 390.5 : « when they do »');
        self::assertSame(2, $linked->carriesStep, 'rule 390.5.a : « it » est la carte jouée');
    }

    /**
     * 419.3 / 355.2.b / 390.5 — deux unités dans la main adverse : celle que le lanceur choisit est jouée par son
     * propriétaire au Battlefield désigné (qu'il ne contrôle pas), sans rien payer ; la déclenchée liée devient un
     * item Pending, qui la Stun. L'autre reste en main.
     */
    public function test_the_chosen_unit_is_played_by_its_owner_to_that_battlefield_and_stunned(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(1)->hand->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Hand));
        $board->player(1)->hand->add(new CardInstance('p1:b', self::OTHER_VANILLA, 1, 1, ZoneId::Hand));
        $energyOfTheOpponent = $board->player(1)->energy();

        $this->castBoneSkewer($board, 'bf:1', 'p1:a');

        $unit = $board->battlefields()[1]->units->find('p1:a');
        self::assertNotNull($unit, 'rule 355.2.b : jouée au Battlefield désigné');
        self::assertSame(1, $unit->controllerIndex(), 'rule 191.1 : celui qui joue la contrôle');
        self::assertNotNull($board->player(1)->hand->find('p1:b'), 'l’autre reste en main');
        self::assertSame($energyOfTheOpponent, $board->player(1)->energy(), 'rule 356.1.b : « ignoring any and all costs »');
        self::assertFalse($unit->isStunned(), 'la déclenchée liée n’a pas encore résolu');

        $items = $board->chain()->items();
        self::assertCount(1, $items, 'rule 390.5 : « when they do » est un item Pending');
        self::assertSame(ChainItemKind::Ability, $items[0]->kind);
        self::assertSame('p1:a', $items[0]->identity->instanceId, 'rule 390.5.a : « it »');
        $read = ChainItem::fromArray($items[0]->jsonSerialize());
        self::assertSame($items[0]->jsonSerialize(), $read->jsonSerialize(), 'schéma 1.93 : relue telle quelle');

        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);

        self::assertTrue($unit->isStunned(), 'rule 423 : « [Stun] it »');
        self::assertSame([], $board->chain()->items());
    }

    /** 355.13 / 419.3.c / 390.5 — rien de choisi : rien de joué, et la déclenchée n'est pas posée. */
    public function test_nothing_chosen_plays_nothing_and_triggers_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(1)->hand->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Hand));

        $this->castBoneSkewer($board, 'bf:1', null);

        self::assertNotNull($board->player(1)->hand->find('p1:a'));
        self::assertSame([], $board->chain()->items(), 'rule 390.5 : aucun jeu, aucun déclenchement');
        self::assertNotNull($board->player(0)->trash->find('p0:skewer'));
    }

    /**
     * 355.9.b / 459 / 464.2.c.3 / 355.6 — la disjonction : une unité amie en Combat contre une unité ennemie Fury est
     * admise (première relation), une unité amie désignée par un sort ennemi Fury aussi (seconde) ; en Combat contre
     * une unité ennemie qui n'est pas Fury, ou désignée par un sort ennemi qui n'est pas Fury, ou par un sort ami,
     * aucune ne tient.
     */
    public function test_decree_of_focus_admits_a_unit_by_either_relation_and_none_otherwise(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::DECREE_OF_FOCUS);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $requirement = $compiled->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(
            [TargetRelationKind::InCombatWith, TargetRelationKind::ChosenBy],
            array_map(static fn ($relation) => $relation->kind, $requirement->anyOfRelations),
        );

        // [unité ennemie au Combat, sort ennemi sur la Chain, contrôleur du sort, admises]
        foreach ([
            [self::FURY_UNIT, null, 1, ['p0:fighter']],
            [null, self::FURY_SPELL, 1, ['p0:chosen']],
            [self::FURY_UNIT, self::FURY_SPELL, 1, ['p0:chosen', 'p0:fighter']],
            [self::VANILLA, self::CALM_SPELL, 1, []],
            [null, self::FURY_SPELL, 0, []],
        ] as [$enemy, $spell, $caster, $admitted]) {
            $board = $this->board();
            $fighter = new CardInstance('p0:fighter', self::OTHER_VANILLA, 0, 0, ZoneId::Battlefield);
            $board->battlefieldAt(0)->units->add($fighter);
            $board->player(0)->base->add(new CardInstance('p0:chosen', self::OTHER_VANILLA, 0, 0, ZoneId::Base));
            $board->player(0)->base->add(new CardInstance('p0:idle', self::OTHER_VANILLA, 0, 0, ZoneId::Base));

            if ($enemy !== null) {
                $attacker = new CardInstance('p1:attacker', $enemy, 1, 1, ZoneId::Battlefield);
                $board->battlefieldAt(0)->units->add($attacker);
                $board->beginShowdown(new Showdown(0, CombatStep::Showdown, 1, 0));
                $attacker->addStatusMarker(Showdown::ATTACKER);
                $fighter->addStatusMarker(Showdown::DEFENDER);
            }

            if ($spell !== null) {
                $board->chain()->zone->add(new CardInstance('p' . $caster . ':spell', $spell, $caster, $caster, ZoneId::Chain));
                $item = new ChainItem('p' . $caster . ':spell', $caster, ChainItemKind::Spell, origin: ZoneId::Hand);
                $item->choose('target:0', 'p0:chosen');
                $item->finalize();
                $board->pushChainItem($item);
            }

            $legal = array_column($this->view()->legalFor($board, 0, $requirement, 'p0:decree'), 'instanceId');
            sort($legal);
            self::assertSame($admitted, $legal, (string) json_encode([$enemy, $spell, $caster]));
        }
    }

    /**
     * 383.3.a / 383.3.b / 356.7 / 422 / 439 / 477.1.b / 816 — « *When you conquer or hold, you may discard 1 and exhaust
     * me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary].* » :
     * la source de copie se désigne à la finalisation (une unité au Battlefield du fait), le oui épuise la Legend, la
     * défausse suit ; à la résolution, le jeton naît prêt au Battlefield tenu, devient la copie, porte `[Temporary]` —
     * et meurt au début de la Beginning Phase suivante de son contrôleur.
     */
    public function test_deceiver_copies_another_unit_there_and_the_copy_dies_next_turn(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['unl-199-219', 'unl-235-219', 'unl-235-star-219'] as $print) {
            self::assertTrue($this->compiler()->compile($print)->isExecutable, $print);
        }

        $board = $this->board();
        $deceiver = new CardInstance('p0:deceiver', self::DECEIVER, 0, 0, ZoneId::LegendZone);
        $board->player(0)->legendZone->add($deceiver);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:hero', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:other', self::OTHER_VANILLA, 0, 0, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Base));
        $board->player(0)->hand->add(new CardInstance('p0:fodder', self::OTHER_VANILLA, 0, 0, ZoneId::Hand));

        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:0'));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertCount(1, $board->chain()->items(), 'rule 383.4.d : « when you hold »');

        // 383.3.a — le oui ÉPUISE la Legend ; 383.3.b — la défausse suit ; 355.5 / 355.12 — la source de copie se
        // désigne à la finalisation, parmi les unités au Battlefield tenu.
        $seen = [];

        for ($outcome = $this->action()->pendingAbility($board); $outcome !== null && $outcome->actionId !== 'chain:finalize_ability'; $outcome = $this->action()->pendingAbility($board)) {
            $seen[] = $outcome->actionId;

            if ($outcome->actionId === 'chain:await_optional_cost') {
                $this->action()->payOptionalBaseCost($board, 0, new ActivationCosts(new CardCost(0, 0), [ActivationCost::Exhaust]));
                self::assertTrue($deceiver->isExhausted(), 'rule 414 : « exhaust me »');
            } elseif ($outcome->actionId === 'chain:await_base_cost') {
                $this->action()->chooseDiscard($board, 0, array_column($this->action()->pendingChoices($board), 'id')[0]);
            } elseif ($outcome->actionId === 'chain:await_target') {
                $target = $this->targets()->outstanding($board, null);
                self::assertNotNull($target);
                $step = (int) $target['stepIndex'];
                self::assertSame(
                    [RiftboundTargetActions::actionId($step, 'p0:hero'), RiftboundTargetActions::actionId($step, 'p0:other')],
                    array_column($target['actions'], 'id'),
                    'rule 383.4.d / 355.9 : « another unit there » — les unités au Battlefield tenu, et elles seules',
                );
                $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId((int) $target['stepIndex'], 'p0:hero'), $this->base($board));
            } else {
                self::fail('attente inattendue : ' . $outcome->actionId);
            }
        }

        self::assertSame(['chain:await_target', 'chain:await_optional_cost', 'chain:await_base_cost'], $seen);
        self::assertNotNull($board->player(0)->trash->find('p0:fodder'), 'rule 422 : « discard 1 »');
        $this->action()->resolve($board);

        $units = array_values(array_filter(
            $board->battlefieldAt(0)->units->cards(),
            static fn (CardInstance $unit): bool => !in_array($unit->instanceId, ['p0:hero', 'p0:other'], true),
        ));
        self::assertCount(1, $units, 'rule 439 : un jeton « there »');
        $token = $units[0];
        self::assertTrue($token->isToken);
        self::assertFalse($token->isExhausted(), 'rule 439 : « ready »');
        self::assertSame(self::VANILLA, $token->cardId, 'rule 477.1.b : « a copy of another unit there »');
        self::assertNotNull($token->copyOf);
        self::assertTrue(
            $this->service(KeywordsResolver::class)->has($board, $token, TriggeredKeyword::Temporary),
            'rule 816 : « Give it [Temporary] »',
        );

        // 816.1.b — « *At the start of this permanent's controller's Beginning Phase, before scoring, kill this.* »
        $board->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, 0));
        self::assertCount(1, $this->service(RiftboundTriggerDetector::class)->detect($board), 'rule 816.1.c');
        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);
        self::assertNull($board->battlefieldAt(0)->units->find($token->instanceId), 'rule 816.1.b : le jeton meurt');
        self::assertNotNull($board->battlefieldAt(0)->units->find('p0:hero'), 'la source de copie reste');
    }

    /** 383.3.a / 422.3 — une main vide : « payer » n'est pas offert, la Legend reste prête. */
    public function test_deceiver_cannot_pay_with_an_empty_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $deceiver = new CardInstance('p0:deceiver', self::DECEIVER, 0, 0, ZoneId::LegendZone);
        $board->player(0)->legendZone->add($deceiver);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:hero', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:0'));
        $this->service(RiftboundTriggerDetector::class)->detect($board);

        $outcome = $this->action()->pendingAbility($board);

        while ($outcome?->actionId === 'chain:await_target') {
            $target = $this->targets()->outstanding($board, null);
            self::assertNotNull($target);
            $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId((int) $target['stepIndex'], 'p0:hero'), $this->base($board));
            $outcome = $this->action()->pendingAbility($board);
        }

        self::assertSame('chain:await_optional_cost', $outcome?->actionId);
        $cost = $this->compiler()->compileAbility(self::DECEIVER, 0)->optionalBaseCost;
        self::assertNotNull($cost);
        self::assertSame([ActivationCost::Exhaust], $cost->nonStandard, 'rule 356.7 : la part que le oui paie');
        self::assertFalse(
            $this->service(RiftboundOptionalBaseCost::class)->payable($board, 0, $board->chain()->items()[0], $cost),
            'rule 422.3 : rien à défausser, « payer » n’est pas offert',
        );
        self::assertFalse($deceiver->isExhausted());
    }

    private function castBoneSkewer(Boardgame $board, string $battlefield, ?string $unit): void
    {
        $board->player(0)->hand->add(new CardInstance('p0:skewer', self::BONE_SKEWER, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);
        $board->player(0)->addPower('chaos', 1);

        $this->action()->play($board, 0, 'p0:skewer', $this->base($board));

        foreach ([$battlefield, $unit] as $chosen) {
            $target = $this->targets()->outstanding($board, null);
            self::assertNotNull($target, 'rule 355.5 : deux désignations');
            $step = (int) $target['stepIndex'];
            $this->action()->chooseTarget(
                $board,
                0,
                $chosen === null ? RiftboundTargetActions::doneId($step) : RiftboundTargetActions::actionId($step, $chosen),
                $this->base($board),
            );
        }

        $this->action()->resolve($board);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-208', 'Alice', 'Bo', rngSeed: 208, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    private function view(): RiftboundTargetView
    {
        return $this->service(RiftboundTargetView::class);
    }

    private function targets(): RiftboundTargetChoice
    {
        return $this->service(RiftboundTargetChoice::class);
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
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
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::BONE_SKEWER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
