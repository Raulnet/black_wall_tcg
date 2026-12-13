/*
 * LES PARTIES DE FIXTURE CYBERPUNK — cyberpunk E9/3.1 (ADR 0665) : un scénario part d'un point nommé d'une partie
 * enregistrée (`fixtures/cyberpunk-*.json`, fiches E8/4.5 et E8/4.7), il ne rejoue pas la partie.
 *
 * `make db-e2e` recopie chaque point en rang 0 d'une session, UNE COPIE PAR WORKER, et `var/e2e-fixtures.json` dit
 * quelle session revient à quel worker ; son siège humain est le compte `player`. Un scénario prend la copie de SON
 * worker (`test.info().parallelIndex`) et revient à son point par `POST /api/sessions/{id}/rollback` avant d'ouvrir la
 * page (`409 ALREADY_AT_TARGET` : déjà au point). Le retour arrière n'efface rien, il ajoute un rang.
 *
 * Écrit pour Cyberpunk et n'importe rien des aides d'un autre jeu (ADR 0064) : la forme est celle du manifeste du Core.
 *
 * Les CAPTURES (E9/5.2) : `capture()` n'écrit dans `docs/tasks/cyberpunk/E9-plateau/{dossier}/` que si on le demande
 * (`CP_CAPTURES=1`, `make js-e2e-cyberpunk CP_CAPTURES=1`) ; par défaut, un passage n'écrit rien dans `docs/`, et
 * rejouer les specs ne salit pas l'arbre.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const MANIFEST = new URL('../../../var/e2e-fixtures.json', import.meta.url);

/**
 * La copie du point `point` de la partie de fixture `slug` qui revient au worker courant, et son rang.
 *
 * @param {string} slug
 * @param {string} point
 * @returns {{id: number, target: number}}
 */
export function cyberpunkPoint(slug, point) {
    let manifest;
    try {
        manifest = JSON.parse(readFileSync(MANIFEST, 'utf8'));
    } catch {
        throw new Error(`manifeste des parties de fixture introuvable (${MANIFEST.pathname}) — \`make db-e2e\` ?`);
    }
    const named = manifest.fixtures?.[slug]?.points?.[point];
    expect(named, `« ${slug} » n'a pas de point « ${point} » au manifeste — make db-e2e ?`).toBeTruthy();
    const worker = test.info().parallelIndex;
    const id = named.sessions[worker];
    expect(id, `« ${slug} » n'a que ${named.sessions.length} copies pour le worker ${worker}`).toBeTruthy();

    return { id, target: named.sequence };
}

/**
 * Revient au point, page fermée : rend la session.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} slug
 * @param {string} point
 * @returns {Promise<number>}
 */
export async function openPoint(page, slug, point) {
    const { id, target } = cyberpunkPoint(slug, point);
    const now = (await (await page.request.get(`/api/sessions/${id}/state`)).json()).data.sequence;
    if (now !== target) {
        const response = await page.request.post(`/api/sessions/${id}/rollback`, { data: { seq: now, target } });
        const body = await response.json();
        const already = response.status() === 409 && body?.error?.code === 'ALREADY_AT_TARGET';
        expect(response.status() === 200 || already, `retour au rang ${target} de ${id} : ${JSON.stringify(body)}`)
            .toBe(true);
    }

    return id;
}

/**
 * Une capture de l'écran, écrite seulement quand `CP_CAPTURES=1` le demande.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} folder le dossier de la fiche, sous `docs/tasks/cyberpunk/E9-plateau/` (`5.2-captures`)
 * @param {string} name
 */
export async function capture(page, folder, name) {
    if (process.env.CP_CAPTURES !== '1') {
        return;
    }
    await page.screenshot({ path: `../../docs/tasks/cyberpunk/E9-plateau/${folder}/${name}.png` });
}
