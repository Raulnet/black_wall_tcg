/*
 * LES TRADUCTIONS PURES — des données entrent, des données sortent, aucun DOM.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module est le cas extrême du rendu — il ne rend même pas, il *formule*. Rien
 * ici ne lit une légalité, ne compare un coût, ne choisit une action : il met en français ce que le
 * serveur a déjà décidé, et il le fait dans des fonctions sans navigateur, donc éprouvables par
 * `make js-test` (`tests/js/unit/session-translate.test.js`).
 *
 * **Ce qu'il ne fait pas** : traduire un `kind`. Le vocabulaire d'`AwaitingKind` est **du moteur**,
 * et `.agent/routing.md` en pose la doctrine pour les motifs d'injouabilité — « le client imprime
 * l'identifiant, il ne le traduit pas et n'en compose aucune phrase ». La même raison vaut ici, en
 * plus forte : `discretionary (410.1)` est un mot qu'un joueur peut *chercher*, dans la roadmap,
 * dans `AwaitingKind` ou dans le règlement. Une phrase d'écran couperait ce fil.
 */

/**
 * Le vocabulaire fermé d'`AwaitingKind` — **les neuf valeurs, y compris les deux sans producteur**.
 *
 * Elle n'est pas là pour traduire (voir l'en-tête) mais pour **reconnaître** : un `kind` que le
 * moteur servirait et que cette liste ignorerait est une erreur bruyante à la console, jamais un
 * repli silencieux sur « plateau en lecture seule » — c'est le contrat que `AwaitingKind` écrit
 * dans son propre docblock, et un défaut muet masquerait un blocage de partie au lieu de le
 * signaler.
 *
 * `order_triggers` (382) et `choice` (355.3) y figurent bien qu'aucun producteur ne les rende
 * aujourd'hui : les énumérer est ce qui empêche d'en inventer une dixième, et le jour où l'une
 * arrive l'écran ne doit pas la prendre pour une faute.
 */
export const AWAITING_KINDS = new Set([
    'mulligan',
    'discretionary',
    'reaction',
    'showdown',
    'target',
    'pay',
    'order_triggers',
    'choice',
    'none',
]);

/**
 * La ligne d'attente : **qui** la partie attend, **pour quoi**, et **sous quelle règle**.
 *
 * Elle est lue mot pour mot dans `projection.awaiting` et rien n'y est déduit. En particulier, le
 * siège attendu n'est PAS le joueur du tour : la 312.2.d fait passer la Priority au joueur suivant
 * dès qu'une Chain existe, donc l'adversaire peut être attendu pendant votre tour, et c'est
 * exactement ce que cette ligne existe pour rendre lisible.
 *
 * Un `kind` hors du vocabulaire est **affiché quand même**, sous sa forme brute, et signalé : le
 * cacher ferait disparaître de l'écran la seule trace de ce que le moteur demandait.
 *
 * @param   {?{kind?: string, seat?: ?number, rule?: ?string}} awaiting
 * @param   {(index: number) => string} nameOf le nom d'un siège, résolu par l'appelant
 * @param   {{warn?: (message: string) => void}} hooks le signalement, injecté pour être éprouvable
 * @returns {{text: string, rule: ?string, known: boolean}}
 */
export function awaitingLine(awaiting, nameOf, { warn = defaultWarn } = {}) {
    const kind = awaiting?.kind ?? null;
    const seat = awaiting?.seat ?? null;
    const rule = awaiting?.rule ?? null;
    const known = kind !== null && AWAITING_KINDS.has(kind);

    if (!known) {
        warn(`awaiting.kind inconnu de cet écran : « ${kind} ». Vocabulaire fermé (AwaitingKind).`);
    }

    // `none` n'a ni siège ni règle, et c'est la forme de son aveu : « rien n'est attendu de
    // personne » — tour adverse, moteur qui a une tâche, ou partie finie. Écrire « attend le siège
    // null » serait une phrase fausse pour une donnée juste.
    const text = seat === null
        ? `n’attend personne — ${kind ?? '?'}`
        : `attend ${nameOf(seat)} — ${kind}`;

    return { text, rule, known };
}

/**
 * La séquence de phases, telle que le bandeau la dessine.
 *
 * La liste vient du moteur (`turn.phases`), jamais d'une liste écrite ici : `Phase` est un
 * vocabulaire fermé du plugin, et une seconde copie divergerait le jour où il bouge. Elle en compte
 * **six** là où l'épreuve de design en montre sept — `Cleanup` (318) n'est pas un `case` de l'enum,
 * et inventer la septième donnerait une phase que rien ne peut jamais allumer.
 *
 * **LES PHASES D'AVANT LA MAIN S'ÉCRIVENT PAR LEUR INITIALE** — A, B, C, D (décision d'affichage de
 * Raulnet, 2026-08-16, à remonter au design). La section 29 du thème le demandait déjà sans le
 * faire : « sept phases toutes lisibles, c'est sept fois rien de lisible ». Les quatre abrégées
 * sont exactement les tâches imposées qu'on traverse ; Main et Ending gardent leur nom — la
 * première est la seule position du tour qui attende un joueur, la seconde le ferme.
 *
 * **La frontière est LUE et jamais recopiée**, comme la liste : c'est le rang de `main` dans ce que
 * le moteur sert, donc une phase insérée avant elle s'abrège sans qu'une ligne bouge ici. Une liste
 * qui ne nommerait plus `main` rend `-1`, et tout se réécrit alors en toutes lettres — l'affichage
 * d'avant cette décision, jamais une lettre fausse.
 *
 * @param   {Array<string>} phases
 * @param   {?string} current
 * @returns {Array<{text: string, label: string, done: boolean, current: boolean}>}
 */
export function phaseSegments(phases, current) {
    const list = Array.isArray(phases) ? phases : [];
    const at = list.indexOf(current);
    const named = list.indexOf('main');

    return list.map((phase, index) => {
        // Le vocabulaire est servi en minuscules ; le thème met en capitales, mais `title` et
        // `aria-label` sont de la prose et liraient `awaken` comme un identifiant qui a fui.
        const label = phase.charAt(0).toUpperCase() + phase.slice(1);

        return {
            text: named >= 0 && index < named ? label.charAt(0) : label,
            label,
            // `at < 0` (une phase que la liste ne porte pas) n'allume rien plutôt que de tout
            // marquer « fait » : c'est une incohérence de payload, pas un tour terminé.
            done: at >= 0 && index < at,
            current: index === at,
        };
    });
}

/**
 * Rule 310 — l'état du plateau, dans la forme que les deux sélecteurs du thème lisent.
 *
 * `theme-neon-rift.css` interroge `[data-state$="closed"]` et `[data-state^="showdown"]`, chacun
 * par un bout : la valeur est donc **deux mots**, `{neutral|showdown} {open|closed}`, et les quatre
 * combinaisons de la règle existent. Elle est **dérivée de `projection.state` tel qu'il est servi**
 * et de rien d'autre — Open/Closed n'est jamais stocké côté moteur non plus (`TurnState`), il se
 * dérive de la Chain, et le redériver ici en serait une seconde définition.
 *
 * `=== true` et pas une véracité lâche : le jour où un champ redeviendrait `null` faute de
 * producteur, `null` doit se lire « je ne modélise pas la question » et non « c'est faux ».
 *
 * @param   {?{closed?: boolean, showdown?: boolean}} state
 * @returns {?string} `null` quand la projection ne sert pas l'état — l'attribut n'est alors pas posé
 */
export function boardState(state) {
    if (!state) {
        return null;
    }

    return `${state.showdown === true ? 'showdown' : 'neutral'} ${state.closed === true ? 'closed' : 'open'}`;
}

/**
 * La bande d'état du bandeau — ce qu'elle DIT, quand elle dit quelque chose.
 *
 * Vide en Neutral Open, qui est l'état par défaut et n'a rien à annoncer ; le thème la masque alors
 * de lui-même. 309.1.a : en Closed State seules les Reactions sont ouvertes, donc le plus
 * restrictif l'emporte sur « showdown » quand les deux sont vrais.
 *
 * @param   {?{closed?: boolean, showdown?: boolean}} state
 * @returns {string}
 */
export function stateBand(state) {
    if (state?.closed === true) {
        return 'reaction seulement';
    }

    return state?.showdown === true ? 'showdown' : '';
}

/**
 * Le nom d'un siège — **une seule définition**, parce que quatre endroits le demandent.
 *
 * Le bandeau, l'étiquette accessible du siège et le résumé le lisaient déjà (`chrome.js`) ; le
 * bouton de fin de tour l'a demandé comme quatrième (`turn.js`), et c'est ce qui l'a fait monter
 * ici. Un repli recopié dans deux modules aurait fini par dire « siège 1 » d'un côté et
 * « joueur 1 » de l'autre pour le même siège, dans deux phrases qui décrivent le même moment.
 *
 * Le repli est l'index et non un tiret : un siège que la projection ne nomme pas reste un siège
 * qu'on peut désigner, et c'est ce que la ligne d'attente doit pouvoir dire.
 *
 * @param   {Array<{index: number, name?: ?string}>} seats
 * @param   {number} index
 * @returns {string}
 */
export function seatName(seats, index) {
    return (seats ?? []).find((seat) => seat.index === index)?.name ?? `siège ${index}`;
}

/**
 * Le côté du plateau où vit un siège : le siège **0 en bas**, quel que soit celui qu'on tient.
 *
 * C'est l'ordre de lecture d'une table de jeu et il ne dépend pas du spectateur — ce qui dépend du
 * spectateur, c'est ce qu'on a le droit de VOIR, et la projection s'en charge en ne décrivant que
 * sa main (108.7, 128). Confondre les deux est le défaut qu'une convention de position avait
 * produit avant la task-11 : un humain assis en 1 voyait sa propre main en dos.
 */
export function sideOf(index) {
    return index === 0 ? 'p1' : 'p2';
}

/* Le signalement par défaut. Une fonction plutôt qu'un appel direct pour que le test puisse
   constater qu'il a bien lieu — un repli bruyant qu'on ne peut pas éprouver n'est bruyant que sur
   parole. */
function defaultWarn(message) {
    console.error(`[session] ${message}`);
}
