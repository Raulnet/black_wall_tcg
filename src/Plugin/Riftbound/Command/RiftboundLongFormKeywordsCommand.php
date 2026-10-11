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
 * `php bin/console riftbound:keywords:long-forms` — les cartes qui écrivent en toutes lettres
 * ce qu'un mot-clef dit entre parenthèses.
 *
 * **C'est le JUMEAU de `riftbound:keywords:discover`, et le second garde d'entrée du
 * vocabulaire.** Le premier répond à « *un set arrive avec de nouveaux mots-clefs et rien ne
 * les annonce* » ; celui-ci répond au cas symétrique, qui n'était annoncé par rien non plus :
 * **un set arrive avec un mot-clef qui REBAPTISE une forme longue déjà imprimée**. Trois sets
 * ont précédé le mot-clef que le quatrième a introduit, et leurs cartes écrivent la définition
 * mot pour mot sans porter le crochet.
 *
 * ```bash
 * php bin/console riftbound:keywords:long-forms
 * php bin/console riftbound:keywords:long-forms --format=json
 * make keywords-long-forms
 * ```
 *
 * **Il n'y a pas de `--write`, et c'est la différence qui compte avec son jumeau.** `discover`
 * a quelque chose à écrire — une entrée de dictionnaire pour un terme que personne n'a encore
 * classé. Ici, le terme est **déjà** au dictionnaire : ce qui manque est que la GRAMMAIRE lise
 * la forme longue comme le mot-clef, et une grammaire ne s'écrit pas depuis une commande.
 *
 * ## Ce que la règle décide, et ce que ce relevé en tire
 *
 * ```
 * 135.2.d.3. The presence, absence, or exact wording of reminder text has no effect on game
 *            function.
 * 441.1.     Burning is the act of moving cards from the top of a player's Main Deck to their
 *            trash.
 * 441.2.     This action is formatted as "Burn X."
 * ```
 *
 * La 441.1 définit l'acte, la 441.2 la forme. **Décision Raulnet du 2026-09-05 : la définition
 * l'emporte sur la forme** — un texte qui égale la définition d'un mot-clef *est* ce mot-clef
 * (ADR 0046). Ce relevé est ce qui rend la décision applicable : il dit **où** le corpus écrit
 * une définition sans son crochet.
 *
 * ## Le rappel imprimé EST la définition, donc c'est lui qu'on cherche
 *
 * On ne part pas du règlement mais du **corpus** : chaque `[Mot-clef N] (…)` publie, entre
 * parenthèses, ce que le mot-clef fait. C'est la même extraction que `discover` (`reminder()`,
 * la parenthèse qui suit le terme avant tout autre crochet), et elle est déjà éprouvée sur les
 * 30 termes que le corpus imprime. Chaque **variante** attestée compte : `[Predict]` n'a pas
 * le même rappel à 1 et à 2 cartes, et c'est la seconde formulation qui décrit la 437 en
 * entier.
 *
 * ## Trois gardes, et chacun cite sa règle — sans eux le relevé rend 500 lignes de bruit
 *
 * Mesuré le 2026-09-05 : la recherche nue rend **plus de 500** couples (mot-clef, carte), dont
 * aucun n'est une forme longue. Les trois gardes le ramènent à **six**, et aucun n'est un
 * seuil : chacun est une phrase de règle.
 *
 * 1. **135.2.d.3 — un rappel n'est pas un énoncé de règle.** La recherche porte sur le texte
 *    **hors parenthèses**. Sans ce garde, `Rune Prison` (« *Stun a unit. (It doesn't deal
 *    combat damage this turn.)* ») se déclare forme longue de `[Stun]` en citant… le rappel de
 *    `[Stun]` qu'elle imprime elle-même. À lui seul il retire 29 des 32 lignes restantes.
 * 2. **Une carte qui NOMME le mot-clef le porte.** `Laurent Bladekeeper` écrit « *Ganking (I
 *    can move from battlefield to battlefield.)* » **sans crochets** : ce n'est pas une forme
 *    longue, c'est le mot-clef imprimé sans sa ponctuation. Le garde lit le **nom**, jamais le
 *    seul `[…]`.
 * 3. **Une définition est CLOSE.** Un texte qui fait quelque chose que la définition ne
 *    contient pas n'est pas cette définition — « *la 437 ne pioche pas* ». Le garde compare le
 *    vocabulaire **fermé** du `Lexicon` (les catégories `ACTION` et `ZONE`, canonicalisées) de
 *    la ligne à celui du rappel : une action ou une zone de plus, et la ligne est écartée.
 *    C'est lui qui sépare `The Candlelit Sanctum` (regarde, recycle, repose — rien d'autre) de
 *    `Stacked Deck` (`ZONE:hand`) et d'`Ivern, Nurturer` (`ACTION:draw`, `ACTION:reveal`).
 *
 * **Le garde n° 3 ne compte pas des mots, il compare deux ensembles fermés.** C'est ce qui le
 * distingue d'un score de ressemblance : il n'a aucun réglage, et une entrante qui ajouterait
 * une action au `Lexicon` le rendrait plus fin sans qu'on y touche.
 *
 * ## Sa PORTÉE est bornée, et le dire évite de lire « 0 » comme « rien »
 *
 * Ce relevé ne voit que les mécaniques dont **le corpus imprime un rappel**. Les actions de
 * jeu des 408-447 que le corpus n'écrit jamais entre crochets (`Draw`, `Kill`, `Recycle`…)
 * n'ont aucun rappel à comparer : elles sont listées à part, comme **hors de portée**, et un
 * « 0 » sur l'une d'elles ne veut pas dire qu'elle n'a pas de forme longue — il veut dire que
 * personne ne l'a cherchée. Elles n'ont d'ailleurs pas le même souci : personne ne les a
 * **rebaptisées**, et un vocabulaire fermé les range déjà.
 */
#[AsCommand(
    name: 'riftbound:keywords:long-forms',
    description: 'Les cartes qui écrivent la définition d’un mot-clef sans porter le mot-clef',
)]
final class RiftboundLongFormKeywordsCommand extends Command
{
    private const CARDS = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
    private const LEXICON = '/src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json';
    private const RULEBOOK = '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    /** Chaque `[...]` du texte imprimé — même extraction que `keywords:discover`. */
    private const BRACKETED = '/\[([^\]]+)\]/u';

    /** `[Shield 2]` est Shield, pas « Shield 2 ». */
    private const PARAMETER = '/\s+\d+$/u';

    /** Le rappel de règle que la carte imprime entre parenthèses. */
    private const REMINDER = '/\(([^)]+)\)/u';

    /** De la mise en page, pas du vocabulaire — voir `keywords:discover`. */
    private const NOT_TERMS = ['>', '>>', 'NO TEXT'];

    /**
     * `807. **Assault**` — le titre en gras d'une règle, qui est ce qui *définit* le terme.
     *
     * **`[^*]+` et non `.+?`, et ce n'est pas un détail de style** : le règlement met du gras
     * au milieu de sa prose, et `430.1. **Adding** is a **Limited Action.**` se termine par
     * `**` comme un titre. Avec un motif paresseux, cette ligne rend le « nom »
     * `Adding** is a **Limited Action.` — mesuré : **77 fausses têtes** dans la liste des
     * actions au premier passage. Refuser l'astérisque dans le nom est le même choix que
     * `tools/rules/riftbound/index-rulebook.py`, qui l'a payé une fois.
     *
     * **Le numéro est un ENTIER nu** : une définition est une règle de tête, jamais une
     * sous-règle. `441.` définit `Burn`, `441.2.` décrit sa forme.
     */
    private const RULE_TITLE = '/^(\d+)\.\s+\*\*([^*]+)\*\*\s*$/mu';

    /**
     * Les **Game Actions** du règlement, dont la portée de ce relevé s'arrête aux mécaniques
     * qui impriment un rappel. 408 ouvre la famille, 447 la referme.
     */
    private const ACTIONS_FROM = 408;
    private const ACTIONS_TO = 447;

    /**
     * Les catégories du `Lexicon` qui décident si deux textes font la **même** chose.
     *
     * `ACTION` et `ZONE` et rien d'autre : ce sont les deux seules dont une valeur de plus
     * change ce qu'un texte FAIT. Un `DETERMINER` ou un `MODIFIER` de plus le nuance
     * (« *one or both* » contre « *any number* ») sans rien faire de neuf, et les compter
     * écarterait `The Candlelit Sanctum` pour une différence de style.
     */
    private const DECIDING = ['ACTION', 'ZONE'];

    /** Un nombre écrit en toutes lettres : le corpus mélange « 2 » et « two ». */
    private const NUMBER_WORDS = [
        'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5',
    ];

    /**
     * Une phrase plus courte n'identifie rien.
     *
     * « *Get the effect.* » est le rappel de trois mots-clefs différents ; la retenir ferait
     * de chaque carte qui l'écrit une forme longue des trois. Le seuil ne règle pas la
     * sensibilité du relevé — il refuse une phrase qui n'est pas une définition.
     */
    private const SHORTEST_PHRASE = 5;

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table ou json', 'table')
            ->addOption('fail-on-find', null, InputOption::VALUE_NONE, 'Sort en échec dès qu’une forme longue est trouvée')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $cards = $this->cards();
        if ($cards === []) {
            $io->error('Aucune carte — le corpus est-il lisible ?');

            return Command::FAILURE;
        }

        $findings = $this->findings($cards);
        $outOfScope = $this->outOfScope($cards);

        if ($input->getOption('format') === 'json') {
            $output->writeln((string) json_encode(
                ['longForms' => $findings, 'outOfScope' => $outOfScope],
                \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
            ));
        } else {
            $this->report($io, $findings, $outOfScope);
        }

        return $findings !== [] && $input->getOption('fail-on-find')
            ? Command::FAILURE
            : Command::SUCCESS;
    }

    /**
     * @param list<array{keyword: string, rule: string, card: string, name: string, phrase: string}> $findings
     * @param list<string>                                                                           $outOfScope
     */
    private function report(SymfonyStyle $io, array $findings, array $outOfScope): void
    {
        $io->title('Les formes longues d’un mot-clef');

        if ($findings === []) {
            $io->success('Aucune carte n’écrit la définition d’un mot-clef sans le porter.');
        } else {
            $io->table(
                ['Mot-clef', 'Règle', 'Carte', 'Nom', 'Phrase du rappel'],
                array_map(static fn (array $f): array => [
                    $f['keyword'],
                    $f['rule'],
                    $f['card'],
                    $f['name'],
                    mb_strimwidth($f['phrase'], 0, 58, '…'),
                ], $findings),
            );

            $mechanics = \count(array_unique(array_column($findings, 'keyword')));
            $names = \count(array_unique(array_column($findings, 'name')));
            $io->writeln(sprintf(
                "\n<comment>%d mécanique(s), %d carte(s), %d artefact(s)</comment> — chacune écrit la "
                . 'définition et ne porte pas le crochet.',
                $mechanics,
                $names,
                \count($findings),
            ));
        }

        $io->section('Hors de portée — aucun rappel imprimé à comparer');
        $io->writeln(sprintf(
            '%d action(s) de jeu des %d-%d que le corpus n’écrit jamais entre crochets : %s.',
            \count($outOfScope),
            self::ACTIONS_FROM,
            self::ACTIONS_TO,
            implode(', ', $outOfScope),
        ));
        $io->writeln(
            'Un « 0 » sur l’une d’elles dit que <comment>personne ne l’a cherchée</comment>, '
            . 'jamais qu’elle n’a pas de forme longue.',
        );
    }

    /**
     * Les formes longues, triées par mot-clef puis par identifiant de carte.
     *
     * @param list<array{id: string, name: string, text: string}> $cards
     *
     * @return list<array{keyword: string, rule: string, card: string, name: string, phrase: string}>
     */
    private function findings(array $cards): array
    {
        $rules = $this->definingRules();
        $lexicon = $this->lexicon();
        $findings = [];

        foreach ($this->reminders($cards) as $term => $reminders) {
            $phrases = $this->phrases($reminders, $lexicon);
            if ($phrases === []) {
                continue;
            }

            foreach ($cards as $card) {
                // Garde n° 2 — une carte qui NOMME le mot-clef le porte, crochets ou non.
                if (preg_match('/\b' . preg_quote(mb_strtolower($term), '/') . '\b/u', mb_strtolower($card['text'])) === 1) {
                    continue;
                }

                $phrase = $this->matches($card['text'], $phrases, $lexicon);
                if ($phrase === null) {
                    continue;
                }

                $findings[] = [
                    'keyword' => $term,
                    'rule' => $rules[mb_strtolower($term)] ?? '—',
                    'card' => $card['id'],
                    'name' => $card['name'],
                    'phrase' => $phrase,
                ];
            }
        }

        usort($findings, static fn (array $a, array $b): int => [$a['keyword'], $a['card']] <=> [$b['keyword'], $b['card']]);

        return $findings;
    }

    /**
     * La phrase de rappel qu'une carte écrit **hors de ses parenthèses** et sans rien faire de
     * plus, ou `null`.
     *
     * **Ce qui est rendu est la phrase NORMALISÉE, paramètre en `N`** — la stance du
     * `printedReminder` de `keywords:discover`, et pour la même raison. `[Burn]` imprime
     * « *the top card* », « *the top 2 cards* » et « *the top 3 cards* » selon la carte : en
     * publier une ferait affirmer un nombre que la carte trouvée n'écrit pas, et c'est le
     * paramètre qui varie, jamais la définition.
     *
     * La recherche est **ligne à ligne**, parce que c'est la maille d'une capacité imprimée :
     * `Caitlyn, Patrolling` écrit la définition de `[Backline]` sur sa première ligne et une
     * activation qui inflige des dégâts sur la seconde. Comparer le vocabulaire de la carte
     * entière la ferait échouer sur une capacité qui n'a rien à voir.
     *
     * @param array<string, array<string, true>>            $phrases phrase normalisée => vocabulaire de sa variante
     * @param list<array{alias: string, canonical: string}> $lexicon
     */
    private function matches(string $text, array $phrases, array $lexicon): ?string
    {
        foreach (explode("\n", $text) as $line) {
            // Garde n° 1 — 135.2.d.3 : un rappel n'a aucune fonction de jeu.
            $body = (string) preg_replace(self::REMINDER, ' ', $line);
            $sentences = array_map(
                fn (string $sentence): string => ' ' . $this->normalize($sentence) . ' ',
                preg_split('/(?<=[.!?])\s+/u', $body) ?: [],
            );

            foreach ($phrases as $needle => $vocabulary) {
                // Garde n° 4 — la définition CLÔT sa phrase (import du 2026-10-11) : `Jarvan IV, Royal
                // Heir` (rad-133-167) imprime `[Assault]` avec « *+1 [M] while I'm attacking* », et
                // « *I have +2 [M] while I'm attacking WITH ANOTHER UNIT* » (`Crimson Pigeons`,
                // unl-154-219) contenait la phrase sans qu'aucun mot de la condition ne soit du lexique
                // décisif — la garde n° 3 ne la voyait pas. Ce qui suit la définition dans SA phrase
                // est une condition de plus, donc pas la définition ; ce qui la précède (« *When you
                // conquer here,* », `Minefield`, `The Candlelit Sanctum`) est un déclencheur, et la
                // garde n° 3 continue d'en juger le vocabulaire.
                $closes = false;
                foreach ($sentences as $sentence) {
                    if (str_ends_with($sentence, ' ' . $needle . ' ')) {
                        $closes = true;
                        break;
                    }
                }
                if (!$closes) {
                    continue;
                }

                // Garde n° 3 — une définition est close : rien d'autre ne doit se produire.
                if (array_diff_key($this->vocabulary($body, $lexicon), $vocabulary) === []) {
                    return $needle;
                }
            }
        }

        return null;
    }

    /**
     * Les phrases cherchables d'un mot-clef : chaque phrase de chaque **variante** attestée,
     * avec le vocabulaire fermé de la variante **entière**.
     *
     * Le vocabulaire est celui de la variante et non de la phrase, parce qu'une définition en
     * trois phrases décrit **un** acte : `[Predict 2]` regarde, recycle et repose, et exiger
     * qu'une carte n'écrive que ce que la première phrase contient interdirait les deux autres.
     *
     * **Une phrase normalisée peut venir de DEUX variantes** — « *the top 2 cards* » et « *the
     * top 5 cards* » sont la même une fois le paramètre en `N`. Le vocabulaire retenu est alors
     * l'**union** des deux, parce que c'est le même acte à deux valeurs de X : garder le
     * premier rencontré ferait dépendre le verdict de l'ordre du corpus.
     *
     * @param array<string, int>                            $reminders
     * @param list<array{alias: string, canonical: string}> $lexicon
     *
     * @return array<string, array<string, true>>
     */
    private function phrases(array $reminders, array $lexicon): array
    {
        $phrases = [];
        foreach (array_keys($reminders) as $reminder) {
            $vocabulary = $this->vocabulary($reminder, $lexicon);
            foreach (preg_split('/(?<=[.!?])\s+/u', $reminder) ?: [] as $sentence) {
                $needle = $this->normalize($sentence);
                if (\count(explode(' ', $needle)) >= self::SHORTEST_PHRASE) {
                    $phrases[$needle] = ($phrases[$needle] ?? []) + $vocabulary;
                }
            }
        }

        ksort($phrases);

        return $phrases;
    }

    /**
     * Chaque terme entre crochets du corpus et les rappels que les cartes lui impriment.
     *
     * @param list<array{id: string, name: string, text: string}> $cards
     *
     * @return array<string, array<string, int>>
     */
    private function reminders(array $cards): array
    {
        $reminders = [];
        foreach ($cards as $card) {
            foreach ($this->terms($card['text']) as $term) {
                $reminders[$term] ??= [];
                $reminder = $this->reminderFor($card['text'], $term);
                if ($reminder !== null) {
                    $reminders[$term][$reminder] = ($reminders[$term][$reminder] ?? 0) + 1;
                }
            }
        }

        ksort($reminders);

        return $reminders;
    }

    /**
     * Les termes entre crochets d'un texte, paramètre retiré.
     *
     * @return list<string>
     */
    private function terms(string $text): array
    {
        if (preg_match_all(self::BRACKETED, $text, $matches) === 0) {
            return [];
        }

        $terms = [];
        foreach ($matches[1] as $raw) {
            $term = trim((string) preg_replace(self::PARAMETER, '', $raw));
            if ($term !== '' && !\in_array($term, self::NOT_TERMS, true)) {
                $terms[$term] = true;
            }
        }

        return array_keys($terms);
    }

    /**
     * Le rappel qu'une carte imprime pour un terme — **la parenthèse qui suit le terme avant
     * tout autre crochet**, la règle déjà éprouvée par `keywords:discover`.
     *
     * Un second `[` avant la parenthèse veut dire que le rappel appartient à l'autre mot-clef,
     * et on ne rend rien plutôt que de l'attribuer au premier venu.
     */
    private function reminderFor(string $text, string $term): ?string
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
     * Le vocabulaire **fermé** d'un texte : ses actions et ses zones, canonicalisées.
     *
     * On lit le `Lexicon` et non une liste recopiée en PHP, pour la raison qui vaut partout
     * ici : une seconde copie est ce qui se périme. `look` y canonicalise en `predict` et
     * `deck` en `main deck` — deux équivalences qu'aucune comparaison de surface ne trouverait.
     *
     * @param list<array{alias: string, canonical: string}> $lexicon
     *
     * @return array<string, true>
     */
    private function vocabulary(string $text, array $lexicon): array
    {
        $normalized = ' ' . $this->normalize($text) . ' ';

        $found = [];
        foreach ($lexicon as $entry) {
            if (str_contains($normalized, ' ' . $entry['alias'] . ' ')) {
                $found[$entry['canonical']] = true;
            }
        }

        return $found;
    }

    /**
     * Les alias des catégories décisives du `Lexicon`, déjà normalisés.
     *
     * @return list<array{alias: string, canonical: string}>
     */
    private function lexicon(): array
    {
        $payload = json_decode((string) file_get_contents($this->projectDir . self::LEXICON), true);
        if (!\is_array($payload) || !\is_array($payload['tokens'] ?? null)) {
            return [];
        }

        $lexicon = [];
        foreach ($payload['tokens'] as $token) {
            if (!\is_array($token) || !\in_array($token['type'] ?? null, self::DECIDING, true)) {
                continue;
            }

            foreach ($token['aliases'] ?? [] as $alias) {
                $normalized = $this->normalize((string) $alias);
                if ($normalized !== '') {
                    $lexicon[] = [
                        'alias' => $normalized,
                        'canonical' => $token['type'] . ':' . $token['canonical'],
                    ];
                }
            }
        }

        return $lexicon;
    }

    /**
     * Le texte ramené à ce qui décide : minuscules, symboles et crochets retirés, nombres
     * écrits en toutes lettres ramenés à leur chiffre, puis **tout chiffre ramené à `N`**.
     *
     * Le dernier point est ce qui fait qu'un rappel paramétré se cherche : `[Burn]` imprime
     * « *the top card* », « *the top 2 cards* » et « *the top 3 cards* » selon la carte, et
     * `Minefield` en écrit une quatrième. Comparer les nombres ferait dépendre le relevé de
     * la valeur imprimée, alors que le mot-clef est le même à toute valeur de X.
     */
    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/:rb_[a-z0-9_]+:/u', ' ', $text);
        $text = (string) preg_replace('/\[[^\]]*\]/u', ' ', $text);

        foreach (self::NUMBER_WORDS as $word => $digit) {
            $text = (string) preg_replace('/\b' . $word . '\b/u', $digit, $text);
        }

        // La ponctuation tombe AVANT le paramètre, sans quoi le `N` qu'on vient de poser
        // tomberait avec elle — il n'est pas une minuscule, et « top 2 cards » se réduisait
        // à « top cards », c'est-à-dire à une phrase que le rappel n'écrit nulle part.
        $text = (string) preg_replace('/[^a-z0-9 ]/u', ' ', $text);
        $text = (string) preg_replace('/\d+/u', 'N', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Terme en minuscules => le numéro de la règle qui le **définit**.
     *
     * Dérivé de la structure du document, comme dans `keywords:discover` : le règlement
     * réserve le titre en gras aux définitions, donc il n'y a rien à interpréter. C'est ce qui
     * fait rendre **826** pour `Backline` là où une lecture à la main écrivait 800, le numéro
     * de la famille.
     *
     * @return array<string, string>
     */
    private function definingRules(): array
    {
        $document = (string) @file_get_contents($this->projectDir . self::RULEBOOK);
        if ($document === '' || preg_match_all(self::RULE_TITLE, $document, $titles, \PREG_SET_ORDER) === 0) {
            return [];
        }

        $rules = [];
        foreach ($titles as $title) {
            $rules[mb_strtolower(trim($title[2]))] ??= $title[1];
        }

        return $rules;
    }

    /**
     * Les Game Actions des 408-447 que le corpus n'écrit **jamais** entre crochets.
     *
     * Elles n'ont aucun rappel imprimé, donc rien à comparer : les nommer est ce qui empêche
     * de lire « 0 forme longue » comme « aucune action n'en a ».
     *
     * @param list<array{id: string, name: string, text: string}> $cards
     *
     * @return list<string>
     */
    private function outOfScope(array $cards): array
    {
        $printed = [];
        foreach ($cards as $card) {
            foreach ($this->terms($card['text']) as $term) {
                $printed[mb_strtolower($term)] = true;
            }
        }

        $document = (string) @file_get_contents($this->projectDir . self::RULEBOOK);
        if ($document === '' || preg_match_all(self::RULE_TITLE, $document, $titles, \PREG_SET_ORDER) === 0) {
            return [];
        }

        $actions = [];
        foreach ($titles as $title) {
            $number = (int) $title[1];
            $name = trim($title[2]);
            if ($number >= self::ACTIONS_FROM && $number <= self::ACTIONS_TO
                && !isset($printed[mb_strtolower($name)])) {
                $actions[$name] = true;
            }
        }

        $names = array_keys($actions);
        sort($names);

        return $names;
    }

    /**
     * Le corpus, réduit à ce que ce relevé lit.
     *
     * @return list<array{id: string, name: string, text: string}>
     */
    private function cards(): array
    {
        $payload = json_decode((string) file_get_contents($this->projectDir . self::CARDS), true);
        if (!\is_array($payload)) {
            return [];
        }

        $cards = [];
        foreach ($payload as $card) {
            if (!\is_array($card)) {
                continue;
            }

            $rules = \is_array($card['rules'] ?? null) ? $card['rules'] : [];
            $text = (string) ($rules['text'] ?? '');
            if ($text !== '') {
                $cards[] = [
                    'id' => (string) ($card['id'] ?? ''),
                    'name' => (string) ($card['name'] ?? ''),
                    'text' => $text,
                ];
            }
        }

        return $cards;
    }
}
