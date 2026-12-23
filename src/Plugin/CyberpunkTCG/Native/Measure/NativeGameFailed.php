<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/** A game the native engine answered without playing it: refused, not migrated, rejected or failed. Never a number. */
final class NativeGameFailed extends \RuntimeException
{
}
