<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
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
 *   `KnockOut`, at the K.O. A subject `this` (« When this Character is K.O.'d », no filter) is read by `KnockOut` on
 *   the card's own K.O., and resolves from the trash like an `[On K.O.]` (`KnockOut#quand-cette-carte`);
 * - **this card attacks** (predicate `attacks`, subject `this`): « When this Leader attacks your opponent's Leader »,
 *   the object — the target — read once it is chosen; opened with the [En attaquant] of the attacker (7.1.1.3,
 *   `Battle/BattleEffects::whenAttacking()`), whose place it shares (10.2.5.1);
 * - **your opponent attacks** (predicate `attacks`, subject the player `opponent_player`, no object, no cause): « This
 *   effect can be activated when your opponent attacks » — the « quand vous vous faites attaquer » of 7.1.1.3, the
 *   moment of [Attaque adverse] (10.2.16.1: an attack declared by the opponent, once the attacker's effects are
 *   activated); opened on the attacked seat's field with its `on_opponents_attack` windows, by
 *   `Battle/BattleEffects::whenAttacking()`, any attack of the opponent's — the attacker and the target are not read;
 * - **a DON!! returned to the DON!! deck** (predicate `is`, verb `return`, `to` the DON!! deck): « When a DON!! card on
 *   your field is returned to your DON!! deck », `DonReturnedEvents`' — opened by a cost `DON!! −X` and by an effect
 *   that returns DON!!;
 * - **this Character becomes rested** (predicate `becomes`, object the state `rested`), `RestedEvents`' — opened at the
 *   declaration of an attack, at a [Bloqueur], by a cost and by an instruction that rest it;
 * - **you activate an Event** (verb `activate`, the object « an Event »), `EventActivations`' — opened after the
 *   Event's own effect, in the Main phase and as a [Contre]; and **your opponent activates [Blocker]**, with the
 *   [En bloquant];
 * - **a card leaving a zone** (`ZoneEventForms`: a Character removed from the field, a card trashed from the hand by an
 *   effect, a card removed from the Life — the `from` of the event), opened by `ZoneEvents` wherever it leaves;
 * - **your opponent plays a Character** (verb `play`, 3.7.3): « when your opponent plays a Character with a base cost
 *   of 8 or more », opened by `Play/Placement` — the one place a card is placed — and read by `Play/PlayedEvents`,
 *   the cause of the play included (« using a Character's effect », `Cause.of`).
 *
 * - **this card's attack, or you, deal damage to your opponent's Life** (`DamageEvents#degats-infliges`), opened by
 *   `Battle/DamageStep` at the damage, before the [Déclenchement] of the Life card taken;
 * - **your Leader attacks, or is attacked** (`LeaderAttackEvents`): « When your Leader with a type including "…"
 *   attacks or is attacked », opened by `Battle/BattleEffects::whenAttacking()` on either side.
 *
 * <a id="deux-evenements"></a>
 * **Two events linked by `or`** (`operator`, `operands`, schema 1.7): « … when your opponent plays X, or when your
 * opponent plays Y » is ONE window that either event opens (`operands()`); both of the `play` kind are read, or both
 * of the `LeaderAttackEvents` kind, any other mix is a gap. Both holding for one card placed is one event, one
 * activation (8.1.3.1).
 *
 * <a id="peut-etre-active"></a>
 * **« This effect can be activated when … »** (« Peut être activé quand … », a window declared in a sentence of its
 * own, `document/ast/assembler.md#fenetre-declaree`): the compiler writes the effect automatic (8.1.3.1.1) and marks nothing
 * optional; the text says « can », and 8.1.2 lets its player choose not to activate it (ADR 0257). Such an effect is an
 * optional ACTION, asked by the `choice` of an optional action (ADR 0251, `Cost/CostStage::awaiting()`): `declared()`
 * says which, read on the mark the compiler writes on the window (`Window.declared`, schema 1.8, ADR 0227) — never on
 * the words of its `source`.
 */
#[Draft]
final readonly class WindowEvents
{
    public const string WHEN = 'when';
    public const string KO = 'ko';
    public const string ATTACKS = 'attacks';
    public const string BECOMES_RESTED = 'becomes_rested';

    /** The mark of a window declared by « This effect can be activated when … » (schema 1.8, 8.1.3.1.1). */
    private const string DECLARED = 'declared';

    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'verb', 'object', 'cause'];
    private const array SUBJECT = ['id', 'resolved', 'source', 'quantity', 'owner', 'categories', 'filters'];

    public function __construct(private CardFilters $filters, private CurrentKeywords $keywords)
    {
    }

    /** The event of the effect's `when` window, when it is the one of `$kind` (`ko`, `attacks`, `play`), or null. */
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

    /**
     * ADR 0257, 8.1.2 — whether the effect opens on a `when` window declared by « This effect can be activated
     * when … »: its player chooses to activate it or not, each time its event happens (`Cost/CostStage::awaiting()`).
     */
    public static function declared(Node $effect): bool
    {
        foreach ($effect->nodes('windows') as $window) {
            if (self::WHEN === $window->string('window') && true === ($window->data[self::DECLARED] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /** What keeps this engine from opening a `when` window justly, or null — read the same by a game and the ledger. */
    public static function gap(Node $window): ?string
    {
        $event = $window->node('event');
        if (null === $event || [] !== array_diff($window->filled(), ['window', 'event', 'declared', 'source'])) {
            return 'fenêtre `when` sans événement lu';
        }
        if (null !== $event->string('operator')) {
            return self::linkedGap($event);
        }
        if (LeaderAttackEvents::is($event)) {
            return LeaderAttackEvents::gap($event);
        }
        if (DonReturnedEvents::is($event)) {
            return DonReturnedEvents::gap($event);
        }
        if (RestedEvents::is($event)) {
            return RestedEvents::gap($event);
        }
        if (EventActivations::is($event)) {
            return EventActivations::gap($event);
        }
        if (DamageEvents::is($event)) {
            return DamageEvents::gap($event);
        }
        if (EventActivations::blocker($event)) {
            return EventActivations::blockerGap($event);
        }
        if (null !== ZoneEventForms::kind($event)) {
            return ZoneEventForms::gap($event);
        }
        if (PlayedEvents::PLAY === self::kind($event)) {
            return PlayedEvents::gap($event); // PlayedEvents#depuis: its `from` read there
        }
        $extra = array_values(array_diff($event->filled(), self::EVENT));
        if ([] !== $extra) {
            return sprintf('champ `%s` d\'un événement de fenêtre', implode('`, `', $extra));
        }

        return match (self::kind($event)) {
            self::KO => self::knockedOutGap($event),
            self::ATTACKS => self::attacksGap($event),
            PlayedEvents::PLAY => PlayedEvents::gap($event),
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

    /** Whether the subject of an `attacks` event is the opponent of the effect's seat (« your opponent attacks »). */
    public static function byOpponent(Node $event): bool
    {
        return ['opponent_player'] === $event->node('subject')?->strings('categories');
    }

    /**
     * 7.1.1.3 — whether the attack of the battle, its target chosen, is the one `$event` waits for, `$effectCard`
     * being the card whose effect waits (the subject `this`) and `$seat` its seat — or, the subject being the
     * opponent, whether the attacker is the opponent's.
     */
    public static function attacks(GameState $state, int $seat, Node $event, string $effectCard): bool
    {
        $battle = $state->battle;
        $object = $event->node('object');
        $target = $battle?->target;
        if (null === $battle || null === $target) {
            return false;
        }
        if (self::byOpponent($event)) {
            return null !== $state->activeSeat && $state->activeSeat !== $seat;
        }
        if ($battle->attacker !== $effectCard) {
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

    /**
     * The events a window waits for: the operands of an `or` (one of them opens it), or the event itself.
     *
     * @return list<Node>
     */
    public static function operands(Node $event): array
    {
        return 'or' === $event->string('operator') ? $event->nodes('operands') : [$event];
    }

    private static function kind(Node $event): ?string
    {
        if ('or' === $event->string('operator')) {
            $kinds = array_values(array_unique(array_map(
                static fn (Node $operand): ?string => LeaderAttackEvents::is($operand, true)
                    ? LeaderAttackEvents::KIND : self::kind($operand),
                $event->nodes('operands'),
            )));

            return match ($kinds) {
                [PlayedEvents::PLAY] => PlayedEvents::PLAY,
                [LeaderAttackEvents::KIND] => LeaderAttackEvents::KIND,
                default => null,
            };
        }

        return match (true) {
            LeaderAttackEvents::is($event) => LeaderAttackEvents::KIND,
            DonReturnedEvents::is($event) => DonReturnedEvents::KIND,
            RestedEvents::is($event) => self::BECOMES_RESTED,
            EventActivations::is($event) => EventActivations::KIND,
            DamageEvents::is($event) => DamageEvents::KIND,
            EventActivations::blocker($event) => EventActivations::BLOCKER,
            null !== ZoneEventForms::kind($event) => ZoneEventForms::kind($event),
            'is' === $event->string('predicate') && self::KO === $event->string('verb') => self::KO,
            self::ATTACKS === $event->string('predicate') && null === $event->string('verb') => self::ATTACKS,
            in_array($event->string('predicate'), [null, 'is'], true) && PlayedEvents::PLAY === $event->string('verb')
                => PlayedEvents::PLAY,
            default => null,
        };
    }

    /** [Deux événements](#deux-evenements) — `or` and nothing else, each operand a `play` event read on its own. */
    private static function linkedGap(Node $event): ?string
    {
        $operands = $event->nodes('operands');
        $plain = [] === array_diff($event->filled(), ['id', 'resolved', 'source', 'operator', 'operands']);
        if (!$plain || 'or' !== $event->string('operator') || count($operands) < 2) {
            return sprintf('opérateur `%s` d\'un événement de fenêtre', (string) $event->string('operator'));
        }
        $kind = self::kind($event); // LeaderAttackEvents#attaque-ou-est-attaque: the same Leader, both ways
        if (null === $kind) {
            return self::mixedGap($operands);
        }
        foreach ($operands as $operand) {
            $extra = array_values(array_diff($operand->filled(), self::EVENT));
            if ([] !== $extra) {
                return 'événements liés par `or` d\'une autre forme que deux `play`';
            }
            $gap = LeaderAttackEvents::KIND === $kind ? LeaderAttackEvents::gap($operand) : PlayedEvents::gap($operand);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * [Deux événements](#deux-evenements) of two different kinds: the gap of the first operand this engine does not
     * read on its own, else the two kinds named — one change of zone may satisfy both, one activation (8.1.3.1).
     *
     * @param list<Node> $operands
     */
    private static function mixedGap(array $operands): string
    {
        $kinds = [];
        foreach ($operands as $operand) {
            $gap = self::gap(new Node(['window' => self::WHEN, 'event' => $operand->data]));
            if (null !== $gap) {
                return sprintf('événements liés par `or`, un opérande : %s', $gap);
            }
            $kinds[] = self::kind($operand) ?? '?';
        }

        return sprintf('événements liés par `or` de deux genres (`%s`)', implode('`, `', $kinds));
    }

    private static function knockedOutGap(Node $event): ?string
    {
        $subject = $event->node('subject');
        if (null !== $event->node('object') || null === $subject) {
            return 'événement `ko` sans sujet, ou avec un objet';
        }
        if ([] !== array_diff($subject->filled(), self::SUBJECT) || ['character'] !== $subject->strings('categories')
            || !in_array($subject->string('owner'), [null, 'your', 'opponents', 'this'], true)
            || ('this' === $subject->string('owner') && [] !== $subject->nodes('filters'))) {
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
        if (null !== $subject && self::byOpponent($event)) {
            $plain = null === $subject->string('owner') && [] === $subject->nodes('filters')
                && [] === array_diff($subject->filled(), ['id', 'resolved', 'source', 'categories']);

            return $plain && null === $event->node('object') && null === $event->node('cause')
                ? null
                : 'sujet ou objet d\'un événement `attacks` de l\'adversaire';
        }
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
