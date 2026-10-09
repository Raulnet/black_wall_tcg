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
     * Un effet dont ce moteur **a** le handler, mais qui vise une cible (355.8) — et la 355.8 n'a aucun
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
     * Il en évalue trois : l'événement, le siège, et le **sujet** (`RiftboundEffectCompiler`
     * `#sujet`). Le détail nomme ce qui a bloqué — `condition` (la clause supplémentaire de la
     * 383.2.a.1, « *if I'm at a battlefield* »), `filters` (une restriction portée par le nœud
     * plutôt que par le sujet), `logic` (une combinaison d'événements), `role:...` pour une
     * référence autre que `controller`, et depuis la tranche 2 les champs d'un sujet **filtré** que
     * ce moteur n'évalue pas : `filter.namedConditions`, `filter.excludes`, `determiner:…`,
     * `operator:…`, `stat:…`.
     *
     * **Distinct de `UnemittedEvent` exprès** : ici la condition est trop riche, là l'événement
     * n'arrive jamais. Deux travaux différents, deux compteurs.
     */
    case UnsupportedTrigger = 'unsupported_trigger';

    /**
     * Le déclenchement écoute un événement que ce moteur **n'émet pas** (`GameEvent`) **et dont le
     * fait se produit quand même**.
     *
     * C'était le refus le plus important de la tranche 2, parce que l'accepter serait le pire des
     * comportements : la carte serait jouable, son texte promettrait quelque chose, et la capacité
     * ne partirait **jamais** — sans une erreur, sans une trace. Un `conquered` arrive bel et bien
     * depuis la task-06, et personne ne crie l'événement : la carte le dit plutôt que de le taire.
     *
     * <a id="grain"></a>
     * ## Il a RÉTRÉCI le 2026-08-16, et pas parce qu'on a écrit un émetteur
     *
     * Décision de Raulnet : **un refus se pose sur la plus petite action qui mentirait, jamais sur
     * la carte entière** (`EventProducer` `#grain`). Jouer une unité ne ment sur rien — elle entre
     * sur le Board (359.2.c) — donc ce motif ne compte plus que le **cas 3** : un fait que ce moteur
     * produit et que personne ne peut décliner. Les deux autres cas ne sont plus des refus :
     *
     * - **la vacuité** — rien ne défausse, rien ne change une Might, donc la capacité ne peut pas
     *   partir et il n'y a rien à taire ;
     * - ~~**l'auto-produit**~~ — seul le Move de l'unité elle-même produirait le fait, et c'est ce
     *   **Move** qui était refusé (`RefusalCode::ListenerEventUnemitted`). **Retiré le 2026-08-25**
     *   (task-37) : `move_completed` en était l'unique porteur et il a gagné son émetteur
     *   (`GameEvent::MoveCompleted` `#le-cas-2`), donc ce cas n'a plus d'exemple et le code de refus
     *   n'existe plus. La ligne est barrée et non supprimée — le cas reste une **issue possible**,
     *   c'est son exemple qui a disparu (`EventProducer` `#le-cas-2-est-vide`).
     *
     * Les deux sont comptés à part par `riftbound:effects:coverage` : une inertie est **datée du
     * moteur**, donc elle redevient ce refus-ci le jour où un émetteur ou un handler naît. Mesuré :
     * 136 cartes → **103** le 2026-08-16, puis **102** le 2026-08-25 — les onze cartes que
     * `move_completed` retenait au cas 3 sont parties, et huit du cas 2 sont **arrivées** sous un
     * autre motif (`unsupported_trigger`).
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
     * nœuds `triggered` étaient **identiques au byte près** — mêmes `events`, même `reference`,
     * `filters: []` pour les deux — avec zéro diagnostic et un `_unparsedContext` vide.
     *
     * Un moteur qui les croyait faisait piocher `Cloud Drake` à **chaque** carte jouée par son
     * contrôleur, pour toujours, au lieu d'une fois en entrant sur le plateau.
     *
     * <a id="plus-total"></a>
     * ## Le refus était total ; il ne l'est plus, et ce qu'il reste est le vrai trou
     *
     * Le schéma CardAst 2.150 a ajouté `TriggerNode.subject`, **requis**, avec la distinction dont
     * tout dépendait : `any` (« la clause ne restreint rien, et l'artefact l'affirme ») contre
     * `unrecorded` (« la grammaire a consommé une restriction sans la représenter »). Les deux
     * s'écrivaient `filters: []` avant, ce qui rendait le tri impossible autrement qu'à l'estime —
     * exactement ce que `PROJECT_GUIDELINES.md` interdit au runtime.
     *
     * **Ce motif ne compte donc plus que les artefacts qui l'avouent** : un `object: unrecorded`,
     * un `location: unrecorded`, ou un artefact antérieur au champ (détail `no_subject`). Il est
     * passé de **133 cartes à 26** par ce seul changement de grammaire, et les 26 restantes sont
     * tarifées dans `report-gaps` (site `TriggerClauseParser::subjectRestriction`) : elles se
     * ferment en écrivant du parseur, pas du moteur.
     *
     * **Ce qui n'est PAS ce motif** : un sujet parfaitement lisible dont ce moteur ne sait pas
     * évaluer une partie — un `namedConditions: is_mighty`, un `excludes` — est un
     * `UnsupportedTrigger` nommé par son champ. La frontière est celle des deux compteurs : ici un
     * trou de pipeline, là une limite de moteur.
     */
    case TriggerSubjectUnknown = 'trigger_subject_unknown';

    /**
     * Le sujet porte une **CIRCONSTANCE** que la grammaire a lue et que ce moteur n'évalue pas —
     * `TriggerSubjectNode.restrictions`, schéma CardAst 2.156.
     *
     * <a id="par-famille"></a>
     * ## Un motif par FAMILLE, à la place d'un aveu unique
     *
     * Jusqu'à la task-71, ces clauses étaient toutes `trigger_subject_unknown` : « *66 cartes au
     * sujet inconnu* », un seul chiffre dont rien ne disait quel travail le ferait descendre. La
     * grammaire les **range** désormais en six genres, et le détail de ce motif porte le genre —
     * donc « *N cartes attendent un compteur par tour, M un `[Hidden]`* », c'est-à-dire autant de
     * chantiers cadrables.
     *
     * **Il naît AVEC le champ et pas une tranche plus tard**, et c'est la seule chose à ne pas
     * défaire ici : une restriction lue rend le sujet **lisible** (`object: filtered`), donc sans
     * ce refus le compilateur accepterait `Darius, Trifarian` (« *when you play your SECOND card in
     * a turn* ») et le ferait partir à **chaque** carte jouée — la carte serait jouable, son texte
     * promettrait autre chose, et rien ne planterait. C'est exactement le « jamais silencieusement
     * faux » du `#grain`, et une grammaire qui dit PLUS ne doit jamais faire jouer le moteur
     * davantage tant qu'il ne sait pas lire ce qu'elle dit.
     *
     * **Ce qui le ferait descendre, genre par genre** — deux sont à dix lignes, quatre demandent
     * un état que rien ne stocke :
     *
     * | genre | ce qu'il faudrait |
     * |---|---|
     * | `turn_owner` | le Turn Player (304), que `Boardgame` porte déjà |
     * | `window` | un Showdown ouvert (308.1) / un Combat (466), tous deux dérivables du plateau |
     * | `ordinal` | **écrit** (task-75) — le registre du tour porte le compte de la 383.1 (schéma 1.35), et ce qui reste refusé est un rang sur un sujet **filtré** ou d'une portée autre que le tour |
     * | `origin` | `[Hidden]` (811) n'a aucun producteur, et `ChainItem::$origin` ne voyage pas dans l'événement |
     * | `designation` | le compte des unités d'un camp à l'INSTANT du fait (466.2.c) |
     * | `event_qualifier` | une charge utile d'événement plus riche que le siège, l'objet et les participants d'`EmittedEvent` |
     */
    case UnsupportedTriggerRestriction = 'unsupported_trigger_restriction';

    /**
     * Le parseur a construit le nœud en laissant une partie du texte dans `_unparsedContext`.
     *
     * Le rapport `report-unparsed` du pipeline hors ligne est à zéro sur tout le corpus, donc ce
     * motif ne devrait jamais apparaître — et c'est précisément pour ça qu'il est vérifié ici :
     * s'il remonte un jour, c'est que l'artefact et le rapport se sont désaccordés.
     */
    case UnparsedContext = 'unparsed_context';
}
