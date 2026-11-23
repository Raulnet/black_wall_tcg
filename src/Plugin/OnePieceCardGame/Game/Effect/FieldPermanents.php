<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Battle\PrintedPower;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\PrintedCost;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Conditions;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.3 — the permanent effects of the cards IN PLAY, read at each read of a power, a cost or a keyword (the port
 * `PermanentEffects`): never stored, valid while their card stands in its Leader, Character or Stage area, while each
 * of their restrictions holds (`Cost/Restrictions`, 8.3.2) and while their condition holds (8.1.3.3.2, 8.1.3.3.4,
 * `Resolve/Conditions`). What is read and what is left off is `PermanentReading`'s. **One exception, that the text
 * carries**: a permanent of a card IN ITS HAND that names that zone for the card itself (« give this card in your
 * hand −2 cost », `PermanentReading#hors-du-terrain`) is read on that card while it is in its owner's hand. A
 * permanent on « all of your Characters with … » that FIXES a base reads its filters on what each card PRINTS (4.9.2,
 * `printed()`); one that modifies a GROUP of the field (`PermanentGroups`, ADR 0297) is read on the cards that answer
 * its description NOW, its filters judged by `$filters` (`Resolve/CardFilters`, the one reading) — and, in a layer
 * that does not judge a derived number (`$current` false), a group filtered by one is left out
 * (`PermanentGroups#sans-boucle`).
 *
 * <a id="deux-lecteurs"></a>
 * **Two readers are composed** (`Effect/Readers`): one whose conditions read no existence — it is the one the costs
 * that an existence reads go through — and one whose conditions do. A permanent never takes part in the cost its own
 * condition reads.
 */
#[Draft]
final readonly class FieldPermanents implements PermanentEffects
{
    public function __construct(
        private CompiledTexts $texts,
        private Conditions $conditions,
        private ?PrintedCards $cards = null,
        private ?CardFilters $filters = null,
        private bool $current = false,
    ) {
    }

    public function on(GameState $state, CardInstance $card): array
    {
        $modifications = [];
        $where = self::where($state, $card->id);
        foreach ($state->seats as $side) {
            $leader = $side->zone(ZoneKind::Leader)->cards[0]->id ?? null;
            $characters = in_array($card->id, $side->zone(ZoneKind::Character)->ids(), true) ? $card->id : null;
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $carrier) {
                    $targets = [PermanentReading::THIS => $carrier->id, PermanentReading::YOUR_LEADER => $leader,
                        PermanentReading::YOUR_CHARACTERS => $characters];
                    if (in_array($card->id, $targets, true) || null !== $where) {
                        $designated = fn (array $read): bool => PermanentReading::GROUP === $read['target']
                            ? $this->inGroup($state, $side->seat, $carrier, $card, $where, $read['group'])
                            : ($targets[$read['target']] ?? null) === $card->id;
                        array_push($modifications, ...$this->of($state, $side->seat, $carrier, $card, $designated));
                    }
                }
            }
            if (in_array($card->id, $side->zone(ZoneKind::Hand)->ids(), true)) { // the exception its text names
                $own = static fn (array $read): bool => PermanentReading::THIS_IN_HAND === $read['target'];
                array_push($modifications, ...$this->of($state, $side->seat, $card, $card, $own));
            }
        }

        return $modifications;
    }

    /**
     * `PermanentGroups` — whether `$card`, on the field at `$where`, belongs to the group a permanent of `$carrier`
     * (`$seat`'s) describes: its side relative to the carrier, its zone, its filters judged now (`other_than` with no
     * value against the carrier). Never off the field, nor without a reader of filters.
     *
     * @param array{0: int, 1: ZoneKind}|null $where
     * @param array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null $group
     */
    private function inGroup(
        GameState $state,
        int $seat,
        CardInstance $carrier,
        CardInstance $card,
        ?array $where,
        ?array $group,
    ): bool {
        return null !== $where && null !== $group && null !== $this->filters && (!$group['current'] || $this->current)
            && (PermanentGroups::BOTH === $group['side'] || ('your' === $group['side']) === ($where[0] === $seat))
            && in_array($where[1], $group['zones'], true)
            && $this->filters->hold($state, $where[0], $card, $group['filters'], $carrier->id);
    }

    /** @return array{0: int, 1: ZoneKind}|null the seat and the zone of the field `$cardId` stands in */
    private static function where(GameState $state, string $cardId): ?array
    {
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                if (in_array($cardId, $side->zone($zone)->ids(), true)) {
                    return [$side->seat, $zone];
                }
            }
        }

        return null;
    }

    /**
     * The modifications the permanents of `$carrier` give `$card`: the reads `$designated` keeps, then — only then —
     * the effect's restrictions and condition, and each read's printed filters and clause.
     *
     * @param \Closure(array<string, mixed>): bool $designated
     *
     * @return list<Modification>
     */
    private function of(
        GameState $state,
        int $seat,
        CardInstance $carrier,
        CardInstance $card,
        \Closure $designated,
    ): array {
        $modifications = [];
        foreach ($this->texts->effects($carrier->cardNumber) as $effect) {
            $reads = array_filter(PermanentReading::of($effect) ?? [], $designated);
            $condition = $effect->node->node('condition');
            if ([] === $reads || null !== Restrictions::failed($state, $seat, $carrier->id, $effect->node)
                || (null !== $condition && (null !== $this->conditions->gap($condition)
                    || !$this->conditions->holds($state, $seat, $condition, $carrier->id)))) {
                continue;
            }
            foreach ($reads as $read) {
                $unless = $read['unless'] ?? null; // PermanentReading#ne-peut-pas-attaquer: holds while it does not
                if ($this->printed($state, $card->id, $read['filters'])
                    && $this->clauseHolds($state, $seat, $read['condition'], $carrier->id)
                    && (null === $unless || !$this->clauseHolds($state, $seat, $unless, $carrier->id))) {
                    $modifications[] = new Modification(
                        $read['modifies'],
                        $carrier->id,
                        $read['source'],
                        $read['amount'],
                        $read['count'],
                        $read['keyword'],
                    );
                }
            }
        }

        return $modifications;
    }

    /**
     * 4.10.1, ADR 0259 — the condition of the clause a modification belongs to (`PermanentReading#clause`), on the
     * state now: none holds; one `Conditions` does not read never holds — the modification stays off.
     */
    private function clauseHolds(GameState $state, int $seat, ?Node $condition, string $carrier): bool
    {
        return null === $condition
            || (null === $this->conditions->gap($condition)
                && $this->conditions->holds($state, $seat, $condition, $carrier));
    }

    /**
     * 4.9.2, 10.1.5.1 — whether the card PRINTS what the filters of a group target keep: its base power or base cost as
     * it appears on the card, a `[Trigger]` section. No filter: kept.
     *
     * @param list<array{0: string, 1: string, 2: int}> $filters
     */
    private function printed(GameState $state, string $cardId, array $filters): bool
    {
        if ([] === $filters) {
            return true;
        }
        $card = $state->seat((int) substr($cardId, 1, 1))->cardsById()[$cardId] ?? null;
        if (null === $card || null === $this->cards) {
            return false;
        }
        $printed = $this->cards->card($card->cardNumber);
        foreach ($filters as [$filter, $comparator, $value]) {
            $number = match ($filter) {
                'base_power' => PrintedPower::value($printed),
                'base_cost' => PrintedCost::value($printed),
                default => null,
            };
            $compared = null !== $number && match ($comparator) {
                'or_more' => $number >= $value,
                'or_less' => $number <= $value,
                default => $number === $value,
            };
            $kept = 'trigger' === $filter ? $this->hasTrigger($card->cardNumber) : $compared;
            if (!$kept) {
                return false;
            }
        }

        return true;
    }

    private function hasTrigger(string $number): bool
    {
        foreach ($this->texts->effects($number) as $effect) {
            if (CompiledEffect::TRIGGER === $effect->section) {
                return true;
            }
        }

        return false;
    }
}
