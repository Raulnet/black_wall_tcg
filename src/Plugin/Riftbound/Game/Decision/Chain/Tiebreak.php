<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Le recours de la comparaison** — guideline §7.3 : ce qui départage ce que les cinq étages ont laissé ; ⚖️ E3-7 :
 * un tirage à graine sous `decision_tiebreak:{n}`, « première option » d'un ordre stable seulement sans graine.
 *
 * La dépendance est **inversée** : {@see LineComparator} (E3/2.16) définit ce contrat et l'appelle, `DecisionDraw`
 * (E3/2.17) l'implémente. Le comparateur ne sait donc rien de la graine ; il passe les options encore en lice, dans
 * l'ordre de l'offre, et le rang de la décision.
 *
 * <a id="contrat"></a>
 * ## Le contrat
 *
 * `pick()` rend **l'une** des clefs reçues — un {@see OptionGroup::id()} — et jamais une autre : le comparateur refuse
 * une clef étrangère. Il est appelé avec au moins deux clefs (une seule aurait tranché avant lui).
 */
interface Tiebreak
{
    /**
     * @param list<string> $remainingKeys  les {@see OptionGroup::id()} encore en lice, dans l'ordre de l'offre
     * @param int          $decisionNumber le rang de la décision dans la partie ({@see ChainView::$decisionNumber})
     *
     * @return string l'une des `$remainingKeys`
     */
    public function pick(array $remainingKeys, int $decisionNumber): string;
}
