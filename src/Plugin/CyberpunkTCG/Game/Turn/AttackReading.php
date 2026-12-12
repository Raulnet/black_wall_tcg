<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\StealsFewer;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What every step of an attack reads the same way — cyberpunk E8/2.9: the attack in progress, the power of a fighter
 * (`Card\CurrentPower`, 3.17.2: printed power plus its equipped Gears, never stored), how many Gigs the attacker steals
 * (9.20.1), the effects a moment reaches and skips (ADR 0692), and the end of the attack (9.21 → 9.24).
 *
 * <a id="combien-de-gigs"></a>
 * **How many Gigs** — 9.20.1.1: power 0 steals 0; 9.20.1.2: power 1+ steals ⌊P / 10⌋ + 1 (1 to 9 → 1, 10 to 19 → 2);
 * 9.20.1.3: never more than the defending Gig area holds — what is left to choose is that many, the chosen ones still
 * in the area until they move together (11.5.1.6.1). « steals 1 fewer Gig this turn » takes from it
 * ([`StealsFewer`](../Effect/Persistent/StealsFewer.php#moins-de-gigs), E8/2.23.1), never below 0.
 */
final readonly class AttackReading
{
    private CurrentPower $power;

    public function __construct(private CharacteristicsReader $cards)
    {
        $this->power = new CurrentPower($cards);
    }

    public static function of(GameState $state): Attack
    {
        return $state->attack ?? throw new \LogicException('No attack is in progress (9.4).');
    }

    public function power(GameState $state, string $unit): int
    {
        return $this->power->of($state, $unit);
    }

    /** 9.20.1: the Gigs a power steals, the defending Gig area aside. */
    public static function steals(int $power): int
    {
        return 0 === $power ? 0 : intdiv($power, 10) + 1;
    }

    /** 9.20.1, 9.20.1.3: the Gigs the attacker steals in this state, at most what the defending Gig area holds. */
    public function toSteal(GameState $state): int
    {
        $defending = $this->stealable($state);

        $attacker = self::of($state)->attacker;
        $steals = self::steals($this->power($state, $attacker)) - StealsFewer::of($this->cards, $state, $attacker);

        return max(0, min($steals, count($defending)));
    }

    /**
     * <a id="les-gigs-volables"></a>
     * E8/2.23.2, 11.5.1.3: the Gigs of the defending Gig area the attacker may steal — all of them, but those an effect
     * forbids it (« rival Units can't steal friendly Gigs with value higher than their power », FAQ A57, A59, A61),
     * read by [`Restrictions`](../Effect/Restriction/Restrictions.php#le-lecteur) with its power now. An attack on the
     * Gig area is still declared (FAQ A60): it steals fewer, or none.
     *
     * @return list<GigDie>
     */
    public function stealable(GameState $state): array
    {
        $active = (int) $state->activeSeat;
        $defending = $state->seat(1 - $active)->dice(ZoneKind::Gig);
        $restrictions = Restrictions::of($this->cards);
        if (null === $restrictions) {
            return $defending;
        }
        $attacker = self::of($state)->attacker;
        $power = $this->power($state, $attacker);

        return array_values(array_filter(
            $defending,
            static fn (GigDie $die): bool => null
                === $restrictions->barsSteal($state, $attacker, $active, $power, $die),
        ));
    }

    /**
     * E8/2.23.2, 11.4.2.3.3, 11.4.2.3.4: whether the loser `$id` of `$seat` is defeated by the opposing Unit `$by` —
     * not when an effect says it « can't be defeated in a fight »: it still loses (FAQ A186), each fight of the turn
     * (A185); nor when the opposing Unit « doesn't defeat the opposing friendly Unit » (ADR 0702, E8/2.23.3).
     */
    public function defeatedInFight(GameState $state, string $id, int $seat, string $by): bool
    {
        $restrictions = Restrictions::of($this->cards);

        return null === $restrictions?->forbids($state, 'defeat', $id, $seat, true)
            && null === $restrictions?->forbids($state, 'defeat', $by, 1 - $seat, false);
    }

    /**
     * The effects `$trigger` reaches on a piece of `$seat`'s `$zone` and on each Gear equipped to it there (11.9.4),
     * each skipped and named by the card that prints it.
     *
     * @return list<SkippedEffect>
     */
    public function skipped(SeatState $seat, ZoneKind $zone, string $id, Trigger $trigger, SkippedGenre $genre): array
    {
        $skipped = [];
        foreach ($seat->cards($zone) as $card) {
            if (($card->id === $id || $card->equippedTo === $id) && $this->prints($card, $trigger)) {
                $skipped[] = new SkippedEffect($card->id, $card->card, $genre);
            }
        }

        return $skipped;
    }

    /**
     * The piece `$id` of an area and the Gears equipped to it there, in the area's order — what a trigger of that
     * piece reaches (11.9.4: a Gear's bottom text is its holder's).
     *
     * @param list<CardInstance> $area
     *
     * @return list<CardInstance>
     */
    public static function piece(array $area, string $id): array
    {
        return array_values(array_filter(
            $area,
            static fn (CardInstance $card): bool => $card->id === $id || $card->equippedTo === $id,
        ));
    }

    /** 9.21 → 9.24: the attack ends and the turn player's Main Phase continues, its request open again. */
    public static function ended(GameState $state): GameState
    {
        $active = (int) $state->activeSeat;

        return $state->withAttack(null)->withRequest(new PendingRequest($active, RequestKind::MainPhase));
    }

    private function prints(CardInstance $card, Trigger $trigger): bool
    {
        return $this->cards->characteristics($card->card)->prints($trigger);
    }
}
