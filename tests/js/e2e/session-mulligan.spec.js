/*
 * LE MULLIGAN (117) — le premier geste que le nouveau front envoie, et le premier refus qu'il montre.
 *
 * Tranche 2 de la task-19. La tranche 1 ne faisait que rendre ; celle-ci pose une Command sur le
 * fil, donc c'est ici que le principe se vérifie pour de bon : **le JS rend et envoie un geste, il
 * ne décide rien.**
 *
 * Le parcours central est écrit pour un seul but — **voir le `422` à l'écran**. Marquer trois cartes
 * est possible (117.1 dit « up to two », et c'est une règle, donc c'est au moteur de la tenir),
 * l'envoi part, le refus revient avec son code fermé et son numéro de règle, et la modale reste
 * ouverte **avec ses marques** pour qu'on puisse corriger. L'ancien module refusait la troisième
 * carte en silence : le refus du moteur n'était jamais atteint, et le contrat d'erreur n'avait
 * jamais été vu par personne.
 *
 * Trois choses ne sont PAS éprouvées ici, faute d'objet : le retour arrière, le journal à l'écran
 * (tranche 8 — il est lu par l'API, pas par un tiroir), et la fenêtre de Reactions. Ce qui l'est
 * l'est de bout en bout : une partie réelle, montée par `POST /api/sessions`, jouée au clic, relue
 * par `GET /api/sessions/{id}/journal`.
 */

import { expect, test } from '@playwright/test';

import { openAndKeep, settle, startGame } from './_game.js';

/** Les lignes de mulligan du journal d'une partie, dans l'ordre où elles ont été écrites. */
async function mulliganJournal(page, sessionId) {
    const response = await page.request.get(`/api/sessions/${sessionId}/journal`);
    expect(response.status(), await response.text()).toBe(200);

    return (await response.json()).data.filter((row) => row.kind === 'mulligan');
}

test('la 117 se décide dans sa modale, et une main de trois écartées se fait refuser À L’ÉCRAN', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'mulligan refuse', seed: 4301, controllers: ['human', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    /* ---- (a) elle s'ouvre, et elle montre la main de la 116 --------------------------------- */

    const modal = page.locator('[data-mulligan] .rb-setup');
    await expect(modal).toBeVisible();

    // QUATRE et non sept : 116 dit « players each draw 4 ». Une main d'ouverture de sept est
    // l'habitude d'un autre jeu, et c'est ce chiffre-là qui décide de tout le reste — 117.1 ouvre
    // onze décisions sur quatre cartes (un keep, quatre singletons, six paires).
    const cards = page.locator('[data-mulligan] .rb-hand__card');
    await expect(cards).toHaveCount(4);

    // AUCUNE n'est glissable : la 117 se joue au clic ou au clavier, et une `<img>` est nativement
    // glissable — sans `draggable = false`, saisir une carte démarre le drag natif de son
    // illustration, un fantôme sous la souris pour un geste que personne n'écoute.
    for (const image of await page.locator('[data-mulligan] .rb-hand__card img').all()) {
        expect(await image.getAttribute('draggable')).toBe('false');
    }

    // Et elle est réellement à sa taille : `.rb-hand` est déclaré DEUX FOIS dans le thème (§12.11 et
    // l'éventail du plateau), et la surcharge de `app.css` est ce qui empêche les quatre cartes de
    // se chevaucher sur le seul écran où il faut les distinguer pour en écarter une.
    const box = await cards.first().boundingBox();
    expect(box.width, 'la carte de la modale a perdu sa géométrie').toBeGreaterThan(100);

    // La graine, §12.11 : la promesse de déterminisme du projet MONTRÉE plutôt qu'affirmée.
    await expect(page.locator('[data-mulligan] .rb-seed__v')).toHaveText('4301');
    // Le rail de mise en place, chaque étape avec SON numéro de règle, et la 117 en cours.
    await expect(page.locator('[data-mulligan] .rb-step.is-current .rb-step__n')).toHaveText('117');
    // Le texte dit ce qui arrive aux écartées : Recyclées au fond du deck (117.3, 416), jamais
    // défaussées — un libellé « défaussées » ferait croire à une perte et changerait la décision.
    await expect(page.locator('[data-mulligan] .rb-setup__lead')).toContainText('Recyclées');
    await expect(page.locator('[data-mulligan] .rb-setup__lead')).toContainText('fond de votre deck');

    /* ---- (b) marquer, démarquer ------------------------------------------------------------- */

    await expect(cards.first()).toHaveAttribute('aria-pressed', 'false');
    await cards.first().click();
    await expect(cards.first()).toHaveAttribute('aria-pressed', 'true');
    await cards.first().click();
    await expect(cards.first()).toHaveAttribute('aria-pressed', 'false');

    /* ---- (c) TROIS cartes, et le refus du moteur s'affiche ----------------------------------- */

    await cards.nth(0).click();
    await cards.nth(1).click();
    await cards.nth(2).click();

    // Le compteur passe bel et bien à `3 / 2` : le plafond est AFFICHÉ (il vient d'`awaiting.max`,
    // servi par le moteur) et jamais appliqué. C'est ce qui rend le refus qui suit compréhensible.
    await expect(page.locator('[data-mulligan] .rb-mull__count')).toHaveText('3 / 2 écartées');

    const send = page.locator('[data-mulligan-send]');
    await expect(send).toHaveText('Mulligan de 3');
    await expect(send).toBeEnabled();
    await send.click();

    // LE CONTRAT D'ERREUR, vu à l'écran pour la première fois : le code fermé du moteur, la phrase,
    // et le numéro de règle. Le message est DANS la modale parce qu'elle recouvre la page entière
    // (`position: fixed; inset: 0`) : la boîte d'erreur du gabarit serait derrière elle.
    const error = page.locator('[data-mulligan-error]');
    await expect(error).toBeVisible();
    await expect(error).toContainText('[action_not_offered]');
    await expect(error.locator('.rb-ruleref')).toHaveText('117.1');

    // La modale reste OUVERTE et garde ses marques : un refus ne change aucun état, donc il n'y a
    // rien à redessiner et la sélection se corrige au lieu de se refaire.
    await expect(modal).toBeVisible();
    for (const index of [0, 1, 2]) {
        await expect(cards.nth(index)).toHaveAttribute('aria-pressed', 'true');
    }

    /* ---- (d) deux cartes : accepté, et la partie repart -------------------------------------- */

    await cards.nth(2).click();
    await expect(send).toHaveText('Mulligan de 2');
    await send.click();

    await expect(page.locator('[data-mulligan]')).toBeHidden();
    await settle(page);
    // La partie a franchi sa 117 : plus personne ne la doit, et l'attente a changé de mot.
    await expect(page.locator('[data-awaiting]')).not.toContainText('mulligan');

    /* ---- Le journal a les DEUX lignes -------------------------------------------------------- */

    const rows = await mulliganJournal(page, sessionId);
    const refused = rows.filter((row) => row.outcome === 'refused');
    const accepted = rows.filter((row) => row.outcome === 'accepted' && row.seat === 0);

    // Un refus est un fait de la partie et pas seulement un `422` : « il a tenté ce que la 117.1
    // interdit » se lit ici, et c'est exactement ce que ce parcours vient de produire.
    expect(refused.map((row) => row.actionId)).toEqual(['declared:0,1,2']);
    expect(refused[0].refusedCode).toBe('action_not_offered');
    expect(refused[0].rule).toBe('117.1');

    // Et la décision retenue porte l'identifiant CANONIQUE — le même qu'une machine aurait produit,
    // ce qui est tout l'intérêt : une partie mesurée doit pouvoir nommer la stratégie qui l'a jouée.
    expect(accepted.map((row) => row.actionId)).toEqual(['declared:0,1']);
    // `decidedBy` est nul pour un humain : l'absence de stratégie n'est pas une stratégie manquante,
    // c'est quelqu'un qui a décidé lui-même.
    expect(accepted[0].decidedBy).toBeNull();
    expect(accepted[0].controller).toBe('human');
    // Et `detail` ne répète PAS l'identifiant : il porte les CARTES, pas les positions — deux
    // identifiants de corpus ici, `declared:0,1` là. Les deux répondent à des questions différentes,
    // « qu'a-t-il choisi » et « sur quoi ça portait », et une position ne dit rien du second une
    // fois la main repiochée.
    expect(accepted[0].detail.setAside).toHaveLength(2);
    expect(accepted[0].detail.drawn).toHaveLength(2);
});

test('« Garder cette main » est une DÉCISION, et elle s’écrit `declared:none`', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'mulligan keep', seed: 4302, controllers: ['human', 'cpu'] });

    await openAndKeep(page, sessionId);

    // 117.1 dit « up to two », donc zéro est une réponse et non une abstention — c'est aussi ce que
    // `awaiting.min` sert à 0, et `DeclaredMulliganPolicy::NONE` écrit ce mot-là.
    const kept = (await mulliganJournal(page, sessionId)).filter((row) => row.seat === 0);
    expect(kept.map((row) => row.actionId)).toEqual(['declared:none']);
    expect(kept[0].outcome).toBe('accepted');
    expect(kept[0].detail.setAside).toEqual([]);

    // Le siège CPU a fait la sienne tout seul, par `POST /advance` : c'est le pas que le navigateur
    // demande sans jamais le décider. Sa ligne NOMME sa politique là où celle de l'humain est nulle.
    const cpu = (await mulliganJournal(page, sessionId)).filter((row) => row.seat === 1);
    expect(cpu).toHaveLength(1);
    expect(cpu[0].controller).toBe('cpu');
    expect(cpu[0].decidedBy).not.toBeNull();
});
