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

    /** Le rappel de règle que la carte imprime entre parenthèses. */
    private const REMINDER = '/\(([^)]+)\)/u';

    /** Where a discovered term lands, and what makes it impossible to mistake for a decision. */
    private const UNRESOLVED = 'UNRESOLVED';

    private const RULEBOOK = '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    /** `807. **Assault**` — le titre en gras d'une règle, qui est ce qui *définit* le terme. */
    private const RULE_TITLE = '/^(\d+(?:\.[0-9a-z]+)*)\.\s+\*\*(.+?)\*\*\s*$/mu';

    /**
     * Le renvoi que le règlement s'adresse à lui-même : `_See_ **_rule 807. Assault_**`.
     *
     * **Sans `\b`, et ce n'est pas un oubli** : le document écrit ses renvois en italique
     * markdown, donc `rule` y est précédé d'un `_`. Or `_` est un caractère de mot en PCRE,
     * si bien qu'un `\brule` ne trouve **aucun** des 201 renvois du règlement — la première
     * version de cette commande rendait `citedBy` vide partout, silencieusement.
     */
    private const RULE_CITATION = '/rule\s+(\d+(?:\.[0-9a-z]+)*)\./u';

    /**
     * Les champs que la commande **dérive**, et qu'elle a donc le droit de rafraîchir.
     *
     * C'est la seule ligne qui compte dans ce fichier, et elle est plus fine que le « on ne
     * touche jamais à une entrée existante » de la première version. Deux natures cohabitent
     * dans le dictionnaire :
     *
     * - **ce qu'un humain a jugé** — `category`, `defined`, `description`, `restrictions`,
     *   `modifies`, `aliases`. Une passe générée ne peut pas le savoir, donc elle n'y touche
     *   jamais. Même règle que `Card::$banned` et `card_legality`.
     * - **ce qui se relit du corpus et du règlement** — le rappel imprimé et les numéros de
     *   règle. Le figer serait pire que le rafraîchir : une carte réimprimée avec un rappel
     *   reformulé, ou un règlement renuméroté, laisserait le dictionnaire affirmer un texte
     *   que plus personne ne publie.
     *
     * Les seconds sont donc réécrits à chaque passage, et **seulement eux**.
     */
    private const DERIVED_FIELDS = ['printedReminder', 'reminderVariants', 'rules'];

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
                'reminder' => $this->describe($evidence['reminders'], $evidence['parametrized']) ?? '—',
                'variants' => \count($evidence['reminders']),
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

        if ($input->getOption('write')) {
            $io->success(sprintf(
                '%d terme(s) ajouté(s), champs dérivés rafraîchis sur les autres.',
                $this->append($unknown, $terms),
            ));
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
            ['Terme', 'Cartes', 'Param.', 'Déclaré dans', 'Var.', 'Rappel de règle imprimé'],
            array_map(static fn (array $r): array => [
                $r['term'],
                (string) $r['cards'],
                $r['parametrized'],
                $r['declaredIn'],
                (string) $r['variants'],
                mb_strimwidth($r['reminder'], 0, 62, '…'),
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

                $reminder = $this->reminder($text, $term);
                if ($reminder !== null) {
                    $terms[$term]['reminders'][$reminder] = ($terms[$term]['reminders'][$reminder] ?? 0) + 1;
                }
            }
        }

        foreach ($terms as $term => $evidence) {
            $terms[$term]['cards'] = array_values(array_unique($evidence['cards']));
            $terms[$term]['reminders'] ??= [];
            arsort($terms[$term]['reminders']);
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
    private function append(array $unknown, array $terms): int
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

        $rules = $this->rules();

        // Les entrées existantes gardent tout ce qu'un humain y a mis, et ne se voient
        // rafraîchir que les champs dérivés — voir `DERIVED_FIELDS`.
        foreach ($payload['keywords'] as $index => $entry) {
            if (!\is_array($entry) || !\is_string($entry['name'] ?? null)) {
                continue;
            }

            $evidence = $terms[$entry['name']] ?? null;
            $payload['keywords'][$index] = $this->withDerived(
                $entry,
                $evidence,
                $rules[mb_strtolower($entry['name'])] ?? null,
            );
        }

        $added = 0;
        foreach ($unknown as $term => $evidence) {
            $id = $this->identifier($term);
            if (isset($existing[$id])) {
                continue;
            }

            $payload['keywords'][] = $this->withDerived([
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
                'description' => $this->description($evidence),
            ], $evidence, $rules[mb_strtolower($term)] ?? null);
            $existing[$id] = true;
            ++$added;
        }

        file_put_contents($path, $this->encode($payload));

        return $added;
    }


    /**
     * Le rappel de règle que la carte imprime pour ce terme — **sa propre définition**.
     *
     * `[Assault 2] this turn. (+2 :rb_might: while it's an attacker.)` porte, entre
     * parenthèses, ce que le mot-clé *fait*. C'est la seule définition dont on dispose pour un
     * terme qu'aucun dictionnaire ne connaît, et elle vaut mieux que « trouvé sur 9 cartes » :
     * elle donne à celui qui classera le terme de quoi le classer.
     *
     * **L'association est stricte, parce qu'une association large serait fausse.** Le corpus
     * mélange les formes — 237 cartes collent le rappel au terme, 205 l'en séparent, 141 ont
     * plusieurs termes et plusieurs parenthèses. La règle retenue est la seule qui ne se
     * trompe pas sur ces dernières : **la parenthèse qui suit le terme avant tout autre
     * crochet**. Un second `[` avant la parenthèse veut dire que le rappel appartient à
     * l'autre mot-clé, et on ne renvoie rien plutôt que de l'attribuer au premier venu.
     *
     * Vérifié sur les mots-clés connus, où la réponse est contrôlable : `Hidden` donne **une
     * seule** formulation sur 42 cartes, `Tank` deux (`I`/`It` selon que le mot-clé est porté
     * ou accordé), `Assault` deux dont l'écart est instructif — les `+1` sont les cartes qui
     * écrivent `[Assault]` sans nombre, un X omis valant 1 (807.1.b.3).
     */
    private function reminder(string $text, string $term): ?string
    {
        $offset = 0;
        while (($start = mb_strpos($text, '[' . $term, $offset)) !== false) {
            $close = mb_strpos($text, ']', $start);
            if ($close === false) {
                return null;
            }

            $after = mb_substr($text, $close + 1);
            $bracket = mb_strpos($after, '[');
            if (preg_match(self::REMINDER, $after, $found, \PREG_OFFSET_CAPTURE) === 1
                && ($bracket === false || $found[0][1] < $bracket)) {
                return trim($found[1][0]);
            }

            $offset = $close + 1;
        }

        return null;
    }

    /**
     * Le rappel le plus fréquent, avec son paramètre remplacé par `N` quand le terme en porte
     * un — « +2 Might while I'm an attacker » devient « +N Might while I'm an attacker ».
     *
     * La substitution est **textuelle et bornée au nombre observé**, donc elle peut en théorie
     * toucher un chiffre présent pour une autre raison. C'est assumé : le décompte des
     * formulations voyage avec la description, donc un lecteur voit toujours combien de
     * variantes existaient et n'a jamais que cette phrase-ci comme source.
     *
     * @param array<string, int> $reminders formulation => occurrences, déjà triées
     */
    private function describe(array $reminders, bool $parametrized): ?string
    {
        if ($reminders === []) {
            return null;
        }

        $best = (string) array_key_first($reminders);
        if ($parametrized && preg_match('/(?<![\d])(\d+)/u', $best, $number) === 1) {
            $best = (string) preg_replace('/(?<![\d])' . $number[1] . '(?![\d])/u', 'N', $best, 1);
        }

        return $best;
    }


    /**
     * Ce qu'on sait du terme, et **d'où on le sait** : le rappel que la carte imprime, le
     * nombre de formulations rencontrées, et les cartes qui l'ont fourni.
     *
     * Le décompte des variantes voyage avec la phrase, délibérément. `Hidden` n'en a qu'une
     * sur 42 cartes et sa description est donc sûre ; `Empower` en a 24, parce que chaque
     * carte y écrit son propre coût, et une description choisie parmi 24 sans le dire ferait
     * passer une formulation pour la définition.
     *
     * @param array{cards: list<string>, parametrized: bool, reminders: array<string, int>} $evidence
     */
    private function description(array $evidence): string
    {
        $reminder = $this->describe($evidence['reminders'], $evidence['parametrized']);
        $provenance = sprintf(
            'Découvert par riftbound:keywords:discover sur %d carte(s) — ex. %s. '
            . 'Non classé : `defined: false` dit que personne ne l’a encore lu contre le règlement, '
            . 'et rien ne doit s’appuyer dessus tant que c’est le cas.',
            \count($evidence['cards']),
            implode(', ', \array_slice($evidence['cards'], 0, 3)),
        );

        if ($reminder === null) {
            return 'Aucun rappel de règle imprimé à côté du terme. ' . $provenance;
        }

        return sprintf(
            'Rappel imprimé par la carte : « %s »%s. %s',
            $reminder,
            \count($evidence['reminders']) > 1
                ? sprintf(' (la plus fréquente de %d formulations)', \count($evidence['reminders']))
                : '',
            $provenance,
        );
    }


    /**
     * Les numéros de règle d'un terme : celle qui le **définit**, et celles qui la **citent**.
     *
     * C'est ce qui évite l'aller-retour entre le dictionnaire et un règlement de 2 484 lignes.
     * Les deux se dérivent de la structure du document et d'elle seule :
     *
     * - **définit** — la règle dont le titre en gras *est* le terme : `807. **Assault**`.
     *   Le règlement réserve cette forme aux définitions, donc il n'y a rien à interpréter.
     * - **citée par** — les règles dont le texte porte un renvoi `rule 807.` vers elle. Le
     *   règlement s'adresse ces renvois à lui-même (`_See_ **_rule 807. Assault_**`), donc on
     *   les suit au lieu de chercher le mot dans la prose : « assault » apparaît dans des
     *   phrases qui ne parlent pas du mot-clé, un renvoi numéroté ne se trompe jamais.
     *
     * Les sous-règles de la définition (`807.1`, `807.1.b.3`…) ne sont pas listées : elles
     * sont sous le numéro qui les porte, et les énumérer ferait une liste de trente entrées
     * là où « 807 » suffit à y mener.
     *
     * **`defines` est une liste, et il le faut** : le règlement définit `Empower` deux fois —
     * `441. **Empower**` l'action de jeu, `827. **Empower**` le mot-clé. Le premier passage de
     * cette commande n'en gardait qu'un, le premier rencontré, donc l'action ; le dictionnaire
     * des **mots-clés** aurait renvoyé vers la mauvaise règle. Cette dualité est exactement ce
     * qui a fait confondre les deux plus tôt, et l'écrire toute entière est ce qui évite de la
     * reconstituer à chaque fois.
     *
     * @return array<string, array{defines: list<string>, citedBy: list<string>}>
     */
    private function rules(): array
    {
        $document = (string) @file_get_contents($this->projectDir . self::RULEBOOK);
        if ($document === '') {
            return [];
        }

        $defines = [];
        if (preg_match_all(self::RULE_TITLE, $document, $titles, \PREG_SET_ORDER) > 0) {
            foreach ($titles as $title) {
                $defines[mb_strtolower(trim($title[2]))][] = $title[1];
            }
        }

        $citedBy = [];
        foreach (explode("\n", $document) as $line) {
            if (preg_match('/^(\d+(?:\.[0-9a-z]+)*)\.\s/u', $line, $source) !== 1) {
                continue;
            }

            if (preg_match_all(self::RULE_CITATION, $line, $cited) === 0) {
                continue;
            }

            foreach ($cited[1] as $target) {
                // Une règle qui se cite elle-même ou cite sa propre section n'apprend rien.
                if (!str_starts_with($source[1], $target)) {
                    $citedBy[$target][$source[1]] = true;
                }
            }
        }

        $rules = [];
        foreach ($defines as $term => $numbers) {
            $numbers = array_values(array_unique($numbers));

            $cited = [];
            foreach ($numbers as $number) {
                $cited = [...$cited, ...array_keys($citedBy[$number] ?? [])];
            }

            $cited = array_values(array_unique($cited));
            sort($cited);
            $rules[$term] = ['defines' => $numbers, 'citedBy' => $cited];
        }

        return $rules;
    }

    /**
     * Une entrée avec ses seuls champs dérivés réécrits.
     *
     * `$evidence` nul veut dire « le corpus ne porte plus ce terme » : le rappel passe à
     * `null` au lieu de rester figé sur un texte que plus aucune carte n'imprime. Un mot-clé
     * qui disparaît d'un corpus est une information, pas une raison de garder l'ancienne.
     *
     * @param array<string, mixed>                                                              $entry
     * @param array{cards: list<string>, parametrized: bool, reminders: array<string, int>}|null $evidence
     * @param array{defines: list<string>, citedBy: list<string>}|null                             $rules
     *
     * @return array<string, mixed>
     */
    private function withDerived(array $entry, ?array $evidence, ?array $rules): array
    {
        $entry['printedReminder'] = $evidence === null
            ? null
            : $this->describe($evidence['reminders'], $evidence['parametrized']);
        $entry['reminderVariants'] = $evidence === null ? 0 : \count($evidence['reminders']);
        $entry['rules'] = $rules ?? ['defines' => [], 'citedBy' => []];

        return $entry;
    }


    /**
     * Le fichier ré-encodé **à son indentation d'origine**, deux espaces.
     *
     * `JSON_PRETTY_PRINT` en pose quatre et ne se règle pas. Écrire tel quel produisait un
     * diff de 636 insertions et 480 suppressions pour l'ajout de trois champs : un diff que
     * personne ne relit est un diff où n'importe quoi passe, et ce fichier est justement
     * celui dont on veut voir bouger la moindre ligne.
     *
     * @param array<string, mixed> $payload
     */
    private function encode(array $payload): string
    {
        $json = (string) json_encode(
            $payload,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE,
        );

        return preg_replace_callback(
            '/^ +/m',
            static fn (array $match): string => str_repeat(' ', (int) (\strlen($match[0]) / 2)),
            $json,
        ) . "\n";
    }

    /** `Quick-Draw` => `quick_draw`, la convention déjà en place dans le dictionnaire. */
    private function identifier(string $term): string
    {
        return mb_strtolower(str_replace([' ', '-'], '_', $term));
    }
}
