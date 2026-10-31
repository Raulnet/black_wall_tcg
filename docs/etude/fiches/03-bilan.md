# Bilan du chapitre 1 (unité 03, états stratégiques)

*Établi le 2026-10-31 — brouillon Claude, à valider par Raulnet. Trois fiches : `03-1-1-plateau-et-partie`, `03-1-2-etat-strategique`, `03-1-3-etats-plutot-que-coups`. Décisions **proposées, en attente de validation**. Chapitre étudié après les chapitres 4 à 9 : il en est la source, et ses fiches disent surtout d'où viennent des décisions déjà prises.*

## Ce que le chapitre établit

L'objet évalué n'est pas le plateau mais l'**état stratégique** : visible, caché et système. Un coup n'a de valeur que par l'état qu'il crée, et cet état se juge à l'**ensemble des futurs** qu'il ouvre, en moyenne pondérée et jamais au meilleur futur. La première confusion entre joueurs est de prendre le champ de bataille pour le plateau.

## Ce que ça confirme

- La signature de l'évaluation (`02-9-notation-v-d`) et le contexte d'évaluation (`02-9-valeur-comparative`).
- La croyance en partie, la vérité en analyse (décision 3.3) ; Connaissance régénérable, Projection conservée (note du 2026-10-21).
- La ligne comme unité (`08-6-2`), la distribution de futurs (`11-9-2`), les portes terminales (`12-9-17`), la mauvaise victoire (`10-8-2`), l'alignement séparé.

## Ce que ça change

1. **Deux lectures d'état** (présence en base, présence par champ de bataille) à la place de l'agrégat `on_board` (règle 106).
2. **L'état stratégique est un composite** : vue du jeu + Connaissance du Snapshot de l'IA + termes dérivés à la demande ; rien de nouveau n'est stocké.
3. **La politique `best_after` est la formule du livre tronquée au premier pas** : ce que l'étude livre est la continuation, en classes.
4. **Le principe « états plutôt que coups » est la porte 5** de l'arbitrage, jamais une porte antérieure.
5. **Lecture double de `D(S)`** (soi et l'adversaire) après chaque option.

## Ce que ça contredit

Rien dans les décisions posées.

## Nouvelles questions ouvertes

- **Q40 — tranchée (2026-10-31, Raulnet)** : par lieu (deux lectures en Duel, trois à trois joueurs), quatre lectures séparées par lieu : unités, Might engagée, carte cachée (Hidden, 811), équipement déployé (Deploy, 830). Voir `03-1-1` §8.
- **Q28 — tranchée (2026-10-31, Raulnet)** : le profil de risque (prudent / optimiste) est d'abord une classe d'archétype (fonction objectif), le réglage d'IA ne fait que départager. Voir `07-5-4` §8.

## Vérifications faites (2026-10-31, dans le code)

- `Game/Decision/Scoring/StateReading.php` : quatre lectures (`points` 194, `hand` 108.7, `might` 142.4.b, `on_board` 106), toutes en différence, aucune par zone ; le docblock admet qu'un gain au-delà du pas simulé est invisible.
- `Game/Decision/Scoring/BestAfterStatePolicy.php` : chaque candidat est joué sur une copie, l'état résultant est noté avec les poids du profil (`uniform` par défaut).
- `Game/ZoneId.php` : `Base`, `Battlefield` et `Board` (agrégat 107) sont trois valeurs distinctes : la séparation proposée ne demande aucune zone nouvelle.

## Vérifications à faire

- Le look-ahead (`RiftboundLookahead`) accepte-t-il un horizon de deux pas, et à quel coût ?
- La vue d'un siège expose-t-elle la composition de chaque champ de bataille séparément de la base ?

## Suite

Chapitre 2 (`04-bilan`) : la fonction objectif du deck et la contrainte de budget, puis chapitre 3 (`05-bilan`).
