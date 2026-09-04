# Task 11 — UX : le plateau jouable V1 (clic seul)

**Volet UX. Dépend de : 10, et suit la task-03 côté moteur (jouer une carte doit exister
pour être montré). Le Drag & Drop n'est PAS ici (task-13) — le phasage V1 du document UX
lui-même le dit : tout se joue au clic, le Drag est une addition V1.5.**

> **État : livrée le 2026-08-14.** Ce qui a été rendu, ce qui a été écarté nommément et les
> trois défauts trouvés en écrivant sont en fin de fichier, section « Ce que la tranche a
> livré ». Le périmètre n'a pas bougé ; deux entrées de la spec ci-dessous se sont révélées
> déjà satisfaites par la resynchronisation du thème du 2026-08-14 (§12.13, section 30).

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

---

## Ce que la tranche a livré (2026-08-14)

### La décision ouverte ⚖️, tranchée composant par composant

La resynchronisation du thème du **même jour** (a3e9a04, §12.13 + section 30) a rendu la
question à moitié caduque : l'éventail de main, la modale de paiement, le surlignage de
famille A, la surimpression de chaîne et la case terminale contestée **existent désormais
dans le thème**. Aucun n'a été réinventé.

| Composant | Verdict | Pourquoi |
|---|---|---|
| Éventail de main | **Le dépôt garde le sien** (`rb-bd-hand.css`) | `.rb-hand` du thème est pris DEUX FOIS (voir défaut 1) ; le dépôt a déjà cédé ce nom une fois pour cette raison le 2026-08-10, il ne peut pas céder deux fois |
| Modale de paiement | **Thème** (`.rb-pay__*`), consommée telle quelle | Vocabulaire, pas mise en page — §12.13 le dit |
| Surlignage source/cible/sélection | **Thème** (`.fx-source`, `.fx-select`) | Idem |
| Fiche de détails *in-board* | **Écartée, remplacée** | La modale de carte du catalogue existe (§12.1) et §56 demande de réserver les modales à ce que le plateau ne peut pas faire — une fiche de plus aurait été un second composant pour la même question |
| Marque positive de `[data-playable]` | **CSS custom** (`rb-bd-play.css`) | Le thème ne connaît que la forme NÉGATIVE (`:not([data-playable])`) : en Neutral Open, rien ne se déclenche et le joueur n'a aucun signe. **À remonter au design** |
| Atténuation de la main | **CSS custom** | Le sélecteur du thème est ancré sur `.rb-bd` ; la main est un overlay hors du cadre |
| Indicateur secondaire d'Exhausted (§30) | **CSS custom** | Le thème couche la carte et s'arrête là |
| Liste du Trash | **CSS custom** | Le tiroir est du thème, son contenu n'a pas de vocabulaire |
| Micro-animations de zone | **Écartées** | Elles appartiennent à la file d'animation (V1.5, task-12/13) ; une animation sans file se déclencherait à chaque repeint de pas |

### Les arbitrages rendus en écrivant

- **SELECT→COMMIT pour la main, un temps pour le plateau.** §95 exige la distinction « tant
  qu'un Choice reste incomplet » : jouer une carte peut ouvrir la 444, `exhaust`/`ready`/
  `recycle` n'ouvrent rien, et §96 refuse de demander une décision qui n'existe pas. Les
  gestes de rune réglés en jouant (2026-08-13) sont donc conservés tels quels.
- **`Cancel` avant le commit, jamais après**, et c'est le moteur qui le décide : la sélection
  est préparatoire (aucune Command partie), le **paiement ne l'est pas** — la carte est déjà
  sur la Chain (354.2), le `play:` a été accepté, et aucune action ne l'en retire. La zone
  n'affiche donc pas de `Cancel` en paiement plutôt que d'offrir un bouton sans action
  derrière lui. C'est §26 appliqué au moteur réel.
- **Le joueur choisit une SOLUTION de paiement, jamais une rune.** `PaymentSolver` énumère des
  paiements entiers et le front en rejoue un par son rang ; composer rune par rune obligerait
  le navigateur à savoir ce qu'une rune produit. §35 est tenu sur ses deux exigences réelles —
  la proposition du moteur (rang 0) est pré-sélectionnée, et elle est modifiable.
- **`End Turn` pour la 305**, avec la puce `305` et une infobulle qui dit « passer : ne rien
  faire, et finir la phase ». §57 demande ce libellé ; la Main Phase étant la seule position du
  tour qui attende un joueur, le passer finit bien le tour. Le libellé ne remplace pas la règle,
  il la présente.
- **Termes de jeu en anglais, phrase en français** (RFT-UX-015) : `Play`, `Pay`,
  `Pass Priority`, `End Turn`. « Passer » était exactement la terminologie générique que la
  règle refuse.

### Trois défauts trouvés en écrivant

1. **`.rb-hand` est déclaré deux fois DANS le thème** — section 28 (les quatre cartes du
   mulligan) et section 30.5 (l'éventail du plateau). La seconde gagne à spécificité égale et
   applique `margin-inline: -18px` : les cartes du mulligan se chevauchent sur le seul écran où
   il faut les distinguer pour en écarter une. Même genre que la collision `.rb-bd__state` de
   §12.9. Neutralisé **scopé à `.rb-setup`** dans `app.css` ; **à corriger à la source**.
2. **`AwaitingKind::Pay` et `Reaction` bloquaient l'écran.** Le moteur les produit depuis les
   tasks 03 et 04 ; la table fermée du front ne les connaissait pas, donc jouer un sort ou une
   carte à coût composé tombait sur le refus bruyant. Le refus a fait son travail — il a nommé
   le manque au lieu de laisser un plateau inerte.
3. **La main était lue dans le snapshot brut**, avec une convention de position (bas = siège 0)
   qui n'est vraie que si l'humain est assis en 0. Un humain en siège 1 aurait vu sa main en dos
   et celle d'en face en clair. Elle vient désormais de `projection.seats[].hand`, et c'est la
   DONNÉE qui décide de ce qu'on voit, plus la position.

### Ce que la task-12 trouvera prêt

- La zone d'action principale sait déjà afficher `Pass Priority` quand `awaiting.kind` vaut
  `reaction` : une partie avec sort n'est pas bloquée à l'écran, ce que la task-12 n'aura donc
  pas à débloquer avant de poser sa surimpression.
- `projection.chain` est consommé (le coût de l'item Pending), donc son format est éprouvé.
- `[data-playable]` et `data-state` sont posés ensemble, et `.fx-source` échappe déjà à
  l'atténuation de Closed State — le piège d'opacités multipliées de §12.13 est réglé une fois.

### Écarté nommément

- **`.rb-bd__waiting`** (« l'IA calcule ») : toujours sans producteur — `advance()` décide dans
  la requête, aucun calcul asynchrone n'existe. Inchangé par cette tranche.
- **Le Chosen Champion en action légale**, les cibles, l'ordre des déclenchements : sans
  producteur côté moteur.
- **La bande d'état `showdown`** : `state.showdown` vaut `null` (task-06). `closed` s'allume, lui.
- **Le nom des runes d'une solution de paiement** : `spends` porte `cardId`, pas `name`. Le
  plateau le dit mieux — les runes concernées portent `.fx-source` (§93, Direct Manipulation).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La MAIN quitte le snapshot brut — déménagé de `.agent/moteur.md`

(une classification du corpus), donc elle ne pouvait pas se faire dans le navigateur.

**La MAIN a suivi le 2026-08-14 (task-11), et pour la seconde raison — le masquage.** Le
snapshot porte les deux mains en clair et l'écran s'en tirait par une convention de
position : la main du bas était rendue face visible, celle du haut en dos. C'était juste
tant que le siège humain était le 0, et **faux dès qu'il est le 1** — le joueur aurait vu sa
propre main en dos et celle d'en face en clair. La projection ne décrit que la main de celui
qui regarde (108.7, 128) et sert un compte pour l'autre ; c'est donc la donnée qui décide de
ce qu'on voit, plus la position. `victoryScore` a suivi dans le même geste, pour la première
raison — mesuré : les lectures du snapshot brut passent de 14 à 11 dans `session-play.js`
(`state.victoryScore` 2 → 0, `state.players` 8 → 7).

**Ce qui reste à reprendre, nommé** : `state.players` (les piles et les points, que
`seats[]` sert déjà en partie), `state.battlefields`, `state.turnPlayerIndex` et
`state.firstPlayerIndex` — tous servis ou servables par `projection.turn`. Chaque lecture de
plus rendra la correction plus coûteuse.
