<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `card_riftbound` apprend les deux caractéristiques que la 150.2 donne aux Equipment :
 * `might_bonus` (règle 137) et `effect_text` (règle 136).
 *
 * Elles manquaient depuis le premier import, et ce n'était pas un oubli de schéma mais un
 * **oubli de lecture** : `RiftboundCardNormalizer` ne consultait ni `effect` ni `mightBonus`
 * dans la donnée source, si bien que les 40 Equipment du corpus n'existaient qu'à moitié — 32
 * Effect Texts absents sur 32, et 40 Might Bonus. La perte a été tarifée par la seconde
 * confrontation « dérivation contre guide »
 * (`document/deck-analyse/limits.md#derivation-contre-guide-azir`) : l'écouteur de la seule
 * chaîne `event:move_completed` du deck vainqueur du premier tournoi européen est un Effect Text.
 *
 * **Deux colonnes et non une**, et la séparation est de règle et non de rangement :
 *
 * - `might_bonus` est une caractéristique IMPRIMÉE (137.1), donc sa place est à côté de `might`
 *   et pas dans un texte. `0` et `NULL` y disent deux choses différentes — la 137.2 écrit que le
 *   bonus « *can be +0* », que 6 cartes impriment, contre 1 140 qui n'en portent aucun ;
 * - `effect_text` est du texte de capacités (136.2) mais **pas celui de cette carte** : la 136.2.c
 *   en fait les capacités de la carte à laquelle l'Equipment est *Attaché*, inactives autrement
 *   (136.2.b), et la 136.2.d fait que « *this* » y désigne l'attachement là où « *I* » désigne le
 *   porteur. L'ajouter à `rules_text` aurait fait lire « *When I move* » comme le Move du gear.
 *
 * **Nullables toutes les deux, et rétroactivement nulles** : un `riftbound:game:create` les
 * remplit au passage suivant, l'import étant idempotent et rejoué. Aucune donnée saisie à la main
 * n'y est en jeu — ce contrat-là ne vaut que pour `banned` et `card_legality`
 * (`.agent/database.md`).
 */
final class Version20260817120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'card_riftbound carries the Equipment pair: might_bonus (137) and effect_text (136)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_riftbound ADD might_bonus INT DEFAULT NULL');
        $this->addSql('ALTER TABLE card_riftbound ADD effect_text TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE card_riftbound DROP might_bonus');
        $this->addSql('ALTER TABLE card_riftbound DROP effect_text');
    }
}
