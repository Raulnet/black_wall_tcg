<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use App\Repository\DeckRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:deck:interactions` — ce que chaque deck du corpus apparie, par
 * lookup dans l'index inversé (étape 12).
 *
 * **La mesure est le livrable, pas l'illustration.** L'étape l'exige mot pour mot, et
 * l'[étape 3](document/deck-analyse/roadmap.md#etape-3) explique pourquoi : elle avait supposé
 * que dériver les groupes comblerait le silence d'un KPI, et le corpus a répondu que l'axe
 * tribal était étroit — 62 cartes sur 1 180. Le nombre d'appariements réellement portés par
 * les 34 listes est donc un résultat à lire, pas un chiffre à espérer.
 *
 * **Ce qui est compté est un plafond.** Deux cartes appariées sont deux cartes qui *peuvent*
 * se répondre, pas une chaîne jouable : rien ici ne dit qu'on les tirera ensemble ni qu'on
 * pourra payer les deux. Le mot `pairings` porte cette réserve, et la commande la répète.
 *
 * ```bash
 * php bin/console riftbound:deck:interactions
 * php bin/console riftbound:deck:interactions --deck="Zed Lex 1" --detail
 * ```
 */
#[AsCommand(
    name: 'riftbound:deck:interactions',
    description: 'Derives each deck\'s interaction pairings by lookup in the inverted index',
)]
final class RiftboundDeckInteractionsCommand extends Command
{
    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly RiftboundDeckInteractions $interactions,
        private readonly InteractionIndex $index,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('deck', 'd', InputOption::VALUE_REQUIRED, 'Restrict to one deck, by exact name')
            ->addOption('detail', null, InputOption::VALUE_NONE, 'List every pairing, key by key')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->index->exists()) {
            $io->error('Index absent — lancer `php bin/console riftbound:index:build` d\'abord.');

            return Command::FAILURE;
        }

        $decks = $this->decks($input->getOption('deck'));
        if ($decks === []) {
            $io->error('Aucun deck trouvé.');

            return Command::FAILURE;
        }

        $rows = [];
        $natures = array_keys(InteractionIndex::NATURES);
        $totals = array_fill_keys($natures, 0);
        $chains = array_fill_keys(ChainLink::LEVELS, 0);
        $pairs = array_fill_keys(ChainLink::LEVELS, 0);

        foreach ($decks as $deck) {
            $result = $this->interactions->derive($this->cardIdsOf($deck));

            $rows[] = array_merge(
                [(string) $deck->getName()],
                array_map(static fn (string $n): string => (string) $result['byNature'][$n], $natures),
                [(string) \count($result['selfPairings']), (string) \count($result['selfReplays'])],
            );

            foreach ($natures as $nature) {
                $totals[$nature] += $result['byNature'][$nature];
            }

            foreach ($result['pairings'] as $pairing) {
                if ($pairing['link'] === null) {
                    continue;
                }

                ++$chains[$pairing['link']['level']];
                foreach ($pairing['link']['pairs'] as $level => $count) {
                    $pairs[$level] += $count;
                }
            }

            if ($input->getOption('detail') === true) {
                $this->detail($io, (string) $deck->getName(), $result);
            }
        }

        $io->table(
            // `soi` : les rejeux DE SOI (⚖️ n°5 C de la task-233) — un fait de la carte, jamais un appariement.
            array_merge(['Deck'], array_map(self::short(...), $natures), ['self', 'soi']),
            $rows,
        );

        $io->writeln(sprintf(
            "%d deck(s) — appariements par nature : %s.\nCe sont des <comment>plafonds</comment> : "
            . "deux cartes qui peuvent se répondre, pas une chaîne jouable.",
            \count($decks),
            implode(', ', array_map(
                static fn (string $n, int $t): string => self::short($n) . ' ' . $t,
                $natures,
                $totals,
            )),
        ));

        // Le niveau de lien (14.1) ne porte que sur les clefs d'événement : une clef de zone n'a
        // aucun sujet de déclenchement à confronter. Les deux comptes sont publiés ensemble parce
        // qu'ils ne disent pas la même chose — une chaîne « pratique » peut n'avoir qu'une paire
        // vivante sur six, et l'étiquette seule ne le dirait pas.
        $io->writeln(sprintf(
            "\nLien fournisseur → écouteur (clefs d'événement) : chaînes %s ; couples %s.\n"
            . "<comment>nominal</comment> = une restriction DÉMONTRE l'absence de déclenchement ; "
            . "<comment>indeterminate</comment> = l'artefact ne la représente pas (`unrecorded`).",
            implode(' / ', array_map(
                static fn (string $l): string => $l . ' ' . $chains[$l],
                ChainLink::LEVELS,
            )),
            implode(' / ', array_map(
                static fn (string $l): string => $l . ' ' . $pairs[$l],
                ChainLink::LEVELS,
            )),
        ));

        return Command::SUCCESS;
    }

    /**
     * @param array{pairings: list<array{key: string, providers: list<string>,
     *                                    consumers: list<string>, ceiling: ?int,
     *                                    yield: array{gains: array<string, int>,
     *                                                  costs: array<string, int>,
     *                                                  unpriced: array<string, int>}|null,
     *                                    link: array{level: string, pairs: array<string, int>}|null}>,
     *              selfPairings: list<array{key: string, cards: list<string>}>,
     *              selfReplays: list<array{card: string, route: string, gesture: string, cost: bool}>} $result
     */
    private function detail(SymfonyStyle $io, string $name, array $result): void
    {
        $io->section($name);
        foreach ($result['pairings'] as $pairing) {
            $io->writeln(sprintf(
                '  %-30s %-6s %-14s %s  →  %s',
                $pairing['key'],
                // Le plafond est affiché avec son signe « au plus » : un nombre nu se lirait
                // comme un décompte de déclenchements, ce qu'il n'est pas.
                $pairing['ceiling'] === null ? '' : '≤' . $pairing['ceiling'],
                self::level($pairing['link']),
                implode(', ', $pairing['providers']),
                implode(', ', $pairing['consumers']),
            ));

            $rendered = self::rendered($pairing['yield']);
            if ($rendered !== '') {
                $io->writeln('  ' . str_repeat(' ', 30) . $rendered);
            }
        }

        foreach ($result['selfPairings'] as $pairing) {
            $io->writeln(sprintf('  %-30s <comment>self</comment>  %s', $pairing['key'], implode(', ', $pairing['cards'])));
        }

        // La carte qui se déplace ELLE-MÊME et redevient jouable (`ReplayRoute#rejeu-de-soi`) : d'où, par quel geste.
        foreach ($result['selfReplays'] as $fact) {
            $io->writeln(sprintf(
                '  %-30s <comment>rejeu de soi</comment>  %s par %s%s',
                'replay:' . $fact['route'],
                $fact['card'],
                $fact['gesture'],
                $fact['cost'] ? ' (coût)' : '',
            ));
        }
    }

    /**
     * Le niveau de lien d'une ligne, avec le compte des couples qui le fondent.
     *
     * Vide hors des clefs d'événement — une colonne blanche dit « la question ne se pose pas »,
     * là où `practical` affirmerait une compatibilité que rien n'a mesurée.
     *
     * @param array{level: string, pairs: array<string, int>}|null $link
     */
    private static function level(?array $link): string
    {
        if ($link === null) {
            return '';
        }

        return sprintf('%s(%d/%d)', $link['level'], $link['pairs'][$link['level']], array_sum($link['pairs']));
    }

    /** @return list<Deck> */
    private function decks(mixed $name): array
    {
        if (\is_string($name) && $name !== '') {
            $deck = $this->deckRepository->findOneBy(['name' => $name]);

            return $deck === null ? [] : [$deck];
        }

        return $this->deckRepository->findBy([], ['name' => 'ASC']);
    }

    /**
     * Les identifiants **corpus** des cartes du deck : c'est la clef de l'index, et le seul
     * pont entre une liste en base et un artefact sur disque.
     *
     * @return list<string>
     */
    private function cardIdsOf(Deck $deck): array
    {
        $ids = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $originId = $deckCard->getCard()?->getOriginId();
            if ($originId !== null) {
                $ids[] = $originId;
            }
        }

        return $ids;
    }

    /**
     * Ce que l'appariement rend, **gagné d'un côté, payé de l'autre** (étape 12).
     *
     * Les deux listes ne sont jamais soustraites l'une de l'autre à l'affichage, parce qu'elles
     * ne le sont pas dans le calcul : `Traveling Merchant` sur trois mouvements affiche
     * « gagne draw 3 · paie discard 3 », deux nombres, et pas un rendement net de zéro qui
     * effacerait trois cartes envoyées au trash — une zone que d'autres cartes du deck lisent.
     *
     * Ce que la couche n'a pas su chiffrer est affiché à la même ligne plutôt qu'omis : un
     * compte qui tait ce qu'il ignore se lit comme un compte complet.
     *
     * @param array{gains: array<string, int>, costs: array<string, int>,
     *               unpriced: array<string, int>}|null $rendered
     */
    private static function rendered(?array $rendered): string
    {
        if ($rendered === null) {
            return '';
        }

        $parts = [];
        foreach (['gagne' => $rendered['gains'], 'paie' => $rendered['costs']] as $label => $units) {
            if ($units !== []) {
                $parts[] = $label . ' ' . implode(' ', array_map(
                    static fn (string $unit, int $count): string => $unit . ' ' . $count,
                    array_keys($units),
                    $units,
                ));
            }
        }

        if ($rendered['unpriced'] !== []) {
            $parts[] = '<comment>non chiffré</comment> ' . implode(' ', array_keys($rendered['unpriced']));
        }

        return $parts === [] ? '' : '↳ ' . implode(' · ', $parts);
    }

    private static function short(string $nature): string
    {
        return match ($nature) {
            InteractionIndex::TRIGGER_ENABLING => 'trigger',
            InteractionIndex::COST_ENABLING => 'cost',
            InteractionIndex::TARGET_ENABLING => 'target',
            InteractionIndex::CONDITION_ENABLING => 'condition',
            InteractionIndex::KEYWORD_COMPOSITION => 'keyword',
            default => $nature,
        };
    }
}
