<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `game_snapshots` apprend à dire qu'un état en **recopie** un autre : `rolled_back_from`.
 *
 * C'est la colonne que le retour en arrière de la vue de partie écrit, et elle existe parce que
 * l'immuabilité d'un snapshot est absolue (`.agent/database.md`, décision task-08 « ne rien
 * élaguer »). « Reprendre au début du tour 4 » n'efface donc pas les états 5 à 12 : il en ajoute un
 * treizième dont le contenu est la copie du quatrième, et cette colonne est la seule chose qui
 * distingue ce treizième d'un état que la partie aurait atteint en jouant.
 *
 * **Nullable, et rétroactivement nulle**, comme `refused_code` avant elle et pour la même raison :
 * aucun état écrit jusqu'ici n'en recopie un autre — rien ne pouvait le faire — donc `NULL` y est
 * la vérité de ce qui a été enregistré et pas une valeur par défaut posée faute de mieux.
 *
 * Pas de clef étrangère vers `game_snapshots`, un simple entier : la colonne porte le **rang**
 * (`sequence`), qui est ce que `?sequence=N` et le journal manipulent, et non l'identifiant de
 * ligne. C'est le même choix que `session_decisions.sequence`, recopié pour survivre à une purge
 * d'états anciens — un retour doit rester lisible même si l'état qu'il cite a disparu.
 */
final class Version20260815120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'game_snapshots records the state a rollback copied: rolled_back_from';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_snapshots ADD rolled_back_from INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_snapshots DROP rolled_back_from');
    }
}
