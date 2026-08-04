<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:keywords:discover` — every bracketed term the corpus writes, and
 * which of them no dictionary knows.
 *
 * **A new set arrives with new keywords, and nothing announced them.** `Empower` and
 * `Empowered` came with Vendetta; they were added by hand, and the only reason we know that
 * worked is that somebody looked. This command removes the looking: it reads every card's
 * printed text, pulls out every `[Term]`, and reports the ones no closed vocabulary declares.
 *
 * ```bash
 * php bin/console riftbound:keywords:discover              # report only, writes nothing
 * php bin/console riftbound:keywords:discover --write      # append the unknown ones
 * make keywords-discover
 * ```
 *
 * **It never touches an existing entry.** Discovered terms are *appended* with
 * `defined: false` and `category: UNRESOLVED`, carrying the evidence that found them — how
 * many cards, and three of their ids. A human then classifies them; nothing here guesses what
 * a keyword does, and nothing here can silently rewrite what a human already decided. That is
 * the same rule the card and deck importers follow for `Card::$banned` and `card_legality`:
 * a generated pass may add, never overwrite a hand-curated field.
 *
 * ## Three dictionaries are consulted, not one
 *
 * A bracketed term is not necessarily a keyword. `[Burn 1]`, `[Stun]`, `[Buff]`, `[Add]` and
 * `[Predict]` are **game actions** (rules 440, 423, 426, 429, 436) and live in
 * `EffectDictionary`; `EventDictionary` holds the triggers. Reporting them as "missing
 * keywords" would send someone to add a duplicate under the wrong category — which is exactly
 * the mistake `riftbound:kpi:coverage` made in its own first version by auditing one
 * dictionary out of three.
 *
 * So a term counts as **known** when *any* of the three declares it, and the report says which
 * one. Only terms known nowhere are candidates.
 *
 * ## What is deliberately not a term
 *
 * - `[>]` and `[>>]` — the **dependent-ability marker** (rule 828.1.a writes an Empowered
 *   Ability as `[Empowered][>] [Text]`). Punctuation of the card layout, on 94 cards.
 * - `[NO TEXT]` — the placeholder for a card with no rules text, on the 6 rune cards of
 *   Vendetta.
 *
 * Both are excluded by name rather than by a shape rule, because both are *layout*, and a
 * shape rule broad enough to catch them would eventually catch a real keyword.
 *
 * ## The numeric parameter is stripped, and that is the point
 *
 * `[Shield 2]`, `[Burn 1]` and `[Assault 4]` are one keyword each, not three. The trailing
 * number is the keyword's parameter (rules 807.1.b, 814.1.b), so it is removed before
 * matching and recorded as `parameters: ["number"]` on a discovered entry — which is already
 * how `KeywordDictionary` describes the parametrized ones it knows.
 */
#[AsCommand(
    name: 'riftbound:keywords:discover',
    description: 'Extracts every bracketed term from the card corpus and appends the unknown ones',
)]
final class RiftboundDiscoverKeywordsCommand extends Command
{
    private const CARDS = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
    private const KNOWLEDGE = '/src/Plugin/Riftbound/Resources/Knowledge';

    /** The three vocabularies that may already declare a term, and the key of their list. */
    private const DICTIONARIES = [
        'KeywordDictionary' => 'keywords',
        'EffectDictionary' => 'effects',
        'EventDictionary' => 'events',
    ];

    /** Layout, not vocabulary — see the class docblock. */
    private const NOT_TERMS = ['>', '>>', 'NO TEXT'];

    /** Every `[...]` of a card's printed text. */
    private const BRACKETED = '/\[([^\]]+)\]/u';

    /** A trailing keyword parameter: `[Shield 2]` is Shield, not "Shield 2". */
    private const PARAMETER = '/\s+\d+$/u';

    /** Where a discovered term lands, and what makes it impossible to mistake for a decision. */
    private const UNRESOLVED = 'UNRESOLVED';

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('write', null, InputOption::VALUE_NONE, 'Append the unknown terms to KeywordDictionary.json')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table')
            ->addOption('fail-on-unknown', null, InputOption::VALUE_NONE, 'Exit non-zero when a term is declared nowhere')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $terms = $this->terms();
        if ($terms === []) {
            $io->error('Aucun terme entre crochets — le corpus est-il lisible ?');

            return Command::FAILURE;
        }

        $known = $this->known();
        $unknown = [];
        $rows = [];
        foreach ($terms as $term => $evidence) {
            $source = $known[mb_strtolower($term)] ?? null;
            if ($source === null) {
                $unknown[$term] = $evidence;
            }

            $rows[] = [
                'term' => $term,
                'cards' => \count($evidence['cards']),
                'parametrized' => $evidence['parametrized'] ? 'oui' : 'non',
                'declaredIn' => $source ?? '—',
                'sample' => implode(', ', \array_slice($evidence['cards'], 0, 3)),
            ];
        }

        if ($input->getOption('format') === 'json') {
            $output->writeln((string) json_encode(
                ['terms' => $rows, 'unknown' => array_keys($unknown)],
                \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE,
            ));
        } else {
            $this->report($io, $rows, $unknown, (bool) $input->getOption('write'));
        }

        if ($unknown !== [] && $input->getOption('write')) {
            $io->success(sprintf('%d terme(s) ajouté(s) à KeywordDictionary.json.', $this->append($unknown)));
        }

        return $unknown !== [] && $input->getOption('fail-on-unknown')
            ? Command::FAILURE
            : Command::SUCCESS;
    }

    /**
     * @param list<array{term: string, cards: int, parametrized: string, declaredIn: string, sample: string}> $rows
     * @param array<string, array{cards: list<string>, parametrized: bool}>                                   $unknown
     */
    private function report(SymfonyStyle $io, array $rows, array $unknown, bool $write): void
    {
        $io->table(
            ['Terme', 'Cartes', 'Paramétré', 'Déclaré dans', 'Exemples'],
            array_map(static fn (array $r): array => [
                $r['term'],
                (string) $r['cards'],
                $r['parametrized'],
                $r['declaredIn'],
                $r['sample'],
            ], $rows),
        );

        $io->writeln(sprintf(
            "\n%d terme(s) entre crochets dans le corpus, %s.",
            \count($rows),
            $unknown === []
                ? '<info>tous déclarés</info>'
                : sprintf('<comment>%d déclaré(s) nulle part</comment> : %s', \count($unknown), implode(', ', array_keys($unknown))),
        ));

        if ($unknown !== [] && !$write) {
            $io->note('Relancer avec --write pour les ajouter en `defined: false`, `category: UNRESOLVED`.');
        }
    }

    /**
     * Chaque terme entre crochets du corpus, avec de quoi le juger.
     *
     * @return array<string, array{cards: list<string>, parametrized: bool}>
     */
    private function terms(): array
    {
        $payload = json_decode((string) file_get_contents($this->projectDir . self::CARDS), true);
        if (!\is_array($payload)) {
            return [];
        }

        $terms = [];
        foreach ($payload as $card) {
            if (!\is_array($card)) {
                continue;
            }

            $rules = \is_array($card['rules'] ?? null) ? $card['rules'] : [];
            $text = (string) ($rules['text'] ?? '');
            if ($text === '' || preg_match_all(self::BRACKETED, $text, $matches) === 0) {
                continue;
            }

            foreach ($matches[1] as $raw) {
                $term = trim(preg_replace(self::PARAMETER, '', $raw) ?? $raw);
                if ($term === '' || \in_array($term, self::NOT_TERMS, true)) {
                    continue;
                }

                $terms[$term]['cards'][] = (string) ($card['id'] ?? '');
                $terms[$term]['parametrized'] = ($terms[$term]['parametrized'] ?? false) || $term !== trim($raw);
            }
        }

        foreach ($terms as $term => $evidence) {
            $terms[$term]['cards'] = array_values(array_unique($evidence['cards']));
        }

        ksort($terms);

        return $terms;
    }

    /**
     * Terme en minuscules => le dictionnaire qui le déclare.
     *
     * Les identifiants, les noms **et** les alias sont indexés : `Quick-Draw` s'écrit
     * `quick_draw` en identifiant, et ne serait pas reconnu par son seul id.
     *
     * @return array<string, string>
     */
    private function known(): array
    {
        $known = [];
        foreach (self::DICTIONARIES as $file => $key) {
            $path = sprintf('%s%s/%s.json', $this->projectDir, self::KNOWLEDGE, $file);
            $payload = json_decode((string) file_get_contents($path), true);
            if (!\is_array($payload) || !\is_array($payload[$key] ?? null)) {
                continue;
            }

            foreach ($payload[$key] as $entry) {
                if (!\is_array($entry)) {
                    continue;
                }

                $labels = [$entry['id'] ?? null, $entry['name'] ?? null, ...($entry['aliases'] ?? [])];
                foreach ($labels as $label) {
                    if (\is_string($label) && $label !== '') {
                        $known[mb_strtolower($label)] ??= str_replace('Dictionary', '', $file);
                    }
                }
            }
        }

        return $known;
    }

    /**
     * Ajoute les termes inconnus, **sans jamais toucher à une entrée existante**.
     *
     * L'écriture relit le fichier, filtre une seconde fois sur les identifiants déjà présents
     * et n'ajoute qu'à la fin. `version` n'est pas touché : la **forme** du fichier ne change
     * pas, seul son contenu grandit, et bouger un numéro de version qui ne décrit pas ça
     * ferait mentir le seul champ dont on attend qu'il dise la forme.
     *
     * @param array<string, array{cards: list<string>, parametrized: bool}> $unknown
     */
    private function append(array $unknown): int
    {
        $path = sprintf('%s%s/KeywordDictionary.json', $this->projectDir, self::KNOWLEDGE);
        $payload = json_decode((string) file_get_contents($path), true);
        \assert(\is_array($payload) && \is_array($payload['keywords']));

        $existing = [];
        foreach ($payload['keywords'] as $entry) {
            if (\is_array($entry) && \is_string($entry['id'] ?? null)) {
                $existing[$entry['id']] = true;
            }
        }

        $added = 0;
        foreach ($unknown as $term => $evidence) {
            $id = $this->identifier($term);
            if (isset($existing[$id])) {
                continue;
            }

            $payload['keywords'][] = [
                'id' => $id,
                'name' => $term,
                'defined' => false,
                'category' => self::UNRESOLVED,
                'rawCategory' => null,
                'aliases' => [],
                'parameters' => $evidence['parametrized'] ? ['number'] : [],
                'duration' => null,
                'restrictions' => [],
                'modifies' => [],
                'description' => sprintf(
                    'Découvert par riftbound:keywords:discover sur %d carte(s) — ex. %s. '
                    . 'Non classé : `defined: false` dit que personne ne l’a encore lu contre le règlement, '
                    . 'et rien ne doit s’appuyer dessus tant que c’est le cas.',
                    \count($evidence['cards']),
                    implode(', ', \array_slice($evidence['cards'], 0, 3)),
                ),
            ];
            $existing[$id] = true;
            ++$added;
        }

        file_put_contents(
            $path,
            json_encode($payload, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . "\n",
        );

        return $added;
    }

    /** `Quick-Draw` => `quick_draw`, la convention déjà en place dans le dictionnaire. */
    private function identifier(string $term): string
    {
        return mb_strtolower(str_replace([' ', '-'], '_', $term));
    }
}
