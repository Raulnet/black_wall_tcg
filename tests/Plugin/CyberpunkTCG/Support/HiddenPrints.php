<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Support;

use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPrintedCards;
use PHPUnit\Framework\Assert;

/**
 * What the card of a piece a seat does not see prints is not in what that seat is served — cyberpunk E9/5.43, E9/5.44.
 *
 * Neither its corpus card (its slug), nor its printed name, unless a card the seat sees, or one no area holds (a Program
 * played, 4.14.2), carries the same; nor the printed text of one of its lines or instructions served whole as a value.
 * A `source` the seat does not see has nothing printed beside it (`card`, `printed`, `text`), even when a copy of that
 * card is in sight. **The named exceptions**: `awaiting.effect.text` read by the seat asked, which always reads what it is
 * asked, and `awaiting.options`, by which it answers.
 */
final readonly class HiddenPrints
{
    public function __construct(private CyberpunkPrintedCards $cards = new CyberpunkPrintedCards())
    {
    }

    /**
     * @param array<string, mixed> $served
     * @param array<string, mixed> $state  the state served, as it is stored
     */
    public function assertNoneServed(array $served, array $state, SeatSight $sight, int $viewer, string $where): void
    {
        if ($viewer === ($served['awaiting']['seat'] ?? null)) {
            unset($served['awaiting']['effect']['text']);
        }
        $this->assertNothingBesideAHiddenSource($served, $sight, $where);
        $json = (string) json_encode($served, JSON_UNESCAPED_UNICODE);
        unset($served['awaiting']['options']);
        $values = (string) json_encode($served, JSON_UNESCAPED_UNICODE);
        $seen = [...self::held($state['effects'], $sight), ...array_values(array_filter(
            $sight->cards,
            static fn (string $id): bool => !$sight->hides($id),
            \ARRAY_FILTER_USE_KEY,
        ))];
        $names = array_map($this->cards->name(...), $seen);
        $texts = array_merge([], ...array_map($this->texts(...), array_values(array_unique($seen))));
        foreach (array_diff(array_unique(array_values($sight->cards)), $seen) as $slug) {
            Assert::assertStringNotContainsString('"' . $slug . '"', $json, $where);
            foreach (array_diff($this->texts($slug), $texts) as $text) {
                $value = (string) json_encode($text, JSON_UNESCAPED_UNICODE);
                Assert::assertStringNotContainsString($value, $values, $where . ': a text of ' . $slug);
            }
            $name = $this->cards->name($slug);
            if (!\in_array($name, $names, true)) {
                $word = '/(?<!\w)' . preg_quote($name, '/') . '(?!\w)/u';
                Assert::assertDoesNotMatchRegularExpression($word, $json, $where);
            }
        }
    }

    /** @param array<array-key, mixed> $served */
    private function assertNothingBesideAHiddenSource(array $served, SeatSight $sight, string $where): void
    {
        $source = $served['source'] ?? null;
        if (\is_string($source) && ($sight->hides($source) || 1 === preg_match('/^s[01]-[a-z]+-\d\d$/', $source))) {
            $beside = array_intersect_key($served, ['card' => 0, 'printed' => 0, 'text' => 0]);
            Assert::assertSame([], array_filter($beside), $where . ': beside ' . $source);
        }
        foreach ($served as $key => $value) {
            if (\is_array($value)) {
                $this->assertNothingBesideAHiddenSource($value, $sight, $where . '.' . $key);
            }
        }
    }

    /**
     * The cards an effect names as its source that no area holds: played, in sight of both seats.
     *
     * @param array<array-key, mixed> $effects
     *
     * @return list<string>
     */
    private static function held(array $effects, SeatSight $sight): array
    {
        $held = [];
        foreach ($effects as $key => $value) {
            if ('source' === $key && isset($value['id'], $value['card']) && !isset($sight->cards[$value['id']])) {
                $held[] = $value['card'];
            }
            if (\is_array($value)) {
                $held = [...$held, ...self::held($value, $sight)];
            }
        }

        return $held;
    }

    /** @return list<string> each printed line of a card, and each of its instructions, those of an option included */
    private function texts(string $slug): array
    {
        $texts = [];
        $walk = static function (array $effects) use (&$walk, &$texts): void {
            foreach ($effects as $effect) {
                $texts[] = $effect['text'] ?? '';
                $walk($effect['effects'] ?? []);
                foreach ($effect['options'] ?? [] as $option) {
                    $walk($option['effects'] ?? []);
                }
            }
        };
        foreach ($this->cards->lines($slug) as $line) {
            $texts[] = $line['text'];
            $walk($line['ability']['effects'] ?? []);
        }

        return array_values(array_unique(array_filter($texts, static fn (string $text): bool => '' !== $text)));
    }
}
