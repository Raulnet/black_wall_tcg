<?php

declare(strict_types=1);

namespace App\Core\Session\Exception;

/**
 * Une règle du jeu a refusé cette action.
 *
 * Même contrat que `SessionSetupRefusedException` — un refus est toujours **attribué**, `$rule`
 * restant un identifiant opaque que la couche HTTP recopie sans l'interpréter — pour le moment où
 * la partie se joue plutôt que celui où elle se monte.
 *
 * Deux classes et non une, parce que les deux refus n'arrivent pas au même endroit et ne se
 * traduisent pas pareil : un montage refusé ne crée rien, une action refusée laisse une partie
 * en cours dans un état parfaitement valide dont il faut redonner la projection.
 *
 * **`$refusalCode` est le troisième morceau, et il est obligatoire.** Un refus portait une phrase et un
 * numéro, et il manquait l'identifiant stable : la phrase bouge, et le numéro ne discrimine pas
 * — deux refus différents citent volontiers la même règle. Il est **opaque exactement comme
 * `$rule`** : le Core le recopie dans son `422` et dans le journal sans l'interpréter, et le
 * vocabulaire fermé qui l'énumère vit chez le plugin (`Plugin\Riftbound\Game\RefusalCode`) — un
 * enum ici devrait énumérer les refus de tous les jeux.
 *
 * Il ne s'appelle pas `$code` parce que `\Exception` possède déjà ce nom, pour un entier que
 * personne n'utilise ici : le redéclarer est une erreur fatale, ce qui est la façon la plus
 * bruyante possible de rappeler que les deux ne parlent pas de la même chose.
 */
class SessionActionRefusedException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rule,
        public readonly string $refusalCode,
    ) {
        parent::__construct($message);
    }
}
