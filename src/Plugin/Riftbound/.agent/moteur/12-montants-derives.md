# Moteur Riftbound — Montants dérivés, la Might de celui qui frappe, le « instead »

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 1550 à 1669 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="un-montant-derive"></a>
**UN MONTANT AUSSI SE COMPTE, ET IL SE LIT À L'EXÉCUTION** (359.3.f.4, task-101) : « *deal damage
equal to my Might* » et « *draw 1 for each of your Mighty units* » ne chiffrent rien à la
compilation. `EffectStep::$amount` reste un `?int` et le pas porte une **recette**
({@see DerivedAmount}) de **trois** formes fermées — la Might COURANTE de la source (359.3.f.1,
710), un COMPTE multiplié par le facteur imprimé, et depuis la task-116 une **CONDITION** qui
choisit entre les deux nombres qu'une carte imprime (359.3.e, « *Deal 2. If it's attacking, deal 4
**instead*** ») —, que `EffectExecutor::perform()` résout au moment qu'écrit la règle : « *checked
on execution of the referencing instruction* ». **Rien n'est stocké et aucun schéma ne monte.**

**UNE QUATRIÈME LECTURE S'Y AJOUTE, ET C'EST LA SEULE QUI SE FASSE PAR CIBLE** (433, task-119) : le
DOUBLE lit la Might de l'objet **modifié** et non celle de la source, donc son nombre n'est pas un
fait du pas mais un fait de chaque membre — un `each` double chaque unité de SA Might. Elle se lit
au site du snapshot de la 479.4.b (`#le-snapshotting`) et non ici, parce que c'est le seul endroit
qui ait la cible sous la main.

<a id="un-compte-de-zone"></a>
**UNE PASSIVE COMPTE UNE ZONE HORS BOARD — LE TRASH DE SON CONTRÔLEUR** (417.6, 108.2.d, task-149) :
« *My Might is increased by the number of cards in your trash* » (`Dr. Mundo, Expert`, l'exemple que
la 417.6 cite) est un compte NU dont la population est une ZONE. `BoardPopulation` balaie le Trash du
siège de la source quand la contrainte porte `TargetRequirement::$zone` (`#le-trash-compte`), et
compter des cartes ne lit **aucune Might** : la borne de la 478 tient par construction et le compte
se relit à chaque passe du point fixe, donc la Might suit chaque recyclage sans que rien soit
stocké. Réservé à un montant de PASSIVE (`DerivedAmountShape` `#un-compte-de-zone`) — un pas de
résolution compte par un autre énumérateur, qui ne balaie aucune zone.

**⚠️ `Dr. Mundo` reste DEHORS, sur son SECOND texte** : « *At the start of your Beginning Phase,
recycle 3 from your trash* » fait CHOISIR les cartes en pleine résolution (417.6, « *of the
instructed player's choice* »), un énumérateur du Trash sous l'arrêt `Resolution` que ce cadrage
n'écrit pas. Le refus est inchangé (`recycle.fromZone`), et ce qui le débloquerait est ce choix-là.
Somme close : [task-149](../../../../../docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md#mesures).

<a id="le-compte-dun-lot"></a>
**UN COMPTE PEUT PORTER SUR LE LOT RÉVÉLÉ, ET SUR CE QUE LA SOURCE PORTE ATTACHÉ** (425, 811.5, 718,
task-150, ⚖️ n°3 option A — le ⚖️ n°2 de la task-141). Deux populations sans type, chacune bornée
par autre chose qu'une classification :

| Ce que la carte écrit | Ce qui borne | Qui compte |
|---|---|---|
| « *Deal 1 … for each card with [Hidden]* » (`Teemo, Strategist` ×4) | un mot-clef IMPRIMÉ (811.5) sur les N cartes qu'un pas antérieur a RÉVÉLÉES | `PoolCandidates::countWithKeyword()`, la définition unique de « le lot » (`#le-lot`), relue à l'exécution (359.3.f.4) |
| « *Deal 2 to it for each Equipment attached to me* » (`Riven, Shattered` ×2) | un TAG du corpus (150.2) et la RELATION « attaché à la source » (718) | le même énumérateur que tout compte, par `TargetRequirement` `#attache-a-la-source` |

**Le lot n'est stocké nulle part** : c'est le préfixe du Main Deck, que la révélation laisse en place
(425.1.a.2), et « *then recycle them* » le recycle en entier (417). **Aucun schéma ne monte.** Un
compte par mot-clef sans lot devant lui garde son refus par son nom — deviner une zone serait
inventer ce que la carte ne dit pas. Somme close : [task-150](../../../../../docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md#mesures).

<a id="la-might-de-celui-qui-frappe"></a>
**ET LA STAT SE LIT SUR CELUI QUI FRAPPE, PAS SEULEMENT SUR LA SOURCE** (418, 359.3.f.1, task-121) :
la règle met « *my* » et « *its* » dans la **même phrase** et leur donne **deux** référents — « *the
source of those abilities, **or … one or more targets** of a spell or ability* ». « *Deal damage
equal to **my** Might* » lit le premier, « ***It** deals damage equal to **its** Might* » le second,
et ce qui dit lequel est le champ `source` du nœud, c'est-à-dire **qui inflige les dégâts**.
`DerivedAmount::ofBoundStat()` est la forme de plus : un RANG et jamais une instance, la stance de
`$boundToStep` et d'`$actorStep`.

**UN DUEL EST DEUX PAS, ET LES DEUX MIGHT SONT CELLES D'AVANT LE PREMIER COUP** (⚖️ n°1 de la
task-121, option A). « *They deal damage equal to their Mights to each other* » (`Challenge`) est
**deux** instructions `deal_damage` au même rang de cibles, croisées — A frappe B avec la Might de
A, B frappe A avec la Might de B. Que les deux nombres soient ceux d'avant le duel n'a demandé
**aucune ligne** : la 418.1.b **MARQUE** les dégâts sans toucher à la Might (710), et la 321
interdit un Cleanup pendant une résolution, donc B est encore sur le Board avec sa Might entière
quand il riposte. Pré-lire les deux aurait figé ce que la 359.3.f.4 fait justement vérifier
« *on execution of the referencing instruction* ».

**La grammaire écrit « *its* » de DEUX façons et les deux disent le même objet**, mesuré sur les 17
nœuds à `source` du corpus : 13 redisent la liaison du frappeur, 3 laissent « *its* » sous sa forme
non marquée (`role: self`) et 1 frappe par la source elle-même. **Zéro n'en nomme deux
différentes**, et une liaison qui contredirait le frappeur est refusée par son nom
(`stat_ref:might:dealt_by_other`) — en choisir un serait inventer le nombre.

**Ce qui reste refusé porte son nom**, zéro occupant chacun : un frappeur sous un montant IMPRIMÉ
(`deal_damage.source:printed_amount` — il ne déciderait alors plus rien que ce moteur observe), un
`source` qui nomme un JOUEUR (`:player`, 710 — un joueur n'a pas de Might), une référence en avant
(`:unbound`). **`Alpha Strike` reste dehors** sous `deal_damage.distribution` (418, une RÉPARTITION,
task-119), et tout effet autre que `deal_damage` continue de refuser `source`, hors des lectures
nommées (`kill` par chaque siège, `03-fenetres-continuations-et-regards.md#chaque-siege-designe`). Somme close des six, les 17 nœuds et remesures CPU :
[task-121](../../../../../docs/tasks/task-121-la-source-des-degats.md#mesures).

<a id="le-instead-est-un-montant"></a>
**LE « *… INSTEAD* » D'UNE CARTE EST UN MONTANT, PAS UN REPLACEMENT** (task-116). La grammaire
l'écrit en deux nœuds — l'instruction, puis un `conditional: {replacesPrevious: true}` qui la redit
avec un autre nombre — et le compilateur les **fusionne en UN pas**
(`RiftboundEffectCompiler` `#fusionner`) : les compiler en deux rangs appliquerait les DEUX, et le
rang est ce que trois tables du moteur clefent (355.15, 355.3, 420.3). Ce n'est **pas** le
Replacement de la 370 (« *would … instead* »), qui intercepte un ÉVÉNEMENT et n'a toujours aucun
producteur. Le sujet de la condition voyage comme une cible — un RANG lié (359.3.e.14) ou la SOURCE
(359.3.f.1) —, et deux prédicats entrent : `SubjectHasState` (l'état binaire de l'objet qu'on lui
passe) et `PhaseIs`, **le premier de ce moteur qui interroge la structure du tour** (304, « *your*
Beginning Phase » est deux questions). Un *look-back* ne refuse plus que ce qui parle d'un OBJET
(`#le-look-back-de-might` vaut pour la Might ; la 124.1 n'efface pas la phase courante). Somme close
des huit, écart au cadrage et remesures :
[task-116](../../../../../docs/tasks/task-116-le-instead-a-condition.md#mesures).

**Il est lu UNE fois par pas, jamais par membre d'un `each`** — l'inverse exact du snapshot de la
479.4.b, qui est par CIBLE (`#le-snapshotting`). L'écart n'est pas un choix : la 479.4.b limite un
effet *à sa cible*, la 359.3.f.4 lit une information *de l'instruction*.

**Une CONDITION qui parle de la cible fait exception, et c'est la même règle lue à l'endroit** : si
l'instruction décrit N objets (355.10.d) et que sa condition dit « *it* », le nombre n'est pas un
fait du pas mais un fait de chaque membre, donc il se lit par membre (`EffectExecutor`
`#lu-par-cible`). **Zéro occupant au corpus** — les six cartes fusionnées désignent une cible
unique —, et la branche est écrite parce que la grammaire sait l'écrire : sans elle le sujet
vaudrait `null` pour chaque membre, c'est-à-dire « la condition est fausse » sans que rien ne le
dise.

| Qui porte le montant | Ce qu'il peut lire | Qui le résout |
|---|---|---|
| un **pas de résolution** | la Might de la source (710), ou un compte dont la population PEUT lire une Might (708, « *Mighty* ») | `EffectExecutor`, par le **même** énumérateur que les objets d'un `each` |
| une **passive** (479.4) | un compte SEUL, dont la population **ne lit aucune Might** | `LayersResolver` `#le-compte-dune-passive`, par `BoardPopulation` — celui qui répond sans Might |

**La seconde ligne EST la borne de la 478** (⚖️ n°3 de la task-101, option A) : un montant de passive
est relu à chaque passe du point fixe, donc y lire une Might le relancerait sur lui-même — la borne
que `PassiveAbility` `#la-condition-est-lue` posait déjà pour une CONDITION. Elle est tenue des deux
côtés : le compilateur refuse par son nom (`static:amount:count:filter:might`) et `BoardPopulation`
**LÈVE** si une contrainte en portait une malgré tout.

**La portée `self` d'une passive s'ouvre avec ce montant, et pas autrement** : `#pas-la-portee-self`
refusait treize nœuds sur quatorze *parce que leur montant était dérivé*, donc le refus n'a plus
d'objet pour eux — et il reste entier pour le quatorzième, dont le montant est une CONSTANTE et dont
le « *while* » a été perdu par la grammaire.

<a id="le-cout-de-la-defaussee"></a>
**LE COÛT D'UNE CARTE DÉFAUSSÉE SE LIT SUR LE RANG QUI L'A PRISE** (359.3.e.13, task-144) : « *Discard
1. Deal its Energy cost as damage* » (`Get Excited!`). La réponse de la 423.1.a **fige** désormais la
carte qu'elle prend dans la table de la 355.15 (`RiftboundPlayCardAction` `#la-defausse-est-figee`),
et `DerivedStat::EnergyCost` la relit au Trash par ses caractéristiques IMPRIMÉES — la 359.3.e.13
autorise ce regard en arrière, et « *Ignore its Power cost* » est ce que la stat dit. Une main vide ne
défausse rien et le montant, sans référent, fait ignorer l'instruction (359.3.f.2.a). La stat n'est
lue qu'en RÉSOLUTION : une remise d'activation, une remise de coût et la stat de la source la
refusent par son nom.

**Ce qui reste refusé porte son nom** : `count:filter:type:battlefield` (un Battlefield
est une **case** du Board et non un objet posé dessus, 141.1.a.1), `count:filter:no_type:keyword:no_revealed_lot` (un compte par
mot-clef imprimé qu'aucun lot révélé ne précède, `#le-compte-dun-lot`), `binary:{op}` (`multiply` seul — les 15 nœuds du corpus l'écrivent
tous) et `static:amount:stat_ref:passive` (la dépendance de la 480-481 — un montant qui lirait la
Might d'un OBJET ; les points du joueur en sortent, `#les-points-du-joueur`). Somme close des 27 cartes,
deux critères de population entrés et remesures CPU :
[task-101](../../../../../docs/tasks/task-101-les-nombres-derives.md#mesures).

<a id="les-points-du-joueur"></a>
**UNE PASSIVE LIT LES POINTS DE SON CONTRÔLEUR** (194, task-145) : « *My Might is increased by your
points* » (`Draven, Showboat` ×2). Les points sont une ressource du JOUEUR, comme l'XP que
`[Level N]` lit (824.1.b), et aucune couche de la 479 ne les calcule : `DerivedAmount::
ofPlayerStat(PlayerStat::Points)` est la cinquième forme d'un montant, portée par
`ContinuousGrant::$playerStat` sur une passive `sourceOnly` et résolue au même site que le compte
d'une passive (`LayersResolver` `#le-compte-dune-passive`). Rien n'est posé en `ActiveEffect`,
**aucun schéma ne monte**, et le point fixe de la 478 ne se relance pas : ce n'est pas une Might.

**Une passive CONDITIONNELLE vise sa propre source** (⚖️ n°1 de la task-84) : `FriendlyGrant` porte
un `condition` et un `sourceOnly`, relus à chaque calcul comme `[Level N]` (824.1.c) et jamais posés
en `ActiveEffect`. Une passive `self` **sans** condition reste refusée — un « *while* » perdu par la
grammaire s'appliquerait en permanence, c'est-à-dire PLUS que la carte.

**Les deux faits d'événement sont LUS depuis la task-98** — « *if you've spent [4] or more* »
(445.1) et « *if you assigned 3 or more excess damage* » (467.2.c.4) : `EmittedEvent` porte une
charge utile (schéma 1.42, `#la-charge-utile-dun-fait`), et {@see EventFactIs} est le premier
prédicat de ce dossier à ne poser **aucune** question au plateau. **Le CUMUL sur le tour est lu
depuis la task-131** (`#compter-comparer-exister`) ; ce qui reste refusé par son nom est une
population d'assignation que la 467.2.c ne redit pas.

<a id="le-look-back-de-might"></a>
**`lastObservedMight` NE RÉPOND PAS à « *if it HAD 3 [M] or less* »**, et c'est mesuré :
`CardInstance::moveTo()` le remet à `null` au changement de zone (124.1 / 709), c'est-à-dire sur la
transition même qu'un `kill` provoque — le champ vaut `null` quand la condition l'interroge. Même
sans ce reset il serait faux, la 321 interdisant un Cleanup pendant une résolution. Le refus porte
son nom (`comparison:stat:might:target_binding`, 6 nœuds) et ce qui le débloquerait est un
**instantané pris au moment du fait**. Récit et mesures :
[task-84](../../../../../docs/tasks/task-84-les-conditions-de-plateau.md#mesures).

<a id="la-might-dun-designe"></a>
**« *ITS MIGHT* » SANS FRAPPEUR SE LIT SUR LE RANG DÉSIGNÉ** (359.3.e.14, 359.3.f.4, task-157 —
`Stormbringer`). La grammaire rend l'« *its* » d'un « *Deal* » impératif pendant (un sort n'a pas de
Might), l'antécédent le lie au `choose`, et `DerivedAmountShape` `#la-might-dun-designe` le lit ; une
liaison sans rang garde `stat_ref:might:target_binding:unbound`. « *It deals damage equal to its Might* »
garde `self`, lu sur le frappeur.

<a id="le-nombre-seul"></a>
**« *DEAL 2 INSTEAD* » NE REDIT QUE LE NOMBRE** (359.3.f.4, task-157 — `Akali, Deadly Weapon`). Une
branche `replacesPrevious` qui porte le même effet et un montant constant, sans cible, est le pas d'avant
à ce nombre près (`RiftboundEffectCompiler` `#le-nombre-seul`). Mesure : [task-157](../../../../../docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md#mesures).

<a id="tant-que-je-suis-mighty"></a>
**« *WHILE I'M [MIGHTY], I HAVE …* » SE RELIT SUR LA MIGHT DE LA PASSE PRÉCÉDENTE** (478.3, 478.4,
task-158 — `Fiora, Victorious`, l'exemple de la 478.4). `FriendlyGrant::$whileSourceMighty` : l'accord
n'est pas un `BoardPredicate` (il lirait la valeur en cours de calcul) ; `LayersResolver::of()` l'ajoute
à la couche Ability d'une passe quand la Might de la passe précédente est 5 ou plus
(`#la-might-de-la-passe`), et les lecteurs d'un mot-clef (Deflect, Ganking, Tank) le lisent sur la Might
finale. Un accord qui ne se rendrait vrai que par lui-même ne part jamais. Mesure : [task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures).

<a id="le-victory-score-courant"></a>
**LE VICTORY SCORE EST DÉRIVÉ À CHAQUE LECTURE** (194.3, 194.3.a, 194.2, task-159 — `Aspirant's Climb` :
« *Increase the points needed to win the game by 1* »). `VictoryScore::of()` rend le nombre du Mode plus
ce que les passives des Battlefields ajoutent (`VictoryScoreShape`) ; le Victory Check (474, via
`Cleanup::victoryScore()`), le Final Point (473.1.b), la 432.3.c.1 (`BurnOut`), le « *near victory* »
(471.1) et la projection le lisent tous ici. `Boardgame::$victoryScore` reste le seul nombre stocké, celui
du Mode. Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="un-modificateur-compte"></a>
**« *+2 [M] FOR EACH ENEMY UNIT THERE* » EST UN MODIFICATEUR COMPTÉ, LU UNE FOIS PUIS RETENU** (479.4,
479.4.b, 198.2, task-164 — `Against the Odds`). Un `modifier` dont le X est un `binary` (facteur × compte) passe
par le lecteur des montants comptés (`RiftboundEffectCompiler` `#un-modificateur-compte`) ; « *there* » borne la
population à la Location de la CIBLE du pas (`DerivedAmountShape` `#la-ou-est-la-cible`, `atLocationOfStep` sur un
compte, relu dans `EffectExecutor::derived()`), et le nombre posé est retenu (479.4.b). Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="la-valeur-dun-mot-clef"></a>
**« *EQUAL TO MY [ASSAULT]* » LIT LA VALEUR SOMMÉE DU MOT-CLEF** (807.1.b.2, 807.2, 809.2, task-164 — `Lucian,
Gunslinger`). `DerivedAmount::ofKeywordValue()` sur la source, lu par `UnitMight::keywordValueOf()` : imprimé,
effets à durée et accords continus, pour `[Assault]`, `[Shield]` et `[Deflect]` (`LayersResolver`
`#la-valeur-dun-mot-clef`). Un constat, jamais une Might : le point fixe de la 478 ne se relance pas. Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="echanger"></a>
**« *SWAP THE MIGHT OF TWO UNITS* » EST DEUX EFFETS DE LA COUCHE ARITHMETIC** (434.1.a, 434.1.b, 434.1.c, 479.4.b,
task-168 — `Switcheroo`). Deux désignations à un rang, bornées à une même Location (355.11) ; la différence des Mights
COURANTES est arrêtée à l'application et retenue : un Increase sur la plus basse, un Decrease sur la plus haute, de la
durée écrite (`ModifierInstruction::$swapsTheTwo`, `EffectExecutor` `#echanger`). Égales, rien n'est posé (434.1.c) ; une
cible partie, rien non plus. Aucun schéma. Mesure : [task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="un-x-compte"></a>
**« *I HAVE [ASSAULT] EQUAL TO THE NUMBER OF ENEMY UNITS HERE* » : LE X D'UN MOT-CLEF EST UN COMPTE** (807.1.b, 807.2,
364.2, task-168 — `Ancient Warmonger`, `Repair Specialist`). La grammaire lit le compte (`ModifierGrantParser`), et
`ContinuousGrant` accepte une population sur un mot-clef à X (`ContinuousGrantShape` `#un-x-compte`) : le produit est
refait à chaque lecture (`LayersResolver` `#le-compte-dune-passive`), jamais mémorisé — une passive (479.4.b). Mesure :
[task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="des-tokens-comptes"></a>
**« *A TOKEN FOR EACH EQUIPMENT YOU CONTROL* » CRÉE N OBJETS À UN RANG** (440, 359.3.f.4, 355.10.d, task-170 — `Arise!`) : le
compte se lit à l'exécution, une seule case sert les N (écart nommé), tous sont notés au rang ; « *ready two of them* »
lit les premiers (`RiftboundEffectCompiler` `#des-tokens-comptes`, `#n-des-tokens-crees`). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-nombre-du-fait"></a>
**« *DEAL THAT MUCH* » LIT LE NOMBRE NOTÉ SUR LE FAIT** (467.2.c.4, 383.2.a.1, task-170 — `Sivir, Ambitious`) : l'excédent
d'assignation du Conquer (`DerivedAmount` `#le-nombre-du-fait`) ; la condition d'excédent est relevée dans la Condition
(`TriggerEventConditionShape` `#lexcedent-assigne` — `Piltover Enforcer`, `Trapping Grounds` en profitent). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="un-add-augmente"></a>
**« *YOUR GOLD [ADD] AN ADDITIONAL [1]* »** (430, 365.1, task-170 — `Chem-Baroness`) : une passive du Board ajoute son
supplément à chaque `[Add]` dont la source admet sa population (`ResourceBonus` `#une-analogie-nommee`, `EffectExecutor`
`#ladd-et-son-bonus`). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="les-autres-battlefields"></a>
**« *DRAW 1 FOR EACH OTHER BATTLEFIELD YOU OR ALLIES CONTROL* » EST UN FAIT DU JOUEUR** (190.2, 485.2.a, task-171 —
`Seat of Power`). Un Battlefield est une case du Board, aucun balayage de population ne le compte :
`PlayerStat::OtherBattlefieldsControlled` compte les lieux du contrôleur de la résolution hors la source, relu à
l'exécution ; « *or allies* » n'a aucun référent en Duel. Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="tous-les-battlefields"></a>
**« *FOR EACH BATTLEFIELD YOU CONTROL* »** (190.2, task-179 — `Right of Conquest`) : `PlayerStat::BattlefieldsControlled`,
la lecture de `#les-autres-battlefields` sans exclure la source ; une population de lieux sans camp garde le refus du
type. Mesure : [task-179](../../../../../docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md#mesures).

<a id="la-couverture-des-tags"></a>
**« *FOR EACH OF THE FOLLOWING TAGS AMONG YOUR UNITS* » COMPTE DES TAGS, PAS DES UNITÉS** (355.9, 150.2, task-180 —
`Friendship`) : `DerivedAmount` `#la-couverture-des-tags` compte les tags de la liste que la population porte à elle
toute, chacun une fois, relus à l'exécution. Sur un COÛT (`Daisy!`, 356.4.b, task-186) c'est la même lecture
(`CostModifier` `#la-couverture-des-tags`, relue par `CostResolver` à chaque calcul). Mesure : [task-180](../../../../../docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md#mesures),
[task-186](../../../../../docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md#mesures).

<a id="les-degats-marques-dune-cible"></a>
**« *DEAL DAMAGE TO A UNIT EQUAL TO THE DAMAGE MARKED ON IT* » LIT SA PROPRE CIBLE** (418.1.b, 418.1.c, 355.15,
task-194 — `Morgana, Vindictive`). `DerivedStat::MarkedDamage`, sur le rang du pas lui-même (`RiftboundEffectCompiler`
`#sa-propre-cible`, `DerivedAmountShape` `#les-degats-marques`), lu à l'exécution ; une cible partie du Board ignore
l'instruction (359.3.f.2.a). Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="le-bonus-du-sort"></a>
**« *THIS DEALS 1 BONUS DAMAGE FOR EACH CARD WITH THIS NAME IN YOUR TRASH* » EST LE BONUS DU DEAL D'AVANT** (713,
715.1, 715.2, 438.1.a.1, task-194 — `Consuming Curse`). Un montant dérivé porté par le pas `deal_damage` (`EffectStep`
`#son-bonus-de-degats`), compté au Deal par le balayage qui lit une zone, ajouté par cible au Bonus des sources du Board
(`EffectExecutor` `#le-bonus-du-sort`). Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="lautre-du-meme-nom"></a>
**« *+1 [M] FOR EACH OTHER UNIT YOU CONTROL HERE WITH MY NAME* » COMPTE DEUX RELATIONS À LA SOURCE** (740.1.a, 132.1,
359.3.f.1, task-197 — `Spiderling`). Un compte de Board porte l'exclusion de la source (`TargetExclusion::source()`) et
le nom de la source (`sharesNameWithSource`), lus par `BoardPopulation` (`#deux-relations`) ; l'exclusion d'une cible
désignée lève. Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="un-compte-nu"></a>
**« *–[M] THIS TURN EQUAL TO THE NUMBER OF EXHAUSTED UNITS YOU CONTROL* » EST UN COMPTE NU** (415.2, 355.10.d, task-211 —
`High Note`) : le facteur un d'un « *for each* », lu par le même lecteur, une fois, à l'application
(`RiftboundEffectCompiler` `#un-compte-nu`). Le tiret demi-cadratin imprimé est le signe moins (`Lexer`, CardAst 2.180).
« *Deal damage equal to ITS Energy cost* » (`Improvised Projectile`, 206) lit le coût IMPRIMÉ du gear désigné par le
lecteur de `#le-cout-de-la-defaussee`. Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="la-valeur-doublee"></a>
**« *DOUBLE THE [SHIELD] OF A UNIT YOU CONTROL HERE THIS TURN* » DOUBLE UNE VALEUR DE MOT-CLEF** (433.1, 433.1.a, 814.2,
task-211 — `K'Sante, Dauntless`) : la valeur SOMMÉE du mot-clef de la cible, lue par cible à l'application, posée comme
un mot-clef accordé de ce montant pour la durée dite (`DerivedAmount` `#la-valeur-doublee`, `RiftboundEffectCompiler`
`#doubler-un-mot-clef`). Écrit pour Assault, Shield, Deflect ; la valeur d'un `[Hunt]` garde son refus. Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="le-cout-de-la-carte-jouee"></a>
**« *HAVE MY BASE MIGHT BECOME EQUAL TO THAT CARD'S ENERGY COST THIS TURN* » POSE LE COÛT DE LA CARTE JOUÉE** (479.2.a,
206, 383.4.a, task-211 — `Piltovan Guidebot`, et `Lulu, Whimsical` pour la forme) : un `set_trait` dont le montant est le
coût imprimé de l'objet du fait, relu à l'exécution sur l'identité de l'item (`DerivedAmount` `#lobjet-du-fait`,
`RiftboundEffectCompiler` `#le-cout-de-la-carte-jouee`). Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="la-valeur-dune-liaison"></a>
**« *DEAL DAMAGE EQUAL TO ITS [SHIELD]* » LIT LA VALEUR SOMMÉE SUR LE DÉSIGNÉ** (814.1.b.2, 814.2, 355.15, task-214 —
`Ntofo Strikes`) : `DerivedAmount::ofBoundKeywordValue()` relit le mot-clef du rang lié à l'exécution, l'accord du pas
précédent compris (`DerivedAmount` `#la-valeur-dune-liaison`). Mesure : [task-214](../../../../../docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#mesures).

<a id="un-x-lu-sur-un-autre"></a>
**« *I HAVE [ASSAULT] EQUAL TO MY [SHIELD]* » EST UN ACCORD DONT LE X SE RELIT** (479.3.b, 814.2, task-214 — `Pride of
Nazumah`) : l'effet actif porte `valueOf` (schéma 1.97) et `LayersResolver` `#un-x-lu-sur-un-autre` ajoute la valeur de
l'autre mot-clef après la couche, un cran seulement. Mesure : [task-214](../../../../../docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#mesures).

<a id="la-disarm-value"></a>
**LE « *-X* » D'UN `[DISARM]` EST LA DISARM VALUE TOTALE DE LA SOURCE, RELUE À L'EXÉCUTION** (831.1.d.1, 831.2, 359.3.f.2,
task-223) : `DerivedAmount::ofKeywordValue(Disarm)`, sommé par `LayersResolver::disarmValueOf()` comme la 809.2 de
`[Deflect]` — imprimé (X omis = 1), effets à durée, accords continus dont la passive AMIE de `Clanging Sentry` ; l'accord
se somme par le mot-clef (`TriggeredKeyword::sumsItsGrants()`, `GrantableKeywords::carriesAValue()`). Mesure : [task-223](../../../../../docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md#mesures).

<a id="la-note-de-lobjet-montre"></a>
**« *EQUAL TO THAT UNIT'S MIGHT* », « *[PREDICT] EQUAL TO ITS POWER COST* » LISENT LA NOTE DE L'OBJET MONTRÉ** (832.1.d,
832.1.d.1, task-224 — `Primordial Roar`, `The Empyrean`) : `DerivedAmount::ofShownOffStat(rang, stat)`, relu sur la charge
utile (`EventFact::ShownOff`) et jamais sur l'objet, qui peut avoir changé ou quitté sa zone (832.1.c.4) ;
`DerivedStat::PowerCost` n'est lu que là. Le nombre d'un `[Predict]` dérivé se lit à l'arrêt (`EffectExecutor`
`#le-nombre-dun-arret`) : 0 n'ouvre aucune question (437.1.a). Mesure : [task-224](../../../../../docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md#mesures).

<a id="la-source-de-litem"></a>
**« *ABILITIES OF FRIENDLY GEAR DEAL 1 BONUS DAMAGE* » SE LIT SUR LA SOURCE DE L'ITEM AU DEAL** (713, 714, 363, 808.1.d.3,
task-228 — `Ziggs, Short-Fused`) : la troisième forme de `BonusDamageShape` (`#deux-cartes-deux-squelettes`) ;
`BonusDamage` `#la-source-de-litem` admet une capacité (jamais un sort, dont la carte est dans la zone de la Chain) dont
l'objet porte le type et est contrôlé par le contrôleur de la passive, un token mort lu par `ceasedTokens` (⚖️ n°1 en A :
le `[Deathknell]` d'un Bomb blesse de 3). Mesure : [task-228](../../../../../docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#mesures).
