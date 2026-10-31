# Bilan du chapitre 9 (unité 11) — revue pratique

*Établi le 2026-10-23. Six fiches. Toutes les décisions sont **proposées, en attente de validation**.*

## Ce que le chapitre apporte

Le chapitre ne crée pas de théorie : il donne la **forme de sortie** du coach et du protocole de test. Une méthode en deux passes (cinq questions, puis outils techniques seulement en cas de désaccord), des **distributions de futurs** plutôt que la meilleure branche, un **profil de qualité stratégique** à sept composantes sans score agrégé, des poids qui dépendent du deck et du rôle, un protocole de test, et un verdict transparent « préférer A parce que… ; confiance… ; renverser si… ».

## Fiches

| Fiche | Décision proposée |
|---|---|
| `11-9-1-boucle-de-revue-en-deux-passes` | gabarit en cinq lignes par défaut ; détail technique à la demande ; phrase finale toujours en langage de jeu |
| `11-9-2-distributions-de-futurs` | sortie d'une option = triplet propre / gênée / punitive ; valeur attendue + pire cas ; jamais la meilleure branche |
| `11-9-3-profil-de-qualite-strategique` | sept composantes en classes ; quatre sorties (ligne préférée, composantes porteuses, hypothèse décisive, condition de renversement) ; confiance ; le profil explique, la chaîne d'arbitrage décide |
| `11-9-4-fonction-objectif-et-roles-dynamiques` | poids = classes d'importance par (archétype, objectif), dans l'index par deck ; composantes primaires par archétype |
| `11-9-5-rappels-formels` | rien ne contredit les chapitres 2-6 ; une non-action ne supprime jamais une branche ; punition préparée dans la pression |
| `11-9-6-protocole-de-test-et-matrice` | protocole = format de scénario ; test verdict + explication ; prédictions révisées conservées |

## Ce que ça confirme

- Pas de score agrégé (le livre l'a retiré) ; vecteur de coût ; valeur attendue + pire cas (Q28).
- Candidat (c) de Q13 (profil de qualité) devient concret ; la chaîne d'arbitrage décide, le profil explique.
- Le deck agit par sa fonction objectif ; le profil de l'IA ne fait que départager.

## Réponses aux questions du plan

- « Valeur seule ou distribution ? » → distribution résumée en classes.
- « Les poids bougent avec le contexte » → classes par (archétype, objectif) dans l'index par deck.
- « Protocole de test = jeu de non-régression » → oui, avec un test d'explication en plus du test de verdict.

## Questions ouvertes touchées

- **Q13, Q22, Q34** : forme de sortie, profil, chaîne d'arbitrage.
- **Q16, Q21** : contenu de Playbook (composantes primaires, scénarios).
- **Q28, Q31** : fonction objectif et index par deck.

## Limite connue

Les formules du texte extrait sont dégradées (le fichier le signale) ; avant de figer une formule du chapitre, relire le PDF original.

## Suite

Bilan du cas d'Utrecht (`12-bilan`), puis relecture par Raulnet des chapitres 5 à 9 avant la mise à jour du document du Project.
