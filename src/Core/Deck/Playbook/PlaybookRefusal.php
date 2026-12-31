<?php

declare(strict_types=1);

namespace App\Core\Deck\Playbook;

/**
 * Pourquoi un livre ne répond pas : une liste fermée, que l'API traduit en code de statut. Le détail est dans le
 * message du plugin.
 */
enum PlaybookRefusal: string
{
    /** Aucune liste de ce nom. */
    case UnknownList = 'unknown_list';

    /** La liste existe, son playbook n'est pas écrit. */
    case NoPlaybook = 'no_playbook';

    /** Le playbook de la liste est écrit, sans la part demandée. */
    case NotInPlaybook = 'not_in_playbook';

    /** Aucun livre n'est écrit pour ce jeu. */
    case NoBook = 'no_book';

    /** Aucun play du livre n'est désigné ainsi. */
    case UnknownPlay = 'unknown_play';

    /** La question demande une part que ce playbook n'a pas, ou est mal posée. */
    case InvalidQuestion = 'invalid_question';

    /** Les fichiers du livre ne vont pas ensemble, ou ne se lisent pas : le servir mentirait. */
    case InconsistentBook = 'inconsistent_book';
}
