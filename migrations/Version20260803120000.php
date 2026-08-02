<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.rune_economy`: the deck's speed, read as what it can spend against
 * what it has drawn.
 *
 * `.agent/ai.md` has listed "vitesse" in the deck profile since the start, beside the mana
 * curve and the dominant colours which now have their own columns. This is that axis — and
 * a turn rather than a 0-to-1 score, because no rule supplies a scale on which 0.7 would
 * mean anything.
 *
 * Its own column rather than a field of `cost_curve`, although both read
 * `getConvertedCost()`: the curve answers *what kind of hand* the deck produces, this one
 * answers *when the deck stops being resource-bound*. One is a distribution over costs, the
 * other a crossing of two cumulative series.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260803120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.rune_economy';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD rune_economy JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN rune_economy DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP rune_economy');
    }
}
