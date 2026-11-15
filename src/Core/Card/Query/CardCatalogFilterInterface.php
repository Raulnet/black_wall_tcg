<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

use App\Core\Contract\CardCatalogInterface;

/**
 * Le **filtre** d'un catalogue de cartes propre à un jeu, tel que le Core s'en sert sans le lire.
 *
 * L'objet est celui du plugin ({@see CardCatalogInterface::filter()}) : ses critères, leurs noms,
 * leurs vocabulaires lui appartiennent. Le Core n'en connaît que les deux gestes dont la vue
 * collection a besoin sans ouvrir un critère — rejouer la query string d'une page à l'autre
 * (`templates/_pagination.html.twig` prend `params: filter.toQuery`), et dire si un critère est posé
 * (le bouton « Reset », le compteur « N of M », l'état vide de `templates/card/index.html.twig`).
 *
 * **Les noms sont ceux de `CardListFilter`**, que le gabarit appelle déjà : `toQuery()` et
 * `isActive()`. Une vue qui sert l'un ou l'autre filtre ne change donc pas une expression Twig.
 *
 * Les **puces** des critères actifs ne sont pas ici : leur libellé (le nom d'un Set pour son id)
 * demande une lecture que ce filtre, pur, n'a pas à faire — {@see CardCatalogInterface::chips()}.
 */
interface CardCatalogFilterInterface
{
    /**
     * Le filtre en paramètres de query string, valeurs par défaut omises, **sans `page`** (l'appelant
     * le pose) : ce que la pagination fusionne avec un numéro de page, et que
     * {@see CardCatalogInterface::filter()} relit à l'identique — l'aller-retour est le contrat.
     *
     * Le paramètre commun `game` y figure dès qu'il est posé : c'est lui que le contexte de jeu
     * (`CurrentGame::applyToQuery()`) écrit, et une page suivante qui le perdrait changerait de jeu.
     *
     * @return array<string, int|string|list<int|string>>
     */
    public function toQuery(): array;

    /** Un critère qui retire ou réordonne des cartes est-il posé ? Faux sur un formulaire intact. */
    public function isActive(): bool;
}
