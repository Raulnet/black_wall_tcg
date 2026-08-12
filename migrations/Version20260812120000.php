<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `session_decisions` apprend à **nommer** le refus qu'elle consignait déjà.
 *
 * `refused_reason` porte la phrase de la règle, mot pour mot, et c'était tout ce qu'un refus
 * laissait derrière lui. Une phrase se lit mais ne se compte pas : elle cite l'action, le siège et
 * la carte, donc deux occurrences du même refus sont deux chaînes différentes. Et `rule` ne
 * discrimine pas — la 415.1 refuse aussi bien « déjà épuisée » que « déjà prête ». Il manquait
 * l'identifiant stable, et c'est cette colonne (`docs/tasks/task-01`).
 *
 * **Nullable, et rétroactivement nulle.** Une décision appliquée n'a pas de code, comme elle n'a
 * pas de raison — la colonne suit `refused_reason` exactement. Les refus déjà consignés, eux, ne
 * peuvent pas en recevoir un : les recoder après coup demanderait de deviner lequel depuis leur
 * phrase, ce qui est précisément l'opération que la colonne existe pour rendre inutile. Un ancien
 * refus reste donc lisible et non comptable, ce qui est la vérité de ce qui a été enregistré.
 *
 * `VARCHAR(64)` et pas `TEXT` : c'est un identifiant d'un vocabulaire fermé
 * (`Plugin\Riftbound\Game\RefusalCode`, quinze valeurs), pas une phrase — et le Core le stocke
 * sans le lire, comme `kind`, `rule` et `action_id`.
 */
final class Version20260812120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'session_decisions names its refusals: refused_code';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE session_decisions ADD refused_code VARCHAR(64) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE session_decisions DROP refused_code');
    }
}
