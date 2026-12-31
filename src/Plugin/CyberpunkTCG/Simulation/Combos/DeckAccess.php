<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\Played\TrackedPrintedCorpus;

/**
 * Whether a deck list has access to a chain (`document/engine/combos.md#acces`): its Legends and its main deck hold each of
 * its cards, one copy being enough even for a card the chain has twice. The sideboard does not count. Nothing is stored,
 * and no database is read: the list is its text, the cards are the tracked corpus.
 */
final class DeckAccess
{
    private const string CORPUS = __DIR__.'/../../Cards/cards.json';

    private ?TrackedPrintedCorpus $corpus = null;

    public function __construct(private readonly CyberpunkDeckListParser $parser)
    {
    }

    /**
     * @param list<string> $cards the slugs of a chain
     * @param string       $list  the text of a deck list, as `Resources/Decks/*.txt` holds it
     *
     * @return list<string> those the list has not, each once; none when it has access
     */
    public function missing(array $cards, string $list): array
    {
        $held = $this->slugs($list, [CyberpunkDeckSection::Legends, CyberpunkDeckSection::Main]);

        return array_values(array_unique(array_diff($cards, $held)));
    }

    /** @return list<string> the Legends of a deck list, in the order of their bytes */
    public function legends(string $list): array
    {
        $legends = $this->slugs($list, [CyberpunkDeckSection::Legends]);
        sort($legends, \SORT_STRING);

        return $legends;
    }

    /**
     * The main deck of a list, without its Legends: what an opening hand is drawn from.
     *
     * @return list<array{card: string, copies: int, sellTag: bool}> in the order of the bytes of their cards
     *
     * @throws \InvalidArgumentException a card the corpus does not know: every chance would be wrong without it
     */
    public function main(string $list): array
    {
        $this->corpus ??= TrackedPrintedCorpus::fromFile(self::CORPUS);
        $main = [];
        foreach ($this->parser->parse($list)->lines as $line) {
            if (CyberpunkDeckSection::Main !== $line->section) {
                continue;
            }
            $card = $this->corpus->named($line->displayName()) ?? throw new \InvalidArgumentException(
                \sprintf('« %s » n\'est pas dans le corpus suivi.', $line->displayName()),
            );
            $main[$card->slug] = [
                'card' => $card->slug,
                'copies' => $line->quantity + ($main[$card->slug]['copies'] ?? 0),
                'sellTag' => $card->sellTag,
            ];
        }
        ksort($main, \SORT_STRING);

        return array_values($main);
    }

    /**
     * @param list<CyberpunkDeckSection> $sections
     *
     * @return list<string> without a card the corpus does not know
     */
    private function slugs(string $list, array $sections): array
    {
        $this->corpus ??= TrackedPrintedCorpus::fromFile(self::CORPUS);
        $slugs = [];
        foreach ($this->parser->parse($list)->lines as $line) {
            if (\in_array($line->section, $sections, true)) {
                $slugs[] = $this->corpus->named($line->displayName())?->slug;
            }
        }

        return array_values(array_filter($slugs, is_string(...)));
    }
}
