<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **À quel MOMENT du parcours d'un Chain Item la question a été posée** — la seule chose qui
 * distingue les deux arrêts que ce moteur sache produire, et elle décide de ce qui se passe quand
 * la réponse arrive.
 *
 * <a id="pourquoi-un-champ"></a>
 * ## Pourquoi un champ et non une seconde liste
 *
 * Les deux arrêts posent **la même question** — la 422.1.a, « quelles cartes de ta main » — au
 * **même siège**, le contrôleur de l'item, et se répondent par **la même action** (`choice:`). Ce
 * qui les sépare est ce que le moteur fait ensuite : reprendre l'exécution au rang suivant (340.1),
 * ou finaliser la capacité à la Chain (383.3.b.1).
 *
 * Un second état parallèle sur `Boardgame` aurait donné deux lecteurs à `awaitedSeat()`, deux
 * énumérations de candidates à `RiftboundDiscardChoice`, et deux façons pour la projection de dire
 * « ce siège doit défausser » — c'est-à-dire exactement les deux listes que
 * `RiftboundAdvanceSession` `#un-seul-lecteur` a déjà payées deux fois. Un discriminant sur l'état
 * qui existe garde **un** lecteur par question.
 *
 * <a id="jamais-les-deux"></a>
 * ## Les deux ne peuvent pas coexister, et c'est structurel
 *
 * Une suspension de **résolution** suppose un item Finalized en train de résoudre ; une suspension
 * de **coût de base** suppose un item Pending qui n'est pas encore finalisé. Or la 321 interdit
 * qu'un Cleanup coure pendant une résolution — « *A cleanup cannot occur during a Resolution* » —
 * donc aucun déclenchement n'est posé pendant qu'une résolution attend, et rien ne résout pendant
 * qu'une finalisation attend (337.1 fait finir le plus ancien Pending d'abord). Le champ n'a donc
 * jamais à arbitrer entre deux arrêts simultanés : il dit lequel des deux est ouvert.
 */
enum SuspensionStage: string
{
    /**
     * **419.3 / 422.1.a** — une RÉSOLUTION s'est arrêtée pour demander (task-19, tranche 7b).
     *
     * `stepIndex` y est le rang de l'instruction qui a posé la question, et la réponse fait
     * reprendre l'exécution au rang **suivant** (`PlayCard` `#reprendre`).
     */
    case Resolution = 'resolution';

    /**
     * **383.3.b.1** — le COÛT DE BASE d'une capacité déclenchée attend d'être payé pour qu'elle
     * puisse être finalisée (task-39).
     *
     * ```
     * 383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of
     *            the effect …, that cost is treated as the base cost of the Triggered Ability.
     * 383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
     * ```
     *
     * L'item est encore **Pending** (329), rien n'a résolu, et la réponse ne reprend aucune
     * exécution : elle rend la capacité finalisable. `stepIndex` y vaut le rang du nœud de coût,
     * c'est-à-dire **0** — la 383.3.b ne parle que du coût « *at the beginning of the effect* », et
     * le corpus n'en écrit qu'un seul par capacité (`RiftboundEffectCompiler` `#cout-de-base`).
     */
    case BaseCost = 'base_cost';

    /** La règle qui fonde cet arrêt, pour le pas et le refus qui la citent. */
    public function rule(): string
    {
        return match ($this) {
            self::Resolution => '419.3',
            self::BaseCost => '383.3.b.1',
        };
    }
}
