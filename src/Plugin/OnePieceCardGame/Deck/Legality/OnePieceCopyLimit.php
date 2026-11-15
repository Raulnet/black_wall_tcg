<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

/**
 * How many copies of a card number a deck may hold — one-piece E2/2.2, hypothesis 1 of ADR 0196.
 *
 * 5.1.2.3: « pas plus de 4 cartes ayant un numéro de carte identique ». A card the tracked list writes `allows` on
 * 5.1.2.3 (`OP16-042`, `OP18-093`: « Vous pouvez ajouter autant d'exemplaires de cette carte que vous le souhaitez
 * dans votre deck selon les règles. ») has **no** limit: `null`, never a large number standing for « unlimited ».
 *
 * This lift is the only entry of the list ever applied: the printed sentence leaves nothing to interpret. `forbids`
 * and `resizes` stay signalled and unapplied (⚖️ E2-4, ADR 0193), and a lifted card is still signalled « à vérifier à
 * la main » by {@see OnePieceOverrideChecks}.
 *
 * Read by `copiesByNumber` ({@see OnePieceConstructionChecks}), and meant for the catalogue and the deck state of the
 * builder (ADR 0196, hypothesis 2): one number, or a list of numbers at once.
 */
final readonly class OnePieceCopyLimit
{
    /** 5.1.2.3 — « pas plus de 4 cartes ayant un numéro de carte identique ». */
    public const MAX_COPIES = 4;

    public function __construct(private DeckConstructionOverrides $overrides)
    {
    }

    /** The limit of one card number: four, or `null` when the tracked list lifts 5.1.2.3 for it. */
    public function of(string $number): ?int
    {
        $override = $this->overrides->byNumber()[$number] ?? null;

        return $override !== null && $override->liftsTheCopyLimit() ? null : self::MAX_COPIES;
    }

    /**
     * The limit of each number, keyed by number, in the order given (a repeated number appears once).
     *
     * @param list<string> $numbers
     *
     * @return array<string, int|null>
     */
    public function ofNumbers(array $numbers): array
    {
        $limits = [];
        foreach ($numbers as $number) {
            $limits[$number] = $this->of($number);
        }

        return $limits;
    }
}
