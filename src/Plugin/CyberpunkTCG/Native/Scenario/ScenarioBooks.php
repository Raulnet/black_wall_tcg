<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

/**
 * <a id="reunir"></a>
 * The books of cards the cases share (cyberpunk E12/2.9, ADR 0898): each case brings the cards of its states as its
 * test read them, and joins the FIRST book it does not contradict, in the order of the tests — else it opens one.
 *
 * A case contradicts a book that holds another definition of one of its cards, or a card its test could not read; a
 * book refuses a case that brings a card one of its own could not read. **The cases of a referee without a reader of
 * the CardAst have their own books**: there every `ast` is `null`; elsewhere a `null` is a card whose CardAst the test
 * could not read, a definition like another.
 *
 * <a id="nommer"></a>
 * A book is named after what makes it differ: `without-cardast`, or the card the tests define the most ways among those
 * it holds and the verbs of its lines — `unit-0-play-draw` —, a rank after it when two say the same.
 */
final class ScenarioBooks
{
    private const string WITHOUT_AST = 'printed';
    private const int VERBS = 3;

    /** @var list<array{mode: string, cards: array<string, array<string, mixed>>, unreadable: array<string, true>}> */
    private array $books = [];

    /**
     * @param array<string, array<string, mixed>|null> $cards by slug, `null` for a card the test could not read
     *
     * @return int the rank of the book the case joins
     */
    public function join(string $mode, array $cards): int
    {
        $read = array_filter($cards, is_array(...));
        $unreadable = array_fill_keys(array_keys(array_diff_key($cards, $read)), true);
        if (self::WITHOUT_AST !== $mode && [] === array_filter(array_column($read, 'ast'))) {
            throw new \LogicException('No card of this case has a CardAst: its book would say that nobody reads them.');
        }
        foreach ($this->books as $rank => $book) {
            if ($mode === $book['mode'] && self::agree($book, $read, $unreadable)) {
                $this->books[$rank]['cards'] += $read;
                $this->books[$rank]['unreadable'] += $unreadable;

                return $rank;
            }
        }
        $this->books[] = ['mode' => $mode, 'cards' => $read, 'unreadable' => $unreadable];

        return \count($this->books) - 1;
    }

    /** @return array<int, array{name: string, cards: list<array<string, mixed>>}> by rank, the cards by slug */
    public function written(): array
    {
        $ways = $this->ways();
        $written = [];
        $taken = [];
        foreach ($this->books as $rank => $book) {
            ksort($book['cards'], \SORT_STRING);
            $base = self::WITHOUT_AST === $book['mode'] ? 'without-cardast' : self::named($book['cards'], $ways);
            $taken[$base] = ($taken[$base] ?? 0) + 1;
            $written[$rank] = [
                'name' => 1 === $taken[$base] ? $base : sprintf('%s-%d', $base, $taken[$base]),
                'cards' => array_values($book['cards']),
            ];
        }
        $names = array_column($written, 'name');
        if ($names !== array_unique($names)) {
            throw new \LogicException('Two books have the same name.');
        }

        return $written;
    }

    /**
     * @param array{mode: string, cards: array<string, array<string, mixed>>, unreadable: array<string, true>} $book
     * @param array<string, array<string, mixed>> $read
     * @param array<string, true>                 $unreadable
     */
    private static function agree(array $book, array $read, array $unreadable): bool
    {
        if ([] !== array_intersect_key($book['cards'], $unreadable)
            || [] !== array_intersect_key($book['unreadable'], $read)) {
            return false;
        }
        foreach (array_intersect_key($read, $book['cards']) as $slug => $card) {
            if ($card !== $book['cards'][$slug]) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, int> how many books define each card in a way of their own */
    private function ways(): array
    {
        $ways = [];
        foreach ($this->books as $book) {
            foreach (self::WITHOUT_AST === $book['mode'] ? [] : $book['cards'] as $slug => $card) {
                $ways[$slug][hash('sha256', serialize($card))] = true;
            }
        }

        return array_map(\count(...), $ways);
    }

    /**
     * @param array<string, array<string, mixed>> $cards
     * @param array<string, int>                  $ways
     */
    private static function named(array $cards, array $ways): string
    {
        $lined = array_filter($cards, static fn (array $card): bool => [] !== ($card['ast']['lines'] ?? []));
        $slugs = array_map(strval(...), array_keys([] === $lined ? $cards : $lined));
        usort($slugs, static fn (string $a, string $b): int => [$ways[$b], $a] <=> [$ways[$a], $b]);
        $verbs = [];
        $lines = $cards[$slugs[0]]['ast']['lines'] ?? [];
        array_walk_recursive($lines, static function (mixed $value, int|string $key) use (&$verbs): void {
            if ('verb' === $key) {
                $verbs[] = str_replace('_', '-', (string) $value);
            }
        });

        return implode('-', [$slugs[0], ...\array_slice(array_values(array_unique($verbs)), 0, self::VERBS)]);
    }
}
