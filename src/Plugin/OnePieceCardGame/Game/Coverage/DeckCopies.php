<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;

/**
 * The deck lists of `Resources/Decks/` as copies by card number — the Leader counted with the fifty — read by the
 * plugin's parser, with no database. A list whose name starts `demonstration-` is a demonstration list (the folder's
 * own `CLAUDE.md`), every other a real one.
 */
#[Draft]
final readonly class DeckCopies
{
    public const string REAL = 'real';
    public const string DEMONSTRATION = 'demonstration';

    public function __construct(
        private DeckLists $lists = new DeckLists(),
        private OnePieceDeckListParser $parser = new OnePieceDeckListParser(),
    ) {
    }

    /** @return array<string, array<string, int>> list name → card number → copies, both sorted */
    public function all(): array
    {
        $decks = [];
        foreach ($this->lists->names() as $name) {
            $copies = $this->parser->parse($this->lists->text($name))->quantities();
            ksort($copies, SORT_STRING);
            $decks[$name] = $copies;
        }

        return $decks;
    }

    public static function group(string $name): string
    {
        return str_starts_with($name, 'demonstration-') ? self::DEMONSTRATION : self::REAL;
    }
}
