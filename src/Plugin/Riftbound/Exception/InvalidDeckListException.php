<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * Thrown when a `Resources/Decks/*.txt` deck list does not follow the expected shape
 * (unknown section header, malformed `<quantity> <card name>` line).
 */
final class InvalidDeckListException extends RuntimeException
{
}
