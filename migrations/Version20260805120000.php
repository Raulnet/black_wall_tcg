<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.point_scoring` — KPI 26.
 *
 * Twenty-five payloads measured what the deck draws, pays for and puts in front of a
 * Battlefield, all of them assuming the points come from standing there: the game ends on a
 * Victory Score of 8 (rule 194.3) and points are scored by conquering or holding (469.2).
 * Twenty-two corpus cards score a point **directly** and nothing read them, so the one route
 * to victory that does not go through a body on a Battlefield was invisible.
 *
 * The column separates what looks alike: a point behind "when I conquer" is a bonus on the
 * normal route, while `Renata Glasc` buys one with 4 Energy, 4 Mind runes and an exhaust, and
 * `Bottled Constellation` kills three friendlies at the start of a Main Phase. Only the second
 * kind counts in `offBattlefieldCopies`, and the split is grounded in the Scoring events of
 * the rules rather than in a reading of the card.
 *
 * Three sections are read at once for the first time — main deck, Chosen Champion and
 * Battlefield — because a point is worth the same wherever it comes from while the certainty
 * of reaching it is not: drawn copies get the usual `byTurn` pair, the Champion is guaranteed
 * (103.2.a.1), and a Battlefield is the one-in-three setup draw of rule 485.5.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them. They keep their `algorithm_version` — those rows were produced by `1.1`, this
 * payload arrives with `2.0`, whose major digit is for the `draw_potential` correction
 * shipped with it rather than for this addition.
 */
final class Version20260805120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.point_scoring (KPI 26)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD point_scoring JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN point_scoring DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP point_scoring');
    }
}
