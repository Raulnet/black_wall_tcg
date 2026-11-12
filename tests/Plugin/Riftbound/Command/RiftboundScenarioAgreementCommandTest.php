<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Command\RiftboundScenarioAgreementCommand;
use App\Plugin\Riftbound\Scenario\Agreement\AgreementReader;
use App\Plugin\Riftbound\Scenario\Agreement\AgreementReport;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`riftbound:scenario:agreement`** (task E3/4.3) — sur des positions de fixture écrites dans un répertoire de projet
 * temporaire (le scénario v2 de la 1.18, recopié sous d'autres slugs avec d'autres `reference_band`), puis sur le
 * dossier suivi tel qu'il est. Le journal s'écrit dans le `var/` du projet temporaire, jamais dans celui du dépôt.
 */
final class RiftboundScenarioAgreementCommandTest extends TestCase
{
    private const BASE = __DIR__ . '/../Fixtures/Scenarios/lux-garen-frozen-after-mulligans.json';
    private const TRACKED = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Scenarios';

    private string $project = '';

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/scenario-agreement-test-' . bin2hex(random_bytes(6));
        mkdir($this->scenarios(), 0o777, true);
    }

    public function testSameOrNeighbouringBandsAreAnAgreement(): void
    {
        $this->position('same', 'relevant', 'relevant');
        $this->position('neighbour', 'marginal', 'irrelevant');

        $json = $this->json();

        self::assertSame(AgreementReport::AGREEMENT, $json['verdict']);
        self::assertSame([1, 0], array_column($json['positions'], 'gap'));
        self::assertSame(['agreement', 'agreement'], array_column($json['positions'], 'status'));
    }

    public function testADisagreementStillExitsZero(): void
    {
        $this->position('far', 'irrelevant', 'highly_relevant');
        $this->position('same', 'marginal', 'marginal');

        $tester = $this->agreement(['--format' => 'json']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), 'a report is not a guard');
        $json = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertSame(AgreementReport::DISAGREEMENT, $json['verdict']);
        self::assertSame(['far'], $json['disagreements']);
        self::assertSame(3, $json['positions'][0]['gap']);
        self::assertSame(Command::SUCCESS, $this->agreement([])->getStatusCode(), 'the table too');
    }

    public function testAMissingSecondReadingIsPendingAndUnclassifiedAreCounted(): void
    {
        $this->position('far', 'irrelevant', 'relevant');
        $this->position('waiting', 'highly_relevant', null);
        $this->position('scripted', null, null);

        $json = $this->json();

        self::assertSame(AgreementReport::PENDING, $json['verdict']);
        self::assertSame(['waiting'], $json['pending']);
        self::assertSame(['far'], $json['disagreements'], 'the disagreement stays published under pending');
        self::assertSame(['scripted'], $json['unclassified']);
        self::assertNull($json['positions'][1]['second_reader']);
        self::assertSame(
            ['classified' => 2, 'pending' => 1, 'disagreements' => 1, 'unclassified' => 1],
            $json['counts'],
        );
    }

    public function testTheCoverageCountsTheFirstReadersBand(): void
    {
        $this->position('a', 'relevant', 'irrelevant');
        $this->position('b', 'relevant', null);
        $this->position('c', 'irrelevant', 'irrelevant');

        self::assertSame(
            ['irrelevant' => 1, 'marginal' => 0, 'relevant' => 2, 'highly_relevant' => 0],
            $this->json()['coverage'],
        );
    }

    public function testTheMarkdownIsExactlyTheReports(): void
    {
        $this->position('same-band', 'relevant', 'relevant');
        $this->position('two-bands', 'irrelevant', 'relevant');
        $this->position('waiting', 'highly_relevant', null);
        $this->position('scripted', null, null);

        $tester = $this->agreement(['--format' => 'markdown']);

        $expected = (new AgreementReader())->compare((new ScenarioReader())->readAll($this->scenarios()))->toMarkdown();
        self::assertSame($expected, $tester->getDisplay());
    }

    public function testTheTableNamesTheVerdict(): void
    {
        $this->position('far', 'irrelevant', 'highly_relevant');

        $display = $this->agreement([])->getDisplay();

        self::assertStringContainsString('far', $display);
        self::assertStringContainsString('Désaccords de plus d\'un point : 1 — far', $display);
        self::assertStringContainsString('Verdict : disagreement', $display);
    }

    public function testEveryRunWritesTheTimestampedJournal(): void
    {
        $this->position('far', 'irrelevant', 'highly_relevant');

        $tester = $this->agreement(['--format' => 'markdown']);

        $file = $this->project . RiftboundScenarioAgreementCommand::JOURNAL;
        self::assertFileExists($file);
        $journal = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($journal);
        self::assertNotFalse(\DateTimeImmutable::createFromFormat(\DATE_ATOM, (string) $journal['generatedAt']));
        self::assertSame($this->scenarios(), $journal['directory'], 'the default --dir is read from the plugin');
        self::assertSame(AgreementReport::DISAGREEMENT, $journal['verdict']);
        self::assertSame(['far'], $journal['disagreements']);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
    }

    public function testAnUnknownFormatOrDirectoryIsNotAReport(): void
    {
        self::assertSame(Command::INVALID, $this->agreement(['--format' => 'csv'])->getStatusCode());
        self::assertSame(Command::FAILURE, $this->agreement(['--dir' => $this->project . '/nowhere'])->getStatusCode());
    }

    /**
     * Le dossier suivi aujourd'hui : le premier scénario, les trois gels de la 4.2 et les six positions de `10-8-3`
     * (E3/5.1), aucune classée (task 5.4).
     */
    public function testTheTrackedDirectoryIsPendingWithTenUnclassified(): void
    {
        $tester = $this->agreement(['--dir' => (string) realpath(self::TRACKED), '--format' => 'json']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $json = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertSame(AgreementReport::PENDING, $json['verdict']);
        self::assertSame([], $json['positions']);
        self::assertSame(
            [
                'chain-budget-seed-13-rank-615',
                'chain-budget-seed-24-rank-545',
                'chain-win-seed-30-rank-515',
                'la-sequence-qui-decide-azir',
                'la-sequence-qui-decide-viktor',
                'lux-garen-opening-placement',
                'meme-coup-deux-positions-a',
                'meme-coup-deux-positions-b',
                'score-evident-variante',
                'score-evident',
            ],
            $json['unclassified'],
        );
    }

    private function scenarios(): string
    {
        return $this->project . RiftboundScenarioAgreementCommand::PLUGIN . '/Resources/Scenarios';
    }

    /** Une position v2 de fixture sous `$slug` : sans bande, classée, ou classée et relue. */
    private function position(string $slug, ?string $band, ?string $second): void
    {
        $scenario = json_decode((string) file_get_contents(self::BASE), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($scenario);
        $scenario['slug'] = $slug;
        unset($scenario['reference_band']);
        if ($band !== null) {
            $scenario['reference_band'] = ['band' => $band, 'reader' => 'Premier', 'read_at' => '2026-11-10'];
            if ($second !== null) {
                $scenario['reference_band']['second_reader'] = [
                    'name' => 'Second', 'band' => $second, 'read_at' => '2026-11-12',
                ];
            }
        }
        file_put_contents(
            $this->scenarios() . '/' . $slug . '.json',
            json_encode($scenario, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
        );
    }

    /** @param array<string, string> $options */
    private function agreement(array $options): CommandTester
    {
        $tester = new CommandTester(
            new RiftboundScenarioAgreementCommand(new ScenarioReader(), new AgreementReader(), $this->project),
        );
        $tester->execute($options);

        return $tester;
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        $tester = $this->agreement(['--format' => 'json']);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $json = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($json);

        return $json;
    }
}
