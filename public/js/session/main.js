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
 *  - **aucune lecture de `legalActions`** — le champ est encore servi par le back et sera retiré à
 *    la tranche 5 ; ce dossier ne le nomme nulle part ;
 *  - toute question vient du back (`projection.awaiting`), toute erreur vient du back (`422` +
 *    `RefusalCode` + règle), et le front l'affiche.
 *
 * ## Ce que la TRANCHE 1 fait, et rien de plus
 *
 * 1. **Charger** `GET /api/sessions/{id}/state` à l'ouverture et rendre le plateau ;
 * 2. **Avancer** — `POST /advance` tant qu'un pas revient, avec **arrêt à chaque fin de tour** et
 *    un bouton « Tour suivant » qui relance ;
 * 3. **Le circuit d'erreur**, prêt pour les tranches suivantes : un module d'API unique, testé,
 *    même si aucun geste ne le fait encore poster une action.
 *
 * Restent inertes, avec leur HTML servi tel quel : le mulligan (tranche 2), le journal, le tiroir
 * du Trash, le retour arrière et la Chain (tranche 8). Un hôte vide dit « pas encore » ; le
 * supprimer dirait « jamais ».
 *
 * ## Les routes viennent du gabarit, jamais d'ici
 *
 * `[data-state-url]` sur `#board`, `[data-advance-url]` sur `[data-turn-actions]` : `path()` les a
 * écrites côté serveur. Concaténer une route dans le navigateur en ferait une constante que rien ne
 * mettrait à jour.
 */

import { CommandChannel, Outcome, readState } from './api.js';
import { BoardView } from './board.js';
import { Chrome } from './chrome.js';
import { StepLoop } from './loop.js';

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
     * `GET /state` — **le seul chemin par lequel un état atteint l'écran**, y compris à l'ouverture.
     *
     * Un chargement réussi **efface la boîte d'erreur** : le message qui y était décrivait un état
     * qu'on vient de remplacer. C'est ce qui fait qu'un refus disparaît au coup suivant sans que
     * personne n'ait à le ranger.
     */
    async function refresh() {
        const result = await readState(board.dataset.stateUrl);

        if (result.outcome !== Outcome.Accepted) {
            chrome.notice(result.message, result.code ?? null, result.rule ?? null);

            return null;
        }

        chrome.notice(null);
        view.render(result.data);
        chrome.render(result.data, result.meta);
        // La ligne d'attente est rendue APRÈS le plateau, jamais avant : elle décrit un état, donc
        // elle doit décrire celui qui est déjà sous les yeux.
        chrome.awaiting(result.data.projection ?? null);

        return result.data;
    }

    const loop = new StepLoop({
        channel,
        url: turnHost.dataset.advanceUrl,
        refresh,
        onRefuse: (result) => chrome.notice(result.message, result.code ?? null, result.rule ?? null),
        // La boucle s'est arrêtée : on redit ce qu'on attend, et on n'offre « Tour suivant » que si
        // le SERVEUR dit qu'il reste un pas. Ce booléen est lu, jamais déduit — un bouton offert
        // sur une partie finie promettrait un pas que le moteur refuserait.
        //
        // `null` veut dire que la lecture d'état a échoué : la boîte d'erreur porte déjà le
        // pourquoi, et réécrire par-dessus « n'attend personne — ? » ajouterait une phrase fausse à
        // un message vrai, plus un signalement de vocabulaire pour un `kind` que personne n'a servi.
        onIdle: (data) => {
            if (data !== null) {
                chrome.awaiting(data.projection ?? null, data.projection?.advance === true ? drive : null);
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

    /* Les mains sont mesurées en pixels depuis leurs variables CSS : quand la hauteur du chrome
       change, il faut les replacer. Le `transitionend` du bandeau est le bon moment — avant, la
       largeur disponible est encore celle d'hier. */
    document.querySelector('.rb-play-chrome')?.addEventListener('transitionend', (event) => {
        if (event.propertyName === 'height') {
            view.relayout();
        }
    });

    drive();
}
