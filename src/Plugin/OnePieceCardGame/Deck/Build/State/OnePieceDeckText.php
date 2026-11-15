<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

/**
 * The deck in the tracked list format (`Resources/Decks/CLAUDE.md`, one-piece E2/1.2) — the panel's « Text » view,
 * design spec §4. Pure.
 *
 * `# Name` first (the format's first non-empty line), then the Leader, a blank line, and one `4xOP16-002 Izo` line per
 * card number in the order of the panel. A number, never a printing id: the quantity is the total of the printings.
 */
final class OnePieceDeckText
{
    /**
     * @param list<OnePieceDeckLine> $leader the lines of the Leader section
     * @param list<OnePieceDeckLine> $deck   the deck's lines, in the panel's order
     */
    public static function of(string $name, array $leader, array $deck): string
    {
        $text = ['# ' . $name, ''];
        foreach ($leader as $line) {
            $text[] = self::line($line);
        }
        if ($leader !== [] && $deck !== []) {
            $text[] = '';
        }
        foreach ($deck as $line) {
            $text[] = self::line($line);
        }

        return implode("\n", $text) . "\n";
    }

    private static function line(OnePieceDeckLine $line): string
    {
        return sprintf('%dx%s %s', $line->quantity, $line->entry->number, $line->entry->name);
    }
}
