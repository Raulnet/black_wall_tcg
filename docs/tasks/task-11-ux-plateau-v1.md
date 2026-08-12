# Task 11 — UX : le plateau jouable V1 (clic seul)

**Volet UX. Dépend de : 10, et suit la task-03 côté moteur (jouer une carte doit exister
pour être montré). Le Drag & Drop n'est PAS ici (task-13) — le phasage V1 du document UX
lui-même le dit : tout se joue au clic, le Drag est une addition V1.5.**

## Objectif

La V1 « REQUIS » du document UX (§101), moins ce qui suppose Chain/Combat (tasks 12-13) :
un joueur humain voit ce qu'il peut faire, le fait au clic, comprend ce qui s'est passé.
Sélection et détails de carte, surlignage des actions légales, jouer une carte avec ses
choix (Location, cible, paiement), Standard Move au clic, Ready/Exhausted, Rune Pool,
points, phase, et la zone d'action principale (PASS / END TURN).

## Références

- UX : §12-18 (Board, carte, détails, Hand, highlight), §23-36 (Play, Target, Cancel,
  Move, paiement, Recycle), §41-42 (PASS), §57-58 (End Turn, Primary Game Action Control),
  §59-68 (phase, points, zones), §87 (matrice), §92-97 (principes), §101 (V1).
- Design : §12.9 — le plateau existe dans le thème (`.rb-bd*`, section 27) : piste de
  score V7 (`.rb-bd__rail--seg`), indicateur de tour (`.rb-turnbar`, `.rb-bd__hand`),
  Rune Pool (`.rb-bd__res`, « affiche 0, jamais — »), runes couchées (415.1.a),
  `[data-playable]`. §12.9 fixe aussi les logements des zones sans case (hand → HUD,
  banishment → tiroir).
- Repo : roadmap §12.9 — « `[data-playable]` et `data-state` s'activent ENSEMBLE » ;
  task-09 (toute classification vient de la projection).

## Existant

| Quoi | Verdict |
|---|---|
| Thème : `.rb-bd*` complet (plateau, rail V7, turnbar, res, hand puce, data-playable) | **Conserver, consommer.** Le thème ne s'édite jamais ; ce qui manque se traite au §3. |
| `session-play.js` + `hand.js` + `card-modal.js` (détails de carte existants ailleurs) | **Mettre à jour / réutiliser** — la fiche modale de carte existe pour le catalogue, la brancher ici (§14 : consulter sans jouer, aucune Command). |
| `session-turn.js` (bandeau de tour) | **Mettre à jour** : la turnbar du thème est posée, les repères « main » et « état » s'activent avec leurs producteurs. |

## Spécification

### 1. Le surlignage légal (§17-18, RFT-UX-003)

`legalActions` pilote tout : une carte jouable porte `[data-playable]`, une carte non
jouable reste lisible mais atténuée (jamais masquée, §18). **Contrainte roadmap** :
activer l'atténuation suppose de poser `[data-playable]` sur TOUT ce qui est jouable,
sinon le plateau entier se grise — les deux arrivent dans le même commit. Le joueur ne
teste jamais ses cartes une à une pour découvrir lesquelles marchent (§94).

### 2. Jouer une carte au clic (§23-26, §95)

Le flow SELECT → (Location → Target → Payment, chacun seulement si un vrai choix existe,
task-03) → COMMIT, avec **Cancel à chaque étape avant le commit** (RFT-UX-014) — la
machine UX de la task-10 porte ces états. Après acceptation, plus d'UNDO (§26) : c'est le
critère de découpe du moteur vu de l'écran. Le paiement : pré-sélection de la proposition
du moteur quand elle existe (§35), modifiable ; paiement sans alternative réelle = aucune
interaction (§34, aligné task-03 « pas de Decision Request à réponse unique »).

### 3. La zone d'action principale (§41, §57-58)

Un emplacement stable (bas-droite) qui porte L'action contextuelle : `END TURN` en Main
Phase (la 305), `PASS` dans une fenêtre, `CONFIRM`/`PAY` dans un flow. Libellés au
vocabulaire Riftbound (RFT-UX-015).

### 4. Le reste de la V1 déjà outillé par le thème

Points sur le rail V7 (+ Victory Score), phase dans la turnbar, Ready/Exhausted par
l'orientation + indicateur secondaire (§30 — le thème couche déjà les runes, généraliser
aux Units quand la task-03 en pose), `.rb-bd__res` pour Energy/Power, Trash consultable
(tiroir), decks en dos + compteur. Hand adverse : dos + nombre (§16) — la projection le
sert déjà.

## Décisions ouvertes ⚖️

- **Composants absents du thème** repérés à l'étude : l'éventail de main (§15), la fiche
  de détails *in-board*, et les micro-animations de zone. Pour chacun : **livraison
  design** (maquette → resync du thème, ton circuit) ou **CSS custom** dans un fichier
  `public/css/` en tokens `--rb-*` (ce que `.agent/frontend.md` autorise explicitement
  pour « plateau de jeu, cartes, animations ») ? À trancher par toi composant par
  composant au démarrage de la tâche — jamais une édition du thème.

## Critères d'acceptation

- Partie humain vs CPU jouable au clic de bout en bout sur ce que le moteur sait faire au
  moment du merge (au minimum : mulligan, capacités de rune, jouer une Unit si task-03
  est passée, END TURN) — vérifiée en réel via `/run` ou à la main.
- Aucune légalité calculée en JS : grep sur `session-play.js` — pas de lecture de coût,
  pas de comparaison de zones ; uniquement `legalActions` et `awaiting`.
- Cancel fonctionne à chaque étape pré-commit ; après un `2xx`, l'interaction n'est plus
  annulable.
- Zéro `style=""` inline, zéro couleur littérale (`git grep -nE "#[0-9A-Fa-f]{3,8}" --
  templates public/css` ne remonte que le thème), `make test` (les tests fonctionnels
  existants) et `make stan` muets.

## Hors périmètre

Drag & Drop, multi-sélection, raccourcis clavier, Game Log, file d'animation (tasks
12-13) ; la Chain et les Reactions (task-12) ; Combat/Showdown (task-13) ; tout mode V2
(replay UI, what-if UI, debug, spectator — le spectateur est la projection task-09).
