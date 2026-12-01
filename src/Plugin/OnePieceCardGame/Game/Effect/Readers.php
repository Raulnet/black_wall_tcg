<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Battle\DamageReplacements;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Draws;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\Play\Placement;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Conditions;
use App\Plugin\OnePieceCardGame\Game\Resolve\DonReturns;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EventActivations;
use App\Plugin\OnePieceCardGame\Game\Resolve\FieldTargets;
use App\Plugin\OnePieceCardGame\Game\Resolve\GiveDonByEffect;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KnockOut;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoReplacements;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayByEffect;
use App\Plugin\OnePieceCardGame\Game\Resolve\ReplacementActions;
use App\Plugin\OnePieceCardGame\Game\Resolve\Search;
use App\Plugin\OnePieceCardGame\Game\Resolve\Verbs;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\SeededDraws;

/**
 * 8.1.3.3, 1.3.6 — the readers of what a card IS now (its cost, its power, its keywords), the conditions that read
 * them and the verbs that designate by them, composed ONCE so that every rule of a Draft asks the same ones: the
 * offer, the payment, the battle, the executor.
 *
 * <a id="la-composition"></a>
 * **Two layers of permanents** (`FieldPermanents`): the conditions of the first read no existence, and the costs and
 * powers an existence condition reads go through it; the second — the one everything else reads — evaluates every
 * condition `Conditions` knows. A permanent whose condition reads a cost never modifies a cost (`PermanentReading`):
 * the two layers then give the same costs, and no reading loops.
 */
#[Draft]
final readonly class Readers
{
    public function __construct(
        public CurrentCost $cost,
        public CurrentPower $power,
        public CurrentKeywords $keywords,
        public Conditions $conditions,
        public Verbs $verbs,
        public CardFilters $filters,
        public KnockOut $knockOut,
        public WindowEvents $events,
        public KoReplacements $replacements,
        public DamageReplacements $damages,
    ) {
    }

    /** @param Draws $draws where a shuffle of an effect draws (`Resolve/Shuffles`): the seed, or a declaration */
    public static function of(PrintedCards $cards, CompiledTexts $texts, Draws $draws = new SeededDraws()): self
    {
        $counts = new FieldCounts($texts, $cards);
        $printed = new CardFilters($cards, $texts, new CurrentCost($cards), new CurrentPower($cards));
        $first = self::layer($cards, $texts, new Conditions($cards), $printed, $counts);
        $existence = new CardFilters(
            $cards,
            $texts,
            new CurrentCost($cards, $first, $counts),
            new CurrentPower($cards, $first, $counts),
        );
        $conditions = new Conditions($cards, $existence);
        $permanents = self::layer($cards, $texts, $conditions, $printed, $counts);
        $cost = new CurrentCost($cards, $permanents, $counts);
        $power = new CurrentPower($cards, $permanents, $counts);
        $filters = new CardFilters($cards, $texts, $cost, $power);
        $keywords = new CurrentKeywords($texts, $permanents);
        $events = new WindowEvents($filters, $keywords);
        $guards = new KoGuards($texts, $conditions, $filters);
        $replacements = new KoReplacements($guards, $texts, new ReplacementActions($filters));
        $knockOut = new KnockOut($texts, new Interference($texts, $guards), $events, $guards, $replacements);
        $field = new FieldTargets($filters);
        $played = new PlayEffects($texts, new PlayedEvents($texts, $cards, $filters), new EventActivations($texts));

        return new self(
            $cost,
            $power,
            $keywords,
            $conditions,
            new Verbs(
                $field,
                $filters,
                new Search($filters),
                new EffectActivation($texts),
                $knockOut,
                new GiveDonByEffect($field),
                new PlayByEffect($filters, $cards, new Placement($played), $played),
                new DonReturns($conditions),
                $draws,
            ),
            $filters,
            $knockOut,
            $events,
            $replacements,
            new DamageReplacements($texts),
        );
    }

    /**
     * [La composition](#la-composition) — a layer of permanents whose groups filtered by a derived number
     * (`PermanentGroups#sans-boucle`) are judged on the costs and bases of the same layer WITHOUT them: those groups
     * never modify a cost nor fix a base, so both give the same numbers and no reading loops. `$printed` judges the
     * filters on what is printed only, for the groups that read none.
     */
    private static function layer(
        PrintedCards $cards,
        CompiledTexts $texts,
        Conditions $conditions,
        CardFilters $printed,
        FieldCounts $counts,
    ): FieldPermanents {
        $below = new FieldPermanents($texts, $conditions, $cards, $printed);
        $filters = new CardFilters(
            $cards,
            $texts,
            new CurrentCost($cards, $below, $counts),
            new CurrentPower($cards, $below, $counts),
        );

        return new FieldPermanents($texts, $conditions, $cards, $filters, true);
    }
}
