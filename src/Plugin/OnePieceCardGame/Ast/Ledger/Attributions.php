<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **Who named which remainder, `Resources/Coverage/attributions.json`** (one-piece E4/4.3.1), held by hand and tracked:
 * one entry per remainder named — the CARD and the printed TEXT of the remainder, its families.
 *
 * **The key is the card and the text, never the node id**: `t0.i1` moves when a parser learns to read one more clause
 * in front of it, the printed text does not. One entry names every remainder of the card that prints that exact text
 * (the same « Your opponent » twice on one card is named once). The family of a remainder never comes from anywhere
 * else: a remainder no entry names is `unnamed`, never ranged by default.
 */
final class Attributions
{
    /** @var list<array{card: string, text: string, families: list<string>}>|null */
    private ?array $entries = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Coverage/attributions.json')]
        private readonly string $file,
    ) {
    }

    /** @return list<array{card: string, text: string, families: list<string>}> in the order of the file */
    public function all(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }
        $document = (array) json_decode((string) file_get_contents($this->file), true, 512, \JSON_THROW_ON_ERROR);
        $entries = [];
        foreach ((array) ($document['attributions'] ?? []) as $entry) {
            $entries[] = ['card' => (string) $entry['card'], 'text' => (string) $entry['text'],
                'families' => array_values(array_map('strval', (array) $entry['families']))];
        }

        return $this->entries = $entries;
    }

    /** @return list<string>|null the families of that remainder, `null` when no entry names it */
    public function familiesOf(string $card, string $text): ?array
    {
        foreach ($this->all() as $entry) {
            if ($entry['card'] === $card && $entry['text'] === $text) {
                return $entry['families'];
            }
        }

        return null;
    }
}
