<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Playbook\PlaybookRefused;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\DerivedBook;
use App\Plugin\CyberpunkTCG\Playbook\PlayedCampaign;
use App\Plugin\CyberpunkTCG\Playbook\StoredBook;
use App\Plugin\CyberpunkTCG\Playbook\WrittenIndex;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\SeriesPlan;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:playbook:derive` — cyberpunk E17/4.1: writes the library of the plays, its index and the
 * playbook of each list from the finished campaigns of a scenario ({@see StoredBook});
 * `document/playbook/README.md#deriver`. It plays nothing and reads no engine.
 *
 * - everything is derived before anything is written: an error leaves the files as they were;
 * - a playbook no campaign studies any more is removed: it would cite a library that is gone;
 * - **`--deck`** derives the library, its index and that playbook alone, and names the others when they no longer go
 *   with it;
 * - **`--index`** writes the index alone, from the library on the disk ({@see WrittenIndex}): no database is read;
 * - **`--dry-run`** says what it would write, and which campaigns each list is derived from
 *   ({@see DerivedBook::sources()});
 * - **`--check`** says what it would write too, and exits `1` when a tracked file differs, is missing or is one too
 *   many.
 */
#[AsCommand(
    name: 'cyberpunk:playbook:derive',
    description: 'Writes the Cyberpunk TCG library of the plays and the playbooks from the stored campaigns',
)]
final class CyberpunkPlaybookDeriveCommand extends Command
{
    private const string KEPT = 'identique';

    public function __construct(
        private readonly GameRepository $games,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly CyberpunkCampaignLists $lists,
        private readonly StoredBook $book,
        private readonly WrittenIndex $index,
        private readonly BookFiles $files,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('scenario', null, InputOption::VALUE_REQUIRED, 'Its campaigns; by default, those of the series')
            ->addOption('deck', null, InputOption::VALUE_REQUIRED, 'The library, its index, and this playbook only')
            ->addOption('index', null, InputOption::VALUE_NONE, 'The index alone, from the library: no database')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Say what would be written, and write nothing')
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when a tracked file differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $alone = true === $input->getOption('index');
        $deck = $input->getOption('deck');
        if ($alone && (null !== $deck || null !== $input->getOption('scenario'))) {
            $io->error('`--index` ne lit aucune campagne : il va sans `--deck` ni `--scenario`.');

            return Command::INVALID;
        }
        $scenario = $input->getOption('scenario') ?? SeriesPlan::scenarioOf(\count($this->lists->tracked()));
        try {
            $book = $alone ? null : $this->book->of($this->game($scenario), $scenario, $deck);
            $texts = $book->texts ?? $this->index->texts();
        } catch (\InvalidArgumentException|PlaybookRefused $refused) {
            $io->error([
                $refused->getMessage(),
                'Rien n\'est écrit. Que faire, erreur par erreur : document/playbook/README.md#erreurs.',
            ]);

            return Command::FAILURE;
        }
        // One playbook alone says nothing of the others, nor does the index.
        $gone = null === $deck && !$alone ? array_diff($this->files->playbooks(), array_keys($texts)) : [];
        $texts += array_fill_keys($gone, null);
        $io->writeln($alone ? 'Depuis '.BookFiles::LIBRARY : \sprintf('Scénario %s', $scenario));
        if (null !== $book && true === $input->getOption('dry-run')) {
            self::sources($io, $book, null === $deck);
        }

        return $this->settled($io, $input, $texts);
    }

    /**
     * The campaigns each playbook reads, and those it leaves aside, by their number in the database.
     *
     * @param bool $whole every playbook was derived: a campaign none of them reads can be told
     */
    private static function sources(SymfonyStyle $io, DerivedBook $book, bool $whole): void
    {
        $said = static fn (array $campaigns): string => implode(', ', array_map(
            static fn (PlayedCampaign $of): string => \sprintf('%d%s', $of->number, $of->secondPass ? '*' : ''),
            $campaigns,
        )) ?: '—';
        $rows = $read = $unplanned = [];
        foreach ($book->sources() as $list => ['own' => $own, 'faced' => $faced, 'left' => $left, 'unplanned' => $not]) {
            $rows[] = [$list, $said($own), $said($faced), $said($left)];
            if ([] !== $not) {
                $unplanned[] = \sprintf(
                    'Les plans de %s ne lisent pas %s : d\'autres plays nommés, ou jouée autrement.',
                    $list,
                    $said($not),
                );
            }
            foreach ([...$own, ...$faced] as $campaign) {
                $read[$campaign->number] = true;
            }
        }
        $io->table(['Liste', 'Ses campagnes', 'Lue comme adversaire dans', 'Les siennes, laissées'], $rows);
        $io->writeln(['* : seconde passe. Une liste qui en a une se dérive d\'elle seule.', ...$unplanned]);
        if ($whole) {
            $io->writeln('Dans aucun playbook : '.$said(array_values(array_filter(
                $book->campaigns,
                static fn (PlayedCampaign $of): bool => !isset($read[$of->number]),
            ))).'. La bibliothèque lit toutes les campagnes.');
        }
    }

    /**
     * Shows the files, then checks or writes them.
     *
     * @param non-empty-array<string, string|null> $texts by file; `null` for one to remove
     */
    private function settled(SymfonyStyle $io, InputInterface $input, array $texts): int
    {
        $states = $this->states($texts);
        $io->table(['Fichier', 'Taille', 'Sur le disque'], array_map(static fn (string $file): array => [
            $file,
            null === $texts[$file] ? '—' : \sprintf('%d Ko', (int) ceil(\strlen($texts[$file]) / 1000)),
            $states[$file],
        ], array_keys($texts)));
        $differing = array_filter($states, static fn (string $state): bool => self::KEPT !== $state);
        if (true === $input->getOption('check')) {
            return self::checked($io, \count($differing), !isset($texts[BookFiles::LIBRARY]));
        }
        if (true !== $input->getOption('dry-run')) {
            foreach (array_keys($differing) as $file) {
                $this->files->write($file, $texts[$file]);
            }
        }
        $io->success(match (true) {
            [] === $differing => 'Le livre est à jour : aucun fichier ne change.',
            true === $input->getOption('dry-run') => \sprintf(
                '%d fichier(s) changeraient ; rien n\'est écrit (--dry-run).',
                \count($differing),
            ),
            default => \sprintf('%d fichier(s) changés.', \count($differing)),
        });
        if (isset($texts[BookFiles::LIBRARY])) {
            $this->warn($io, $texts);
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<string, string|null> $texts by file; `null` for one to remove
     *
     * @return array<string, string> what each is on the disk, beside what was derived
     */
    private function states(array $texts): array
    {
        $states = [];
        foreach ($texts as $file => $text) {
            $before = $this->files->text($file);
            $states[$file] = match (true) {
                $text === $before => self::KEPT,
                null === $text => 'en trop',
                null === $before => 'absent',
                default => 'différent',
            };
        }

        return $states;
    }

    private static function checked(SymfonyStyle $io, int $differing, bool $alone): int
    {
        $source = $alone ? 'la bibliothèque écrite donne' : 'les campagnes en base donnent';
        if (0 === $differing) {
            $io->success(\sprintf('Les fichiers suivis sont ceux que %s.', $source));

            return Command::SUCCESS;
        }
        $io->error([
            \sprintf(
                '%d fichier(s) ne sont pas ce que %s, le tableau dit lesquels.',
                $differing,
                $source,
            ),
            'Rien n\'est écrit. `make cyberpunk-playbook-derive'.($alone ? ' ARGS=--index' : '').'` les récrit.',
        ]);

        return Command::FAILURE;
    }

    /**
     * After `--deck`, the playbooks derived from another library.
     *
     * @param non-empty-array<string, string|null> $texts
     */
    private function warn(SymfonyStyle $io, array $texts): void
    {
        $library = json_decode((string) $texts[BookFiles::LIBRARY], true, 512, \JSON_THROW_ON_ERROR)['fingerprint'];
        $others = array_filter(
            array_diff($this->files->playbooks(), array_keys($texts)),
            function (string $file) use ($library): bool {
                $playbook = json_decode((string) $this->files->text($file), true);

                return $library !== ($playbook['library'] ?? null);
            },
        );
        if ([] !== $others) {
            $io->warning('Ces playbooks ne sortent pas de cette bibliothèque. '
                .'`make cyberpunk-playbook-derive` les redérive tous.');
            $io->listing($others);
        }
    }

    /** @throws \InvalidArgumentException no game, or no finished campaign of this scenario */
    private function game(string $scenario): Game
    {
        $game = $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]) ?? throw new \InvalidArgumentException(
            'Le jeu Cyberpunk TCG n\'est pas en base : `cyberpunk:game:create` d\'abord.',
        );
        $scenarios = [];
        foreach ($this->campaigns->summaries($game) as $campaign) {
            if (SimulationCampaignStatus::Finished === $campaign['status'] && null !== $campaign['scenario']) {
                $scenarios[$campaign['scenario']] = $campaign['scenario'];
            }
        }
        if (!isset($scenarios[$scenario])) {
            throw new \InvalidArgumentException(\sprintf(
                'Aucune campagne finie en base sous le scénario `%s`. %s '
                .'`make cyberpunk-playbook-series` joue celles du livre.',
                $scenario,
                [] === $scenarios
                    ? 'Il n\'y en a sous aucun.'
                    : 'Il y en a sous : '.implode(', ', $scenarios).' (`--scenario=`).',
            ));
        }

        return $game;
    }
}
