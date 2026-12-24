<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * <a id="les-noms"></a>
 * **The name a seat reads for each designation of the engine** — cyberpunk E9/5.42, ADR 0870: no text shown to the
 * player writes an identifier (`s0-d6`, `s1-gig`, `e4`, `l2`, `o0`, `n1`, `s1-hand-02`); the projection serves the
 * name, the screen writes it and composes nothing from an identifier. In French, as the labels it stands next to:
 *
 * | Designation | Name |
 * |---|---|
 * | a card the seat sees | its printed name |
 * | a card it does not see, or its place `s1-hand-02` | « Carte cachée de la main de {seat} » — its area and its seat, public (5.4.4), never its rank nor its identity |
 * | a die `s0-d6` | « d6 (4) de {seat} » — its shape, its value, the seat whose area holds it |
 * | a Gig area `s1-gig` | « Gig area de {seat} » |
 * | an effect `e4` | the name of its source card, as above |
 * | an option `o0` | its printed text (`awaiting.options`, E9/5.35); a card type `unit` its printed type `Unit` |
 * | a number `n1`, `n-1`, `n0` | the signed gap: « +1 », « −1 », « 0 » |
 * | a line `l1` | the printed text of that line of the card designated before it; « Capacité d'une carte cachée » when the seat does not see the card |
 * | a replacement `r0` | the name of the card whose line replaces |
 *
 * `{seat}` is [the name of the seat](CyberpunkSeatNames.php#le-nom). Read from one state, for one seat (`null`: no
 * seat, nothing hidden); derived at each reading, never stored. A name says nothing the seat does not see: a hidden
 * card is named by what its masked offer already says, its seat and its area.
 *
 * <a id="deux-lectures"></a>
 * **What is hidden is read from the view alone** (`POST /cyberpunk_tcg/view`), whichever engine wrote it: a card the
 * seat does not see is there by its place, and a place is never a card's identity. The stored state only says what a
 * designation the view shows is: the corpus card of an identity, the value of a die, the node of the effect asking. No
 * rule of sight is written here, and no class of an engine is read (E12/4.3); a state of the PHP engine is given to it by
 * [`CyberpunkStateNames`](CyberpunkStateNames.php).
 */
final readonly class CyberpunkDesignationNames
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
        private CyberpunkPrintedCards $cards,
        private bool $short,
    ) {
    }

    /**
     * @param array<string, mixed> $view  the state as the seat is served it: its `effects` are read
     * @param array<int, string>   $seats the name of each seat ([`CyberpunkSeatNames`](CyberpunkSeatNames.php))
     * @param bool                 $short a card by its name alone, as the journal writes it; the screen writes its
     *                                    displayed name, `Name: Subtitle`, the one `cards[].name` serves
     */
    public static function of(
        array $view,
        CyberpunkStatePayload $state,
        array $seats,
        CyberpunkPrintedCards $cards,
        bool $short = false,
    ): self {
        $seats += [0 => 'Player 1', 1 => 'Player 2'];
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

        return new self($view, $state, $slugs, $dice, $seats, $cards, $short);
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

    /** The name of one designation ([the table](#les-noms)); `$before`, the card a line `l{n}` belongs to. */
    public function name(string $piece, ?string $before): string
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
            'o' => CyberpunkOptionTexts::resolving($this->state, $this->cards)[$index]['text']
                ?? CyberpunkPieceWords::option($index),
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

        return isset($this->slugs[$card])
            ? $this->cards->line($this->slugs[$card], $index)['text'] ?? null
            : null;
    }

    /** A visible card's printed name: `Name: Subtitle` on the screen, `Name` in the journal. */
    private function printed(string $slug): string
    {
        return $this->short ? $this->cards->name($slug) : $this->cards->displayName($slug);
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
