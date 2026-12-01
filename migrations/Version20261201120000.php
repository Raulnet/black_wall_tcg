<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `game_sessions.rng_seed` devient nullable (ADR 0495, one-piece E5/5.4) : `null` est une partie dont les tirages sont
 * déclarés et non tirés, que seul un plugin qui les déclare écrit (One Piece, environnement `test` seul). Aucune ligne
 * existante ne change : toutes portent une graine.
 */
final class Version20261201120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'game_sessions.rng_seed nullable: a session whose draws are declared has no seed (ADR 0495)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_sessions ALTER rng_seed DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_sessions ALTER rng_seed SET NOT NULL');
    }
}
