<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory as Category;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;

/**
 * THE ENGINE'S LEDGER, card by card, without playing a game (fiche 4.2) — the counterpart of the compiler's ledger
 * (`document/ast/README.md#registre`): for each effect of a card, executable in full or skipped with its cause and what
 * is missing, read by `EffectReading` through the executor's own readers. A card number is DATA here, read from a deck
 * list or the artefacts, never written in the code.
 *
 * The corpus says what the card prints that keeps it out of play: a cost « - » on a card one plays (2.7, not offered:
 * `Play/UnknownCosts`), a power « - » on a card that battles (2.6, the provisional restriction of
 * `Battle/AttackRights`).
 */
#[Draft]
final readonly class StaticCoverage
{
    public function __construct(
        private PrintedCards $cards,
        private CompiledTexts $texts,
        private EffectReading $reading,
    ) {
    }

    public static function create(PrintedCards $cards, CompiledTexts $texts): self
    {
        $check = new EffectCheck(Readers::of($cards, $texts)->conditions, new EffectActivation($texts));

        return new self($cards, $texts, new EffectReading($check));
    }

    public function card(string $number): CardCoverage
    {
        $printed = $this->cards->card($number);
        $effects = $this->texts->effects($number);
        $remainders = [];
        foreach ($effects as $effect) {
            $gap = $this->reading->gap($effect, $printed->category, $effects);
            if (null !== $gap) {
                $remainders[] = Remainder::of($effect, $gap);
            }
        }
        $played = in_array($printed->category, [Category::Character, Category::Event, Category::Stage], true);
        $battles = in_array($printed->category, [Category::Leader, Category::Character], true);

        return new CardCoverage(
            $number,
            count($effects),
            $remainders,
            $played && null === $printed->cost,
            $battles && null === $printed->power,
        );
    }
}
