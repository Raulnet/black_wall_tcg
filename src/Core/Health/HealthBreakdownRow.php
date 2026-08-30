<?php

declare(strict_types=1);

namespace App\Core\Health;

/**
 * Une ligne d'un {@see HealthBreakdown} — un identifiant, ce qu'il compte, et de quoi le lire.
 *
 * **Les deux chaînes sont OPAQUES pour le Core**, exactement comme `session_decisions.kind` et
 * `HealthCheck::$value` : `$label` est un motif de refus du plugin (`unsupported_ability`), et
 * `$detail` la liste de ses sous-motifs en tête. Le Core les transporte et le gabarit les
 * imprime **tels quels** — les traduire ici ferait rentrer le vocabulaire d'un jeu dans
 * `src/Core/`, et surtout ferait diverger l'écran du rapport qui les produit : qui lit
 * `unsupported_ability` sur l'accueil peut le chercher dans `riftbound:effects:coverage`, dans
 * `.agent/moteur.md` et dans les docblocks du moteur, où c'est le même mot.
 *
 * <a id="pas-d-url"></a>
 * **Il n'y a PAS de champ `url`, et c'est mesuré plutôt que décidé.** Le cadrage de la task-49
 * en prévoyait un ; aucun écran de ce dépôt ne liste les cartes refusées pour un motif — la
 * seule source est `--refusal={motif}`, c'est-à-dire une commande, que le tableau nomme **une
 * fois** dans son pied. Un champ nullable qui vaudrait `null` sur les neuf lignes serait la
 * machinerie sans entrée que ce dépôt refuse partout ; il s'ajoutera le jour où cet écran
 * existera, avec son producteur.
 */
final readonly class HealthBreakdownRow
{
    public function __construct(
        public string $label,
        public int $count,
        public string $detail,
    ) {
    }
}
