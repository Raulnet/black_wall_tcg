/*
 * ATTAQUER À L'ÉCRAN, posé sur le plateau — one-piece E6/4.10. La moitié DOM de `board-attack.js`.
 *
 * Pendant la demande `main` du joueur, et seulement si le serveur offre `declare_attack` avec des cibles, le geste se
 * branche sur le glisser-déposer de l'épreuve (`board-drag.js`, un `open()` de plus, qui transmet le geste 4
 * d'`op-dnd.js`) :
 *   - LES ATTAQUANTS offerts sont marqués (`.fx-select`) et prennent le focus (`tabindex`) ; les autres cartes du
 *     terrain du joueur ne sont pas marquées et ne partent pas (aucun geste ne les prend) ;
 *   - LES TROIS CHEMINS sont ceux d'`op-dnd.js` : un clic sur l'attaquant allume ses cibles (le survol nomme le combat,
 *     « Attack · 5000 vs 5000 »), un clic sur une cible la vise, Échap abandonne ; un glisser depuis le Leader, ou depuis
 *     un Personnage vers le haut, fait suivre la flèche, qui s'accroche à la cible survolée ; au clavier, `A` sur
 *     l'attaquant, ← → changent de cible, Entrée vise ;
 *   - PENDANT LE CIBLAGE, LES MAINS S'ABAISSENT (`lowerHands()`), puis reviennent ;
 *   - LA VALIDATION : la cible visée, la flèche se fixe et la Demande pose « Attack X with Y? » — « Attack »
 *     (Entrée), « Cancel » (Échap). Annulée, la flèche se rétracte et rien n'est parti ; validée, la réponse est rendue
 *     à `board-play.js`, qui envoie les deux identifiants l'un après l'autre (ADR 0384). Pendant la question, le reste
 *     du plateau ne répond pas : un clic hors de la Demande est retenu.
 *
 * Il ne décide rien : un attaquant n'est marqué que parce que l'offre le nomme, une cible n'est allumée que parce que
 * l'offre la sert, les puissances sont celles de l'état ; rien n'est animé avant la réponse du serveur (ADR 0423) — la
 * flèche de visée et les surlignages seuls sont de l'écran.
 */

import { OFFERED, attackAskHtml, attackDrag, attackLabel, attackOffers, targetOffers } from './board-attack.js';
import { lowerHands } from './board-hands.js';

/** Les cartes en jeu du plateau (attributs sans guillemets : un sélecteur) — les mains n'en sont pas. */
const BOARD_CARDS = '.op-bd [data-half] .op-card[data-id]';

/** La classe qu'`op-dnd.js` pose sur la partie tant qu'une attaque se vise. */
const AIMING = 'is-aiming';

/**
 * Branche le geste ; rend sa fonction de retrait. `done({actionId, attack, pressed, settled, back})` est appelé une
 * fois, à « Attack » : `actionId` est la déclaration offerte, `attack` `{attacker, target}` les identités visées,
 * `back()` rétracte la flèche (un refus).
 *
 * @param {HTMLElement} root le plateau
 * @param {object} model le modèle du rang (`readBoard()`)
 * @param {object} catalogue le catalogue imprimé
 * @param {object} t les textes de la langue rendue
 * @param {function} done la réponse
 * @param {{open: function}} drag le glisser-déposer du plateau (`dragBoard()`)
 */
export function attackGesture(root, model, catalogue, t, done, drag) {
    const offers = attackOffers(model.actions);
    if (offers.size === 0) {
        return () => {};
    }
    const cards = () => [...root.querySelectorAll(BOARD_CARDS)];
    const cardOf = (id) => cards().find((node) => node.dataset.id === id) ?? null;
    const attackers = [...offers.keys()].map(cardOf).filter(Boolean);
    const box = root.querySelector('[data-ask]');
    let validating = null;
    let raise = null;

    // Les mains s'abaissent quand une visée commence (`op-dnd.js` pose `is-aiming`), et reviennent quand elle finit
    // sans validation (Échap, un lâcher ailleurs) ; validée ou annulée, la Demande les fait revenir.
    const watch = new MutationObserver(() => {
        const aiming = root.classList.contains(AIMING);
        if (aiming && raise === null) {
            raise = lowerHands(root);
        } else if (!aiming && raise !== null && validating === null) {
            raise();
            raise = null;
        }
    });
    watch.observe(root, { attributes: true, attributeFilter: ['class'] });

    const validate = (aimed) => new Promise((resolve) => {
        const said = box.innerHTML;
        const svg = root.querySelector('.op-bd .op-strike');
        box.innerHTML = attackAskHtml(model, aimed, t, catalogue);
        const finish = () => {
            box.removeEventListener('click', onClick);
            document.removeEventListener('keydown', onKey, true);
            root.removeEventListener('click', hold, true);
            validating = null;
            raise?.();
            raise = null;
        };
        const go = (button) => {
            finish();
            close();
            done({
                actionId: aimed.actionId,
                attack: { attacker: aimed.attacker, target: aimed.target },
                pressed: button,
                settled: window.OpAnim.press(button),
                back: () => (svg && svg.style.display !== 'none' ? window.OpAnim.unstrike(svg) : Promise.resolve()),
            });
            resolve();
        };
        const cancel = async () => {
            finish();
            box.innerHTML = said;
            if (svg && svg.style.display !== 'none') {
                await window.OpAnim.unstrike(svg);
            }
            resolve();
        };
        const act = (name) => (name === 'go' ? go(box.querySelector('[data-attack="go"]')) : cancel());
        const onClick = (event) => {
            const button = event.target.closest?.('[data-attack]');
            if (button) {
                event.preventDefault();
                act(button.dataset.attack);
            }
        };
        // En capture : Entrée et Échap sont la validation, avant tout autre geste du plateau.
        const onKey = (event) => {
            if (event.altKey || event.ctrlKey || event.metaKey || event.repeat || typeof event.key !== 'string') {
                return;
            }
            const button = [...box.querySelectorAll('[data-attack][data-key]')]
                .find((node) => node.dataset.key === event.key.toLowerCase());
            if (button) {
                event.preventDefault();
                event.stopImmediatePropagation();
                act(button.dataset.attack);
            }
        };
        // Pendant la question, le reste du plateau ne répond pas (une carte de la main, une DON!!).
        const hold = (event) => {
            if (!box.contains(event.target)) {
                event.preventDefault();
                event.stopPropagation();
            }
        };
        validating = aimed;
        box.addEventListener('click', onClick);
        document.addEventListener('keydown', onKey, true);
        root.addEventListener('click', hold, true);
        box.querySelector('[data-attack="go"]')?.focus();
    });

    const gesture = attackDrag({
        offers,
        idOf: (card) => card?.dataset?.id ?? null,
        cardOf,
        label: (attacker, target) => attackLabel(model, attacker, target, t),
        validate,
    });
    attackers.forEach((card) => {
        card.classList.add(OFFERED);
        card.tabIndex = 0;
    });
    const unplug = drag.open(gesture);
    let close = () => {
        close = () => {};
        unplug();
        watch.disconnect();
        if (validating === null) {
            raise?.();
            raise = null;
        }
        attackers.forEach((card) => {
            card.classList.remove(OFFERED);
            card.removeAttribute('tabindex');
        });
    };

    return () => close();
}

/**
 * La demande `attack_target` posée telle que servie : les cibles offertes s'allument (`.fx-select`), un clic envoie
 * `attack_target:{carte}`. Rend son retrait ; `done({actionId, pressed, settled})` une fois.
 */
export function targetGesture(root, model, done) {
    const offers = targetOffers(model.actions);
    const cards = [...root.querySelectorAll(BOARD_CARDS)].filter((node) => offers.has(node.dataset.id));
    cards.forEach((card) => card.classList.add(OFFERED));
    const onClick = (event) => {
        const card = event.target.closest?.('.op-card[data-id]');
        if (!card || !cards.includes(card)) {
            return;
        }
        event.preventDefault();
        close();
        done({ actionId: offers.get(card.dataset.id), pressed: card, settled: window.OpAnim.press(card) });
    };
    root.addEventListener('click', onClick);
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
        cards.forEach((card) => card.classList.remove(OFFERED));
    };

    return () => close();
}

/**
 * La flèche de VISÉE reposée, fixe, de l'attaquant à la cible visée (`{attacker, target}`) : quand l'écran s'arrête sur
 * une question qu'il ne sait pas poser entre la déclaration et la cible, la cible visée reste dite. Sans visée, rien.
 */
export function aimArrow(root, aimed) {
    const svg = root.querySelector('.op-bd .op-strike');
    const find = (id) => [...root.querySelectorAll(BOARD_CARDS)].find((node) => node.dataset.id === id) ?? null;
    const src = aimed ? find(aimed.attacker) : null;
    const tgt = aimed ? find(aimed.target) : null;
    if (!svg || !src || !tgt || !window.OpAnim) {
        return;
    }
    window.OpAnim.strikeTo(svg, src, tgt);
    svg.dataset.aimedAttacker = aimed.attacker;
    svg.dataset.aimedTarget = aimed.target;
}
