/*
 * What the « Import a list » zone SHOWS (one-piece E2/5.3), from the review the API serves — pure functions, no DOM.
 *
 * **The review is the server's** (`OnePieceImportReviewResult::toArray()`, E2/3.6): whether the list applies (`ok`),
 * each diagnostic with its place and whether it blocks, and the preview of the counts. Nothing here reads a card
 * number or judges a line: the zone recopies, and « Apply » opens only when the server said `ok` for the very text
 * that is in the field.
 *
 * A diagnostic is placed by its `locus` AS SERVED — « line 14 » for the line form, « element 42 » for the JSON array
 * of onepiecetopdecks (ADR 0198), which holds on one line, where a line number would point at nothing. A diagnostic
 * without a place (an empty list) reads « list ».
 *
 * Blocking and warning differ by SIGN and WORD (`✕ Blocking`, `! Warning`), the rail colour only repeats them
 * (design spec §17-2: never the colour alone).
 */

const SIGNS = Object.freeze({
    blocking: { mark: '✕', word: 'Blocking', modifier: 'error' },
    warning: { mark: '!', word: 'Warning', modifier: 'warning' },
});

/** The gutter of the field: one number per line of the text, at least one — a JSON array on one line reads `1`. */
export function gutterText(text) {
    const count = String(text ?? '').split('\n').length;

    return Array.from({ length: count }, (_, index) => String(index + 1)).join('\n');
}

/** The served message without its place, which the row writes apart: « line 6 — X » → « X ». */
export function messageWithoutLocus(diagnostic) {
    const message = diagnostic.message || '';
    const prefix = diagnostic.locus ? `${diagnostic.locus} — ` : null;

    return prefix && message.startsWith(prefix) ? message.slice(prefix.length) : message;
}

/** One diagnostic row: its place, its sign and word, the served message, and the text it was read from. */
export function diagnosticView(diagnostic) {
    const sign = diagnostic.blocking ? SIGNS.blocking : SIGNS.warning;

    return {
        locus: diagnostic.locus || 'list',
        position: diagnostic.position ?? null,
        kind: diagnostic.kind,
        blocking: diagnostic.blocking === true,
        mark: sign.mark,
        word: sign.word,
        modifier: sign.modifier,
        message: messageWithoutLocus(diagnostic),
        text: diagnostic.text || null,
    };
}

function plural(count, one, many) {
    return `${count} ${count === 1 ? one : many}`;
}

/** The preview: the Leader, the cards of the deck, the card numbers, and one row per resolved line. */
export function previewView(preview) {
    if (!preview) {
        return null;
    }
    const lines = (preview.lines || []).map((line) => ({
        number: line.card_number,
        name: line.name,
        quantity: line.quantity,
        section: line.section,
        position: line.position ?? null,
    }));

    return {
        leader: preview.leader ? { number: preview.leader.card_number, name: preview.leader.name } : null,
        cards: preview.main_copies,
        copies: preview.copies,
        numbers: preview.numbers,
        summary: [
            preview.leader ? `Leader ${preview.leader.card_number}` : 'No Leader',
            plural(preview.main_copies, 'card', 'cards'),
            plural(preview.numbers, 'card number', 'card numbers'),
        ].join(' · '),
        lines: lines.filter((line) => line.section !== 'leader'),
    };
}

/** The whole review: its verdict line, its diagnostics in the served order, its preview. */
export function reviewView(review) {
    const diagnostics = (review.diagnostics || []).map(diagnosticView);
    const blocking = diagnostics.filter((diagnostic) => diagnostic.blocking).length;
    const warnings = diagnostics.length - blocking;
    const ok = review.ok === true;

    let title;
    if (ok) {
        title = warnings > 0
            ? `The list applies — ${plural(warnings, 'warning', 'warnings')}`
            : 'The list applies';
    } else {
        title = `The list does not apply — ${plural(blocking, 'blocking diagnostic', 'blocking diagnostics')}`;
    }

    return {
        ok,
        mark: ok ? '✓' : '✕',
        modifier: ok ? 'ok' : 'error',
        title,
        form: review.form ?? null,
        name: review.name ?? null,
        diagnostics,
        preview: previewView(review.preview),
    };
}

/**
 * « Apply » opens only on a review that said `ok` for the text now in the field: an edit after the review is a list
 * nobody has reviewed, and the server would be asked to apply something the screen did not show.
 */
export function canApply(reviewed, currentText, { writable = true, busy = false } = {}) {
    return Boolean(writable && !busy && reviewed && reviewed.review && reviewed.review.ok === true
        && reviewed.text === currentText);
}
