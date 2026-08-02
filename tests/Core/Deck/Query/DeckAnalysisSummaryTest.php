<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Query;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Query\DeckAnalysisSummary;
use PHPUnit\Framework\TestCase;

/**
 * La colonne d'analyse ne calcule rien : elle met en forme des KPI déjà persistés. Ce qui
 * peut se casser est donc la mise en forme elle-même — et chacun des cas ci-dessous produit
 * un graphe qui *paraît* juste tout en disant autre chose que la donnée.
 */
final class DeckAnalysisSummaryTest extends TestCase
{
    /**
     * Un coût absent du deck est une barre à zéro, pas une barre absente : sauter le 3 dans
     * `{1,2,4}` décalerait toutes les suivantes et donnerait une courbe faussement lisse,
     * avec un axe qui ne correspond plus aux hauteurs.
     */
    public function test_a_missing_cost_stays_a_zero_bar(): void
    {
        $summary = $this->summaryFor(['byCost' => [1 => 4, 2 => 8, 4 => 2]]);

        self::assertSame(['0', '1', '2', '3', '4'], array_column($summary->costCurve, 'cost'));
        self::assertSame([0, 4, 8, 0, 2], array_column($summary->costCurve, 'copies'));
    }

    /** Les hauteurs sont relatives au pic : c'est ce qui rend la barre la plus haute pleine. */
    public function test_bar_heights_are_relative_to_the_peak(): void
    {
        $summary = $this->summaryFor(['byCost' => [1 => 4, 2 => 8, 3 => 2]]);

        self::assertSame([0, 50, 100, 25], array_column($summary->costCurve, 'height'));
    }

    /**
     * Le pic est marqué parce qu'il est **la seule barre étiquetée** (§12.4, étiquetage
     * direct sélectif). Le perdre revient à un graphe sans aucun chiffre.
     */
    public function test_the_peak_is_flagged_and_it_is_the_only_one(): void
    {
        $summary = $this->summaryFor(['byCost' => [1 => 4, 2 => 8, 3 => 2]]);

        self::assertSame([false, false, true, false], array_column($summary->costCurve, 'peak'));
    }

    /** Un deck sans courbe ne doit pas produire une barre de hauteur infinie (division par zéro). */
    public function test_an_empty_curve_yields_no_bar(): void
    {
        self::assertSame([], $this->summaryFor([])->costCurve);
    }

    /**
     * Les cartes sans domaine sont un segment à part entière : jouables sous n'importe
     * quelle identité, elles pèsent sur l'équilibre. Les omettre ferait un total à 100 %
     * qui ne couvre pas le deck.
     */
    public function test_colourless_copies_are_a_segment_of_their_own(): void
    {
        $summary = $this->summaryFor([], [
            'byDomain' => ['fury' => ['printedCopies' => 30]],
            'colourlessCopies' => 10,
        ]);

        self::assertSame(['fury', 'colorless'], array_column($summary->domainBalance, 'key'));
        self::assertEqualsWithDelta(75.0, $summary->domainBalance[0]['share'], 0.001);
        self::assertEqualsWithDelta(25.0, $summary->domainBalance[1]['share'], 0.001);
    }

    /**
     * La consistance affichée est **la pire des domaines**, pas une moyenne : un deck qui
     * sort un domaine à 99 % et l'autre à 60 % ne joue pas ses cartes bi-domaine, et une
     * moyenne à 80 % masquerait exactement le problème qui fait perdre.
     */
    public function test_the_rune_consistency_reported_is_the_worst_domain(): void
    {
        $summary = $this->summaryFor([], [], [
            'fury' => ['maxDemand' => 2, 'byTurn' => [3 => ['atLeast' => [2 => 0.99]]]],
            'mind' => ['maxDemand' => 2, 'byTurn' => [3 => ['atLeast' => [2 => 0.61]]]],
        ]);

        self::assertEqualsWithDelta(0.61, $summary->runeConsistency, 0.0001);
        self::assertSame(3, $summary->runeConsistencyTurn);
    }

    /**
     * @param array<string, mixed> $costCurve
     * @param array<string, mixed> $domainBalance
     * @param array<string, mixed> $runeConsistency
     */
    private function summaryFor(
        array $costCurve,
        array $domainBalance = [],
        array $runeConsistency = [],
    ): DeckAnalysisSummary {
        $analysis = (new DeckAnalyse())
            ->setComputedAt(new \DateTimeImmutable('2026-08-02 12:00:00'))
            ->setCostCurve($costCurve)
            ->setDomainBalance($domainBalance)
            ->setRuneConsistencyByTurn($runeConsistency)
            ->setOpeningHandKeep([])
            ->setDeckExhaustion([]);

        return DeckAnalysisSummary::fromAnalysis($analysis);
    }
}
