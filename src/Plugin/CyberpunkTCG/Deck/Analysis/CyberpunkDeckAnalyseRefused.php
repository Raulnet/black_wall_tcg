<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

/**
 * A deck {@see CyberpunkDeckAnalyse} does not analyse — cyberpunk E5/3.1: a deck the population cannot read
 * ({@see CyberpunkUnreadableDeck}, ADR 0585), or a parameter the analysis does not read.
 *
 * A `\RuntimeException` on purpose: it is the path the Core gives a deck that cannot be analysed — `app:deck:analyse`
 * reports and skips a deck whose analyser throws one, and names no plugin exception to do so. The population's
 * refusal is a `\DomainException`, which the command would let through and abort the batch on: it is wrapped here,
 * its closed reason and count kept on the previous exception.
 */
final class CyberpunkDeckAnalyseRefused extends \RuntimeException
{
    public static function unreadable(CyberpunkUnreadableDeck $refusal): self
    {
        return new self($refusal->getMessage(), 0, $refusal);
    }

    public static function parameter(string $message): self
    {
        return new self($message);
    }

    /** The population's refusal this one wraps, or null for a refused parameter. */
    public function unreadableDeck(): ?CyberpunkUnreadableDeck
    {
        $previous = $this->getPrevious();

        return $previous instanceof CyberpunkUnreadableDeck ? $previous : null;
    }
}
