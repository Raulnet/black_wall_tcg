<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `card_cyberpunk.ast_keywords`, `ast_genres`, `ast_verbs` (cyberpunk E2/5.1, ADR 0546): the AST facets `/cards`
 * filters on, the same on every printing of a card.
 *
 * Nullable and filled by nothing here: it runs on a base that already holds the corpus, every existing row keeps
 * `NULL` (« never derived ») until the next `cyberpunk:cards:import` — which `cyberpunk:game:create`, hence `make db`,
 * runs — writes the facets it compiles.
 */
final class Version20261204120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'card_cyberpunk: the AST facets of a card (keywords, ability genres, instruction verbs), nullable JSON';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_cyberpunk ADD ast_keywords JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE card_cyberpunk ADD ast_genres JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE card_cyberpunk ADD ast_verbs JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_cyberpunk DROP ast_keywords');
        $this->addSql('ALTER TABLE card_cyberpunk DROP ast_genres');
        $this->addSql('ALTER TABLE card_cyberpunk DROP ast_verbs');
    }
}
