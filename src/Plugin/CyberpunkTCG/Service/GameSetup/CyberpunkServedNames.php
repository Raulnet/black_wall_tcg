<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * [The names of the designations](CyberpunkDesignationNames.php#les-noms) of a state the Rust engine served to a seat —
 * cyberpunk E12/4.2: the same names, without a state of the PHP engine.
 *
 * <a id="deux-lectures"></a>
 * **What is hidden is read from the view alone** (`POST /cyberpunk_tcg/view`): a card the seat does not see is there by
 * its place, and a place is never a card's identity. The stored state only says what a designation the view shows is:
 * the corpus card of an identity, the value of a die, the node of the effect asking. No rule of sight is written here.
 * A view of no seat hides nothing.
 */
final readonly class CyberpunkServedNames
{
    /**
     * @param array<string, mixed>  $view  the state as the seat is served it
     * @param array<string, string> $slugs the corpus card of every card of the state, held ones included, by identity
     * @param array<string, string> $dice  the name of every die an area holds, by designation
     * @param array<int, string>    $seats the name of each seat
     */
    private function __construct(
        private array $view,
        private CyberpunkStatePayload $state,
        private array $slugs,
        private array $dice,
        private array $seats,
        private CyberpunkCards $cards,
    ) {
    }

    /**
     * @param array<string, mixed> $view
     * @param array<int, string>   $seats the name of each seat ([`CyberpunkSeatNames`](CyberpunkSeatNames.php))
     */
    public static function of(array $view, CyberpunkStatePayload $state, array $seats, CyberpunkCards $cards): self
    {
        $slugs = [];
        foreach (self::instances($state) as $effect) {
            if (null === $effect['source']['zone']) { // a Program resolving, out of every area (4.14.2)
                $slugs[$effect['source']['id']] = $effect['source']['card'];
            }
        }
        $dice = [];
        foreach ($state->payload['seats'] as $seat) {
            foreach ($seat['zones'] as $pieces) {
                foreach ($pieces as $piece) {
                    if (isset($piece['shape'])) {
                        $id = sprintf('s%d-%s', $piece['owner'], $piece['shape']);
                        $dice[$id] ??= CyberpunkPieceWords::die($piece['shape'], $piece['value'], $seats[$seat['seat']]);
                    } else {
                        $slugs[$piece['id']] = $piece['card'];
                    }
                }
            }
        }

        return new self($view, $state, $slugs, $dice, $seats, $cards);
    }

    /**
     * @param list<string> $designates as the seat is served them
     *
     * @return list<string> in their order: a line is a line of the card designated before it
     */
    public function all(array $designates): array
    {
        $names = [];
        foreach ($designates as $index => $piece) {
            $names[] = $this->name($piece, $designates[$index - 1] ?? null);
        }

        return $names;
    }

    /** A card by its identity or its place: its displayed name, or what a hidden card is called. */
    public function card(string $id): string
    {
        $place = CyberpunkPieceWords::place($id);
        if (null !== $place) {
            return CyberpunkPieceWords::hiddenIn($place[1], $this->seats[$place[0]]);
        }

        return isset($this->slugs[$id]) ? $this->printed($this->slugs[$id]) : $id;
    }

    /** @param array<string, mixed> $effect an effect of the view (`queue`, `resolving`, `suspended`): its source */
    public function source(array $effect): string
    {
        return null === $effect['card'] ? $this->card($effect['source']) : $this->printed($effect['card']);
    }

    /** @return list<array{option: string, text: string|null}> the options of the effect resolving, in their order */
    public function options(): array
    {
        $resolving = $this->state->payload['effects']['resolving'] ?? null;

        return null === $resolving ? [] : CyberpunkOptionTexts::at(
            $resolving['effect']['source']['card'],
            $resolving['effect']['line'],
            $resolving['next'],
            $this->cards->abilities(),
        );
    }

    private function name(string $piece, ?string $before): string
    {
        if (isset($this->slugs[$piece]) || null !== CyberpunkPieceWords::place($piece)) {
            return $this->card($piece);
        }
        if (1 === preg_match('/^s([01])-(d\d+|gig)$/', $piece, $match)) {
            return 'gig' === $match[2]
                ? CyberpunkPieceWords::gigArea($this->seats[(int) $match[1]])
                : $this->dice[$piece] ?? $match[2];
        }

        return $this->effectPiece($piece, $before) ?? CyberpunkOptionTexts::typeOf($piece) ?? $piece;
    }

    /** An effect, an option, a number, a line or a replacement; `null` for anything else. */
    private function effectPiece(string $piece, ?string $before): ?string
    {
        if (1 !== preg_match('/^(?:n(?=-?\d)|[eolr](?=\d))(-?\d+)$/', $piece, $match)) {
            return null;
        }
        $index = (int) $match[1];

        return match ($piece[0]) {
            'n' => CyberpunkPieceWords::signed($index),
            'e' => $this->effect($index),
            'o' => $this->options()[$index]['text'] ?? CyberpunkPieceWords::option($index),
            'l' => $this->line($index, $before),
            default => isset($this->view['effects']['replaced'][$index])
                ? $this->card($this->view['effects']['replaced'][$index]['card'])
                : null,
        };
    }

    private function effect(int $id): ?string
    {
        $effects = $this->view['effects'];
        foreach ([...$effects['queue'], $effects['resolving'], $effects['suspended']] as $effect) {
            if (null !== $effect && $id === $effect['effect']) {
                return $this->source($effect);
            }
        }

        return null;
    }

    /** The printed text of the line `$index` of the card designated before it, never of a card the seat does not see. */
    private function line(int $index, ?string $card): ?string
    {
        if (null === $card) {
            return null;
        }
        if (null !== CyberpunkPieceWords::place($card)) {
            return CyberpunkPieceWords::HIDDEN_LINE;
        }

        return isset($this->slugs[$card]) ? $this->cards->lineText($this->slugs[$card], $index) : null;
    }

    private function printed(string $slug): string
    {
        return $this->cards->corpus()->card($slug)->displayName();
    }

    /** @return list<array<string, mixed>> the effects pending, resolving and suspended, as the state writes them */
    private static function instances(CyberpunkStatePayload $state): array
    {
        $effects = $state->payload['effects'] ?? null;

        return null === $effects ? [] : array_values(array_filter([
            ...$effects['pending'],
            $effects['resolving']['effect'] ?? null,
            $effects['suspended']['effect'] ?? null,
        ]));
    }
}
