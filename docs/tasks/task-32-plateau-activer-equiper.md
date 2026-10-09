# Task 32 — plateau : activer une capacité, équiper un gear (398, 818, UX §41)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-25, sur `main` à `042e82f` (plan 24→31 terminé).** Front, **deux tranches**,
zéro `src/` attendu (le moteur est complet des deux côtés depuis les tasks 29 et 30 — un écart se
nomme), zéro CSS tant que le thème n'a pas de composant (remontée au design). Première des suites
du second plan, et la raison est dans sept rapports sur huit : « *personne ne l'a vu dans un
navigateur* ». Le moteur sait activer et attacher ; **un joueur humain ne peut ni l'un ni l'autre**.

## Le fait

Deux gestes que le serveur **offre** et que l'écran ne dessine pas :

| Geste | Identifiant composé | Ce que l'offre porte | Depuis |
|---|---|---|---|
| activer une capacité | `activate:{instance}:{index}` | la source (une carte du Board, Legend Zone comprise — 107.4) et le rang de la capacité | task-29 |
| équiper (`[Equip]`, 818) | le même `activate:` — c'est une capacité activée du gear | le gear source ; la cible « *a friendly unit* » passe par l'attente `target` (355.8) déjà rendue par `target.js` | task-30 |

Et une attente qui a gagné une clef : `awaiting.detail.paidWith` sous `kind: pay` (357.2 — les
coûts non standard payés par la source : `exhaust`, `kill`, `spend_buff`), absente quand il n'y en
a aucun (`.agent/routing.md`).

**Ce que le front ne dérive toujours pas** : aucune légalité. Il compose l'identifiant depuis ce qu'il
dessine (une instance, un rang), `POST /action` vérifie l'appartenance à l'offre. Le `unplayable`
par carte de la main n'a pas d'équivalent pour une **capacité** : c'est un manque à nommer (⚖️ n°2).

## Références

- `.agent/plateau.md` — la reprise « le JS rend et envoie, il ne décide rien », `#touches` (la
  convention : touches de fonction = affichage, lettres = geste sur la carte survolée, `Entrée`/
  `Espace`/`Menu`/`Échap` natifs, toute touche nouvelle entre dans `#help-modal` dans le même commit
  et par `keys.js`), `#modale-sans-fondu`, la discipline « la question ouverte gagne le nœud ».
- `.agent/routing.md` — `awaiting.detail`, `paidWith`, `projection.battlefields[].units[].attachments`.
- `public/js/session/` — `drag.js`/`move.js`/`discard.js`/`target.js` (les gestes existants),
  `turn.js` (le bouton unique et ses verbes), `translate.js` (les lignes d'attente), `keys.js`,
  `help.js`, `chain.js` (la surimpression : un item `ability` porte `source`).
- `tests/js/e2e/_game.js`, `scenarios/*.json` (les plateaux pré-montés de la task-22),
  `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()`.
- `docs/tasks/task-29-…` (⚖️ n°3, hors task : clic droit déjà pris par la reprise 5.3, bouton, ou
  lettre), `task-30-…` tranche 2 (le test d'API de bout en bout : poser, équiper, la Might monte).

## Existant

- L'offre, la validation, le journal, la projection — tout est côté serveur.
- `chain.js` sait déjà nommer un item `ability` par sa `source`.
- `target.js` sait faire désigner une cible : équiper est « activer puis désigner », deux gestes
  que l'écran a déjà à moitié.
- Aucune carte du corpus n'a de capacité **exécutable dans une fenêtre** (task-29, garde daté), donc
  la tranche ne touche que la Main Phase.

## Spécification

### Tranche 1 — activer

1. **Le geste** (⚖️ n°1) sur une carte du Board **ou de la Legend Zone** qui porte au moins un
   `activate:` dans l'offre — l'écran ne sait pas laquelle : il pose le geste sur toute carte du
   Board et laisse le `422 action_not_offered` répondre, **ou** la projection sert la liste des
   capacités activables par carte (⚖️ n°2). Une carte à plusieurs capacités demande un **choix de
   rang** : un menu, jamais un rang deviné.
2. **L'attente `pay` rendue avec `paidWith`** : la ligne d'attente (`translate.js`) dit « *exhaust*,
   *kill* » en identifiants, à côté du reste-à-payer ; le glissé de rune et `unplay:` tiennent tels
   quels.
3. **La surimpression** : l'item `ability` Pending apparaît dans `chain.js` avec sa `source` — déjà
   fait, à **vérifier** par un parcours.
4. **Un plateau pré-monté `capacite-offerte`** (task-22 : `StageE2eScenariosCommand`) avec une carte
   dont une capacité à coût `exhaust:self` est offerte — la task-29 en nomme huit ; et un parcours
   Playwright : offrir → activer → payer → fenêtre → résolution → journal.
5. `#help-modal` gagne sa ligne dans le même commit ; le garde des touches reste vert.

### Tranche 2 — équiper

1. `[Equip]` est un `activate:` du gear dont la résolution pose l'attente `target` : **rien de neuf
   en JS** si la tranche 1 est juste — la tranche le **prouve** par un plateau pré-monté
   `equipement-offert` (un Equipment sur le Board, une unité amie) et un parcours : activer → viser
   → la `might` servie monte → `attachments` porte le gear.
2. `board.js` pose `data-attachments` (par présence, comme `data-buffed`) — aucun pixel, la
   remontée `#unite-blessee` gagne son quatrième état à l'écran (c'est déjà écrit dans
   `.agent/plateau.md`).
3. Un Move d'une unité équipée emporte le gear (719.3.a) : le parcours le constate sur la garnison.

## Décisions ⚖️

### ⚖️ n°1 — le geste d'écran pour « activer »

Le clic gauche tape une rune, le clic droit arme la reprise (5.3), le glissé pose / déplace /
défausse / vise. *(recommandation d'avant l'arbitrage)* **Option A** : une **lettre**, `A`, sur la carte survolée ou focalisée — la
convention `#touches` (« une lettre désigne un geste sur la carte survolée »), et `I` en est le
précédent ; un menu Bootstrap (`dropdown`, du thème) s'ouvre sur la carte quand elle a plus d'une
capacité. **Option B** : un bouton visible sur chaque carte activable — mais l'écran ne sait pas
laquelle sans ⚖️ n°2, et le thème n'a pas ce composant. **Option C** : le clic droit ouvre un menu
contextuel (reprise + activer) — il change un geste livré. **Recommandation : A**, avec le menu
uniquement quand il faut choisir un rang, et la souris par `Menu`/`Maj+F10` déjà lié.

**Tranché (Raulnet, 2026-08-25) : C — le clic droit ouvre un MENU CONTEXTUEL sur toute carte que
le siège tient (main, Base, Battlefield, Legend Zone, Chain), et le menu propose les interactions
de CETTE carte** : activer (une entrée par capacité), jouer / déplacer vers une Location (Base, un
Battlefield), défausser quand une question de la 422.1.a est ouverte, reprendre (`unplay:`) sur la
carte Pending, épuiser / recycler sur une rune — et toujours **Info** (le détail que `I` ouvre).
« Banish » et tout geste sans producteur n'y figurent pas : le menu ne propose que ce que le
serveur offre. L'état des lieux qui a décidé : le clic droit ne fait aujourd'hui quelque chose que
sur une rune (recycler, 164.2.b) et sur la carte Pending (armer la reprise) ; partout ailleurs le
menu natif du navigateur s'ouvre. Ces deux gestes **entrent dans le menu** (une entrée chacun)
plutôt que de rester des clics droits implicites — un seul composant, une seule lecture : « clic
droit = que puis-je faire de cette carte ? ». Le glissé et le clic gauche ne changent pas ; le
menu est une seconde porte vers les mêmes identifiants, jamais une seconde légalité. Composant :
le `dropdown` Bootstrap du thème, ouvert à la position du pointeur ; `Menu`/`Maj+F10` l'ouvre au
clavier sur la carte focalisée. **Conséquence sur le ⚖️ n°2** : un menu qui liste des entrées doit
savoir lesquelles sont offertes — il est reformulé ci-dessous.

### ⚖️ n°2 — d'où le menu sait-il quelles entrées sont OFFERTES ?

Le front compose les identifiants et ne dérive aucune légalité (5.5) ; `legalActions` a été retiré
et ne revient pas. Mais un menu qui listerait « Activer », « Jouer à la Base », « Déplacer vers
Battlefield 2 » sans savoir si le serveur les offre ferait lire un `422` à chaque entrée grisée
qu'on n'a pas pu griser. **Option A** : chaque carte DÉCRITE (main, Base, Battlefields, champion,
Legend, Chain) gagne `gestures` — la liste des gestes que sa **nature** rend possibles (les
Locations de pose pour une carte de main, celles du Move pour une unité, une entrée par capacité,
`unplay` pour une Pending, `exhaust`/`recycle` pour une rune), chacune avec un verdict
`unavailable: null | {layer, reason, rule}` dans la forme exacte d'`unplayable`. C'est une
**projection de la même offre** (le précédent de la 7a : `awaiting.detail.candidates`), calculée
une fois par requête, servie au siège qui regarde, sans `id` composé — le front compose comme
aujourd'hui. Zéro schéma, un travail de projection PHP. **Option B** : le menu liste toutes les
entrées structurelles et grise sur `422` — le retour que la 5.5 refusait déjà pour la main.
**Recommandation : A** — et `unplayable` de la main devient le cas particulier de `gestures`
(gardé tel quel pour ne pas casser ses lecteurs, dit dans le dossier).

**Tranché (Raulnet, 2026-08-25) : A — `gestures` par carte décrite.**

## Prescrit sans arbitrage

- Aucune légalité dérivée à l'écran ; aucune ligne de CSS ; toute touche nouvelle dans
  `#help-modal` et par `keys.js` ; la question ouverte gagne le nœud.
- Deux plateaux pré-montés et deux parcours ; `make js-e2e` est le signal ; `js-e2e-full` au merge.
- Si ⚖️ n°2 = A : un test PHP sur la projection (siège qui regarde / autre siège), zéro schéma.

## Mesure de fin

`js-test` et `js-e2e` en hausse (parcours nommés), `make test` +N pour la projection, `db-e2e`
remonte six plateaux au lieu de quatre, `make test` sinon inchangé, e2e-full vert. Et **une partie
réelle jouée par Raulnet** où il active une capacité et équipe une unité — c'est la recette de fond.

## Hors périmètre — nommé

Les capacités dans une fenêtre de Reactions / Showdown (aucune exécutable au corpus), le rendu des
quatre états (design), le mode MANUAL du §46, `[Quick-Draw]` (819).


---

## Tranche 1 — livrée (2026-08-25)

### Livré

**`gestures`, par carte décrite** (⚖️ n°2, option A) — `RiftboundSeatGestures`, une **projection de
l'offre** que `POST /action` vérifie, calculée une fois par requête et posée par une **passe
unique** sur le payload assemblé (`RiftboundSessionProjection` `#un-seul-poseur`). Une entrée porte
`kind`, `rule`, de quoi composer (`destination`, `abilityIndex`, `stepIndex`) et
`unavailable: null | {layer, reason, rule, detail}` — **jamais d'`id` tout fait**, le précédent de
la 7a. Zéro schéma.

**Le menu contextuel** (⚖️ n°1, option C) — `public/js/session/context-menu.js`, un `dropdown`
Bootstrap ouvert au pointeur, au clic droit et à `Menu`/`Maj+F10`, sur **toute carte portant une
instance**. Ses entrées viennent de `gestures` ; un verdict les **grise** avec le motif du moteur au
lieu de les retirer. **Info** est la seule qui ne vienne pas du serveur — elle n'est pas un geste de
jeu, et sa présence fait qu'un clic droit ne tombe jamais sur un menu vide.

**Les deux clics droits implicites sont devenus des entrées.** `runes.js` perd son `contextmenu` et
sa branche `ContextMenu`, `chain.js` perd les siens **et son `Arming`** : le recyclage (164.2.b) et
la reprise (444.2.a) se lisent désormais avant de se faire. L'idiome
`ContextMenu || (shiftKey && F10)`, recopié deux fois faute d'un `bindKey()` qui sache exprimer un
modificateur, vit maintenant **une seule fois**.

**Le glissé n'a rien perdu** (précision de Raulnet) — poser, déplacer, défausser et le chemin
clavier sont intacts. `session-discard.spec.js` `#deux-portes-un-geste` le vérifie par l'assertion
qui compte : les deux chemins écrivent **la même ligne de journal**, `choice:{rang}:{instance}`.

**`paidWith` est RENDU** (357.2) — `translate.js` `#paid-with` écrit « *payé par la source :
exhaust* » à côté du reste-à-payer, en identifiants du moteur et jamais traduits. Le docblock de
`remainingCostLine()` l'annonçait depuis la 5.1.3 (« *la 357.2 posera un jour un `discard` ou un
`kill` à côté de ces deux clefs* ») ; **le parcours e2e a trouvé que ce jour n'était pas venu**, et
c'était un livrable de cette tranche que le cadrage listait sans que rien ne l'écrive.

### Trouvé

**⚠️ `legend` ÉTAIT UN IDENTIFIANT DE CORPUS NU, et ça rendait ses capacités inatteignables POUR
TOUJOURS.** C'est la trouvaille de la tranche, et elle n'était pas prévue.

La 107.4 met la Legend Zone sur le **Board**, la 107.4.c en fait un Game Object, et la 380 y vise
ses capacités activées — la task-29 (tranche 2) avait corrigé l'**offre** pour cette raison exacte,
en écrivant que l'oublier « *les aurait rendues inatteignables pour toujours plutôt que tard* ».
La **projection**, elle, servait toujours un `?string` : donc aucun `data-instance-id` sur ce nœud,
donc aucun geste ne pouvait s'y accrocher. Le même défaut, à l'autre bout de la même chaîne.

**Et c'est la SEULE activation qu'une partie réelle atteigne aujourd'hui** : sur les huit cartes
qu'`exhaust:self` a ouvertes, deux sont des Legends et deux des Gear, et les Gear ne sont pas encore
jouables depuis une main (351.1). Sans ce changement, la tranche n'avait **aucun** parcours possible.

`legend` est donc une carte décrite, comme `champion` l'est depuis la 5.1.4 — et pour une raison
différente, ce qui vaut d'être noté : le champion a été décrit parce qu'on le **joue** (419.1.a),
la Legend l'est parce qu'on l'**active**. `board.js single()` lisait déjà les deux formes sans rien
en déduire, donc **zéro ligne de JS** a bougé pour ça.

L'assertion qui disait le contraire est **gardée, démentie et datée** plutôt que remplacée :
c'est une affirmation de vacuité qui a expiré (`RiftboundSessionProjectionPublicZonesTest`
`#legend-decrite`), le genre que `EventProducer` `#vacuite` demande de re-mesurer.

**⚠️ `gestures` REND `battlefields` DÉPENDANT DU SPECTATEUR**, et c'est une conséquence du ⚖️ n°2
qu'il faut lire. `.agent/routing.md` écrivait que le champ est « servi IDENTIQUE aux deux sièges »
parce qu'il n'y a rien à masquer (107.1.d) — c'est toujours vrai de la **description** (carte,
contrôleur, `contestedBy`, garnison, Might, dégâts, compteurs, attachés) et faux du nouveau champ :
« que peux-**tu** faire de cette carte » n'a pas la même réponse des deux côtés, et c'est la 144 qui
le veut. Les deux tests concernés sont **plus précis** qu'avant plutôt qu'affaiblis — ils comparent
la description et nomment `gestures` comme la seule clef dépendante du spectateur.

**⚠️ ET LA PASSE A FAILLI CASSER `chain.items[].source`.** Une `source` porte un `instanceId`, donc
le champ y serait arrivé — cinq clefs là où une candidate de la 355.8 en a quatre, alors que
`.agent/routing.md` promet « *la forme de la 7a, pas une troisième* » et qu'un test compare les deux
jeux. Il ne l'aurait pas vu : il interroge `RiftboundChainView` **directement**, donc il ne voit pas
ce que la projection ajoute après elle. La raison de l'exclusion est celle qui a déjà retiré l'`id` —
**on ne compose aucun geste depuis une source** — et un test neuf tient la forme *jusque dans la
projection* (`RiftboundChainViewSourceTest` `#pas-de-gestes-sur-une-source`).

**⚠️ LE MENU DÉBORDAIT SOUS LE PLI, et c'est la MAIN qui l'a montré.** Mesuré au premier passage
e2e : une carte de main du siège du bas est à `y ≈ 741` sur une fenêtre de 1080, donc le menu
descendait hors de l'écran et ses entrées basses étaient **inatteignables** — dans la zone où « que
puis-je faire de cette carte ? » se pose le plus. Le repli est celui d'un menu de système
(`context-menu.js` `#au-bord-de-lecran`), calculé après l'insertion et borné par la seule fenêtre :
aucun nombre choisi.

**Un gear ATTACHÉ offre encore son `[Equip]`** — constaté par un test qui comparait les deux sièges,
et laissé tel quel : c'est la réponse du moteur (377, 380) et non une décision d'écran.

### Mesuré

| | avant | après |
|---|---|---|
| `make test` | 1 894 | **1 903** (35 889 assertions) |
| `test-suites-check` | 1 894 | **1 903 = 1113+205+497+88** |
| `js-test` | 205 | **215** |
| `js-e2e` | 51 | **58** (7,9 min) |
| `make db-e2e` | 4 plateaux (117/15/20/111) | **5** — plus `capacite-offerte` (**20 pas**) |
| `effects:coverage` | 18 / 93 / 1 069 | **inchangé au chiffre près** |
| `stan` / `cs` | muets | **muets**, baseline inchangée |

`js-test` : +10 pour le menu et `paidWith`, **−6** pour les six tests d'`Arming`, retirés avec la
mécanique qu'ils éprouvaient (et non avec la couverture — le geste est tenu par
`session-context-menu.test.js` et par le navigateur).

`js-e2e` : +5 (`session-activate.spec.js`) et +1 (`#deux-portes-un-geste`). **Quatre parcours
existants ont dû être réécrits** — ils exerçaient les deux clics droits implicites — et le fait
qu'ils aient rougi est exactement ce qu'on attendait d'eux.

### Écarté nommément

- **le geste sans verdict est ABSENT, jamais grisé sans motif.** Il n'existe de verdicts que pour la
  main et le Chosen Champion ; une rune hors Main Phase, une unité hors de sa fenêtre de Move n'en
  ont aucun, donc leur entrée n'apparaît pas plutôt que d'apparaître sous un motif fabriqué. Ce qui
  le débloquerait est l'`unplayable` des unités du Board, la remontée que `.agent/plateau.md` nomme
  depuis la tranche 6 ;
- **`choice` ne passe pas par `gestures`** — les candidates d'une défausse sont une **main** (108.7),
  donc masquées par siège dans `awaiting.detail`. Le menu lit cette entrée-là où le serveur la sert :
  deux sources parce qu'il y a deux masquages ;
- **`awaiting` n'est pas traversé par la passe** — son `detail` est une projection délibérément
  minimale, verrouillée par un test sous chacun des deux genres ;
- **une ligne de CSS**, et elle est un SYMPTÔME : `.rb-bd-menu` porte `position`, `z-index` et
  `margin`, rien d'autre. Le thème n'a pas de composant « menu ancré à un point » — sa seule liste
  flottante est le `dropdown` de navbar, que Popper ancre sous un bouton. **Remontée au design**,
  avec les trois questions qu'un dropdown de navbar ne pose pas : largeur, ombre, comportement au
  bord de l'écran ;
- **aucun raccourci nouveau** : `Menu`/`Maj+F10` et `Échap` gardent leur sens natif
  (`src/Plugin/Riftbound/.agent/plateau.md#touches`, point 3), donc aucune touche n'entre dans `#help-modal` — ses trois
  lignes sont **réécrites** pour dire ce que le clic droit fait désormais, et le garde
  `test_every_documented_key_is_bound_by_a_board_module()` reste vert.

### À vérifier au merge

- **`make js-e2e-full`** (le parcours `@long`) n'a pas été rejoué. Il déroule une partie CPU contre
  CPU, où aucun menu ne s'ouvre — attendu à l'identique, mais c'est une **prédiction** ;
- **personne n'a joué la partie réelle** de la recette : activer une capacité et équiper une unité à
  la main, dans le navigateur de Raulnet. Les deux moitiés sont éprouvées par des plateaux
  pré-montés, qui **sont** cette partie rejouée.


---

## Tranche 2 — livrée (2026-08-25)

### Livré

**`data-attachments`, posé par PRÉSENCE** — et pas là où le cadrage le disait. Il annonçait
« *`board.js` pose `data-attachments` (par présence, comme `data-buffed`)* » ; il est dans
`cards.js applyState()` `#la-troisieme-marque`, pour une raison de **couverture** : le serveur sert
`attachments` sur les **deux** Locations du Board — la garnison d'un Battlefield *et* la Base — et la
Base passe par `flow()`, qui ne pose aucune des trois marques de `strip()`. Or une unité s'équipe le
plus souvent **chez elle** avant de marcher (`.agent/mesures.md#might-a-la-base`) : le poser côté
garnison seulement aurait laissé le cas le plus fréquent aveugle.

Il porte le **nombre** là où `data-buffed` est une présence nue, et c'est la règle qui décide : la
702.3 borne un compteur à un, la 434.1.b.1 ne borne pas le nombre d'attachés (« *one or more
cards* »). Absent quand il n'y en a aucun, pour la raison qui vaut pour les deux. **Aucun pixel ne
le lit** — c'est le quatrième état de `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`, et le seul dont la marque
soit une ou plusieurs **autres cartes** plutôt qu'un nombre posé sur celle-ci.

**LA PREUVE que le cadrage demandait est écrite, et elle est PHP** : `GameSessionEquipTest`
`#le-menu-loffre-sans-une-ligne-de-js` constate qu'un gear sur le Board porte
`gestures: [{kind: 'activate', rule: '377', unavailable: null, abilityIndex: 0}]`. Le menu n'a donc
**pas une ligne** pour l'équipement — il dessine ce que `gestures` porte, `gestures` est une
projection de l'offre, et l'offre contient cette activation depuis la task-30. C'est
`.agent/mesures.md#equip-zero-ligne` vérifié un cran plus loin : la 818.1.c.2 fait de `[Equip]` un
raccourci d'écriture pour « *[Cost]: Attach this gear to a unit you control* », donc rien ne devait
le nommer nulle part — et rien ne le nomme.

Un second test tient l'autre bout : **l'attaché garde ses gestes** (377, 380 — il est toujours sur le
Board), servis à son contrôleur et à lui seul.

### Trouvé

**⚠️ LE PARCOURS DE LA TRANCHE 2 EST IMPOSSIBLE AUJOURD'HUI, et c'est mesuré plutôt que constaté en
chemin.** Le cadrage demandait un plateau pré-monté `equipement-offert` « *(un Equipment sur le
Board, une unité amie)* » et un parcours qui active, vise, et regarde la Might monter. **Aucun des
deux ne peut exister** : `RiftboundPlayableCards::kindOf()` ne classe que `unit` (351.1) et `spell`
(351.2), donc un **Gear n'est pas jouable depuis une main**, donc aucune suite de gestes réels ne
pose un Equipment sur le Board, donc aucun scénario `app:e2e:stage` — qui monte par
`GameSessionService` et déroule par le vrai moteur — ne peut en porter un.

C'est **le mur exact de la tranche 7b** avant que `Chemtech Enforcer` ne l'ouvre
(`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#7b-sans-carte`), et il se raconte de la même façon : le geste est écrit, éprouvé
au niveau du moteur et sur le chemin HTTP de bout en bout (`GameSessionEquipTest`, sept tests), et
**personne ne l'a vu dans un navigateur**. Ce qui le débloquerait est une **classification**, pas
une ligne de code — un `ChainItemKind` pour les Gear, ce que la task-29 nommait déjà comme « *un
chantier à part* ».

**Ce que ça change au bilan de la task** : la tranche 1 a livré le menu ET l'a montré dans un
navigateur ; la tranche 2 livre la marque et la **preuve par le champ**, sans navigateur. La phrase
« *rien de neuf en JS si la tranche 1 est juste* » est donc vérifiée — mais par un test PHP et non
par un parcours, ce qui est un écart au cadrage et non un demi-succès : le cadrage supposait un
plateau montable, et il ne l'est pas.

**Le Move qui emporte le gear** (719.3.a) n'est pas constaté ici pour la même raison, et il l'est
déjà là où il se produit : `StandardMove::relocate()` et son test, depuis la task-30 tranche 1.

### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| `make test` | 1 903 | **1 905** (35 900 assertions) |
| `test-suites-check` | 1 903 | **1 905 = 1115+205+497+88** |
| `js-test` | 215 | **215** — aucune logique pure ajoutée, la marque est du DOM |
| `js-e2e` | 58 | **58** (7,8 min) — deux assertions de FORME ajoutées à un parcours existant |
| `make db-e2e` | 5 plateaux | **5** (20/117/15/20/111) — aucun sixième n'est montable |
| `effects:coverage` | 18 / 93 / 1 069 | **inchangé au chiffre près** |
| `stan` / `cs` | muets | **muets** |

### Écarté nommément

- **le plateau `equipement-offert` et son parcours** — impossibles, voir « Trouvé ». Nommés plutôt
  que remplacés par un montage à la main, qui aurait éprouvé un plateau que personne ne joue ;
- **`data-attachments` sur les cartes de la CHAIN et de la MAIN** : `applyState()` les traverse, mais
  le serveur n'y sert pas `attachments` — une carte qui n'est pas sur le Board n'a rien d'attaché
  (719.3), donc l'attribut n'y apparaît jamais, sans qu'une garde soit à écrire ;
- **le rendu des quatre états** (blessée, renforcée, buffée, équipée) reste une remontée au design,
  inchangée : la donnée est servie et l'attribut est posé, aucun pixel ne les dessine.

### À vérifier au merge

- **`make js-e2e-full`** n'a pas été rejoué (voir tranche 1) ;
- **la recette de fond n'est tenue qu'à MOITIÉ** : Raulnet peut activer une capacité dans une partie
  réelle (le Champion Legend de tout deck qui en porte une), il **ne peut pas équiper** — aucun Gear
  n'atteint son Board. La seconde moitié attend la classification des Gear.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La surimpression de la Chain, et ce qu'elle taisait — déménagé de `.agent/moteur.md`

que la 328 pose le carton face visible.

**Et depuis la task-12 (tranche 2), un joueur la VOIT** : `public/js/session-chain.js` rend la
surimpression de §12.13 à partir de ce champ **et de rien d'autre**. *(Ce module a été
supprimé le 2026-08-16 avec tout le JS du plateau ; la sous-tranche 5.3 de la task-19 a rendu
la seule carte **Pending** dans le même hôte et depuis le même champ, puis la **tranche 8**
(2026-08-24) a livré la surimpression complète — `public/js/session/chain.js`
`#la-surimpression-entiere` : la tête, « résout du haut », la pile ENTIÈRE affichée à
l'envers, les capacités, le voile, et l'état suspendu de la 7b.)*

**Le champ a gagné une clef avec elle** : `items[].suspended` — `null`, ou `{remaining}` pour
l'item dont la résolution s'est arrêtée pour demander (419.3, ⚖️ n°2 de la tranche 8). Ce
**n'est pas** un troisième `ChainItemStatus` : la 329 n'en connaît que deux, et l'item reste
Finalized. C'est un fait de la **vue**, dérivé de `Boardgame::suspendedResolution()`, servi
aux deux sièges — « il doit défausser » est public (328), *ce qu'il tient* ne l'est pas.

au-dessus d'une carte n'apparaissait pas. Le plateau pré-monté `cible-attendue` en porte
exactement une, et l'écran affichait un item pour deux — invisible parce que rien ne
l'affichait. Deux conséquences que la
forme garantit plutôt que la parole. Le statut Pending/Finalized est **servi**, jamais déduit —
UX §38 l'exige et le module n'a aucune autre source. Et un `[Add]` ne peut pas ouvrir la
surimpression (429.2) : il ne pose aucun item, donc le champ reste vide — c'est structurel, et
c'est pourquoi la garde est un **test côté serveur** et pas un `if` dans le navigateur, qui
aurait fait croire que le front sait ce qu'est un `[Add]`.

L'ordre est lu et jamais recalculé : `items` va du plus ancien au plus récent, la 340.1 résout
du plus récent, donc la pile s'affiche à l'envers et `.rb-chain__head` écrit « résout du
haut » — §12.13 refuse la flèche seule, qui se lit aussi bien « A puis B » que « B nourrit A ».

### Le premier menu du plateau, `F9`, et la surimpression qui nomme une capacité — déménagé de `.agent/plateau.md`

**Hors tranche, le 2026-08-25 (demande de Raulnet) : `F9` range les deux mains ET le panneau de
tour.** Un appui range, un autre rend — un seul geste pour les trois overlays, parce que la question
du joueur est « montre-moi le plateau » et jamais « montre-moi le plateau sauf ce coin ».
`public/js/session/hands-toggle.js`, **zéro ligne de logique de jeu** : il bascule une classe, ne lit
aucun état, n'envoie rien.

Deux choses valent d'être retenues :

- **le CSS avait SURVÉCU neuf jours sans producteur.** `.rb-bd-hand.is-hidden` et
  `.rb-bd-turn.is-hidden` sont dans le dépôt depuis la suppression du 2026-08-16 — le geste vivait
  dans `session-play.js` sur la **barre d'espace** et est parti avec lui. Rien n'a été redessiné
  ici : le module rend un producteur à des règles qui attendaient, exactement comme la tranche 6 l'a
  fait pour `.fx-source` et `.fx-drop` ;
- **`Espace` est devenue `F9`, et c'est mieux.** `Espace` est une touche d'**activation**
  (`ACTIVATION_KEYS` de `keys.js`) : elle tape une rune, confirme un armement de Move, désigne une
  cible. Lui laisser en plus un rôle global la ferait faire deux choses selon ce qui a le focus. La
  convention qui suit est née de là.

**Hors tranche également, le 2026-08-25 : la surimpression NOMME une capacité.** C'était la
quatrième remontée de la tranche 8, et elle n'en était pas une — le composant existait
(`.rb-chain__name`, §12.13), c'est la **donnée** qui manquait, donc l'écran y écrivait la sorte
(« Capacité »). `projection.chain.items[].source` sert désormais la carte qui **porte** la capacité,
décrite par le serveur dans la forme de la 7a (`{instanceId, cardId, name, location}`) ;
`chain.js nameOf()` est la seule ligne qui la lit, à côté de celle de `card`. La **sorte** reste dite
sur la sous-ligne `.rb-chain__by`, où elle a toujours été : c'est le nom qui manquait, pas la sorte
qui était de trop.

Deux choses valent d'être retenues :

- **c'est la troisième fois que la même discipline paie** — l'écran n'affiche et ne compare que ce
  que le serveur **nomme**. Décrire une capacité demande de retrouver sa source dans une zone et de
  lire le corpus, exactement ce que `.agent/moteur.md` interdit au navigateur depuis la Base et la
  main ;
- **zéro ligne de CSS, et aucun geste** : le champ n'a ni attente, ni identifiant à composer, ni
  `POST` à vérifier. C'est le seul travail `src/` de ce dossier qui n'ouvre **rien** — il rend
  lisible ce qui était déjà rendu.
**La task-32 (2026-08-25) donne au plateau son PREMIER menu — le clic droit (⚖️ n°1, option C).**
« Que puis-je faire de cette carte ? » est enfin une question qu'on peut poser à l'écran, sur toute
carte portant une instance : la main, la Base, une garnison, le Chosen Champion, le Champion Legend,
la carte Pending de la Chain, une rune. `public/js/session/context-menu.js`, une seule ligne de CSS,
et **aucune touche nouvelle** — `Menu`/`Maj+F10` gardent leur sens natif.

Cinq choses valent d'être retenues :

- **il n'énumère rien lui-même.** Les entrées viennent de `gestures`, servi par carte décrite, qui
  est une projection de l'offre que `POST /action` vérifie (`.agent/routing.md`). C'est le seul
  champ que la reprise du plateau ait fait revenir depuis le retrait de `legalActions`, et il ne le
  contredit pas : le front **compose** toujours l'identifiant, et ne reçoit jamais d'`id` tout fait ;
- **une SECONDE porte, jamais un remplacement** (précision de Raulnet). Le glissé de la 5.2, celui
  de la tranche 6 et celui de la 7b sont intacts, et un parcours vérifie que les deux chemins
  écrivent **la même ligne de journal** (`session-discard.spec.js` `#deux-portes-un-geste`) ;
- **les deux clics droits IMPLICITES sont devenus des entrées** : recycler une rune (164.2.b) et
  reprendre une carte Pending (444.2.a) se lisent désormais avant de se faire. `Arming` — « armer
  puis confirmer » — disparaît avec ce qu'il protégeait : ouvrir un menu deux fois n'envoie rien,
  donc la garde est devenue structurelle au lieu d'être une machine d'état ;
- **un refus est GRISÉ avec son motif**, et c'est la première réponse à `#pourquoi-pas-jouable` qui
  se voie : la donnée était servie depuis le 2026-08-16 et son seul lecteur était un `console.info`.
  Le motif reste l'identifiant fermé du moteur, imprimé et jamais traduit ;
- **le menu se replie au bord de l'écran**, et c'est la MAIN qui l'a imposé : mesuré au premier
  passage e2e, une carte de main du siège du bas ouvre un menu qui descendait sous le pli, avec ses
  entrées basses inatteignables — dans la zone même où la question se pose le plus (UX §15).

### `chain.items[].source`, `gestures` et la Legend décrite — déménagé de `.agent/routing.md`

**ET UNE TROISIÈME CLEF DEPUIS LE 2026-08-25 — `chain.items[].source`** (décision Raulnet), servie
elle aussi pour un lecteur qui existait déjà et qui n'avait rien à lire. La surimpression de §12.13
donne un `.rb-chain__name` à chaque item ; un item de sorte `ability` porte `card: null` — aucune
carte ne quitte sa zone pour lui (400) — donc l'écran y écrivait la **sorte**, « Capacité », là où le
design écrit un nom. C'était la quatrième remontée de la tranche 8, et il lui manquait un champ.

`source` est ce champ : **`null` quand l'item EST une carte**, et `{instanceId, cardId, name,
location}` pour une capacité — la carte qui la porte, décrite par le serveur. Cinq choses, et un
test tient chacune :

- **c'est la forme de la 7a, pas une troisième.** Les quatre clefs sont exactement celles de
  `awaiting.detail.candidates` sous `kind: target` (`RiftboundTargetActions::candidatesOf()`), et un
  test compare les deux jeux de clefs plutôt que de le promettre en prose. **Aucun `id`**, pour la
  raison qui l'a fait tomber là-bas : le navigateur ne compose aucun geste depuis une source — il
  n'y a rien à envoyer ;
- **`location` dit où elle est**, ce que `card` n'a pas besoin de dire : un item-carte est sur la
  Chain par définition (354), une source est *quelque part*. La grammaire est `{zone}:{index}` avec
  le vocabulaire fermé de `ZoneId` — `base:0`, `legend_zone:1`, `trash:0`, `battlefield:1` (une unité
  **à** un lieu, 141.1.a.1), `battlefield_zone:1` (le carton du lieu lui-même, 107.2), et `chain`
  **sans index** puisque la 330.1 n'en fait exister qu'une ;
- **la clef est TOUJOURS présente**, `null` compris — comme `suspended`, et pour la même raison :
  ici « il n'a pas de source » et « la question ne se pose pas » sont la même chose. Deux champs
  décrivant la même carte seraient deux vérités à tenir d'accord, d'où le `null` sur un item-carte
  que `card` décrit déjà ;
- **rien ne fuit, et sans garde à écrire** : la recherche ne visite que des zones dont
  `ZoneId::isPubliclyVisible()` répond `true` — la main (108.7), les deux decks et une Facedown Zone
  sont hors d'atteinte par **construction**. Le Trash en fait partie (108.2.d) et il le fallait : un
  Deathknell part d'une carte déjà morte (808.1.d.3), donc s'arrêter au Board rendrait `null` sur le
  seul du corpus ;
- **une source introuvable est un AVEU** — `{instanceId, cardId: null, name: null, location: null}` —
  et jamais une clef manquante : trois `null` disent « je ne sais pas où elle est » là où une absence
  se lirait « pas ta question ». Il est servi aux **deux** sièges, comme `suspended`.

**ET UNE CLEF SUR CHAQUE CARTE DÉCRITE DEPUIS LE 2026-08-25 — `gestures`** (task-32, ⚖️ n°2 tranché
par Raulnet, option A). C'est **ce que le siège qui regarde peut faire de CETTE carte** : une liste
d'entrées portant `kind`, `rule`, de quoi composer l'identifiant (`destination`, `abilityIndex`,
`stepIndex`) et un verdict `unavailable: null | {layer, reason, rule, detail}`.

Elle existe parce qu'un **menu** doit énumérer là où un glissé n'a rien à énumérer : lister
« Activer », « Jouer à la Base », « Déplacer vers Battlefield 2 » sans savoir lesquels le serveur
offre ferait lire un `422` à chaque entrée qu'on n'a pas su griser. Sept choses, et un test tient
chacune :

- **c'est une PROJECTION de la même offre**, celle que `POST /action` vérifie et que le journal
  consigne en `alternatives` — calculée une fois par requête, jamais une seconde énumération. Le
  test la compare à l'émetteur réel plutôt que de le promettre en prose ;
- **aucune entrée ne porte d'`id`.** Le navigateur compose `activate:{instance}:{index}` comme il
  compose déjà `play:`, `move:` et `add:` — c'est le précédent de la 7a mot pour mot, et servir
  l'identifiant tout fait ramènerait `legalActions` sous un autre nom ;
- **`unavailable` est la forme exacte d'`unplayable`**, parce que c'est le **même producteur** :
  deux vocabulaires pour un même verdict seraient deux choses à tenir d'accord, et le client
  *imprime* l'identifiant sans le traduire ;
- **un geste sans verdict est ABSENT, jamais grisé sans motif.** Il n'existe de verdicts que pour la
  main, le Chosen Champion (quatre couches) et — **depuis le 2026-08-27** — une **activation** dont
  la condition d'usage n'est pas satisfaite (377.2.b, task-41 tranche 2) ; une rune hors Main Phase
  n'en a aucun, donc son entrée n'apparaît pas plutôt que d'apparaître sous une raison fabriquée ;

  **Le verdict d'activation est le PREMIER qui ne parle pas d'une carte de main**, et il obéit à une
  borne que les autres n'avaient pas à porter : il n'est servi **que si la restriction est le SEUL
  obstacle**. Une capacité **impayable et** restreinte n'a aucune entrée du tout — la griser sous
  « déjà Empowered » nommerait le second obstacle en taisant le premier, ce qui est exactement le
  motif fabriqué que cette puce interdit. `RiftboundActivations::restrictedOn()` `#restriction`
  garantit l'invariant, et une entrée rapportée sans restriction **lève** plutôt que d'inventer.

  **Il gagne une SIXIÈME couche et un motif** : `layer: restricted` (377.2.b) et
  `reason: already_empowered` (827.1.c.1). La couche n'est **pas** `not_now`, et c'est la
  distinction qui compte pour un joueur : `not_now` promet une réponse qui change **au pas suivant**,
  or un `[Empower]` refusé parce que sa source l'est déjà ne s'ouvrira ni au pas ni au tour suivant —
  la 442 (Disempower) existe au règlement et n'a aucun handler. Les confondre enverrait attendre un
  tour qui ne changera rien, ce que `cost_not_representable` évite déjà côté coût. Le motif nomme
  l'**état** et non la règle, la stance de `card_already_exhausted` : `use_restricted` aurait été
  exact et muet ;
- **la clef est TOUJOURS présente, `[]` compris**, et c'est ce qui la distingue d'`unplayable` :
  ce dernier est un verdict que le moteur ne calcule que pour le spectateur, donc son absence dit
  « pas ta question » ; `gestures` est un **fait sur le spectateur**, et la réponse pour la carte
  d'en face est « rien », qui est un `[]` et non un silence ;
- **⚠️ elle rend `battlefields` DÉPENDANT DU SPECTATEUR**, ce que la puce « servi IDENTIQUE aux deux
  sièges » ci-dessus disait de tout le champ. La **description** reste identique — il n'y a
  toujours rien à masquer (107.1.d) — et seule cette clef diffère, parce que « que peux-**tu** faire
  de cette carte » n'a pas la même réponse des deux côtés : la 144 ne laisse bouger que ses propres
  unités. Les deux tests concernés comparent désormais la description et **nomment** `gestures`
  comme la seule clef dépendante du siège, ce qui les rend plus précis qu'avant ;
- **ET UNE CARTE PEUT DONNER DEUX ENTRÉES DEPUIS LE 2026-08-27 — `accelerate`** (task-42,
  tranche 1, ⚖️ n°1 option A). Une unité à `[Accelerate]` (805) offre la forme **nue** et la forme
  **déclarée** du même `play:`, et la seconde porte `accelerate: true` à côté de `destination` —
  servie par **présence**, jamais à `false`, la stance d'`abilityIndex` et de `stepIndex`.

  C'est la seule paire d'entrées de ce champ que `kind` et `destination` ne suffisent pas à
  distinguer : même carte, même Location, deux prix. Sans cette clef, le menu afficherait deux
  lignes identiques dont l'une coûte 1 Energy et 1 Power de plus. Elle est servie **parce que le
  navigateur compose** — `play:{instance}:{location}:accelerate`, troisième segment — et pas pour
  être affichée telle quelle.

  **La clef est celle du COÛT et non un littéral** : la lecture boucle sur le vocabulaire fermé
  (`AdditionalCost`), donc un second optionnel servira **sa** clef plutôt que de se faire passer
  pour celui-là. Et la seconde entrée n'existe **que si le pool peut payer le total** (805.1.a.1) —
  une offre doit être vraie (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`), donc une forme
  impayable n'est pas grisée, elle est **absente** : ce n'est pas un verdict, c'est un coup qui
  n'existe pas ;
- **`chain.items[].source` ne la porte PAS**, et c'est la raison qui lui a déjà retiré l'`id` : on ne
  compose aucun geste depuis une source, il n'y a rien à envoyer. Sa forme reste à **quatre** clefs,
  celles de la 7a, et un test la tient désormais *jusque dans la projection* — les deux tests
  précédents interrogeaient `RiftboundChainView` directement et n'auraient pas vu la différence.

**`awaiting.detail` ne la porte pas non plus** : c'est une projection délibérément minimale de
l'offre pour UNE question, verrouillée clef par clef. Une candidate y désigne un objet que
`battlefields` décrit déjà, avec ses gestes — l'y poser en ferait une seconde copie.

**Et `choice` (422.1.a) n'y figure jamais**, ce qui n'est pas un oubli : les candidates d'une
défausse sont la **main** du choisissant (108.7), donc elles voyagent par `awaiting.detail`, masquées
par siège. Le navigateur lit cette entrée-là où le serveur la sert réellement — deux sources parce
qu'il y a deux masquages.

**ET `seats[i].legend` EST UNE CARTE DÉCRITE DEPUIS LE 2026-08-25** (task-32), là où cette section
écrivait « *`legend`, lui, reste un identifiant de corpus : une Legend ne se joue pas, et l'asymétrie
est celle de la règle* ». **La règle citée n'a pas bougé et reste vraie de *jouer*** ; ce qui a
changé est que *jouer* a cessé d'être la seule chose qu'on fasse d'une carte — la 107.4 met la Legend
Zone sur le **Board**, la 107.4.c en fait un Game Object, et la 380 y vise ses capacités activées
depuis la task-29.

**Ce que l'ancienne forme coûtait est plus grave qu'un retard** : un identifiant de corpus n'a pas
d'`instanceId`, donc aucun `data-instance-id` n'atterrissait sur ce nœud et **aucun geste ne pouvait
s'y accrocher**. Un Legend n'arrivant jamais par une main (107.4.d), ses capacités seraient restées
inatteignables **pour toujours** — le défaut exact que la task-29 avait trouvé côté offre, à l'autre
bout de la même chaîne. C'est aussi, mesuré, la seule activation qu'une partie réelle atteigne
aujourd'hui. La clef `unplayable`, elle, n'y est **pas** posée : une Legend ne se joue toujours pas.

**Ce que le champ ne fait PAS dessiner** : aucun marqueur de blessure, de Might modifiée, de
compteur de Buff ni de gear attaché. Le thème n'a pas de composant pour ça, et l'inventer dans `app.css` est ce que
`.agent/frontend.md` interdit — la donnée est servie, le rendu est une remontée au design
(`.agent/plateau.md`).
