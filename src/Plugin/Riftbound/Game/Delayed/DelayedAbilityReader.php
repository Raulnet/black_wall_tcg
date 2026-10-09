<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Delayed;

use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;

/**
 * **391 — ce qu'une capacité RETARDÉE en attente applique**, rejoué depuis sa recette.
 *
 * <a id="pourquoi-pas-printedcharacteristics"></a>
 * ## Pourquoi une interface à part, et pas une lecture de plus sur `PrintedCharacteristics`
 *
 * Deux raisons, et la seconde est décisive :
 *
 * - **ce qu'on lui présente n'est pas une carte.** Toutes les lectures de
 *   {@see \App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics} partent d'une `CardInstance` ;
 *   une capacité retardée n'a **aucune source sur le Board** — le sort qui l'a créée a fini de
 *   résoudre —, donc ce qu'on lui présente est l'entrée que le plateau porte
 *   ({@see DelayedAbility} `#la-recette`) ;
 * - **le CYCLE.** L'implémentation recompile, donc elle dépend du compilateur d'effets — qui dépend
 *   déjà de `PrintedCharacteristics`. Les mettre ensemble ferait se tenir les deux, exactement ce
 *   que `Cleanup` et `CombatProcess` évitent en ne s'appelant que dans un sens.
 *
 * **L'interface vit dans `Game/`, l'implémentation qui lit le corpus vit dans `Service/`** — la
 * frontière de `PrintedCharacteristics` `#null` mot pour mot : `Game/` ne lit aucun corpus (§7.3).
 */
interface DelayedAbilityReader
{
    /**
     * **Ce que cette entrée applique**, ou `null`.
     *
     * `null` est un **aveu** au sens de `PrintedCharacteristics::mightOf()` `#null` : l'artefact a
     * disparu, l'adresse ne compile plus, ou le rang ne porte pas d'inscription. Ses lecteurs le
     * traitent comme « cette entrée ne dit rien de cet objet », ce qui offre **moins** que la carte
     * et jamais plus.
     */
    public function read(DelayedAbility $entry): ?DelayedInstruction;
}
