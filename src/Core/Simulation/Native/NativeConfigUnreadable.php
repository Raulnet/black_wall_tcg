<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/**
 * `native_config.json` est là et ne se lit pas : à corriger à la main, le service ne démarrerait pas dessus non
 * plus.
 */
final class NativeConfigUnreadable extends \RuntimeException
{
}
