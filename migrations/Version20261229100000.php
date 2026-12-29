<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `cyberpunk_combo_performances` dit ce que compte chacune de ses lignes, `definition` — une chaîne ou une combo d'un
 * format d'avant —, et ce qui lie les cartes d'une chaîne, `links`, qui la nomme avec elles (cyberpunk E17/2.8, ADR 0936).
 * Une ligne déjà là vient d'une synthèse en `1.3` ou `2.0`, seuls formats indexés jusqu'ici : c'est une combo, sans lien.
 */
final class Version20261229100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'cyberpunk_combo_performances: what a line counts, and the links of a chain';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE cyberpunk_combo_performances ADD links TEXT DEFAULT '' NOT NULL");
        $this->addSql("ALTER TABLE cyberpunk_combo_performances ADD definition VARCHAR(5) DEFAULT 'combo' NOT NULL");
        $this->addSql('ALTER TABLE cyberpunk_combo_performances ALTER links DROP DEFAULT');
        $this->addSql('ALTER TABLE cyberpunk_combo_performances ALTER definition DROP DEFAULT');
        $this->addSql('DROP INDEX uniq_cyberpunk_combo_performance');
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_cyberpunk_combo_performance ON cyberpunk_combo_performances (
              campaign_id, seat, signature, rival_signature,
              position, definition, combo, links
            )
        SQL);
    }

    /** Les lignes des chaînes n'ont pas de place dans la table d'avant : elles se redérivent de leurs synthèses. */
    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM cyberpunk_combo_performances WHERE definition <> 'combo'");
        $this->addSql('DROP INDEX uniq_cyberpunk_combo_performance');
        $this->addSql('ALTER TABLE cyberpunk_combo_performances DROP links');
        $this->addSql('ALTER TABLE cyberpunk_combo_performances DROP definition');
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_cyberpunk_combo_performance ON cyberpunk_combo_performances (
              campaign_id, seat, signature, rival_signature,
              position, combo
            )
        SQL);
    }
}
