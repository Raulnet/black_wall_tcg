<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationDiscount;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **356.4.a / 404 — la remise qu'une capacité activée imprime sur son PROPRE coût**, éprouvée sur
 * les cartes RÉELLES du corpus et sur des plateaux montés à la main.
 *
 * ```
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * 356.6.   Energy and Power costs can't be reduced below 0.
 * 400.     Playing or activating Abilities follows the same steps of playing cards.
 * 404.     3. Determine Total Cost.
 * 131.4.   … re-evaluated whenever the cost is computed.
 * ```
 *
 * <a id="trois-formes"></a>
 * ## Trois formes de montant, et une quatrième refusée par son nom
 *
 * | Forme | Carte | Ce qui est éprouvé |
 * |---|---|---|
 * | un COMPTE × constante | `Grumpy Rockbear` (ven-050-166) | `[12] − runes`, plancher de la 356.6 compris |
 * | un compte sur un MOT-CLEF imprimé | `Bashful Bloom` (unl-189-219) | `[4] − 1` par unité amie à `[Temporary]` |
 * | une constante sous CONDITION | `Baccai Sandspinner` (ven-001-166) | `[2]` à 4 runes, `[5]` à 5 |
 * | une STAT de la CIBLE | `Hextech Gauntlets` (unl-188-219) | `[3][A] − la Might de l'unité choisie` (403.2 puis 404), et la remise GARANTIE tant qu'aucune ne l'est |
 *
 * <a id="rien-nest-fige"></a>
 * ## Le prix est RELU, donc il remonte
 *
 * `CostModifier` `#derive-jamais-stocke` promet qu'une remise n'est jamais posée sur le plateau ;
 * la conséquence observable est qu'une rune dépensée entre deux lectures fait **remonter** le prix
 * (358.2). Un test qui n'affirmerait que la baisse resterait vert si le nombre était figé au
 * premier calcul — c'est la stance de `#les-deux-sens` de {@see RiftboundActivationCostTest},
 * appliquée à un nombre.
 */
final class RiftboundActivationDiscountTest extends KernelTestCase
{
    /** « *[12]: Empower me. This ability costs [1] less for each rune you control.* » */
    private const ROCKBEAR = 'ven-050-166';

    /** « *[5]: Empower me. This ability costs [3] less if you control 4 or fewer runes.* » */
    private const SANDSPINNER = 'ven-001-166';

    /** « *[4], exhaust: play a 3 [M] Sprite token. [1] less for each friendly unit with [Temporary].* » */
    private const BLOOM = 'unl-189-219';

    /**
     * La seule carte du corpus dont la remise d'`[Equip]` lit une caractéristique de sa CIBLE :
     * « *[Equip] [3][A]. This ability's Energy cost is reduced by the Might of the unit you
     * choose.* » (818.1.b.1, 821.1.c.2).
     */
    private const GAUNTLETS = 'unl-188-219';

    /** `Sprite` (ogn-274-298) — une unité du corpus qui IMPRIME `[Temporary]` (826). */
    private const SPRITE = 'ogn-274-298';

    /** `Body Rune` (ogn-126-298) — une rune ordinaire, channelée à la Base (431.1). */
    private const RUNE = 'ogn-126-298';

    /** `Cithria of Cloudfield` (ogn-139-298) — une unité à **1** de Might imprimée. */
    private const ONE_MIGHT = 'ogn-139-298';

    // -----------------------------------------------------------------------------------------
    // Un COMPTE × constante (356.4.b)
    // -----------------------------------------------------------------------------------------

    /** **356.4.b** — « *[1] less for each rune you control* » : à 8 runes, `[12]` devient `[4]`. */
    public function test_a_counted_discount_subtracts_one_per_matching_object(): void
    {
        $board = $this->boardWith(self::ROCKBEAR);
        $this->channelRunes($board, 8);

        self::assertSame(4, $this->totalOf($board, self::ROCKBEAR)->energy);
    }

    /** **356.6** — « *can't be reduced below 0* » : douze runes ne rendent pas la capacité gratuite ET négative. */
    public function test_a_counted_discount_never_falls_below_zero(): void
    {
        $board = $this->boardWith(self::ROCKBEAR);
        $this->channelRunes($board, 14);

        self::assertSame(0, $this->totalOf($board, self::ROCKBEAR)->energy);
    }

    /** Aucune rune : rien à retrancher, et le prix imprimé est rendu tel quel. */
    public function test_a_counted_discount_leaves_the_printed_cost_when_nothing_matches(): void
    {
        $board = $this->boardWith(self::ROCKBEAR);

        self::assertSame(12, $this->totalOf($board, self::ROCKBEAR)->energy);
    }

    /**
     * **131.4 / 358.2 — le prix REMONTE** (`#rien-nest-fige`) : la même capacité, le même plateau,
     * une rune de moins entre les deux lectures.
     */
    public function test_the_price_rises_again_when_a_counted_object_leaves(): void
    {
        $board = $this->boardWith(self::ROCKBEAR);
        $this->channelRunes($board, 3);

        self::assertSame(9, $this->totalOf($board, self::ROCKBEAR)->energy);

        $board->player(0)->base->remove('p0:rune:2');

        self::assertSame(
            10,
            $this->totalOf($board, self::ROCKBEAR)->energy,
            'rule 131.4 : une remise se réévalue à chaque calcul, elle n’est jamais figée',
        );
    }

    /**
     * **355.9 / 826** — la population comptée est celle que la carte décrit, mot-clef IMPRIMÉ
     * compris : `Bashful Bloom` baisse d'un par unité amie à `[Temporary]` et pas par unité.
     */
    public function test_a_counted_discount_reads_a_printed_keyword(): void
    {
        $board = $this->boardWith(self::BLOOM);
        $board->player(0)->base->add(new CardInstance('p0:plain:0', self::RUNE, 0, 0, ZoneId::Base));

        self::assertSame(4, $this->totalOf($board, self::BLOOM)->energy, 'une rune n’est pas une unité à [Temporary]');

        $board->player(0)->base->add(new CardInstance('p0:sprite:0', self::SPRITE, 0, 0, ZoneId::Base));

        self::assertSame(3, $this->totalOf($board, self::BLOOM)->energy);
    }

    /** **740.1.a** — « *for each friendly unit* » se lit relativement à la SOURCE, pas au Board entier. */
    public function test_a_counted_discount_ignores_the_enemy_board(): void
    {
        $board = $this->boardWith(self::BLOOM);
        $board->player(1)->base->add(new CardInstance('p1:sprite:0', self::SPRITE, 1, 1, ZoneId::Base));

        self::assertSame(4, $this->totalOf($board, self::BLOOM)->energy);
    }

    // -----------------------------------------------------------------------------------------
    // Une constante sous CONDITION (131.4)
    // -----------------------------------------------------------------------------------------

    /** **131.4** — « *[3] less if you control 4 or fewer runes* » : la condition est vraie, la remise s'applique. */
    public function test_a_conditional_discount_applies_while_its_condition_holds(): void
    {
        $board = $this->boardWith(self::SANDSPINNER);
        $this->channelRunes($board, 4);

        self::assertSame(2, $this->totalOf($board, self::SANDSPINNER)->energy);
    }

    /** La même capacité, une rune de plus : la condition est fausse et le prix imprimé revient entier. */
    public function test_a_conditional_discount_vanishes_when_its_condition_fails(): void
    {
        $board = $this->boardWith(self::SANDSPINNER);
        $this->channelRunes($board, 5);

        self::assertSame(5, $this->totalOf($board, self::SANDSPINNER)->energy);
    }

    // -----------------------------------------------------------------------------------------
    // Ce que la compilation LIT, et ce qu'elle REFUSE
    // -----------------------------------------------------------------------------------------

    /** La remise est un fait de la CARTE : elle est lue une fois, avec sa population décrite. */
    public function test_the_discount_is_compiled_from_the_card(): void
    {
        $discount = $this->activationOf(self::BLOOM)->discount;

        self::assertNotNull($discount);
        $modifier = $discount->modifier;
        self::assertNotNull($modifier, 'rule 356.4.b : un montant imprimé se chiffre du seul plateau');
        self::assertSame(CostDirection::Decrease, $modifier->direction);
        self::assertSame(1, $modifier->energy);
        self::assertSame(0, $modifier->power);
        self::assertNotNull($modifier->countedBy);
        self::assertSame(['unit'], $modifier->countedBy->cardTypeIds);
        self::assertSame(TargetController::Friendly, $modifier->countedBy->controller);
        self::assertSame(TriggeredKeyword::Temporary, $modifier->countedBy->keyword);
        self::assertNull($modifier->appliesTo, 'rule 356.4.a : la remise vise le coût de SA capacité');
    }

    // -----------------------------------------------------------------------------------------
    // Une STAT de la CIBLE (403.2 puis 404) — `Hextech Gauntlets`
    // -----------------------------------------------------------------------------------------

    /**
     * **359.3.f.4 / 355.15** — la remise ne porte aucun nombre : elle porte le RANG de la question
     * qui désignera l'objet, et pour un `attach` c'est `attachTo` qui la pose (818.1.b.1).
     */
    public function test_a_discount_read_on_the_target_carries_the_rank_of_its_question(): void
    {
        $discount = $this->activationOf(self::GAUNTLETS)->discount;

        self::assertNotNull($discount);
        self::assertNull($discount->modifier, 'rule 403.2 : le montant n’existe pas avant le choix');
        self::assertSame(DerivedStat::Might, $discount->stat);
        self::assertSame(0, $discount->boundToStep, 'rule 355.15 : le rang de l’unique instruction de l’Equip');
    }

    /** **404 / 710** — sur une unité à 3 de Might, `[3][A]` tombe à `[0][A]` : le Power ne bouge pas. */
    public function test_the_target_stat_discount_reduces_only_the_energy(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);
        $board->player(0)->base->add(new CardInstance('p0:sprite:0', self::SPRITE, 0, 0, ZoneId::Base));

        $total = $this->totalOf($board, self::GAUNTLETS);

        self::assertSame(0, $total->energy);
        self::assertSame(1, $total->anyPower, 'rule 356.4.b : la remise nomme l’Energy, et elle seule');
    }

    /** La même capacité sur une unité à 1 de Might : `[3][A]` ne tombe qu'à `[2][A]`. */
    public function test_the_target_stat_discount_follows_the_might_it_reads(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);
        $board->player(0)->base->add(new CardInstance('p0:weak:0', self::ONE_MIGHT, 0, 0, ZoneId::Base));

        self::assertSame(2, $this->totalOf($board, self::GAUNTLETS)->energy);
    }

    /**
     * **403.3 / 358.2 (`#le-plafond`)** — l'offre chiffre AVANT le choix, donc elle publie la remise
     * que **toute** candidate donnerait : deux candidates, c'est la Might la plus BASSE qui décide.
     *
     * Le cadrage annonçait le plafond, et 30 parties `Vi / Zed` l'ont refusé — la politique désigne
     * la première candidate légale et non la plus forte, donc un prix annoncé au plafond laissait un
     * item Pending que rien ne pouvait payer. Ce test est la mesure devenue garde.
     */
    public function test_before_the_choice_the_discount_is_the_one_every_candidate_guarantees(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);
        $board->player(0)->base->add(new CardInstance('p0:weak:0', self::ONE_MIGHT, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:sprite:0', self::SPRITE, 0, 0, ZoneId::Base));

        self::assertSame(2, $this->totalOf($board, self::GAUNTLETS)->energy);
    }

    /**
     * **740.1.a / 818.1.c.2** — « *a unit you control* » : une unité ENNEMIE n'est pas une candidate,
     * donc elle ne remise rien et le prix imprimé reste entier.
     */
    public function test_an_enemy_unit_is_not_a_candidate_of_the_equip(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);
        $board->player(1)->base->add(new CardInstance('p1:sprite:0', self::SPRITE, 1, 1, ZoneId::Base));

        self::assertSame(3, $this->totalOf($board, self::GAUNTLETS)->energy);
    }

    /**
     * **`#aucune-candidate`** — aucune unité amie : la 403.3 écarte déjà la capacité de l'offre, et
     * ce chemin rend le prix imprimé plutôt qu'une remise chiffrée sur personne.
     */
    public function test_without_any_unit_the_printed_cost_is_returned(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);

        self::assertSame(3, $this->totalOf($board, self::GAUNTLETS)->energy);
    }

    /**
     * **355.15 — une fois l'item posé, c'est le CHOIX qui décide et plus le plafond.**
     *
     * Le plateau porte deux candidates, la plus forte à 3 de Might ; la cible figée est la plus
     * faible, donc le prix est celui-là — `[3] − 1` et non `[3] − 3`. C'est l'écart que
     * `#le-plafond` nomme, et le seul endroit où il soit observable.
     */
    public function test_once_the_target_is_locked_in_the_discount_follows_it(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);
        $board->player(0)->base->add(new CardInstance('p0:weak:0', self::ONE_MIGHT, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:sprite:0', self::SPRITE, 0, 0, ZoneId::Base));

        $activation = $this->activationOf(self::GAUNTLETS);
        $item = new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: $activation->abilityIndex);
        $item->choose(RiftboundTargetChoice::choiceKey(0), 'p0:weak:0');

        $source = $board->findCard('p0:src:0');
        self::assertNotNull($source);

        $modifier = $this->discounts()->resolve($board, 0, $source, $activation, $item);

        self::assertNotNull($modifier);
        self::assertSame(1, $modifier->energy, 'rule 355.15 : le choix est figé, donc c’est lui qu’on lit');
    }

    /**
     * **359.3.e.2** — une cible morte entre le choix et le paiement ne remise rien : le prix imprimé
     * revient entier plutôt qu'une remise chiffrée sur un disparu.
     */
    public function test_a_target_that_left_the_board_discounts_nothing(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);

        $activation = $this->activationOf(self::GAUNTLETS);
        $item = new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: $activation->abilityIndex);
        $item->choose(RiftboundTargetChoice::choiceKey(0), 'p0:gone:0');

        $source = $board->findCard('p0:src:0');
        self::assertNotNull($source);

        self::assertNull($this->discounts()->resolve($board, 0, $source, $activation, $item));
    }

    /**
     * **821.1.c.2** — « *choosing the unit with the Weaponmaster ability* » : la règle a désigné, donc
     * le plafond ne s'applique pas et c'est la Might de CETTE unité qui remise. Un Weaponmaster à
     * 1 de Might paie donc `[2]` là où le plafond du plateau dirait `[0]`.
     */
    public function test_a_weaponmaster_reads_the_might_of_the_unit_the_rule_names(): void
    {
        $board = $this->boardWith(self::GAUNTLETS);
        $board->player(0)->base->add(new CardInstance('p0:weak:0', self::ONE_MIGHT, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:sprite:0', self::SPRITE, 0, 0, ZoneId::Base));

        $named = $this->discounts()->onNamedUnit(
            $board,
            $this->compiler()->equipDiscountOf(self::GAUNTLETS),
            'p0:weak:0',
        );

        self::assertNotNull($named);
        self::assertSame(1, $named->energy, 'rule 821.1.c.2 : la règle nomme l’unité, le plateau ne la choisit pas');
    }

    /** **821.1.c.6** — et le coût d'`[Equip]` lui-même est lisible, donc la 821 peut le payer. */
    public function test_the_equip_cost_of_the_gauntlets_is_readable(): void
    {
        $costs = $this->compiler()->equipCostOf(self::GAUNTLETS);

        self::assertNotNull($costs, 'rule 821.1.c.2 : une remise lisible ne rend pas le coût illisible');
        self::assertSame(3, $costs->resources->energy);
    }

    // -----------------------------------------------------------------------------------------
    // Le harnais
    // -----------------------------------------------------------------------------------------

    /** Le Total Cost de la capacité à remise de cette carte, sur CE plateau (404). */
    private function totalOf(Boardgame $board, string $cardId): CardCost
    {
        $activation = $this->activationOf($cardId);
        $source = $board->findCard('p0:src:0');
        self::assertNotNull($source);

        return $this->costs()->totalForAbility(
            $board,
            0,
            $activation->costs,
            $source,
            printedDiscount: $this->discounts()->resolve($board, 0, $source, $activation),
        );
    }

    /** La seule capacité à remise de cette carte, telle que le corpus la décrit. */
    private function activationOf(string $cardId): RiftboundActivation
    {
        foreach ($this->compiler()->activations($cardId, 'p0:src:0') as $activation) {
            if ($activation->discount !== null) {
                return $activation;
            }
        }

        self::fail(sprintf('No activation carrying a printed discount on "%s".', $cardId));
    }

    private function compiler(): RiftboundEffectCompiler
    {
        self::bootKernel();

        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        return $compiler;
    }

    private function discounts(): RiftboundActivationDiscount
    {
        self::bootKernel();

        $discounts = self::getContainer()->get(RiftboundActivationDiscount::class);
        \assert($discounts instanceof RiftboundActivationDiscount);

        return $discounts;
    }

    private function costs(): CostResolver
    {
        self::bootKernel();

        $costs = self::getContainer()->get(CostResolver::class);
        \assert($costs instanceof CostResolver);

        return $costs;
    }

    /** Un plateau où la source est posée à la Base de son contrôleur (149.2), et rien d'autre. */
    private function boardWith(string $cardId): Boardgame
    {
        $board = Boardgame::newDuel('m-356-4', 'Alice', 'Bo', rngSeed: 106, firstPlayerIndex: 0);
        $board->player(0)->base->add(new CardInstance('p0:src:0', $cardId, 0, 0, ZoneId::Base));

        return $board;
    }

    /** 431.1 — N runes channelées vivent à la Base, donc le balayage du Board les compte. */
    private function channelRunes(Boardgame $board, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $board->player(0)->base->add(
                new CardInstance('p0:rune:' . $i, self::RUNE, 0, 0, ZoneId::Base),
            );
        }
    }
}
