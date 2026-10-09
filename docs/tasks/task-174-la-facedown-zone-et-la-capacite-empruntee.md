# Task 174 — La Facedown Zone jouable, et la capacité empruntée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-30 (plan 28, troisième task)**, part au merge de la 173. Troisième famille des
questions sans geste : le moteur offre un geste sur une carte que l'écran **ne dessine pas**, ou
dont il compose mal l'identifiant.

## 1. La Facedown Zone (107.3, 421, 811)

Le moteur sait cacher (421), servir `battlefields[].facedown` (`{count}` aux deux sièges, `card`
au seul contrôleur du lieu, 107.3.f), et offrir `play:{instance}:battlefield:{n}` sur une carte
cachée depuis un tour antérieur (811.1.b), en Main Phase et dans les deux fenêtres (811.6).
**Aucun pixel ne la rend et aucun geste ne la joue** : `#garnison-et-hiddingzone`,
`#jouer-une-carte-cachee-au-navigateur`, `#la-case-hidden-fermee-par-un-saboteur`,
`#deux-cartes-cachees-au-navigateur`.

**La règle d'affichage est tranchée d'avance (Raulnet, `plateau.md`)** : une case occupée montre le
**dos officiel** `public/images/game/riftbound/back-blue.png`, par une `<img>`. Jamais l'art (la
zone est publique, la carte est privée), jamais le dos CSS des pioches, jamais `face()`.

Ce que la task écrit :

- **la case occupée** : un dos par carte cachée, `count` servi — donc deux dos sous Bandle Tree
  (107.3.b.1). L'adversaire voit le même dos, sans rien de plus ;
- **cacher** : le geste `hide:{instance}:battlefield:{n}` depuis la main, au glissé vers la case et
  au menu contextuel (un geste au glissé a toujours une alternative) ;
- **jouer depuis la case** : la case du contrôleur devient un nœud cliquable quand `gestures` porte
  l'entrée. La destination n'est **pas un choix** (811.1.d.1) : aucune affordance de destination.
  Le prix est zéro (356.1.b) et l'écran imprime le prix **servi** ;
- **dans une fenêtre** : la case reste atteignable quand `[data-playable]` atténue le plateau.

**⚖️ n°1** — ce que le contrôleur voit de sa propre carte cachée : **A**, le dos, et l'art au
survol ou par `I` (le détail d'une carte, UX §14), pour lui seul ; B, le dos seul, l'identité dans
le menu contextuel. **A** — le joueur doit pouvoir relire ce qu'il a caché sans ouvrir un menu.

**⚖️ n°2** — une case fermée par `Noxus Saboteur` : **A**, aucune marque, le geste est simplement
absent (c'est ce que le serveur sert) ; B, servir un motif, ce qui demande l'équivalent
d'`unplayable` sur une carte du Board. **A**, et B consigné comme remontée : il rejoint
`#pourquoi-pas-jouable`, la remontée la plus coûteuse de la liste.

## 2. La capacité empruntée (477.2)

`Heimerdinger, Inventor` offre `activate:{instance}:borrowed:{cardId}:{index}` et `gestures` porte
`borrowedCardId` à côté d'`abilityIndex`. Le menu contextuel compose `activate:{instance}:{index}`
sans lire cette clef : `POST /action` refuse (`action_not_offered`). `#emprunter-au-navigateur`.

Ce que la task écrit : le menu compose l'identifiant **avec** `borrowedCardId` quand la clef est
là, et nomme l'entrée par la **carte prêteuse** que le serveur sert — aucun libellé inventé. Deux
prêteurs qui portent une capacité de même rang donnent deux entrées distinctes.

## 3. Un coût additionnel déclaré (805, 820, 827, 356.2.b)

`gestures` porte `accelerate`, `repeat` et les coûts écrits par la carte ; le glissé envoie la forme
**nue**. Vérifier au lancement ce que le menu contextuel offre déjà (`session-activate.spec.js`,
`plateau.md` « déclarer un coût additionnel optionnel ») et fermer ce qui manque : chaque forme
servie a une entrée de menu, y compris `play:{instance}:repeat` **sans destination**.

## Ce qui existe (fichiers)

- `public/js/session/board.js` (`#la-hz-na-aucun-producteur`), `cards.js` (`#cardid-decide`),
  `drag.js` (`#la-case-compose`), `context-menu.js`, `preview.js`, `move.js` ;
- `RiftboundHideAction.php`, `RiftboundHideView.php`, `RiftboundHiddenCards.php`,
  `RiftboundBattlefieldView.php`, `RiftboundSeatGestures.php`, `RiftboundActivations.php` ;
- `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`, `.agent/plateau.md`.

## Tranches

- **T1** — la case occupée et le geste de cacher.
- **T2** — jouer depuis la case, en Main Phase et en fenêtre.
- **T3** — la capacité empruntée et les coûts additionnels déclarés au menu.
- **T4 — les parcours** : un plateau pré-monté où un siège humain cache, passe le tour, puis joue
  la carte cachée ; un parcours `Viktor Champion Deck` qui active une capacité empruntée ;
  `make js-check`, `make js-test`, `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation**.

## Sortie attendue

`[Hidden]` est jouable de bout en bout par un humain. Couverture des effets inchangée. Aucun
schéma, aucun ADR attendu.

## Livrée

**`[Hidden]` est jouable de bout en bout par un humain** : cacher une carte de main au glissé vers la case Hidden ou
au menu, passer le tour, puis la jouer depuis la case — au clic, au clavier ou au menu, en Main Phase comme dans une
fenêtre ; deux cartes sous `Bandle Tree` ; et le siège d'en face n'en voit que des dos. La capacité empruntée
d'`Heimerdinger, Inventor` et chaque coût additionnel servi ont leur entrée de menu. Aucun schéma, aucun ADR.

- **T1 — la case occupée et le geste de cacher.** Côté serveur, deux corrections de projection (voir « Ce qui
  différait ») : `hide` entre au vocabulaire fermé de `RiftboundSeatGestures`, et `facedown` sert une liste `cards`.
  Côté écran, `public/js/session/hidden.js` rend un dos officiel (`back-blue.png`, une `<img>`) par carte comptée,
  pose l'instance, la carte et l'art (découvert au survol et au focus) pour le seul contrôleur ; `board.js` pose
  `data-hz` et `data-count` sur la case, `rb-bd-hz.css` décale deux cartes dans la même case. Le glissé d'une carte
  de main dont `gestures` porte un `hide` vers ce lieu fait de la case une cible (`drag.js`
  `#la-case-hidden-est-un-second-verbe`) ; le menu contextuel dit « Cacher vers … » et compose `hide:`.
- **T2 — jouer depuis la case** (`HiddenPlay`) : la face devient un bouton (clic, `Entrée`, `Espace`) quand ses
  `gestures` portent un `play` offert, et envoie `play:{instance}:{destination servie}` — aucune affordance de
  destination (811.1.d.1). La bulle dit « sans son coût de base (811.1.b) » ; `data-playable` suit l'offre et garde la
  face lisible sous l'atténuation d'une fenêtre (811.6). Une question ouverte reprend le nœud (`designate.js`).
- **T3 — la capacité empruntée et les coûts déclarés** (`context-menu.js` `#emprunter`, `#les-couts-declares`) :
  `activate:{instance}:borrowed:{cardId}:{rang}`, l'entrée nommée « Activer — capacité de {nom servi de la
  prêteuse} » ; la clef de coût lue par sa valeur `true` (`accelerate`, `repeat`, `additional`, et tout coût futur),
  `play:{instance}:repeat` sans destination (`drag.js playActionId()`). Le `#help-modal` le dit ; aucune touche
  nouvelle.
- **T4 — les parcours** : trois plateaux pré-montés et sept parcours (`session-hidden.spec.js`,
  `session-borrowed.spec.js`).
- **T5 — la documentation** : `plateau.md` et `routing.md` du plugin, au présent.

### Ce qu'un humain fait désormais, et par quel geste

| Geste | Règle | Glissé / clic | Clavier / menu | Identifiant |
|---|---|---|---|---|
| cacher une carte de main | 421, 811.1.b | glisser sur la case Hidden du lieu | `Maj+F10` → « Cacher vers … » | `hide:{instance}:battlefield:{n}` |
| cacher depuis la Champion Zone | 421.2.a | — | menu de la carte | idem |
| jouer depuis la case, Main Phase | 811.1.b | clic sur la face | `Entrée` / `Espace`, ou « Jouer vers … » | `play:{instance}:battlefield:{n}` |
| jouer depuis la case, en fenêtre | 811.6 | idem, la face reste lisible | idem | idem |
| deux cartes cachées | 107.3.b.1 | chaque face a sa porte | idem | idem |
| relire sa carte cachée | ⚖️ n°1 | survol | focus, `I` | — |
| activer une capacité empruntée | 477.2 | — | « Activer — capacité de … » | `activate:{instance}:borrowed:{cardId}:{rang}` |
| déclarer `[Accelerate]` / `[Repeat]` / un coût écrit | 805, 820, 356.2.b | — | « … avec [Accelerate] », « … avec [Repeat] », « … en payant son coût additionnel » | `play:{instance}[:{lieu}]:{coût}` |

### Ce que le serveur sert réellement, relevé dans la projection

- `battlefields[].facedown` : `{count}` aux deux sièges ; **`cards`** — `[{instanceId, cardId, hiddenAtTurn,
  gestures}]`, une entrée par carte dans l'ordre de la zone — au seul contrôleur du lieu, clef ABSENTE pour l'autre et
  pour un spectateur.
- Sur une carte cachée depuis un tour antérieur : `gestures` = `[{kind: play, rule, unavailable: null, destination:
  "battlefield:{n}"}]` — `rule` vaut `353` en Main Phase, `338.1.a` dans une fenêtre de Réactions, `347.1` en
  Showdown. Cachée ce tour-ci : `[]`. Quand une autre question occupe le siège, l'entrée est grisée
  (`not_now` / `awaiting_payment`, `nobody_is_awaited`), comme une carte de main.
- Sur une carte de main `[Hidden]` : `{kind: hide, rule: "421", unavailable: null, destination: "battlefield:{n}"}`, une
  par lieu libre contrôlé — y compris sur le Chosen Champion.
- Sur `Heimerdinger, Inventor` : `{kind: activate, rule: "377", unavailable: null, abilityIndex: 0, borrowedCardId:
  "ogn-265-298"}` à côté de ses `move`.

### Ce qui différait du cadrage, nommé

1. **La projection LEVAIT dès qu'un siège humain pouvait cacher.** `hide:` porte une `instanceId` mais son verbe
   manquait à `RiftboundSeatGestures::KINDS`, et `kindOf()` lève sur un verbe inconnu (`#vocabulaire`) : la vue d'un
   humain avec une carte `[Hidden]` cachable rendait une erreur. Aucun siège CPU ne cache (ADR 0065), aucune partie
   mesurée ne projette pour un CPU — personne ne l'avait traversé. Le dossier supposait `gestures` déjà servi.
2. **`facedown.card` ne décrivait que la PREMIÈRE carte** (`$cards[0]`) : sous `Bandle Tree`, la seconde n'avait ni
   instance ni geste servi, donc injouable depuis l'écran alors que le moteur l'offre. Elle est remplacée par `cards`,
   une liste — une projection dérivée, sans schéma ; `GameSessionBattlefieldsTest` garde la forme et le masquage.
3. **Aucun prix n'est servi sur une carte cachée** : l'écran ne peut pas « imprimer le prix servi ». Il dit la raison
   par la règle (811.1.b) et n'invente aucun montant ; un coût restant dû passe par le paiement ordinaire.
4. **Le format de scénario n'avait rien à apprendre** : un `act` est déjà un geste que l'offre doit contenir. Les deux
   plateaux de cache sont une suite de gestes du siège 0 humain depuis l'état initial (garder, poser `Overzealous Fan`,
   le déplacer sur `Bandle Tree`, passer le Focus, préparer deux runes, cacher) ; `StagedScenario` n'est pas touché.
5. **`playActionId()` jetait le coût déclaré quand il n'y avait pas de destination** — la forme `repeat` d'un sort
   serait partie NUE. Il recopie désormais la grammaire du serveur (`play:{instance}:{coût}`) ; le test unitaire qui
   gardait l'ancienne forme pour un `[Accelerate]` sans Location est réécrit (cette forme n'est jamais servie).

### Les plateaux pré-montés et les parcours

| Plateau | Paire, graine | Obtenu par | États nommés |
|---|---|---|---|
| `cacher-et-jouer` | `Teemo Turbo Tempo` / `Zed Champion Deck`, 17401 | gestes du siège 0 humain | `cacher-offert` (tour 3, deux runes prêtes, `hide:` offert), `deux-cartes-cachees` (tour 5, Main Phase, deux cartes jouables) |
| `cache-en-fenetre` | `Teemo Turbo Tempo` / `Viktor Champion Deck`, 17401 | les mêmes gestes | `cache-en-fenetre` (tour 4, fenêtre de Réactions sur `Hidden Blade`, état Closed) |
| `capacite-empruntee` | `Viktor Champion Deck` / `Garen Proving Grounds`, 17491 | les 83 décisions acceptées du siège 0 d'une partie CPU contre CPU, sans `only_legal_action` | `capacite-empruntee` (tour 12, `Heimerdinger` offre l'activation empruntée à `Herald of the Arcane`) |

Parcours : cacher au glissé et au menu ; relire sa carte (survol, `I`) ; cacher, finir le tour, jouer depuis la case
au clic ; deux cartes, la seconde au clavier et le menu de la case ; **la vie privée** ; la case en fenêtre ;
la capacité empruntée.

**La preuve que la carte cachée n'atteint pas l'adversaire** : un compte sans siège (la même branche de projection que
le siège d'en face — `cards` n'est posée que pour le contrôleur du lieu) ouvre la partie sur `deux-cartes-cachees`. La
projection qu'il reçoit vaut `{count: 2}` ; la case montre deux dos dont le texte alternatif est « Carte face
cachée » ; aucune instance, aucun `data-card-id`, aucun art, aucun rôle ni `tabindex` dans la case ; et le HTML entier
de sa page ne contient ni les deux instances, ni les deux identifiants de corpus, ni les deux noms.

### Ce qui reste ouvert — hors périmètre

- **B du ⚖️ n°2** : un motif servi sur une carte cachée qu'un `Noxus Saboteur` ferme
  (`plateau.md#la-case-hidden-fermee-par-un-saboteur`, avec `#pourquoi-pas-jouable`).
- **Deux cartes dans une case** : le décalage est un symptôme, remonté au design (`#deux-cartes-cachees-au-navigateur`).
- **Le libellé d'une capacité empruntée** et **le montant d'un coût additionnel** ne sont pas servis
  (`#emprunter-au-navigateur`, la ligne « DÉCLARER un coût additionnel ») ; aucun plateau ne déclare un coût dans un
  navigateur.
- **Moteur, relevé en montant le plateau** : `Sprite Call` joué depuis la case (811.1.d.3, « *you must choose to play
  that unit at that battlefield* ») demande encore la Location de son Sprite entre la Base et le lieu — la 811.1.d.3
  n'est pas appliquée à un jeton que le sort fait jouer.
- **Le journal des décisions** (`GET /journal`, un compte sans siège suffit) porte `hide:{instance}:…` et les
  `alternatives` d'un siège humain, donc l'identité d'une carte cachée ou d'une main — il n'est rendu qu'à l'ouverture
  du tiroir et n'atteint pas le DOM d'un spectateur autrement ; c'est une question de contrat du journal
  (`.agent/routing.md`), pas de cet écran.

## Mesures

<a id="releve-174"></a>
### Le relevé d'entrée — `main` `bcc1cab2`

Couverture 173 / 735 / 272 ; refusées OGN 0 / OGS 0 / SFD 58 / UNL 117 / VEN 97. 3 923 tests PHP, 256 tests JS
unitaires, js-e2e-full 80 passed, 16 scénarios pré-montés. Schéma d'état 1.69, dernier ADR 0101. Référence
`Lux Proving Grounds` / `Garen Proving Grounds` 12-18 / 21 614 pas.

<a id="couverture-174"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`), rejouées après

| | avant (`bcc1cab2`, relevé d'entrée) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 173 / 735 / 272 | 173 / 735 / 272 |
| refusées OGN · OGS · SFD · UNL · VEN | 0 · 0 · 58 · 117 · 97 | 0 · 0 · 58 · 117 · 97 |

Écart nul, attendu : aucune ligne du compilateur ni du moteur n'est touchée ; les deux corrections de T1 sont des
projections.

<a id="cpu-174"></a>
### La paire de référence — `riftbound:game:measure`, 30 parties, graines 1..30, `--no-debug`

| | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 pas | **12-18 / 21 614 pas** |

Écart nul : aucune politique CPU ne lit `gestures`, et aucune ne cache.

<a id="gardes-174"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | 3 925 tests (3 923 + 2), vert |
| `make js-test` | 266 tests (256 + 10), vert |
| `make db-e2e` puis `make js-e2e-full` | 19 scénarios montés (16 + 3) ; **87 passed** (80 + 7), 25,5 min |
| `make stan`, `make cs-check`, `make js-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check`, `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound` | verts — 3 925 tests dans exactement une suite, 0 renvoi `.md#ancre` cassé |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/plateau.md` — `#la-case-hidden` (neuf) ; réécrits au présent :
  `#garnison-et-hiddingzone`, `#jouer-une-carte-cachee-au-navigateur` (les deux gestes et leurs deux portes),
  `#la-case-hidden-fermee-par-un-saboteur` (A tranché, B ouvert), `#deux-cartes-cachees-au-navigateur`,
  `#emprunter-au-navigateur`, `#pourquoi-pas-jouable` (le premier producteur de `[data-playable]`) et la ligne
  « DÉCLARER un coût additionnel optionnel ».
- `src/Plugin/Riftbound/.agent/routing.md` — `battlefields[].facedown` sert `cards` ; `gestures` porte `hide` et
  `borrowedCardId` ; la grammaire `activate:{instance}:borrowed:{cardId}:{index}`.
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — la capacité empruntée a sa porte.
