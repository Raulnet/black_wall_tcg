/*
 * Les demandes d'effet à l'écran (one-piece E6/4.16) : cibler, ne rien choisir, oui ou non, choisir une option. Pour
 * chaque genre de demande, les cartes surlignées sont EXACTEMENT les candidates de l'offre, et chaque réponse porte
 * l'identifiant servi — ou celui que la grammaire de l'arrangement écrit (`choose_target:{id},{id}`), que le serveur
 * juge. Les formes sont celles que le serveur sert, relevées sur des parties réelles par les routes (fiche 4.16,
 * mesures) : Sanji (`OP17-082`, la liste Koala, graine 1, rang 17), `OP17-086` (graine 2, rang 9), Haruta (`OP17-009`,
 * la liste Ace, graine 4, rang 51), `OP18-014` (graine 1, rang 63), `OP16-118` (graine 2, rang 126). Le DOM n'est pas
 * ici : l'e2e `session-onepiece-request.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';
import { answerOf, chooseCall, optionsHtml, requestAskHtml, requestOf, startSelection, toggled } from
    '../../../public/js/session-onepiece/board-request.js';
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

const CATALOGUE = {
    'OP12-081': { name: 'Koala', category: 'leader', life: 4, power: 5000 },
    'OP16-001': { name: 'Ace', category: 'leader', life: 5, power: 5000 },
    'OP17-082': { name: 'Sanji', category: 'personnage', cost: 3, power: 4000 },
    'OP17-086': { name: 'Elbaph Warrior', category: 'personnage', cost: 2, power: 3000 },
    'OP17-009': { name: 'Haruta', category: 'personnage', cost: 3, power: 4000 },
    'OP09-090': { name: 'Marco', category: 'personnage', cost: 2, power: 3000 },
    'OP16-118': { name: 'Whitebeard', category: 'personnage', cost: 5, power: 6000 },
};

const card = (id, number) => ({ id, card: number, arrived: 0 });
const hidden = (seat, zone, n) => Array.from({ length: n },
    (_, i) => ({ id: `s${seat}-${zone}-${String(i).padStart(2, '0')}`, hidden: true }));
const act = (id, extra = {}) => {
    const [kind, rest = ''] = id.split(':');
    const [ids, value] = rest.split('=');

    return { id, kind: kind.split('=')[0], label: '—', designates: ids ? ids.split(',') : [],
        value: value !== undefined ? Number(value) : (id.includes('=') ? Number(id.split('=')[1]) : null), ...extra };
};

/** Un rang servi au joueur (siège 0) : sa main, son terrain, celui de l'adversaire, la demande et ses réponses. */
function served({ hand = [], mine = [], theirs = [], awaiting = null, actions = [], arrangements = [], step = null,
    current = null } = {}) {
    const seat = (position, zones) => ({ seat: position, don: [],
        zones: { deck: hidden(position, 'deck', 20), hand: [], trash: [], stage: [], character: [],
            life: hidden(position, 'life', 4), ...zones } });

    return {
        sequence: 17,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: 17,
            state: { turn: 3, phase: 'main', activeSeat: 0, firstPlayer: 0, battle: null,
                resolution: current ? { current: { effect: current } } : null,
                seats: [seat(0, { leader: [card('s0-c00', 'OP12-081')], hand, character: mine }),
                    seat(1, { leader: [card('s1-c00', 'OP16-001')], hand: hidden(1, 'hand', 5), character: theirs })] },
            awaiting,
            legalActions: actions,
            arrangements,
            step,
            journal: [],
        },
    };
}

/* --------------------------------------------------------------------------------- le cas Sanji : N de sa main */

const SANJI_HAND = ['s0-c24', 's0-c34', 's0-c19', 's0-c27', 's0-c43', 's0-c37', 's0-c38'];
const SANJI = served({
    hand: SANJI_HAND.map((id, i) => card(id, ['OP09-090', 'OP17-086', 'OP17-009'][i % 3])),
    mine: [card('s0-c15', 'OP17-082')],
    current: { seat: 0, card: 's0-c15', number: 'OP17-082', effect: 't1', window: 'on_play' },
    awaiting: { kind: 'target', seat: 0, about: ['s0-c15'], amount: 2,
        source: { card: 's0-c15', effect: 't1', text: '[On Play] Draw 2 cards and trash 2 cards from your hand.' },
        upTo: false, declinable: false, zones: [{ key: 'chosen', min: 2, max: 2, ranked: true }] },
    actions: [],
    arrangements: [{ kind: 'choose_target', label: 'Choisir cette cible', candidates: SANJI_HAND, sizes: [2],
        sides: false, required: [] }],
});

test('Sanji (`OP17-082`) : aucune action, une désignation de 2 cartes de SA main — les sept candidates, rien d’autre', () => {
    const model = readBoard(SANJI, 0);
    assert.deepEqual(model.arrangements, [{ kind: 'choose_target', candidates: SANJI_HAND, sizes: [2], sides: false,
        required: [] }]);
    const request = requestOf(model);
    assert.equal(request.kind, 'target');
    assert.deepEqual(request.candidates, SANJI_HAND, 'surlignées : exactement les candidates servies');
    assert.equal(request.multi, true);
    assert.equal(request.inHand, true, 'des cartes de la main : les mains ne s’abaissent pas (B15)');
    assert.equal(request.nothing, null, 'aucun « Ne rien choisir » : l’offre ne le porte pas');
    assert.deepEqual(request.sizes, [2]);
});

test('Sanji : la sélection dans l’ordre des clics, « Confirm » seulement à deux cartes, l’identifiant de l’arrangement', () => {
    const request = requestOf(readBoard(SANJI, 0));
    let selection = startSelection(request);
    assert.deepEqual(selection, []);
    selection = toggled(request, selection, 's0-c34');
    assert.equal(answerOf(request, selection), null, 'une carte : pas une réponse');
    selection = toggled(request, selection, 's0-c00');
    assert.deepEqual(selection, ['s0-c34'], 'le Leader n’est pas une candidate');
    selection = toggled(request, selection, 's0-c27');
    assert.equal(answerOf(request, selection), 'choose_target:s0-c34,s0-c27');
    assert.deepEqual(toggled(request, selection, 's0-c19'), selection, 'une troisième est refusée');
    assert.deepEqual(toggled(request, selection, 's0-c34'), ['s0-c27'], 'un second clic la retire');
});

test('Sanji : la Demande — la question, qui demande, le compte, « Confirm » éteint puis porteur de l’identifiant', () => {
    const model = readBoard(SANJI, 0);
    const empty = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(empty, /data-ask-kind="target"/);
    assert.match(empty, /<p class="op-side__q">Choose 2 card\(s\)<\/p>/);
    assert.match(empty, /Effect of <b>Sanji<\/b> · On Play/);
    assert.match(empty, /Chosen: 0 \/ 2/);
    assert.match(empty, /<button type="button" class="op-btn" data-request-confirm disabled>Confirm <kbd>Enter<\/kbd>/);
    assert.doesNotMatch(empty, /data-answer/, 'rien à envoyer tant que le compte n’y est pas');
    const request = requestOf(model);
    const two = requestAskHtml(model, EN, CATALOGUE, ['s0-c24', 's0-c43']);
    assert.match(two, /Chosen: 2 \/ 2/);
    assert.match(two, /data-answer="choose_target:s0-c24,s0-c43" data-key="enter" data-request-confirm>/);
    assert.equal(answerOf(request, ['s0-c24', 's0-c43']), 'choose_target:s0-c24,s0-c43');
    const fr = askHtml(model, FR, { live: true, catalogue: CATALOGUE });
    assert.match(fr, /Choisissez 2 carte\(s\)/);
    assert.match(fr, /Effet de <b>Sanji<\/b> · Jouée/);
});

/* ----------------------------------------------------------- cibler un Personnage adverse, ne rien choisir */

const HARUTA = served({
    mine: [card('s0-c28', 'OP17-009')],
    theirs: [card('s1-c13', 'OP09-090'), card('s1-c14', 'OP16-118')],
    current: { seat: 0, card: 's0-c28', number: 'OP17-009', effect: 't1', window: 'on_play' },
    awaiting: { kind: 'target', seat: 0, about: ['s0-c28'], amount: 1, source: { card: 's0-c28', effect: 't1',
        text: "[On Play] K.O. up to 1 of your opponent's Characters with 2000 base power or less." }, upTo: true,
    declinable: true, zones: [] },
    actions: [act('choose_nothing'), act('choose_target:s1-c13')],
});

test('Haruta (`OP17-009`) : la seule cible servie, un clic l’envoie ; « Choose nothing » porte son identifiant', () => {
    const model = readBoard(HARUTA, 0);
    const request = requestOf(model);
    assert.deepEqual(request.candidates, ['s1-c13'], 's1-c14 n’est pas offerte : elle ne s’allume pas');
    assert.equal(request.multi, false, 'une carte : la sélection est la pression');
    assert.equal(request.inHand, false, 'le terrain adverse : les mains s’abaissent');
    assert.equal(request.picks.get('s1-c13'), 'choose_target:s1-c13');
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /Choose up to 1 card\(s\)/);
    assert.match(html, /data-answer="choose_nothing" data-key="escape">Choose nothing <kbd>Esc<\/kbd>/);
    assert.doesNotMatch(html, /data-request-confirm/, 'pas de validation pour une carte');
    assert.match(askHtml(model, FR, { live: true, catalogue: CATALOGUE }), /Ne rien choisir/);
});

test('une désignation EXACTE d’une carte (aucun refus) : pas de « Choose nothing »', () => {
    const exact = served({ mine: [card('s0-c28', 'OP17-009'), card('s0-c19', 'OP09-090')],
        awaiting: { kind: 'target', seat: 0, about: ['s0-c28'], amount: 1, upTo: false, declinable: false,
            source: { card: 's0-c28', effect: 't1', text: '…' }, zones: [] },
        actions: [act('choose_target:s0-c28'), act('choose_target:s0-c19')] });
    const model = readBoard(exact, 0);
    assert.deepEqual(requestOf(model).candidates, ['s0-c28', 's0-c19']);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /Choose 1 card\(s\)/);
    assert.doesNotMatch(html, /choose_nothing/);
});

/* ------------------------------------------------------------------------------- ce que l'écran ne pose pas */

test('un rangement (`place_in_order`, 4.17) ou une candidate que le plateau ne dessine pas : la demande reste imprimée', () => {
    const ranged = served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c50'], amount: 2 },
        arrangements: [{ kind: 'place_in_order', candidates: ['s0-c05', 's0-c07'], sizes: [2], sides: false,
            required: [] }] });
    assert.equal(requestOf(readBoard(ranged, 0)), null);
    assert.match(askHtml(readBoard(ranged, 0), EN, { live: true }),
        /Your decision: <span class="op-num">target<\/span>/);
    // « Look at 3 cards … reveal up to 1 » : les candidates sont du deck regardé, que le plateau ne montre pas.
    const looked = served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c08'], amount: 1, upTo: true },
        actions: [act('choose_nothing'), act('choose_target:s0-c21'), act('choose_target:s0-c28')] });
    assert.equal(requestOf(readBoard(looked, 0)), null);
    // La demande d'un autre siège ne se pose pas ici.
    assert.equal(requestOf(readBoard({ ...HARUTA, projection: { ...HARUTA.projection,
        awaiting: { ...HARUTA.projection.awaiting, seat: 1 } } }, 0)), null);
});

/* --------------------------------------------------------------------------------------------- oui ou non */

test('`OP17-086` « You may … » : « Yes » (Entrée) et « No » (Échap), chacun l’identifiant servi', () => {
    const may = served({ hand: [card('s0-c06', 'OP17-086')],
        current: { seat: 0, card: 's0-c06', number: 'OP17-086', effect: 't0', window: 'on_play' },
        awaiting: { kind: 'choice', seat: 0, about: ['s0-c06'], amount: null, upTo: false, declinable: true,
            source: { card: 's0-c06', effect: 't0',
                text: '[On Play] You may trash 1 {Elbaph} type card from your hand: Draw 2 cards.' }, zones: [] },
        actions: [act('apply_effect'), act('decline_effect')] });
    const model = readBoard(may, 0);
    assert.deepEqual(requestOf(model), { kind: 'yesno', yes: 'apply_effect', no: 'decline_effect', cost: null });
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /data-ask-kind="choice"/);
    assert.match(html, /Apply this effect\?/);
    assert.match(html, /Effect of <b>Elbaph Warrior<\/b> · On Play/);
    assert.match(html, /data-answer="apply_effect" data-key="enter">Yes <kbd>Enter<\/kbd>/);
    assert.match(html, /data-answer="decline_effect" data-key="escape">No <kbd>Esc<\/kbd>/);
    assert.match(askHtml(model, FR, { live: true, catalogue: CATALOGUE }), />Oui <kbd>.*>Non <kbd>/s);
});

test('un remplacement (6.8) : un bouton par remplacement offert, nommé par sa carte, et le refus', () => {
    const replace = served({ mine: [card('s0-c26', 'OP09-090')],
        awaiting: { kind: 'choice', seat: 0, about: ['s0-c07'], amount: null, source: null, upTo: false,
            declinable: true, zones: [] },
        actions: [act('apply_replacement:s0-c26=1'), act('decline_replacement')] });
    const model = readBoard(replace, 0);
    assert.equal(requestOf(model).kind, 'replace');
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /data-answer="apply_replacement:s0-c26=1" data-key="enter">Replace with <b>Marco<\/b>/);
    assert.match(html, /data-answer="decline_replacement" data-key="escape">Don&#39;t replace/);
    assert.doesNotMatch(html, /data-request-by/, 'un remplacement n’a pas de source servie');
});

/* --------------------------------------------------------------------------------------------- une option */

test('`OP16-118` « … or … » : les options côte à côte en modale, chacune l’identifiant servi et sa touche', () => {
    const option = served({ mine: [card('s0-c29', 'OP16-118')],
        current: { seat: 0, card: 's0-c29', number: 'OP16-118', effect: 't1', window: 'on_play' },
        awaiting: { kind: 'choice', seat: 0, about: ['s0-c29'], amount: null, upTo: false, declinable: false,
            source: { card: 's0-c29', effect: 't1', text: '[On Play]/[On K.O.] Look at 5 cards … or …' }, zones: [] },
        actions: [act('choose_option=0'), act('choose_option=1')] });
    const model = readBoard(option, 0);
    assert.deepEqual(requestOf(model).options.map((one) => one.id), ['choose_option=0', 'choose_option=1']);
    assert.match(askHtml(model, EN, { live: true, catalogue: CATALOGUE }), /Choose an option/);
    const modal = optionsHtml(model, EN, CATALOGUE);
    assert.match(modal, /class="op-modal op-modal--narrow"/);
    assert.match(modal, /data-request-text>\[On Play\]\/\[On K.O.\] Look at 5 cards … or …</);
    assert.match(modal, /class="op-choice__opt" data-answer="choose_option=0" data-key="1"><b>Option 1<\/b>/);
    assert.match(modal, /data-answer="choose_option=1" data-key="2"><b>Option 2<\/b>/);
    assert.match(optionsHtml(model, FR, CATALOGUE), /Choisissez une option/);
    assert.equal(optionsHtml(readBoard(HARUTA, 0), EN, CATALOGUE), '', 'aucune modale hors d’une option');
});

test('`OP16-118` : le bouton d’une option porte son texte servi, apparié par identifiant, échappé (ADR 0480)', () => {
    const option = served({ mine: [card('s0-c29', 'OP16-118')],
        current: { seat: 0, card: 's0-c29', number: 'OP16-118', effect: 't1', window: 'on_play' },
        awaiting: { kind: 'choice', seat: 0, about: ['s0-c29'], amount: null, upTo: false, declinable: false,
            source: { card: 's0-c29', effect: 't1', text: '[On Play]/[On K.O.] Look at 5 cards … or …' }, zones: [],
            cost: null, options: [
                // L'ordre servi n'est pas celui des boutons : l'appariement se fait par identifiant, jamais par rang.
                { id: 'choose_option=1', text: 'up to 1 card with a type including "Whitebeard Pirates"' },
                { id: 'choose_option=0', text: 'reveal up to 1 [Monkey.D.Luffy]' }] },
        actions: [act('choose_option=0'), act('choose_option=1')] });
    const modal = optionsHtml(readBoard(option, 0), EN, CATALOGUE);
    assert.match(modal, /data-answer="choose_option=0" data-key="1"><b>reveal up to 1 \[Monkey.D.Luffy\]<\/b>/);
    assert.match(modal,
        /data-answer="choose_option=1" data-key="2"><b>up to 1 card with a type including &quot;Whitebeard Pirates&quot;<\/b>/);
    assert.doesNotMatch(modal, /Option \d/);
    assert.match(optionsHtml(readBoard(option, 0), FR, CATALOGUE), /<b>reveal up to 1 \[Monkey.D.Luffy\]<\/b>/,
        'le texte servi est l’anglais de l’artefact (ADR 0206), dans les deux langues de l’écran');
});

test('une option sans texte servi (`text: null`, une branche de plusieurs instructions) garde « Option N »', () => {
    const asked = (options) => served({ mine: [card('s0-c29', 'OP16-118')],
        awaiting: { kind: 'choice', seat: 0, about: ['s0-c29'], amount: null, upTo: false, declinable: false,
            source: { card: 's0-c29', effect: 't1', text: '…' }, zones: [], cost: null, options },
        actions: [act('choose_option=0'), act('choose_option=1')] });
    const modal = optionsHtml(readBoard(asked([{ id: 'choose_option=0', text: 'Draw 1 card' },
        { id: 'choose_option=1', text: null }]), 0), EN, CATALOGUE);
    assert.match(modal, /data-key="1"><b>Draw 1 card<\/b>/);
    assert.match(modal, /data-key="2"><b>Option 2<\/b>/);
    assert.match(optionsHtml(readBoard(asked(null), 0), EN, CATALOGUE), /data-key="1"><b>Option 1<\/b>/,
        '`options: null` : la forme d’avant');
});

/* --------------------------------------------------- défausser de sa main : la fenêtre, pas la main (E6/4.16.1) */

const withVerb = (rank, verb) => ({ ...rank, projection: { ...rank.projection,
    awaiting: { ...rank.projection.awaiting, verb } } });

test('Sanji `verb: trash` : la désignation quitte la main (la fenêtre de défausse) ; un autre verbe, ou nul, y reste', () => {
    assert.equal(requestOf(readBoard(withVerb(SANJI, 'trash'), 0)), null, 'la fenêtre de défausse la pose (ADR 0479)');
    assert.equal(requestOf(readBoard(withVerb(SANJI, 'play'), 0)).kind, 'target', '« jouer de sa main » : la main');
    assert.equal(requestOf(readBoard(withVerb(SANJI, null), 0)).kind, 'target', 'un verbe tu : la forme d’avant');
    assert.equal(requestOf(readBoard(SANJI, 0)).kind, 'target', 'sans la clef : la forme d’avant');
});

test('`verb: trash` sur une carte du terrain : la forme du plateau, pas la fenêtre de défausse', () => {
    const board = served({ theirs: [card('s1-c13', 'OP09-090')], mine: [card('s0-c15', 'OP17-082')],
        awaiting: { kind: 'target', seat: 0, about: ['s0-c15'], amount: 1, upTo: true, declinable: true, zones: [],
            source: { card: 's0-c15', effect: 't1', text: 'Trash up to 1 Character.' }, verb: 'trash' },
        actions: [act('choose_nothing'), act('choose_target:s1-c13')] });
    const request = requestOf(readBoard(board, 0));
    assert.equal(request.kind, 'target');
    assert.equal(request.discard, false);
});

/* --------------------------------------------------------------------------------- le mouvement `choose` */

test('`choose` : celui de l’adversaire s’enfonce sur ses cartes visibles ; celui du joueur, déjà enfoncé, rien', () => {
    const theirs = served({ theirs: [card('s1-c22', 'OP09-090')], step: { sequence: 42, kind: 'respond_to_effect',
        seat: 1, moves: [{ kind: 'choose', seat: 1, cards: [{ card: 's1-c22' }, { card: 's1-hand-02', hidden: true }] }] } });
    const step = readStep(theirs);
    assert.deepEqual(step.moves[0].chosen, [{ card: 's1-c22', hidden: false }, { card: 's1-hand-02', hidden: true }]);
    const after = readBoard(theirs, 0);
    assert.deepEqual(planStep(step, after, 0).map((beat) => beat.map((call) => [call.op, call.cards])),
        [[['choose', ['s1-c22']]]]);
    const mine = served({ step: { sequence: 18, kind: 'respond_to_effect', seat: 0,
        moves: [{ kind: 'choose', seat: 0, cards: [{ card: 's0-c24' }, { card: 's0-c43' }] }] } });
    assert.deepEqual(planStep(readStep(mine), readBoard(mine, 0), 0), []);
    assert.equal(chooseCall({ seat: 1, chosen: [{ card: 's1-hand-00', hidden: true }] }, 0), null);
});
