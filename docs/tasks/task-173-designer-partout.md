# Task 173 — Désigner partout : une candidate se marque où qu'elle soit

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-30 (plan 28, deuxième task)**, part au merge de la 172. Deuxième famille des
questions sans geste : la réponse **désigne bien un objet**, mais cet objet est à un endroit où
l'écran ne sait pas marquer une candidate. La 172 a livré le panneau des réponses et le champ
`answers` ; cette task s'appuie dessus pour tout ce qui accompagne une désignation (« garder »,
« s'arrêter »).

## Le fait

`target.js` marque une carte du **plateau** ou de la **main** sous une attente `target`.
`discard.js` répond aux `choice:` en glissant une carte de la **main** vers le Trash. Tout le reste
n'a aucun geste :

| Où est la candidate | Attente | Exemple OGS / OGN | Remontée de `plateau.md` |
|---|---|---|---|
| une **unité ou un gear du Board**, sous `choice` | coût qui désigne, « each player kills one » | Cull the Weak, Commander Ledros | `#un-kill-de-cout-au-navigateur`, `#chaque-siege-designe-au-navigateur` |
| le **carton d'un Battlefield** | `target` | Siphon Power, Stormbringer | `#designer-un-battlefield-au-navigateur` |
| un **Legend** dans la Legend Zone | `target` | (Royal Entourage, SFD) | — |
| une carte du **Trash** | `choice`, `target` | « Recycle 3 from your trash », Rumble | `#designer-dans-son-trash-au-navigateur`, `#deux-fenetres-du-tour-au-navigateur` |
| le **dessus d'un deck** (prédiction, lot regardé ou révélé) | `choice` | Predict, Blind Fury, Promising Future | `#predire-au-navigateur`, `#chaque-joueur-regarde-au-navigateur` |
| la **main** sous `choice` hors défausse | `choice` | Divine Judgment | `#les-nouveaux-choix-au-navigateur` |
| la **main d'un autre joueur**, révélée | `target` | (Mindsplitter) | `#ce-quune-revelation-montre` |
| un **item de la Chain** désigné par sa source | `target` | Mystic Reversal, contres | `#une-fois-par-tour-au-navigateur` |

## La règle : une candidate servie est une candidate cliquable

**« Une source de plus n'est pas un genre de plus »** (`routing.md`) : la forme servie est la même
partout — `candidates[]` avec `instanceId` —, donc l'écran n'a **rien à distinguer** côté réponse.
Ce qui manque est de **trouver le nœud** de la candidate, ou de lui en donner un.

Deux cas, et seulement deux :

1. **la candidate est déjà dessinée** (Board, Battlefield, Legend, Trash, main) : le module de
   désignation la marque là où elle est, quel que soit le `kind`. `target.js` et la moitié
   « candidates » de `discard.js` deviennent **une** désignation, qui lit `candidates[]` sans
   demander d'où elles viennent. « La question ouverte gagne le nœud » tranche avec les autres
   gestes posés sur la même carte (le Standard Move, le glissé de défausse) ;
2. **la candidate n'a aucune case** (dessus d'un deck, main d'en face, carte que seul le siège
   attendu voit) : elle se rend dans **le panneau des réponses** de la 172, face visible pour le
   seul siège qui en a le droit (108.2.a), en ordre **servi** — jamais réordonnée par l'écran.

**⚖️ n°1** — le second cas : **A**, dans le panneau de la 172, sobre, en liste de faces ; B, une
surimpression dédiée (la refonte de `#refonte-chaine-et-trash`, qui demande une spécification de
Raulnet). **A** : B reste la cible et se fera sur spécification, le panneau est le filet.

## Ce que l'écran doit dire, et qui est déjà servi

- **combien il en reste** : `remaining` est servi et décroît d'une question à l'autre (422.5,
  355.13). L'écran l'imprime, il ne le compte pas ;
- **une candidate retenue quitte l'offre** : elle cesse d'être marquée alors qu'elle est toujours
  là. Sous « *at the same location* » (355.11), la première désignation retire les candidates des
  autres lieux — des marques disparaissent sans qu'aucune carte ne bouge, et c'est juste ;
- **un lot est public ou privé selon le regard** : servi aux deux sièges après un `reveal` (424.1),
  absent pour l'autre après un `predict`. L'écran rend ce qu'il reçoit et ne déduit rien du `kind` ;
- **la question vient parfois d'un sort adverse** : le panneau nomme la source (172) ;
- **un item de la Chain désigné par sa source** : la candidate servie est une carte du Board, ce
  qui sera contré est un item de la pile. L'écran marque ce qui est **servi** ; dire le lien avec
  la pile est une remontée au design, consignée.

## Ce qui existe (fichiers)

- `public/js/session/target.js` (`claim()`, `#la-question-est-servie`), `discard.js`, `trash.js`,
  `board.js`, `cards.js` (`face()`), `chain.js`, `answers.js` (172), `context-menu.js` ;
- `RiftboundTargetView.php`, `RiftboundTargetChoice.php`, `RiftboundChoiceActions.php`,
  `RiftboundEachSeatChoice.php`, `RiftboundPredictChoice.php`, `RiftboundSessionProjection.php` ;
- `.agent/plateau.md` (les ancres citées, `#cibler-au-clic`, `#refonte-chaine-et-trash`).

## Tranches

- **T1 — une seule désignation** : les candidates déjà dessinées se marquent sous `target` comme
  sous `choice` — Board, Battlefield, Legend. Tests unitaires JS.
- **T2 — le Trash** : une candidate du Trash se désigne dans le tiroir ouvert ; le tiroir s'ouvre
  quand la question le demande.
- **T3 — ce qui n'a pas de case** : dessus d'un deck, lot regardé, main sous `choice`, main d'en
  face, dans le panneau (⚖️ n°1 en A).
- **T4 — les parcours** : un plateau pré-monté et un parcours humain par ligne du tableau jouable
  depuis une liste du corpus ; pour celles qu'aucune liste ne porte, un scénario monté à la main ;
  `make js-check`, `make js-test`, `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : remontées fermées réécrites au présent, Livrée / Mesures / Journal.

## Sortie attendue

Toute candidate servie est désignable par un joueur humain. Couverture des effets inchangée. Aucun
schéma, aucun ADR attendu (la 172 a posé le contrat).

## Livrée

**Toute candidate servie est désignable par un joueur humain** : là où une case la dessine, elle se marque et se
désigne au clic ou à `Entrée` / `Espace` ; là où aucune ne la dessine, elle est une face du panneau des réponses (⚖️
n°1 en A). Aucun schéma, aucun ADR, aucun champ de projection ajouté.

- **T1 — une seule désignation** (`public/js/session/designate.js`). Elle remplace la moitié « candidates » de
  `target.js` et de `discard.js` : elle lit `awaiting.detail.candidates[]` sous `target` comme sous `choice`, cherche
  le nœud qui porte l'`instanceId` servi — sous `#board` (unités, gear, Legend Zone, Chain), dans la main, dans le
  tiroir du Trash — et compose `target:{rang}:{instance}` ou `choice:{rang}:{instance}`. La question ouverte gagne le
  nœud (`data-move-gesture` et `data-play-gesture` retirés, reposés à l'état suivant). Le carton d'un Battlefield
  (`.rb-bd__bfcard`) porte désormais l'instance, le `cardId` et le nom que `battlefields[].card` sert. L'objet d'une
  question qui n'est pas une candidate — `detail.replacement.instanceId` (371.2.a) et `detail.memberInstanceId`
  (702.2.b) — prend `.fx-select`, sans rôle ni geste. `discard.js` ne garde que le glissé vers la défausse ;
  `target.js` que la grammaire ; le menu contextuel dit « Désigner » avec la règle servie.
- **T2 — le Trash** (`trash.js`) : chaque ligne porte l'instance décrite ; le tiroir ouvert se redessine à chaque
  état ; la désignation l'ouvre sur le premier Trash qui porte une candidate, une fois par question, et le referme
  quand elle est tranchée. La carte du dessus d'une pile n'est jamais marquée : sa case ouvre le tiroir.
- **T3 — ce qui n'a pas de case** : la désignation dit au panneau des réponses (`answers.js` `#les-faces-sans-case`)
  les candidates qu'elle n'a trouvées nulle part ; il les rend en faces (illustration et nom servis), dans l'ordre
  SERVI, avant les verbes. Une hauteur de vignette dans `rb-bd-target.css`, remontée au design.
- **T4 — les parcours** : cinq plateaux pré-montés nés de parties réelles et six parcours
  (`tests/js/e2e/session-designate.spec.js`) ; un test de session PHP pour les surfaces qu'aucune liste n'atteint
  (`RiftboundSessionProjectionDesignationTest`).
- **T5 — la documentation** : `plateau.md` (`#designer-partout`, remontées réécrites au présent), `routing.md`
  (`#une-candidate-se-trouve-par-son-instance`), le `#help-modal` (la ligne `Entrée` / `Espace` dit « désigner »).

### Le tableau, confirmé sur ce que le serveur sert

| Où est la candidate | Attente servie (`awaiting.rule`) | `candidates[]` | Identifiant composé | Geste humain | Plateau |
|---|---|---|---|---|---|
| une unité ou un gear du Board, sous `choice` | `choice` (422.1.a) | `{instanceId, cardId, name}`, sans `location` | `choice:{rang}:{instance}` | clic / `Entrée` sur l'unité | `tuer-une-unite` (`Cull the Weak`) |
| le carton d'un Battlefield | `target` (355.8) | `+ location: battlefield:N` | `target:{rang}:{instance}` | clic / `Entrée` sur `.rb-bd__bfcard` | `designer-un-battlefield` (`Stormbringer`) |
| un Legend | `target` (355.8) | `+ location: legend_zone:N` | `target:{rang}:{instance}` | clic / `Entrée` sur la face de la Legend Zone | aucun — aucune liste |
| une carte du Trash | `choice` (422.1.a) ; `target` (355.8, `location: trash:N`) | idem | `choice:` / `target:` | clic / `Entrée` sur la ligne du tiroir | `recycler-du-trash` (`Dr. Mundo, Expert`) |
| le dessus d'un deck, un lot regardé ou révélé | `choice` (422.1.a), servi au seul siège attendu (ou aux deux après `reveal`) | `{instanceId, cardId, name}` | `choice:{rang}:{instance}` | une face du panneau | `lot-regarde` (`Promising Future`) |
| la main sous `choice` hors défausse | `choice` (422.1.a) | idem | `choice:{rang}:{instance}` | clic / `Entrée` sur la carte de main (et le glissé vers la défausse) | aucun — aucune liste |
| la main d'un autre joueur, révélée | `target` (355.8), servi aux deux sièges | `+ location: hand:N` | `target:{rang}:{instance}` | une face du panneau | `main-adverse-revelee` (`Mindsplitter`) |
| un item de la Chain désigné par sa source | `target` (355.8) | la SOURCE, `location: base:N` / `battlefield:N` ; un sort, `location: chain` | `target:{rang}:{instance}` | clic / `Entrée` sur la source, ou sur la face de la Chain | aucun — aucune liste OGS/OGN |

### Ce qui différait du cadrage, nommé

1. **`awaiting.rule` vaut `422.1.a` sous TOUT `choice` à candidates** — kill d'un coût (355.13), « *each player* »
   (411.1), recyclage (416.6), lot (436.1) : c'est la règle du GENRE (`AwaitingKind::Choice->rule()`), l'entrée
   d'offre porte la sienne. La marque imprime la règle servie ; dire le verbe de l'instruction (« tuer », « recycler »)
   reste une remontée (`plateau.md#chaque-siege-designe-au-navigateur`).
2. **La main sous `choice` n'est pas une ligne « sans case »** : la main du siège est dessinée, donc ses candidates
   se marquent en place. Le glissé vers la défausse y reste offert à toute candidate de main, faute d'une donnée qui
   dise qu'une question est une défausse — il compose le même `choice:` que le clic.
3. **`Mindsplitter` est dans une liste du corpus** (`Baron Do Mf Things`) et un siège CPU le joue : la ligne a son
   plateau.
4. **Aucun champ de projection** : chaque surface servait déjà l'instance (Legend Zone, carton de Battlefield, Trash,
   Chain) ; seul le carton ne la posait pas dans le DOM.
5. **T1, T2 et T3 sont trois commits dont `main.js` a été stagé par morceaux** : la désignation porte le tiroir et le
   panneau par deux options branchées dans les tranches suivantes.
6. **Deux lignes n'ont aucun plateau** : le Legend (`Royal Entourage`, SFD, aucune liste) et l'item de la Chain
   (`Not So Fast` est dans trois listes SFD — neuf parties CPU d'`Ornn Fire Below The Mountain`, `Vex Spiderlings` et
   `Orn Power Nexus 9 Seals` ne l'ont jamais joué). Le code est le même geste ; `RiftboundSessionProjectionDesignationTest`
   garde que la Legend Zone, le carton et le Trash servent l'instance. `Divine Judgment` (la main hors défausse) n'est
   dans aucune liste non plus.

**La méthode des plateaux** : une partie CPU contre CPU par paire et par graine (`app:e2e:stage` sur des scénarios de
repérage hors dépôt), la décision du siège 0 cherchée dans `session_decisions`, puis ses décisions ACCEPTÉES
précédentes rejouées une à une par le siège 0 humain — sans les passes `only_legal_action` (le Smart Pass les pose
seul pour un humain) et avec les positions d'un Mulligan triées (`declared:1,3`, la forme que l'offre sert). Chaque
scénario se termine par un checkpoint sur `awaiting.kind`, `seat` et `rule`.

### Ce qui reste ouvert — hors périmètre

- **B du ⚖️ n°1** : une surimpression dédiée pour un lot, un dessus de deck, une main d'en face montrée entière
  (`plateau.md#refonte-chaine-et-trash`, sur spécification) ;
- le geste direct sur une CASE (449.1) et sur une part de répartition (355.14.e) — ce ne sont pas des candidates ;
- dire le lien entre une source désignée et l'item de la Chain qu'elle porte ;
- la Facedown Zone et la capacité empruntée (174).

## Mesures

<a id="releve-173"></a>
### Le relevé d'entrée — `main` `353a783b`

Couverture 173 / 735 / 272 ; refusées OGN 0 / OGS 0 / SFD 58 / UNL 117 / VEN 97. 3 922 tests PHP, 247 tests JS
unitaires, js-e2e-full 74 passed, 11 scénarios pré-montés. Schéma d'état 1.69, dernier ADR 0101.

<a id="couverture-173"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`), rejouées après

| | avant (`353a783b`, relevé d'entrée) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 173 / 735 / 272 | 173 / 735 / 272 |
| refusées OGN · OGS · SFD · UNL · VEN | 0 · 0 · 58 · 117 · 97 | 0 · 0 · 58 · 117 · 97 |

Écart nul, attendu : aucune ligne du compilateur ni du moteur n'est touchée.

<a id="cpu-173"></a>
### La paire de référence — `riftbound:game:measure`, 30 parties, graines 1..30, `APP_DEBUG=0`

| | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 pas | **12-18 / 21 614 pas** |

Écart nul : la désignation est un module de navigateur, qu'aucune politique CPU ne lit.

<a id="gardes-173"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | 3 923 tests (3 922 + 1), vert |
| `make js-test` | 256 tests (247 + 9), vert |
| `make db-e2e` puis `make js-e2e-full` | 16 scénarios montés (11 + 5) ; **80 passed** (74 + 6), 25,6 min |
| `make stan`, `make cs-check`, `make js-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check`, `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound` | verts — 3 923 tests dans exactement une suite, 1 837 renvois `.md#ancre` et 0 cassé |

**`make db-e2e` monte les scénarios avec `memory_limit=1G`** : seize parties dans le même processus ont épuisé les
512 Mo de PHP au quinzième, `--no-debug` compris. La borne est celle du processus ; aucun scénario n'est raccourci.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/plateau.md` — `#designer-partout` (neuf, avec ses remontées au design) ; réécrits au
  présent : `#le-panneau-des-reponses`, `#predire-au-navigateur`, `#nommer-une-case-en-resolution`,
  `#repartir-un-split-au-navigateur`, `#un-kill-de-cout-au-navigateur`, `#chaque-joueur-regarde-au-navigateur`,
  `#un-membre-demande`, `#chaque-siege-designe-au-navigateur`, `#decliner-au-navigateur`,
  `#arreter-de-tuer-au-navigateur`, `#designer-dans-son-trash-au-navigateur`, `#designer-un-battlefield-au-navigateur`,
  `#un-remplacement-optionnel-au-navigateur`, `#ce-quune-revelation-montre` (le troisième cas),
  `#les-nouveaux-choix-au-navigateur`, `#une-fois-par-tour-au-navigateur`, `#deux-fenetres-du-tour-au-navigateur`,
  `#refonte-chaine-et-trash` (le tiroir désigne) et les disciplines de `#la-regle-du-js-de-cet-ecran`.
- `src/Plugin/Riftbound/.agent/routing.md` — `#une-candidate-se-trouve-par-son-instance` (neuf).
