<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

/** The PHP engine did not bring a game to its end (cyberpunk E12/3.1): the rank it stood at, and what it raised. */
final class PhpGameRaised extends \RuntimeException
{
    public function __construct(public readonly int $rank, \Throwable $raised)
    {
        parent::__construct(sprintf('%s : %s', $raised::class, $raised->getMessage()), 0, $raised);
    }
}
