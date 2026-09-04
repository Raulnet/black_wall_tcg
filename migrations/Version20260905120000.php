<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `domain` apprend son RANG D'AFFICHAGE — `position` (task-67).
 *
 * Les domaines sortaient de la base par ordre alphabétique (Body, Calm, Chaos, Fury, Mind,
 * Order), là où Riftbound les énumère **Fury, Calm, Mind, Body, Chaos, Order** (164.1). Ce
 * n'est pas un goût : c'est l'ordre du règlement, et il vaut pour tout écran qui liste les
 * six valeurs — le filtre de `/cards` comme le deckbuilder.
 *
 * **Une colonne, et pas un tri codé dans le Core** (⚖️ n°2 de la task-67, tranché par Fable) :
 * `src/Core/` ne doit nommer aucun domaine d'aucun jeu, or un `ORDER BY CASE WHEN
 * origin_id = 'fury'…` y écrirait les six d'un seul. La troisième forme — un ordre recopié
 * dans chaque gabarit — se serait oubliée au premier écran suivant. C'est exactement la
 * stance de `game_rules.position` (`.agent/database.md` : « *la numérotation ne trie pas,
 * l'ordre du document, si* »).
 *
 * **Écrite par l'importeur du plugin**, donc entièrement DÉRIVÉE — l'inverse de `cards.banned`
 * (saisi à la main, qu'aucun import ne doit toucher) : l'import de cartes la réécrit à chaque
 * passage depuis une liste fermée, et un `make db` la remplit sans rien de plus.
 *
 * **Nullable, et le `null` est une réponse** : « ce domaine n'a pas de rang dans ce jeu ».
 * `colorless` est ce cas — la 163.1.a l'appelle « *no domain* » et la 164.1 ne l'énumère pas —
 * et il se trie en dernier, ce que `DomainRepository::findAllOrdered()` porte.
 */
final class Version20260905120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'domain carries position: the display rank its game enumerates (Riftbound: 164.1)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE domain ADD position INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE domain DROP position');
    }
}
