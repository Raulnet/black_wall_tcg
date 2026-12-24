<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What the texts read of a state the PHP engine holds — cyberpunk E12/4.3: [the names](CyberpunkDesignationNames.php#les-noms)
 * and [the readable refusal](CyberpunkRefusalText.php#un-refus-lisible) read a view and a stored state; this class writes
 * both from a `GameState`, and names the identities the PHP engine still hands over as the seat is served them.
 *
 * It says no word of its own, and leaves with the PHP engine (E12/5.3).
 */
final readonly class CyberpunkStateNames
{
    private function __construct(private CyberpunkDesignationNames $names, private ?CyberpunkHiddenCards $hidden)
    {
    }

    /**
     * @param array<int, string> $seats the name of each seat ([`CyberpunkSeatNames`](CyberpunkSeatNames.php))
     * @param bool               $short a card by its name alone, as the journal writes it
     */
    public static function for(
        GameState $state,
        ?int $viewer,
        array $seats,
        CyberpunkCards $cards,
        bool $short = false,
    ): self {
        $abilities = $cards->abilities();
        $view = ['effects' => CyberpunkEffectsView::of($state, $viewer, $abilities)];
        $payload = CyberpunkSessionState::payload($state);

        return new self(
            CyberpunkDesignationNames::of($view, $payload, $seats, $cards->printed(), $short),
            null === $viewer ? null : CyberpunkHiddenCards::for($state, $viewer, Sights::of($state, $abilities)),
        );
    }

    /**
     * An answer to an effect names, for the seat reading, what it chose (`chosenNames`, in the order of `chosen`) and
     * the source of the effect (`about.name`), as that seat reads them in the state it was given in — the same for
     * `/advance` and for the projection's `step`, before either is masked.
     *
     * @param array<string, mixed> $view
     *
     * @return array<string, mixed>
     */
    public static function step(
        array $view,
        GameState $before,
        ?int $viewer,
        GameSession $session,
        CyberpunkCards $cards,
    ): array {
        if (!\is_array($view['chosen'] ?? null)) {
            return $view;
        }
        $names = self::for($before, $viewer, CyberpunkSeatNames::of($session), $cards);
        $view['chosenNames'] = $names->all(array_values(array_map('strval', $view['chosen'])));
        if (\is_array($view['about'] ?? null) && \is_string($view['about']['card'] ?? null)) {
            $view['about']['name'] = $names->card($view['about']['card']);
        }

        return $view;
    }

    /**
     * The sentence of a refusal, readable by the seat `$viewer` ([un refus lisible](CyberpunkRefusalText.php#un-refus-lisible)).
     *
     * @param array<int, string> $seats
     */
    public static function refusal(
        string $reason,
        GameState $state,
        int $viewer,
        CyberpunkCards $cards,
        array $seats = [],
    ): string {
        $known = CyberpunkRefusalText::known(
            CyberpunkSessionState::payload($state),
            CyberpunkSeatMask::state($state, $viewer, $cards->abilities()),
        );

        return CyberpunkRefusalText::readable($reason, $known, $cards->printed(), $seats);
    }

    /**
     * @param list<string> $designates
     *
     * @return list<string>
     */
    public function all(array $designates): array
    {
        return $this->names->all(array_map($this->served(...), $designates));
    }

    public function name(string $piece, ?string $card = null): string
    {
        return $this->names->name($this->served($piece), null === $card ? null : $this->served($card));
    }

    public function card(string $id): string
    {
        return $this->names->card($this->served($id));
    }

    /** The piece as the seat is served it: a card it does not see by its place. */
    private function served(string $piece): string
    {
        return $this->hidden?->name($piece) ?? $piece;
    }
}
