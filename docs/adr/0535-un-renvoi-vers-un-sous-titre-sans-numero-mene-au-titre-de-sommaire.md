# ADR 0535 — Cyberpunk : un renvoi vers un sous-titre sans numéro mène au titre de sommaire

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E0-reglement/4.1-cyberpunk-rules-import-rebranche-dans-make-db.md`

## Contexte

Le règlement Cyberpunk (révision « NOV 17, 2026 ») porte 70 renvois ; 47 citent un numéro et sont résolus, 23 visent un sous-titre sans numéro (« See 1 GAME OVERVIEW > Win Conditions », « See Ending an Attack ») et restent pendants (cyberpunk E0/2.2). Depuis l'[ADR 0531](0531-game-rules-porte-le-titre-de-sommaire-d-une-regle.md), chaque règle porte en base le titre du sous-titre sans numéro qui l'englobe. Fable a proposé trois lectures : A, le renvoi reste un texte sans lien ; B, il mène à la première règle rangée sous le sous-titre ; C, il mène au titre de sommaire lui-même — le chapitre ouvert à l'intertitre, ses règles en dessous —, sans cible inventée. Fable a recommandé C.

## Décision

Raulnet, le 2026-12-04 : « C ».

## Conséquences

- Les 23 renvois sont portés avec le chapitre et le titre de sommaire qu'ils visent ; à l'écran `/rules`, chaque intertitre a une ancre et le renvoi y mène.
- Aucun numéro n'est fabriqué et aucune règle n'est choisie à la place du règlement.
- La façon de porter ce genre de renvoi dans le contrat du Core (aujourd'hui un renvoi nomme un numéro) est mesurée par la task de branchement.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
