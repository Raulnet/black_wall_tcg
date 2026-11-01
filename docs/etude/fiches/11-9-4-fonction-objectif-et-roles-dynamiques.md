# Fonction objectif par deck et poids sensibles au rôle — fiche d'étude

| | |
|---|---|
| **Concept** | Fonction objectif `U_D(S)=Σ w_i·φ_i(S)` : les decks sont des systèmes de poids sur les caractéristiques d'une position ; rôle dynamique `Rôle_D(S)=signe(E[V(S_pousser)]−E[V(S_tenir)])` ; questions de profil propres à chaque deck |
| **Source** | Unité `11`, §9.6 p. 92 et §9.12 p. 95 — [`11-chapter-9-practical-review-framework.md`](../../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : les poids sont des classes d'importance d'un jeu de caractéristiques, tenues par (archétype, objectif) dans le Playbook ; chaque archétype déclare ses composantes primaires du profil** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Un même plateau n'a pas la même valeur pour tous : excellent pour un deck de points, acceptable pour un deck de tempo, presque sans importance pour un deck qui construit un tour de combo en runes. Le livre les décrit comme des **systèmes de poids** sur des caractéristiques de position. Exemple : un deck de combo peut garder ses petites unités plutôt que conquérir, parce que le point vaut peu pour lui alors que la rune canalisée, l'unité préservée, la texture de main et le tour de combo à venir sont les vraies ressources. Un tableau compare ce que valent les mêmes éléments (usage des runes, points immédiats, unités de base, délai) pour un deck agressif et pour un deck de combo. Le §9.12 reprend le **rôle dynamique** : le même deck peut pousser pour les derniers points dans un matchup et tenir dans un autre, et le rôle suit le score, la main, la densité de menaces et l'inévitabilité. Un tableau liste, par deck, les **questions primaires** du profil (le deck de points : « l'avance a-t-elle réduit les actions significatives adverses ? » ; le deck de combo : « le canal, les runes, la qualité de main et la densité du tour de combo sont-ils préservés ? »…).

## 2. La question qu'il pose pour le moteur

Les poids bougent avec le contexte : où vivent-ils, et comment restent-ils sans somme chiffrée ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | caractéristiques publiques et main |
| Portée | plugin (caractéristiques propres au jeu) ; idée générique |
| Nature | décision (fonction objectif) |
| Moment | partie et revue |
| Échelle | classes d'importance par caractéristique |
| Coach | niveau 2 : « pour ce deck, ce point vaut peu » |
| Dépendances | `08-6-1` (objectif), Q28 (le deck définit le plan), Q31 (index par deck), `11-9-3` |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Vocabulaire.** La *fonction objectif* du livre (`U_D`) est la règle de valeur du deck (jamais abrégée en « objectif », Q32). Elle est **l'archétype en action** : l'archétype choisit les caractéristiques et leur importance.
2. **Les « poids » sont des classes d'importance** (essentiel / utile / marginal / sans objet) sur un jeu **fini** de caractéristiques de position (points, tempo, unités en base, runes et canal, texture de main, souplesse, avantage de moteur…). Pas de coefficient chiffré (aucune calibration, `02-9`, `08-6-2`). Le jeu de caractéristiques est une donnée de plugin ; les classes sont une donnée d'archétype.
3. **Poids sensibles au rôle.** Les classes dépendent de l'**objectif de position** (pousser / tenir, `08-6-1`) : une même caractéristique peut passer d'« utile » à « essentielle » quand l'objectif change. Le Playbook tient donc une table *(archétype, objectif) → classes d'importance*, résolue dans l'**index par deck** (Q31). C'est la forme concrète de « les poids bougent avec le contexte ».
4. **Rôle dynamique = résultat d'une évaluation** (déjà décidé, `08-6-1`) : la formule du livre (signe de la différence entre pousser et tenir) est la spécification ; le moteur le calcule en classes. Rien de nouveau.
5. **Composantes primaires par archétype.** Chaque archétype déclare 2 à 3 composantes du profil qui le caractérisent (par exemple points : restriction et alignement ; combo : souplesse, conversion). Le profil affiche ces composantes en premier. C'est du contenu de Playbook (Q16), pas du code.
6. **Cohérence avec la décision du 23:34** : l'archétype (deck) définit le plan et agit par la fonction objectif ; le profil de l'IA ne fait que départager. La fonction objectif est donc **le** lieu où le deck influence l'évaluation.

**Pourquoi :** cela donne un format précis au Playbook (classes d'importance par archétype et objectif) sans introduire de chiffres.

**Alternatives considérées :** *poids numériques calibrés* : repoussés (pas de données) ; *fonction objectif unique pour tous les decks* : refusée (le livre).

**Ce qui ferait changer la décision :** si des classes d'importance ne séparent pas deux decks qu'un relecteur juge très différents (alors passer à un ordre à cinq classes).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| caractéristiques de position (jeu fini) | plugin | éléments de la fonction objectif |
| classe d'importance d'une caractéristique | donnée d'archétype | poids qualitatif |
| table (archétype, objectif) → classes | Playbook / index par deck | paramètre |
| composantes primaires d'un archétype | Playbook | paramètre d'affichage |

## 6. Ce que ça change au modèle

- **Confirme :** archétype = fonction objectif ; rôle dynamique ; index par deck.
- **Précise :** poids = classes d'importance par (archétype, objectif).
- **Questions ouvertes touchées :** Q16, Q28, Q31.

## 7. Suites

- Dictionnaire : « Objective function » (colonne moteur : classes d'importance), « Dynamic role » (déjà « objectif »).
- À tester sur : un même plateau évalué par deux archétypes (le point immédiat vaut peu pour l'un, beaucoup pour l'autre).
