/*
 * L'effet facultatif (cyberpunk E9/5.31) : `board-trigger-optional.js`, éprouvé sans navigateur sur ce que la partie de
 * fixture `cyberpunk-effects` sert au point `may`, relevé le 2026-12-15 (tour 5, Hanako Arasaka: In a Gilded Cage
 * jouée, son {Play} en cours, la demande `optional_effect` posée au siège 0 sur « Reveal any number of cards with cost
 * equal to any friendly Gig values », deux offres `apply_effect` « Appliquer » et `decline_effect` « Ne pas
 * appliquer », règle 2.1.1, sans prix). On éprouve la source et sa ligne servie, l'entrée « appliquer » avec la carte
 * et l'instruction servie, « ne pas appliquer » en dernier sur Entrée, le prix servi d'un « You may pay N €$ » (2.7),
 * une source cachée, et la main passée à la forme générique sans `apply_effect`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.sub': 'Une entrée par action offerte.',
    'ask.react_key': 'Entrée', 'offer.priced': '{label} · {cost} €$' };
const HANAKO = 'hanako-arasaka-in-a-gilded-cage';
const CARDS = { [HANAKO]: { name: 'Hanako Arasaka: In a Gilded Cage' } };
const CTX = { t: T, cards: CARDS };
const REVEAL = 'Reveal any number of cards with cost equal to any friendly Gig values';
const LINE = '{Play} Search the top 4 cards of your deck. Reveal any number of cards with cost equal to any friendly'
    + ' Gig values and add them to your hand. Bottom-deck the rest.';

const offer = (kind, label, cost = null) => ({ id: kind, kind, label, rule: '2.1.1', designates: [], cost,
    gain: null });

/** La projection servie au point `may`, réduite à ce que la page lit. */
function served(overrides = {}) {
    return { projection: {
        sequence: 107, viewer: 0, turn: 5, phase: 'main', activeSeat: 0,
        awaiting: { seat: 0, kind: 'optional_effect', label: "Appliquer l'effet ?", rule: '2.1.1',
            effect: { effect: 5, source: 's0-m07', card: HANAKO, line: 0, at: 'effects.1.modality', text: REVEAL,
                rule: '2.1.1', min: null, max: null } },
        legalActions: [offer('apply_effect', 'Appliquer'), offer('decline_effect', 'Ne pas appliquer')],
        effects: { queue: [], suspended: null, sights: [], resolving: { effect: 5, seat: 0, source: 's0-m07',
            card: HANAKO, line: 0, text: LINE, next: 'effects.1' } },
        board: { seats: [{ seat: 0, dice: { fixer: [], gig: [] } }, { seat: 1, dice: { fixer: [], gig: [] } }] },
        state: { attack: null, seats: [{ seat: 0, zones: { field: [] } }, { seat: 1, zones: { field: [] } }] },
        ...overrides,
    } };
}

const model = (overrides) => readBoard(served(overrides));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);

test('optional_effect : la source et sa ligne servie, « appliquer » avec la carte, « ne pas appliquer » sur Entrée', () => {
    const html = triggerHtml(model(), CTX);
    assert.match(html, /data-trigger-kind="optional_effect"/);
    assert.match(html, /data-trigger-q>Appliquer l&#39;effet \?<\/h2>/);
    assert.match(html, /<span class="cp-modal__rule">2\.1\.1<\/span>/);
    assert.match(html, /data-trigger-source><div class="cp-card[^]*<b>Hanako Arasaka: In a Gilded Cage<\/b>/);
    assert.match(html, /<small data-trigger-line>\{Play\} Search the top 4 cards of your deck\. Reveal/);
    assert.deepEqual(actions(html), ['apply_effect', 'decline_effect']);
    assert.match(html, /class="cp-act ca-act--card" data-action="apply_effect" data-trigger-entry>/);
    assert.match(html, /<b>Appliquer<\/b><small>Reveal any number of cards with cost equal to any friendly Gig values/);
    assert.match(html, /data-action="decline_effect" data-trigger-entry data-trigger-last>[^]*<b>Ne pas appliquer<\/b>/);
    assert.match(html, /<kbd>Entrée<\/kbd><\/button><\/li><\/ul>/, 'la dernière entrée porte Entrée');
    assert.doesNotMatch(html, /tabindex/, 'aucune carte de la fenêtre ne prend le focus de la table');
    assert.doesNotMatch(html, /data-id="s0-/, 'aucune vignette ne porte l\'identité d\'une carte de la table');
});

test('optional_effect : le prix servi d\'un « You may pay N €$ » se lit sur « appliquer »', () => {
    const html = triggerHtml(model({ legalActions: [offer('apply_effect', 'Appliquer', 2),
        offer('decline_effect', 'Ne pas appliquer')] }), CTX);
    assert.match(html, /<b>Appliquer · 2 €\$<\/b>/);
    assert.match(html, /<b>Ne pas appliquer<\/b>/, 'refuser ne coûte rien');
});

test('optional_effect : l\'ordre servi est tenu, « ne pas appliquer » reste la dernière entrée', () => {
    const html = triggerHtml(model({ legalActions: [offer('decline_effect', 'Ne pas appliquer'),
        offer('apply_effect', 'Appliquer')] }), CTX);
    assert.deepEqual(actions(html), ['apply_effect', 'decline_effect']);
});

test('optional_effect : une source cachée est nommée par son nom servi, sans vignette ni texte', () => {
    const name = 'Carte cachée des Legends de Player 2';
    const awaiting = { ...served().projection.awaiting,
        effect: { ...served().projection.awaiting.effect, source: 's1-legends-01', card: null, name } };
    const effects = { ...served().projection.effects, resolving: { ...served().projection.effects.resolving,
        source: 's1-legends-01', card: null, text: null, name } };
    const html = triggerHtml(model({ awaiting, effects }), CTX);
    assert.match(html, /<b>Carte cachée des Legends de Player 2<\/b>/);
    assert.doesNotMatch(html, />[^<]*s1-legends-01/, 'aucune place écrite');
    assert.doesNotMatch(html, /ca-act--card/);
    assert.doesNotMatch(html, /Reveal/);
    assert.deepEqual(actions(html), ['apply_effect', 'decline_effect']);
});

test('optional_effect : sans ligne servie, l\'instruction ; sans `apply_effect`, la forme générique', () => {
    const effects = { ...served().projection.effects, resolving: null };
    const bare = triggerHtml(model({ effects }), CTX);
    assert.match(bare, /<small data-trigger-text>Reveal any number/);
    assert.doesNotMatch(bare, /data-trigger-line/);
    const html = triggerHtml(model({ legalActions: [offer('decline_effect', 'Ne pas appliquer')] }), CTX);
    assert.deepEqual(actions(html), ['decline_effect']);
    assert.match(html, /<small data-trigger-text>Reveal any number/, 'la forme générique de la 5.26');
});
