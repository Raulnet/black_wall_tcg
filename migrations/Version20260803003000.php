<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.domain_balance`: the deck's dominant colours, read as demand against
 * supply.
 *
 * `.agent/ai.md` has promised "couleurs dominantes" in the deck profile since the start, and
 * `rune_consistency_by_turn` only ever answered the supply half — what the rune deck holds.
 * This column adds what the main deck asks for, and the gap between the two.
 *
 * Its own column rather than a field of `rune_consistency_by_turn`: that payload is keyed by
 * Domain and answers a probability per turn, this one answers a static balance over the whole
 * deck. Sharing a key does not make them the same question.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260803003000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.domain_balance';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD domain_balance JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN domain_balance DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP domain_balance');
    }
}
