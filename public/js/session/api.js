/*
 * LE SEUL MODULE DE CET ÉCRAN QUI PARLE HTTP.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci n'est même pas un module de rendu — il transporte, il classe la réponse,
 * et il rend un résultat. Il ne peint rien et ne lit aucune règle.
 *
 * <a id="quatre-reponses"></a>
 * ## QUATRE RÉPONSES ET PAS UNE DE PLUS
 *
 * Parce que l'écran a exactement quatre conduites différentes :
 *
 * | Réponse HTTP | `outcome` | Ce que l'écran en fait |
 * |---|---|---|
 * | `2xx` | `accepted` | relire l'état et le rendre |
 * | `422` | `refused` | afficher le code fermé, la phrase et la règle ; ne rien changer |
 * | `409 STALE_SEQUENCE` | `stale` | relire l'état **sans rien annoncer** — l'écran était en retard |
 * | autre / réseau | `failed` | l'écran est cassé, on le dit et on s'arrête |
 *
 * **La troisième ligne portait « `409` » tout court jusqu'à la tranche 8**, et c'était vrai tant que
 * les trois routes de ce module n'avaient qu'un seul `409` à rendre. Le retour arrière en a **trois**
 * (`.agent/routing.md`) : `STALE_SEQUENCE`, mais aussi `ALREADY_AT_TARGET` (la cible n'est pas
 * antérieure) et `LIFECYCLE_REFUSED` (le workflow ne sait pas décrire l'état repris). Les deux
 * derniers demandent une phrase, et le statut seul les aurait fait **disparaître en silence** — le
 * seul défaut que `toast.js` `#toastfor` interdit. Voir `classify()`.
 *
 * Plus une cinquième qui ne vient pas du serveur : `dropped`, quand une Command est **déjà en
 * vol**. C'est le garde du double envoi, et il est ici plutôt que dans la vue pour une raison de
 * fond — un bouton désactivé est une *conséquence visible*, pas une garantie : il ne couvre ni
 * deux modules qui postent au même instant, ni une touche pressée pendant une animation. Le garde
 * doit vivre là où tout passe, c'est-à-dire ici, puisqu'il n'existe pas d'autre chemin.
 *
 * ## CE QU'IL NE FAIT PAS
 *
 *  1. **Il ne peint rien.** Un module qui écrirait lui-même dans la boîte d'erreur serait un
 *     second propriétaire de l'écran.
 *  2. **Il ne construit aucune URL.** Elles viennent toutes des `data-*` du gabarit, où `path()`
 *     les a écrites — concaténer une route côté navigateur en ferait une constante que rien ne
 *     mettrait à jour.
 *  3. **Il ne juge aucune légalité.** Un `422` est LU, jamais anticipé. Il n'y a pas de seconde
 *     implémentation des règles à consulter avant d'envoyer, et il ne doit pas en apparaître une.
 *
 * **Il est écrit et testé avant d'avoir un appelant qui poste** (`tests/js/unit/session-api.test.js`).
 * La tranche 1 ne connaît aucun geste de jeu : seuls `readState()` et `advance()` tournent. Le
 * chemin d'`action()` existe quand même, parce que le circuit d'erreur est ce que les tranches
 * suivantes brancheront, et qu'une moitié écrite d'avance ne coûte rien quand elle est éprouvée.
 */

/**
 * Ce qu'un appel a produit. Vocabulaire **fermé** : un appelant fait un cas par valeur, et une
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
 * **La phrase est ici et pas dans le payload**, et c'est une frontière et non un confort : le
 * message que le serveur envoie est un texte de règle en anglais, écrit pour le journal et pour
 * les tests, et un serveur qui enverrait la phrase d'écran déciderait de la langue de l'interface.
 * Le code, lui, est stable — c'est toute la raison d'être de `RefusalCode` : « le code dit *ce qui*
 * n'allait pas, le `rule` dit *qui* l'a refusé ».
 *
 * **L'enum entier, et un test le tient** : `SessionScreenVocabularyTest` confronte ces clefs à
 * `RefusalCode::cases()` dans les deux sens (task-172). Un code qu'elle ne connaîtrait pas s'affiche
 * en forme brute (voir `raw()`) — bruyant, jamais silencieux, exactement comme un `awaiting.kind`
 * inconnu.
 *
 * La phrase s'adresse à un **joueur** : elle dit ce qui bloque, pas quelle classe a levé.
 */
const REFUSALS = {
    ability_already_used_this_turn: 'Cette capacité a déjà été utilisée ce tour-ci.',
    action_not_offered: 'Cette action n’est plus proposée.',
    added_resources_spent: 'Impossible d’annuler : ce que cette carte avait ajouté est déjà dépensé.',
    additional_cost_not_offered: 'Cette carte n’offre pas ce coût additionnel.',
    card_adds_nothing: 'Cette carte n’ajoute aucune ressource.',
    card_already_empowered: 'Cette carte est déjà Empowered.',
    card_already_exhausted: 'Cette carte est déjà épuisée.',
    card_already_readied: 'Cette carte est déjà prête.',
    card_not_on_board: 'Cette carte n’est pas sur votre plateau.',
    chain_not_empty: 'Impossible tant que la Chain n’est pas résolue.',
    cost_not_payable: 'Vous ne pouvez pas payer le coût de cette carte.',
    effect_not_executable: 'Le moteur ne sait pas exécuter l’effet de cette carte.',
    illegal_location: 'Cette carte ne peut pas entrer à cet endroit.',
    no_legal_target: 'Aucune cible légale n’existe pour cette carte.',
    no_other_card_finalized: 'Aucune autre carte n’a été jouée ce tour-ci : [Legion] n’est pas active.',
    no_priority: 'Vous n’avez pas la Priority.',
    nobody_is_awaited: 'La partie n’attend personne : c’est au moteur de jouer.',
    not_a_reaction: 'Seule une Reaction peut être jouée maintenant.',
    not_during_showdown: 'Impossible pendant un Showdown.',
    not_in_hand: 'Cette carte n’est ni dans votre main ni dans votre Champion Zone.',
    not_playable_from_trash: 'Cette carte ne peut pas être jouée depuis le Trash.',
    not_your_seat: 'Ce n’est pas à vous de décider.',
    nothing_to_withdraw: 'Il n’y a plus rien à reprendre : cette carte a fini d’être jouée.',
    recycled_rune_moved: 'Cette rune recyclée n’est plus là où elle avait été mise.',
    rune_domain_unknown: 'Le domaine de cette rune est inconnu : son Power n’aurait pas de couleur.',
    rune_not_floating: 'Cette rune n’est plus reprenable.',
    seat_cannot_decide: 'Ce siège ne sait pas décider : ni comportement, ni deck.',
    session_has_no_state: 'Cette partie n’a aucun état : son montage n’a rien écrit.',
    source_not_at_a_battlefield: 'Cette capacité ne s’utilise que depuis un Battlefield.',
    unit_not_controlled: 'Vous ne contrôlez pas cette unité.',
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
 * `STALE_SEQUENCE` n'y figure pas **exprès** : ce `409`-là ne s'affiche jamais, il se resynchronise.
 * Lui écrire une phrase serait promettre un message que rien ne montre.
 *
 * **Huit entrées depuis la tranche 8**, et les deux dernières sont arrivées avec la route qui les
 * produit — c'est le contrat que cette table s'était donné : « une table qui traduirait des refus
 * qu'aucun de ses appels ne provoque serait invérifiable ». Le retour arrière (`GET`/`POST
 * /rollback`) est le cinquième appel de ce module, et il rend `ALREADY_AT_TARGET` et
 * `LIFECYCLE_REFUSED` en plus des six autres.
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
    // Les deux `409` NOMMÉS du retour arrière. Ils disent tous deux « ce geste n'a pas eu lieu », et
    // leurs phrases sont distinctes parce que la conduite l'est : la première demande de choisir un
    // tour plus ancien, la seconde ne se règle pas depuis l'écran.
    ALREADY_AT_TARGET: 'Un retour va vers l’arrière : cet état est déjà le courant, ou plus récent.',
    LIFECYCLE_REFUSED: 'La partie ne sait pas décrire l’état repris — son statut n’a pas suivi.',
};

/**
 * `GET /state` — **le seul chemin par lequel un état atteint l'écran**.
 *
 * Ce n'est pas une Command : rien n'est écrit, donc rien à garder contre un double envoi et aucun
 * `seq` à faire vieillir. Elle emprunte tout de même la table de phrases, parce qu'un `NO_SNAPSHOT`
 * est un code fermé comme les autres et que deux tables donneraient deux français pour un refus.
 *
 * @param   {string} url la route, lue dans `[data-state-url]`
 * @returns {Promise<{outcome: string, data?: object, meta?: object, code?: ?string, rule?: ?string,
 *                    message?: string}>}
 */
export function readState(url) {
    return read(url);
}

/**
 * `GET /journal` — **ce qui a décidé**, et le tiroir de mise au point de la tranche 8.
 *
 * Une lecture de plus et pas une Command : rien n'est écrit, donc aucun `seq` ne part et aucun
 * garde du double envoi ne s'applique. Elle est **appelée à l'ouverture du tiroir**, jamais dans la
 * boucle d'état : un journal n'est pas un état, et §12.12 n'a pas à le rafraîchir.
 *
 * @param   {string} url la route, lue dans `[data-journal-url]`
 * @returns {Promise<{outcome: string, data?: Array<object>, meta?: object, code?: ?string,
 *                    rule?: ?string, message?: string}>}
 */
export function readJournal(url) {
    return read(url);
}

/**
 * `GET /rollback` — **les points de reprise**, le premier état de chaque tour, le courant exclu.
 *
 * Des rangs et des numéros de tour, jamais une carte : c'est ce qui permet à cette lecture de ne
 * demander **aucun siège** là où le `POST` de la même route en exige un (`.agent/routing.md`).
 *
 * @param   {string} url la route, lue dans `[data-targets-url]`
 * @returns {Promise<{outcome: string, data?: {targets: Array<object>}, meta?: object,
 *                    code?: ?string, rule?: ?string, message?: string}>}
 */
export function readRollbackTargets(url) {
    return read(url);
}

/**
 * Le `GET` des trois lectures — **une seule implémentation**, parce qu'elles ne diffèrent que par
 * leur route.
 *
 * Elles empruntent toutes la table de phrases : un `NO_SNAPSHOT` est un code fermé comme les
 * autres, et deux tables donneraient deux français pour un refus.
 */
async function read(url) {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });

        return classify(response, await response.json());
    } catch (error) {
        return { outcome: Outcome.Failed, code: null, rule: null, message: error.message };
    }
}

/**
 * Le canal des Commands — **une seule en vol à la fois**.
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
     * `POST /advance` — **un** pas du moteur, et un seul.
     *
     * `seq` vient de la projection qu'on a sous les yeux, jamais d'un compteur local : deux onglets
     * ouverts sur la même partie recevraient sinon deux boucles qui la dérouleraient deux fois plus
     * vite. Un numéro périmé reçoit un `409`, que l'appelant traite en relisant l'état.
     *
     * @param {string} url
     * @param {number} seq
     */
    advance(url, seq) {
        return this.send(url, { seq });
    }

    /**
     * `POST /action` — le geste d'un joueur, rejoué **par son identifiant**.
     *
     * Le siège n'est pas dans le payload : il se déduit de l'utilisateur authentifié
     * (`.agent/routing.md`), et un siège que le client nommerait serait un siège dont il pourrait
     * mentir. `actionId` est un identifiant que le **moteur** a produit ; ce module ne le compose
     * jamais, il le transporte.
     *
     * @param {string} url
     * @param {number} seq
     * @param {string} actionId
     */
    action(url, seq, actionId) {
        return this.send(url, { seq, actionId });
    }

    /**
     * `POST /rollback` — **reprendre la partie depuis un état antérieur** (tranche 8).
     *
     * C'est le seul geste d'écriture de la tranche, et il passe par le **même** canal que les
     * autres pour la raison qui n'a jamais changé : un seul chemin HTTP, donc un seul garde du
     * double envoi. `target` est un **rang de snapshot** que `GET /rollback` a listé — le navigateur
     * ne le compose pas plus qu'il ne compose un `actionId`, il le transporte.
     *
     * **Il n'efface rien, il ajoute** (`.agent/database.md`) : la réponse porte le rang qu'on
     * quitte, celui qu'on reprend, et le rang NEUF que la copie a écrit. L'écran n'en lit aucun —
     * il recharge `GET /state`, qui reste le seul chemin par lequel un état l'atteint.
     *
     * @param {string} url
     * @param {number} seq
     * @param {number} target
     */
    rollback(url, seq, target) {
        return this.send(url, { seq, target });
    }

    /**
     * @param   {string} url  la route, lue dans un `data-*` du gabarit — jamais concaténée ici
     * @param   {object} body `{seq}` ou `{seq, actionId}`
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
            // Ni refus ni conflit : le réseau, ou une réponse qui n'est pas du JSON. Le message du
            // navigateur est ce qu'on a de plus vrai — inventer « une erreur est survenue »
            // retirerait la seule information exploitable.
            return { outcome: Outcome.Failed, code: null, rule: null, message: error.message };
        } finally {
            // Dans un `finally`, parce qu'un canal resté bloqué après une panne réseau ne
            // laisserait plus jamais jouer, et que rien à l'écran ne dirait pourquoi.
            this.inFlight = false;
        }
    }
}

/**
 * Le statut HTTP décide, pas la forme du corps — **sauf pour distinguer les trois `409`**.
 *
 * `409` et `422` restent deux situations que rien ne permet de confondre : l'un dit « votre écran
 * est en retard », l'autre « la règle dit non ». Ce qui a changé à la tranche 8 est qu'un `409` ne
 * dit plus une seule chose.
 *
 * <a id="trois-409"></a>
 * **`STALE_SEQUENCE` est le code qui veut dire « votre écran est en retard », et le statut ne le
 * disait que par coïncidence** — parce que les trois premières routes de ce module n'avaient que
 * celui-là. Le retour arrière (task-09) en rend deux autres, `ALREADY_AT_TARGET` et
 * `LIFECYCLE_REFUSED`, qui sont des refus du **geste** : les traiter en `stale` les ferait
 * disparaître sans un mot (`toast.js` : « un `409` n'est rien »), et le joueur verrait son bouton
 * ne rien faire.
 *
 * Ils rendent donc `refused` — la conduite exacte de leur ligne dans la table du haut : « afficher
 * le code fermé, la phrase et la règle ; ne rien changer ». **Le vocabulaire de sortie ne bouge
 * pas** (cinq valeurs), et un `409` **sans code** reste `stale` : c'est la forme que tout `409`
 * avait avant que celui-ci en nomme deux, donc la lecture prudente est celle qui ne montre rien.
 *
 * Exportée pour le test unitaire : c'est la seule décision de ce module, et elle mérite d'être
 * éprouvée sans passer par `fetch`.
 */
export function classify(response, payload) {
    if (response.ok && payload?.success === true) {
        return { outcome: Outcome.Accepted, data: payload.data, meta: payload.meta };
    }

    const error = payload?.error ?? {};

    if (response.status === 409 && isResync(error.code ?? null)) {
        return { outcome: Outcome.Stale, latestSequence: error.latestSequence ?? null };
    }

    const named = {
        code: error.code ?? null,
        rule: error.rule ?? null,
        message: phraseFor(error),
    };

    return response.status === 422 || response.status === 409
        ? { outcome: Outcome.Refused, ...named }
        : { outcome: Outcome.Failed, ...named };
}

/**
 * Ce `409` demande-t-il une resynchronisation silencieuse, ou porte-t-il un refus à dire ?
 *
 * Voir « [trois 409](#trois-409) ». Le nom est celui du code du contrôleur, recopié tel quel :
 * inventer un synonyme ici ferait deux vocabulaires pour un même refus.
 *
 * @param {?string} code
 */
export function isResync(code) {
    return code === null || code === undefined || code === 'STALE_SEQUENCE';
}

/**
 * La phrase d'un refus, par son code — ou sa forme brute, quand cet écran ne le connaît pas.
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
 */
function raw(code, rule) {
    if (!code) {
        return 'Refus sans code — cet écran ne peut pas dire ce qui a été refusé.';
    }

    return `Refus « ${code} » que cet écran ne sait pas nommer${rule ? ` (règle ${rule})` : ''}.`;
}
