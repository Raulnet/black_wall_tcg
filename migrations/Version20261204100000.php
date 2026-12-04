<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `game_rules.heading` (cyberpunk E0/3.1, ADR 0531): the unnumbered table-of-contents title a rule is printed under.
 *
 * Nullable and filled by nothing here: it runs on a base that already holds three rulebooks, whose parsers print no
 * such title, so every existing row keeps `NULL` — the answer their next import writes too. Only a reference import
 * writes the column, like the rest of the structure.
 */
final class Version20261204100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'game_rules.heading: the unnumbered table-of-contents title a rule is printed under, nullable';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_rules ADD heading VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_rules DROP heading');
    }
}
