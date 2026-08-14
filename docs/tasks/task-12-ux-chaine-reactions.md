# Task 12 — UX : la Chain, les Reactions, l'animation des pas

**Volet UX. Dépend de : 10-11 côté front, 02-04 côté moteur — la fenêtre de Reactions
n'existe qu'avant la résolution d'un Spell (337.2/359.3.c, amendement task-03), donc son
rendu attend le premier Spell jouable (task-04). La surimpression de Chain, elle, a un
producteur dès la task-03 (jouer une Unit la traverse). Suit le rythme des producteurs.**

## Objectif

Quand une Chain existe, l'écran le dit ; quand c'est au joueur de réagir, il ne peut pas
le rater ; quand l'IA agit, on la voit agir — jamais deux états sans le geste entre les
deux. C'est la moitié « temps réel » du document UX : §37-51 et l'animation §71-72.

## Références

- UX : §37-40 (Chain, Pending/Finalized), §41-47 (PASS, Priority, Focus, Smart Pass,
  fuites d'information), §48-51 (tours IA, réactions croisées), §71-73 (animation, queue).
- Design : §12.9 « zones sans case » — la Chain est une **surimpression** pendant la
  résolution, pile visible et ordre de passage ; §12.12 — `reaction` = « bandeau de
  chaîne + fenêtre de réponse restreinte », la bande d'état de la turnbar sort du silence
  hors Neutral Open.
- Repo : l'arbitrage `events[]` (README, §12.12 amendé par la roadmap : « résolu en
  n'existant pas »), le critère de découpe (task-02), la 429.2 (aucun `[Add]` n'ouvre de
  fenêtre — l'écran ne doit donc JAMAIS montrer d'attente sur un ajout de ressources).

## Arbitrages rendus

### La file d'animation consomme les pas d'`advance` — pas d'events[]

Le §72 du document UX décrit une « Visual Event Queue » nourrie par des « Server
Events ». **Il n'y aura pas d'events[]** — décision §12.12 déjà actée : chaque pas
d'`advance` écrit son snapshot et la suite des états EST le flux. La file d'animation du
front est donc une file **de pas** : le client rappelle `advance`, chaque pas rendu est
une unité d'animation, et l'écran peut être en retard de deux pas sur le serveur sans
autorité métier (exactement l'intention du §72, réalisée avec la structure qui existe).
Conséquence heureuse : la visualisation des actions IA (§48, « jamais avant/après sans le
geste ») est **structurellement garantie** — un pas = un geste, il n'y a rien à dériver
par diff d'états.

### Smart Pass (§45-46) — tranché (Raulnet, 2026-08-14) : validé, ET la task débloque
### d'abord l'offre de Reaction

Quand une fenêtre de Reactions s'ouvre et qu'un siège humain n'a **aucune** réponse
légale (pas une seule carte/capacité à permission Reaction jouable), le moteur ne crée
pas de Decision Request : des alternatives vides ne sont pas une décision — cohérent avec
« une tâche imposée n'est pas une décision » et le §96 (non-interruption inutile). Dès
qu'UNE réponse existe, l'arrêt est total (RFT-UX-007/008). La fuite d'information du §47
(« continuation instantanée = il n'a rien en main ») est **sans objet en solo contre un
CPU** — à réexaminer le jour d'un PvP, noter au moment de l'implémentation. Le mode
MANUAL (§46) est V2, écarté nommé.

**La condition de la validation, posée en la rendant** : aujourd'hui l'offre de paiement
depuis un état Closed n'existe pas (`RiftboundMainPhaseView` ne construit la sienne que
pour la Main Phase — roadmap, écart nommé de `reaction`), donc un siège humain n'a
JAMAIS d'autre réponse que PASS, et un Smart Pass seul ferait disparaître la fenêtre
entière — celle que la session 20 a exercée. La task écrit donc **d'abord** la vue de
paiement indépendante de la phase : jouer une carte `[Reaction]` dans la fenêtre
(338.1.a, 813.1.c.1), ce qui rend `Premonition` et `Consult the Past` jouables depuis
l'étape Execute. Le Smart Pass devient alors observable dans les deux sens — fenêtre
quand une réponse existe, saut quand aucune — et le critère d'acceptation « il passe ou
réagit » reste exerçable. C'est le seul point où cette task touche le moteur, et il
amende le « Hors périmètre » ci-dessous.

### La surimpression de Chain — tranchée par la livraison design du 2026-08-14

La question « livraison design ou CSS custom » ne se pose plus : la resynchronisation du
thème porte la **section 30** (`.rb-chain`, `.rb-chain-veil`, `.is-pending`/`.is-final`,
`.rb-chain__state`, la modale `.rb-pay`), spécifiée en **§12.13** avec son épreuve
`/design/board-kit.html`. Cette task **consomme** ces classes — aucune classe de chaîne
en CSS custom, et le thème ne s'édite jamais (`.agent/frontend.md`).

## Tranche 1 — le moteur — livrée (2026-08-14)

Les deux seules touches moteur que l'arbitrage Smart Pass autorisait sont écrites, **dans cet
ordre**, et rien d'UI n'a bougé. L'état complet est dans `.agent/roadmap.md` (entrées `reaction` et
« Le Smart Pass ») ; ce qu'il faut retenir ici :

- **l'offre de Reaction depuis un état Closed** (338.1.a, 813.1.c.1). `Premonition` et `Consult the
  Past` sont jouables dans la fenêtre, par le **même** `play:{id}` et le même Process of Play que la
  Main Phase (338.1.a.4). La 444 s'y applique telle quelle ;
- **le Smart Pass** (§45-46) : un siège humain sans réponse légale ne voit pas de fenêtre, le moteur
  passe pour lui — un pas, un snapshot, **aucune** ligne de `session_decisions` ;
- **la condition posée en rendant l'arbitrage a été tenue** : les deux sont dans le même commit, et
  les deux branches (fenêtre / saut) sont exercées sur le même plateau à une carte près.

**La découverte de la tranche, qui change ce que l'UI a à faire** : `RiftboundMainPhaseView` ne
consultait déjà pas la phase — l'offre est un fait, seule sa traduction en actions est un moment.
Elle s'appelle `RiftboundSeatOffer`, et la fenêtre **filtre** son offre au lieu d'en construire une
seconde. Conséquence pour §2 ci-dessous : les sources à permission Reaction se surlignent avec
exactement la même mécanique `[data-playable]` que la task-11, sans cas particulier — elles portent
un `instanceId` dans `legalActions` comme n'importe quelle carte jouable.

**Ce que la tranche 1 n'a pas fait, nommé** : aucun pixel (tout §1-§4 reste à faire), les
**capacités activées** de la 338.1.a (aucune du corpus n'est exécutable), la 811.6 (une carte cachée
qui *gagnerait* `[Reaction]` — la `FacedownZone` n'est peuplée par rien), le mode MANUAL du §46 (V2)
et la fuite d'information du §47 (sans objet en solo, à rouvrir en PvP).

## Spécification

### 1. La Chain à l'écran (§37-38)

Surimpression (le logement que §12.9 lui assigne) : la pile dans l'ordre de résolution,
chaque item avec sa carte source, son contrôleur, et son statut Pending/Finalized
distingué visuellement (§38) — statut servi par la projection, jamais déduit. La
surimpression n'est pas modale : le plateau reste lisible derrière (§56 — le Board reste
l'espace principal).

### 2. La fenêtre de Reaction (§39-42)

`awaiting: reaction` → bandeau « vous pouvez réagir » impossible à rater (§97), les
sources à permission Reaction surlignées (même mécanique `[data-playable]` que la
task-11), les autres atténuées, et le PASS dans la zone d'action principale avec son
libellé contextuel (`PASS PRIORITY`). Priority : crochets + puce `.rb-bd__hand` du thème
(déjà posés par la task-11) ; Focus : un mot dans la puce en Showdown (design §12.9),
jamais un indicateur permanent (§44).

### 3. La bande d'état (roadmap §12.9)

`closed`/`showdown` ont désormais des producteurs (tasks 02/06) : la bande de la turnbar
sort du silence hors Neutral Open, et l'atténuation des cartes non jouables s'active avec
elle — le couple `data-state` + `[data-playable]` de la roadmap, dans le même commit.

### 4. Les animations (§71)

Une représentation courte par type de pas (draw, channel, play, resolve, recycle,
exhaust…), déclenchée par le pas lui-même. Registre du thème : mécanique, 90-120 ms,
jamais de retard infligé au moteur (§71) ; `prefers-reduced-motion` respecté sauf pour
l'atténuation de jouabilité, qui est de l'information (design §12.9).

## Décisions ouvertes ⚖️

Aucune : les deux qui restaient sont rendues ci-dessus (Smart Pass le 2026-08-14 par
Raulnet, la forme de la surimpression le même jour par la livraison design elle-même).

## Critères d'acceptation

- Une partie où le CPU joue un sort : l'humain voit la carte partir sur la Chain, reçoit
  la fenêtre, passe ou réagit, voit la résolution — chaque étape un pas animé, jamais un
  saut d'état.
- Un `[Add]` (rune, Seal, Dragonsoul Sage) ne produit NI surimpression de Chain NI
  attente à l'écran — test de non-régression visuelle du 429.2.
- Un siège humain sans réponse légale ne voit pas de fenêtre (Smart Pass validé) ; avec
  une seule réponse, il la voit toujours — et les deux branches sont exerçables, parce
  que `Premonition`/`Consult the Past` sont jouables dans la fenêtre depuis cette task.
- Une carte `[Reaction]` jouée dans la fenêtre suit la FEPR complète : paiement (444, la
  modale si plusieurs solutions), finalisation, nouvelle fenêtre, résolution — et une
  carte SANS `[Reaction]` reste refusée `not_a_reaction` (338.1.a.2), avec un test.
- La bande d'état et l'atténuation s'activent ensemble, et un état Neutral Open n'affiche
  rien (le défaut silencieux du design).

## Hors périmètre

Combat/Showdown (task-13) ; le Game Log (§69 — V1.5, avec la task-13) ; les vitesses
d'animation (V2) ; toute modification du moteur **sauf** les deux que l'arbitrage
Smart Pass nomme — l'offre de Reaction depuis un état Closed et le saut de fenêtre à
zéro réponse (les autres producteurs viennent de 02-04). Le mode MANUAL du §46 (V2) ;
le ciblage (355.8) reste dehors, donc les deux Reactions jouables sont celles qui
piochent — un sort `[Reaction]` à cibles attendra son producteur.
