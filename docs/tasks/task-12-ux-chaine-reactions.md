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

### Smart Pass (§45-46) — recommandation à valider avec Raulnet

Quand une fenêtre de Reactions s'ouvre et qu'un siège humain n'a **aucune** réponse
légale (pas une seule carte/capacité à permission Reaction jouable), le moteur ne crée
pas de Decision Request : des alternatives vides ne sont pas une décision — cohérent avec
« une tâche imposée n'est pas une décision » et le §96 (non-interruption inutile). Dès
qu'UNE réponse existe, l'arrêt est total (RFT-UX-007/008). La fuite d'information du §47
(« continuation instantanée = il n'a rien en main ») est **sans objet en solo contre un
CPU** — à réexaminer le jour d'un PvP, noter au moment de l'implémentation. Le mode
MANUAL (§46) est V2, écarté nommé.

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

- Le **Smart Pass** ci-dessus : valider la recommandation (elle touche le moteur — c'est
  la task-02/03 qui décide de créer ou non la Decision Request — cette tâche n'en fait
  que le rendu).
- La forme de la surimpression de Chain : **livraison design ou CSS custom** (même
  arbitrage par composant que la task-11 ⚖️ — le thème n'a aujourd'hui aucune classe de
  Chain, vérifié à l'étude).

## Critères d'acceptation

- Une partie où le CPU joue un sort : l'humain voit la carte partir sur la Chain, reçoit
  la fenêtre, passe ou réagit, voit la résolution — chaque étape un pas animé, jamais un
  saut d'état.
- Un `[Add]` (rune, Seal, Dragonsoul Sage) ne produit NI surimpression de Chain NI
  attente à l'écran — test de non-régression visuelle du 429.2.
- Un siège humain sans réponse légale ne voit pas de fenêtre (si le Smart Pass est
  validé) ; avec une seule réponse, il la voit toujours.
- La bande d'état et l'atténuation s'activent ensemble, et un état Neutral Open n'affiche
  rien (le défaut silencieux du design).

## Hors périmètre

Combat/Showdown (task-13) ; le Game Log (§69 — V1.5, avec la task-13) ; les vitesses
d'animation (V2) ; toute modification du moteur (les producteurs viennent de 02-04).
