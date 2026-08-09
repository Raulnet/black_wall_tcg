<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Baseline\CorpusPositionReader;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Plugin\Riftbound\Service\DeckAnalyse\GuideArchetypeClassifier;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundArchetypePrior;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Repository\DeckRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `riftbound:deck:archetype` — l'archétype **dérivé** de chaque deck, avec les KPI qui le
 * produisent (étape 4).
 *
 * **Ce que la sortie affiche d'abord est le taux d'abstention**, et c'est délibéré : sur un corpus
 * fait aux deux tiers de decks préconstruits et d'initiation, un classifieur qui étiquette
 * beaucoup se trompe. Le nombre de `null` est donc le premier résultat lu, pas une note de bas de
 * page.
 *
 * **Un archétype dérivé est un prior, jamais un verdict.** Rien ici ne repondère un KPI, rien ne
 * classe un deck que la table ne signe pas, et deux signatures complètes rendent `null` au lieu de
 * se départager. La ligne détaillée (`--deck`) montre pour chaque axe le rang du deck et la
 * médiane du corpus, y compris quand l'axe ne tient pas — c'est ce qui permet de **réfuter l'axe**
 * plutôt que d'accepter le verdict.
 *
 * ```bash
 * php bin/console riftbound:deck:archetype
 * php bin/console riftbound:deck:archetype --deck="Zed Lex 1"
 * ```
 */
#[AsCommand(
    name: 'riftbound:deck:archetype',
    description: 'Derives each deck\'s archetype prior from the corpus baseline, citing the KPI behind it',
)]
final class RiftboundDeckArchetypeCommand extends Command
{
    private const GAME_SLUG = 'riftbound';

    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly DeckAnalyseService $analyseService,
        private readonly CorpusBaselineStore $store,
        private readonly CorpusPositionReader $reader,
        private readonly RiftboundArchetypePrior $prior,
        private readonly RiftboundDeckCompositionBuilder $compositions,
        private readonly GuideArchetypeClassifier $guides,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('deck', 'd', InputOption::VALUE_REQUIRED, 'One deck, by exact name — prints every axis')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $baseline = $this->store->load(self::GAME_SLUG);
        if ($baseline === null) {
            $io->error('Aucune ligne de base — lancer `php bin/console app:deck:baseline --game=riftbound`.');

            return Command::FAILURE;
        }

        $name = trim((string) ($input->getOption('deck') ?? ''));
        $decks = $name === ''
            ? $this->deckRepository->findBy([], ['name' => 'ASC'])
            : array_filter([$this->deckRepository->findOneBy(['name' => $name])]);

        if ($decks === []) {
            $io->error($name === '' ? 'Aucun deck en base.' : sprintf('Aucun deck nommé "%s".', $name));

            return Command::FAILURE;
        }

        $rows = [];
        $labelled = 0;
        $shaped = 0;
        $disagree = 0;
        foreach ($decks as $deck) {
            $derived = $this->prior->derive($this->reader->positions(
                $this->analyseService->compute($deck),
                $baseline,
            ));

            $guided = $this->guides->classify($this->compositions->build($deck));

            $labelled += $derived['archetype'] !== null ? 1 : 0;
            $shaped += $derived['modifiers'] !== [] ? 1 : 0;
            $disagree += $derived['archetype'] !== $guided['archetype'] ? 1 : 0;
            $rows[] = [
                (string) $deck->getName(),
                $derived['archetype'] ?? '—',
                $guided['archetype'] ?? '—',
                $derived['archetype'] === $guided['archetype'] ? '' : '≠',
                $derived['modifiers'] === [] ? '—' : implode(', ', $derived['modifiers']),
                implode('  ', array_map(
                    static fn (array $s): string => sprintf(
                        '%s %s',
                        substr($s['archetype'], 0, 4),
                        $s['signable'] ? $s['matched'] . '/' . $s['of'] : 'n/a',
                    ),
                    $derived['signatures'],
                )),
            ];

            if ($name !== '') {
                $this->guideDetail($io, $guided);
                $this->profile($io, $derived['profile']);
                $this->detail($io, $derived);
                $this->shapes($io, $derived['shapes']);
            }
        }

        $io->table(['Deck', 'Corpus', 'Guides', '', 'Forme', 'Axes tenus par signature'], $rows);
        $io->writeln(sprintf(
            "%d deck(s) : <comment>plan %d, abstention %d</comment> — <comment>forme %d, "
            . "abstention %d</comment>.\nL'abstention est le résultat, pas un défaut : un prior qui "
            . "étiquette tout le monde ne dit rien.\nUne forme se compte dans une partie, un plan "
            . 'ne se compte pas : c\'est la forme que la simulation pourra démentir en premier.',
            \count($decks),
            $labelled,
            \count($decks) - $labelled,
            $shaped,
            \count($decks) - $shaped,
        ));
        $io->writeln(sprintf(
            "\n<comment>%d désaccord(s)</comment> entre le classifieur de corpus et celui des guides.\n"
            . "C'est le livrable de la confrontation : là où ils divergent est là où il faudra "
            . "regarder quand la simulation existera.\nAucun des deux n'arbitre l'autre — leurs "
            . 'seuils ne mesurent pas la même chose.',
            $disagree,
        ));

        return Command::SUCCESS;
    }

    /**
     * Le détail du classifieur des guides — **les seuils, et ce que chaque mesure vote**.
     *
     * Les valeurs des seuils sont affichées à côté des valeurs mesurées, parce que ce sont des
     * nombres **déclarés par une connaissance de jeu externe** et non mesurés sur ce corpus : les
     * cacher les ferait passer pour des mesures du projet.
     *
     * @param array{archetype: ?string, why: ?string, measures: list<array<string, mixed>>} $guided
     */
    private function guideDetail(SymfonyStyle $io, array $guided): void
    {
        $io->section('Classifieur des guides — seuils déclarés, prior externe');
        foreach ($guided['measures'] as $measure) {
            $io->writeln(sprintf(
                '  %-16s %-9s vote %-16s [%s]',
                (string) $measure['name'],
                sprintf('%.4g', (float) $measure['value']),
                $measure['votes'] === [] ? '—' : implode('/', (array) $measure['votes']),
                (string) $measure['threshold'],
            ));
        }

        $io->writeln(sprintf(
            '  → %s%s',
            $guided['archetype'] ?? '—',
            $guided['why'] === null ? '' : ' (' . $guided['why'] . ')',
        ));
    }

    /**
     * Les **formes de plateau**, à part des plans : elles ne se départagent pas, un deck peut être
     * large et rampant à la fois. C'est aussi la partie que le temps 2 pourra contredire en
     * premier — « six corps au tour 3 » se compte dans une partie, « aggro » ne se compte pas.
     *
     * @param list<array<string, mixed>> $shapes
     */
    private function shapes(SymfonyStyle $io, array $shapes): void
    {
        $io->section('Formes de plateau');
        foreach ($shapes as $shape) {
            if ($shape['signable'] !== true) {
                $io->writeln(sprintf('  %-10s <comment>aucun axe</comment> — %s', (string) $shape['modifier'], (string) $shape['reading']));

                continue;
            }

            $axes = \is_array($shape['axes']) ? $shape['axes'] : [];
            foreach ($axes as $axis) {
                $io->writeln(sprintf(
                    '  %s %-10s %-36s rang %-7s  KPI %d — %s',
                    $axis['holds'] === true ? '✓' : ($axis['holds'] === null ? '?' : '·'),
                    (string) $shape['modifier'],
                    (string) $axis['path'],
                    (string) ($axis['rank'] ?? '—'),
                    (int) $axis['kpi'],
                    (string) $axis['why'],
                ));
            }
        }
    }

    /**
     * Le **profil stratégique** : onze dimensions, valeur brute et position dans le corpus.
     *
     * C'est le livrable de l'étape, et l'archétype affiché plus bas n'en est que le résumé. Chaque
     * ligne est une **prédiction réfutable** — « au tour 2, ce deck pose plus de Might que N % du
     * corpus » — que la simulation puis les parties réelles pourront contredire une par une.
     *
     * La valeur brute est affichée à côté de la position parce qu'une position seule cacherait
     * qu'un `resourceAcceleration` de 0,32 vaut **zéro rune** : la position situe dans le corpus,
     * la valeur est ce qu'une partie mesurera.
     *
     * @param list<array<string, mixed>> $profile
     */
    private function profile(SymfonyStyle $io, array $profile): void
    {
        $io->section('Profil stratégique');

        $rows = [];
        foreach ($profile as $dimension) {
            $rows[] = [
                (string) $dimension['name'],
                $dimension['value'] === null ? '—' : sprintf('%.4g', (float) $dimension['value']),
                $dimension['position'] === null ? '—' : sprintf('%.2f', (float) $dimension['position']),
                (string) ($dimension['rank'] ?? '—'),
                'KPI ' . (int) $dimension['kpi'],
                (string) $dimension['reads'],
            ];
        }

        $io->table(['dimension', 'valeur', 'position', 'rang', '', 'ce qu\'elle prédit'], $rows);
    }

    /**
     * Le détail d'un deck : **chaque axe avec son rang, même ceux qui ne tiennent pas**. Un axe
     * manqué d'un rang et un axe manqué de vingt ne disent pas la même chose, et un booléen
     * détruirait la différence.
     *
     * @param array{archetype: ?string, why: ?string, signatures: list<array<string, mixed>>} $derived
     */
    private function detail(SymfonyStyle $io, array $derived): void
    {
        foreach ($derived['signatures'] as $signature) {
            $io->section(sprintf(
                '%s — %s',
                (string) $signature['archetype'],
                $signature['signable'] === true
                    ? sprintf('%s axe(s) sur %s', $signature['matched'], $signature['of'])
                    : 'aucun axe : la ligne de base ne peut pas signer cet archétype',
            ));

            if ($signature['signable'] !== true) {
                continue;
            }

            $io->writeln('  <comment>' . (string) $signature['reading'] . '</comment>');
            $axes = \is_array($signature['axes']) ? $signature['axes'] : [];
            foreach ($axes as $axis) {
                $io->writeln(sprintf(
                    '  %s %-44s %-6s rang %-7s médiane %-10s  KPI %d — %s',
                    $axis['holds'] === true ? '✓' : ($axis['holds'] === null ? '?' : '·'),
                    (string) $axis['path'],
                    (string) $axis['direction'],
                    (string) ($axis['rank'] ?? '—'),
                    $axis['median'] === null ? '—' : sprintf('%.4f', $axis['median']),
                    (int) $axis['kpi'],
                    (string) $axis['why'],
                ));
            }
        }

        if ($derived['why'] !== null) {
            $io->writeln(sprintf("\n  <comment>%s</comment>", $derived['why']));
        }
    }
}
