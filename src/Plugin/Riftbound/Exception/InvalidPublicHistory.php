<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * **Un historique public qui ne tient pas** — refusé à la construction de
 * {@see \App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory} ou de
 * {@see \App\Plugin\Riftbound\Game\Decision\Belief\PublicStep}, ou par sa troncature (task 1.14).
 *
 * `$refusal` est l'une des constantes de cette classe : un vocabulaire fermé, que les tests et la fabrique de la
 * task 3.7 lisent plutôt que le message. `$rank` porte le rang fautif quand le refus en a un.
 */
final class InvalidPublicHistory extends RuntimeException
{
    public const EMPTY = 'empty';
    public const NEGATIVE_RANK = 'negative_rank';
    public const DUPLICATE_RANK = 'duplicate_rank';
    public const OUT_OF_ORDER = 'out_of_order';
    public const BEFORE_FIRST = 'before_first';

    private function __construct(string $message, public readonly string $refusal, public readonly ?int $rank = null)
    {
        parent::__construct($message);
    }

    public static function empty(int $seatIndex): self
    {
        return new self(
            sprintf('The public history of seat %d is empty: a seat has seen snapshot 0 at least.', $seatIndex),
            self::EMPTY,
        );
    }

    public static function negativeRank(int $rank): self
    {
        return new self(
            sprintf('A public step rank is a snapshot sequence, %d is below 0.', $rank),
            self::NEGATIVE_RANK,
            $rank,
        );
    }

    public static function duplicateRank(int $rank): self
    {
        return new self(
            sprintf('Two public steps share rank %d: one projection per snapshot.', $rank),
            self::DUPLICATE_RANK,
            $rank,
        );
    }

    public static function outOfOrder(int $rank, int $previous): self
    {
        return new self(
            sprintf('Public step rank %d follows rank %d: ranks must strictly increase.', $rank, $previous),
            self::OUT_OF_ORDER,
            $rank,
        );
    }

    public static function beforeFirst(int $rank, int $first): self
    {
        return new self(
            sprintf('Cannot truncate a public history to rank %d: its first step is rank %d.', $rank, $first),
            self::BEFORE_FIRST,
            $rank,
        );
    }
}
