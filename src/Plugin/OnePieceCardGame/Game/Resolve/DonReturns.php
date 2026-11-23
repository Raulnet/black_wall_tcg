<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\ReturnChoices;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;

/**
 * 1.3.2, ADR 0230 — « return DON!! cards from your field to your DON!! deck UNTIL you have the same number of DON!!
 * cards on your field as your opponent » (`return` of `don_card`, `Instruction.until`, schema 1.8).
 *
 * <a id="combien"></a>
 * **How many**: the fewest that make the `until` condition hold (`Conditions`, on the state the return would leave)
 * — « mine − theirs » for an equality; none when it already holds; none either when no number of returns makes it hold
 * (mine fewer than theirs): the action is impossible and is not carried out (1.3.2).
 *
 * <a id="lesquelles"></a>
 * **Which**: chosen by the player of the effect among ALL its DON!! of the field — its cost area, active or rested, and
 * the DON!! given to its Leader or Characters (ADR 0230: « your field », for DON!!, covers the given ones as for the
 * cost `DON!! −X`, 8.3.1.6). Two DON!! of one origin are interchangeable, two of different origins are not: one answer
 * per DISTRIBUTION by origin (`Cost/ReturnChoices::distributions()`, the offer of `DON!! −X`), a `target` request when
 * there are several. Each goes to its DON!! deck (3.9); a given one takes its power from its holder at the next read.
 *
 * <a id="un-nombre"></a>
 * **« Return 1 DON!! card from your field to your DON!! deck »** — no `until`, a NUMBER (`exactly_n`, the « may » of
 * the instruction or of its actor read as any « may », `Actor`): that many DON!! of the field, chosen the same way, as
 * many as there are (1.3.2); « 1 of your active DON!! cards » (the filter `state` `active`) chooses among the active
 * ones of the cost area only (4.4.1: a DON!! given is neither active nor rested).
 *
 * Any other form — another category, zone, quantity, an `until` of another shape — is a gap (`gap()`).
 */
#[Draft]
final readonly class DonReturns
{
    public const string VERB = 'return';

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'verb', 'target', 'from', 'to', 'until'];
    private const array COUNTED = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target', 'from',
        'to'];

    public function __construct(private Conditions $conditions)
    {
    }

    public static function handles(Node $instruction): bool
    {
        return self::VERB === $instruction->string('verb')
            && ['don_card'] === $instruction->node('target')?->strings('categories');
    }

    /** What keeps this class from applying `$instruction` (its window set aside), or null. */
    public function gap(Node $instruction): ?Gap
    {
        $id = $instruction->id();
        $target = $instruction->node('target');
        $until = $instruction->node('until');
        if (null === $until) {
            return $this->countedGap($instruction);
        }
        $form = [] === array_diff($instruction->filled(), self::INSTRUCTION)
            && [] === array_diff($target?->filled() ?? [], ['id', 'resolved', 'source', 'categories'])
            && self::zone($instruction->node('from'), 'field') && self::zone($instruction->node('to'), 'don_deck_zone')
            && self::untilOnTheReturned($until);
        if (!$form) {
            return Gap::engine('`return` de DON!! hors de « from your field to your DON!! deck until … »', $id);
        }

        return $this->conditions->gap($until);
    }

    /** [Un nombre](#un-nombre) — what keeps the counted form from being applied, its condition read, or null. */
    private function countedGap(Node $instruction): ?Gap
    {
        $id = $instruction->id();
        $target = $instruction->node('target');
        $quantity = $target?->node('quantity');
        $filters = $target?->nodes('filters') ?? [];
        $owner = $target?->string('owner');
        $from = $instruction->node('from');
        $form = [] === array_diff($instruction->filled(), self::COUNTED)
            && [] === array_diff($target?->filled() ?? [], ['id', 'resolved', 'source', 'categories', 'quantity',
                'owner', 'filters'])
            && 'exactly_n' === $quantity?->string('quantity') && (int) $quantity->int('value') > 0
            && ([] === $filters || self::activeOnly($target))
            && (null === $from ? 'your' === $owner : self::zone($from, 'field') && null === $owner)
            && self::zone($instruction->node('to'), 'don_deck_zone');
        if (!$form) {
            return Gap::engine('`return` de DON!! hors de « N DON!! cards from your field to your DON!! deck »', $id);
        }
        $condition = $instruction->node('condition');

        return null === $condition ? null : $this->conditions->gap($condition);
    }

    /** « 1 of your active DON!! cards »: the one filter `state` `active`. */
    private static function activeOnly(?Node $target): bool
    {
        $filters = $target?->nodes('filters') ?? [];

        return 1 === count($filters) && 'state' === $filters[0]->string('filter')
            && 'active' === $filters[0]->node('value')?->string('state')
            && true !== ($filters[0]->data['negated'] ?? false);
    }

    /** [Les DON!!](#lesquelles) — the distributions by origin of the DON!! to return now. */
    public function pick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        $seat = $current->effect->seat;
        $field = self::field($state, $seat);
        if (null === $instruction->node('until')) { // [un nombre](#un-nombre)
            $active = self::activeOnly($instruction->node('target'));
            $field = $active ? $state->seat($seat)->donsIn(DonState::Active) : $field;
            $value = (int) $instruction->node('target')?->node('quantity')?->int('value');

            return Pick::among(ReturnChoices::distributions($field, min($value, count($field))));
        }
        $owed = $this->owed($state, $seat, $instruction, count($field), $current->effect->card);

        return Pick::among(ReturnChoices::distributions($field, $owed));
    }

    /** @param list<string> $ids the DON!! chosen, each to its DON!! deck */
    public static function apply(GameState $state, int $seat, array $ids): GameState
    {
        $side = $state->seat($seat);

        return $state->withSeat($side->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $ids, true) ? $don->withState(DonState::Deck) : $don,
            $side->dons,
        )));
    }

    /** [Combien](#combien) — the fewest returns after which the `until` holds, or 0 when none does. */
    private function owed(GameState $state, int $seat, Node $instruction, int $onField, string $card): int
    {
        $until = $instruction->node('until') ?? throw new \LogicException('A return until … has its condition.');
        $ids = array_map(static fn (DonCard $don): string => $don->id, self::field($state, $seat));
        for ($returned = 0; $returned <= $onField; ++$returned) {
            $after = self::apply($state, $seat, array_slice($ids, 0, $returned));
            if ($this->conditions->holds($after, $seat, $until, $card)) {
                return $returned;
            }
        }

        return 0;
    }

    /** @return list<DonCard> the seat's DON!! of the field — cost area and given (3.1.2, ADR 0230) — in identity order */
    private static function field(GameState $state, int $seat): array
    {
        return array_values(array_filter(
            $state->seat($seat)->dons,
            static fn (DonCard $don): bool => DonState::Deck !== $don->state,
        ));
    }

    private static function zone(?Node $zone, string $name): bool
    {
        return null !== $zone && $name === $zone->string('zone') && 'your' === $zone->string('owner')
            && [] === array_diff($zone->filled(), ['zone', 'owner', 'source']);
    }

    /** The `until` counts the DON!! the instruction returns: `self_player` has `don_card` on `your` field. */
    private static function untilOnTheReturned(Node $until): bool
    {
        $object = $until->node('object');

        $subject = $until->node('subject')?->strings('categories');

        return 'has' === $until->string('predicate') && ['self_player'] === $subject
            && ['don_card'] === $object?->strings('categories') && self::zone($object->node('zone'), 'field');
    }
}
