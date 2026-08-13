<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Pourquoi une carte n'est pas exécutable** — le vocabulaire fermé que
 * `riftbound:effects:coverage` compte.
 *
 * <a id="pourquoi-nomme"></a>
 * ## Un seul code de refus côté règle, plusieurs motifs côté mesure
 *
 * Le joueur reçoit toujours `RefusalCode::EffectNotExecutable` : il n'a que faire de savoir
 * *quel* nœud du CardAst a bloqué. Ce qui a besoin de le savoir, c'est la **mesure** — « 89 cartes
 * refusées parce qu'un effet cible » et « 57 parce qu'un `conditional` » ne se corrigent pas par le
 * même travail, et un rapport qui rendrait un seul chiffre ne dirait pas quoi écrire ensuite.
 *
 * Même discipline que `report-gaps` sur le pipeline hors ligne : ce qui est perdu est **nommé et
 * compté**, jamais absorbé en silence. Le nombre doit descendre, et un motif ne se supprime pas
 * pour rendre le rapport vert — il se supprime en écrivant ce qui manque.
 */
enum EffectCompilationRefusal: string
{
    /**
     * Aucun artefact CardAst pour cette carte.
     *
     * **Pas une erreur, et pas un refus définitif** : les artefacts sont gitignorés et une copie
     * fraîche du dépôt n'en a aucun tant que `riftbound:ast:generate` n'a pas tourné. Même stance
     * que `RiftboundPlayableCards` `#vanilla` — une carte dont on ignore ce qu'elle fait n'est pas
     * une carte qui ne fait rien.
     */
    case NoArtifact = 'no_artifact';

    /**
     * Une capacité dont la **sorte** n'est pas jouable ici : `triggered` (382, tranche 2),
     * `activated` (§51), `static` et `replacement` (`LayersResolver`), `additional_cost` et
     * `alternate_play_cost` (356-357, qui changent le coût et non l'effet).
     *
     * Le détail porte le `kind` du nœud, qui est ce qui se compte.
     */
    case UnsupportedAbility = 'unsupported_ability';

    /**
     * Un mot-clef qui n'est pas **purement permissif**.
     *
     * Voir `RiftboundEffectCompiler` `#permissifs` pour le critère et pourquoi il n'est pas
     * « le mot-clef est marqué Permissive dans le règlement ».
     */
    case UnsupportedKeyword = 'unsupported_keyword';

    /**
     * Un nœud de structure qu'aucun `EffectStep` ne sait porter : `conditional`, `shortfall`,
     * `optional`, `choose`, `for_each`, `unless`, `this_turn`, `binary`, `count`…
     *
     * C'est le motif le plus fourni du corpus, et c'est attendu : la tranche exécute une suite
     * d'instructions, pas une logique de carte.
     */
    case UnsupportedNode = 'unsupported_node';

    /**
     * Un `effectId` du vocabulaire fermé dont ce moteur n'a **pas de handler**.
     *
     * 41 entrées au dictionnaire, six dans `ExecutableEffect` : la différence est ce motif.
     */
    case UnsupportedEffect = 'unsupported_effect';

    /**
     * Un effet dont ce moteur **a** le handler, mais qui vise une cible (756) — et la 756 n'a aucun
     * producteur (`AwaitingKind::Target`).
     *
     * **Distinct de `UnsupportedEffect` exprès** : les deux se corrigent par des travaux
     * différents. Celui-ci se ferme d'un coup, pour `Exhaust`, `Ready`, `DealDamage` et `Heal` à la
     * fois, le jour où le choix de cible existe ; l'autre se ferme un handler à la fois.
     */
    case TargetingEffect = 'targeting_effect';

    /**
     * Le nœud `action` porte un champ que `EffectStep` ne représente pas — `fromZone`, `toZone`,
     * `resource`, `domain`, `enterExhausted`, `ignoresCost`, `costReduction`…
     *
     * C'est le garde-fou central de la tranche (`EffectStep` `#pauvre`) : sans lui, « channel 1 rune
     * **exhausted** » channelerait une rune prête en prétendant avoir suivi la carte.
     */
    case UnsupportedField = 'unsupported_field';

    /**
     * Le parseur a construit le nœud en laissant une partie du texte dans `_unparsedContext`.
     *
     * Le rapport `report-unparsed` du pipeline hors ligne est à zéro sur tout le corpus, donc ce
     * motif ne devrait jamais apparaître — et c'est précisément pour ça qu'il est vérifié ici :
     * s'il remonte un jour, c'est que l'artefact et le rapport se sont désaccordés.
     */
    case UnparsedContext = 'unparsed_context';
}
