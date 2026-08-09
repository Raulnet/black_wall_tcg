<?php

declare(strict_types=1);

namespace App\Core\Session\Exception;

/**
 * Une règle du jeu a refusé de monter la partie.
 *
 * **Le Core porte l'exception sans porter la règle**, et c'est exactement le partage voulu :
 * `$rule` est un identifiant opaque — un numéro pour les trois règlements chargés ici, autre
 * chose pour un jeu qui numérote autrement — que la couche HTTP recopie dans sa réponse sans
 * l'interpréter. Ce qui compte est qu'un refus soit toujours *attribué* : un montage qui échoue
 * sans nommer ce qui l'a refusé oblige l'appelant à deviner.
 *
 * Les plugins étendent celle-ci plutôt que d'inventer la leur, sans quoi chaque contrôleur
 * générique devrait connaître le nom de l'exception de chaque jeu — la dépendance que
 * `.agent/plugin.md` interdit.
 */
class SessionSetupRefusedException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rule,
    ) {
        parent::__construct($message);
    }
}
