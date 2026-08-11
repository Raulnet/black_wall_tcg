<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `session_decisions` apprend à consigner un **refus**.
 *
 * Jusqu'ici une décision qu'une règle refusait ne laissait qu'un `422` : le journal ne racontait
 * que ce qui avait eu lieu, jamais ce qui avait été tenté. Un siège qui butte trois fois sur la
 * même règle est un défaut d'interface, et rien ne le disait.
 *
 * **`outcome` est rempli à `accepted` pour l'existant, et ce n'est pas un défaut de commodité** :
 * toutes les lignes déjà écrites sont des décisions appliquées, puisque rien ne consignait les
 * autres. Le `DEFAULT` sert à peupler la colonne puis est retiré — une valeur par défaut en base
 * laisserait un appelant futur oublier de la poser, alors que l'entité, elle, l'exige.
 *
 * `refused_reason` est en `TEXT` et pas en `VARCHAR` : c'est le message de la règle mot pour mot,
 * qui cite volontiers l'action et l'attente ; le numéro, lui, vit déjà dans `rule`.
 */
final class Version20260811191808 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'session_decisions records refusals: outcome + refused_reason';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE session_decisions ADD outcome VARCHAR(16) NOT NULL DEFAULT 'accepted'");
        $this->addSql('ALTER TABLE session_decisions ALTER COLUMN outcome DROP DEFAULT');
        $this->addSql('ALTER TABLE session_decisions ADD refused_reason TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE session_decisions DROP outcome');
        $this->addSql('ALTER TABLE session_decisions DROP refused_reason');
    }
}
