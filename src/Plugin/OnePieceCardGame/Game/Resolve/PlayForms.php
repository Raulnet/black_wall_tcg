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
 * - <a id="la-carte-revelee"></a>« Reveal 1 card from the top of your deck and play up to 1 Character card with a cost
 *   of 2 », « … you may play that card rested » — no `from`, an anaphora (`refersTo`) to cards revealed from the top of
 *   the player's deck or looked at (`TopReveals::looked()`): played FROM THE DECK, among those still there, by the
 *   selector's category (« Character », a card of the field elsewhere, read as « Character card » here: the card is in
 *   the deck) and filters; « that card » (no quantity) is the one card designated.
 *
 * - <a id="dans-le-deck"></a>« Play up to 1 [Smiley] from your deck, then shuffle your deck » — a `from` of the
 *   player's WHOLE deck (no position): the player searches it for a card the selector designates (`CardFilters`, read
 *   on the deck), the deck being theirs; the shuffle the text prints after it is its own instruction (`Shuffles#melanger`).
 *
 * `state: rested` (« … from your trash rested ») places it rested (3.7.5 « sauf indication contraire »). A `from` of
 * the hand, the trash or the deck of the player only.
 *
 * <a id="plusieurs"></a>
 * « Play up to 2 Character cards with … from your hand » — several cards, chosen together and PLACED IN THE ORDER OF
 * THEIR SELECTION (ADR 0301, 0310: select, rank, validate once; 3.1.7 for several cards moved at once), one after the
 * other: the limit of five (3.7.6.1) is judged for each in turn, and its `discard_character` request is posed in the
 * middle of the instruction, which goes on with the cards left once the discard is made (`PlayByEffect#plusieurs`,
 * ADR 0343).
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
    /** [La carte révélée](#la-carte-revelee) — a category of the field, the printed one of a card of the deck. */
    private const array OF_THE_DECK = ['character' => 'character_card', 'stage' => 'stage_card'];

    /**
     * `$trigger`: the instruction belongs to a [Déclenchement], whose card is held in no zone (10.1.5.3); `$earlier`:
     * the instructions of the same effect before it ([la carte révélée](#la-carte-revelee)).
     *
     * @param list<Node> $earlier
     */
    public static function gap(Node $instruction, bool $trigger, array $earlier = []): ?string
    {
        if (ZoneAlternatives::is($instruction, 'from')) { // ZoneAlternatives#zone-alternative: every branch read
            foreach (ZoneAlternatives::branches($instruction, 'from') as $branch) {
                $gap = self::gap($branch, $trigger, $earlier);
                if (null !== $gap) {
                    return $gap;
                }
            }

            return null;
        }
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
        $searched = null !== $instruction->node('from'); // #dans-le-deck: the whole deck, no anaphora
        if (ZoneKind::Deck === $from && !$searched && !TopReveals::looked($target->string('refersTo'), $earlier)) {
            return 'anaphore sur `play`';
        }

        return null === $from ? '`play` d\'une carte filtrée sans zone' : self::selectorGap($target, $from);
    }

    /**
     * The zone the card is played from: the hand, the trash or the deck of the player, null for none (« Play this
     * card »), or
     * false for a zone this engine does not read.
     */
    public static function from(Node $instruction): ZoneKind|false|null
    {
        $from = $instruction->node('from');
        if (null === $from) { // La carte révélée: an anaphora to cards of the deck
            return null === $instruction->node('target')?->string('refersTo') ? null : ZoneKind::Deck;
        }
        if ('your' !== $from->string('owner') || null !== $from->string('position')) {
            return false;
        }

        return match ($from->string('zone')) {
            'hand_zone' => ZoneKind::Hand,
            'trash_zone' => ZoneKind::Trash,
            'deck_zone' => ZoneKind::Deck, // #dans-le-deck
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

    /**
     * <a id="hors-du-terrain"></a>
     * [La carte révélée](#la-carte-revelee) — the selector read off the field: « Character » (`character`) and
     * « Stage » (`stage`) of a card of the deck, the hand or the trash are its printed category (2.2: a card of a zone
     * of cards is a Character CARD — « Play up to 1 red Character … with a cost of 1 from your hand »). A filter whose
     * value is COUNTED (« with a cost equal to or less than the number of DON!! cards on your field »,
     * `CardFilters#la-valeur-comptee`) is judged with the card of the effect, whose player counts.
     */
    public static function selector(Node $target): Node
    {
        $categories = array_map(
            static fn (string $category): string => self::OF_THE_DECK[$category] ?? $category,
            $target->strings('categories'),
        );

        return new Node(['categories' => $categories] + $target->data);
    }

    private static function selectorGap(Node $target, ZoneKind $from): ?string
    {
        $deck = ZoneKind::Deck === $from;
        $target = self::selector($target); // #hors-du-terrain: a « Character » of a zone of cards is a Character card
        $read = $deck ? [...self::SELECTOR, 'refersTo', 'owner'] : self::SELECTOR;
        if ($deck && !in_array($target->string('owner'), [null, 'demonstrative', 'definite'], true)) {
            return 'anaphore sur `play`';
        }
        if ($deck && null === $target->node('quantity')) { // « that card »: the card designated
            $read = [...$read, 'quantity'];
            $target = new Node(['quantity' => ['quantity' => 'exactly_n', 'value' => 1]] + $target->data);
        }
        $extra = array_values(array_diff($target->filled(), $read));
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
            $filterGap = CardFilters::gap($filter, $from, true); // the card of the effect known: a counted value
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

        return 1 <= (int) $quantity->int('value') ? null : sprintf('quantité `%s` sur `play`', $kind); // #plusieurs
    }
}
