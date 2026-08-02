<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.power_balance`: Energy against Power, i.e. in which of the two
 * currencies the deck asks to be paid.
 *
 * They are not interchangeable. Energy exhausts a rune, which readies again next turn.
 * Power recycles it to the bottom of the Rune Deck, so the board shrinks until it is
 * channelled back. Every other column reads the two as one number — `cost_curve`,
 * `rune_economy`, `playability` all go through `getConvertedCost()` — and this is the only
 * one where the distinction is the answer.
 *
 * Its own column rather than a field of `domain_balance`, although both read the same Power
 * total: that one splits it by colour and matches it against the rune split ("which runes"),
 * this one compares it to the rate runes come back ("how fast they are lost").
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260803160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.power_balance';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD power_balance JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN power_balance DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP power_balance');
    }
}
