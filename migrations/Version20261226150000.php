<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `simulation_campaigns.scenario` — l'étiquette des campagnes qui vont ensemble, opaque au Core (cyberpunk E16/5.3,
 * ADR 0910). `null` pour celles déjà stockées : chacune est son propre scénario.
 */
final class Version20261226150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'simulation_campaigns.scenario: the label shared by the campaigns of one scenario';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE simulation_campaigns ADD scenario VARCHAR(64) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE simulation_campaigns DROP scenario');
    }
}
