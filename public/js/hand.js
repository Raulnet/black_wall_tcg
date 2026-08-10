/*
 * `PlayerHand` — une main de cartes en éventail.
 *
 * Module GÉNÉRIQUE : il ne connaît ni Riftbound, ni le plateau, ni la forme d'une carte. Il
 * reçoit une liste de données opaques et une fonction qui sait en rendre une, et il place le
 * résultat. C'est ce qui permet au moteur de le réutiliser pour un autre jeu — la seule
 * chose qu'il impose est la classe `.rb-bd-hand__card` sur ce qu'il positionne.
 *
 * Trois responsabilités, délibérément séparées :
 *
 *   1. `fanPositions()` — le CALCUL. Fonction pure : des nombres entrent, des nombres
 *      sortent. Aucun DOM, donc vérifiable sans navigateur.
 *   2. `PlayerHand`     — le RENDU. Il applique les positions par variables CSS et laisse
 *      la feuille de style composer le `transform`.
 *   3. `bindHandToggle()` — l'INTERACTION clavier, qui n'a besoin d'aucune des deux.
 *
 * Le calcul lit ses réglages dans les variables CSS de la main (`--hand-*`). Il n'y a donc
 * qu'UNE source de vérité : changer `--hand-max-rotation` dans la feuille de style change
 * l'éventail, sans toucher au JavaScript.
 */

import { bindKey } from './keys.js';

/**
 * Les positions d'un éventail, une par carte.
 *
 * Le repère est le centre de la main. `offset` est la distance signée d'une carte à ce
 * centre, en nombre de cartes — c'est la seule grandeur dont tout le reste dérive, et c'est
 * ce qui rend le résultat correct pour n'importe quel nombre de cartes sans cas particulier.
 *
 * @param {number} count
 * @param {{cardWidth:number, overlap:number, maxRotation:number, angleStep:number,
 *          arc:number, available:number, inverted:boolean}} options
 * @returns {Array<{x:number, y:number, rot:number, z:number}>}
 */
export function fanPositions(count, options) {
    if (count <= 0) {
        return [];
    }

    const { cardWidth, overlap, maxRotation, angleStep, arc, available, inverted } = options;
    const center = (count - 1) / 2;
    const sign = inverted ? -1 : 1;

    /* L'ouverture de l'éventail grandit avec le nombre de cartes, PUIS plafonne. Une main de
       trois cartes s'ouvre à peine, une main de douze reste dans `--hand-max-rotation` : le
       pas par carte est le plus petit des deux, ce qui évite d'écrire un cas par palier. */
    const step = center === 0 ? 0 : Math.min(angleStep, maxRotation / center);

    /* L'espacement au repos est la largeur de carte moins le recouvrement. S'il ne rentre
       pas, il se resserre pour tenir dans la largeur disponible — la main ne déborde jamais.
       Le plancher garde toujours un bandeau de carte visible : au-delà, une main cesse de
       dire ce qu'elle contient, exactement comme les zones `*` du plateau. */
    const resting = cardWidth - overlap;
    const floor = cardWidth * 0.16;
    const fitting = count > 1 ? (available - cardWidth) / (count - 1) : resting;
    const spacing = Math.max(floor, Math.min(resting, fitting));

    return Array.from({ length: count }, (unused, index) => {
        const offset = index - center;
        // Normalisé : -1 au bord gauche, +1 au bord droit, 0 au centre.
        const t = center === 0 ? 0 : offset / center;

        return {
            x: offset * spacing,
            // Parabole : le creux de l'arc est nul au centre et maximal aux extrémités.
            // Les cartes du bord descendent (main du bas) ou montent (main d'en face).
            y: sign * arc * t * t,
            rot: sign * offset * step,
            // L'ordre de pose : chaque carte passe devant la précédente, comme un vrai
            // éventail tenu en main.
            z: index,
        };
    });
}

/** Lit un réglage dans les variables CSS de la main — une seule source de vérité. */
function readSetting(styles, name, fallback) {
    const value = Number.parseFloat(styles.getPropertyValue(name));

    return Number.isFinite(value) ? value : fallback;
}

export class PlayerHand {
    /**
     * @param {HTMLElement} root
     * @param {{renderCard: (card: unknown, index: number, hand: PlayerHand) => HTMLElement,
     *          interactive?: boolean, inverted?: boolean, revealed?: boolean}} options
     */
    constructor(root, { renderCard, interactive = false, inverted = false, revealed = true }) {
        this.root = root;
        this.renderCard = renderCard;
        this.inverted = inverted;
        this.revealed = revealed;
        this.cards = [];

        this.root.classList.add('rb-bd-hand');
        this.root.classList.toggle('rb-bd-hand--interactive', interactive);

        // Une seule mesure par trame, quel que soit le nombre d'événements : la largeur
        // disponible n'a de valeur qu'une fois la mise en page faite.
        this.scheduled = false;
        this.onResize = () => this.schedule();
        window.addEventListener('resize', this.onResize);
    }

    /** Les DONNÉES. Rien n'est rendu tant qu'on n'a pas dit ce que la main contient. */
    setCards(cards) {
        this.cards = [...cards];
        this.render();
    }

    /**
     * Montrer ou cacher les faces. Utile en débogage et en mode spectateur : la main adverse
     * est cachée par la règle (108.7, 128), pas par une limite technique.
     */
    setRevealed(revealed) {
        this.revealed = revealed;
        this.render();
    }

    /** Le RENDU. Le tri de l'éventail est un calcul, pas une écriture DOM : on rebâtit. */
    render() {
        this.root.textContent = '';

        this.cards.forEach((card, index) => {
            const node = this.renderCard(card, index, this);
            node.classList.add('rb-bd-hand__card');
            node.dataset.handIndex = String(index);
            this.root.append(node);
        });

        this.layout();
    }

    /** Applique les positions. Le CSS compose le `transform` à partir de ces variables. */
    layout() {
        const styles = getComputedStyle(this.root);
        const positions = fanPositions(this.cards.length, {
            cardWidth: readSetting(styles, '--hand-card-width', 94),
            overlap: readSetting(styles, '--hand-overlap', 40),
            maxRotation: readSetting(styles, '--hand-max-rotation', 16),
            angleStep: readSetting(styles, '--hand-angle-step', 5),
            arc: readSetting(styles, '--hand-arc', 18),
            available: this.root.clientWidth,
            inverted: this.inverted,
        });

        positions.forEach((position, index) => {
            const node = this.root.children[index];
            if (!node) {
                return;
            }
            node.style.setProperty('--x', `${position.x.toFixed(2)}px`);
            node.style.setProperty('--y', `${position.y.toFixed(2)}px`);
            node.style.setProperty('--rot', `${position.rot.toFixed(2)}deg`);
            node.style.setProperty('--z', String(position.z));
        });
    }

    schedule() {
        if (this.scheduled) {
            return;
        }
        this.scheduled = true;
        requestAnimationFrame(() => {
            this.scheduled = false;
            this.layout();
        });
    }

    destroy() {
        window.removeEventListener('resize', this.onResize);
    }
}

/**
 * L'INTERACTION. Espace bascule les deux mains — un appui les range, un autre les rend.
 * Pas de maintien : on veut regarder le plateau le temps qu'on veut, pas le temps d'un doigt.
 *
 * @param {HTMLElement[]} roots
 * @returns {() => void} le détachement
 */
export function bindHandToggle(roots) {
    return bindKey('Space', () => {
        for (const root of roots) {
            root.classList.toggle('is-hidden');
        }
    });
}
