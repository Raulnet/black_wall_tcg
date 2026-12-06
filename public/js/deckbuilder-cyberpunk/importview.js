/*
 * What the import zone of the Cyberpunk TCG deck builder SHOWS of a served review (cyberpunk E4/5.3) — pure
 * functions, no DOM, tested by `tests/js/unit/deckbuilder-cyberpunk-import.test.js`.
 *
 * The review is the server's (`POST /api/cyberpunk/decks/{id}/import`, `dryRun`, E4/3.6): what would enter, section
 * by section, and every refused line with its reason. The module RECOPIES it: whether the list applies is the served
 * `ok`, never a count made here, and every message is the server's.
 */

/** The two ways to apply a reviewed list (`CyberpunkImportMode`), and what each does, said before it is chosen. */
export const MODES = Object.freeze({
    replace: 'Replace: the deck becomes the list — a card the list does not name leaves the deck.',
    merge: 'Merge: the list is added to the deck — the quantities of a card in a section add up.',
});

const SECTION_LABELS = Object.freeze({ legends: 'Legends', main: 'Main deck', sideboard: 'Sideboard' });

/**
 * The review as the zone shows it: its verdict, its refused lines in the order of the list, the count gaps (said,
 * never blocking) and the preview by section.
 */
export function reviewView(review) {
    const diagnostics = [
        ...(review.issues || []).map((issue) => ({ line: issue.line, message: issue.message, rule: null })),
        ...(review.refusals || []).map((refusal) => ({
            line: refusal.line,
            message: `line ${refusal.line} (« ${refusal.text} »): ${refusal.message}`,
            rule: refusal.rule || null,
        })),
    ].sort((a, b) => a.line - b.line);
    const sections = Object.entries(review.preview || {}).map(([key, section]) => ({
        key,
        label: SECTION_LABELS[key] || key,
        count: section.count,
        lines: (section.lines || []).map((line) => `${line.quantity} ${line.displayName}`),
    }));
    const counts = sections.map((section) => `${section.label} ${section.count}`).join(' · ');

    return {
        ok: review.ok === true,
        summary: review.ok === true
            ? `The list applies — ${counts}.`
            : `${diagnostics.length} line${diagnostics.length === 1 ? '' : 's'} refused — nothing can be written.`,
        diagnostics,
        gaps: (review.gaps || []).map(
            (gap) => `line ${gap.line}: « ${gap.heading} » announces ${gap.announced}, ${gap.read} read`,
        ),
        sections: review.ok === true ? sections : [],
    };
}
