<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `classification.game_id` (cyberpunk E1/1.3, ADR 0512): the vocabulary of types, super types and tags becomes the
 * vocabulary OF A GAME, unique on `(game_id, category, origin_id)` instead of `(category, origin_id)`.
 *
 * **It runs on a base already imported** — Riftbound's vocabulary and links, One Piece's and Cyberpunk's cards (which
 * carry none). No game id is assumed: a row is attached to the game of the CARDS that carry it. Until now only the
 * Riftbound importer wrote this table, so a row carried by cards of two games cannot exist; the migration ABORTS if
 * it finds one rather than pick a game. A row no card carries (none on a base imported by `d054eb1d2`) is a Riftbound
 * term whose cards dropped it — the only writer was Riftbound's — so it is attached to the game whose slug is
 * `riftbound`, which keeps the deck builder that listed it unchanged; on a base without that game it is deleted,
 * since nothing points at it.
 *
 * `down()` is honest about what it loses: the old key cannot hold two games' rows of the same `(category, origin_id)`,
 * and only Riftbound wrote the vocabulary before this migration, so the rows of every other game are DELETED (their
 * links with them, `ON DELETE CASCADE`) before the column goes. The import of that earlier version does not write
 * them again.
 */
final class Version20261202150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'classification.game_id, from the cards carrying each row; unique (game_id, category, origin_id)';
    }

    public function preUp(Schema $schema): void
    {
        $shared = (int) $this->connection->fetchOne(<<<'SQL'
            SELECT count(*) FROM (
              SELECT cc.classification_id FROM card_classification cc JOIN card c ON c.id = cc.card_id
              GROUP BY cc.classification_id HAVING count(DISTINCT c.game_id) > 1
            ) shared
        SQL);
        $this->abortIf($shared > 0, sprintf('%d classification(s) carried by cards of several games.', $shared));
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE classification ADD game_id INT DEFAULT NULL');
        $this->addSql(<<<'SQL'
            UPDATE classification SET game_id = used.game_id
            FROM (
              SELECT cc.classification_id, min(c.game_id) AS game_id
              FROM card_classification cc JOIN card c ON c.id = cc.card_id
              GROUP BY cc.classification_id
            ) used
            WHERE classification.id = used.classification_id
        SQL);
        $this->addSql(<<<'SQL'
            UPDATE classification SET game_id = (SELECT id FROM game WHERE slug = 'riftbound')
            WHERE game_id IS NULL
        SQL);
        $this->addSql('DELETE FROM classification WHERE game_id IS NULL');
        $this->addSql('ALTER TABLE classification ALTER game_id SET NOT NULL');
        $this->addSql('DROP INDEX uniq_classification_category_origin_id');
        $this->addSql(<<<'SQL'
            ALTER TABLE classification ADD CONSTRAINT FK_456BD231E48FD905
              FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql('CREATE INDEX IDX_456BD231E48FD905 ON classification (game_id)');
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_classification_game_category_origin_id
              ON classification (game_id, category, origin_id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            DELETE FROM classification
            WHERE game_id NOT IN (SELECT id FROM game WHERE slug = 'riftbound')
        SQL);
        $this->addSql('DROP INDEX uniq_classification_game_category_origin_id');
        $this->addSql('DROP INDEX IDX_456BD231E48FD905');
        $this->addSql('ALTER TABLE classification DROP CONSTRAINT FK_456BD231E48FD905');
        $this->addSql('ALTER TABLE classification DROP game_id');
        $this->addSql(
            'CREATE UNIQUE INDEX uniq_classification_category_origin_id ON classification (category, origin_id)',
        );
    }
}
