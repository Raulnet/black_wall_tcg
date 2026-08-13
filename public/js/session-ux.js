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
 * NEUF ÉTATS, ET PAS UN DE PLUS QUE CE QUE L'ÉCRAN SAIT PRODUIRE :
 *
 * | État | Ce qu'il veut dire | Qui l'installe |
 * |---|---|---|
 * | `idle` | rien n'est attendu de ce siège — le plateau se lit, il ne se joue pas | `awaiting.kind` |
 * | `choosing_mulligan` | la 117 nous est adressée : la modale attend une sélection | `awaiting.kind` |
 * | `choosing_action` | la 410.1 nous est adressée : bandeau et plateau sont jouables | `awaiting.kind` |
 * | `card_selected` | une carte de la main est désignée, rien n'est parti | le geste de sélection |
 * | `choosing_payment` | la 444 nous est adressée : une façon de payer doit être dite | `awaiting.kind` |
 * | `reacting` | la 359.3.c nous est adressée : la fenêtre de Reactions est ouverte | `awaiting.kind` |
 * | `waiting_server` | une Command est partie, sa réponse n'est pas là | le cycle de Command |
 * | `animating` | un pas est à l'écran, le suivant sera demandé après | la boucle de pas |
 * | `blocked` | l'écran ne sait pas rendre ce qu'on lui sert — il le dit et n'offre rien | le repli bruyant |
 *
 * **`card_selected` a enfin un producteur, et c'est la task-11 qui l'a apporté** — la task-10
 * l'avait nommé absent en annonçant ce qui le débloquerait : « la première décision qui désigne
 * **puis** confirme ». C'est le jeu d'une carte de la main (353) : le coût composé de la 444 peut
 * ouvrir une seconde question, donc désigner ne peut plus valoir envoyer. Il est **de passage**
 * (`to()`) et jamais de repos : `restore()` doit ramener à l'attente que la projection dit, pas à
 * une sélection que le joueur n'a pas refaite.
 *
 * **Le clic sur une carte du PLATEAU reste en un temps**, et ce n'est pas une inconséquence :
 * `exhaust` / `ready` / `recycle` n'ouvrent aucune seconde question — le moteur n'offre jamais les
 * deux premières sur la même carte, et UX §96 refuse explicitement de demander une décision quand
 * aucune décision réelle n'existe. Le SELECT→COMMIT de UX §95 est exigé « tant qu'un Choice reste
 * incomplet », ce qui n'est le cas que pour la main.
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
    CardSelected: 'card_selected',
    ChoosingPayment: 'choosing_payment',
    Reacting: 'reacting',
    WaitingServer: 'waiting_server',
    Animating: 'animating',
    Blocked: 'blocked',
};

/** Les états dans lesquels un geste de jeu est recevable — ceux qui attendent le joueur. */
const OPEN = [
    UxState.ChoosingMulligan,
    UxState.ChoosingAction,
    UxState.CardSelected,
    UxState.ChoosingPayment,
    UxState.Reacting,
];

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
     * **Une feuille de style le lit désormais** (`rb-bd-play.css`), ce que la task-10 annonçait en
     * posant l'attribut sans style : la main ne s'atténue que hors des états qui l'ouvrent, de
     * sorte qu'un éventail toujours en relief ne promette pas un geste indisponible. Le crochet
     * reste avant tout un aveu lisible à l'inspecteur — `data-ux` dit dans quoi l'écran est, jamais
     * ce qui est jouable, qui est et reste `legalActions`.
     */
    reflect() {
        this.root.dataset.ux = this.state;
    }
}
