# Task 12 — UX : la Chain, les Reactions, l'animation des pas

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Tranche 2 — le rendu — livrée (2026-08-14)

Les quatre points de la spécification sont à l'écran, **sans une ligne de moteur** : la projection
servait déjà tout (`chain`, `awaiting`, `legalActions`, `state`). Ce qui a été écrit est un module
(`public/js/session-chain.js`), une feuille (`public/css/rb-bd-chain.css`), deux hôtes dans le
gabarit, et trois retouches à `session-turn.js`.

**La découverte de la tranche, et elle n'était pas dans le périmètre annoncé : le bouton `Play` de
la Main Phase affichait son identifiant brut depuis la task-11.** La tranche 1 avait nommé le
manque pour la seule fenêtre de Reactions (« un `play:{id}` n'a pas d'entrée dans `LABELS` »), or
`selectionPanel()` construisait déjà son bouton sans `override` : un joueur qui sélectionnait une
carte lisait `play:p0:ogn-175-298:0` là où le docblock du fichier promettait `Play`. Les deux se
corrigent au même endroit parce que c'est **le même identifiant**, ce que la 338.1.a.4 dit du geste
lui-même — et la correction se sépare en deux usages : `Play` tout court quand la carte est déjà
nommée au-dessus (Main Phase), `Play {nom}` quand plusieurs Reactions arrivent côte à côte et que
rien d'autre ne les distingue.

**Un second défaut trouvé au passage, une fois par tour depuis la task-03** : `main:rune_pool`
(316.3) n'avait pas d'entrée dans `NARRATION`, donc le bandeau affichait l'identifiant brut au
moment précis où la phase du joueur s'ouvre. C'est le repli « vrai et ça se remarque » qui a fait
son travail — il restait à le remarquer.

Ce que chaque point a coûté :

- **§1 — la surimpression.** `session-chain.js` ne lit que `projection.chain` : le statut est servi
  (329), l'ordre est lu (`items` va du plus ancien au plus récent, la 340.1 résout du plus récent,
  donc la pile s'affiche à l'envers et `.is-next` va au sommet). Aucune classe de chaîne n'est
  inventée — la section 30 du thème les porte toutes. **Le 429.2 est structurel** : un `[Add]` ne
  pose aucun item, donc le champ que ce module lit reste vide ; deux tests le prouvent **côté
  serveur**, dont un neuf pour le geste seul (`test_an_add_ability_alone_opens_no_chain_and_asks_nothing`),
  qui vérifie les trois moitiés de la règle — hors Chain, sans Priority, état non fermé ;
- **§2 — la fenêtre.** Le bandeau prend l'aplat `--rb-warning`, la MÊME teinte que la bande d'état
  affiche au même moment (« reaction seulement ») : deux repères d'un seul moment, une couleur.
  Le surlignage des Reactions jouables n'a demandé **aucun** cas particulier, comme la tranche 1
  l'annonçait ;
- **§3 — la bande d'état.** Rien réécrit : `turnState()` et `reflectTurnState()` lisent déjà
  `projection.state`, et `GameSessionPlaySpellTest` prouvait déjà `closed: true` pendant la fenêtre
  et `false` après. Les deux tests neufs ajoutent les deux bouts manquants — Neutral Open après un
  `[Add]`, Closed pendant un paiement ;
- **§4 — les animations.** La boucle d'`advance` **est** la file : la zone d'action remplace son
  contenu à chaque pas, donc l'élément est neuf et son animation repart seule, y compris entre deux
  pas identiques. Rien n'attend en JS, donc aucun retard n'est infligé au moteur.

### Ce que la tranche 2 n'a PAS fait, nommé

- ~~**`/design/board-kit.html` n'existe pas**~~ — **retrouvé par Raulnet le 2026-08-14 même**
  (posé dans `.local/design/`, hors dépôt comme le reste du design) et confronté à la tranche le
  soir même. Verdict : la structure HTML **dérivée des sélecteurs** par la tranche est celle du
  kit — le conteneur non stylé de `__name`/`__by` y est, `.is-final.is-next` cumulés au sommet
  aussi — et le kit tranche lui-même le point suivant : son CSS d'épreuve pose
  `position: relative` sur `.rb-bd`, **la même ancre qu'`app.css`**. Une seule dérive de version :
  le thème qu'il embarque a une révision de retard (le bloc `.rb-phase__step` manque), et il
  reproduit le double `.rb-hand` (sections 28 vs 30.5) déjà relevé en task-11. **Reste à remonter
  au design** : livrer l'épreuve dans la resynchro (elle n'était pas dans celle du 2026-08-14),
  et les deux défauts qu'elle confirme.
- **Le thème positionne `.rb-chain` sans déclarer de bloc conteneur.** `position: absolute` +
  `inset: 0` sur le voile, et aucune règle ne rend un ancêtre positionné : sur une page où rien ne
  l'est, la chaîne atterrit au coin du **viewport** et le voile couvre l'écran entier — exactement
  la modale que §12.13 refuse d'en faire. L'ancre `.rb-bd { position: relative }` est dans
  `app.css`, et c'est le seul des trois cas de ce genre qui n'ait **pas** à être corrigé à la
  source : §12.13 écrit que les positions sont légitimement du CSS de page.
- **`.rb-chain__by` n'a pas de place propre dans la grille du thème.** `.rb-chain__item` est
  `auto 1fr` et `.rb-chain__state` réclame `grid-column: 2` ; posés en enfants directs, `__name` et
  `__by` envoient le second dans la colonne de 20 px de l'ordinal. Un conteneur non stylé les tient
  ensemble. **À vérifier contre l'épreuve le jour où elle existe.**
- **Aucune animation sur le PLATEAU**, seulement sur la zone d'action. Les pas nomment pourtant les
  cartes qu'ils ont bougées (`detail.drawn`, `detail.channeled`, `detail.readied`) — ce n'est donc
  pas une dérivation qui manque. Ce qui bloque est la **forme de la boucle** : `run()` charge l'état
  *avant* de demander le pas, si bien que le plateau affiché pendant `renderStep` est celui d'avant
  et que les cartes nommées n'y sont pas encore. Le débloquer demande de repeindre le plateau après
  le pas plutôt qu'avant, ce qui est un changement de la boucle et pas un ajout d'animation.
- **Trois mouvements pour treize identifiants de pas**, et c'est une décision plutôt qu'un
  raccourci : treize directions ne se mémorisent pas, et §17 veut de toute façon que le mot porte —
  il est là, avec son numéro de règle. Les trois disent la seule chose qu'une direction sache dire,
  d'où la chose vient.
- **`.rb-order` (382) et l'emphase Combat/Showdown** restent sans producteur — task-13.
- **Le mode MANUAL du §46 et la fuite d'information du §47** restent écartés comme en tranche 1.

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

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La fenêtre de la 338.1 offre ses DEUX gestes — déménagé de `.agent/moteur.md`

**L'écart nommé de cette valeur est FERMÉ (task-12, tranche 1, 2026-08-14) : la 338.1 offre
enfin ses DEUX gestes.** Jouer une carte `[Reaction]` dans la fenêtre (338.1.a, 813.1.c.1) est
écrit, et `Premonition` comme `Consult the Past` sont jouables depuis l'étape Execute.

**Ce qui manquait n'était ni une règle ni une vue à écrire, mais une ligne à tracer ailleurs**,
et c'est la découverte de la tranche : `RiftboundMainPhaseView::of()` **n'avait jamais consulté
la phase**. Elle lit une Base et une main — ce qu'un siège tient, pas un moment du tour — et
seule sa traduction en actions dépendait de la Main Phase. La « vue de paiement indépendante de
la phase » que cette entrée réclamait existait donc déjà à moitié sous un nom faux. La classe
s'appelle `RiftboundSeatOffer` depuis, avec deux couples de méthodes au lieu d'un
(`legalActions`/`assertLegal` pour la 410.1, `reactionActions`/`assertLegalReaction` pour la
338.1) et **un seul énumérateur** : la fenêtre *filtre* l'offre par `[Reaction]` au lieu d'en
construire une seconde, ce qui rend structurellement impossible qu'une carte soit payable en
Main Phase et pas dans la fenêtre pour une autre raison que le mot-clef.

Trois conséquences écrites plutôt que subies :

- **`play:` est le même identifiant dans les deux listes**, parce que c'est le même Process
  of Play : la 338.1.a.4 dit « *following the steps of playing a card* ». Seule la **règle
  citée** change (`338.1.a` au lieu de `353`), ce que la puce `.rb-ruleref` de l'écran affiche.
  La 444 s'applique telle quelle — une Reaction payable de plusieurs façons pose la même
  Decision Request qu'en Main Phase, sans une ligne de plus. **Et la 355.2 aussi, depuis
  qu'elle a un producteur** : les trois fenêtres passent par un seul émetteur, donc une unité
  `[Reaction]` déplie ses Locations comme n'importe quelle autre — ce que la 813.3.a exige
  (« *Playing **Units** with Reaction still has the inherent restrictions* ») ;
- **`[Reaction]` est le premier mot-clef que le compilateur lise DEUX fois** :
  `RiftboundEffectCompiler` l'**ignore** en compilant (813.3 : « *It is only Permission* ») et
  le **demande** par `isReaction()`. Les deux lectures cohabitent précisément parce qu'une
  permission ne se compile pas ; un test les tient ensemble pour qu'elles ne divergent pas ;
- **le refus `ActionNotOffered` de la fenêtre a changé de fichier** : il vit maintenant dans
  `RiftboundTurnActions`, avec l'énumération qui le fonde, comme celui de la Main Phase. Un
  site déplacé et non un site de plus — `RefusalCodeTest` le recense.

**Ce que la fenêtre n'offre toujours pas, nommé** : les **capacités activées** de la 338.1.a,
faute d'une carte du corpus dont l'artefact en porte une d'exécutable (`unsupported_ability:
activated`, 162 cartes) ; les exceptions de la 338.1.a.3, qu'aucun effet ne crée ; et la
seconde moitié de la 338.1.a.2 — « *one that **will have** Reaction when played under
appropriate circumstances* », c'est-à-dire la 811.6, une carte cachée qui gagne le mot-clef en
étant jouée depuis sa face cachée. Rien ne peuple la `FacedownZone`, donc ce cas ne peut pas se
produire ; le jour où il le pourra, il s'ajoutera dans `isReaction()` et non dans un second
lecteur.
