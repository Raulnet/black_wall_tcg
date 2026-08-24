/*
 * LES TOUCHES DU PLATEAU — le second outil de la colonne (2026-08-24, demande de Raulnet).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci est le plus petit module de ce dossier et il va un cran plus loin : il ne
 * rend rien non plus. Il **ouvre** une modale dont le contenu est écrit dans le gabarit, et c'est
 * tout ce qu'il fait.
 *
 * <a id="le-contenu-est-statique"></a>
 * ## Le contenu est STATIQUE, et ce n'est pas une économie
 *
 * Une liste de raccourcis n'est pas un état de la partie : elle ne dépend ni d'un siège, ni d'un
 * tour, ni de ce que le moteur attend. La composer ici en ferait une **seconde vérité** à côté des
 * modules qui lient réellement les touches — celle qui se trompe le jour où l'un d'eux change de
 * geste, en silence et dans le seul endroit censé l'expliquer. Elle vit donc dans
 * `templates/session/play.html.twig`, où elle se relit dans un diff, et
 * `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()` la confronte aux
 * touches que ce dossier lie vraiment.
 *
 * <a id="pas-de-touche"></a>
 * ## L'aide n'a PAS de raccourci à elle, et c'est une décision
 *
 * `bindKey()` écoute `KeyboardEvent.code`, c'est-à-dire une **position** de touche et non le
 * caractère qu'elle produit (`keys.js`) : le `?` d'un clavier français est `Comma` avec Maj, celui
 * d'un clavier américain `Slash`. Une ligne « `?` — ouvrir cette aide » serait donc fausse pour une
 * partie des lecteurs, dans le tableau qui existe précisément pour ne pas mentir sur les touches.
 * Le bouton de la colonne reste la seule porte, et il est atteignable au Tab comme le reste.
 *
 * <a id="toujours-actif"></a>
 * ## Il n'allume rien : le bouton part actif
 *
 * C'est ce qui le distingue de son voisin. `rollback.js` **sonde** une route pour savoir si un
 * point de reprise existe (`#une-fois-allume`) parce que sa commande n'a pas toujours de cible ;
 * l'aide en a une tout de suite, donc le gabarit la sert active et personne n'a rien à faire.
 */

export class HelpDialog {
    /**
     * @param {?HTMLElement} tools `[data-tools]`, la colonne d'outils — le bouton y est cherché
     *                             comme celui du retour arrière, par son crochet et pas par sa place
     * @param {?HTMLElement} modal `#help-modal`, la documentation servie par le gabarit
     */
    constructor(tools, modal) {
        this.button = tools?.querySelector('[data-help-open]') ?? null;
        this.modal = modal ?? null;
    }

    /** L'unique écoute. */
    bind() {
        this.button?.addEventListener('click', () => this.open());
    }

    /**
     * Bootstrap ouvre, Bootstrap referme.
     *
     * `Échap` et le bouton « Fermer » sont les siens et il n'y a rien à écrire pour eux — la même
     * chose que `rollback.js`, dont la modale se referme de la même façon. Le repli sur `null` vaut
     * pour une page qui ne servirait pas la modale : ne rien faire plutôt que lever, un écran de
     * jeu n'ayant pas à tomber parce que son aide manque.
     */
    open() {
        if (this.modal === null) {
            return;
        }

        globalThis.bootstrap?.Modal?.getOrCreateInstance(this.modal)?.show();
    }
}
