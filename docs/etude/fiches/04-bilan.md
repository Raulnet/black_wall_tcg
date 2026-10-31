# Bilan du chapitre 2 (unité 04, optimisation)

*Établi le 2026-10-31 — brouillon Claude, à valider par Raulnet. Deux fiches : `04-2-1-fonction-objectif-du-deck`, `04-2-2-decisions-locales-plans-globaux`. Décisions **proposées, en attente de validation**.*

## Ce que le chapitre établit

Les decks ne diffèrent que par leur **fonction objectif** : ce qu'ils maximisent. Une décision se juge dans la **séquence** qui la contient, sous les **contraintes** de la position : un coup de grande valeur est faux s'il casse le plan. Chaque tour commence par « quel problème est-ce que je résous ? ».

## Ce que ça confirme

- `11-9-4` (classes d'importance par archétype et objectif de position) et `08-6-1` (objectif de position).
- La décision du 23:34 : le deck définit le plan et agit par sa fonction objectif ; le profil de l'IA départage.
- Le vecteur de coût (`06-4-7`) et la ligne comme unité (`08-6-2`).
- La règle du projet : le plan **se dérive puis se confronte**.

## Ce que ça change

1. **L'origine de la fonction objectif** : dérivée de l'étude du deck, gabarit par archétype, confrontée ; une étiquette déclarée n'est qu'une hypothèse.
2. **Deux natures de caractéristiques** : lectures d'état (sans opinion) et termes dérivés (évaluateur) ; aucun terme dérivé n'entre dans les lectures.
3. **Qualité de main** définie : part des cartes qui servent une étape d'un Play viable dans l'horizon.
4. **Budget = vecteur de réservations** des étapes à venir ; une étape déclare ce qu'elle réserve (Q16).
5. **Phase par la position** (Q6) : `N(s)`, revenu contre tours clés, état du portefeuille ; Early / Mid / Late ne sont que des étiquettes du coach.

## Ce que ça contredit

Rien dans les décisions posées. Une **tension** est nommée : les poids `measured` de l'optimiseur pèsent les lectures du profil d'IA, le livre fait peser les caractéristiques par le deck (Q41).

## Nouvelles questions ouvertes

- **Q41 — tranchée (2026-10-31, Raulnet)** : le deck **filtre** (porte par dominance sur ses classes d'importance), le profil **départage** entre les options restantes ; jamais un produit. Voir `04-2-1` §8.
- **Q6 — tranchée (2026-10-31, Raulnet)** : la phase se dérive de la position (trois conditions) **et de l'horloge du mode** ; l'overtime est une phase à part entière (horizon deux tours, objectif = écart de 2 points, Plays filtrés par horizon) ; l'application porte une horloge de mode. Voir `04-2-2` §8.

## Vérifications à faire dans le code

- Le dériveur de playbook produit-il aujourd'hui quelque chose qui ressemble à un archétype (famille de chaîne, KPI dominants), ou seulement une chaîne ?
- Le schéma d'un Play (Q16) a-t-il une place pour une **réservation** d'étape, distincte de la précondition ?

## Suite

Chapitre 3 (`05-bilan`) : ressources comme potentiel, moteur de conversion, efficacité et flux, avantages réalisés et non réalisés.
