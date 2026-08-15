/*
 * LE CYCLE D'UNE COMMAND — ce qui part vers le moteur, et ce qui en revient.
 *
 * Une **Command** est l'intention d'un joueur transmise au moteur : `{seq, actionId}` sur
 * `POST /action`, ou la demande d'un pas sur `POST /advance`. Le mot est celui du lexique de
 * `RefusalCode` (« ni Game Action, ni Action, ni Reaction »), et ce module est le seul endroit du
 * front qui en envoie une. C'est ce qui rend le reste vrai : un geste ne peut pas contourner le
 * garde, puisqu'il n'existe pas d'autre chemin.
 *
 * QUATRE RÉPONSES ET PAS UNE DE PLUS, parce que l'écran a quatre conduites différentes :
 *
 * | Réponse HTTP | `outcome` | Ce que l'écran en fait |
 * |---|---|---|
 * | `2xx` | `accepted` | appliquer la nouvelle projection |
 * | `422` | `refused` | revenir à la dernière projection autoritaire + la phrase du code |
 * | `409` | `stale` | re-fetch **silencieux** de l'état, puis re-présentation |
 * | autre / réseau | `failed` | l'écran est cassé, on le dit et on s'arrête |
 *
 * Plus une cinquième qui ne vient pas du serveur : `dropped`, quand une Command est **déjà en
 * vol**. C'est le garde du double envoi, et il est ici plutôt que dans la vue pour une raison de
 * fond — un bouton désactivé est une *conséquence visible*, pas une garantie : il ne couvre ni le
 * clic sur une carte du plateau, ni deux modules qui postent au même instant, ni la touche
 * pressée pendant l'animation. Le garde doit vivre là où les deux passent.
 *
 * CE QUE CE MODULE NE FAIT PAS :
 *
 *  1. **Il ne peint rien.** Il rend un résultat ; la vue décide quoi en montrer. Un module qui
 *     écrirait lui-même dans la boîte d'erreur serait un second propriétaire de l'écran.
 *  2. **Il ne relit pas l'état.** `GET /state` reste le seul chemin par lequel un état atteint
 *     l'écran, et il appartient à `session-play.js`.
 *  3. **Il ne juge aucune légalité.** Un `422` est lu, jamais anticipé : le front n'a pas de
 *     seconde implémentation des règles à consulter avant d'envoyer.
 */

/**
 * Ce qu'une Command a produit. Vocabulaire **fermé** : un appelant fait un cas par valeur, et une
 * sixième ne s'ajoute qu'avec la conduite qui va avec.
 */
export const Outcome = {
    Accepted: 'accepted',
    Refused: 'refused',
    Stale: 'stale',
    Failed: 'failed',
    Dropped: 'dropped',
};

/**
 * Les refus du moteur — `RefusalCode`, le vocabulaire fermé du plugin, en snake_case.
 *
 * **La phrase est ici et pas dans le payload**, exactement comme les libellés d'action de
 * `session-turn.js` : le message que le serveur envoie est un texte de règle en anglais, écrit
 * pour le journal et pour les tests, et un serveur qui enverrait la phrase d'écran déciderait de
 * la langue de l'interface. Le code, lui, est stable — c'est toute la raison d'être de
 * `RefusalCode` : « le code dit *ce qui* n'allait pas, le `rule` dit *qui* l'a refusé ».
 *
 * **Cette table n'a pas à être complète, et elle ne le restera pas.** Les tranches suivantes du
 * chantier ajoutent leurs codes au moment où elles créent le refus ; d'ici là, un code qu'elle ne
 * connaît pas s'affiche en forme brute (voir `raw()`) — bruyant, jamais silencieux. C'est le même
 * principe qu'un `kind` inconnu, et c'est ce qui autorise cette table à être en retard sans jamais
 * mentir.
 *
 * La phrase s'adresse à un **joueur** : elle dit ce qui bloque, pas quelle classe a levé.
 */
const REFUSALS = {
    action_not_offered: 'Cette action n’est plus proposée.',
    added_resources_spent: 'Impossible d’annuler : ce que cette carte avait ajouté est déjà dépensé.',
    card_adds_nothing: 'Cette carte n’ajoute aucune ressource.',
    card_already_exhausted: 'Cette carte est déjà épuisée.',
    card_already_readied: 'Cette carte est déjà prête.',
    card_not_on_board: 'Cette carte n’est pas sur votre plateau.',
    chain_not_empty: 'Impossible tant que la Chain n’est pas résolue.',
    no_priority: 'Vous n’avez pas la Priority.',
    nobody_is_awaited: 'La partie n’attend personne : c’est au moteur de jouer.',
    not_your_seat: 'Ce n’est pas à vous de décider.',
    recycled_rune_moved: 'Cette rune recyclée n’est plus là où elle avait été mise.',
    rune_domain_unknown: 'Le domaine de cette rune est inconnu : son Power n’aurait pas de couleur.',
    rune_not_floating: 'Cette rune n’est plus reprenable.',
    seat_cannot_decide: 'Ce siège ne sait pas décider : ni comportement, ni deck.',
    session_has_no_state: 'Cette partie n’a aucun état : son montage n’a rien écrit.',
    unknown_ability_verb: 'Cette carte ne sait pas faire cela.',
    wrong_turn_position: 'Le tour n’est plus à la position que cette action supposait.',
};

/**
 * Les refus du **transport** — décidés par les contrôleurs, en MAJUSCULES.
 *
 * Deux tables et non une, parce que les deux vocabulaires n'ont ni le même propriétaire ni la même
 * durée de vie : `RefusalCode` est un enum du plugin qu'un test verrouille dans les deux sens, ces
 * codes-ci sont écrits à la main dans `src/Api/`. Les mélanger ferait croire qu'un jour un moteur
 * pourrait refuser `NOT_A_PLAYER`.
 *
 * `STALE_SEQUENCE` n'y figure pas **exprès** : un `409` ne s'affiche jamais, il se resynchronise.
 * Lui écrire une phrase serait promettre un message que rien ne montre.
 *
 * Six entrées, qui sont exactement les codes que les trois routes de cet écran peuvent rendre —
 * `POST /action`, `POST /advance` et `GET /state`. `STALE_REVISION` existe ailleurs dans
 * `src/Api/` (le constructeur de deck) et n'a rien à faire ici : une table qui traduirait des
 * refus qu'aucune de ses routes ne produit serait invérifiable.
 */
const TRANSPORT = {
    UNAUTHENTICATED: 'Il faut un compte pour jouer un siège.',
    NOT_A_PLAYER: 'Vous ne tenez aucun siège dans cette partie.',
    INVALID_PAYLOAD: 'Requête mal formée — c’est un défaut de cet écran, pas un refus de règle.',
    UNSUPPORTED_GAME: 'Ce jeu n’a pas de moteur de partie.',
    // Trois codes disent « pas d'état » — celui-ci, `NO_SNAPSHOT`, et `session_has_no_state` côté
    // moteur. Leurs phrases sont distinctes exprès : lire celle qui s'affiche doit suffire à
    // savoir lequel des trois chemins a échoué, sinon la table ne vaut pas mieux qu'un code brut.
    NO_STATE: 'Cette partie n’a pas d’état sur lequel avancer.',
    NO_SNAPSHOT: 'Cette partie n’a aucun état enregistré.',
    // Les deux du retour arrière (`POST /rollback`), quatrième route de cet écran. Ajoutées ici et
    // pas ailleurs pour la raison écrite au-dessus : cette table porte exactement les codes que les
    // routes de cet écran peuvent rendre, et une entrée sans producteur serait invérifiable.
    ALREADY_AT_TARGET: 'C’est déjà l’état courant : il n’y a rien à reprendre.',
    LIFECYCLE_REFUSED: 'L’état a bien été repris, mais le statut de la partie n’a pas pu suivre.',
};

/**
 * Le canal des Commands — **un seul en vol à la fois**.
 *
 * Le garde est un simple drapeau et non une file d'attente, et c'est une décision : une Command
 * mise en file serait rejouée contre un `seq` périmé, donc refusée par un `409` une milliseconde
 * plus tard. Le second geste ne doit pas être différé, il doit ne pas avoir lieu.
 */
export class CommandChannel {
    constructor() {
        this.inFlight = false;
    }

    /**
     * Envoie une Command et classe la réponse.
     *
     * @param   {string} url  la route, lue dans un `data-*` du gabarit — jamais concaténée ici
     * @param   {object} body le payload, `{seq, actionId}` ou `{seq}`
     * @returns {Promise<{outcome: string, data?: object, meta?: object, code?: ?string,
     *                    rule?: ?string, message?: string, latestSequence?: ?number}>}
     */
    async send(url, body) {
        if (this.inFlight) {
            return { outcome: Outcome.Dropped };
        }

        this.inFlight = true;

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(body),
            });

            return classify(response, await response.json());
        } catch (error) {
            // Ni refus ni conflit : le réseau, ou une réponse qui n'est pas du JSON. Le message
            // du navigateur est ce qu'on a de plus vrai — inventer « une erreur est survenue »
            // retirerait la seule information exploitable.
            return { outcome: Outcome.Failed, message: error.message };
        } finally {
            // Dans un `finally`, parce qu'un canal resté bloqué après une panne réseau ne
            // laisserait plus jamais jouer, et que rien à l'écran ne dirait pourquoi.
            this.inFlight = false;
        }
    }
}

/**
 * Le statut HTTP décide, pas la forme du corps.
 *
 * `409` et `422` sont deux situations que rien ne permet de confondre — l'un dit « votre écran est
 * en retard », l'autre « la règle dit non » — et les distinguer sur autre chose que le statut
 * reviendrait à deviner ce que le contrôleur a déjà déclaré.
 */
function classify(response, payload) {
    if (response.ok && payload?.success === true) {
        return { outcome: Outcome.Accepted, data: payload.data, meta: payload.meta };
    }

    const error = payload?.error ?? {};

    if (response.status === 409) {
        return { outcome: Outcome.Stale, latestSequence: error.latestSequence ?? null };
    }

    const named = {
        code: error.code ?? null,
        rule: error.rule ?? null,
        message: phraseFor(error),
    };

    return response.status === 422
        ? { outcome: Outcome.Refused, ...named }
        : { outcome: Outcome.Failed, ...named };
}

/**
 * La phrase d'un refus, par son code — ou sa forme brute, quand cet écran ne le connaît pas.
 *
 * Exportée parce que `GET /state` refuse lui aussi (`NO_SNAPSHOT`) sans passer par le canal : une
 * lecture n'est pas une Command, mais elle mérite la même phrase, et deux tables donneraient deux
 * français pour un même code.
 */
export function phraseFor(error) {
    const code = error?.code ?? null;

    // `Object.hasOwn` et pas un simple accès : sans lui, un code nommé `constructor` ou `toString`
    // trouverait une valeur héritée d'`Object.prototype` et la table cesserait d'être fermée pour
    // de bon. Le repli bruyant ne doit pas pouvoir être contourné par un nom bien choisi.
    return own(REFUSALS, code) ?? own(TRANSPORT, code) ?? raw(code, error?.rule ?? null);
}

function own(table, code) {
    return code !== null && Object.hasOwn(table, code) ? table[code] : null;
}

/*
 * La forme brute — le repli **bruyant**.
 *
 * Elle se lit mal, et c'est le but : elle doit donner envie d'ajouter une ligne à la table plutôt
 * que de passer à autre chose. Elle reste exacte, en portant le code ET la règle, de sorte qu'un
 * refus jamais traduit soit tout de même diagnosticable depuis une capture d'écran.
 *
 * Un refus **sans** code n'est pas un cas de bord théorique : c'est ce qu'on verrait si un jour un
 * `422` sortait d'ailleurs que du moteur. Le dire vaut mieux qu'afficher « undefined ».
 */
function raw(code, rule) {
    if (!code) {
        return 'Refus sans code — cet écran ne peut pas dire ce qui a été refusé.';
    }

    return `Refus « ${code} » que cet écran ne sait pas nommer${rule ? ` (règle ${rule})` : ''}.`;
}
