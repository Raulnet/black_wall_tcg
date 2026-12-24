/*
 * BLOQUER, DANS LA FENÊTRE DE LA REACT STEP — cyberpunk E9/5.28 (règles 9.9, 9.9.1, 11.28 ; ligne 4.2.3 de
 * `cp-board-actions-animations.md`, séquences B7 et B15 de `cp-anim-scenes.js` ; ADR 0828, 0840, 0845, 0846). Un rendu
 * de la fenêtre des déclenchements (`board-trigger.js`, son interface en tête), déclaré sous `react` dans
 * `board-trigger-kinds.js`. Logique PURE, sans DOM.
 *
 * Ce que le moteur sert (`turn/react_rules.rs`) : pendant la React Step posée au défenseur, UNE offre `block:{unit}` par Unit
 * amie du field, ready, qui a {Blocker} maintenant et n'est pas déjà la cible (11.28.3.1), jamais contre un attaquant
 * qui « can't be blocked » (4.2.8, 4.2.9 : un {Blocker} que le moteur n'offre pas n'est pas peint). Les autres réponses
 * de la même demande (`end_react_step`, `react_call_legend`, `react_play_program`, `react_activate`) arrivent dans la
 * même liste servie.
 *
 * UN RENDU PAR DEMANDE `react`, QUI HABILLE CERTAINES ENTRÉES ET LAISSE LES AUTRES : `REACT_ENTRIES` associe un genre
 * d'offre à la fonction qui l'habille ; une offre d'un genre absent (ou que sa fonction rend `null`) garde la forme
 * générique de la 5.26 (`ctx.generic.entry`), À SA PLACE dans l'ordre servi. Le cadre met « Ne pas réagir »
 * (`end_react_step`) en dernier sur Entrée (ADR 0840). Sans aucune offre habillée, le rendu rend `null` et la forme
 * générique reste entière. Ce que la fenêtre montre au-dessus (le duel de l'attaque, B15) est la forme générique : le
 * rendu ne déclare pas `shows`.
 *
 * E9/5.29 Y A AJOUTÉ LES SIENNES, une ligne par genre, leurs fonctions dans `board-trigger-answers.js`
 * (`react_call_legend`, `react_play_program`, `react_activate`), sans toucher au registre des `kind` : chaque fonction
 * `(offer, ctx) → Entry|null`, l'interface d'entrée de `board-trigger.js`.
 *
 * L'entrée d'un {Blocker} : la vignette de l'Unit (sans identité ni focus, la carte de la table reste unique), le
 * libellé servi de l'offre et le nom imprimé de l'Unit (« Bloquer · Augmented Negotiators », la forme « {Blocker} · La
 * Llorona » du kit), et dessous ce qui la distingue, tel que servi — la lecture de la 5.32 : son contrôleur et sa zone,
 * son orientation, sa Power courante, les Gears qui l'équipent. Aucune touche : seule la dernière entrée en a une
 * (ADR 0845, les touches `B`, `Q`, `C` du kit ne sont pas portées).
 */

import { offerText, servedName } from './board-html.js';
import { nameOf as tableNameOf, tableCardOf, traitsOf } from './board-trigger-targets.js';
import { activateEntry, callEntry, programEntry } from './board-trigger-answers.js';

/** L'entrée d'une offre `block` : l'Unit qu'elle désigne, ou `null` quand ce n'est pas une carte de la table. */
export function blockEntry(offer, ctx) {
    const key = offer.designates.length === 1 ? offer.designates[0] : null;
    const found = key === null ? null : tableCardOf(ctx.model, key);
    if (!found) {
        return null;
    }
    const visible = !found.card.hidden && found.card.card;

    return { id: offer.id, title: `${offerText(ctx.t, offer)} · ${tableNameOf(found, key, ctx, servedName(offer, 0))}`,
        sub: traitsOf(found, ctx).join(' · '),
        ...(visible ? { card: { id: found.card.id, card: found.card.card } } : { icon: 'activate' }) };
}

/** Les genres d'offre de la React Step que ce rendu habille, chacun par sa fonction (E9/5.28, E9/5.29). */
export const REACT_ENTRIES = Object.freeze({ block: blockEntry, react_call_legend: callEntry,
    react_play_program: programEntry, react_activate: activateEntry });

export const reactStep = {
    entries(question, ctx) {
        const dressed = question.offers.map((offer) => REACT_ENTRIES[offer.kind]?.(offer, ctx) ?? null);
        if (dressed.every((entry) => entry === null)) {
            return null;
        }

        return question.offers.map((offer, i) => dressed[i] ?? ctx.generic.entry(offer));
    },
};
