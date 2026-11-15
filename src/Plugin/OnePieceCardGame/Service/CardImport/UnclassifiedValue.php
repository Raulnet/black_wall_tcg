<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * A raw value the normalizer cannot classify (one-piece E1/2.1): it stops the normalization of ONE card, and
 * {@see OnePieceCardNormalizer} turns it into a {@see CardRefusal} naming the field and the value as printed. It never
 * leaves the normalizer: the rest of the corpus is still produced.
 */
final class UnclassifiedValue extends \DomainException
{
    public function __construct(
        public readonly string $field,
        public readonly ?string $value,
        public readonly string $reason,
    ) {
        parent::__construct(\sprintf('%s « %s » : %s', $field, $value ?? 'null', $reason));
    }
}
