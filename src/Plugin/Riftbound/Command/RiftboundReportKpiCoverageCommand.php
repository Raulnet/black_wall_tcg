<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Service\DeckAnalyseService;
use App\Repository\DeckRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:kpi:coverage` — which mechanics of the closed vocabulary reach a
 * KPI payload, and which are set aside.
 *
 * **The seam this watches did not have a guard, and it is the widest one in the project.**
 * `report-gaps` watches what the grammar loses on the way *into* the artifacts; the remeasure
 * command watches what the documents publish. Between the two sits a seam nobody looked at:
 * an artifact can represent a mechanic perfectly and **no KPI ever read it**. `Empower` spent
 * an entire edition there — 46 cards, a complete Might engine written down in every artifact,
 * and `attackUplift` answering 0,000 on a deck built around it. It was found by a player's
 * guide, not by the code.
 *
 * A mechanic may legitimately be set aside — modelling costs work, and some mechanics need a
 * decision the static layer refuses to take. What is **not** legitimate is setting one aside
 * *invisibly*: the next reader takes a 0 for a measurement instead of for a gap. So the rule
 * is the one the discard journal already applies one layer down — if it is dropped, it is
 * recorded.
 *
 * **Observed, never declared.** The coverage is not a list someone maintains: the corpus is
 * analysed, every payload is flattened, and a keyword counts as read when its id **actually
 * appears** in some payload. That is the same trick `RecordingHypergeometric` plays on the
 * draw populations — watch what the code does, not what a registry claims it does. A
 * hand-written list would drift the first time a KPI stopped reading something.
 *
 * ```bash
 * php bin/console riftbound:kpi:coverage
 * php bin/console riftbound:kpi:coverage --format=json --output=var/kpi-coverage.json
 * php bin/console riftbound:kpi:coverage --fail-on-uncovered   # for CI, once the gap is closed
 * ```
 *
 * Reading the three columns together is the point:
 *
 * | corpus | artefacts | payload | Ce que ça dit |
 * |---|---|---|---|
 * | > 0 | > 0 | oui | Modélisé de bout en bout |
 * | > 0 | > 0 | **non** | **Écarté** — l'AST le porte, personne ne le lit |
 * | > 0 | 0 | non | Représenté sous une autre forme (`Deathknell` est un déclencheur) ou perdu |
 * | 0 | 0 | non | Le corpus n'en contient pas — rien à faire |
 */
#[AsCommand(
    name: 'riftbound:kpi:coverage',
    description: 'Lists the closed-vocabulary mechanics that no KPI payload ever mentions',
)]
final class RiftboundReportKpiCoverageCommand extends Command
{
    private const DICTIONARY = '/src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json';
    private const ARTIFACTS = '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly DeckAnalyseService $analyseService,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to a file')
            ->addOption('fail-on-uncovered', null, InputOption::VALUE_NONE, 'Exit non-zero when a mechanic is set aside')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $keywords = $this->keywords();
        if ($keywords === []) {
            $io->error('Dictionnaire de mots-clés illisible.');

            return Command::FAILURE;
        }

        $inArtifacts = $this->artifactCounts(array_keys($keywords));
        $inPayloads = $this->payloadMentions(array_keys($keywords));

        $rows = [];
        $uncovered = [];
        foreach ($keywords as $id => $name) {
            $artifacts = $inArtifacts[$id] ?? 0;
            $covered = ($inPayloads[$id] ?? 0) > 0;
            if ($artifacts > 0 && !$covered) {
                $uncovered[] = $id;
            }

            $rows[] = [
                'id' => $id,
                'name' => $name,
                'artifacts' => $artifacts,
                'payloads' => $inPayloads[$id] ?? 0,
                'status' => $this->status($artifacts, $covered),
            ];
        }

        $report = $input->getOption('format') === 'json'
            ? (string) json_encode(
                ['keywords' => $rows, 'uncovered' => $uncovered],
                \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE,
            )
            : $this->table($io, $rows, $uncovered);

        $this->write($io, $input->getOption('output'), $report);

        return $uncovered !== [] && $input->getOption('fail-on-uncovered')
            ? Command::FAILURE
            : Command::SUCCESS;
    }

    private function status(int $artifacts, bool $covered): string
    {
        if ($artifacts === 0) {
            return 'hors artefacts';
        }

        return $covered ? 'lu' : 'ÉCARTÉ';
    }

    /**
     * @param list<array{id: string, name: string, artifacts: int, payloads: int, status: string}> $rows
     * @param list<string>                                                                         $uncovered
     */
    private function table(SymfonyStyle $io, array $rows, array $uncovered): string
    {
        $io->table(
            ['Mot-clé', 'Nom', 'Cartes (artefacts)', 'Mentions (payloads)', 'État'],
            array_map(static fn (array $r): array => [
                $r['id'],
                $r['name'],
                (string) $r['artifacts'],
                (string) $r['payloads'],
                $r['status'],
            ], $rows),
        );

        $io->writeln(sprintf(
            "\n%d mécanique(s) du vocabulaire fermé, %d <comment>écartée(s)</comment> — présentes dans les\n"
            . "artefacts et absentes de tout payload de KPI.\n"
            . "Écarter est permis ; écarter en silence ne l'est pas. Chacune doit avoir une ligne\n"
            . "dans document/deck-analyse/limits.md disant pourquoi.",
            \count($rows),
            \count($uncovered),
        ));

        return implode("\n", array_map(
            static fn (array $r): string => sprintf('%s | %d | %d | %s', $r['id'], $r['artifacts'], $r['payloads'], $r['status']),
            $rows,
        ));
    }

    /**
     * @return array<string, string> id => nom affiché
     */
    private function keywords(): array
    {
        $payload = json_decode((string) file_get_contents($this->projectDir . self::DICTIONARY), true);
        if (!\is_array($payload) || !\is_array($payload['keywords'] ?? null)) {
            return [];
        }

        $keywords = [];
        foreach ($payload['keywords'] as $keyword) {
            if (\is_array($keyword) && \is_string($keyword['id'] ?? null)) {
                $keywords[$keyword['id']] = (string) ($keyword['name'] ?? $keyword['id']);
            }
        }

        ksort($keywords);

        return $keywords;
    }

    /**
     * Combien d'artefacts **mentionnent** l'identifiant, où que ce soit.
     *
     * La recherche est volontairement large — pas seulement `keywordId`. `Deathknell` est écrit
     * comme un déclencheur `permanent_killed` et `Empower` comme un `effectId`, donc ne compter
     * que les nœuds `keyword` ferait passer pour absentes des mécaniques entièrement
     * représentées. Ce que la colonne dit est « le pipeline en a gardé quelque chose », pas
     * « le pipeline l'a étiqueté ».
     *
     * @param list<string> $ids
     *
     * @return array<string, int>
     */
    private function artifactCounts(array $ids): array
    {
        $counts = array_fill_keys($ids, 0);
        $files = glob($this->projectDir . self::ARTIFACTS . '/*.json') ?: [];

        foreach ($files as $file) {
            $raw = strtolower((string) file_get_contents($file));
            foreach ($ids as $id) {
                if (str_contains($raw, '"' . $id . '"')) {
                    ++$counts[$id];
                }
            }
        }

        return $counts;
    }

    /**
     * Combien de payloads de KPI mentionnent l'identifiant, sur tout le corpus.
     *
     * C'est **l'observation** qui fait foi : le deck est analysé, le résultat sérialisé, et on
     * cherche l'identifiant dedans. Un KPI qui lit un mot-clé sans jamais le faire ressortir
     * compte donc comme ne le lisant pas — et c'est voulu : une lecture qui ne produit rien de
     * visible ne répond à aucune question.
     *
     * @param list<string> $ids
     *
     * @return array<string, int>
     */
    private function payloadMentions(array $ids): array
    {
        $counts = array_fill_keys($ids, 0);

        foreach ($this->deckRepository->findAll() as $deck) {
            $result = $this->analyseService->compute($deck);

            $payload = '';
            foreach (get_object_vars($result) as $name => $value) {
                if (\is_array($value) && $name !== 'parameters' && $name !== 'cards') {
                    $payload .= strtolower((string) json_encode($value));
                }
            }

            foreach ($ids as $id) {
                if (str_contains($payload, '"' . $id . '"')) {
                    ++$counts[$id];
                }
            }
        }

        return $counts;
    }

    private function write(SymfonyStyle $io, mixed $path, string $report): void
    {
        if (!\is_string($path) || $path === '') {
            return;
        }

        file_put_contents($path, $report . "\n");
        $io->comment(sprintf('Rapport écrit dans %s', $path));
    }
}
