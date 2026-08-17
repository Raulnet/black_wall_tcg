<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Entity;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * `Card` is a CTI root holding only what every game shares, and it is almost pure
 * getters/setters — nothing worth asserting. `banned` and `foil` are the exceptions, for one
 * reason: they are the only fields on this entity that **no importer writes**.
 *
 * The source card data carries neither legality (verified: 0 of the 1181 cards) nor any
 * finish field (0 cards carry `foil`, `variant`, `finish` or `treatment`), so both flags are
 * curated by hand. Meanwhile `riftbound:game:create` is idempotent and re-run routinely — it
 * re-touched all 1181 rows the last time it ran. If that importer ever started writing either
 * column, every ban and every declared foil would be silently reset on the next import, and
 * nothing else in the suite would notice.
 */
#[Group('entity')]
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

    /** A printing is plain until someone declares it foil — the flag is never inferred. */
    public function test_a_card_is_not_foil_by_default(): void
    {
        self::assertFalse((new CardRiftbound())->isFoil());
    }

    public function test_the_foil_flag_is_settable_both_ways(): void
    {
        $card = new CardRiftbound();

        self::assertTrue($card->setFoil(true)->isFoil());
        self::assertFalse($card->setFoil(false)->isFoil());
    }

    /**
     * The guard that actually protects a curated flag: the card importer must never assign
     * these columns. Asserted on the source rather than through a run, because reproducing it
     * for real needs a database and the whole 1181-card corpus — and because what we want to
     * forbid is the *line of code*, which is exactly what this reads.
     *
     * If this fails, the fix is not to update the test: it is to take the setter back out of
     * the importer and store the curated data wherever it can survive a re-import.
     */
    #[DataProvider('curatedFlagSetters')]
    public function test_the_card_importer_never_writes_a_curated_flag(string $setter): void
    {
        $importer = file_get_contents(
            \dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Service/CardImport/RiftboundCardImporter.php',
        );

        self::assertIsString($importer);
        self::assertStringNotContainsString(
            $setter,
            $importer,
            \sprintf(
                'The importer must not call %s: the flag is hand-curated and the import is idempotent.',
                $setter,
            ),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function curatedFlagSetters(): iterable
    {
        yield 'banned' => ['setBanned'];
        yield 'foil' => ['setFoil'];
    }
}
