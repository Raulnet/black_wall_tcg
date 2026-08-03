<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Query;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Plugin\Riftbound\Query\RiftboundAnalysisSerializer;
use PHPUnit\Framework\TestCase;

/**
 * Ce que la colonne d'analyse reçoit, et les trois pièges qu'elle doit éviter.
 *
 * Aucun KPI n'est recalculé ici — `DeckAnalysisSummary` s'en charge et alimente déjà la
 * fiche de deck. Ce qui est vérifié, c'est ce que la sérialisation **ajoute** : l'unité, la
 * fraîcheur, et la validité des jauges.
 */
final class RiftboundAnalysisSerializerTest extends TestCase
{
    private RiftboundAnalysisSerializer $serializer;

    protected function setUp(): void
    {
        $this->serializer = new RiftboundAnalysisSerializer();
    }

    /**
     * Les KPI sortent en **fraction** (0 → 1) et l'écran affiche des pourcentages. La
     * conversion se fait côté serveur pour que la valeur de l'`aria-valuenow` soit celle du
     * texte : une jauge qui annonce « 1 » et affiche « 100 % » est exactement la divergence
     * que `role="meter"` doit empêcher.
     */
    public function test_a_probability_is_sent_as_a_percentage(): void
    {
        $payload = $this->serializer->analysis($this->analysis(['keepable' => 0.735]), 4, 4);

        self::assertSame(73.5, $payload['kpis'][0]['value']);
        self::assertSame('%', $payload['kpis'][0]['unit']);
        self::assertSame(73.5, $payload['meters'][0]['value']);
        self::assertSame(0, $payload['meters'][0]['min']);
        self::assertSame(100, $payload['meters'][0]['max']);
    }

    /**
     * **Aucune valeur n'est colorée**, et c'est une décision : les seuils qui feraient qu'une
     * probabilité est « bonne » ou « risquée » ne sont pas décidables avant qu'un corpus de
     * decks existe (`getdesign.md` §20). Le jour où la sérialisation enverra un `status` ou
     * un `severity`, ce test tombera — et c'est le but.
     */
    public function test_no_kpi_carries_a_colour_or_a_threshold(): void
    {
        $payload = $this->serializer->analysis($this->analysis(['keepable' => 0.5]), 1, 1);

        foreach ($payload['kpis'] as $kpi) {
            self::assertSame(['key', 'label', 'value', 'unit', 'hint'], array_keys($kpi));
        }
    }

    public function test_an_analysis_of_an_older_revision_is_stale(): void
    {
        $fresh = $this->serializer->analysis($this->analysis(), 7, 7);
        $stale = $this->serializer->analysis($this->analysis(), 9, 7);

        self::assertFalse($fresh['stale']);
        self::assertSame(0, $fresh['changesSince']);
        self::assertTrue($stale['stale']);
        self::assertSame(2, $stale['changesSince'], 'The reader is told how far behind it is.');
    }

    /**
     * Une jauge dont la borne haute vaut zéro n'est pas seulement inutile : `aria-valuenow`
     * doit tenir dans l'intervalle, donc elle est **invalide**. C'est l'état d'un deck en
     * cours de construction, dont l'analyse n'a pas encore de portée.
     */
    public function test_a_gauge_with_a_degenerate_range_is_not_sent(): void
    {
        $analysis = $this->analysis();
        $analysis->setDeckExhaustion(['exhaustionTurn' => 1, 'validThroughTurn' => 0]);

        $keys = array_column($this->serializer->analysis($analysis, 1, 1)['meters'], 'key');

        self::assertNotContains('deck-exhaustion', $keys);
    }

    public function test_a_usable_exhaustion_range_is_sent(): void
    {
        $analysis = $this->analysis();
        $analysis->setDeckExhaustion(['exhaustionTurn' => 9, 'validThroughTurn' => 14]);

        $meter = $this->meter($this->serializer->analysis($analysis, 1, 1), 'deck-exhaustion');

        self::assertSame(9, $meter['value']);
        self::assertSame(14, $meter['max']);
    }

    public function test_the_freshness_carries_the_algorithm_version(): void
    {
        $payload = $this->serializer->analysis($this->analysis(), 1, 1);

        self::assertSame('2.0', $payload['schemaVersion']);
        self::assertNotNull($payload['computedAt']);
    }

    /**
     * @param array<string, float> $keep
     */
    private function analysis(array $keep = ['keepable' => 0.5]): DeckAnalyse
    {
        $analysis = new DeckAnalyse();
        $analysis->setComputedAt(new \DateTimeImmutable('2026-08-03 12:00:00'));
        $analysis->setAlgorithmVersion('2.0');
        $analysis->setOpeningHandKeep($keep);
        $analysis->setCostCurve(['byCost' => [0 => 2, 1 => 5, 2 => 3], 'mean' => 1.2]);
        $analysis->setDomainBalance(['byDomain' => ['fury' => ['printedCopies' => 12]], 'colourlessCopies' => 4]);
        $analysis->setDeckExhaustion(['exhaustionTurn' => 11, 'validThroughTurn' => 15]);
        $analysis->setRuneConsistencyByTurn([]);

        return $analysis;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function meter(array $payload, string $key): array
    {
        foreach ($payload['meters'] as $meter) {
            if ($meter['key'] === $key) {
                return $meter;
            }
        }

        self::fail(sprintf('No meter "%s".', $key));
    }
}
