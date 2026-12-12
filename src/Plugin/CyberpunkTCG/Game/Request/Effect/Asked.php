<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Ability;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Awaited;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\EquipHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Paths;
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

    /**
     * <a id="le-role-mesure"></a>
     * E8/2.23.1: the role of the piece an amount is measured on — « gains power equal to a friendly max Gig » (El
     * Sombrerón): the Gig is chosen (FAQ A89), its value read at the resolution (A90), the node `amount.equalTo.of`.
     */
    public const string MEASURED = 'measured';

    /**
     * E8/2.23.3: the role of the Unit « the next time » awaits, chosen when the effect resolves (FAQ A42, A237, ADR
     * 0573) — the node `trigger.event.actor` of a `delayed`, bound at `{next}.trigger.event.actor`, the place its
     * « it » names ([`Effect\Event\Awaited`](../../Effect/Event/Awaited.php#la-prochaine-fois)).
     */
    public const string AWAITED = 'trigger.event.actor';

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
        public ?int $seat = null,
    ) {
    }

    /**
     * <a id="chaque-joueur"></a>
     * E8/2.23.1, 10.2.2, 10.33: « Each player defeats one of their Units », « Each player … may draw 5 » — an
     * instruction every player acts in, each making their own choices, the turn player first. Each answer is bound at
     * its seat's place (`{next}.{role}.by.{seat}`, [`place()`](#une-place)).
     */
    public static function eachActs(Effect $node): bool
    {
        $actor = $node->fields['actor'] ?? null;

        return \is_array($actor) && ['player'] === ($actor['players'] ?? null)
            && 'each' === ($actor['quantifier'] ?? null);
    }

    /** The question asked of one seat — whose `their` it reads, and where an « each player » answer is bound. */
    public function forSeat(int $seat): self
    {
        return new self($this->effect, $this->line, $this->ability, $this->next, $this->node, $this->done, $seat);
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

    /**
     * <a id="une-place"></a>
     * `effects.0.target` for the role `target` of the instruction asked about — `effects.0.target.by.1` for the seat
     * asked when [each player acts](#chaque-joueur) (E8/2.23.1).
     */
    public function place(string $role): string
    {
        return self::placeOf($this->next, $role, $this->node, $this->seat);
    }

    /** The place of a role's answer — one per seat when [each player acts](#chaque-joueur). */
    public static function placeOf(string $next, string $role, Effect $node, ?int $seat): string
    {
        $place = $next . '.' . $role;

        return null !== $seat && self::eachActs($node) ? $place . '.by.' . $seat : $place;
    }

    /** @return array<string, mixed>|null the node of this role (`actor`, `target`, `object`), null when none */
    public function role(string $role): ?array
    {
        if (self::HOLDER === $role) {
            return 'play' === $this->node->verb ? $this->holds() : null;
        }
        if (self::AWAITED === $role) {
            return Awaited::awaited($this->node);
        }
        $node = self::MEASURED === $role ? self::measured($this->node) : ($this->node->fields[$role] ?? null);
        if (!\is_array($node)) {
            return null;
        }
        $fields = [];
        foreach ($node as $key => $value) {
            $fields[(string) $key] = $value;
        }
        if ('steal' === $this->node->verb && 'target' === $role && !isset($fields['allegiance'])) {
            $fields['allegiance'] = 'rival'; // E8/2.23.3, 11.5.1: « it also steals a Gig » — a rival one, by rule
        }

        return $fields;
    }

    /**
     * <a id="le-porteur"></a>
     * The holder a Gear played by an effect is equipped to: « a friendly Unit or face-up Legend » (4.10.1) — or, when
     * the next instruction says « Equip it only to another friendly Unit » (E8/2.23.5, Viktor Vektor), its `object`
     * ([`EquipHandler`](../../Effect/Handler/EquipHandler.php#equip)).
     *
     * @return array<string, mixed>
     */
    private function holds(): array
    {
        $next = Paths::node($this->ability, Paths::after($this->next));
        $object = null !== $next && EquipHandler::narrows($next) ? $next->fields['object'] : null;
        if (!\is_array($object)) {
            return self::HOLDS;
        }
        $fields = [];
        foreach ($object as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }

    /**
     * The piece an amount is measured on when the text chooses it ([`MEASURED`](#le-role-mesure)): a Gig of `a`, `null`
     * for any other amount.
     *
     * @return array<mixed>|null
     */
    public static function measured(Effect $node): ?array
    {
        $of = $node->fields['amount']['equalTo']['of'] ?? null;

        return \is_array($of) && ['gig'] === ($of['types'] ?? null) && 'a' === ($of['quantifier'] ?? null) ? $of : null;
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
