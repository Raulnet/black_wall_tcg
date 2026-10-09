# Task 13 — UX : Combat, Showdown, et la V1.5 (Drag & Drop, multi-sélection, log)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Volet UX, dernière tranche. Dépend de : 10-12 côté front, 06 côté moteur (Combat et
Showdown réels). La partie V1.5 (Drag & Drop, log, raccourcis) peut suivre de peu.**

## Objectif

Un Combat se joue **dans** le plateau — le Battlefield concerné mis en avant, le reste
atténué, jamais un écran séparé (§54) — et les confort V1.5 du document UX arrivent :
Drag & Drop avec alternative clic garantie, déplacement multi-Units, Game Log, raccourcis
clavier.

## Références

- UX : §52-54 (Showdown, Combat, pas de changement de page), §60 du document métier
  (choix du Staged), §19-22 et §27-28 (Drag & Drop, Move multiple), §69-70 (logs),
  §73-74 (vitesse, clavier), §87 (matrice), §101 (V1.5).
- Design : §12.9 (le plateau et ses limites de chevauchement), §12.12 (`showdown` =
  « plateau restreint aux Action/Reaction »).
- Repo : task-06 (la structure Combat dans le state et la projection), `.agent/frontend.md`
  (pas de chaîne d'assets — le Drag est du pointer-events vanilla, pas une librairie).

## Spécification

### 1. Combat et Showdown dans le plateau (§52-54)

Le Battlefield du Combat/Showdown est renforcé, le reste du Board légèrement atténué, le
contexte global conservé (§53). Bannière de Showdown avec le Battlefield nommé (§52). Les
trois Steps du Combat (task-06) s'animent comme des pas — rien de nouveau côté flux, la
task-12 a déjà la file. Les désignations Attacker/Defender et les dégâts marqués viennent
de la projection.

**Le choix d'un Staged** (plusieurs Showdowns/Combats constatés par un Cleanup) : les
Battlefields candidats surlignés, clic pour choisir — sur le Board, pas en modale (§56).
⚖️ vocabulaire : le kind de cette attente n'est pas évident (`choice` cite la 750, un
choix modal d'effet — choisir un Battlefield en 323.12/13 n'en est pas un). **Le
vocabulaire fermé ne s'étend jamais en passant** : si `choice` ne convient pas, c'est une
conversation avec Raulnet au moment où la task-06 crée l'attente, et cette tâche en rend
juste le verdict à l'écran.

### 2. Drag & Drop (§19-22, V1.5)

> **La moitié « jouer une Unit vers une Location » est LIVRÉE (2026-08-16, demande de
> Raulnet), et le moteur qui la rendait possible avec elle.** Ce qui reste de cette section
> est le **Standard Move** et le **Gear** — le même module, deux familles d'actions de plus.
>
> Ce qui a été fait, et ce que ça a coûté :
>
> - **la 355.2 a eu son producteur** : `RiftboundPlayableCards` énumère les Locations valides
>   d'une unité (Base + Battlefields contrôlés), `RiftboundTurnActions` en fait une action par
>   destination — `play:{instance}:{location}`, la forme de `move:` — et `PlayCard` fait entrer
>   l'unité **là** plutôt qu'à la Base. Un sort n'en porte aucune : la 355.2 dit « *For Units* » ;
> - **`public/js/session-drag.js`** : API HTML5 native, aucune librairie. Les cases valides
>   viennent de `legalActions` filtrées sur la carte saisie, jamais d'une légalité dérivée ;
> - **`.fx-drop` du thème** est employé tel quel ; `.is-over` (survol) et la case d'un
>   Battlefield — qui n'est pas un `.rb-bd__slot` — sont dans `rb-bd-drop.css`, **à remonter au
>   design** ;
> - **le chemin clic est resté complet et s'est ÉTENDU** : le panneau de sélection rend un bouton
>   `Play` par Location, sans quoi le glissé aurait été le seul chemin vers un Battlefield ;
> - **un défaut trouvé au passage, plus vieux que la tranche** : les bandes de Battlefield étaient
>   rendues **vides**, donc une unité qui y arrivait disparaissait de l'écran — vrai depuis le
>   Standard Move de la task-06. `buildBattlefields()` les peuple, en lisant `controllerIndex` et
>   jamais une convention de position.
>
> **Un drop hors zone valide ne fait rien et n'anime rien** : §22 demandait un « retour animé »,
> et le navigateur le fait déjà — annuler un glissé HTML5 ramène la carte. En ajouter un second
> serait une animation par-dessus celle du système.

- **Vanilla pointer-events**, aucune librairie (pas de chaîne d'assets ; une lib par CDN
  serait une décision d'architecture à discuter, pas un réflexe).
- Uniquement là où le geste EST un déplacement : ~~jouer une Unit vers une Location~~,
  Standard Move, Gear (§19). Au dragstart, les destinations valides de `legalActions`
  se surlignent ; un drop hors zone valide = retour animé, **aucune Command émise**
  (§22) ; un drop valide = la même Command que le chemin clic (§21).
- **L'alternative clic reste complète** (RFT-UX-006) : le Drag n'est jamais le seul
  chemin — c'est déjà ce que la task-11 a livré, ne rien y retirer.
- **Le Standard Move a une moitié déjà écrite et une qui manque** : `move:{id}:{location}`
  porte déjà sa destination et `session-drag.js` saurait la lire, mais `reflectDraggable()`
  ne marque **que les mains** — bouger une unité du plateau est la 144, pas la 353, et
  l'ouvrir demande de décider ce qu'un glissé depuis le plateau signifie quand la carte y
  est déjà.

### 3. Move multiple (§28)

Multi-sélection au clic (Shift+clic, ou mode sélection au tap), puis destination — le
moteur (task-06) dit si le Move groupé est UNE Game Action ou N ; le front n'invente pas
de groupage que `legalActions` ne propose pas.

### 4. Game Log (§69) et raccourcis (§74)

- Le log simplifié se lit depuis **ce qui existe** : la suite des snapshots (les pas) et
  `session-decisions` via `GET /journal` — aucun flux nouveau, vocabulaire Riftbound.
  Le log détaillé (§70) est V2, écarté nommé.
- Raccourcis : ESC (cancel), ENTER (confirm sans ambiguïté), ESPACE (masquer la main) —
  jamais un raccourci qui contourne une validation (§74) ; P/E optionnels.

## Décisions ouvertes ⚖️

- Le kind du choix de Staged (§1) — au moment où la task-06 le produit.
- L'emphase Combat : **livraison design ou CSS custom** (même arbitrage par composant que
  les tasks 11-12 — le thème n'a pas de vocabulaire Combat aujourd'hui).
- La vitesse d'animation en partie CPU vs CPU (§73) : utile tôt pour regarder les parties
  de mesure — à confirmer comme ajout V1.5 plutôt que V2.

## Critères d'acceptation

- Un Combat complet se joue et se regarde sans quitter le plateau ; l'humain en Showdown
  voit ses seules cartes à permission Action/Reaction jouables (couple
  `data-state`/`[data-playable]`).
- Chaque interaction Drag a son équivalent clic vérifié ; un drop invalide n'émet aucune
  requête (onglet réseau vide sur l'essai).
- Le log d'une partie se lit en vocabulaire Riftbound et cite les mêmes faits que le
  journal des décisions.
- Zéro librairie ajoutée, zéro `style=""` inline, `make test`/`make stan` muets.

## Hors périmètre

Replay UI, What-If UI, Spectator UI, Debug UI, mode MANUAL, accessibilité avancée, tactile
(V2 — mais ne rien concevoir d'inadaptable au tactile, §76) ; toute règle de jeu.
