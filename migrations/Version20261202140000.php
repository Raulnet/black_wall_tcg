<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `card_cyberpunk.printing_id` and `default_printing` (cyberpunk E1/1.2, ADR 0509, ADR 0510): the printing's id
 * leaves `card.origin_id`, which becomes its Set code and collection number, for a column of its own; the number
 * alone, `collector_number`, is indexed to filter by it.
 *
 * **It runs on a base that already carries the rows of 1.1**: until now `card.origin_id` held the printing's id, so it
 * is COPIED into the new column before the column is made `NOT NULL` — on an empty table the copy moves nothing.
 * `card.origin_id` itself is left as it is: the next import (`make db`, `cyberpunk:cards:import`) rewrites it to the
 * Set code and collection number and marks the default printings, keyed by the column this migration fills. `down()` puts the
 * printing's id back into `card.origin_id`, so 1.1's importer finds its rows again. The id is indexed, not unique:
 * it is unique within a game, and `game_id` is on `card`.
 */
final class Version20261202140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'card_cyberpunk: the printing id in its own column, the default printing marked, the number indexed';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_cyberpunk ADD printing_id VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE card_cyberpunk ADD default_printing BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('UPDATE card_cyberpunk SET printing_id = card.origin_id FROM card '
            . 'WHERE card.id = card_cyberpunk.id');
        $this->addSql('ALTER TABLE card_cyberpunk ALTER printing_id SET NOT NULL');
        $this->addSql('CREATE INDEX idx_card_cyberpunk_printing_id ON card_cyberpunk (printing_id)');
        $this->addSql('CREATE INDEX idx_card_cyberpunk_source_card_id ON card_cyberpunk (source_card_id)');
        $this->addSql('CREATE INDEX idx_card_cyberpunk_collector_number ON card_cyberpunk (collector_number)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE card SET origin_id = card_cyberpunk.printing_id FROM card_cyberpunk '
            . 'WHERE card.id = card_cyberpunk.id');
        $this->addSql('DROP INDEX idx_card_cyberpunk_collector_number');
        $this->addSql('DROP INDEX idx_card_cyberpunk_source_card_id');
        $this->addSql('DROP INDEX idx_card_cyberpunk_printing_id');
        $this->addSql('ALTER TABLE card_cyberpunk DROP default_printing');
        $this->addSql('ALTER TABLE card_cyberpunk DROP printing_id');
    }
}
