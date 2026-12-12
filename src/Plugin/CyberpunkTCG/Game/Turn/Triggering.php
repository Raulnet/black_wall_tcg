<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Seen;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="les-declencheurs"></a>
 * A trigger keyword met by a gesture of the turn — cyberpunk E8/2.13, 10.16.1, 10.17: on each card it reaches (the
 * piece, then the Gears equipped to it, whose bottom text is the piece's — 11.9.4), the lines the engine executes
 * become pending ([`Effect\Triggered`](../Effect/Triggered.php#devenir-en-attente)) and every other line on that
 * keyword stays [skipped and named](SkippedEffect.php#effet-saute) (ADR 0692), one skipped effect per card that leaves
 * one.
 *
 * | Keyword | Its genre | The gesture | Where it is read |
 * |---|---|---|---|
 * | `play` | `play` | [`PlayACard`](PlayACard.php#jouer-une-carte): a Unit, a Gear, a Legend played | the card where it entered |
 * | `call` | `call` | [`CallALegend`](CallALegend.php): Main Phase or React Step | the Legend flipped |
 * | `attack` | `attack` | [`AttackAnswers::declare()`](AttackAnswers.php#les-reponses) | the attacker spent, its Gears |
 * | `defeated` | `defeated` | [`Fight`](Fight.php#le-fight), each piece defeated | the trash (11.6.2), the field's Power |
 *
 * The keyword IS the genre's value. **Two keywords before one line trigger it each** (10.17.1): the line is pending
 * once per keyword met, by whichever gesture meets it. Without the engine of the effects (no CardAst), every such
 * line stays skipped, as at the palier B.
 */
final readonly class Triggering
{
    public function __construct(private CharacteristicsReader $cards, private ?EffectEngine $effects = null)
    {
    }

    /**
     * @param list<CardInstance> $reached    the cards reached, in order, as they were when the trigger was met
     * @param int|null           $controller the seat whose area held them, when they have just left it (`defeated`)
     * @param array<string, int> $powers     by identity, the Power a piece had there (11.23.3)
     */
    public function reach(
        GameState $state,
        SkippedGenre $genre,
        array $reached,
        ?int $controller = null,
        array $powers = [],
    ): Reached {
        $count = 0;
        $skipped = [];
        foreach ($reached as $card) {
            if (!$this->prints($card, $genre)) {
                continue;
            }
            $holder = SkippedGenre::Defeated === $genre ? $card->equippedTo : null; // E8/2.23.5, 11.6.3
            $power = $powers[$card->id] ?? null;
            $pended = $this->effects?->pend($state, $genre->value, $card->id, $controller, $power, $holder);
            $state = $pended->state ?? $state;
            $count += $pended->count ?? 0;
            if (null === $pended || $pended->left) {
                $skipped[] = new SkippedEffect($card->id, $card->card, $genre);
            }
        }

        return new Reached($state, $count, $skipped);
    }

    /**
     * <a id="les-evenements"></a>
     * An event happened (E8/2.18, 10.16, 10.17): **the single entry of the triggers written in words**, called where
     * the engine does the thing, whether a gesture of the turn or an effect does it — the attack declared (`attack`,
     * `spend`), a card played (`play`), a fight's winners and losers (`win_fight`, `lose_fight`), a defeat (`defeat`),
     * a Gig stolen (`steal`), a Unit or a Legend spent (`spend`), Gigs adjusted or swapped (`adjust`, `swap`). Each
     * line it meets ([who hears](../Effect/Event/Hearing.php#qui-entend)) becomes pending, or stays skipped and named,
     * its genre the moment's. `null` without the engine of the effects: the caller keeps the palier B's count.
     */
    public function heard(GameState $after, Occurrence $event, ?GameState $before = null): ?Reached
    {
        if (null === $this->effects) {
            return null;
        }
        [$state, $count, $left] = $this->effects->heard($after, $event, $before);
        $genre = match ($event->verb) {
            'steal' => SkippedGenre::Steal,
            'win_fight', 'lose_fight' => SkippedGenre::Fight,
            'defeat' => SkippedGenre::Defeated,
            'attack' => SkippedGenre::Attack,
            'play' => SkippedGenre::Play,
            'spend' => SkippedGenre::Spend,
            'use' => SkippedGenre::Use,
            default => SkippedGenre::Adjust,
        };

        return self::reached($state, $count, $left, $genre);
    }

    /**
     * A moment of `$seat`'s turn (E8/2.18): « At the start of your turn » (8.6.2.2, `start_of_your_turn`) or « At the
     * end of your turn » (8.16.1, `end_of_your_turn`), each line of its pieces in play waiting for it pending once.
     */
    public function moment(GameState $state, string $timing, int $seat): Reached
    {
        if (null === $this->effects) {
            return new Reached($state, 0, []);
        }
        [$state, $count, $left] = $this->effects->moment($state, $timing, $seat);
        $genre = 'end_of_your_turn' === $timing ? SkippedGenre::EndOfTurn : SkippedGenre::StartOfTurn;

        return self::reached($state, $count, $left, $genre);
    }

    /**
     * E8/2.23, 11.7.3: a card an effect plays is played by the gesture of the turn, [`PlayACard`](PlayACard.php#jouer-par-un-effet)
     * — never a second writing of it.
     */
    public function playing(): PlayACard
    {
        return new PlayACard(new Pay(new Payment($this->cards)), $this->cards, $this->effects);
    }

    /** The piece `$id` as it stands in `$state` ([`Seen`](../Effect/Event/Seen.php)), `null` in no area. */
    public function seen(GameState $state, string $id): ?Seen
    {
        return Seen::of($state, $this->cards, $id);
    }

    /**
     * 3.6: each of `$ids` that is a Unit or a Legend on the field or in the Legends area has just been spent — by an
     * attack declared, a cost paid, an effect — one `spend` event each (10.16.3).
     *
     * @param list<string> $ids
     */
    public function spent(GameState $state, array $ids): ?Reached
    {
        if (null === $this->effects) {
            return null;
        }
        $reached = new Reached($state, 0, []);
        foreach ($ids as $id) {
            $seen = Seen::of($reached->state, $this->cards, $id);
            $zone = null === $seen ? null : $reached->state->seat($seen->seat)->zoneOf($id);
            if (null === $seen || (ZoneKind::Field !== $zone && ZoneKind::Legends !== $zone)) {
                continue;
            }
            $event = new Occurrence('spend', $seen->seat, target: $seen);
            $reached = $reached->then($this->heard($reached->state, $event));
        }

        return $reached;
    }

    /**
     * 11.6, 11.6.2: `$id` has just been defeated, by `$seat` (the opposing Unit's, or the effect's controller): « an
     * ARASAKA Unit is defeated », « a friendly equipped Unit is defeated », read on what it was before (10.10.1).
     */
    public function defeated(GameState $before, GameState $after, string $id, int $seat): ?Reached
    {
        $seen = Seen::of($before, $this->cards, $id);

        return null === $seen ? null : $this->heard($after, new Occurrence('defeat', $seat, target: $seen), $before);
    }

    /** @param list<array{0: string, 1: string}> $left */
    private static function reached(GameState $state, int $count, array $left, SkippedGenre $genre): Reached
    {
        return new Reached($state, $count, array_map(
            static fn (array $one): SkippedEffect => new SkippedEffect($one[0], $one[1], $genre),
            $left,
        ));
    }

    private function prints(CardInstance $card, SkippedGenre $genre): bool
    {
        $printed = $this->cards->characteristics($card->card);

        return match ($genre) {
            SkippedGenre::Play => $printed->play,
            SkippedGenre::Call => $printed->call,
            SkippedGenre::Attack => $printed->prints(Trigger::Attack),
            SkippedGenre::Defeated => $printed->prints(Trigger::Defeated),
            default => throw new \LogicException(sprintf('`%s` is no trigger keyword (10.17).', $genre->value)),
        };
    }
}
