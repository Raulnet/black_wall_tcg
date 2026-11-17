<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Coverage\CardState;
use App\Plugin\OnePieceCardGame\Game\Coverage\LedgerViews;
use App\Plugin\OnePieceCardGame\Game\Draft;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/** What `onepiece:engine:coverage` prints of a ledger: a view, or one card (fiche 4.2). */
#[Draft]
final class LedgerRender
{
    /** @param array<string, mixed> $ledger */
    public static function view(OutputInterface $output, string $format, array $ledger, string $view): void
    {
        $data = match ($view) {
            'missing' => LedgerViews::missing($ledger),
            'singletons' => LedgerViews::singletons($ledger),
            'ast' => LedgerViews::forAst($ledger),
            'cards' => LedgerViews::cards($ledger),
            default => array_intersect_key($ledger, array_flip(['total', 'groups', 'decks'])),
        };
        if (ReportTables::JSON === $format) {
            ReportTables::json($output, $data);

            return;
        }
        $tables = new ReportTables($output, $format);
        match ($view) {
            'missing', 'singletons' => self::missing($tables, $data, $view),
            'ast', 'cards' => self::cards($tables, $data, $view),
            default => self::summary($tables, $data),
        };
    }

    /** @param array<string, mixed> $ledger */
    public static function card(OutputInterface $output, string $format, array $ledger, string $number): int
    {
        $cards = is_array($ledger['cards'] ?? null) ? $ledger['cards'] : [];
        $row = $cards[$number] ?? null;
        if (!is_array($row)) {
            $output->writeln(sprintf('<error>%s n\'est dans aucune liste lue (essayer --corpus).</error>', $number));

            return Command::INVALID;
        }
        if (ReportTables::JSON === $format) {
            ReportTables::json($output, [$number => $row]);

            return Command::SUCCESS;
        }
        self::cards(new ReportTables($output, $format), [['number' => $number, 'weight' => array_sum($row['decks']),
            'state' => $row['state'], 'remainders' => $row['remainders'] ?? []]], 'cards');

        return Command::SUCCESS;
    }

    /** @param array<mixed> $data */
    private static function summary(ReportTables $tables, array $data): void
    {
        $states = array_map(static fn (CardState $state): string => $state->value, CardState::cases());
        $rows = [];
        $levels = ['total' => ['total' => $data['total']], 'groupe' => $data['groups'], 'deck' => $data['decks']];
        foreach ($levels as $kind => $counts) {
            foreach ($counts as $name => $count) {
                $rows[] = [sprintf('%s %s', $kind, $name), $count['cards'], ...array_map(
                    static fn (string $state): string => sprintf(
                        '%d (%d ex.)',
                        $count['byState'][$state],
                        $count['copiesByState'][$state],
                    ),
                    $states,
                )];
            }
        }
        $tables->title('Le registre du moteur — cartes distinctes (exemplaires) par état');
        $tables->table(['', 'cartes', ...$states], $rows);
        $tables->lines(['Hors du registre statique : `Resolve/Interference` (ce qu\'une AUTRE carte en jeu fait à'
            . ' l\'effet), deux effets de cartes différentes ouverts ensemble, les conditions et le coût que la'
            . ' règle lit à l\'ouverture. Le rapport des parties (`onepiece:game:skipped`) les voit.']);
    }

    /** @param array<mixed> $entries */
    private static function missing(ReportTables $tables, array $entries, string $view): void
    {
        $tables->title('singletons' === $view
            ? 'Les manques portés par UNE seule carte — les mécaniques uniques'
            : 'Ce qui manque, au grain de la capacité');
        $tables->table(['cause', 'manque', 'effets', 'cartes', 'exemplaires', 'numéros'], array_map(
            static fn (array $entry): array => [$entry['cause'], $entry['missing'], $entry['effects'], $entry['cards'],
                $entry['weight'], implode(', ', $entry['numbers'])],
            $entries,
        ));
    }

    /** @param array<mixed> $cards */
    private static function cards(ReportTables $tables, array $cards, string $view): void
    {
        $tables->title('ast' === $view
            ? 'Pour l\'AST — les cartes des listes dont un reste est de cause `ast`, par exemplaires joués'
            : 'Les cartes dont un effet n\'est pas exécutable en entier');
        $rows = [];
        foreach ($cards as $card) {
            foreach ($card['remainders'] as $remainder) {
                $rows[] = [$card['number'], $card['weight'], $card['state'], $remainder['effect'],
                    implode(', ', $remainder['windows']), $remainder['cause'], $remainder['missing'],
                    $remainder['text'] ?? ''];
            }
        }
        $tables->table(['carte', 'ex.', 'état', 'effet', 'fenêtres', 'cause', 'manque', 'texte non lu'], $rows);
        if ('ast' === $view) {
            $tables->lines(['Chaque carte se lit dans le registre du compilateur : '
                . '`make onepiece-ast-ledger ARGS="--card=<numéro>"`.']);
        }
    }
}
