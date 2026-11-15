<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * A deck {@see OnePieceDeckPopulation} cannot measure — one-piece E3/2.1.
 *
 * It carries its reason as a closed code ({@see OnePiecePopulationRefusal}) and the name of the deck it refused.
 */
final class OnePiecePopulationRefused extends \DomainException
{
    public function __construct(
        public readonly OnePiecePopulationRefusal $reason,
        string $message,
    ) {
        parent::__construct($message);
    }
}
