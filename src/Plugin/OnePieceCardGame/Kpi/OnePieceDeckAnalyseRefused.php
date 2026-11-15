<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * A deck {@see OnePieceDeckAnalyse} does not analyse — one-piece E3/3.1: a population refusal (⚖️ E3-7), or a
 * parameter the analysis does not read.
 *
 * A `\RuntimeException` on purpose: `app:deck:analyse` reports and skips a deck whose analyser throws one, and names
 * no plugin exception to do so. {@see OnePiecePopulationRefused} is a `\DomainException` (a `\LogicException`), which
 * the command would let through and abort the batch on — so the analyser wraps it here, the closed reason kept on
 * the previous exception.
 */
final class OnePieceDeckAnalyseRefused extends \RuntimeException
{
    public static function population(OnePiecePopulationRefused $refusal): self
    {
        return new self($refusal->getMessage(), 0, $refusal);
    }

    public static function parameter(string $message): self
    {
        return new self($message);
    }
}
