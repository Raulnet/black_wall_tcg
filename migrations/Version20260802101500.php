<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.playability`: per card and per turn, the probability of both holding
 * the card and being able to pay for it.
 *
 * It is the join the other payloads left open — the cumulative draw KPI answers "is it in
 * my hand", the rune consistency KPI answers "do I have that Domain", and nothing
 * multiplied them (see `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md#kpi-10`). A separate column rather than a
 * field folded into an existing payload: it is keyed by card like the draw KPI but carries
 * the rune deck's contribution too, and merging it would make either payload lie about
 * which population it was drawn from.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them. The same call also rewrites `screw_risk`, whose shape changed in this batch
 * (`playableCopies` became an expectation, `championPlayable` became `championProbability`)
 * — no data migration is written for it because a stored analysis is a cache of a pure
 * computation, never a source of truth.
 */
final class Version20260802101500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.playability';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD playability JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN playability DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP playability');
    }
}
