# Cyberpunk — E4 : Construction de deck — cadrage

**Ouvert le 2026-12-05** sur la demande de Raulnet : « Un point qu'on peu faire c'est cadre le deck builder ». Ce document est le cadrage proposé par Fable ; les fiches de task s'écrivent après les réponses de Raulnet aux questions ci-dessous. Aucune task n'est lancée.

## Ce qu'un deck Cyberpunk est, d'après le règlement (révision « NOV 17, 2026 »)

| Règle | Ce qu'elle dit |
|---|---|
| 7.3 | un deck légal : **3 Legends** et un **main deck de 40 à 50 cartes** qui ne sont pas des Legends |
| 7.3.1 | pas deux Legends du même nom |
| 7.3.3 | au plus **3 exemplaires** d'une carte de même nom **et** même sous-titre, quel que soit son numéro |
| 3.20.3 à 3.20.5 | les **limites de RAM** : chaque Legend ajoute sa RAM à la limite de sa couleur (0 par défaut dans les quatre couleurs) ; une carte du main deck n'entre que si sa RAM est inférieure ou égale à la limite de sa couleur |
| 7.3.5 | une carte peut porter une restriction ou une exception à ces règles |
| 7.3.6 | chaque carte doit être légale dans le format joué |
| 7.2 | six dés (d4 à d20) : toujours les mêmes, rien à construire |
| 1.7.1 | le règlement nomme un « side deck » sans le définir nulle part ailleurs |

## Ce que le corpus donne (mesuré sur les 154 cartes)

- 29 Legends pour 26 noms : trois noms sont portés par plusieurs Legends (Goro Takemura, Jackie Welles, V) — la règle 7.3.1 a donc des cas réels.
- Toutes les Legends à RAM en ont 2 dans leur couleur ; deux Legends n'ont pas de RAM. Avec trois Legends, la limite d'une couleur va de 0 à 6. Les autres cartes ont une RAM de 1 à 6 (61 à 2, 27 à 1, 21 à 3, 13 à 4, une à 5, une à 6).
- Aucun couple nom + sous-titre n'est porté par deux cartes différentes : « 3 exemplaires » se compte par carte, toutes impressions confondues.
- La source donne une légalité par format : `standard` (153 légales, 1 non) et `sealed` (154 légales).
- Aucune carte du corpus n'imprime une exception aux règles de construction (à vérifier par le relevé de la première task).

## Ce que le dépôt a déjà

- Les contrats optionnels du Core : `DeckLegalityInterface` (la checklist de construction, chaque ligne avec sa règle) et `DeckBuilderInterface` (le gabarit de l'écran et son contexte) ; `Deck`, `DeckCard` (avec une section opaque que le plugin possède), `card_legality` (saisie à la main, jamais écrite par un importeur).
- Le précédent de One Piece, en deux paliers : A, un deck s'importe d'une liste, se lit et se dit légal ; B, un constructeur à l'écran propre au jeu, avec sa feuille de design. Aucune classe n'en est reprise ([ADR 0064](../../../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).
- Le catalogue de cartes du plugin et ses filtres (cyberpunk E2/5.1 à 5.3), que le constructeur réutilise pour chercher une carte.
- Aucun guide de design pour l'écran du constructeur Cyberpunk : `.local/design/cyberpunk/` ne porte que la fiche détail et les notes du plateau.

## Le format de liste — le deck de référence de Raulnet

Raulnet, le 2026-12-05 : « j'ai importer un deck dans .local/CyberpunkTCG/decks, voici un deck de reference au format offciel ». Le fichier est `.local/CyberpunkTCG/decks/gig_control.txt` (hors dépôt) ; la première task du palier A le fait entrer dans `src/Plugin/CyberpunkTCG/Resources/Decks/`.

```
# gig control

// Legends (3)
1 Hanako Arasaka: Daughter of the Emperor
…
// Units (15)
3 Corpo Security
…
// Gears (12)
// Programs (13)
```

Sa forme : un titre `# nom`, une section par type de carte `// Section (compte)`, puis une ligne `quantité Nom: Sous-titre` (le nom seul quand la carte n'a pas de sous-titre) ; aucun numéro de collection, aucun Set, aucune impression.

Confronté au corpus par Fable :

- les 18 noms se résolvent tous, par le nom affiché exact ;
- les comptes annoncés sont justes : 3 Legends, 15 Units, 12 Gears, 13 Programs — un main deck de 40 cartes ;
- chaque carte est dans la section de son type ; aucune ne dépasse 3 exemplaires ;
- les limites de RAM tiennent : Hanako Arasaka (Green 2), Padre (Green 2) et Kerry Eurodyne (Yellow 2) donnent Green 4 et Yellow 2, et aucune carte du main deck ne dépasse la limite de sa couleur (la plus haute est Green 3) ;
- toutes sont légales en `standard`.

Ce deck est donc légal par les règles 7.3 et 3.20 : il sert de premier cas vert de la checklist. La question 2 ci-dessous est close ; la liste ne nommant aucune impression, elle va dans le sens « un deck porte la carte » pour la question 5, sans la trancher.

## Le découpage proposé

**Palier A — un deck s'importe, se lit et se dit légal** (aucun écran nouveau) :

| Task | Titre | Vague |
|---|---|---|
| 1.1 | Les sections d'un deck Cyberpunk (Legends, main deck) et son format de liste | V1 |
| 1.2 | Les cartes qui modifient la construction, en liste suivie (relevé sur le corpus et la FAQ) | V1 |
| 2.1 | `CyberpunkDeckListParser` | V2 |
| 2.2 | `CyberpunkRamLimits` — les limites de RAM d'un trio de Legends | V2 |
| 2.3 | `CyberpunkCopyLimit` — trois exemplaires par nom et sous-titre | V2 |
| 3.1 | `CyberpunkDeckLegality` — la checklist, chaque ligne avec sa règle | V3 |
| 3.2 | `CyberpunkDeckImporter` | V3 |
| 4.1 | `cyberpunk:decks:import`, câblé dans `make db` | V4 |
| 5.1 | `/decks` lit un deck Cyberpunk et sa légalité | V5 |

**Palier B — composer un deck à l'écran** (ouvert après avoir vu le palier A, et après un guide de design) :

| Task | Titre | Vague |
|---|---|---|
| 1.3 | La feuille du constructeur Cyberpunk entre dans le dépôt | V1 |
| 3.3 | `CyberpunkBuildCatalog` — le catalogue du constructeur, borné par les limites de RAM du deck | V3 |
| 3.4 | `CyberpunkDeckMutator` | V3 |
| 3.5 | `CyberpunkDeckSerializer` | V3 |
| 4.2 | L'API du constructeur Cyberpunk | V4 |
| 5.2 | L'écran du constructeur Cyberpunk | V5 |
| 5.3 | L'import d'une liste dans le constructeur | V5 |

## ⚖️ Questions pour Raulnet, avant d'écrire les fiches

1. **Deux paliers, comme One Piece ?** A d'abord (importer, lire, dire légal), B ensuite (l'écran). Ou l'écran tout de suite.
2. ~~**Le format de liste.**~~ Close : le deck de référence ci-dessus donne le format.
3. **Le format de jeu.** La source dit chaque carte légale ou non en `standard` et en `sealed`. Le constructeur contrôle-t-il `standard` par défaut, les deux, ou aucun pour commencer ? Cette légalité s'écrirait dans `card_legality`, que les importeurs n'écrivent pas aujourd'hui (elle est saisie à la main).
4. **Le « side deck ».** Le règlement le nomme une fois sans le définir. On l'ignore, ou une section lui est réservée ?
5. **Une carte, quelle impression ?** Un deck porte-t-il la carte (une ligne par carte, son impression par défaut à l'affichage) ou une impression choisie (français, alt-art) ?
6. **L'écran du palier B.** Un guide de Claude Design d'abord, comme pour One Piece, ou le constructeur commun de la plateforme habillé en Neon Rift.
7. **Les six dés.** Rien à construire : on ne les montre pas dans le deck, d'accord ?

## Hors périmètre de l'étape

L'analyse de deck (KPI), le moteur, un mode « sealed » qui ouvre des boosters.
