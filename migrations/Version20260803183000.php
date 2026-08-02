<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.board_pressure` and `deck_analyse.battlefield_selection`: the first two
 * columns that read the **board** rather than the hand.
 *
 * Everything stored so far answers a question about resources — what is drawn, what can be
 * paid for, how fast. None of it touched what the game is won with: points come from
 * conquering or holding Battlefields, and control of one is settled on summed Might. So
 * `card_riftbound.might`, printed on 630 cards, was the last numeric field of the entity no
 * analysis read, and the `battlefield` section of a deck list was the last section nothing
 * looked at — the sideboard having stopped being one a migration ago.
 *
 * Two columns rather than one because they are not the same kind of answer: one is a
 * distribution over the deck's units, the other a flat one-in-three weight over three cards
 * that never enter a pile. Merging them would put a lottery inside a curve.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260803183000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.board_pressure and deck_analyse.battlefield_selection';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD board_pressure JSON DEFAULT '{}' NOT NULL");
        $this->addSql("ALTER TABLE deck_analyse ADD battlefield_selection JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN board_pressure DROP DEFAULT');
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN battlefield_selection DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP board_pressure');
        $this->addSql('ALTER TABLE deck_analyse DROP battlefield_selection');
    }
}
