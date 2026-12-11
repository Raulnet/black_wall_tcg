<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Ability;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\Triggering;

/**
 * The effect under resolution, read once per step — cyberpunk E8/2.12: the state, `effects.resolving`, the line of its
 * source's CardAst and its ability, the reader of the cards a handler may need (a Power, a cost), and the game's
 * chance a handler shuffles with (11.15.1.3, E8/2.14 — `null` for an engine composed without it), the trigger keywords
 * a gesture of an instruction meets (`Turn\Triggering`, a {DEFEATED} — E8/2.15), and the abilities of every card —
 * the other lines of a Program its memory names (E8/2.23.1, `null` read from a single line). What a verb
 * handler and a condition handler receive; nothing of it is stored.
 */
final readonly class Resolving
{
    public function __construct(
        public GameState $state,
        public Resolution $resolution,
        public AbilityLine $line,
        public Ability $ability,
        public CharacteristicsReader $cards,
        public ?Chance $chance = null,
        public ?Triggering $triggering = null,
        public ?Abilities $abilities = null,
    ) {
    }

    public static function of(
        GameState $state,
        Abilities $abilities,
        CharacteristicsReader $cards,
        ?Chance $chance = null,
        ?Triggering $triggering = null,
    ): self {
        $resolution = $state->effects->resolving ?? throw new \LogicException('No effect resolves (10.2).');
        $effect = $resolution->effect;
        foreach ($abilities->abilities($effect->source->card)->lines as $line) {
            if ($line->index === $effect->line && null !== $line->ability) {
                return new self($state, $resolution, $line, $line->ability, $cards, $chance, $triggering, $abilities);
            }
        }

        throw new \LogicException(sprintf(
            'The card %s has no ability at line %d: effect %d cannot resolve it.',
            $effect->source->card,
            $effect->line,
            $effect->id,
        ));
    }

    public function effect(): EffectInstance
    {
        return $this->resolution->effect;
    }

    /**
     * The binding an instruction or an answer wrote at this place, `null` when none was — or, for the effect a created
     * trigger brings, what the effect that created it bound (« defeat it at the end of this turn », E8/2.17).
     */
    public function bound(string $at): ?Binding
    {
        foreach ([...$this->resolution->done, ...$this->effect()->bound] as $binding) {
            if ($binding->at === $at) {
                return $binding;
            }
        }

        return null;
    }

    /** 10.2.2, 10.33: the turn player, who acts first when both do. */
    public function turnPlayer(): int
    {
        return $this->state->activeSeat ?? $this->effect()->controller;
    }

    /**
     * The state with the effect resolving moved on: `$next` the place of the next instruction, `$binding` added to
     * what it did — or the state given when a handler already changed it.
     */
    public function moved(GameState $state, string $next, ?Binding $binding = null): GameState
    {
        $done = null === $binding ? $this->resolution->done : [...$this->resolution->done, $binding];
        $effects = $state->effects;

        return $state->withEffects($effects->queued(
            $effects->pending,
            new Resolution($this->effect(), $next, $done),
        ));
    }
}
