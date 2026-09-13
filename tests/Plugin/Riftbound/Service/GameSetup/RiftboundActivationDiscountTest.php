<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **356.4.a / 403 — la remise qu'une capacité activée imprime sur son PROPRE coût**, éprouvée sur
 * les cartes RÉELLES du corpus et sur des plateaux montés à la main.
 *
 * ```
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * 356.6.   Energy and Power costs can't be reduced below 0.
 * 399.     Playing or activating Abilities follows the same steps of playing cards.
 * 403.     3. Determine Total Cost.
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
 * | une STAT de la cible | `Hextech Gauntlets` (unl-188-219) | **refusée**, `amount:stat_ref` |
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

    /** La seule carte du corpus dont la remise d'`[Equip]` lit une caractéristique de sa CIBLE. */
    private const GAUNTLETS = 'unl-188-219';

    /** `Sprite` (ogn-274-298) — une unité du corpus qui IMPRIME `[Temporary]` (826). */
    private const SPRITE = 'ogn-274-298';

    /** `Body Rune` (ogn-126-298) — une rune ordinaire, channelée à la Base (430.1). */
    private const RUNE = 'ogn-126-298';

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
        self::assertSame(CostDirection::Decrease, $discount->direction);
        self::assertSame(1, $discount->energy);
        self::assertSame(0, $discount->power);
        self::assertNotNull($discount->countedBy);
        self::assertSame(['unit'], $discount->countedBy->cardTypeIds);
        self::assertSame(TargetController::Friendly, $discount->countedBy->controller);
        self::assertSame(TriggeredKeyword::Temporary, $discount->countedBy->keyword);
        self::assertNull($discount->appliesTo, 'rule 356.4.a : la remise vise le coût de SA capacité');
    }

    /**
     * **`amount:stat_ref`** — la remise de `Hextech Gauntlets` se lit sur la cible que l'étape 2
     * désigne (402.2), et rien de ce moteur ne sait encore chiffrer un montant à ce moment-là :
     * la capacité est refusée par son nom plutôt qu'offerte au prix imprimé.
     */
    public function test_a_discount_read_on_the_target_is_refused_by_name(): void
    {
        self::assertSame(
            [],
            $this->compiler()->activations(self::GAUNTLETS, 'p0:gauntlets:0'),
            'rule 356.4 : un montant que le moteur ne sait pas chiffrer ne s’offre pas au prix imprimé',
        );
    }

    /**
     * **821.1.c.2 — mesuré, zéro occupant** : aucun `[Equip]` du corpus ne porte une remise que ce
     * moteur sache chiffrer, donc `WeaponmasterEquip` paie exactement ce qu'il payait. Le publier
     * est ce qui distingue « la branche est écrite et vide » de « la branche n'existe pas ».
     */
    public function test_no_equip_of_the_corpus_carries_a_readable_discount(): void
    {
        self::assertNull($this->compiler()->equipDiscountOf(self::GAUNTLETS));
    }

    // -----------------------------------------------------------------------------------------
    // Le harnais
    // -----------------------------------------------------------------------------------------

    /** Le Total Cost de la capacité à remise de cette carte, sur CE plateau (403). */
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
            printedDiscount: $activation->discount,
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

    /** 430.1 — N runes channelées vivent à la Base, donc le balayage du Board les compte. */
    private function channelRunes(Boardgame $board, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $board->player(0)->base->add(
                new CardInstance('p0:rune:' . $i, self::RUNE, 0, 0, ZoneId::Base),
            );
        }
    }
}
