# Index du règlement One Piece Card Game

> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Régénérer : `python3 tools/rules/onepiece/index-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/RULES_INDEX.md --title "Index du règlement One Piece Card Game" --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## Comment chercher

- **Numéro connu** — `grep -nE '^7\.1\.3\. ' OnePiece_Regles_completes_fr_FR.md` : des POINTS, le dernier suivi d'une espace. **Chaque point s'échappe** : dans une regex, `.` est un joker, et `^7.1.3. ` lirait aussi la forme du PDF, `7-1-3. `. Un chapitre s'écrit `## 7. Titre` (`grep -nE '^## 7\. ' OnePiece_Regles_completes_fr_FR.md`).
- **Numéro hors forme** — cinq entrées sont imprimées autrement dans le PDF (table ci-dessous) : ce document les écrit à la forme commune, et `grep`, `/rules` et le parseur les trouvent sous elle.
- **Concept nommé** — les intitulés par chapitre et la table des mots-clefs donnent le numéro.
- **Un chapitre entier** — `sections/` porte un fichier par chapitre, copie mot pour mot (`sections/07-attaques-de-carte-et-combats.md`) : le lire coûte un chapitre, pas le document. Le `grep` se fait sur `OnePiece_Regles_completes_fr_FR.md`, qui reste la seule source.
- **Aucun numéro de ligne ici**, délibérément : le numéro de règle est la seule adresse stable.

## Comptes

| Chapitres | Entrées | Profondeur 1 | Profondeur 2 | Profondeur 3 | Profondeur 4 | Profondeur 5 | Profondeur 6 |
|---|---|---|---|---|---|---|---|
| 11 | 485 | 11 | 64 | 221 | 149 | 36 | 4 |

## Chapitres

| Numéro | Chapitre | Entrées |
|---|---|---|
| 1 | Présentation du jeu | 33 |
| 2 | Informations sur les cartes | 88 |
| 3 | Les zones de jeu | 56 |
| 4 | Terminologie de base du jeu | 50 |
| 5 | Préparation d'une partie | 21 |
| 6 | Progression de la partie | 37 |
| 7 | Attaques de carte et combats | 29 |
| 8 | Activer et résoudre des effets | 79 |
| 9 | Traitement des règles | 7 |
| 10 | Mots-clés d'effet et mots-clés | 62 |
| 11 | Divers | 12 |

## Intitulés par chapitre

Profondeurs 2 et 3. Un **intitulé** est une entrée qui a des enfants et dont le texte ne finit pas comme une phrase (`. : ; ? … !`, `DON!!` excepté, une parenthèse finale ôtée) — une heuristique d'aide à la lecture : une entrée de profondeur 2 qui est un paragraphe (`7.1`) n'y figure pas, ses intitulés de profondeur 3 si.

### 1. Présentation du jeu

- `1.1` Nombre de joueurs
- `1.2` Fin de la partie
- `1.3` Principes fondamentaux
  - `1.3.9` Coût et coût d'activation

### 2. Informations sur les cartes

- `2.1` Nom de la carte
- `2.2` Catégorie de la carte
- `2.3` Couleur
- `2.4` Type
- `2.5` Attribut
- `2.6` Puissance
- `2.7` Coût
- `2.8` Texte de la carte
- `2.9` Vie
- `2.10` (Symbole) Contre
- `2.11` [Déclenchement]
- `2.12` Droit d'auteur
- `2.13` Rareté
- `2.14` Numéro de la carte
- `2.15` Symbole du bloc
- `2.16` Illustration
- `2.17` Nom de l'illustrateur

### 3. Les zones de jeu

- `3.1` Les zones
- `3.2` Le deck
- `3.3` Le deck DON!!
- `3.4` La main
- `3.5` La Défausse
- `3.6` La zone du Leader
- `3.7` La zone de Personnage
- `3.8` La zone de Lieu
- `3.9` La zone de Coût
- `3.10` La zone de Vie

### 4. Terminologie de base du jeu

- `4.1` Les effets
- `4.2` Le joueur
- `4.3` Joueur au tour actif et joueur au tour non actif
- `4.4` L'état des cartes
- `4.5` Piocher une carte
- `4.6` Application des dégâts
- `4.7` Jouer une carte
- `4.8` Jusqu'à X carte(s)
- `4.9` « De base »
- `4.10` « Si » et « puis »
- `4.11` « Quitter »
- `4.12` « Passez la puissance à 0 »

### 5. Préparation d'une partie

- `5.1` Préparer les cartes Leader, les decks et les decks DON!!
- `5.2` Préparations d'avant-partie

### 6. Progression de la partie

- `6.1` Déroulement d'un tour
- `6.2` Phase de Recharge
- `6.3` Phase de Pioche
- `6.4` Phase DON!!
- `6.5` Phase Principale
  - `6.5.3` Jouer une carte
  - `6.5.4` Activer l'effet d'une carte
  - `6.5.5` Donner des cartes DON!!
  - `6.5.6` Combat
- `6.6` Phase de Fin

### 7. Attaques de carte et combats

- `7.1.1` Étape d'Attaque
- `7.1.2` Étape de Blocage
- `7.1.3` Étape de Contre
- `7.1.4` Étape de Dégâts
- `7.1.5` Fin du combat

### 8. Activer et résoudre des effets

- `8.1` Les effets
- `8.2` Effets valides et invalides
- `8.3` Coût d'activation et conditions
- `8.4` Activation et résolution
- `8.5` Activation d'une carte et activation d'un effet
- `8.6` Ordre de résolution des effets

### 9. Traitement des règles

- `9.1` Principes du traitement des règles
- `9.2` Traitement de la défaite

### 10. Mots-clés d'effet et mots-clés

- `10.1` Mots-clés d'effet
  - `10.1.1` [Initiative]
  - `10.1.2` [Double attaque]
  - `10.1.3` [Exil]
  - `10.1.4` [Bloqueur]
  - `10.1.5` [Déclenchement]
  - `10.1.6` [Initiative : Personnage]
  - `10.1.7` [Imblocable]
- `10.2` Mots-clés
  - `10.2.1` KO
  - `10.2.2` [Activation : Principale]
  - `10.2.3` [Principale]
  - `10.2.4` [Contre]
  - `10.2.5` [En attaquant]
  - `10.2.6` [Jouée]
  - `10.2.7` [Fin de votre tour]
  - `10.2.8` [Fin du tour adverse]
  - `10.2.9` [DON !! xX]
  - `10.2.10` DON!! -X
  - `10.2.11` [Votre tour]
  - `10.2.12` [Tour adverse]
  - `10.2.13` [Une fois par tour]
  - `10.2.14` Défausser
  - `10.2.15` [En bloquant]
  - `10.2.16` [Attaque adverse]
  - `10.2.17` [En cas de KO]

### 11. Divers

- `11.1` Boucles infinies
- `11.2` Révéler des cartes
- `11.3` Regarder les zones secrètes

## Mots-clefs du chapitre 10

La forme IMPRIMÉE par le règlement, espaces comprises — c'est elle que `grep` trouve.

| Forme imprimée | Définie en | Famille |
|---|---|---|
| [Initiative] | `10.1.1` | `10.1` Mots-clés d'effet |
| [Double attaque] | `10.1.2` | `10.1` Mots-clés d'effet |
| [Exil] | `10.1.3` | `10.1` Mots-clés d'effet |
| [Bloqueur] | `10.1.4` | `10.1` Mots-clés d'effet |
| [Déclenchement] | `10.1.5` | `10.1` Mots-clés d'effet |
| [Initiative : Personnage] | `10.1.6` | `10.1` Mots-clés d'effet |
| [Imblocable] | `10.1.7` | `10.1` Mots-clés d'effet |
| KO | `10.2.1` | `10.2` Mots-clés |
| [Activation : Principale] | `10.2.2` | `10.2` Mots-clés |
| [Principale] | `10.2.3` | `10.2` Mots-clés |
| [Contre] | `10.2.4` | `10.2` Mots-clés |
| [En attaquant] | `10.2.5` | `10.2` Mots-clés |
| [Jouée] | `10.2.6` | `10.2` Mots-clés |
| [Fin de votre tour] | `10.2.7` | `10.2` Mots-clés |
| [Fin du tour adverse] | `10.2.8` | `10.2` Mots-clés |
| [DON !! xX] | `10.2.9` | `10.2` Mots-clés |
| DON!! -X | `10.2.10` | `10.2` Mots-clés |
| [Votre tour] | `10.2.11` | `10.2` Mots-clés |
| [Tour adverse] | `10.2.12` | `10.2` Mots-clés |
| [Une fois par tour] | `10.2.13` | `10.2` Mots-clés |
| Défausser | `10.2.14` | `10.2` Mots-clés |
| [En bloquant] | `10.2.15` | `10.2` Mots-clés |
| [Attaque adverse] | `10.2.16` | `10.2` Mots-clés |
| [En cas de KO] | `10.2.17` | `10.2` Mots-clés |

## Numéros imprimés hors forme

Des défauts du document officiel : le PDF les imprime sans leur point final ou avec des points parmi des numéros à tirets. Ce document les écrit à la forme commune (ADR 0183), et `convert-rulebook.py --anomalies` les publie.

| Imprimé dans le PDF | Dans ce document | Texte |
|---|---|---|
| `2-13` | `2.13.` | Rareté |
| `3-1-3` | `3.1.3.` | Chaque joueur possède une zone de chaque, sauf indication contraire. |
| `8-1-3-4` | `8.1.3.4.` | Les « effets de remplacement » sont les effets dont le texte comprend… |
| `8.4.` | `8.4.` | Activation et résolution |
| `8.6.3.` | `8.6.3.` | Si la fenêtre d'activation d'un effet est satisfaite en activant une… |

## Renvois d'un chapitre vers un autre

Les numéros que le texte d'une entrée cite dans un AUTRE chapitre que le sien — `(voir 6.5.3.1.)`, `« 6.6. Phase de Fin »`, `(Voir 9. Traitement des règles)`. Un chapitre cité seul apparaît sous son numéro.

| Depuis | Vers | Renvois | Numéros cités |
|---|---|---|---|
| 1 | 6 | 1 | `6.5.3.1` |
| 1 | 8 | 1 | `8.3` |
| 1 | 9 | 1 | `9` |
| 2 | 6 | 1 | `6.5.3.1` |
| 2 | 7 | 1 | `7` |
| 4 | 10 | 2 | `10.1`, `10.1.5` |
| 5 | 8 | 1 | `8.1.3.4.3` |
| 6 | 7 | 1 | `7` |
| 7 | 6 | 2 | `6.5.6`, `6.5.2` |
| 7 | 10 | 2 | `10.1.5`, `10.2.1` |
| 8 | 6 | 1 | `6.5.4` |
| 8 | 10 | 1 | `10.2.13.5` |
| 10 | 3 | 1 | `3.1.6` |
| 10 | 6 | 1 | `6.6.1.1` |
| 10 | 7 | 4 | `7.1.1`, `7.1.2.2`, `7.1.1.3` |
| 10 | 8 | 1 | `8.3.1.3` |
