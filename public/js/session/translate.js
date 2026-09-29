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

/** Ce qui introduit la ligne, et ce qu'elle dit quand il n'y a rien — voir `#reste-a-payer`. */
export const REMAINING_LABEL = 'reste à payer';
export const NOTHING_DUE = 'rien';

/** 357.2 — ce que la source paie d'elle-même, à côté de ce qui reste dû. */
export const PAID_WITH_LABEL = 'payé par la source';

/**
 * <a id="reste-a-payer"></a>
 * Ce qu'il RESTE à payer, tel que l'attente `pay` le sert — et jamais recalculé.
 *
 * `awaiting.detail` porte deux clefs sous `kind: pay` depuis la sous-tranche 5.1.3 :
 * `{energy, power}`, le Total Cost moins le Rune Pool, borné à 0, les domaines à 0 absents
 * (`RiftboundPlayCardAction::remainingCost()`). Cette fonction ne fait que le **mettre en
 * français** : rien n'y lit le coût imprimé de la carte, rien n'y compte les runes du plateau, et
 * c'est ce qui empêche l'écran d'avoir un second avis sur ce que le joueur doit.
 *
 * **`{energy: 0, power: {}}` s'écrit « rien » plutôt que de se cacher**, pour la raison qui fait
 * afficher un `kind` inconnu : c'est un état que le moteur ne sert pas (quand le pool couvre, il
 * paie sans insérer de pas), donc le voir à l'écran doit rester possible — une ligne muette se
 * lirait comme un rendu qui a échoué.
 *
 * <a id="paid-with"></a>
 * **CE JOUR EST ARRIVÉ (task-32).** Le paragraphe qui suit annonçait, depuis la 5.1.3, que « *la
 * 357.2 posera un jour un `discard` ou un `kill` à côté de ces deux clefs, et cette fonction les
 * ignorera silencieusement jusqu'à ce qu'on les écrive* ». La task-29 (tranche 2) a servi
 * `paidWith`, et cette fonction l'écrit — c'est la prédiction tenue, à la clef près.
 *
 * **Ce n'est PAS un troisième reste à payer, et le libellé le dit** : `energy` et `power` sont ce
 * que le joueur doit encore trouver, `paidWith` ce que la **source** paie d'elle-même (357.2 — un
 * `exhaust`, un `kill`, un `spend_buff`, tous visant la source). Les mêler ferait chercher une rune
 * pour un coût qu'aucune rune ne paie. D'où deux clauses dans la même phrase plutôt qu'une liste
 * commune, et `paidWith` **hors de `parts`** : `chrome.js` y dessine des symboles de domaine, et un
 * `exhaust` n'en a pas.
 *
 * **Les identifiants sont IMPRIMÉS et jamais traduits**, la doctrine de tout ce fichier : `exhaust`
 * est le mot du moteur, celui que `riftbound:effects:coverage` compte et qu'un joueur peut
 * chercher. Lui inventer un synonyme d'écran romprait le seul lien entre ce qu'il lit et ce que le
 * dépôt mesure.
 *
 * La forme reste **ouverte par le bas** : une quatrième clef s'ajouterait de la même façon, sans
 * réécrire ce qui est servi.
 *
 * Elle rend `parts` **et** `text` parce que les deux ont un lecteur : `chrome.js` dessine les
 * parties avec le symbole de leur domaine (`cards.js domainSymbol()`, `aria-hidden`), et le `text`
 * est ce que le même nœud porte en toutes lettres pour le survol et pour un lecteur d'écran — le
 * même partage que la rangée des runes (`board.js tallyOfDomain()`).
 *
 * **Et un Power BI-DOMAINE depuis la task-172** : `powerOneOf: {domains, amount}` (135.2.e.6.c) devient une
 * partie `kind: powerOneOf` sans domaine — « 1 Mind ou Order » —, jamais réparti dans `power`.
 *
 * @param   {?{energy?: number, power?: Object<string, number>, powerOneOf?: {domains: Array<string>, amount: number}, paidWith?: Array<string>}} detail
 * @returns {{label: string, parts: Array<{kind: string, domain: ?string, amount: number, text: string}>, paidWith: Array<string>, text: string}}
 */
export function remainingCostLine(detail) {
    const parts = [];
    const energy = toCount(detail?.energy);

    if (energy > 0) {
        // « Energy » et non « énergie » : c'est le mot de la 166.1, celui que la carte imprime et
        // que le joueur cherche. Même doctrine que les `kind` d'attente — on n'invente pas un
        // synonyme d'écran pour un terme de règle.
        parts.push({ kind: 'energy', domain: null, amount: energy, text: `${energy} Energy` });
    }

    for (const [domain, due] of Object.entries(detail?.power ?? {})) {
        const amount = toCount(due);
        if (amount > 0) {
            parts.push({ kind: 'power', domain, amount, text: `${amount} ${capitalise(domain)}` });
        }
    }

    // 135.2.e.6.c (task-172) — le Power d'une carte BI-DOMAINE, payable dans l'un OU l'autre de ses
    // domaines : servi hors de `power` (`{mind: 1, order: 1}` s'y lirait « un de chaque »), donc une
    // partie à lui, sans symbole — `domain` reste `null`, et `chrome.js` l'écrit en toutes lettres.
    const oneOf = detail?.powerOneOf ?? null;
    const oneOfAmount = toCount(oneOf?.amount);
    if (oneOfAmount > 0 && Array.isArray(oneOf?.domains) && oneOf.domains.length > 0) {
        const domains = oneOf.domains.map(capitalise).join(POWER_ONE_OF_SEPARATOR);
        parts.push({ kind: 'powerOneOf', domain: null, amount: oneOfAmount, text: `${oneOfAmount} ${domains}` });
    }

    // 357.2 — ce que la SOURCE paie, et pas ce que le joueur doit. La clef est ABSENTE quand il n'y
    // en a aucun (jamais `[]`, `.agent/routing.md`), donc son absence n'écrit rien du tout.
    const paidWith = Array.isArray(detail?.paidWith) ? detail.paidWith.map(String) : [];
    const due = parts.length === 0 ? NOTHING_DUE : parts.map((part) => part.text).join(' · ');
    const paid = paidWith.length === 0 ? '' : ` · ${PAID_WITH_LABEL} : ${paidWith.join(' · ')}`;

    return {
        label: REMAINING_LABEL,
        parts,
        paidWith,
        text: `${REMAINING_LABEL} : ${due}${paid}`,
    };
}

/** 135.2.e.6.c — « l'un OU l'autre », entre les domaines d'un Power bi-domaine. */
export const POWER_ONE_OF_SEPARATOR = ' ou ';

/* Un entier positif, ou zéro. Un champ que le serveur cesserait de servir vaut « rien à payer de
   ce côté-là » et non `NaN` dans une phrase — même prudence que le `=== true` d'ailleurs. */
function toCount(value) {
    return Number.isFinite(value) && value > 0 ? Math.trunc(value) : 0;
}

function capitalise(word) {
    return String(word).charAt(0).toUpperCase() + String(word).slice(1);
}

/**
 * <a id="les-verbes-offerts"></a>
 * **Les libellés des réponses SANS OBJET** — une entrée par verbe du vocabulaire fermé
 * `AnswerVerb` (`awaiting.detail.answers`, task-172, ADR 0101).
 *
 * Un libellé par VERBE et non par question : le bouton dit ce que le joueur répond, et la règle que
 * la ligne d'attente porte à côté dit à quoi. « Accepter » sous un « *… unless its controller* »
 * ÉVITE l'instruction au lieu de la débloquer (`plateau.md#unless-a-lautre-siege`) — le libellé
 * suit le verbe servi, jamais une supposition sur ce qu'il produit.
 *
 * `SessionPlayPageTest` confronte ces clefs à `AnswerVerb::cases()` dans les deux sens : un verbe
 * servi sans libellé, ou un libellé sans verbe, rougit là.
 */
export const ANSWER_LABELS = {
    keep: 'Garder',
    done: 'Arrêter là',
    pay: 'Payer',
    accept: 'Accepter',
    decline: 'Décliner',
    amount: 'Payer',
};

/**
 * Le libellé d'un verbe — ou sa **forme brute** quand cet écran ne le connaît pas : un verbe sans
 * entrée s'affiche plutôt que de disparaître, la stance d'un `kind` inconnu.
 *
 * @param   {string} verb
 * @returns {string}
 */
export function answerLabel(verb) {
    return typeof verb === 'string' && Object.hasOwn(ANSWER_LABELS, verb) ? ANSWER_LABELS[verb] : String(verb);
}

/** Ce que la ligne de ciblage DIT, quand elle dit quelque chose — voir `#qui-vise`. */
export const TARGETING_VERB = 'vise';
export const TARGETING_STEP = 'instruction';

/**
 * <a id="qui-vise"></a>
 * **Qui demande une cible, et pour quelle instruction** — tel que l'attente `target` le sert.
 *
 * Le pendant exact de `remainingCostLine()` un cran plus haut, et pour la raison qui l'a fait
 * naître : `awaiting.detail` porte trois clefs sous `kind: target` depuis la tranche 7a
 * (`{stepIndex, source, candidates}`, `RiftboundSessionProjection` `#detail-de-cible`), et cette
 * fonction ne fait que les **mettre en français**. Rien n'y lit le texte de la carte, rien n'y
 * compte ce que la cible subira — l'action ne le porte pas non plus, délibérément
 * (`RiftboundTargetActions` `#pas-la-carte`), et c'est la surimpression de la Chain qui le dira
 * (tranche 8).
 *
 * <a id="pourquoi-le-rang"></a>
 * **Le rang est affiché, et il n'est pas décoratif** : `Icathian Rain` (ogn-248-298) pose SIX choix
 * d'affilée, tous sous le même libellé « Deal 1 to a unit ». Un écran qui tairait le rang poserait
 * six fois la même question, et le joueur ne saurait pas qu'il avance. Il est écrit **+1** parce
 * qu'il se lit — `destinationLabel()` fait déjà ce choix pour un Battlefield —, là où l'identifiant
 * composé porte le rang brut du moteur.
 *
 * **Le nombre de candidates est dit avec**, parce qu'il est la seule chose qui distingue « on te
 * demande » de « on t'informe » : une attente `target` en porte toujours au moins deux (355.10.d.2
 * fait poser une cible unique sans insérer de pas), donc le voir tomber à une serait un défaut du
 * moteur, pas une question plus simple.
 *
 * @param   {?{stepIndex?: number, source?: ?{name?: ?string}, candidates?: Array<object>}} detail
 * @returns {{verb: string, source: string, step: ?number, count: number, text: string}}
 */
export function targetLine(detail) {
    const named = detail?.source?.name ?? null;
    const source = typeof named === 'string' && named !== '' ? named : 'la carte qui vise';
    const step = Number.isInteger(detail?.stepIndex) && detail.stepIndex >= 0 ? detail.stepIndex : null;
    const count = Array.isArray(detail?.candidates) ? detail.candidates.length : 0;

    const parts = [];
    if (step !== null) {
        parts.push(`${TARGETING_STEP} ${step + 1}`);
    }
    if (count > 0) {
        parts.push(`${count} cible${count > 1 ? 's' : ''}`);
    }

    return {
        verb: TARGETING_VERB,
        source,
        step,
        count,
        text: `« ${source} » ${TARGETING_VERB}${parts.length === 0 ? '' : ` — ${parts.join(', ')}`}`,
    };
}

/** Ce que la ligne de défausse DIT, quand elle dit quelque chose — voir `#qui-defausse`. */
export const DISCARD_VERB = 'défausse';

/**
 * <a id="qui-defausse"></a>
 * **Qui doit défausser, pour quelle instruction, et combien il en reste** — tel que l'attente
 * `choice` le sert.
 *
 * Le pendant exact de `targetLine()` juste au-dessus, et il porte **une** chose de plus :
 * `remaining`. « *Discard X* » (422.5) pose X questions successives, et un écran qui ne le dirait
 * pas ferait croire à la dernière à chaque fois — c'est la seule différence de forme entre les deux
 * attentes, et elle vient d'une règle.
 *
 * **Le nombre de candidates n'est PAS dit**, à l'inverse d'une cible, et c'est un choix de règle et
 * non un oubli : les candidates d'une défausse sont la main du choisissant (108.7), donc il les a
 * sous les yeux et les compter les lui répéterait. Ce qu'il ne sait pas est *combien on lui en
 * demande*, et c'est `remaining` qui le dit.
 *
 * **Ce module ne voit jamais le `detail` de l'autre siège** : la projection l'omet (⚖️ n°1 de la
 * tranche 7b), donc `null` entre ici et la ligne se tait — ce qui est exact plutôt que prudent.
 *
 * @param   {?{stepIndex?: number, remaining?: number, source?: ?{name?: ?string}}} detail
 * @returns {{verb: string, source: string, step: ?number, remaining: number, text: string}}
 */
export function discardLine(detail) {
    const named = detail?.source?.name ?? null;
    const source = typeof named === 'string' && named !== '' ? named : 'la carte qui demande';
    const step = Number.isInteger(detail?.stepIndex) && detail.stepIndex >= 0 ? detail.stepIndex : null;
    const remaining = toCount(detail?.remaining);

    const parts = [];
    if (step !== null) {
        parts.push(`${TARGETING_STEP} ${step + 1}`);
    }
    if (remaining > 0) {
        parts.push(`${remaining} carte${remaining > 1 ? 's' : ''} à désigner`);
    }

    return {
        verb: DISCARD_VERB,
        source,
        step,
        remaining,
        text: `« ${source} » ${DISCARD_VERB}${parts.length === 0 ? '' : ` — ${parts.join(', ')}`}`,
    };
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
