<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * **Un scénario lu qui ne se joue pas** — refusé par le coureur ({@see \App\Plugin\Riftbound\Scenario\ScenarioRunner},
 * task 3.10), en nommant ce qui manque. `$refusal` est l'une des constantes de cette classe, que les tests lisent
 * plutôt que le message.
 *
 * Aucun de ces refus n'est un verdict : un scénario dont la décision n'arrive jamais ne « diffère » pas de sa ligne
 * attendue, il ne pose pas la question qu'il prétend poser.
 */
final class ScenarioRunRefused extends RuntimeException
{
    public const UNKNOWN_GAME = 'unknown_game';
    public const UNKNOWN_DECK = 'unknown_deck';
    public const UNKNOWN_SESSION = 'unknown_session';
    public const UNKNOWN_SNAPSHOT = 'unknown_snapshot';
    public const DECISION_NOT_REACHED = 'decision_not_reached';
    public const STEP_CEILING = 'step_ceiling';
    public const UNSEEDED_STATE = 'unseeded_state';
    public const CLOCK_NOT_DECLARABLE = 'clock_not_declarable';

    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    public static function unknownGame(string $slug): self
    {
        return new self(self::UNKNOWN_GAME, sprintf('No game "%s" in the database.', $slug));
    }

    public static function unknownDeck(string $name): self
    {
        return new self(self::UNKNOWN_DECK, sprintf('No Riftbound deck named "%s" in the database.', $name));
    }

    public static function unknownSession(int $session): self
    {
        return new self(self::UNKNOWN_SESSION, sprintf('No game session %d in the database.', $session));
    }

    public static function unknownSnapshot(int $session, int $rank): self
    {
        return new self(
            self::UNKNOWN_SNAPSHOT,
            sprintf('Game session %d has no snapshot at rank %d.', $session, $rank),
        );
    }

    /**
     * @param list<string> $firstActions la première action de chaque ligne, dans l'ordre du scénario
     */
    public static function decisionNotReached(string $slug, int $seat, array $firstActions, int $steps): self
    {
        return new self(self::DECISION_NOT_REACHED, sprintf(
            'Scenario "%s": after %d steps the game stopped without seat %d being offered all of %s.',
            $slug,
            $steps,
            $seat,
            implode(', ', $firstActions),
        ));
    }

    public static function stepCeiling(string $slug, int $steps): self
    {
        return new self(self::STEP_CEILING, sprintf(
            'Scenario "%s": %d steps without reaching the decision — an engine going round in circles.',
            $slug,
            $steps,
        ));
    }

    /**
     * Un état gelé sans graine entière : ses tirages venaient d'une source déclarée qu'un état ne porte pas
     * (`Boardgame::fromArray()` `#reprendre-une-partie-declaree`), donc la partie ne se reprend pas depuis lui.
     */
    public static function unseededState(string $slug): self
    {
        return new self(self::UNSEEDED_STATE, sprintf(
            'Scenario "%s": the frozen state has no seed, its draws came from a declared source it does not hold.',
            $slug,
        ));
    }

    /**
     * L'option `clock` d'un scénario (task 3.3) que la position montée ne peut pas recevoir : un tour déjà fini, ou un
     * état gelé dont l'horloge est déjà déclarée — le temps ne se déclare qu'une fois.
     */
    public static function clockNotDeclarable(string $slug, string $reason): self
    {
        return new self(self::CLOCK_NOT_DECLARABLE, sprintf(
            'Scenario "%s": its clock cannot be declared on the mounted position — %s',
            $slug,
            $reason,
        ));
    }
}
