# Task 11 — UX : le plateau jouable V1 (clic seul)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

### L'indicateur de tour, la bande d'état de la 310 et `[data-playable]` — déménagé de `.agent/plateau.md`

- [x] Le tour (315+), la main (312, servie par `awaiting.seat`), la séquence de phases

      **À remonter au design** : les quatre phases d'avant la Main s'affichent par leur initiale
      (A, B, C, D) et seules Main et Ending gardent leur nom — décision d'affichage de Raulnet du
      2026-08-16, que la section 29 du thème appelait déjà (« sept phases toutes lisibles, c'est
      sept fois rien de lisible ») sans la rendre. Elle vit dans `session-play.js` en attendant,
      et le nom complet reste porté par `title`/`aria-label` sur chaque segment.
- [x] **La bande d'état de 310 — allumée par la task-11.** `closed` est dérivable et **vaut enfin
      `true` par moments** : un sort finalisé tient la Chain pendant toute la fenêtre de Reactions
      (task-04), là où la task-03 ne la fermait que le temps d'un paiement. C'est le premier état
      Closed qu'un joueur peut réellement observer. Le plateau porte désormais `data-state` avec
      les quatre valeurs de la règle (`neutral open` … `showdown closed`), ce qui est le
      vocabulaire que les deux sélecteurs du thème lisent chacun par un bout.

      **`showdown` a cessé de valoir `null` avec la task-06 (tranche 2), et le pari de la task-11 a
      payé sans qu'une ligne de JS ne bouge.** `reflectTurnState()` dérive `data-state` de
      `projection.state` (`showdown === true ? 'showdown' : 'neutral'`), donc le plateau porte
      désormais `showdown open` et `showdown closed` **par le seul fait que le serveur les sert**.
      C'est le bénéfice, constaté plutôt qu'espéré, d'avoir servi les quatre valeurs de la 310 avant
      d'en avoir le producteur.

      **Et le `null` du payload était le bon aveu**, ce qui se vérifie après coup : il disait « je ne
      modélise pas la question » là où `false` aurait affirmé « il n'y a pas de Showdown ». Le champ
      a changé de type en gagnant son producteur et **un test l'a vu** ; un `false` posé d'avance
      serait passé de faux à vrai sans que personne ne remarque qu'il avait menti entre-temps.

      **Vérifiée et non réécrite par la task-12** (tranche 2), ce qui était la bonne issue : les deux
      lecteurs de `projection.state` — la bande du bandeau et le `data-state` du plateau — étaient
      déjà justes. Ce qui manquait était la preuve aux DEUX bouts, et deux tests neufs la posent :
      Neutral Open après un `[Add]` seul (la bande se tait, 310.1) et Closed pendant un paiement
      (354.1). Le troisième bout, la fenêtre de Reactions, était déjà tenu par
      `GameSessionPlaySpellTest`.
- [x] **`[data-playable]` et l'atténuation des cartes injouables — livrés ENSEMBLE (task-11)**,
      comme cette entrée l'exigeait.

      > **⚠️ `[data-playable]` N'A PLUS AUCUN PRODUCTEUR depuis le 2026-08-16**, et la tranche 6 l'a
      > constaté à l'écran plutôt que par une lecture (2026-08-21). La marque est partie avec le JS
      > du plateau, et la sous-tranche 5.5 a retiré le champ dont elle se nourrissait : les quatre
      > occurrences qui restent dans `public/js/` sont des **docblocks qui disent de ne pas la
      > poser**. Le thème, lui, l'attend toujours sous sa forme négative —
      > `.rb-bd[data-state^="showdown"] .rb-bd__face:not([data-playable]) { opacity: .42 }` — donc
      > **tout le plateau s'atténue** dès qu'un Showdown s'ouvre ou qu'un état est Closed, pendant
      > que la **main ne s'atténue pas du tout** (elle est un overlay hors de `.rb-bd`, ce que
      > l'entrée ci-dessous nommait déjà). C'est l'inverse de ce que UX §15 et §17 demandent.
      >
      > **Ce qui le débloquerait n'est pas une ligne de JS mais une DONNÉE**, et les deux moitiés
      > sont déjà nommées ailleurs : les unités du Board n'ont pas d'`unplayable` (5.5), et la main
      > en a un que rien ne dessine (`#pourquoi-pas-jouable`). Reposer la marque sans elles
      > demanderait de décider *ce qui est jouable* dans le navigateur, ce que la reprise refuse.

      `session-highlight.js` est le seul endroit qui pose les deux,
      ce qui rend la contrainte structurelle plutôt que verbale : la marque vient de
      `legalActions[].instanceId` et de rien d'autre, et elle couvre le plateau **et les deux
      mains**.

      **Deux choses trouvées en la posant, qui ne se devinaient pas.** D'abord, le thème ne
      connaît `[data-playable]` que sous sa forme **négative** : il atténue ce qui ne le porte
      pas, et rien ne marque ce qui le porte. Or l'atténuation ne se déclenche qu'en Closed ou
      en Showdown — donc en Neutral Open, c'est-à-dire presque toute la partie, le joueur n'avait
      **aucun** signe de ce qui est jouable, ce que UX §17 et RFT-UX-003 exigent en REQUIS. La
      marque positive est en CSS custom (`rb-bd-play.css`) et **doit remonter au design**.
      Ensuite, l'atténuation du thème est ancrée sur `.rb-bd` : la main est un overlay hors du
      cadre, donc hors de portée — et c'est justement la zone où « laquelle puis-je jouer ? » se
      pose (UX §15).

      **Deux autres remontées au design, trouvées par la task-12 et rangées ici parce que c'est où
      elles se relisent ensemble.** D'abord, **`/design/board-kit.html` n'existait pas** : §12.13 le
      désigne comme l'épreuve de référence des HUIT composants du plateau interactif, et la
      resynchronisation du 2026-08-14 n'a livré que la **section 30 du CSS**. La structure HTML de la
      chaîne a donc dû être dérivée des sélecteurs eux-mêmes — ce qui marche, mais ne vérifie rien :
      les tasks 12 et 13 consomment un vocabulaire dont personne n'a monté l'épreuve. **Livrée le
      2026-08-19** (resynchro design du même jour, avec `toast.html` / `toast-variants.html` et la
      section 31 du thème) : la structure dérivée reste à confronter à l'épreuve, ce qui est un
      travail de relecture nommé et non fait. Ensuite, et
      c'est ce que cette dérivation a trouvé, **la section 30.1 positionne `.rb-chain` et
      `.rb-chain-veil` en absolu sans qu'aucune règle ne déclare de bloc conteneur** : sans ancre,
      les deux se résolvent contre le viewport et le voile couvre l'écran entier, c'est-à-dire
      exactement la modale que §12.13 refuse d'en faire. Celle-là seule n'a **pas** à être corrigée à
      la source — §12.13 écrit que les positions sont légitimement du CSS de page, et l'ancre vit
      dans `app.css`.

      **Le Standard Move s'y est marqué tout seul (task-06, tranche 1)** : une action
      `move:{id}:{location}` porte son `instanceId` comme les autres, donc l'unité déplaçable
      s'allume sans un cas particulier. Ce qui **manque** est l'autre moitié du geste — `[data-playable]`
      dit *quelle carte*, jamais *vers où*, et la 144.4 offre plusieurs destinations. Deux rendus
      nouveaux sont donc **nommés et non écrits** (front en pause) : une affordance de destination,
      qui n'a aucun composant dans le thème, et le fait que `session-turn.js` lise
      `view.selection.action` au **singulier** — une unité à deux destinations produit deux entrées
      de même `instanceId` et l'écran n'en montrerait qu'une, silencieusement. À remonter au design
      avec la marque positive ci-dessus.

### L'indicateur de tour et les CINQ états d'une unité, état par état — déménagé de `.agent/plateau.md`

### Indicateur de tour (§12.9, section 29 du thème)

Trois des cinq repères que la spec décrit sont rendus ; deux n'ont pas de producteur, et
**afficher un repère que rien ne pilote serait pire que l'absence** — il dirait toujours la même
chose et se lirait comme un état.

      **UNE TROISIÈME REMONTÉE, née de la task-23 (tranche 0, 2026-08-25) : rien ne dessine une
      unité BLESSÉE, ni une Might modifiée.** La donnée est là — `projection.battlefields[i].
      units[]` porte `damage` (143.1) et `might`, la Might **courante** que le `LayersResolver`
      sert (142.4.b) — et l'écran la pose sur le nœud en `data-damage` / `data-might`
      (`board.js` `#la-garnison`, le précédent de `data-instance-id` : elle décrit l'objet rendu,
      aucun geste ne la lit). **Aucun pixel ne la rend**, et c'est délibéré : le thème n'a aucun
      composant pour ça, et l'inventer dans `app.css` est ce que `.agent/frontend.md` interdit.

      Le cas qui l'a fait naître est daté et vaut d'être lu : Raulnet joue *Incinerate* (« Deal 2 »)
      sur *Flame Chompers* (Might 3) en session 2 du 2026-08-25. **Le cycle est juste de bout en
      bout** — ciblage, fenêtre, résolution, `damage: 2`, guérison en fin de tour (317.2.b) — et
      **rien ne se voit**. Ce qu'une spécification doit trancher est donc un couple et pas un
      chiffre : une unité à 2 dégâts sur 3 de Might et une unité à 2 sur 5 ne sont pas dans le même
      état, donc servir le numérateur sans le dénominateur serait pire que rien. Les deux chiffres
      sont servis pour cette raison.

      **La remontée a gagné un TROISIÈME état le 2026-08-25 (task-23, tranche 3) : le compteur de
      Buff.** `projection.battlefields[i].units[]` porte désormais `buffed` (426, 704), et
      `board.js` le pose sur le nœud en `data-buffed` — **par présence** et jamais à `false`, comme
      `[data-playable]` dont le thème ne connaît que la forme négative. Aucun pixel ne le dessine,
      pour la raison inchangée.

      Ce que la spécification doit trancher gagne donc une distinction, et elle n'est pas cosmétique :
      un compteur est un **objet** posé sur la carte (704) là où une Might modifiée est un
      **nombre** — la 702.2.b le dépense, la 705 l'emporte, et un déclenchement l'écoute. Une unité
      à Might 4 « parce qu'elle est buffée » et une unité à Might 4 « parce qu'un sort lui a donné
      +1 ce tour » se lisent pareil aujourd'hui et ne se jouent pas pareil. **Trois producteurs,
      trois marques à prévoir** : blessée, renforcée, et porteuse d'un compteur.

      **ET IL EST POSÉ SUR LE NŒUD DEPUIS LA TASK-32 (tranche 2)** : `cards.js applyState()`
      `#la-troisieme-marque` écrit `data-attachments="{n}"` par PRÉSENCE, sur les **deux** Locations
      du Board — la garnison d'un Battlefield *et* la Base, parce qu'une unité s'équipe le plus
      souvent chez elle avant de marcher (`.agent/mesures.md#might-a-la-base`) et que la Base ne passe
      pas par `strip()`. Il porte le NOMBRE là où `data-buffed` est une présence nue : la 702.3 borne
      un compteur à un, la 434.1.b.1 ne borne pas les attachés. **Aucun pixel ne le dessine**, et
      aucun plateau ne peut le porter aujourd'hui — un Gear n'est pas jouable depuis une main
      (351.1), donc `session-battlefields.spec.js` tient la FORME (l'attribut est absent) et pas une
      valeur, comme il le fait déjà pour `buffed`.

      **UN QUATRIÈME ÉTAT DEPUIS LA TASK-30 (tranche 1, 2026-08-25) : ÉQUIPÉE.**
      `projection.battlefields[i].units[].attachments` porte les cartes **attachées** à l'unité
      (718, 719), et la même clef est servie sur chaque carte de `seats[i].base`. Aucun pixel ne les
      dessine, pour la raison inchangée.

      Ce que la spécification doit trancher gagne donc une distinction **de nature** et non
      d'intensité, et c'est la plus grosse des quatre : les trois premières sont des **nombres ou un
      booléen posés sur la carte**, celle-ci est une ou plusieurs **autres cartes** posées dessous.
      La 434.1.b décrit le geste physique en toutes lettres — « *physically laying the Top-Most card
      on top of the other or others such that all **Effect Texts** and **Might Bonuses** are
      showing, but nothing else* » —, donc ce que le design doit dessiner n'est pas une pastille
      mais un **empilement** dont deux bandes seulement dépassent. La 434.1.b.1 ajoute qu'il peut y
      en avoir plusieurs et que leur ordre ne veut rien dire.

      **La donnée est servie pour ça** : chaque attaché arrive décrit, avec son `mightBonus` (le
      nombre qui explique l'écart de la `might` du porteur) et son propre `controller` — la 718.5.e
      autorise un gear adverse attaché à une unité amie, ce qu'aucune des trois autres marques ne
      pouvait produire. **Quatre producteurs, quatre marques à prévoir** : blessée, renforcée,
      porteuse d'un compteur, et équipée.

      **Rien n'est visible aujourd'hui de toute façon**, et c'est nommé plutôt que caché : aucune
      carte du corpus ne compile encore une instruction `buff`
      (`.agent/mesures.md#buff-sans-carte`), donc aucun plateau — pré-monté ou joué — ne peut porter
      un compteur. `session-battlefields.spec.js` tient la **forme** (la clef est servie, l'attribut
      est absent) et pas une valeur, ce que son propre docblock dit.

      **UN CINQUIÈME ÉTAT DEPUIS LA TASK-41 (tranche 1, 2026-08-27) : EMPOWERED.**
      `projection.battlefields[i].units[].empowered` et `seats[i].permanents[].empowered` portent le
      statut binaire de la 441.1.a, et `board.js` le pose en `data-empowered` **par présence**, pour
      la raison de `data-buffed` : la règle ne connaît que deux états, donc `="false"` sur chaque
      unité serait un fait écrit là où il n'y a rien. Aucun pixel ne le dessine.

      Ce que la spécification doit trancher gagne une distinction que les quatre autres n'avaient
      pas : les quatre premières marques disent quelque chose de la **Might** ou de ce qui est posé
      sur la carte, et celle-ci ne pèse sur **aucun nombre servi**. Ce qu'elle change est ce que la
      carte **fait** (828.1.b.1, « *While I have the Empowered status, this card gains …* »), donc
      deux unités identiques sur toutes les autres colonnes ne jouent pas pareil — et c'est
      précisément ce qu'un joueur ne peut deviner d'aucun chiffre. **Cinq producteurs, cinq marques
      à prévoir** : blessée, renforcée, porteuse d'un compteur, équipée, Empowered.

      **Rien n'est visible aujourd'hui non plus**, et pour un motif de plus : le geste qui pose le
      statut est l'**activation** d'un `[Empower]` (827), que la tranche 2 ouvrira — aucune carte du
      corpus ne l'atteint (`.agent/mesures.md#empower-remesure`), donc aucun plateau pré-monté ne
      peut le porter.

      **⚠️ ET CE CINQUIÈME ÉTAT A CESSÉ D'ÊTRE MUET LE 2026-08-27** (task-41, tranche 3) : il ne
      dit plus seulement « cette unité est Empowered », il dit **pourquoi ça compte**. L'Empowered
      Ability (828.1.b.1) est appliquée, donc une unité qui gagne le statut voit sa `might` **monter
      dans la projection** — sept cartes du corpus le font, dont deux qui accordent aussi une
      permission de Move (810) qu'aucun champ ne sert.

      Ce que la spécification doit trancher **ne change pas de nature** et gagne une difficulté :
      la marque `data-empowered` et la Might servie bougent **ensemble**, pour la même cause, et un
      écran qui dessinerait les deux séparément afficherait deux fois le même fait. C'est le
      quatrième producteur d'une Might qui bouge — après le `+2 [M] this turn` (477.3), le compteur
      de Buff (703) et le Might Bonus d'un attaché (137) —, et le seul dont la cause soit **déjà
      dessinable** par une autre marque du même nœud.

      **Rien n'est visible pour autant**, et la raison a changé de camp : ce n'est plus le corpus
      qui borne (sept cartes entrent, trois decks les portent) mais la **politique** — un siège CPU
      n'active jamais, donc `app:e2e:stage` ne peut pas produire un plateau qui porte le statut.
      C'est la **task-44** qui le débloquera (`.agent/mesures.md#empowered-ability-remesure`).
