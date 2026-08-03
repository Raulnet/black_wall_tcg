<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.rune_potential` — KPI 27.
 *
 * The analysis had two ways of talking about the cards a deck draws off its own cards — a
 * caller input (`extraDrawsByTurn`) and a derived measurement (`draw_potential`) — and
 * **neither** for the resources it adds to its own Rune Pool. Channelling was modelled as a
 * flat 2 per turn (rule 315.3.b) and nothing else, while 42 corpus cards add Energy or Power
 * on top of it (166.1, 168): `Seal of Focus` exhausts for a Calm rune every turn it stands,
 * `Honeyfruit` for any colour, the Ornn legend for one earmarked at gear.
 *
 * The consequence was silent and systematic: a deck holding nine Seals read exactly like a
 * deck holding none, and every rune-gated answer understated it — `playability`,
 * `rune_economy`, `screw_risk`, and every `payable` of KPI 20, 23 and 26.
 *
 * The column carries two numbers rather than one because a repeatable source is a **rate**
 * (a permanent readies every Awaken Phase) and a spell is a **total**, and the Rune Pool
 * empties every turn (167) — so they are never summable.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them. They keep their `algorithm_version`: those rows were produced by `2.0`, this
 * payload arrives with `2.1`.
 */
final class Version20260805180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.rune_potential (KPI 27)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD rune_potential JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN rune_potential DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP rune_potential');
    }
}
