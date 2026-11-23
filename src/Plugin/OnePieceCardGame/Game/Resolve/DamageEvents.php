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
 * <a id="degats-infliges"></a>
 * 8.1.3.1.1, 7.1.4.1.1 — **« When this Character's attack deals damage to your opponent's Life »**, « When you deal
 * damage to your opponent's Life »: a `when` window whose event is the verb `deal_damage`, its `recipient` the opponent
 * (`opponent_player`), its subject THIS Leader or Character with the cause `battle` (« this card's attack »), or the
 * player (`self_player`, no cause: any attack of theirs). The card that waits is any card of that player's field.
 *
 * Opened by `Battle/DamageStep` when a battle the player's attack won deals damage to the opponent's Leader that takes
 * a Life card (7.1.4.1.1.2) — never a damage dealt to a Leader with no Life (7.1.4.1.1.1, the Life is not dealt
 * damage), never a Life card an effect moves (the FAQ, `qa_op03`: « No, you cannot »). ONCE per battle,
 * at its last damage: a [Double attaque] deals 2 damage and the effect activates once (the FAQ, `qa_op03`).
 *
 * <a id="apres-le-dommage"></a>
 * **Before the [Déclenchement]** (the FAQ, `qa_op03`): « First, your opponent checks their Life in accordance with
 * the damage dealt, and then this effect activates. After that, if the checked Life card has a [Trigger], your
 * opponent can choose to activate it. » The `trigger` request the damage posed waits on the battle
 * (`State/Battle#verifiee`) while the effects this window opened resolve, and is asked after them.
 */
#[Draft]
final readonly class DamageEvents
{
    public const string KIND = 'deal_damage';
    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'verb', 'cause', 'recipient'];

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** Whether `$event` is a damage dealt (its subject and recipient aside). */
    public static function is(Node $event): bool
    {
        return self::KIND === $event->string('verb') && null === $event->string('predicate');
    }

    /** What keeps this engine from opening it justly, or null. */
    public static function gap(Node $event): ?string
    {
        $subject = $event->node('subject');
        $recipient = $event->node('recipient');
        $plain = [] === array_diff($event->filled(), self::EVENT) && null !== $subject
            && ['opponent_player'] === $recipient?->strings('categories')
            && [] === array_diff($recipient->filled(), ['id', 'resolved', 'source', 'categories']);
        if (!$plain) {
            return 'dégât infligé à autre chose que la Vie adverse';
        }
        $cause = $event->node('cause');
        $battle = 'battle' === $cause?->string('cause') && [] === array_diff($cause->filled(), ['cause', 'source']);
        $card = 'this' === $subject->string('owner') && in_array($subject->strings('categories'), [['leader'],
            ['character']], true) && [] === array_diff($subject->filled(), ['id', 'resolved', 'source', 'owner',
                'categories']);
        $player = ['self_player'] === $subject->strings('categories') && null === $subject->string('owner')
            && [] === $subject->nodes('filters') && null === $cause;

        return ($card && $battle) || $player ? null : 'sujet ou cause d\'un dégât infligé à la Vie adverse';
    }

    /**
     * The `when` windows of `$seat`'s field the damage its attacker `$attacker` dealt opens — « this card's attack »
     * on that card only —, and every one this engine cannot read.
     *
     * @return list<QueuedEffect>
     */
    public function opened(GameState $state, int $seat, string $attacker): array
    {
        $opened = [];
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($state->seat($seat)->zone($zone)->cards as $card) {
                foreach ($this->texts->effects($card->cardNumber) as $effect) {
                    $event = WindowEvents::event($effect, self::KIND);
                    $mine = 'this' !== $event?->node('subject')?->string('owner') || $card->id === $attacker;
                    if (null !== $event && $mine) { // one this engine cannot read: opened, then skipped, named
                        $number = $card->cardNumber;
                        $opened[] = new QueuedEffect($seat, $card->id, $number, $effect->id(), WindowEvents::WHEN);
                    }
                }
            }
        }

        return $opened;
    }
}
