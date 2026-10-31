# Le cas d'Utrecht : premier jeu de test — fiche d'étude

| | |
|---|---|
| **Concept** | Cas reproductible (finale d'un qualifier régional, partie 1) comme banc d'essai : listes ouvertes, position figée, verdicts conditionnels des deux joueurs, conditions de renversement |
| **Source** | Unités `12` et `13`, p. 98-105 — [`12-section-9-17-terminal-state-priority-utrecht-case-study.md`](../../books/mathematics-of-winning-positions/document/sections/12-section-9-17-terminal-state-priority-utrecht-case-study.md) et [`13-case-study-decklists.md`](../../books/mathematics-of-winning-positions/document/sections/13-case-study-decklists.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **proposée : le cas devient le scénario de référence n° 1, en deux décisions (le placement d'Azir, la ligne de Viktor) avec verdicts attendus et conditions de renversement ; vérifier la présence des cartes dans notre base** — *en attente de validation* |

## 1. L'idée

Un cas reproductible : un joueur de légende Azir (score 5) contre un joueur de légende Viktor (score 6), listes publiques, victoire à 8. Deux décisions. (A) Le joueur d'Azir doit choisir comment répartir ses petits soldats de sable après une grande carte de génération : garder de la puissance défensive, ou engager tout pour avoir le tour suivant (double conquête). Il termine le tour sans rune disponible. Le livre juge son choix « probablement correct » : conditionnel à l'absence d'un placement qui bloque la ligne terminale adverse *et* préserve un vrai tir de partie. (B) Le joueur de Viktor, avec huit runes, des jetons, trois unités et trois cartes connues de sa main, a une séquence légale qui marque deux points d'un coup (retirer l'équipement qui gonfle l'occupation adverse, attaquer avec les jetons, étourdir une unité, conquérir un lieu, puis passer au second lieu avec une unité de Viktor et finir par un effet de champ de bataille) : il ne la joue pas et prépare un maintien. Verdict : **clairement incorrect**, conditionnel à la reconstruction. Après cela, Azir se réactive, redistribue ses équipements et gagne.

Les profils des deux joueurs sont donnés composante par composante, avec leurs conditions de renversement (rune manquante, attaquant indisponible, total de puissance faux, étape de timing illégale, réponse d'Azir oubliée).

## 2. La question qu'il pose pour le moteur

Le plan le décrit comme le **premier jeu de test** : position figée → verdict attendu → condition de renversement. Que faut-il avoir dans le moteur pour le jouer ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | position reconstruite (état complet) ; listes ouvertes (information de deck connue) |
| Portée | scénario propre à Riftbound (plugin) |
| Nature | test |
| Moment | développement ; démonstration pour le coach |
| Échelle | verdicts conditionnels |
| Coach | niveau 3 pour la ligne terminale ; niveau 2 pour le placement |
| Dépendances | `12-9-17-priorite-a-l-etat-terminal`, `11-9-6`, `11-9-3`, Q21, Q38 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Deux scénarios de référence distincts** : *Utrecht-A* (placement : décision sous incertitude, comparaison de futurs, verdict « probablement correct » et sa condition de renversement) ; *Utrecht-B* (balayage terminal : la porte 1 est ouverte, verdict « clairement incorrect de ne pas la jouer »). Les deux suivent la norme du cas reproductible (`11-9-6`).
2. **Test d'explication (`11-9-6`)** : pour B, le moteur doit non seulement préférer la ligne terminale mais **la trouver** (séquence exacte), classer la porte 4 comme « aucune réponse possible » (aucune rune prête chez l'adversaire) et signaler l'erreur de hiérarchie à la ligne jouée. Pour A, les composantes porteuses attendues sont *alignement* et *conversion* en faveur, *souplesse* et *risque* contre ; hypothèse décisive : « la ligne terminale adverse existe ou non ».
3. **Conditions de renversement testées comme variantes** : on dégrade la position (une rune de moins, un attaquant retiré, un total de puissance modifié, une réponse ajoutée) et on vérifie que la porte 1 se ferme et que le verdict bascule vers la comparaison de futurs. C'est exactement la liste du livre.
4. **Listes ouvertes = information de deck connue** : la plage adverse part des listes (cartes d'interaction, finisseurs) ; c'est le cas « inféré (decklist, comptage) » de la grille d'information. Le test vérifie que la plage contient bien les finisseurs connus.
5. **Vérification des cartes dans notre base (faite, 2026-10-23).** Sur le fichier de cartes normalisé : toutes les cartes des deux listes principales et les champs de bataille sont présents **sauf deux cartes de légende** (`Azir, Emperor of the Sands` et `Viktor, Herald of the Arcane`), absentes sous ces noms (le fichier contient d'autres versions des deux personnages). **À vérifier** : où sont stockées les légendes (autre fichier, autre nom) et si leurs AST sont présentes ; sans elles le scénario ne se joue pas. Aucune hypothèse sur le reste.
6. **Quantité de travail.** La position complète (unités, équipements, puissances, effets de champ de bataille) doit être reconstruite à la main depuis le livre et la VOD citée ; le texte du livre est protégé, donc la fiche de scénario ne recopie pas le texte : elle donne des références (p. 99-101) et nos mots.

**Pourquoi :** c'est le seul cas du livre qui contient un état terminal, une décision sous incertitude et une erreur de hiérarchie dans la même partie, donc le meilleur premier test du moteur et du coach.

**Alternatives considérées :** *scénarios inventés d'abord* : repoussé (le cas réel est reproductible et corrige une erreur humaine connue) ; *un seul scénario* : refusé (deux décisions de nature différente).

**Ce qui ferait changer la décision :** si la reconstruction de la position n'est pas assez précise pour rejouer la séquence (alors on prend le placement seulement, sans la ligne terminale).

## 5. Variables isolées

*Aucune nouvelle.* Le cas réutilise les variables du catalogue ; il ajoute deux scénarios de référence.

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| scénario Utrecht-A (placement) | donnée de test | jeu de non-régression |
| scénario Utrecht-B (balayage terminal) | donnée de test | jeu de non-régression |

## 6. Ce que ça change au modèle

- **Confirme :** terminal en première porte ; test de verdict + explication ; information de deck connue.
- **Questions ouvertes touchées :** Q13, Q21, Q38 ; nouvelle Q39 (présence des légendes dans la base et dans l'AST).

## 7. Suites

- Dictionnaire : pas de nouveau terme.
- **À vérifier** : légendes absentes du fichier de cartes ; règle du dernier point dans la simulation.
- À tester sur : Utrecht-A et Utrecht-B, puis leurs variantes de renversement.
