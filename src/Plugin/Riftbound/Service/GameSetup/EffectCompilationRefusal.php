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
     * La **condition** d'un déclenchement (383.2) est d'une forme que ce moteur n'évalue pas.
     *
     * Il n'en évalue qu'une : « cet événement est-il arrivé à ce siège ». Le détail nomme ce qui a
     * bloqué — `condition` (la clause supplémentaire de la 383.2.a.1, « *if I'm at a battlefield* »),
     * `filters` (une restriction sur ce qui a déclenché), `logic` (une combinaison d'événements),
     * ou `role:...` pour une référence autre que `controller`.
     *
     * **Distinct de `UnemittedEvent` exprès** : ici la condition est trop riche, là l'événement
     * n'arrive jamais. Deux travaux différents, deux compteurs.
     */
    case UnsupportedTrigger = 'unsupported_trigger';

    /**
     * Le déclenchement écoute un événement que ce moteur **n'émet pas** (`GameEvent`).
     *
     * C'est le refus le plus important de la tranche 2, parce que l'accepter serait le pire des
     * comportements : la carte serait jouable, son texte promettrait quelque chose, et la capacité
     * ne partirait **jamais** — sans une erreur, sans une trace. Un `conquered` n'arrivera pas tant
     * que le combat n'existe pas (task-06), et la carte le dit plutôt que de le taire.
     */
    case UnemittedEvent = 'unemitted_event';

    /**
     * **Le déclenchement ne dit pas de QUOI il parle** — et c'est un défaut du pipeline hors ligne,
     * pas une limite du moteur.
     *
     * <a id="sujet"></a>
     * ## Le cas qui l'a fait écrire, vérifié mot pour mot
     *
     * `Cloud Drake` (ven-048-166) dit « *When you play **me**, draw 1* » et `Yordle Explorer`
     * (sfd-100-221) dit « *When you play a card **with Power cost 🌈🌈 or more**, draw 1* ». Leurs
     * nœuds `triggered` sont **identiques au byte près** — mêmes `events`, même `reference`,
     * `filters: []` pour les deux — avec zéro diagnostic et un `_unparsedContext` vide.
     *
     * Un moteur qui les croirait ferait piocher `Cloud Drake` à **chaque** carte jouée par son
     * contrôleur, pour toujours, au lieu d'une fois en entrant sur le plateau.
     *
     * ## Ce n'est pas un cas isolé
     *
     * Mesuré sur le corpus : **380 déclenchements sur les 520** dont `filters` est vide portent une
     * restriction dans leur texte que le nœud ne représente pas — 171 « *When I …* »
     * (auto-référence), 147 « *When you play me* » (une **Play Effect** de la 383.4.a), 44 « *here* »
     * (localité), 13 « *When you play this* », 5 filtres de coût.
     *
     * ## Pourquoi le refus est total plutôt que sélectif
     *
     * L'artefact ne distingue pas « aucune restriction » de « une restriction que le parseur n'a pas
     * enregistrée » : les deux s'écrivent `filters: []`. Trier depuis le **texte** de la carte est
     * exactement ce que `PROJECT_GUIDELINES.md` interdit au runtime, et trier à l'estime serait pire
     * que refuser. Tant que le nœud ne porte pas son sujet, aucune capacité déclenchée n'est
     * exécutable — et le compteur de ce motif est la mesure de ce qu'une correction de grammaire
     * débloquerait d'un coup.
     *
     * **Ce qui le débloque** : `TriggerClauseParser` doit représenter le sujet du déclenchement
     * (« me », « this », « here », un filtre de carte) dans `trigger`. C'est un chantier du pipeline
     * CardAst, pas du moteur de partie.
     */
    case TriggerSubjectUnknown = 'trigger_subject_unknown';

    /**
     * Le parseur a construit le nœud en laissant une partie du texte dans `_unparsedContext`.
     *
     * Le rapport `report-unparsed` du pipeline hors ligne est à zéro sur tout le corpus, donc ce
     * motif ne devrait jamais apparaître — et c'est précisément pour ça qu'il est vérifié ici :
     * s'il remonte un jour, c'est que l'artefact et le rapport se sont désaccordés.
     */
    case UnparsedContext = 'unparsed_context';
}
