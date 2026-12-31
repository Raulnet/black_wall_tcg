<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Playbook\PlaybookRefused;
use App\Plugin\CyberpunkTCG\Playbook\AnsweredHand;
use App\Plugin\CyberpunkTCG\Playbook\AnswerTable;
use App\Plugin\CyberpunkTCG\Playbook\BookReader;
use App\Plugin\CyberpunkTCG\Playbook\HandQuestion;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:playbook:hand yyr_river --position=first {six cards}` — cyberpunk E18/4.1: keep or change
 * this opening hand, and what it opens, as the written playbook answers ({@see AnsweredHand});
 * `document/playbook/README.md#demander`. It reads the files of the book, and neither the database nor the engine.
 *
 * An unmeasured answer is an answer: it exits `0`. A hand it refuses does not.
 */
#[AsCommand(
    name: 'cyberpunk:playbook:hand',
    description: 'Keep or change an opening hand of a Cyberpunk TCG deck list, as its playbook answers',
)]
final class CyberpunkPlaybookHandCommand extends Command
{
    private const array POSITIONS = ['first' => 'en jouant premier', 'second' => 'en jouant second'];

    /** How many plans and beliefs are shown without `--all`; the others are counted. */
    private const int SHOWN = 5;

    public function __construct(private readonly BookReader $book)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('list', InputArgument::REQUIRED, 'A deck list of Resources/Decks/, without its extension')
            ->addArgument('hand', InputArgument::IS_ARRAY, 'Its six cards, by slug, one repeated as it is held')
            ->addOption('position', null, InputOption::VALUE_REQUIRED, '`first` or `second`')
            ->addOption('opponent', null, InputOption::VALUE_REQUIRED, 'Against this signature: `bbg`')
            ->addOption('board', null, InputOption::VALUE_REQUIRED, 'The Legends there, `a,b` (default: the three)')
            ->addOption('face-up', null, InputOption::VALUE_REQUIRED, 'Those of the board that are face up, `a,b`')
            ->addOption('all', null, InputOption::VALUE_NONE, 'Every plan and every belief')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, '`text` or `json`', 'text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $position = $input->getOption('position');
        $format = $input->getOption('format');
        if (!isset(self::POSITIONS[$position]) || !\in_array($format, ['text', 'json'], true)) {
            $io->getErrorStyle()->error('--position : first ou second. --format : text ou json.');

            return Command::INVALID;
        }
        try {
            $playbook = $this->book->playbook($input->getArgument('list'));
            $question = new HandQuestion(
                $playbook,
                $input->getOption('opponent'),
                $position,
                $input->getArgument('hand'),
                self::slugs($input->getOption('board')),
                self::slugs($input->getOption('face-up')) ?? [],
            );
            $faults = $question->faults();
            if ([] !== $faults) {
                $errors = $io->getErrorStyle();
                $errors->error('La main est refusée.');
                $errors->listing($faults);
                $errors->writeln($question->deck());

                return Command::FAILURE;
            }
            $answered = $question->answer();
        } catch (\InvalidArgumentException|PlaybookRefused $refused) {
            $io->getErrorStyle()->error($refused->getMessage());

            return Command::FAILURE;
        }
        if ('json' === $format) {
            $output->writeln(json_encode(
                $answered->data(),
                \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
            ), OutputInterface::OUTPUT_RAW);
        } else {
            self::show($io, $answered, $playbook['deck']['list'], (bool) $input->getOption('all'));
        }

        return Command::SUCCESS;
    }

    /** @return list<string>|null `null` when the option is not given, none when it is empty */
    private static function slugs(?string $option): ?array
    {
        return null === $option ? null : HandQuestion::slugs($option);
    }

    private static function show(SymfonyStyle $io, AnsweredHand $answered, string $list, bool $all): void
    {
        $asked = $answered->asked;
        $table = new AnswerTable($answered);
        $io->title(\sprintf(
            'Une main de %s, %s, %s',
            $list,
            null === $asked->signature ? 'adversaire inconnu' : 'contre '.$asked->signature,
            self::POSITIONS[$asked->position],
        ));
        $io->writeln([...$table->sources(), '', $table->decision(), ...$table->sample()]);
        $io->writeln(\sprintf(
            'Rien ne prouve encore cette réponse : `make cyberpunk-playbook-mulligan DECK=%s` la confronte '
            .'aux parties.',
            $list,
        ));
        $io->table(AnswerTable::HEADERS, $table->hand());
        if (\count($asked->hand) !== \count(array_unique($asked->hand))) {
            $io->writeln('Un second exemplaire ne compte pas dans la valeur.');
        }
        $up = array_diff($asked->board, $asked->faceDown);
        $io->writeln([
            'Board : '.([] === $asked->board ? 'aucune Legend' : implode(', ', $asked->board))
                .([] === $up ? '' : ' ; face visible : '.implode(', ', $up)),
            $table->functional(),
        ]);
        self::entries($io, 'Les plans ouverts', $table->opened(), $all);
        self::entries($io, 'Les croyances de plan', $table->beliefs(), $all);
    }

    /** @param list<string> $entries */
    private static function entries(SymfonyStyle $io, string $title, array $entries, bool $all): void
    {
        $io->section(\sprintf('%s : %d', $title, \count($entries)));
        $shown = $all ? $entries : \array_slice($entries, 0, self::SHOWN);
        $io->writeln($shown);
        if (\count($shown) < \count($entries)) {
            $io->writeln(\sprintf(
                '%d autre(s), dans l\'ordre du livre : --all, ou --format=json.',
                \count($entries) - \count($shown),
            ));
        }
    }
}
