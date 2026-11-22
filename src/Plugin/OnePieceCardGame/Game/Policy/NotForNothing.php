<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * `not_for_nothing:kind` — `random_legal:kind`, minus what would be activated or paid for NOTHING (ADR 0309, ADR
 * 0065): a DECISION of the CPU, not a rule.
 *
 * <a id="ce-qu-elle-refuse"></a>
 * **It never chooses an action the offer says idle** (`LegalAction::$idle`): activating an effect whose head « si » is
 * false — an `[Activate: Main]`, an Event played for its `[Main]` or at the Counter step for its `[Contre]`, a
 * `[Trigger]` revealed — or paying the optional cost of an automatic effect whose head « si » is false. The rule
 * offers them all (ADR 0309: the cost is paid, nothing happens); this policy declines, so that a CPU no longer spends
 * a `[Once Per Turn]`, a card or its DON!! for nothing. The idle actions taken out, it draws among the rest as
 * `random_legal:kind` does, with the same chance; an offer holding nothing but idle actions is drawn whole.
 *
 * <a id="ce-qu-elle-ne-voit-pas"></a>
 * **The view is read before the cost** (`Resolve/HeadCondition`): a cost that would make the « si » true is declined
 * too — an imprecision of the policy, named, never of the rule.
 *
 * Its name is written in every trace it plays (`policies`), like any policy's.
 */
#[Draft]
final readonly class NotForNothing implements SeatPolicy
{
    public function __construct(private SeatPolicy $draw = new RandomLegalKind())
    {
    }

    public function name(): PolicyName
    {
        return PolicyName::NotForNothing;
    }

    public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer
    {
        return $this->draw->choose(self::purposeful($offer), $chance);
    }

    /** The offer without its idle actions — the offer itself when nothing else is left. */
    public static function purposeful(Offer $offer): Offer
    {
        $kept = array_values(array_filter($offer->actions, static fn (LegalAction $action): bool => !$action->idle));

        return [] === $kept || count($kept) === count($offer->actions) ? $offer : new Offer($offer->request, $kept);
    }
}
