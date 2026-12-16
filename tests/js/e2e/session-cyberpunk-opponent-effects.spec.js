/*
 * LES EFFETS DE L'ADVERSAIRE (cyberpunk E9/5.40, lignes 6.9, 6.16 et 8.12 ; ADR 0800, 0825, 0828). Vu du siège qui ne
 * décide pas : la file et l'effet en cours, l'annonce de l'effet que l'adversaire choisit et de ses cibles, « En attente
 * de l'adversaire » pendant son choix, au rythme du lecteur de pas ; aucune fenêtre ne s'ouvre.
 *
 * Le siège 1 des parties de fixture est un CPU sans compte : aucune page ne s'ouvre « en siège 1 » (`ViewerSeat`). Comme
 * les scénarios du tour de l'adversaire (5.21), la page s'ouvre au siège 0, le seul qui a un compte, et regarde le CPU
 * décider ; les deux moments viennent de la partie enregistrée `cyberpunk-effects`, rien n'est réenregistré :
 *
 *   - `gig-adjust` (6.9, « l'adversaire choisit pour vous ») : le joueur répond `choose_number:n1` (la réponse
 *     enregistrée) ; Augmented Negotiators (« a Rival discards 1 ») se résout et le CPU choisit la carte qu'il défausse,
 *     dans SA main : une carte que le siège 0 ne voit pas, nommée par sa place (`s1-hand-02`) ;
 *   - `search-reveal` puis « Terminer le tour » (8.12, l'effet de l'adversaire et ses cibles) : au tour 6, le CPU joue
 *     Dexter DeShawn ; son effet entre dans la file, s'illumine, et le CPU choisit un Gig (`s1-d4`) puis un nombre.
 *
 * Chaque pas peint est relevé au moment où son geste est nommé (`data-gesture`) ; les marques « CIBLE » et les anneaux de
 * la source (`ca-ring`) au moment où ils entrent ; la tenue décidée par `cp:rest` (5.21.1). Aucune durée n'est mesurée.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 60000 };
/**
 * La marge de la lecture du tour du CPU après « Terminer le tour » (E9/5.17.2) : vingt et un `/advance` servis un à
 * un, Dexter DeShawn, son effet et ses deux choix, chacun avec son geste et sa tenue, avant la React Step posée au
 * siège 0. Mesuré, d'Espace à la fenêtre `react` : 42 à 43,5 s sous vingt-quatre processus PHP saturés (charge 26,
 * ≈ 0,95 s le pas du serveur) ; sous trente-six processus et quatre workers (charge médiane 44, 1,3 à 5,4 s le pas),
 * la lecture n'en était qu'au seizième pas à 60 s, soit ≈ 80 s pour le tour entier. 120 s, une fois et demie cette
 * pire lecture.
 */
const TURN = { timeout: 120_000 };
const FOLDER = '5.40-captures';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Le relevé posé avant le premier script de la page. */
function recorder() {
    window.cpSeen = [];
    window.cpTargets = [];
    window.cpRings = [];
    window.cpRests = [];
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.querySelector('[data-cyberpunk-board]');
        const seq = () => Number(el.dataset.sequence);
        el.addEventListener('cp:rest', (event) => window.cpRests.push({ seq: seq(), ms: event.detail.ms }));
        new MutationObserver(() => {
            const ask = el.querySelector('[data-ask]');
            window.cpSeen.push({ seq: seq(), modal: el.dataset.modal ?? '',
                kind: ask?.querySelector('[data-ask-kind]')?.dataset.askKind ?? null,
                source: ask?.querySelector('[data-effect-source]')?.textContent ?? null,
                chosen: ask?.querySelector('[data-effect-chosen]')?.textContent ?? null,
                waits: [...(ask?.querySelectorAll('.ca-wait') ?? [])].map((bar) => bar.dataset.wait),
                waitText: ask?.querySelector('.ca-wait[data-wait="effect"] .ca-wait__t')?.textContent ?? null,
                now: el.querySelector('[data-queue] li.is-now')?.dataset.side ?? null,
                nowName: el.querySelector('[data-queue] li.is-now .ca-queue__src')?.textContent ?? null,
                html: ask?.innerHTML ?? '' });
        }).observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
        new MutationObserver((records) => {
            for (const added of records.flatMap((one) => [...one.addedNodes])) {
                if (!(added instanceof HTMLElement)) {
                    continue;
                }
                if (added.matches('.cp-mark--tgt')) {
                    const gig = added.closest('.cp-gig');
                    window.cpTargets.push({ seq: seq(), die: gig?.querySelector('.cp-die')?.dataset.die ?? null,
                        card: added.closest('.cp-spot')?.querySelector('.cp-card')?.dataset.id ?? null,
                        hand: added.closest('.cp-hand-top') !== null });
                }
                if (added.matches('.ca-ring')) {
                    window.cpRings.push({ seq: seq() });
                }
            }
        }).observe(document.body, { childList: true, subtree: true });
    });
}

/**
 * Pour les captures seulement (`CP_CAPTURES=1`) : la requête `/advance` qui suit un pas que `when` nomme est retenue le
 * temps de la capture. Elle n'arrive qu'une fois ce pas peint, son annonce jouée et sa tenue tenue : la page est alors
 * sur ce pas, et aucune durée n'est attendue. Sans capture demandée, rien n'est intercepté.
 */
async function gate(page, when) {
    if (process.env.CP_CAPTURES !== '1') {
        return;
    }
    let named = null;
    await page.route('**/api/sessions/*/advance', async (route) => {
        if (named) {
            await capture(page, FOLDER, named);
            named = null;
        }
        const response = await route.fetch();
        const body = await response.json();
        named = when(body?.data?.projection ?? null);
        await route.fulfill({ response, json: body });
    });
}

async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-effects', point);
    await page.addInitScript(recorder);

    return id;
}

async function goto(page, id) {
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return board;
}

/** Les pas relevés, chacun avec la demande et le pas servis à son rang. */
async function readSteps(page, id) {
    const seen = await page.evaluate(() => ({ steps: window.cpSeen, targets: window.cpTargets, rings: window.cpRings,
        rests: window.cpRests }));
    for (const one of seen.steps) {
        const projection = (await served(page, id, one.seq)).projection;
        one.awaiting = projection.awaiting;
        one.step = projection.step;
        one.effects = projection.effects;
        one.cards = projection.cards;
    }

    return seen;
}

/** Ce qui vaut à chaque pas où le CPU décide : aucune fenêtre, une seule barre, la sienne, et une tenue. */
function expectWaiting(seen, one, label) {
    expect(one.modal, `rang ${one.seq} : aucune fenêtre`).not.toBe('react');
    expect(one.waits, `rang ${one.seq} : la barre d'attente de l'effet, seule`).toEqual(['effect']);
    expect(one.waitText).toBe(`En attente de l'adversaire · ${label}`);
    expect(one.kind).toBe(one.awaiting.kind);
    expect(seen.rests.some((rest) => rest.seq === one.seq && rest.ms > 0), `rang ${one.seq} : une tenue`).toBe(true);
}

test('gig-adjust : l\'adversaire choisit la carte qu\'il défausse, la Demande l\'attend puis nomme sa place', async ({ page }) => {
    const id = await open(page, 'gig-adjust');
    await gate(page, (p) => {
        if (p?.awaiting?.seat === 1 && p.awaiting.kind === 'choose_targets') {
            return '01-en-attente-de-l-adversaire';
        }

        return p?.step?.kind === 'answer' && p.step.seat === 1 ? '02-la-place-de-la-carte-choisie' : null;
    });
    const board = await goto(page, id);
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    await board.locator('[data-adjust-step="1"]').click();
    await board.locator('[data-adjust-ok]').click();
    // La partie avance seule jusqu'à la React Step posée au joueur : la fenêtre revient pour elle.
    await expect(board.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'react', READ);
    const seen = await readSteps(page, id);

    const asked = seen.steps.filter((one) => one.awaiting?.seat === 1 && one.awaiting.kind === 'choose_targets');
    expect(asked.length, 'le choix du CPU est peint').toBeGreaterThan(0);
    for (const one of asked) {
        expectWaiting(seen, one, one.awaiting.label);
        // L'effet annoncé : sa carte source et le texte servi de l'instruction ; l'effet en cours est le sien.
        expect(one.source).toBe(`Augmented Negotiators · ${one.awaiting.effect.text}`);
        expect(one.awaiting.effect.text).toBe('a Rival discards 1');
        expect(one.nowName).toBe('Augmented Negotiators');
        expect(one.now).toBe('p1');
    }

    const answer = seen.steps.find((one) => one.step?.kind === 'answer' && one.step.seat === 1
        && one.step.request === 'choose_targets');
    expect(answer, 'la réponse du CPU est peinte').toBeTruthy();
    expect(answer.step.chosen).toEqual(['s1-hand-02']);
    expect(answer.modal).not.toBe('react');
    // La carte choisie est dans SA main : nommée par le nom servi, sa zone et son siège (E9/5.42), jamais par sa place
    // ni par une identité que le siège 0 ne voit pas.
    const [hand] = answer.step.chosenNames;
    expect(hand).toMatch(/^Carte cachée de la main de /);
    expect(answer.chosen).toBe(`Augmented Negotiators · choix de l'adversaire : ${hand}`);
    expect(answer.chosen).not.toContain('s1-hand-02');
    const before = (await served(page, id, answer.seq)).state.seats[1].zones.hand
        .find((card) => card.id === 's1-m04');
    expect(before?.card, 'la carte défaussée existe dans l\'état brut').toBeTruthy();
    expect(answer.html).not.toContain(before.card);
    expect(seen.targets.filter((one) => one.seq === answer.seq), 'aucune marque sur la main cachée').toEqual([]);
    expect(seen.rests.some((rest) => rest.seq === answer.seq && rest.ms > 0)).toBe(true);
    // Le pas d'après n'écrit plus la ligne : elle ne vit qu'à son rang.
    const after = seen.steps.find((one) => one.seq > answer.seq);
    expect(after.chosen).toBeNull();

    // L'état suivant est celui que la partie enregistrée attend : la carte au trash du CPU, la React Step au joueur.
    const end = (await served(page, id)).projection;
    expect(end.awaiting).toMatchObject({ seat: 0, kind: 'react' });
    expect(end.state.seats[1].zones.trash.map((card) => card.id)).toContain('s1-m04');
    await capture(page, FOLDER, '03-la-react-step-apres-le-choix');
});

/** Le nom imprimé de Dexter DeShawn, tel que la projection le sert à ce rang. */
const dexter = (one) => one.cards['dexter-deshawn-one-last-chance'].name;

test('search-reveal puis le tour du CPU : Dexter DeShawn, son effet, son Gig choisi marqué, son nombre', async ({ page }) => {
    const id = await open(page, 'search-reveal');
    // La réponse enregistrée au point, envoyée avant d'ouvrir la page : le scénario commence au tour 5 du joueur.
    const start = await served(page, id);
    const sent = await page.request.post(`/api/sessions/${id}/action`,
        { data: { seq: start.sequence, actionId: 'choose_targets:s0-m01,s0-m22,s0-m05' } });
    expect(sent.status()).toBe(200);
    await gate(page, (p) => {
        if (p?.awaiting?.seat === 1 && p.awaiting.kind === 'choose_targets') {
            return '04-l-effet-de-l-adversaire-en-attente';
        }

        return p?.step?.kind === 'answer' && p.step.request === 'choose_targets' && p.step.seat === 1
            ? '05-le-gig-choisi-marque' : null;
    });
    const board = await goto(page, id);
    await expect.poll(async () => (await served(page, id)).projection.awaiting?.kind, READ).toBe('main_phase');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.locator('body').click({ position: { x: 2, y: 2 } });
    await page.keyboard.press('Space');
    await expect(board.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'react', TURN);
    const seen = await readSteps(page, id);

    const asked = seen.steps.filter((one) => one.awaiting?.seat === 1
        && ['choose_targets', 'choose_number'].includes(one.awaiting.kind));
    expect(asked.map((one) => one.awaiting.kind)).toEqual(['choose_targets', 'choose_number']);
    for (const one of asked) {
        expectWaiting(seen, one, one.awaiting.label);
        expect(one.awaiting.effect.card).toBe('dexter-deshawn-one-last-chance');
        expect(one.source).toBe(`${dexter(one)} · ${one.awaiting.effect.text}`);
        // L'effet en cours est celui de l'adversaire.
        expect(one.now).toBe('p2');
    }

    // La source de l'effet de l'adversaire s'illumine pendant la lecture, au pas qui l'ouvre.
    const opened = seen.steps.find((one) => one.effects?.resolving?.card === 'dexter-deshawn-one-last-chance');
    expect(opened, 'l\'effet de Dexter DeShawn se résout').toBeTruthy();
    expect(seen.rings.some((ring) => ring.seq === opened.seq), 'la source s\'illumine à son pas').toBe(true);

    const answers = seen.steps.filter((one) => one.step?.kind === 'answer' && one.step.seat === 1
        && ['choose_targets', 'choose_number'].includes(one.step.request));
    expect(answers.map((one) => one.step.chosen)).toEqual([['s1-d4'], ['n1']]);
    const [gig, number] = answers;
    const die = (await served(page, id, gig.seq)).projection.board.seats[1].dice.gig.find((one) => one.id === 's1-d4');
    expect(gig.chosen).toBe(`${dexter(gig)} · choix de l'adversaire : d4 · ${die.value} · Rival Gigs`);
    expect(seen.targets.filter((one) => one.seq === gig.seq).map((one) => one.die)).toEqual(['s1-d4']);
    // E9/5.42 : le nombre par son écart signé, servi, jamais `n1`.
    expect(number.step.chosenNames).toEqual(['+1']);
    expect(number.chosen).toBe(`${dexter(number)} · choix de l'adversaire : +1`);
    for (const one of [gig, number]) {
        expect(one.modal).not.toBe('react');
        expect(seen.rests.some((rest) => rest.seq === one.seq && rest.ms > 0)).toBe(true);
    }

    const end = (await served(page, id)).projection;
    expect(end.awaiting).toMatchObject({ seat: 0, kind: 'react' });
});
