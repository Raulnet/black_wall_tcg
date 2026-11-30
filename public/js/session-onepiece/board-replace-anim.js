/*
 * LES REMPLACEMENTS ET LA PROTECTION QUI JOUE, posés sur le plateau — one-piece E6/4.21, la moitié DOM de
 * `board-replace.js`. `board-anim.js` lui passe ses aides (`kit`) ; ce module joue `replace` et `prevent` :
 *
 *   - `replace` (5.2.18, note de l'épreuve) : la carte du fait remplacé — le Personnage qui allait au Trash, le dessus
 *     de la Vie qui allait à la main — part vers sa destination, s'arrête à mi-course et revient à sa place. Aucune
 *     primitive du kit ne fait un demi-trajet (`move`, `leave` vont au bout) : il est écrit ici sur `Element.animate`,
 *     sa durée lue dans le CSS par `OpAnim.t(--op-t-move)` — la vitesse de la page, le mouvement réduit et le saut d'un
 *     pas (`--op-speed`) le règlent comme les primitives ; le cadre s'ouvre le temps du trajet (`op-anim-open`) ;
 *   - `prevent` (5.2.15, note de l'épreuve) : l'étiquette « Shield · cannot … » de la carte protégée encaisse
 *     (`deflect`, primitive 12) ; posée d'abord si le plateau ne la dessine pas (la scène `deflect` de l'épreuve).
 *
 * Ce qu'il anime est provisoire : la pose redessine le plateau depuis l'état reçu. Il ne décide rien.
 */

import { flagHtml, markKey } from './board-values.js';

/**
 * @param {object} kit `{anim, t, root, byId, zoneOf, pile, hand}` — les aides de `primitives()` (`board-anim.js`)
 */
export function replacePrims(kit) {
    const { anim, t, root } = kit;

    return {
        replace: (call) => {
            const first = call.first;
            const element = first ? startOf(first) : null;
            const target = first ? endOf(first.to) : null;

            return element && target ? interrupted(element, target) : null;
        },
        prevent: (call) => {
            const element = kit.byId(call.card.id);
            if (!element || call.by === null) {
                return null;
            }
            const mark = { modifies: 'cannot', name: call.by, until: null };
            const drawn = [...element.querySelectorAll('[data-mark-key]')]
                .find((node) => node.dataset.markKey === markKey(mark));
            const shield = drawn ? Promise.resolve(drawn)
                : anim.badge(element, flagHtml(mark, t, [...element.children]
                    .filter((node) => node.classList.contains('op-card__flag')).length));

            return shield.then((flag) => anim.deflect(flag));
        },
    };

    /** La carte du premier trajet : par son identité, ou le dessus de la Vie (sa première carte dessinée). */
    function startOf(first) {
        if (first.card !== null) {
            return kit.byId(first.card);
        }

        return kit.zoneOf(first.from.seat, first.from.zone)?.querySelectorAll('.op-card')[first.at ?? 0] ?? null;
    }

    /** Où le premier trajet allait : une pile (deck, Trash), une main, sinon la zone. */
    function endOf(to) {
        if (['deck', 'trash'].includes(to.zone)) {
            return kit.pile(to.seat, to.zone);
        }

        return to.zone === 'hand' ? kit.hand(to.seat) : kit.zoneOf(to.seat, to.zone);
    }

    /** Le demi-trajet : vers la destination jusqu'à mi-course, puis retour à sa place. */
    function interrupted(element, target) {
        const from = element.getBoundingClientRect();
        const to = target.getBoundingClientRect();
        const dx = (to.left + to.width / 2 - from.left - from.width / 2) / 2;
        const dy = (to.top + to.height / 2 - from.top - from.height / 2) / 2;
        const board = root.querySelector('.op-bd');
        const opened = board && !board.classList.contains('op-anim-open');
        if (opened) {
            board.classList.add('op-anim-open');
        }
        const half = [dx, dy].map((n) => `${n}px`).join(' ');
        const run = element.animate([{ translate: '0 0' }, { translate: half, offset: 0.5 },
            { translate: '0 0' }], { duration: anim.t(element, '--op-t-move'), easing: 'ease-in-out' });

        return run.finished.catch(() => null).then(() => {
            if (opened) {
                board.classList.remove('op-anim-open');
            }
        });
    }
}
