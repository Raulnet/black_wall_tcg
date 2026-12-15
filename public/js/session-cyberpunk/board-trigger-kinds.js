/*
 * LES RENDUS DE LA FENÊTRE DES DÉCLENCHEMENTS — cyberpunk E9/5.26. Une entrée par demande qu'une fiche sait rendre,
 * sous le `kind` servi de cette demande ; une demande absente d'ici s'ouvre sous la forme générique de
 * `board-trigger.js`, dont l'en-tête écrit l'interface (`shows`, `entries`). Une fiche ajoute UNE ligne ici et son
 * module, rien d'autre.
 *
 * Un `kind` peut porter plusieurs rendus, dans l'ordre où ils se proposent : le premier qui ne rend pas `null`
 * l'emporte (E9/5.32). `choose_targets` a celui des cartes de la table (5.32) ; celui des Gigs (5.33) s'y ajoute :
 *
 *     choose_targets: [chooseCardTargets, chooseGigTargets],
 */

import { chooseCardTargets } from './board-trigger-targets.js';
import { chooseGigTargets } from './board-trigger-gigs.js';
import { orderEffects } from './board-trigger-order.js';
import { chooseOption } from './board-trigger-option.js';
import { chooseGigNumber } from './board-trigger-number.js';
import { reactStep } from './board-trigger-react.js';
import { optionalEffect } from './board-trigger-optional.js';
import { chooseLookTargets } from './board-trigger-look.js';
import { optionalReplacement, orderReplacements } from './board-trigger-replace.js';

export const RENDERERS = Object.freeze({
    choose_targets: [chooseCardTargets, chooseGigTargets, chooseLookTargets],
    order_effects: [orderEffects],
    choose_option: [chooseOption],
    choose_number: [chooseGigNumber],
    react: [reactStep],
    optional_effect: [optionalReplacement, optionalEffect],
    order_replacements: [orderReplacements],
});
