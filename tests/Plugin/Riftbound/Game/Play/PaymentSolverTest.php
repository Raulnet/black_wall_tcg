<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use PHPUnit\Framework\TestCase;

/**
 * Payer un Total Cost (357, 444) — **ce qui est payable, et de combien de façons distinctes**.
 *
 * Chaque test tient une règle plutôt qu'un comportement, et deux d'entre elles se lisent mal si on
 * ne les a pas sous les yeux :
 *
 * - **164.2** donne DEUX capacités à toute rune de base, aux coûts différents, et rien n'interdit
 *   les deux à la suite : une rune prête peut donner 1 Energy *et* 1 Power de son domaine ;
 * - **103.1.b.2** borne l'identité de domaine d'un deck à celle de son Champion Legend, ce qui est
 *   la vraie raison pour laquelle la liste des façons de payer ne peut pas exploser.
 */
final class PaymentSolverTest extends TestCase
{
    /** 357.1 — trois Energy, trois runes du même domaine : une seule répartition possible. */
    public function test_one_domain_leaves_nothing_to_choose(): void
    {
        $options = (new PaymentSolver())->options(new CardCost(3, 0), $this->runes(fury: 3));

        self::assertCount(1, $options, 'aucune décision à poser');
        self::assertCount(3, $options[0]->sources, 'rule 164.2.a : une rune par Energy');
    }

    /**
     * 357.1 — deux domaines, et c'est **là** que le joueur a quelque chose à dire.
     *
     * Deux Fury et deux Calm pour trois Energy : (2F,1C) et (1F,2C). Trois Fury est impossible, et
     * c'est ce que le compte vérifie — le solveur ne propose pas une répartition qu'il n'a pas.
     */
    public function test_two_domains_produce_one_option_per_split(): void
    {
        $options = (new PaymentSolver())->options(new CardCost(3, 0), $this->runes(fury: 2, calm: 2));

        self::assertCount(2, $options);
        foreach ($options as $option) {
            self::assertCount(3, $option->sources);
        }
        self::assertNotSame(
            $options[0]->signature(),
            $options[1]->signature(),
            'deux options offertes doivent différer par autre chose que le rang de la rune',
        );
    }

    /**
     * **Deux runes Fury prêtes ne font pas deux options** (`PaymentSource` `#interchangeables`).
     *
     * C'est la propriété qui empêche la liste de grossir en `C(runes, coût)` : payer 1 Energy avec
     * six runes identiques est une seule façon de payer, pas six.
     */
    public function test_interchangeable_runes_never_multiply_the_options(): void
    {
        $options = (new PaymentSolver())->options(new CardCost(1, 0), $this->runes(fury: 6));

        self::assertCount(1, $options);
    }

    /** 358.2 — pas assez de runes prêtes : rien n'est payable, et la carte ne sera pas offerte. */
    public function test_a_cost_beyond_the_board_is_not_payable(): void
    {
        $solver = new PaymentSolver();

        self::assertFalse($solver->isPayable(new CardCost(4, 0), $this->runes(fury: 3)));
        self::assertSame([], $solver->options(new CardCost(4, 0), $this->runes(fury: 3)));
    }

    /**
     * 167 / 444.1 — ce qui est déjà dans le Rune Pool paie en premier, et ce n'est pas un choix.
     *
     * Une Energy gardée est une Energy perdue (167 vide le pool deux fois par tour), donc « garder
     * le pool et épuiser une rune de plus » n'est pas une option écartée : c'en est une qui
     * n'existe pas.
     */
    public function test_the_rune_pool_pays_before_anything_is_activated(): void
    {
        $options = (new PaymentSolver())->options(new CardCost(3, 0), $this->runes(fury: 3), poolEnergy: 2);

        self::assertCount(1, $options);
        self::assertCount(1, $options[0]->sources, 'deux Energy venaient du pool');
    }

    /** Un coût nul rend UNE option vide — « rien à payer » n'est pas « impayable ». */
    public function test_a_free_card_has_exactly_one_empty_way_to_be_paid(): void
    {
        $options = (new PaymentSolver())->options(new CardCost(0, 0), []);

        self::assertCount(1, $options);
        self::assertTrue($options[0]->isEmpty());
    }

    /**
     * 164.2 — **une même rune paie l'Energy puis le Power**, et les épuisements passent d'abord.
     *
     * L'ordre est une contrainte de règle et non de style : la 416.1.b envoie la rune recyclée au
     * fond du Rune Deck, donc l'épuiser après serait impossible et non simplement différent.
     */
    public function test_a_rune_can_pay_energy_then_power_and_the_exhausts_come_first(): void
    {
        $options = (new PaymentSolver())->options(new CardCost(1, 1, ['fury']), $this->runes(fury: 1));

        self::assertCount(1, $options);
        self::assertSame(
            [PaymentMode::Exhaust, PaymentMode::Recycle],
            array_map(static fn (PaymentSource $s): PaymentMode => $s->mode, $options[0]->sources),
            'rule 416.1.b : recycler retire la rune du plateau',
        );
    }

    /** 164.2.b.1 — un Power se paie dans SON domaine : une rune Calm ne paie pas du Fury. */
    public function test_power_is_paid_in_its_own_domain(): void
    {
        $solver = new PaymentSolver();

        self::assertFalse($solver->isPayable(new CardCost(0, 1, ['fury']), $this->runes(calm: 2)));
        self::assertTrue($solver->isPayable(new CardCost(0, 1, ['fury']), $this->runes(fury: 1)));
    }

    /**
     * `CardCost` `#domaine` — un Power bi-domaine n'est pas lisible depuis le corpus normalisé,
     * donc il n'est **pas payable au mieux** : il n'est pas payable du tout.
     */
    public function test_an_unreadable_power_cost_is_refused_rather_than_guessed(): void
    {
        $options = (new PaymentSolver())->options(
            new CardCost(0, 1, ['fury', 'calm']),
            $this->runes(fury: 3, calm: 3),
        );

        self::assertSame([], $options);
    }

    /**
     * **809.1.c.1 — le surcoût de `[Deflect]` se paie dans N'IMPORTE QUEL domaine.**
     *
     * ```
     * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
     * ```
     *
     * C'est le **premier** coût de ce moteur qui ne nomme aucun domaine, et c'est pour ça qu'il ne
     * vit pas dans `CardCost::$power` — celui-là est lu sur `powerDomain()` (164.2.b.1) et
     * demanderait le domaine de la carte, c'est-à-dire **plus** que la règle n'exige.
     *
     * Les deux moitiés sont tenues ensemble : une rune **Calm** paie le surcoût d'un sort **Fury**
     * (ce qu'aucun autre coût de ce moteur n'autorise), et les deux paiements se cumulent sur des
     * runes distinctes — trois runes pour un Power Fury imprimé plus un Power quelconque.
     */
    public function test_the_deflect_surcharge_is_paid_by_any_domain(): void
    {
        $solver = new PaymentSolver();

        self::assertTrue(
            $solver->isPayable((new CardCost(0, 0))->withAnyPower(1), $this->runes(calm: 1)),
            'rule 809.1.c.1 : un Power quelconque se paie avec la couleur qu\'on a',
        );

        self::assertTrue(
            $solver->isPayable(
                (new CardCost(0, 1, ['fury']))->withAnyPower(1),
                $this->runes(fury: 1, calm: 1),
            ),
            'rule 164.2.b.1 + 809.1.c.1 : l\'imprimé dans SON domaine, le surcoût dans un autre',
        );

        self::assertFalse(
            $solver->isPayable(
                (new CardCost(0, 1, ['fury']))->withAnyPower(1),
                $this->runes(fury: 1),
            ),
            'une seule rune ne paie pas deux Power : la même rune ne se recycle qu\'une fois',
        );
    }

    /**
     * **Le surcoût est refusé quand AUCUNE source de Power n'existe**, et c'est le bord qui rend
     * l'offre vraie (`DeflectBudget` `#pourquoi`).
     *
     * Une rune **déjà épuisée** se recycle encore (`PaymentSource` `#deux-par-rune`), donc le seul
     * plateau d'où un Power soit hors d'atteinte est celui qui n'a **aucune rune** — ce que ce test
     * monte en ne passant aucune source.
     */
    public function test_the_deflect_surcharge_is_refused_without_a_power_source(): void
    {
        $solver = new PaymentSolver();

        self::assertFalse($solver->isPayable((new CardCost(0, 0))->withAnyPower(1), []));
        self::assertTrue(
            $solver->isPayable(new CardCost(0, 0), []),
            'sans surcoût, un coût vide reste payable — c\'est bien le Power qui manque',
        );
    }

    /**
     * Les deux sources que la 164.2 donne à chaque rune, plus rien d'autre.
     *
     * Une rune épuisée n'offre plus que le Recycle : la 415.1 interdit d'épuiser deux fois, la
     * 164.2.b ne demande pas qu'elle soit prête.
     *
     * @return list<PaymentSource>
     */
    private function runes(int $fury = 0, int $calm = 0, bool $exhausted = false): array
    {
        $sources = [];

        foreach (['fury' => $fury, 'calm' => $calm] as $domain => $count) {
            for ($i = 0; $i < $count; $i++) {
                $id = sprintf('p0:%s-%d:0', $domain, $i);
                if (!$exhausted) {
                    $sources[] = new PaymentSource(
                        $id,
                        $domain.'-rune',
                        PaymentMode::Exhaust,
                        AddAbility::ruleGrantedRuneEnergy(),
                        $domain,
                    );
                }
                $sources[] = new PaymentSource(
                    $id,
                    $domain.'-rune',
                    PaymentMode::Recycle,
                    AddAbility::recycledRunePower($domain),
                    $domain,
                );
            }
        }

        return $sources;
    }
}
