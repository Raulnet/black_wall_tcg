<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The FORMS of the instruction `play` this engine executes (`PlayByEffect`), as the artefact writes them — and the gap
 * for any other. A card played by an effect does not pay its cost (ADR 0252): « with a cost of 2 or less » is a
 * filter on the card the effect may play, never a price.
 *
 * <a id="les-formes-de-play"></a>
 * - « Play this card » (`this`, no zone) — the card of a [Déclenchement], held in no zone (10.1.5.3);
 * - « Play this Character card from your trash » (`this`, a `from`) — the card of the effect, in that zone of its
 *   owner (10.2.17.1: an `[En cas de KO]` resolves from the trash);
 * - « Play up to 1 Character card with … from your hand / trash » — one card of that zone the selector designates, by
 *   its printed category (`character_card`, `stage_card`, `event`) and its filters (`CardFilters`), 3.7.3, 3.8.3;
 * - « Play up to 1 card with … » — a selector of the category `card` designates a card of ANY category its filters
 *   keep, an Event included (ADR 0254): the word « card » is not narrowed to « Character card ». An Event played so
 *   is activated, not placed (2.7.3, `PlayByEffect`);
 * - « Play up to 1 [King], [Queen], or [Jack] from your hand » — no category, a NAME (or a list of names, `value.any`):
 *   2.1.2 designates the cards of that name, of any category, and the `from` names the zone; read as `card`.
 *
 * `state: rested` (« … from your trash rested ») places it rested (3.7.5 « sauf indication contraire »). A `from` of
 * the hand or the trash of the player only; one card at most (the decks print no more, and the order of several placed
 * with the limit of five between them is not written).
 */
#[Draft]
final class PlayForms
{
    public const string VERB = 'play';

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target',
        'from', 'state'];
    private const array THIS = ['id', 'resolved', 'source', 'owner', 'categories'];
    private const array SELECTOR = ['id', 'resolved', 'source', 'quantity', 'categories', 'filters'];
    private const array PLACED = ['character_card', 'stage_card'];
    private const array PLAYED = ['card', 'character_card', 'stage_card', 'event'];

    /** `$trigger`: the instruction belongs to a [Déclenchement], whose card is held in no zone (10.1.5.3). */
    public static function gap(Node $instruction, bool $trigger): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), self::INSTRUCTION));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `play`', implode('`, `', $extra));
        }
        $state = $instruction->string('state');
        if (null !== $state && 'rested' !== $state) {
            return sprintf('état d\'arrivée `%s` de `play`', $state);
        }
        $target = $instruction->node('target');
        if (null === $target) {
            return '`play` sans cible';
        }
        $from = self::from($instruction);
        if (false === $from) {
            return sprintf('`play` depuis `%s`', $instruction->node('from')?->string('zone') ?? '?');
        }
        if ('this' === $target->string('owner')) {
            return self::thisGap($target, $from, $trigger);
        }

        return null === $from ? '`play` d\'une carte filtrée sans zone' : self::selectorGap($target, $from);
    }

    /**
     * The zone the card is played from: the hand or the trash of the player, null for none (« Play this card »), or
     * false for a zone this engine does not read.
     */
    public static function from(Node $instruction): ZoneKind|false|null
    {
        $from = $instruction->node('from');
        if (null === $from) {
            return null;
        }
        if ('your' !== $from->string('owner') || null !== $from->string('position')) {
            return false;
        }

        return match ($from->string('zone')) {
            'hand_zone' => ZoneKind::Hand,
            'trash_zone' => ZoneKind::Trash,
            default => false,
        };
    }

    private static function thisGap(Node $target, ?ZoneKind $from, bool $trigger): ?string
    {
        $extra = array_values(array_diff($target->filled(), self::THIS));
        if ([] !== $extra) {
            return sprintf('`%s` d\'un sélecteur `this` de `play`', implode('`, `', $extra));
        }
        $categories = $target->strings('categories');
        if (1 !== count($categories) || !in_array($categories[0], ['card', ...self::PLACED], true)) {
            return sprintf('cible `%s` de `play`', implode('`, `', $categories));
        }

        return null === $from && !$trigger ? '« play this card » sans zone hors d\'un `[Déclenchement]`' : null;
    }

    private static function selectorGap(Node $target, ZoneKind $from): ?string
    {
        $extra = array_values(array_diff($target->filled(), self::SELECTOR));
        if ([] !== $extra) {
            return in_array('refersTo', $extra, true)
                ? 'anaphore sur `play`'
                : sprintf('`%s` d\'un sélecteur de `play`', implode('`, `', $extra));
        }
        $categories = $target->strings('categories');
        $category = 1 === count($categories) ? $categories[0] : (CardFilters::nameOnly($target) ? 'card' : null);
        $gap = in_array($category, self::PLAYED, true)
            ? null
            : sprintf('cible `%s` de `play`', implode('`, `', $categories));
        foreach ($target->nodes('filters') as $filter) {
            $filterGap = CardFilters::gap($filter, $from);
            $gap ??= null === $filterGap ? null : sprintf('%s sur `play`', $filterGap);
        }

        return $gap ?? self::quantityGap($target);
    }

    private static function quantityGap(Node $target): ?string
    {
        $quantity = $target->node('quantity');
        $kind = $quantity?->string('quantity');
        $plain = null !== $quantity
            && [] === array_diff($quantity->filled(), ['quantity', 'value', 'resolved', 'source']);
        if (!in_array($kind, ['exactly_n', 'up_to_n'], true) || !$plain) {
            return sprintf('quantité `%s` sur `play`', $kind ?? '?');
        }

        return 1 === $quantity->int('value') ? null : '`play` de plus d\'une carte';
    }
}
