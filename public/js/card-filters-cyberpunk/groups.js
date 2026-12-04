/*
 * The effect groups of the Cyberpunk TCG bar of `/cards` (cyberpunk E2/5.3, ADR 0550) — the pure rule, no DOM.
 *
 * Choosing a group chooses its verbs; deselecting a group deselects its verbs; deselecting a verb by hand leaves the
 * other verbs of its group and makes the group no longer chosen. The server applies the very same rule to the url
 * (`CyberpunkCardFilter`), so this module decides nothing the server does not redo: it only shows the result before
 * the form is sent.
 */

/**
 * The verbs after the groups selector changed.
 *
 * @param {Set<string>} before   the groups selected before the change
 * @param {Set<string>} after    the groups selected now
 * @param {Map<string, string[]>} members group => its verbs
 * @param {Set<string>} verbs    the verbs selected now
 * @returns {Set<string>} the verbs to select
 */
export function verbsAfterGroups(before, after, members, verbs) {
    const next = new Set(verbs);
    for (const group of after) {
        if (!before.has(group)) {
            (members.get(group) ?? []).forEach((verb) => next.add(verb));
        }
    }
    for (const group of before) {
        if (!after.has(group)) {
            (members.get(group) ?? []).forEach((verb) => next.delete(verb));
        }
    }

    return next;
}

/**
 * The groups still chosen after the verbs selector changed: those all of whose verbs are selected.
 *
 * @param {Set<string>} groups   the groups selected
 * @param {Map<string, string[]>} members group => its verbs
 * @param {Set<string>} verbs    the verbs selected now
 * @returns {Set<string>} the groups to keep selected
 */
export function groupsAfterVerbs(groups, members, verbs) {
    return new Set([...groups].filter((group) => (members.get(group) ?? []).every((verb) => verbs.has(verb))));
}
