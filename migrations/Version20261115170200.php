<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `card_one_piece.language` — la langue du nom, du texte et des types d'une ligne — ADR 0200, one-piece E1/1.2.1.
 *
 * Une colonne, non nulle. Les lignes existantes viennent toutes de la liste française : la colonne est ajoutée avec
 * le défaut `fr` pour qu'elles le disent, puis le défaut est retiré — le mapping n'en déclare pas, et c'est
 * l'importeur qui écrit la langue de chaque ligne (`OnePieceCardLanguage`).
 *
 * Le diff généré portait aussi `COMMENT ON COLUMN deck.updated_at IS ''`, la dérive antérieure déjà relevée par
 * d'autres tasks : elle est **retirée**, elle n'appartient pas à cette task.
 */
final class Version20261115170200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'card_one_piece carries the language of its name, text and types (ADR 0200)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_one_piece ADD language VARCHAR(2) DEFAULT \'fr\' NOT NULL');
        $this->addSql('ALTER TABLE card_one_piece ALTER language DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_one_piece DROP language');
    }
}
