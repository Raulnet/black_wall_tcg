<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Entity;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use PHPUnit\Framework\TestCase;

/**
 * `Card` is a CTI root holding only what every game shares, and it is almost pure
 * getters/setters — nothing worth asserting. `banned` is the exception, for one reason:
 * it is the only field on this entity that **no importer writes**.
 *
 * The source card data carries no legality information at all (verified: 0 of the 1181
 * cards), so the flag is curated by hand. Meanwhile `riftbound:game:create` is idempotent
 * and re-run routinely — it re-touched all 1181 rows the last time it ran. If that importer
 * ever started writing this column, every ban would be silently reset on the next import,
 * and nothing else in the suite would notice.
 */
final class CardTest extends TestCase
{
    /** A card is playable until someone says otherwise — never the other way round. */
    public function test_a_card_is_not_banned_by_default(): void
    {
        self::assertFalse((new CardRiftbound())->isBanned());
    }

    public function test_the_ban_flag_is_settable_both_ways(): void
    {
        $card = new CardRiftbound();

        self::assertTrue($card->setBanned(true)->isBanned());
        self::assertFalse($card->setBanned(false)->isBanned());
    }

    /**
     * The guard that actually protects a curated ban: the card importer must never assign
     * this column. Asserted on the source rather than through a run, because reproducing it
     * for real needs a database and the whole 1181-card corpus — and because what we want to
     * forbid is the *line of code*, which is exactly what this reads.
     *
     * If this fails, the fix is not to update the test: it is to take `setBanned` back out of
     * the importer and store the banlist wherever it can survive a re-import.
     */
    public function test_the_card_importer_never_writes_the_ban_flag(): void
    {
        $importer = file_get_contents(
            \dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Service/CardImport/RiftboundCardImporter.php',
        );

        self::assertIsString($importer);
        self::assertStringNotContainsString(
            'setBanned',
            $importer,
            'The importer must not touch `banned`: it is hand-curated and the import is idempotent.',
        );
    }
}
