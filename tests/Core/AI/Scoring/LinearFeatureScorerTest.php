<?php

declare(strict_types=1);

namespace App\Tests\Core\AI\Scoring;

use App\Core\AI\Scoring\LinearFeatureScorer;
use PHPUnit\Framework\TestCase;

/**
 * Le contrat `(features, poids) → score` — **et les trois façons de le trahir**.
 *
 * Les trois sont des seuils choisis déguisés en commodité, ce que `docs/PROJECT_GUIDELINES.md`
 * refuse : inventer un poids par défaut, inventer une feature par défaut, et rendre un score qui
 * dépende de l'ordre d'insertion (donc une partie qui ne se rejoue pas).
 */
final class LinearFeatureScorerTest extends TestCase
{
    public function test_a_score_is_the_sum_of_weighted_readings(): void
    {
        $score = $this->scorer()->score(['might' => 4.0, 'enemy_controlled' => 1.0], ['might' => 0.5, 'enemy_controlled' => 3.0]);

        self::assertSame(5.0, $score);
    }

    /**
     * **Un poids manquant ne vaut PAS 1** ({@see \App\Core\Contract\FeatureScorerInterface::score()}
     * `#absente`). Un `?? 1.0` ferait entrer dans le score une opinion que personne n'a écrite.
     */
    public function test_a_reading_the_profile_does_not_weigh_contributes_nothing(): void
    {
        self::assertSame(
            0.0,
            $this->scorer()->score(['might' => 9.0], ['exhausted' => 1.0]),
        );
    }

    /** Et un poids sans lecture non plus : il n'y a pas de produit à former. */
    public function test_a_weight_with_no_reading_contributes_nothing(): void
    {
        self::assertSame(2.0, $this->scorer()->score(['might' => 2.0], ['might' => 1.0, 'in_combat' => 100.0]));
    }

    /**
     * **Le score ne dépend pas de l'ordre des clefs**, et c'est du déterminisme et non de
     * l'élégance ({@see LinearFeatureScorer} `#deterministe`) : deux tableaux identiques rangés
     * autrement doivent rendre le même `float` au dernier bit, sans quoi une graine rejouée ne
     * rejouerait pas la même partie.
     */
    public function test_the_sum_does_not_depend_on_key_order(): void
    {
        $weights = ['a' => 1.0, 'b' => 1.0, 'c' => 1.0];

        self::assertSame(
            $this->scorer()->score(['a' => 0.1, 'b' => 0.2, 'c' => 0.3], $weights),
            $this->scorer()->score(['c' => 0.3, 'a' => 0.1, 'b' => 0.2], $weights),
        );
    }

    public function test_the_decisive_reading_is_the_heaviest_contribution(): void
    {
        self::assertSame(
            'enemy_controlled',
            $this->scorer()->decisive(
                ['might' => 3.0, 'enemy_controlled' => 1.0],
                ['might' => 1.0, 'enemy_controlled' => 4.0],
            ),
        );
    }

    /**
     * **Une pénalité explique autant qu'une récompense** : la comparaison se fait en valeur absolue,
     * sans quoi le maximum signé ferait taire la moitié des cas.
     */
    public function test_a_penalty_can_be_the_decisive_reading(): void
    {
        self::assertSame(
            'exhausted',
            $this->scorer()->decisive(['might' => 1.0, 'exhausted' => 1.0], ['might' => 1.0, 'exhausted' => -5.0]),
        );
    }

    /** Aucune lecture n'a pesé : `null` dit ça, et un nom rendu affirmerait une raison inexistante. */
    public function test_nothing_is_decisive_when_nothing_contributes(): void
    {
        self::assertNull($this->scorer()->decisive([], ['might' => 1.0]));
        self::assertNull($this->scorer()->decisive(['might' => 0.0], ['might' => 1.0]));
    }

    /** À contribution égale, l'ordre trié tranche — arbitraire et **dit** (`#deterministe`). */
    public function test_a_tie_is_broken_by_the_sorted_name(): void
    {
        self::assertSame(
            'a_first',
            $this->scorer()->decisive(['z_last' => 1.0, 'a_first' => 1.0], ['z_last' => 1.0, 'a_first' => 1.0]),
        );
    }

    private function scorer(): LinearFeatureScorer
    {
        return new LinearFeatureScorer();
    }
}
