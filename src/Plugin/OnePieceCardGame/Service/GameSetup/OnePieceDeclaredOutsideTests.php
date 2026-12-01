<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

/**
 * A declared game asked for outside the `test` environment (one-piece E5/5.4, ADR 0495, point 3): no route, no
 * screen, no command of a running site starts one — the tool that records the fixtures of the e2e runs under
 * `APP_ENV=test`.
 */
final class OnePieceDeclaredOutsideTests extends \LogicException
{
    public function __construct(string $environment)
    {
        parent::__construct(sprintf(
            'A declared One Piece game starts in the `test` environment only; this one is `%s` (ADR 0495).',
            $environment,
        ));
    }
}
