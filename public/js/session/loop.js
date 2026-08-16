/*
 * LA BOUCLE DE PAS — cet écran demande le RYTHME, le moteur donne le contenu.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** C'est le module où la tentation est la plus forte, et où le partage est le plus
 * net : `POST /advance` fait **un** pas et un seul — la décision d'un siège CPU, ou une tâche que
 * les règles imposent (readier, channeler, piocher) — et le navigateur se contente de redemander.
 * Il ne choisit pas ce qui se passe, seulement quand le montrer (`docs/getdesign.md` §12.12).
 *
 * ## Quatre choses qu'elle ne fait pas, et qu'il ne faut pas lui ajouter
 *
 * 1. **Elle ne décide pas s'il reste un pas.** `projection.advance` le dit — « le moteur a une
 *    tâche, ou le siège attendu répondra tout seul ». Le déduire de `awaiting.kind === 'none'`
 *    serait faux : une partie finie n'attend personne non plus.
 * 2. **Elle ne repeint pas depuis la réponse du pas.** `GET /state` reste le seul chemin par lequel
 *    un état atteint l'écran. La réponse d'`advance` porte bien une projection ; s'en servir
 *    donnerait deux sérialisations du même plateau, dont une seule serait éprouvée.
 * 3. **Elle ne traverse pas la fin d'un tour.** `endsTurn` (317.3) l'arrête, et reprendre est un
 *    geste — sans quoi l'écran enchaînerait les tours indéfiniment, une partie CPU contre CPU se
 *    déroulant d'un bout à l'autre sans qu'on voie rien.
 * 4. **Elle ne juge aucun refus.** Un `422` remonte tel quel à l'appelant, avec son code fermé.
 */

import { Outcome } from './api.js';

/**
 * Le temps qu'un pas reste à l'écran avant qu'on demande le suivant.
 *
 * Il n'est PAS là pour imiter une machine qui réfléchit — rien ne réfléchit, `advance()` calcule
 * dans la requête. Il est là parce que cinq états défilent entre l'Awaken Phase et la Main Phase
 * (315.1 à 315.4) et qu'un plateau qui les traverse en trois cents millisecondes ne montre rien.
 * C'est un réglage d'affichage, et le seul de ce dossier.
 */
const STEP_PAUSE = 700;

/**
 * La borne d'une relance. Un tour compte huit positions plus les décisions d'un siège ; cette
 * borne existe pour que le jour où un pas cesse de faire avancer le tour, l'écran s'arrête au lieu
 * de marteler le serveur. Elle est haute exprès : l'atteindre est un défaut, pas un plafond
 * d'usage, et le bouton « Tour suivant » reste offert derrière elle.
 */
const MAX_STEPS = 60;

export class StepLoop {
    /**
     * @param {object}   options
     * @param {object}   options.channel  le canal de Commands — un seul en vol, garde du double clic
     * @param {string}   options.url      `[data-advance-url]`, écrite par `path()` dans le gabarit
     * @param {Function} options.refresh  `GET /state` + rendu ; rend la charge utile, ou `null`
     * @param {Function} options.onRefuse ce que l'écran fait d'un refus (il l'affiche, rien de plus)
     * @param {Function} options.onIdle   appelé quand la boucle s'arrête, avec le dernier état connu
     */
    constructor({ channel, url, refresh, onRefuse, onIdle }) {
        this.channel = channel;
        this.url = url;
        this.refresh = refresh;
        this.onRefuse = onRefuse;
        this.onIdle = onIdle;
        /* Distinct du garde du canal à dessein : celui-ci dit ce que l'ÉCRAN est en train de faire
           tout seul, celui-là ce qu'une Command occupe. Sans lui, un double clic sur « Tour
           suivant » lancerait deux boucles qui dérouleraient la partie deux fois plus vite. */
        this.driving = false;
    }

    /** Relance la boucle si elle ne tourne pas déjà. Le second appel tombe **sans message** : il
     *  n'y a rien à annoncer, ce qu'il demandait est en cours. */
    async drive() {
        if (this.driving) {
            return;
        }

        this.driving = true;
        try {
            await this.run();
        } finally {
            // Dans un `finally` : une boucle qui lèverait laisserait sinon l'écran définitivement
            // incapable de redemander un pas, sans que rien ne dise pourquoi.
            this.driving = false;
        }
    }

    async run() {
        let data = null;

        for (let guard = 0; guard < MAX_STEPS; guard++) {
            data = await this.refresh();
            if (data === null || data.projection?.advance !== true) {
                // `advance: false` n'est pas une erreur : le moteur n'a plus rien à faire seul, et
                // c'est `awaiting` qui dit alors qui l'on attend.
                return this.idle(data);
            }

            const result = await this.channel.advance(this.url, data.projection.seq);

            if (result.outcome === Outcome.Stale) {
                // `409` — la partie a bougé sans nous. **Silencieux, et c'est le point** : ce n'est
                // pas un refus, c'est un écran en retard d'un état. On relit et on ne reprend pas —
                // si quelqu'un d'autre déroule cette partie, deux boucles la dérouleraient à deux.
                return this.idle(await this.refresh());
            }

            if (result.outcome === Outcome.Dropped) {
                // Une autre Command est en vol : c'est elle qui rendra la main.
                return this.idle(data);
            }

            if (result.outcome !== Outcome.Accepted) {
                this.onRefuse(result);

                return this.idle(data);
            }

            const step = result.data?.step ?? null;
            if (step === null) {
                // `projection.advance` disait qu'il en restait un et le moteur n'avait rien à
                // faire : l'écran était en retard d'un état. On s'arrête plutôt que de boucler à
                // vide.
                return this.idle(await this.refresh());
            }

            if (step.endsTurn === true) {
                return this.idle(await this.refresh());
            }

            await pause();
        }

        // La borne est atteinte : un pas a cessé de faire avancer le tour. On rend l'écran au
        // joueur plutôt que de le laisser figé — un plateau inerte sans raison serait un second
        // défaut par-dessus le premier.
        return this.idle(data);
    }

    idle(data) {
        this.onIdle(data);
    }
}

/**
 * L'attente entre deux pas — **nulle quand le système demande moins d'animation**.
 *
 * Ce n'est pas un contournement, c'est le mode que le thème promet de supporter : sa branche
 * `prefers-reduced-motion` coupe déjà l'animation d'entrée d'un pas (`rb-bd-chain.css` §2). Attendre
 * qu'une animation qui n'a pas lieu se termine ne montre rien à personne, et fait d'une partie CPU
 * contre CPU un parcours de plusieurs minutes — c'est aussi ce qui rend l'e2e mesurable, Playwright
 * tournant en `reducedMotion: 'reduce'`.
 */
function pause() {
    const reduced = globalThis.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches === true;

    return new Promise((resolve) => setTimeout(resolve, reduced ? 0 : STEP_PAUSE));
}
