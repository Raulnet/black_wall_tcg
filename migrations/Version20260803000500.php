<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `card.banned`: the card is unusable in sanctioned play, still playable privately.
 *
 * On the CTI root rather than in `card_riftbound`, because every TCG has a banlist — it is
 * not a game-specific attribute (`.agent/database.md`).
 *
 * The default is `false` and it is **kept**, unlike the other JSON columns of this project
 * whose default is dropped after backfill: `banned` is curated by hand, so rows created by
 * the importer must land on "not banned" without the importer knowing the column exists.
 * That is also what makes the flag survive a re-import — `RiftboundCardImporter` writes a
 * closed list of fields that does not include this one.
 */
final class Version20260803000500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add card.banned';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card ADD banned BOOLEAN DEFAULT FALSE NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card DROP banned');
    }
}
