<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Draft;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The two text forms of the reports of fiche 4.2 — `text` (Symfony tables) and `markdown` (pipe tables) — written by
 * one hand so that both say the same rows; `json` is written by the commands, whole.
 */
#[Draft]
final readonly class ReportTables
{
    public const string TEXT = 'text';
    public const string MARKDOWN = 'markdown';
    public const string JSON = 'json';
    public const array FORMATS = [self::TEXT, self::MARKDOWN, self::JSON];

    public function __construct(private OutputInterface $output, private string $format)
    {
    }

    public function title(string $title): void
    {
        if (self::MARKDOWN === $this->format) {
            $this->output->writeln(['', '## ' . $title, '']);

            return;
        }
        (new SymfonyStyle(new ArrayInput([]), $this->output))->section($title);
    }

    /** @param array<mixed> $lines */
    public function lines(array $lines): void
    {
        $prefix = self::MARKDOWN === $this->format ? '- ' : '  ';
        foreach ($lines as $line) {
            $this->output->writeln($prefix . self::cell($line), OutputInterface::OUTPUT_RAW);
        }
    }

    /**
     * @param list<string>        $headers
     * @param array<array<mixed>> $rows
     */
    public function table(array $headers, array $rows): void
    {
        $rows = array_values(array_map(
            static fn (array $row): array => array_values(array_map(self::cell(...), $row)),
            $rows,
        ));
        if ([] === $rows) {
            $this->lines(['(rien)']);

            return;
        }
        if (self::MARKDOWN !== $this->format) {
            (new SymfonyStyle(new ArrayInput([]), $this->output))->table($headers, $rows);

            return;
        }
        $cell = static fn (string $value): string => str_replace('|', '\|', $value);
        $this->output->writeln('| ' . implode(' | ', $headers) . ' |', OutputInterface::OUTPUT_RAW);
        $this->output->writeln('|' . str_repeat('---|', count($headers)), OutputInterface::OUTPUT_RAW);
        foreach ($rows as $row) {
            $this->output->writeln('| ' . implode(' | ', array_map($cell, $row)) . ' |', OutputInterface::OUTPUT_RAW);
        }
    }

    private static function cell(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** @param array<mixed> $data */
    public static function json(OutputInterface $output, array $data): void
    {
        $output->writeln(json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ), OutputInterface::OUTPUT_RAW);
    }
}
