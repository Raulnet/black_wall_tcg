<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * One card of the normalized corpus that {@see OnePieceCardImporterValidator} cannot write (one-piece E1/3.1). It
 * never leaves the importer: {@see OnePieceCardImporter} turns it into a {@see CardRefusal} naming the field, the
 * value as found (JSON-encoded when it is not a string) and the reason, and the other cards are imported.
 */
final class OnePieceCardImporterRefusedCard extends \DomainException
{
    public function __construct(
        public readonly string $field,
        public readonly ?string $value,
        public readonly string $reason,
    ) {
        parent::__construct(\sprintf('%s « %s » : %s', $field, $value ?? 'null', $reason));
    }

    public static function of(string $field, mixed $value, string $reason): self
    {
        $printed = \is_string($value) || $value === null
            ? $value
            : (string) json_encode($value, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        return new self($field, $printed, $reason);
    }

    public function refusal(string $number): CardRefusal
    {
        return new CardRefusal($number, $this->field, $this->value, $this->reason);
    }
}
