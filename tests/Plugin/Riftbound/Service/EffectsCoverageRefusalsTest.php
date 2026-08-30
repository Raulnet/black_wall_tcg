<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Health\HealthBreakdown;
use App\Core\Health\HealthBreakdownRow;
use App\Plugin\Riftbound\Service\EffectsCoverageRefusals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Le tableau des motifs de refus de la console — et surtout ce qu'il ne fait PAS aux chiffres.
 *
 * Le sujet mesuré est celui de `riftbound:effects:coverage` : ce que le moteur perd en SORTANT
 * des artefacts. Le tableau ne vaut que s'il compte ce que la commande compte — sinon il
 * rassure, ce qui est pire que de se taire (`KpiCoverageHealthTest`, même phrase).
 *
 * Trois états, un test chacun : présent, absent, illisible.
 */
final class EffectsCoverageRefusalsTest extends TestCase
{
    private string $journal;

    protected function setUp(): void
    {
        $this->journal = sys_get_temp_dir() . '/effects-coverage-' . uniqid() . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->journal)) {
            unlink($this->journal);
        }
    }

    /**
     * **Le tableau range par ce qu'il compte, et AUCUN nombre ne bouge.** Le journal `ksort()`
     * ses motifs — un ordre alphabétique, c'est-à-dire aucun ordre pour qui lit —, et §8.4 veut
     * qu'un état qui se dégrade soit vu sans le chercher. Les deux moitiés sont affirmées
     * ensemble : sans la seconde, un tri serait indistinguable d'un recomptage.
     */
    public function test_the_rows_are_ordered_by_what_they_count_without_moving_a_number(): void
    {
        // Le journal `ksort()` : `targeting_effect` (10 cartes) y précède `unsupported_ability`
        // (38) et `unsupported_node` (43), donc l'ordre alphabétique est l'inverse de l'utile.
        $journal = $this->journalOf([
            'targeting_effect' => ['kill:filter:statComparisons' => 6, 'deal_damage:determiner:each' => 4],
            'unsupported_ability' => ['static:cost_modifier' => 26, 'activated_cost:exhaust' => 12],
            'unsupported_node' => ['choose' => 43],
        ], refused: 91);
        $this->write($journal);

        $breakdown = $this->breakdown();
        $counts = array_map(static fn (HealthBreakdownRow $row): int => $row->count, $breakdown->rows);

        self::assertSame(
            ['unsupported_node', 'unsupported_ability', 'targeting_effect'],
            array_map(static fn (HealthBreakdownRow $row): string => $row->label, $breakdown->rows),
        );
        self::assertSame([43, 38, 10], $counts);

        // Et la somme reste celle que la commande a comptée : sans cette moitié, un tri serait
        // indistinguable d'un recomptage.
        self::assertSame($journal['totals']['refused'], array_sum($counts));
    }

    /**
     * Les têtes sont celles de la sortie console — quatre au plus, dans le même format
     * `motif ×N`, et dans l'ordre que le journal a déjà `arsort()`é. Deux façons d'abréger la
     * même liste finiraient par ne plus dire la même chose.
     */
    public function test_the_leading_detail_is_the_one_the_command_prints(): void
    {
        $this->write($this->journalOf([
            'unsupported_ability' => [
                'static:cost_modifier' => 26,
                'operation:grant_keyword' => 21,
                'operation:restrict_permission' => 18,
                'condition:comparison' => 8,
                'triggered' => 8,
            ],
        ], refused: 81));

        self::assertSame(
            'static:cost_modifier ×26, operation:grant_keyword ×21, '
            . 'operation:restrict_permission ×18, condition:comparison ×8',
            $this->breakdown()->rows[0]->detail,
        );
    }

    /**
     * Le résumé porte la phrase du rapport — « le nombre doit descendre » est la seule
     * direction écrite de ce dépôt — et il porte sa DATE : un chiffre lu dans un journal ne
     * décrit pas forcément le code d'aujourd'hui, et le taire le laisserait croire.
     */
    public function test_the_summary_carries_the_total_its_direction_and_its_date(): void
    {
        $this->write($this->journalOf(['unsupported_node' => ['choose' => 43]], refused: 1036, corpus: 1180));

        self::assertSame(
            '1036 of 1180 cards refused — the number must go down · 2026-08-30',
            $this->breakdown()->summary,
        );
    }

    /**
     * Clone frais : `var/` n'est pas versionné, donc le journal est absent et c'est nominal.
     * §14.3 impose la commande exacte plutôt qu'une page vide — et surtout, l'accueil doit
     * s'afficher.
     */
    public function test_a_missing_journal_is_an_actionable_empty_table_not_a_crash(): void
    {
        $breakdown = $this->breakdown();

        self::assertSame('never measured', $breakdown->summary);
        self::assertSame([], $breakdown->rows);
        self::assertSame('php bin/console riftbound:effects:coverage', $breakdown->command);
    }

    /**
     * **La commande est là dans les DEUX états**, et c'est ce qui la distingue de celle d'un
     * `HealthCheck` : elle n'est pas un correctif, c'est la source du tableau — ce qui l'a
     * écrit, et ce qui en sort le détail carte par carte (`--refusal=…`).
     */
    public function test_a_full_table_still_names_its_source(): void
    {
        $this->write($this->journalOf(['unsupported_node' => ['choose' => 43]], refused: 43));

        self::assertSame('php bin/console riftbound:effects:coverage', $this->breakdown()->command);
    }

    /**
     * **Un journal illisible LÈVE**, là où `CardAstPipelineHealth` traite le même cas comme une
     * absence. L'écart est délibéré et les deux ne risquent pas la même chose : une ligne de
     * santé écrit « unreadable » dans sa cellule et n'affirme rien, un tableau à moitié lu
     * afficherait des comptes FAUX sans le dire.
     *
     * @param array<string, mixed> $payload
     */
    #[DataProvider('unreadableJournals')]
    public function test_a_journal_that_is_not_one_raises_instead_of_half_a_table(array $payload): void
    {
        $this->write($payload);

        $this->expectException(\RuntimeException::class);
        $this->breakdown();
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function unreadableJournals(): iterable
    {
        yield 'aucun total' => [['refusals' => ['unsupported_node' => ['choose' => 1]]]];
        yield 'aucun refus' => [['totals' => ['corpus' => 1180, 'refused' => 1036]]];
        yield 'un rapport et pas un journal' => [['effects' => [['id' => 'draw', 'status' => 'exécutable']]]];

        // La feuille est le cas qui compte : `array_sum()` sur autre chose que des entiers rend
        // un nombre plausible et faux, exactement ce que la levée existe pour empêcher.
        yield 'une feuille qui ne compte pas' => [[
            'totals' => ['corpus' => 1180, 'refused' => 1036],
            'refusals' => ['unsupported_node' => ['choose' => 'beaucoup']],
        ]];
    }

    /**
     * @param array<string, array<string, int>> $refusals
     *
     * @return array{
     *     measuredAt: string,
     *     totals: array{corpus: int, playable: int, effectFree: int, refused: int, inert: int},
     *     refusals: array<string, array<string, int>>
     * }
     */
    private function journalOf(array $refusals, int $refused, int $corpus = 1180): array
    {
        return [
            'measuredAt' => '2026-08-30T20:28:17+00:00',
            'totals' => ['corpus' => $corpus, 'playable' => 19, 'effectFree' => 125, 'refused' => $refused, 'inert' => 6],
            'refusals' => $refusals,
        ];
    }

    /** @param array<string, mixed> $payload */
    private function write(array $payload): void
    {
        file_put_contents($this->journal, (string) json_encode($payload));
    }

    private function breakdown(): HealthBreakdown
    {
        $breakdowns = (new EffectsCoverageRefusals($this->journal))->breakdowns();
        self::assertCount(1, $breakdowns);

        return $breakdowns[0];
    }
}
