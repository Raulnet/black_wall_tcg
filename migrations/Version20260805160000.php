<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Makes a deck writable: `deck.revision`, `deck.updated_at`, `deck.imported`.
 *
 * The deck builder persists on every click rather than behind a Save button, and three
 * things that a read-only deck never needed become load-bearing at once.
 *
 * **`revision`** is the concurrency token. Two tabs open on the same deck is not a corner
 * case — it is how anyone compares two versions — and without a token the second tab's write
 * silently overwrites the first's. The client sends it back in `If-Match`; a mismatch is a
 * `409` carrying the real state, so the losing tab re-synchronises instead of diverging.
 * It starts at 1 rather than 0 so that "no revision yet" and "revision 0" cannot be confused
 * over the wire, where a missing header and a zero look alike.
 *
 * **`updated_at`** is nullable on purpose: the sixteen rows already in the table were written
 * by the importer, and no timestamp we could invent for them would be true. Null reads as
 * "never edited here", which is exactly what they are.
 *
 * **`imported`** is the one that prevents data loss. `riftbound:decks:import` matches a deck
 * by (game, name) and rewrites its lines, and `make db` runs it every time. Without this
 * flag, a player who names their deck like a preconstructed one — or simply edits one — has
 * their work silently reverted on the next reset, with no conflict and nothing in the diff.
 * The importer now only ever matches its own rows, and the builder refuses to write to them.
 *
 * Existing rows are therefore backfilled to `true`: every deck in the table today came from
 * `Resources/Decks/*.txt`, and marking them as user decks would hand sixteen files' worth of
 * generated data to the first person who opens one.
 */
final class Version20260805160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds deck.revision, deck.updated_at and deck.imported for the deck builder';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck ADD revision INT DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE deck ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE deck ADD imported BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('COMMENT ON COLUMN deck.updated_at IS \'(DC2Type:datetime_immutable)\'');

        // Everything already in the table is a preconstructed list — see the class docblock.
        $this->addSql('UPDATE deck SET imported = true');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck DROP revision');
        $this->addSql('ALTER TABLE deck DROP updated_at');
        $this->addSql('ALTER TABLE deck DROP imported');
    }
}
