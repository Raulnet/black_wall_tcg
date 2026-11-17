<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.1.1 — « Les autres descriptions d'effets telles que "quand..." […] sont également considérées comme des effets
 * automatiques » : the windows the compiler writes `when` with the EVENT they wait for (`ConditionLeaf`: a subject, a
 * predicate, the verb of the event, its object and its cause — `document/ast/schema.md`). Two events are read, and only
 * them; any other `when` window is a gap (`gap()`), never opened:
 *
 * <a id="les-evenements"></a>
 * - **a Character is K.O.'d** (predicate `is`, verb `ko`, 10.2.1): « When one of your Characters with the <Wisdom>
 *   attribute and without [Blocker] is K.O.'d ». The subject is read on the K.O.'d Character AS IT WAS ON THE FIELD —
 *   the event is its K.O., so its characteristics are those it had when it happened: its side (`your` / `opponents` of
 *   the effect's seat, none for both), its filters (`CardFilters`, and a keyword carried now, `[Blocker]`, read by
 *   `Effect/CurrentKeywords`). The cause, when the artefact writes one (10.2.1.3): `battle` (a battle lost) or
 *   `card_effect` (an effect, of `your` / `opponents` seat when it is named); an author (`agent`) is a gap. Opened by
 *   `KnockOut`, at the K.O. A subject `this` (« When this Character is K.O.'d ») would resolve from the trash like an
 *   `[On K.O.]` and is a gap;
 * - **this card attacks** (predicate `attacks`, subject `this`): « When this Leader attacks your opponent's Leader »,
 *   the object — the target — read once it is chosen; opened with the [En attaquant] of the attacker (7.1.1.3,
 *   `Battle/BattleEffects::whenAttacking()`), whose place it shares (10.2.5.1).
 */
#[Draft]
final readonly class WindowEvents
{
    public const string WHEN = 'when';
    public const string KO = 'ko';
    public const string ATTACKS = 'attacks';

    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'verb', 'object', 'cause'];
    private const array SUBJECT = ['id', 'resolved', 'source', 'quantity', 'owner', 'categories', 'filters'];

    public function __construct(private CardFilters $filters, private CurrentKeywords $keywords)
    {
    }

    /** The event of the effect's `when` window, when it is the one of `$kind` (`ko`, `attacks`), or null. */
    public static function event(CompiledEffect $effect, string $kind): ?Node
    {
        if (CompiledEffect::TEXT !== $effect->section) {
            return null;
        }
        foreach ($effect->node->nodes('windows') as $window) {
            $event = $window->node('event');
            if (self::WHEN === $window->string('window') && null !== $event && $kind === self::kind($event)) {
                return $event;
            }
        }

        return null;
    }

    /** What keeps the `when` windows of `$effect` from being read justly, as the gap of a skip, or null. */
    public static function effectGap(CompiledEffect $effect): ?Gap
    {
        foreach ($effect->node->nodes('windows') as $window) {
            $gap = self::WHEN === $window->string('window') ? self::gap($window) : null;
            if (null !== $gap) {
                return Gap::engine($gap, $window->node('event')?->id() ?? $effect->id());
            }
        }

        return null;
    }

    /** What keeps this engine from opening a `when` window justly, or null — read the same by a game and the ledger. */
    public static function gap(Node $window): ?string
    {
        $event = $window->node('event');
        if (null === $event || [] !== array_diff($window->filled(), ['window', 'event', 'source'])) {
            return 'fenêtre `when` sans événement lu';
        }
        $extra = array_values(array_diff($event->filled(), self::EVENT));
        if ([] !== $extra) {
            return sprintf('champ `%s` d\'un événement de fenêtre', implode('`, `', $extra));
        }

        return match (self::kind($event)) {
            self::KO => self::knockedOutGap($event),
            self::ATTACKS => self::attacksGap($event),
            default => sprintf(
                'fenêtre `when` sur l\'événement `%s`',
                $event->string('verb') ?? $event->string('predicate') ?? '?',
            ),
        };
    }

    /**
     * 10.2.1 — whether `$card`, a Character of `$owner` K.O.'d (by a battle when `$byEffectOf` is null, else by an
     * effect of that seat), is the subject `$event` waits for, `$seat` being the seat of the waiting effect — read on
     * the state BEFORE the K.O., the Character still on the field.
     */
    public function knockedOut(
        GameState $state,
        int $seat,
        Node $event,
        int $owner,
        CardInstance $card,
        ?int $byEffectOf,
    ): bool {
        $subject = $event->node('subject');
        if (null === $subject || !self::side($subject->string('owner'), $seat, $owner)) {
            return false;
        }
        foreach ($subject->nodes('filters') as $filter) {
            if (!$this->holds($state, $owner, $card, $filter)) {
                return false;
            }
        }
        $cause = $event->node('cause');

        return null === $cause || self::caused($cause, $seat, $byEffectOf);
    }

    /**
     * 7.1.1.3 — whether the attack of the battle, its target chosen, is the one `$event` waits for, `$effectCard`
     * being the card whose effect waits (the subject `this`) and `$seat` its seat.
     */
    public static function attacks(GameState $state, int $seat, Node $event, string $effectCard): bool
    {
        $battle = $state->battle;
        $object = $event->node('object');
        $target = $battle?->target;
        if (null === $battle || null === $target || $battle->attacker !== $effectCard) {
            return false;
        }
        if (null === $object) {
            return true;
        }
        $zones = self::zones($object->strings('categories'));
        $side = $state->seat(1 - $seat);
        foreach ($zones as $zone) {
            if (in_array($target, $side->zone($zone)->ids(), true)) {
                return true;
            }
        }

        return false;
    }

    private static function kind(Node $event): ?string
    {
        return match (true) {
            'is' === $event->string('predicate') && self::KO === $event->string('verb') => self::KO,
            self::ATTACKS === $event->string('predicate') && null === $event->string('verb') => self::ATTACKS,
            default => null,
        };
    }

    private static function knockedOutGap(Node $event): ?string
    {
        $subject = $event->node('subject');
        if (null !== $event->node('object') || null === $subject) {
            return 'événement `ko` sans sujet, ou avec un objet';
        }
        if ([] !== array_diff($subject->filled(), self::SUBJECT) || ['character'] !== $subject->strings('categories')
            || !in_array($subject->string('owner'), [null, 'your', 'opponents'], true)) {
            return sprintf('sujet `%s` d\'un événement `ko`', $subject->string('owner') ?? 'sans propriétaire');
        }
        $quantity = $subject->node('quantity');
        if (null !== $quantity && ('exactly_n' !== $quantity->string('quantity') || 1 !== $quantity->int('value'))) {
            return 'quantité du sujet d\'un événement `ko`';
        }
        foreach ($subject->nodes('filters') as $filter) {
            $gap = null === self::keyword($filter) ? CardFilters::gap($filter) : null;
            if (null !== $gap) {
                return sprintf('%s sur un événement `ko`', $gap);
            }
        }
        $cause = $event->node('cause');
        if (null === $cause) {
            return null;
        }
        $battle = 'battle' === $cause->string('cause');
        $known = $battle ? null === $cause->string('owner') : 'card_effect' === $cause->string('cause')
            && in_array($cause->string('owner'), [null, 'your', 'opponents'], true);

        return $known && null === $cause->node('agent') ? null : 'cause d\'un événement `ko`';
    }

    private static function attacksGap(Node $event): ?string
    {
        $subject = $event->node('subject');
        if (null === $subject || 'this' !== $subject->string('owner') || [] !== $subject->nodes('filters')
            || [] === self::zones($subject->strings('categories')) || null !== $event->node('cause')) {
            return 'sujet d\'un événement `attacks`';
        }
        $object = $event->node('object');
        if (null === $object) {
            return null;
        }
        $plain = [] === array_diff($object->filled(), ['id', 'resolved', 'source', 'owner', 'categories']);

        return $plain && 'opponents' === $object->string('owner') && [] !== self::zones($object->strings('categories'))
            ? null
            : 'objet d\'un événement `attacks`';
    }

    /**
     * @param list<string> $categories
     *
     * @return list<ZoneKind>
     */
    private static function zones(array $categories): array
    {
        return match (implode(',', $categories)) {
            'leader' => [ZoneKind::Leader],
            'character' => [ZoneKind::Character],
            'leader_or_character', 'leader,character' => [ZoneKind::Leader, ZoneKind::Character],
            default => [],
        };
    }

    private static function side(?string $owner, int $seat, int $of): bool
    {
        return match ($owner) {
            'your' => $of === $seat,
            'opponents' => $of !== $seat,
            default => true,
        };
    }

    /** 10.2.1.3 — `battle`: a battle lost; `card_effect`: an effect, of the seat its owner names when it names one. */
    private static function caused(Node $cause, int $seat, ?int $byEffectOf): bool
    {
        if ('battle' === $cause->string('cause')) {
            return null === $byEffectOf;
        }

        return null !== $byEffectOf && self::side($cause->string('owner'), $seat, $byEffectOf);
    }

    /** A filter of the subject, judged on the K.O.'d Character on the field: a keyword carried, or `CardFilters`. */
    private function holds(GameState $state, int $owner, CardInstance $card, Node $filter): bool
    {
        $keyword = self::keyword($filter);
        if (null === $keyword) {
            return $this->filters->hold($state, $owner, $card, [$filter]);
        }

        return $this->keywords->has($state, $owner, $card, $keyword) !== (true === ($filter->data['negated'] ?? false));
    }

    /** A `has_keyword` filter on a keyword this engine reads on the field (`EffectKeyword`), or null. */
    private static function keyword(Node $filter): ?EffectKeyword
    {
        $plain = [] === array_diff($filter->filled(), ['id', 'resolved', 'source', 'filter', 'value', 'negated']);

        return $plain && 'has_keyword' === $filter->string('filter')
            ? EffectKeyword::tryFrom((string) $filter->node('value')?->string('keyword'))
            : null;
    }
}
