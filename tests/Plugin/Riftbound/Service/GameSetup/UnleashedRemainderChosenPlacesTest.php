<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\EachSeatDesignation;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-192 — le reliquat d'UNL (2/3) : le lieu choisi, le choix enregistré, les arrêts.** Chaque texte par
 * la règle qu'il ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU (ce que la
 * lecture répond) — des parties scénarisées pour les textes qu'aucune liste ne joue.
 */
final class UnleashedRemainderChosenPlacesTest extends KernelTestCase
{
    private const CALL_TO_BATTLE = 'unl-101-219';

    private const MADULI = 'unl-144-219';

    private const MOONFALL = 'unl-198-219';

    private const SMOKE = 'unl-083-219';

    private const RESONATING_STRIKE = 'ven-034-166';

    /** Un jeton unité qui n'imprime que `[Temporary]`. */
    private const TEMPORARY_TOKEN = 'unl-t07';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 355.5 / 199.1 / 170.11.a / 420.1 — « *Choose a battlefield where you have units. You may move up to one
     * enemy unit to that battlefield. Then give enemy units there -2 [M] this turn.* » : le Battlefield
     * désigné est borné par ce qui l'occupe, le Move va là, le modificateur le relit.
     */
    public function test_moonfall_designates_a_battlefield_where_you_have_units(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::MOONFALL);
        self::assertIsArray($artifact);
        $choose = $artifact['abilities'][1]['effect']['steps'][0]['target'];
        self::assertArrayNotHasKey('unrecordedRestriction', $choose, 'CardAst 2.170 : plus d’aveu');
        self::assertSame('friendly', $choose['filter']['containsFilter']['controller']);

        $effect = $this->compiler()->compile(self::MOONFALL)->effect;
        self::assertNotNull($effect);
        $designation = $effect->steps[0]->requirement;
        self::assertNotNull($designation?->battlefieldIs);
        self::assertSame(0, $effect->steps[1]->movesToLocationOfStep, 'rule 420.1 : vers le Battlefield désigné');
        self::assertTrue($effect->steps[1]->isOptional(), 'rule 383.3.a.3 / 355.13 : « You may … up to one »');
        self::assertSame(0, $effect->steps[2]->eachRequirement?->atLocationOfStep, '« enemy units there »');

        $board = $this->board();
        $board->battlefields()[1]->units->add(new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
        $board->battlefields()[0]->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $legal = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $designation, 'p0:moonfall'), 'instanceId');
        self::assertSame(['bf:1'], $legal, 'rule 170.11.a : seul le Battlefield où le choisisseur a une unité');
    }

    /**
     * 449.1 / 355.4 / 411.1 / 355.10.e — « *Move a unit you control to a battlefield you control. Then, choose
     * an opponent. They move a unit they control to the same battlefield.* » : la destination est bornée
     * aux Battlefields contrôlés ; l'unité de l'adversaire n'est pas une cible, c'est lui qui la désigne en
     * résolution, et elle va là où la première est arrivée.
     */
    public function test_call_to_battle_sends_the_opponents_unit_to_the_same_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::CALL_TO_BATTLE)->effect;
        self::assertNotNull($effect);
        self::assertSame(TargetController::Friendly, $effect->steps[0]->destinationFilter?->controller);
        $theirs = $effect->steps[2];
        self::assertSame(ExecutableEffect::Move, $theirs->effect);
        self::assertTrue($theirs->onlyOpponentsDesignate, 'rule 411.1 : l’adversaire accomplit');
        self::assertNotNull($theirs->eachSeatDesignates, 'rule 355.10.e : pas une cible');
        self::assertSame(0, $theirs->movesToLocationOfStep, '« the same battlefield »');

        $board = $this->board();
        $board->battlefields()[0]->setController(0);
        $mine = new CardInstance('p0:mine', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($mine);
        $board->player(1)->base->add(new CardInstance('p1:theirs', self::VANILLA, 1, 1, ZoneId::Base));
        $board->battlefields()[0]->units->add(new CardInstance('p1:already', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));

        $destinations = $this->executor()->destinationsForStep($board, $effect, 0, [0 => 'p0:mine'], 'p0:call', 0);
        self::assertSame(['battlefield:0'], array_map(static fn (PlayLocation $l): string => $l->id(), $destinations), 'rule 449.1');

        $this->executor()->moveToChosenLocation($board, $effect, 0, [0 => 'p0:mine'], 'p0:call', PlayLocation::battlefield(0), seatIndex: 0);
        self::assertSame('battlefield:0', $board->locationOf('p0:mine'));

        $item = new ChainItem('p0:call', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, ['target:0' => 'p0:mine']);
        $viewpoint = PlayCard::eachSeatViewpoint($item, $theirs, 2, $board);
        self::assertSame('battlefield:0', $viewpoint['awayFrom']);
        $candidates = array_map(
            static fn (CardInstance $card): string => $card->instanceId,
            $this->service(EachSeatDesignation::class)->candidates($board, 1, $theirs->eachSeatDesignates, ...$viewpoint),
        );
        self::assertSame(['p1:theirs'], $candidates, 'rule 355.4.a : une unité déjà là n’a pas de Move');

        $theirsCard = $board->findCard('p1:theirs');
        self::assertNotNull($theirsCard);
        $this->executor()->moveDesignatedByASeat($board, $theirsCard, 'p0:mine');
        self::assertSame('battlefield:0', $board->locationOf('p1:theirs'), 'rule 420.1 : là où est la première');
    }

    /**
     * 449.1 / 170.11.a / 359.3.f.2 — « *I can't be readied. [Chaos]: Move me to an occupied enemy battlefield if
     * my Might is greater than the total Might of enemy units there.* » : la destination est un Battlefield
     * ennemi OCCUPÉ, et la comparaison se lit à la case nommée.
     */
    public function test_maduli_moves_only_where_its_might_exceeds_the_enemies_there(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::MADULI);
        self::assertIsArray($artifact);
        $location = $artifact['abilities'][1]['effect']['then']['toZone']['location']['filter'];
        self::assertSame(['unit'], $location['containsFilter']['cardTypeIds'], 'CardAst 2.170 : « occupied » (170.11.a)');
        self::assertSame([], $location['lacksNamedConditions']);

        $activation = $this->compiler()->activations(self::MADULI, 'p0:maduli')[0] ?? null;
        self::assertNotNull($activation?->effect);
        $effect = $activation->effect;
        $move = $effect->steps[0];
        self::assertTrue($move->choosesLocation);
        self::assertSame(TargetController::Enemy, $move->destinationFilter?->controller);
        self::assertTrue($move->destinationFilter->occupied);
        self::assertNotNull($move->destinationGate);

        $board = $this->board();
        $maduli = new CardInstance('p0:maduli', self::MADULI, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($maduli);
        // bf:0 — ennemi, occupé par UNE unité de 3 ; bf:1 — ennemi, mais vide (contrôlé, inoccupé).
        $board->battlefields()[0]->setController(1);
        $board->battlefields()[0]->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $board->battlefields()[1]->setController(1);

        $destinations = $this->executor()->destinationsForStep($board, $effect, 0, [], 'p0:maduli', 0);
        self::assertSame(['battlefield:0'], array_map(static fn (PlayLocation $l): string => $l->id(), $destinations), 'rule 170.11.a : un Battlefield contrôlé et vide n’est pas occupé');

        // Maduli imprime 4 [M] contre 3 : le Move a lieu.
        $this->executor()->moveToChosenLocation($board, $effect, 0, [], 'p0:maduli', PlayLocation::battlefield(0), seatIndex: 0);
        self::assertSame('battlefield:0', $board->locationOf('p0:maduli'));

        // Une seconde unité ennemie (6 au total) : la comparaison échoue à la case nommée, rien ne bouge.
        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:maduli', self::MADULI, 0, 0, ZoneId::Base));
        $board->battlefields()[0]->setController(1);
        $board->battlefields()[0]->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $board->battlefields()[0]->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $this->executor()->moveToChosenLocation($board, $effect, 0, [], 'p0:maduli', PlayLocation::battlefield(0), seatIndex: 0);
        self::assertSame('base:0', $board->locationOf('p0:maduli'), 'rule 359.3.f.2 : « if my Might is greater »');
    }

    /**
     * 355.5 / 355.16 / 420.1 / 816.3 / 811.1.d.2.a — « *Choose a unit you control and another unit you control
     * at a different location. If at least one of them has [Temporary], move each to the other's location.
     * Draw 1.* » : la seconde cible est bornée par la première, la première n'est offerte que si une
     * seconde existe ailleurs, et l'échange n'a lieu que si l'une des deux porte [Temporary].
     */
    public function test_smoke_and_mirrors_swaps_two_units_at_different_locations(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::SMOKE);
        self::assertIsArray($artifact);
        $second = $artifact['abilities'][2]['effect']['steps'][1]['target'];
        $first = $artifact['abilities'][2]['effect']['steps'][0]['target']['bindingId'];
        self::assertSame($first, $second['notAtLocationOf']['targetBindingId'], 'CardAst 2.170');
        self::assertSame($first, $second['filter']['excludes']['targetBindingId'], '« another » est la première');
        self::assertArrayNotHasKey('unrecordedRestriction', $second);

        $effect = $this->compiler()->compile(self::SMOKE)->effect;
        self::assertNotNull($effect);
        $requirements = $effect->targetRequirements();
        self::assertSame(0, $requirements[1]->notAtLocationOfStep);
        self::assertFalse($requirements[1]->admitsALocationBound(), 'rule 811.1.d.2.a');
        self::assertSame(1, $effect->steps[2]->exchangesWithStep);

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:base', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefields()[0]->units->add(new CardInstance('p0:bf', self::TEMPORARY_TOKEN, 0, 0, ZoneId::BattlefieldZone));
        $view = $this->service(RiftboundTargetView::class);
        $elsewhere = array_column($view->legalFor($board, 0, $requirements[1], 'p0:smoke', chosen: [0 => 'p0:base']), 'instanceId');
        self::assertSame(['p0:bf'], $elsewhere, 'rule 355.5 : « at a different location »');

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:base', 1 => 'p0:bf'], sourceInstanceId: 'p0:smoke');
        self::assertSame('battlefield:0', $board->locationOf('p0:base'), 'rule 420.1 : chacune à la Location de l’autre');
        self::assertSame('base:0', $board->locationOf('p0:bf'));

        // Aucune des deux ne porte [Temporary] : rien ne bouge, la pioche a lieu.
        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:base', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefields()[0]->units->add(new CardInstance('p0:bf', self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
        $legal = array_column($view->legalFor($board, 0, $requirements[0], 'p0:smoke'), 'instanceId');
        sort($legal);
        self::assertSame(['p0:base', 'p0:bf'], $legal);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:base', 1 => 'p0:bf'], sourceInstanceId: 'p0:smoke');
        self::assertSame('base:0', $board->locationOf('p0:base'), 'rule 816.3 : « if at least one of them has [Temporary] »');

        // 355.16 — seule à une Location, la première cible n'a pas de seconde : elle n'est pas offerte.
        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:a', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:b', self::VANILLA, 0, 0, ZoneId::Base));
        self::assertSame([], array_column($view->legalFor($board, 0, $requirements[0], 'p0:smoke'), 'instanceId'), 'rule 355.16');
    }

    /** 355.5 / 199.1 — `Resonating Strike` (VEN) entre par le même code : le Battlefield contrôlé, l'unité ailleurs. */
    public function test_resonating_strike_enters_by_the_same_code(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::RESONATING_STRIKE)->effect;
        self::assertNotNull($effect);
        $requirements = $effect->targetRequirements();
        self::assertSame(TargetController::Friendly, $requirements[0]->battlefieldIs?->controller, 'rule 199.1 : le contrôle du Battlefield');
        self::assertNull($requirements[0]->controller);
        self::assertSame(0, $requirements[1]->notAtLocationOfStep);

        $board = $this->board();
        $board->battlefields()[0]->setController(0);
        $board->battlefields()[0]->units->add(new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));
        $view = $this->service(RiftboundTargetView::class);
        self::assertSame(['bf:0'], array_column($view->legalFor($board, 0, $requirements[0], 'p0:strike'), 'instanceId'));
        self::assertSame(['p0:home'], array_column($view->legalFor($board, 0, $requirements[1], 'p0:strike', chosen: [0 => 'bf:0']), 'instanceId'));
    }

    /**
     * 355.1 / 763.1 / 383.3.a.3 / 392 / 390.5.c — les trois textes que la task-192 n'écrit pas gardent leur
     * refus PAR SON NOM (`docs/tasks/task-192-*.md#ecarts-192`) : les jouer approximés offrirait plus que la
     * carte.
     */
    public function test_the_three_texts_left_open_keep_their_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([
            'unl-138-219' => 'name_tag',
            'unl-199-219' => 'optional:discard:suspends',
            'unl-235-219' => 'optional:discard:suspends',
            'unl-235-star-219' => 'optional:discard:suspends',
            'unl-050-219' => 'delayed:applied:suspends:move',
        ] as $card => $detail) {
            $compilation = $this->compiler()->compile($card);
            self::assertFalse($compilation->isExecutable, $card);
            self::assertSame($detail, $compilation->detail, $card);
        }
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-192', 'Alice', 'Bo', rngSeed: 192, firstPlayerIndex: 0);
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

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::MOONFALL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
