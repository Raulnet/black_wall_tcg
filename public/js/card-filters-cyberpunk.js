/*
 * The comfort of the Cyberpunk TCG bar of `/cards` (cyberpunk E2/5.3, ADR 0550): choosing an effect group selects its
 * verbs in « What the card does » at once, before the form is sent. Without this script the form gives the same list
 * — the server reads a group as the union of its verbs —, so it is comfort, never a condition.
 *
 * A group the page rendered chosen is echoed in a hidden `shown_group[]` (the server does not expand it again). When a
 * verb is taken off by hand, its group is deselected AND its echo removed: the server then keeps the other verbs, as
 * the screen does. When a group is deselected, its echo stays: the server takes its verbs away, as the screen does.
 */

import { groupsAfterVerbs, verbsAfterGroups } from './card-filters-cyberpunk/groups.js';

const groupsSelect = document.querySelector('form#card-filters select[data-cp-groups]');
const verbsSelect = document.querySelector('form#card-filters select[name="verb[]"]');

if (groupsSelect && verbsSelect) {
    const members = new Map([...groupsSelect.options].map(
        (option) => [option.value, (option.dataset.cpMembers ?? '').split(' ').filter(Boolean)],
    ));
    const selected = (select) => new Set([...select.selectedOptions].map((option) => option.value));
    let groups = selected(groupsSelect);

    groupsSelect.addEventListener('change', () => {
        const now = selected(groupsSelect);
        const verbs = verbsAfterGroups(groups, now, members, selected(verbsSelect));
        [...verbsSelect.options].forEach((option) => { option.selected = verbs.has(option.value); });
        groups = now;
    });

    verbsSelect.addEventListener('change', () => {
        const kept = groupsAfterVerbs(groups, members, selected(verbsSelect));
        [...groupsSelect.options].forEach((option) => { option.selected = kept.has(option.value); });
        groupsSelect.form.querySelectorAll('input[data-cp-shown-group]').forEach((input) => {
            if (groups.has(input.value) && !kept.has(input.value)) {
                input.remove();
            }
        });
        groups = kept;
    });
}
