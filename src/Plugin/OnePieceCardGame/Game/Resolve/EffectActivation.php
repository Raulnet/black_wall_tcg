<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * « Activate this card's [On Play] effect » — the verb `activate`, whose target is an effect of a card (`CardEffect`:
 * `of` the card, `window` the keyword printed before « effect »), read by 8.4.1 and 10.2.3.1.1.
 *
 * <a id="activer-un-effet"></a>
 * - **Which effect**: the one effect of the text of THIS card (`of`: `this`, a `card`) that opens on the window named;
 *   none or several is a gap.
 * - **Only from a `[Déclenchement]`** (10.1.5.1, 10.2.3.1.1 « [Principale] peut également être activé par d'autres
 *   effets, tels que [Déclenchement] »): the form every card of the decks prints; `activate` from another effect, or
 *   followed by another instruction, is a gap.
 * - **The window of the designated effect need not be open**: the instruction activates it. It is put in the queue
 *   (8.6.3: it resolves once the effect that activated it is resolved), as an effect opened by the `[Déclenchement]`
 *   (window `trigger`), its card still in no zone (10.1.5.3); then it is opened like any effect: its CONDITIONS
 *   (8.4.1.1, 8.3.2 — `Cost/Restrictions`, else not activated) and its activation COST (8.4.1.3, 1.3.9.2 — settled when
 *   it resolves, « You may » asked) are read; the COST OF THE CARD is not paid (1.3.9.1: a card's cost is paid to play
 *   it, and the card is not played — 8.5.1: activating an effect is not activating a card).
 * - **In full or not at all, through the `activate`**: `EffectCheck` checks the designated effect when it checks the
 *   `activate`; one the engine would skip skips the `activate` itself, its gap naming both.
 */
#[Draft]
final readonly class EffectActivation
{
    public const string VERB = 'activate';

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** The effect the instruction designates, or what keeps it from being designated. */
    public function designated(string $number, Node $instruction): CompiledEffect|string
    {
        $target = $instruction->node('target');
        $of = $target?->node('of');
        $window = $target?->string('window');
        if (null === $window || 'this' !== $of?->string('owner') || ['card'] !== $of->strings('categories')
            || [] !== array_diff($of->filled(), ['id', 'resolved', 'source', 'owner', 'categories'])) {
            return 'effet désigné par `activate` hors de « this card\'s [fenêtre] effect »';
        }
        $found = array_values(array_filter(
            $this->texts->effects($number),
            static fn (CompiledEffect $effect): bool => CompiledEffect::TEXT === $effect->section
                && $effect->opensOn($window),
        ));

        return 1 === count($found) ? $found[0] : sprintf('%d effets `%s` désignés par `activate`', count($found), $window);
    }

    /** The designated effect put in the queue, opened by the `[Déclenchement]` that activates it (8.6.3). */
    public function apply(GameState $state, ResolvingEffect $current, Node $instruction): GameState
    {
        $queued = $current->effect;
        $designated = $this->designated($queued->number, $instruction);
        if (!$designated instanceof CompiledEffect) {
            throw new \LogicException(sprintf('An `activate` was checked before it applies: %s.', $designated));
        }
        $effect = new QueuedEffect(
            $queued->seat,
            $queued->card,
            $queued->number,
            $designated->id(),
            CompiledEffect::TRIGGER,
        );

        return StateResolution::replaced($state, $state->resolution->queued($effect));
    }
}
