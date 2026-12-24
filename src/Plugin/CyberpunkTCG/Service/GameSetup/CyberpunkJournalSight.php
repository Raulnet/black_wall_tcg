<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What ONE seat sees of the cards a line of the journal names — cyberpunk E9/4.3, ADR 0730.
 *
 * <a id="une-ligne"></a>
 * **A line is read against the two states around it**: an accepted answer against the state it was given in (`before`,
 * the rank before its own) and the state it wrote (`after`, its rank); a refused one, which wrote nothing, against the
 * state it was tried in, both times. **A card is hidden to the seat when it sees it in neither** ([who sees a
 * card](CyberpunkHiddenCards.php#qui-voit), the cards an effect shows it included): a card the answer reveals (played,
 * sold, called, discarded) is seen after it, a card the answer hides again (sent back to a hand) was seen before it.
 * A hidden card is named by its [place](CyberpunkHiddenCards.php#nom-de-place) in the state the line left — never by
 * its identity, never by its corpus card.
 *
 * **The offer of a line is named as it was served** — by the state before it (`offerName()`), the way
 * [`CyberpunkSeatMask::actions()`](CyberpunkSeatMask.php#offre) named it to the seat asked.
 *
 * Without a seat (`$viewer` `null`) nothing is hidden: the caller reads the journal whole (ADR 0683).
 */
final readonly class CyberpunkJournalSight
{
    public const string HIDDEN = 'une carte cachée';

    /**
     * @param array<string, string> $slugs the corpus card of every card of the two states, by identity
     * @param array<int, string>    $seats the name of each seat
     */
    private function __construct(
        public ?int $viewer,
        public GameState $before,
        public GameState $after,
        private ?CyberpunkHiddenCards $hiddenBefore,
        private ?CyberpunkHiddenCards $hiddenAfter,
        private array $slugs,
        private array $seats,
        private CyberpunkCards $cards,
    ) {
    }

    /** @param array<int, string> $seats the name of each seat ([`CyberpunkSeatNames`](CyberpunkSeatNames.php)) */
    public static function of(
        GameState $before,
        GameState $after,
        ?int $viewer,
        CyberpunkCards $cards,
        array $seats = [],
    ): self {
        $slugs = [];
        foreach ([$before, $after] as $state) {
            foreach ($state->seats as $seat) {
                foreach ($seat->allCards() as $card) {
                    $slugs[$card->id] = $card->card;
                }
            }
        }
        $hidden = static fn (GameState $state): ?CyberpunkHiddenCards => null === $viewer
            ? null
            : CyberpunkHiddenCards::for($state, $viewer, Sights::of($state, $cards->abilities()));

        return new self(
            $viewer,
            $before,
            $after,
            $hidden($before),
            $hidden($after),
            $slugs,
            $seats,
            $cards,
        );
    }

    /** Whether the seat sees the card `$id` in neither state ([a line](#une-ligne)); anything else is never hidden. */
    public function hides(string $id): bool
    {
        return null !== $this->hiddenBefore && null !== $this->hiddenAfter
            && $this->hiddenBefore->hides($id) && $this->hiddenAfter->hides($id);
    }

    /** The piece `$id` as the line serves it: a hidden card by its place in the state the line left. */
    public function name(string $id): string
    {
        return $this->hides($id) && null !== $this->hiddenAfter ? $this->hiddenAfter->name($id) : $id;
    }

    /** The piece `$id` of the offer, named as the seat asked was served it: by the state before the line. */
    public function offerName(string $id): string
    {
        return null !== $this->hiddenBefore ? $this->hiddenBefore->name($id) : $id;
    }

    /**
     * The words a sentence says for a piece, `$actor` the seat whose line it is (cyberpunk E9/5.42: no identifier): a
     * card by its printed name, or « une carte cachée de la main de Player 2 », its area and its seat; a die, « d6 (4)
     * de Player 1 », and a Gig area, « le Gig area de Player 2 », as the state the line left shows them; anything else
     * [named](CyberpunkDesignationNames.php#les-noms) in the state the line was given in — an effect by its source, a
     * line by its text (`$card` the card it belongs to), an option by its text, a number by its signed gap.
     * `$slug` names the corpus card of a card in no area of either state — a Program resolving, out of every zone
     * until the trash (4.14.2), revealed since it was played: by its printed name.
     */
    public function words(string $piece, int $actor, ?string $slug = null, ?string $card = null): string
    {
        if (!isset($this->slugs[$piece]) && null !== $slug) {
            return $this->cards->printed()->name($slug);
        }
        if (isset($this->slugs[$piece])) {
            return $this->hides($piece)
                ? 'une ' . lcfirst($this->names($this->after)->card($this->name($piece)))
                : $this->cards->printed()->name($this->slugs[$piece]);
        }
        if (null !== Designation::dieOf($piece)) {
            return $this->names($this->after)->name($piece);
        }
        if (null !== Designation::gigAreaOf($piece)) {
            return 'le ' . $this->names($this->after)->name($piece);
        }

        return $this->names($this->before)->name($piece, $card);
    }

    private function names(GameState $state): CyberpunkStateNames
    {
        return CyberpunkStateNames::for($state, $this->viewer, $this->seats, $this->cards, true);
    }
}
