<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `simulation_campaigns.progress`, les parties finies d'une campagne en cours, et `progress_at`, quand le processus qui la
 * joue l'a écrit (cyberpunk E14/5.3). `null` pour celles déjà stockées, et pour toute campagne qui n'est plus en cours.
 */
final class Version20261227100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'simulation_campaigns.progress and progress_at: the games finished by a running campaign, and since when';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE simulation_campaigns ADD progress INT DEFAULT NULL');
        $this->addSql('ALTER TABLE simulation_campaigns ADD progress_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE simulation_campaigns DROP progress');
        $this->addSql('ALTER TABLE simulation_campaigns DROP progress_at');
    }
}
