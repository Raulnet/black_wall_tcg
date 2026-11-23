<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="attaque-ou-est-attaque"></a>
 * 8.1.3.1.1, 7.1.1.3 — **« When your Leader with a type including "…" attacks or is attacked »**: a `when` window
 * whose event is the attack of the effect player's LEADER (predicate `attacks`, no verb) or an attack aimed at it
 * (predicate `is`, verb `attack`), or both linked by `or` (`WindowEvents#deux-evenements`) — the subject `your`
 * `leader`, its filters judged on that Leader on the field (`CardFilters`), no object, no cause. The card that waits
 * is any card of that player's field. « When THIS Leader attacks or is attacked » (subject `this` `leader`) is the
 * same event, printed on the Leader itself, when both are linked by `or` (`$linked`): alone, « When this Leader
 * attacks » is `WindowEvents`' own event of this card attacking.
 *
 * Opened by `Battle/BattleEffects::whenAttacking()`, once the target is chosen: on the ATTACKING side with its
 * [En attaquant] when the attacker is that Leader (« attacks »); on the ATTACKED side with its [Attaque adverse] when
 * the target is that Leader (« is attacked ») — the FAQ (`qa_op17`): « This "when attacked" effect activates at the
 * same timing as your [On Your Opponent's Attack] effects, before activating your [Blocker] or Counter ». In one
 * battle a Leader attacks or is attacked, never both: the window opens once. One this engine cannot read justly is
 * opened at every attack and skipped, named.
 */
#[Draft]
final readonly class LeaderAttackEvents
{
    public const string KIND = 'leader_attack';
    private const string ATTACKS = 'attacks';

    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'verb'];
    private const array SUBJECT = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];

    public function __construct(private CompiledTexts $texts, private CardFilters $filters)
    {
    }

    /** Whether `$event` is « your Leader attacks » or « your Leader is attacked » (its filters aside). */
    public static function is(Node $event, bool $linked = false): bool
    {
        $subject = $event->node('subject');
        $attacks = self::ATTACKS === $event->string('predicate') && null === $event->string('verb');
        $attacked = 'is' === $event->string('predicate') && 'attack' === $event->string('verb');

        $owners = $linked ? ['your', 'this'] : ['your'];

        return ($attacks || $attacked) && in_array($subject?->string('owner'), $owners, true)
            && ['leader'] === $subject?->strings('categories');
    }

    /** What keeps this engine from opening it justly, or null. */
    public static function gap(Node $event): ?string
    {
        $subject = $event->node('subject');
        $plain = [] === array_diff($event->filled(), self::EVENT)
            && [] === array_diff($subject?->filled() ?? [], self::SUBJECT);
        if (!$plain || null === $subject) {
            return 'sujet ou objet d\'un événement d\'attaque du Leader';
        }
        foreach ($subject->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter);
            if (null !== $gap) {
                return sprintf('%s sur un événement d\'attaque du Leader', $gap);
            }
        }

        return null;
    }

    /**
     * The `when` windows of `$seat`'s field (Leader, Characters, Stage) this attack opens — the attack of that seat's
     * Leader on the attacking side, an attack aimed at it on the other — and every one this engine cannot read.
     *
     * @return list<QueuedEffect>
     */
    public function opened(GameState $state, int $seat): array
    {
        $side = $state->seat($seat);
        $opened = [];
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                foreach ($this->texts->effects($card->cardNumber) as $effect) {
                    $event = WindowEvents::event($effect, self::KIND);
                    if (null === $event) {
                        continue;
                    }
                    if (null !== WindowEvents::effectGap($effect) || $this->waits($state, $seat, $event)) {
                        $number = $card->cardNumber;
                        $opened[] = new QueuedEffect($seat, $card->id, $number, $effect->id(), WindowEvents::WHEN);
                    }
                }
            }
        }

        return $opened;
    }

    /** Whether this attack is the one `$event` (or one of its operands) waits for, read from `$seat`'s side. */
    private function waits(GameState $state, int $seat, Node $event): bool
    {
        $battle = $state->battle;
        $leader = $state->seat($seat)->zone(ZoneKind::Leader)->cards[0] ?? null;
        if (null === $battle || null === $battle->target || null === $leader) {
            return false;
        }
        $attacking = $seat === $state->activeSeat;
        $concerned = $attacking ? $battle->attacker === $leader->id : $battle->target === $leader->id;
        foreach (WindowEvents::operands($event) as $operand) {
            $filters = $operand->node('subject')?->nodes('filters') ?? [];
            if ($concerned && $attacking === (self::ATTACKS === $operand->string('predicate'))
                && $this->filters->hold($state, $seat, $leader, $filters)) {
                return true;
            }
        }

        return false;
    }
}
