<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.removal_density`, `deck_analyse.token_pressure` and
 * `deck_analyse.legality`.
 *
 * The previous batch closed the keyword blind spot; this one closes the **effect** blind
 * spot. Twenty-two payloads read the printed card row, the keyword vocabulary and the draw
 * effects of the AST — and nothing at all read the effects that decide a board:
 *
 * - `removal_density` — `kill`, `deal_damage` and `stun` aimed at something that is not
 *   friendly. 94 corpus cards deal damage, 42 kill, 27 stun, and no analysis knew. It is the
 *   third side of a triangle whose other two existed: `board_pressure` says what the deck can
 *   put in front of a Battlefield, `interaction_speed` when it may act, neither says what it
 *   can do. `banish` was measured and deliberately left out — twelve of the thirteen cards
 *   carrying it banish themselves or dig their own deck;
 * - `token_pressure` — the bodies that are never drawn. 92 corpus cards create a token,
 *   55 of them with a printed Might, and `board_pressure` sums main deck *cards* only. A
 *   token is in no pile, so the whole draw family is blind to it by construction;
 * - `legality` — `cards.banned` was the last column of that table no analysis read, and the
 *   only one no importer writes: it is entered by hand and survives the reimports that
 *   overwrite everything else. A hand-maintained field read by nothing is a field that rots.
 *
 * Three columns rather than one because they are three different kinds of answer — a
 * probability over the main deck, a correction to a sum, and a legality diagnostic.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them. Those rows keep their `algorithm_version`, which is precisely what that column
 * is for: they were produced by `1.0`, these three payloads arrive with `1.1`.
 */
final class Version20260804140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.removal_density, token_pressure and legality';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD removal_density JSON DEFAULT '{}' NOT NULL");
        $this->addSql("ALTER TABLE deck_analyse ADD token_pressure JSON DEFAULT '{}' NOT NULL");
        $this->addSql("ALTER TABLE deck_analyse ADD legality JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN removal_density DROP DEFAULT');
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN token_pressure DROP DEFAULT');
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN legality DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP removal_density');
        $this->addSql('ALTER TABLE deck_analyse DROP token_pressure');
        $this->addSql('ALTER TABLE deck_analyse DROP legality');
    }
}
