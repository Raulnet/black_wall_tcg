/*
 * LE POINT D'ENTRÉE DE LA VUE DE PARTIE — la seule balise `<script type="module">` du gabarit.
 *
 * <a id="le-principe"></a>
 * # LE JS REND ET ENVOIE UN GESTE, IL NE DÉCIDE RIEN
 *
 * Décision de Raulnet du 2026-08-16 : tout le JavaScript de cet écran a été supprimé (commit
 * `c0a05e5`) parce que ces onze modules portaient de la logique métier — surlignage des cartes
 * jouables calculé à l'écran, modale de paiement qui pré-choisissait les runes, consommation
 * directe de `legalActions`. Il se réécrit **interaction par interaction**, sur ce principe unique,
 * rappelé en tête de chaque module :
 *
 *  - aucune légalité calculée dans le navigateur ;
 *  - aucun surlignage « jouable », aucun choix pré-fait ;
 *  - **aucune lecture de `legalActions`** — le champ n'est PLUS SERVI depuis la sous-tranche 5.5
 *    (2026-08-20), la clef étant absente de la réponse ; ce dossier ne le nomme nulle part, et
 *    c'est cette absence de lecteur qui a rendu le retrait possible ;
 *  - toute question vient du back (`projection.awaiting`), toute erreur vient du back (`422` +
 *    `RefusalCode` + règle), et le front l'affiche.
 *
 * ## Ce que les tranches livrées font, et rien de plus
 *
 * 1. **Charger** `GET /api/sessions/{id}/state` à l'ouverture et rendre le plateau (tranche 1) ;
 * 2. **Avancer** — `POST /advance` tant qu'un pas revient, avec **arrêt à chaque fin de tour** et
 *    un bouton « Tour suivant » qui relance (tranche 1) ;
 * 3. **Le Mulligan** (117) — la modale de §12.11, le premier geste que cet écran envoie, et donc le
 *    premier `422` qu'un joueur y lit (tranche 2) ;
 * 4. **Finir son tour** (305) — un bouton, un identifiant, et le premier geste du TOUR (tranche 3).
 *    Passer et finir le tour sont le même mot : la Main Phase est la seule position qui attende un
 *    joueur, donc la passer termine ce qui restait à décider (`turn.js` `#un-seul-geste`) ;
 *    **ce bouton porte un second verbe depuis la sous-tranche 5.4** — la passe de Priority de la
 *    fenêtre de Réactions (338.1.b, 339), sur le même nœud (`turn.js` `#un-seul-bouton`) ;
 * 5. **Taper une rune** (164.2) — épuiser, recycler, et défaire l'un ou l'autre (tranche 4). Le
 *    premier geste qui produise une RESSOURCE, et celui sur lequel le paiement de la tranche 5
 *    s'appuie (`runes.js` `#les-gestes`) ;
 * 6. **Poser une carte** (353 + 355.2) — un glisser-déposer de la main vers une cible de dépôt, et
 *    l'identifiant COMPOSÉ depuis la case où elle tombe (sous-tranche 5.2, `drag.js`
 *    `#la-case-compose`). Le paiement suit tout seul : depuis 5.1.2, le moteur paie depuis le pool
 *    ou laisse la carte Pending en attendant les taps du geste précédent.
 * 7. **La carte qui attend son paiement, et sa reprise** (354.2, 444.2.a → 358.5) — elle se rend
 *    dans l'hôte Chain, la ligne d'attente dit ce qu'il RESTE à payer, et le clic droit répété la
 *    reprend (sous-tranche 5.3, `chain.js` `#ou-elle-se-rend`). C'est la moitié visible des deux
 *    précédentes : depuis 5.1.2 une carte posée à pool vide quittait la main sans se montrer nulle
 *    part.
 * 8. **La fenêtre de Réactions, et la passe de Priority** (359.3.c, 338.1.b, 339) — le bandeau
 *    « Vous pouvez réagir », le second verbe du bouton, et le sort **finalisé** rendu dans l'hôte
 *    Chain (sous-tranche 5.4, `chain.js` `#le-sort-finalise`). Jouer une Reaction dans la fenêtre
 *    n'a coûté **aucune ligne** : c'est le glisser-déposer de 5.2, la 338.1.a.4 disant
 *    « *following the steps of playing a card* ».
 * 9. **Déplacer une unité** (144) et **passer le Focus** (347.2) — le glissé de 5.2 sur une carte
 *    déjà posée, avec son chemin clavier (armer, puis choisir la destination), et le TROISIÈME
 *    verbe du même bouton (tranche 6, `move.js` `#la-regle`, `turn.js` `#trois-passes`).
 * 10. **Choisir une cible** (355.8) — le clic sur une candidate que le moteur a énumérée, et la
 *    ligne d'attente qui dit QUI demande (tranche 7a, `target.js` `#la-question-est-servie`). C'est
 *    le seul geste de ce dossier dont le front ne pouvait pas composer l'identifiant tout seul : un
 *    rang d'instruction n'est pas devinable, donc il a fallu que l'attente le SERVE — la porte que
 *    la sous-tranche 5.5 avait fermée en le nommant.
 *
 * 11. **Défausser une carte** (422.1.a) — le glissé de la main vers la **défausse**, et le premier
 *    geste de ce dossier qui réponde à une question posée AU MILIEU d'une résolution (419.3). Sa
 *    question est servie comme celle du ciblage, à une chose près : son `detail` est **absent** pour
 *    l'autre siège, la main étant une zone privée (108.7, 422.1.a) — voir `discard.js`
 *    `#la-question-est-servie`.
 *
 *    **Depuis la task-173, 10 et 11 sont UNE désignation** (`designate.js`) : une candidate servie se
 *    marque là où elle est dessinée — le plateau, la main, un Battlefield, la Legend Zone, le tiroir
 *    du Trash —, et ce qu'aucune case ne dessine passe au panneau des réponses, en faces
 *    (`answers.js` `#les-faces-sans-case`). `discard.js` n'y garde que le glissé vers la défausse.
 *
 * 12. **Lire la partie, et y revenir** (tranche 8) — les trois derniers hôtes du gabarit cessent
 *    d'être inertes, et le quatrième (la Chain) s'ouvre en entier :
 *
 *    - le **tiroir de journal** (`journal.js`), qui imprime les identifiants de `session_decisions`
 *      sans en traduire aucun, et qui donne enfin son lecteur au temps 3 du cycle du plan
 *      (`.agent/plan-de-deck.md`) — la version consignée contre celle que le dépôt dérive ;
 *    - le **tiroir du Trash** (`trash.js`, 108.2.d), un pour les deux sièges, la case cliquée
 *      disant lequel ;
 *    - la **surimpression de la Chain** en entier (`chain.js` `#la-surimpression-entiere`) — la
 *      tête, « résout du haut », l'ordre inversé (340.1), les capacités, le voile, et l'état
 *      SUSPENDU de la 7b ;
 *    - le **retour arrière** (`rollback.js`), seul geste d'écriture de la tranche : il n'efface
 *      rien, il ajoute un état de plus.
 *
 * 13. **Ordonner des déclenchements simultanés** (382, 383.3.d) — la mini-tranche de plateau de la
 *    task-40, et la DERNIÈRE des neuf attentes du contrat de §12.12 à recevoir sa porte humaine.
 *    C'est le seul geste de cet écran dont la réponse soit une **permutation** et non une
 *    désignation, d'où la grammaire de `declared:` plutôt que celle de `target:`
 *    (`order-triggers.js` `#la-question-est-servie`).
 *
 * 14. **Répondre sans désigner de carte** (task-172, ⚖️ n°1 : un panneau générique d'abord) — garder,
 *    s'arrêter, payer, accepter, décliner, un montant, un mode, une case, un joueur, une part d'une
 *    répartition, en BOUTONS dans le bandeau d'attente (`answers.js` `#ce-quil-prend`). Les verbes
 *    sont SERVIS (`awaiting.detail.answers`, ADR 0101) et l'identifiant reste composé ici.
 *
 * **ET DEUX MODULES HORS TRANCHE, tous deux demandés par Raulnet** : `help.js` (2026-08-24), les
 * touches du plateau dans une modale de documentation ouverte par un second bouton de la colonne
 * d'outils, et `hands-toggle.js` (2026-08-25), la touche `F9` qui range les deux mains et le
 * bandeau du tour. Aucun des deux n'envoie quoi que ce soit ni ne lit d'état — avec
 * `chrome-toggle.js`, ce sont les trois seuls modules de ce dossier qui n'apparaissent pas dans
 * `refresh()`, et c'est ce qui dit qu'ils ne décrivent pas la partie.
 *
 * Aucun hôte du gabarit n'est plus inerte. Ce qui reste nommé et non rendu est ailleurs :
 * `?sequence=` — *regarder* un état antérieur — reste un chantier de mode lecture seule
 * (⚖️ n°3 de la tranche 8, `.agent/plateau.md`).
 *
 * ## Les routes viennent du gabarit, jamais d'ici
 *
 * `[data-state-url]` sur `#board`, `[data-advance-url]` sur `[data-turn-actions]`,
 * `[data-action-url]` sur `[data-mulligan]` : `path()` les a écrites côté serveur. Concaténer une
 * route dans le navigateur en ferait une constante que rien ne mettrait à jour.
 */

import { AnswerPanel } from './answers.js';
import { CommandChannel, Outcome, readState } from './api.js';
import { BoardView } from './board.js';
import { ChainView } from './chain.js';
import { ContextMenu } from './context-menu.js';
import { Chrome } from './chrome.js';
import { CardDrag } from './drag.js';
import { HelpDialog } from './help.js';
import { HiddenPlay } from './hidden.js';
import { bindChromeToggle } from './chrome-toggle.js';
import { bindHandsToggle } from './hands-toggle.js';
import { StepLoop } from './loop.js';
import { MulliganModal } from './mulligan.js';
import { OrderTriggers } from './order-triggers.js';
import { UnitMove } from './move.js';
import { CardPreview } from './preview.js';
import { DiscardChoice } from './discard.js';
import { Designation } from './designate.js';
import { JournalDrawer } from './journal.js';
import { Rollback } from './rollback.js';
import { TrashDrawer } from './trash.js';
import { BanishmentDrawer } from './banishment.js';
import { ShownOverlay } from './shown.js';
import { RuneGestures } from './runes.js';
import { Toasts } from './toast.js';
import { TurnControl } from './turn.js';

const board = document.getElementById('board');
const turnHost = document.querySelector('[data-turn-actions]');

if (board && turnHost) {
    start(board, turnHost);
}

function start(board, turnHost) {
    const view = new BoardView(board);
    const chrome = new Chrome(turnHost);
    const channel = new CommandChannel();

    /**
     * La pile de toasts (§14.2) — **le seul endroit où un refus s'affiche**.
     *
     * Elle a remplacé `chrome.notice()` et la boîte `[data-board-error]` le 2026-08-19 : posée dans
     * le flux sous le bandeau, celle-ci ne se superposait à rien et se confondait avec la barre de
     * navigation. Un propriétaire unique reste la règle — quatre crochets écrivent ici, et rien
     * d'autre n'écrit ailleurs.
     *
     * Elle est passée aux modules de geste comme le canal l'est : par un crochet `notice`, de sorte
     * qu'aucun d'eux ne connaisse l'hôte ni ne décide d'un niveau (`toast.js` `#deux-parties`).
     */
    const toasts = new Toasts(document.querySelector('[data-toasts]'));
    const notice = (result) => toasts.fromResult(result);

    /**
     * Le Mulligan (117) — la seule décision de la mise en place, donc la seule modale de cet écran.
     *
     * Elle reçoit le **même** canal que la boucle de pas : un seul chemin HTTP, donc un seul garde
     * du double envoi. Et `resume()` est ce qu'elle fait d'une décision acceptée — redemander des
     * pas, ce qui relit l'état et referme la modale au passage. Elle ne repeint jamais le plateau
     * elle-même : `GET /state` reste le seul chemin par lequel un état atteint l'écran.
     */
    const mulliganHost = document.querySelector('[data-mulligan]');
    const mulligan = mulliganHost === null
        ? null
        : new MulliganModal(mulliganHost, { channel, resume: () => drive() });

    /**
     * L'ORDRE DES DÉCLENCHEMENTS SIMULTANÉS (382, 383.3.d) — la mini-tranche de plateau de la
     * task-40, et la DERNIÈRE des neuf attentes à recevoir sa porte humaine.
     *
     * Le **même** canal que la modale de Mulligan et que la boucle, pour la raison qui n'a jamais
     * changé : un seul chemin HTTP, donc un seul garde du double envoi. Et `resume()` est ce qu'il
     * fait d'une réponse acceptée — redemander des pas, ce qui relit l'état et referme le panneau
     * au passage. Il ne repeint jamais le plateau lui-même.
     *
     * Il n'affiche pas ses refus par la pile de toasts, comme le Mulligan et à l'inverse des gestes
     * de plateau : `.rb-setup` recouvre la page, et une décision de FORME se corrige là où on la lit
     * (`order-triggers.js` `#ce-quil-ne-fait-pas`).
     */
    const orderHost = document.querySelector('[data-order-triggers]');
    const orderTriggers = orderHost === null
        ? null
        : new OrderTriggers(orderHost, { channel, resume: () => drive() });

    /**
     * Finir son tour (305) — le premier geste de JEU de cet écran, et le seul de la tranche 3.
     *
     * Le **même** canal que la boucle et que la modale, pour la raison qui n'a pas changé : un seul
     * chemin HTTP, donc un seul garde du double envoi. Il n'affiche pas ses refus lui-même — la
     * pile de toasts les possède, et un second propriétaire en ferait deux endroits où un message
     * peut rester après avoir cessé d'être vrai.
     */
    const turn = new TurnControl(turnHost, {
        channel,
        resume: () => drive(),
        notice,
    });

    /**
     * LE PANNEAU DES RÉPONSES (task-172) — les réponses qui ne désignent aucune carte, en boutons
     * dans le bandeau d'attente.
     *
     * Le **même** canal que tout le reste : un seul chemin HTTP, donc un seul garde du double envoi.
     * Il partage l'hôte du bouton de fin de tour et se rend APRÈS lui, pour la raison qui ordonne
     * déjà `turn.render()` après `chrome.awaiting()` : ce dernier remplace les enfants du bandeau
     * (`answers.js` `#ce-quil-prend`).
     */
    // `unseen` lit la désignation, construite plus bas : la fermeture n'est appelée qu'au rendu.
    const answers = new AnswerPanel(turnHost, {
        channel,
        resume: () => drive(),
        notice,
        unseen: () => target.unseen(),
    });

    /**
     * Taper une rune (164.2) — le premier geste de cet écran qui produise une RESSOURCE.
     *
     * Le **même** canal encore une fois, et il compte plus ici qu'ailleurs : un geste de plateau
     * n'a pas de bouton à éteindre, donc rien à l'écran ne peut retenir un second clic — le garde
     * doit vivre là où tout passe (`api.js` `#quatre-reponses`).
     *
     * `data-action-url` est lue sur l'hôte du bandeau, où `path()` l'a écrite : la recopier sur
     * `#board` ferait deux balises à tenir d'accord pour une seule route.
     */
    const runes = new RuneGestures(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
    });
    runes.bind();

    /**
     * Poser une carte (353 + 355.2) — le premier geste qui fasse QUITTER la main à une carte.
     *
     * Le **même** canal encore, pour la raison des runes en plus fort : un glissé n'a aucun bouton
     * à éteindre, et le lâcher est un geste qu'un pavé tactile peut répéter. Le garde vit là où
     * tout passe (`api.js` `#quatre-reponses`).
     *
     * `data-action-url` vient du bandeau, comme pour les runes : une seule balise pour une seule
     * route.
     */
    const drag = new CardDrag(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
    });
    drag.bind();

    /**
     * Déplacer une unité (144) — le même glissé, sur une carte DÉJÀ posée, plus son chemin clavier.
     *
     * Le **même** canal encore, pour la raison du glissé de la main : rien à l'écran ne retient un
     * second lâcher, donc le garde du double envoi vit là où tout passe (`api.js`
     * `#quatre-reponses`).
     *
     * Deux glissés sur un même plateau ne se marchent pas dessus — chacun ne s'arme que sur sa
     * propre marque, et ils **partagent** le vocabulaire des cibles plutôt que de le recopier
     * (`move.js` `#deux-glisses`).
     */
    /**
     * Jouer une carte CACHÉE depuis sa Facedown Zone (811.1.b) — la case du contrôleur devient un
     * bouton quand `gestures` porte le `play:`, en Main Phase et dans les deux fenêtres (811.6).
     * Le **même** canal, comme tous les gestes de plateau (`hidden.js` `#jouer-depuis-la-case`).
     */
    const hidden = new HiddenPlay(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
    });
    hidden.bind();

    const move = new UnitMove(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
    });
    move.bind();


    /**
     * Défausser une carte (422.1.a) — tranche 7b, et le premier geste posé DANS une résolution.
     *
     * Le **même** canal encore : une carte de main n'a aucun bouton à éteindre, et le lâcher est un
     * geste qu'un pavé tactile répète volontiers.
     *
     * Il partage ses nœuds avec `drag.js` — toute carte de la main du spectateur est saisissable —
     * et c'est lui qui gagne quand une question est ouverte (`discard.js`
     * `#deux-gestes-une-carte`). D'où son rendu APRÈS, comme le ciblage l'est après le Move.
     */
    const discard = new DiscardChoice(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
    });
    discard.bind();

    /**
     * La carte qui attend son paiement, et sa reprise (354.2, 444.2.a) — sous-tranche 5.3.
     *
     * Le **même** canal une fois de plus, et pour la raison des runes et du glissé : une reprise
     * n'a aucun bouton à éteindre, donc le garde du double envoi doit vivre là où tout passe
     * (`api.js` `#quatre-reponses`). Elle est d'autant plus exposée qu'elle se déclenche au clic
     * DROIT, qu'un pavé tactile répète volontiers.
     *
     * **Elle n'envoie plus rien depuis la task-32** : la reprise est devenue une entrée du menu
     * contextuel, donc ce module REND la surimpression et rien d'autre. Le canal lui reste passé
     * pour que l'ajout d'un geste de Chain n'ait pas à rouvrir cette ligne.
     */
    const chain = new ChainView(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
    });
    chain.bind();

    /**
     * Le MENU CONTEXTUEL (task-32, ⚖️ n°1 option C) — « que puis-je faire de cette carte ? ».
     *
     * Le **même** canal que les six autres, et pour la raison qui vaut depuis les runes : ce menu
     * n'a aucun bouton à éteindre, donc le garde du double envoi vit là où tout passe.
     *
     * Il est instancié APRÈS les six modules de geste et rendu APRÈS eux dans `refresh()`, pour la
     * raison qui ordonne déjà `target` après `move` et `discard` après `drag` : il lit ce que le
     * serveur sert, pas ce que le DOM porte, mais son `render()` **ferme** le menu ouvert — et le
     * fermer avant que les autres n'aient reposé leurs marques laisserait un menu ancré sur un nœud
     * que le rendu suivant remplace.
     */
    const menu = new ContextMenu(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
    });
    menu.bind();

    /**
     * Le tiroir de journal (tranche 8) — ce qui a décidé, et par quoi.
     *
     * **Pas de canal** : il ne poste rien. Et pas de `resume()` non plus — un journal n'est pas un
     * état, donc il se lit à l'ouverture du tiroir et jamais dans la boucle (`journal.js`
     * `#a-louverture`). La boucle ne lui donne qu'une chose, les plans courants des sièges, pour
     * que la comparaison de versions reste une comparaison de **deux chaînes servies**.
     */
    const journal = new JournalDrawer(document.getElementById('journal'), { notice });
    journal.bind();

    /**
     * Le tiroir du Trash (108.2.d) — public pour les deux sièges, et un seul tiroir.
     *
     * Il n'envoie rien non plus : il ouvre une zone que la projection sert déjà décrite. Il partage
     * la case avec le glissé de défausse de la 7b et lui **cède** quand une question est ouverte —
     * la question ouverte gagne le nœud (`trash.js` `#deux-gestes-une-case`).
     */
    const trash = new TrashDrawer(board, document.getElementById('trash'));
    trash.bind();

    /**
     * Le tiroir du Bannissement (108.6, task-177 ⚖️ n°10) et la surimpression de ce qu'un pas a
     * montré (424.1 / 427, ⚖️ n°11). Ni l'un ni l'autre ne poste : ils rendent ce que la projection
     * sert (`banishment.js`, `shown.js`).
     */
    const banishment = new BanishmentDrawer(
        document.getElementById('banishment'),
        document.querySelector('[data-banishment-count]'),
    );
    const shown = new ShownOverlay(board, board.querySelector('[data-shown]'));
    shown.bind();

    /**
     * DÉSIGNER (task-173) — la seule désignation de l'écran, sous `target` (355.8) comme sous
     * `choice` (422.1.a et ses énumérateurs), où que la candidate soit dessinée : le plateau, la
     * main, le tiroir du Trash qu'elle ouvre quand la question le demande (`designate.js`
     * `#une-seule-designation`). Ce qu'aucun nœud ne dessine, elle le passe au panneau des réponses.
     *
     * Le **même** canal que tous les gestes de plateau : une candidate n'a aucun bouton à éteindre.
     */
    const target = new Designation(board, {
        channel,
        actionUrl: turnHost.dataset.actionUrl,
        resume: () => drive(),
        notice,
        trash,
    });
    target.bind();

    /**
     * Le retour arrière (tranche 8) — le seul geste d'écriture qui ne soit pas un geste de JEU.
     *
     * Le **même** canal que tout le reste, pour la raison qui n'a jamais changé : un seul chemin
     * HTTP, donc un seul garde du double envoi. Il n'anime rien de ce que la réponse porte — il
     * appelle `drive()`, et `GET /state` reste le seul chemin par lequel un état atteint l'écran
     * (`rollback.js` `#apres-la-reprise`).
     */
    const rollback = new Rollback(
        board.querySelector('[data-tools]'),
        document.getElementById('rollback-modal'),
        { channel, resume: () => drive(), notice },
    );
    rollback.bind();

    /**
     * L'aide (2026-08-24) — le second outil de la colonne, et le seul module de ce dossier dont la
     * boucle d'état ignore l'existence.
     *
     * Il n'a ni canal, ni `resume()`, ni `notice` : il n'envoie rien, ne lit aucun état, et ne
     * compose même pas ce qu'il montre — la liste des touches est écrite dans le gabarit, où elle se
     * relit dans un diff (`help.js` `#le-contenu-est-statique`). Il n'apparaît donc pas non plus
     * dans `refresh()`, ce qui est la façon la plus courte de dire qu'il ne décrit pas la partie.
     */
    new HelpDialog(board.querySelector('[data-tools]'), document.getElementById('help-modal')).bind();

    /* Consulter une carte (UX §14) — la touche `I`, sur celle que le pointeur ou le focus désigne.
       Elle a changé de porte le 2026-08-16 (décision Raulnet) : c'était le clic, et sur un plateau
       où l'on joue au clic la modale s'ouvrait par-dessus le geste. Elle n'envoie rien et ne lit
       aucun état de partie — voir `preview.js` `#pourquoi-pas-le-clic`. */
    new CardPreview(board).bind();

    /**
     * `GET /state` — **le seul chemin par lequel un état atteint l'écran**, y compris à l'ouverture.
     *
     * <a id="rien-ne-sefface"></a>
     * **Un chargement réussi n'efface RIEN, et c'est un revirement daté (§14.2, 2026-08-19).** Il
     * appelait `chrome.notice(null)`, au motif que le message affiché « décrivait un état qu'on
     * vient de remplacer ». C'est faux d'une erreur : elle nomme un **refus**, pas un état, et rien
     * ne l'invalide parce que le plateau a bougé. WCAG 2.1 critère 2.2.1 tranche dans le même sens —
     * une erreur qui disparaît toute seule est une erreur non lue —, donc un toast d'erreur reste
     * jusqu'à ce qu'on le ferme, y compris au travers d'un rafraîchissement. La fusion `×n` est ce
     * qui empêche la pile de grossir (`toast.js` `#persistant`).
     */
    async function refresh() {
        const result = await readState(board.dataset.stateUrl);

        if (result.outcome !== Outcome.Accepted) {
            notice(result);

            return null;
        }

        view.render(result.data);
        // Les affordances de rune APRÈS le plateau, et jamais avant : c'est lui qui vient de
        // (re)dessiner les cartes qu'elles marquent, et qui vient d'écrire le `title` d'état que la
        // phrase du geste remplace (`cards.js` `#ce-qui-bouge`).
        runes.render(result.data);
        // Le glisser-déposer APRÈS le plateau, comme les runes et pour les mêmes deux raisons :
        // c'est lui qui vient de reconstruire les cases de Battlefield (`replaceChildren`) et de
        // réconcilier la main, donc les cartes à rendre saisissables et les cibles à marquer
        // n'existent qu'après lui.
        drag.render(result.data);
        // Le Move APRÈS le glissé de la main, et l'ordre est PORTEUR : c'est `drag.render()` qui
        // vient de poser les `data-drop` que l'armement au clavier énumère (`move.js`
        // `#deux-glisses`). Après le plateau aussi, évidemment — les unités à marquer sont celles
        // qu'il vient de dessiner.
        move.render(result.data);
        // La case Hidden APRÈS le plateau, qui vient de la reconstruire, et AVANT la désignation,
        // qui lui retire sa porte quand une question prend la carte (`designate.js`).
        hidden.render(result.data);
        // La carte Pending APRÈS le plateau elle aussi, et pour une raison qui lui est propre : ce
        // n'est pas lui qui dessine l'hôte Chain (il n'y touche pas), c'est lui qui vient d'écrire
        // le `data-state` du plateau dont dépend l'atténuation Closed de la face qu'on y pose
        // (`chain.js` `#ce-quil-rend`).
        chain.render(result.data);
        menu.render(result.data);
        // Les trois lecteurs de la tranche 8 après le plateau, et pour trois raisons distinctes :
        // le Trash a besoin des sièges décrits, le retour arrière du rang courant, et le journal
        // des plans courants — aucun des trois ne touche au plateau, donc leur ordre entre eux est
        // libre. AUCUN ne fait de requête ici : leurs deux routes se lisent à l'ouverture
        // (`journal.js` `#a-louverture`, `rollback.js` `#la-liste-a-louverture`), sauf le sondage
        // qui allume le bouton de reprise et s'arrête au premier point trouvé.
        trash.render(result.data);
        banishment.render(result.data);
        shown.render(result.data);
        // La désignation APRÈS le plateau, la main, la Chain et le tiroir — ce sont eux qui dessinent
        // les nœuds qu'elle marque — et APRÈS le Move et le glissé de la main : une candidate peut
        // être à la fois déplaçable, jouable et désignable, et la question ouverte gagne le nœud
        // (`designate.js` `#la-question-ouverte-gagne-le-noeud`) ; `move.js` et `drag.js` reposent
        // leurs portes à l'état suivant puisqu'ils rendent avant.
        target.render(result.data);
        // Le glissé de défausse APRÈS la désignation : il ne rend saisissable que ce qu'elle vient de
        // marquer dans la main (`discard.js` `#deux-gestes-une-carte`).
        discard.render(result.data);
        rollback.render(result.data);
        journal.render(result.data);
        chrome.render(result.data, result.meta);
        // La ligne d'attente est rendue APRÈS le plateau, jamais avant : elle décrit un état, donc
        // elle doit décrire celui qui est déjà sous les yeux.
        chrome.awaiting(result.data.projection ?? null);
        // Le bouton de fin de tour APRÈS la ligne d'attente, et jamais avant : ils partagent l'hôte,
        // et `awaiting()` en remplace les enfants. C'est aussi l'ordre de lecture — on dit ce qu'on
        // attend, puis on offre le geste qui répond.
        turn.render(result.data);
        // Le panneau des réponses APRÈS le bouton, qui lui sert d'ancre dans le même hôte : il se
        // pose devant lui, et `awaiting()` venait de tout retirer.
        answers.render(result.data);
        // La modale en dernier, pour la même raison en plus forte : elle RECOUVRE le plateau
        // qu'elle commente, et elle est branchée sur `awaiting` — donc sur ce que le chrome vient
        // d'annoncer, jamais sur une lecture du plateau qui devinerait la même chose autrement.
        mulligan?.render(result.data);
        // Le panneau d'ordre en dernier avec elle, et jamais avant : les deux RECOUVRENT le plateau
        // qu'elles commentent et sont branchées sur `awaiting`. Elles ne peuvent pas s'ouvrir
        // ensemble — un `kind` est unique —, donc leur ordre entre elles est libre ; ce qui compte
        // est qu'aucune ne s'ouvre sur un plateau qui n'est pas encore celui de sa question.
        orderTriggers?.render(result.data);

        return result.data;
    }

    const loop = new StepLoop({
        channel,
        url: turnHost.dataset.advanceUrl,
        refresh,
        onRefuse: notice,
        // La boucle s'est arrêtée : on redit ce qu'on attend, et on n'offre « Tour suivant » que si
        // le SERVEUR dit qu'il reste un pas. Ce booléen est lu, jamais déduit — un bouton offert
        // sur une partie finie promettrait un pas que le moteur refuserait.
        //
        // `null` veut dire que la lecture d'état a échoué : le toast porte déjà le pourquoi, et
        // réécrire par-dessus « n'attend personne — ? » ajouterait une phrase fausse à un message
        // vrai, plus un signalement de vocabulaire pour un `kind` que personne n'a servi.
        onIdle: (data) => {
            if (data !== null) {
                chrome.awaiting(data.projection ?? null, data.projection?.advance === true ? drive : null);
                // Le bandeau vient d'être réécrit : le bouton de fin de tour doit y revenir, sinon
                // le seul état où il compte — la boucle arrêtée, quelqu'un est attendu — serait
                // précisément celui où il aurait disparu.
                turn.render(data);
                // Le panneau aussi : c'est précisément quand la boucle s'arrête sur une question
                // que ses réponses doivent être là.
                answers.render(data);
            }
        },
    });

    /**
     * `[data-driving]` — **l'écran avance tout seul**.
     *
     * Ce n'est pas l'état du jeu mais celui de la VUE : le moteur ne sait pas qu'un navigateur
     * anime ses pas. Il vit donc ici, sur l'hôte du bandeau, et pas dans `loop.js`, qui ne peint
     * rien. Il rend observable une chose qui ne l'était pas — « la boucle tourne encore » — ce dont
     * un parcours e2e a besoin pour ne pas cliquer entre deux pas, et ce dont le design aura besoin
     * le jour où il voudra une barre d'attente (`.rb-bd__waiting`, encore sans producteur).
     *
     * Le garde de `StepLoop` reste la vérité : ce drapeau ne fait que le refléter, et il n'est posé
     * que par l'appel qui démarre réellement la boucle — sinon un second clic l'effacerait alors
     * que la première tourne encore.
     */
    async function drive() {
        if (loop.driving) {
            return;
        }

        turnHost.dataset.driving = '';
        try {
            await loop.drive();
        } finally {
            delete turnHost.dataset.driving;
        }
    }

    /* Le résumé textuel s'affiche à la demande (§15.4). L'interrupteur est servi par le gabarit ;
       ce qu'il bascule est une classe, et le contenu est réécrit à chaque état de toute façon. */
    document.getElementById('board-summary')?.addEventListener('change', (event) => {
        document.getElementById('board-state')?.classList.toggle('is-visible', event.target.checked);
    });

    /* F10 range le bandeau — du rendu pur : une classe sur `body`, dont `--app-chrome` fait le
       reste. Il vivait dans `session-play.js` et ne faisait plus rien depuis sa suppression
       (constaté par Raulnet) ; `keys.js` cesse d'être orphelin avec lui. */
    bindChromeToggle();

    /* `F9` range ce qui RECOUVRE le plateau — les deux mains et le bandeau du tour (2026-08-25,
       demande de Raulnet). Le second raccourci de rendu pur, et le premier cran d'une rangée qui
       se lit d'un bout à l'autre : F9 les overlays posés SUR le cadre, F10 le chrome AUTOUR, F11 le
       plein écran du navigateur — que personne ne lie ici (`hands-toggle.js` `#f9-f10-f11`). Ni
       canal, ni `resume()`, ni `notice` : il n'envoie rien et ne lit aucun état, donc il
       n'apparaît pas non plus dans `refresh()`. Le geste a existé sur `Espace` jusqu'au
       2026-08-16. */
    bindHandsToggle();

    /* Les mains sont mesurées en pixels depuis leurs variables CSS : quand la hauteur du chrome
       change, il faut les replacer. Le `transitionend` du bandeau est le bon moment — avant, la
       largeur disponible est encore celle d'hier.

       LA PROPRIÉTÉ ÉCOUTÉE EST `max-height` ET NON `height`, corrigé le 2026-08-16 en remettant F10
       en service : `app.css` anime `max-height` sur des valeurs LITTÉRALES, délibérément (une
       propriété transitionnée dont la valeur de départ vient d'un `var()` ne s'amorce pas, mesuré
       trois fois). `height` n'est donc jamais transitionnée et l'événement n'arrivait jamais — un
       repli qui ne replaçait pas les mains, sans que rien ne le dise. */
    document.querySelector('.rb-play-chrome')?.addEventListener('transitionend', (event) => {
        if (event.propertyName === 'max-height') {
            view.relayout();
        }
    });

    drive();
}
