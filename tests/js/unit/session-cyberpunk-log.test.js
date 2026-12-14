/*
 * Le journal à l'écran (cyberpunk E9/5.24, ADR 0730, ADR 0823) : `board-log.js`, éprouvé sans navigateur sur des lignes
 * de la forme que `GET /api/sessions/{id}/journal` sert à un siège (fiche 4.3 : `sequence`, `seat`, `outcome`, `text`,
 * `masked` ; `turn` ajouté par cette fiche).
 *
 * On éprouve que l'écran recopie la phrase servie sans en composer une, échappée ; que la colonne du joueur recopie le
 * nom servi du siège (E9/5.24.2, ADR 0836), son côté (`data-seat`) suivant le plateau ; qu'une ligne refusée n'est pas
 * écrite (ADR 0834) ; que le tour est le `turn` servi, « — » pendant la mise en place (E9/5.24.1,
 * comme One Piece) ; que le trait de nouveau tour suit la règle de One Piece et que le plafond est le sien ; que
 * les rangs ordonnent sans numéroter (des trous restent des trous) et bornent ce qui est montré au rang peint ; et
 * qu'une réponse refusée ne vide pas le journal tenu.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { LOG_KEEP, journalOf, journalReader, logHtml, shownAt } from '../../../public/js/session-cyberpunk/board-log.js';

const T = { 'log.turn': 'T{n}', 'log.turn_none': '—' };
const NAMES = ['Ana', 'CPU <Night>'];

function line(sequence, seat, text, extra = {}) {
    return { sequence, seat, name: NAMES[seat], controller: 'human', kind: 'main_phase', outcome: 'accepted', text,
        masked: false, turn: 5, ...extra };
}

const BODY = {
    success: true,
    data: [
        line(3, 0, 'Garde sa main', { turn: 0, kind: 'mulligan' }),
        line(4, 1, 'Garde sa main', { turn: 0, kind: 'mulligan', controller: 'cpu' }),
        line(61, 0, 'Vend Take Control (Sell for Turn) · +1 €$'),
        line(64, 1, 'Augmented Negotiators : choisit une carte cachée (s1-hand-02)', { masked: true }),
        line(70, 0, 'Refusé : <b>non</b>', { outcome: 'refused' }),
    ],
    meta: { count: 5 },
};

test('journalOf : les lignes servies, dans l’ordre de leur rang, sans renuméroter, aucune refusée (ADR 0834)', () => {
    const shuffled = { ...BODY, data: [BODY.data[2], BODY.data[0], BODY.data[4], BODY.data[1], BODY.data[3]] };
    const lines = journalOf(shuffled);
    assert.deepEqual(lines.map((one) => one.sequence), [3, 4, 61, 64]);
    assert.deepEqual(lines[3], { sequence: 64, seat: 1, name: 'CPU <Night>', turn: 5,
        text: 'Augmented Negotiators : choisit une carte cachée (s1-hand-02)', outcome: 'accepted', masked: true });
});

test('journalOf : une ligne sans phrase servie n’est pas écrite, une réponse refusée rend null', () => {
    assert.deepEqual(journalOf({ success: true, data: [{ sequence: 2, seat: 0 }, line(3, 0, '')] }), []);
    assert.equal(journalOf({ success: false, error: { code: 'UNAUTHENTICATED' } }), null);
    assert.equal(journalOf(null), null);
});

test('logHtml : trois colonnes, tour servi, nom servi du siège, phrase recopiée et échappée', () => {
    const html = logHtml(journalOf(BODY), { sequence: 80, bottom: 0 }, T);
    const rows = html.split('</li>').filter(Boolean);
    assert.equal(rows.length, 4);
    assert.equal(rows[0], '<li data-sequence="3" data-outcome="accepted"><span>—</span>'
        + '<span data-seat="p1" title="Ana">Ana</span><span>Garde sa main</span>');
    assert.match(rows[1], /<span>—<\/span><span data-seat="p2" title="CPU &lt;Night&gt;">CPU &lt;Night&gt;<\/span><span>Garde sa main<\/span>/);
    assert.match(rows[2], /class="cp-log__newturn"><span>T5<\/span><span data-seat="p1" title="Ana">Ana<\/span><span>Vend Take/);
    assert.match(rows[3], /data-masked><span>T5<\/span><span data-seat="p2" title="CPU &lt;Night&gt;">CPU &lt;Night&gt;<\/span>/);
    assert.doesNotMatch(html, /refused|Refusé/, 'aucune ligne de refus (ADR 0834)');
    assert.doesNotMatch(html, /Vous|Adv\./, 'le nom servi, jamais « Vous » / « Adv. » (ADR 0836)');
    assert.doesNotMatch(html, /\b(3|4|61|64|70)\b<\/span>/, 'aucun rang n’est écrit dans une colonne');
});

test('logHtml : vu du siège 1 ou sans siège, la même colonne du nom ; seul le côté suit le plateau', () => {
    const names = (bottom) => logHtml(journalOf(BODY), { sequence: 80, bottom }, T)
        .replace(/ data-seat="p[12]"/g, '');
    assert.equal(names(1), names(0));
    const html = logHtml(journalOf(BODY), { sequence: 80, bottom: 1 }, T);
    assert.match(html, /data-sequence="64"[^>]*><span>T5<\/span><span data-seat="p1" title="CPU &lt;Night&gt;">CPU &lt;Night&gt;<\/span>/);
    assert.match(html, /data-sequence="61"[^>]*><span>T5<\/span><span data-seat="p2" title="Ana">Ana<\/span>/);
});

test('shownAt / logHtml : aucune ligne d’un rang que l’écran n’a pas peint', () => {
    const lines = journalOf(BODY);
    assert.deepEqual(shownAt(lines, 61).map((one) => one.sequence), [3, 4, 61]);
    assert.deepEqual(shownAt(lines, null).length, 4);
    assert.equal(logHtml(lines, { sequence: 2, bottom: 0 }, T), '');
    assert.equal(logHtml(lines, null, T), '');
});

test('journalReader : une relecture pendant une autre n’en joue qu’une de plus, la plus récente gagne', async () => {
    const applied = [];
    let calls = 0;
    const fetchImpl = async () => {
        calls += 1;
        const n = calls;

        return { json: async () => ({ success: true, data: [line(n, 0, `ligne ${n}`)] }) };
    };
    const reader = journalReader({ url: '/api/sessions/1/journal', apply: (lines) => applied.push(lines), fetchImpl });
    const first = reader.reload();
    reader.reload();
    reader.reload();
    await first;
    assert.equal(calls, 2);
    assert.deepEqual(applied.at(-1).map((one) => one.text), ['ligne 2']);
});

test('journalReader : une route muette ou refusée ne touche pas au journal tenu', async () => {
    const applied = [];
    const silent = journalReader({ url: '/x', apply: (lines) => applied.push(lines),
        fetchImpl: async () => { throw new Error('offline'); } });
    await silent.reload();
    const refused = journalReader({ url: '/x', apply: (lines) => applied.push(lines),
        fetchImpl: async () => ({ json: async () => ({ success: false }) }) });
    await refused.reload();
    assert.deepEqual(applied, []);
    await journalReader({ url: '', apply: () => assert.fail('aucune adresse, aucune lecture') }).reload();
});

test('logHtml (E9/5.24.1) : le trait de nouveau tour, jamais la première ligne, stable quand une ligne s’ajoute', () => {
    const lines = journalOf({ success: true, data: [
        line(1, 0, 'a', { turn: 0 }), line(2, 1, 'b', { turn: 1 }), line(3, 1, 'c', { turn: 1 }),
        line(4, 0, 'd', { turn: 2 }),
    ] });
    const html = logHtml(lines, { sequence: 9, bottom: 0 }, T);
    const fresh = html.split('</li>').filter(Boolean).map((row) => row.includes('cp-log__newturn'));
    assert.deepEqual(fresh, [false, true, false, true]);
    const fewer = logHtml(lines.slice(0, 3), { sequence: 9, bottom: 0 }, T);
    assert.ok(html.startsWith(fewer), 'une ligne ajoutée ne réécrit pas celles d’avant');
    assert.doesNotMatch(logHtml(lines.slice(1), { sequence: 9, bottom: 0 }, T).split('</li>')[0], /newturn/);
});

test('logHtml (E9/5.24.1) : au-delà du plafond, seules les LOG_KEEP dernières lignes sont montrées', () => {
    const many = journalOf({ success: true,
        data: Array.from({ length: LOG_KEEP + 3 }, (_, i) => line(i + 1, 0, `l${i + 1}`)) });
    const rows = logHtml(many, { sequence: LOG_KEEP + 10, bottom: 0 }, T).split('</li>').filter(Boolean);
    assert.equal(rows.length, LOG_KEEP);
    assert.match(rows[0], /data-sequence="4"/);
    assert.match(rows.at(-1), new RegExp(`<span>l${LOG_KEEP + 3}</span>`));
});
