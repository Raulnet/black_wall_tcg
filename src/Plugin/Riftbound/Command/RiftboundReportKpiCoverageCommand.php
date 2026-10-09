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
 * Every run also writes `var/kpi-coverage-run.json` — the counts and the ids set aside, nothing
 * else. That journal is what the console reads (`getdesign.md` §8.4): this command analyses the
 * whole corpus and scans every artifact, so recomputing it to render a page is out of the
 * question, and a page that says nothing about the widest seam in the project is worse.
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
    /**
     * Les trois vocabulaires fermés qui décrivent une **mécanique**, et la clef de leur liste.
     *
     * Il y en a trois et non un, et n'en auditer qu'un est l'erreur que cette commande a
     * elle-même commise à sa première version : elle ne lisait que `KeywordDictionary`, soit
     * **26 entrées sur 114**, et présentait ce quart comme « le vocabulaire fermé ». Le trou a
     * été trouvé par un lecteur cherchant `[Burn]` dans le dictionnaire des mots-clés — où il
     * n'a rien à faire : `Burn` est une **action de jeu** (règle 441), au même titre que `Stun`
     * (424), `Buff` (427), `Add` (430) et `Predict` (437), et les actions vivent dans
     * `EffectDictionary`. Un garde contre l'oubli qui oublie les trois quarts du vocabulaire
     * est pire qu'aucun garde : il rassure.
     *
     * `TagDictionary` n'y est pas, et c'est délibéré : ses 117 entrées sont des **catégories de
     * carte** (`Poro`, `Mech`, `Equipment`), pas des mécaniques. Elles sont déjà lues là où
     * elles ont un sens — la dérivation des synergies de l'[étape 3](document/deck-analyse/roadmap.md#etape-3) —
     * et les compter ici ferait passer 117 noms de créatures pour des mécaniques écartées.
     */
    private const DICTIONARIES = [
        'KeywordDictionary' => 'keywords',
        'EffectDictionary' => 'effects',
        'EventDictionary' => 'events',
    ];

    private const KNOWLEDGE = '/src/Plugin/Riftbound/Resources/Knowledge';
    private const ARTIFACTS = '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * Le journal, écrit à **chaque** passage, quels que soient `--format` et `--output`.
     *
     * Même mécanique que `var/cardast-run.json`, et pour la même raison : la console lit un
     * état, elle ne le recalcule pas — ce rapport analyse tout le corpus et balaie 1 180
     * artefacts, ce qui n'a rien à faire dans le rendu d'une page. Un `--output` reste ce que
     * l'utilisateur demande pour lui ; le journal est ce que la commande laisse derrière elle.
     */
    private const JOURNAL = '/var/kpi-coverage-run.json';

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

        $ids = array_values(array_unique(array_column($keywords, 'id')));
        $inArtifacts = $this->artifactCounts($ids);
        $inPayloads = $this->payloadMentions($ids);

        $rows = [];
        $uncovered = [];
        foreach ($keywords as $key => $entry) {
            $artifacts = $inArtifacts[$entry['id']] ?? 0;
            $covered = ($inPayloads[$entry['id']] ?? 0) > 0;
            if ($artifacts > 0 && !$covered) {
                $uncovered[] = $key;
            }

            $rows[] = [
                'id' => $entry['id'],
                'name' => $entry['name'],
                'source' => $entry['source'],
                'artifacts' => $artifacts,
                'payloads' => $inPayloads[$entry['id']] ?? 0,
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
        $this->journal($rows, $uncovered);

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
            ['Vocabulaire', 'Mécanique', 'Nom', 'Cartes (artefacts)', 'Mentions (payloads)', 'État'],
            array_map(static fn (array $r): array => [
                $r['source'],
                $r['id'],
                $r['name'],
                (string) $r['artifacts'],
                (string) $r['payloads'],
                $r['status'],
            ], $rows),
        );

        $bySource = [];
        foreach ($rows as $row) {
            $bySource[$row['source']]['total'] = ($bySource[$row['source']]['total'] ?? 0) + 1;
            $bySource[$row['source']][$row['status']] = ($bySource[$row['source']][$row['status']] ?? 0) + 1;
        }

        foreach ($bySource as $source => $tally) {
            $io->writeln(sprintf(
                '%-10s %2d entrée(s) : %d lue(s), <comment>%d écartée(s)</comment>, %d hors artefacts',
                $source,
                $tally['total'],
                $tally['lu'] ?? 0,
                $tally['ÉCARTÉ'] ?? 0,
                $tally['hors artefacts'] ?? 0,
            ));
        }

        $io->writeln(sprintf(
            "\n%d mécanique(s) des trois vocabulaires fermés, %d <comment>écartée(s)</comment> — présentes dans les\n"
            . "artefacts et absentes de tout payload de KPI.\n"
            . "Écarter est permis ; écarter en silence ne l'est pas. Chacune doit avoir une ligne\n"
            . "dans document/deck-analyse/limits.md disant pourquoi.",
            \count($rows),
            \count($uncovered),
        ));

        return implode("\n", array_map(
            static fn (array $r): string => sprintf('%s | %s | %d | %d | %s', $r['source'], $r['id'], $r['artifacts'], $r['payloads'], $r['status']),
            $rows,
        ));
    }

    /**
     * Toutes les mécaniques des trois vocabulaires, chacune sachant d'où elle vient.
     *
     * Un identifiant peut vivre dans deux dictionnaires — `draw` est à la fois une action et
     * un événement, `recycle` aussi — et la clef porte donc le vocabulaire : les deux entrées
     * décrivent la même mécanique vue de deux côtés, et fusionner les deux effacerait
     * lequel des deux le pipeline représente.
     *
     * @return array<string, array{id: string, name: string, source: string}>
     */
    private function keywords(): array
    {
        $entries = [];
        foreach (self::DICTIONARIES as $file => $key) {
            $path = sprintf('%s%s/%s.json', $this->projectDir, self::KNOWLEDGE, $file);
            $payload = json_decode((string) file_get_contents($path), true);
            if (!\is_array($payload) || !\is_array($payload[$key] ?? null)) {
                continue;
            }

            foreach ($payload[$key] as $entry) {
                if (!\is_array($entry) || !\is_string($entry['id'] ?? null)) {
                    continue;
                }

                $entries[$file . ':' . $entry['id']] = [
                    'id' => $entry['id'],
                    'name' => (string) ($entry['name'] ?? $entry['id']),
                    'source' => str_replace('Dictionary', '', $file),
                ];
            }
        }

        ksort($entries);

        return $entries;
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

    /**
     * Les seuls chiffres dont la console a besoin, et pas une ligne de plus.
     *
     * Les 114 lignes détaillées restent l'affaire du rapport : ce qui est écrit ici est le
     * compte par état et **la liste des écartées**, parce que « 86 écartées » sans les nommer
     * est exactement le silence que cette commande existe pour rompre.
     *
     * @param list<array{id: string, name: string, source: string, artifacts: int,
     *                   payloads: int, status: string}> $rows
     * @param list<string>                               $uncovered
     */
    private function journal(array $rows, array $uncovered): void
    {
        $tally = ['lu' => 0, 'ÉCARTÉ' => 0, 'hors artefacts' => 0];
        foreach ($rows as $row) {
            $tally[$row['status']] = ($tally[$row['status']] ?? 0) + 1;
        }

        file_put_contents($this->projectDir . self::JOURNAL, json_encode([
            'generatedAt' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            'mechanics' => \count($rows),
            'read' => $tally['lu'],
            'setAside' => $tally['ÉCARTÉ'],
            'outsideArtifacts' => $tally['hors artefacts'],
            'setAsideIds' => $uncovered,
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES) . "\n");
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
