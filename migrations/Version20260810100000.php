<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajoute `game_session_seats.user_id` : **qui** tient un siège humain.
 *
 * `controller` disait qu'un humain décide, jamais lequel. La distinction n'est pas cosmétique :
 * `game_sessions.winner_index` est un index et non un `User` précisément parce qu'un siège CPU
 * n'a pas de ligne dans `user`, donc « quelles sont mes parties ? » ne se répond que depuis les
 * sièges. C'est le critère `?user=` de `/sessions`.
 *
 * **`NULL` et pas `NOT NULL`, y compris pour un siège humain.** Trois cas la laissent vide et
 * tous sont légitimes : un siège CPU (la question ne se pose pas), une partie montée par
 * `{jeu}:game:init` (une ligne de commande n'authentifie personne), et un joueur supprimé après
 * coup. La contrainte « un siège humain a un utilisateur » existe bel et bien, mais elle vit sur
 * le chemin HTTP, seul à disposer d'une identité — l'écrire ici interdirait la commande, donc
 * toute la simulation.
 *
 * `ON DELETE SET NULL`, même contrat que `deck_id` sur cette table : une partie jouée survit à la
 * suppression de ce qui l'a produite. Le snapshot reste autonome, il n'a jamais eu besoin ni du
 * deck ni du compte.
 *
 * Aucune donnée existante n'est rétro-remplie : les parties déjà en base viennent de la commande
 * ou d'une route anonyme, et leur attribuer un joueur serait inventer un fait.
 *
 * Écrite à la main depuis `doctrine:schema:update --dump-sql`, comme le reste de ce dossier.
 */
final class Version20260810100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds game_session_seats.user_id: which account holds a human seat';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_session_seats ADD user_id INT DEFAULT NULL');
        $this->addSql(
            'ALTER TABLE game_session_seats ADD CONSTRAINT FK_CE7B73EDA76ED395 '
            . 'FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE',
        );
        $this->addSql('CREATE INDEX IDX_CE7B73EDA76ED395 ON game_session_seats (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_session_seats DROP CONSTRAINT FK_CE7B73EDA76ED395');
        $this->addSql('DROP INDEX IDX_CE7B73EDA76ED395');
        $this->addSql('ALTER TABLE game_session_seats DROP user_id');
    }
}
