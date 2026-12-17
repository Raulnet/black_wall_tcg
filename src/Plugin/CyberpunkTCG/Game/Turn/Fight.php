<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Action;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\ReplacementOrder;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Replacements;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\Effect\ReplacedMark;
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
 * **A loser's defeat meets its replacements first** (E8/2.21, 10.25,
 * [`Effect\Replacement`](../Effect/Replacement/Replacements.php#les-remplacements)): a loser that meets none is
 * defeated here; for the first that does, the replacement opens (`revealed.replacement`) and the attack waits at this
 * step, which [resumes](#reprise) once it has finished — the fight already fought, its losers still lost (FAQ A73).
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
        private ?Replacements $replacing = null,
        private ?Gestures $gestures = null,
    ) {
    }

    public function step(GameState $state): StepTaken
    {
        $attack = AttackReading::of($state);
        $active = (int) $state->activeSeat;
        $waiting = self::waiting($state, [$attack->attacker, (string) $attack->target]);
        if ([] !== $waiting) {
            return $this->resumed($state, $waiting);
        }
        $sides = [
            [$active, $attack->attacker, $this->reading->power($state, $attack->attacker)],
            [1 - $active, (string) $attack->target, $this->reading->power($state, (string) $attack->target)],
        ];
        [$state, $losers, $pending, $skipped] = $this->compared($state, $sides);
        [$after, $defeated, $onDefeat, $byDefeat, $opened] = $this->defeatAll($state, $losers);
        $after = Lasting::fought($after, [$sides[0][1], $sides[1][1]]); // E8/2.23.3, ADR 0702: the bound is spent
        $revealed = [
            'powers' => ['attacker' => $sides[0][2], 'defender' => $sides[1][2]],
            'losers' => array_map(static fn (array $loser): string => $loser[1], $losers),
            'defeated' => $defeated,
        ];
        $skipped = [...$skipped, ...$onDefeat];
        if (null !== $opened) { // E8/2.21, 10.25: a loser's defeat waits for its replacement, the attack goes on
            $revealed['replacement'] = $opened;
            $after = self::stamped($after, ['attacker' => $attack->attacker, 'target' => (string) $attack->target]);

            return new StepTaken(TurnStep::Fight, $active, $after, $revealed, [], $skipped);
        }
        $ended = AttackReading::ended($after);
        $ended = $pending + $byDefeat > 0 ? $ended->withRequest(null) : $ended;

        return new StepTaken(TurnStep::Fight, $active, $ended, $revealed, [], $skipped);
    }

    /**
     * 11.4.2.2: each side's power compared, its fight heard, its loss declared — defeated by the opposing Unit unless
     * that Unit has power 0 (11.4.2.3.2), an effect keeps it from being defeated in a fight (11.4.2.3.4), or the
     * opposing Unit « doesn't defeat » it (ADR 0702).
     *
     * @param array{0: array{0: int, 1: string, 2: int}, 1: array{0: int, 1: string, 2: int}} $sides
     *
     * @return array{0: GameState, 1: list<array{0: int, 1: string, 2: bool}>, 2: int, 3: list<SkippedEffect>}
     */
    private function compared(GameState $state, array $sides): array
    {
        $skipped = [];
        $losers = [];
        $pending = 0;
        foreach ([0, 1] as $side) {
            [$seat, $id, $power] = $sides[$side];
            $opposing = $sides[1 - $side];
            $lost = $this->lost($state, $id, $power, $opposing);
            $heard = $this->fought($state, $sides[$side], $opposing, $lost);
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
                $defeats = $opposing[2] > 0 && $this->reading->defeatedInFight($state, $id, $seat, $opposing[1]);
                $losers[] = [$seat, $id, $defeats];
            }
        }

        return [$state, $losers, $pending, $skipped];
    }

    /**
     * 11.4.1.2, 11.4.1.3: the side loses with a power equal or lower — unless an effect says who wins (11.4.1.4,
     * E8/2.23.4: « This Unit wins all fights against CORPO Units »), the opposing Unit then losing (11.4.1.1.1). Two
     * effects that would each make its side win cancel out, the powers deciding: the corpus prints none against the
     * other.
     *
     * @param array{0: int, 1: string, 2: int} $opposing
     */
    private function lost(GameState $state, string $id, int $power, array $opposing): bool
    {
        $wins = true === $this->gestures?->winsFight($state, $id, $opposing[1]);
        $loses = true === $this->gestures?->winsFight($state, $opposing[1], $id);

        return $wins !== $loses ? $loses : $power <= $opposing[2];
    }

    /**
     * E8/2.18, 11.4.2.2.1: « when this Unit fights » (E8/2.23.3), then « when this Unit wins / loses a fight », heard
     * once the winners and losers are declared and before the losers are defeated (FAQ A164: Maelstrom Zealots' effect
     * still pending), the opposing Unit its target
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
        if (null === $actor) {
            return null;
        }
        $fight = $this->triggering->heard($state, new Occurrence('fight', $side[0], $actor, $target)); // E8/2.23.3

        $won = new Occurrence($verb, $side[0], $actor, $target);

        return $fight?->then($this->triggering->heard($fight->state, $won));
    }

    /**
     * The losers defeated by the opposing Unit, each once its replacements are decided (E8/2.21): those that meet
     * none at once, and the first replacement met opened — the attack goes on, and this step resumes once it has
     * finished ([`resumed()`](#reprise)).
     *
     * @param list<array{0: int, 1: string, 2: bool}> $losers seat, identity, defeated by the opposing Unit
     *
     * @return array{0: GameState, 1: list<array{card: string, zone: string, gears: list<string>}>,
     *     2: list<SkippedEffect>, 3: int, 4: array<string, mixed>|null} the state, the pieces defeated, the effects
     *     skipped, how many pending, the replacement opened
     */
    private function defeatAll(GameState $state, array $losers): array
    {
        $actions = [];
        foreach ($losers as [$seat, $id, $defeatedBy]) {
            if ($defeatedBy) {
                $actions[] = Action::defeat($seat, $id);
            }
        }
        $pass = $this->replacing?->pass($state, $actions);
        [$state, $defeated, $skipped, $pending] = $this->defeated($pass->state ?? $state, $pass->happen ?? $actions);
        $opened = null;
        if (null !== $pass && null !== $pass->open && null !== $pass->for) {
            [$state, $opened] = $this->replacing->open($state, $pass->open, $pass->for);
        }

        return [$state, $defeated, $skipped, $pending, $opened];
    }

    /**
     * <a id="reprise"></a>
     * E8/2.21: the fight was fought and a loser waits for a replacement — winners, losers and their triggers stay
     * those of the fight (FAQ A73: a Deadman Transmitter defeated instead, its holder still lost). The next
     * replacement opens, or, every one decided, the losers not replaced are defeated and the attack ends.
     *
     * @param list<Action> $waiting
     */
    private function resumed(GameState $state, array $waiting): StepTaken
    {
        $replacing = $this->replacing ?? throw new \LogicException('A fight waits for a replacement: no reader.');
        $active = (int) $state->activeSeat;
        $pass = $replacing->pass($state, $waiting);
        if (null !== $pass->open && null !== $pass->for) {
            [$opened, $revealed] = $replacing->open($pass->state, $pass->open, $pass->for);
            $fight = self::fight($state);
            $opened = null === $fight ? $opened : self::stamped($opened, $fight);

            $step = ReplacementOrder::step($revealed); // E8/2.23.4: or asked, 10.28.1

            return new StepTaken($step, (int) $revealed['controller'], $opened, $revealed);
        }
        [$after, $defeated, $skipped, $pending] = $this->defeated($pass->state, $pass->happen);
        $ended = AttackReading::ended($replacing->cleared($after, $waiting));

        return new StepTaken(TurnStep::Fight, $active, $pending > 0 ? $ended->withRequest(null) : $ended, [
            'defeated' => $defeated,
            'replaced' => array_map(static fn (Action $action): array => $action->toArray(), $pass->replaced),
        ], [], $skipped);
    }

    /**
     * <a id="le-reste"></a>
     * E11/2.2.2, 9.13, 9.22.2: the attack ended — its attacker or its defending Unit left the field
     * ([`AttackReading::left()`](AttackReading.php#la-fin-anticipee)) — while a loser of its fight still waited for a
     * replacement. That loser is still defeated by the opposing Unit, gone or not (11.4.2.3.1, FAQ A164), and resumes
     * [as the fight would](#reprise), the losers read from the marks of their defeat: the next replacement opens, or
     * every one decided, those not replaced are defeated. A loser that has left the field since is not defeated, and
     * its mark is cleared. A Gig waiting for its replacement has no remainder written: no line of the corpus moves the
     * attacker while a steal is replaced, and no rule says whether the Gigs are then stolen.
     */
    public function remainder(GameState $state): StepTaken
    {
        $fighters = [];
        foreach ($state->effects->replaced as $mark) {
            if ('defeat' !== $mark->verb) {
                throw new \LogicException('A steal waits for its replacement, its attack ended: no rule read (9.22).');
            }
            array_push($fighters, ...$mark->cards);
        }
        $waiting = self::waiting($state, array_values(array_unique($fighters)));
        if ([] !== $waiting) {
            return $this->resumed($state, $waiting);
        }
        $cleared = $state->withEffects($state->effects->withReplaced([]));

        return new StepTaken(TurnStep::Fight, (int) $state->activeSeat, AttackReading::ended($cleared), [
            'defeated' => [],
            'replaced' => [],
        ]);
    }

    /**
     * Contract 1.15, ADR 0880: every mark of a loser's defeat still without its fight carries the fight it lost —
     * the attack may end while it waits (9.13), and that loser keeps its bonuses of the fight until its defeat
     * ([`Attack::fought()`](../State/Attack.php#le-fight-retenu)). A Fight Step resolves nothing else, so every defeat
     * mark it leaves is a loser's.
     *
     * @param array{attacker: string, target: string} $fight
     */
    private static function stamped(GameState $state, array $fight): GameState
    {
        $marks = array_map(
            static fn (ReplacedMark $mark): ReplacedMark => null === $mark->fight && 'defeat' === $mark->verb
                ? $mark->withFight($fight) : $mark,
            $state->effects->replaced,
        );

        return $state->withEffects($state->effects->withReplaced($marks));
    }

    /**
     * The fight the losers waiting lost: the attack in progress, or the one their marks retained.
     *
     * @return array{attacker: string, target: string}|null
     */
    private static function fight(GameState $state): ?array
    {
        if (null !== $state->attack) {
            return ['attacker' => $state->attack->attacker, 'target' => (string) $state->attack->target];
        }
        foreach ($state->effects->replaced as $mark) {
            if (null !== $mark->fight) {
                return $mark->fight;
            }
        }

        return null;
    }

    /**
     * The losers a fight left waiting for a replacement (E8/2.21): a mark names their defeat, and they still lie on
     * the field.
     *
     * @param list<string> $fighters
     *
     * @return list<Action>
     */
    private static function waiting(GameState $state, array $fighters): array
    {
        $waiting = [];
        foreach ($fighters as $id) {
            $seat = $state->controllerOf($id);
            if (null === $seat || ZoneKind::Field !== $state->seat($seat)->zoneOf($id)) {
                continue;
            }
            $action = Action::defeat($seat, $id);
            foreach ($state->effects->replaced as $mark) {
                if ($action->names($mark)) {
                    $waiting[] = $action;
                    break;
                }
            }
        }

        return $waiting;
    }

    /**
     * 11.6: each action's piece defeated by the opposing Unit, its {DEFEATED} reached and its defeat heard.
     *
     * @param list<Action> $actions
     *
     * @return array{0: GameState, 1: list<array{card: string, zone: string, gears: list<string>}>,
     *     2: list<SkippedEffect>, 3: int}
     */
    private function defeated(GameState $state, array $actions): array
    {
        $defeated = [];
        $skipped = [];
        $pending = 0;
        foreach ($actions as $action) {
            $seat = $action->seat;
            $id = (string) $action->card;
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
