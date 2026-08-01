<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.deck_exhaustion`: how much of the drawable pile is left turn by turn,
 * and the turn past which the other columns of the row stop describing the deck.
 *
 * It is the validity bound of the whole analysis rather than one more measurement — once
 * `cardsSeen` reaches `mainDeckSize`, rule 431.2 recycles the trash into the Main Deck and
 * every other payload is answering about a population that no longer exists. Its own column
 * because it qualifies the others: folding it into one of them would make that payload the
 * arbiter of the rest.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260802231500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.deck_exhaustion';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD deck_exhaustion JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN deck_exhaustion DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP deck_exhaustion');
    }
}
