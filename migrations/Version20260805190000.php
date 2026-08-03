<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.deck_revision` — which state of the deck a run measured.
 *
 * The entity already stores the composition and the parameters a run was computed with, so
 * a payload can be read back with its assumptions. What it could not say is **whether it is
 * still true**, and that is the one thing the deck builder has to show next to every number:
 * a figure nobody can date is worse than a missing figure (`getdesign.md` §6.1).
 *
 * `parameters` was the tempting place to put it and the wrong one: that column holds the
 * merged KPI assumptions the analyser itself produces — opening hand size, analysed turns,
 * rune split — and is overwritten from the analyser's result on every run. A deck revision
 * is not an assumption of the maths, it is the identity of the input.
 *
 * Nullable, and backfilled to nothing: the analyses already in the table were produced
 * before decks had revisions at all, so any number written here would be invented. Null
 * reads as "computed before this was tracked", which the builder shows as an undated
 * analysis rather than a fresh one.
 */
final class Version20260805190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds deck_analyse.deck_revision so freshness can be computed';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse ADD deck_revision INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP deck_revision');
    }
}
