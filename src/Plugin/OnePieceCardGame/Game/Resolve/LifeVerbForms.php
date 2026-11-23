<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The forms of `add` and `trash` that take a card from a LIFE or put one there (3.10.2) — split from `VerbForms`,
 * whose table lists them, so that each class keeps under ten public methods (`.agent/conventions.md`).
 *
 * <a id="sa-vie"></a>
 * **« Add 1 card from the top of your Life cards to your hand »** — `add` from the player's own Life (`fromOwnLife()`):
 * the top card (3.10.2, also when no position is printed — « your opponent adds 1 card from their Life area », the
 * opponent performing it, `Actor`), or the top or the bottom one, the player's choice, for « from the top or bottom »
 * (`top_or_bottom`, one card). It is no damage: no `[Déclenchement]` is revealed (10.1.5.1), the card goes to the hand.
 *
 * <a id="defausser-de-la-vie"></a>
 * **« Trash up to 1 card from the top of your opponent's Life cards »** (`lifeTrashed()`) — the top cards of that Life
 * (3.10.2: « le joueur doit choisir la carte du dessus de sa Vie, sauf indication contraire »), by number only, each
 * on top of its owner's trash (3.5.2). « Trash up to 1 of your opponent's Life cards » (`life_card`, no zone) is the
 * same top card. It is no damage: no `[Déclenchement]` is revealed (10.1.5.1). An empty Life gives nothing — the FAQ
 * (`qa_st-01-st-04`): « if your opponent has no Life cards, nothing will happen ».
 *
 * <a id="poser-en-vie"></a>
 * **« Add up to 1 card from your hand to the top of your Life cards [face-up] »** (`toLife()`) — the player chooses
 * one card of their hand (or, « from your trash », of their trash), the selector's category and filters judged off the
 * field (`CardFilters`), and puts it on TOP of their Life (3.10.2, ADR 0298: the Life is a pile, the last card added
 * on top), face down — or face up when the artefact says so (`state: face_up`, 3.10.2.1: an open card by exception).
 * « To the top or bottom of your Life cards » (`eitherEnd()`) is the player's choice for that card
 * (`Pick::withSides()`, ADR 0277). More than one card is a gap named here (their order is not printed).
 *
 * <a id="ajouter-a-la-vie"></a>
 * **« Add up to 1 of your opponent's Characters with a cost of 3 or less to the top or bottom of your opponent's Life
 * cards face-up »** (`fromField()`) — `add` of a `character` with no `from`: a card of the FIELD, by the convention the
 * artefact follows for `return`, `place` and `trash` of a Character (`VerbForms::onField()`). The player of the effect
 * designates it on the field (`FieldTargets`, 8.4.4), and chooses the top or the bottom (`top_or_bottom`, the
 * `Pick::withSides()` of ADR 0277) — or the artefact says the top. The Character LEAVES the field for its OWNER's Life
 * (the Life of the side its selector names, or « the owner's »), face up or face down as printed (3.10.2, 3.10.2.1):
 * the move of a `return` (`FieldVerbs#renvoyer`, `KnockOut::leaving()`, ADR 0331) — its DON!! rested in the cost area
 * (6.5.5.4), a new card (3.1.6), the protections of `leave` read; not a K.O. (10.2.1.3), no window of a K.O. opens.
 * A Life of the other side than its owner's, more than one card (their order is not printed), or another destination
 * is a gap named by `fieldGap()`.
 */
#[Draft]
final class LifeVerbForms
{
    /**
     * 3.10.2 — `add` from the top of the opponent's Life to its owner's hand: « … of your opponent's Life cards to the
     * owner's hand », or, the opponent the `actor` (`VerbForms#l-acteur-adverse`), « … of their Life cards to
     * their hand ».
     */
    public static function fromOpponentsLife(Node $instruction): bool
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $theirs = VerbForms::opponentActs($instruction);
        $actor = null === $instruction->node('actor') || $theirs;

        return 'add' === $instruction->string('verb') && $actor
            && 'life_zone' === $from?->string('zone') && ($theirs ? 'their' : 'opponents') === $from->string('owner')
            && 'top' === $from->string('position')
            && 'hand_zone' === $to?->string('zone') && ($theirs ? 'their' : 'owners') === $to->string('owner')
            && null === $to->string('position');
    }

    /**
     * [Défausser de la Vie](#defausser-de-la-vie) — whose Life a `trash` takes its top cards from: `your`,
     * `opponents`, or null when it is no such `trash`.
     */
    public static function lifeTrashed(Node $instruction): ?string
    {
        $from = $instruction->node('from');
        $target = $instruction->node('target');
        if ('trash' !== $instruction->string('verb') || null === $target) {
            return null;
        }
        if (null === $from) {
            $owner = $target->string('owner');

            return ['life_card'] === $target->strings('categories') && [] === $target->nodes('filters')
                && in_array($owner, ['your', 'opponents'], true) ? $owner : null;
        }
        $owner = $from->string('owner');

        return 'life_zone' === $from->string('zone') && 'top' === $from->string('position')
            && null === $from->string('order') && in_array($owner, ['your', 'opponents'], true)
            && ['card'] === $target->strings('categories') && null === $target->string('owner') ? $owner : null;
    }

    /**
     * [Poser en Vie](#poser-en-vie) — `add` of one card of the player's hand or trash to the top of their Life: the
     * zone it comes from, or null.
     */
    public static function toLife(Node $instruction): ?ZoneKind
    {
        return self::toLifeZones($instruction)[0] ?? null;
    }

    /**
     * [Poser en Vie](#poser-en-vie) — the zones the cards added to the Life are chosen in: the one zone, or every
     * branch of an alternative of zones (`ZoneAlternatives#zone-alternative`, FAQ `qa_st-13`: one from each, in one
     * resolution) — none when one branch is not this form.
     *
     * @return list<ZoneKind>
     */
    public static function toLifeZones(Node $instruction): array
    {
        $zones = [];
        foreach (ZoneAlternatives::branches($instruction, 'from') as $branch) {
            $zone = self::oneZoneToLife($branch);
            if (null === $zone) {
                return [];
            }
            $zones[] = $zone;
        }

        return $zones;
    }

    private static function oneZoneToLife(Node $instruction): ?ZoneKind
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $zone = match ($from?->string('zone')) {
            'hand_zone' => ZoneKind::Hand,
            'trash_zone' => ZoneKind::Trash,
            default => null,
        };

        return 'add' === $instruction->string('verb') && null === $instruction->node('actor')
            && 'your' === $from?->string('owner') && null === $from->string('position')
            && 'life_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && in_array($to->string('position'), ['top', 'top_or_bottom'], true) && null === $to->string('order')
            && in_array($instruction->string('state'), [null, 'face_up'], true) ? $zone : null;
    }

    /** [Poser en Vie](#poser-en-vie) — « to the top or bottom of your Life cards »: the player says where. */
    public static function eitherEnd(Node $instruction): bool
    {
        return 'top_or_bottom' === $instruction->node('to')?->string('position');
    }

    /** [Ajouter à la Vie](#ajouter-a-la-vie) — `add` of a Character of the field: no `from`, no anaphora. */
    public static function fromField(Node $instruction): bool
    {
        $target = $instruction->node('target');

        return 'add' === $instruction->string('verb') && null === $instruction->string('predicate')
            && null === $instruction->node('from') && null === $target?->string('refersTo')
            && ['character'] === $target?->strings('categories');
    }

    /** [Ajouter à la Vie](#ajouter-a-la-vie) — what keeps the `add` of a Character of the field from being read. */
    public static function fieldGap(Node $instruction, Node $target): ?string
    {
        $to = $instruction->node('to');
        $owner = $target->string('owner');
        $side = $to?->string('owner');
        $owners = 'owners' === $side || $side === $owner || ('your' === $side && 'this' === $owner);
        $placed = 'life_zone' === $to?->string('zone') && null === $to->string('order')
            && in_array($to->string('position'), ['top', 'bottom', 'top_or_bottom'], true)
            && [] === array_diff($to->filled(), ['zone', 'owner', 'position', 'order', 'source']);
        if (!$placed) {
            return sprintf('`add` d\'un Personnage du terrain vers `%s`', $to?->string('zone') ?? '?');
        }
        if (!$owners) {
            return '`add` d\'un Personnage du terrain à la Vie d\'un autre que son propriétaire';
        }
        if (!in_array($instruction->string('state'), [null, 'face_up', 'face_down'], true)) {
            return sprintf('état `%s` d\'un Personnage ajouté à la Vie', (string) $instruction->string('state'));
        }
        $quantity = $target->node('quantity');

        return null === $quantity || 1 === $quantity->int('value')
            ? null
            : 'ordre de plusieurs Personnages du terrain ajoutés à la Vie';
    }

    /** [Sa Vie](#sa-vie) — `add` from the player's own Life to their hand. */
    public static function fromOwnLife(Node $instruction): bool
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $position = $from?->string('position');
        $one = 1 === $instruction->node('target')?->node('quantity')?->int('value');

        return 'add' === $instruction->string('verb') && null === $instruction->node('actor')
            && 'life_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && null === $from->string('order')
            && (in_array($position, [null, 'top'], true) || ('top_or_bottom' === $position && $one))
            && 'hand_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && null === $to->string('position');
    }
}
