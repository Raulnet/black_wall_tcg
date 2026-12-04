<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `game_rules.heading_refs` (cyberpunk E0/4.1, ADR 0535): the unnumbered table-of-contents titles a rule cites.
 *
 * Nullable and filled by nothing here: it runs on a base that already holds rulebooks, none of whose citations name
 * such a title, so every existing row keeps `NULL` — what its next import writes too. Only a reference import writes
 * the column, like `outgoing_refs`.
 */
final class Version20261204110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'game_rules.heading_refs: the unnumbered table-of-contents titles a rule cites, nullable';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_rules ADD heading_refs JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_rules DROP heading_refs');
    }
}
