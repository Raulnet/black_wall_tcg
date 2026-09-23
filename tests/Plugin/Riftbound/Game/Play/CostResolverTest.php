<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsAtABattlefield;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\BaseCostWaiver;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\LimitedPlayCost;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Tests\Plugin\Riftbound\Game\Effect\DeclaredAffectedObjects;
use PHPUnit\Framework\TestCase;

/**
 * **356 — l'étape 3 du Process of Play, étape par étape.**
 *
 * Un test par ligne du règlement, parce que chacune peut être juste seule et fausse dans l'ordre :
 * la 356.3 avant la 356.4, la 356.4.e qui borne UNE remise, la 356.6 qui borne le résultat, et la
 * 356.4.a qui nomme **deux** sources. Ils se jouent sans corpus et sans base — `DeclaredCharacteristics`
 * déclare ce que chaque carte imprime, exactement comme les tests du résolveur de couches.
 */
final class CostResolverTest extends TestCase
{
    private const SPELL = 'a-spell';
    private const TAXER = 'a-taxer';
    private const DISCOUNTER = 'a-discounter';

    /**
     * **356.3 PUIS 356.4, et l'ordre change le nombre.**
     *
     * Un sort à 3 Energy, taxé de 1 par l'adversaire et remisé de 1 par un ami : le total est 3.
     * C'est vrai dans les deux sens ici — le test qui compte est le suivant, où le plancher rend
     * l'ordre observable — mais il vérifie que les deux étapes s'appliquent bien toutes les deux,
     * ce qu'un résolveur qui s'arrêterait à la première ne ferait pas.
     */
    public function test_a_surcharge_and_a_discount_both_apply(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::TAXER, 1);
        $this->place($game, self::DISCOUNTER, 0);

        $total = $this->resolver([
            self::TAXER => [$this->matching(CostDirection::Increase, 1, TargetController::Enemy)],
            self::DISCOUNTER => [$this->matching(CostDirection::Decrease, 1, TargetController::Friendly)],
        ])->totalFor($game, 0, new CardCost(3, 0), $played);

        self::assertSame(3, $total->energy, '356.3 puis 356.4 — les deux passent');
    }

    /**
     * **356.4.e — « *that minimum applies only to that discount* », et l'exemple du règlement.**
     *
     * `Eager Apprentice` remise de 1 « *to a minimum of [1]* » : sur un sort à 1 Energy elle ne
     * retranche rien, parce que le plancher est déjà atteint. C'est la moitié qu'un `max(0, …)`
     * générique rendrait fausse — il l'aurait remisé à 0.
     */
    public function test_a_minimum_bounds_its_own_discount(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::DISCOUNTER, 0);

        $modifier = $this->matching(CostDirection::Decrease, 1, TargetController::Friendly, minimum: 1);
        $resolver = $this->resolver([self::DISCOUNTER => [$modifier]]);

        self::assertSame(
            2,
            $resolver->totalFor($game, 0, new CardCost(3, 0), $played)->energy,
            '3 − 1 = 2 : le plancher ne mord pas encore',
        );
        self::assertSame(
            1,
            $resolver->totalFor($game, 0, new CardCost(1, 0), $played)->energy,
            '356.4.e — à 1, cette remise-là ne retranche plus rien',
        );
    }

    /**
     * **356.4.c/d — une remise à plancher s'applique AVANT une remise qui n'en a pas.**
     *
     * C'est l'exemple de la 356.4.e lui-même : appliquer le plancher d'abord laisse la seconde
     * remise descendre sous lui (8 → 7 → 0), l'appliquer en dernier bloque à 1. Les deux ordres
     * sont légaux (356.4.c.1) et ne rendent pas le même prix ; celui-ci est le moins cher pour le
     * joueur, c'est-à-dire celui que l'exemple du règlement retient
     * ({@see CostResolver} `#lordre-est-celui-de-la-356`).
     */
    public function test_a_floored_discount_is_applied_before_a_plain_one(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::DISCOUNTER, 0);
        $this->place($game, self::TAXER, 0);

        $total = $this->resolver([
            // « les sorts coûtent 1 de moins, minimum 1 » — l'Eager Apprentice de la règle.
            self::DISCOUNTER => [$this->matching(CostDirection::Decrease, 1, TargetController::Friendly, minimum: 1)],
            // « ce sort coûte 7 de moins » — la remise sans plancher qui la suit.
            self::TAXER => [$this->matching(CostDirection::Decrease, 7, TargetController::Friendly)],
        ])->totalFor($game, 0, new CardCost(8, 0), $played);

        self::assertSame(0, $total->energy, '8 → 7 → 0 : le plancher ne borne QUE sa remise');
    }

    /**
     * **356.6 — « *Energy and Power costs can't be reduced below 0* ».**
     *
     * Une remise plus grosse que le coût ne rend pas de ressources : elle s'arrête à zéro, et le
     * constructeur de `CardCost` refuserait un négatif de toute façon (le second garde).
     */
    public function test_a_discount_never_goes_below_zero(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::DISCOUNTER, 0);

        $total = $this->resolver([
            self::DISCOUNTER => [$this->matching(CostDirection::Decrease, 9, TargetController::Friendly)],
        ])->totalFor($game, 0, new CardCost(2, 0), $played);

        self::assertSame(0, $total->energy);
    }

    /**
     * **356.4.a, première moitié — « *the card being played* », depuis la MAIN.**
     *
     * Aucun balayage de Board ne voit une carte en main, donc c'est la lecture séparée de
     * `CostResolver` `#deux-sources` qui répond. Sans elle, dix-neuf `own_play_cost` du corpus
     * seraient lus et jamais appliqués.
     */
    public function test_a_card_discounts_itself_from_hand(): void
    {
        $game = $this->board();
        $played = new CardInstance('i-hand', self::SPELL, 0, 0, ZoneId::Hand);
        $game->player(0)->hand->add($played);

        $own = new CostModifier(CostDirection::Decrease, 2, 0);

        $total = $this->resolver([self::SPELL => [$own]])
            ->totalFor($game, 0, new CardCost(5, 0), $played);

        self::assertSame(3, $total->energy);
    }

    /**
     * **356.3 / 740.1.a — une SURTAXE est écrite par l'adversaire, donc le balayage lit les DEUX
     * Boards.**
     *
     * `Helm of Suppression` taxe « *enemy spells* » : son `controller: enemy` se lit relativement à
     * SA source, pas au siège qui paie. Un balayage borné au Board du joueur — celui de
     * `LayersResolver::friendlyGrants()` — ne l'aurait jamais vue.
     */
    public function test_an_enemy_board_object_taxes_the_card(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::TAXER, 1);

        $total = $this->resolver([
            self::TAXER => [$this->matching(CostDirection::Increase, 2, TargetController::Enemy)],
        ])->totalFor($game, 0, new CardCost(1, 0), $played);

        self::assertSame(3, $total->energy, 'la surtaxe vient du Board d’en face');
    }

    /** Et elle ne touche PAS les cartes de son propre contrôleur — c'est ce que `enemy` veut dire. */
    public function test_an_enemy_surcharge_spares_its_own_controller(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 1);
        $this->place($game, self::TAXER, 1);

        $total = $this->resolver([
            self::TAXER => [$this->matching(CostDirection::Increase, 2, TargetController::Enemy)],
        ])->totalFor($game, 1, new CardCost(1, 0), $played);

        self::assertSame(1, $total->energy);
    }

    /**
     * **131.4 — la condition de la passive est relue à CHAQUE calcul, sur sa source.**
     *
     * Le même plateau rend deux prix selon que la source est à sa Base ou à un Battlefield, et rien
     * n'est stocké entre les deux : c'est le régime de `CostModifier` `#derive-jamais-stocke`.
     */
    public function test_a_condition_is_re_read_on_the_source(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $source = $this->place($game, self::DISCOUNTER, 0);

        $resolver = $this->resolver([
            self::DISCOUNTER => [$this->matching(
                CostDirection::Decrease,
                1,
                TargetController::Friendly,
                condition: new SourceIsAtABattlefield(),
            )],
        ]);

        self::assertSame(
            3,
            $resolver->totalFor($game, 0, new CardCost(3, 0), $played)->energy,
            'à la Base, la passive ne s’applique pas',
        );

        $game->player(0)->base->remove($source->instanceId);
        $game->battlefieldAt(0)->units->add($source);

        self::assertSame(
            2,
            $resolver->totalFor($game, 0, new CardCost(3, 0), $played)->energy,
            '141.1.a.1 — à un Battlefield, elle s’applique',
        );
    }

    /**
     * **356.4 / 355.10.d — un montant DÉRIVÉ se compte à la résolution, par le même évaluateur que
     * les candidates d'un ciblage.**
     *
     * « *Je coûte 1 de moins pour chaque gear ami* » : ce que `AffectedObjects` énumère est le
     * multiplicateur, et un ensemble vide rend le modificateur inerte plutôt que gratuit.
     */
    public function test_a_derived_amount_is_multiplied_by_what_is_counted(): void
    {
        $game = $this->board();
        $played = new CardInstance('i-hand', self::SPELL, 0, 0, ZoneId::Hand);
        $game->player(0)->hand->add($played);

        $counted = [$this->place($game, 'a-gear', 0), $this->place($game, 'a-gear', 0)];
        $own = new CostModifier(
            CostDirection::Decrease,
            1,
            0,
            countedBy: new TargetRequirement(['gear'], TargetController::Friendly),
        );

        $resolver = new CostResolver(
            new DeclaredCharacteristics(costModifiersByCardId: [self::SPELL => [$own]]),
            new DeclaredAffectedObjects($counted),
            new NoDelayedAbilities(),
            new LayersResolver(new DeclaredCharacteristics()),
        );

        self::assertSame(3, $resolver->totalFor($game, 0, new CardCost(5, 0), $played)->energy);

        $empty = new CostResolver(
            new DeclaredCharacteristics(costModifiersByCardId: [self::SPELL => [$own]]),
            new DeclaredAffectedObjects(),
            new NoDelayedAbilities(),
            new LayersResolver(new DeclaredCharacteristics()),
        );

        self::assertSame(
            5,
            $empty->totalFor($game, 0, new CardCost(5, 0), $played)->energy,
            'aucun gear compté : rien à retrancher',
        );
    }

    /**
     * **358.2 — une remise dont la SOURCE meurt entre l'offre et le paiement fait remonter le
     * prix.**
     *
     * C'est la propriété que « rien n'est stocké » achète, et elle se mesure de la seule façon qui
     * vaille : le même appel, sur le même plateau moins un objet, rend un autre nombre. Un
     * `ActiveEffect` posé à l'offre aurait laissé payer un tarif que plus rien ne justifie.
     */
    public function test_a_discount_whose_source_dies_stops_applying(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $source = $this->place($game, self::DISCOUNTER, 0);

        $resolver = $this->resolver([
            self::DISCOUNTER => [$this->matching(CostDirection::Decrease, 2, TargetController::Friendly)],
        ]);

        self::assertSame(1, $resolver->totalFor($game, 0, new CardCost(3, 0), $played)->energy);

        $game->player(0)->base->remove($source->instanceId);

        self::assertSame(
            3,
            $resolver->totalFor($game, 0, new CardCost(3, 0), $played)->energy,
            'la source n’est plus là : le prix est celui de la carte',
        );
    }

    /**
     * **356.4 — une remise qui nomme un domaine ne remise que ce domaine-là.**
     *
     * Retrancher un Power Calm d'un coût en Power Fury rendrait gratuit ce qu'aucune carte n'a
     * remisé ({@see CostResolver} `powerPartOf()`).
     */
    public function test_a_domain_named_discount_spares_another_domain(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::DISCOUNTER, 0);

        $resolver = $this->resolver([
            self::DISCOUNTER => [new CostModifier(
                CostDirection::Decrease,
                0,
                1,
                'calm',
                appliesTo: new TargetRequirement(['spell'], TargetController::Friendly),
            )],
        ]);

        self::assertSame(
            1,
            $resolver->totalFor($game, 0, new CardCost(0, 1, ['fury']), $played)->power,
            'le domaine ne correspond pas : rien à retrancher',
        );
        self::assertSame(
            0,
            $resolver->totalFor($game, 0, new CardCost(0, 1, ['calm']), $played)->power,
        );
    }

    /** Une carte que le résolveur ne sait pas décrire n'est ni remisée ni taxée. */
    public function test_an_unknown_card_is_left_at_its_printed_cost(): void
    {
        $game = $this->board();

        $total = $this->resolver([])->totalFor($game, 0, new CardCost(4, 1, ['calm']), null);

        self::assertSame(4, $total->energy);
        self::assertSame(1, $total->power);
    }

    /**
     * **356.1.b.2 — « *ignoring its Energy cost* » met l'Energy à zéro et laisse le Power dû.**
     *
     * `The Harrowing` (ogn-198-298) l'écrit et son texte de rappel le redit : « *(You must still
     * pay its Power cost.)* ».
     */
    public function test_ignoring_the_energy_cost_leaves_the_power_due(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);

        $total = $this->resolver([])->totalFor(
            $game,
            0,
            new CardCost(5, 2, ['fury']),
            $played,
            limited: new LimitedPlayCost(BaseCostWaiver::Energy),
        );

        self::assertSame(0, $total->energy, '356.1.b.2 — l\'Energy tombe à zéro');
        self::assertSame(2, $total->power, '356.1.b.2 — « *the remaining cost still applies* »');
    }

    /** 356.1.b.1 — « *ignoring its cost* » : les deux composantes de base tombent. */
    public function test_ignoring_the_whole_cost_leaves_nothing_due(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);

        $total = $this->resolver([])->totalFor(
            $game,
            0,
            new CardCost(5, 2, ['fury']),
            $played,
            limited: new LimitedPlayCost(BaseCostWaiver::All),
        );

        self::assertTrue($total->isFree());
        self::assertSame(['fury'], $total->domains, 'le domaine survit — c\'est le nombre qui tombe');
    }

    /**
     * **356.1 EN TÊTE, et l'ordre se voit** : un coût ignoré puis taxé (356.3) laisse le surcoût dû.
     *
     * C'est ce qui distingue la 356.1 d'une remise de la valeur imprimée — celle-ci, bornée par la
     * 356.6, rendrait zéro.
     */
    public function test_a_surcharge_survives_an_ignored_base_cost(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::TAXER, 1);

        $total = $this->resolver([
            self::TAXER => [$this->matching(CostDirection::Increase, 2, TargetController::Enemy)],
        ])->totalFor(
            $game,
            0,
            new CardCost(4, 0),
            $played,
            limited: new LimitedPlayCost(BaseCostWaiver::All),
        );

        self::assertSame(2, $total->energy, '356.3 s\'applique sur un coût de base mis à zéro');
    }

    /**
     * **356.4.a — « *reducing its cost by [3]* » est une remise, donc bornée par la 356.6.**
     *
     * `Here to Help` (sfd-111-221) sur une unité à 2 Energy : le total est zéro et non moins un.
     */
    public function test_a_written_reduction_is_a_discount_bounded_at_zero(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);

        $total = $this->resolver([])->totalFor(
            $game,
            0,
            new CardCost(2, 1, ['calm']),
            $played,
            limited: new LimitedPlayCost(reduction: 3),
        );

        self::assertSame(0, $total->energy);
        self::assertSame(1, $total->power, '356.4.c — une remise porte sur la composante qu\'elle nomme');
    }

    /** 356.4 — la remise s'applique APRÈS le surcoût, comme n'importe quelle autre. */
    public function test_a_written_reduction_applies_after_a_surcharge(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);
        $this->place($game, self::TAXER, 1);

        $total = $this->resolver([
            self::TAXER => [$this->matching(CostDirection::Increase, 2, TargetController::Enemy)],
        ])->totalFor($game, 0, new CardCost(2, 0), $played, limited: new LimitedPlayCost(reduction: 3));

        self::assertSame(1, $total->energy, '2 + 2 - 3');
    }

    /** Aucun terme : le prix ne bouge pas d'une unité. */
    public function test_a_neutral_limited_cost_changes_nothing(): void
    {
        $game = $this->board();
        $played = $this->place($game, self::SPELL, 0);

        $total = $this->resolver([])->totalFor($game, 0, new CardCost(3, 1, ['calm']), $played, limited: new LimitedPlayCost());

        self::assertSame(3, $total->energy);
        self::assertSame(1, $total->power);
    }

    /** 356.4 — une remise porte un montant et jamais un signe. */
    public function test_a_negative_reduction_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LimitedPlayCost(reduction: -1);
    }

    /** 356.4.e — un plancher sur une SURTAXE n'a pas de sens, et la construction le refuse. */
    public function test_a_minimum_on_an_increase_is_refused(): void
    {
        $this->expectException(\LogicException::class);

        new CostModifier(CostDirection::Increase, 1, 0, minimumEnergy: 1);
    }

    // -- montage -------------------------------------------------------------------------------

    /**
     * @param array<string, list<CostModifier>> $modifiers
     */
    private function resolver(array $modifiers): CostResolver
    {
        return new CostResolver(
            new DeclaredCharacteristics(
                costModifiersByCardId: $modifiers,
                typesByCardId: [
                    self::SPELL => ['spell'],
                    self::TAXER => ['unit'],
                    self::DISCOUNTER => ['unit'],
                    'a-gear' => ['gear'],
                ],
            ),
            new DeclaredAffectedObjects(),
            new NoDelayedAbilities(),
            new LayersResolver(new DeclaredCharacteristics()),
        );
    }

    private function matching(
        CostDirection $direction,
        int $energy,
        TargetController $controller,
        ?int $minimum = null,
        ?\App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate $condition = null,
    ): CostModifier {
        return new CostModifier(
            $direction,
            $energy,
            0,
            minimumEnergy: $minimum,
            appliesTo: new TargetRequirement(['spell'], $controller),
            condition: $condition,
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-cost', 'Alice', 'Bo', rngSeed: 59, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $game;
    }

    private static int $placed = 0;

    private function place(Boardgame $game, string $cardId, int $seatIndex): CardInstance
    {
        $card = new CardInstance(
            sprintf('i-%s-%d-%d', $cardId, $seatIndex, ++self::$placed),
            $cardId,
            $seatIndex,
            $seatIndex,
            ZoneId::Base,
        );

        $game->player($seatIndex)->base->add($card);

        return $card;
    }
}
