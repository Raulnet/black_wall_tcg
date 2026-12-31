<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Trial;

use App\Plugin\CyberpunkTCG\Playbook\AskedHand;
use App\Plugin\CyberpunkTCG\Playbook\DeckHands;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;
use App\Plugin\CyberpunkTCG\Playbook\PositionHands;

/**
 * The answer to a mulligan confronted with the games, hand by hand (cyberpunk E18/3.3,
 * `document/playbook/README.md#confronter`): what {@see Mulligan} says of every exact hand that was kept, beside the
 * gap between keeping and changing it. It corrects no weight.
 *
 * **The weights come from the very hands they are confronted with**, so every hand is answered twice: as the book does,
 * then with the weights computed again without its own games. The hands a mulligan brought never entered a weight: they
 * are the only ones the book had not seen ({@see values()}).
 *
 * @phpstan-import-type Dealt from DealtHands
 * @phpstan-import-type Computed from HandTrial
 */
final class MulliganTrials
{
    /** Which answer of a hand is read, or which hands. */
    public const string GIVEN = 'given';
    public const string WITHOUT = 'without';
    public const string RECEIVED = 'received';

    private readonly Mulligan $mulligan;

    /** @var array<string, list<HandTrial>> by place: a table reads the same hands several times */
    private array $trials = [];

    /**
     * @param array<string, mixed> $playbook one that has `plans` and `hands`
     *
     * @throws \InvalidArgumentException it has not
     */
    public function __construct(private readonly array $playbook, private readonly DealtHands $dealt)
    {
        $this->mulligan = new Mulligan($playbook);
    }

    /**
     * @param string|null $signature `null` for all the opponents
     *
     * @return list<HandTrial> one by hand that was kept, in byte order
     */
    public function at(?string $signature, string $position): array
    {
        return $this->trials[$signature.' '.$position] ??= $this->tried($signature, $position);
    }

    /**
     * What each hand is said to be worth, and what it was: its win rate less the one of ALL the changed hands of the
     * position, which is what a redraw won there.
     *
     * @param string|null     $signature `null` for all the opponents
     * @param list<HandTrial> $trials    {@see at()} of the same place
     * @param string          $of        {@see GIVEN}, {@see WITHOUT} or {@see RECEIVED}
     *
     * @return list<HandValue> without the hands that have no value on either side
     */
    public function values(?string $signature, string $position, array $trials, string $of): array
    {
        $dealt = $this->dealt->at($signature, $position);
        $redrawn = DealtHands::sum($dealt, 'mulliganed');
        $hands = [];
        if (self::RECEIVED === $of) {
            $plans = $this->pieces($signature, $position);
            foreach ($dealt as $row) {
                // One that was also kept made the weights.
                if (0 !== $row['received']['games'] && 0 === $row['kept']['games']) {
                    $computed = $this->computed($this->mulligan, $signature, $position, $row['hand']);
                    $hands[] = [$row['hand'], self::held($row['hand'], $plans), $row['received'], $computed];
                }
            }
        } else {
            foreach ($trials as $trial) {
                $computed = self::GIVEN === $of ? $trial->given : $trial->without;
                $hands[] = [$trial->hand, $trial->pieces, $trial->kept, $computed];
            }
        }
        $values = [];
        foreach ($hands as [$hand, $pieces, $played, $computed]) {
            $predicted = HandTrial::predicted($computed);
            $measured = HandTrial::points($played, $redrawn);
            if (null !== $predicted && null !== $measured) {
                $repeats = HandTrial::holdsTwice($hand);
                $values[] = new HandValue($pieces, $repeats, $played['games'], $predicted, $measured);
            }
        }

        return $values;
    }

    /** @return list<HandTrial> */
    private function tried(?string $signature, string $position): array
    {
        $plans = $this->pieces($signature, $position);
        $trials = [];
        foreach ($this->dealt->at($signature, $position) as $row) {
            if (0 !== $row['kept']['games']) {
                $trials[] = new HandTrial(
                    $row['hand'],
                    self::held($row['hand'], $plans),
                    $row['kept'],
                    $row['mulliganed'],
                    $this->computed($this->mulligan, $signature, $position, $row['hand']),
                    $this->computed($this->without($signature, $position, $row), $signature, $position, $row['hand']),
                );
            }
        }

        return $trials;
    }

    /**
     * The most pieces of ONE same plan a hand holds: two pieces of two plans are not two pieces held together.
     *
     * @param list<string>       $hand
     * @param list<list<string>> $plans {@see pieces()}
     */
    private static function held(array $hand, array $plans): int
    {
        $cards = array_unique($hand);

        return max([0, ...array_map(
            static fn (array $pieces): int => \count(array_intersect($cards, $pieces)),
            $plans,
        )]);
    }

    /**
     * @return list<list<string>> the pieces of each plan of this place, or of all the opponents when none is written: a
     *                            Legend is in no hand, so in no count
     */
    private function pieces(?string $signature, string $position): array
    {
        $plans = DeckHands::plans($this->playbook, $signature, $position)
            ?: DeckHands::plans($this->playbook, null, $position);

        return array_map(
            static fn (array $plan): array => array_values(array_unique(
                array_merge(...array_column($plan['steps'], 'pool')),
            )),
            $plans,
        );
    }

    /**
     * @param list<string> $hand
     *
     * @return Computed
     */
    private function computed(Mulligan $mulligan, ?string $signature, string $position, array $hand): array
    {
        $legends = $this->playbook['deck']['legends'];
        $answer = $mulligan->answer(new AskedHand($signature, $position, $hand, $legends, $legends));

        return ['decision' => $answer['decision'], 'value' => $answer['value'], 'redraw' => $answer['redraw']];
    }

    /**
     * The same function on the weights this hand did not make: its kept games leave those of its cards and the total.
     *
     * @param Dealt $row
     */
    private function without(?string $signature, string $position, array $row): Mulligan
    {
        $playbook = $this->playbook;
        if (null === $signature) {
            $answer = &$playbook['hands']['generalist'][$position];
        } else {
            $rank = array_search($signature, array_column($playbook['hands']['matchups'], 'signature'), true);
            $answer = &$playbook['hands']['matchups'][$rank][$position];
        }
        $less = static fn (array $of): array => [
            'hands' => $of['hands'] - 1,
            'games' => $of['games'] - $row['kept']['games'],
            'wins' => $of['wins'] - $row['kept']['wins'],
        ] + $of;
        $answer['kept'] = $less($answer['kept']);
        foreach ($answer['cards'] as $at => $card) {
            $card = \in_array($card['card'], $row['hand'], true) ? $less($card) : $card;
            $answer['cards'][$at] = ['weight' => PositionHands::weight($card, $answer['kept'])] + $card;
        }
        unset($answer);

        return new Mulligan($playbook);
    }
}
