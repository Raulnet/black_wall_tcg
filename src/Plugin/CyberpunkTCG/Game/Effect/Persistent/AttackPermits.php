<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Effect\Handler\RestrictionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\InForce;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="l-attaque"></a>
 * What the persistent effects change of an attack's declaration — cyberpunk E8/2.20, 9.3.2.3: « Card effects may add
 * to, remove, or restrict a Unit's valid attack targets », read by `Request\Turn\AttackRules` and nowhere else.
 *
 * - **a prohibition** (`cannot`, [`forbidding()`](#interdire)): « This Unit can't attack »; « Rival Units can't attack
 *   the turn they're played » — the turn a Unit is played is the turn it lags (5.6.4, 11.3.2: every Unit loses Lag at
 *   the end of the turn it entered). **It takes precedence over every permission** (2.6, its example);
 * - **a restriction** (`only`, [`restricted()`](#restreindre)): « This Unit can only attack rival Units » — not a Gig
 *   area;
 * - **a permission** (`can`, [`granted()`](#permettre)), which grants only what it says (9.3.2.3.1): « … can attack
 *   rival Units the turn it's played » lifts Lag (11.3.1.1) against a rival Unit, still a spent one (FAQ A240);
 *   « … can attack their Gig area the turn it's played » against the Gig area; « … can attack ready Units with
 *   {Blocker} » adds the ready rival Units that have {Blocker}, printed or inherited (FAQ A277);
 * - **a keyword** (E8/2.22, [`LAGGING`](#lag-leve)): {Adrenaline} — printed, inherited, given or had (11.27.2: « may
 *   attack even if they're lagging. All other criteria for valid attack targets still apply ») — and a Legend played by
 *   {Go Solo} this turn (11.29.1: « It can attack this turn ») lift Lag against any target; a prohibition still wins
 *   (FAQ A170, A171).
 *
 * **Persistent lines and effects with a duration answer together** (E8/2.23.2): both are read by
 * [`Restrictions`](../Restriction/Restrictions.php#le-lecteur) — « A rival Unit can't attack until your next turn »
 * forbids as « This Unit can't attack » does, and still wins over a permission (FAQ A62, A181); « It can attack rival
 * Units this turn » lifts Lag against a spent rival Unit as « … the turn it's played » does (FAQ A304); « must attack
 * next turn if it can » is [an obligation](#obliger).
 */
final readonly class AttackPermits
{
    public const string LAGGING_UNITS = 'lagging_units';
    public const string LAGGING_GIG_AREA = 'lagging_gig_area';
    public const string READY_BLOCKERS = 'ready_blockers';

    /** E8/2.23.2, ADR 0543: « The next time this Unit attacks this turn, it may attack ready Units ». */
    public const string READY_UNITS = 'ready_units';

    /** E8/2.22: {Adrenaline} (11.27.2) and {Go Solo} (11.29.1) — « may attack even if they're lagging », any target. */
    public const string LAGGING = 'lagging';

    private Restrictions $restrictions;

    public function __construct(private Persistents $persistents)
    {
        $this->restrictions = $persistents->restrictions();
    }

    /**
     * <a id="permettre"></a>
     * The permission a `can attack` instruction grants, `null` for a form not read.
     *
     * @param array<string, mixed> $fields
     */
    public static function granted(array $fields): ?string
    {
        $target = $fields['target'] ?? null;
        $duration = $fields['duration'] ?? null;
        if ('turn_played' === $duration) {
            return match (true) {
                PersistentForms::rivalUnits($target) => self::LAGGING_UNITS,
                \is_array($target) && 'their' === ($target['ref'] ?? null) && 'gig_area' === ($target['zone'] ?? null)
                    => self::LAGGING_GIG_AREA,
                default => null,
            };
        }
        $filters = \is_array($target) ? (array) ($target['filters'] ?? []) : [];
        $blocker = 1 === \count($filters) && 'blocker' === ($filters[0]['keyword'] ?? null)
            && ['ready'] === ($target['states'] ?? null) && ['unit'] === ($target['types'] ?? null);

        return null === $duration && $blocker ? self::READY_BLOCKERS : null;
    }

    /**
     * <a id="interdire"></a>
     * The persistent effect that forbids this Unit to attack now, `null` when none does.
     */
    public function forbidding(GameState $state, int $seat, CardInstance $attacker): ?InForce
    {
        foreach ($this->restrictions->inForce($state, 'attack', 'cannot') as $inForce) {
            $played = $inForce->lasting() || 'turn_played' !== ($inForce->node->fields['duration'] ?? null);
            if ($this->restrictions->covers($state, $inForce, $attacker->id, $seat) && ($played || $attacker->lag)) {
                return $inForce; // E8/2.23.2: an effect with a duration as well — « can't attack until your next turn »
            }
        }

        return null;
    }

    /**
     * <a id="restreindre"></a>
     * Whether a persistent effect restricts this Unit to attack rival Units only.
     */
    public function restricted(GameState $state, CardInstance $attacker): bool
    {
        foreach ($this->restrictions->inForce($state, 'attack', 'only') as $inForce) {
            if ($attacker->id === $inForce->self) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="obliger"></a>
     * E8/2.23.2: the pieces of `$seat` that must attack now if they can — « A rival Unit must attack next turn if it
     * can » (FAQ A92, A93), read by `Request\Turn\PassRules`.
     *
     * @return list<string>
     */
    public function obliged(GameState $state, int $seat): array
    {
        return $this->restrictions->obliged($state, $seat);
    }

    /** @return list<string> the permissions this Unit has now, each once */
    public function grants(GameState $state, int $seat, CardInstance $attacker): array
    {
        $grants = [];
        foreach ($this->restrictions->inForce($state, 'attack', 'can') as $inForce) {
            if ($inForce->lasting() && $this->restrictions->covers($state, $inForce, $attacker->id, $seat)) {
                // E8/2.23.2: « may attack ready Units » the next time (ADR 0543); « can attack (spent) rival Units »,
                // Lag lifted, still a spent one (A304)
                $next = RestrictionHandler::nextAttack($inForce->node->fields);
                $grants[] = $next ? self::READY_UNITS : self::LAGGING_UNITS;
            } elseif (!$inForce->lasting() && $attacker->id === $inForce->self) {
                $grants[] = (string) self::granted($inForce->node->fields);
            }
        }
        // <a id="lag-leve"></a> E8/2.22: 11.27.2, 11.29.1
        if ($this->persistents->hasKeyword($state, $attacker->id, 'adrenaline')
            || $this->persistents->soloed($state, $attacker->id)) {
            $grants[] = self::LAGGING;
        }

        return array_values(array_unique($grants));
    }

    public function hasBlocker(GameState $state, string $cardId): bool
    {
        return $this->persistents->hasKeyword($state, $cardId, 'blocker');
    }
}
