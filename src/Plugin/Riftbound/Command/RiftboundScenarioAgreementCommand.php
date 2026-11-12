<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Scenario\Agreement\AgreementPosition;
use App\Plugin\Riftbound\Scenario\Agreement\AgreementReader;
use App\Plugin\Riftbound\Scenario\Agreement\AgreementReport;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use DateTimeImmutable;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:scenario:agreement` — **le rapport d'accord sur les positions de référence** (task
 * E3/4.3 ; ⚖️ n°8 et Q17 de l'ADR 0169) : lit toutes les positions d'un répertoire par `ScenarioReader::readAll()`,
 * les passe à `AgreementReader::compare()` (une position sans `reference_band` y est comptée `unclassified`,
 * `AgreementReader` `#sans-bande`) et imprime le rapport.
 *
 * ```bash
 * php bin/console riftbound:scenario:agreement                       # la version console
 * php bin/console riftbound:scenario:agreement --format=markdown     # exactement AgreementReport::toMarkdown()
 * php bin/console riftbound:scenario:agreement --format=json         # la structure
 * php bin/console riftbound:scenario:agreement --dir=/un/autre/dossier
 * ```
 *
 * <a id="le-repertoire"></a>
 * **`--dir` relatif se lit depuis le plugin** (`src/Plugin/Riftbound/`), d'où le défaut `Resources/Scenarios` ; un
 * chemin absolu se prend tel quel.
 *
 * <a id="toujours-zero"></a>
 * **Le code de sortie est 0 quel que soit le verdict**, `disagreement` compris : un rapport n'est pas un garde, et
 * trancher l'échelle 0-10 contre 0-5 est un ADR écrit sur cette mesure (task 5.4), jamais un code de retour. Seuls un
 * `--format` inconnu (`INVALID`) et un répertoire absent ou un fichier refusé par le lecteur (`FAILURE`) ne sont pas
 * un rapport.
 *
 * <a id="le-journal"></a>
 * **Chaque passage écrit `var/scenario-agreement-run.json`**, quel que soit `--format` — la structure du format
 * `json` précédée de `generatedAt` et du répertoire lu, même contrat que `var/kpi-coverage-run.json`. **L'heure est
 * lue ici, et c'est permis** : une provenance, hors du chemin d'une partie (cette commande ne lit ni n'écrit aucune
 * session), comme le `frozen_at` de `riftbound:scenario:freeze`.
 */
#[AsCommand(
    name: 'riftbound:scenario:agreement',
    description: 'Prints the agreement report of the reference positions (two band readings, their gaps, a verdict)',
)]
final class RiftboundScenarioAgreementCommand extends Command
{
    public const PLUGIN = '/src/Plugin/Riftbound';

    public const JOURNAL = '/var/scenario-agreement-run.json';

    private const FORMATS = ['table', 'json', 'markdown'];

    private const JSON = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES;

    public function __construct(
        private readonly ScenarioReader $reader,
        private readonly AgreementReader $agreement,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'Scenario directory, relative to the plugin', 'Resources/Scenarios')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, json or markdown', 'table')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, self::FORMATS, true)) {
            $io->error(sprintf('--format must be one of %s, "%s" given.', implode(', ', self::FORMATS), $format));

            return Command::INVALID;
        }

        $dir = $this->directory((string) $input->getOption('dir'));
        try {
            $report = $this->agreement->compare($this->reader->readAll($dir));
        } catch (InvalidArgumentException $refusal) {
            $io->error($refusal->getMessage());

            return Command::FAILURE;
        }

        $structure = self::structure($report);
        match ($format) {
            'markdown' => $output->write($report->toMarkdown(), false, OutputInterface::OUTPUT_RAW),
            'json' => $output->writeln((string) json_encode($structure, self::JSON), OutputInterface::OUTPUT_RAW),
            default => self::table($io, $report),
        };
        $this->journal($dir, $structure);

        return Command::SUCCESS;
    }

    private function directory(string $dir): string
    {
        $dir = rtrim($dir, '/');

        return str_starts_with($dir, '/') ? $dir : $this->projectDir . self::PLUGIN . '/' . $dir;
    }

    /**
     * La structure du format `json` : une entrée par position classée, dans l'ordre de `readAll()`, puis les
     * désaccords, les attentes, la couverture, les non classées et les comptes.
     *
     * @return array<string, mixed>
     */
    private static function structure(AgreementReport $report): array
    {
        $slugs = static fn (array $positions): array => array_map(
            static fn (AgreementPosition $position): string => $position->slug,
            $positions,
        );

        return [
            'verdict' => $report->verdict(),
            'positions' => array_map(static function (AgreementPosition $position): array {
                $second = $position->second();

                return [
                    'slug' => $position->slug,
                    'reader' => $position->reading->reader,
                    'read_at' => $position->reading->readAt->format('Y-m-d'),
                    'band' => $position->reading->band->value,
                    'second_reader' => $second === null ? null : [
                        'name' => $second->name,
                        'band' => $second->band->value,
                        'read_at' => $second->readAt->format('Y-m-d'),
                    ],
                    'gap' => $position->gap(),
                    'status' => self::status($position),
                ];
            }, $report->positions),
            'disagreements' => $slugs($report->disagreements()),
            'pending' => $slugs($report->pending()),
            'coverage' => $report->coverage(),
            'unclassified' => $report->unclassified,
            'counts' => [
                'classified' => \count($report->positions),
                'pending' => \count($report->pending()),
                'disagreements' => \count($report->disagreements()),
                'unclassified' => \count($report->unclassified),
            ],
        ];
    }

    /** Le statut d'une ligne, celui de `AgreementReport::toMarkdown()` sans la mise en gras. */
    private static function status(AgreementPosition $position): string
    {
        return match (true) {
            $position->isPending() => AgreementReport::PENDING,
            $position->isDisagreement() => AgreementReport::DISAGREEMENT,
            default => AgreementReport::AGREEMENT,
        };
    }

    private static function table(SymfonyStyle $io, AgreementReport $report): void
    {
        $io->table(
            ['Position', 'Lecteur', 'Bande', 'Second lecteur', 'Bande', 'Écart (bandes)', 'Statut'],
            array_map(static function (AgreementPosition $position): array {
                $second = $position->second();

                return [
                    $position->slug,
                    $position->reading->reader . ', ' . $position->reading->readAt->format('Y-m-d'),
                    $position->reading->band->value,
                    $second === null ? '—' : $second->name . ', ' . $second->readAt->format('Y-m-d'),
                    $second === null ? AgreementReport::PENDING : $second->band->value,
                    (string) ($position->gap() ?? '—'),
                    self::status($position),
                ];
            }, $report->positions),
        );
        $coverage = [];
        foreach ($report->coverage() as $band => $count) {
            $coverage[] = sprintf('%s %d', $band, $count);
        }
        $named = static fn (array $slugs): string => sprintf('%d%s', \count($slugs), $slugs === []
            ? '' : ' — ' . implode(', ', $slugs));
        $disagreements = array_map(static fn (AgreementPosition $p): string => $p->slug, $report->disagreements());
        $io->writeln([
            'Couverture (bande du premier lecteur) : ' . implode(' · ', $coverage),
            'Désaccords de plus d\'un point : ' . $named($disagreements),
            'Non classées (sans reference_band) : ' . $named($report->unclassified),
            sprintf(
                'Verdict : <info>%s</info> — %d classée(s), %d en attente de seconde lecture.',
                $report->verdict(),
                \count($report->positions),
                \count($report->pending()),
            ),
        ]);
    }

    /** @param array<string, mixed> $structure `#le-journal` */
    private function journal(string $dir, array $structure): void
    {
        $path = $this->projectDir . self::JOURNAL;
        if (!is_dir(\dirname($path))) {
            mkdir(\dirname($path), 0o777, true);
        }
        $journal = ['generatedAt' => (new DateTimeImmutable())->format(\DATE_ATOM), 'directory' => $dir] + $structure;
        file_put_contents($path, json_encode($journal, self::JSON) . "\n");
    }
}
