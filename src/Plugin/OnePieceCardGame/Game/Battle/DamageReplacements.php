<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectAnswerApplier;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.4, 4.6, 4.6.2.2 — the replacement of a DAMAGE: « If you would take damage, you may trash this Character
 * instead. » (`replaces` with `replacedPredicate: takes_damage`, schema 1.7).
 *
 * <a id="ce-qui-se-lit"></a>
 * **What is read**: the event — the predicate `would`, `takes_damage`, its subject `self_player` alone: the player of
 * the card that prints it, so only the damage dealt to THAT player's Leader is concerned —; no condition, no cost; the
 * conditions of the effect by the one reading (`Cost/Restrictions`, 8.3.2 — an invalidated card's replacement does not
 * apply); ONE instruction, « trash this Character » (`trash`, `this`, `character`, nothing else). Anything else is
 * unreadable: never applied, never ignored — written skipped when a damage it may concern is dealt.
 *
 * **When**: in the Damage step, once the damage is determined and before the top Life card moves (7.1.4.1.1.2): the
 * player who would take it is asked (`choice`, 8.1.3.4.1), one « apply » per card that can, « do not apply » when each
 * says « you may ». Applied, the Character goes to its owner's trash — a trash, not a K.O. (10.2.1.3: no [On K.O.]) —,
 * its DON!! back rested (6.5.5.4), and the damage is not dealt: no Life card taken, no [Trigger], and no defeat even
 * with no Life (9.2.1.1 reads a damage TAKEN). Declined, it is written not activated and the damage is dealt.
 *
 * **A damage of 2** ([Double attaque], 10.1.2.1, 4.6.2.2, 7.1.4.1.1.3) is a rule question this engine does not answer:
 * the replacement could replace the damage of 2 as a whole, or the first of its two repetitions only. It is written
 * skipped with that question, and the damage is dealt.
 */
#[Draft]
final readonly class DamageReplacements
{
    public const string WINDOW = 'replacement';
    public const string PREDICATE = 'takes_damage';
    /** The verb that deals a damage by an effect: no effect this engine executes deals one. */
    public const string DEAL = 'deal_damage';
    public const string QUESTION = 'question de règle : le remplacement d\'un dégât de 2 ([Double attaque]) '
        . 'remplace-t-il les deux dégâts ou le premier ? (4.6.2.2, 10.1.2.1, 8.1.3.4.4)';

    private const array EVENT = ['id', 'resolved', 'source', 'predicate', 'replacedPredicate', 'target'];
    private const array ACTION = ['id', 'resolved', 'source', 'optional', 'verb', 'target'];
    private const array TARGET = ['id', 'resolved', 'source', 'owner', 'categories'];

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** Whether the effect replaces a damage (whatever the rest of its form). */
    public static function handles(CompiledEffect $effect): bool
    {
        return CompiledEffect::TEXT === $effect->section && 'replacement' === $effect->node->string('category')
            && self::PREDICATE === $effect->node->node('replaces')?->string('replacedPredicate');
    }

    /** The gap of a damage replacement, null when it is read in full (see the class docblock). */
    public static function read(CompiledEffect $effect): ?Gap
    {
        $node = $effect->node;
        $where = sprintf('%s %s', $effect->number, $effect->id());
        $unread = $node->firstUnread();
        if (null !== $unread) {
            return Gap::ast('remplacement d\'un dégât non lu', $unread);
        }
        $event = $node->node('replaces');
        $instructions = $effect->instructions();
        $read = null !== $event && 'would' === $event->string('predicate') && null === $event->string('verb')
            && [] === array_diff($event->filled(), self::EVENT) && self::player($event->node('target'))
            && null === $node->node('condition') && null === $node->node('cost')
            && self::restrictionsRead($node) && 1 === count($instructions) && self::trashThis($instructions[0]);

        return $read ? null : Gap::engine('remplacement d\'un dégât dont la forme n\'est pas lue', $where);
    }

    /**
     * 8.1.3.4.5 — the replacements seat `$seat` can apply to the damage its Leader would take: [queued, effect], its
     * card still in its Character zone and its conditions holding.
     *
     * @return list<array{QueuedEffect, CompiledEffect}>
     */
    public function choices(GameState $state, int $seat): array
    {
        $choices = [];
        foreach ($this->held($state) as [$queued, $effect]) {
            if ($queued->seat === $seat && null === self::read($effect)
                && in_array($queued->card, $state->seat($seat)->zone(ZoneKind::Character)->ids(), true)
                && null === Restrictions::failed($state, $seat, $queued->card, $effect->node)) {
                $choices[] = [$queued, $effect];
            }
        }

        return $choices;
    }

    /**
     * The Damage step, before a damage is dealt to seat `$seat`: null when nothing replaces it; otherwise the state
     * that asks (`choice`), or that writes skipped what this engine does not apply — the damage settled either way.
     */
    public function ask(GameState $state, Battle $battle, int $seat): ?GameState
    {
        $skipped = [];
        foreach ($this->held($state) as [$queued, $effect]) {
            $gap = self::read($effect);
            if (null !== $gap) {
                $skipped[] = [$queued, $gap];
            }
        }
        $choices = $this->choices($state, $seat);
        if ((int) $battle->damages > 1) {
            foreach ($choices as [$queued]) {
                $skipped[] = [$queued, Gap::engine(self::QUESTION, sprintf('%s %s', $queued->number, $queued->effect))];
            }
            $choices = [];
        }
        if ([] === $skipped && [] === $choices) {
            return null;
        }
        $resolution = $state->resolution;
        foreach ($skipped as [$queued, $gap]) {
            $resolution = $resolution->noting(EffectOutcome::skipped($queued, $gap->cause, $gap->missing, $gap->node));
        }
        $state = StateResolution::replaced($state, $resolution);
        if ([] === $choices) {
            return $state->withBattle($battle->withReplacement(Battle::SETTLED));
        }
        // a battle's request is about `GameState::$battle`, without copying it: `about` stays empty
        return $state->withBattle($battle->withReplacement(Battle::ASKED))
            ->withPending(new PendingRequest($seat, RequestKind::Choice, []));
    }

    /**
     * 8.1.3.4, 8.1.3.4.1 — the answer of the player asked (`respond_to_effect`): « do not apply » (`decline`, nothing
     * designated), or « apply » naming the replacement's effect (`t0`) and its card.
     */
    public function answered(GameState $state, Fact $fact): GameState
    {
        if (EffectAnswerApplier::DECLINE === $fact->option && [] === $fact->cards) {
            return $this->declined($state, $fact->seat);
        }
        foreach ($this->choices($state, $fact->seat) as [$queued]) {
            if ($fact->option === $queued->effect && $fact->cards === [$queued->card]) {
                return $this->applied($state, $queued);
            }
        }

        throw new \DomainException(sprintf(
            'Seat %d cannot replace the damage that way (8.1.3.4, 8.1.3.4.5).',
            $fact->seat,
        ));
    }

    /** 8.1.3.4.1 — declined: each replacement asked is written not activated, and the damage is dealt. */
    private function declined(GameState $state, int $seat): GameState
    {
        $resolution = $state->resolution;
        foreach ($this->choices($state, $seat) as [$queued]) {
            $resolution = $resolution->noting(EffectOutcome::notActivated($queued, '8.1.3.4.1'));
        }

        return self::settled(StateResolution::replaced($state, $resolution), null);
    }

    /** 8.1.3.4, 8.1.3.4.3 — applied: this Character to the trash, and the damage is not dealt. */
    private function applied(GameState $state, QueuedEffect $queued): GameState
    {
        $noted = StateResolution::replaced($state, $state->resolution->noting(EffectOutcome::executed($queued)));
        $trashed = MoveCard::inGame($noted, $queued->seat, $queued->card, ZoneKind::Character, ZoneKind::Trash);

        return self::settled($trashed, 0);
    }

    /** Whether the effect says « you may » (8.1.3.4.1): declining it is offered. */
    public static function optional(CompiledEffect $effect): bool
    {
        return true === ($effect->instructions()[0]->data['optional'] ?? false);
    }

    private static function settled(GameState $state, ?int $damages): GameState
    {
        $battle = $state->battle ?? throw new \LogicException('A damage is replaced during a battle (7.1.4).');
        $battle = null === $damages ? $battle : $battle->withDamages($damages);

        return $state->withPending(null)->withBattle($battle->withReplacement(Battle::SETTLED));
    }

    /** @return list<array{QueuedEffect, CompiledEffect}> every damage replacement of a card on the field */
    private function held(GameState $state): array
    {
        $found = [];
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $holder) {
                    foreach ($this->texts->effects($holder->cardNumber) as $effect) {
                        if (self::handles($effect)) {
                            $number = $holder->cardNumber;
                            $queued = new QueuedEffect($side->seat, $holder->id, $number, $effect->id(), self::WINDOW);
                            $found[] = [$queued, $effect];
                        }
                    }
                }
            }
        }

        return $found;
    }

    private static function player(?Node $target): bool
    {
        return null !== $target && ['self_player'] === $target->strings('categories')
            && [] === array_diff($target->filled(), ['id', 'resolved', 'source', 'categories']);
    }

    private static function trashThis(Node $instruction): bool
    {
        $target = $instruction->node('target');

        return 'trash' === $instruction->string('verb') && null !== $target
            && [] === array_diff($instruction->filled(), self::ACTION)
            && 'this' === $target->string('owner') && ['character'] === $target->strings('categories')
            && [] === array_diff($target->filled(), self::TARGET);
    }

    private static function restrictionsRead(Node $node): bool
    {
        foreach ($node->nodes('restrictions') as $restriction) {
            if (!in_array($restriction->string('keyword'), Restrictions::KEYWORDS, true)) {
                return false;
            }
        }

        return true;
    }
}
