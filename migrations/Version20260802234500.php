<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.draw_potential`: the extra draw a deck supplies on its own, derived from
 * the generated CardAst rather than assumed.
 *
 * Its own column rather than a field inside `parameters`, deliberately: `parameters` holds the
 * *hypotheses* an analysis ran under, and this is a *measurement*. Folding a derived value in
 * there would make the two indistinguishable on read, and the whole point of this payload is
 * that it is the part of `extraDrawsByTurn` nobody had to guess.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260802234500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.draw_potential';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD draw_potential JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN draw_potential DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP draw_potential');
    }
}
