<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\BookTable;
use App\Plugin\CyberpunkTCG\Playbook\HandTable;
use App\Plugin\CyberpunkTCG\Playbook\PlanTable;
use App\Plugin\CyberpunkTCG\Playbook\PlayWeight;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:playbook:show yyr_river` — cyberpunk E17/4.1: the playbook of a list as tables a person
 * reads ({@see BookTable}), one by opponent signature and by position; `document/playbook/README.md#lire`. It reads
 * the files `cyberpunk:playbook:derive` wrote, and neither the database nor the engine.
 */
#[AsCommand(
    name: 'cyberpunk:playbook:show',
    description: 'Shows the playbook of a Cyberpunk TCG deck list: its plays, their line and their weight by matchup',
)]
final class CyberpunkPlaybookShowCommand extends Command
{
    private const array POSITIONS = ['first' => 'en jouant premier', 'second' => 'en jouant second'];

    public function __construct(private readonly BookFiles $files)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('list', InputArgument::REQUIRED, 'A deck list of Resources/Decks/, without its extension')
            ->addOption('opponent', null, InputOption::VALUE_REQUIRED, 'Against this signature only: `bbg`')
            ->addOption('position', null, InputOption::VALUE_REQUIRED, '`first` or `second` only');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $opponent = $input->getOption('opponent');
        $position = $input->getOption('position');
        if (null !== $position && !isset(self::POSITIONS[$position])) {
            $io->error('--position : first ou second.');

            return Command::INVALID;
        }
        try {
            $file = BookFiles::playbook($input->getArgument('list'));
            $playbook = json_decode($this->read($file), true, 512, \JSON_THROW_ON_ERROR);
            $table = BookTable::of($playbook, $this->read(BookFiles::LIBRARY));
            $signatures = array_column($playbook['matchups'], 'signature');
            if (null !== $opponent && !\in_array($opponent, $signatures, true)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Aucune campagne n\'a joué cette liste contre `%s`. Elle a joué contre : %s.',
                    $opponent,
                    implode(', ', $signatures),
                ));
            }
        } catch (\InvalidArgumentException $refused) {
            $io->error($refused->getMessage());

            return Command::FAILURE;
        }
        self::head($io, $playbook);
        foreach (CampaignCombos::POSITIONS as $at) {
            if (isset($playbook['plans']) && ($position ?? $at) === $at) {
                $io->section('Le plan par défaut, tous adversaires confondus, '.self::POSITIONS[$at]);
                self::plans($io, $playbook['plans']['generalist'][$at]);
                self::hands($io, $playbook['hands'] ?? null, $playbook['hands']['generalist'][$at] ?? []);
            }
        }
        $plans = array_column($playbook['plans']['matchups'] ?? [], null, 'signature');
        $hands = array_column($playbook['hands']['matchups'] ?? [], null, 'signature');
        foreach ($playbook['matchups'] as $matchup) {
            foreach (CampaignCombos::POSITIONS as $at) {
                if (($opponent ?? $matchup['signature']) === $matchup['signature'] && ($position ?? $at) === $at) {
                    self::matchup($io, $table, $matchup, $at);
                    self::plans($io, $plans[$matchup['signature']][$at] ?? PlayWeight::UNWRITTEN);
                    self::hands($io, $playbook['hands'] ?? null, $hands[$matchup['signature']][$at] ?? []);
                }
            }
        }

        return Command::SUCCESS;
    }

    /** @throws \InvalidArgumentException it is not there */
    private function read(string $file): string
    {
        return $this->files->text($file) ?? throw new \InvalidArgumentException(\sprintf(
            '%s n\'existe pas : `make cyberpunk-playbook-derive` l\'écrit, si une campagne étudie cette liste.',
            $file,
        ));
    }

    /**
     * Nothing at all when no campaign counted the journeys there.
     *
     * @param array<string, mixed> $answer that of a position, in `plans`
     */
    private static function plans(SymfonyStyle $io, array $answer): void
    {
        if ('weighed' !== $answer['answer']) {
            return;
        }
        ['plans' => $plans, 'once' => $once, 'line' => $line] = PlanTable::of($answer);
        $io->writeln(\sprintf(
            '%d plan(s) écrits, dont %d joués dans une seule partie%s',
            $plans,
            $once,
            [] === $line ? '.' : '. Le premier, puis sa ligne, un pas par rang :',
        ));
        if ([] !== $line) {
            $io->table(PlanTable::HEADERS, $line);
        }
    }

    /**
     * Nothing at all when no campaign counted the opening hand there.
     *
     * @param array<string, mixed>|null $hands  those of the playbook
     * @param array<string, mixed>      $answer that of a position
     */
    private static function hands(SymfonyStyle $io, ?array $hands, array $answer): void
    {
        if (null === $hands || 'weighed' !== ($answer['answer'] ?? null)) {
            return;
        }
        $io->writeln(\sprintf(
            'La main de départ : %d mains gardées, %d parties, %d victoires. %s.',
            $answer['kept']['hands'],
            $answer['kept']['games'],
            $answer['kept']['wins'],
            HandTable::redraw($answer),
        ));
        $ultimate = HandTable::ultimate($answer);
        if (null !== $ultimate) {
            $io->writeln('La main ultime du premier plan : '.$ultimate.'.');
        }
        $io->table(HandTable::HEADERS, HandTable::of($answer, $hands['cards']));
    }

    /** @param array<string, mixed> $playbook */
    private static function head(SymfonyStyle $io, array $playbook): void
    {
        $io->title(\sprintf('Le playbook de %s (%s)', $playbook['deck']['list'], $playbook['deck']['signature']));
        $io->writeln([
            'Legends : '.implode(', ', $playbook['deck']['legends']),
            \sprintf('%d plays, %d débuts', \count($playbook['plays']), \count($playbook['starts'])),
            '◆ : la carte que la ligne de ce début joue ensuite. Parties et value : document/playbook/README.md#lire.',
        ]);
        if ([] !== $playbook['discarded']) {
            $io->section('Écartés pour cette liste');
            $io->listing(array_map(static fn (array $play): string => \sprintf(
                '%s (%s) : %s',
                implode(' → ', $play['cards']),
                ComboLinks::of($play['links']),
                $play['reason'],
            ), $playbook['discarded']));
        }
    }

    /** @param array<string, mixed> $matchup */
    private static function matchup(SymfonyStyle $io, BookTable $table, array $matchup, string $position): void
    {
        $signature = $matchup['signature'];
        $campaigns = $matchup[$position]['campaigns'];
        $io->section(\sprintf(
            'Contre %s, %s : %d parties, %d victoires, %d campagne(s)',
            $signature,
            self::POSITIONS[$position],
            array_sum(array_column($campaigns, 'games')),
            array_sum(array_column($campaigns, 'wins')),
            \count($campaigns),
        ));
        foreach ([
            [BookTable::CHAINS, $table->chains($signature, $position)],
            [BookTable::COUNTERS, $table->counters($signature, $position)],
        ] as [$headers, $rows]) {
            if ([] !== $rows) {
                $io->table($headers, $rows);
            }
        }
        self::labels($io, $table->labels($signature, $position));
        $silent = $table->silent($signature, $position);
        $io->writeln(\sprintf(
            'Pas montrés : %d play(s) que personne n\'a joués, %d dont aucune campagne n\'a écrit la ligne.',
            $silent['never'],
            $silent['unwritten'],
        ));
    }

    /**
     * Nothing at all when no weight carries its sums.
     *
     * @param array{labels: list<array{play: string, value: int, brings: string, costs: string}>, without: int} $of
     */
    private static function labels(SymfonyStyle $io, array $of): void
    {
        if ([] === $of['labels']) {
            return;
        }
        $io->writeln([
            'Ce que ces plays apportent et coûtent, en points. « Coûte » ne dit pas que le play en est la cause.',
            '',
        ]);
        foreach ($of['labels'] as ['play' => $play, 'value' => $value, 'brings' => $brings, 'costs' => $costs]) {
            $io->writeln([
                \sprintf(' %s : value %d', $play, $value),
                '   apporte : '.$brings,
                '   coûte : '.$costs,
            ]);
        }
        $io->newLine();
        if (0 !== $of['without']) {
            $io->writeln(\sprintf(
                'Sans ces deux listes : %d play(s) joués, dont une campagne n\'a pas relevé ce qu\'ils rapportent.',
                $of['without'],
            ));
        }
    }
}
