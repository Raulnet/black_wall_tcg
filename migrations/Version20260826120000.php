<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `game` apprend **quelle révision de règlement la base sert** — `rules_version` (task-46).
 *
 * `{jeu}:rules:import` écrase `game_rules` sans mémoire : une base disait ce que les règles
 * **sont** et jamais quel document l'avait dit. Or un nouveau Set arrive avec un nouveau PDF, et
 * la question qu'on se posera ce jour-là — « *l'écran que je lis, il sert quelle version ?* » —
 * n'avait aucune ligne pour répondre.
 *
 * **Sur `game` et pas sur `game_rules`** (⚖️ n°1, option A, tranché par Raulnet le 2026-08-26) :
 * c'est une information par JEU. Une colonne sur la table des règles la recopierait 2 332 fois
 * et laisserait un import interrompu porter deux révisions à la fois, c'est-à-dire un état
 * qu'aucun document ne décrit. L'option B — une table `rulebook_versions` avec historique —
 * dépasse le besoin d'aujourd'hui et se rouvrira le jour où l'on voudra servir deux versions
 * (un mode « règles du Set précédent »).
 *
 * **Une chaîne de 64 et pas une date** : les trois règlements chargés écrivent la leur dans
 * trois formats — `2026-07-16` (Riftbound), `2026-08-02` (Cyberpunk), `June 19, 2026` (Magic) —
 * et rien ne calcule avec. Un type date aurait forcé l'import à deviner une locale pour rejeter
 * l'un des trois, sur une valeur qui n'est lue que pour être affichée.
 *
 * **Nullable et rétroactivement nulle**, la stance de `card_riftbound.might_bonus` : l'import est
 * idempotent et rejoué, donc un `make db` la remplit au passage suivant. Le `null` reste une
 * réponse légitime après coup — un jeu dont le document ne déclare aucune date, ce que le
 * règlement de tournoi fait déjà.
 */
final class Version20260826120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'game carries rules_version: which rulebook revision the database serves';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD rules_version VARCHAR(64) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game DROP rules_version');
    }
}
