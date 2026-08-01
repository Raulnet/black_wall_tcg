<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.max_uses`: how many times each card can be executed, as opposed to
 * how likely it is to be drawn.
 *
 * It gets its own column rather than joining the nine hypergeometric payloads because it
 * is not a probability — a card returned from the trash is played again without being
 * drawn again (see `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`). Existing rows are backfilled with an empty
 * object; the next `DeckAnalyseService::analyse()` fills them.
 */
final class Version20260801154500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.max_uses';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD max_uses JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN max_uses DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP max_uses');
    }
}
