<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Turns `deck_analyse` from one row per deck into a **version history**: adds `version`,
 * `algorithm_version` and `cards`, and drops the unique index that allowed a single
 * analysis per deck.
 *
 * The `OneToOne` was a known limit, not a simplification that held up: a deck is analysed
 * more than once, and the two cases that made it hurt are already in the codebase. Analysing
 * a post-sideboard deck overwrote the game 1 analysis, so the majority of a Best of 3 could
 * never be described; and when a KPI was added or a formula corrected, nothing recorded that
 * a stored number came from the older code. The three columns answer those in turn:
 *
 * - `version` — the sequence within one deck, starting at 1. Unique with `deck_id`, so a
 *   racing writer fails loudly instead of silently reusing a number;
 * - `algorithm_version` — the plugin's own version string, verbatim. It is what separates
 *   "this deck changed" from "the code changed" when two versions disagree;
 * - `cards` — the composition the KPI were computed on, section by section. A `Deck` is
 *   mutable and a stored analysis is not, so without it an old version becomes a set of
 *   numbers about a deck that no longer exists. It is also the only record that a run was
 *   made on a post-substitution deck.
 *
 * Existing rows keep their data and become version 1 of their deck. `algorithm_version` is
 * backfilled with `0` — deliberately *not* the current `1.0`: those rows were produced by
 * code that predates the field, and claiming otherwise would be the exact confusion the
 * column exists to prevent. `cards` is backfilled empty for the same reason — the
 * composition they described is not recoverable, and an empty snapshot says so.
 */
final class Version20260804090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Version the deck analyses: deck_analyse.version, algorithm_version and cards';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse ADD version INT DEFAULT 1 NOT NULL');
        $this->addSql("ALTER TABLE deck_analyse ADD algorithm_version VARCHAR(32) DEFAULT '0' NOT NULL");
        $this->addSql("ALTER TABLE deck_analyse ADD cards JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN version DROP DEFAULT');
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN algorithm_version DROP DEFAULT');
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN cards DROP DEFAULT');

        // The old one-analysis-per-deck guard, replaced by the per-version one. Its name is
        // the hash Doctrine generated for the `OneToOne` unique constraint; the plain index
        // that takes its place is the one a `ManyToOne` expects on its join column, and
        // `doctrine:schema:validate` fails without it.
        $this->addSql('DROP INDEX uniq_b1953902111948dc');
        $this->addSql('CREATE INDEX idx_b1953902111948dc ON deck_analyse (deck_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_deck_analyse_version ON deck_analyse (deck_id, version)');
    }

    public function down(Schema $schema): void
    {
        // Only version 1 can survive a rollback: the column that ordered the others is going
        // away, so anything above it is deleted rather than left to collide on the unique
        // index the OneToOne needs back.
        $this->addSql('DELETE FROM deck_analyse WHERE version > 1');
        $this->addSql('DROP INDEX uniq_deck_analyse_version');
        $this->addSql('DROP INDEX idx_b1953902111948dc');
        $this->addSql('ALTER TABLE deck_analyse DROP version');
        $this->addSql('ALTER TABLE deck_analyse DROP algorithm_version');
        $this->addSql('ALTER TABLE deck_analyse DROP cards');
        $this->addSql('CREATE UNIQUE INDEX uniq_b1953902111948dc ON deck_analyse (deck_id)');
    }
}
