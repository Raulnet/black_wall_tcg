<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * `document/playbook/book.md`: what the tracked book holds (cyberpunk E17/5.1). Every number is read from the library,
 * its index and the playbooks, neither from the database nor from the engine, and none says whether a deck is strong.
 *
 * @phpstan-import-type Index from PlayIndex
 */
final readonly class BookPage
{
    /** The page beside this one; the links to it are checked in the page written, not here. */
    private const string README = 'README.md';

    /**
     * @param array<string, mixed>       $library
     * @param list<array<string, mixed>> $playbooks derived from it, in the order of the files
     * @param Index                      $index     of its plays
     */
    public function __construct(private array $library, private array $playbooks, private array $index)
    {
    }

    public function page(): string
    {
        return implode("\n\n", [
            '# Le livre publié — les tables',
            '<!-- Généré par `make cyberpunk-playbook-tables` depuis les fichiers du livre ; ne pas éditer. -->',
            '> **Un livre d\'essai.** Il montre que la chaîne passe de bout en bout ; ses poids ne fondent aucune '
            .'décision de jeu. Ce que ces nombres ne disent pas : [ses limites]('.self::README.'#limites-du-livre).',
            '<a id="campagnes"></a>'."\n".'## Les campagnes dont il sort', $this->campaigns(),
            '<a id="listes"></a>'."\n".'## Les plays et les débuts de chaque liste', $this->lists(),
            '<a id="index"></a>'."\n".'## Les plays rangés par leurs cartes', $this->index(),
            '<a id="issues"></a>'."\n".'## La ligne tenue, le DRIFT et le BREAK', $this->issues(),
            ...$this->labels(),
            ...$this->plans(),
            ...$this->hands(),
            '<a id="contres"></a>'."\n".'## Les contres les plus joués', $this->replies(),
            '<a id="counters"></a>'."\n".'## Les counters d\'une seule carte', $this->counters(),
            '<a id="ecarts"></a>'."\n".'## Les plays que deux listes pèsent le plus différemment', $this->gaps(),
        ])."\n";
    }

    /** « 12 (34 %) ». */
    public static function share(int $count, int $of): string
    {
        return 0 === $of ? (string) $count : \sprintf('%d (%s %%)', $count, Markdown::number(100 * $count / $of, 0));
    }

    private function campaigns(): string
    {
        $rows = array_map(static fn (array $of): array => [
            '`'.$of['id'].'`',
            '`'.$of['deck'].'`',
            (string) $of['seed'],
            (string) $of['seeds'],
            (string) (\count($of['opponents']) * $of['seeds'] * \count($of['variants'])),
            null === $of['search'] ? '—' : (string) $of['search']['playouts'],
        ], array_values($this->library['campaigns']));

        return \sprintf(
            '%d campagnes, %d parties, `%s` des deux côtés, scénario %s.',
            \count($rows),
            array_sum(array_map(intval(...), array_column($rows, 4))),
            implode('`, `', $this->distinct(static fn (array $of): array => array_values($of['behaviours']))),
            implode(', ', array_map(
                static fn (string $name): string => '`'.$name.'`',
                $this->distinct(static fn (array $of): array => [$of['scenario'] ?? 'aucun']),
            )),
        )."\n\n".Markdown::table(
            ['Campagne', 'Deck étudié', 'Graine', 'Graines par liste adverse', 'Parties', 'Tirages par décision'],
            $rows,
            2,
        );
    }

    private function lists(): string
    {
        $rows = [];
        $most = 0;
        foreach ($this->playbooks as $playbook) {
            $chains = array_values(array_filter($playbook['plays'], BookRows::isChain(...)));
            $counters = array_values(array_filter(
                $playbook['plays'],
                static fn (array $play): bool => !BookRows::isChain($play),
            ));
            foreach (BookRows::cells($playbook) as $games) {
                $most = max($most, ...array_values($games));
            }
            $rows[] = [
                '`'.$playbook['deck']['list'].'`',
                (string) BookRows::games($playbook),
                (string) \count($chains), (string) BookRows::countWeighed($chains),
                (string) \count($counters), (string) BookRows::countWeighed($counters),
                (string) \count($playbook['starts']), (string) BookRows::countWeighed($playbook['starts']),
            ];
        }

        return \sprintf(
            'La bibliothèque porte **%d plays**. Une liste a dans son playbook ceux dont elle a toutes les cartes. '
            .'**Pesé** : une campagne au moins a écrit sa ligne pour cette liste, contre un adversaire et à une '
            .'position. %d plays ne sont pesés pour aucune liste.',
            \count($this->library['plays']),
            $this->neverWeighed(),
        )."\n\n".Markdown::table(
            ['Liste', 'Parties', 'Chaînes', 'pesées', 'Counters d\'une carte', 'pesés', 'Débuts', 'pesés'],
            $rows,
        )."\n\n".\sprintf(
            '**Les listes n\'ont pas toutes le même nombre de parties** : une liste seule sous sa signature est '
            .'aussi pesée quand elle est l\'adversaire, [les autres non]('.self::README.'#playbook-derive). Une partie peut '
            .'donc compter pour deux listes. Contre un adversaire et à une position, une liste a %d parties au plus.',
            $most,
        )."\n\n".$this->weights();
    }

    private function index(): string
    {
        return '[L\'index]('.self::README.'#index-des-plays) mène d\'une carte à ses pools de cartes, et d\'un pool '
            .'à ses plays. Un play est sous un pool et un seul ; ceux qui sont écartés pour tous les decks n\'y sont pas.'
            ."\n\n".IndexTable::of($this->index);
    }

    /** How many games are behind the weight of a chain, somebody having played it. */
    private function weights(): string
    {
        $games = [];
        foreach (array_merge(...array_column($this->playbooks, 'plays')) as $play) {
            foreach (BookRows::isChain($play) ? BookRows::weighed($play) : [] as [, , $answer]) {
                if (0 < $answer['games']) {
                    $games[] = $answer['games'];
                }
            }
        }

        return \sprintf(
            '**Un poids repose souvent sur une seule partie.** Un poids est une chaîne, pour une liste, contre un '
            .'adversaire et à une position. Sur les %d poids où elle a été jouée, %s le sont d\'une seule partie ; le '
            .'plus fourni en a %d.',
            \count($games),
            self::share(\count(array_keys($games, 1, true)), \count($games)),
            max([0, ...$games]),
        );
    }

    private function neverWeighed(): int
    {
        $weighed = [];
        foreach ($this->playbooks as $playbook) {
            foreach ($playbook['plays'] as $play) {
                if (1 === BookRows::countWeighed([$play])) {
                    $weighed[ComboLinks::name($play)] = true;
                }
            }
        }

        return \count(array_filter(
            $this->library['plays'],
            static fn (array $play): bool => !isset($weighed[ComboLinks::name($play)]),
        ));
    }

    private function issues(): string
    {
        $thin = IssueTables::thin($this->playbooks);

        return implode("\n\n", [
            '**Une fois est un début joué dans une partie.** Une partie joue plusieurs débuts : elle est dans '
            .'plusieurs fois, et les fois ne sont pas des parties. [Ce que veulent dire les quatre '
            .'issues]('.self::README.'#debut). Le pourcentage est la part des fois de la ligne.',
            IssueTables::byList($this->playbooks),
            'Les mêmes fois, par longueur du début :',
            IssueTables::byLength($this->playbooks),
            \sprintf(
                '**La part des lignes tenues est trop haute, par construction.** Un début n\'est ici que si une '
                .'campagne a écrit une chaîne qui part de lui, et sa ligne est désignée après coup, sur les mêmes '
                .'parties. **Et une ligne tient souvent à une seule partie**, parce qu\'elle est la suite dont la '
                .'value totale est la plus grande : une partie très forte suffit. Une position est ici un début '
                .'contre un adversaire, en premier ou en second. Sur les %d positions qui ont des issues, %d n\'ont '
                .'qu\'une partie ; sur les %d autres, %d ont une ligne tenue une seule fois.',
                $thin['positions'],
                $thin['once'],
                $thin['positions'] - $thin['once'],
                $thin['single'],
            ),
        ]);
    }

    /** @return list<string> the title and the section, none when no weight carries its sums */
    private function labels(): array
    {
        ['played' => $played, 'labelled' => $labelled] = LabelTable::count($this->playbooks);

        return 0 === $labelled ? [] : [
            '<a id="etiquettes"></a>'."\n".'## Ce que des chaînes apportent et coûtent',
            \sprintf(
                'Pour chaque liste, son poids de plus grande [value](../engine/combos.md#chiffrer) parmi ceux dont on '
                .'sait [ce qu\'ils rapportent]('.self::README.'#etiquette), en points, victoires et défaites ensemble : '
                .'%s des %d poids joués. Les points de « Apporte » moins ceux de « Coûte » font la value. **« Coûte » '
                .'ne dit pas que la chaîne en est la cause** : la value est celle des tours, pas des cartes.',
                self::share($labelled, $played),
                $played,
            ),
            LabelTable::of($this->playbooks),
        ];
    }

    /** @return list<string> the title and the section, none when no list has plans */
    private function plans(): array
    {
        return !$this->planned() ? [] : [
            '<a id="plans"></a>'."\n".'## Les plans de jeu',
            'Le [plan par défaut]('.self::README.'#generaliste) de chaque liste qui a des plans : celui de plus grande '
            .'value, tous adversaires confondus. Sa ligne est le plan plus long, de plus grande value, qui commence par '
            .'lui. **Un plan joué une seule fois n\'est que le parcours d\'une partie** : leur part dit combien les parties '
            .'se dispersent. Les plans contre chaque adversaire sont dans le playbook.',
            PlanTables::of($this->playbooks),
        ];
    }

    /** @return list<string> the title and the section, none when no list has its hands */
    private function hands(): array
    {
        $dealt = array_any($this->playbooks, static fn (array $playbook): bool => isset($playbook['hands']));

        return !$dealt ? [] : [
            '<a id="mains"></a>'."\n".'## La main de départ',
            'Pour chaque liste dont une campagne a relevé [la main de départ]('.self::README.'#main), tous adversaires '
            .'confondus. **Le poids d\'une carte** est ce que sa présence change au taux de victoire des mains gardées, '
            .'en points. **Mains** dit combien de mains différentes le fondent, et c\'est le vrai échantillon : la même '
            .'main est jouée contre chaque liste. [Une main fonctionnelle]('.self::README.'#main-fonctionnelle) ouvre '
            .'le plan par défaut. Une repioche n\'a pas de valeur dès qu\'une carte est sans poids, et le mulligan '
            .'n\'a alors pas de réponse.',
            HandTables::of($this->playbooks),
        ];
    }

    private function planned(): bool
    {
        return array_any($this->playbooks, static fn (array $playbook): bool => isset($playbook['plans']));
    }

    private function replies(): string
    {
        $missing = ReplyTable::missing($this->playbooks);

        return \sprintf(
            'Un [contre](../engine/combos.md#contre) est tout ce que l\'adversaire a joué entre un début et la '
            .'carte qui le suit, ou la fin de l\'attente. Le nombre est celui des fois où la carte y est, sa part '
            .'celle des fois contre cet adversaire ; les %d premières. **Il ne dit pas que la carte a gêné le '
            .'début**, seulement qu\'elle a été jouée pendant ce temps. Ses Legends sont à part : elles sont là dès '
            .'le premier tour, les autres cartes se piochent.',
            ReplyTable::SHOWN,
        )."\n\n".ReplyTable::of($this->playbooks).($this->planned() && 0 === $missing ? '' : "\n\n".\sprintf(
            '%d fois de la table des issues n\'ont pas de contre dans le livre : celles d\'un DRIFT que la ligne a '
            .'toujours fini par rejoindre. %s',
            $missing,
            $this->planned()
                ? 'Seules les listes qui ont [des plans]('.self::README.'#drift-tenu) écrivent ce DRIFT et son contre.'
                : 'Le playbook ne l\'écrit pas, et son contre part avec lui.',
        ));
    }

    private function counters(): string
    {
        return implode("\n\n", [
            \sprintf(
                'Classés par [ce qu\'ils ont pris](../engine/counters.md#pris), en points : 5 par Gig, par €$ et '
                .'par carte, 1 par Power. Une ligne est une carte, une forme et ce qu\'elle réduit ; les %d '
                .'premières sur %d. **Parties** : celles où la carte l\'a fait. Elles ne s\'additionnent pas d\'une '
                .'ligne à l\'autre, une même partie pouvant être dans deux. **[Vols '
                .'retirés](../engine/counters.md#units)** : les Gigs que les Units retirées ou retenues pouvaient '
                .'voler. Ils ne classent rien, et un vol bloqué n\'y est pas : il est dans `gigs`.',
                min(CounterTables::SHOWN, CounterTables::count($this->playbooks)),
                CounterTables::count($this->playbooks),
            ),
            CounterTables::ranked($this->playbooks),
            'Ce classement favorise les cartes des listes qui ont le plus de parties. Le premier counter de chaque '
            .'liste :',
            CounterTables::first($this->playbooks),
            '**Casser une chaîne ne vaut aucun point**, et le tempo n\'est compté que par la Power empêchée '
            .'d\'attaquer : un counter qui fait surtout cela est classé trop bas. Les chaînes qui sont aussi des '
            .'counters ne sont pas ici.',
        ]);
    }

    private function gaps(): string
    {
        $gaps = WeightGaps::of($this->playbooks);
        $pairs = $gaps->pairs();

        return \sprintf(
            'La même chaîne, contre le même adversaire, à la même position, par sa '
            .'[value](../engine/combos.md#chiffrer) moyenne par partie, en points. Deux listes se comparent ainsi %d '
            .'fois. **Seules les %d où chacune l\'a jouée dans %d parties au moins sont lues** : une seule partie '
            .'n\'est pas une moyenne.',
            $pairs['all'],
            $pairs['kept'],
            WeightGaps::GAMES,
        )."\n\n".$gaps->table();
    }

    /**
     * @param \Closure(array<string, mixed>): list<string> $read of a campaign
     *
     * @return list<string>
     */
    private function distinct(\Closure $read): array
    {
        return array_values(array_unique(array_merge(...array_map($read, $this->library['campaigns']))));
    }
}
