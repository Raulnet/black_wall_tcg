<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Json\JsonDecoder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console app:riftbound:cards:report-gaps` — every place the CardAst pipeline
 * dropped, skipped, collapsed or gave up on something, with the cards attached.
 *
 * **Two sources, because neither knows everything.**
 *
 * The sibling reports both rely on the artifact *saying* something is wrong:
 * `report-unresolved` reads `diagnostics`, `report-unparsed` reads `_unparsedContext`. This
 * one adds what the file cannot say — but it cannot invent it either, so half of it is read
 * from the **run journal** `riftbound:ast:generate` writes on every run
 * (`var/cardast-run.json`).
 *
 * That split is the whole design, and it was got wrong first: an earlier version re-derived
 * everything by scanning artifacts and the corpus, which meant it could report *that* a card
 * had no file but never *why*, and it carried its own copy of the `[NO TEXT]` placeholder the
 * generator already normalises — a second source of truth for one corpus quirk.
 *
 * | Category               | Source   | What it means |
 * |------------------------|----------|---------------|
 * | `SILENT_DISCARD`       | journal  | A parser consumed a clause on purpose and stored nothing — **one row per grammar site**, with the number of cards it costs |
 * | `SKIPPED_CARD`         | journal  | The generator gave up on the card, **with the reason** |
 * | `DUPLICATE_CARD_ID`    | journal  | Same id twice; the second run overwrites the first silently |
 * | `MISSING_ARTIFACT`     | both     | Corpus card with no file *and* no journal entry explaining it |
 * | `ORPHAN_ARTIFACT`      | scan     | A file with no corpus card — only a scan can see this, the generator never looks at files it did not write |
 * | `NO_ABILITY_FROM_TEXT` | both     | Rules text present, `abilities` empty — nothing was modelled |
 * | `DIAGNOSTIC`           | artifact | The artifact reports its own problem |
 * | `UNPARSED_CONTEXT`     | artifact | Resolved, but dropped part of its text |
 * | `DANGLING_REFERENCE`   | artifact | A pronoun or pool whose antecedent the sequence pass could not resolve |
 *
 * **`SILENT_DISCARD` is the category the other two reports cannot have.** A clause a parser
 * consumes deliberately and stores nothing about leaves no diagnostic, no leftover text and
 * no dangling reference — the artifact is structurally perfect and quietly says something
 * else than the card. Those branches now record into the run journal, which is what turns
 * "a deliberate simplification with no real cost" from an assertion into a number.
 *
 * It still is not a completeness proof: only the sites that have been instrumented report.
 * An uninstrumented discard is exactly as invisible as before, so a `SILENT_DISCARD: 3`
 * means "three known sites", never "three sites".
 *
 * **Signal discipline.** A report that cries wolf gets ignored. Cards whose rules text the
 * generator blanked (the `[NO TEXT]` placeholder on the six basic runes) are excluded from
 * `NO_ABILITY_FROM_TEXT` — read from the journal's own list, so the literal lives in exactly
 * one place.
 *
 * ```bash
 * php bin/console app:riftbound:cards:report-gaps
 * php bin/console app:riftbound:cards:report-gaps --output=var/cardast-gaps.md
 * php bin/console app:riftbound:cards:report-gaps --category=DANGLING_REFERENCE --limit=100
 * php bin/console app:riftbound:cards:report-gaps --format=json --fail-on-find
 * ```
 */
#[AsCommand(
    name: 'app:riftbound:cards:report-gaps',
    description: 'Report every CardAst case that was skipped, dropped, collapsed or left unresolved',
)]
final class RiftboundReportAstGapsCommand extends Command
{
    private const SILENT_DISCARD = 'SILENT_DISCARD';
    private const SKIPPED_CARD = 'SKIPPED_CARD';
    private const MISSING_ARTIFACT = 'MISSING_ARTIFACT';
    private const ORPHAN_ARTIFACT = 'ORPHAN_ARTIFACT';
    private const DUPLICATE_CARD_ID = 'DUPLICATE_CARD_ID';
    private const NO_ABILITY_FROM_TEXT = 'NO_ABILITY_FROM_TEXT';
    private const DIAGNOSTIC = 'DIAGNOSTIC';
    private const UNPARSED_CONTEXT = 'UNPARSED_CONTEXT';
    private const DANGLING_REFERENCE = 'DANGLING_REFERENCE';

    /** @var array<string, string> category => one-line meaning, printed above each section */
    private const MEANINGS = [
        // The only category whose rows are SITES rather than cards: what you act on here is
        // a branch of the grammar, and the card count is the price tag on it.
        self::SILENT_DISCARD => 'a parser consumed a clause on purpose without representing it (journal) — one row per site',
        self::SKIPPED_CARD => 'the generator gave up on this card (journal)',
        self::MISSING_ARTIFACT => 'corpus card with no artifact and no journal entry',
        self::ORPHAN_ARTIFACT => 'artifact with no corpus card (stale file)',
        self::DUPLICATE_CARD_ID => 'same id twice in the corpus — one generation overwrites the other',
        self::NO_ABILITY_FROM_TEXT => 'rules text present, no ability modelled at all',
        self::DIAGNOSTIC => 'the artifact reports its own problem',
        self::UNPARSED_CONTEXT => 'resolved but dropped text — detail via report-unparsed',
        self::DANGLING_REFERENCE => 'antecedent unresolved (targetBindingId: null)',
    ];

    private string $root;

    public function __construct(private readonly JsonDecoder $json)
    {
        $this->root = \dirname(__DIR__, 3);
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'Directory holding the CardAst artifacts')
            ->addOption('cards', null, InputOption::VALUE_REQUIRED, 'Path to cards.normalized.json')
            ->addOption('journal', null, InputOption::VALUE_REQUIRED, 'Run journal written by riftbound:ast:generate')
            ->addOption('category', null, InputOption::VALUE_REQUIRED, 'Only report that category')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum cards listed per category', '25')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'Report format: markdown|json|csv', 'markdown')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to this file instead of stdout')
            ->addOption('fail-on-find', null, InputOption::VALUE_NONE, 'Exit with failure if any gap is found')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dirOpt = $input->getOption('dir');
        $dir = is_string($dirOpt) && $dirOpt !== ''
            ? $dirOpt
            : $this->root . '/Plugin/Riftbound/Resources/Knowledge/CardAst';

        $cardsOpt = $input->getOption('cards');
        $cardsPath = is_string($cardsOpt) && $cardsOpt !== ''
            ? $cardsOpt
            : $this->root . '/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

        if (!is_dir($dir)) {
            $output->writeln('<error>Directory not found: ' . $dir . '</error>');

            return Command::FAILURE;
        }

        if (!is_file($cardsPath)) {
            $output->writeln('<error>Card corpus not found: ' . $cardsPath . '</error>');

            return Command::FAILURE;
        }

        $journalOpt = $input->getOption('journal');
        $journalPath = is_string($journalOpt) && $journalOpt !== ''
            ? $journalOpt
            : \dirname($this->root) . '/var/cardast-run.json';
        $journal = is_file($journalPath) ? $this->decode($journalPath) : null;

        $limitOpt = $input->getOption('limit');
        $limit = is_numeric($limitOpt) ? max(1, (int) $limitOpt) : 25;
        $category = $input->getOption('category');
        $category = is_string($category) && $category !== '' ? strtoupper($category) : null;

        $findings = $this->collect($dir, $cardsPath, $journal);
        if ($category !== null) {
            $findings = array_intersect_key($findings, [$category => true]);
        }

        $total = array_sum(array_map('count', $findings));
        $report = $this->render(
            strtolower((string) $input->getOption('format')),
            $dir,
            $findings,
            $limit,
            $this->journalNotes($journal, $journalPath),
        );

        if (!$this->emit($output, $report, $input->getOption('output'))) {
            return Command::FAILURE;
        }

        return $input->getOption('fail-on-find') && $total > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * @param array<string, mixed>|null $journal the last run's journal, null when absent
     *
     * @return array<string, list<array{cardId: string, name: string, detail: string}>>
     */
    private function collect(string $dir, string $cardsPath, ?array $journal): array
    {
        $findings = array_fill_keys(array_keys(self::MEANINGS), []);

        // Both read from the journal rather than re-derived: the generator is the only
        // thing that saw the card go past, and it is the only thing that can say why it
        // did not come out the other side.
        $skippedIds = [];
        foreach ($this->journalRows($journal, 'skipped') as $row) {
            $id = is_string($row['cardId'] ?? null) ? $row['cardId'] : null;
            if ($id !== null) {
                $skippedIds[$id] = true;
            }

            $findings[self::SKIPPED_CARD][] = [
                'cardId' => $id ?? '(no id)',
                'name' => (string) ($row['name'] ?? ''),
                'detail' => (string) ($row['reason'] ?? 'no reason recorded'),
            ];
        }

        foreach ($this->journalRows($journal, 'silentDiscards') as $row) {
            if (!is_array($row)) {
                continue;
            }

            $samples = array_filter((array) ($row['samples'] ?? []), 'is_string');
            $findings[self::SILENT_DISCARD][] = [
                'cardId' => (string) ($row['site'] ?? ''),
                'name' => sprintf('%d cartes / %d occ.', (int) ($row['cardCount'] ?? 0), (int) ($row['occurrences'] ?? 0)),
                'detail' => trim(sprintf(
                    '%s — ex. %s',
                    (string) ($row['reason'] ?? ''),
                    $samples === [] ? 'n/a' : '« ' . implode(' », « ', array_slice($samples, 0, 3)) . ' »',
                )),
            ];
        }

        foreach ($this->journalRows($journal, 'duplicateCardIds') as $row) {
            $findings[self::DUPLICATE_CARD_ID][] = [
                'cardId' => (string) ($row['cardId'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'detail' => 'generated twice — the second run overwrote the first',
            ];
        }

        $placeholderText = [];
        foreach ($this->journalRows($journal, 'placeholderTextCards') as $id) {
            if (is_string($id)) {
                $placeholderText[$id] = true;
            }
        }

        $cards = $this->decode($cardsPath);
        $byId = [];
        foreach (is_array($cards) ? $cards : [] as $card) {
            if (is_array($card) && is_string($card['id'] ?? null)) {
                $byId[$card['id']] = $card;
            }
        }

        $artifacts = [];
        foreach (glob(rtrim($dir, '/') . '/*.json') ?: [] as $file) {
            $artifacts[basename($file, '.json')] = $file;
        }

        foreach ($byId as $id => $card) {
            // A card the journal already explained is reported as SKIPPED_CARD with its
            // reason, not a second time here as an unexplained hole.
            if (!isset($artifacts[$id]) && !isset($skippedIds[$id])) {
                $findings[self::MISSING_ARTIFACT][] = [
                    'cardId' => $id,
                    'name' => (string) ($card['name'] ?? ''),
                    'detail' => $journal === null
                        ? 'no artifact, and no run journal to say why'
                        : 'no artifact and no journal entry — the run never saw this card',
                ];
            }
        }

        foreach ($artifacts as $id => $file) {
            if (!isset($byId[$id])) {
                $findings[self::ORPHAN_ARTIFACT][] = [
                    'cardId' => $id,
                    'name' => '',
                    'detail' => 'artifact with no matching corpus card',
                ];

                continue;
            }

            $this->inspect($findings, $file, $id, $byId[$id], isset($placeholderText[$id]));
        }

        foreach ($findings as $key => $rows) {
            // Every category sorts by card id for a stable diff between runs — except the
            // discard sites, which the journal already ordered by how many cards they cost.
            if ($key !== self::SILENT_DISCARD) {
                usort($rows, static fn (array $a, array $b): int => $a['cardId'] <=> $b['cardId']);
            }

            $findings[$key] = $rows;
        }

        return $findings;
    }

    /**
     * `$textBlankedByGenerator` comes from the journal, not from a copy of the placeholder
     * literal: the generator normalises `[NO TEXT]` away at the single point the corpus text
     * enters the pipeline, and says so in its journal. Re-testing the literal here would put
     * the same corpus quirk in two places, which is how one of them goes stale.
     *
     * @param array<string, list<array{cardId: string, name: string, detail: string}>> $findings
     * @param array<string, mixed>                                                    $card
     */
    private function inspect(
        array &$findings,
        string $file,
        string $id,
        array $card,
        bool $textBlankedByGenerator,
    ): void {
        $data = $this->decode($file);
        if (!is_array($data)) {
            $findings[self::DIAGNOSTIC][] = ['cardId' => $id, 'name' => '', 'detail' => 'artifact is not valid JSON'];

            return;
        }

        $name = (string) ($card['name'] ?? '');
        $abilities = is_array($data['abilities'] ?? null) ? $data['abilities'] : [];
        // La section 136 est scannée comme l'autre : un `_unparsedContext` ou un antécédent non
        // résolu y est exactement la même perte, et la laisser dehors reproduirait le trou que ce
        // rapport existe pour fermer.
        $effectTextAbilities = is_array($data['effectTextAbilities'] ?? null) ? $data['effectTextAbilities'] : [];
        $text = trim((string) (($card['rules'] ?? [])['text'] ?? ''));
        $effectText = trim((string) (($card['rules'] ?? [])['effectText'] ?? ''));

        if ($abilities === [] && $text !== '' && !$textBlankedByGenerator && $this->textShouldYieldAbility($card, $text)) {
            $findings[self::NO_ABILITY_FROM_TEXT][] = [
                'cardId' => $id,
                'name' => $name,
                'detail' => $this->oneLine($text),
            ];
        }

        // Le même constat sur la section 136, et il n'y a pas de garde à lui donner : le
        // normaliseur a déjà écarté ce qui n'est pas un texte (`ven-103-166`), et un Effect Text
        // est par définition « *additional Abilities* » (136.2) — donc n'en tirer aucune est une
        // perte, jamais un résultat correct. Le détail nomme la section pour qu'on ne cherche pas
        // le texte dans `rules.text`.
        if ($effectTextAbilities === [] && $effectText !== '') {
            $findings[self::NO_ABILITY_FROM_TEXT][] = [
                'cardId' => $id,
                'name' => $name,
                'detail' => 'effect text (136): ' . $this->oneLine($effectText),
            ];
        }

        foreach (is_array($data['diagnostics'] ?? null) ? $data['diagnostics'] : [] as $diagnostic) {
            if (!is_array($diagnostic)) {
                continue;
            }

            $findings[self::DIAGNOSTIC][] = [
                'cardId' => $id,
                'name' => $name,
                'detail' => trim(sprintf(
                    '%s %s',
                    (string) ($diagnostic['code'] ?? ''),
                    (string) ($diagnostic['message'] ?? ''),
                )),
            ];
        }

        $walk = $this->walk([...$abilities, ...$effectTextAbilities]);
        if ($walk['unparsed'] !== []) {
            $findings[self::UNPARSED_CONTEXT][] = [
                'cardId' => $id,
                'name' => $name,
                'detail' => sprintf(
                    '%d node(s): %s',
                    count($walk['unparsed']),
                    $this->oneLine(implode(' / ', array_slice($walk['unparsed'], 0, 3))),
                ),
            ];
        }

        if ($walk['dangling'] !== []) {
            $findings[self::DANGLING_REFERENCE][] = [
                'cardId' => $id,
                'name' => $name,
                'detail' => sprintf('%d unresolved: %s', count($walk['dangling']), implode(', ', array_unique($walk['dangling']))),
            ];
        }
    }

    /**
     * Whether a card with rules text and no ability is a GAP rather than a correct result.
     *
     * `NO_ABILITY_FROM_TEXT` flags "text went in, nothing came out", which is a real defect
     * for a printed card and a false alarm for two shapes that legitimately model to nothing.
     * Both survivors of the category turned out to be the second kind, so the check, not the
     * grammar, was what needed fixing — the same signal discipline this class already applies
     * to the `[NO TEXT]` runes.
     *
     * - **A card with no card type at all.** XP Tracker (unl-t08) has `cardTypes: []`, where
     *   every real token carries one (rule 185.2.d: "Tokens have a type. They follow all
     *   rules for their type"). It is a scorepad — "Track gained XP here. Some cards get
     *   bonuses based on your [Level]." — describing what other cards do, and it has no
     *   abilities because it is not a game object.
     * - **Text that is entirely reminder text.** Reflection (unl-t06) prints only "(I become
     *   a copy of something when played. I don't get that card's play effects.)", parentheses
     *   included. Rule 187.6 defines the token itself as "a domainless unit token with 0
     *   Might" and gives it no ability; the parenthesis explains the copy effect applied BY
     *   the card that creates it. AbilitySegmenter strips a trailing reminder from every line,
     *   so a line that is nothing else leaves an empty head — zero abilities is the right
     *   answer, and re-deriving the same emptiness here is what keeps the report from
     *   contradicting the pipeline.
     *
     * Neither test is a name check: both read a property any future card would share.
     *
     * @param array<string, mixed> $card the normalized corpus record
     */
    private function textShouldYieldAbility(array $card, string $text): bool
    {
        $cardTypes = ($card['classification'] ?? [])['cardTypes'] ?? [];
        if (!is_array($cardTypes) || $cardTypes === []) {
            return false;
        }

        $withoutReminders = trim((string) preg_replace('/\([^()]*\)/u', '', $text));

        return $withoutReminders !== '';
    }

    /**
     * A list from the journal, or an empty one when there is no journal, no such key, or a
     * key of the wrong shape. Never fatal: an absent journal degrades the report to what a
     * scan alone can see, and the header says so.
     *
     * @param array<string, mixed>|null $journal
     *
     * @return list<mixed>
     */
    private function journalRows(?array $journal, string $key): array
    {
        $rows = $journal[$key] ?? null;

        return is_array($rows) ? array_values($rows) : [];
    }

    /**
     * The caveats the reader needs before trusting a count — printed at the top of the
     * report rather than buried, because each one changes what the numbers mean.
     *
     * @param array<string, mixed>|null $journal
     *
     * @return list<string>
     */
    private function journalNotes(?array $journal, string $path): array
    {
        if ($journal === null) {
            return [sprintf(
                'No run journal at %s — SKIPPED_CARD and DUPLICATE_CARD_ID cannot be reported. '
                . 'Run `php bin/console riftbound:ast:generate` to produce one.',
                $path,
            )];
        }

        $notes = [];
        if (($journal['partial'] ?? false) === true) {
            $notes[] = 'The journal describes a PARTIAL run (--card-id or --limit): '
                . 'its card-level categories cover only what that run touched.';
        }

        $generatedAt = $journal['generatedAt'] ?? null;
        if (is_string($generatedAt)) {
            $notes[] = sprintf('Journal from the run of %s.', $generatedAt);
        }

        return $notes;
    }

    /**
     * One pass over an ability tree, collecting the two node-level signals.
     *
     * A dangling reference is a `targetBindingId` explicitly present and null: the parsers
     * write that shape on purpose for a bare pronoun ("it", "them", "from among them"),
     * expecting `SequenceEffectParser`'s antecedent pass to fill it. One that survives to the
     * artifact is an anaphora nothing could resolve — invisible to every other check, since
     * the node is structurally valid and carries no leftover text.
     *
     * @param mixed $node
     *
     * @return array{unparsed: list<string>, dangling: list<string>}
     */
    private function walk($node): array
    {
        if (is_array($node) && array_is_list($node)) {
            $unparsed = [];
            $dangling = [];
            foreach ($node as $child) {
                $found = $this->walk($child);
                $unparsed = [...$unparsed, ...$found['unparsed']];
                $dangling = [...$dangling, ...$found['dangling']];
            }

            return ['unparsed' => $unparsed, 'dangling' => $dangling];
        }

        if (!is_array($node)) {
            return ['unparsed' => [], 'dangling' => []];
        }

        $unparsed = [];
        $dangling = [];

        $context = $node['_unparsedContext'] ?? null;
        if (is_array($context) && $context !== []) {
            $unparsed[] = implode(' ', array_map('strval', $context));
        }

        if (array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null) {
            $dangling[] = (string) ($node['role'] ?? 'unknown');
        }

        foreach ($node as $key => $child) {
            if ($key === '_unparsedContext') {
                continue;
            }

            $found = $this->walk($child);
            $unparsed = [...$unparsed, ...$found['unparsed']];
            $dangling = [...$dangling, ...$found['dangling']];
        }

        return ['unparsed' => $unparsed, 'dangling' => $dangling];
    }

    /**
     * @param array<string, list<array{cardId: string, name: string, detail: string}>> $findings
     * @param list<string>                                                            $notes
     */
    private function render(string $format, string $dir, array $findings, int $limit, array $notes): string
    {
        if ($format === 'json') {
            return $this->json->encodeReadable([
                'directory' => $dir,
                'notes' => $notes,
                'totals' => array_map('count', $findings),
                'meanings' => array_intersect_key(self::MEANINGS, $findings),
                'findings' => array_map(
                    static fn (array $rows): array => array_slice($rows, 0, $limit),
                    $findings,
                ),
            ]);
        }

        if ($format === 'csv') {
            $lines = ['category,cardId,name,detail'];
            foreach ($findings as $category => $rows) {
                foreach (array_slice($rows, 0, $limit) as $row) {
                    $lines[] = implode(',', array_map($this->csvEscape(...), [
                        $category, $row['cardId'], $row['name'], $row['detail'],
                    ]));
                }
            }

            return implode("\n", $lines) . "\n";
        }

        return $this->renderMarkdown($findings, $limit, $notes);
    }

    /**
     * @param array<string, list<array{cardId: string, name: string, detail: string}>> $findings
     * @param list<string>                                                            $notes
     */
    private function renderMarkdown(array $findings, int $limit, array $notes): string
    {
        $totals = array_map('count', $findings);
        $report = "# CardAst — cas ignorés, abandonnés ou non résolus\n\n";
        $report .= sprintf(
            "> Généré par `app:riftbound:cards:report-gaps`. %d cas sur %d catégories.\n\n",
            array_sum($totals),
            count(array_filter($totals)),
        );

        foreach ($notes as $note) {
            $report .= sprintf("> **%s**\n\n", $note);
        }

        $report .= "| Catégorie | Cartes | Signification |\n|---|---|---|\n";
        foreach ($findings as $category => $rows) {
            $report .= sprintf("| `%s` | %d | %s |\n", $category, count($rows), self::MEANINGS[$category] ?? '');
        }

        foreach ($findings as $category => $rows) {
            if ($rows === []) {
                continue;
            }

            $report .= sprintf("\n## %s — %d\n\n", $category, count($rows));
            $report .= sprintf("%s\n\n", self::MEANINGS[$category] ?? '');
            $report .= "| Carte | Nom | Détail |\n|---|---|---|\n";
            foreach (array_slice($rows, 0, $limit) as $row) {
                $report .= sprintf(
                    "| `%s` | %s | %s |\n",
                    $row['cardId'],
                    $this->cell($row['name']),
                    $this->cell($row['detail']),
                );
            }

            if (count($rows) > $limit) {
                $report .= sprintf("\n_… et %d de plus (`--limit`)._\n", count($rows) - $limit);
            }
        }

        return $report;
    }

    private function emit(OutputInterface $output, string $report, mixed $outputPath): bool
    {
        if (!is_string($outputPath) || $outputPath === '') {
            $output->writeln($report);

            return true;
        }

        $dirName = \dirname($outputPath);
        if (!is_dir($dirName) && !@mkdir($dirName, 0775, true) && !is_dir($dirName)) {
            $output->writeln('<error>Cannot create output directory: ' . $dirName . '</error>');

            return false;
        }

        if (@file_put_contents($outputPath, $report) === false) {
            $output->writeln('<error>Failed to write report to: ' . $outputPath . '</error>');

            return false;
        }

        $output->writeln('Report written to: ' . $outputPath);

        return true;
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function decode(string $file): ?array
    {
        try {
            $data = $this->json->decode((string) file_get_contents($file));
        } catch (\Throwable) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    private function oneLine(string $value): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        return mb_strlen($value) <= 90 ? $value : mb_substr($value, 0, 89) . '…';
    }

    /** Pipes would break the surrounding Markdown table. */
    private function cell(string $value): string
    {
        return str_replace('|', '\\|', $this->oneLine($value));
    }

    private function csvEscape(string $value): string
    {
        $needsQuotes = str_contains($value, ',')
            || str_contains($value, '"')
            || str_contains($value, "\n")
            || str_contains($value, "\r");

        return $needsQuotes ? '"' . str_replace('"', '""', $value) . '"' : $value;
    }
}
