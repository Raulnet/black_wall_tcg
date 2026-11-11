<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Game\OvertimeRule;

/**
 * L'horloge du mode, **une variable d'état globale à la partie** (guideline §6.3, `04-2-2` §8 point 4 : « *l'état porte
 * le temps restant ou le drapeau overtime* ») — schéma d'état 1.107,
 * [ADR 0170](../../../../../docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md).
 *
 * <a id="declaree-jamais-mesuree"></a>
 * **Le temps atteint est un FAIT DÉCLARÉ, jamais une heure lue** (⚖️ E3-4, ADR 0169) : à quel tour, et pendant le tour
 * de quel siège, la limite de temps de la ronde a été atteinte (règlement de tournoi 408.2). Aucune heure système n'entre
 * ici — une partie à graine entière reste rejouable pas à pas, et un test lit cette source pour le tenir.
 *
 * <a id="inerte-et-dite"></a>
 * **Une partie non chronométrée a une horloge INERTE, et elle le dit** (`inert()`, `{"inert": true}`) : c'est aussi la
 * lecture EXACTE d'un payload 1.106, écrit quand rien ne pouvait déclarer un temps.
 *
 * <a id="le-compte"></a>
 * **Le compte n'est pas écrit ici** (RFT-IA-006) : le déclarant finit son tour, puis les tours supplémentaires se
 * jouent (408.2.a) — leur nombre est `ModeParameters::additionalTurns()`, lu au moment où le tour du déclarant se
 * termine. Avant cet instant, `additionalTurnsRemaining()` rend `null` : le compte n'a pas commencé. Le moteur
 * appelle `afterTurnEnded()` à chaque fin de tour (`Boardgame::endTurnOnTheClock()`, task 3.3) et termine la partie.
 *
 * <a id="la-regle-et-la-fin"></a>
 * **Schéma 1.108** (task 3.3, [ADR 0173](../../../../../docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md))
 * — la forme déclarée porte en plus la **règle d'overtime** que la déclaration a fixée (`overtimeRule`, une valeur de
 * {@see OvertimeRule}) et le **fait de fin** (`endedBy`, `null` tant que l'overtime n'a rien terminé, sinon
 * `OvertimeRule::ending()` ou `suddenDeathEnding()`). Ni l'un ni l'autre ne se redérive : rien dans l'état ne dit sous
 * quelle variante le temps a été déclaré, ni — en mort subite — si un point ou autre chose a fini la partie. Un payload
 * 1.107 déclaré (trois clefs) se lit sous `standard_408_2`, non terminé : lecture EXACTE, rien ne pouvait choisir une
 * variante ni terminer une partie.
 */
final readonly class ModeClock
{
    private const INERT = 'inert';
    private const TURN = 'timeReachedTurn';
    private const SEAT = 'timeReachedSeat';
    private const REMAINING = 'additionalTurnsRemaining';
    private const RULE = 'overtimeRule';
    private const ENDED_BY = 'endedBy';

    private function __construct(
        private ?int $timeReachedTurn,
        private ?int $timeReachedSeat,
        private ?int $remaining,
        private ?OvertimeRule $rule = null,
        private ?string $endedBy = null,
    ) {
    }

    public static function inert(): self
    {
        return new self(null, null, null);
    }

    /**
     * Le fait déclaré : le temps a été atteint au tour `$turn`, pendant le tour du siège `$actingSeat`, sous la règle
     * d'overtime `$rule` (`#la-regle-et-la-fin`).
     */
    public static function timeReachedAt(
        int $turn,
        int $actingSeat,
        OvertimeRule $rule = OvertimeRule::Standard408_2,
    ): self {
        if ($turn < 1 || $actingSeat < 0) {
            throw new \InvalidArgumentException(sprintf(
                'A mode clock is reached at a turn of the game by one of its seats, not turn %d by seat %d.',
                $turn,
                $actingSeat,
            ));
        }

        return new self($turn, $actingSeat, null, $rule);
    }

    public function isInert(): bool
    {
        return $this->timeReachedTurn === null;
    }

    public function timeReachedTurn(): ?int
    {
        return $this->timeReachedTurn;
    }

    public function timeReachedSeat(): ?int
    {
        return $this->timeReachedSeat;
    }

    /** La règle d'overtime que la déclaration a fixée ; `null` quand inerte. */
    public function overtimeRule(): ?OvertimeRule
    {
        return $this->rule;
    }

    /** Le fait de fin (`#la-regle-et-la-fin`) : `null` tant que l'overtime n'a pas terminé la partie. */
    public function endedBy(): ?string
    {
        return $this->endedBy;
    }

    /**
     * 408.4.c.3 — les tours supplémentaires sont épuisés, rien n'a terminé la partie, et la règle passe une égalité en
     * mort subite : la partie continue jusqu'au point suivant. Dérivé, jamais stocké.
     */
    public function isSuddenDeath(): bool
    {
        return $this->isExpired() && $this->endedBy === null && $this->rule?->suddenDeathWhenTied() === true;
    }

    /** L'horloge qui a terminé la partie par `$endedBy`, l'un des deux faits de fin de sa règle. */
    public function endedAs(string $endedBy): self
    {
        if ($this->rule === null || $this->endedBy !== null
            || !\in_array($endedBy, self::endingsOf($this->rule), true)
        ) {
            throw new \LogicException(sprintf('A mode clock cannot end a game as "%s" here.', $endedBy));
        }

        return new self($this->timeReachedTurn, $this->timeReachedSeat, $this->remaining, $this->rule, $endedBy);
    }

    /** `null` quand inerte, et tant que le tour du déclarant n'est pas fini (`#le-compte`). */
    public function additionalTurnsRemaining(): ?int
    {
        return $this->remaining;
    }

    /** Le temps est déclaré ET le tour du déclarant est terminé. */
    public function isOvertime(): bool
    {
        return $this->remaining !== null;
    }

    /** Plus aucun tour supplémentaire ne reste. */
    public function isExpired(): bool
    {
        return $this->remaining === 0;
    }

    /**
     * L'horloge après la fin d'un tour : le premier appel clôt le tour du déclarant et ouvre le compte de
     * `ModeParameters::additionalTurns()` ; les suivants le décrémentent jusqu'à zéro. Une horloge inerte ne bouge
     * jamais ; une horloge expirée non plus — terminer la partie n'est pas son rôle.
     */
    public function afterTurnEnded(ModeParameters $mode): self
    {
        if ($this->isInert() || $this->isExpired()) {
            return $this;
        }

        return new self(
            $this->timeReachedTurn,
            $this->timeReachedSeat,
            $this->remaining === null ? $mode->additionalTurns() : $this->remaining - 1,
            $this->rule,
            $this->endedBy,
        );
    }

    /**
     * @return array{inert: true}|array{timeReachedTurn: int, timeReachedSeat: int, additionalTurnsRemaining: ?int,
     *     overtimeRule: string, endedBy: ?string}
     */
    public function toArray(): array
    {
        if ($this->timeReachedTurn === null || $this->timeReachedSeat === null || $this->rule === null) {
            return [self::INERT => true];
        }

        return [
            self::TURN => $this->timeReachedTurn,
            self::SEAT => $this->timeReachedSeat,
            self::REMAINING => $this->remaining,
            self::RULE => $this->rule->value,
            self::ENDED_BY => $this->endedBy,
        ];
    }

    /**
     * Relue, ou un refus : une forme que ce moteur n'a pas pu écrire LÈVE — clef de trop ou manquante, type faux, siège
     * hors de la partie, compte négatif, règle inconnue, fait de fin qui n'est pas l'un de ceux de sa règle. La forme
     * 1.107 (trois clefs) se lit sous `standard_408_2`, non terminée (`#la-regle-et-la-fin`).
     */
    public static function fromArray(mixed $raw, int $seats): self
    {
        if ($raw === [self::INERT => true]) {
            return self::inert();
        }

        $legacy = [self::TURN, self::SEAT, self::REMAINING];
        $current = [...$legacy, self::RULE, self::ENDED_BY];
        if (!is_array($raw) || (array_keys($raw) !== $legacy && array_keys($raw) !== $current)) {
            throw self::unknown($raw);
        }

        $turn = $raw[self::TURN];
        $seat = $raw[self::SEAT];
        $remaining = $raw[self::REMAINING];
        if (!is_int($turn) || !is_int($seat) || $seat >= $seats || ($remaining !== null && !is_int($remaining))
            || ($remaining !== null && $remaining < 0)
        ) {
            throw self::unknown($raw);
        }

        $rule = array_key_exists(self::RULE, $raw)
            ? (is_string($raw[self::RULE]) ? OvertimeRule::tryFrom($raw[self::RULE]) : null)
            : OvertimeRule::Standard408_2;
        $endedBy = $raw[self::ENDED_BY] ?? null;
        if ($rule === null || ($endedBy !== null && !\in_array($endedBy, self::endingsOf($rule), true))
            || ($endedBy !== null && $remaining !== 0)
        ) {
            throw self::unknown($raw);
        }

        // `timeReachedAt()` porte les bornes du tour et du siège : un seul endroit les refuse.
        $declared = self::timeReachedAt($turn, $seat, $rule);

        return new self($declared->timeReachedTurn, $declared->timeReachedSeat, $remaining, $rule, $endedBy);
    }

    /** @return list<string> les faits de fin que `$rule` peut écrire */
    private static function endingsOf(OvertimeRule $rule): array
    {
        return array_values(array_filter([$rule->ending(), $rule->suddenDeathEnding()]));
    }

    private static function unknown(mixed $raw): \InvalidArgumentException
    {
        return new \InvalidArgumentException(sprintf(
            'Schema 1.108: "%s" is not a mode clock.',
            json_encode($raw),
        ));
    }
}
