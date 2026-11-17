<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\GiveDons;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.5.5.1, 4.4.2 — the instruction `give_don` of an EFFECT: « Give up to 1 rested DON!! card to your Leader or 1 of
 * your Characters ». It is not the action « donner » of the Main phase (6.5.5: an action of its own, a fact of its own,
 * ACTIVE DON!!): it applies while its effect resolves, the DON!! its selector names — in the state the selector says,
 * rested ones here —, to the card its `recipient` designates. The move itself is `Move/GiveDons`, the one writing the
 * action shares.
 *
 * <a id="la-forme"></a>
 * **The form read** (`gap()`): a `target` of `don_card`, the seat's own (no owner, or `your`), with exactly one filter
 * `state` (`rested` / `active`) and a quantity `exactly_n` or `up_to_n`; a `recipient` of the seat's own Leader or
 * Characters, read by `FieldTargets` (its filters by `CardFilters`), one card. Anything else is a gap.
 *
 * <a id="deux-demandes"></a>
 * **Two designations, in printed order** (`asked()`): how many DON!! — interchangeable (3.9.2), the first in identity
 * order, a `target` request for « up to n » —, then, when at least one was taken, the card that receives them, a
 * `target` request when there is a choice. Both are the choices of the player of the effect (8.4.4.3). 1.3.2: a
 * recipient no longer on the field receives nothing.
 *
 * The DON!! given count for the power during their owner's turn (6.5.5.2, read by `Battle/CurrentPower`), follow the
 * card that leaves the field (6.5.5.4) and come back at the Refresh phase (6.2.3) like any other.
 */
#[Draft]
final readonly class GiveDonByEffect
{
    public const string VERB = 'give_don';

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target',
        'recipient'];

    public function __construct(private FieldTargets $field)
    {
    }

    public static function gap(Node $instruction): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), self::INSTRUCTION));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `give_don`', implode('`, `', $extra));
        }
        $target = $instruction->node('target');
        $recipient = $instruction->node('recipient');
        if (null === $target || null === $recipient) {
            return '`give_don` sans DON!! ou sans destinataire';
        }
        if (null === self::state($target)) {
            return 'DON!! d\'un `give_don` hors de la forme lue';
        }
        $quantity = $target->node('quantity');
        if (null === $quantity || null === $quantity->int('value')
            || !in_array($quantity->string('quantity'), ['exactly_n', 'up_to_n'], true)) {
            return 'quantité de DON!! d\'un `give_don`';
        }
        $categories = implode(',', $recipient->strings('categories'));
        if ('your' !== $recipient->string('owner')
            || !in_array($categories, ['leader', 'character', 'leader_or_character', 'leader,character'], true)) {
            return 'destinataire d\'un `give_don` hors de son Leader et de ses Personnages';
        }

        return FieldTargets::gap($recipient, self::VERB);
    }

    /** The selector still to designate: the DON!!, then — at least one taken — the recipient; null when done. */
    public static function asked(ResolvingEffect $current, Node $instruction): ?string
    {
        $target = (string) $instruction->node('target')?->id();
        $dons = $current->designated[$target] ?? null;
        if (null === $dons) {
            return $target;
        }
        $recipient = (string) $instruction->node('recipient')?->id();

        return [] === $dons || isset($current->designated[$recipient]) ? null : $recipient;
    }

    public function pick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        $target = $instruction->node('target');
        $recipient = $instruction->node('recipient');
        if (null !== $recipient && (string) $target?->id() !== self::asked($current, $instruction)) {
            return $this->field->pick($state, $current, $recipient, self::VERB);
        }
        $quantity = $target?->node('quantity');
        $value = (int) $quantity?->int('value');
        $from = null === $target ? null : self::state($target);
        $dons = null === $from ? [] : GiveDons::first($state->seat($current->effect->seat), $from, $value);

        return 'up_to_n' === $quantity?->string('quantity')
            ? Pick::upTo($value, $dons, true)
            : Pick::exactly($value, $dons, true);
    }

    /**
     * The DON!! designated given to the recipient designated, both read from the resolution — or nothing when the
     * recipient is no longer the seat's Leader or Character (1.3.2).
     */
    public static function apply(GameState $state, ResolvingEffect $current, Node $instruction): GameState
    {
        $target = $instruction->node('target');
        $from = null === $target ? null : self::state($target);
        $dons = $current->designated[(string) $target?->id()] ?? [];
        $receiver = $current->designated[(string) $instruction->node('recipient')?->id()][0] ?? null;
        $seat = $state->seat($current->effect->seat);
        $own = [...$seat->zone(ZoneKind::Leader)->ids(), ...$seat->zone(ZoneKind::Character)->ids()];
        if (null === $from || null === $receiver || [] === $dons || !in_array($receiver, $own, true)) {
            return $state;
        }
        $count = min(count($dons), count($seat->donsIn($from)));

        return 0 === $count ? $state : $state->withSeat(GiveDons::to($seat, $receiver, $from, $count));
    }

    /** The state of the DON!! the selector names — its one `state` filter, on the seat's own DON!! — or null. */
    private static function state(Node $target): ?DonState
    {
        $filters = $target->nodes('filters');
        $plain = [] === array_diff($target->filled(), ['id', 'resolved', 'source', 'quantity', 'owner', 'categories',
            'filters']);
        if (!$plain || ['don_card'] !== $target->strings('categories') || 1 !== count($filters)
            || !in_array($target->string('owner'), [null, 'your'], true)
            || 'state' !== $filters[0]->string('filter') || true === ($filters[0]->data['negated'] ?? false)) {
            return null;
        }

        $state = DonState::tryFrom((string) $filters[0]->node('value')?->string('state'));

        return in_array($state, [DonState::Active, DonState::Rested], true) ? $state : null;
    }
}
