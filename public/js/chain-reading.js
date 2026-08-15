/*
 * COMMENT ON LIT UNE CHAÎNE — le vocabulaire fermé du serveur traduit une fois, et les deux
 * compositions d'affichage que le payload n'a pas.
 *
 * <a id="pourquoi-un-module"></a>
 * **Pourquoi ce fichier existe.** Deux écrans décrivent maintenant le MÊME appariement : le
 * panneau « Chaînes » (une table) et le panneau « Graphe » (des nœuds et des arêtes). S'ils
 * nommaient `nominal` de deux façons, un lecteur qui passe de l'un à l'autre croirait à deux
 * mesures. La cohérence de vocabulaire que la 14.4 demande est donc **structurelle et non
 * verbale** : il n'y a qu'un endroit où ces mots sont écrits, exactement comme
 * `session-highlight.js` est le seul endroit qui pose `[data-playable]`.
 *
 * **Ce fichier ne mesure rien et ne décide rien.** Il traduit des identifiants d'un vocabulaire
 * fermé, et il compose deux listes que le payload sert déjà en trois morceaux. Aucun seuil, aucun
 * tri, aucun score — les interdits du dossier d'analyse valent ici comme partout.
 */

/**
 * Pourquoi une chaîne ne peut pas fonder un plan — les quatre motifs mesurés du serveur.
 *
 * Un motif inconnu est affiché tel quel plutôt que masqué : un repli silencieux ferait disparaître
 * un aveu que le serveur a pris la peine de nommer.
 */
export const REASONS = {
    practically_inert: 'lien inerte',
    out_of_hand: 'hors main',
    degenerate: 'un seul bout',
    not_a_trigger_chain: 'pas un déclenchement',
};

/**
 * Ce qu'une extrémité **hors du compte** affiche — et pourquoi ce mot manquait.
 *
 * Les colonnes de copies comptent les exemplaires au MAIN DECK ; la quantité sous une vignette est
 * la ligne de la liste, toutes sections confondues. Les deux sont justes et répondent à deux
 * questions, mais côte à côte sans un mot elles n'en laissaient qu'une lecture — « le compteur ne
 * colle pas à sa liste » (Raulnet, 2026-08-15). Sur `Zed Lex 1`, `event:card_played` écoute cinq
 * cartes totalisant sept exemplaires pour un compteur à deux : les cinq autres sont au sideboard et
 * en Champion Zone.
 *
 * La marque vient du serveur (`counted`) et **jamais d'une section relue ici** : le navigateur ne
 * sait pas ce que la mesure a retenu, et le deviner en ferait un second lecteur du même fait.
 */
export const UNCOUNTED = 'hors compte';

/**
 * Les deux extrémités, **nommées une seule fois** — en-têtes de colonnes de la table, titres des
 * groupes du plan et rôles des arêtes du graphe lisent les mêmes constantes.
 *
 * `head` porte le mot de la donnée entre parenthèses (`providers`, `consumers`) : un lecteur qui
 * ouvre le payload retrouve la colonne qu'il regarde, ce qu'une traduction seule ne permettait pas.
 * `verb` est ce qui s'écrit **sous une carte**, où l'en-tête serait une phrase de trop — la
 * vignette est déjà dans sa colonne, elle n'a qu'à rappeler ce qu'elle y fait.
 */
export const PROVIDES = { head: 'Fournit (provider)', verb: 'fournit' };
export const LISTENS = { head: 'Écoute (listen)', verb: 'écoute' };

/**
 * Ce qu'une carte **aux deux bouts** affiche — et pourquoi cette marque manquait.
 *
 * L'inventaire range à part la carte qui fournit ce qu'elle écoute et la **retire** de la liste des
 * consommateurs qu'il publie (`ChainCandidate` #auto). Un écran qui lit `providers` et `consumers`
 * montrait donc un fournisseur *pur* là où la mesure sait « fournit et consomme » — c'est la
 * lecture qui s'est trompée sur `event:card_played` de `Zed Lex 1`, où `sfd-140-221` est le seul
 * fournisseur ET l'un des consommateurs.
 *
 * Le glyphe et non une couleur : §17.2 interdit qu'une information tienne à la seule teinte, et une
 * table qui ne classe rien ne peut pas se permettre un accent qui se lirait comme une note.
 */
export const BOTH_ENDS = 'fournit et consomme';
export const BOTH_ENDS_GLYPH = '⇄';

/**
 * Le NIVEAU de lien d'une chaîne (14.1) — ce qui sépare « ces cartes partagent un événement » de
 * « ces cartes se déclenchent entre elles ».
 *
 * C'est la moitié manquante du retrait de la flèche (2026-08-15). Retirer la flèche avait cessé
 * d'**affirmer** un déclenchement ; il restait qu'un lecteur ne pouvait pas savoir lesquelles
 * s'en déclenchent vraiment. Le serveur confronte désormais ce que le fournisseur produit aux
 * restrictions de l'écouteur (`ChainLink`), et les deux écrans ne font que lire ce verdict — ils
 * n'ont ni artefact ni règle pour le recalculer, et c'est très bien ainsi.
 *
 * **Le niveau nominal n'efface aucune ligne.** Une chaîne dont la mesure démontre qu'aucune carte
 * n'en déclenche une autre reste affichée avec toutes ses colonnes : du vocabulaire partagé est un
 * signal de construction, et le masquer ferait disparaître une information au lieu de la qualifier.
 * Ce qui change est seulement qu'on ne peut plus la lire comme un déclenchement.
 *
 * Un libellé et non une couleur, comme partout dans ces deux écrans (§17.2) : une teinte se lirait
 * comme une note, et ni la table ni le graphe ne classent quoi que ce soit.
 */
export const LINK = {
    practical: { label: 'pratique', hint: 'rien n\'interdit ce déclenchement' },
    nominal: { label: 'nominal seul', hint: 'une restriction démontre qu\'il n\'a pas lieu' },
    indeterminate: { label: 'indéterminé', hint: 'la restriction imprimée n\'est pas représentée' },
};

/**
 * Pourquoi un deck n'a pas de plan — le vocabulaire fermé du serveur, traduit une seule fois.
 *
 * Un motif inconnu est affiché tel quel plutôt que masqué, même discipline que `REASONS`.
 */
export const PLANLESS = {
    no_playbook: 'Ce deck ne porte aucun plan dérivé : aucune de ses chaînes n\'en fonde un, '
        + 'et le dériveur n\'écrit pas de plan par défaut — un aveu, pas un repli.',
    side_specific: 'Le plan de ce deck dépend du côté (en premier / en second), que cette page '
        + 'ne connaît pas : elle préfère ne rien nommer plutôt qu\'en montrer la moitié.',
};

/**
 * La colonne « Écoute », **composée et non mesurée**.
 *
 * `consumers` est ce que l'inventaire publie, dont il a retiré les cartes qui fournissent aussi ;
 * `selfPaired` est ce qu'il a retiré. Les réunir ici rend la colonne complète sans toucher aux deux
 * champs du payload, qui restent le miroir exact de la mesure. La déduplication existe pour la
 * branche où l'inventaire publie déjà ses consommateurs entiers — 5 des 54 cartes du corpus —,
 * sans quoi la même carte s'afficherait deux fois dans une seule cellule.
 *
 * **Partagée par les deux écrans, et il le faut** : la table et le graphe qui montreraient deux
 * ensembles d'écouteurs pour une même clef seraient deux mesures aux yeux du lecteur.
 */
export function listenColumn(row) {
    const listed = new Set(row.consumers.map((card) => card.id));

    return [...row.consumers, ...(row.selfPaired ?? []).filter((card) => !listed.has(card.id))];
}

/**
 * Les identifiants des cartes que la mesure a rangées **aux deux bouts** de la clef.
 *
 * Le serveur sert la liste ; ce module n'en fait qu'un index. Décider ici qu'une carte est aux deux
 * bouts — en croisant `providers` et `consumers` — donnerait une réponse *différente* de celle de
 * l'inventaire sur la branche où il publie ses consommateurs entiers, et ce serait la seconde
 * dérivation que ces deux écrans refusent.
 */
export function bothEndsIds(row) {
    return new Set((row.selfPaired ?? []).map((card) => card.id));
}
