<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * La **distance à une chaîne** (étape 10, reprise après l'étape 12).
 *
 * Ce que ces tests protègent n'est pas le comptage — il tient en dix lignes — mais les trois
 * décisions qui font qu'il dit quelque chose de vrai : la distance se compte en **rôles**, elle
 * se publie sur **toute sa courbe**, et le dernier point de cette courbe n'existe pas.
 *
 * Le cas de référence est celui de l'étape 12 : `Ride the Wind` bouge une unité, `Traveling
 * Merchant` se déclenche sur le mouvement. Deux extrémités, donc deux points — `d0` « les deux en
 * main », `d1` « au moins une ».
 */
final class ChainDistanceCriterionTest extends TestCase
{
    private const CHAIN = 'event:move_completed';

    /** Les deux extrémités, telles que l'appariement de l'étape 12 les publie sur `Zed Lex 1`. */
    private const ROLES = [
        ['ogn-173-298', 'ogn-199-298'],
        ['ogn-185-298', 'sfd-130-221', 'ven-095-166'],
    ];

    /** Une chaîne réunie est à distance 0, et c'est le seul cas où elle peut tourner. */
    public function test_a_hand_holding_both_ends_is_at_distance_zero(): void
    {
        $hand = $this->hand('ogn-173-298', 'ogn-185-298');

        self::assertSame(0, $this->criterion(0)->distance($hand));
        self::assertTrue($this->criterion(0)->isSatisfied($hand, 2, []));
    }

    /**
     * **La distance se compte en rôles, jamais en cartes**, et c'est ce test qui le dit.
     *
     * Une main tenant les *deux* fournisseurs et aucun consommateur tient deux cartes de la
     * chaîne et ne peut pas la faire tourner : elle est à 1, pas à 0. Compter les cartes ferait
     * paraître un deck qui joue quatre exemplaires d'une extrémité plus proche de son plan qu'un
     * deck qui joue les deux — l'inverse du vrai.
     */
    public function test_two_cards_of_the_same_role_are_still_one_role(): void
    {
        $hand = $this->hand('ogn-173-298', 'ogn-199-298');

        self::assertSame(1, $this->criterion(1)->distance($hand));
        self::assertFalse($this->criterion(0)->isSatisfied($hand, 2, []));
        self::assertTrue($this->criterion(1)->isSatisfied($hand, 2, []));
    }

    /**
     * **La moitié d'une chaîne est une réponse**, et c'est la raison d'être de ce critère : la
     * mise en pause de l'étape 10 demandait une distance parce qu'une main tenant un bout plus un
     * moteur de pioche est une garde légitime, ce qu'un « assemblée ? » binaire jette.
     */
    public function test_half_a_chain_is_within_one(): void
    {
        $hand = $this->hand('ven-095-166', 'ogn-036-298');

        self::assertSame(1, $this->criterion(1)->distance($hand));
        self::assertTrue($this->criterion(1)->isSatisfied($hand, 2, []));
    }

    /** Une main qui ne tient aucune extrémité est à 2, et aucun point de la courbe ne la garde. */
    public function test_a_hand_holding_neither_end_is_at_the_full_distance(): void
    {
        $hand = $this->hand('ogn-036-298', 'ogn-201-298');

        self::assertSame(2, $this->criterion(1)->distance($hand));
        self::assertFalse($this->criterion(1)->isSatisfied($hand, 2, []));
    }

    /**
     * **Le nom porte la chaîne et la distance.** Deux `d` d'une même chaîne sont deux points
     * d'une courbe, deux chaînes d'un même `d` sont deux plans : dans les deux cas, deux nombres
     * de même forme qu'un champ anonyme rendrait comparables à tort. C'est la leçon que
     * `MulliganPolicyCatalog` avait payée sur `declared`, et `HoldsComboPiecesCriterion` sur le
     * nom de la combo.
     */
    public function test_the_name_carries_both_the_chain_and_the_distance(): void
    {
        self::assertSame('chain_distance:event:move_completed:d0', $this->criterion(0)->name());
        self::assertSame('chain_distance:event:move_completed:d1', $this->criterion(1)->name());
    }

    /**
     * **Le dernier point de la courbe n'existe pas.** Une distance égale au nombre de rôles est
     * satisfaite par toute main, y compris une main vide : la publier produirait une colonne de
     * 1,0 qui se lit comme un résultat. Refusé pour la raison exacte qui fait refuser une combo
     * sans groupe.
     */
    public function test_a_distance_every_hand_satisfies_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/satisfied by every hand/');

        $this->criterion(2);
    }

    /**
     * Une carte qui produit un événement que personne ne consomme ne fait rien de plus
     * qu'elle-même. Mesurer une « distance » à ça mesurerait la présence d'une carte, ce que le
     * KPI 3 fait déjà et mieux.
     */
    public function test_a_single_role_is_not_a_chain(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/needs two ends/');

        new ChainDistanceCriterion(self::CHAIN, [['ogn-173-298']], 0);
    }

    /**
     * **Les ressources et l'approvisionnement sont ignorés, et il faut que ça se voie.** Être
     * près d'une chaîne est une question sur les cartes tenues, pas sur le fait de les payer ce
     * tour-ci ; les lire ferait de ce critère la conjonction de deux plans, que l'étape interdit
     * de sommer.
     *
     * Conséquence mesurable, et elle vaut d'être connue : ce critère rend **le même nombre des
     * deux côtés de l'ordre du tour**, là où `at_least_one_playable_card` en rend deux
     * différents (487.7 donne une rune de plus au siège qui joue en second). Mesuré sur
     * `Zed Lex 1`, 40 000 parties : 0,1395 et 0,1301 pour `d0` contre 0,9531 et 0,9969 pour le
     * critère de jouabilité. Ça ne dit pas que le côté n'a pas d'importance pour ce deck — ça dit
     * que **ce critère-là ne peut pas le voir**, ce qu'une politique, elle, pourrait.
     */
    public function test_neither_resources_nor_supply_change_the_answer(): void
    {
        $hand = $this->hand('ogn-173-298', 'ogn-185-298');
        $criterion = $this->criterion(0);

        self::assertTrue($criterion->isSatisfied($hand, 0, []));
        self::assertTrue($criterion->isSatisfied($hand, 99, ['chaos' => 12]));
    }

    private function criterion(int $distance): ChainDistanceCriterion
    {
        return new ChainDistanceCriterion(self::CHAIN, self::ROLES, $distance);
    }

    /** @return list<MulliganCardView> */
    private function hand(string ...$cardIds): array
    {
        return array_map(
            static fn (string $cardId): MulliganCardView => new MulliganCardView($cardId, $cardId, 1, 0, []),
            array_values($cardIds),
        );
    }
}
