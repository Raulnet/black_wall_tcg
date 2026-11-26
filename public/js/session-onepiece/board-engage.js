/*
 * INCLINER SES DON!! PUIS JOUER, À L'ÉCRAN — sa moitié PURE — one-piece E6/4.29 (ADR 0424, ADR 0435). Éprouvée par
 * `tests/js/unit/session-onepiece-engage.test.js`, sans DOM ; `board-engage-gesture.js` la pose sur le plateau.
 *
 * Pendant la demande `main` du siège actif, le serveur offre `engage_don:{don}` pour chaque DON!! redressée libre et
 * `disengage_don:{don}` pour chaque DON!! inclinée d'avance (E5/4.29) ; celles-ci sont servies dans
 * `payment {seat, for: null, due: null, engaged}`, à tous les lecteurs (ADR 0435). L'écran recopie :
 *   - le DOUBLE CLIC sur une DON!! redressée envoie `engage_don` — le clic simple reste celui qui la sélectionne
 *     pour la donner (E6/4.6) ; l'épreuve ne dit aucun geste d'avance, c'est l'option A de la fiche ([question 1]) ;
 *   - le CLIC sur une DON!! inclinée envoie `disengage_don` (ADR 0424, réponse 4 : « se redresse d'un clic »).
 * Il ne décide rien : une DON!! n'a de geste que si le serveur l'offre pour elle.
 *
 * L'ORDRE AFFICHÉ des DON!! redressées (`shownOrder`, `board-view.js`) est un choix d'affichage tenu par la page,
 * comme les emplacements des Personnages (E6/4.7) : la règle épuise les premières DON!! actives par identité et le
 * fait ne garde qu'un nombre (ADR 0435, réponse 3), si bien qu'une DON!! restée inclinée peut changer d'identité après
 * le paiement. Les DON!! étant interchangeables, l'écran pose les identités servies sur les places déjà dessinées, de
 * sorte que la marque reste où le paiement l'a laissée — sans saut. L'identité reste sur l'élément qui la dessine : un
 * geste envoie toujours celle que le serveur sert.
 */

import { payOffers } from './board-pay.js';

/** Le nombre de clics du geste qui incline une DON!! redressée (`MouseEvent.detail`, `dblclick`). */
export const ENGAGE_CLICKS = 2;

/** Le nombre de clics du geste qui redresse une DON!! inclinée d'avance. */
export const DISENGAGE_CLICKS = 1;

/** Le serveur offre-t-il d'incliner ou de redresser une DON!! d'avance ? */
export function offersAhead(actions) {
    const offers = payOffers(actions);

    return offers.engage.size > 0 || offers.disengage.size > 0;
}

/**
 * L'identifiant qu'un geste sur cette DON!! envoie, `null` sinon : un double clic sur une DON!! que le serveur offre
 * d'engager, un clic sur une DON!! qu'il offre de reprendre.
 */
export function aheadGesture(offers, donId, clicks) {
    if (clicks === ENGAGE_CLICKS) {
        return offers.engage.get(donId) ?? null;
    }
    if (clicks === DISENGAGE_CLICKS) {
        return offers.disengage.get(donId) ?? null;
    }

    return null;
}

/** Les DON!! inclinées d'avance : le paiement servi sans carte (`for: null`) ; `[]` sinon. */
export function aheadDons(model) {
    const payment = model?.payment ?? null;

    return payment !== null && payment.kind === null && payment.card === null ? payment.engaged : [];
}

/**
 * La ligne de la Demande `main` quand des DON!! sont inclinées d'avance : leur nombre, qu'elles paient la prochaine
 * carte, et qu'un clic en relâche une. Vide sans DON!! d'avance.
 */
export function aheadHtml(model, t) {
    const n = aheadDons(model).length;

    return n > 0 ? `<p class="op-side__why" data-ahead="${n}">${t.html('ask.main_engaged', { n })}</p>` : '';
}
