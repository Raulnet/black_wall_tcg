<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepsForPlanPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganView;
use PHPUnit\Framework\TestCase;

/**
 * La politique **du plan** — la ligne qui manquait à la table croisée de l'étape 10.
 *
 * Ce qu'elle doit faire tient en une phrase : garder si le plan tient, sinon jeter ce qui ne le
 * sert pas. Ce que ces tests protègent, ce sont les deux façons de la rater — poser sa propre
 * question au lieu de celle du critère, et jeter une carte du plan parce qu'elle est chère.
 */
final class KeepsForPlanPolicyTest extends TestCase
{
    private const CHAIN = 'event:move_completed';

    private const ROLES = [['mover'], ['watcher']];

    /** Le coût des cartes du plan — poussé à 12 par un seul test, pour qu'il soit le plus cher. */
    private int $planCost = 1;

    /** Le plan tient : on ne creuse pas, et rule 117.1 n'a rien à limiter. */
    public function test_a_hand_that_already_runs_the_plan_is_kept_whole(): void
    {
        $decision = $this->policy()->decide($this->view('mover', 'watcher', 'blank-9', 'blank-8'));

        self::assertSame([], $decision->handIndices);
    }

    /**
     * **Elle jette ce qui ne sert pas le plan, la plus chère d'abord** — et pas ce qu'elle ne
     * pourra pas payer. C'est toute la différence avec `unplayable_first_turn`, et c'est ce que la
     * table croisée mesure : ici `blank-9` puis `blank-8`, `blank-1` survit bien qu'inutile,
     * puisque rule 117.1 s'arrête à deux.
     */
    public function test_it_sets_aside_what_the_plan_does_not_use_costliest_first(): void
    {
        $decision = $this->policy()->decide($this->view('mover', 'blank-1', 'blank-9', 'blank-8'));

        self::assertSame([2, 3], $decision->handIndices);
        self::assertLessThanOrEqual(MulliganDecision::MAX_SET_ASIDE, \count($decision->handIndices));
    }

    /**
     * **Une carte du plan n'est jamais jetée, même la plus chère de la main.** L'inverse ferait
     * creuser vers un plan en s'en éloignant, et le nombre produit se lirait pourtant comme une
     * mesure de ce plan.
     */
    public function test_a_plan_card_is_never_set_aside_however_expensive(): void
    {
        $this->planCost = 12;
        $decision = $this->policy()->decide($this->view('mover', 'blank-1', 'blank-2', 'blank-3'));

        self::assertNotContains(0, $decision->handIndices);
        self::assertSame([3, 2], $decision->handIndices);
    }

    /** Rien à jeter n'est pas une erreur : une main entièrement faite du plan reste entière. */
    public function test_a_hand_made_only_of_plan_cards_is_kept(): void
    {
        $decision = $this->policy()->decide($this->view('mover', 'mover', 'watcher', 'watcher'));

        self::assertSame([], $decision->handIndices);
    }

    /**
     * **Elle pose la question du critère, elle ne la réécrit pas.** Un critère qui répond « oui »
     * fait garder une main que la politique jugerait par ailleurs incomplète : si elle avait son
     * propre prédicat, l'écart mesuré porterait sur deux définitions au lieu de porter sur la
     * différence entre une prévision et un résultat — le défaut que l'étape 12 a payé deux fois.
     */
    public function test_it_asks_the_criterion_rather_than_restating_it(): void
    {
        $always = new class () implements MulliganCriterion {
            public function name(): string
            {
                return 'always';
            }

            public function isSatisfied(array $hand, int $resources, array $supply): bool
            {
                return true;
            }
        };

        $policy = new KeepsForPlanPolicy($always, ['mover', 'watcher']);

        self::assertSame([], $policy->decide($this->view('blank-9', 'blank-8', 'blank-7', 'blank-6'))->handIndices);
        self::assertSame('keeps_for:always', $policy->name());
    }

    /**
     * **Le nom cite le critère**, ce qui rend la diagonale de la table croisée lisible à l'œil :
     * `keeps_for:X` mesurée sous `X` a raison par construction. Une politique anonyme aurait rendu
     * cette tautologie invisible, et c'est la seule case du tableau qui ne dit rien.
     */
    public function test_the_name_cites_the_criterion_so_the_diagonal_is_visible(): void
    {
        self::assertSame(
            'keeps_for:chain_distance:event:move_completed:d0',
            $this->policy()->name(),
        );
    }

    private function policy(): KeepsForPlanPolicy
    {
        $criterion = new ChainDistanceCriterion(self::CHAIN, self::ROLES, 0);

        return new KeepsForPlanPolicy($criterion, ['mover', 'watcher']);
    }

    private function view(string ...$cardIds): MulliganView
    {
        $hand = [];
        foreach ($cardIds as $cardId) {
            $isPlan = \in_array($cardId, ['mover', 'watcher'], true);
            $cost = $isPlan ? $this->planCost : (int) substr($cardId, -1);
            $hand[] = new MulliganCardView($cardId, $cardId, $cost, 0, []);
        }

        return new MulliganView(0, $hand, ['fury' => 12], 2, 4);
    }
}
