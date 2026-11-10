<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\ModeParameters;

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
 * termine. Avant cet instant, `additionalTurnsRemaining()` rend `null` : le compte n'a pas commencé. Le moteur qui
 * appelle `afterTurnEnded()` et termine la partie (408.2.b) est la task 3.3 ; ici, rien ne décrémente.
 */
final readonly class ModeClock
{
    private const INERT = 'inert';
    private const TURN = 'timeReachedTurn';
    private const SEAT = 'timeReachedSeat';
    private const REMAINING = 'additionalTurnsRemaining';

    private function __construct(
        private ?int $timeReachedTurn,
        private ?int $timeReachedSeat,
        private ?int $remaining,
    ) {
    }

    public static function inert(): self
    {
        return new self(null, null, null);
    }

    /** Le fait déclaré : le temps a été atteint au tour `$turn`, pendant le tour du siège `$actingSeat`. */
    public static function timeReachedAt(int $turn, int $actingSeat): self
    {
        if ($turn < 1 || $actingSeat < 0) {
            throw new \InvalidArgumentException(sprintf(
                'A mode clock is reached at a turn of the game by one of its seats, not turn %d by seat %d.',
                $turn,
                $actingSeat,
            ));
        }

        return new self($turn, $actingSeat, null);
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
        );
    }

    /** @return array{inert: true}|array{timeReachedTurn: int, timeReachedSeat: int, additionalTurnsRemaining: ?int} */
    public function toArray(): array
    {
        if ($this->timeReachedTurn === null || $this->timeReachedSeat === null) {
            return [self::INERT => true];
        }

        return [
            self::TURN => $this->timeReachedTurn,
            self::SEAT => $this->timeReachedSeat,
            self::REMAINING => $this->remaining,
        ];
    }

    /**
     * Relue, ou un refus : une forme que ce moteur n'a pas pu écrire LÈVE — clef de trop ou manquante, type faux, siège
     * hors de la partie, compte négatif.
     */
    public static function fromArray(mixed $raw, int $seats): self
    {
        if ($raw === [self::INERT => true]) {
            return self::inert();
        }

        if (!is_array($raw) || array_keys($raw) !== [self::TURN, self::SEAT, self::REMAINING]) {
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

        // `timeReachedAt()` porte les bornes du tour et du siège : un seul endroit les refuse.
        $declared = self::timeReachedAt($turn, $seat);

        return new self($declared->timeReachedTurn, $declared->timeReachedSeat, $remaining);
    }

    private static function unknown(mixed $raw): \InvalidArgumentException
    {
        return new \InvalidArgumentException(sprintf(
            'Schema 1.107: "%s" is not a mode clock.',
            json_encode($raw),
        ));
    }
}
