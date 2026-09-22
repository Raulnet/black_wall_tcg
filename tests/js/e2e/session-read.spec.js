/*
 * LIRE LA PARTIE, ET Y REVENIR — la tranche 8 de la task-19 dans un vrai navigateur.
 *
 * Quatre lecteurs et un seul geste d'écriture, et c'est exactement le découpage des quatre tests
 * d'ici : la surimpression de la Chain, le tiroir du Trash, le tiroir de journal, et le retour
 * arrière.
 *
 * <a id="deux-plateaux"></a>
 * ## Deux plateaux, pour deux raisons opposées
 *
 * Les deux premiers **reprennent** le plateau pré-monté `cible-attendue` (task-22) : ils ont besoin
 * d'une Chain non vide et d'un Trash garni, ce qui coûte une partie entière — `make db-e2e` la joue
 * une fois pour tout le monde. Rien n'y est compté en dur : un plateau pré-monté sert plusieurs
 * passages, donc le premier laisse la partie plus loin et le suivant y **revient** (`_game.js`
 * `#agir-depuis-un-etat`).
 *
 * Les deux derniers **montent leur partie**, et ce n'est pas un choix de confort : le journal a
 * besoin d'un siège CPU dont le deck porte un **playbook dérivé** — c'est le cas de
 * `Zed Champion Deck` et pas de `Garen Proving Grounds`, que `cible-attendue` fait jouer —, et le
 * retour arrière a besoin d'écrire, ce qu'un plateau partagé ne doit pas subir d'un parcours de
 * lecture.
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 * L'inversion de la pile, la comparaison de versions et le vocabulaire des points de reprise sont
 * éprouvés sans lui (`make js-test`). Ce qui n'a de sens qu'ici touche au DOM et au serveur en même
 * temps :
 *
 *  - **le voile est montré ET ne prend aucun clic** — la 5.3 l'avait laissé masqué pour cette
 *    seconde raison, et le correctif est une propriété de CSS, pas un `if` ;
 *  - **la case cliquée dit le SIÈGE** — un tiroir pour deux défausses, et l'erreur qu'on cherche
 *    (montrer celle d'en face) ne se voit qu'en ouvrant les deux ;
 *  - **le journal imprime les identifiants du moteur**, et une ligne refusée se distingue — c'est
 *    ce pour quoi cette table existe (`.agent/database.md`) ;
 *  - **le retour arrière rend les MÊMES tirages** : c'est la propriété qui rend l'outil utile
 *    plutôt que curieux, et elle ne se constate qu'en rejouant.
 */

import { expect, test } from '@playwright/test';

import {
    ERROR_TOAST,
    SLOW_DECK,
    journalOf,
    openAndKeep,
    projectionOf,
    resumeStaged,
    settle,
    startGame,
} from './_game.js';

const SHOTS = 'var/e2e';

/** L'état que `tests/js/e2e/scenarios/cible-attendue.json` nomme — une Chain non vide. */
const CHAIN_STATE = 'cible-attendue';

/**
 * **1. La surimpression de la Chain** — §12.13, enfin consommée en entier.
 *
 * <a id="deux-items"></a>
 * **DÉCOUVERTE DE LA TRANCHE, et elle vaut le parcours** : l'état `cible-attendue` tenait **deux**
 * items — le sort `Falling Comet` (Pending, sa cible reste à désigner) et une **capacité
 * déclenchée** posée par-dessus (`ogs-021-024`, `kind: ability`). Jusqu'à la tranche 8, l'écran n'en
 * montrait qu'un : `cardItems()` filtrait par sorte, donc la surimpression **mentait sur la hauteur
 * de la pile**. Personne ne l'avait vu parce que rien ne l'affichait.
 *
 * <a id="la-pile-a-perdu-son-plateau"></a>
 * **⚠️ ET CE PLATEAU N'EN TIENT PLUS QU'UN depuis la task-86 (2026-09-06)**, mesuré et non deviné :
 * les capacités RETARDÉES (390) rendent `Confront` jouable, le siège CPU pose une unité de plus, et
 * la déclenchée du Legend part **après** que le sort a résolu (séquence 148) au lieu de s'empiler
 * dessus (séquence 144). **Aucun état pré-monté du dossier ne tient plus une pile mixte** — les
 * seules piles à deux qui subsistent (`attaque-cible`, séquences **186-190** depuis la task-128 —
 * une fenêtre et non plus deux) sont deux CAPACITÉS, donc sans aucune face à dessiner.
 *
 * Le parcours garde donc tout ce que §12.13 promet sur la pile SERVIE — l'inversion, les ordinaux,
 * le compte de faces, le voile — et ce qu'il ne peut plus éprouver est **la ligne sans face**, ce
 * qui est une remontée nommée (`src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau`) et non une
 * assertion retirée en silence. Ce qui la rendrait est un scénario pré-monté qui empile
 * délibérément un sort et une déclenchée.
 */
test('§12.13 — la surimpression dit ce qui résout, et dans quel sens', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, CHAIN_STATE);
    const projection = await projectionOf(page, sessionId);

    // Le compte vient de la PROJECTION, jamais d'une valeur en dur : c'est précisément ce qu'un
    // compte figé aurait caché (`#deux-items`).
    const served = projection.chain.items;
    expect(served.length, 'l’état « cible-attendue » doit tenir une Chain non vide').toBeGreaterThan(0);

    const chain = page.locator('[data-chain]');
    await expect(chain).toBeVisible();

    // La TÊTE : l'ordre de résolution s'ÉCRIT. §12.13 refuse la flèche seule — elle se lit aussi
    // bien « A puis B » que « B nourrit A », et la 340.1 n'a qu'une réponse.
    await expect(chain.locator('.rb-chain__head')).toBeVisible();
    await expect(chain.locator('.rb-chain__order')).toHaveText('résout du haut');

    // **La pile ENTIÈRE**, capacité comprise — c'est ce que la tranche ajoute.
    await expect(chain.locator('.rb-chain__item')).toHaveCount(served.length);

    // L'ORDRE AFFICHÉ est inversé (340.1 résout du plus récent) et l'ORDINAL suit l'ordre SERVI :
    // le sommet porte le plus grand numéro, parce que le numéro dit où l'item est sur la Chain.
    const ordinals = served.map((_, index) => String(served.length - index));
    expect(await chain.locator('.rb-chain__ord').allTextContents()).toEqual(ordinals);
    await expect(chain.locator('.rb-chain__item').first()).toHaveClass(/is-next/);

    // Une CAPACITÉ (400) n'a pas de face : aucune carte ne quitte sa zone pour elle. Le compte de
    // faces suit donc les items qui en portent une, et c'est ce qui distingue « rendue » de
    // « dessinée ». La pile mixte, elle, n'a plus de plateau (`#la-pile-a-perdu-son-plateau`).
    const withCards = served.filter((item) => item.card !== null).length;
    await expect(chain.locator('.rb-bd__face')).toHaveCount(withCards);

    // **LE NOM D'UNE CAPACITÉ** — la quatrième remontée de la tranche 8, payée le 2026-08-25. Une
    // capacité porte `card: null` (aucune carte ne quitte sa zone, 400) et sa ligne écrivait la
    // SORTE dans le `.rb-chain__name` que §12.13 remplit d'un nom ; `items[].source` sert la carte
    // qui la porte, décrite par le serveur (`RiftboundChainView` `#source`). Le plateau ne l'offre
    // plus, donc l'assertion suit ce qui est servi plutôt que d'affirmer une pile qui n'existe pas.
    const ability = served.find((entry) => entry.kind === 'ability');

    if (ability !== undefined) {
        expect(ability.source?.name, 'la capacité est nommée par sa source').toBeTruthy();
        // `ogs-021-024` est une Legend, donc en Legend Zone (107.4) — le siège n'est pas le sujet.
        expect(ability.source.location).toMatch(/^legend_zone:[01]$/);
        expect(await chain.locator('.rb-chain__name').allTextContents()).toContain(ability.source.name);
    }

    // **CE QUE LA CIBLE VA SUBIR** — la remontée que la tranche 7a avait laissée ouverte
    // (`src/Plugin/Riftbound/.agent/plateau.md#cibler-au-clic`). La carte résolvante est nommée dans la surimpression,
    // et c'est elle qui le dit ; la ligne d'attente, elle, ne porte que le rang.
    const card = served.find((item) => item.card !== null);
    await expect(chain).toContainText(card.card.name);

    // Le MOT suit le statut SERVI et jamais une déduction (UX §38).
    await expect(chain.locator('.rb-chain__state')).toHaveCount(served.length);
    await expect(chain.locator('.rb-chain__state').last()).toContainText('EN ATTENTE');

    // Le VOILE, et les DEUX moitiés du correctif : il est montré, et il ne prend aucun clic. La 5.3
    // l'avait refusé pour la seconde raison — un paiement (444) demande de taper des runes qui sont
    // dessous (`rb-bd-chain.css` 4.a).
    const veil = page.locator('[data-chain-veil]');
    await expect(veil).toBeVisible();
    expect(await veil.evaluate((node) => getComputedStyle(node).pointerEvents)).toBe('none');

    // Et la surimpression reste LISIBLE sous son propre voile : une Chain non vide ferme l'état
    // (354.1, 331.1), donc la section 29 atténue le plateau — ce que le voile désigne ne peut pas
    // être la chose la moins visible de l'écran (`rb-bd-chain.css` 4.b).
    await expect(page.locator('#board')).toHaveAttribute('data-state', /closed$/);
    const opacity = await chain.locator('.rb-bd__face').first()
        .evaluate((node) => getComputedStyle(node).opacity);
    expect(Number(opacity)).toBe(1);

    await page.screenshot({ path: `${SHOTS}/chain-overlay.png` });
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/**
 * **2. Le tiroir du Trash** — 108.2.d, un tiroir pour deux sièges.
 *
 * Le défaut qu'on cherche est celui qu'une seule ouverture ne verrait pas : montrer la défausse
 * d'en face. Il ne se produit que si la correspondance côté → siège est écrite à l'envers, et il
 * est invisible tant qu'on n'ouvre que celle du bas — d'où les deux.
 */
test('108.2.d — la case cliquée dit QUELLE défausse, et son contenu vient de la projection', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, CHAIN_STATE);
    const projection = await projectionOf(page, sessionId);

    const drawer = page.locator('#trash');
    const seats = [
        { side: 'p1', index: 0 },
        { side: 'p2', index: 1 },
    ];

    for (const seat of seats) {
        await page.locator(`[data-pile="trash"][data-side="${seat.side}"]`).click();
        await expect(drawer).toBeVisible();

        // Le titre nomme le siège : un tiroir qui dirait « Trash » sans dire lequel ferait lire la
        // défausse d'en face comme la sienne.
        const projected = projection.seats.find((row) => row.index === seat.index);
        await expect(drawer.locator('[data-trash-title]')).toContainText(projected.name);

        // Le compte est celui de la projection — jamais une valeur en dur : un passage précédent a
        // pu jouer, et le Trash de ce plateau bouge avec les sorts résolus (359.3.d).
        await expect(drawer.locator('.rb-trash__item')).toHaveCount(projected.trash.length);

        if (projected.trash.length > 0) {
            // Le nom vient du SERVEUR, qui a lu le corpus : le navigateur n'assemble pas un nom de
            // carte. Et la carte du DESSUS est en tête — la même inversion que la case du plateau,
            // qui montre celle-là (`board.js topOf()`).
            const top = projected.trash[projected.trash.length - 1];
            await expect(drawer.locator('.rb-trash__item').first()).toContainText(top.name);
        }

        await drawer.locator('.btn-close').click();
        await expect(drawer).toBeHidden();
    }

    await page.screenshot({ path: `${SHOTS}/trash-drawer.png` });
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/**
 * **3. Le tiroir de journal** — ce qui a décidé, et par quoi.
 *
 * Il monte sa partie parce qu'il lui faut deux choses que `cible-attendue` n'a pas : un siège CPU
 * dont le deck porte un **playbook dérivé** (`Zed Champion Deck` en a un, `Garen Proving Grounds`
 * non), et un **refus** consigné — qu'on provoque en postant une action que la règle n'offre pas.
 */
test('le journal IMPRIME les identifiants, distingue un refus, et dit la version du plan', async ({ page }) => {
    const sessionId = await startGame(page, {
        label: 'journal',
        seed: 8801,
        controllers: ['human', 'cpu'],
        decks: ['Lux Proving Grounds', SLOW_DECK],
    });

    await openAndKeep(page, sessionId);

    // Un REFUS, provoqué exprès : une action que la règle n'offre pas. C'est ce pour quoi cette
    // table existe — « un siège qui butte trois fois sur la même règle est un défaut d'interface,
    // et rien ne le disait » (`.agent/database.md`). Il passe par la route et non par un geste
    // d'écran, parce qu'aucun geste ne permet d'envoyer une action inoffrable, ce qui est le point.
    const before = await projectionOf(page, sessionId);
    const refusal = await page.request.post(`/api/sessions/${sessionId}/action`, {
        data: { seq: before.seq, actionId: 'play:p0:pas-une-carte:0' },
    });
    expect(refusal.status(), await refusal.text()).toBe(422);

    await page.locator('[data-bs-toggle="offcanvas"][data-bs-target="#journal"]').click();

    const drawer = page.locator('#journal');
    await expect(drawer).toBeVisible();

    const rows = await journalOf(page, sessionId);
    const lines = drawer.locator('[data-journal] .rb-diag');
    await expect(lines).toHaveCount(rows.length);

    // Les identifiants sont IMPRIMÉS, jamais traduits : c'est la doctrine d'`unplayable`, et c'est
    // ce qui garde `session_decisions`, `riftbound:effects:coverage` et l'écran d'accord sur le
    // même mot.
    const mulligan = rows.find((row) => row.kind === 'mulligan' && row.seat === 1);
    expect(mulligan, 'le siège CPU doit avoir accompli sa 117').toBeTruthy();
    await expect(drawer.locator('[data-journal]')).toContainText('mulligan');
    await expect(drawer.locator('[data-journal]')).toContainText(mulligan.decidedBy);

    // La ligne REFUSÉE se distingue — `.rb-diag--error` est du thème (§15.8), et le code fermé du
    // moteur est écrit à côté de la phrase de la règle.
    const refused = rows.filter((row) => row.outcome === 'refused');
    expect(refused, 'le refus doit être consigné').toHaveLength(1);
    await expect(drawer.locator('[data-journal] .rb-diag--error')).toHaveCount(1);
    await expect(drawer.locator('[data-journal] .rb-diag--error')).toContainText(refused[0].refusedCode);

    // **Le temps 3 du cycle du plan** — la version consignée contre celle que le dépôt dérive. Les
    // deux sont SERVIES, et le tiroir compare deux chaînes (`journal.js` `#la-derive-du-plan`).
    expect(mulligan.detail.plan, 'le playbook de Zed Champion Deck doit avoir décidé').toBeTruthy();
    const seat = (await projectionOf(page, sessionId)).seats.find((row) => row.index === 1);
    expect(seat.plan.slug).toBe(mulligan.detail.plan.slug);
    await expect(drawer.locator('[data-journal]')).toContainText(`plan ${mulligan.detail.plan.slug}`);
    // Rien n'a dérivé : le playbook du dépôt est bien celui qui a joué, donc AUCUN avertissement.
    await expect(drawer.locator('[data-journal]')).not.toContainText('n’en dérive plus');

    await page.screenshot({ path: `${SHOTS}/journal-drawer.png` });
});

/**
 * **4. Le retour arrière** — il n'efface rien, il ajoute, et les tirages reviennent.
 *
 * La dernière assertion est celle qui compte : rejouer après un retour redonne les **mêmes**
 * tirages, parce que `randomizerFor()` dérive son flux de `(graine, opération, occurrence)` et que
 * le compteur voyage *dans* le payload. C'est ce qui rend l'outil utile plutôt que curieux — un
 * retour qui redistribuerait les cartes ne servirait qu'à observer un autre défaut.
 *
 * Il porte aussi, depuis le 2026-08-25, une assertion qui n'a rien à voir avec la reprise : **`Échap`
 * referme la modale**. Elle est ici parce que c'est ici que la modale s'ouvre, et elle manquait parce
 * que ce parcours ne la fermait qu'au bouton — c'est précisément ce trou qui avait laissé le défaut
 * du `fade` vivre un jour de plus après avoir été mesuré (`play.html.twig`, bloc de la modale).
 */
test('le retour arrière reprend un tour, n’efface rien, et redonne les mêmes tirages', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'rollback', seed: 8802, controllers: ['cpu', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    // On avance de quelques tours pour qu'il y ait des points de reprise : la route les dérive du
    // premier état de chaque tour, l'état courant exclu.
    const resume = page.locator('[data-resume]');
    for (let i = 0; i < 3 && await resume.count() > 0; i++) {
        await resume.click();
        await settle(page);
    }

    const beforeRewind = await projectionOf(page, sessionId);

    // Le bouton s'allume tout seul, une fois — il est servi ÉTEINT par le gabarit, et c'est le
    // sondage de `rollback.js` qui l'ouvre (`#une-fois-allume`).
    const open = page.locator('[data-rollback-open]');
    await expect(open).toBeEnabled();
    await open.click();

    const modal = page.locator('#rollback-modal');
    await expect(modal).toBeVisible();
    // La modale dit CE QUI VA SE PASSER, y compris la moitié qui rassure.
    await expect(modal).toContainText('Rien n\'est supprimé');

    // **`Échap` la referme**, et cette assertion a été écrite APRÈS le défaut qu'elle tient
    // (2026-08-25). Ce parcours ne fermait la modale qu'au bouton « Reprendre ici », donc il n'avait
    // jamais vu que le clavier n'y arrivait pas : écrite avec `fade`, Bootstrap ne finissait jamais
    // son ouverture sur cette page (`preview.js` `#louverture-doit-finir`), et elle restait visible.
    // Elle s'écrit sans `fade` depuis, comme `#help-modal` — remettre la classe fait rougir ici.
    await page.keyboard.press('Escape');
    await expect(modal).toBeHidden();

    // Et elle se ROUVRE : la liste se relit à chaque ouverture (`rollback.js`
    // `#la-liste-a-louverture`), donc refermer au clavier ne coûte pas le geste qui suit.
    await open.click();
    await expect(modal).toBeVisible();

    const points = modal.locator('.rb-rollback__item');
    await expect(points.first()).toBeVisible();

    // Le premier point est le plus ancien : c'est le montage, et sa reprise ramène la session en
    // `setup` (`rewind_to_setup`). On vise donc le DEUXIÈME quand il existe, pour rester dans une
    // partie en cours — et le parcours reste vrai si la liste n'en porte qu'un.
    const chosen = (await points.count()) > 1 ? points.nth(1) : points.first();
    const target = Number(await chosen.locator('input').inputValue());

    // COMMIT : la confirmation est le bouton de la modale, et il ne s'allume qu'après un choix
    // (SELECT / COMMIT, UX §95).
    const confirm = modal.locator('[data-rollback-confirm]');
    await expect(confirm).toBeDisabled();
    await chosen.click();
    await expect(confirm).toBeEnabled();
    await confirm.click();

    await expect(modal).toBeHidden();
    await settle(page);

    const afterRewind = await projectionOf(page, sessionId);

    // **Il AJOUTE** : le rang MONTE, il ne redescend pas. C'est la décision task-08 (« ne rien
    // élaguer ») rendue littéralement — un 28e état dont le contenu est la copie du quatrième.
    const copySeq = beforeRewind.seq + 1;
    expect(afterRewind.seq).toBeGreaterThanOrEqual(copySeq);

    // Et les pas « annulés » restent lisibles : `?sequence=N` les sert encore, ce qui est la moitié
    // que le journal cite — les décisions qu'il consigne continuent de pointer sur des états qui
    // existent.
    const old = await page.request.get(`/api/sessions/${sessionId}/state?sequence=${beforeRewind.seq}`);
    expect(old.status()).toBe(200);

    // **L'état écrit EST la copie de l'état visé**, au byte près. C'est la propriété que tout le
    // reste suppose, et elle se lit sur le snapshot BRUT plutôt que sur la projection : celle-ci
    // masque par siège, donc deux payloads identiques y seraient une preuve plus faible.
    expect(await stateOf(page, sessionId, copySeq)).toEqual(await stateOf(page, sessionId, target));

    // **ET LE RE-DÉROULÉ REDONNE LES MÊMES TIRAGES.** La partie est CPU contre CPU, donc la boucle
    // vient de rejouer les mêmes pas depuis l'état repris : chaque état d'après la copie doit être
    // celui qui suivait la cible la première fois. `randomizerFor()` dérive son flux de
    // `(graine, opération, occurrence)` et le compteur voyage DANS le payload — c'est ce qui rend
    // l'outil utile plutôt que curieux.
    //
    // Les rangs comparés sont bornés par ce que les DEUX côtés portent : le premier passage s'est
    // arrêté à `beforeRewind.seq`, le second à `afterRewind.seq`, et rien n'est compté en dur.
    let compared = 0;
    for (let offset = 1; offset <= 3; offset++) {
        if (target + offset >= copySeq || copySeq + offset > afterRewind.seq) {
            break;
        }

        expect(
            await stateOf(page, sessionId, copySeq + offset),
            `le pas ${offset} après la reprise devrait rejouer celui d’avant`,
        ).toEqual(await stateOf(page, sessionId, target + offset));
        compared++;
    }

    expect(compared, 'le re-déroulé doit avoir rejoué au moins un pas').toBeGreaterThan(0);

    await page.screenshot({ path: `${SHOTS}/rollback.png` });
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/** Le snapshot BRUT d'un rang, ou du dernier état — servi à côté de la projection (task-09). */
async function stateOf(page, sessionId, sequence = null) {
    const suffix = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${sessionId}/state${suffix}`);
    expect(response.status(), await response.text()).toBe(200);

    return (await response.json()).data.state;
}
