# Moteur Riftbound — La 403.3 à l'offre, et jouer une carte pendant une résolution

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 2699 à 2825 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="la-402-3-avait-un-trou"></a>
### La 403.3 est lue à l'OFFRE, et doublée à l'exécution

```
403.3. If legal options are not available for an Activated Ability, it is not legal to
       activate it.
```

`RiftboundTargetChoice::satisfiableAbility()` est le pendant exact de `satisfiable()` (355.8) — le
**même** service, donc l'offre et l'énumération des candidates ne peuvent pas diverger
(`#jamais-deux-listes`) —, et `RiftboundActivations` `#ciblable` la consulte après le coût et le
moment. Ce qui la distingue de la 355.8 est la **source** : une carte en main n'a ni instance ni
Location (108.7), donc son « *here* » n'a aucun référent ; une capacité n'a pas bougé (377.3.a.1),
donc son `instanceId` est passé à `legalFor()` et la 359.3.f.1 est lisible.

**Le refus est DOUBLÉ à l'exécution** (`assertSatisfiableAbility()`), la stance
d'`assertSatisfiable` mot pour mot — « une liste peut être contournée, une règle non » — et posé
**avant** que l'item ne soit placé, parce que la 358.5 dit « défaire » et que ce moteur préfère ne
pas faire. Il cite la **403.3** et rend le code fermé `no_legal_target`.

**Ce qu'il ne referme PAS** : une activation dont la cible disparaît *entre* l'offre et l'exécution
retomberait sur le refus doublé plutôt que sur un gel — mais aucun pas ne s'insère entre les deux
aujourd'hui, donc ce cas n'a aucun occupant et aucune ligne n'est écrite pour lui.

<a id="le-play-en-resolution"></a>
### JOUER une carte pendant une résolution (420.3) — les permanents, et eux seuls

```
420.3.   Game effects may result in cards being played as part of their resolution.
420.3.a. This treats Play as a Limited Action.
420.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
         Limited Play Effect.
420.3.c. If there are no eligible cards to Play when instructed to Play in this manner, then
         nothing happens and resolution continues.
```

**Un PERMANENT résout dès sa finalisation (337.2), donc le `play` niché est UN pas synchrone** :
`begin()` pose l'item au-dessus de celui qui résout (`#au-dessus`), `complete()` paie et finalise,
`enterTheBoard()` pose la carte, et la résolution extérieure repart au rang suivant. Un **SORT**
« *lingers* » (359.3) : il se joue par une résolution PARQUÉE (`#un-sort-joue-en-resolution`).

<a id="un-sort-joue-en-resolution"></a>
**UN SORT JOUÉ EN RÉSOLUTION EST POSÉ, ET LA RÉSOLUTION EXTÉRIEURE PARQUE** (420.3, 420.3.b, 420.3.c,
359.3, 356.1.b.2, task-161 — `Kai'Sa, Evolutionary`, aucun schéma). Le sort est posé Pending par le
siège qui joue et la frame de l'ADR 0070 (`SuspendedResolution::awaitingSpell()`) attend sa SORTIE de
Chain ; une frame parquée n'est pas une question ouverte (`Boardgame::hasOpenQuestion()`), donc l'item
Pending a le sol : son étape 2 (355.3, 355.5) passe par les énumérateurs d'une carte de la main, son
paiement par le Process of Play ordinaire, puis il résout et la résolution extérieure reprend au rang
suivant (`Boardgame::parkedResolutionIsReleased()`). **Rien n'est posé quand rien ne peut l'être**
(420.3.c) : un texte inexécutable, un sort sans cible légale (`LimitedSpellReader`) ou un pool qui ne
couvre pas le Power dû. **Les termes de la 420.3.b se redérivent** de la frame qui attend le sort
(`RiftboundPlayableCards` `#les-termes-dune-frame`) — rien sur le `ChainItem`. « *Then recycle it* »
recycle la carte depuis le Trash où sa résolution l'a mise (`EffectExecutor` `#recycler-le-sort-joue`).
Un siège CPU décline le « *you may* » (`declines_optional_costs`, ADR 0065). Mesure : [task-161](../../../../../docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md#mesures).

**QUELLE carte est une CIBLE, choisie à la POSE** (355.9.a — « *"Recycle a unit from your trash"
targets a unit card in your trash* » —, 355.12). `TargetRequirement` gagne deux champs et le premier
est structurel : `zone` est le **second** qui change la zone balayée après `onChain`, `costBound` le
plafond de coût **imprimé** qu'une clause pose (« *no more than [3] and no more than [1 Power]* »),
lu pour cette seule famille — un objet du Board n'a plus de coût à plafonner, il est payé.

**Les deux zones n'ont pas le même statut d'information, et la projection le suit** : le Trash est
public (108.2.d) et ses candidates voyagent comme celles du Board ; une main ne l'est pas (108.7),
donc c'est la **première attente `target` dont le `detail` se taise devant un siège** — la forme de
la 423.1.a mot pour mot (`.agent/routing.md`).

**La LOCATION est l'arrêt de la 451.1 avec un SECOND énumérateur** (⚖️ n°2, option A) :
`SuspensionStage::Location` était déjà écrit (schéma 1.34), donc **aucun schéma ne monte** et le
navigateur, la politique CPU (`first_location`) et le journal reçoivent la question sans une ligne
de plus. Ce que le second énumérateur lit n'est pas la 448.1 mais la **355.2.a** — un Move part
d'une Location et peut viser un Battlefield qu'on ne contrôle pas, un Play n'a aucune origine sur le
Board et ne vise que la Base plus les Battlefields contrôlés. **Une seule case ne pose aucune
question**, et la 355.10.d.2 a ici son premier occupant : un Gear non-Unit entre à la Base (359.2.d).

**UN PAS PEUT POSER DEUX QUESTIONS, l'une après l'autre et jamais ensemble** : un « *you may play
…* » demande d'abord un oui/non (383.3.a.3), puis la case. Les deux vivent au même rang et sont
**séquentielles** — le plateau ne porte qu'une suspension à la fois, la seconde remplaçant la
première une fois celle-ci répondue —, ce qui est exactement ce que le refus `optional:…:suspends`
empêche pour une défausse : là, les deux seraient ouvertes en même temps.

**Le PRIX passe par le site unique du Total Cost, et la 356.1 y entre** : `ignoresCost` met la
composante de base à **zéro** (356.1.b) en TÊTE de la chaîne, `costReduction` est une remise de la
356.4.a bornée par la 356.6. Zéro n'est pas « moins beaucoup » — un coût ignoré puis taxé (356.3)
laisse le surcoût dû, là où une remise de la valeur imprimée rendrait zéro.

**Le reste dû se paie du Rune Pool** (445.1, ⚖️ n°3 option A), la forme de `rescost:accept:` mot pour
mot : le contrôleur a tapé ses runes avant (445.2.c), et ce moteur n'en tape aucune à sa place. **Un
pool qui ne couvre pas ne joue RIEN et la résolution continue** (358.2 + 420.3.c) — un silence et
jamais une exception, sans quoi le `POST /action` d'un siège échouerait sur un texte qu'il n'a pas
écrit.

**Ce que ça rend vrai sans une ligne** : `card_played` crié à la pose du permanent (420.4.a), les
déclenchements « *when you play* » qui partent, l'état d'entrée de la 85 et la fenêtre de la 86, le
Cleanup qui attend la fin de la résolution extérieure (321).

<a id="ici-hors-dun-lot"></a>
**« *PLAY IT HERE* » N'EST PLUS RÉSERVÉ À UN LOT** (359.3.f.1, 420.3, 811.5, task-149) : « *When I
attack, you may pay [Mind rune] to play a card with [Hidden] from your hand here, ignoring its
cost* » (`Ava Achiever`) emprunte `LimitedPlayDestination::SourceLocation`, que la task-136 avait
écrite pour une carte d'un lot — la case se relit sur la source à l'exécution (`PlayDestinations`),
et une source qui n'est à aucun Battlefield n'ouvre rien (420.3.c). La carte est cherchée dans la
MAIN (355.9.a) et filtrée par un mot-clef **IMPRIMÉ** : `[Hidden]` n'est pas une famille du registre
accordable ({@see \App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword} `#pas-un-grantable`), il se lit à la
couche 0 par le même critère que `[Temporary]` (`TargetRequirement` `#le-dixieme`).

**« *a card* » est borné aux PERMANENTS**, et c'est un écart nommé : un SORT à `[Hidden]` joué depuis la
MAIN n'est pas écrit (seuls le Trash et le Bannissement le sont), donc le moteur offre MOINS que la carte (ADR 0006,
`RiftboundEffectCompiler` `#un-sort-cache-nest-pas-offert`). Le « *you may pay* » est le coût en
résolution de la task-83 et « *ignoring its cost* » la 356.1.b ; rien n'est stocké.
Remesures : [task-149](../../../../../docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md#mesures).

<a id="bannir-puis-rejouer"></a>
**LA TASK-94 EN AJOUTE QUATRE CARTES ET TROIS LECTURES**, sans un genre d'attente ni un énumérateur
de plus : « *Banish X, then play it, ignoring its cost* » (`Portal Rescue`, `Temporal Breach`,
`Thrill of the Hunt`, `Arcane Shift`).

| Ce qui s'ajoute | Règle | Ce que ça décide |
|---|---|---|
| l'**ORIGINE** | 428 / 420.1.a | le Bannissement, ouvert par le pas LIÉ et par lui seul (`#la-quatrieme-origine`) |
| **QUI** joue | 412.1 | « *its **owner** plays it* » — l'unité entre sous SON contrôle (359.2), et sur `Temporal Breach` ce peut être l'ADVERSAIRE du contrôleur de la résolution |
| la **DESTINATION** | 355.2 | `LimitedPlayDestination`, un vocabulaire fermé à quatre valeurs — deux dérivées (la Base, la case d'avant le Banish), deux questions |

**Les cases se lisent pour le siège qui JOUE**, et c'est ce que le point 2 rend obligatoire : la
355.2.a nomme « *the CONTROLLER's base or a Battlefield the controller controls* », donc les lire
pour le contrôleur de la résolution offrirait la Base d'en face.

**La case d'avant le Banish est un souvenir TRANSITOIRE**, ni sérialisé ni relu
(`CardInstance` `#la-case-davant`) : son unique lecteur vit dans la même résolution que son unique
écrivain — la destination est DÉRIVÉE, donc aucun arrêt ne s'ouvre entre les deux rangs et la 340.1
exécute « *in their entirety* ». Elle est **bornée par la 355.2.a** avant d'être offerte : une unité
bannie d'un Battlefield que son propriétaire ne contrôle pas ne rentre nulle part, ce que la 420.3.c
appelle « *nothing happens* ».

**« *any battlefield* » est servi comme « *a battlefield you control* », et c'est un écart NOMMÉ** :
la 355.2.a borne les Locations d'un Play au Board du contrôleur, donc le moteur offre **moins** que
la carte plutôt que davantage (la stance de l'ADR 0006).

**Ce qui reste refusé porte le nom de son chantier** : **`play:pool_selection` sans aucun occupant depuis la task-136** (`#choisir-dans-un-lot-regarde` :
une carte choisie parmi un lot que `reveal` vient de montrer a son énumérateur, et le refus reste
écrit pour un `fromAmong` hors de cet idiome), `play:binding:unrecorded` (**sans occupant depuis la
task-145** : le `banish` niché de `Reinforce` et de `Void Burrower` est la PRISE d'un lot,
`#bannir-dans-un-lot`), `play:to:battlefield:self` (« *play it here* », 1),
`play:from:unrecorded` (sans occupant depuis la task-164, `#la-main-par-defaut`) et
`play:source:controller_of_binding` (1 — « *its controller may play
this spell again* », un joueur désigné que rien ne résout). Somme close des 22, refus carte par
carte et remesures CPU : [task-88](../../../../../docs/tasks/task-88-play-en-resolution.md#mesures) et
[task-94](../../../../../docs/tasks/task-94-banish-puis-rejouer.md#mesures).


<a id="banir-puis-jouer-en-deux-noeuds"></a>
**« *BANISH A UNIT FROM AMONG THEM THAT HAS MIGHT UP TO 1 MORE THAN THE KILLED UNIT AND PLAY IT* »**
(428, 432.1.c, 711, 356.1.b.1, task-158 — `Baited Hook`). Le banish et le `play` écrits en deux nœuds
frères sont la forme de `#bannir-puis-rejouer` (`RiftboundEffectCompiler` `#banir-puis-jouer-en-deux-noeuds`) ;
la borne est `PoolSelection::$mightBound` (`MightBound::$offset` pour « *1 more* »), lue par `PoolCandidates`
sur les Might IMPRIMÉES du lot (Main Deck) et du tué (Trash). La grammaire liait « *the killed unit* » à
la carte banie elle-même : il vise désormais le pas du `kill`. `Wild Claw` passe par la même porte et
bute plus loin (`[Empower]`). Mesure : [task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures).

<a id="la-main-par-defaut"></a>
**« *YOU MAY PLAY AN EQUIPMENT …, IGNORING ITS COST* » CHERCHE EN MAIN** (420.1.a, 420.3.c, task-164 — `Rell,
Magnetic`). Une clause qui désigne une carte à jouer sans nommer de zone la cherche dans la main du joueur
(`PlayEffectShape` `#la-main-par-defaut`), la forme d'`Ava Achiever`. Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="apres-lavoir-joue"></a>
**« *RECYCLE THAT SPELL AFTER YOU PLAY IT* » EST LE RECYCLAGE LIÉ DE KAI'SA, SOUS CONDITION** (391.3.a, 420.3,
359.3.e.14.a, task-168 — `Fizz, Trickster`). La grammaire écrit une capacité retardée sans fenêtre sur le `card_played`
de la carte liée ; le compilateur la relit (`RiftboundEffectCompiler` `#apres-lavoir-joue`) comme le « *Then recycle
it* » de `Kai'Sa` — le sort va au Trash à sa sortie (359.3.d) et le rang suivant l'en recycle —, borné par
`LimitedPlayWasMade` : le rang a JOUÉ sa carte, noté sur l'item qui résout (`PlayCard` `#note-le-jeu`). Décliné, impayable
ou sans cible (420.3.c), rien n'est recyclé. Mesure : [task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="la-zone-du-designe"></a>
**« *CHOOSE A UNIT IN YOUR TRASH … PLAY IT* » JOUE DEPUIS LA ZONE DE LA DÉSIGNATION** (420.3, 355.5, task-198 —
`Tail-Cloaked Matriarch`). Un `play` sans origine lié à une désignation dans une zone du choisisseur en prend la zone
(`RiftboundEffectCompiler::withDesignatedOrigin()`). Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="le-trash-dun-autre"></a>
**« *CHOOSE A UNIT IN THEIR TRASH AND PLAY IT* » JOUE DEPUIS LE TRASH D'EN FACE** (420.3, 355.10.a, 108.2.d, task-199 —
`Kharox`). La désignation borne la zone (`zoneOwner: enemy`), `withDesignatedOrigin()` en prend l'origine, et une Limited
Action lit les Trash des autres sièges après le sien (`PlayCard` `#le-trash-dun-autre`) ; l'offre d'un `[Flow]` n'ouvre
jamais que le sien. Mesure : [task-199](../../../../../docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md#mesures).

<a id="joue-par-ladversaire"></a>
**« *AN OPPONENT REVEALS THEIR HAND. YOU MAY CHOOSE A UNIT FROM IT. THEY PLAY THAT UNIT TO THAT BATTLEFIELD, IGNORING ANY
AND ALL COSTS* » : LE JEU PAR L'AUTRE SIÈGE** (420.3, 412.1, 487, 425.3.a, 355.2.b, 355.12, 355.13, task-208 — `Bone
Skewer`). « *An opponent* » est un rôle et non une désignation : en Duel le seul siège d'en face révèle sa main
(`EffectStep` `#ladversaire-accomplit`, `RiftboundEffectCompiler` `#la-main-de-ladversaire`) ; « *you may choose* » se lit
« *up to one* » (`#you-may-choose`), la carte est une cible du lanceur choisie à l'étape 2 ; « *they* » est son
propriétaire, qui la joue depuis sa main (`#joue-par-ladversaire`, `LimitedPlay` `#qui-joue`) sans rien payer ni rien
décider : la case est le Battlefield DÉSIGNÉ (`LimitedPlayDestination` `#le-battlefield-designe`), rendue valide et
imposée à l'étape 2 même s'il ne la contrôle pas (`PlayCard` `#la-location-imposee`). Mesure : [task-208](../../../../../docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md#mesures).

<a id="accordee-par-un-effet"></a>
**« *THIS TURN, … GIVE IT "[A][A]: READY ME."* » : UNE ACTIVÉE ACCORDÉE PAR UN EFFET** (479.3.a, task-200 — `Dominus`).
L'effet actif `grant_ability` (schéma 1.73) l'adresse ; l'offre la propose à l'objet désigné comme une capacité empruntée
au texte du sort (`RiftboundActivations::grantedByEffects()`), et l'item de Chain la relit dans la liste `granted`
(`RiftboundActivation` `#accordee-par-un-effet`). Mesure : [task-200](../../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#mesures).

<a id="un-sort-qui-se-rejoue"></a>
**« *YOU MAY PLAY THIS FROM YOUR TRASH* » SUR UN SORT QUI RÉSOUT EST INERTE** (359.3.d, 420.1.a, 420.3.c, 359.3.e.6,
task-203 — `Death from Below`, `Dancing Grenade`). La carte est sur la Chain quand son texte s'exécute : un `play` sur
`self` à la racine d'un `spell_effect` devient une `InertInstruction` (`ReplayOnTheChainShape` `#la-zone-exigee`), avec
le « *you may* » et la porte de coût qu'il emporte ; rien ne s'offre ni ne se rejoue, `effects:coverage` la nomme et le
journal de la résolution porte `detail.inert_instruction`. Décision : [ADR 0129](../../../../../docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md) ;
mesure : [task-203](../../../../../docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md#mesures).

<a id="chaque-carte-designee"></a>
**« *PLAY UP TO 3 UNITS AND/OR GEAR FROM YOUR TRASH, EACH WITH …, IGNORING THEIR COSTS* » : UNE DÉSIGNATION, PUIS CHAQUE
JEU À SON TOUR** (355.13, 420.3.b, 356.1.b.1, 356.1.c, 420.3.c, task-231 — `Remember the Fallen`). Les cartes sont désignées
« jusqu'à N » à la finalisation (zéro permis, les deux plafonds lus sur le coût imprimé) ; à la résolution chacune est jouée
dans l'ordre de sa désignation, au même rang, sa case demandée au moment de SON jeu (`PlayCard` `#chaque-carte-designee`) ;
une carte partie du Trash est passée. La file vit dans les clefs de `#chaque-carte-bannie` (schéma 1.74). Mesure :
[task-231](../../../../../docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md#ecarts-231).
