<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Playbook\ChainCandidate;
use App\Plugin\Riftbound\Service\Playbook\ChainSelectionNotNamedException;
use App\Plugin\Riftbound\Service\Playbook\RiftboundChainCandidates;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookDeriver;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookWriter;
use App\Repository\DeckRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:playbook:derive` — le playbook d'un deck, **dérivé de son étude**.
 *
 * Deux modes, et le second existe parce que le premier refuse :
 *
 * ```bash
 * php bin/console riftbound:playbook:derive              # écrit ce qui se dérive, refuse le reste
 * php bin/console riftbound:playbook:derive --candidates # la comparaison chiffrée des chaînes
 * ```
 *
 * <a id="selection"></a>
 * **Quelle chaîne un deck joue est tranché par une MESURE** (⚖️ n°1, Raulnet 2026-08-15) : les
 * candidates sont bornées à la nature `trigger_enabling` — ce que les étapes 10 et 12 appellent une
 * chaîne —, la retenue est celle au plus haut **plafond** de l'étape 12, et l'égalité se départage
 * par la **probabilité d'assemblage** du KPI 6. Un ex æquo sur les deux reste un refus : rien de
 * mesuré ne le départagerait.
 *
 * `--candidates` publie les colonnes telles quelles, **sans en classer aucune** — c'est le tableau
 * qui a servi à trancher, et il reste la façon de rouvrir la question sur données.
 *
 * <a id="idempotent"></a>
 * **Deux passages ne produisent aucun diff**, et le fichier est suivi dans git : même raisonnement
 * que `resources/deck-baseline/` — ce qui compte est qu'il bouge, donc il ne doit bouger que quand
 * l'étude bouge. La commande rapporte ce qu'elle a réellement changé, pas ce qu'elle a parcouru.
 */
#[AsCommand(
    name: 'riftbound:playbook:derive',
    description: 'Derives each deck\'s playbook from its study, or refuses when nothing founds it',
)]
final class RiftboundDerivePlaybookCommand extends Command
{
    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly RiftboundPlaybookDeriver $deriver,
        private readonly RiftboundPlaybookWriter $writer,
        private readonly RiftboundChainCandidates $candidates,
        private readonly RiftboundDeckListParser $decks,
        private readonly InteractionIndex $index,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('deck', 'd', InputOption::VALUE_REQUIRED, 'Restrict to one deck, by exact name')
            ->addOption('candidates', null, InputOption::VALUE_NONE, 'Compare the chains instead of deriving')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Derive and report, write nothing')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->index->exists()) {
            $io->error('Index absent — lancer `php bin/console riftbound:index:build` d\'abord.');

            return Command::FAILURE;
        }

        $decks = $this->decksOf($input->getOption('deck'));
        if ($decks === []) {
            $io->error('Aucun deck trouvé.');

            return Command::FAILURE;
        }

        return $input->getOption('candidates') === true
            ? $this->compare($io, $decks)
            : $this->derive($io, $decks, $input->getOption('dry-run') === true);
    }

    /**
     * @param list<Deck> $decks
     */
    private function derive(SymfonyStyle $io, array $decks, bool $dryRun): int
    {
        $today = date('Y-m-d');
        $written = $unchanged = $nothing = $removed = 0;
        $refused = [];

        foreach ($decks as $deck) {
            $name = (string) $deck->getName();
            $slug = $this->decks->deckSlugFromName($name);
            try {
                $payload = $this->deriver->derive($deck);
            } catch (ChainSelectionNotNamedException $refusal) {
                $refused[$name] = \count($refusal->candidates);
                continue;
            }

            if ($payload === null) {
                ++$nothing;
                // Un deck qui ne dérive plus de plan ne doit pas en garder un : le fichier
                // survivrait à la dérivation qui l'a produit, et se lirait comme un plan courant.
                if (!$dryRun && $this->writer->remove($slug)) {
                    ++$removed;
                }
                continue;
            }

            if ($dryRun) {
                ++$written;
                continue;
            }

            $this->writer->write($slug, $payload, $today) ? ++$written : ++$unchanged;
        }

        $io->writeln(sprintf(
            '%d deck(s) — <info>%d écrit(s)</info>, %d inchangé(s), %d sans chaîne à dériver'
            . '%s, <comment>%d refusé(s)</comment>.',
            \count($decks),
            $written,
            $unchanged,
            $nothing,
            $removed === 0 ? '' : sprintf(' (dont <comment>%d playbook(s) périmé(s) retiré(s)</comment>)', $removed),
            \count($refused),
        ));

        if ($refused !== []) {
            $io->writeln('');
            $io->writeln(
                'Refusés — <comment>ex æquo sur les DEUX mesures de sélection</comment> (plafond de '
                . "l'étape 12, puis assemblage du KPI 6).\nRien de mesuré ne les départage, et les "
                . 'départager autrement nommerait un plan que rien ne fonde.',
            );
            foreach ($refused as $name => $count) {
                $io->writeln(sprintf('  %-42s %d chaînes ex æquo', $name, $count));
            }
        }

        return Command::SUCCESS;
    }

    /**
     * La comparaison chiffrée des chaînes de chaque deck — **l'entrée du critère de sélection, pas
     * sa conclusion.**
     *
     * Aucune colonne n'en classe une autre et aucune ligne n'est marquée « la meilleure » : c'est
     * la même règle de lecture que la table croisée de l'étape 10, où une ligne ne se somme pas.
     *
     * @param list<Deck> $decks
     */
    private function compare(SymfonyStyle $io, array $decks): int
    {
        $rows = [];
        $distribution = ['0' => 0, '1' => 0, '2+' => 0];
        $unreachable = 0;

        foreach ($decks as $deck) {
            $name = (string) $deck->getName();
            $candidates = $this->candidates->of($deck);
            $plannable = array_values(array_filter(
                $candidates,
                static fn (ChainCandidate $c): bool => $c->isPlannable(),
            ));
            $unreachable += \count($candidates) - \count($plannable);

            $bucket = \count($plannable) === 0 ? '0' : (\count($plannable) === 1 ? '1' : '2+');
            ++$distribution[$bucket];

            if ($candidates === []) {
                $rows[] = [$name, '—', '—', '—', '—', '—', '—', '—'];
                continue;
            }

            foreach ($candidates as $position => $candidate) {
                $rows[] = [
                    $position === 0 ? $name : '',
                    $candidate->key,
                    $candidate->nature ?? '—',
                    self::probability($candidate),
                    (string) $candidate->providerCopies . '/' . $candidate->consumerCopies,
                    (string) $candidate->bottleneckCopies(),
                    $candidate->ceiling === null ? '—' : '≤' . $candidate->ceiling,
                    match ($candidate->unplannableReason()) {
                        'practically_inert' => '<comment>lien inerte</comment>',
                        'inert_in_hand' => '<comment>inerte en main</comment>',
                        'out_of_hand' => '<comment>hors main</comment>',
                        'degenerate' => '<comment>un seul bout</comment>',
                        'either_side' => '<comment>côté indécis</comment>',
                        'no_assembly' => '<comment>plafond sans assemblage</comment>',
                        default => '',
                    },
                ];
            }
        }

        $io->table(
            ['Deck', 'Chaîne', 'Nature', 'Assemblage T0', 'Copies P/C', 'Goulot', 'Plafond', ''],
            $rows,
        );

        $io->writeln(sprintf(
            "%d deck(s), chaînes <info>utilisables comme plan</info> — <info>%d sans</info>, %d à une "
            . "seule, <comment>%d à plusieurs</comment>. %d chaîne(s) écartée(s).\n\n"
            . "« Assemblage T0 » est le <info>KPI 6</info> posé sur les deux extrémités : tenir au moins\n"
            . "une carte de CHAQUE bout dans la main d'OUVERTURE (4 cartes) — la population que la 117\n"
            . "juge, et celle des formes closes de l'étape 10.\n"
            . "  <comment>*</comment> suffixe le chiffre quand une extrémité est garantie (Chosen Champion, Legend) :\n"
            . "    le KPI la tient pour toujours disponible, le critère de mulligan la cherche en main.\n"
            . "    Le nombre reste juste, il ne répond simplement pas à la question du mulligan.\n"
            . "  <comment>inerte en main</comment> marque une chaîne qui fonctionne — mais dont toutes les cartes\n"
            . "    COMPTÉES d'une extrémité sont démontrées inertes : ses seuls couples vivants sont\n"
            . "    portés par des cartes qu'aucune main ne tire (sideboard, Champion Zone, Legend).\n"
            . "  <comment>hors main</comment> marque une chaîne dont une extrémité n'a AUCUN exemplaire tirable :\n"
            . "    aucune main ne peut s'en approcher, donc elle ne peut pas être un plan.\n"
            . "  <comment>un seul bout</comment> marque une chaîne dont les deux extrémités sont la même carte —\n"
            . "    le KPI ne sait rien en chiffrer, et le critère y mesurerait la présence d'UNE carte.\n"
            . 'Les colonnes ne se somment pas et ne se classent pas — un score de synergie est interdit.',
            \count($decks),
            $distribution['0'],
            $distribution['1'],
            $distribution['2+'],
            $unreachable,
        ));

        return Command::SUCCESS;
    }

    /**
     * Le chiffre, **et l'aveu quand il ne répond pas à la question posée**.
     *
     * L'astérisque marque une extrémité garantie : le KPI la retire de son inclusion-exclusion, le
     * critère de mulligan continue de la chercher en main. Publier le nombre nu le ferait lire
     * comme une réponse au mulligan, ce qu'il n'est pas.
     */
    private static function probability(ChainCandidate $candidate): string
    {
        $probability = $candidate->assemblyAtOpening();
        if ($probability === null) {
            return '—';
        }

        return number_format($probability, 4, ',', ' ')
            . ($candidate->assemblyAnswersTheMulligan() ? '' : ' *');
    }

    /** @return list<Deck> */
    private function decksOf(mixed $name): array
    {
        if (\is_string($name) && $name !== '') {
            $deck = $this->deckRepository->findOneBy(['name' => $name]);

            return $deck === null ? [] : [$deck];
        }

        return $this->deckRepository->findBy([], ['name' => 'ASC']);
    }
}
