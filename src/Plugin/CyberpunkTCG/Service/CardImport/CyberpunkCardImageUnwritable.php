<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * The image folder refuses a file: it cannot be created, or the bytes cannot be written whole. Its own class and not
 * a bare `\RuntimeException`, so the image pass and the commands can catch THIS and nothing a database would throw.
 * The next image would meet the same disk, so whoever catches it stops asking the source.
 */
final class CyberpunkCardImageUnwritable extends \RuntimeException
{
}
