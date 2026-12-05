<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `card_cyberpunk.legalities` (cyberpunk E4/3.1): the card's legality per format as the source gives it, read by the
 * deck checklist for rule 7.3.6 (`standard` by default, ADR 0563).
 *
 * Nullable and filled by nothing here: every existing row keeps `NULL` (« never derived ») until the next
 * `cyberpunk:cards:import` — which `cyberpunk:game:create`, hence `make db`, runs — writes it from the corpus. It is a
 * characteristic of the plugin, not the Core's hand-curated per-format list, which no import writes.
 */
final class Version20261205100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'card_cyberpunk: the source\'s legality per format, nullable JSON';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_cyberpunk ADD legalities JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_cyberpunk DROP legalities');
    }
}
