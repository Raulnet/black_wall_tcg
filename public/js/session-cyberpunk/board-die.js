/*
 * UN DÉ DE GIG — cyberpunk E9/3.1. Logique PURE, sans DOM : le balisage d'un dé de l'épreuve `cp-board-kit.html`, son
 * tracé recopié de son générateur (`build-cp-board-kit.py`, table `DIE` : les facettes relevées sur `gigs.html`, viewBox
 * 100×100, un ton par facette ; la couleur vient du thème, `--die`, jamais du tracé).
 *
 * Deux formes, celles de l'épreuve : un dé du Fixer area porte sa forme écrite (`d12`), un Gig posé porte sa valeur
 * servie (`cp-die__v`). Aucune valeur n'est calculée ici : la forme et la valeur sont celles de l'état.
 */

import { escape } from './board-html.js';

/** Les facettes de chaque forme : `[points, ton]`, et le contour. */
const DIE = {
    4: { edge: '6.0,88.0 50.0,12.0 94.0,88.0', facets: [['50.0,12.0 50.0,68.3 94.0,88.0', 2],
        ['50.0,12.0 6.0,88.0 50.0,68.3', 1], ['50.0,68.3 6.0,88.0 94.0,88.0', 5]] },
    6: { edge: '10.4,25.8 50.0,6.0 89.6,25.8 89.6,74.2 50.0,94.0 10.4,74.2', facets: [
        ['50.0,45.6 89.6,25.8 50.0,6.0 10.4,25.8', 1], ['50.0,94.0 50.0,45.6 10.4,25.8 10.4,74.2', 3],
        ['50.0,94.0 89.6,74.2 89.6,25.8 50.0,45.6', 5]] },
    8: { edge: '6.0,56.3 50.0,10.4 94.0,43.7 50.0,89.6', facets: [['6.0,56.3 62.6,72.0 50.0,10.4', 1],
        ['62.6,72.0 94.0,43.7 50.0,10.4', 3], ['62.6,72.0 6.0,56.3 50.0,89.6', 4], ['94.0,43.7 62.6,72.0 50.0,89.6', 5]] },
    10: { edge: '9.7,38.8 50.0,6.0 90.3,38.8 90.3,61.2 50.0,94.0 9.7,61.2', facets: [
        ['50.0,6.0 25.1,62.5 50.0,75.8 74.9,62.5', 2], ['50.0,6.0 74.9,62.5 90.3,61.2 90.3,38.8', 3],
        ['50.0,6.0 9.7,38.8 9.7,61.2 25.1,62.5', 1], ['50.0,94.0 50.0,75.8 74.9,62.5 90.3,61.2', 5],
        ['50.0,94.0 9.7,61.2 25.1,62.5 50.0,75.8', 4]] },
    12: { edge: '8.0,63.1 9.1,35.2 24.7,14.8 51.1,6.0 75.9,15.8 92.0,36.9 90.9,64.8 75.3,85.2 48.9,94.0 24.1,84.2',
        facets: [['65.0,30.7 75.9,15.8 51.1,6.0 24.7,14.8 33.3,30.0', 1],
            ['48.9,94.0 48.3,79.0 23.0,59.9 8.0,63.1 24.1,84.2', 4], ['90.9,64.8 74.2,60.9 48.3,79.0 48.9,94.0 75.3,85.2', 5],
            ['74.2,60.9 90.9,64.8 92.0,36.9 75.9,15.8 65.0,30.7', 3], ['23.0,59.9 33.3,30.0 24.7,14.8 9.1,35.2 8.0,63.1', 1],
            ['48.3,79.0 74.2,60.9 65.0,30.7 33.3,30.0 23.0,59.9', 2]] },
    20: { edge: '6.0,43.8 35.3,7.7 77.2,18.5 94.0,56.2 64.7,92.3 22.8,81.5', facets: [
        ['35.3,7.7 37.5,31.2 77.2,18.5', 1], ['35.3,7.7 6.0,43.8 37.5,31.2', 1], ['77.2,18.5 37.5,31.2 73.8,61.2', 2],
        ['37.5,31.2 6.0,43.8 29.8,76.9', 2], ['64.7,92.3 94.0,56.2 73.8,61.2', 5], ['64.7,92.3 73.8,61.2 29.8,76.9', 4],
        ['64.7,92.3 29.8,76.9 22.8,81.5', 5], ['73.8,61.2 94.0,56.2 77.2,18.5', 4], ['29.8,76.9 73.8,61.2 37.5,31.2', 2],
        ['22.8,81.5 29.8,76.9 6.0,43.8', 3]] },
};

/** Les six formes, dans l'ordre où l'épreuve empile le Fixer area (d20 en haut, d4 en bas). */
export const FIXER_ORDER = [20, 12, 10, 8, 6, 4];

/** Le nombre de faces d'une forme servie (`d12` → 12), `null` pour une forme que l'épreuve ne trace pas. */
export function sides(shape) {
    const n = Number(String(shape ?? '').replace(/^d/, ''));

    return DIE[n] ? n : null;
}

function svg(n) {
    const die = DIE[n];
    const facets = die.facets.map(([points, tone]) => `<polygon class="cp-die__f cp-die__f--${tone}" points="${points}"/>`);

    return `<svg viewBox="0 0 100 100" aria-hidden="true"><g class="cp-die__solid">${facets.join('')}`
        + `<polygon class="cp-die__edge" points="${die.edge}"/></g></svg>`;
}

/**
 * Un dé : sa forme (`n` faces), sa valeur servie ou `null` (un dé du Fixer area), une classe en plus (`is-gone`), son
 * nom accessible déjà composé par l'appelant (`say()`), et son identité (`data-die`, E9/5.3) quand il est servi.
 *
 * @param {number} n
 * @param {number|null} value
 * @param {string} cls
 * @param {string} label
 * @param {string|null} id l'identité du dé, `dieId()`, ou `null` pour un emplacement vide
 */
export function dieHtml(n, value, cls, label, id = null) {
    const inner = value === null
        ? `<span class="cp-die__d">d${n}</span>`
        : `<span class="cp-die__v">${escape(value)}</span>`;
    const named = id === null ? '' : ` data-die="${escape(id)}"`;

    return `<div class="cp-die${cls ? ` ${cls}` : ''}" data-d="${n}"${named} role="img" aria-label="${label}">`
        + `${svg(n)}${inner}</div>`;
}

/**
 * L'identité d'un dé servi (`{owner, shape}`) : `s{propriétaire}-{forme}`, `s0-d10` — la forme que le moteur donne à
 * un dé (`Designation::die()`, 7.2 : un dé est nommé par son propriétaire et sa forme) et que l'offre du roll in
 * désigne (`legalActions[].designates`). L'écran la COMPOSE de ce qu'il dessine déjà, comme un identifiant de geste
 * (`.agent/plateau.md`) ; `null` pour un dé incomplet.
 *
 * @param {{owner?: number, shape?: string}|null} die
 */
export function dieId(die) {
    if (!Number.isInteger(die?.owner) || sides(die?.shape) === null) {
        return null;
    }

    return `s${die.owner}-d${sides(die.shape)}`;
}
