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
 */
class SessionActionRefusedException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rule,
    ) {
        parent::__construct($message);
    }
}
