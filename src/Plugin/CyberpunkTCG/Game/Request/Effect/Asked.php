<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Ability;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The instruction an effect request asks about — cyberpunk E8/1.8: the effect resolving (`effects.resolving`), the
 * line of its source's CardAst, the node at its `next` ([`AbilityNode`](AbilityNode.php)), and what the effect already
 * chose or did (`done`). Read from the state and the CardAst, never stored beside the request.
 */
final readonly class Asked
{
    /**
     * E8/2.23, 4.10.2: the role a Gear played by an effect asks after it is chosen — its holder, « a friendly Unit or
     * face-up Legend », the node no text prints and the rule writes (`Effect\Handler\PlayHandler`).
     */
    public const string HOLDER = 'holder';

    private const array HOLDS = [
        'quantifier' => 'a',
        'types' => ['unit', 'legend'],
        'allegiance' => 'friendly',
        'states' => ['face_up'],
        'text' => 'a friendly Unit or face-up Legend',
    ];

    /** @param list<Binding> $done */
    public function __construct(
        public EffectInstance $effect,
        public AbilityLine $line,
        public Ability $ability,
        public string $next,
        public Effect $node,
        public array $done,
    ) {
    }

    /** Throws when no effect resolves: the four requests of an instruction are asked during its resolution (10.31). */
    public static function of(GameState $state, Abilities $abilities): self
    {
        $resolving = $state->effects->resolving ?? throw new \LogicException(
            'An effect request is asked while an effect resolves (10.31): no effect resolves.',
        );
        $effect = $resolving->effect;
        foreach ($abilities->abilities($effect->source->card)->lines as $line) {
            if ($line->index === $effect->line && null !== $line->ability) {
                return new self(
                    $effect,
                    $line,
                    $line->ability,
                    $resolving->next,
                    AbilityNode::at($line->ability, $resolving->next),
                    $resolving->done,
                );
            }
        }

        throw new \LogicException(sprintf(
            'The card %s has no ability at line %d: effect %d cannot resolve it.',
            $effect->source->card,
            $effect->line,
            $effect->id,
        ));
    }

    /** The binding written at this place, null when none was. */
    public function bound(string $at): ?Binding
    {
        foreach ($this->done as $binding) {
            if ($binding->at === $at) {
                return $binding;
            }
        }

        return null;
    }

    /** `effects.0.target` for the role `target` of the instruction asked about. */
    public function place(string $role): string
    {
        return $this->next . '.' . $role;
    }

    /** @return array<string, mixed>|null the node of this role (`actor`, `target`, `object`), null when none */
    public function role(string $role): ?array
    {
        if (self::HOLDER === $role) {
            return 'play' === $this->node->verb ? self::HOLDS : null;
        }
        $node = $this->node->fields[$role] ?? null;
        if (!\is_array($node)) {
            return null;
        }
        $fields = [];
        foreach ($node as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }

    public function ask(string $at, string $rule, ?int $min = null, ?int $max = null): EffectAsk
    {
        $source = $this->effect->source;

        return new EffectAsk(
            $this->effect->id,
            $source->id,
            $source->card,
            $this->effect->line,
            $at,
            $this->node->text,
            $rule,
            $min,
            $max,
        );
    }
}
