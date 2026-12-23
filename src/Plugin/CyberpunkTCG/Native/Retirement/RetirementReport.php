<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/** The tracked report of what still depends on the PHP engine: `document/engine/retrait.md` (cyberpunk E12/0.1). */
final readonly class RetirementReport
{
    public const string PATH = 'src/Plugin/CyberpunkTCG/document/engine/retrait.md';

    /**
     * @param list<ReaderLine>      $lines
     * @param array<string, string> $sheets the title of each sheet, by number
     */
    public function __construct(private array $lines, private array $sheets)
    {
    }

    /** @return list<ReaderLine> the lines the guard refuses: no sheet, or a sheet the stage does not have */
    public function refused(): array
    {
        return array_values(array_filter($this->lines, fn (ReaderLine $line): bool => $line->isUnassigned()
            || [] !== array_diff($line->sheets, array_map('strval', array_keys($this->sheets)))));
    }

    /** @return list<ReaderLine> the lines whose gap is declared */
    public function gaps(): array
    {
        return array_values(array_filter($this->lines, static fn (ReaderLine $line): bool => null !== $line->gap));
    }

    /** @return list<array{string, int, string}> each family: its title, its files, its sheets */
    public function summary(): array
    {
        $rows = [];
        foreach (ReaderFamily::cases() as $family) {
            $lines = $this->of($family);
            $sheets = [];
            foreach ($lines as $line) {
                array_push($sheets, ...explode(', ', $line->sheet()));
            }
            $sheets = array_unique($sheets);
            sort($sheets);
            $rows[] = [$family->title(), self::files($lines), implode(', ', $sheets)];
        }

        return $rows;
    }

    public function total(): int
    {
        return self::files($this->lines);
    }

    public function markdown(): string
    {
        $blocks = [
            '# Le retrait du moteur PHP — ce qui le lit encore',
            'Généré par `cyberpunk:engine:readers --write` — **ne pas éditer à la main** : '
                . '`make cyberpunk-engine-readers-check` rougit quand il ne correspond plus au dépôt. Tout ce qui '
                . 'dépend du moteur PHP hors de son dossier, et la fiche '
                . 'd\'[E12](../../../../../' . RetirementSheets::STAGE . '/README.md) qui le traite. **Le total '
                . 'descend à zéro** à la dernière fiche de l\'étape.',
            "<a id=\"comptes\"></a>\n## Les comptes",
            self::table(['Famille', 'Fichiers', 'Fiches'], [
                ...$this->summary(),
                ['**Total**', $this->total(), ''],
            ]),
            'Une cible du `Makefile` et une commande comptent pour un. Un « trou » est une dépendance qu\'aucune '
                . 'fiche ne couvre : [la liste](#trous).',
            "<a id=\"par-fiche\"></a>\n## Par fiche",
            'Une ligne que deux fiches traitent compte dans les deux.',
            self::table(['Fiche', 'Titre', 'Fichiers'], $this->bySheet()),
            "<a id=\"trous\"></a>\n## Les trous du cadrage",
            [] === $this->gaps() ? 'Aucun.' : self::table(
                ['Pourquoi aucune fiche', 'Fichiers', 'Ce qui dépend du moteur'],
                $this->byGap(),
            ),
        ];
        foreach (ReaderFamily::cases() as $family) {
            array_push($blocks, ...$this->section($family));
        }

        return implode("\n\n", $blocks) . "\n";
    }

    /** @return list<string> */
    private function section(ReaderFamily $family): array
    {
        $lines = $this->of($family);
        $rows = array_map(
            static fn (ReaderLine $line): array => ["`$line->name`", $line->files, $line->detail, $line->sheet()],
            $lines,
        );

        return [
            sprintf("<a id=\"%s\"></a>\n## %s — %d", $family->value, $family->title(), self::files($lines)),
            $family->meaning(),
            [] === $rows ? 'Plus rien.' : self::table(['Quoi', 'Fichiers', 'Détail', 'Fiche'], $rows),
        ];
    }

    /** @return list<array{string, string, int}> */
    private function bySheet(): array
    {
        $rows = [];
        foreach ($this->sheets as $number => $title) {
            $lines = array_values(array_filter(
                $this->lines,
                static fn (ReaderLine $line): bool => \in_array((string) $number, $line->sheets, true),
            ));
            if ([] !== $lines) {
                $rows[] = [(string) $number, $title, self::files($lines)];
            }
        }

        return $rows;
    }

    /** @return list<array{string, int, string}> each reason, its files, what it holds back */
    private function byGap(): array
    {
        $reasons = [];
        foreach ($this->gaps() as $line) {
            $reasons[(string) $line->gap][] = $line;
        }
        $rows = [];
        foreach ($reasons as $reason => $lines) {
            $names = array_map(static fn (ReaderLine $line): string => '`' . $line->name . '`', $lines);
            $rows[] = [(string) $reason, self::files($lines), implode(', ', $names)];
        }

        return $rows;
    }

    /** @return list<ReaderLine> */
    private function of(ReaderFamily $family): array
    {
        return array_values(array_filter(
            $this->lines,
            static fn (ReaderLine $line): bool => $family === $line->family,
        ));
    }

    /** @param list<ReaderLine> $lines */
    private static function files(array $lines): int
    {
        return array_sum(array_map(static fn (ReaderLine $line): int => $line->files, $lines));
    }

    /**
     * @param list<string>           $headers
     * @param list<list<string|int>> $rows
     */
    private static function table(array $headers, array $rows): string
    {
        $lines = ['| ' . implode(' | ', $headers) . ' |', '|' . str_repeat('---|', \count($headers))];
        foreach ($rows as $row) {
            $lines[] = '| ' . implode(' | ', $row) . ' |';
        }

        return implode("\n", $lines);
    }
}
