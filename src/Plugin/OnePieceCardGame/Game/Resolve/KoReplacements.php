<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\ReturnChoices;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingKnockOut;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.4 — the replacements of a K.O. this engine APPLIES: what « instead » does, when it can be done, and who is
 * asked.
 *
 * <a id="les-formes"></a>
 * **Three forms**, read on the replacement's one instruction (anything else is a gap, `KoGuards`):
 * - `return_don` — « return N DON!! card(s) from your field to your DON!! deck »: N DON!! of its player's field — the
 *   cost area, active or rested, or given to a card — go back to the DON!! deck. Which ones changes the game (a given
 *   one takes its power away, 6.5.5.2), so the player chooses BY ORIGIN, the same offer as a `DON!! −X`
 *   (`Cost/ReturnChoices`);
 * - `ko_this` — « K.O. this Character »: the card that prints it is K.O.'d instead, by its player's effect (8.1.3.4.7),
 *   through `KnockOut` like any K.O. — its own `[On K.O.]` opens;
 * - `place_trash` — « place N cards from your trash at the bottom of your deck in any order »: applying it is ONE
 *   answer, then the action asks its player in successive requests — which cards, then their order
 *   ([below](#en-plusieurs-demandes)) —, the K.O. waiting in `PendingKnockOut` all along.
 *
 * Six more actions — trash or rest this card, trash cards of the hand, a Life card to the hand or the trash, a
 * power given for the turn, rest N of one's cards — are `ReplacementActions`' ([les actions](ReplacementActions.php)).
 *
 * <a id="realisable"></a>
 * **Impossible, it cannot be applied** (8.1.3.4.5): no DON!! enough on the field, fewer than N cards in the trash, or
 * the card to K.O. no longer in its Character area or itself protected from that K.O. — the replacement is then not
 * offered at all, and nothing is asked.
 *
 * <a id="qui-choisit"></a>
 * **Who is asked** (8.1.3.4.2): the active seat's replacements first, then the other seat's; a seat that declines
 * (8.1.3.4.1) is not asked again for this K.O. Once one is applied, the K.O. is replaced and no other applies
 * (8.1.3.4.3). « The replacement of the card that caused it first » (8.1.3.4.2, first clause) has no case in the decks:
 * no card that K.O.s prints a replacement of that K.O.
 */
#[Draft]
final readonly class KoReplacements
{
    public const string RETURN_DON = 'return_don';
    public const string KO_THIS = 'ko_this';
    public const string PLACE_TRASH = 'place_trash';

    private const array PLAIN = ['id', 'resolved', 'source', 'optional', 'verb', 'target'];

    public function __construct(
        private KoGuards $guards,
        private CompiledTexts $texts,
        private ?ReplacementActions $actions = null,
    ) {
    }

    /** The form of the replacement's action this engine applies, or null. */
    public static function form(CompiledEffect $effect): ?string
    {
        $instructions = SelfNegations::without($effect->instructions()); // SelfNegations#cet-effet-est-invalide
        if (1 !== count($instructions) || null !== $effect->node->node('cost')) {
            return null;
        }
        $instruction = $instructions[0];
        $target = $instruction->node('target');
        $plain = [] === array_diff($instruction->filled(), [...self::PLAIN, 'from', 'to'])
            && [] === ($target?->nodes('filters') ?? []);
        $action = ReplacementActions::form($instruction);
        if (null !== $action) {
            return $action;
        }
        if (!$plain || null === $target) {
            return null;
        }
        if ('ko' === $instruction->string('verb') && 'this' === $target->string('owner')
            && ['character'] === $target->strings('categories')) {
            return self::KO_THIS;
        }
        if (self::trashToBottom($instruction, $target)) {
            return self::PLACE_TRASH;
        }

        return 'return' === $instruction->string('verb') && ['don_card'] === $target->strings('categories')
            && 'exactly_n' === $target->node('quantity')?->string('quantity')
            && self::zone($instruction->node('from'), 'field') && self::zone($instruction->node('to'), 'don_deck_zone')
            ? self::RETURN_DON
            : null;
    }

    /**
     * <a id="en-plusieurs-demandes"></a>
     * « place N cards from your trash at the bottom of your deck in any order », applied
     * (`PendingKnockOut::$applying`): what its player is asked next — WHICH cards, one `target` request per card, each offering the cards of his trash
     * not chosen yet (8.4.4, `exactly_n`: as many as possible, 8.4.4.1 — none asked when the trash leaves no choice),
     * then their ORDER (3.1.7, one « Placer dans cet ordre » per permutation, `Pick::inOrder()`, none asked for one
     * card) —, or null once the cards and their order are designated.
     */
    public function pick(GameState $state, PendingKnockOut $ko): ?Pick
    {
        $applying = $ko->applying ?? throw new \LogicException('No replacement is being applied.');
        $owed = self::owed($this->effect($applying));
        if (count($ko->chosen) >= $owed) {
            return count($ko->chosen) > 1 ? Pick::inOrder($ko->chosen) : null;
        }
        $trash = $state->seat($applying->seat)->zone(ZoneKind::Trash)->ids();
        $candidates = array_values(array_diff($trash, $ko->chosen));
        $left = $owed - count($ko->chosen);

        return Pick::exactly(count($candidates) <= $left ? $left : 1, $candidates, false);
    }

    /**
     * The place replacement done (8.1.3.4): the cards designated, in the order designated, from the trash to the
     * bottom of the deck — the first above the next, the last designated the bottom card (3.1.7, 3.2.3).
     *
     * @param list<string> $ordered
     */
    public static function placed(GameState $state, int $seat, array $ordered): GameState
    {
        foreach ($ordered as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Trash, ZoneKind::Deck);
        }

        return $state;
    }

    /** Whether the replacement's player may decline it: « you may » (8.1.2, 8.1.3.4.1). */
    public static function optional(CompiledEffect $effect): bool
    {
        return true === ($effect->instructions()[0]->data['optional'] ?? false);
    }

    /** The seat asked for this K.O. now (8.1.3.4.2), or null when no replacement can apply. */
    public function asked(GameState $state, PendingKnockOut $ko): ?int
    {
        $active = $state->activeSeat ?? 0;
        foreach ([$active, 1 - $active] as $seat) {
            if (!in_array($seat, $ko->declined, true) && [] !== $this->choices($state, $ko, $seat)) {
                return $seat;
            }
        }

        return null;
    }

    /**
     * What `$seat` may apply in place of this K.O.: each replacement it may apply, with each way to apply it — the
     * card that prints it first, then what it designates (the DON!! returned, one per origin).
     *
     * @return list<array{0: QueuedEffect, 1: CompiledEffect, 2: list<string>}>
     */
    public function choices(GameState $state, PendingKnockOut $ko, int $seat): array
    {
        $card = self::card($state, $ko);
        $choices = [];
        $leaving = null !== $ko->to;
        $found = $this->guards->replacements($state, $ko->seat, $card, $ko->byEffectOf, $leaving);
        foreach ($found as [$queued, $effect]) {
            if ($queued->seat !== $seat) {
                continue;
            }
            foreach ($this->ways($state, $queued, $effect) as $way) {
                $choices[] = [$queued, $effect, [$queued->card, ...$way]];
            }
        }

        return $choices;
    }

    /**
     * The identities an answer names for `$designates` (`choices()`): each once — the card that prints the replacement
     * may also be one its action designates (« rest 2 of your cards », the protected card itself included: FAQ
     * `faq_op15-eb04`), and an action names an identity once. The ways of one replacement all designate as many cards,
     * so no two of them name the same list.
     *
     * @param list<string> $designates
     *
     * @return list<string>
     */
    public static function named(array $designates): array
    {
        return array_values(array_unique($designates));
    }

    /**
     * The replacement applied: its action done — the K.O. it replaces does NOT happen (8.1.3.4). `$designates` is one
     * of `choices()`' designations.
     *
     * @param list<string> $designates
     */
    public function applied(
        GameState $state,
        QueuedEffect $queued,
        CompiledEffect $effect,
        array $designates,
        KnockOut $knockOut,
    ): GameState {
        if (self::KO_THIS === self::form($effect)) {
            return $knockOut->of($state, $queued->seat, $queued->card, $queued->seat); // 8.1.3.4.7: its player's
        }
        if (null !== ReplacementActions::form($effect->instructions()[0])) {
            return $this->actions()->applied($state, $queued, $effect, array_slice($designates, 1));
        }
        $returned = array_slice($designates, 1);
        $side = $state->seat($queued->seat);

        return $state->withSeat($side->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $returned, true)
                ? $don->withState(DonState::Deck)
                : $don,
            $side->dons,
        )));
    }

    /** @return list<list<string>> each way to apply it now — none: impossible (8.1.3.4.5) */
    private function ways(GameState $state, QueuedEffect $queued, CompiledEffect $effect): array
    {
        $side = $state->seat($queued->seat);
        if (null !== ReplacementActions::form($effect->instructions()[0])) {
            return $this->actions()->ways($state, $queued, $effect);
        }
        if (self::KO_THIS === self::form($effect)) {
            $holder = $side->cardsById()[$queued->card] ?? null;
            $there = in_array($queued->card, $side->zone(ZoneKind::Character)->ids(), true);

            return null !== $holder && $there
                && null === $this->guards->prohibition($state, $queued->seat, $holder, $queued->seat)
                ? [[]]
                : [];
        }
        $owed = self::owed($effect);
        if (self::PLACE_TRASH === self::form($effect)) {
            return $owed >= 1 && $side->zone(ZoneKind::Trash)->count() >= $owed ? [[]] : [];
        }
        $field = array_values(array_filter(
            $side->dons,
            static fn (DonCard $don): bool => DonState::Deck !== $don->state,
        ));

        return $owed < 1 ? [] : ReturnChoices::distributions($field, $owed);
    }

    /** « place N cards from your trash at the bottom of your deck in any order »: no owner, no filter, N exactly. */
    private static function trashToBottom(Node $instruction, Node $target): bool
    {
        $to = $instruction->node('to');
        $from = $instruction->node('from');

        return 'place' === $instruction->string('verb') && null === $target->string('owner')
            && ['card'] === $target->strings('categories') && null === $target->node('zone')
            && 'exactly_n' === $target->node('quantity')?->string('quantity')
            && 'trash_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && null === $from->string('position') && null === $from->string('order')
            && 'deck_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && 'bottom' === $to->string('position') && 'any_order' === $to->string('order');
    }

    /** The N of the replacement's one instruction (« return 1 DON!! », « place 3 cards »). */
    private static function owed(CompiledEffect $effect): int
    {
        return (int) $effect->instructions()[0]->node('target')?->node('quantity')?->int('value');
    }

    private function actions(): ReplacementActions
    {
        return $this->actions ?? throw new \LogicException('The replacement actions need a reader of filters.');
    }

    private function effect(QueuedEffect $queued): CompiledEffect
    {
        foreach ($this->texts->effects($queued->number) as $effect) {
            if ($effect->id() === $queued->effect) {
                return $effect;
            }
        }

        throw new \LogicException(sprintf('No effect %s on %s.', $queued->effect, $queued->number));
    }

    private static function zone(?Node $place, string $zone): bool
    {
        return null !== $place && $zone === $place->string('zone') && 'your' === $place->string('owner')
            && null === $place->string('position');
    }

    private static function card(GameState $state, PendingKnockOut $ko): CardInstance
    {
        return $state->seat($ko->seat)->cardsById()[$ko->card]
            ?? throw new \LogicException(sprintf('Card %s awaits a K.O. and is not seat %d\'s.', $ko->card, $ko->seat));
    }
}
