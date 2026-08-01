<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.opening_hand_keep`: the mulligan decision of rule 117, on the half of
 * it that is derivable — does the four-card opening hand hold at least one card its turn-1
 * runes can pay for, and what does swapping 1 or 2 cards buy.
 *
 * A column of its own rather than a field inside `mulligan_gain`: that payload is keyed by
 * card and answers "what does a mulligan buy me *towards this card*", while this one is a
 * single verdict on the hand as a whole. Merging them would key a deck-level number by card.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260802161000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.opening_hand_keep';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD opening_hand_keep JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN opening_hand_keep DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP opening_hand_keep');
    }
}
