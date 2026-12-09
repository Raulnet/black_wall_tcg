<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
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
 * No « while fighting » effect applies (11.4.2.1, palier C). What the fight reaches is skipped (ADR 0692): « when this
 * Unit wins / loses a fight » of each fighter and its Gears (`fight`, 11.4.2.2.1), then the {DEFEATED} of each Unit
 * defeated and its Gears (`defeated`, 11.23.2), read before anything moves (11.23.3).
 *
 * `revealed` serves what the screen animates (B6 « clash », then « destroy »): `powers` (`attacker`, `defender`),
 * `losers` and `defeated` — each `{card, zone, gears}`, the area it went to and the Gears that followed it.
 */
final readonly class Fight
{
    public function __construct(
        private AttackReading $reading,
        private Defeat $defeat,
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
        foreach ([0, 1] as $side) {
            [$seat, $id, $power] = $sides[$side];
            $lost = $power <= $sides[1 - $side][2];
            $trigger = $lost ? Trigger::FightLost : Trigger::FightWon;
            $field = $state->seat($seat);
            $reached = $this->reading->skipped($field, ZoneKind::Field, $id, $trigger, SkippedGenre::Fight);
            array_push($skipped, ...$reached);
            if ($lost) {
                $losers[] = [$seat, $id, $sides[1 - $side][2] > 0];
            }
        }
        [$after, $defeated, $onDefeat] = $this->defeatAll($state, $losers);

        return new StepTaken(TurnStep::Fight, $active, AttackReading::ended($after), [
            'powers' => ['attacker' => $sides[0][2], 'defender' => $sides[1][2]],
            'losers' => array_map(static fn (array $loser): string => $loser[1], $losers),
            'defeated' => $defeated,
        ], [], [...$skipped, ...$onDefeat]);
    }

    /**
     * @param list<array{0: int, 1: string, 2: bool}> $losers seat, identity, defeated by the opposing Unit
     *
     * @return array{0: GameState, 1: list<array{card: string, zone: string, gears: list<string>}>,
     *     2: list<SkippedEffect>}
     */
    private function defeatAll(GameState $state, array $losers): array
    {
        $defeated = [];
        $skipped = [];
        foreach ($losers as [$seat, $id, $defeatedBy]) {
            if (!$defeatedBy) {
                continue;
            }
            $field = $state->seat($seat);
            array_push($skipped, ...$this->reading->skipped(
                $field,
                ZoneKind::Field,
                $id,
                Trigger::Defeated,
                SkippedGenre::Defeated,
            ));
            [$state, $zone, $gears] = $this->defeat->of($state, $seat, $id);
            $defeated[] = ['card' => $id, 'zone' => $zone->value, 'gears' => $gears];
        }

        return [$state, $defeated, $skipped];
    }
}
