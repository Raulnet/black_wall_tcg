<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Health\HealthCheck;
use App\Plugin\Riftbound\Service\EffectsCoverageHealth;
use App\Plugin\Riftbound\Service\EffectsCoverageRefusals;
use PHPUnit\Framework\TestCase;

/**
 * Les trois chiffres du moteur sur la console — et surtout la sévérité qu'ils NE portent pas.
 *
 * Le sujet est celui de `riftbound:effects:coverage` : ce que le moteur perd en SORTANT des
 * artefacts, c'est-à-dire le chiffre que chaque tranche du chantier moteur déplace et qui ne se
 * lisait que dans un terminal.
 */
final class EffectsCoverageHealthTest extends TestCase
{
    private string $journal;

    protected function setUp(): void
    {
        $this->journal = sys_get_temp_dir() . '/effects-health-' . uniqid() . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->journal)) {
            unlink($this->journal);
        }
    }

    /**
     * Les trois colonnes de la commande, dans son ordre, et **datées** : un chiffre lu dans un
     * journal ne décrit pas forcément le code d'aujourd'hui.
     */
    public function test_the_three_columns_are_served_in_the_commands_own_order_and_dated(): void
    {
        $this->write([
            'measuredAt' => '2026-08-30T20:28:17+00:00',
            'totals' => ['corpus' => 1180, 'playable' => 19, 'effectFree' => 125, 'refused' => 1036, 'inert' => 6],
        ]);

        self::assertSame(
            '19 playable / 125 executable / 1036 refused · 2026-08-30',
            $this->check()->value,
        );
    }

    /**
     * **⚖️ tranché d'avance : 1 036 refusées ne sont PAS un avertissement.** C'est un backlog
     * mesuré, chaque motif nommé, et son nombre descend tranche après tranche ; `warning`
     * dirait « quelque chose s'est cassé » là où rien ne l'est, et une pastille orange
     * permanente est une pastille que personne ne regarde plus.
     */
    public function test_a_measured_backlog_is_never_a_warning(): void
    {
        $this->write([
            'totals' => ['corpus' => 1180, 'playable' => 19, 'effectFree' => 125, 'refused' => 1036, 'inert' => 6],
        ]);

        self::assertSame(HealthCheck::OK, $this->check()->status);
        self::assertNull($this->check()->command, 'Rien à réparer : rien à proposer de lancer.');
    }

    /**
     * **Aucun seuil.** Un dépôt qui interdit le seuil choisi ne peut pas en poser un ici : la
     * ligne reste verte que le moteur en refuse 1 036 ou 12, parce que « N » ne serait mesuré
     * par rien.
     */
    public function test_no_number_of_refusals_ever_changes_the_status(): void
    {
        foreach ([12, 1036, 1179] as $refused) {
            $this->write([
                'totals' => ['corpus' => 1180, 'playable' => 1, 'effectFree' => 1180 - 1 - $refused, 'refused' => $refused],
            ]);

            self::assertSame(HealthCheck::OK, $this->check()->status, 'Aucun seuil, ici comme partout.');
        }
    }

    /**
     * La ligne mène au tableau qui la détaille (task-49) plutôt que de le répéter — §8.4 :
     * chaque chiffre affiché est cliquable vers sa source. Les deux bouts de l'ancre vivent
     * dans le même plugin, donc rien ne peut les faire diverger en silence.
     */
    public function test_the_line_points_at_the_table_that_breaks_it_down(): void
    {
        $this->write(['totals' => ['corpus' => 1180, 'playable' => 19, 'effectFree' => 125, 'refused' => 1036]]);

        self::assertSame('#' . EffectsCoverageRefusals::ANCHOR, $this->check()->url);
    }

    /**
     * Clone frais : `var/` n'est pas versionné. La convention des deux lignes voisines, mot
     * pour mot — ERROR et la commande exacte (§14.3), jamais une ligne vide.
     */
    public function test_a_missing_journal_is_an_actionable_line_not_a_crash(): void
    {
        $check = $this->check();

        self::assertSame('never measured', $check->value);
        self::assertSame(HealthCheck::ERROR, $check->status);
        self::assertSame('php bin/console riftbound:effects:coverage', $check->command);
    }

    /**
     * **Et là, elle ne lève PAS**, à la différence du tableau de la task-49 : une ligne écrit
     * son aveu dans sa propre cellule et n'affirme rien, donc l'accueil s'affiche — la stance
     * de `CardAstPipelineHealth` `#decode` et de `KpiCoverageHealth`. Un tableau à moitié lu,
     * lui, afficherait neuf comptes faux sans le dire.
     */
    public function test_a_journal_that_is_not_one_says_so_instead_of_bringing_the_page_down(): void
    {
        $this->write(['effects' => [['id' => 'draw', 'status' => 'exécutable']]]);

        $check = $this->check();

        self::assertSame('unreadable', $check->value);
        self::assertSame(HealthCheck::ERROR, $check->status);
    }

    /** @param array<string, mixed> $payload */
    private function write(array $payload): void
    {
        file_put_contents($this->journal, (string) json_encode($payload));
    }

    private function check(): HealthCheck
    {
        $checks = (new EffectsCoverageHealth($this->journal))->checks();
        self::assertCount(1, $checks);

        return $checks[0];
    }
}
