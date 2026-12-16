/*
 * Les effets vus du siège qui ne décide pas (cyberpunk E9/5.40, lignes 6.9, 6.16, 8.12) : les lectures pures de
 * `board-effect-wait.js`, la Demande (`board-ask.js`) et la cadence (`board-pace.js`), sur des modèles de la forme de
 * `readBoard()` reprenant ce que `/state` sert au siège 0 aux pas relevés dans `cyberpunk-effects` (fiche 5.40).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { effectChosenHtml, effectChosenOf, effectWaitHtml, effectWaitOf, EFFECT_KINDS }
    from '../../../public/js/session-cyberpunk/board-effect-wait.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { opponentTurnOf, restOf } from '../../../public/js/session-cyberpunk/board-pace.js';

const T = { 'ask.waiting': "En attente de l'adversaire · {label}", 'ask.none': 'Rien.',
    'ask.opponent_turn': "L'adversaire joue",
    'trigger.die': '{shape} · {value} · {area}', 'gigs.p1': 'Friendly Gigs', 'gigs.p2': 'Rival Gigs',
    'effect.chosen': "{source} · choix de l'adversaire : {names}", 'effect.chosen_bare': "Choix de l'adversaire : {names}",
    'effect.chosen_none': 'aucune cible' };

/** Le pas `ask_choice` du rang 6 relevé après `gig-adjust` : le CPU choisit la carte qu'il défausse. */
function asked(overrides = {}) {
    return {
        viewer: 0, bottom: 0, top: 1, activeSeat: 1, turn: 4, result: null, legalActions: [],
        cards: { 'augmented-negotiators': { name: 'Augmented Negotiators' }, 'secondhand-bombus': { name: 'Bombus' } },
        seats: [
            { seat: 0, zones: { hand: [], field: [{ id: 's0-m04', card: 'augmented-negotiators' }], fixer: [],
                gig: [{ id: 's0-d4', shape: 'd4', value: 3 }] } },
            { seat: 1, zones: { hand: [{ id: 's1-hand-02', hidden: true }],
                field: [{ id: 's1-m01', card: 'secondhand-bombus' }], fixer: [],
                gig: [{ id: 's1-d4', shape: 'd4', value: 2 }] } },
        ],
        awaiting: { seat: 1, kind: 'choose_targets', label: 'Choisissez les cibles', rule: '10.31.2',
            effect: { effect: 3, source: 's0-m04', card: 'augmented-negotiators', text: 'a Rival discards 1' } },
        step: { kind: 'imposed', step: 'ask_choice', seat: 1 },
        ...overrides,
    };
}

/** Le pas qui écrit la réponse du CPU (rang 7) : `awaiting` refermé ; `chosenNames` servis (E9/5.42). */
function answered(chosen, request = 'choose_targets', chosenNames = chosen.map((key) => NAMES[key] ?? '')) {
    return asked({ awaiting: null, step: { kind: 'answer', seat: 1, request, chosen, chosenNames,
        about: { effect: 3, card: 's0-m04', printed: 'augmented-negotiators', line: 1 } } });
}

/** Les noms que la projection sert pour ces pièces (E9/5.42). */
const NAMES = { 's1-hand-02': 'Carte cachée de la main de Player 2', 's1-d4': 'd4 (2) de Player 2', 's1-m01': 'Bombus', n1: '+1', o0: 'Draw 1.' };

test('effectWaitOf : une demande d\'effet posée à l\'autre siège, sur une page qui joue', () => {
    const wait = effectWaitOf(asked());
    assert.equal(wait.kind, 'choose_targets');
    assert.equal(wait.label, 'Choisissez les cibles');
    assert.equal(wait.source.name, 'Augmented Negotiators');
    assert.equal(wait.text, 'a Rival discards 1');
    assert.deepEqual(EFFECT_KINDS.includes('react'), false, 'la React Step a sa barre propre (5.11)');
});

test('effectWaitOf : rien pour une demande au siège qui regarde, une lecture, une partie finie, sans siège', () => {
    assert.equal(effectWaitOf(asked({ awaiting: { ...asked().awaiting, seat: 0 } })), null);
    assert.equal(effectWaitOf(asked(), {}, false), null, 'une page ouverte à un rang passé');
    assert.equal(effectWaitOf(asked({ result: { winner: 0 } })), null);
    assert.equal(effectWaitOf(asked({ viewer: null })), null);
    assert.equal(effectWaitOf(asked({ awaiting: { seat: 1, kind: 'react', label: 'React Step' } })), null);
    assert.equal(effectWaitOf(asked({ awaiting: { seat: 1, kind: 'main_phase', label: 'Main' } })), null);
});

test('effectWaitOf : une source cachée est nommée par son nom servi, sa zone et son siège, sans texte', () => {
    const hidden = asked({ awaiting: { ...asked().awaiting, effect: { effect: 3, source: 's1-hand-01', card: null,
        text: 'secret', name: 'Carte cachée de la main de Player 2' } } });
    const html = effectWaitHtml(hidden, { t: T, cards: {} });
    assert.match(html, /Carte cachée de la main de Player 2/);
    assert.doesNotMatch(html, /s1-hand-01/, 'E9/5.42 : aucune place');
    assert.doesNotMatch(html, /secret/);
});

test('effectWaitHtml et askHtml : l\'annonce de l\'effet puis la barre « En attente de l\'adversaire », sans « L\'adversaire joue »', () => {
    const html = askHtml(asked(), T, null, {}, true);
    assert.match(html, /data-ask-kind="choose_targets"/);
    assert.match(html, /<b>Augmented Negotiators<\/b> · <span data-effect-text>a Rival discards 1<\/span>/);
    assert.match(html, /data-wait="effect"/);
    assert.match(html, /En attente de l&#39;adversaire · Choisissez les cibles|En attente de l'adversaire · Choisissez les cibles/);
    assert.doesNotMatch(html, /data-wait="opponent"/, 'une seule barre');
    assert.equal(opponentTurnOf(asked()), false);
    const reading = askHtml(asked(), T, null, {}, false);
    assert.doesNotMatch(reading, /data-wait="effect"/, 'une lecture ne porte aucune barre');
});

test('effectChosenOf : la réponse de l\'autre siège, chaque pièce nommée comme l\'écran la voit', () => {
    assert.deepEqual(effectChosenOf(answered(['s1-hand-02']), { t: T, cards: {} }).names, ['Carte cachée de la main de Player 2']);
    assert.deepEqual(effectChosenOf(answered(['s1-d4']), { t: T, cards: {} }).names, ['d4 · 2 · Rival Gigs']);
    assert.deepEqual(effectChosenOf(answered(['s1-m01']), { t: T, cards: {} }).names, ['Bombus']);
    assert.deepEqual(effectChosenOf(answered(['n1'], 'choose_number'), { t: T, cards: {} }).names, ['+1']);
    assert.deepEqual(effectChosenOf(answered(['o0'], 'choose_option'), { t: T, cards: {} }).names, ['Draw 1.']);
});

test('effectChosenHtml : la ligne de la Demande ; rien pour la réponse du siège qui regarde ni hors d\'un effet', () => {
    assert.match(effectChosenHtml(answered(['s1-hand-02']), { t: T, cards: {} }),
        /Augmented Negotiators · choix de l(&#39;|')adversaire : Carte cachée de la main de Player 2/);
    assert.match(effectChosenHtml(answered([]), { t: T, cards: {} }), /aucune cible/);
    const mine = answered(['s0-d4']);
    mine.step.seat = 0;
    assert.equal(effectChosenHtml(mine, { t: T, cards: {} }), '');
    assert.equal(effectChosenHtml(answered(['s1-m01'], 'react'), { t: T, cards: {} }), '');
    assert.equal(effectChosenHtml(asked(), { t: T, cards: {} }), '');
});

test('restOf : le choix de l\'adversaire et sa réponse tiennent, même pendant le tour du joueur ; un geste non', () => {
    const theirChoiceInMyTurn = asked({ activeSeat: 0 });
    assert.equal(opponentTurnOf(theirChoiceInMyTurn), false);
    assert.equal(restOf(theirChoiceInMyTurn, false), true);
    assert.equal(restOf({ ...answered(['s1-d4']), activeSeat: 0 }, false), true);
    assert.equal(restOf(theirChoiceInMyTurn, true), false, 'un geste dessiné ne tient pas');
    assert.equal(restOf(theirChoiceInMyTurn, false, false), false, 'une lecture ne tient pas');
});
