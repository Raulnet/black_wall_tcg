/*
 * LES PARTIES DE FIXTURE (task 242, ADR 0492, 0494, 0505) — un scénario part d'un point nommé d'une partie enregistrée,
 * il ne rejoue pas la partie.
 *
 * Une partie de fixture est un fichier du dépôt (`tests/js/e2e/fixtures/{slug}.json`) : une partie DÉCLARÉE (graine
 * nulle, tirages et réponses des deux sièges déclarés), jouée par le moteur sous `APP_ENV=test` par
 * `app:e2e:fixture:record` (`make e2e-fixtures`), ses points nommés affirmés sur la projection et enregistrés. Jamais
 * écrite à la main : son empreinte la refuse au chargement et son garde PHP rougit.
 *
 * `make db-e2e` en recopie chaque point nommé dans la base de l'e2e (`app:e2e:fixture:load`), UNE COPIE PAR WORKER, par
 * la porte de son jeu — un point ouvre sa session, en rang 0 (`E2eFixtureCopy#un-point-une-session`) ;
 * `var/e2e-fixtures.json` dit quelle session revient à quel worker. Un scénario prend la copie de SON worker
 * (`test.info().parallelIndex`) : deux workers ne touchent jamais la même partie, et à l'intérieur d'un worker les
 * scénarios se suivent, chacun revenant à son point par `POST /api/sessions/{id}/rollback` AVANT d'ouvrir la page —
 * il ne lit jamais l'état laissé par le scénario d'avant. Le retour arrière n'efface rien : il ajoute un rang, copie
 * du point, et la suite déclarée reprend au point (`draws`, `policyPicks` voyagent dans l'état, E5/5.6).
 *
 * Une partie de fixture porte UNE suite déclarée (ADR 0505) : un scénario qui joue après son point un geste que la
 * suite ne prévoit pas reçoit `422 undeclared` du moteur, et rougit — c'est voulu.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const MANIFEST = new URL('../../../var/e2e-fixtures.json', import.meta.url);

/**
 * La copie de la partie de fixture `slug` qui revient au worker courant, et le rang de son point `point`.
 *
 * @param {string} slug
 * @param {string} point
 * @returns {{id: number, target: number}}
 */
export function fixtureEntry(slug, point) {
    let manifest;
    try {
        manifest = JSON.parse(readFileSync(MANIFEST, 'utf8'));
    } catch {
        throw new Error(`manifeste des parties de fixture introuvable (${MANIFEST.pathname}) — \`make db-e2e\` ?`);
    }
    const entry = manifest.fixtures?.[slug];
    expect(entry, `aucune partie de fixture « ${slug} » au manifeste — make db-e2e ?`).toBeTruthy();
    const named = entry.points[point];
    expect(named, `« ${slug} » n'a pas de point « ${point} »`).toBeTruthy();
    const worker = test.info().parallelIndex;
    const id = named.sessions[worker];
    expect(id, `« ${slug} » n'a que ${named.sessions.length} copies pour le worker ${worker} — `
        + `make db-e2e E2E_FIXTURE_COPIES=${worker + 1}`).toBeTruthy();

    return { id, target: named.sequence };
}

/**
 * Revient au point `point` de la partie de fixture `slug`, AVANT toute page ouverte : le `409 ALREADY_AT_TARGET` dit
 * « déjà au point » (le premier scénario après `make db-e2e`, quand le point est le dernier rang) ; tout autre refus
 * est un échec.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} slug
 * @param {string} point
 * @returns {Promise<{id: number, from: number}>} la session, et le rang d'où la partie reprend (la copie du point)
 */
export async function backTo(page, slug, point) {
    const { id, target } = fixtureEntry(slug, point);

    return { id, from: await rewind(page, id, target) };
}

/**
 * Le retour arrière d'une session au rang `target`, page fermée ou non : rend le rang d'où la partie reprend.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} id
 * @param {number} target
 * @returns {Promise<number>}
 */
export async function rewind(page, id, target) {
    const now = (await (await page.request.get(`/api/sessions/${id}/state`)).json()).data.sequence;
    const response = await page.request.post(`/api/sessions/${id}/rollback`, { data: { seq: now, target } });
    const body = await response.json();
    const alreadyThere = response.status() === 409 && body?.error?.code === 'ALREADY_AT_TARGET';
    expect(response.status() === 200 || alreadyThere, `retour au rang ${target} de ${id} : ${JSON.stringify(body)}`)
        .toBe(true);

    return alreadyThere ? now : now + 1;
}
