<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `deck_analyse.payloads` — les KPI d'un jeu qui n'écrit pas les colonnes nommées de Riftbound, `identifiant de KPI →
 * payload`, opaques au Core — ADR 0205, one-piece E3/1.1.
 *
 * Une colonne, non nulle, défaut `{}` : les analyses déjà stockées sont toutes de Riftbound et n'ont rien à y mettre.
 *
 * Le diff généré portait aussi `COMMENT ON COLUMN deck.updated_at IS ''`, la dérive antérieure déjà relevée par
 * d'autres tasks : elle est **retirée**, elle n'appartient pas à cette task.
 */
final class Version20261115232655 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'deck_analyse carries the opaque KPI payloads of a game other than Riftbound (ADR 0205)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse ADD payloads JSON DEFAULT \'{}\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deck_analyse DROP payloads');
    }
}
