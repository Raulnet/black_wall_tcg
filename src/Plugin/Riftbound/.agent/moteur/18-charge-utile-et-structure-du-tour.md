# Moteur Riftbound — La charge utile d'un fait, et la structure du tour

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 2505 à 2698 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="la-charge-utile-dun-fait"></a>
### Un fait porte une CHARGE UTILE (`EmittedEvent.facts`, schéma 1.42)

**Six clefs, un vocabulaire FERMÉ, et une clef ABSENTE dit « non mesuré »** (task-98,
[ADR 0059](../../../../../docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md)) — jamais `0` ni `false`, la
stance du `paidWith` de la 357.2. La différence est observable : un Conquer **sans Combat** (471.1)
n'assigne aucun dégât, donc « *if you assigned 3 or more* » ne part pas ; un Combat dont
l'assignation a été exacte porte `excess_damage: 0`, un fait mesuré.

| Clef | Règle | Qui la pose |
|---|---|---|
| `cause_kind` | 355.9.a.2 | l'item qui RÉSOUT (340.1), lu par `Kill::byInstruction` et par la finalisation (355.8) |
| `energy_spent` | 356.7 / 445.1 | l'étape 4, notée sur l'item et relue au cri d'un **sort** |
| `excess_damage` | 467.2.c.4 | le Damage Step, noté sur le Showdown |
| `after_attack`, `open_battlefield`, `mighty_participants` | 466.2.c, 170.11.c, 708 | le site du `conquered`, dernier instant où les trois sont vraies |
| `might`, `alone` | 710, 740.2.a | `DepartureNote`, au Kill, avant le déplacement (808.1.d.3, schéma 1.69 — `11-conditions-de-plateau.md#la-note-de-depart`) |

**L'IDENTITÉ du fait voyage À CÔTÉ de ses NOMBRES, et dans un autre champ** (schéma 1.52,
`#un-fait-de-nimporte-quel-siege`) : ce vocabulaire-ci est **fermé** et sa relecture LÈVE sur une
clef inconnue, ce qui est juste pour des mesures et faux pour un siège ou un identifiant d'instance.
« Qui » et « quoi » ne sont pas des faits mesurés du même genre que les six ci-dessus — ce sont les
deux coordonnées du fait lui-même.

**Elle VOYAGE, et c'est ce que le cadrage demandait de mesurer d'abord** : `PendingTrigger` ne
portait que l'identifiant du fait, `ChainItem` n'en portait rien, et le `event_param` de la task-80
se lit chez le détecteur sans quitter l'instant de la détection. Une condition d'EFFET se lisant à
la **RÉSOLUTION** (359.3.e), les `facts` descendent jusqu'à elle par l'item.

**Une mort par dégâts LÉTAUX n'a PAS de cause** (323.4) : le sort a infligé des dégâts, il n'a pas
tué — donc « *when you kill a unit with a spell* » ne part pas, et c'est la lettre.

**LA SOURCE D'UN DÉGÂT NE DÉPLACE PAS CETTE CLEF** (418, ⚖️ n°2 de la task-121) : depuis que le
moteur sait qu'une UNITÉ frappe à la place de la carte (`#la-might-de-celui-qui-frappe`), il faut
lire les deux ensemble — ce que le frappeur décide est le **montant**, jamais la cause de la mort
qui en découle. Les 34 unités qu'un duel a tuées sur 30 parties mesurées portent donc une
`cause_kind` **ABSENTE**, et un test le tient. **`EmittedEvent::$source` porterait cette unité le
jour où un dégât se crierait** — aucun émetteur n'est écrit, et c'est une MESURE plutôt qu'un
oubli : **aucune des 1 180 cartes n'écoute un événement de dégâts**, donc un `GameEvent` posé ici
n'aurait aucun écouteur et `UnemittedEventTest` tient sa table fermée **sur les artefacts**.

**Le cri d'un PERMANENT ne porte aucune Energy** : la 420.4.a le fait partir à la **pose**, avant
que l'étape 4 n'ait payé. Aucune carte ne la demande — les dix nœuds `resource_spent` écrivent tous
« *when you play a **spell*** ».

<a id="une-branche-ne-suspend-pas"></a>
**UN PAS DE BRANCHE QUI CHOISIRAIT UNE CASE EST REFUSÉ** (440.2.b.1 / 451.1), et le trou a été
trouvé par une **mesure** : `execute()` s'arrête devant un pas qui suspend, `branch()` ne s'arrête
devant rien, et l'exécuteur LÈVE. `Trapping Grounds` est devenue exécutable avec la charge utile et
a fait planter trente parties `Vi / Fiora` au premier Conquer. Le refus rejoint les deux que
`branchSteps()` posait déjà pour la même raison de structure — une suspension porte **UN rang**
(schéma 1.15), pas un chemin. Somme close des 18 cartes, écarts au cadrage et remesures CPU :
[task-98](../../../../../docs/tasks/task-98-la-charge-utile-dun-fait.md#mesures).

<a id="direction-from"></a>
**`direction: from` SE LIT SUR LA LOCATION QUITTÉE** (421.1, schéma 1.63) : `StandardMove::complete()`
pose `facts.moved_from` (`base:{siège}` / `battlefield:{rang}`) AVANT le déplacement, et le détecteur
compare cette Location à celle de la source — un Battlefield par son rang, une unité par
`locationOf()` (`RiftboundTriggerDetector` `#parti-dici`, `TriggerListener` `#depuis-ici`). Deux bornes
gardent leur refus nommé : un lieu autre que « *here* » (`direction:from:location:*`, `Harpoon
Squad`) et un autre fait qu'un Move (`direction:from:event`). Occupants et mesure :
[task-154](../../../../docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md#mesures).

**Une grammaire qui dit PLUS ne fait pas jouer le moteur davantage**, et c'est l'invariant que la
task-71 a payé : une restriction lue rend le sujet **lisible**, donc sans refus le compilateur
aurait accepté « *when you play your SECOND card in a turn* » et l'aurait fait partir à chaque
carte jouée. Le refus naît avec le champ. Récit, sept familles et somme close :
[task-71](../../../../../docs/tasks/task-71-le-sujet-des-declenchements.md#mesures).

<a id="419-4-a"></a>
**UN SORT CRIE `card_played` À SA RÉSOLUTION, ET UN PERMANENT À SA POSE** (420.4.a) — et les deux
sont le **même** moment lu deux fois : « *the act of playing the card has been completed by the
resolution of the card* », or la 337.2 fait résoudre un Unit ou un Gear dès sa finalisation. Le cri
est donc conditionné à `ChainItemKind::resolvesOnFinalize()` et jamais à un second champ.

**Ce que ça rend vrai sans une ligne** : la 420.4.a.1 (« *If a game effect prevents the resolution
of the card—for example, because the card was countered—abilities that trigger on playing cards
will not trigger* ») et la 426.1.b. L'alternative — garder le cri à la pose et **marquer** l'item
contré — aurait posé une seconde vérité sur « joué », et la 420.4.b décrit précisément l'autre
lecture, celle des non-déclenchées, par **Finalized** et non par le cri.

**Le déplacement a été mesuré SEUL** : `Lux Proving Grounds / Garen Proving Grounds`, 30 parties,
graines 1..30 — 24-6 et 12 645 pas, **identiques graine par graine**
([task-72](../../../../../docs/tasks/task-72-counter-reveal-gain-point.md#cpu-72)).

**`reference.role: self` n'est accepté qu'accolé à `subject.object: self`** — la seule combinaison
où « c'est arrivé à moi » et « c'est arrivé à mon contrôleur » disent la même chose, donc la seule
que le détecteur puisse comparer sans une seconde façon de comparer.

**L'ORDRE à l'intérieur d'un même siège est OFFERT et non imposé** (383.3.d) : `collect()` rend ce
qui est parti dans l'ordre de la 383.3.d.1, `place()` pose ce qui n'a rien à choisir et **s'arrête**
devant un lot de plusieurs, `resume()` réordonne et place en entier. Ce qu'il a fallu n'était pas un
**tri** mais un **instant** — un moment où une capacité est **partie** sans être **sur la Chain** —,
et `Boardgame::$pendingTriggers` (schéma 1.24) le porte parce que rien ne le redérive.

- [ ] **Les zones qui écoutent** : la Base, la Legend Zone et les battlefields. La Champion Zone et
      le Trash restent dehors, et **la moitié du motif est tombée** : la zone d'origine existe
      (`#la-troisieme-origine`), donc ce qui reste est le SUJET du déclenchement. `Immortal Phoenix`
      (ogn-037-298), l'exemple que la 383.2.c.1 cite elle-même, est refusée sous
      `trigger_subject_unknown: unrecorded/any` — un trou de grammaire, pas un trou de zone. **Ouvrir
      le Trash aux écoutes aujourd'hui ne ferait écouter personne**, et c'est mesuré : elle est
      l'unique candidate du corpus ([task-65](../../../../../docs/tasks/task-65-flow-et-le-trash-comme-origine.md)
      `#zero-occupant`).

      **Le *look-back* de la task-05 n'est PAS une entorse à ça**, et la confusion serait facile à
      faire : `GameEvent::looksBack()` rattrape l'objet qu'un événement **nomme** quand il vient de
      quitter sa zone d'écoute (808.1.d.3, une carte morte déjà au Trash) — il ne fait pas du Trash
      une zone qui écoute. La différence est celle entre « sa capacité était active sur le Board à
      l'instant du fait » et « sa capacité est active depuis le Trash », qui est l'autre chantier.
      La porte est étroite exprès : l'ouvrir à tous les événements ferait écouter un **sort** à son
      propre `card_played` depuis la Chain, où la 383.4.a ne le met pas.

### Structure du tour

Le moteur existe (`Game/Turn/`), et c'est bien une **fonction pure** d'un `Boardgame` — pas un
workflow, §12.12 dit pourquoi. Huit positions par tour, dérivées de `Phase::cases()` et
`Phase::steps()` plutôt que recopiées, dont sept portent une tâche imposée et une (la Main Phase)
attend un joueur.

**AUCUNE tâche du tour n'est vide** : `TurnTaskId::hasProducer()` répond `true` partout, la
315.2.a.1 criant l'ouverture de la Beginning Phase et la 317.1.a celle de l'Ending Step. Le `match`
reste écrit quand même — une tâche ajoutée demain sans producteur doit pouvoir le **dire**.

**La 316.4 est criée DANS la tâche `MainRunePool` et n'a pas de tâche à elle** : la 316.2 rend les
deux Tasks Outstanding dans l'ordre, mais aucune fenêtre ne s'ouvre entre « le pool se vide » et
« les effets ont lieu », donc c'est UN pas — le critère de l'[ADR 0008](../../../../../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md),
celui qui fait des deux runes de `ChannelRunes` un pas unique. Le compte de snapshots par partie ne
bouge donc pas d'un cran, ce qu'une remesure CPU vs CPU vérifie plutôt que de le promettre
([task-60](../../../../../docs/tasks/task-60-emetteurs-de-phase.md#mesures)).

**« *Aucune capacité du corpus n'écoute la fin d'un tour* » était FAUX** : dix cartes disent « *at
the end of your turn* », et la grammaire les rangeait sous le Cleanup de la 318 — que la 319 rend
Outstanding après chaque Move, résolution et transition. Elles nomment l'Ending Step (317.1.a), et
c'est `ending_step_started` qu'elles écoutent.

- [ ] **317.2.f** — reboucler sur FEPR, le quart restant de l'Expiration Step. Elle suppose qu'un
      Chain Item puisse être posé **pendant** cette étape, ce qu'aucune carte exécutable ne fait :
      les écoutantes du corpus écoutent `card_played`, `held` et `permanent_killed`. Ce qui la
      débloque est le premier déclenchement réellement posé là. **Ce n'est PAS le point fixe de la
      322**, qui répète le **Cleanup** et qui est écrit.

**Ce que le résolveur de couches ne fait PAS** est nommé où le code est : la dépendance (480-481)
n'a **aucun producteur** et aucune branche (`LayersResolver` `#snapshotting`). La couche Trait
(479.2) est écrite depuis la task-149 (`#la-couche-trait`). Ses **sept** sources continues, et ce
que chacune a coûté, sont dans les dossiers des tasks 23, 28, 30, 41, 43 et 64.

<a id="backline"></a>
**`[Backline]` (826) EST LE JUMEAU INVERSÉ DE `[Tank]`** (467.2.c.6, task-148, ⚖️ n°1 option A) :
`AssignmentKeyword::Backline`, lu par `LayersResolver::hasBackline()` sur les mêmes trois sources
que `hasTank()`, et appliqué au site unique de l'assignation (`CombatProcess` `#lordre-dassignation`)
— Tank d'abord, les unités sans contrainte, Backline en dernier. Une unité qui porte les DEUX
(467.2.c.8) se range sous Tank, une CONVENTION nommée : l'assignation est un pas du moteur et jamais
un geste, donc aucun `RefusalCode` ne refuse une assignation qui sauterait un rang, faute de
quiconque pour l'envoyer. **Aucun schéma** : zéro carte du corpus n'accorde `[Backline]`, donc
aucun producteur n'écrit la valeur dans un `activeEffects[]`.

<a id="un-camp-ennemi-et-un-plancher"></a>
**UNE PASSIVE PEUT DESCENDRE DANS LE CAMP D'EN FACE, ET BORNER SA BAISSE** (740.1.a, 479.4.b lue à
l'envers, task-148, ⚖️ n°6 option A) — `Leona, Zealot` : « *Stunned enemy units here have -8 [M], to
a minimum of 1 [M]* ». `FriendlyGrant::$enemyOnly` fait visiter à `LayersResolver`, pour l'objet
calculé, les passives des objets de l'AUTRE siège (`#les-deux-boards-dun-accord`), et
`FriendlyGrant::$minimum` borne la baisse, appliquée en DERNIER et relue à chaque passe du point fixe
(`#le-plancher-dune-passive`) : la 479.4.b ne snapshotte que ce qui n'est pas une passive. Ni le camp
ni le plancher ne lisent une Might d'un autre objet, donc la 478 tient. « Les deux camps »
(`controller: null`) est `#les-deux-camps`, ci-dessous. La première clause de Leona (« *If an
opponent's score is within 3 points …, I enter ready* ») est le troisième appelant de
`NearVictoryShape` (`#letat-dentree`). Somme close : [task-148](../../../../../docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md#mesures).

<a id="la-couche-trait"></a>
**LA COUCHE TRAIT (479.2) POSE UNE MIGHT** (task-149, schéma 1.59,
[ADR 0082](../../../../../docs/adr/0082-schema-1-59-la-couche-trait.md)) : « *Its Might becomes 5
this turn* » (`Dragon Form`), « *increase its Might to the Might of another friendly unit* »
(`Convergent Mutation`), « *set my Might to the Might of a unit at my battlefield* » (`Dame the
Despoiler`). `ActiveEffect` porte une QUATRIÈME sorte — `layer: trait`, `operation: set_trait` —, et
`LayersResolver` l'applique **avant** les couches 2 et 3 : la Might posée remplace l'imprimée, puis
les mots-clefs et l'arithmétique la modifient. **Deux poses : la DERNIÈRE gagne** (482), l'ordre de
la liste étant l'ordre de pose. Le nombre est ARRÊTÉ à l'application — une constante, ou la Might
COURANTE d'un référent désigné lue comme un snapshot (`#le-snapshotting`) —, donc la 478 n'est pas
relancée. Il expire à la 317.2.c comme tout « *this turn* ».

**« *the Might of ANOTHER friendly unit* » est une SECONDE désignation** : la grammaire l'écrit comme un
sélecteur nu sous le montant, le compilateur en fait un pas de désignation posé AVANT la pose, et
« *another* » exclut l'objet MODIFIÉ et non la source (`RiftboundEffectCompiler`
`#le-referent-est-une-designation`). **« *increase … TO* » est lu comme une pose** : un référent plus
faible fait BAISSER la Might — écart nommé (`#increase-to`). Une passive qui poserait une Might et
`become_copy_of` (479.1) gardent leur refus par leur nom. Remesures :
[task-149](../../../../../docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md#mesures).

<a id="un-type-pose"></a>
**« *IT BECOMES A UNIT GEAR WITH MIGHT EQUAL TO ITS ENERGY COST* » POSE DEUX TRAITS SUR L'OBJET** (479.2.a, 479.2.b, 148,
206, 149.3, 152.2, task-220, schéma 1.99, [ADR 0144](../../../../../docs/adr/0144-schema-1-99-et-cardast-2-186-un-type-pose-par-un-effet.md)
— `Lady of Clockwork`) : les types et la Base Might posés vivent sur l'objet (`BecameType` `#sur-lobjet`,
`CardInstance` `#le-type-pose`), là où vivent les tags gagnés, parce que le seul lecteur du type —
`PrintedCharacteristics::cardTypesOf()` — ne reçoit que l'instance ; `mightOf()` rend la Base Might posée, sur laquelle
les couches suivantes s'appliquent. L'offre du Move (144) et la désignation (355.9) le lisent par la vue de la main.
« *until you choose another gear with me* » est un invariant par source : la pose suivante de la même source retire la
précédente (`#la-pose-suivante`), et un gear redevenu non-unité à un Battlefield est rappelé par la 149.3
(`Cleanup` `#le-gear-qui-cesse-detre-une-unite`). Mesure : [task-220](../../../../../docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md#mesures).

<a id="la-file-des-tours"></a>
**« *TAKE A TURN AFTER THIS ONE* » DÉFORME UNE FILE QUE LE PLATEAU PORTE** (735-738, task-150, ⚖️ n°4
option A, schéma **1.61**, [ADR 0084](../../../../../docs/adr/0084-schema-1-61-la-file-des-tours.md) — `Time
Warp`). `Boardgame::$turnQueue` est VIDE la quasi-totalité du temps, et vide veut dire « la boucle de
la 736 » : `advanceToNextTurn()` alterne. Un tour inséré (`ExecutableEffect::TakeAdditionalTurn`)
passe EN TÊTE — la 738 le montre sur son second exemple — et une file vide reçoit aussi le tour
RÉGULIER qu'il repousse (737), sans quoi un tour inséré pour l'AUTRE siège ferait repartir
l'alternance de travers. **La 487.7 ne se rejoue pas** : la rune du second joueur se lit sur
`hasChannelled()`, jamais sur le numéro du tour. Remesure : [task-150](../../../../../docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md#cpu-150).

<a id="le-snapshotting"></a>
**LE *SNAPSHOTTING* (479.4.b) EST ÉCRIT DEPUIS LA TASK-92, et il ne monte AUCUN schéma** : ce que la
règle demande de « *remember* » est un **montant**, et `ActiveEffect::$amount` le porte déjà. Un
« *-4 [M] this turn, to a minimum of 1* » est compilé en deux nombres qui ne se rencontrent jamais
avant l'exécution — le X sur `EffectStep::$amount`, la borne sur `ModifierInstruction::$minimum` —,
et `EffectExecutor::modify()` `#snapshot` pose `min(X, Might − minimum)` en lisant la Might
**courante** de la cible par `UnitMight`, au seul instant que la règle nomme (« *at the time of its
application* »). Une unité renforcée ensuite monte donc de son bonus au lieu de retomber : c'est
exactement ce que le snapshot garantit, et ce qu'une re-limitation à chaque lecture aurait perdu.

**Trois conséquences, chacune tranchée** : une cible déjà au plancher reçoit un effet à **`0`** et
non rien — le fait a eu lieu, et la 479.4.c écrit « *by 0 instead* » pour le cas voisin ; un `each`
snapshotte **une fois par unité**, chacune lue à sa propre Might, sans une ligne écrite pour lui ; et
une **passive** limitée n'est PAS snapshottée, la 479.4.b disant « *not a passive ability* » —
c'est la couche où le montant se **relit** (363) : son plancher est relu à chaque passe
(`#un-camp-ennemi-et-un-plancher`, `Leona, Zealot`).

**LE DOUBLE (433) EN EST LE SECOND OCCUPANT** (task-119) : la 433.1.a fait « *modulate that
attribute by that specific amount* », donc un `+X [M]` dont le X est la Might COURANTE de l'objet
modifié, lu au **même** instant et par le même résolveur — d'où 3 → 6, puis 6 → 12 si la capacité
est réactivée, et jamais un `ActiveEffect` « ×2 » relu.

**Ce qui reste refusé porte son nom**, zéro occupant chacun : un `maximum` (479.4.e.1.b, une hausse
plafonnée), une limitation sur autre chose qu'une baisse, une borne **dérivée** du plateau. Somme
close des 10 cartes et remesures CPU :
[task-92](../../../../../docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md#mesures).

**Il répond à TROIS questions et non à une**, et la troisième est arrivée par la task-91 : « combien
de Might » (`of()`, 479.4), « cet objet a-t-il Tank » (`hasTank()`, 815.3) et « quelle est sa Deflect
Value » (`deflectValueOf()`, 809.2). Les trois lisent la **même** liste — l'imprimé, les effets à
durée de la couche Ability, et les sept sources continues —, donc une source de plus les sert toutes
les trois sans qu'aucune boucle soit dupliquée. Aucune des deux dernières ne relance le point fixe de
la 478 : un mot-clef redondant n'entre dans aucune somme, et Deflect n'entre dans aucune Might.

**La SEPTIÈME est la SECONDE Dependent Ability** — `[Level N]` (824), la Might et le mot-clef qu'un
seuil d'**XP** rend actifs. Elle suit le régime d'Empowered (828) mot pour mot : **relue** à chaque
calcul et jamais posée en `ActiveEffect`, donc l'XP peut baisser (730.2) sans qu'aucun chemin n'ait
à retirer quoi que ce soit, et la 824.1.c.1 (changement de contrôleur) est vraie sans une ligne — le
siège interrogé est `controllerIndex()` lu **maintenant**. Elle ne relance **pas** le point fixe de
la 478 : sa condition est une ressource du **joueur**, jamais une Might que les couches calculent.

**`KeywordsResolver` la lit AUSSI, et ce n'était pas facultatif** : `Gustwalker` écrit « *[Level 3]
I have +1 [M] et [Ganking]* », et `LayersResolver::abilityLayer()` ne boucle que sur
`MightKeyword::cases()`. Sans cette quatrième origine, la carte aurait été offerte en promettant une
permission de Move que rien n'accordait.

**`BoardPredicate` lit désormais une ressource du JOUEUR** (`PlayerXpAtLeast`, `PlayerXpBelow`,
composés par `AllOf`) : le `seatIndex` qu'il recevait déjà EST le contrôleur (740.1.a), donc le
« *you* » de la 824.1.b arrive sans changer une signature. Aucun accord de niveau ne s'applique dans
une partie CPU du corpus, et c'est **mesuré** : aucun deck ne porte l'une des trois cartes qui
compilent (`docs/tasks/task-64-level-et-xp-depense.md#lxp-en-partie`).

<a id="les-deux-camps"></a>
**« *UNITS HERE* » DESCEND DANS LES DEUX CAMPS, DEPUIS LE CARTON D'UN BATTLEFIELD** (199.1, 479.4, 479.3,
190.6, task-159 — `Trifarian War Camp` : « *Units here have +1 [M]* », `Windswept Hillock` : « *Units here
have [Ganking]* »). `FriendlyGrant::$anySide` accepte la passive depuis les objets des deux sièges et
depuis le carton d'un Battlefield, que `LayersResolver` balaie désormais (`#le-carton-du-lieu`) — contrôlé
ou non : la 190.6 ne parle que des capacités qui choisissent ou disent « *you* ». « *Here* » est la
Location du Battlefield lui-même. Rien n'est stocké. Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="avec-ce-mot-clef"></a>
**« *UNITS HERE WITH [KEYWORD]* » LIT LE MOT-CLEF DE L'OBJET VISÉ** (816.3, 814.3, task-187 — `Black Flame Altar` :
« *Units here with [Temporary] have [Shield]* », `Kinkou Temple` : « *… with [Tank] have +1 [M]* »).
`FriendlyGrant::$keyword` exige un mot-clef imprimé ou accordé par un effet à durée (479.3) ; un mot-clef qu'une autre
passive accorde n'est pas vu (lu pendant la couche qui le calcule). Une baisse continue sans plancher se RETRANCHE
(479.4.e, `LayersResolver::continuous()`) — `Forbidding Waste` est la première à en porter une.

<a id="le-cri-attend-le-montre"></a>
**LE CRI `CARD_PLAYED` D'UN PERMANENT À `[SHOW OFF]` PART À LA DÉCISION, ET PORTE LE FAIT `SHOWN_OFF`** (420.4.a, 832.1.c.2,
task-224) : `PlayCard::announcePermanentPlayed()`, appelé par la pose sans `[Show Off]` et par la dernière réponse sinon ;
le fait est DÉRIVÉ des clefs `shown_off:{rang}` de l'item (`EventFact` `#lobjet-montre`), le même pour le cri d'un sort
à sa résolution. Une reprise avant la réponse ne crie rien. Mesure : [task-224](../../../../../docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md#mesures).
