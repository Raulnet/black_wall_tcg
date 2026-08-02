<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;

/**
 * Ce qu'un plugin sait vérifier de la construction d'un deck, pour la checklist de §12.3.
 *
 * Passe par un contrat pour la raison qui gouverne tout le découpage du projet : les
 * tailles de deck, les numéros de règle et le mode de jeu sont **la définition même** d'un
 * jeu donné. `CLAUDE.md` va plus loin que l'architecture sur ce point précis — un numéro de
 * règle écrit hors du plugin qui le possède devient faux au premier jeu suivant.
 */
interface DeckLegalityInterface
{
    /**
     * La checklist, dans l'ordre d'affichage.
     *
     * Reçoit les cartes déjà groupées par section plutôt que de les recharger : la vue les
     * a chargées pour les afficher, et une seconde requête donnerait deux lectures d'un
     * même deck qui peuvent diverger.
     *
     * @param array<string, \App\Core\Deck\Entity\DeckCard[]> $sections
     * @return LegalityCheck[]
     */
    public function checks(Deck $deck, array $sections): array;
}
