# ADR 0529 — Cyberpunk : le deux-points après `{Call}` est retiré à l'affichage

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.6-le-deux-points-apres-call-est-retire-a-l-affichage.md`

## Contexte

004a Lucyna Kushinada — Fresh Beginnings imprime « CALL Draw 1… » sans deux-points ; la source sert `{Call}: Draw 1…`, et l'icône Call n'en dessine pas : la fiche détail affiche « CALL: Draw 1 » (question 1 de la cyberpunk E1/1.5). Fable a proposé deux lectures : A, afficher le texte de la source tel quel ; B, retirer ce deux-points à l'affichage, comme une erreur de la source.

## Décision

Raulnet, le 2026-12-03 : « B ».

## Conséquences

- La fiche détail montre « CALL Draw 1 », comme la carte imprimée ; le corpus suivi reste le texte de la source.
- Le compilateur lit `{Call}:` comme `{Call}`, un déclencheur.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
