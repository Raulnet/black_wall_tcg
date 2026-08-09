<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `card.foil`: the printing has a holographic finish.
 *
 * Sits on the CTI root next to `banned`, and shares its whole contract — hand-curated, never
 * written by an importer, defaulting to the harmless value. The source card data carries no
 * finish field (0 of 1181 cards), so `NOT NULL DEFAULT false` is the only honest backfill:
 * every existing row is declared plain, and a foil is something someone states.
 *
 * Nothing in the engine reads the column. It is presentation only, consumed by the card detail
 * view alone — no KPI, no analysis and no game state depends on it, so no baseline moves.
 *
 * Written by hand from `doctrine:schema:update --dump-sql`, like the rest of this directory.
 */
final class Version20260809180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds card.foil: the printing has a holographic finish (hand-curated, like banned)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card ADD foil BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card DROP foil');
    }
}
