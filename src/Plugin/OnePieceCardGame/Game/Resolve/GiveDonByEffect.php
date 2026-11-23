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
 * <a id="les-autres-formes"></a>
 * **Three more forms of the same instruction**: the recipient `this` (« give this Character up to 2 rested DON!!
 * cards »), or a name alone (« to 1 of your [Nami] cards », the category `card`: the seat's Leader and Characters of
 * that name receive, 6.5.5.1); « each » printed on an instruction whose recipient is ONE card (« give your Leader and 1
 * Character up to 2 rested DON!! cards each », compiled as two instructions of one recipient each) — « each » changes
 * nothing for one recipient; several recipients each receiving their own DON!! (« up to 3 of your Characters … each »)
 * are read ([chacun](#chacun)); and the OPPONENT's DON!! given to the opponent's Character (« give up to 1 of your
 * opponent's rested DON!! cards to 1 of their Characters »): the same move on the other seat, still chosen by the player of the effect
 * (8.4.4.3) — `side()`.
 *
 * <a id="son-proprietaire"></a>
 * **« Give up to 1 rested DON!! card to its owner's Leader or 1 of their Characters »** — the DON!! of no owner
 * printed, the recipient `owners`: a rested DON!! of EITHER cost area, given to a Leader or Character of ITS owner
 * (the FAQ, `qa_op15`: « either one is possible »; « The player who activated the effect chooses a rested DON!! card
 * from their opponent's cost area »; never one player's DON!! to the other's card). The player of the effect
 * designates the DON!! — the first of each cost area are offered, interchangeable within one (3.9.2) —, then its
 * owner's card (`either()`, `donSeat()`).
 *
 * <a id="chacun"></a>
 * **Several recipients, one DON!! each** (« Give up to 3 of your {Animal} type Characters up to 1 rested DON!! card
 * each », « … all of your Characters up to 1 rested DON!! card each », « up to a total of 4 of your Leader or
 * Characters 1 rested DON!! card each »): the RECIPIENTS are designated first (`FieldTargets`, a `target` request for
 * « up to »), then one DON!! of the named state each, the first ones (3.9.2), no choice left; 1.3.2: with fewer DON!!
 * than recipients, the first recipients designated receive. « Up to 1 each » is the choice of the recipients: giving
 * none to one of them is not designating it. More than one DON!! each (« up to 2 rested DON!! cards each ») would ask
 * a count per recipient: a gap.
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
        'recipient', 'each'];
    private const array RECIPIENTS = ['leader', 'character', 'leader_or_character', 'leader,character', 'card'];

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
        $recipient = null === $target ? null : self::recipient($target, $instruction->node('recipient'));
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
        if (OneOf::is($recipient)) { // OneOf#une-des-branches: one card among the branches, each a recipient
            $form = OneOf::gap($recipient);
            foreach ($recipient->nodes(OneOf::FIELD) as $branch) {
                $form ??= self::recipientGap($target, $branch) ?? FieldTargets::gap($branch, self::VERB);
            }

            return $form;
        }
        $form = self::recipientGap($target, $recipient);
        if (null !== $form) {
            return $form;
        }
        if (self::several($instruction) && 1 !== $quantity->int('value')) { // #chacun: one DON!! each, no more
            return 'champ `each` sur `give_don` de plusieurs destinataires, plus d\'une DON!! chacun';
        }
        $owners = 'owners' === $recipient->string('owner'); // #son-proprietaire: read as either side's own

        return FieldTargets::gap($owners ? new Node(['owner' => 'your'] + $recipient->data) : $recipient, self::VERB);
    }

    /** The recipient a `give_don` reads: the giver's own Leader or Characters (6.5.5.1), or the gap. */
    private static function recipientGap(Node $target, Node $recipient): ?string
    {
        $categories = implode(',', $recipient->strings('categories'));
        $theirs = 'opponents' === $target->string('owner');
        $owners = $theirs ? ['opponents'] : ['your', 'this'];
        if ('owners' === $recipient->string('owner')) { // #son-proprietaire: either cost area, one DON!!
            return null === $target->string('owner') && in_array($categories, self::RECIPIENTS, true)
                && 1 === $target->node('quantity')?->int('value')
                ? null : 'destinataire « its owner\'s » d\'un `give_don` d\'une autre forme';
        }

        return in_array($recipient->string('owner'), $owners, true) && in_array($categories, self::RECIPIENTS, true)
            ? null
            : 'destinataire d\'un `give_don` hors de son Leader et de ses Personnages';
    }

    /**
     * [Chacun](#chacun) — « … up to 3 of your Characters up to 1 rested DON!! card each »: `each` on a recipient of
     * more than one card.
     */
    public static function several(Node $instruction): bool
    {
        $one = $instruction->node('recipient')?->node('quantity');

        return true === ($instruction->data['each'] ?? false)
            && null !== $one && ('exactly_n' !== $one->string('quantity') || 1 !== $one->int('value'));
    }

    /**
     * The selector still to designate: the DON!!, then — at least one taken — the recipient; null when done. [Chacun]
     * (#chacun): the recipients first, then their DON!!.
     */
    public static function asked(ResolvingEffect $current, Node $instruction): ?string
    {
        $target = (string) $instruction->node('target')?->id();
        $recipient = (string) $instruction->node('recipient')?->id();
        if (self::several($instruction)) {
            return match (true) {
                !isset($current->designated[$recipient]) => $recipient,
                !isset($current->designated[$target]) => $target,
                default => null,
            };
        }
        $dons = $current->designated[$target] ?? null;
        if (null === $dons) {
            return $target;
        }

        return [] === $dons || isset($current->designated[$recipient]) ? null : $recipient;
    }

    public function pick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        $target = $instruction->node('target');
        $recipient = null === $target ? null : self::recipient($target, $instruction->node('recipient'));
        if (null !== $recipient && (string) $target->id() !== self::asked($current, $instruction)) {
            $recipient = OneOf::is($recipient) ? OneOf::merged($recipient) : $recipient; // OneOf#une-des-branches
            $recipient = self::either($instruction) ? self::theirs($state, $current, $instruction) : $recipient;

            return $this->field->pick($state, $current, $recipient, self::VERB);
        }
        $quantity = $target?->node('quantity');
        $value = (int) $quantity?->int('value');
        $from = null === $target ? null : self::state($target);
        if (self::several($instruction)) { // #chacun: one each, as many as the recipients chosen, no choice left
            $value = count($current->designated[(string) $recipient?->id()] ?? []);
            $dons = null === $from ? [] : GiveDons::first($state->seat(self::side($current, $target)), $from, $value);

            return Pick::exactly($value, $dons, true);
        }
        $dons = null === $from ? [] : GiveDons::first($state->seat(self::side($current, $target)), $from, $value);
        $either = null !== $from && self::either($instruction); // #son-proprietaire: the first of each cost area
        if ($either) {
            $dons = [...$dons, ...GiveDons::first($state->seat(1 - $current->effect->seat), $from, $value)];
        }

        return 'up_to_n' === $quantity?->string('quantity')
            ? Pick::upTo($value, $dons, !$either)
            : Pick::exactly($value, $dons, !$either);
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
        $receivers = $current->designated[(string) $instruction->node('recipient')?->id()] ?? [];
        $each = self::several($instruction);
        foreach ($each ? $receivers : array_slice($receivers, 0, 1) as $receiver) { // #chacun: one DON!! each
            $seat = $state->seat(self::donSeat($state, $current, $instruction));
            $own = [...$seat->zone(ZoneKind::Leader)->ids(), ...$seat->zone(ZoneKind::Character)->ids()];
            $count = null === $from ? 0 : min($each ? 1 : count($dons), count($seat->donsIn($from)));
            $state = 0 === $count || [] === $dons || !in_array($receiver, $own, true)
                ? $state
                : $state->withSeat(GiveDons::to($seat, $receiver, $from, $count));
        }

        return $state;
    }

    /**
     * <a id="sans-proprietaire"></a>
     * [Sans propriétaire](#sans-proprietaire) — a recipient, or a branch of one, that prints no owner (« … to your
     * Leader … or 1 Character with a type including … ») is a card of the seat whose DON!! are given (6.5.5.1,
     * ADR 0359): the owner is filled as the DON!!'s own side. The artifact is unchanged; only this reading fills it.
     */
    private static function recipient(Node $target, ?Node $recipient): ?Node
    {
        if (null === $recipient) {
            return null;
        }
        $owner = 'opponents' === $target->string('owner') ? 'opponents' : 'your';
        $data = $recipient->data;
        if (OneOf::is($recipient)) {
            $data[OneOf::FIELD] = array_map(static fn (Node $branch): array => null === $branch->string('owner')
                ? ['owner' => $owner] + $branch->data : $branch->data, $recipient->nodes(OneOf::FIELD));
        } elseif (null === $recipient->string('owner')) {
            $data['owner'] = $owner;
        }

        return new Node($data);
    }

    /** [Son propriétaire](#son-proprietaire) — a DON!! of either cost area, to its owner's card. */
    private static function either(Node $instruction): bool
    {
        return 'owners' === $instruction->node('recipient')?->string('owner')
            && null === $instruction->node('target')?->string('owner');
    }

    /** [Son propriétaire](#son-proprietaire) — the seat whose DON!! is given: the designated one's owner. */
    private static function donSeat(GameState $state, ResolvingEffect $current, Node $instruction): int
    {
        $target = $instruction->node('target');
        $don = ($current->designated[(string) $target?->id()] ?? [])[0] ?? null;
        foreach (self::either($instruction) && null !== $don ? $state->seats : [] as $side) {
            foreach ($side->dons as $card) {
                if ($card->id === $don) {
                    return $side->seat;
                }
            }
        }

        return self::side($current, $target);
    }

    /** [Son propriétaire](#son-proprietaire) — the recipient as the cards of the designated DON!!'s owner. */
    private static function theirs(GameState $state, ResolvingEffect $current, Node $instruction): Node
    {
        $data = (array) $instruction->data['recipient'];
        $mine = self::donSeat($state, $current, $instruction) === $current->effect->seat;
        $data['owner'] = $mine ? 'your' : 'opponents';

        return new Node($data);
    }

    /** [Les autres formes](#les-autres-formes) — the seat whose DON!! are given, to its own cards. */
    private static function side(ResolvingEffect $current, ?Node $target): int
    {
        $seat = $current->effect->seat;

        return 'opponents' === $target?->string('owner') ? 1 - $seat : $seat;
    }

    /** The state of the DON!! the selector names — its one `state` filter, on a seat's DON!! — or null. */
    private static function state(Node $target): ?DonState
    {
        $filters = $target->nodes('filters');
        $plain = [] === array_diff($target->filled(), ['id', 'resolved', 'source', 'quantity', 'owner', 'categories',
            'filters']);
        if (!$plain || ['don_card'] !== $target->strings('categories') || 1 !== count($filters)
            || !in_array($target->string('owner'), [null, 'your', 'opponents'], true)
            || 'state' !== $filters[0]->string('filter') || true === ($filters[0]->data['negated'] ?? false)) {
            return null;
        }

        $state = DonState::tryFrom((string) $filters[0]->node('value')?->string('state'));

        return in_array($state, [DonState::Active, DonState::Rested], true) ? $state : null;
    }
}
