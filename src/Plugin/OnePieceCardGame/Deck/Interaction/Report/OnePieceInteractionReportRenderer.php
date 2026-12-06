<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Report;

use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The counts of {@see OnePieceInteractionReport} written as text — one-piece E8/2.2. Two formats, the same blocks:
 * `markdown` (each block an anchored heading, a paragraph and a pipe table — what
 * `document/deck-analyse/interactions-counts.md` tracks) and `table` (the console's tables). No date and no path in
 * the output: the same artifacts give the same bytes.
 */
final class OnePieceInteractionReportRenderer
{
    private const string DEMAND = 'Demandent : propre / sans côté / sur soi / adverse';
    private const string PROVIDE = 'Fournissent : texte / caract. / Leader';

    /**
     * @param list<array{anchor: string, heading: string, text?: string, rows?: list<list<string>>}> $blocks
     */
    public function render(array $blocks, bool $markdown): string
    {
        $out = new BufferedOutput();
        foreach ($blocks as $block) {
            if ($markdown) {
                $out->writeln(\sprintf('<a id="%s"></a>', $block['anchor']), OutputInterface::OUTPUT_RAW);
                $out->writeln('## ' . $block['heading'], OutputInterface::OUTPUT_RAW);
            } else {
                $out->writeln($block['heading'], OutputInterface::OUTPUT_RAW);
                $out->writeln(str_repeat('=', mb_strlen($block['heading'])), OutputInterface::OUTPUT_RAW);
            }
            $out->writeln('', OutputInterface::OUTPUT_RAW);
            if (isset($block['text'])) {
                $out->writeln($block['text'], OutputInterface::OUTPUT_RAW);
                $out->writeln('', OutputInterface::OUTPUT_RAW);
            }
            if (isset($block['rows'])) {
                $markdown ? self::pipes($out, $block['rows']) : self::table($out, $block['rows']);
                $out->writeln('', OutputInterface::OUTPUT_RAW);
            }
        }

        return rtrim($out->fetch()) . "\n";
    }

    /**
     * The blocks of one scope — the corpus, or one list.
     *
     * @param array<string, mixed> $scope a scope of {@see OnePieceInteractionReport::scope()}
     *
     * @return list<array{anchor: string, heading: string, text?: string, rows?: list<list<string>>}>
     */
    public function scope(string $anchor, string $title, array $scope): array
    {
        /**
         * @var array<string, array{family: string, demand: array<string, int>, provide: array<string, int>,
         *     rules: list<string>}> $forms
         */
        $forms = $scope['forms'];
        $rows = [['Forme', 'Famille', self::DEMAND, self::PROVIDE, 'Règles']];
        foreach ($forms as $form => $row) {
            $rows[] = ['`' . $form . '`', $row['family'], self::sides($row['demand']), self::origins($row['provide']),
                implode(', ', $row['rules'])];
        }
        /** @var array<string, array{forms: int, demand: array<string, int>, provide: array<string, int>}> $families */
        $families = $scope['families'];
        $byFamily = [['Famille', 'Formes', self::DEMAND, self::PROVIDE]];
        foreach ($families as $family => $row) {
            $byFamily[] = ['`' . $family . '`', (string) $row['forms'], self::sides($row['demand']),
                self::origins($row['provide'])];
        }

        return [
            ['anchor' => $anchor, 'heading' => $title, 'text' => self::summary($scope)],
            ['anchor' => $anchor . '-formes', 'heading' => $title . ' — par forme', 'rows' => $rows],
            ['anchor' => $anchor . '-familles', 'heading' => $title . ' — par famille', 'rows' => $byFamily],
            ['anchor' => $anchor . '-non-lus', 'heading' => $title . ' — ce que l\'index ne lit pas',
                'rows' => self::unread($scope)],
        ];
    }

    /**
     * The lists side by side: their size, then each form's demanders and providers, then what the index leaves unread.
     *
     * @param array<string, array{name: string, scope: array<string, mixed>}> $decks slug => the list's scope
     * @param list<string>                                                    $forms
     *
     * @return list<array{anchor: string, heading: string, text?: string, rows?: list<list<string>>}>
     */
    public function decks(array $decks, array $forms): array
    {
        $slugs = array_keys($decks);
        $sizes = [['Liste', 'Nom', 'Numéros', 'Exemplaires', 'Lus', 'Hors index']];
        $unread = [];
        foreach ($decks as $slug => $deck) {
            $scope = $deck['scope'];
            $sizes[] = [$slug, $deck['name'], (string) $scope['cards'], (string) $scope['copies'],
                (string) $scope['read'], self::outside((array) $scope['outside'])];
            foreach ((array) $scope['unread'] as $reason => $entry) {
                $unread[(string) $reason][$slug] = (int) $entry['cards'];
            }
        }
        $rows = [['Forme', ...$slugs]];
        foreach ($forms as $form) {
            $cells = ['`' . $form . '`'];
            foreach ($decks as $deck) {
                $row = $deck['scope']['forms'][$form];
                $cells[] = $row['demand'][OnePieceInteractionReport::ANY] . ' / '
                    . $row['provide'][OnePieceInteractionReport::ANY];
            }
            $rows[] = $cells;
        }
        ksort($unread, \SORT_STRING);
        $reasons = [['Raison', ...$slugs]];
        foreach ($unread as $reason => $counts) {
            $reasons[] = ['`' . $reason . '`', ...array_map(
                static fn (string $s): string => (string) ($counts[$s] ?? 0),
                $slugs,
            )];
        }

        return [
            ['anchor' => 'listes', 'heading' => 'Les listes de Resources/Decks', 'rows' => $sizes],
            ['anchor' => 'listes-formes', 'heading' => 'Les listes — par forme', 'rows' => $rows,
                'text' => 'Une cellule : cartes qui demandent la forme (tout côté) / cartes qui la fournissent (toute'
                    . ' origine), en numéros ; la règle n\'appartient à aucune carte.'],
            ['anchor' => 'listes-non-lus', 'heading' => 'Les listes — ce que l\'index ne lit pas', 'rows' => $reasons],
        ];
    }

    /** @param array<string, mixed> $scope */
    private static function summary(array $scope): string
    {
        /** @var array<string, int> $carriers */
        $carriers = $scope['carriers'];

        return \sprintf(
            '%d numéros (%d exemplaires), %d lus par l\'index ; hors index : %s. Cartes qui demandent — propre %d,'
            . ' sans côté %d, sur soi %d, adverse %d ; qui fournissent par leur texte %d ; ni demande ni fourniture'
            . ' par le texte %d.',
            $scope['cards'],
            $scope['copies'],
            $scope['read'],
            self::outside((array) $scope['outside']),
            $carriers['own'],
            $carriers['unsided'],
            $carriers['self'],
            $carriers['opponent'],
            $carriers['text'],
            $carriers['none'],
        );
    }

    /**
     * @param array<string, mixed> $scope
     *
     * @return list<list<string>>
     */
    private static function unread(array $scope): array
    {
        $rows = [['Raison', 'Cartes', 'Par forme (cartes)']];
        foreach ((array) $scope['unread'] as $reason => $entry) {
            $forms = array_map(
                static fn (string $form, int $n): string => "`{$form}` {$n}",
                array_keys((array) $entry['forms']),
                array_values((array) $entry['forms']),
            );
            $rows[] = ['`' . $reason . '`', (string) $entry['cards'], implode(', ', $forms)];
        }

        return $rows;
    }

    /** @param array<string, int> $counts */
    private static function sides(array $counts): string
    {
        return implode(' / ', [$counts['own'], $counts['unsided'], $counts['self'], $counts['opponent']]);
    }

    /** @param array<string, int> $counts */
    private static function origins(array $counts): string
    {
        return implode(' / ', [$counts['text'], $counts['characteristic'], $counts['leader']]);
    }

    /** @param array<mixed> $outside */
    private static function outside(array $outside): string
    {
        if ([] === $outside) {
            return 'aucune';
        }

        return implode(', ', array_map(
            static fn (string $state, mixed $n): string => "{$state} {$n}",
            array_map('strval', array_keys($outside)),
            $outside,
        ));
    }

    /** @param list<list<string>> $rows */
    private static function pipes(BufferedOutput $out, array $rows): void
    {
        $header = array_shift($rows) ?? [];
        $out->writeln('| ' . implode(' | ', $header) . ' |', OutputInterface::OUTPUT_RAW);
        $out->writeln('|' . str_repeat('---|', \count($header)), OutputInterface::OUTPUT_RAW);
        foreach ($rows as $row) {
            $out->writeln('| ' . implode(' | ', $row) . ' |', OutputInterface::OUTPUT_RAW);
        }
    }

    /** @param list<list<string>> $rows */
    private static function table(BufferedOutput $out, array $rows): void
    {
        $header = array_shift($rows) ?? [];
        (new Table($out))->setHeaders($header)->setRows($rows)->render();
    }
}
