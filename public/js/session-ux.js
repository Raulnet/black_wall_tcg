/*
 * L'ÉTAT UX — de la PRÉSENTATION, jamais une règle.
 *
 * Cette machine répond à une seule question : **dans quel mode d'interaction se trouve l'écran ?**
 * Elle ne décide d'aucune légalité — elle traduit ce que le moteur a déjà dit (`awaiting.kind` et
 * `legalActions`) en « ce que le joueur peut faire du doigt maintenant ». La distinction n'est pas
 * cosmétique : le jour où elle se mettrait à déduire qu'une carte est jouable, le front aurait une
 * seconde implémentation des règles, qui divergerait (`docs/getdesign.md` §12.12).
 *
 * Elle existe pour une raison très concrète : ces états étaient jusqu'ici implicites, éparpillés
 * en drapeaux locaux et en boutons désactivés, si bien que « une Command est en vol » et « la
 * partie n'attend personne » se ressemblaient à l'écran sans se ressembler du tout.
 *
 * SIX ÉTATS, ET PAS UN DE PLUS QUE CE QUE L'ÉCRAN SAIT PRODUIRE :
 *
 * | État | Ce qu'il veut dire | Qui l'installe |
 * |---|---|---|
 * | `idle` | rien n'est attendu de ce siège — le plateau se lit, il ne se joue pas | `awaiting.kind` |
 * | `choosing_mulligan` | la 117 nous est adressée : la modale attend une sélection | `awaiting.kind` |
 * | `choosing_action` | la 410.1 nous est adressée : bandeau et plateau sont jouables | `awaiting.kind` |
 * | `waiting_server` | une Command est partie, sa réponse n'est pas là | le cycle de Command |
 * | `animating` | un pas est à l'écran, le suivant sera demandé après | la boucle de pas |
 * | `blocked` | l'écran ne sait pas rendre ce qu'on lui sert — il le dit et n'offre rien | le repli bruyant |
 *
 * **`card_selected` est nommé et volontairement absent.** La spécification UX le liste, et rien
 * ne le produirait aujourd'hui : aucune interaction de cet écran n'est en deux temps — un clic sur
 * une carte cherche son action et l'envoie, la sélection du Mulligan vit dans sa modale. L'écrire
 * d'avance donnerait un état qu'aucune transition n'atteint, c'est-à-dire la valeur sans
 * producteur que ce projet refuse partout ailleurs (`AwaitingKind::producers()`). Ce qui le
 * débloquera : la première décision qui désigne **puis** confirme — une cible (756), un coût
 * composé (444), ou le glisser-déposer de la task-11.
 *
 * **Pas de table de transitions, et c'est délibéré.** Chaque changement d'état ici est commandé
 * soit par une réponse du serveur, soit par la boucle de pas ; une table qui les énumérerait
 * serait une seconde description de la boucle, capable de la contredire. Le seul enchaînement
 * qu'il faut réellement interdire — envoyer deux Commands à la fois — est gardé là où il se
 * produit, dans `CommandChannel` : un drapeau de présentation ne garde rien, il montre.
 */

/** Le vocabulaire, fermé. Un état nouveau s'ajoute avec ce qui l'installe, jamais avant. */
export const UxState = {
    Idle: 'idle',
    ChoosingMulligan: 'choosing_mulligan',
    ChoosingAction: 'choosing_action',
    WaitingServer: 'waiting_server',
    Animating: 'animating',
    Blocked: 'blocked',
};

/** Les états dans lesquels un geste de jeu est recevable — les deux qui attendent le joueur. */
const OPEN = [UxState.ChoosingMulligan, UxState.ChoosingAction];

export class UxMachine {
    /**
     * @param {HTMLElement} root l'élément qui porte `data-ux` — le corps de page, par défaut
     */
    constructor(root = document.body) {
        this.root = root;
        /* L'état d'ATTENTE, celui que la projection dit. `waiting_server`, `animating` et
           `blocked` sont des états de passage : ils le recouvrent, puis le rendent. Sans ce
           souvenir, un refus laisserait l'écran inerte jusqu'au prochain `GET /state`, alors
           que rien n'a bougé côté serveur — c'est exactement « revenir à la dernière projection
           autoritaire ». */
        this.resting = UxState.Idle;
        this.state = UxState.Idle;
        this.reflect();
    }

    /**
     * L'état que la projection installe. Il devient le repos, donc ce à quoi `restore()` revient.
     */
    rest(state) {
        this.resting = state;
        this.state = state;
        this.reflect();
    }

    /** Un état de passage, qui recouvre le repos sans l'effacer. */
    to(state) {
        this.state = state;
        this.reflect();
    }

    /** Retour au repos — après un refus, un envoi ignoré, ou un pas montré. */
    restore() {
        this.state = this.resting;
        this.reflect();
    }

    is(state) {
        return this.state === state;
    }

    /**
     * Un geste de jeu est-il recevable ?
     *
     * **Ce n'est pas une question de légalité** et il ne faut jamais le laisser le devenir : la
     * réponse ne regarde ni la carte, ni le siège, ni la phase. Elle dit seulement si l'écran est
     * en train d'attendre le joueur plutôt que le serveur. Ce qui est jouable reste décidé par
     * `legalActions`, et un geste qui n'y trouve rien ne fait rien — c'est deux gardes pour deux
     * questions différentes, pas une redondance.
     */
    accepts() {
        return OPEN.includes(this.state);
    }

    /*
     * L'état, lisible depuis le DOM.
     *
     * **Aucune feuille de style ne lit `data-ux` aujourd'hui, et c'est voulu** : cette tranche ne
     * pose aucun pixel. L'attribut sert à deux choses — vérifier l'état à l'inspecteur pendant
     * une partie, et donner aux composants de la task-11 le crochet qu'ils attendront. Poser dès
     * maintenant `[data-playable]` et l'atténuation du thème griserait TOUT le plateau, puisque
     * rien ne marque encore ce qui est jouable (`.agent/roadmap.md`, indicateur de tour).
     */
    reflect() {
        this.root.dataset.ux = this.state;
    }
}
