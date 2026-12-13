<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\AttackPermits;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\AttackReading;

/**
 * What the board says of an attack — cyberpunk E8/4.6 for the powers, E9/4.2 for the rest, derived at each reading.
 *
 * <a id="l-attaque"></a>
 * `board.attack` is `null` out of an attack, otherwise `{attacker, target, chosen, toSteal}`: the current powers of the
 * attacking and of the defending Unit (`null` for the Gig area, 9.4.4, 9.4.5); `chosen`, the identifiers of the Gigs
 * already chosen in a Steal Step (11.5.1.4, `CyberpunkBoardDice::id()`), empty before; `toSteal`, **the number of Gigs
 * the attack steals** when its target is the Gig area — 9.20.1 by the attacker's power NOW, less what « steals 1 fewer
 * Gig » takes (`StealsFewer`), never more than the Gigs it may steal (9.20.1.3, 11.5.1.3): `AttackReading::toSteal()`,
 * the reading the Steal Step itself takes —, served from the declaration until the steal, `null` against a Unit.
 *
 * <a id="ne-peut-pas-attaquer"></a>
 * **`cannotAttack`** of a body of the field: the rule that forbids that Unit to attack whatever the target, `null`
 * when nothing does — `2.6` when a prohibition in force forbids it (`AttackPermits::forbidding()`), `9.3.1.1` when it
 * is lagging and nothing lifts the Lag for any target (11.3.1.1; {Adrenaline} and {Go Solo} lift it, 11.27.2,
 * 11.29.1). A mark of the Unit, whatever the turn and its orientation, which the state serves apart (9.3.1); `null`
 * for a body of the Legends area, which never attacks from there.
 */
final readonly class CyberpunkBoardAttack
{
    private const array LIFTS = [AttackPermits::LAGGING, AttackPermits::LAGGING_UNITS, AttackPermits::LAGGING_GIG_AREA];

    private ?AttackPermits $permits;

    public function __construct(private CharacteristicsReader $cards, ?Abilities $abilities = null)
    {
        $this->permits = null === $abilities ? null : new AttackPermits(new Persistents($abilities, $cards));
    }

    /** @return array{attacker: int, target: int|null, chosen: list<string>, toSteal: int|null}|null */
    public function of(GameState $state): ?array
    {
        $attack = $state->attack;
        if (null === $attack) {
            return null;
        }
        $power = new CurrentPower($this->cards);

        return [
            'attacker' => $power->of($state, $attack->attacker),
            'target' => null === $attack->target ? null : $power->of($state, $attack->target),
            'chosen' => array_map(CyberpunkBoardDice::id(...), $attack->chosen),
            'toSteal' => null === $attack->target ? (new AttackReading($this->cards))->toSteal($state) : null,
        ];
    }

    /** [What forbids `$unit` of seat `$seat` to attack](#ne-peut-pas-attaquer), its rule, or `null`. */
    public function cannotAttack(GameState $state, int $seat, CardInstance $unit): ?string
    {
        if (null !== $this->permits?->forbidding($state, $seat, $unit)) {
            return '2.6';
        }
        if (!$unit->lag) {
            return null;
        }
        $grants = $this->permits?->grants($state, $seat, $unit) ?? [];

        return [] === array_intersect(self::LIFTS, $grants) ? '9.3.1.1' : null;
    }
}
