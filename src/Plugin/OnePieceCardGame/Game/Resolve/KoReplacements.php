<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\ReturnChoices;
use App\Plugin\OnePieceCardGame\Game\Draft;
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
 * **Two forms**, read on the replacement's one instruction (anything else is a gap, `KoGuards`):
 * - `return_don` — « return N DON!! card(s) from your field to your DON!! deck »: N DON!! of its player's field — the
 *   cost area, active or rested, or given to a card — go back to the DON!! deck. Which ones changes the game (a given
 *   one takes its power away, 6.5.5.2), so the player chooses BY ORIGIN, the same offer as a `DON!! −X`
 *   (`Cost/ReturnChoices`);
 * - `ko_this` — « K.O. this Character »: the card that prints it is K.O.'d instead, by its player's effect (8.1.3.4.7),
 *   through `KnockOut` like any K.O. — its own `[On K.O.]` opens.
 *
 * <a id="realisable"></a>
 * **Impossible, it cannot be applied** (8.1.3.4.5): no DON!! enough on the field, or the card to K.O. no longer in its
 * Character area or itself protected from that K.O. — the replacement is then not offered at all.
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

    private const array PLAIN = ['id', 'resolved', 'source', 'optional', 'verb', 'target'];

    public function __construct(private KoGuards $guards)
    {
    }

    /** The form of the replacement's action this engine applies, or null. */
    public static function form(CompiledEffect $effect): ?string
    {
        $instructions = $effect->instructions();
        if (1 !== count($instructions) || null !== $effect->node->node('cost')) {
            return null;
        }
        $instruction = $instructions[0];
        $target = $instruction->node('target');
        $plain = [] === array_diff($instruction->filled(), [...self::PLAIN, 'from', 'to'])
            && [] === ($target?->nodes('filters') ?? []);
        if (!$plain || null === $target) {
            return null;
        }
        if ('ko' === $instruction->string('verb') && 'this' === $target->string('owner')
            && ['character'] === $target->strings('categories')) {
            return self::KO_THIS;
        }

        return 'return' === $instruction->string('verb') && ['don_card'] === $target->strings('categories')
            && 'exactly_n' === $target->node('quantity')?->string('quantity')
            && self::zone($instruction->node('from'), 'field') && self::zone($instruction->node('to'), 'don_deck_zone')
            ? self::RETURN_DON
            : null;
    }

    /**
     * <a id="non-ecrite"></a>
     * What an action read but not applied asks that this engine does not write, or null: « place 3 cards from your
     * trash at the bottom of your deck in any order » — WHICH cards (8.4.4.1) and then their ORDER (3.1.7), two
     * choices of its player, where the request `choice` of a replacement offers one answer per way to apply it: one
     * per ordered selection would reach thousands of answers on a full trash.
     */
    public static function unwritten(CompiledEffect $effect): ?string
    {
        $instructions = $effect->instructions();
        $place = $instructions[0] ?? null;
        if (1 !== count($instructions) || null === $place || 'place' !== $place->string('verb')
            || 'trash_zone' !== $place->node('from')?->string('zone')
            || 'any_order' !== $place->node('to')?->string('order')) {
            return null;
        }
        $count = (int) $place->node('target')?->node('quantity')?->int('value');

        return sprintf('action `place` de %d cartes de la Défausse dans l\'ordre choisi, le choix des cartes puis de '
            . 'leur ordre n\'est pas écrit (8.4.4.1, 3.1.7)', $count);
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
        foreach ($this->guards->replacements($state, $ko->seat, $card, $ko->byEffectOf) as [$queued, $effect]) {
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
        if (self::KO_THIS === self::form($effect)) {
            $holder = $side->cardsById()[$queued->card] ?? null;
            $there = in_array($queued->card, $side->zone(ZoneKind::Character)->ids(), true);

            return null !== $holder && $there
                && null === $this->guards->prohibition($state, $queued->seat, $holder, $queued->seat)
                ? [[]]
                : [];
        }
        $owed = (int) $effect->instructions()[0]->node('target')?->node('quantity')?->int('value');
        $field = array_values(array_filter(
            $side->dons,
            static fn (DonCard $don): bool => DonState::Deck !== $don->state,
        ));

        return $owed < 1 ? [] : ReturnChoices::distributions($field, $owed);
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
