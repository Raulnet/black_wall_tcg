<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds `deck_analyse.interaction_speed`, `deck_analyse.combat_modifiers` and
 * `deck_analyse.legend_profile`: the three columns that close the keyword blind spot.
 *
 * Twenty payloads read the printed card row and the generated AST, and out of a closed
 * vocabulary of 26 keywords exactly **one** — Flow — was ever consulted, by the usage bound
 * rather than by a KPI. The three columns here read the rest of it:
 *
 * - `interaction_speed` — the Permissive keywords (Action, Reaction), carried by 146 cards of
 *   the corpus. Every stored payload until now answered for a player acting on their own
 *   turn, so the interactive half of the game had no column at all;
 * - `combat_modifiers` — Assault and Shield, which add Might while attacking respectively
 *   defending. `board_pressure` declares Might the stat combat resolves on and then sums the
 *   *printed* value, so it understates every deck carrying them;
 * - `legend_profile` — the Champion Legend, the last thing a deck list carries that no
 *   analysis read. It dictates the Domain Identity every colour payload silently works inside,
 *   and it holds abilities available from turn one without ever being drawn.
 *
 * Three columns rather than one because they are three different kinds of answer — a
 * probability over the main deck, a correction to a sum, and a set of permissions — and the
 * split of `deck_analyse` has always been one payload per question.
 *
 * Existing rows are backfilled with an empty object; the next `DeckAnalyseService::analyse()`
 * fills them.
 */
final class Version20260803210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add deck_analyse.interaction_speed, combat_modifiers and legend_profile';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE deck_analyse ADD interaction_speed JSON DEFAULT '{}' NOT NULL");
        $this->addSql("ALTER TABLE deck_analyse ADD combat_modifiers JSON DEFAULT '{}' NOT NULL");
        $this->addSql("ALTER TABLE deck_analyse ADD legend_profile JSON DEFAULT '{}' NOT NULL");
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN interaction_speed DROP DEFAULT');
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN combat_modifiers DROP DEFAULT');
        $this->addSql('ALTER TABLE deck_analyse ALTER COLUMN legend_profile DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP interaction_speed');
        $this->addSql('ALTER TABLE deck_analyse DROP combat_modifiers');
        $this->addSql('ALTER TABLE deck_analyse DROP legend_profile');
    }
}
