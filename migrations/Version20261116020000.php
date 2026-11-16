<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `card_one_piece` porte la face anglaise de chaque carte — nom, types, texte, texte de `[Trigger]` — ADR 0208,
 * one-piece E4/1.1.
 *
 * Quatre colonnes nullables sur la ligne de la carte, sans défaut : une ligne déjà importée n'a pas de face tant que
 * l'importeur (normalisé 1.6) ne l'a pas réécrite, et `null` y dit « non lue », jamais une copie du français.
 *
 * Le diff généré portait aussi `COMMENT ON COLUMN deck.updated_at IS ''`, la dérive antérieure déjà relevée par
 * d'autres tasks : elle est **retirée**, elle n'appartient pas à cette task.
 */
final class Version20261116020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'card_one_piece carries the English face of each card (ADR 0208)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_one_piece ADD english_name VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE card_one_piece ADD english_types JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE card_one_piece ADD english_text TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE card_one_piece ADD english_trigger_text TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_one_piece DROP english_name');
        $this->addSql('ALTER TABLE card_one_piece DROP english_types');
        $this->addSql('ALTER TABLE card_one_piece DROP english_text');
        $this->addSql('ALTER TABLE card_one_piece DROP english_trigger_text');
    }
}
