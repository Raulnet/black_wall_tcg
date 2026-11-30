/*
 * L'effet joué à l'écran (one-piece E6/4.12) : un mouvement `effect` (E5/4.19) → l'appel attendu, son temps à lui,
 * pour chaque issue (`executed`, `executed` sans effet, `not_activated`, `skipped`, `null`) et pour les deux sièges ;
 * sa place dans le rang (le `[Jouée]` après l'arrivée, le `[En cas de KO]` avant le départ) ; « en attente » posé au
 * rendu direct comme à l'animation ; « activable · sans effet » lu dans `idle` ; la Demande pendant l'effet adverse.
 *
 * Les rangs sont ceux qu'une partie réelle sert (humain Ace contre CPU Luffy, graine 1, relevés par les routes —
 * fiche 4.12, mesures), réduits à ce qu'on éprouve. Le DOM n'est pas ici : l'e2e `session-onepiece-effect.spec.js` le
 * tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readJournal, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { KNOWN_UNPLAYED, MOVE_KINDS, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { inPlayHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { WINDOWS, cardTextHtml, effectSeatOf, effectShape, idleActions, idleCards, theirEffectAskHtml, voidHtml, waitHtml,
    waitingCards, windowLabel } from '../../../public/js/session-onepiece/board-effect.js';
import { boardText } from '../../../public/js/session-onepiece/board-text.js';

function messages(locale) {
    const file = new URL(`../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.${locale}`
        + '.yaml', import.meta.url);
    const out = {};
    for (const line of readFileSync(file, 'utf8').split('\n')) {
        const match = line.match(/^([a-z_.]+): "(.*)"$/);
        if (match) {
            out[match[1]] = match[2].replace(/\\(["\\])/g, '$1');
        }
    }

    return out;
}

const EN = boardText(messages('en'));
const FR = boardText(messages('fr'));

const card = (id, number) => ({ id, card: number, arrived: 0 });
const effect = (seat, id, window, outcome, extra = {}) => ({ kind: 'effect', seat, card: id, effect: 't0', window,
    outcome, ...extra });
const queued = (seat, id, number, window) => ({ seat, card: id, number, effect: 't0', window });

/** Un rang servi au siège `forSeat` : le Leader Ace (`s0-c00`), le Leader Luffy (`s1-c00`), leurs Personnages. */
function served({ step = null, journal = [], characters = [[], []], resolution = null, legalActions = [],
    awaiting = null, forSeat = 0, trash = [[], []] } = {}) {
    const seat = (position, number) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: trash[position], leader: [card(`s${position}-c00`, number)],
            character: characters[position], stage: [], life: [] },
        don: [],
    });

    return {
        sequence: step?.sequence ?? 0,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence: step?.sequence ?? 0,
            state: { turn: 3, phase: 'main', activeSeat: 0, firstPlayer: 0, resolution,
                seats: [seat(0, 'OP16-001'), seat(1, 'OP16-022')] },
            awaiting, advance: awaiting === null, outcome: null, step, journal, legalActions, derived: {},
        },
    };
}

function plan(data, before = null) {
    const model = readBoard(data, data.projection.forSeat);

    return planStep(readStep(data), model, model.viewer, before ? readBoard(before, model.viewer) : null,
        readJournal(data));
}

const brief = (beats) => beats.map((beat) => beat.map((call) => [call.op, call.card?.id ?? call.cards ?? null,
    call.window ?? null, call.outcome ?? null, call.nothing ?? null]));

function recorder() {
    const calls = [];
    const prims = new Proxy({}, { get: (_, op) => (op === 'pose' ? () => calls.push(['pose'])
        : (call) => calls.push([op, op === 'log' ? call.map((line) => line.id) : call.op])) });

    return { calls, prims };
}

/* --------------------------------------------------------------------------------------------------------- tests */

test('`effect` est joué depuis la 4.12 : il quitte les genres connus sans être joués', () => {
    assert.ok(MOVE_KINDS.includes('effect'));
    // `ko`, `reveal` et `flip` les ont quittés à la 4.13.
    // `cost` et `mark` (E5/4.21) se jouent depuis la 4.14.
    // `choose` (E5/4.23) se joue depuis la 4.16 : la liste est vide.
    assert.deepEqual(KNOWN_UNPLAYED, []);
});

test('rang 17 : le `[Jouée]` exécuté qui n’a rien changé — illumination, puis « nothing happens », en un temps', () => {
    const rakuyo = [card('s0-c15', 'OP17-016')];
    const data = served({ characters: [rakuyo, []],
        step: { sequence: 17, kind: 'imposed', seat: null, moves: [effect(0, 's0-c15', 'on_play', 'executed')] },
        journal: [{ sequence: 17, turn: 3, seat: 0, key: 'effect.nothing',
            params: { number: 'OP17-016', window: 'on_play', cardname: 'Rakuyo' },
            text: 'Rakuyo: [On Play] — nothing happens' }],
        resolution: { queue: [], current: null, outcomes: [queued(0, 's0-c15', 'OP17-016', 'on_play')] } });
    const before = served({ characters: [rakuyo, []],
        resolution: { queue: [queued(0, 's0-c15', 'OP17-016', 'on_play')], current: null, outcomes: [] } });
    assert.deepEqual(brief(plan(data, before)), [[['effect', 's0-c15', 'on_play', 'executed', true]]]);
    const [[call]] = plan(data, before);
    assert.equal(call.card.number, 'OP17-016');
    for (const [t, words] of [[EN, ['Effect · ', 'On Play', 'Condition not met: nothing happens']],
        [FR, ['Effet · ', 'Jouée', 'Condition non remplie : rien ne se passe']]]) {
        const shape = effectShape(call, t);
        assert.equal(shape.glow, true);
        assert.equal(shape.wait, false);
        assert.equal(shape.keyword, words[1]);
        assert.ok(shape.hint.startsWith(words[0]) && shape.hint.includes(`<span class="op-kw">${words[1]}</span>`));
        assert.equal(shape.calc, words[2]);
    }
});

test('un `[Jouée]` exécuté qui agit : l’illumination seule, son effet suit ; une ligne d’un autre rang n’y fait rien', () => {
    const data = served({ characters: [[card('s0-c15', 'OP17-016')], []],
        step: { sequence: 20, kind: 'imposed', seat: null, partial: true,
            moves: [effect(0, 's0-c15', 'on_play', 'executed')] },
        journal: [{ sequence: 17, key: 'effect.nothing', params: { number: 'OP17-016', window: 'on_play' } },
            { sequence: 20, key: 'effect.resolve', params: { number: 'OP17-016', window: 'on_play' } }] });
    const [[call]] = plan(data);
    assert.equal(call.nothing, false, 'la ligne `effect.nothing` du rang 17 ne dit rien du rang 20');
    assert.deepEqual(effectShape(call, EN), { hint: 'Effect · <span class="op-kw">On Play</span>', keyword: 'On Play',
        calc: null, glow: true, wait: false });
});

test('rang 48 : `not_activated` s’illumine et rien ne suit ; `skipped` se dit sans illumination', () => {
    const not = plan(served({ characters: [[card('s0-c06', 'OP16-010')], []],
        step: { sequence: 48, kind: 'imposed', seat: null, moves: [effect(0, 's0-c06', 'on_play', 'not_activated')] },
    }));
    assert.deepEqual(brief(not), [[['effect', 's0-c06', 'on_play', 'not_activated', false]]]);
    assert.deepEqual(effectShape(not[0][0], EN), { hint: 'Effect · <span class="op-kw">On Play</span>',
        keyword: 'On Play', calc: null, glow: true, wait: false });

    const skipped = plan(served({ characters: [[], [card('s1-c04', 'OP16-047')]],
        step: { sequence: 50, kind: 'imposed', seat: null, partial: true,
            moves: [effect(1, 's1-c04', 'when_attacking', 'skipped', { cause: 'moteur', missing: 'x' })] } }));
    for (const [t, text] of [[EN, 'Effect not executed by the engine'], [FR, 'Effet non exécuté par le moteur']]) {
        const shape = effectShape(skipped[0][0], t);
        assert.equal(shape.glow, false, 'pas d’illumination de réussite');
        assert.equal(shape.keyword, null);
        assert.equal(shape.calc, text);
    }
});

test('un effet qui attend son coût (`outcome: null`) : « en attente » sur sa carte, sans illumination', () => {
    const data = served({ characters: [[card('s0-c09', 'OP16-005')], []],
        step: { sequence: 135, kind: 'imposed', seat: null, partial: true,
            moves: [effect(0, 's0-c09', 'on_play', null)] },
        resolution: { queue: [], current: { effect: queued(0, 's0-c09', 'OP16-005', 'on_play'), next: 0 },
            outcomes: [] } });
    const beats = plan(data);
    assert.deepEqual(brief(beats), [[['effect', 's0-c09', 'on_play', null, false]]],
        'la carte marquée par son `effect` ne reçoit pas un second temps « en attente »');
    for (const [t, text] of [[EN, 'Waiting for its cost to be answered'], [FR, 'En attente de la réponse à son coût']]) {
        assert.deepEqual(effectShape(beats[0][0], t), { hint: effectShape(beats[0][0], t).hint, keyword: null,
            calc: text, glow: false, wait: true });
    }
    // Au rendu direct, la même carte porte la marque : l'effet en cours n'a pas d'issue.
    assert.deepEqual(waitingCards(readBoard(data, 0)), ['s0-c09']);
});

test('les deux sièges : l’`[En attaquant]` du CPU (siège 1) se joue pareil vu du joueur ; la Demande l’attend', () => {
    const step = { sequence: 119, kind: 'imposed', seat: null, partial: true,
        moves: [effect(1, 's1-c03', 'when_attacking', 'executed')] };
    const mine = served({ characters: [[], [card('s1-c03', 'OP16-047')]], step,
        journal: [{ sequence: 119, key: 'effect.resolve', params: { number: 'OP16-047', window: 'when_attacking' } }] });
    const theirs = served({ characters: [[], [card('s1-c03', 'OP16-047')]], step, forSeat: 1 });
    assert.deepEqual(brief(plan(mine)), [[['effect', 's1-c03', 'when_attacking', 'executed', false]]]);
    assert.deepEqual(brief(plan(theirs)), brief(plan(mine)));
    assert.equal(effectShape(plan(mine)[0][0], FR).keyword, 'En attaquant');
    assert.equal(effectSeatOf(readStep(mine)), 1, 'un rang imposé dont l’effet est au siège 1');
    assert.equal(effectSeatOf({ seat: 1, moves: step.moves }), null, 'la décision d’un siège a sa propre Demande');
    assert.equal(effectSeatOf({ seat: null, moves: [] }), null);
    for (const [t, words] of [[EN, ['Waiting for your opponent', 'Their effect resolves.']],
        [FR, ['En attente de l\'adversaire', 'Son effet se résout.']]]) {
        const html = theirEffectAskHtml(t);
        words.forEach((word) => assert.ok(html.includes(t.html(word === words[0] ? 'ask.opponent_waits'
            : 'ask.opponent_effect_why')), word));
        assert.match(html, /class="op-side__ask is-theirs" data-ask-kind="opponent_effect"/);
        assert.match(html, /<span class="op-wait" role="progressbar"/);
    }
});

test('sa place : le `[Jouée]` après l’arrivée de sa carte, le `[En cas de KO]` avant son départ — l’ordre servi', () => {
    const arrive = served({ characters: [[card('s0-c15', 'OP17-016')], []], step: { sequence: 30, kind: 'play_card',
        seat: 0, moves: [{ kind: 'move', card: 's0-c15', from: { seat: 0, zone: 'hand' }, to: { seat: 0, zone: 'character' },
            faceDown: false }, effect(0, 's0-c15', 'on_play', 'executed')] } });
    assert.deepEqual(plan(arrive).map((beat) => beat.map((call) => call.op)), [['move'], ['effect']]);
    const ko = served({ trash: [[], [card('s1-c07', 'OP16-047')]], step: { sequence: 31, kind: 'imposed', seat: null,
        moves: [effect(1, 's1-c07', 'on_ko', 'executed'), { kind: 'move', card: 's1-c07',
            from: { seat: 1, zone: 'character' }, to: { seat: 1, zone: 'trash' }, faceDown: false }] } });
    assert.deepEqual(plan(ko).map((beat) => beat.map((call) => call.op)), [['effect'], ['leave']]);
    assert.equal(plan(ko)[0][0].card.number, 'OP16-047', 'le numéro lu dans l’état reçu, la carte au Trash');
});

test('deux effets du même rang : deux temps, un seul centre d’attention à la fois ; le pas joué, puis le journal, puis la pose', async () => {
    const data = served({ characters: [[card('s0-c15', 'OP17-016'), card('s0-c16', 'OP17-009')], []],
        step: { sequence: 40, kind: 'imposed', seat: null, moves: [effect(0, 's0-c15', 'end_of_your_turn', 'executed'),
            effect(0, 's0-c16', 'at_end_of_turn', 'executed')] },
        journal: [{ sequence: 40, key: 'effect.resolve' }, { sequence: 40, key: 'effect.resolve' }] });
    assert.deepEqual(plan(data).map((beat) => beat.length), [1, 1]);
    assert.equal(effectShape(plan(data)[1][0], EN).keyword, null, '« At the end of this turn » n’imprime pas de mot-clef');
    assert.equal(effectShape(plan(data)[1][0], EN).hint, 'Effect · At the end of this turn');
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, readJournal(data), prims);
    assert.deepEqual(calls, [['effect', 'effect'], ['effect', 'effect'], ['log', ['40:0', '40:1']], ['pose']]);
});

test('« en attente » : la marque d’un effet en file, au rendu direct ; posée en fin de pas si le plateau ne l’avait pas', () => {
    const resolution = { queue: [queued(0, 's0-c00', 'OP16-001', 'end_of_your_turn'),
        queued(0, 's0-c15', 'OP17-016', 'end_of_your_turn')], current: null, outcomes: [] };
    const data = served({ characters: [[card('s0-c15', 'OP17-016')], []], resolution,
        step: { sequence: 60, kind: 'end_main_phase', seat: 0, moves: [{ kind: 'phase', phase: 'end' }] } });
    assert.deepEqual(waitingCards(readBoard(data, 0)), ['s0-c00', 's0-c15']);
    assert.deepEqual(plan(data).map((beat) => beat.map((call) => call.op)), [['phase'], ['waiting']]);
    assert.deepEqual(plan(data)[1][0].cards, ['s0-c00', 's0-c15']);
    // Déjà marquées par le plateau d'avant : rien à reposer.
    assert.deepEqual(plan(data, served({ resolution })).map((beat) => beat.map((call) => call.op)), [['phase']]);
    // Une issue écrite pour l'effet en cours : il n'attend plus.
    const taken = served({ resolution: { queue: [], current: { effect: queued(0, 's0-c15', 'OP17-016', 'on_play') },
        outcomes: [{ ...queued(0, 's0-c15', 'OP17-016', 'on_play'), status: 'executed' }] } });
    assert.deepEqual(waitingCards(readBoard(taken, 0)), []);
    assert.deepEqual(waitingCards(readBoard(served(), 0)), [], '`resolution: null` : aucune marque');
    for (const [t, word] of [[EN, 'waiting'], [FR, 'en attente']]) {
        assert.equal(waitHtml(t), `<span class="op-fx-wait" data-fx-wait>${word}</span>`);
    }
});

test('6.13 : « activable · sans effet » lu dans `idle`, sur la carte désignée et dans le bouton de l’offre', () => {
    const data = served({ awaiting: { kind: 'main', seat: 0 }, legalActions: [
        { id: 'activate_effect:s0-c00=0', kind: 'activate_effect', designates: ['s0-c00'], value: 0, idle: true },
        { id: 'play_card:s0-c09', kind: 'play_card', designates: ['s0-c09'] },
        { id: 'end_main_phase', kind: 'end_main_phase', designates: [] }] });
    const model = readBoard(data, 0);
    assert.equal(model.actions[0].idle, true);
    assert.equal(Object.hasOwn(model.actions[1], 'idle'), false, 'écrit seulement vrai, comme le serveur');
    assert.deepEqual(idleCards(model), ['s0-c00']);
    assert.deepEqual(idleActions(model), ['activate_effect:s0-c00=0']);
    for (const [t, long, short] of [[EN, 'activatable · no effect', 'no effect'],
        [FR, 'activable · sans effet', 'sans effet']]) {
        assert.equal(voidHtml(t), `<span class="op-void" data-fx-void>${long}</span>`);
        assert.equal(voidHtml(t, true), `<span class="op-void" data-fx-void>${short}</span>`);
    }
});

test('les quinze fenêtres ont leur nom dans les deux langues ; une fenêtre inconnue s’imprime telle que servie', () => {
    assert.equal(WINDOWS.length, 15);
    for (const window of WINDOWS) {
        assert.ok(windowLabel(window, EN).length > 0 && windowLabel(window, FR).length > 0, window);
    }
    assert.equal(windowLabel('activate_main', EN), 'Activate: Main');
    assert.equal(windowLabel('on_ko', FR), 'En cas de KO');
    assert.equal(windowLabel('<weird>', EN), '&lt;weird&gt;');
});

/* ------------------------------------------------------------------- E6/4.12.1 : le texte imprimé au panneau */

// Le texte que le gabarit sert pour Haruta (`OP17-009`, son anglais, deux effets, ADR 0206), balisé par le serveur
// depuis la E6/4.12.2 : ses mots-clefs en pastilles, le reste échappé.
const HARUTA_TEXT = '<span class="op-kw">Opponent&apos;s Turn</span> This Character gains +3000 power.\n'
    + '<span class="op-kw">On Play</span> K.O. up to 1 of your opponent&apos;s Characters with 2000 base power or less.';
const CATALOGUE = {
    'OP17-009': { name: 'Haruta', category: 'character', cost: 3, power: 4000, text: HARUTA_TEXT },
    'OP17-016': { name: 'Rakuyo', category: 'character', cost: 3, power: 4000, text: null },
};
const TEXT_OPEN = '<span data-card-text style="white-space: pre-line">';

test('4.12.1 : le texte du catalogue recopié, ENTIER — ni relu, ni découpé, ni le seul effet qui joue', () => {
    const html = cardTextHtml(CATALOGUE['OP17-009']);
    assert.equal(html, `${TEXT_OPEN}${HARUTA_TEXT}</span>`);
    // Les deux effets, le retour à la ligne imprimé gardé tel quel : l'écran ne coupe pas au `On Play` qui joue.
    assert.ok(html.includes('Opponent&apos;s Turn</span>') && html.includes('\n<span class="op-kw">On Play</span>'));
    for (const printed of [CATALOGUE['OP17-016'], { text: '' }, {}, null, { text: 42 }]) {
        assert.equal(cardTextHtml(printed), '', 'sans texte servi : aucune ligne');
    }
});

test('4.12.2 : le balisage servi est POSÉ SANS TRANSFORMATION — ni ré-échappé, ni ses crochets relus', () => {
    // Le serveur est la seule frontière d'échappement (ADR 0458 point 2) : ce qu'il sert se pose octet pour octet.
    const served = '<span class="op-kw op-kw--effect">Blocker</span> &lt;b&gt; &amp; &quot;x&quot; [Unknown]\n'
        + '<span class="op-kw">DON!! x<span class="op-kw__x">1</span></span> [Main]';
    assert.equal(cardTextHtml({ text: served }), `${TEXT_OPEN}${served}</span>`);
    // Un `[…]` resté en lettres n'est pas changé en pastille par l'écran : il ne lit pas les crochets.
    assert.ok(!cardTextHtml({ text: '[On Play] x' }).includes('op-kw'));
    // Le texte barré d'effets annulés (E6/4.14) garde ses pastilles.
    assert.equal(cardTextHtml({ text: served }, true),
        `<span data-card-text data-negated="" style="white-space: pre-line; text-decoration: line-through">${served}</span>`);
});

test('4.12.1 : le rendu direct pendant un effet — la carte de `resolution.current`, son nom et son texte imprimé', () => {
    const haruta = [card('s0-c09', 'OP17-009')];
    const current = { effect: queued(0, 's0-c09', 'OP17-009', 'on_play'), next: 0, designated: {}, decisions: [] };
    const data = served({ characters: [haruta, []], awaiting: { seat: 0, kind: 'target' },
        resolution: { queue: [], current, outcomes: [] } });
    for (const t of [EN, FR]) {
        const html = inPlayHtml(readBoard(data, 0), CATALOGUE, t);
        assert.match(html, /^<div class="op-side__card" data-in-play-effect><div class="op-card"[^>]* data-id="s0-c09"/);
        assert.ok(html.includes('<strong>Haruta</strong><span>OP17-009</span>'));
        assert.ok(html.endsWith(`<p class="op-side__text">${cardTextHtml(CATALOGUE['OP17-009'])}</p>`),
            'le même texte, en anglais dans les deux langues de la page');
    }
    // La carte que le plateau ne porte plus se dessine depuis le numéro servi avec l'effet.
    const gone = served({ resolution: { queue: [], current, outcomes: [] } });
    assert.ok(inPlayHtml(readBoard(gone, 0), CATALOGUE, EN).includes('<span>OP17-009</span>'));
    // Une carte sans texte servi : la carte et son nom, sans ligne vide.
    const rakuyo = served({ characters: [[card('s0-c15', 'OP17-016')], []], resolution: { queue: [],
        current: { effect: queued(0, 's0-c15', 'OP17-016', 'on_play'), next: 0 }, outcomes: [] } });
    const bare = inPlayHtml(readBoard(rakuyo, 0), CATALOGUE, EN);
    assert.ok(bare.endsWith('<strong>Rakuyo</strong><span>OP17-016</span></div>'));
    assert.ok(!bare.includes('op-side__text'));
    // Sans effet en cours, le panneau reste celui d'avant : vide hors combat.
    assert.ok(inPlayHtml(readBoard(served(), 0), CATALOGUE, EN).includes('data-in-play-empty'));
});
