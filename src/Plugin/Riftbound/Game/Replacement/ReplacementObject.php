<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **Sur QUOI un pas de Replacement agit** — un vocabulaire fermé à DEUX valeurs, et il n'y en a
 * pas de troisième.
 *
 * ```
 * 359.3.f.1. "Here" refers to the Location of the source of the effect … words like "here," "my,"
 *            or "its."
 * 370.1.a.   An event is the singular moment that results from a Game Action being performed.
 * ```
 *
 * Un Replacement de mort ne désigne rien : il n'a pas d'étape 2, donc aucune cible n'y est
 * *choisie* (355.5). Les deux seuls objets qu'il puisse nommer sont ceux que la phrase a déjà sous
 * la main — la **source** de la capacité (« *kill **this*** ») et l'objet dont la mort est remplacée
 * (« *recall **that unit*** », « *heal **it*** »). Toute autre référence est refusée par son nom au
 * lecteur : elle demanderait une désignation, que ce moment de la partie ne sait pas poser.
 */
enum ReplacementObject: string
{
    /** La source de la capacité — « *kill this instead* ». */
    case Source = 'source';

    /** L'objet dont la mort est remplacée — la liaison que le `would_instead` a posée (370.1.a). */
    case DyingObject = 'dying_object';
}
