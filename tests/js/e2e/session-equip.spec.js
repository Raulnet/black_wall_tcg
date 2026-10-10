/*
 * UN GEAR SE JOUE ET S'ÉQUIPE (149, 359.2.d, 818) — dans un vrai navigateur, pour la PREMIÈRE
 * fois, et c'est la recette de la task-38.
 *
 * <a id="la-moitie-que-la-32-navait-pas-pu-monter"></a>
 * ## Ce parcours a été demandé par la task-32 et refusé, en nommant son mur
 *
 * > **Il n'y a PAS de parcours navigateur en face, et c'est mesuré** : un Gear n'est pas jouable
 * > depuis une main (351.1 — `RiftboundPlayableCards::kindOf()` ne classe que `unit` et `spell`),
 * > donc aucune suite de gestes réels ne pose un Equipment sur le Board, donc aucun plateau
 * > pré-monté ne peut en porter un. […] ce qui le débloquerait est une **classification**, pas une
 * > ligne de code. (`GameSessionEquipTest` `#le-mur-est-tombe`)
 *
 * C'était exact sur les deux points. La classification est écrite — la 337.2 met le Gear dans la
 * même phrase que l'unité, la 359.2.d dit où il arrive —, donc le plateau `equipement-offert` est
 * montable, et il l'est par des **gestes réels** : trois tours passés, quatre runes tapées, une
 * unité posée au tour 4, la main rendue, et le gear encore en main au tour 5 (118 pas).
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 * Le cycle d'équipement est éprouvé sur le chemin HTTP par `GameSessionEquipTest`, pas à pas,
 * depuis un plateau monté à la main. Ce qui n'a de sens qu'ici est l'enchaînement **des deux
 * moitiés dans le même écran** :
 *
 *  - **un Gear se lâche à la Base** et entre PRÊT (149.1, 359.2.d), là où une unité lâchée au même
 *    endroit entre épuisée — deux cartes, un geste, deux alinéas de la même règle ;
 *  - **le gear posé porte aussitôt son `[Equip]`** dans le menu contextuel, sans qu'une ligne de JS
 *    ait été écrite pour lui : `gestures` est une projection de l'offre, et l'offre le contient
 *    depuis la task-30 (`.agent/mesures.md#equip-zero-ligne`) ;
 *  - **la Might servie MONTE** quand l'attache se pose (137.3), et `data-attachments` apparaît sur
 *    l'unité — le quatrième état de la remontée `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`, dont c'est le
 *    premier plateau porteur.
 *
 * <a id="pas-de-vrai-glisse-partout"></a>
 * Même partage que les quatre glissés précédents : on **dispatche** les événements pour regarder
 * les marques, et on emploie un vrai `dragTo()` pour le geste qui compte.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/equipement-offert.json` nomme. */
const EQUIP_STATE = 'equipement-offert';

/** `B.F. Sword` — 4 Energy Order, `[Equip] :rb_rune_order:`, `mightBonus` 3 (le plus gros du corpus). */
const SWORD = 'sfd-161-221';

/** `Laurent Duelist` — 4 Energy Order, Might 3, l'unité amie que le tour 4 a posée. */
const DUELIST = 'p0:sfd-156-221:0';

/**
 * `Warmog's Armor` — un Gear **jouable dont le `[Equip]` est FERMÉ**, et c'est le contre-témoin.
 *
 * Son Effect Text « *When I conquer, buff me* » n'est pas honoré (136.2.b — attacher réveillerait
 * un texte que rien n'applique), donc elle fait partie des 29 Equipment sur 40 que la tranche 3 de
 * la task-30 a privés de leur activation. Elle prouve ici que « jouer un Gear » et « équiper un
 * Gear » sont deux permissions distinctes, ce qu'un parcours à une seule carte laisserait croire
 * confondues.
 */
const ARMOR = 'sfd-108-221';

/** `Order Rune` — la seule couleur qui paie le `[Equip]` de `B.F. Sword` (164.2.b, 163.2). */
const ORDER_RUNE = 'ven-r06';

test('149.1 / 359.2.d — un Gear lâché à la Base entre PRÊT', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, EQUIP_STATE);

    const before = await projectionOf(page, sessionId);
    expect(before.awaiting.kind, '411.1 — la Main Phase du siège tenu').toBe('discretionary');

    // Le gear est en main, offert, et le serveur nomme déjà sa destination (149.2).
    const sword = handOffer(before, SWORD);
    expect(sword.unplayable, '351.1 / 337.2 — un Gear est enfin une sorte de Chain Item').toBeNull();
    expect(sword.gestures).toContainEqual({
        kind: 'play',
        rule: '353',
        unavailable: null,
        destination: 'base',
    });

    // Le vrai geste (`#pas-de-vrai-glisse-partout`).
    await handCard(page, sword.instanceId).dragTo(baseSlot(page), {
        timeout: 15_000,
    });
    await settle(page);

    const after = await projectionOf(page, sessionId);
    const posed = permanent(after, SWORD);

    expect(posed, '359.2.d — il entre à la Base du joueur').not.toBeUndefined();
    expect(posed.exhausted, '149.1 — et il entre PRÊT, là où une unité entre épuisée').toBe(false);

    // Le témoin, sur le même plateau : l'unité posée au tour 4 est entrée épuisée (359.2.c) et
    // c'est la 415.3.a qui l'a redressée au tour suivant. Les deux alinéas ne disent pas la même
    // chose, et c'est ce que ce couple d'assertions tient.
    expect(permanent(after, 'sfd-156-221').exhausted).toBe(false);

    // 337.2 — un Gear résout dès sa finalisation : aucune fenêtre ne s'est ouverte.
    expect(after.chain.items, '337.2 — pas de fenêtre de Reactions pour un permanent').toHaveLength(0);
    expect(after.awaiting.kind, 'le pas est fini, la Main Phase continue').toBe('discretionary');

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('818.1 — le gear posé porte son [Equip] dans le menu, et l’Armor ne le porte pas', async ({
    page,
}) => {
    const { sessionId } = await resumeStaged(page, EQUIP_STATE);
    await poseTheSword(page, sessionId);

    const projection = await projectionOf(page, sessionId);

    // La donnée d'abord — c'est elle qui décide, l'écran ne fait que la dessiner.
    expect(permanent(projection, SWORD).gestures).toContainEqual({
        kind: 'activate',
        rule: '377',
        unavailable: null,
        abilityIndex: 0,
    });

    // Puis l'écran : le menu contextuel n'a pas une ligne pour l'équipement (task-32).
    await baseCard(page, permanent(projection, SWORD).instanceId).click({ button: 'right' });
    const menu = page.locator('[data-context-menu]');
    await expect(menu.locator('[data-menu-kind="activate"]')).toHaveText('Activer');
    await expect(menu.locator('[data-menu-kind="activate"]')).toHaveAttribute('title', 'Règle 377');
    await page.keyboard.press('Escape');

    // **Le contre-témoin** : `Warmog's Armor` est un Gear jouable dont le `[Equip]` est fermé
    // (136.2.b, task-30 tranche 3). Elle n'a donc qu'un geste, et c'est « Jouer ».
    const armor = handOffer(projection, ARMOR);
    expect(armor.unplayable, 'elle se JOUE — la 149.2 ne dépend d’aucun Effect Text').toBeNull();
    expect(
        armor.gestures.map((gesture) => gesture.kind),
        '« jouer un Gear » et « équiper un Gear » sont deux permissions',
    ).toEqual(['play']);

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('818.1.b — équiper attache le gear et fait MONTER la Might servie', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, EQUIP_STATE);
    await poseTheSword(page, sessionId);

    const before = await projectionOf(page, sessionId);
    const sword = permanent(before, SWORD);
    const printed = permanent(before, 'sfd-156-221').might;

    expect(permanent(before, 'sfd-156-221').attachments, 'rien n’est encore attaché').toEqual([]);
    await expect(baseCard(page, DUELIST)).not.toHaveAttribute('data-attachments', /./);

    // 377 — l'activation, par le menu contextuel : la seconde porte de la task-32.
    await baseCard(page, sword.instanceId).click({ button: 'right' });
    await page.locator('[data-context-menu] [data-menu-kind="activate"]').click();
    await settle(page);

    // <a id="une-seule-cible-nest-pas-une-decision"></a>
    // **818.1.b.1 demande une cible et l'écran n'en voit AUCUNE — et c'est la règle.** La 355.10.d.2
    // dit qu'une cible unique reste une cible mais n'est pas un choix, donc le moteur la pose **sans
    // insérer de pas** (même arbitrage que la 444 quand le pool couvre). Sur ce plateau l'unité
    // amie est seule, donc l'activation passe directement au coût.
    //
    // Ce parcours ne l'avait pas prévu — il attendait `target` — et c'est le renseignement : le
    // cycle que `GameSessionEquipTest` déroule en quatre pas en fait **trois** ici, parce que son
    // plateau monté à la main porte deux unités et celui-ci une seule. La règle est la même ; ce
    // qui change est ce que le plateau offre.
    await awaitTheAwaiting(page, sessionId, 'pay');

    const asking = await projectionOf(page, sessionId);
    expect(
        asking.seats[asking.viewerSeat].permanents.filter((card) => card.might !== null),
        '355.10.d.2 — une seule unité amie, donc aucune question',
    ).toHaveLength(1);

    // 357 — le coût : 1 Power **Order**, que seule une rune recyclée donne (164.2.b).
    expect(asking.awaiting.detail.power, '403.1.a — le reste à payer, lu du texte').toEqual({
        order: 1,
    });
    await recycleAnOrderRune(page, sessionId);
    await awaitTheAttachment(page, sessionId);

    const after = await projectionOf(page, sessionId);
    const bearer = permanent(after, 'sfd-156-221');

    expect(bearer.attachments, '718 — le gear est attaché').toHaveLength(1);
    expect(bearer.attachments[0].cardId).toBe(SWORD);
    expect(bearer.attachments[0].mightBonus, '137 — ce que la carte DONNE').toBe(3);
    expect(bearer.might, '137.3 — la Might servie monte, et l’écran ne la recalcule pas').toBe(
        printed + 3,
    );

    // 434.1.b — l'attaché n'est plus une ligne de la Base : la projection le NICHE sous son porteur.
    expect(permanent(after, SWORD), 'il a quitté la liste des permanents').toBeUndefined();

    // Et l'écran a suivi : `data-attachments` porte le NOMBRE (434.1.b.1 ne le borne pas), sur la
    // Base comme sur une garnison. C'est le premier plateau du dossier à le porter.
    await expect(baseCard(page, DUELIST)).toHaveAttribute('data-attachments', '1');

    // task-177 (⚖️ n°3 et n°1) — l'attaché se DESSINE à côté de son porteur, son Might Bonus écrit, et la
    // Might montée se lit au-dessus de l'imprimée (▲), sans que l'écran l'ait calculée.
    const tab = page.locator(`#board [data-attached-to="${DUELIST}"]`);
    await expect(tab).toHaveCount(1);
    await expect(tab).toHaveAttribute('data-instance-id', bearer.attachments[0].instanceId);
    await expect(tab.locator('.rb-bd__attached-bonus')).toHaveText('+3');
    await expect(baseCard(page, DUELIST).locator('.rb-bd__stat')).toHaveClass(/is-up/);
    await expect(baseCard(page, DUELIST).locator('.rb-bd__stat')).toContainText(String(printed + 3));

    const journal = await journalOf(page, sessionId);
    expect(
        journal.filter((row) => row.actionId === `activate:${sword.instanceId}:0`),
        'le menu a bien envoyé l’activation',
    ).not.toHaveLength(0);

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/**
 * <a id="la-question-de-la-legend-a-ses-boutons"></a>
 * **383.3.a — la question que l'attache ouvre a enfin ses deux gestes** (task-172). Le parcours
 * précédent s'arrêtait sur elle (`#la-chain-vide-a-cesse-detre-le-temoin`) : l'attente `pay` sert
 * `answers` (ADR 0101), le panneau du bandeau en fait deux boutons, et l'identifiant se compose sur
 * l'item Pending de la Chain — aucun n'est servi.
 */
for (const [verb, label] of [
    ['decline', 'Décliner'],
    ['pay', 'Payer'],
]) {
    test(`383.3.a — la question de la Legend se répond au bouton « ${label} »`, async ({ page }) => {
        const { sessionId } = await resumeStaged(page, EQUIP_STATE);
        await poseTheSword(page, sessionId);
        await equipTheSword(page, sessionId);
        await awaitTheAwaiting(page, sessionId, 'pay');

        const asking = await projectionOf(page, sessionId);
        const pending = asking.chain.items.find((item) => item.status === 'pending');
        expect(asking.awaiting.detail.answers, 'ADR 0101 — les verbes offerts, et rien d’autre').toEqual([
            'pay',
            'decline',
        ]);

        const group = page.locator('[data-turn-actions] [data-answers]');
        await expect(group.locator('button')).toHaveText(['Payer', 'Décliner']);
        // Aucun bouton pré-choisi : le focus n'est posé sur aucune réponse.
        await expect(group.locator('button:focus')).toHaveCount(0);

        await group.locator(`[data-answer="basecost:${verb}:${pending.instanceId}"]`).click();

        await expect
            .poll(async () => (await projectionOf(page, sessionId)).awaiting.kind, { timeout: 30_000 })
            .not.toBe('pay');
        await expect(group).toHaveCount(0);

        const journal = await journalOf(page, sessionId);
        const sent = `basecost:${verb}:${pending.instanceId}`;
        expect(
            journal.filter((row) => row.controller === 'human' && row.sequence >= asking.seq && row.actionId === sent),
            'le bouton a envoyé la réponse composée',
        ).toHaveLength(1);
        await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
    });
}

/** L'équipement entier — le menu, la rune recyclée, l'attache —, repris par la question qui suit. */
async function equipTheSword(page, sessionId) {
    const sword = permanent(await projectionOf(page, sessionId), SWORD);

    await baseCard(page, sword.instanceId).click({ button: 'right' });
    await page.locator('[data-context-menu] [data-menu-kind="activate"]').click();
    await settle(page);
    await awaitTheAwaiting(page, sessionId, 'pay');
    await recycleAnOrderRune(page, sessionId);
    await awaitTheAttachment(page, sessionId);
}

/** Le glissé main → Base, factorisé : les deux derniers parcours commencent par lui. */
async function poseTheSword(page, sessionId) {
    const projection = await projectionOf(page, sessionId);
    const sword = handOffer(projection, SWORD);

    await handCard(page, sword.instanceId).dragTo(baseSlot(page), {
        timeout: 15_000,
    });
    await settle(page);

    await expect
        .poll(async () => permanent(await projectionOf(page, sessionId), SWORD) !== undefined, {
            timeout: 30_000,
        })
        .toBe(true);
}

/**
 * **164.2.b — un Power d'un domaine ne vient QUE d'une rune recyclée**, et le `[Equip]` de
 * `B.F. Sword` en demande un d'Order. Le geste est le clic droit de la task-32.
 *
 * <a id="f9-sert-enfin-a-quelque-chose"></a>
 * ## Il faut ranger la main d'abord, et c'est le premier parcours qui l'apprenne
 *
 * La rangée de runes du siège du bas est **sous** l'éventail de la main : mesuré ici par Chromium
 * lui-même, qui a refusé le clic pendant cinq minutes en nommant l'intercepteur — « *`<img
 * alt="sfd-167-221">` from `<div data-hand="p1">` subtree intercepts pointer events* ». Rien de tout
 * ça n'est un défaut : `.rb-bd-hand` est à `pointer-events: none` au repos et ce sont les **cartes**
 * qui le remettent à `auto`, donc une main pleine masque bel et bien ce qu'elle recouvre.
 *
 * **F9 est la réponse écrite** (`src/Plugin/Riftbound/.agent/plateau.md#touches` : « *F9 range les overlays posés sur le
 * cadre* »), et c'est la première fois qu'un parcours s'en sert pour **atteindre un geste** plutôt
 * que pour l'éprouver — `session-skeleton.spec.js` le teste, celui-ci l'emploie. Le renseignement
 * n'est donc pas le raccourci mais ce qu'il vaut : sans lui, un joueur dont la main est pleine ne
 * peut pas recycler la rune que son propre coût lui demande.
 */
async function recycleAnOrderRune(page, sessionId) {
    const projection = await projectionOf(page, sessionId);
    const rune = projection.seats[projection.viewerSeat].runes.find(
        (candidate) =>
            candidate.cardId === ORDER_RUNE &&
            !candidate.exhausted &&
            (candidate.gestures ?? []).some((gesture) => gesture.kind === 'recycle'),
    );

    expect(rune, 'le plateau garde des runes Order prêtes').not.toBeUndefined();

    // `#f9-sert-enfin-a-quelque-chose` — la main recouvre la rangée de runes du siège du bas.
    await page.keyboard.press('F9');
    await expect(page.locator('[data-hand="p1"].is-hidden')).toHaveCount(1);

    await page
        .locator(`[data-runes="p1"] [data-instance-id="${rune.instanceId}"]`)
        .click({ button: 'right' });
    await page.locator('[data-context-menu] [data-menu-kind="recycle"]').click();
    await settle(page);

    // On rend la main : la suite du parcours lit l'écran, et le laisser rangé ferait passer une
    // assertion pour une autre.
    await page.keyboard.press('F9');
    await expect(page.locator('[data-hand="p1"].is-hidden')).toHaveCount(0);
}

/**
 * <a id="un-pas-de-moteur-separe"></a>
 * **`settle()` regarde le bouton du tour, pas le moteur** — la leçon de `session-merchant.spec.js`,
 * et elle vaut ici deux fois : entre l'activation et la question de cible (402), puis entre la
 * cible et le coût (403), il y a des pas de moteur que la projection traverse en disant
 * `awaiting: none`. On attend donc l'attente NOMMÉE plutôt que l'accalmie.
 */
async function awaitTheAwaiting(page, sessionId, kind) {
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.kind, { timeout: 30_000 })
        .toBe(kind);
}

/**
 * La résolution est plusieurs pas après le paiement — finaliser (406), résoudre (340.1) —, donc
 * `settle()` ne suffit pas davantage qu'à l'ouverture. Ce qu'on attend est **l'ATTACHE** (718), et
 * c'est le seul témoin qui dise « la 818.1.b a eu lieu ».
 *
 * <a id="la-chain-vide-a-cesse-detre-le-temoin"></a>
 * ## La Chain vidée disait la même chose et a cessé — MESURÉ (task-133)
 *
 * Ce helper attendait `chain.items.length === 0`, et les deux témoins ont coïncidé tant que
 * l'attache ne réveillait personne. Elle réveille désormais la **Legend du siège tenu** :
 * `Grand Duelist` (`sfd-205-221`, Legend Zone) écoute `became_mighty`, la Might du porteur passe de
 * 3 à 6 avec le `mightBonus` de `B.F. Sword` (137.3) et la 708 en fait une unité *Mighty*, donc sa
 * capacité déclenchée part **dans le même pas** et pose un second item sur la Chain.
 *
 * Cet item-là ne s'en va pas : son coût de base est **optionnel** (« *you may exhaust me to channel
 * 1 rune exhausted* », 383.3.a), donc le moteur ouvre une attente `pay` sur le siège 0 dont les
 * deux seules réponses sont `basecost:pay:` et `basecost:decline:`. Ce parcours attend ce qu'il
 * affirme prouver — l'attache — et laisse la question ouverte ; les deux parcours
 * `#la-question-de-la-legend-a-ses-boutons` y répondent par le panneau du bandeau (task-172).
 */
async function awaitTheAttachment(page, sessionId) {
    await expect
        .poll(
            async () =>
                permanent(await projectionOf(page, sessionId), 'sfd-156-221')?.attachments.length ?? 0,
            { timeout: 60_000 },
        )
        .toBe(1);
}

/** La carte de la main du spectateur qui porte cet identifiant de corpus. */
function handOffer(projection, cardId) {
    return projection.seats[projection.viewerSeat].hand.find((card) => card.cardId === cardId);
}

/** Le permanent de la Base du spectateur qui porte cet identifiant de corpus. */
function permanent(projection, cardId) {
    return projection.seats[projection.viewerSeat].permanents.find((card) => card.cardId === cardId);
}

/** La carte à la Base du spectateur — le siège tenu est en bas, quel que soit son index. */
function baseCard(page, instanceId) {
    return page.locator(`[data-base="p1"] [data-instance-id="${instanceId}"]`);
}

/**
 * La carte d'une instance dans la MAIN du spectateur — bornée à `[data-hand]` pour la raison que
 * `session-discard.spec.js` a mesurée : une carte jouée reste dessinée ailleurs avec le même
 * `data-instance-id`.
 */
function handCard(page, instanceId) {
    return page.locator(`[data-hand="p1"] [data-instance-id="${instanceId}"]`);
}

/**
 * La CASE de la Base du spectateur — le `.rb-bd__slot` qui porte son flux, et non le flux lui-même.
 *
 * C'est ce dernier que `drag.js markTargets()` marque `data-drop` et que le thème sait allumer
 * (`.rb-bd__slot.fx-drop`, section 30). Même locator que `session-drag.spec.js` `baseOf()`, à
 * l'identique : deux façons de viser la même case divergeraient sur exactement le lâcher qui compte.
 */
function baseSlot(page) {
    return page
        .locator('[data-base="p1"]')
        .locator('xpath=ancestor::*[contains(@class,"rb-bd__slot")][1]');
}
