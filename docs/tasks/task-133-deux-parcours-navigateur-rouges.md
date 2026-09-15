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
