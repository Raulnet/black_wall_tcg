<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;

/**
 * 1.3.3, 10.1.4.1 — « Your opponent cannot activate [Blocker] during this battle »: a PROHIBITION an effect produces
 * when it resolves (predicate `cannot`, verb `activate`, the keyword `[Bloqueur]`). The artefact writes the verb
 * `activate` — the one an effect activating another effect writes too (`EffectActivation`) —, so the label « `activate`
 * hors de la dernière instruction » counted these first.
 *
 * <a id="les-formes"></a>
 * **The forms read** (`form()`), each lasting a duration the rulebook ends (`EffectDuration`), its « si » read as any:
 * - `player` — « Your opponent cannot activate [Blocker] » (the actor the opponent, the target the keyword): no card is
 *   designated; an effect in progress on the PLAYER (`ActiveEffect::$player`), their cards may not block while it
 *   lasts, a Character played afterwards included;
 * - `target` — « Your opponent cannot activate a [Blocker] Character that has 2000 or less power », « … up to 1
 *   [Blocker] Character … », « … the [Blocker] of any Character with a cost of 5 or less » (the target, or its `of`):
 *   the opponent's Characters its filters designate on the field, all of them or the ones its player chooses (8.4.4) —
 *   « [Blocker] » itself is what the prohibition is about, not a filter to judge;
 * - `actor` — « All of your opponent's Characters with 2000 power or less cannot activate [Blocker] », « up to 1 of your
 *   opponent's Characters … cannot activate [Blocker] »: the actor designates them.
 * The cards designated carry an effect in progress `cannot` named `block` (fixed when it resolves, ADR 0297), which
 * falls with its duration or when its card leaves the field (3.1.6). `Battle/DefenderChoices::blockers()` reads both.
 * Any other form — a condition on an attack still to come (« if that Leader attacks during this turn »), a `this`
 * actor — stays a gap named by `gap()`.
 */
#[Draft]
final class BlockProhibitions
{
    /** The name of the effect in progress: the activation of [Bloqueur] forbidden. */
    public const string BLOCK = 'block';
    public const string PLAYER = 'player';
    public const string TARGET = 'target';
    public const string ACTOR = 'actor';

    private const array READ = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'actor', 'verb',
        'predicate', 'duration', 'target'];
    private const array KEYWORD = ['id', 'resolved', 'source', 'keyword'];

    public static function handles(Node $instruction): bool
    {
        $target = $instruction->node('target');
        $of = 'blocker' === $target?->string('keyword') && null !== $target->node('of');

        return 'cannot' === $instruction->string('predicate') && EffectActivation::VERB === $instruction->string('verb')
            && (self::keyword($target) || $of || self::blocker($target));
    }

    /** [Les formes](#les-formes) — `player`, `target` or `actor`, or null for a form this class does not read. */
    public static function form(Node $instruction): ?string
    {
        $actor = $instruction->node('actor');
        $opponent = null !== $actor && ['opponent_player'] === $actor->strings('categories')
            && [] === array_diff($actor->filled(), ['id', 'resolved', 'source', 'categories']);
        $keyword = self::keyword($instruction->node('target'));

        return match (true) {
            $opponent && $keyword => self::PLAYER,
            $opponent => self::TARGET,
            $keyword && null !== $actor && 'opponents' === $actor->string('owner') => self::ACTOR,
            default => null,
        };
    }

    /** The node whose designation the resolution keeps — the target (or its `of`), the actor — or null (`player`). */
    public static function designating(Node $instruction): ?Node
    {
        return match (self::form($instruction)) {
            self::TARGET => self::selectorOf($instruction),
            self::ACTOR => $instruction->node('actor'),
            default => null,
        };
    }

    /**
     * The selector as `FieldTargets` reads it: the opponent's side (the prohibition is on their cards), all of them when
     * no number is printed (« each », none), the filter « [Blocker] » set aside.
     */
    public static function selector(Node $designating): Node
    {
        $data = $designating->data;
        $quantity = $designating->node('quantity')?->string('quantity');
        if (null === $quantity || 'each' === $quantity) {
            $data['quantity'] = ['quantity' => 'all', 'value' => null];
        }
        $data['owner'] = 'opponents';
        $data['filters'] = array_values(array_filter(
            $data['filters'] ?? [],
            static fn (mixed $filter): bool => !self::isBlocker(new Node(is_array($filter) ? $filter : [])),
        ));

        return new Node($data);
    }

    public static function gap(Node $instruction): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), self::READ));
        $form = self::form($instruction);
        if ([] !== $extra || null === $form) {
            return [] === $extra ? '`cannot activate [Blocker]` d\'une forme non lue'
                : sprintf('champ `%s` sur `cannot activate [Blocker]`', implode('`, `', $extra));
        }
        $designating = self::designating($instruction);
        $owner = $designating?->string('owner');
        if (null !== $designating && !in_array($owner, [null, 'indefinite', 'opponents'], true)) {
            return 'propriétaire d\'une cible de `cannot activate [Blocker]`';
        }
        $field = null === $designating ? null : FieldTargets::gap(self::selector($designating), self::BLOCK);
        $duration = $instruction->string('duration');
        if (null !== $field || null === $duration) {
            return $field ?? 'durée absente sur `cannot activate [Blocker]`';
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }

    /**
     * The prohibition produced — on the cards designated, or on the opponent of the effect's seat (`player`).
     *
     * @param list<string> $ids
     */
    public static function produced(GameState $state, QueuedEffect $effect, Node $instruction, array $ids): GameState
    {
        $player = self::PLAYER === self::form($instruction) ? 1 - $effect->seat : null;
        if (null === $player && [] === $ids) {
            return $state;
        }
        $modification = new Modification(
            ModifiedValue::Cannot,
            $effect->card,
            (string) $instruction->id(),
            keyword: self::BLOCK,
        );
        $duration = EffectDuration::from((string) $instruction->string('duration'));

        return StateEffects::replaced(
            $state,
            $state->effects->with(new ActiveEffect($effect->seat, $modification, $ids, $duration, $player)),
        );
    }

    /** Whether an effect in progress forbids `$cardId`, of `$seat`, to activate its [Bloqueur] (10.1.4.1). */
    public static function forbids(GameState $state, string $cardId, int $seat): bool
    {
        foreach ($state->effects->effects as $effect) {
            $modification = $effect->modification;
            $concerned = $effect->player === $seat || in_array($cardId, $effect->cards, true);
            if (ModifiedValue::Cannot === $modification->modifies && self::BLOCK === $modification->keyword
                && $concerned) {
                return true;
            }
        }

        return false;
    }

    /** The target the prohibition is about: the selector, or the `of` of a keyword node (« the [Blocker] of … »). */
    private static function selectorOf(Node $instruction): ?Node
    {
        $target = $instruction->node('target');

        return $target?->node('of') ?? (null === $target?->string('keyword') ? $target : null);
    }

    /** The target names the keyword alone (`{keyword: blocker}`), no card. */
    private static function keyword(?Node $target): bool
    {
        return null !== $target && 'blocker' === $target->string('keyword') && null === $target->node('of')
            && [] === array_diff($target->filled(), self::KEYWORD);
    }

    /** A selector of « [Blocker] » Characters: the filter names the keyword. */
    private static function blocker(?Node $selector): bool
    {
        foreach ($selector?->nodes('filters') ?? [] as $filter) {
            if (self::isBlocker($filter)) {
                return true;
            }
        }

        return false;
    }

    private static function isBlocker(Node $filter): bool
    {
        return 'has_keyword' === $filter->string('filter') && 'blocker' === $filter->node('value')?->string('keyword')
            && true !== ($filter->data['negated'] ?? false);
    }
}
