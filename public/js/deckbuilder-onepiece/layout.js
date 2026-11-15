/*
 * The width tiers of the One Piece deck builder (one-piece E2/5.3, design spec §8 « Sous 1200 px »).
 *
 *   ≥ 1200 px   two columns: catalogue · deck, both panels shown
 *   < 1200      one column and two FIXED tabs, Catalogue / Deck — never a carousel
 *
 * The mechanism is the one of the Riftbound builder (`public/js/deckbuilder/layout.js`), written again here rather
 * than imported: that module also mounts Riftbound's drawer and reads Riftbound's state to label its toggle. The tier
 * is measured on every call, not kept from a `MediaQueryList` built at import time, so a `resize` replays the
 * decision and the threshold matches the theme's (`max-width: 1199.98px` stacks `.rb-deck-layout`).
 *
 * The verdict sits ABOVE the two panels in the template, so it stays visible on either tab. A tab says what its
 * hidden panel holds by a count — the catalogue's total, the deck's cards — both read from what the server served.
 */

export const MEDIUM = 1200;

/** `wide` or `compact`, for a window width in CSS pixels. */
export function tierOf(width) {
    return width >= MEDIUM ? 'wide' : 'compact';
}

/** The tab an arrow key leads to, wrapping around: the tablist keyboard pattern. */
export function nextTab(tabs, current, key) {
    const index = tabs.indexOf(current);
    if (index < 0 || (key !== 'ArrowRight' && key !== 'ArrowLeft')) {
        return current;
    }
    const delta = key === 'ArrowRight' ? 1 : -1;

    return tabs[(index + delta + tabs.length) % tabs.length];
}

export function installLayout(root) {
    const tablist = root.querySelector('[data-tabs]');
    const tabs = () => Array.from(root.querySelectorAll('[data-tab]'));
    const panels = () => Array.from(root.querySelectorAll('[data-panel]'));
    let current = null;
    let selected = 'catalogue';

    function select(name, { focus = false } = {}) {
        selected = name;
        if (current !== 'compact') {
            return;
        }
        panels().forEach((panel) => {
            panel.hidden = panel.dataset.panel !== name;
        });
        tabs().forEach((tab) => {
            const active = tab.dataset.tab === name;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
            tab.classList.toggle('rb-brackets--active', active);
            if (active && focus) {
                tab.focus();
            }
        });
    }

    function apply() {
        const next = tierOf(window.innerWidth);
        if (next === current) {
            return;
        }
        current = next;
        root.dataset.tier = next;
        tablist.hidden = next !== 'compact';
        panels().forEach((panel) => {
            // Tab panels only while they are tabs: in two columns they are two regions side by side.
            if (next === 'compact') {
                panel.setAttribute('role', 'tabpanel');
                panel.setAttribute('aria-labelledby', `op-tab-${panel.dataset.panel}`);
            } else {
                panel.removeAttribute('role');
                panel.setAttribute('aria-labelledby', `op-${panel.dataset.panel}-title`);
                panel.hidden = false;
            }
        });
        if (next === 'compact') {
            select(selected);
        }
    }

    if (!tablist) {
        return { select: () => {}, tier: () => 'wide', refresh: () => {} };
    }

    tablist.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');
        if (tab) {
            select(tab.dataset.tab);
        }
    });
    tablist.addEventListener('keydown', (event) => {
        const names = tabs().map((tab) => tab.dataset.tab);
        const target = nextTab(names, selected, event.key);
        if (target !== selected) {
            event.preventDefault();
            select(target, { focus: true });
        }
    });
    window.addEventListener('resize', apply);
    apply();

    return {
        select,
        tier: () => current,
        /** The counts the tabs carry: `{catalogue, deck}`, `null` writes `—`. */
        refresh(counts) {
            Object.entries(counts).forEach(([name, value]) => {
                const node = root.querySelector(`[data-tab-count="${name}"]`);
                if (node) {
                    node.textContent = value === null || value === undefined ? '—' : String(value);
                }
            });
        },
    };
}
