/*
 * LE CHROME — tout ce qui vit HORS du cadre 16/9 : le bandeau du haut, la ligne d'attente du bas
 * et le résumé textuel.
 *
 * **Il ne connaît plus l'erreur.** Il a porté la boîte `[data-board-error]` et sa méthode
 * `notice()` jusqu'au 2026-08-19 ; un refus s'affiche désormais dans la pile de toasts de §14.2
 * (`session/toast.js`), qui n'appartient à aucun des deux bords du cadre — elle se superpose au
 * plateau, ce qu'une boîte posée dans le flux ne faisait pas.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module ne fait que rendre, et il rend deux choses de nature différente :
 *
 *  - ce que le moteur **est** — le tour, la phase, l'état 310 — lu dans `projection.turn` et
 *    `projection.state` ;
 *  - ce que le moteur **attend** — `projection.awaiting`, mot pour mot, avec sa règle.
 *
 * <a id="la-ligne-dattente"></a>
 * ## La ligne d'attente est la seule chose que cet écran DIT du jeu
 *
 * Elle est indispensable **parce que la partie avance toute seule** : cinq tâches se déroulent
 * entre l'Awaken Phase et la Main Phase sans que personne ne touche à rien (315.1 à 315.4). Sans
 * elle, le plateau changerait cinq fois sans dire pourquoi, et un tour deviendrait une animation
 * qu'on ne peut pas vérifier.
 *
 * Elle ne traduit pas : elle imprime l'identifiant du moteur et sa règle (`translate.js` dit
 * pourquoi). Un `kind` hors du vocabulaire fermé s'affiche quand même **et se signale** à la
 * console — jamais un repli silencieux sur « plateau en lecture seule », qui masquerait un blocage
 * de partie au lieu de le rendre visible.
 *
 * **La tranche 1 n'offre aucun geste de jeu**, donc ce bandeau ne porte qu'un seul bouton :
 * « Tour suivant », qui relance la boucle de pas. Ce n'est pas une action de jeu — c'est du
 * RYTHME, la seule chose que `docs/getdesign.md` §12.12 confie au navigateur.
 */

import {
    NOTHING_DUE,
    PAID_WITH_LABEL,
    awaitingLine,
    discardLine,
    phaseSegments,
    remainingCostLine,
    seatName,
    sideOf,
    stateBand,
    targetLine,
} from './translate.js';
import { CHOICE } from './discard.js';
import { TARGET } from './target.js';
import { SYMBOLISED, domainSymbol, span } from './cards.js';
import { turnMarker } from './reading.js';

export class Chrome {
    /**
     * @param {HTMLElement} host `[data-turn-actions]` — et surtout PAS `[data-turn]`, qui
     *        appartient déjà à l'indicateur de tour du thème (§29, le « T1 » du bandeau du haut).
     *        Les deux ont coexisté le temps d'une ouverture de page dans l'écran précédent, et
     *        `querySelector` rendait le premier : un élément sans `data-advance-url`, donc un
     *        `fetch(undefined)`. Un attribut est un nom ; deux composants n'en partagent pas un.
     */
    constructor(host) {
        this.host = host;
        this.summary = document.getElementById('board-state');
    }

    /**
     * Le bandeau du haut, à chaque état rendu.
     *
     * @param {{status: string, sequence: number, projection: object}} data
     * @param {{latestSequence: number}} meta
     */
    render(data, meta) {
        const projection = data.projection ?? {};
        const turn = projection.turn ?? {};
        const seats = projection.seats ?? [];

        text('[data-status]', data.status ?? '');
        this.turnNumber(turn, data, seats);
        // Un écran qui regarde le passé doit le dire : sans ce rang, une partie reprise depuis un
        // état ancien serait indistinguable de la partie en cours.
        text('[data-sequence]', `snapshot ${data.sequence} of ${meta?.latestSequence ?? data.sequence}`);

        this.turnPlayer(turn.player ?? null, seats);
        this.phases(turn);
        this.state(projection.state ?? null);
        this.summarise(data, meta, seats);
    }

    /* 738 (task-177, ⚖️ n°6) — le « * » d'un tour supplémentaire et le siège qui suit, SERVIS
       (`turn.additional`, `turn.queue`) : la file ne se déduit pas de l'alternance. « puis … » n'est
       écrit que quand la file est déformée — sinon l'alternance se lit seule. */
    turnNumber(turn, data, seats) {
        const node = document.querySelector('[data-turn]');
        if (node) {
            const marker = turnMarker(turn);
            node.replaceChildren(`T${turn.n ?? data.turn ?? '?'}`);
            node.toggleAttribute('data-additional', marker.star);
            if (marker.star) {
                const star = document.createElement('span');
                star.className = 'rb-turnbar__extra';
                star.textContent = '*';
                star.title = 'Tour supplémentaire (738)';
                node.append(star);
            }
        }

        const next = document.querySelector('[data-turn-next]');
        if (next) {
            const marker = turnMarker(turn);
            next.hidden = marker.next === null;
            next.textContent = marker.next === null
                ? ''
                : `puis ${nameOf(seats, marker.next.seat)}${marker.next.additional ? '*' : ''}`;
        }
    }

    /* Rule 315+ — à qui le tour, avec la couleur de son siège. La pastille prend la teinte, mais
       §17 interdit que la couleur porte seule : le nom y est écrit. */
    turnPlayer(index, seats) {
        const node = document.querySelector('[data-turn-player]');
        if (!node) {
            return;
        }

        if (index === null) {
            node.hidden = true;

            return;
        }

        node.hidden = false;
        node.className = `rb-turnbar__who rb-turnbar__who--${sideOf(index)}`;
        node.textContent = nameOf(seats, index);
    }

    phases(turn) {
        const host = document.querySelector('[data-phases]');
        if (!host) {
            return;
        }

        host.replaceChildren(...phaseSegments(turn.phases, turn.phase ?? null).map((segment) => {
            const node = document.createElement('span');
            node.className = `rb-phase${segment.done ? ' is-done' : ''}${segment.current ? ' is-current' : ''}`;
            node.textContent = segment.text;
            // L'abrégé ne retire rien à personne : le nom complet reste au survol et pour le
            // lecteur d'écran, et le résumé du plateau annonce la phase en entier.
            node.title = segment.label;
            node.setAttribute('aria-label', segment.label);

            return node;
        }));
    }

    /* Rule 310 — la bande d'état, muette en Neutral Open : c'est l'état par défaut et il n'a rien
       à annoncer, ce que le thème traduit en la masquant tant qu'aucun modificateur ne la montre. */
    state(state) {
        const node = document.querySelector('[data-turn-state]');
        if (!node) {
            return;
        }

        node.className = 'rb-turnbar__state'
            + (state?.showdown === true ? ' rb-turnbar__state--showdown' : '')
            + (state?.closed === true ? ' rb-turnbar__state--closed' : '');
        node.textContent = stateBand(state);
    }

    /**
     * La ligne d'attente — voir « [la ligne d'attente](#la-ligne-dattente) ».
     *
     * @param {object}    projection
     * @param {?Function} onResume `null` tant que la boucle tourne ; une fonction quand elle s'est
     *                             arrêtée sur une frontière de tour et qu'il reste à avancer
     */
    awaiting(projection, onResume = null) {
        const seats = projection?.seats ?? [];
        const line = awaitingLine(projection?.awaiting ?? null, (index) => nameOf(seats, index));

        const paragraph = document.createElement('p');
        paragraph.className = 'rb-label mb-0';
        paragraph.dataset.awaiting = '';
        paragraph.append(line.text);
        if (line.rule) {
            paragraph.append(' ', span('rb-ruleref', line.rule));
        }

        // 444 — sous une attente de paiement, et sous elle seule, la ligne dit ce qu'il RESTE à
        // payer (sous-tranche 5.3). C'est `awaiting.detail` mot pour mot : rien n'est recalculé
        // depuis le coût imprimé, et l'absence du champ sous un autre genre est ce qui garde la
        // question posée là où elle se pose.
        const due = remaining(projection?.awaiting ?? null);
        if (due !== null) {
            paragraph.append(' — ', due);
        }

        // 355.8 — sous une attente de ciblage, et sous elle seule, la ligne dit QUI demande et pour
        // quelle instruction (tranche 7a). Même montage que le reste-à-payer juste au-dessus :
        // `awaiting.detail` mot pour mot, rien de recalculé, et rien du tout sous un autre genre.
        const aiming = targeting(projection?.awaiting ?? null);
        if (aiming !== null) {
            paragraph.append(' — ', aiming);
        }

        // 422.1.a — sous une attente de défausse, et sous elle seule, la ligne dit QUI demande, pour
        // quelle instruction, et combien de cartes restent à désigner (tranche 7b). Même montage
        // que les deux au-dessus : `awaiting.detail` mot pour mot. Elle se tait pour l'autre siège
        // **parce que le champ est absent** de sa réponse (⚖️ n°1), et non parce qu'on le cache ici.
        const toDiscard = discarding(projection?.awaiting ?? null);
        if (toDiscard !== null) {
            paragraph.append(' — ', toDiscard);
        }

        const children = [paragraph];
        if (onResume !== null) {
            children.push(resumeButton(onResume));
        }

        this.host.replaceChildren(...children);
        this.host.hidden = false;
    }

    /**
     * Le résumé textuel (§15.4) : sans lui, l'état de la partie est une image de soixante `div`
     * pour un lecteur d'écran. `polite` — le gabarit le pose —, jamais `assertive` : une partie
     * produit beaucoup d'événements.
     *
     * Il est construit sur la PROJECTION seule, comme le reste de cet écran. Ce qu'il ne dit pas,
     * il ne le dit pas : la Chain, le Trash et le journal viendront avec les tranches qui les
     * rendent.
     */
    summarise(data, meta, seats) {
        if (!this.summary) {
            return;
        }

        const projection = data.projection ?? {};
        const turn = projection.turn ?? {};
        const victory = projection.victoryScore ?? 8;
        const line = awaitingLine(projection.awaiting ?? null, (index) => nameOf(seats, index), { warn: () => {} });

        const zones = seats.map((seat) => [
            `${seat.name ?? `siège ${seat.index}`} :`,
            `${seat.points ?? 0} point(s),`,
            `main ${seat.handCount ?? 0}, deck ${seat.mainDeckCount ?? 0},`,
            `runes ${(seat.runes ?? []).length}, deck de runes ${seat.runeDeckCount ?? 0},`,
            `trash ${seat.trashCount ?? 0}, banni ${seat.banishmentCount ?? 0}, XP ${seat.xp ?? 0}.`,
        ].join(' ')).join(' ');

        this.summary.textContent = [
            `Tour ${turn.n ?? '?'}, phase ${turn.phase ?? '—'}, snapshot ${data.sequence} sur ${meta?.latestSequence ?? data.sequence}.`,
            `Au tour de ${nameOf(seats, turn.player ?? -1)}.`,
            `Seuil de victoire ${victory}.`,
            zones,
            `La partie ${line.text}.`,
        ].join(' ');
    }
}

/**
 * Le bouton « Tour suivant ».
 *
 * Il existe parce que la boucle de pas s'arrête à chaque frontière de tour (décision Raulnet) :
 * sans lui, l'écran enchaînerait les tours et personne ne verrait rien. Reprendre est donc un
 * geste — et c'est la seule façon d'observer une partie CPU contre CPU du début à la fin.
 *
 * **Ce n'est pas une action de jeu** : il ne poste aucun `actionId`, il redemande des pas. Le
 * navigateur donne le rythme, jamais la décision.
 */
function resumeButton(onResume) {
    const node = document.createElement('button');
    node.type = 'button';
    node.className = 'btn btn-outline-light btn-sm';
    node.dataset.resume = '';
    node.textContent = 'Tour suivant';
    node.addEventListener('click', () => onResume());

    return node;
}

/**
 * Ce qui reste à payer, en toutes lettres et en symboles — ou `null` hors d'une attente `pay`.
 *
 * Le nœud porte les **deux** rendus de la même chose et c'est voulu : les symboles de domaine sont
 * `aria-hidden` (`cards.js domainSymbol()`), donc `title` et `aria-label` reprennent la phrase
 * entière que `remainingCostLine()` a composée. C'est le montage de `board.js tallyOfDomain()`, à
 * un endroit où il compte davantage — une ligne d'attente est ce qu'un lecteur d'écran annonce.
 *
 * `detail` absent sous `pay` n'écrit RIEN plutôt que « rien » : le champ est toujours servi sous ce
 * genre-là (5.1.3), donc son absence est un défaut de payload et pas un coût nul. C'est le seul cas
 * où cette ligne se tait.
 *
 * @param   {?{kind?: string, detail?: object}} awaiting
 * @returns {?HTMLElement}
 */
function remaining(awaiting) {
    if (awaiting?.kind !== 'pay' || !awaiting.detail) {
        return null;
    }

    const line = remainingCostLine(awaiting.detail);
    const node = document.createElement('span');
    node.dataset.remaining = '';
    node.title = line.text;
    node.setAttribute('aria-label', line.text);
    node.append(`${line.label} : `);

    if (line.parts.length === 0) {
        // Un état que le moteur ne sert pas (`translate.js` `#reste-a-payer`) : il s'écrit quand
        // même, parce qu'une ligne muette se lirait comme un rendu qui a échoué.
        node.append(NOTHING_DUE);

        return node;
    }

    line.parts.forEach((part, index) => {
        if (index > 0) {
            node.append(' · ');
        }
        if (part.domain !== null && SYMBOLISED.includes(part.domain)) {
            node.append(String(part.amount), ' ', domainSymbol(part.domain));

            return;
        }
        // Un domaine sans tracé (`colorless`, 163.1.a) et l'Energy s'écrivent tous deux en toutes
        // lettres : c'est le repli que `cards.js` `#symbolise` laisse à l'appelant.
        node.append(part.text);
    });

    // 357.2 — la seconde clause, celle que la source paie d'elle-même. En toutes lettres et jamais
    // en symboles : un `exhaust` n'est pas un domaine, et `SYMBOLISED` n'en a aucun tracé.
    if (line.paidWith.length > 0) {
        node.append(` · ${PAID_WITH_LABEL} : ${line.paidWith.join(' · ')}`);
    }

    return node;
}

/**
 * <a id="qui-vise"></a>
 * Qui demande une cible et pour quelle instruction — ou `null` hors d'une attente `target`.
 *
 * Le pendant de `remaining()` juste au-dessus, en plus simple : aucun symbole à dessiner, donc un
 * seul rendu et pas deux. Le `title` reprend la phrase entière quand même — une ligne d'attente est
 * ce qu'un lecteur d'écran annonce, et le survol est le second repère de UX §30.
 *
 * `detail` absent sous `target` n'écrit RIEN plutôt qu'une phrase vide : le champ est toujours
 * servi sous ce genre-là (tranche 7a), donc son absence est un défaut de payload et pas une
 * question sans source. C'est la même stance que le reste-à-payer.
 *
 * **Ce qu'il ne dit pas** : ce que la cible va subir. L'action ne le porte pas
 * (`RiftboundTargetActions` `#pas-la-carte`), et c'est la surimpression de la Chain qui le dira
 * (§12.13, tranche 8) — une ligne d'attente qui l'inventerait lirait le texte de la carte, ce que
 * ce dossier ne fait nulle part.
 *
 * @param   {?{kind?: string, detail?: object}} awaiting
 * @returns {?HTMLElement}
 */
function discarding(awaiting) {
    if (awaiting?.kind !== CHOICE || !awaiting.detail) {
        return null;
    }

    const line = discardLine(awaiting.detail);
    const node = document.createElement('span');
    node.dataset.discarding = '';
    node.title = line.text;
    node.textContent = line.text;

    return node;
}

function targeting(awaiting) {
    if (awaiting?.kind !== TARGET || !awaiting.detail) {
        return null;
    }

    const line = targetLine(awaiting.detail);
    const node = document.createElement('span');
    node.dataset.targeting = '';
    node.title = line.text;
    node.textContent = line.text;

    return node;
}

/* Le nom d'un siège a MONTÉ dans `translate.js` quand un quatrième lecteur est arrivé — le bouton
   de fin de tour, qui en a besoin pour dire qui l'on attend à sa place. Trois lecteurs ici, un
   ailleurs : deux replis recopiés auraient fini par nommer le même siège de deux façons. */
function nameOf(seats, index) {
    return seatName(seats, index);
}

function text(selector, content) {
    const node = document.querySelector(selector);
    if (node) {
        node.textContent = content;
    }
}
