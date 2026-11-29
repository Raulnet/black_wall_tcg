<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * Which cards of a state a seat does NOT see, and the name each is served under (one-piece E5/4.5).
 *
 * <a id="zones-secretes"></a>
 * **The secret zones** (3.1.5): both decks (3.2.2 — neither player sees their content nor their order), the opponent's
 * hand (3.4.2, 3.4.3 — a player sees their own), both Lifes (3.10.2 — neither player sees them, their owner included)
 * but a card placed face up there (3.10.2.1, an open zone by exception). The number of cards of every zone stays served
 * (3.1.4).
 *
 * <a id="vues"></a>
 * **What a seat sees of a secret zone anyway** — the cards a request ASKED of it names (`pending.about`, the Life card
 * of its `[Déclenchement]`, 10.1.5.1), and the cards its own resolving effect designated (`resolution.current`, the
 * cards it looks at, 11.3.1 — the effect of the OTHER seat shows it nothing). **Its own cards only**: a card of the
 * opponent's hand is chosen face down (8.4.4.2, FAQ `qa_op01`), and no designation says whether a card of the
 * opponent's deck or Life was looked at or chosen unseen — those stay hidden (question 3 of the fiche E5/4.5).
 * A card an effect REVEALED (11.2.1) is
 * served beside, with its number (`OnePieceSeatMask`), never in its zone: the order the owner then gives it at the
 * bottom of the deck is what 3.1.8 keeps from the other player. A card a search reveals and adds to the hand
 * (one-piece E5/4.20.1) is shown by the step of that rank alone (`Step/EffectCards#recherche-revelee`), under its
 * place: no state opens it.
 *
 * <a id="publique"></a>
 * **A request every reader sees** (one-piece E5/4.31, ADR 0429): `discard_character` posed by the action of 3.7.6.1,
 * no effect resolving — the sixth Character, paid and revealed (2.7.2, 3.7.6.1), waits in its player's hand. The card
 * it is about is seen by BOTH seats from the rank of its payment; the other cards of that hand stay hidden. A discard
 * asked while an effect resolves (`Resolve/PlayByEffect`) is not one: it stays its seat's own.
 *
 * <a id="noms"></a>
 * **A hidden card is renamed by its PLACE** — `s1-hand-03`, the fourth card of seat 1's hand —, never by its identity:
 * the same card is another name in another zone, or at another place, so nothing follows it from one secret zone to
 * the other, and two states that differ only by what a seat does not see give it the same names.
 */
final readonly class OnePieceHiddenCards
{
    /** @param array<string, string> $names hidden identity => the name it is served under */
    private function __construct(public array $names)
    {
    }

    public static function for(GameState $state, int $viewer): self
    {
        $seen = self::seen($state, $viewer);
        $names = [];
        foreach ($state->seats as $seat) {
            foreach ([ZoneKind::Deck, ZoneKind::Hand, ZoneKind::Life] as $kind) {
                if (ZoneKind::Hand === $kind && $seat->seat === $viewer) {
                    continue;
                }
                foreach ($seat->zone($kind)->cards as $place => $card) {
                    if (!isset($seen[$card->id]) && !self::open($kind, $card)) {
                        $names[$card->id] = sprintf('s%d-%s-%02d', $seat->seat, $kind->value, $place);
                    }
                }
            }
        }

        return new self($names);
    }

    /** [Above](#publique) — the request pending is served to both seats, the card it is about by its identity. */
    public static function publicRequest(GameState $state): bool
    {
        return RequestKind::DiscardCharacter === $state->pending?->kind && null === $state->resolution->current;
    }

    public function hides(string $id): bool
    {
        return isset($this->names[$id]);
    }

    /** The name `$id` is served under: its place when the seat does not see it, itself otherwise. */
    public function name(string $id): string
    {
        return $this->names[$id] ?? $id;
    }

    /** @return array<string, true> [Above](#vues) — the cards of a secret zone `$viewer` sees anyway, its own only */
    private static function seen(GameState $state, int $viewer): array
    {
        $owner = $viewer;
        $ids = [];
        if (null !== $state->pending && (self::publicRequest($state) || $state->pending->seat === $viewer)) {
            // A public request is about its asked seat's own cards (#publique), whoever reads.
            [$ids, $owner] = [$state->pending->about, $state->pending->seat];
        }
        $current = $state->resolution->current;
        if (null !== $current && $current->effect->seat === $viewer) {
            $ids = [...$ids, ...array_merge(...array_values($current->designated))];
        }
        $own = sprintf('s%d-', $owner);
        $seen = [];
        foreach ($ids as $id) {
            if (str_starts_with($id, $own)) {
                $seen[$id] = true;
            }
        }

        return $seen;
    }

    private static function open(ZoneKind $kind, CardInstance $card): bool
    {
        return ZoneKind::Life === $kind && $card->faceUp;
    }
}
