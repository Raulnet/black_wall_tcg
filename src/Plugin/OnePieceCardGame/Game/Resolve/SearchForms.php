<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The FORMS of a search in the deck, as the artefact writes them — « Look at 4 cards from the top of your deck; reveal
 * up to 1 card with the <Wisdom> attribute and add it to your hand. Then, place the rest at the bottom of your deck in
 * any order. » — and the gap for any other form. Applied by `Search`.
 *
 * <a id="les-formes-de-la-recherche"></a>
 * | instruction | form read | rule |
 * |---|---|---|
 * | `look_at` | `exactly_n` cards `from` the TOP of the player's deck, no filter | 11.3.1, 11.3.2 |
 * | `reveal` | `exactly_n` or `up_to_n` cards whose `refersTo` is the target of an earlier `look_at` of the effect, a printed category and filters (`CardFilters`) | 11.2.1, 8.4.4.4 |
 * | `reveal` | `exactly_n` cards `from` the TOP of the player's or the opponent's deck ([plus bas](#reveler-du-dessus)) | 11.2.1, 11.2.2 |
 * | `add` | an anaphora (`refersTo`) to the target of an earlier `reveal`, `to` the player's hand | 3.2.3, 11.2.1 |
 * | `add` | `exactly_n` / `up_to_n` cards of an earlier `look_at` (`refersTo`), filtered, to the hand | 11.2.1 |
 * | `place` | `rest_of_cards` of an earlier `look_at`, `to` the BOTTOM of the player's deck, `any_order` | 3.1.7, 3.1.8 |
 * | `place` | « the rest » or « them » of a `look_at`, TOP OR BOTTOM of the deck, `perCard`, `any_order` | ADR 0277 |
 * | `place` | `exactly_n` cards `from` the hand, TOP OR BOTTOM of the deck, `perCard`, `any_order` | ADR 0308 |
 * | `place` | `exactly_n` cards `from` the hand or the trash (filtered), to the BOTTOM of the deck ([plus bas](#au-dessous)) | 3.1.7 |
 * | `return` | « them » of a `look_at`, TOP OR BOTTOM of the deck, `perCard`, `any_order`, as `place` | ADR 0277 |
 * | `trash` | `rest_of_cards` of an earlier `look_at`, no zone: to the player's trash | 3.1.7, 3.5.2 |
 *
 * **A `reveal` by a name alone** — « reveal up to 1 [Monkey.D.Luffy] », no category — designates among the cards
 * looked at the ones of that name, of any category (2.1.2): its zone is the anaphora's, not the field a name alone
 * designates elsewhere (`CardFilters::nameOnly()`, ADR 0256). A `reveal` in the branch of an
 * alternative (`Alternative`) is read the same; the `add` whose anaphora names the alternative adds what its branch
 * revealed.
 *
 * **The source of a `reveal` is read, never guessed**: a `reveal` after a `look_at` that has neither `refersTo` nor
 * `from` is the compiler's gap (`EffectCheck`, cause `ast`); one with a `from` is a gap here, the engine reading the
 * looked cards only through the anaphora. A `place` to the top only, or `top_or_bottom` not card by card, is a gap.
 *
 * <a id="reveler-du-dessus"></a>
 * **« Reveal 1 card from the top of your deck »** (`TopReveals::revealedFromTop()`) — the N top cards of a deck, the
 * player's or the opponent's (« … of your opponent's deck »), no choice: they stay where they are, both players see
 * them, and the resolution keeps them for what follows, as cards looked at (`TopReveals::looked()`) — « If the revealed
 * card … » (`DesignatedConditions`), « play up to 1 Character card with … » (`PlayForms`), « add up to 1 {FILM} type
 * card to your hand », « place the rest / the revealed card / it at the bottom (or the top or bottom) of your deck ».
 * One card revealed alone (`TopReveals::single()`) has no order to give: « at the bottom » printed without « in any
 * order » and « at the top or bottom » without « card by card » are read for it. A card of the opponent's deck is
 * revealed only: nothing of this class moves it.
 *
 * <a id="le-choisi"></a>
 * **« … ; trash that card »**, « your opponent reveals those cards », « … and trashes it » — `trash` or `reveal` of an
 * anaphora to a `choose` of a HAND (`VerbForms#choisir-dans-une-main`): the cards chosen, still in that hand, no
 * choice; trashed, each goes to its OWNER's trash (3.5.2); revealed, nothing moves (11.2.2), the fact that chose them
 * already names them.
 *
 * <a id="au-dessous"></a>
 * **« Place 2 cards from your hand at the bottom of your deck in any order »**, « place 3 Events from your trash at
 * the bottom of your deck in any order » — the player chooses the cards of their hand (or, filtered, of their trash,
 * `CardFilters`) and, the cards being theirs, their order (3.1.7, printed or not): the order of the selection is the
 * order they are placed in, the last one selected the bottom card (ADR 0302, ADR 0310: one verified answer).
 */
#[Draft]
final class SearchForms
{
    public const array VERBS = ['look_at', 'reveal', 'place'];
    public const string REST = 'rest_of_cards';
    /** « … and return them to the top or bottom of the deck in any order »: the `place` card by card. */
    private const string RETURN = 'return';

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target'];
    private const array SELECTOR = ['id', 'resolved', 'source', 'quantity', 'categories'];

    /** Whether `Search` applies the instruction: a search verb, or a `trash` / `add` of an anaphora. */
    public static function handles(Node $instruction): bool
    {
        $verb = $instruction->string('verb');

        return (in_array($verb, self::VERBS, true) && !FieldVerbForms::placedFromField($instruction))
            || (in_array($verb, ['trash', 'add'], true) && null !== $instruction->node('target')?->string('refersTo'))
            || (self::RETURN === $verb && self::topOrBottom($instruction));
    }

    /**
     * @param list<Node> $earlier the instructions of the same effect before this one
     */
    public static function gap(Node $instruction, array $earlier): ?string
    {
        $target = $instruction->node('target');
        if (null === $target) {
            return sprintf('`%s` sans cible', (string) $instruction->string('verb'));
        }
        if (LifeLooks::handles($instruction)) { // LifeLooks#regarder-la-vie
            return LifeLooks::gap($instruction, $earlier);
        }

        if ('place' === $instruction->string('verb') && null !== $instruction->node('from')) {
            return match (true) {
                null !== self::bottomZone($instruction) => self::bottomPlaced($instruction, $target),
                self::fromHand($instruction) => self::handPlaced($instruction, $target),
                default => '`place` d\'une autre zone',
            };
        }

        return match ($instruction->string('verb')) {
            'look_at' => self::lookAt($instruction, $target),
            'reveal' => self::reveal($instruction, $target, $earlier),
            'add' => self::added($instruction, $target, $earlier),
            default => self::rest($instruction, $target, $earlier),
        };
    }

    /**
     * The verb of the earlier instruction whose target `$referent` names, or null.
     *
     * @param list<Node> $earlier
     */
    public static function referent(?string $referent, array $earlier): ?string
    {
        foreach ($earlier as $instruction) {
            if (null !== $referent && $instruction->node('target')?->id() === $referent) {
                return $instruction->string('verb');
            }
            if (null !== $referent && $instruction->id() === $referent && Alternative::is($instruction)) {
                return self::branchesVerb($instruction);
            }
        }

        return null;
    }

    /** The verb every branch of an alternative performs — each a single instruction —, or null. */
    private static function branchesVerb(Node $alternative): ?string
    {
        $verbs = [];
        foreach (Alternative::branches($alternative) as $branch) {
            $verbs[] = 1 === count($branch) ? $branch[0]->string('verb') : null;
        }
        $verbs = array_values(array_unique($verbs));

        return 1 === count($verbs) ? $verbs[0] : null;
    }

    /** [Révéler du dessus](#reveler-du-dessus) — what keeps the `reveal` of the top of a deck from being read. */
    private static function topRevealed(Node $instruction, Node $target): ?string
    {
        $quantity = $target->node('quantity');

        return self::extra($instruction, [...self::INSTRUCTION, 'from'])
            ?? self::extraSelector($target, self::SELECTOR, 'reveal')
            ?? (['card'] === $target->strings('categories') && 'exactly_n' === $quantity?->string('quantity')
                && null !== $quantity->int('value') ? null : 'cible ou quantité d\'un `reveal` du dessus du deck');
    }

    private static function lookAt(Node $instruction, Node $target): ?string
    {
        $from = $instruction->node('from');
        $quantity = $target->node('quantity');

        return self::extra($instruction, [...self::INSTRUCTION, 'from'])
            ?? (self::top($from, 'deck_zone', 'top') && null === $from?->string('order')
                ? null : sprintf('`look_at` de `%s`', $from?->string('zone') ?? '?'))
            ?? self::extraSelector($target, self::SELECTOR, 'look_at')
            ?? (['card'] === $target->strings('categories') && 'exactly_n' === $quantity?->string('quantity')
                && null !== $quantity->int('value') ? null : 'cible ou quantité d\'un `look_at`');
    }

    /** @param list<Node> $earlier */
    private static function reveal(Node $instruction, Node $target, array $earlier): ?string
    {
        $from = $instruction->node('from');
        if (null !== TopReveals::revealedFromTop($instruction) && null === self::topRevealed($instruction, $target)) {
            return null; // Révéler du dessus; any other `reveal` with a `from` is never read as one
        }
        $whole = self::wholeDeck($instruction); // #tout-le-deck
        if (null !== $from && !$whole) {
            return sprintf('source `from` d\'un `reveal` (`%s`)', $from->string('zone') ?? '?');
        }
        if (self::ofTheChosen($instruction, $earlier)) {
            return self::chosenAnaphora($instruction, $target);
        }
        if (!$whole && 'look_at' !== self::referent($target->string('refersTo'), $earlier)) {
            return '`reveal` hors d\'une recherche';
        }
        $named = [] === $target->strings('categories') && CardFilters::nameOnly($target); // 2.1.2, any category
        $described = isset($target->data['any']); // CardFilters#plusieurs-descriptions
        $gap = self::extra($instruction, $whole ? [...self::INSTRUCTION, 'from'] : self::INSTRUCTION)
            ?? self::extraSelector($target, [...self::SELECTOR, 'filters', 'refersTo', 'any'], 'reveal')
            ?? ($described ? CardFilters::descriptionsGap($target, ZoneKind::Deck) : null)
            ?? ($named || $described ? null : CardFilters::categoryGap($target->strings('categories')));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, ZoneKind::Deck);
        }
        $quantity = $target->node('quantity');

        $kinds = ['exactly_n', 'up_to_n', 'up_to_total_n']; // #au-total: « up to a total of 2 X or Y cards »

        return $gap ?? (in_array($quantity?->string('quantity'), $kinds, true)
            && null !== $quantity->int('value') ? null : 'quantité d\'un `reveal`');
    }

    /**
     * « … and add it to your hand » (the card revealed), or « look at 3 cards … and add up to 1 card to your hand » —
     * the cards looked at, chosen by their number and filters among those still in the deck; moved from the deck to
     * the hand, both secret zones, the card is revealed (11.2.1): the fact `respond_to_effect` names it.
     *
     * @param list<Node> $earlier
     */
    private static function added(Node $instruction, Node $target, array $earlier): ?string
    {
        $referent = TopReveals::looked($target->string('refersTo'), $earlier)
            ? 'look_at'
            : self::referent($target->string('refersTo'), $earlier);
        if (!in_array($referent, ['reveal', 'look_at'], true)) {
            return 'anaphore sur `add`';
        }
        $read = ['id', 'resolved', 'source', 'categories', 'refersTo'];
        $gap = self::extra($instruction, [...self::INSTRUCTION, 'to'])
            ?? self::extraSelector($target, 'look_at' === $referent ? [...$read, 'quantity', 'filters'] : $read, 'add')
            ?? (self::top($instruction->node('to'), 'hand_zone', null) ? null : '`add` d\'une carte révélée hors de la main');
        if (null !== $gap || 'reveal' === $referent) {
            return $gap;
        }
        $gap = CardFilters::categoryGap($target->strings('categories'));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, ZoneKind::Deck);
        }
        $quantity = $target->node('quantity');

        return $gap ?? (in_array($quantity?->string('quantity'), ['exactly_n', 'up_to_n'], true)
            && null !== $quantity->int('value') ? null : 'quantité d\'un `add` des cartes regardées');
    }

    /**
     * ADR 0277, 0280, 0308 — a `place` to the top or the bottom of the player's deck, card by card, in any order:
     * « your deck », or « the deck » the cards were looked at in (ADR 0280), which is the player's.
     */
    public static function topOrBottom(Node $instruction): bool
    {
        $to = $instruction->node('to');

        return in_array($instruction->string('verb'), ['place', self::RETURN], true)
            && 'deck_zone' === $to?->string('zone')
            && in_array($to->string('owner'), ['your', null], true) && 'top_or_bottom' === $to->string('position')
            && 'any_order' === $to->string('order') && true === ($to->data['perCard'] ?? false);
    }

    /**
     * <a id="au-total"></a>
     * « … reveal up to a total of 2 [Megalo] or {Neptunian} type cards » (`up_to_total_n`) — ONE count over the cards
     * any of the descriptions designates, each card counted once: « up to 2 » of their union (`Search::upTo()`).
     *
     * <a id="tout-le-deck"></a>
     * « Reveal up to 1 [Artificial Devil Fruit SMILE] from your deck and add it to your hand. Then, shuffle your deck »
     * — a `reveal` `from` the player's WHOLE deck (no position, no order): the player searches it for the cards the
     * selector designates (`CardFilters`, read on the deck), 11.2.1; the shuffle is the text's own instruction
     * (`Shuffles#melanger`).
     */
    public static function wholeDeck(Node $instruction): bool
    {
        $from = $instruction->node('from');

        return 'reveal' === $instruction->string('verb') && self::top($from, 'deck_zone', null)
            && null === $from?->string('order');
    }

    /** ADR 0308 — a `place` of cards of the player's hand. */
    public static function fromHand(Node $instruction): bool
    {
        return self::top($instruction->node('from'), 'hand_zone', null);
    }

    /**
     * [Au-dessous](#au-dessous) — the zone (the player's hand or trash) a `place` to the BOTTOM of the player's deck
     * takes its cards from, or null.
     */
    public static function bottomZone(Node $instruction): ?ZoneKind
    {
        $to = $instruction->node('to');
        $bottom = 'place' === $instruction->string('verb') && self::top($to, 'deck_zone', 'bottom')
            && in_array($to?->string('order'), [null, 'any_order'], true) && true !== ($to?->data['perCard'] ?? false);
        $from = $instruction->node('from');

        return match (true) {
            !$bottom => null,
            self::top($from, 'hand_zone', null) => ZoneKind::Hand,
            self::top($from, 'trash_zone', null) => ZoneKind::Trash,
            default => null,
        };
    }

    /** [Au-dessous](#au-dessous) — what keeps the cards of the hand or the trash from being placed, or null. */
    private static function bottomPlaced(Node $instruction, Node $target): ?string
    {
        $quantity = $target->node('quantity');
        $gap = self::extra($instruction, [...self::INSTRUCTION, 'from', 'to'])
            ?? self::extraSelector($target, [...self::SELECTOR, 'filters'], 'place')
            ?? CardFilters::categoryGap($target->strings('categories'));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, self::bottomZone($instruction));
        }

        return $gap ?? ('exactly_n' === $quantity?->string('quantity') && null !== $quantity->int('value')
            ? null : 'quantité d\'un `place` au-dessous du deck');
    }

    /**
     * ADR 0308 — « place 2 cards from your hand at the top or bottom of your deck in any order ».
     *
     * <a id="une-carte-de-la-main"></a>
     * **One card of the hand** (3.1.5: a card placed at the top or the bottom of a deck goes there) — « place 1 card
     * from your hand at the top or bottom of your deck » (its player chooses the end, the order of one card being no
     * question) and « place 1 card from your hand at the top of your deck »: the card the player chooses goes to that
     * end of its deck. Several to the top only print no order, and stay a gap.
     */
    private static function handPlaced(Node $instruction, Node $target): ?string
    {
        $quantity = $target->node('quantity');
        $one = 1 === $quantity?->int('value') && (TopReveals::sided($instruction) || self::handTop($instruction));

        return self::extra($instruction, [...self::INSTRUCTION, 'from', 'to'])
            ?? self::extraSelector($target, self::SELECTOR, 'place')
            ?? (['card'] === $target->strings('categories') && 'exactly_n' === $quantity?->string('quantity')
                && null !== $quantity->int('value') ? null : 'cible ou quantité d\'un `place` de la main')
            ?? (self::topOrBottom($instruction) || $one ? null
                : '`place` de la main hors du dessus ou du dessous du deck');
    }

    /** [Une carte de la main](#une-carte-de-la-main) — a `place` of the hand to the TOP of the player's deck. */
    public static function handTop(Node $instruction): bool
    {
        $to = $instruction->node('to');

        return 'place' === $instruction->string('verb') && self::fromHand($instruction)
            && self::top($to, 'deck_zone', 'top') && null === $to?->string('order')
            && true !== ($to?->data['perCard'] ?? false);
    }

    /**
     * [Le choisi](#le-choisi) — whether `$instruction` is a `trash` or a `reveal` of what a `choose` of a hand
     * designated earlier in the effect.
     *
     * @param list<Node> $earlier
     */
    public static function ofTheChosen(Node $instruction, array $earlier): bool
    {
        $referent = $instruction->node('target')?->string('refersTo');
        foreach ($earlier as $before) {
            if (null !== $referent && $before->node('target')?->id() === $referent) {
                return in_array($instruction->string('verb'), ['trash', 'reveal'], true)
                    && null !== VerbForms::chosenHand(Actor::transposed($before));
            }
        }

        return false;
    }

    /**
     * [Le choisi](#le-choisi) — whether `$instruction` has the shape of a `trash` or a `reveal` of the cards chosen —
     * a pronoun, « that card », « those cards » — and not of « the rest » of a search: what `Search` applies to the
     * cards of a hand, the earlier `choose` read by `ofTheChosen()` when the effect is checked.
     */
    public static function anaphoraOfTheChosen(Node $instruction): bool
    {
        $target = $instruction->node('target');

        return in_array($instruction->string('verb'), ['trash', 'reveal'], true) && null !== $target
            && null !== $target->string('refersTo') && [self::REST] !== $target->strings('categories')
            && (['pronoun'] === $target->strings('categories')
                || in_array($target->string('owner'), ['demonstrative', 'definite'], true));
    }

    /** [Le choisi](#le-choisi) — the anaphora read: a pronoun, or « that card » / « those cards », nothing else. */
    private static function chosenAnaphora(Node $instruction, Node $target): ?string
    {
        $read = ['id', 'resolved', 'source', 'categories', 'refersTo'];
        $demonstrative = in_array($target->string('owner'), ['demonstrative', 'definite'], true);
        $plain = $demonstrative ? [] === array_diff($target->filled(), [...$read, 'owner'])
            : ['pronoun'] === $target->strings('categories') && [] === array_diff($target->filled(), $read);

        return self::extra($instruction, self::INSTRUCTION)
            ?? ($plain ? null : sprintf('anaphore sur `%s` d\'une carte choisie', (string) $instruction->string('verb')));
    }

    /** @param list<Node> $earlier */
    private static function rest(Node $instruction, Node $target, array $earlier): ?string
    {
        $verb = (string) $instruction->string('verb');
        if (self::ofTheChosen($instruction, $earlier)) {
            return self::chosenAnaphora($instruction, $target);
        }
        $referent = $target->string('refersTo');
        $single = TopReveals::single($referent, $earlier); // Révéler du dessus: one card, no order to give
        $anaphora = ['pronoun'] === $target->strings('categories')
            || (['card'] === $target->strings('categories') && 'definite' === $target->string('owner'));
        $pronoun = ['pronoun'] === $target->strings('categories') && self::topOrBottom($instruction);
        if (([self::REST] !== $target->strings('categories') && !$pronoun && !($single && $anaphora))
            || !TopReveals::looked($referent, $earlier)) {
            return sprintf('anaphore sur `%s`', $verb);
        }
        $selector = self::extraSelector($target, ['id', 'resolved', 'source', 'categories', 'refersTo', 'owner'], $verb);
        if ('trash' === $verb) {
            return self::extra($instruction, self::INSTRUCTION) ?? $selector;
        }
        $to = $instruction->node('to');

        $placed = (self::top($to, 'deck_zone', 'bottom') && 'any_order' === $to?->string('order'))
            || self::topOrBottom($instruction) || ($single && TopReveals::alone($instruction));

        return self::extra($instruction, [...self::INSTRUCTION, 'to']) ?? $selector
            ?? ($placed ? null : sprintf(
                '`place` vers `%s` `%s` `%s`',
                $to?->string('zone') ?? '?',
                $to?->string('position') ?? '-',
                $to?->string('order') ?? '-',
            ));
    }

    /** A zone of the player's own, at the position given. */
    private static function top(?Node $zone, string $kind, ?string $position): bool
    {
        return $kind === $zone?->string('zone') && 'your' === $zone->string('owner')
            && $position === $zone->string('position');
    }

    /** @param list<string> $read */
    private static function extra(Node $instruction, array $read): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), $read));

        return [] === $extra
            ? null
            : sprintf('champ `%s` sur `%s`', implode('`, `', $extra), (string) $instruction->string('verb'));
    }

    /** @param list<string> $read */
    private static function extraSelector(Node $target, array $read, string $verb): ?string
    {
        $extra = array_values(array_diff($target->filled(), $read));

        return [] === $extra ? null : sprintf('`%s` d\'un sélecteur de `%s`', implode('`, `', $extra), $verb);
    }
}
