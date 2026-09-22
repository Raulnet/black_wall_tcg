# Task 133 — deux parcours navigateur ROUGES sur `main` : l'`[Equip]` qui ne se pose plus, et la reprise qui n'apparaît plus après une fin de tour

**Cadrée le 2026-09-15, plan 20, micro-task en tête de plan — affectée à OPUS** (`opus-moteur`,
effort medium, en worktree, un seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS
d'avance par Raulnet (2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).**
**Aucune ligne de moteur, aucun schéma, zéro CSS** : la task-128 a rendu `make db-e2e` vert à huit
et laissé deux parcours rouges pour d'autres motifs, **nommés et non corrigés** — cette task les
diagnostique et répare ce qui est une dérive, comme la 128 l'a fait pour les plateaux pré-montés.

## Le fait — MESURÉ sur `main` (`f2f1521d` chez l'agent de la 128, `76300779` par Fable)

`make js-e2e-full` : **65 passés, 2 rouges, 2 non lancés**, 21,8 min. Les deux rouges sont stables
d'un passage à l'autre et d'un commit à l'autre (128, 126, 127 : le même compte).

| Parcours | Ligne | Ce qui échoue | Ce que le code attend |
|---|---|---|---|
| `tests/js/e2e/session-equip.spec.js` | **142** (« *818.1.b — équiper attache le gear et fait MONTER la Might servie* ») | `poseTheSword()` : le glissé de `B.F. Sword` (`sfd-161-221`) vers la Base, puis un `poll` de 30 s qui attend que la carte soit un **permanent** — elle ne le devient jamais | le plateau pré-monté `equipement-offert` (graine 38001, `Fiora Champion Deck` / `Garen Proving Grounds`, 22 pas, checkpoint `equipement-offert` : `awaiting discretionary` siège 0, `B.F. Sword` en main offerte en `play` vers `base`, `Laurent Duelist` à 3 de Might sans attache). L'agent de la 128 a lu que **l'item du Gear reste Pending au snapshot 137** : la pose ne se finalise plus — un coût, une question ou une fenêtre s'est ouverte entre le glissé et la finalisation |
| `tests/js/e2e/session-reaction.spec.js` | **126** (le `beforeAll` du fichier, donc **deux tests non lancés** derrière) | `openWindow()` ligne **330** : après `[data-end-turn]`, `await expect(page.locator('[data-resume]')).toBeVisible()` n'apparaît jamais | une partie jouée **de zéro** (graine 2, `Orn Power Nexus 9 Seals` humain / `Zed Champion Deck` CPU) : le bouton de reprise doit se montrer dès que le tour est rendu, tant qu'un pas de moteur reste à faire. S'il n'apparaît plus, c'est qu'après la fin de tour le plateau attend le **siège humain** (une fenêtre, une question) ou que le tour ne s'est pas terminé |

Les deux ont le **même motif que les trois scénarios de la 128** — un moteur qui joue autrement
qu'au jour où le parcours a été écrit — et **pas le même remède** : l'un est un plateau pré-monté
plus un geste de parcours, l'autre un parcours qui joue une partie entière et tient une boucle de
vingt tours.

## Ce qui existe, `fichier:ligne`

- `tests/js/e2e/session-equip.spec.js:142-160` et `poseTheSword()` (`:210-224`) ; le plateau
  `tests/js/e2e/scenarios/equipement-offert.json` (`StagedScenario` `#rien-nest-fabrique`,
  `#checkpoint`) ; `docs/tasks/task-30-…` tranche 3 (le `[Equip]`, 818.1.b, 136.2.b) ;
- `tests/js/e2e/session-reaction.spec.js:95-130` (`beforeAll`), `openWindow()` (`:310-334`),
  `tests/js/e2e/_game.js:329` (`resumeUntilOwnMainPhase()`, `[data-resume]`) ; `public/js/session/`
  (le module qui pose `[data-resume]` — **à lire, pas à modifier**) ;
- `docs/tasks/task-128-les-plateaux-pre-montes-perimes.md` — la méthode : mesurer AVANT de
  toucher (`projection.awaiting`, la Chain, la tête de `continuations` au pas refusé), un geste de
  plus et jamais une re-dérivation, un refus qui n'est pas une dérive ARRÊTE la task sur son commit
  nommé ; la recette de bissection à trois verdicts.

## Spécification — deux tranches, un commit chacune

### T1 — le diagnostic, puis la réparation de ce qui est une dérive

1. **Mesurer avant de toucher**, pour chacun des deux : rejouer jusqu'au geste qui échoue et
   publier ce que le plateau attend à cet instant (`projection.awaiting` kind/seat/rule/detail, la
   Chain `items[].status`, la tête de `continuations`), en une ligne de dossier chacun, AVANT toute
   modification. Pour `session-equip`, lire le snapshot où l'item reste Pending ; pour
   `session-reaction`, l'état servi juste après le clic sur `[data-end-turn]`.
2. **⚖️ n°1 — une dérive se répare par un GESTE DE PLUS dans le parcours, jamais par une
   re-dérivation** : **option A** — si le moteur attend le siège humain (un `pay`, un `choice`, une
   `reaction`, un Showdown), le parcours répond ce que le moteur réclame — `poseTheSword()` gagne
   la réponse, `openWindow()` gagne la branche qui referme l'attente avant de chercher
   `[data-resume]` — graines et decks inchangés ; le plateau `equipement-offert` ne bouge que si
   son checkpoint ne décrit plus l'état mesuré, et alors par un geste de plus (la 85, la 128).
   **Option B** — changer de graine ou de deck pour retrouver la partie d'avant : elle est celle
   d'un moteur qui n'existe plus.
3. **⚖️ n°2 — un refus qui n'est PAS une dérive ARRÊTE la task sur ce parcours** : **option A** —
   si rien n'attend le siège humain (une question attend le CPU, une frame reste ouverte sans
   question, ou `[data-resume]` n'est pas posé alors qu'un pas de moteur reste), c'est le moteur ou
   le JS du plateau qui a un défaut : la task **ne corrige ni l'un ni l'autre**, bissecte le parcours
   entre son dernier vert connu (`make js-e2e-full` 68/68 à la task-86, `a5651e58`) et `main` avec la
   recette de la 128 adaptée (`make js-e2e ARGS=e2e/<fichier>` comme épreuve, 0 / 1 / 125), nomme le
   commit et l'état, et laisse le parcours rouge avec son motif. **Option B** — corriger ici : un
   défaut de moteur a son cadrage, un défaut de JS de plateau est une remontée
   (`.agent/plateau.md`), et une task de parcours n'a ni l'un ni l'autre.
4. Tests : `make db-e2e` reste vert à huit ; le checkpoint modifié, s'il y en a un, est cité avec
   son avant/après.

### T2 — le compte, et la doctrine

5. `make js-install` puis **`make js-e2e-full`** : le compte publié (objectif 69/69 si les deux
   sont des dérives ; sinon le compte réel et les motifs nommés). Un parcours qui rougit ailleurs
   est nommé, jamais corrigé.
6. Documentation : ce dossier (les deux diagnostics, les gestes insérés, les checkpoints déplacés,
   le compte) ; `.agent/plateau.md` seulement si un état pré-monté perd ce qu'il prouvait (la
   forme de `#la-pile-a-perdu-son-plateau`) ; `make measures-index` ; `make rules-index
   GAME=riftbound` si une règle est citée ; `make check-anchors`.

## Hors périmètre — nommé

- **toute ligne de `src/` et de `public/js/`** (⚖️ n°2) ;
- **le pas 137 lui-même** : si l'item Pending est un coût de base ou une question d'`[Equip]` que
  le moteur a gagnés depuis la 30 (la 102, la 114, la 126 ont touché les coûts d'activation), c'est
  une dérive et non un défaut — le dire au dossier avec la task qui l'a produite ;
- **la mesure CPU** : aucun coup ne bouge.

---

## Livrée — T1 : les deux diagnostics, et les deux gestes qui réparent

<a id="diagnostics-133"></a>
### Ce que le plateau attend au geste qui échoue — MESURÉ AVANT toute modification

Chaque parcours a été rejoué jusqu'au geste refusé sur la base `e2e` reconstruite depuis
`e5962e8b` (artefacts et index régénérés, `make db-e2e` vert à huit : 431 / 186 / 146 / 19 / 126 /
17 / 58 / 140 pas), et la projection publiée telle quelle :

| Parcours | Geste qui échoue | `projection.awaiting` | La Chain | Tête de `continuations` | Verdict |
|---|---|---|---|---|---|
| `session-equip.spec.js:142` | `awaitTheResolution()` (`:295`), qui attend `chain.items.length === 0` | `kind: pay`, `seat: 0`, `rule: 444`, `detail {energy: 0, power: [], paidWith: ["exhaust"]}` | **un** item `ability` **Pending**, `suspended {remaining: 1}`, source `Grand Duelist` (`p0:sfd-205-221:0`, `legend_zone:0`) ; `advance: false` | `[]` | **DÉRIVE** |
| `session-reaction.spec.js:126` (`beforeAll`) | `openWindow()` (`:330`), après `[data-end-turn]` | `kind: showdown`, `seat: 0`, `rule: 308.1.a`, pas de `detail` | **vide** ; `state.showdown` ; **tour 4, au tour du siège CPU** ; le bouton unique porte « **Passer le Focus** » et il est ACTIF | `[]` | **DÉRIVE** |

**Les deux attendent le SIÈGE TENU**, aucune frame de continuation n'est ouverte, et aucune question
n'attend le CPU : c'est le premier cas du ⚖️ n°2, donc la réparation est un **geste de plus**
(⚖️ n°1, option A) et **zéro ligne de `src/` et de `public/js/`** a été écrite. La bissection que le
cadrage autorisait n'a pas eu lieu : il n'y avait rien à bissecter.

<a id="ce-que-le-cadrage-decrivait"></a>
**Écart au cadrage, nommé** : le dossier annonçait pour `session-equip` que « *le glissé de
`B.F. Sword` … ne devient jamais un permanent* ». **C'est faux, mesuré** — le glissé pose le gear,
l'activation part, le paiement passe, **et l'attache a bien lieu** : le porteur `Laurent Duelist`
(`p0:sfd-156-221:0`) porte `attachments: ["sfd-161-221"]` et une `might` de **6** (3 imprimés + le
`mightBonus` 3 de la 137.3). Ce qui échoue est le TÉMOIN que le parcours attendait, deux lignes plus
bas. Le cadrage reprenait la lecture de la task-128, qui nommait le bon symptôme (« *`chain.items`
reste à 1* ») ; c'est cette lecture-là qui est exacte.

<a id="la-cause-133"></a>
### Les deux causes, et elles ne sont pas la même

**`session-equip` — l'attache RÉVEILLE la Legend du siège tenu.** La Might du porteur passe de 3 à 6
(137.3), donc la 708 en fait une unité **Mighty**, et `Grand Duelist` (`sfd-205-221`, la Legend de
`Fiora Champion Deck`) écoute `became_mighty` : sa capacité déclenchée part dans le même pas et pose
un second item sur la Chain. Cet item ne s'en va pas, et c'est une propriété de son texte :
« *you may exhaust me to channel 1 rune exhausted* » est un coût de base **OPTIONNEL** (383.3.a),
donc le moteur ouvre une attente `pay` dont les deux seules réponses sont `basecost:pay:{instance}`
et `basecost:decline:{instance}`.

**Le navigateur n'a aucune ligne qui les compose**, et c'est un écart **déjà daté** de
`.agent/routing.md` (« *Le navigateur les compose toutes les quatre depuis `chain.items[]` — cette
ligne de front n'est pas écrite, et l'écart est daté ici plutôt que promis ; il ne concerne aucun
siège CPU* »). Ce plateau est le **premier du dossier à l'atteindre**, et il l'atteint sur un siège
humain. La task ne l'écrit pas (hors périmètre, ⚖️ n°2 / « zéro `public/js/` ») : elle le nomme, et
le parcours cesse d'attendre une Chain vide qui n'a plus de raison de se vider.

**`session-reaction` — un Showdown s'ouvre sur le siège tenu pendant le tour d'en face.** Au tour 4,
le siège CPU joue, un Showdown s'ouvre (308.1.a) et c'est le siège **tenu** qui détient le Focus :
il n'y a pas de `[data-resume]` **parce que le moteur n'a plus de pas à faire seul** — il attend une
réponse. Le bouton unique le dit déjà, son verbe suivant l'attente (`turn.js` `#trois-passes`) :
« Passer le Focus » au lieu de « Tour suivant ».

<a id="gestes-133"></a>
### Les deux gestes insérés — un témoin déplacé, une déclinaison de plus

**La graine, les listes et les plateaux pré-montés ne bougent pas** : aucun `tests/js/e2e/scenarios/*.json`
n'est touché, `make db-e2e` reste vert à huit et **aucun checkpoint n'est déplacé**.

| Parcours | Ce qui change | Pourquoi ce n'est pas une re-dérivation |
|---|---|---|
| `session-equip.spec.js` | `awaitTheResolution()` devient `awaitTheAttachment()` : le témoin est l'**attache** (718) sur le porteur, plus la Chain vidée | le parcours attend ce qu'il **affirme prouver** (818.1.b). La Chain vidée était un proxy équivalent tant que l'attache ne réveillait personne ; elle a cessé de l'être, et toutes les assertions du test sont inchangées |
| `session-reaction.spec.js` | `openWindow()` appelle `endTurnAndResume()`, qui referme par le **MÊME bouton** toute fenêtre (`reaction`, `showdown`) qui s'ouvre sur le siège tenu avant de chercher `[data-resume]` | `showdown:pass_focus` et `chain:pass_priority` sont des **déclinaisons** : elles rendent la parole sans rien désigner, il n'existe qu'une façon de les écrire, et c'est ce que le Smart Pass disait déjà pour ce siège quand il n'avait rien à répondre. Le parcours ne compose **aucun** identifiant — il clique le bouton unique, dont le verbe suit l'attente |

**Deux corrections de plus, toutes deux imposées par la mesure et non par le goût :**

- **`openWindow()` attend l'attente NOMMÉE après la pose** (la leçon de `session-equip`
  `#un-pas-de-moteur-separe`) : entre la pose et l'ouverture de la fenêtre il y a des pas de moteur
  que la projection traverse en disant `awaiting: none`, donc la lecture unique voyait « pas de
  fenêtre » sur une fenêtre qui s'ouvrait. Sans ça le montage finissait le tour **par-dessus** une
  fenêtre ouverte, et la 339 qu'il envoyait alors se comptait comme celle du parcours qui l'éprouve ;
- **le troisième test compte un ÉCART de 339 et non un total** — la forme exacte que le fichier
  emploie déjà une ligne plus haut pour la 305. Mesuré : le montage passe désormais Priority
  **3 fois** (séquences 25, 50, 84) sur des fenêtres qu'il n'ouvre pas lui-même, donc
  `toHaveLength(1)` affirmait que le montage n'avait jamais passé Priority — ce que la partie
  dément. `expect(passes.length - passed.length).toBe(1)` dit ce que le test veut dire.

---

## Livrée — T2 : le compte, et ce que ce plateau atteint que le navigateur ne sait pas composer

<a id="mesures"></a>
## Mesures

<a id="js-e2e-133"></a>
### `make js-e2e-full` — 65 → **69 passés**, 2 → **0 échec**, 2 → **0 non lancé**

La suite entière, `@long` compris, sur la base `e2e` reconstruite (`make js-install` d'abord,
`tests/js/node_modules` étant absent d'un worktree d'agent) :

| Passage | Passés | Échecs | Non lancés | Durée |
|---|---|---|---|---|
| **avant** (task-128 T2, `main` `f2f1521d` puis `76300779`) | 65 | **2** | 2 | 21,6 min |
| **après** (`321d7faf`) | **69** | **0** | **0** | 21,7 min |

**Aucun autre parcours ne rougit**, donc la clause « un parcours qui rougit ailleurs est nommé,
jamais corrigé » (T2 point 5) n'a aucun occupant. La partie CPU contre CPU `@long` se termine
toujours (`#27 : 25 relances, T26, 694,8 s`), et c'est le seul contrôle de cette suite qui dise
qu'une partie *finit* (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel`).

**Les quatre gagnés sont les deux rouges et les deux non lancés** : `session-equip.spec.js:142`, et
les trois tests du `describe.serial` de `session-reaction.spec.js`, dont deux ne tournaient plus
depuis que leur `beforeAll` échouait.

<a id="ce-que-ce-plateau-atteint-133"></a>
### Ce que `equipement-offert` atteint désormais, et que le navigateur ne sait pas composer

C'est le renseignement de cette task, et il est publié plutôt que corrigé (hors périmètre) :
**un plateau pré-monté conduit pour la première fois un siège HUMAIN devant un coût de base
optionnel** (383.3.a), dont les deux seules réponses sont `basecost:pay:{instance}` et
`basecost:decline:{instance}`. `.agent/routing.md` date déjà l'écart — « *Le navigateur les compose
toutes les quatre depuis `chain.items[]` — cette ligne de front n'est pas écrite … ; il ne concerne
aucun siège CPU* » — et la seconde moitié de cette phrase reste vraie : aucun siège CPU n'y tombe,
`declines_optional_costs` répondant pour lui. Ce qui a changé est qu'un **parcours navigateur** y
arrive, en trois gestes, depuis un état que `make db-e2e` monte à chaque reconstruction.

Le plateau ne perd rien de ce qu'il prouvait — l'attache, la Might servie, `data-attachments`, le
menu contextuel, le contre-témoin `Warmog's Armor` : les sept assertions de la 818.1.b sont
inchangées et vertes. `.agent/plateau.md` n'est donc pas réécrit (T2 point 6, la clause « seulement
si un état pré-monté perd ce qu'il prouvait ») ; ce paragraphe est l'endroit où le fait est daté.

<a id="verts-133"></a>
### Les verts

| Contrôle | Résultat |
|---|---|
| `make test` | **3 366 tests, 60 244 assertions, OK** (3 PHPUnit Notices, inchangés) |
| `make stan` | No errors |
| `make cs-check` | 0 of 1040 files |
| `make test-suites-check` | 3 366 = 2 452 + 273 + 507 + 134, chaque test dans exactement une suite |
| `make db-e2e` | **vert à huit** — 431 / 186 / 146 / 19 / 126 / 17 / 58 / 140 pas |
| `make rules-check` | OK — `docs/rules-citations.md` régénéré (`make rules-index GAME=riftbound`), le compte de citations montant des numéros que ce dossier cite ; les numéros inexistants ne bougent pas |
| `make check-anchors` | 1 339 références, **0 cassée** |
| `make js-check` | `public/js` : syntaxe OK |

## Journal des .agent

**Aucun fichier `.agent/` n'a bougé**, et c'est une conséquence du périmètre plutôt qu'un oubli :
les deux rouges étaient des dérives de **parcours**, aucun plateau pré-monté ne perd ce qu'il
prouvait, et l'écart de front que la task met au jour est **déjà écrit** dans `.agent/routing.md`.
`.agent/mesures.md` a été régénéré (`make measures-index`, 175 ancres, 0 orpheline) et ne bouge pas :
c'est un index dérivé d'une carte suivie, pas un balayage des dossiers.

## Hors périmètre — tenu

- **zéro ligne de `src/` et de `public/js/`** : la mesure a montré deux dérives et aucune régression,
  donc le ⚖️ n°2 n'a eu aucun occupant et **aucune bissection n'a eu lieu** ;
- **aucun plateau pré-monté, aucun checkpoint, aucune graine, aucune liste** n'a bougé : les seuls
  fichiers touchés sont les deux `*.spec.js` et le recensement de citations que `make rules-index`
  régénère ;
- **aucune mesure CPU** : aucun coup ne bouge.

## Écart au cadrage — nommé

Un seul, et il porte sur le **fait** plutôt que sur la conduite : le cadrage décrivait le rouge de
`session-equip` comme « *le glissé … ne devient jamais un permanent* », ce que la mesure dément
(`#ce-que-le-cadrage-decrivait`). Le symptôme réel est celui que la task-128 avait publié —
`chain.items` reste à 1 —, et sa cause n'est ni le glissé, ni le paiement, ni l'`[Equip]` : c'est une
**seconde** capacité, celle de la Legend, que l'attache réveille.
