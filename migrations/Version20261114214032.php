<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `game` apprend **dans quelle langue le règlement servi fait foi** — `rules_locale` (one-piece E0/1.2,
 * ADR 0180).
 *
 * La jumelle de `rules_version` (Version20260826120000, ADR 0085) : une information par JEU, écrite par
 * l'import de la locale de référence et par lui seul. Un `VARCHAR(8)` comme `game_rule_texts.locale`,
 * dont elle nomme une valeur.
 *
 * **Nullable et rétroactivement nulle** : l'import est idempotent et rejoué, donc un `make db` la remplit
 * au passage suivant ; `null` reste la réponse d'un jeu qui n'a importé aucun règlement.
 *
 * Générée par `doctrine:migrations:diff`, puis réduite à cette seule colonne : le diff y ajoutait un
 * `COMMENT ON COLUMN deck.updated_at`, dérive de schéma antérieure qui n'appartient pas à cette task.
 */
final class Version20261114214032 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'game carries rules_locale: the reference locale of the rulebook the database serves';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD rules_locale VARCHAR(8) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game DROP rules_locale');
    }
}
