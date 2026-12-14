/*
 * LES RENDUS DE LA FENÊTRE DES DÉCLENCHEMENTS — cyberpunk E9/5.26. Une entrée par demande qu'une fiche sait rendre,
 * sous le `kind` servi de cette demande ; une demande absente d'ici s'ouvre sous la forme générique de
 * `board-trigger.js`, dont l'en-tête écrit l'interface (`shows`, `entries`). Une fiche ajoute UNE ligne ici et son
 * module, rien d'autre — par exemple, pour la 5.32 :
 *
 *     import { chooseTargets } from './board-trigger-targets.js';
 *     export const RENDERERS = Object.freeze({ choose_targets: chooseTargets });
 *
 * Aucune demande n'a encore son rendu : la 5.26 livre le cadre, vide de demande propre.
 */

export const RENDERERS = Object.freeze({});
