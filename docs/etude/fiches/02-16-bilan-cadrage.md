# Bilan du cadrage (unités 02 et 16)

*2026-10-21 — brouillon Claude, révisé après discussion avec Raulnet ; **fiches validées le 2026-10-21**. Fiches : `02-9-valeur-comparative.md`, `02-9-notation-v-d.md`, `16-109-limites.md`.*

## Ce que le cadrage établit

Le livre se présente comme un **langage structuré pour comparer des décisions**, pas comme un modèle résolu de Riftbound. Il dit lui-même que sa force est la **revue de partie et le test structuré**, pas le calcul en partie.

## Ce que ça confirme

- Valeurs **relatives, non des probabilités** (3.5) ; analyse détaillée **sur snapshot** avec le même code (3.4) ; information en **croyance** pendant la partie (3.3) ; verdict sans jugement au résultat (3.5).

## Ce que ça change

1. La valeur ne se lit qu'**avec son contexte d'évaluation** (deck, modèle adverse, cases d'information, version) : nouvel objet du contrat.
2. L'évaluation prend **plus que l'état** : le modèle de l'adversaire et la configuration d'information ont leur place dans la signature, même si la première version les simplifie.
3. Les limites du livre deviennent des **engagements du coach** (pas de probabilité, verdict conditionnel, contrefactuel avec modèle adverse, connaissance versionnée, tactique laissée au moteur de règles).

## Ce que ça contredit

Rien dans les décisions posées.

## Nouvelles questions ouvertes

- **Q14** — Le livre définit `θ(S)` comme le minimum qu'une action doit atteindre pour être significative, et il dépend de l'état et du deck : un seuil **absolu** est donc plausible avec une échelle ancrée. À vérifier au chapitre 5 : bouge-t-il avec l'état ?
- **Q15** — Le livre est incohérent : p. 9 `A(S)` = actions significatives ; §5.1 `A(S)` = toutes les actions disponibles. Lecture proposée : `A(S)` = actions possibles (plugin), `D(S)` = sous-ensemble au-dessus du seuil. À confirmer au chapitre 5.
- **Q16** (nouvelle) — Forme d'une entrée de Playbook : un **jeu** composé d'étapes, avec préconditions, relations d'habilitation (« consolider » rend l'attaque possible) et conditions d'abandon.
- **Q17** (nouvelle) — Méthode d'ancrage de l'échelle (0-10 provisoire) : bandes sémantiques et positions de référence jugées à la main ; **Utrecht = première position de référence et scénario de test, mais insuffisant seul** ; test d'accord entre relecteurs.
- **Q18** — Frein à l'oscillation entre plans. **Q19** — Vocabulaire et taille du portefeuille de plans. **Q20** — Le bluff : couche attachée (recommandé) ou plan. **Q21** — Format et emplacement des scénarios de test scriptés. **Q22** — Magasin des Plays (forme, portée commun / dédié, statuts, versions, validation). Voir `../notes/`.

## Décisions validées (2026-10-21)

| Fiche | Décision proposée |
|---|---|
| `02-9-valeur-comparative` | **niveau absolu par option, ancré par bandes, non probabiliste** (remplace « ordinal ») ; échelle native par indicateur ; coefficient de lecture = affichage seul ; valeur toujours accompagnée de son contexte d'évaluation |
| `02-9-notation-v-d` | signature de l'évaluation = (vue, objectif du deck, modèle adverse, information, horizon) ; modèle adverse minimal au début mais présent dans le contrat |
| `16-109-limites` | cinq engagements du coach, à reprendre dans la guideline |

## Dictionnaire à mettre à jour après validation

- Ajouter « Contexte d'évaluation » (terme du projet).
- Compléter la colonne *Moteur* de « Strategic State ».
- « Verdict conditionnel » / « Condition de renversement » : retenus comme forme du verdict coach (à confirmer au chapitre 9).

## Suite

Chapitre 4 (information), en priorité : plage de continuations (`ε`), ligne normale, baseline, asymétrie de l'inférence — et le point d'appui du **bluff**.
