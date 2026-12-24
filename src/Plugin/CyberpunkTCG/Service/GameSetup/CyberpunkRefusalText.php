<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * <a id="un-refus-lisible"></a>
 * **The message of a refusal, readable by the seat refused** — cyberpunk E9/4.4, ADR 0741: the engine's sentence
 * (`ActionVerdict::$reason`, English, kept English) with every card it names by its instance (`s0-m04`, `s1-l2`) or
 * by its slug (`augmented-negotiators`) named for the seat that tried:
 *
 * - **a card the seat sees** ([who sees a card](CyberpunkHiddenCards.php#qui-voit), the cards an effect resolving
 *   shows it included) — by its printed name, « Augmented Negotiators »;
 * - **a card it does not see** — a card of the Rival's hand, of a deck, a face-down Legend or Eddie — « a hidden card
 *   in Player 2's hand », its area and its seat (cyberpunk E9/5.42), never its rank; a slug no card it sees carries,
 *   « a hidden card ». Neither its name nor its identity is ever served.
 *
 * Since cyberpunk E9/5.42 (ADR 0870), in the English of the sentence: a die « Player 1's d6 », a Gig area « Player 2's
 * Gig area », a seat number « Player 2 » — [the name of the seat](CyberpunkSeatNames.php#le-nom). An effect, a line,
 * an option or a number is written only inside the identifier of an action that was not offered, quoted as it was
 * sent: it stays as written there, the identifier being what was refused. The code and the rule of the refusal do
 * not change; the journal keeps the engine's sentence word for word (`refused_reason`), what its masked reading
 * (E9/4.3) serves of it being that fiche's.
 *
 * <a id="ce-qui-est-lu"></a>
 * **Read from what is served** (E12/4.3): `known()` compares the state stored, which says where each card lies, to the
 * state as the seat is served it, where a card it does not see has lost its identity. No rule of sight is written here,
 * and no class of an engine is read; the PHP engine gives both by [`CyberpunkStateNames`](CyberpunkStateNames.php).
 */
final class CyberpunkRefusalText
{
    /** A card instance (`Setup\GameOrigin`, fiche 2.2): `s{seat}-l{n}` or `s{seat}-m{n}`. */
    private const string INSTANCE = 's[01]-[lm]\d+';

    private const string HIDDEN = 'a hidden card';

    private const array ZONES = [
        'hand' => 'hand',
        'deck' => 'deck',
        'field' => 'field',
        'legends' => 'Legends area',
        'eddies' => 'Eddies area',
        'trash' => 'trash',
        'removed' => 'removed cards',
    ];

    /** A die (`s0-d6`) or a Gig area (`s1-gig`), `Designation`'s forms. */
    private const string PIECE = 's([01])-(d\d+|gig)';

    /**
     * Every card in an area of the state: its corpus card, where it lies, and whether the seat sees it
     * ([what is read](#ce-qui-est-lu)).
     *
     * @param array<string, mixed> $served the state as the seat is served it (`view.state`)
     *
     * @return array<string, array{card: string, seat: int, zone: string, seen: bool}> by identity
     */
    public static function known(CyberpunkStatePayload $state, array $served): array
    {
        $seen = [];
        foreach ($served['seats'] as $seat) {
            foreach ($seat['zones'] as $pieces) {
                $seen += array_flip(array_column($pieces, 'id'));
            }
        }
        $known = [];
        foreach ($state->payload['seats'] as $seat) {
            foreach ($seat['zones'] as $zone => $pieces) {
                foreach ($pieces as $piece) {
                    if (isset($piece['card'])) { // a die has none
                        $known[$piece['id']] = [
                            'card' => $piece['card'],
                            'seat' => $seat['seat'],
                            'zone' => $zone,
                            'seen' => isset($seen[$piece['id']]),
                        ];
                    }
                }
            }
        }

        return $known;
    }

    /**
     * @param array<string, array{card: string, seat: int, zone: string, seen: bool}> $known `known()` of the state it was
     *                                                                                       tried in
     * @param array<int, string> $seats the name of each seat ([`CyberpunkSeatNames`](CyberpunkSeatNames.php))
     */
    public static function readable(
        string $reason,
        array $known,
        CyberpunkPrintedCards $cards,
        array $seats = [],
    ): string {
        $shown = [];
        foreach ($known as $card) {
            $shown[$card['card']] = ($shown[$card['card']] ?? false) || $card['seen'];
        }
        $slugs = array_map(static fn (string $slug): string => preg_quote($slug, '/'), array_keys($shown));
        $pattern = '/(?<![\w-])(' . implode('|', [self::INSTANCE, ...$slugs]) . ')(?![\w-])/u';
        $seat = static fn (int $index): string => $seats[$index] ?? sprintf('Player %d', $index + 1);
        $named = (string) preg_replace_callback($pattern, static function (array $match) use (
            $known,
            $shown,
            $cards,
            $seat,
        ): string {
            $token = $match[1];
            if (isset($known[$token])) {
                $card = $known[$token];

                return $card['seen'] ? $cards->name($card['card']) : self::hiddenIn($card['zone'], $seat($card['seat']));
            }
            if (isset($shown[$token])) {
                return $shown[$token] ? $cards->name($token) : self::HIDDEN;
            }

            return $token; // an instance pattern no card of the state carries: left as written
        }, $reason);

        return self::pieces($named, $seat);
    }

    /** « a hidden card in Player 2's hand »: the area and the seat of the card, never its rank. */
    private static function hiddenIn(string $zone, string $seat): string
    {
        return sprintf('%s in %s\'s %s', self::HIDDEN, $seat, self::ZONES[$zone] ?? $zone);
    }

    /** A die, a Gig area and a seat number, by the name of the seat. */
    private static function pieces(string $reason, \Closure $seat): string
    {
        $reason = (string) preg_replace_callback(
            '/(?<![\w-])' . self::PIECE . '(?![\w-])/',
            static fn (array $match): string => sprintf(
                '%s\'s %s',
                $seat((int) $match[1]),
                'gig' === $match[2] ? 'Gig area' : $match[2],
            ),
            $reason,
        );

        return (string) preg_replace_callback(
            '/\b[Ss]eat ([01])\b/',
            static fn (array $match): string => $seat((int) $match[1]),
            $reason,
        );
    }
}
