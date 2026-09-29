/*
 * CHOISIR UNE CIBLE (355.8) — le geste de la tranche 7a de la task-19.
 *
 * **Depuis la task-173, ce module ne porte plus que la GRAMMAIRE** `target:{rang}:{instance}` : le
 * marquage des candidates, le clic et `Entrée` sont le travail de `designate.js`, qui les fait sous
 * `target` comme sous `choice`, où que la candidate soit dessinée (`#une-seule-designation`). Les
 * sections ci-dessous disent ce que la désignation hérite de la 7a, et elles valent là-bas.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci est le premier module de ce dossier dont la question ENTIÈRE vient du
 * serveur : les candidates ne se dessinent pas, elles se lisent.
 *
 * <a id="la-question-est-servie"></a>
 * ## Il n'énumère RIEN — `awaiting.detail` porte la question
 *
 * ```
 * 355.8. In order to put a spell or ability on the chain, valid choices must be made for all
 *        targets.
 * ```
 *
 * L'attente `target` sert trois clefs depuis la tranche 7a (⚖️ n°1, Raulnet 2026-08-21) :
 *
 * | Clef | Ce qu'elle dit | Ce que ce module en fait |
 * |---|---|---|
 * | `stepIndex` | à quelle instruction on répond | il entre dans l'identifiant composé |
 * | `source` | quelle carte demande (`{instanceId, cardId, name}`) | il la NOMME, en texte (`chrome.js`) |
 * | `candidates` | parmi quels objets on choisit | il marque ceux que le plateau dessine |
 *
 * **Aucune candidate ne porte d'identifiant d'action**, et c'est le point du ⚖️ : ce module
 * **compose** `target:{stepIndex}:{instanceId}` — la grammaire de
 * `RiftboundTargetActions::actionId()`, mot pour mot — comme `drag.js` compose `play:` et `move.js`
 * `move:`. Servir l'identifiant tout fait aurait ramené la liste globale que la sous-tranche 5.5 a
 * retirée, sous un autre nom et pour un seul genre d'attente.
 *
 * Un rang n'est **pas devinable** sans connaître l'instruction pendante, et c'est pour ça que ce
 * geste-là est le seul du chantier à avoir attendu une donnée servie : entre la 5.5 et cette
 * tranche, un humain qui jouait un sort à cible tombait dans une attente à laquelle rien ne savait
 * répondre (`TargetView` `#plus-servie`).
 *
 * <a id="la-marque-est-distincte"></a>
 * ## Viser n'est pas jouer — la marque est une AUTRE marque
 *
 * `src/Plugin/Riftbound/.agent/plateau.md#cibler-au-clic` le demandait mot pour mot : « marquer *on peut jouer ceci* et
 * *on peut viser ceci* du même trait ferait lire une désignation comme un coup ». La marque
 * employée est `.fx-target`, **du thème** (section 30.4) — UX §94 en demande trois, « la source qui
 * demande, les candidats éligibles, celui qui est retenu », et celle-ci est la deuxième. Comme à la
 * tranche 6, elle attendait sans producteur ; à la différence de la tranche 6, elle n'a pas suffi
 * (voir `rb-bd-target.css`, une propriété et une seule).
 *
 * <a id="deux-gestes-un-noeud"></a>
 * ## Deux modules peuvent promettre une activation sur le MÊME nœud, et un seul doit l'honorer
 *
 * Une unité que le spectateur contrôle est saisissable par `move.js` (144) **et** peut être une
 * candidate : `first_legal_target` vise volontiers une unité amie, donc le moteur les offre. Les
 * deux modules écoutent `keydown` sur `#board`, donc `Entrée` partirait deux fois — le Move
 * armerait pendant que la cible s'envoie.
 *
 * La règle appliquée est **la question ouverte gagne le nœud** : en marquant une candidate, ce
 * module RETIRE `data-move-gesture`, la porte que `move.js` s'est donnée. C'est la discipline
 * inverse de `move.js` `#deux-glisses`, où `data-drop` est posé par l'un et **lu** par l'autre ;
 * ici l'attribut est lu et effacé, et `move.js` le repose à l'état suivant (son rendu passe avant,
 * `main.js`). Rien n'est décidé pour autant : ce n'est pas une légalité calculée, c'est `awaiting`
 * rendu sous forme d'affordance — ce que `turn.js` `#eteindre-nest-pas-decider` fait déjà pour un
 * bouton.
 *
 * Le **glissé**, lui, n'est pas retiré : une candidate qu'on tire vers une Location envoie un
 * `move:` que le serveur refusera (l'état est Closed, 354.1), et c'est le bon endroit pour le
 * refuser — la même stance que « toutes les cartes du côté du spectateur sont saisissables et se
 * font refuser ».
 *
 * ## Ce qu'il ne fait pas
 *
 *  - **il ne dit pas ce que la cible va SUBIR.** « Deal 3 » et « Ready » produisent le même
 *    `target:0:{id}` (`RiftboundTargetActions` `#pas-la-carte`) ; ce que l'instruction fait est sur
 *    la carte, que `projection.chain` sert déjà, et c'est la surimpression de §12.13 qui le reliera
 *    (tranche 8) ;
 *  - **il ne filtre aucune candidate.** Une unité d'en face est marquée comme une amie : le
 *    serveur a énuméré (355.9), et choisir *laquelle* n'appartient pas à ce fichier ;
 *  - **il ne compte pas les candidates pour décider.** Une attente `target` en porte toujours au
 *    moins deux (355.10.d.2 fait poser une cible unique **sans insérer de pas**), donc une liste
 *    d'une seule serait un défaut du moteur — ce module la marquerait quand même, et c'est exact ;
 *  - **il ne lit pas `legalActions`** — le champ n'est plus servi, et pas une ligne de ce dossier
 *    ne le nomme.
 */

/**
 * Le préfixe d'un choix de cible — `RiftboundTargetActions::TARGET`.
 *
 * Distinct de tous les autres verbes de cet écran parce que c'est une autre **question** : `play:`
 * et `move:` répondent à la Main Phase (410.1, 144), celui-ci à une Decision Request ouverte au
 * milieu du Process of Play (355, l'étape 2).
 */
export const TARGET = 'target';

/**
 * `target:{stepIndex}:{instance}` — la grammaire du moteur, mot pour mot
 * (`RiftboundTargetActions::actionId()`).
 *
 * **Le rang vient en PREMIER**, à l'inverse de `move:{instance}:{location}`, et le serveur s'appuie
 * là-dessus pour découper : un identifiant d'instance contient lui-même des deux-points
 * (`p0:main-3:0`), un rang est un entier, donc `explode(':', $id, 3)` suffit. Rien n'est échappé,
 * ici comme pour les deux autres verbes.
 *
 * @param {number} stepIndex
 * @param {string} instanceId
 */
export function targetActionId(stepIndex, instanceId) {
    return `${TARGET}:${stepIndex}:${instanceId}`;
}

/**
 * L'identifiant que désigner cette instance envoie, ou `null` quand il n'y a rien à composer.
 *
 * Les deux `null` disent la même chose — « la question n'est pas posée » : pas de `stepIndex` servi
 * (donc aucune attente `target` en cours), ou aucune instance désignée. **Il ne vérifie pas
 * l'appartenance aux candidates**, et c'est délibéré : composer n'est pas décider
 * (`mulligan.js` `#composer-nest-pas-decider`), et c'est `POST /action` qui confronte l'identifiant
 * à l'offre du moteur — un contrôle de plus ici serait une seconde implémentation de la 355.9.
 *
 * @param   {?{stepIndex?: number}} detail `awaiting.detail`, tel qu'il est servi
 * @param   {?string} instanceId l'objet désigné
 * @returns {?string}
 */
export function targetAction(detail, instanceId) {
    if (typeof instanceId !== 'string' || instanceId === '') {
        return null;
    }

    const step = detail?.stepIndex;

    return Number.isInteger(step) && step >= 0 ? targetActionId(step, instanceId) : null;
}

/**
 * Les instances que l'attente offre — lues, jamais déduites.
 *
 * Un `Set` plutôt qu'un tableau parce que le seul usage est l'appartenance, et une **comparaison**
 * plutôt qu'un sélecteur d'attribut pour la raison que `move.js` `armedCard()` a payée : un
 * `instanceId` porte des deux-points, qu'il faudrait échapper dans un sélecteur — un détour dont
 * l'oubli ne se verrait qu'au moment de viser.
 *
 * @param   {?{candidates?: Array<{instanceId?: string}>}} detail
 * @returns {Set<string>}
 */
export function candidateIds(detail) {
    const rows = Array.isArray(detail?.candidates) ? detail.candidates : [];

    return new Set(rows.map((row) => row?.instanceId).filter((id) => typeof id === 'string' && id !== ''));
}
