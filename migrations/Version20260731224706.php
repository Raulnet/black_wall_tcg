<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `game.slug`, the stable plugin key (`riftbound`, `magic`...) the views use to pick
 * the game-specific templates.
 *
 * Added nullable and backfilled from the display name before being made NOT NULL, so an
 * already populated `game` table survives the migration. The backfill is only a default:
 * `riftbound:game:create` writes the authoritative slug on its next run.
 */
final class Version20260731224706 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add game.slug, backfilled from the game name';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD slug VARCHAR(64) DEFAULT NULL');
        $this->addSql(<<<'SQL'
            UPDATE game SET slug = LOWER(REPLACE(REPLACE(name, ' ', '_'), '-', '_')) WHERE slug IS NULL
        SQL);
        $this->addSql('ALTER TABLE game ALTER COLUMN slug SET NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_game_slug ON game (slug)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_game_slug');
        $this->addSql('ALTER TABLE game DROP slug');
    }
}
