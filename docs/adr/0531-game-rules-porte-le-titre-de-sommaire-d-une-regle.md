# ADR 0531 — `game_rules` porte le titre de sommaire d'une règle

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E0-reglement/3.1-game-rules-porte-le-titre-de-sommaire-d-une-regle.md`

## Contexte

L'[ADR 0530](0530-un-sous-titre-du-reglement-cyberpunk-est-un-titre-de-sommaire-qui-englobe-ses-regles.md) fait d'un sous-titre du règlement Cyberpunk un titre de sommaire qui englobe ses règles. La cyberpunk E0/2.1 a mesuré que le contrat du Core (`ParsedRule`, `game_rules`) exige un numéro par ligne : les 41 sous-titres sans numéro et le rattachement de leurs 276 règles ne peuvent pas entrer en base sans changer le Core ou fabriquer un numéro. Trois options ont été proposées : A, une colonne « titre de sommaire » nullable sur chaque règle (`ParsedRule` gagne un champ optionnel, `GameRule` une colonne et sa migration, l'importeur une ligne ; à l'écran un intertitre quand le titre change ; on perd les 4 sous-titres sans règle à eux et l'emboîtement) ; B, une table de sommaire à part ; C, rien en base. Fable a recommandé A.

## Décision

Raulnet, le 2026-12-04 : « la recommendation ».

## Conséquences

- Le Core change : `game_rules` reçoit une colonne nullable qui porte le titre du sous-titre sans numéro englobant la règle ; les parseurs de Riftbound, Magic et One Piece ne la remplissent pas.
- Aucun numéro n'est fabriqué ; un sous-titre sans règle directe et l'emboîtement des sous-titres ne sont pas portés en base (l'option B reste possible plus tard).
- L'écran `/rules` rend un intertitre quand ce titre change entre deux règles.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
