<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Exception\DeckIndexNotCompiled;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexCompiler;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:deck-index:build` — **l'index de chaque deck qui a un Playbook**, compilé contre l'index
 * général et écrit à côté du Playbook (task E2/4.3) : `Resources/Decks/{slug}.index.json`, suivi dans git.
 *
 * ```bash
 * php bin/console riftbound:deck-index:build                     # les decks déclarés, et retire les orphelins
 * php bin/console riftbound:deck-index:build --deck=lux_infinite_combo
 * php bin/console riftbound:deck-index:build --dry-run           # compile et rapporte, n'écrit ni ne retire rien
 * ```
 *
 * <a id="separee"></a>
 * **Séparée de `riftbound:playbook:derive`** (⚖️ E2-9) : l'index dépend de deux sources, le Playbook et l'index
 * général. Reconstruire l'index général doit recompiler tous les index de deck sans redériver un Playbook — la
 * cascade : un changement de l'AST invalide tous les index, un changement du Playbook d'un deck n'invalide que le sien.
 * `make deck-index` les joue l'une après l'autre ; ni l'une ni l'autre n'est dans `make db` (un fichier, pas une table).
 *
 * <a id="orphelin"></a>
 * **Jamais un index sans Playbook** : un `{slug}.index.json` dont le slug n'est déclaré par aucun Playbook est retiré
 * ({@see DeckIndexWriter::remove()}) et compté — il se lirait sinon comme l'index courant d'un plan qui n'existe plus.
 *
 * <a id="refus"></a>
 * **Un refus ne stoppe pas les autres decks, et rend un code non nul** : chaque `DeckIndexNotCompiled` est rapporté
 * avec son motif nommé (`DeckIndexNotCompiled#refus`), aucun index n'est écrit au mieux à sa place, et la commande
 * finit en échec dès qu'il y en a un — `make deck-index` rougit sur un deck qui ne se compile pas.
 *
 * <a id="idempotent"></a>
 * **Deux passages ne produisent aucun diff** : `DeckIndexWriter#date`. Le rapport dit ce qui a réellement changé
 * (`écrit` / `inchangé`), pas ce qui a été parcouru.
 */
#[AsCommand(
    name: 'riftbound:deck-index:build',
    description: 'Compiles each deck\'s playbook against the interaction index into {slug}.index.json',
)]
final class RiftboundBuildDeckIndexCommand extends Command
{
    public function __construct(
        private readonly DeckPlaybookLoader $playbooks,
        private readonly DeckIndexCompiler $compiler,
        private readonly DeckIndexWriter $writer,
        private readonly RiftboundDeckListParser $decks,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('deck', 'd', InputOption::VALUE_REQUIRED, 'Restrict to one deck, by slug or by name')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Compile and report, write and remove nothing')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = $input->getOption('dry-run') === true;
        $deck = $input->getOption('deck');
        $only = \is_string($deck) && $deck !== '' ? $this->decks->deckSlugFromName($deck) : null;
        $declared = $this->playbooks->declaredSlugs();

        [$rows, $written, $unchanged, $refused, $classification] = $this->build(
            $only === null ? $declared : [$only],
            $dryRun,
        );
        $removed = $this->removeOrphans($declared, $only, $dryRun);

        $io->table(['Deck', 'Cartes', 'Usages', 'Refus', 'Non servis', 'Non classées', 'Fichier'], $rows);
        if ($classification !== null) {
            $io->writeln(sprintf('Classification : <info>%s</info>', $classification));
        }
        $io->writeln(sprintf(
            '%d deck(s) — <info>%d écrit(s)</info>, %d inchangé(s), <comment>%d refusé(s)</comment>, '
            . '%d index sans Playbook %s%s.',
            \count($rows) + \count($refused),
            $written,
            $unchanged,
            \count($refused),
            \count($removed),
            $dryRun ? 'à retirer' : 'retiré(s)',
            $dryRun ? ' — <comment>dry-run, rien n\'est écrit</comment>' : '',
        ));
        $this->reportRefusals($io, $refused, $removed);

        return $refused === [] ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param list<string> $slugs
     *
     * @return array{list<list<string>>, int, int, array<string, DeckIndexNotCompiled>, ?string}
     */
    private function build(array $slugs, bool $dryRun): array
    {
        $today = date('Y-m-d');
        $rows = [];
        $written = $unchanged = 0;
        $refused = [];
        $classification = null;

        foreach ($slugs as $slug) {
            try {
                $index = $this->compiler->compile($slug);
            } catch (DeckIndexNotCompiled $refusal) {
                $refused[$slug] = $refusal;
                continue;
            }
            $classification ??= (string) $index->version->classification;

            if ($dryRun) {
                $status = 'dry-run';
            } elseif ($this->writer->write($index, $today)) {
                $status = 'écrit';
                ++$written;
            } else {
                $status = 'inchangé';
                ++$unchanged;
            }
            $rows[] = self::row($index, $status);
        }

        return [$rows, $written, $unchanged, $refused, $classification];
    }

    /**
     * `#orphelin` — les index présents sans Playbook déclaré ; restreint au deck nommé quand `--deck` l'est.
     *
     * @param list<string> $declared
     *
     * @return list<string>
     */
    private function removeOrphans(array $declared, ?string $only, bool $dryRun): array
    {
        $orphans = array_values(array_filter(
            array_diff($this->writer->indexedSlugs(), $declared),
            static fn (string $slug): bool => $only === null || $slug === $only,
        ));
        if (!$dryRun) {
            foreach ($orphans as $slug) {
                $this->writer->remove($slug);
            }
        }

        return $orphans;
    }

    /**
     * @param array<string, DeckIndexNotCompiled> $refused
     * @param list<string>                        $removed
     */
    private function reportRefusals(SymfonyStyle $io, array $refused, array $removed): void
    {
        foreach ($removed as $slug) {
            $io->writeln(sprintf('  <comment>sans Playbook</comment>  %s', $slug));
        }
        if ($refused === []) {
            return;
        }
        $io->writeln('');
        $io->writeln('Refusés — <comment>aucun index n\'est écrit au mieux à leur place</comment> :');
        foreach ($refused as $slug => $refusal) {
            $io->writeln(sprintf('  %-42s <error>%s</error>  %s', $slug, $refusal->refusal, $refusal->getMessage()));
        }
    }

    /** @return list<string> */
    private static function row(DeckIndex $index, string $status): array
    {
        $usages = 0;
        foreach ($index->cards as $cardUsages) {
            $usages += \count($cardUsages);
        }

        return [
            $index->deck,
            (string) \count($index->cards),
            (string) $usages,
            (string) \count($index->refused),
            (string) \count($index->unservable),
            (string) \count($index->unclassified),
            $status,
        ];
    }
}
