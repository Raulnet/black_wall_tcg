<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;

/**
 * A class whose Cyberpunk sessions are played by the PHP engine — cyberpunk E12/5.1: `rust` is the default since, so
 * the tests that prove the PHP path say `php`. They leave with it at E12/5.3.
 *
 * The hook runs BEFORE `setUp()`: a subclass that uses {@see SessionsPlayedByRust} sets `rust` over it, then gives
 * `php` back, and this trait gives back what the process had.
 */
trait SessionsPlayedByPhp
{
    /** @var array{mixed, mixed} */
    private array $settingBeforePhp;

    #[Before]
    protected function playOnPhp(): void
    {
        $this->settingBeforePhp = SessionEngineSetting::read();
        SessionEngineSetting::set(CyberpunkSessionMotor::Php);
    }

    #[After]
    protected function restoreTheSetting(): void
    {
        SessionEngineSetting::restore($this->settingBeforePhp);
    }
}
