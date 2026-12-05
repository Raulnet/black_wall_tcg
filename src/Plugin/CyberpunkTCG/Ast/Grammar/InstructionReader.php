<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

/**
 * **One instruction, its modifiers already read off → an `Instruction` node** (cyberpunk E2/2.1). The templates are
 * tried in order, the first whose every slot reads wins ; a more specific word order comes before a more general one
 * (« discard 1 more » before « discard 1 »). A template is a word order for a VERB, never a sentence of a card.
 *
 * A number of chosen cards is always the target's `count` (« discards 1 », « discards 1 more », « Add 1 », « add 1
 * more »), `amount.more` saying it adds to the previous one ; `amount.value` is the number of times an action is
 * taken (« Draw 2 », « Trash 3 », 11.8, 11.10.2.1).
 *
 * The imperative forms come first — the actor is the player resolving the effect (10.1.6) —, then the forms with an
 * actor (« a Rival discards 1 »), then the statements of a persistent effect: what a target can, cannot, must do,
 * and what it has.
 */
final class InstructionReader
{
    /** [template, verb, fixed fields] */
    private const TEMPLATES = [
        ['@draw {N}', 'draw', []],
        ['{A} @discard {T} more', 'discard', ['amount.more' => true]],
        ['@discard {T}', 'discard', []],
        ['{A} @discard {T}', 'discard', []],
        ['@defeat {T}', 'defeat', []],
        ['{A} @defeat {T}', 'defeat', []],
        ['@spend {T}', 'spend', []],
        ['@ready {T}', 'ready', []],
        ['@give {T} {P} power', 'give', []],
        ['@give {T} {K}', 'give', []],
        ['@give {T} {O}', 'give', []],
        ['@increase {T} by up to {N}', 'increase', ['amount.upTo' => true]],
        ['@decrease {T} by up to {N}', 'decrease', ['amount.upTo' => true]],
        ['@adjust {T} by up to {N}', 'adjust', ['amount.upTo' => true]],
        ['@adjust {T} by {N}', 'adjust', []],
        ['@set {T}\'s value to the value of {O}', 'set', []],
        ['@set {T} to the same value as {O}', 'set', []],
        ['@swap {T} with {O}', 'swap', []],
        ['{A} also @steal {T}', 'steal', ['link' => 'also']],
        ['@steal {T}', 'steal', []],
        ['@bottom_deck {T}', 'bottom_deck', []],
        ['@trash {N}', 'trash', []],
        ['@trash {T}', 'trash', []],
        ['@search {T}', 'search', []],
        ['@reveal {T}', 'reveal', []],
        ['@add {T} more', 'add', ['amount.more' => true]],
        ['@add {T} from {Z} to {Y}', 'add', []],
        ['@add {T} from {X} to {Y}', 'add', []],
        ['@add {T} to {Y}', 'add', []],
        ['@play {T} from {Z}', 'play', []],
        ['@play {T} for {C} €\$', 'play', []],
        ['@play {T}', 'play', []],
        ['{A} @play for {C} €\$', 'play', []],
        ['@look_at {T}', 'look_at', []],
        ['@call {T}', 'call', []],
        ['@equip {T} only to {O}', 'equip', ['modality' => 'only']],
        ['@move {T} from {X} to {O}', 'move', []],
        ['@return {T} to its owner\'s {Y}', 'return', ['zoneOwner' => 'owner']],
        ['@sell {T}', 'sell', []],
        ['@pay {N} €\$', 'pay', []],
        ['@ignore {T}', 'ignore', []],
        ['@reroll {T}', 'reroll', []],
        ['@choose {T}', 'choose', []],
        ['{A} can\'t @attack', 'attack', ['modality' => 'cannot']],
        ['{A} can only @attack {T}', 'attack', ['modality' => 'only']],
        ['{A} can @attack {T}', 'attack', ['modality' => 'can']],
        ['{A} may @attack {T}', 'attack', ['modality' => 'may']],
        ['{A} must @attack', 'attack', ['modality' => 'must']],
        ['{A} can\'t @ready', 'ready', ['modality' => 'cannot']],
        ['{A} can\'t @steal {T}', 'steal', ['modality' => 'cannot']],
        ['{T} can\'t be @defeat in a fight', 'defeat', ['modality' => 'cannot', 'passive' => true, 'inFight' => true]],
        ['{T} can\'t be @block', 'block', ['modality' => 'cannot', 'passive' => true]],
        ['{T} isn\'t @steal', 'steal', ['modality' => 'cannot', 'passive' => true]],
        ['{A} doesn\'t @defeat {T}', 'defeat', ['modality' => 'cannot']],
        ['{A} @have {P} power', 'have', []],
        ['{A} @have {K}', 'have', []],
        ['{A} @gain_power equal to {Q}', 'gain_power', []],
        ['{A} @lose_power equal to {Q}', 'lose_power', []],
        ['{A} @steal {N} fewer {T}', 'steal', ['amount.fewer' => true]],
        ['{A} @win_fight against {T}', 'win_fight', []],
        // « must » bears on the payment, not on the use: a surcharge, never an obligation to use (FAQ Q217).
        ['{A} must @pay {C} €\$ to @use {K}', 'use', []],
        ['{A} may @use {K} for {C} €\$', 'use', ['modality' => 'may']],
        ['{A} @cost {C} €\$', 'cost', []],
    ];

    public function __construct(
        private readonly TemplateMatcher $matcher,
        private readonly SlotReader $slots,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function read(string $clause): ?array
    {
        foreach (self::TEMPLATES as [$template, $verb, $fixed]) {
            foreach ($this->matcher->match($template, $clause) as $candidate) {
                $fields = $this->slots->read($candidate);
                if ($fields === null) {
                    continue;
                }
                foreach ($fixed as $path => $value) {
                    $fields = SlotReader::set($fields, $path, $value);
                }

                return ['kind' => 'instruction', 'verb' => $verb] + $fields;
            }
        }

        return null;
    }
}
