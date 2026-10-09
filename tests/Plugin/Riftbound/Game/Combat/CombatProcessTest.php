<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Combat;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\CombatTaskId;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PassiveRestriction;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\TurnState;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Les trois Steps of Combat** (465-468), le Showdown (341-348) et le Conquer (471.1) sous la
 * garde de la 472.
 *
 * Le Combat se déroule ici comme le moteur le déroulera : on lit `outstanding()`, on `perform()`,
 * on recommence — et les passes de Focus, qui sont des décisions, sont posées à la main. C'est ce
 * qui fait de ces tests autre chose qu'une suite d'appels : ils prouvent que **l'enchaînement se
 * dérive de l'état**, ce qu'aucun test appelant les méthodes dans l'ordre ne montrerait.
 */
final class CombatProcessTest extends TestCase
{
    /** 143.2 — le Might déclaré, comme partout où ce chemin n'a pas de base de données. */
    private const MIGHT = ['strong' => 3, 'weak' => 1, 'harmless' => 0, 'weak_tank' => 1, 'weak_backline' => 1];

    /**
     * La file **vidée une seule fois** par test, parce que `drainEvents()` lit ET vide
     * (`Boardgame` `#transitoire`) : deux appels rendraient le second vide, et l'assertion qui le
     * lirait passerait en ne mesurant rien.
     *
     * @var list<EmittedEvent>|null
     */
    private ?array $drained = null;

    /**
     * **463 / 466.2.c — deux camps, et les désignations se LISENT du Contested.**
     *
     * Le ⚖️ n°1 de la task-06 vérifié par son effet : personne n'a déclaré d'attaque, et pourtant
     * l'Attacker est nommé — parce que c'est lui qui a contesté (452, 466.2.c.1).
     */
    public function test_a_combat_opens_with_designations_read_from_contested(): void
    {
        $game = $this->contestedBoard();

        $this->combat()->perform($game, CombatTaskId::Open);

        $showdown = $game->showdown();
        self::assertNotNull($showdown);
        self::assertTrue($showdown->isCombat(), 'rule 463');
        self::assertSame(1, $showdown->attackerIndex(), 'rule 466.2.c.1');
        self::assertSame(0, $showdown->defenderIndex(), 'rule 466.2.c.2');
        // 466.2.c.1.a / 345 — l'Attacker gagne le Focus, et 313.2 lui donne Priority avec.
        self::assertSame(1, $game->focusIndex(), 'rule 466.2.c.1.a');
        self::assertSame(1, $game->priorityIndex(), 'rule 313.2');
    }

    /**
     * **308.1 / 310.3 — le Showdown State, la troisième valeur de `TurnState` à avoir un
     * producteur.**
     *
     * Elle entre dans la dérivation de la 310 et pas à côté : `turnState()` lit la Chain **et** le
     * Showdown, en un seul endroit.
     */
    public function test_an_open_combat_puts_the_turn_in_a_showdown_state(): void
    {
        $game = $this->contestedBoard();
        self::assertSame(TurnState::NeutralOpen, $game->turnState());

        $this->combat()->perform($game, CombatTaskId::Open);

        self::assertSame(TurnState::ShowdownOpen, $game->turnState(), 'rule 310.3');
    }

    /**
     * **347.2 / 348** — le Focus circule, et la fenêtre se ferme quand tous ont passé une fois de
     * suite.
     */
    public function test_the_focus_travels_and_the_window_closes_when_everyone_has_passed(): void
    {
        $game = $this->contestedBoard();
        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);

        // 347.2.b — le premier passe, le Focus va au suivant : la fenêtre reste ouverte.
        self::assertFalse($combat->passFocus($game, 1), 'rule 347.2.b');
        self::assertSame(0, $game->focusIndex());
        self::assertNull($combat->outstanding($game), 'la fenêtre attend encore un joueur');

        // 347.2.a — le second passe : tous ont passé une fois de suite.
        self::assertTrue($combat->passFocus($game, 0), 'rule 347.2.a');
        self::assertNull($game->focusIndex(), 'rule 348 — le Showdown se ferme, le Focus tombe');
        self::assertSame(CombatTaskId::Damage, $combat->outstanding($game), 'rule 348.1');
    }

    /**
     * **347.1.b** — jouer quoi que ce soit remet la séquence de la 347.2.a à zéro.
     *
     * « *in sequence* » est le mot de la règle, et sans ce compteur remis à zéro un Showdown se
     * fermerait sur deux passes séparées par un sort — c'est-à-dire au milieu d'un échange.
     */
    public function test_playing_something_restarts_the_pass_sequence(): void
    {
        $game = $this->contestedBoard();
        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);

        $combat->passFocus($game, 1);
        $game->showdown()?->somethingWasPlayed();

        self::assertSame(0, $game->showdown()?->consecutivePasses(), 'rule 347.1.b');
        self::assertFalse($combat->passFocus($game, 0), 'la séquence recommence');
    }

    /**
     * **467.2 — les dégâts, simultanés, et assignés au minimum létal.**
     *
     * Trois de Might contre trois unités à 1 : la 467.2.c.3 impose de tuer complètement avant de
     * passer à la suivante, la 467.2.c.4 interdit d'en mettre plus qu'il n'en faut. Le résultat est
     * donc 1/1/1 et pas 3/0/0 ni 2/1/0.
     */
    /**
     * **467.2.c.3 / 467.2.c.4 — sur un plateau SANS Tank, l'assignation est celle d'avant la
     * task-54, au chiffre près.**
     *
     * Aucune des cartes déclarées ici ne porte `tank` (`combat()` sans troisième argument), donc
     * `CombatProcess::inAssignmentOrder()` `#pourquoi-une-partition` rend `$targets` dans l'ordre où il les
     * a reçus — la partition est un `[...$tanks, ...$others]` où `$tanks` est vide. C'est le test de
     * NON-RÉGRESSION de la 815 : `dealCombatDamage()` est au cœur de toutes les parties, et rien de
     * ce qu'il assignait ne doit bouger tant qu'aucune unité ne porte le mot-clef.
     */
    public function test_combat_damage_is_assigned_to_the_minimum_lethal_amount(): void
    {
        $game = $this->contestedBoard();
        $battlefield = $game->battlefieldAt(0);
        // Le siège 0 (défenseur) aligne trois unités à 1 Might ; le siège 1 attaque avec 3.
        foreach ([1, 2] as $copy) {
            $battlefield->units->add($this->unit(0, 'weak', $copy));
        }

        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);

        foreach ($battlefield->unitsOf(0) as $defender) {
            self::assertSame(1, $defender->damage(), 'rules 467.2.c.3 et 467.2.c.4');
        }
        // Et en retour : trois défenseurs à 1 Might font 3, l'attaquant à 3 Might les encaisse.
        self::assertSame(3, $battlefield->unitsOf(1)[0]->damage(), 'rule 467.2.b');
        self::assertSame(CombatStep::Resolution, $game->showdown()?->step(), 'rule 467.3');
    }

    /**
     * **424.1.b — une unité Stunned ne contribue RIEN à la somme de son camp**, et la 424.1.c la
     * laisse mourir à sa Might pleine. Les deux moitiés dans un seul montage.
     *
     * Le siège 1 attaque avec `strong` (3 Might) **stunnée** ; le siège 0 défend avec `weak`
     * (1 Might). Deux lectures, opposées, que ce test sépare :
     *
     * | Ce qu'on regarde | Ce que la règle donne |
     * |---|---|
     * | ce que l'attaquant **inflige** | **0** — sa Might ne compte pas (424.1.b), le défenseur est intact |
     * | ce qu'il **encaisse** | 1 des défenseurs, donc il survit — la 424.1.c garde ses 3 Might « *full* » |
     *
     * Un `LayersResolver` qui aurait rendu 0 pour une unité Stunned aurait produit le premier
     * chiffre **et** tué l'attaquant au premier dégât, ce qui est exactement le sens que la 424.1.c
     * interdit (`CombatProcess::totalMight()` `#stun-ne-compte-pas`).
     */
    public function test_a_stunned_attacker_deals_nothing_and_still_dies_at_its_full_might(): void
    {
        $game = $this->contestedBoard();
        $battlefield = $game->battlefieldAt(0);
        $attacker = $battlefield->unitsOf(1)[0];
        $attacker->stun();

        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);

        self::assertSame(0, $battlefield->unitsOf(0)[0]->damage(), 'rule 424.1.b');
        self::assertSame(1, $attacker->damage(), 'rule 467.2.b : le défenseur frappe normalement');
        self::assertSame(ZoneId::Battlefield, $attacker->zone(), 'rule 424.1.c : 1 < 3');
    }

    /**
     * **424.1.b ne distingue pas l'attaque de la défense** — « *a Stunned Unit* », sans un mot de
     * plus. La méthode répond pour la 467.2.a comme pour la 467.2.b, donc un défenseur Stunned
     * n'ajoute rien non plus.
     *
     * Écrit à part et pas déduit du précédent : `totalMight()` a **deux** appelants, et un `if`
     * posé dans le seul bras attaquant aurait passé le test ci-dessus sans changer celui-ci.
     */
    public function test_a_stunned_defender_deals_nothing_either(): void
    {
        $game = $this->contestedBoard();
        $battlefield = $game->battlefieldAt(0);
        $defender = $battlefield->unitsOf(0)[0];
        $defender->stun();

        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);

        self::assertSame(0, $battlefield->unitsOf(1)[0]->damage(), 'rule 424.1.b');
    }

    /**
     * <a id="galio"></a>
     * **054.1 / 467.2.a — « *I don't deal combat damage* » retire la même contribution que le
     * Stun**, et la 424.1.c vaut pour elle aussi : `Galio, Indefatigable` (unl-171-219) meurt à sa
     * Might pleine.
     *
     * Le montage est celui du Stun **au mot près**, et c'est délibéré : ce sont deux règles
     * distinctes qui produisent le même `continue`, donc elles se prouvent séparément — un `if`
     * écrit dans un seul des deux bras aurait passé l'autre test sans changer celui-ci.
     *
     * La passive est déclarée sur le `cardId` `strong`, en portée `self` : c'est la forme que
     * l'artefact de Galio porte (`determiner: self`, `reference.role: self`), et l'étage de la
     * LECTURE la mesure sur la carte réelle ({@see RiftboundPassiveRestrictionTest}).
     */
    public function test_a_unit_forbidden_to_deal_combat_damage_adds_nothing_and_dies_at_its_full_might(): void
    {
        $game = $this->contestedBoard();
        $battlefield = $game->battlefieldAt(0);
        $attacker = $battlefield->unitsOf(1)[0];

        $combat = $this->combat(restrictions: ['strong' => [new PassiveRestriction(
            PassivePermission::DealCombatDamage,
            unitsOnly: false,
            friendlyOnly: null,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: true,
        )]]);
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);

        self::assertSame(0, $battlefield->unitsOf(0)[0]->damage(), 'rule 467.2.a — rien n’est infligé');
        self::assertSame(1, $attacker->damage(), 'rule 467.2.b : le défenseur frappe normalement');
        self::assertSame(ZoneId::Battlefield, $attacker->zone(), 'rule 424.1.c lue pour la 054.1 : 1 < 3');
    }

    /**
     * **815.1.b / 815.1.c.2 — le porteur de Tank reçoit les dégâts EN PREMIER**, même posé en
     * DERNIER sur le plateau — la preuve que l'ordre vient de `inAssignmentOrder()` et non d'un hasard
     * d'insertion.
     *
     * Le siège 0 aligne trois défenseurs à 1 Might : deux sans mot-clef, **posés en tête**, et un
     * `weak_tank` **posé en dernier**. L'attaquant ne porte que 1 Might — de quoi tuer une seule
     * unité. Sans la task-54, l'unité qui recevrait ce point serait la première de la liste, donc
     * l'un des deux non-Tank ; avec elle, c'est `weak_tank` — la 815.1.c.2 le dit mot pour mot :
     * « *Units without Tank are invalid assignments until all units with Tank have lethal damage
     * assigned to them* ».
     */
    public function test_a_tank_bearing_unit_is_assigned_lethal_damage_before_the_others(): void
    {
        $game = $this->contestedBoard();
        $battlefield = $game->battlefieldAt(0);
        $battlefield->units->add($this->unit(0, 'weak', 1));
        $tank = $this->unit(0, 'weak_tank', 2);
        $battlefield->units->add($tank);

        // L'attaquant du siège 1 est ramené à 1 Might : tout juste de quoi tuer UNE unité.
        $battlefield->units->remove($battlefield->unitsOf(1)[0]->instanceId);
        $battlefield->units->add($this->unit(1, 'weak', 0));

        $combat = $this->combat(['weak_tank' => ['tank' => 1]]);
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);

        self::assertSame(1, $tank->damage(), 'rule 815.1.b: le porteur de Tank est frappé en premier');
        foreach ($battlefield->unitsOf(0) as $defender) {
            if ($defender->instanceId === $tank->instanceId) {
                continue;
            }
            self::assertSame(
                0,
                $defender->damage(),
                'rule 815.1.c.2: invalide tant que le porteur de Tank n’a pas son létal',
            );
        }
    }

    /**
     * **826.3 / 826.4.b / 467.2.c.6 — le porteur de Backline reçoit les dégâts EN DERNIER**, même
     * posé en TÊTE du plateau (task-148, `CombatProcess` `#lordre-dassignation`).
     *
     * Le siège 0 aligne `weak_backline` **en tête** puis deux `weak`. L'attaquant porte 1 Might :
     * sans Backline, le point irait à la première unité de la liste ; avec lui, il va à un `weak`,
     * et la Backline reste intacte — « *Units with Backline are invalid assignments until all units
     * without Backline have lethal damage assigned to them* ».
     */
    public function test_a_backline_unit_is_assigned_lethal_damage_after_the_others(): void
    {
        $game = $this->contestedBoard();
        $battlefield = $game->battlefieldAt(0);
        $defenders = $battlefield->unitsOf(0);
        foreach ($defenders as $defender) {
            $battlefield->units->remove($defender->instanceId);
        }
        $backline = $this->unit(0, 'weak_backline', 2);
        $battlefield->units->add($backline);
        $battlefield->units->add($this->unit(0, 'weak', 3));
        $battlefield->units->add($this->unit(0, 'weak', 4));

        $battlefield->units->remove($battlefield->unitsOf(1)[0]->instanceId);
        $battlefield->units->add($this->unit(1, 'weak', 0));

        $combat = $this->combat(['weak_backline' => ['backline' => 1]]);
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);

        self::assertSame(0, $backline->damage(), 'rule 826.4.b: la Backline est frappée en dernier');
    }

    /**
     * **468 / 471.1 / 472 — l'attaquant nettoie le Battlefield, le prend, et marque UN point.**
     *
     * Le chemin complet, et le premier point que ce moteur produise autrement que par un Burn Out.
     */
    public function test_a_won_combat_conquers_the_battlefield_and_scores_once(): void
    {
        $game = $this->contestedBoard();
        $combat = $this->combat();

        $this->runCombat($game, $combat);

        self::assertSame(1, $game->battlefieldAt(0)->controllerIndex(), 'rule 468.5');
        self::assertSame(1, $game->player(1)->points(), 'rules 468.5.d et 471.1');
        self::assertFalse($game->battlefieldAt(0)->isContested(), 'rule 468.5.a');
        self::assertNull($game->showdown(), 'rule 468.7');
        self::assertSame(TurnState::NeutralOpen, $game->turnState());
    }

    /**
     * **472 — deux Combats sur le même Battlefield le même tour ne scorent qu'une fois.**
     *
     * Le critère d'acceptation de la task-06, et il ne pouvait pas être structurel : le Scoring
     * Step passait une fois par tour, un Combat peut se produire plusieurs fois dans une Main
     * Phase. L'ardoise vit sur `Boardgame` — c'est la forme que `.agent/roadmap.md` avait nommée.
     */
    public function test_a_second_combat_on_the_same_battlefield_scores_nothing(): void
    {
        $game = $this->contestedBoard();
        $combat = $this->combat();

        $this->runCombat($game, $combat);
        self::assertSame(1, $game->player(1)->points());

        // Le défenseur revient, reconteste, et perd de nouveau : le contrôle change, le point non.
        $game->battlefieldAt(0)->units->add($this->unit(0, 'weak', 7));
        $game->battlefieldAt(0)->applyContested(0);
        $game->battlefieldAt(0)->setController(1);
        $this->runCombat($game, $combat);

        self::assertSame(1, $game->player(1)->points(), 'rule 472');
    }

    /**
     * **472 — un Hold puis un Conquer sur le MÊME Battlefield dans le même tour : un seul point.**
     *
     * Le croisement des deux sources de points, et il n'existait pas avant cette task : le Scoring
     * Step passait une fois par tour et était le seul marqueur, donc « une fois par tour » était
     * structurel. Depuis le Conquer, un battlefield tenu au Beginning Phase peut être **repris**
     * dans la Main Phase du même tour — et la règle dit que ça ne rapporte rien de plus.
     */
    public function test_a_hold_then_a_conquer_on_the_same_battlefield_scores_once(): void
    {
        $game = $this->board();
        // Le siège 0 tient le Battlefield 0 avec une garnison (190.4.c) et le score au Beginning.
        $game->battlefieldAt(0)->setController(0);
        $game->battlefieldAt(0)->units->add($this->unit(0, 'weak', 5));
        (new ScoreHolds())->forTurnPlayer($game);

        self::assertSame(1, $game->player(0)->points(), 'rule 471.2');
        self::assertTrue($game->hasScoredThisTurn(0), 'rule 472 — l’ardoise porte le Hold');

        // Le siège 1 le prend, puis le siège 0 le reprend — dans le même tour.
        $game->battlefieldAt(0)->units->remove('p0:weak:5');
        $game->battlefieldAt(0)->units->add($this->unit(1, 'strong', 3));
        $game->battlefieldAt(0)->applyContested(1);
        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Close);

        self::assertSame(1, $game->battlefieldAt(0)->controllerIndex(), 'le contrôle a bien changé');
        self::assertSame(0, $game->player(1)->points(), 'rule 472 — mais plus aucun point ici');
    }

    /**
     * **472 — et l'ardoise se vide au passage de tour**, sans quoi un Battlefield scoré une fois ne
     * le serait plus jamais.
     */
    public function test_the_per_turn_ledger_is_cleared_when_the_turn_changes(): void
    {
        $game = $this->contestedBoard();
        $game->markScoredThisTurn(0);
        self::assertTrue($game->hasScoredThisTurn(0));

        $game->advanceToNextTurn();

        self::assertFalse($game->hasScoredThisTurn(0), 'rule 472 — « per turn »');
    }

    /**
     * **348.2 / 344.2 — un Non-Combat Showdown**, le chemin le plus court vers un point.
     *
     * Une unité seule marche sur un Battlefield inoccupé : elle le conteste (452), un Showdown s'y
     * met en Staged (323.7) mais **pas** un Combat (323.8 exige deux camps), et sa fermeture établit
     * le contrôle — donc un Conquer (348.2.a.1).
     */
    public function test_a_non_combat_showdown_establishes_control_on_its_own(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->units->add($this->unit(1, 'strong', 0));
        $game->battlefieldAt(0)->applyContested(1);

        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);

        self::assertFalse($game->showdown()?->isCombat(), 'rule 344.2');

        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Close);

        self::assertSame(1, $game->battlefieldAt(0)->controllerIndex(), 'rule 348.2.a');
        self::assertSame(1, $game->player(1)->points(), 'rule 348.2.a.1');
        self::assertNull($game->showdown());
    }

    /**
     * **468.1.a.2 (3d) — un assaut repoussé repart, et ne prend rien.**
     *
     * Les deux camps survivent, donc la 3d rappelle l'attaquant à sa Base et la 468.3.d rend « No
     * Result » : le défenseur garde son Battlefield **sans avoir tué qui que ce soit**. C'est ce que
     * la règle décrit, et ce qu'un moteur qui s'arrêterait aux morts raterait entièrement.
     *
     * <a id="zero-might"></a>
     * **Les deux unités sont à 0 Might, et c'est aujourd'hui la SEULE façon d'y arriver.** Avec des
     * unités ordinaires, la 467.2.c.4 (« *unless no further units remain* ») met tout le reliquat
     * sur la dernière cible, donc un camp seul face à un camp seul se tue toujours mutuellement dès
     * qu'un Might est non nul. Ce qui produirait un vrai répit — `shield`, une valeur de prevent,
     * un `Deflect` — passe par des mots-clefs qu'aucun compilateur ne lit encore. La 143.2.c traite
     * explicitement le cas 0, donc ce plateau est légal et pas un montage de convenance ; il est
     * simplement le seul disponible.
     */
    public function test_a_repelled_attacker_is_recalled_and_conquers_nothing(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->setController(0);
        $game->battlefieldAt(0)->units->add($this->unit(0, 'harmless', 0));
        $attacker = $this->unit(1, 'harmless', 1);
        $game->battlefieldAt(0)->units->add($attacker);
        $game->battlefieldAt(0)->applyContested(1);

        $combat = $this->combat();
        $this->runCombat($game, $combat);

        self::assertTrue($game->player(1)->base->contains($attacker->instanceId), 'rule 468.1.a.2');
        self::assertSame(0, $game->battlefieldAt(0)->controllerIndex(), 'rule 468.3.d — No Result');
        self::assertSame(0, $game->player(1)->points());
        self::assertSame(0, $game->battlefieldAt(0)->unitsOf(0)[0]->damage(), 'rule 468.1.a.1');
    }

    /**
     * **468.7.a** — les désignations tombent, **partout**, y compris sur une unité rappelée.
     */
    public function test_designations_are_removed_when_the_combat_ends(): void
    {
        $game = $this->contestedBoard();
        $combat = $this->combat();

        $combat->perform($game, CombatTaskId::Open);
        // 466.2.c.3 — les unités présentes portent leur désignation dès l'ouverture. Ce test
        // appelait le Cleanup à la main jusqu'à la task-23 (tranche 1) parce que rien ne le faisait
        // pour lui ; c'est `open()` qui le rend Outstanding désormais
        // (`CombatProcess` `#designations-maintenant`).
        self::assertContains(Showdown::ATTACKER, $game->battlefieldAt(0)->unitsOf(1)[0]->statusMarkers(), 'rule 323.2.a');

        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);
        $combat->perform($game, CombatTaskId::Resolve);

        foreach ($game->allZones() as $zone) {
            foreach ($zone->cards() as $card) {
                self::assertNotContains(Showdown::ATTACKER, $card->statusMarkers(), 'rule 468.7.a');
                self::assertNotContains(Showdown::DEFENDER, $card->statusMarkers(), 'rule 468.7.a');
            }
        }
    }

    /**
     * **466.2.c.3 — les unités PRÉSENTES sont désignées à l'ouverture**, et pas au Cleanup suivant.
     *
     * ```
     * 466.2.c.3.   Units at the Contested Battlefield controlled by the Attacker or Defender gain
     *              the Attacker or Defender designation now, as appropriate.
     * 466.2.c.3.a. If a Unit … becomes present at this Battlefield AFTER this moment, it will gain
     *              the … designation during the Cleanup phase following the action…
     * ```
     *
     * Le défaut que ce test verrouille est daté (`CombatProcess` `#designations-maintenant`, task-23
     * tranche 1) : le moteur lisait la `.a` comme si elle couvrait tout le monde, et rien ne faisait
     * courir de Cleanup entre l'ouverture et le Damage Step.
     */
    public function test_units_present_are_designated_as_the_combat_opens(): void
    {
        $game = $this->contestedBoard();

        $this->combat()->perform($game, CombatTaskId::Open);

        $battlefield = $game->battlefieldAt(0);
        self::assertContains(Showdown::ATTACKER, $battlefield->unitsOf(1)[0]->statusMarkers(), 'rule 466.2.c.3');
        self::assertContains(Showdown::DEFENDER, $battlefield->unitsOf(0)[0]->statusMarkers(), 'rule 466.2.c.3');
    }

    /**
     * **807 / 467.2 — « *using their current Might* », donc `[Assault X]` compte DES DEUX CÔTÉS.**
     *
     * C'est la moitié que le défaut ci-dessus rendait fausse en silence : sans désignation au Damage
     * Step, un attaquant à `[Assault 2]` frappait à sa Might imprimée, et n'était renforcé qu'au
     * moment où la létalité se constate.
     *
     * Le plateau est monté pour que le mot-clef **retourne l'issue**, et il faut le lire aux deux
     * bouts — `totalMight()` (ce qu'il inflige) et `assign()` (ce qu'il faut pour le tuer) :
     *
     * | | sans `[Assault 2]` | avec |
     * |---|---|---|
     * | l'attaquant inflige | 3 | **5** |
     * | le défenseur à 3 Might | 2 reçus, survit | **4 reçus, meurt** |
     * | l'attaquant reçoit 4, sa Might vaut | 3 → **il meurt** | 5 → **il survit** |
     */
    public function test_an_attacker_with_assault_strikes_and_survives_with_its_current_might(): void
    {
        $game = $this->contestedBoard();
        // Un second défenseur à 3 Might : c'est lui qui rend l'écart lisible, et sa présence porte
        // la somme du camp défenseur à 4 — de quoi tuer un attaquant à 3 et pas un à 5.
        $game->battlefieldAt(0)->units->add($this->unit(0, 'strong', 1));

        // 807.1.b — « *While I am an attacker, I have +X [M]* ». Le siège 1 attaque (452).
        $combat = $this->combat(['strong' => ['assault' => 2]]);

        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Damage);

        $battlefield = $game->battlefieldAt(0);
        // 467.2.c.3 / 467.2.c.4 — 5 à répartir : 1 sur le `weak` (son minimum létal), 4 sur le reste.
        self::assertSame([1, 4], array_map(
            static fn ($unit): int => $unit->damage(),
            $battlefield->unitsOf(0),
        ), 'rule 467.2.a — 3 imprimés + 2 d’Assault');
        self::assertSame(4, $battlefield->unitsOf(1)[0]->damage(), 'rule 467.2.b — 1 + 3 en retour');

        $combat->perform($game, CombatTaskId::Resolve);

        // 142.4.b — les deux défenseurs sont à leur létal, l'attaquant à 4 sur une Might de 5 ne
        // l'est pas. Sans le mot-clef, c'est l'inverse exact des trois lignes.
        self::assertSame([], $battlefield->unitsOf(0), 'les deux défenseurs meurent');
        self::assertCount(1, $battlefield->unitsOf(1), 'l’attaquant survit');
    }

    /**
     * **471.1 / 468.3 — les DEUX cris de la tranche 2, et l'ordre dans lequel ils partent.**
     *
     * `combat_won` (468.3) avant `conquered` (468.5.d → 471.1), parce que c'est l'ordre du
     * règlement : la 383.3.d.1 ordonne les capacités qui **répondent**, jamais les faits qui les
     * provoquent, donc la file est l'ordre des faits eux-mêmes.
     *
     * **La file d'un Combat entier en porte SEPT depuis la task-60**, et l'ordre est celui du
     * règlement de bout en bout : l'ouverture (466.1), les deux désignations que le Cleanup pose
     * derrière elle (466.2.c.3), les morts du Combat Cleanup (468.1 → 808.1.d.2), le résultat (468.3),
     * le Conquer (468.5.d) et la fin (468.7). Ce qui vient **après** est le Cleanup *suivant*, qui
     * vit dans un autre pas et donc dans une autre file.
     *
     * **`combat_ended` n'apparaît qu'UNE fois ici, et c'est la mesure du cri par camp** : la 468.7
     * est criée par siège encore présent (`CombatProcess::announceCombatEnd()` `#un-cri-par-camp`),
     * et sur ce plateau les deux défenseurs sont morts — il ne reste que l'attaquant. Un Combat
     * dont les deux camps survivent en porte deux, ce qui est ce que « *a combat that I was in* »
     * demande des deux côtés.
     */
    public function test_a_won_combat_shouts_the_result_then_the_conquer(): void
    {
        $game = $this->contestedBoard();

        $this->runCombat($game, $this->combat());

        $order = array_map(
            static fn (EmittedEvent $e): string => $e->event->value,
            $game->drainEvents(),
        );

        self::assertSame(
            [
                'combat_opened',
                'gains_defender_designation',
                'gains_attacker_designation',
                // 467.2.d / 418 (task-157) — un dégât infligé à chaque unité blessée, après le marquage.
                'deal_damage',
                'deal_damage',
                'permanent_killed',
                // 319.6 (task-155) — la sortie du Board, après le déplacement de la morte.
                'left_board',
                'combat_won',
                'conquered',
                'combat_ended',
            ],
            $order,
            'règles 466.1, 466.2.c.3, 468.1, 468.3, 468.5.d puis 468.7 — l’ordre des FAITS',
        );
    }

    /**
     * **468.3.c — le fait est celui du joueur, et les unités qui restent en HÉRITENT.**
     *
     * C'est le ⚖️ n°1 de la task-40 (option A) vérifié sur les deux bouts d'un même événement : la
     * **source** est le carton du Battlefield — ce qu'un « *When you conquer **here*** » compare
     * (359.3.f.1) — et les **participants** sont les unités du vainqueur qui y restent, ce qu'un
     * « *When **I** conquer* » compare (383.4.a). Un seul événement, deux lecteurs.
     */
    public function test_the_conquer_names_the_battlefield_and_the_units_that_inherit_it(): void
    {
        $game = $this->contestedBoard();
        $survivor = $game->battlefieldAt(0)->unitsOf(1)[0];

        $this->runCombat($game, $this->combat());

        $conquered = $this->onlyEvent($game, GameEvent::Conquered);

        self::assertSame(1, $conquered->seatIndex, 'le vainqueur');
        self::assertSame('bf:0', $conquered->sourceInstanceId, 'la localité, 471.1');
        self::assertSame([$survivor->instanceId], $conquered->participantInstanceIds, 'règle 468.3.c');
        self::assertTrue($conquered->concerns('bf:0'), '« here »');
        self::assertTrue($conquered->concerns($survivor->instanceId), '« me »');
        self::assertFalse($conquered->concerns('p0:weak:0'), 'le camp qui a perdu n’en hérite pas');
    }

    /**
     * **472 — reprendre un Battlefield déjà scoré ce tour n'est PAS un Conquer, donc rien ne crie.**
     *
     * C'est la première des deux bornes de `conquer()` `#deux-refus-et-un-seul-fait`, et celle qui
     * porte sur le **fait** : la 471.1 définit un Conquer comme « *gains Control of a Battlefield
     * they did not yet Score this turn* », donc la condition est dans la définition et pas dans le
     * point. Un cri ici ferait piocher « *When I conquer* » deux fois pour un seul Conquer.
     */
    public function test_a_battlefield_already_scored_this_turn_conquers_nothing_and_shouts_nothing(): void
    {
        $game = $this->contestedBoard();
        $combat = $this->combat();

        $this->runCombat($game, $combat);
        $game->drainEvents();

        $game->battlefieldAt(0)->units->add($this->unit(0, 'weak', 7));
        $game->battlefieldAt(0)->applyContested(0);
        $game->battlefieldAt(0)->setController(1);
        $this->runCombat($game, $combat);

        self::assertSame(1, $game->player(1)->points(), 'règle 472');
        self::assertSame([], $this->eventsOf($game, GameEvent::Conquered), 'règle 471.1 — aucun Conquer');
    }

    /**
     * **473.1.b — un Conquer dont le POINT est refusé crie quand même.**
     *
     * L'autre borne de `#deux-refus-et-un-seul-fait`, et la seule des deux qui porte sur le point :
     * la 473.1.b parle de « *tries to **Gain a Point** through a Conquer* », donc le Conquer a bien
     * eu lieu — le contrôle est établi (471.1, « *gains Control* »), seule sa récompense est bornée.
     * L'écrire autrement ferait dépendre un déclenchement du **score** de son contrôleur.
     */
    public function test_a_conquer_refused_the_final_point_still_shouts(): void
    {
        $game = $this->contestedBoard();
        // 473.1.b — le siège 1 est à un point du Victory Score, et n'a pas scoré TOUS les
        // battlefields ce tour (le 1 ne l'est pas), donc le point tombe.
        $game->player(1)->addPoints($game->victoryScore - 1);

        $this->runCombat($game, $this->combat());

        self::assertSame($game->victoryScore - 1, $game->player(1)->points(), 'règle 473.1.b');
        self::assertSame(1, $game->battlefieldAt(0)->controllerIndex(), 'le contrôle EST établi');
        self::assertSame('bf:0', $this->onlyEvent($game, GameEvent::Conquered)->sourceInstanceId);
    }

    /**
     * **468.3.d — « No Result » ne crie rien, et sa PREMIÈRE cause est le Recall de l'étape 3d.**
     *
     * C'est celle qu'on oublie en lisant vite : un assaut repoussé laisse **un seul camp** au
     * Battlefield, donc les deux causes symétriques (les deux camps, ou aucun) le déclareraient
     * vainqueur. La 468.3.d la nomme avant elles, et `announceCombatResult()` la teste en premier.
     */
    public function test_a_recall_during_the_combat_cleanup_is_no_result_and_shouts_nothing(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->setController(0);
        $game->battlefieldAt(0)->units->add($this->unit(0, 'harmless', 0));
        $game->battlefieldAt(0)->units->add($this->unit(1, 'harmless', 1));
        $game->battlefieldAt(0)->applyContested(1);

        $this->runCombat($game, $this->combat());

        self::assertSame([], $this->eventsOf($game, GameEvent::CombatWon), 'règle 468.3.d');
        self::assertSame([], $this->eventsOf($game, GameEvent::Conquered), 'rien n’a été conquis');
    }

    /**
     * **468.3.a — gagner demande une DÉSIGNATION, et pas seulement d'être le dernier debout.**
     *
     * La 468.5.e dit en toutes lettres que celui qui établit le contrôle « *does not have to be the
     * player that applied Contested* », donc les deux questions sont distinctes — et c'est pour ça
     * que la désignation est lue sur le `Showdown` (`#la-designation-se-lit-sur-le-showdown`) et
     * non sur des unités que le camp perdant n'a plus.
     *
     * Le montage est un Showdown **non Combat** : personne n'y reçoit de désignation (466.2.c ne
     * s'applique qu'à un Combat), donc le contrôle s'établit — et rien ne dit qu'un Combat a été
     * gagné, parce qu'aucun ne s'est produit.
     */
    public function test_a_non_combat_showdown_establishes_control_without_winning_a_combat(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->units->add($this->unit(1, 'strong', 0));
        $game->battlefieldAt(0)->applyContested(1);

        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Close);

        self::assertSame(1, $game->battlefieldAt(0)->controllerIndex(), 'règle 348.2.a');
        self::assertSame([], $this->eventsOf($game, GameEvent::CombatWon), 'aucun Combat n’a eu lieu');
        self::assertSame('bf:0', $this->onlyEvent($game, GameEvent::Conquered)->sourceInstanceId, '348.2.a.1');
    }

    /**
     * L'unique événement de ce genre dans la file — et l'unicité est asserté, pas supposée.
     *
     * Un fait de joueur qui partirait deux fois est exactement ce que le ⚖️ n°1 écarte en option B
     * (`EmittedEvent` `#participants`), donc le compter fait partie de ce que ces tests gardent.
     */
    /**
     * **467.2.c.4 / 466.2.c / 170.11.c / 708 — les QUATRE faits qu'un Conquer porte** (task-98).
     *
     * Le montage est celui de tous les combats de ce fichier : le siège 1 attaque avec `strong`
     * (3 Might), le siège 0 défend avec `weak` (1 Might). L'attaquant assigne donc **3** à une
     * unité dont le létal est **1** — la 467.2.c.4 laisse le reliquat aller sur la dernière cible,
     * et cet excédent de **2** est exactement ce que « *if you assigned 3 or more excess damage* »
     * interroge.
     *
     * Les trois autres clefs sont lues au même instant, et c'est le dernier où elles sont vraies :
     * la 468.7.a retire les désignations une ligne plus loin.
     */
    public function test_a_conquer_carries_the_excess_and_the_three_circumstances(): void
    {
        $game = $this->contestedBoard();

        $this->runCombat($game, $this->combat());

        $facts = $this->onlyEvent($game, GameEvent::Conquered)->facts;

        self::assertSame(2, $facts->count(EventFact::ExcessDamage), '467.2.c.4 : 3 assignés pour 1 létal');
        self::assertTrue($facts->flag(EventFact::AfterAttack), '466.2.c : c’est l’attaquant qui a pris le lieu');
        self::assertFalse(
            $facts->flag(EventFact::OpenBattlefield),
            '170.11.c : un Combat prouve que le lieu était OCCUPÉ',
        );
        self::assertSame(0, $facts->count(EventFact::MightyParticipants), '708 : `strong` vaut 3, pas 5');
    }

    /**
     * **170.11.c — « *unoccupied and uncontrolled* »**, et les deux moitiés se lisent séparément.
     *
     * `Yone, Blademaster` dit « *When I conquer an open battlefield* » : ce Conquer-ci est celui
     * d'une unité qui entre sur un lieu que personne n'occupe ni ne contrôle, donc un Showdown
     * **non-Combat** (464 : un Combat oppose les unités de deux joueurs). C'est cette absence de
     * Combat qui porte l'« inoccupé », et le contrôleur d'avant qui porte l'« non contrôlé ».
     *
     * **`after_attack` est ABSENTE et non `false`** : sans Combat il n'y a ni attaquant ni
     * défenseur, donc « après une attaque » n'a pas de réponse — en fabriquer une serait le fait
     * inventé que le ⚖️ n°1 refuse.
     */
    public function test_a_conquer_on_an_empty_battlefield_is_open_and_has_no_attack(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->units->add($this->unit(1, 'strong', 0));
        $game->battlefieldAt(0)->applyContested(1);

        $combat = $this->combat();
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Close);

        $facts = $this->onlyEvent($game, GameEvent::Conquered)->facts;

        self::assertTrue($facts->flag(EventFact::OpenBattlefield), '170.11.c');
        self::assertFalse($facts->has(EventFact::AfterAttack), 'aucune désignation : la question ne se pose pas');
        self::assertFalse(
            $facts->has(EventFact::ExcessDamage),
            '467.1 : aucun Damage Step, donc personne n’a assigné — et « rien assigné » n’est pas « zéro excédent »',
        );
    }

    /**
     * **708 — « *with one or more [Mighty] units* »** (`Sunken Temple`), compté sur la Might que le
     * résolveur rend à l'instant du fait et non sur la valeur imprimée.
     */
    public function test_a_conquer_counts_its_mighty_participants(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->units->add($this->unit(1, 'colossal', 0));
        $game->battlefieldAt(0)->applyContested(1);

        $combat = new CombatProcess(
            new Cleanup(new LayersResolver(new DeclaredCharacteristics(['colossal' => 5])), new Kill(new ZoneTransfer())),
            new LayersResolver(new DeclaredCharacteristics(['colossal' => 5])),
            new PermissionRestrictions(new DeclaredCharacteristics(['colossal' => 5])),
        );
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, 1);
        $combat->passFocus($game, 0);
        $combat->perform($game, CombatTaskId::Close);

        self::assertSame(
            1,
            $this->onlyEvent($game, GameEvent::Conquered)->facts->count(EventFact::MightyParticipants),
            '708 : une unité « is Mighty » à 5 Might ou plus',
        );
    }

    private function onlyEvent(Boardgame $game, GameEvent $event): EmittedEvent
    {
        $found = $this->eventsOf($game, $event);

        self::assertCount(1, $found, sprintf('un seul « %s » par fait', $event->value));

        return $found[0];
    }

    /**
     * @return list<EmittedEvent>
     */
    private function eventsOf(Boardgame $game, GameEvent $event): array
    {
        $this->drained ??= $game->drainEvents();

        return array_values(array_filter(
            $this->drained,
            static fn (EmittedEvent $e): bool => $e->event === $event,
        ));
    }

    /** Un Combat complet, de l'ouverture à la fin, tel que le moteur l'enchaînera. */
    private function runCombat(Boardgame $game, CombatProcess $combat): void
    {
        $combat->perform($game, CombatTaskId::Open);
        $combat->passFocus($game, $game->focusIndex() ?? 0);
        $combat->passFocus($game, $game->focusIndex() ?? 0);

        while (($task = $combat->outstanding($game)) !== null) {
            $combat->perform($game, $task);
        }
    }

    /** Le siège 1 a contesté le Battlefield 0 du siège 0 : un Combat y est Staged (463). */
    private function contestedBoard(): Boardgame
    {
        $game = $this->board();
        $game->battlefieldAt(0)->units->add($this->unit(0, 'weak', 0));
        $game->battlefieldAt(0)->units->add($this->unit(1, 'strong', 0));
        $game->battlefieldAt(0)->applyContested(1);

        return $game;
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-combat', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        return $game;
    }

    private function unit(int $seat, string $cardId, int $copy): CardInstance
    {
        return new CardInstance(
            sprintf('p%d:%s:%d', $seat, $cardId, $copy),
            $cardId,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
    }

    /**
     * Le Combat et son Cleanup partagent **le même** résolveur de couches, et ce n'est pas un
     * raccourci : en partie réelle il n'y en a qu'un (`config/services.yaml`, alias `UnitMight`).
     * Deux résolveurs aux tables différentes feraient qu'un attaquant frappe avec son `[Assault X]`
     * et meure sans — ce qui est exactement le montage faux qu'un test peut produire sans qu'aucune
     * assertion ne le dise.
     *
     * @param array<string, array<string, int>>        $keywords     807 / 814, par `cardId`
     * @param array<string, list<PassiveRestriction>>   $restrictions 054.1, par `cardId` (`#galio`)
     */
    private function combat(array $keywords = [], array $restrictions = []): CombatProcess
    {
        $printed = new DeclaredCharacteristics(self::MIGHT, $keywords, restrictionsByCardId: $restrictions);
        $resolver = new LayersResolver($printed);

        return new CombatProcess(
            new Cleanup($resolver, new Kill(new ZoneTransfer())),
            $resolver,
            new PermissionRestrictions($printed),
        );
    }
}
