<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.cost_curve`: the deck's mana curve, and the expected composition of the
 * hand it produces.
 *
 * The curve has been promised by `.agent/ai.md` and `.agent/roadmap.md` since the project
 * started — `getConvertedCost(): int` exists on every card entity precisely so an analyser
 * could draw it (`.agent/plugin.md`) — and nothing ever computed it.
 *
 * Its own column rather than a field of `screw_risk`, although both read the cost: the screw
 * risk answers *whether* a turn is blank, this answers *what kind of hand* is held. Merging
 * them would let one question hide the other.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260803001500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.cost_curve';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD cost_curve JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN cost_curve DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP cost_curve');
    }
}
