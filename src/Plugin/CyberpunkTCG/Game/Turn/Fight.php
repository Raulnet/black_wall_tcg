<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-fight"></a>
 * The Fight Step — 9.16, 11.4, cyberpunk E8/2.9, kit B6: the attacker and the defending Unit compare their current
 * power (`AttackReading::power()`, 11.4.2.2). The higher wins and the other loses (11.4.1.1, 11.4.1.1.1); equal
 * powers make both lose (11.4.1.2, 11.4.1.3). A loser is defeated by the opposing Unit (11.4.2.3,
 * [`Defeat`](Defeat.php#vaincre)) — unless that Unit has power 0, which defeats nobody (11.4.2.3.2): two Units of power
 * 0 both lose and stay. Then the attack ends (9.17, 9.21 → 9.24), in this same step: a defending Unit gone from the
 * field leaves no attack behind (9.13), and the Main Phase request is open again.
 *
 * No « while fighting » effect applies (11.4.2.1, palier C). « When this Unit wins / loses a fight » of each fighter
 * and its Gears is skipped (`fight`, 11.4.2.2.1, ADR 0692: a trigger in words, E8/2.18's). **The {DEFEATED} of each
 * piece defeated and of its Gears [becomes pending](Triggering.php#les-declencheurs)** once it has moved (11.23.2,
 * E8/2.13), controlled by the seat whose field held it, its Power that of the field (11.23.3, 10.10.1) — the piece
 * itself in the trash (11.6.2). A loser defeated leaves the field, so the attack ends in this step (9.13); with an
 * effect pending, the Main Phase request stays closed until it is resolved (9.23, 9.24, 10.11.1), `resume_main_phase`
 * opening it.
 *
 * `revealed` serves what the screen animates (B6 « clash », then « destroy »): `powers` (`attacker`, `defender`),
 * `losers` and `defeated` — each `{card, zone, gears}`, the area it went to and the Gears that followed it.
 * The effects it made pending are served by the view of the step (`pending`).
 */
final readonly class Fight
{
    public function __construct(
        private AttackReading $reading,
        private Defeat $defeat,
        private Triggering $triggering,
    ) {
    }

    public function step(GameState $state): StepTaken
    {
        $attack = AttackReading::of($state);
        $active = (int) $state->activeSeat;
        $sides = [
            [$active, $attack->attacker, $this->reading->power($state, $attack->attacker)],
            [1 - $active, (string) $attack->target, $this->reading->power($state, (string) $attack->target)],
        ];
        $skipped = [];
        $losers = [];
        $pending = 0;
        foreach ([0, 1] as $side) {
            [$seat, $id, $power] = $sides[$side];
            $lost = $power <= $sides[1 - $side][2];
            $heard = $this->fought($state, $sides[$side], $sides[1 - $side], $lost);
            if (null === $heard) {
                $trigger = $lost ? Trigger::FightLost : Trigger::FightWon;
                $field = $state->seat($seat);
                $genre = SkippedGenre::Fight;
                array_push($skipped, ...$this->reading->skipped($field, ZoneKind::Field, $id, $trigger, $genre));
            } else {
                $state = $heard->state;
                $pending += $heard->count;
                array_push($skipped, ...$heard->skipped);
            }
            if ($lost) {
                $losers[] = [$seat, $id, $sides[1 - $side][2] > 0];
            }
        }
        [$after, $defeated, $onDefeat, $byDefeat] = $this->defeatAll($state, $losers);
        $pending += $byDefeat;
        $ended = AttackReading::ended($after);

        return new StepTaken(TurnStep::Fight, $active, $pending > 0 ? $ended->withRequest(null) : $ended, [
            'powers' => ['attacker' => $sides[0][2], 'defender' => $sides[1][2]],
            'losers' => array_map(static fn (array $loser): string => $loser[1], $losers),
            'defeated' => $defeated,
        ], [], [...$skipped, ...$onDefeat]);
    }

    /**
     * E8/2.18, 11.4.2.2.1: « when this Unit wins / loses a fight », heard once the winners and losers are declared and
     * before the losers are defeated (FAQ A164: Maelstrom Zealots' effect still pending), the opposing Unit its target
     * (« wins a fight against a rival Unit », FAQ A244: two losers, no winner). `null` without the engine.
     *
     * @param array{0: int, 1: string, 2: int} $side
     * @param array{0: int, 1: string, 2: int} $opposing
     */
    private function fought(GameState $state, array $side, array $opposing, bool $lost): ?Reached
    {
        $actor = $this->triggering->seen($state, $side[1]);
        $target = $this->triggering->seen($state, $opposing[1]);
        $verb = $lost ? 'lose_fight' : 'win_fight';

        return null === $actor
            ? null
            : $this->triggering->heard($state, new Occurrence($verb, $side[0], $actor, $target));
    }

    /**
     * @param list<array{0: int, 1: string, 2: bool}> $losers seat, identity, defeated by the opposing Unit
     *
     * @return array{0: GameState, 1: list<array{card: string, zone: string, gears: list<string>}>,
     *     2: list<SkippedEffect>, 3: int} the state, the pieces defeated, the effects skipped, how many pending
     */
    private function defeatAll(GameState $state, array $losers): array
    {
        $defeated = [];
        $skipped = [];
        $pending = 0;
        foreach ($losers as [$seat, $id, $defeatedBy]) {
            if (!$defeatedBy) {
                continue;
            }
            $piece = AttackReading::piece($state->seat($seat)->cards(ZoneKind::Field), $id);
            $power = $this->reading->power($state, $id);
            $before = $state;
            [$state, $zone, $gears] = $this->defeat->of($state, $seat, $id);
            $reached = $this->triggering->reach($state, SkippedGenre::Defeated, $piece, $seat, [$id => $power]);
            $reached = $reached->then($this->triggering->defeated($before, $reached->state, $id, 1 - $seat));
            $state = $reached->state;
            $pending += $reached->count;
            array_push($skipped, ...$reached->skipped);
            $defeated[] = ['card' => $id, 'zone' => $zone->value, 'gears' => $gears];
        }

        return [$state, $defeated, $skipped, $pending];
    }
}
