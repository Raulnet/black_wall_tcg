# ADR 0530 — Cyberpunk : un sous-titre du règlement est un titre de sommaire qui englobe ses règles

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E0-reglement/2.1-cyberpunkrulebookparser.md`

## Contexte

La fiche du parseur (cyberpunk E0/2.1) posait quatre questions de forme, lancées sur leur première lecture : un chapitre est une section numérotée `1` à `11` ; les sous-titres sans numéro (« WIN CONDITIONS », 41 au document) ne deviennent pas des lignes en base, ils sont comptés et rapportés ; un sous-titre numéroté (« 3.9 NAME ») devient une ligne avec son titre et un texte vide, parente de ses règles ; la révision est recopiée telle quelle (« NOV 17, 2026 »).

## Décision

Raulnet, le 2026-12-03 : « Tout semble convenir, je dirais que les sous titre pourrais être une sorte de categorie/titre de somaire de regles qui englobe une liste de regles, pour pouvoir les indexer ».

## Conséquences

- Les lectures A des questions 1, 3 et 4 sont retenues.
- Question 2 : un sous-titre, même sans numéro, n'est pas seulement compté ; il est un titre de sommaire qui englobe la liste des règles qui le suivent, pour qu'elles s'indexent sous lui.
- La façon de le porter en base (`game_rules` ne connaît que partie, section et règle, chacune avec un numéro) reste à mesurer par la task ; si le Core doit changer, la mesure revient à Raulnet.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
