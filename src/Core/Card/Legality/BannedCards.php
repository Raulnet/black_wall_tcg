<?php

declare(strict_types=1);

namespace App\Core\Card\Legality;

use App\Core\Card\Entity\Card;

/**
 * The banlist a legality question was answered against, carried with the answer.
 *
 * It exists so no caller can report "3 banned copies" without being able to say *banned
 * where*. That was the honest gap `RiftboundPermissionKpi::legality()` reported as
 * `format => null`: the number was right and unattributable, which for a banlist is barely
 * more useful than no number — a card banned in one format is routinely legal in another.
 *
 * `$format` stays nullable, and that nullability is the whole point rather than an oversight:
 * `null` means the answer came from the `Card::$banned` flag, which names no format and never
 * could. A caller printing "banned in %s" must therefore handle the case where there is no
 * `%s`, instead of inventing a plausible format name for it.
 */
final readonly class BannedCards
{
    public const SOURCE_TABLE = 'card_legality';

    public const SOURCE_FLAG = 'card_flag';

    /**
     * @param array<int, true> $cardIds keyed by card id when the answer comes from the table
     */
    public function __construct(
        public ?string $format,
        public string $source,
        private array $cardIds = [],
    ) {
    }

    public function isBanned(Card $card): bool
    {
        if ($this->source === self::SOURCE_FLAG) {
            return $card->isBanned();
        }

        $id = $card->getId();

        return $id !== null && isset($this->cardIds[$id]);
    }

    /**
     * Whether this answer is attributable to a named format. `false` is not a failure — it is
     * the state of a project that has one banlist and has never had to name it.
     */
    public function isFormatKnown(): bool
    {
        return $this->format !== null;
    }
}
