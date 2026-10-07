<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ReturnToHand;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-187 — les huit Battlefields d'UNL** : chaque texte par la forme qu'il ouvre. La règle commune
 * est la 190.6.c — le joueur que la capacité nomme pour choisir la contrôle
 * (`ChooserControlsShape` `#le-joueur-qui-choisit-controle`).
 */
final class UnleashedBattlefieldsTest extends KernelTestCase
{
    private const ABANDONED_HALL = 'unl-205-219';

    private const ALTAR_OF_BLOOD = 'unl-206-219';

    private const BLACK_FLAME_ALTAR = 'unl-208-219';

    private const FORBIDDING_WASTE = 'unl-210-219';

    private const FORGOTTEN_LIBRARY = 'unl-211-219';

    private const GARDENS_OF_BECOMING = 'unl-213-219';

    private const RIPPERS_BAY = 'unl-214-219';

    private const STAR_SPRING = 'unl-215-219';

    private const VALLEY_OF_IDOLS = 'unl-218-219';

    /** Une rune du Rune Deck. */
    private const RUNE = 'ogn-126-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** Un sort, posé au Trash comme s'il venait de résoudre (419.4.a). */
    private const SPELL = 'ogn-114-298';

    /**
     * 190.6.c / 419.4.a / 383.3.a — « *When a player plays a spell, they may give a unit they control here
     * +1 [M] this turn* » : le joueur du sort contrôle la capacité, quel que soit le contrôleur du lieu.
     */
    public function test_abandoned_hall_is_controlled_by_the_player_who_played_the_spell(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::ABANDONED_HALL)->isExecutable, (string) $this->compiler()->compile(self::ABANDONED_HALL)->detail);

        $board = $this->board(self::ABANDONED_HALL);
        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:here', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here2', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:base', self::VANILLA, 1, 1, ZoneId::Base));

        $board->player(1)->trash->add(new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 1, 'p1:spell'));
        $this->detector()->detect($board);
        $items = $board->chain()->items();
        self::assertCount(1, $items, 'rule 419.4.a');
        self::assertSame(1, $items[0]->controllerIndex, 'rule 190.6.c : le joueur du sort la contrôle, pas le contrôleur du lieu');

        self::assertSame('chain:await_target', $this->action()->pendingAbility($board)?->actionId, 'rule 355 : la cible à la finalisation');
        $offered = array_column($this->action()->pendingTargets($board), 'id');
        sort($offered);
        self::assertSame(
            [RiftboundTargetActions::actionId(0, 'p1:here'), RiftboundTargetActions::actionId(0, 'p1:here2')],
            $offered,
            'rule 190.6.c : « a unit THEY control HERE », posé au joueur du sort',
        );
        self::assertSame(1, $this->askedSeat($board));
        $this->action()->chooseTarget($board, 1, RiftboundTargetActions::actionId(0, 'p1:here'), $this->base($board, 1));
        self::assertSame('chain:finalize_ability', $this->action()->pendingAbility($board)?->actionId);
        $this->action()->resolve($board);
        self::assertSame(1, $this->askedSeat($board), 'rule 383.3.a.3 : « they may », posé au joueur du sort');
        $this->action()->decideResolutionCost($board, 1, 'rescost:accept:bf:0');
        $this->action()->resumeResolution($board);

        $layers = $this->service(LayersResolver::class);
        self::assertSame(4, $layers->of($board, $board->findCard('p1:here') ?? throw new \LogicException()), 'rule 190.6.c : +1 [M] à l’unité qu’il a désignée');
        self::assertSame(3, $layers->of($board, $board->findCard('p0:here') ?? throw new \LogicException()));
    }

    /**
     * 190.6.c / 359.3.f.1 / 430 — « *When a unit here is returned to a player's hand, that player may pay
     * [1] to channel 1 rune exhausted* » : le fait part d'ici (la Location quittée), et c'est le joueur
     * dans la main duquel l'unité revient qui contrôle, paie et channel.
     */
    public function test_rippers_bay_lets_the_player_whose_unit_came_back_channel(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::RIPPERS_BAY)->isExecutable, (string) $this->compiler()->compile(self::RIPPERS_BAY)->detail);

        $board = $this->board(self::RIPPERS_BAY);
        $board->battlefieldAt(0)->setController(0);
        $here = new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($here);
        $away = new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(1)->units->add($away);
        $board->player(1)->runeDeck->add(new CardInstance('p1:rune', self::RUNE, 1, 1, ZoneId::RuneDeck));
        $board->player(1)->setEnergy(1);
        $return = new ReturnToHand(new ZoneTransfer());

        $return->perform($board, $away);
        $this->detector()->detect($board);
        self::assertSame(0, $this->chainSize($board), 'rule 359.3.f.1 : « a unit HERE » — pas d’un autre lieu');

        $return->perform($board, $here);
        $this->detector()->detect($board);
        $items = $board->chain()->items();
        self::assertCount(1, $items, 'rule 359.3.f.1 : la Location quittée est la sienne');
        self::assertSame(1, $items[0]->controllerIndex, 'rule 190.6.c : « that player »');

        self::assertSame('chain:await_optional_cost', $this->action()->pendingAbility($board)?->actionId, 'rule 383.3.a : « may pay [1] »');
        $this->action()->payOptionalBaseCost($board, 1, new ActivationCosts(new CardCost(1, 0)));
        self::assertSame('chain:finalize_ability', $this->action()->pendingAbility($board)?->actionId);
        $this->action()->resolve($board);

        $rune = $board->findCard('p1:rune');
        self::assertNotNull($board->player(1)->base->find('p1:rune'), 'rule 430 : « channel 1 rune », par ce joueur');
        self::assertTrue($rune?->isExhausted(), 'rule 430 : « exhausted »');
        self::assertSame(0, $board->player(1)->energy(), 'rule 383.3.b : [1] payé');
    }

    /**
     * 383.1 / 190.6.c / 185.1 / 383.4.a — « *The first time a player plays a non-token unit here each turn,
     * they may move another unit they control here to its base* » : un rang par joueur, compté sur la
     * Location notée par chaque jeu, et l'unité jouée n'est pas « *another* ».
     */
    public function test_star_spring_lets_each_player_send_another_unit_home_once_a_turn(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::STAR_SPRING)->isExecutable, (string) $this->compiler()->compile(self::STAR_SPRING)->detail);

        $board = $this->board(self::STAR_SPRING);
        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:old', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:mine', self::VANILLA, 0, 0, ZoneId::Battlefield));

        $board->battlefieldAt(0)->units->add(new CardInstance('p1:token', self::VANILLA, 1, 1, ZoneId::Battlefield, isToken: true));
        $this->play($board, 1, 'p1:token', 'battlefield:0');
        self::assertSame(0, $this->chainSize($board), 'rule 185.1 : « non-token »');

        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->play($board, 1, 'p1:away', 'battlefield:1');
        self::assertSame(0, $this->chainSize($board), 'rule 359.3.f.1 : « here »');

        $board->battlefieldAt(0)->units->add(new CardInstance('p1:new', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->play($board, 1, 'p1:new', 'battlefield:0');
        $items = $board->chain()->items();
        self::assertCount(1, $items, 'rule 383.1 : le premier jeu ici de ce joueur ce tour');
        self::assertSame(1, $items[0]->controllerIndex, 'rule 190.6.c : « they »');

        self::assertSame('chain:await_target', $this->action()->pendingAbility($board)?->actionId);
        $offered = array_column($this->action()->pendingTargets($board), 'id');
        sort($offered);
        self::assertSame(
            [RiftboundTargetActions::actionId(0, 'p1:old'), RiftboundTargetActions::actionId(0, 'p1:token')],
            $offered,
            'rule 383.4.a : « another unit THEY control here » — ni l’unité jouée, ni celle de l’adversaire',
        );
        $this->action()->chooseTarget($board, 1, RiftboundTargetActions::actionId(0, 'p1:old'), $this->base($board, 1));
        self::assertSame('chain:finalize_ability', $this->action()->pendingAbility($board)?->actionId);
        $this->action()->resolve($board);
        $this->action()->decideResolutionCost($board, 1, 'rescost:accept:bf:0');
        $this->action()->resumeResolution($board);
        self::assertNotNull($board->player(1)->base->find('p1:old'), 'rule 420.1 : « move … to its base »');
        self::assertNotNull($board->battlefieldAt(0)->units->find('p1:new'));

        $board->battlefieldAt(0)->units->add(new CardInstance('p1:third', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->play($board, 1, 'p1:third', 'battlefield:0');
        self::assertSame(0, $this->chainSize($board), 'rule 383.1 : « the first time … each turn »');

        $board->battlefieldAt(0)->units->add(new CardInstance('p0:new', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $this->play($board, 0, 'p0:new', 'battlefield:0');
        self::assertSame(1, $this->chainSize($board), 'rule 383.1 : le rang se compte par joueur');
        self::assertSame(0, $board->chain()->items()[0]->controllerIndex);
    }

    /**
     * 359.3.f.1 / 190.6.c — « *When a player plays a unit here, they may pay [1] to [Buff] it* » : « *here* »
     * est la Location où l'unité a été jouée, notée par le fait (le carton du lieu n'est pas l'objet du
     * fait — la capacité ne partait jamais).
     */
    public function test_valley_of_idols_hears_a_unit_played_here(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::VALLEY_OF_IDOLS);
        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->play($board, 1, 'p1:away', 'battlefield:1');
        self::assertSame(0, $this->chainSize($board), 'rule 359.3.f.1 : ailleurs');

        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->play($board, 1, 'p1:here', 'battlefield:0');
        self::assertSame(1, $this->chainSize($board), 'rule 359.3.f.1 : ici');
        self::assertSame(1, $board->chain()->items()[0]->controllerIndex, 'rule 190.6.c : « they may pay »');
    }

    /**
     * 816.3 / 814 / 477.2.a — « *Units here with [Temporary] have [Shield]* » : imprimé ou accordé, des deux
     * côtés, et seulement ici.
     */
    public function test_black_flame_altar_shields_the_temporary_units_here(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::BLACK_FLAME_ALTAR)->isExecutable, (string) $this->compiler()->compile(self::BLACK_FLAME_ALTAR)->detail);

        $board = $this->board(self::BLACK_FLAME_ALTAR);
        foreach (['p0:temp' => 0, 'p1:temp' => 1, 'p0:plain' => 0] as $id => $seat) {
            $board->battlefieldAt(0)->units->add(new CardInstance($id, self::VANILLA, $seat, $seat, ZoneId::Battlefield));
        }
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:away', self::VANILLA, 0, 0, ZoneId::Battlefield));

        foreach (['p0:temp', 'p1:temp', 'p0:away'] as $id) {
            $board->addActiveEffect(new ActiveEffect(null, $id, EffectLayer::Ability, ModifierOperation::GrantKeyword, 0, EffectDuration::Permanent, TriggeredKeyword::Temporary));
        }

        $layers = $this->service(LayersResolver::class);
        $shield = fn (string $id): int => $layers->keywordValueOf($board, $board->findCard($id) ?? throw new \LogicException(), MightKeyword::Shield);
        self::assertSame(1, $shield('p0:temp'), 'rule 816.3 : un [Temporary] accordé se lit');
        self::assertSame(1, $shield('p1:temp'), 'rule 190.6 : des deux côtés, sans contrôleur');
        self::assertSame(0, $shield('p0:plain'), 'rule 816.3 : sans [Temporary]');
        self::assertSame(0, $shield('p0:away'), 'rule 359.3.f.1 : « here »');
    }

    /**
     * 740.2.a / 364.3.a — « *While a unit here is defending alone, it has -2 [M]* » : toute unité, seule de son
     * côté ici, et défenseure.
     */
    public function test_forbidding_waste_weakens_a_lone_defender_of_either_side(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::FORBIDDING_WASTE)->isExecutable, (string) $this->compiler()->compile(self::FORBIDDING_WASTE)->detail);

        $board = $this->board(self::FORBIDDING_WASTE);
        $board->battlefieldAt(0)->setController(0);
        $defender = new CardInstance('p1:def', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($defender);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:att', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $layers = $this->service(LayersResolver::class);

        self::assertSame(3, $layers->of($board, $defender), 'rule 364.3.a : pas défenseur');
        $defender->addStatusMarker(Showdown::DEFENDER);
        self::assertSame(1, $layers->of($board, $defender), 'rule 740.2.a : défenseur, seul de son côté — l’unité adverse ne compte pas');
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:mate', self::VANILLA, 1, 1, ZoneId::Battlefield));
        self::assertSame(3, $layers->of($board, $defender), 'rule 740.2.a : une autre unité amie ici');
    }

    /**
     * 477.2.a / 730.1 — « *Units here have "[E]: Gain 1 XP."* » : chaque unité ici, des deux côtés, l’active
     * pour son contrôleur en s’épuisant.
     */
    public function test_gardens_of_becoming_lets_each_unit_here_exhaust_for_xp(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::GARDENS_OF_BECOMING)->isExecutable, (string) $this->compiler()->compile(self::GARDENS_OF_BECOMING)->detail);

        $board = $this->board(self::GARDENS_OF_BECOMING);
        $board->battlefieldAt(0)->setController(1);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:here', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:away', self::VANILLA, 0, 0, ZoneId::Battlefield));

        $granted = array_values(array_filter(
            $this->service(RiftboundActivations::class)->of($board, 0, $this->base($board, 0)),
            static fn ($activation): bool => $activation->borrowed && $activation->cardId === self::GARDENS_OF_BECOMING,
        ));
        self::assertSame(['p0:here'], array_map(static fn ($a): string => $a->instanceId, $granted), 'rule 477.2.a : « units HERE », l’adversaire du contrôleur compris');

        $this->service(RiftboundActivateAction::class)->activate($board, 0, 'p0:here', $granted[0]->abilityIndex, $granted, self::GARDENS_OF_BECOMING);
        self::assertTrue($board->findCard('p0:here')?->isExhausted() ?? false, 'rule 414 : « [E] » — l’unité paie');
        $this->action()->resolve($board);
        self::assertSame(1, $board->player(0)->xp(), 'rule 730.1 : « Gain 1 XP », pour son contrôleur');
    }

    /**
     * 190.6.a / 383.2.a.1 / 436.1 — « *While you control this battlefield, when you play a spell, if you spent [4]
     * or more, [Predict]* » : la capacité ne part qu’au contrôleur, et sous [4] elle ne part pas.
     */
    public function test_forgotten_library_predicts_on_a_big_spell_of_its_controller(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::FORGOTTEN_LIBRARY)->isExecutable, (string) $this->compiler()->compile(self::FORGOTTEN_LIBRARY)->detail);

        $board = $this->board(self::FORGOTTEN_LIBRARY);
        $spell = static fn (int $seat, int $energy): EmittedEvent => new EmittedEvent(
            GameEvent::CardPlayed,
            $seat,
            'p' . $seat . ':spell',
            facts: EventFacts::none()->with(EventFact::EnergySpent, $energy),
        );
        $board->player(0)->trash->add(new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Trash));
        $board->player(1)->trash->add(new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Trash));
        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::VANILLA, 0, 0, ZoneId::MainDeck));

        $board->emit($spell(0, 5));
        $this->detector()->detect($board);
        self::assertSame(0, $this->chainSize($board), 'rule 190.6.d : sans contrôleur, « you » ne désigne personne');

        $board->battlefieldAt(0)->setController(0);
        $board->emit($spell(0, 3));
        $this->detector()->detect($board);
        self::assertSame(0, $this->chainSize($board), 'rule 383.2.a.1 : moins de [4], la capacité ne part pas');

        $board->emit($spell(1, 5));
        $this->detector()->detect($board);
        self::assertSame(0, $this->chainSize($board), 'rule 190.6.d : le sort de l’adversaire');

        $board->emit($spell(0, 4));
        $this->detector()->detect($board);
        self::assertSame(1, $this->chainSize($board), 'rule 383.2.a.1 : [4] ou plus');
        $this->action()->resolve($board);
        self::assertNotNull($board->suspendedResolution(), 'rule 436.1 : [Predict] regarde le dessus du deck');
    }

    /**
     * 190.6.c / 371.2.a / 740.2.c / 418.1 / 455 — « *If a unit here would die during combat, its controller may pay
     * [A][A][A] to heal it, exhaust it, and recall it instead* » : la question va au contrôleur de l’unité, qui paie.
     */
    public function test_altar_of_blood_lets_the_dying_units_controller_buy_it_back_during_combat(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::ALTAR_OF_BLOOD)->isExecutable, (string) $this->compiler()->compile(self::ALTAR_OF_BLOOD)->detail);

        $board = $this->board(self::ALTAR_OF_BLOOD);
        $board->battlefieldAt(0)->setController(0);
        $kill = $this->service(Kill::class);
        $unit = new CardInstance('p1:def', self::VANILLA, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($unit);
        $unit->addStatusMarker(Showdown::DEFENDER);

        self::assertFalse($kill->isReplaced($board, $unit), 'rule 740.2.c : aucun Combat ouvert');

        $board->beginShowdown(new Showdown(0, CombatStep::Showdown, 0, 1));

        try {
            $kill->byInstruction($board, $unit);
            self::fail('rule 371.2.a : le moteur ne répond pas à sa place');
        } catch (ReplacementChoiceRequired $required) {
            self::assertSame(1, $required->seatIndex, 'rule 190.6.c : « its controller », pas le contrôleur du lieu');
            self::assertSame(3, $required->cost?->resources->anyPower, 'rule 444.1 : [A][A][A]');
        }

        $board->player(1)->addPower('fury', 3);
        $unit->markDamage(5);
        $board->replacementChoices()->decide($unit->instanceId, true);
        self::assertFalse($kill->byInstruction($board, $unit), 'rule 370.1.c : remplacée');
        self::assertNotNull($board->player(1)->base->find('p1:def'), 'rule 455 : « recall it »');
        self::assertTrue($unit->isExhausted(), 'rule 414 : « exhaust it »');
        self::assertSame(0, $unit->damage(), 'rule 418.1 : « heal it »');
        self::assertSame(0, $board->player(1)->powerAvailable('fury'), 'rule 444.1 : payé de son pool');
    }

    /** 419.4.a — un permanent joué : le fait note la Location où il est joué (`PlayCard` `#la-ou-le-permanent-est-joue`). */
    private function play(Boardgame $board, int $seat, string $instanceId, string $at): void
    {
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, $seat, $instanceId, facts: EventFacts::none()->with(EventFact::At, $at)));
        $this->detector()->detect($board);
    }

    /** @phpstan-impure — la Chain change entre deux appels. */
    private function chainSize(Boardgame $board): int
    {
        return count($board->chain()->items());
    }

    /** @phpstan-impure — la question ouverte change entre deux appels. */
    private function askedSeat(Boardgame $board): ?int
    {
        return $board->suspendedResolution()?->seatIndex;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board, int $seat): array
    {
        return $this->service(RiftboundBaseView::class)->of($board, $seat);
    }

    private function board(string $battlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-187', 'Alice', 'Bo', rngSeed: 187, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $battlefield, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::ABANDONED_HALL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
