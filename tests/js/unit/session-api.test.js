/*
 * `public/js/session/api.js` — le seul module de la vue de partie qui parle HTTP.
 *
 * Il est **écrit et éprouvé avant d'avoir un appelant qui poste une action** : la tranche 1 de la
 * task-19 n'offre aucun geste de jeu, seuls `readState()` et `advance()` tournent. Le chemin
 * d'`action()` et la table des refus existent quand même, parce que le circuit d'erreur est ce que
 * les tranches suivantes brancheront — et une moitié écrite d'avance ne coûte rien quand elle est
 * éprouvée le jour où on l'écrit.
 *
 * Quatre choses dont l'oubli produirait une faute, et rien d'autre :
 *
 *  - **le STATUT décide**, pas la forme du corps — **sauf pour distinguer les trois `409`**
 *    (tranche 8). `409` et `422` restent deux situations que rien ne permet de confondre ; ce qui a
 *    changé est qu'un `409` ne dit plus une seule chose, et que c'est `STALE_SEQUENCE` — le CODE —
 *    qui veut dire « votre écran est en retard ». Le statut ne le disait que par coïncidence, parce
 *    que les trois premières routes de ce module n'avaient que celui-là ;
 *  - **un code inconnu ne se tait pas.** La table peut être en retard sur le moteur ; elle n'a pas
 *    le droit d'afficher `undefined` ni de laisser un refus sans phrase ;
 *  - **le repli bruyant ne se contourne pas par un nom bien choisi** — `constructor` n'est pas une
 *    entrée de la table, et `Object.hasOwn` est ce qui le garantit ;
 *  - **une seule Command en vol.** Le garde vit ici et pas sur un bouton : un bouton désactivé est
 *    une conséquence visible, pas une garantie.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { CommandChannel, Outcome, classify, isResync, phraseFor, readState } from '../../../public/js/session/api.js';

/** Une réponse `fetch` réduite à ce que `classify()` lit : le statut et `ok`. */
function response(status) {
    return { ok: status >= 200 && status < 300, status };
}

test('une réponse 2xx qui se dit `success` est acceptée, avec sa charge utile', () => {
    const result = classify(response(200), { success: true, data: { step: null }, meta: { latestSequence: 4 } });

    assert.equal(result.outcome, Outcome.Accepted);
    assert.deepEqual(result.data, { step: null });
    assert.deepEqual(result.meta, { latestSequence: 4 });
});

test('un 409 est PÉRIMÉ et jamais un refus — il porte le rang, pas une phrase', () => {
    const result = classify(response(409), { success: false, error: { code: 'STALE_SEQUENCE', latestSequence: 12 } });

    assert.equal(result.outcome, Outcome.Stale);
    assert.equal(result.latestSequence, 12);
    // Un `409` ne s'affiche jamais, il se resynchronise : lui écrire une phrase serait promettre un
    // message que rien ne montre.
    assert.equal(result.message, undefined);
});

test('les DEUX autres 409 du retour arrière s’AFFICHENT — ils ne se resynchronisent pas', () => {
    // Tranche 8, et c'est le module de reprise qui a rendu la distinction nécessaire : la route en
    // rend trois (`.agent/routing.md`), et deux d'entre eux sont des refus du GESTE. Traités en
    // `stale`, ils auraient disparu sans un mot (`toast.js` : « un 409 n'est rien »), et le joueur
    // aurait vu son bouton ne rien faire.
    for (const code of ['ALREADY_AT_TARGET', 'LIFECYCLE_REFUSED']) {
        const result = classify(response(409), { success: false, error: { code } });

        assert.equal(result.outcome, Outcome.Refused, code);
        assert.equal(result.code, code);
        assert.ok(result.message.length > 0, `${code} doit avoir une phrase`);
        assert.ok(!result.message.startsWith('Refus «'), `${code} doit être NOMMÉ dans la table`);
    }
});

test('un 409 SANS code reste périmé — la lecture prudente est celle qui ne montre rien', () => {
    // C'est la forme que tout `409` avait avant que cette route en nomme deux : un code absent ne
    // peut pas être un refus qu'on saurait dire.
    assert.equal(classify(response(409), { success: false }).outcome, Outcome.Stale);
    assert.ok(isResync(null));
    assert.ok(isResync('STALE_SEQUENCE'));
    assert.ok(!isResync('ALREADY_AT_TARGET'));
});

test('le 409 NO_STATE de `/advance` cesse de disparaître, et sa phrase existait déjà', () => {
    // Défaut trouvé en écrivant la tranche 8 : `POST /advance` rend `409 NO_STATE` quand la partie
    // n'a aucun état, et le statut seul le faisait avaler comme une resynchronisation. La table
    // portait pourtant sa phrase depuis la tranche 1 — écrite pour un affichage qui ne pouvait pas
    // avoir lieu.
    const result = classify(response(409), { success: false, error: { code: 'NO_STATE' } });

    assert.equal(result.outcome, Outcome.Refused);
    assert.equal(result.message, 'Cette partie n’a pas d’état sur lequel avancer.');
});

test('un 422 est un refus de RÈGLE : le code fermé, la règle, et la phrase du code', () => {
    const result = classify(response(422), {
        success: false,
        error: { code: 'seat_cannot_decide', rule: '117', message: 'Seat 1 cannot decide.' },
    });

    assert.equal(result.outcome, Outcome.Refused);
    assert.equal(result.code, 'seat_cannot_decide');
    assert.equal(result.rule, '117');
    // La phrase est celle de la TABLE et non celle du serveur : le message du moteur est un texte
    // de règle en anglais, écrit pour le journal, et un serveur qui enverrait la phrase d'écran
    // déciderait de la langue de l'interface.
    assert.match(result.message, /siège/);
    assert.notEqual(result.message, 'Seat 1 cannot decide.');
});

test('un 401 est un refus de TRANSPORT, pas de règle — même forme, autre table', () => {
    const result = classify(response(401), { success: false, error: { code: 'UNAUTHENTICATED' } });

    assert.equal(result.outcome, Outcome.Failed);
    assert.match(result.message, /compte/);
});

test('les codes de `RefusalCode` ont une phrase', () => {
    // Recopiés de l'enum au 2026-08-19. La table d'avant la suppression du JS n'en portait que
    // dix-sept et avait pris du retard sans que rien ne le dise ; ce test est ce qui l'en empêche.
    // `nothing_to_withdraw` est le vingt-cinquième, arrivé avec la reprise (444.2.a, 5.1.5).
    const codes = [
        // `card_already_empowered` est le vingt-sixième (task-41, tranche 2) : la 827.1.c.1 refuse
        // d'activer un `[Empower]` dont la source l'est déjà.
        'card_already_empowered',
        'action_not_offered', 'added_resources_spent', 'card_adds_nothing', 'card_already_exhausted',
        'card_already_readied', 'card_not_on_board', 'chain_not_empty', 'cost_not_payable',
        'effect_not_executable', 'illegal_location', 'no_legal_target',
        // task-172 — les sept que la table avait laissé passer, et `listener_event_unemitted` retiré :
        // `RefusalCode` ne le porte plus. `SessionScreenVocabularyTest` tient désormais les deux sens.
        'ability_already_used_this_turn', 'additional_cost_not_offered', 'no_other_card_finalized',
        'not_during_showdown', 'not_playable_from_trash', 'source_not_at_a_battlefield', 'unit_not_controlled',
        'no_priority', 'nobody_is_awaited', 'not_a_reaction', 'not_in_hand', 'not_your_seat',
        'nothing_to_withdraw', 'recycled_rune_moved', 'rune_domain_unknown', 'rune_not_floating',
        'seat_cannot_decide', 'session_has_no_state', 'unknown_ability_verb', 'wrong_turn_position',
    ];

    for (const code of codes) {
        const phrase = phraseFor({ code });
        assert.doesNotMatch(phrase, /ne sait pas nommer/, `code non traduit : ${code}`);
    }
});

test('`not_in_hand` nomme les DEUX zones d’origine de la 419.1.a', () => {
    // Sous-tranche 5.1.4 : le code garde son nom — c'est un vocabulaire fermé, et le renommer
    // aurait cassé le miroir avec `RefusalCode` — mais ce qu'il refuse a changé. Une phrase qui
    // ne parlerait que de la main enverrait chercher dans la mauvaise zone.
    const phrase = phraseFor({ code: 'not_in_hand' });

    assert.match(phrase, /main/);
    assert.match(phrase, /Champion Zone/);
});

test('un code inconnu s’affiche EN BRUT, avec sa règle — bruyant, jamais silencieux', () => {
    const phrase = phraseFor({ code: 'a_rule_nobody_wrote_yet', rule: '999.1' });

    assert.match(phrase, /a_rule_nobody_wrote_yet/);
    assert.match(phrase, /999\.1/);
});

test('un refus sans code le DIT, plutôt que d’afficher « undefined »', () => {
    assert.match(phraseFor({}), /sans code/);
});

test('un code hérité d’`Object.prototype` ne contourne pas le repli bruyant', () => {
    // Sans `Object.hasOwn`, `REFUSALS['constructor']` rendrait une fonction et la table cesserait
    // d'être fermée pour de bon.
    assert.match(phraseFor({ code: 'constructor' }), /ne sait pas nommer/);
    assert.match(phraseFor({ code: 'toString' }), /ne sait pas nommer/);
});

test('`readState` lit la route qu’on lui donne et ne construit aucune URL', async () => {
    const seen = [];
    globalThis.fetch = async (url, options) => {
        seen.push({ url, options });

        return { ok: true, status: 200, json: async () => ({ success: true, data: { sequence: 3 }, meta: {} }) };
    };

    const result = await readState('/api/sessions/42/state');

    assert.equal(result.outcome, Outcome.Accepted);
    assert.equal(result.data.sequence, 3);
    assert.equal(seen.length, 1);
    assert.equal(seen[0].url, '/api/sessions/42/state');
    // Une lecture n'est pas une Command : ni méthode, ni corps, ni `seq`.
    assert.equal(seen[0].options.method, undefined);
});

test('une panne réseau est un échec NOMMÉ, jamais un état vide silencieux', async () => {
    globalThis.fetch = async () => {
        throw new Error('connexion refusée');
    };

    const result = await readState('/api/sessions/42/state');

    assert.equal(result.outcome, Outcome.Failed);
    assert.equal(result.message, 'connexion refusée');
});

test('`advance` envoie `seq` et rien d’autre — le siège se déduit de l’utilisateur', async () => {
    let body = null;
    globalThis.fetch = async (url, options) => {
        body = JSON.parse(options.body);

        return { ok: true, status: 200, json: async () => ({ success: true, data: { step: null }, meta: {} }) };
    };

    await new CommandChannel().advance('/api/sessions/42/advance', 7);

    assert.deepEqual(body, { seq: 7 });
});

test('`action` envoie `seq` et `actionId` — le siège n’est JAMAIS dans le payload', async () => {
    let body = null;
    globalThis.fetch = async (url, options) => {
        body = JSON.parse(options.body);

        return { ok: true, status: 200, json: async () => ({ success: true, data: {}, meta: {} }) };
    };

    await new CommandChannel().action('/api/sessions/42/action', 7, 'play:p0:ogn-001:0');

    // Un siège que le client nommerait serait un siège dont il pourrait mentir (`.agent/routing.md`).
    assert.deepEqual(body, { seq: 7, actionId: 'play:p0:ogn-001:0' });
});

test('une seconde Command pendant qu’une autre est en vol est LÂCHÉE, pas mise en file', async () => {
    let release = null;
    globalThis.fetch = () => new Promise((resolve) => {
        release = () => resolve({ ok: true, status: 200, json: async () => ({ success: true, data: {}, meta: {} }) });
    });

    const channel = new CommandChannel();
    const first = channel.advance('/advance', 1);
    // Mise en file, elle serait rejouée contre un `seq` périmé et refusée par un `409` une
    // milliseconde plus tard : le second geste ne doit pas être différé, il doit ne pas avoir lieu.
    const second = await channel.advance('/advance', 1);

    assert.equal(second.outcome, Outcome.Dropped);

    release();
    assert.equal((await first).outcome, Outcome.Accepted);
});

test('le canal se rouvre après une panne — sinon plus rien ne serait jamais jouable', async () => {
    globalThis.fetch = async () => {
        throw new Error('coupure');
    };

    const channel = new CommandChannel();
    assert.equal((await channel.advance('/advance', 1)).outcome, Outcome.Failed);
    assert.equal(channel.inFlight, false);
    assert.equal((await channel.advance('/advance', 1)).outcome, Outcome.Failed);
});
