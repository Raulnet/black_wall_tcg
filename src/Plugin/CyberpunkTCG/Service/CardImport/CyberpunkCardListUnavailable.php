<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * The card list did not answer what was asked. `$refused` says the source REFUSED (401, 403, 429): the harvest stops
 * there and does not insist — it is a third-party service, not the publisher.
 * `$status` is the HTTP status when it is neither a success nor a refusal (a deck deleted meanwhile: 404).
 */
final class CyberpunkCardListUnavailable extends \RuntimeException
{
    public function __construct(
        string $what,
        string $reason,
        public readonly bool $refused = false,
        public readonly ?int $status = null,
    ) {
        parent::__construct(\sprintf('%s : %s.', $what, $reason));
    }
}
