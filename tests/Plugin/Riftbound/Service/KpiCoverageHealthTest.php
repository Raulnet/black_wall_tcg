<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Health\HealthCheck;
use App\Plugin\Riftbound\Service\KpiCoverageHealth;
use PHPUnit\Framework\TestCase;

/**
 * La ligne de couverture KPI de la console, et surtout son dénominateur.
 *
 * Le sujet mesuré est la couture qui a laissé passer `Empower` : un artefact représente une
 * mécanique et aucun KPI ne la lit. La ligne ne vaut donc que si elle compte ce que la
 * commande compte — sinon elle rassure, ce qui est pire que de se taire.
 */
final class KpiCoverageHealthTest extends TestCase
{
    private string $journal;

    protected function setUp(): void
    {
        $this->journal = sys_get_temp_dir() . '/kpi-coverage-' . uniqid() . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->journal)) {
            unlink($this->journal);
        }
    }

    /**
     * **Le dénominateur est ce qui est lisible, pas le vocabulaire entier.** 13 mécaniques
     * n'apparaissent dans aucun artefact ; les compter comme non lues reprocherait à un KPI de
     * ne pas lire ce que le corpus ne contient pas, et ferait bouger la ligne au rythme des
     * ajouts au dictionnaire plutôt qu'à celui des KPI.
     */
    public function test_the_denominator_excludes_what_no_artifact_carries(): void
    {
        $this->write(['mechanics' => 114, 'read' => 17, 'setAside' => 84, 'outsideArtifacts' => 13]);

        $check = $this->check();

        self::assertStringStartsWith('17 / 101', $check->value);
        self::assertSame(HealthCheck::WARNING, $check->status);
        self::assertSame('php bin/console riftbound:kpi:coverage', $check->command);
    }

    /**
     * Le chiffre est daté parce qu'il est lu dans un journal : rien ne garantit qu'il décrive
     * le code d'aujourd'hui, et une couverture sans date le laisserait croire.
     */
    public function test_the_measurement_carries_its_date(): void
    {
        $this->write([
            'generatedAt' => '2026-08-08T18:14:53+00:00',
            'mechanics' => 114,
            'read' => 17,
            'setAside' => 84,
        ]);

        self::assertSame('17 / 101 · 2026-08-08', $this->check()->value);
    }

    /** Plus rien d'écarté : la ligne passe au vert et cesse de proposer une commande. */
    public function test_a_closed_gap_stops_asking_for_anything(): void
    {
        $this->write(['mechanics' => 114, 'read' => 101, 'setAside' => 0]);

        $check = $this->check();

        self::assertSame(HealthCheck::OK, $check->status);
        self::assertNull($check->command);
    }

    /**
     * Clone frais : `var/` n'est pas versionné, donc le journal est absent et c'est nominal.
     * §14.3 impose la commande exacte plutôt qu'une ligne vide — et surtout, l'accueil doit
     * s'afficher.
     */
    public function test_a_missing_journal_is_an_actionable_line_not_a_crash(): void
    {
        $check = $this->check();

        self::assertSame('never measured', $check->value);
        self::assertSame(HealthCheck::ERROR, $check->status);
        self::assertSame('php bin/console riftbound:kpi:coverage', $check->command);
    }

    /**
     * Un journal d'un autre format — celui du rapport `--output`, par exemple — n'est pas un
     * journal. Le dire vaut mieux que d'en tirer `0 / 0`, qui se lirait comme une mesure.
     */
    public function test_a_journal_that_is_not_one_is_declared_unreadable(): void
    {
        $this->write(['keywords' => [['id' => 'empower', 'status' => 'ÉCARTÉ']]]);

        self::assertSame('unreadable', $this->check()->value);
    }

    /** @param array<string, mixed> $payload */
    private function write(array $payload): void
    {
        file_put_contents($this->journal, (string) json_encode($payload));
    }

    private function check(): HealthCheck
    {
        $checks = (new KpiCoverageHealth($this->journal))->checks();
        self::assertCount(1, $checks);

        return $checks[0];
    }
}
