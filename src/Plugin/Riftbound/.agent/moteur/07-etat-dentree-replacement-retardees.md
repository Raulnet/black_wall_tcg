# Moteur Riftbound — État d'entrée, Replacement de mort, capacités retardées

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 770 à 947 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="letat-dentree"></a>
**L'ÉTAT D'ENTRÉE D'UN OBJET A TROIS SOURCES ÉCRITES, ET UNE QUATRIÈME NOMMÉE** (359.2.c/d — une
Unit entre **épuisée**, un Non-Unit Gear entre **prêt**). Ce défaut se remplace, et ce qui le
remplace décide au seul instant de l'entrée :

| Ce qui écrit l'état | Règle | Qui décide |
|---|---|---|
| un **coût payé** à l'annonce — `[Accelerate]` | 805.6 | le joueur, en payant |
| l'**instruction** qui joue l'objet — « *Play a **ready** Sprite token* » | 184.1 | l'effet, sur son descripteur |
| le **texte de la carte qui entre**, ou une **passive amie** | 359.2.c remplacée, 363 | la carte, relue à chaque entrée |
| une **fenêtre** — « *Units you play this turn enter ready* » | 391.4 | la capacité RETARDÉE que le plateau porte (`#une-capacite-retardee`) |

**`EntryStateResolver` est le lecteur unique des deux sites**, et c'est la raison de la classe :
une carte entre par `PlayCard::enterTheBoard()` (359.2), un token par `CreateToken::forSeat()`
(184.1), et « *Your tokens enter ready* » (`Renata Glasc`) ne vise que le second quand « *Other
friendly units enter ready* » (`Magma Wurm`) ne vise que le premier. Le balayage **EST** la 740.1.a
— on ne visite que les objets du contrôleur de l'entrant — et il suit
`LayersResolver::boardObjectsOf()` mot pour mot.

**LA CONDITION D'ENTRÉE LIT DEUX POPULATIONS DE PLUS DEPUIS LA TASK-122** (⚖️ n°3, option A) — et
par le **même** `ExistenceConditionShape` que les trois autres familles, donc « ce que le Board sait
trancher » n'a toujours qu'une définition :

- un **TAG du corpus** (150.2) — « *I enter ready if you control another **Dragon*** » (`Direwing`).
  C'est la forme que la task-113 a écrite pour la population d'une passive, lue ici par
  {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation} sur la couche 0 : un tag
  dit QUOI chercher aussi bien qu'une classification, donc une population qui n'a qu'un tag est
  **bornée** et `TargetRequirement` cesse de lever ;
- un **Battlefield CONTRÔLÉ** (190.2) — « *If an opponent controls a battlefield, I enter ready* »
  (`Vayne, Hunter` ×3). Un Battlefield est une **case** du Board (141.1.a.1) et non un objet posé
  dessus, donc `BoardPopulation` ne le trouve jamais : ce qui répond est un prédicat à lui
  ({@see \App\Plugin\Riftbound\Game\Effect\Condition\OpponentControlsABattlefield}), et
  `null` n'y est **pas** un adversaire (190.2.b, « *Controlled by no one* »).

**Ce qui reste refusé porte son nom** : une population dans une **ZONE hors Board**
(`replacement:entered_board:condition:zone:trash`, `Shadow Assassin` — le Trash n'est pas le Board,
et une condition lue depuis la couche 0 ne peut pas dépendre du balayage de zone de
`RiftboundTargetView` sans en faire une seconde dérivation), un `sharesNameWithSource`, et les
quatre conditions que la 84 nommait déjà.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** : la condition d'un « *I enter ready if …* » est
relue à l'instant de l'entrée par les trois lecteurs de condition de la task-84, et une passive amie
n'est jamais posée en `ActiveEffect` — une source qui meurt cesse d'accorder sans qu'aucun chemin
n'ait à retirer quoi que ce soit (363, `CostModifier` `#derive-jamais-stocke`). Ce qui est écrit est
ce qui l'était déjà, `CardInstance::$exhausted`, et `setExhausted()` est appelé **une fois** parce
que la 805.6 dit « *does not enter exhausted **and then** become ready* ».

<a id="sous-un-niveau"></a>
**« *[LEVEL 11][>] YOUR UNITS ENTER READY* »** (824.1.b.1, 369.3, task-186 — `Wuju Master`) : la passive amie porte le
seuil d'XP en condition (`FriendlyEntryState` `#sous-un-niveau`), relue à chaque entrée sur le contrôleur de la source ;
le « *Your units have +1 [M]* » du même niveau est une `FriendlyGrant` sous ce seuil (`LevelAbility`
`#une-population-sous-un-niveau`). Mesure : [task-186](../../../../../docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md#mesures).

**UN DÉSACCORD ENTRE DEUX SOURCES LÈVE** plutôt que d'être tranché : ce serait la 370.2 et l'ordre
de la 478, où le contrôleur choisit. **Zéro occupant au corpus**, mesuré — deux tests le montent à
la main.

<a id="letat-dentree-dune-rune"></a>
**UNE RUNE CHANNELÉE A SON PROPRE ÉTAT D'ENTRÉE, et il ne passe par AUCUN des quatre ci-dessus**
(431.2, task-107) : « *Channel 1 rune **exhausted*** » est une stipulation du Game Effect, donc elle
voyage sur le PAS (`EffectStep::$entersExhausted`) au lieu d'être relue sur le plateau — la 431.2.a
fait de « prêt » le défaut, ce que la tâche de tour (316.2) channelle déjà. La clause « *a rune* »
que l'artefact écrit à côté n'est **pas** une cible : la 431.1 nomme elle-même l'objet de l'action
(« *Runes from the top of a player's Rune Deck* »), donc il n'y a rien à désigner. **Une seule Game
Action `Channel`** sert la tâche de tour et le handler d'effet, donc la phase ne gagne aucun pas
(ADR 0008) et les deux chemins ne peuvent pas diverger.

**Ce qui n'est pas un état d'entrée garde son refus, sous le nom de l'ÉVÉNEMENT qu'il regarde** :
`replacement` (32 cartes sous un mot) est devenu `replacement:{event}`, et une condition que la
task-84 ne sait pas lire laisse la carte refusée sous **le nom de la condition** et non sous
`replacement`. Les **vrais** Replacements de la 370 (« *would … instead* ») ont leur propre
lecteur depuis la task-120 (`#un-replacement-de-mort`), et ce qu'il ne lit pas est dehors, nommé.
Détail, somme close et remesures : [task-85](../../../../../docs/tasks/task-85-l-etat-d-entree.md#mesures).

<a id="le-manque-dun-channel"></a>
**« *IF YOU COULDN'T CHANNEL N RUNES THIS WAY, DRAW 1* » COMPARE LE DEMANDÉ AU FAIT** (431.3, 431.5,
task-150, ⚖️ n°6 option A — `Mobilize`, `Catalyst of Aeons`). Le nœud `shortfall` compile en DEUX
pas : le Channel, puis une `ShortfallInstruction` qui cite son rang et s'exécute si le Channel a
posé MOINS qu'il ne demandait (« *as many as possible* », 431.3). **Le nombre posé est TRANSITOIRE** :
il vit dans la boucle d'`EffectExecutor::execute()` (`#le-manque-est-transitoire`), mesuré à ce qui a
quitté les Rune Decks — rien ne suspend entre l'écrivain et le lecteur, le compilateur refusant qu'un
pas du `ifShort` pose une question, donc aucune reprise ne tombe entre eux et **aucun schéma ne
monte**. Un `shortfall` sur une autre action que le Channel est refusé par son nom
(`shortfall:action:{effet}`), zéro occupant. Somme close : [task-150](../../../../../docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md#mesures).

<a id="un-replacement-de-mort"></a>
**UNE MORT PEUT NE PAS AVOIR LIEU (370), ET LE POINT D'INTERCEPTION EST UNIQUE** (task-120).
`Kill::isReplaced()` `#linterception` est consulté par les **deux** causes de la 429.1.a — la Kill
Instruction et les Lethal Damage que le Cleanup constate (323.4, avant l'inventaire de la 808.1.d.2) —
parce qu'une unité tuée par un texte et une unité qu'un Combat emporte meurent du **même**
événement.

**Ce qu'il consulte est RELU et jamais posé** (⚖️ n°1, option A) : `DeathReplacements` balaie les
deux Boards comme `PermissionRestrictions` `#les-deux-boards`, lit la passive par `cardId` et rend
le **premier applicable** (370.2). Une source qui meurt cesse de remplacer sans qu'aucun chemin
n'ait à retirer quoi que ce soit (363), donc **aucun schéma ne monte** — et c'est aussi ce qui rend
vrai le « *The next time* » de `Zhonya's Hourglass`, dont le Replacement **tue sa propre source**.

**La 370.1.a.1 décide de ce qui NE PART PAS** : « *Modifying or replacing an event is the same as
modifying or replacing that Game Action* » — la mort n'a pas lieu, donc aucun `permanent_killed`
n'est crié pour l'objet visé, aucun Deathknell (808.1.d) et aucun « *when a friendly unit dies* ».
Ce qui crie est ce que le Replacement **fait**.

**Les six verbes sont exécutés par le point d'interception et non par `EffectExecutor`**
(`ReplacementVerb` `#pourquoi-pas-executableeffect`) : un Replacement n'a aucun Chain Item
(330.1), deux d'entre eux — `recall` (456-460) et `spend_buff` (702.2.b) — n'ont **aucun**
`ExecutableEffect`, et y passer aurait refermé le cycle `Kill` → `EffectExecutor` → `Kill`.
`Recall` est d'ailleurs écrit comme Game Action pour la première fois : le geste vivait deux fois
en ligne dans le Cleanup (323.6, 468.1.a.2) et n'avait pas de nom. **Ce n'est pas un Move** (458),
donc aucun `move_completed`, et il n'efface aucun dégât — une unité recallée sans « *heal it* »
meurt au passage suivant de la 322, ce que le corpus suppose.

<a id="le-replacement-retarde"></a>
**UN REPLACEMENT PEUT ÊTRE RETARDÉ (391.3), ET IL PASSE PAR LE MÊME POINT D'INTERCEPTION** : une entrée
de `delayedAbilities` que le sort a inscrite (« *The next time it dies this turn, recall it exhausted
instead* », `Highlander`, task-142) remplace la mort de l'objet qu'elle NOMME (359.3.e.14), `first`
quittant le plateau dès qu'elle a servi. **`Smite` en est le troisième occupant** (task-144, ⚖️ n°1
option A) : « *If it would die this turn, banish it instead* » arrivait en existence NIÉE, le même
nœud byte pour byte que le « *If this kills it* » de `Disintegrate`, et sa grammaire l'écrit
désormais en Replacement retardé (`SequenceEffectParser::splitIfItWouldDieThisTurn()`). Son verbe est
le **sixième** de `ReplacementVerb` — `banish` (428, la Game Action de la task-94) : ce n'est ni un
Kill ni une défausse (428.2.a), donc la mort remplacée ne crie aucun `permanent_killed` et la carte
ne passe pas par le Trash. `Unlicensed Armory` en est le quatrième occupant, OPTIONNEL
(`#le-replacement-optionnel`).

<a id="le-replacement-optionnel"></a>
**UN REPLACEMENT OPTIONNEL DE LA MORT EST UNE QUESTION À SON CONTRÔLEUR** (371.2, 371.2.a, 374, task-160 —
`The Boss` : « *you may pay [A] and exhaust me to spend its buff and recall it exhausted instead* »,
`Unlicensed Armory` : « *you may pay [Fury] to recall it exhausted instead* »). `DeathReplacement::$optionalCost`
et `DelayedInstruction::$replacementCost` portent un `ReplacementCost` (ressources du Rune Pool, épuisement de
la source), recompilé et jamais stocké ; `Kill::isReplaced()` lit la décision retenue, la consomme, paie et
applique, ou lève `ReplacementChoiceRequired` quand elle manque (`Kill` `#le-replacement-optionnel`). Décliner
laisse l'entrée retardée en place (371.2.b). « *ITS CONTROLLER may pay* » (`Altar of Blood`, 190.6.c) pose la
question au contrôleur de l'objet, qui paie de son pool (`DeathReplacement` `#son-controleur-choisit`), et
« *during combat* » est l'état de l'objet (740.2.c, `#en-combat`). **Plusieurs Replacements sur la même mort** (372, task-175) : le contrôleur de l'objet
choisit celui qui s'applique, par la MÊME question avec N réponses (`DeathReplacements`
`#lordre-des-remplacements`) — une candidate par Replacement (sa source, ou l'entrée retardée rendue en
face), `decline` quand tous sont optionnels ; un optionnel d'un autre siège n'est offert que seul (374). Sur deux
morts SIMULTANÉES, l'ordre des événements de la 373 n'est pas demandé : la première du ménage prend le Replacement.
Schémas 1.67 et 1.70 ([ADR 0102](../../../../../docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md)), [ADR 0098](../../../../../docs/adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md). Mesure : [task-160](../../../../../docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md#mesures).

<a id="une-capacite-retardee"></a>
**UNE CAPACITÉ RETARDÉE EST UNE CAPACITÉ SANS SOURCE, ET LE PLATEAU LA PORTE** (391, schéma 1.38,
[ADR 0051](../../../../../docs/adr/0051-schema-1-38-les-capacites-retardees.md)). Le sort qui l'a créée a fini
de résoudre et sa carte est au Trash, donc aucun balayage de plateau ne saurait dire qu'elle
attend : `Boardgame::$delayedAbilities` est le **quatrième** état stocké parce que rien ne le
redérive, après `pendingTriggers` (1.24), `activeEffects` (1.16) et `turnLedger` (1.35).

**Ce qui est stocké est une RECETTE, jamais un effet compilé** — l'adresse du nœud
(`EffectAddress`) plus le rang du pas qui l'a inscrite, l'effet se **rejouant** par
`RiftboundEffectCompiler::delayedAt()`. Une compilation reste une fonction pure de (`cardId`,
section, rang, choix figés), la stance des 1.31, 1.34 et 1.37.

**La 391 nomme TROIS sortes, le moteur en écrit DEUX.** La **passive** retardée (391.4) a **deux**
lecteurs et un seul porteur (⚖️ n°2 de la task-86) : l'**état d'entrée** au site de la 85
(`EntryStateResolver` `#la-fenetre`, « *Units you play this turn enter ready* ») et la **remise** au
site unique du Total Cost (`CostResolver` `#la-remise-dune-fenetre`, « *the next spell you play this
turn costs [5] less* »). Un `each` sert tant que la fenêtre dure, un `first` quitte le plateau dès
qu'il a servi — et la remise ne se consomme **que sur le chemin qui paie**, jamais dans l'offre, qui
chiffre sans jouer.

<a id="un-surcout-pour-le-tour"></a>
**UN SURCOÛT « *THIS TURN* » QU'UNE DÉCLENCHÉE POSE EST CETTE MÊME PASSIVE** (391.4, task-140) :
« *When you hold here, your non-token units cost [1] more to play this turn* » (`Vaults of Helia`)
écrit un `cost_modifier {matching_play_cost, duration: this_turn}` dans l'effet d'une déclenchée, et
le compilateur le **réécrit** en l'inscription qu'il décrit — `each`, la fenêtre du tour, la
population de son filtre (`RiftboundEffectCompiler` `#un-surcout-pour-le-tour`). La recette est
l'adresse de ce nœud, donc **aucun schéma ne monte**, et le surcoût entre au site unique par
`#la-remise-dune-fenetre` comme une remise. « *non-token* » y est la seule négation lue (185.2.a —
un token se joue comme la carte de son type, 350.2), portée par `DelayedInstruction::$excludesTokens`.
Une durée écrite sur une PASSIVE reste refusée par son nom (`static:cost_modifier:duration`).

<a id="un-declencheur-retarde"></a>
**Le DÉCLENCHEUR retardé (391.2) pose un Chain Item SANS source** (schéma 1.39,
[ADR 0054](../../../../../docs/adr/0054-schema-1-39-un-chain-item-sans-source.md)), et c'est la 393 qui l'écrit
en toutes lettres — « *regardless of whether the source of the Delayed Ability is still on the board
or not* ». `ChainItem::$instanceId` et `PendingTrigger::$instanceId` sont donc **nullables pour ce
seul cas**, et ce que l'item porte à la place est la **recette** de l'entrée, recopiée champ par
champ : un renvoi vers `delayedAbilities` aurait cité un disparu, une entrée `first` quittant le
plateau dès qu'elle a servi.

**L'aiguillage est écrit UNE fois** — `ChainItem::effectAddress()` `#ladresse` plus
`RiftboundEffectCompiler::compileAt()` —, là où six appelants recopiaient
`findCard($item->instanceId)->cardId` avant de recompiler. Là où une capacité retardée **ne peut
pas** arriver, `ChainItem::sourceInstanceId()` **lève** : ce qui l'en tient à l'écart est le refus
`delayed:applied:suspends:{effet}`, un arrêt de résolution étant clefé par l'instance de l'item
suspendu (420.3).

<a id="la-cible-dune-retardee"></a>
**ET SON ÉTAPE 2 CIBLE SANS SOURCE** (355.5.b, 393, schéma 1.56,
[ADR 0079](../../../../../docs/adr/0079-schema-1-56-la-cible-dune-capacite-retardee.md)). Le refus
ci-dessus parle d'un arrêt de **résolution** ; une retardée qui DÉSIGNE pose sa question plus tôt,
à la finalisation — `Targon's Peak` (« *ready 2 runes at the end of this turn* ») demande ses deux
runes à l'étape 2. La frame de cet arrêt-là, et d'aucun autre, porte un `instanceId` **NUL** : l'item
se retrouve par sa recette, `Chain::oldestPending()` le rend sans instance, et l'énumérateur lit la
contrainte par `ChainItem::effectAddress()` `#ladresse`. La clef est **toujours écrite**, `null`
compris, et la relecture **lève** sur un `null` posé sur un autre arrêt ou devant un item Pending
qui a une source. Les dix autres lecteurs de la frame passent par
`SuspendedResolution::sourceInstanceId()`, le jumeau de `ChainItem` `#la-source-garantie`. Mesuré :
`Jinx Champion Deck Origin` / `Lee Sin Champion Deck` levait la 393 à la graine 3
([task-147](../../../../../docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md#mesures)).

**`delayed` et `delayed_ability` sont UNE forme**, tranché par la règle : la 391.2 nomme deux
**écritures** du même fait — « *describing a specific time of the turn* » (`Targon's Peak`, une
capacité `triggered` nichée) et « *structuring a Triggered Ability with a specific frame of time as
a restriction* » (`Deadly Flourish`). Une écriture nichée n'a ni `scope`, ni `quantifier`, ni
`boundTo` : la fenêtre se **dérive** de l'événement surveillé, le quantificateur est `first`, et
rien n'est lié — ces capacités surveillent une **phase**.

**Aucun genre d'attente de plus** : un item retardé se range par `order_triggers` (383.3.d) comme
n'importe quelle déclenchée, et `RiftboundOrderTriggersActions` n'a pas bougé d'une ligne.

**La fenêtre tombe au 3d (317.2.c)**, avec les effets « *this turn* » et le Stun : le règlement met
les trois gestes au même pas et ce sont trois mécaniques distinctes. `DelayedWindow` porte une
**seconde** valeur depuis la task-90 — `until_next_main_phase` (391.2, « *at the start of your next
Main Phase* »), la seule fenêtre du corpus qui traverse un tour —, donc
`Boardgame::expireDelayedAbilities()` a gagné son filtre : la tautologie qu'une énumération d'une
seule valeur produisait a cessé exactement quand la task-86 l'annonçait.

**Ce qui reste refusé porte son nom** : le **Replacement** retardé n'en fait plus partie — la
grammaire enregistre le « *instead* » depuis le schéma 2.158
([ADR 0053](../../../../../docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md)) et le point
d'interception le lit (`#le-replacement-retarde`) ; un fait **sans émetteur**
(`delayed:trigger:deal_damage`, 1 carte, la stance de la task-87) ; une charge utile qu'aucun
lecteur ne sait exécuter (`delayed:applied:{forme}`, 5 cartes) ; un sujet niché
(`delayed:nested:subject`, 1) ; une fenêtre **non dite** (`delayed:scope:none`).

**⚠️ AUCUNE PARTIE DU CORPUS N'EN POSE UN**, et c'est mesuré : les deux cartes exécutables
(`Deadly Flourish`, `Grim Resolve`) ne figurent dans aucune des 37 listes, et les six retardées que
des listes portent restent toutes refusées. Somme close, refus carte par carte et remesures CPU :
[task-90](../../../../../docs/tasks/task-90-le-declencheur-retarde.md#mesures) ; la livraison de la passive :
[task-86](../../../../../docs/tasks/task-86-les-capacites-retardees.md#mesures).

<a id="prevenir"></a>
**PRÉVENIR DES DÉGÂTS : UN PREVENT VALUE QUI SE CONSOMME, ET UNE FENÊTRE PAR CATÉGORIE** (438, task-151,
⚖️ n°4 option A, schéma **1.62**, [ADR 0093](../../../../../docs/adr/0093-schema-1-62-le-prevent-value.md)).
`Ki Barrier` pose un `ActiveEffect` `prevent` (la valeur RESTANTE) ; `Game/Damage/DamagePrevention` le
consomme aux trois sites qui marquent des dégâts — un Deal, une répartition, le combat (438.5) —, Bonus
compris (438.1.a.1), et le létal d'une assignation de combat le compte (438.5.a). `Unyielding Spirit`
(« *all spell and ability damage this turn* ») est une passive RETARDÉE `each` / `ThisTurn`, lue au même
site pour les seuls dégâts de sort ou de capacité (418.6) — aucun schéma. Somme close et remesures :
[task-151](../../../../../docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md#mesures).

<a id="une-retardee-qui-ecoute-les-degats"></a>
**UNE RETARDÉE QUI ÉCOUTE LES DÉGÂTS** (418, 391.2, task-157 — `Imperial Decree` : « *When any unit takes
damage this turn, kill it* »). `deal_damage` est crié aux trois sites où un dégât se marque, après le
marquage et pour un dégât non nul (418.1.e.1 — `GameEvent` `#des-degats-infliges`, schéma 1.65) ; une
retardée qui décrit une population sans viser d'objet porte l'objet qui l'a fait partir, et « *it* » le
nomme (`RiftboundTriggerDetector::delayedFirings()`, 383.4.a).

<a id="legalite-remplacee"></a>
**L'ÉGALITÉ D'UN COMBAT, REMPLACÉE** (740.3.a, 468.1.a.2, 370.1.b, task-157 — `Symbol of the Solari`).
Une égalité est la présence des deux camps au 3d du Combat Cleanup, donc « *recall ALL units instead* »
remplace le rappel des Attackers par celui de toutes les unités de ce Battlefield, chacune à sa Base
(457) — lu par `CombatTieReplacementShape`, appliqué par `Cleanup` `#legalite-remplacee`, aucun état
stocké. « *ALL units* » est lu comme celles du Battlefield du Combat (écart nommé). Mesure : [task-157](../../../../../docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md#mesures).

<a id="sauf-si"></a>
**« *[LEGION] — KILL IT NOW INSTEAD* » : LA RETARDÉE PORTE LA CONDITION QUI LA REMPLACE** (812.1.b.1,
727.1.b.2, 391.2, task-158 — `Noxian Guillotine`). Le `[Text]` d'une Dependent Ability de sort remplace
la dernière instruction (`LegionAbility` `#kill-it-now-instead`) ; une inscription retardée ne vivant
dans aucune branche, le `[Text]` devient une instruction conditionnelle à côté d'elle, et elle porte la
même condition en « *sauf si* » (`DelayedInstruction::$unless`). Sans Legion, « *the next time it takes
damage this turn* » part une fois (`quantifier: first`, `GameEvent::DamageDealt`). Mesure :
[task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures).

<a id="ce-combat"></a>
**UN EFFET « *THIS COMBAT* » EXPIRE À LA FIN DU COMBAT** (468.7.c, 814.2, task-159 — `Fortified Position` :
« *It gains [Shield 2] this combat* », et `Fiora, Peerless`). `EffectDuration::ThisCombat` (schéma 1.66,
ADR 0097) est retirée en un geste par `CombatProcess::resolveCombat()` après que les désignations
tombent, par le même `expireActiveEffects()` que la 3d du Cleanup de fin de tour. Le Shield accordé se
somme à celui de l'unité (814.2). Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="le-replacement-dun-reveal"></a>
**« *IF YOU WOULD REVEAL CARDS FROM A DECK, LOOK AT THE TOP CARD FIRST …* » PASSE PAR UN PASSAGE OBLIGÉ** (369.1,
370.1.b, 370.1.c, 370.2, 425.1.a.2, task-189 — `Void Hatchling`). Toute révélation depuis un deck traverse
`RevealFromDeck` (`#le-passage-oblige`), qui demande la source dont le regard précède (`#regarder-dabord`) et LÈVE sur
un site qui ne l'a pas demandé. Le site s'arrête AVANT de lire ses cartes sous l'arrêt `predict` (`PlayCard`
`#regarder-avant-de-reveler`), marqué par item et par rang (schéma 1.78, `LookBeforeReveal` `#les-marques`,
[ADR 0112](../../../../../docs/adr/0112-schema-1-78-le-regard-avant-de-reveler.md)), et reprend au même site
(`#apres-le-regard`). Deux sources, deux regards, aucune question d'ordre (un seul contrôleur). Un lot déjà REGARDÉ garde
la carte recyclée « *among them* » (`#le-lot-regarde`). Mesure : [task-189](../../../../../docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md#mesures).

<a id="jouer-sans-lenergie"></a>
**« *YOU MAY PLAY A GEAR … FROM HAND THIS TURN, IGNORING ITS ENERGY COST* » EST UNE PERMISSION DE COÛT DU TOUR** (356.1.b.2,
391.4, 420.1.a, task-166 — `Jayce, Man of Progress`). `DelayedInstruction::$waivesEnergyCost` + `$applies` (le type et le
coût imprimé, 206) ; `CostResolver` met l'Énergie de BASE à zéro pour une carte admise jouée depuis la main (la Power
reste due, un surcoût s'ajoute encore) et la consomme au paiement (`first`). **Écart nommé** : la première carte admise
jouée de la main la consomme.

<a id="un-repeat-a-son-cout"></a>
**« *GIVE THE NEXT SPELL YOU PLAY THIS TURN [REPEAT] EQUAL TO ITS COST* » EST UN `[REPEAT]` OFFERT À L'OFFRE** (820.1.c,
820.1.d, 206, 391.4, task-166 — `Temporal Portal`, ⚖️ n°1 en A ; `The Academy`). `DelayedInstruction::$grantsRepeatAtItsCost` ;
`CostResolver::grantedRepeatCost()` rend le coût imprimé de la carte admise, que l'offre lit à côté du `[Repeat]` imprimé ;
déclarer la répétition déroule l'effet par la concaténation de la task-82 ; le prochain sort joué consomme l'entrée.
**Écart nommé** : une carte qui imprime déjà un `[Repeat]` ne reçoit pas le second (820.1.c.2 — l'offre n'énumère
qu'une instance). Mesure : [task-166](../../../../../docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="dans-ta-base"></a>
**« *I ENTER READY IF YOU HAVE TWO OR MORE OTHER UNITS IN YOUR BASE* » : UNE PRÉSENCE BORNÉE À LA BASE** (369.3,
141.1.a.1, 740.1.a, task-169 — `Xin Zhao, Vigilant`). `ExistenceConditionShape` `#dans-ta-base` lit la zone `base`
(`owner: controller`) en `TargetRequirement::$atBase` / `$baseOwner`, et `BoardPopulation` ne balaie alors que la Base
du siège qui pose la question ; « *other* » exclut l'objet qui entre. La condition se lit au moment où il entre. Mesure :
[task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="moins-de-might-que-moi"></a>
**« *IF ANOTHER UNIT YOU CONTROL HERE WOULD DIE, IF IT HAS LESS MIGHT THAN ME, INSTEAD …* » : UN REMPLACEMENT DE MORT
CONDITIONNEL** (370.1.c, 370.4, 359.3.f.1, task-169 — `Soraka, Wanderer` ×3). `DeathReplacement::$belowSourceMight` :
`DeathReplacements::reaches()` compare les deux Might COURANTES avant l'événement, strictement ; « *here* » est
`atSourceLocation`, que la grammaire perdait et écrit désormais. Deux écarts nommés : la 370.4 (le remplacement d'une
source qui meurt EN MÊME TEMPS) et la séquence unique de la 373.2 ne sont pas tenues — le point d'interception voit une
mort à la fois, et une source déjà partie n'est plus balayée. Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-it-nu"></a>
**« *WHEN A FRIENDLY UNIT IS PLAYED THIS TURN, BUFF IT* » : L'ANTÉCÉDENT NU D'UN DÉCLENCHEUR RETARDÉ** (391.2, 359.3.f.3,
420.4.a, task-169 — `Rally the Troops`, `Nami, Headstrong` en avance). La grammaire écrit `{role: event_param}` sans
`eventParam` ; le compilateur le lit comme l'objet du fait (`RiftboundEffectCompiler` `#le-it-nu`), celui que
l'entrée a admis et que l'item porte. Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-prochain-degat"></a>
**« *THE NEXT TIME THAT UNIT WOULD BE DEALT DAMAGE THIS TURN, PREVENT IT* » EST UN REPLACEMENT RETARDÉ** (438.7, 438.1.b.2,
438.1.b.1.b, 438.5.b, task-170 — `Counter Strike`). Une entrée retardée `first` / `this_turn` surveille l'unité ; sa
charge utile est une Prevent Value, entière ou All (`DelayedInstruction` `#prevenir-le-prochain-degat`). Le premier
dégât la consomme, quelle que soit sa quantité ; une valeur All rend aucune assignation de Combat létale
(`DamagePrevention` `#le-prochain-degat`). Aucun schéma : l'entrée existe depuis la 1.38. Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="doubler-les-degats"></a>
**« *DOUBLE ALL DAMAGE THAT WOULD BE DEALT TO IT THIS TURN* » EST UN REPLACEMENT DE DÉGÂTS** (369.1, 370.1.b, 370.2, 372,
467.2.c.4.a, 467.2.c.5, task-193 — `Lotus Trap`). Un `ActiveEffect` `double_damage` pour le tour (`ModifierOperation`
`#double-damage`, schéma 1.85, [ADR 0121](../../../../../docs/adr/0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md)), jamais consommé, lu au site du Prevent : chaque entrée double ce qui
passe, deux entrées font quatre (`DamagePrevention` `#doubler`). Le Prevent s'applique d'ABORD, le doublement ensuite —
l'ordre que la 372 laisse au contrôleur de l'unité n'est pas demandé, c'est celui qui rend le moins de dégâts. Une
assignation de Combat assigne la Prevent Value plus de quoi atteindre le létal une fois doublé (`CombatProcess`
`#le-letal-assigne`). Mesure : [task-193](../../../../../docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md#mesures).

<a id="tout-degat-de-son-controleur"></a>
**« *ANY AMOUNT OF YOUR DAMAGE IS ENOUGH TO KILL ENEMY UNITS* » LIT QUI A MARQUÉ LES DÉGÂTS** (142.4.b, 142.4.c, 323.4,
467.2.c.5, task-193 — `Elder Dragon`). Chaque dégât marqué note le siège qui l'inflige (`CardInstance` `#marque-par`,
schéma 1.85) : le contrôleur de l'item pour un sort ou une capacité, le siège qui assigne pour un Combat. Une passive du
Board le relit (`LethalDamageOverrideShape`, `PrintedCharacteristics` `#tout-degat-de-son-controleur`) aux trois sites du
létal — `LethalDamage` pour la 142.4.b et la 323.4, l'assignation de Combat pour la 467.2.c.5 (`UnitMight`
`#tout-degat-suffit`) : un dégât de son contrôleur sur une unité ennemie suffit, tant que la source est sur le Board.
Mesure : [task-193](../../../../../docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md#mesures).

<a id="un-fait-du-tour-a-lentree"></a>
**L'ÉTAT D'ENTRÉE LIT UN FAIT DU TOUR ET UN SEUIL D'XP** (369.3, 370.3, 824.1.b.1, task-179) : « *If a unit died this
turn, I enter ready* » (`Towering Pairofant`) par le lecteur de la 151 (`EventOccurredConditionShape`), « *[Level 3][>]
… enter ready* » (`Scorchclaw`) par le lecteur unique des seuils d'XP (`XpConditionShape`), tous deux relus à l'instant
de l'entrée (`EntryStateShape` `#un-fait-du-tour`, `#un-seuil-dxp`). Une PHASE (« *during your Beginning Phase* »,
`Shadow Watcher`) se lit au registre, qui note la phase de chaque fait (schéma 1.77, `TurnLedger` `#la-phase-dun-fait`,
[ADR 0111](../../../../../docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md)). Mesures :
[task-179](../../../../../docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md#mesures), [task-180](../../../../../docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md#mesures).

<a id="un-niveau-gagne-une-capacite"></a>
**UN `[Level N]` GAGNE UNE CAPACITÉ ENTIÈRE, PAS SEULEMENT UNE MIGHT** (824.1.b.1, 824.1.c, task-180, ⚖️ n°1 en A) :
sur un SORT, le `[Text]` rejoint l'effet (`LevelAbility` `#un-sort-lit-son-niveau`) — un « *instead* » fusionne le
nombre du pas d'avant, lu à la résolution ; une instruction neuve est GARDÉE par le seuil (`EffectStep`
`#garde-par-un-seuil`), sa cible demandée seulement s'il tient au choix et le pas ignoré s'il ne tient plus. Une
déclenchée porte le seuil sur son oreille (383.2.c.1, `TriggerListener` `#le-seuil-dun-niveau`) ; un `[Add]` est servi
par `add:` sous le seuil (`RiftboundActivatedAdds` `#un-add-de-niveau`). Un Replacement d'entrée sous niveau s'écrit
comme celui de `Scorchclaw` (task-184, `Bandle Soldier`) ; une population `each` garde son refus
(`static:level:target:each`). Mesure : [task-180](../../../../../docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md#mesures).

<a id="le-lieu-ajoute"></a>
**« *AS YOU PLAY ME, ADD THE BARON PIT … IF YOU DO, I ENTER THERE* » REMPLACE LA LOCATION D'ENTRÉE** (187.9, 369.3,
190.2.b, task-184 — `Baron Nashor`, schéma 1.81, [ADR 0116](../../../../../docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md)) :
la grammaire l'écrit en Replacement d'entrée (`entered_board`), `EntryLocationTokenShape` en tire le nom du jeton que
l'identité des jetons résout (`unl-t01`), et `PlayCard` `#le-lieu-ajoute` AJOUTE le Battlefield-jeton — sans contrôleur,
possédé par le siège qui le crée — puis y fait entrer l'unité au lieu de la Location choisie ; Contested s'applique comme
partout (190.3.a.1). « *If you do* » est lu à la lettre : un jeton déjà sur le Board n'est pas rajouté et l'unité entre où
elle a été jouée (`#si-tu-le-fais`). Mesure : [task-184](../../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#mesures).

<a id="la-capacite-liee"></a>
**UNE DELAYED LINKED ABILITY EST INSCRITE PAR SA GÉNÉRATRICE** (391.5, 391.5.a, 391.5.c.1, task-185 — `Ashe, Focused`,
schéma 1.82, [ADR 0117](../../../../../docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md)) : la seconde capacité que la grammaire écrit avec `linkedTo` devient un pas `delayed` appendu à la
génératrice (`RiftboundEffectCompiler` `#la-capacite-liee`) — la fenêtre dure tant que l'objet reste banni (`DelayedWindow`
`#tant-quelle-reste-bannie`), le fait est celui d'un adversaire (`DelayedInstruction` `#par-un-adversaire`), et l'objet
rentre en main depuis le Bannissement. La capacité liée elle-même n'écoute rien (`inscribed`). Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="le-prevent-permanent"></a>
**« *WHILE YOU CONTROL 7 OR MORE RUNES, PREVENT ALL DAMAGE THAT ENEMY SPELLS AND ABILITIES WOULD DEAL TO ME* » EST UN
PREVENT PERMANENT** (438.1.b, 438.1.b.1.b, 438.4, 364.3.a, 418.6, task-194 — `Esteemed Hierophant`). Aucune entrée n'est
posée ni consommée : la passive de l'unité blessée est relue à chaque dégât (`SpellDamagePreventionShape`,
`PrintedCharacteristics` `#le-prevent-permanent-imprime`), et rien ne passe quand le dégât vient d'un sort ou d'une
capacité qu'un ADVERSAIRE contrôle et que la condition tient à cet instant (`DamagePrevention` `#le-prevent-permanent`).
Le Combat passe (418.6). Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="ton-trash-a-lentree"></a>
**« *I ENTER READY IF YOU HAVE A CARD WITH MY NAME IN YOUR TRASH* » EST UNE PRÉSENCE AU TRASH** (369.3, 370.3, 108.2.d,
132.1, task-194 — `Shadow Assassin`). Le Replacement d'entrée lit une existence dans le Trash du contrôleur
(`ExistenceConditionShape` `#ton-trash`), comparée par NOM imprimé (`TargetRequirement` `#du-nom-de-la-source`). Mesure :
[task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="ignorer-un-mot-clef-a-lassignation"></a>
**« *YOU IGNORE [TANK] WHILE ASSIGNING COMBAT DAMAGE HERE* » RETIRE UNE CONTRAINTE D'ASSIGNATION** (815.1.b, 815.1.c,
826.4, 467.2.c.6, task-194 — `Dune Surfer`). Écrite pour tout mot-clef d'assignation (Tank, Backline,
`IgnoreAssignmentKeywordShape`), relue à chaque assignation pour le siège qui assigne et le Battlefield du Combat
(`LayersResolver` `#ignorer-a-lassignation`) ; « *here* » est porté par la grammaire depuis CardAst 2.172
([ADR 0122](../../../../../docs/adr/0122-schema-cardast-2-172-la-portee-dun-mot-clef-ignore.md)). `[Deflect]` (`Heisho`,
`Decree of Insight`) n'est pas de cette famille et garde son refus. Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="la-remise-jusqua-son-usage"></a>
**« *YOUR NEXT CARD COSTS [2][A][A] LESS* » DURE JUSQU'À SON USAGE** (391.4, 420, 383.2.a.1, task-195 — `Astral
Heron`). Une remise retardée sans borne de temps a sa fenêtre, `until_consumed` (`DelayedWindow` `#jusqua-son-usage`,
schéma 1.86, [ADR 0123](../../../../../docs/adr/0123-schema-1-86-la-remise-jusqua-son-usage.md)) : la 317.2.c ne la ferme pas, la carte qu'elle remise la consomme. « *your next card* » se lit sur
les cartes qui se jouent (unité, gear, sort), et la condition de source de tête est relevée dans la Trigger Condition
(`TriggerEventConditionShape` `#letat-de-la-source`). Mesure : [task-195](../../../../../docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md#mesures).

<a id="une-procedure-remplacee"></a>
**UNE PASSIVE DU BOARD PEUT REMPLACER UNE PROCÉDURE DU JEU** (369.1, 370.1.b, 315.3.b, 470.1, 473.2, 115.1.c,
task-195 — `Sandstone Chimera`, `Otterpus`). `ProcedureReplacement` (`#une-procedure-remplacee`) porte la procédure
(`ReplacedProcedure` : la tâche de la Channel Phase, le Score d'un Conquer ou d'un Hold), un nombre, la condition de la
source et le tour du joueur qui accomplit ; `ProcedureReplacements` la relit au site — `RiftboundTurnEngine` (le nombre
de runes, la 487.7 ajoutée après), `ScoreHolds` et `CombatProcess` (le point devient une pioche, posée seulement à un
point qui serait scoré). Lue pour CHAQUE joueur, quel que soit le contrôleur de la source. Ce qui est remplacé est
le GAIN du point (470.2, 473.1) et jamais le Scoring (470.1 : « *a distinct process* ») : le Hold et le Conquer ont
lieu et crient, donc « *when you hold* » part quand même ([task-225](../../../../../docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#t5-scorer)). Mesure : [task-195](../../../../../docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md#mesures).

<a id="channeler-plus"></a>
**« *IF YOU WOULD CHANNEL RUNES, CHANNEL THAT MANY RUNES PLUS 1 EXHAUSTED RUNE INSTEAD* » REMPLACE TOUT CHANNEL DE SON
CONTRÔLEUR** (431, 431.2, 431.3, 431.4.a, 431.4.b, 370.1.b, 370.1.c, 370.2 — `Seraphic Wyvern`) : `ReplacedProcedure::Channel`,
montant N, `controllerOnly` ; la Channel Phase et un effet traversent le même point, `Channel::forSeat()`
(`#le-point-dinterception`), qui channele `count + N` runes et met les N DERNIÈRES du lot effectivement channelé épuisées
— au Rune Deck court, la dernière rune est l'épuisée (⚖️ n°3 en A). Sandstone Chimera s'applique d'abord à la Channel
Phase (`ProcedureReplacements` `#channeler-moins`), puis la Wyvern ajoute : un ordre que la 372.1 laisse au joueur, fixé
et nommé (`#channeler-plus`). Mesure : [task-232](../../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232).

<a id="sauter-la-pioche"></a>
**« *SKIP YOUR DRAW PHASE* » EST UNE PROCÉDURE REMPLACÉE PAR RIEN** (444.1, 444.2, 444.2.a, 315.4.b, task-202 —
`Endless Riches`). `ReplacedProcedure::DrawPhase`, montant 0, `controllerOnly` (« *YOUR* ») : `ProcedureReplacementShape`
lit un `replacement` sur `draw_phase_started` du contrôleur vers `no_effect` (une ligne par procédure sautable),
`ProcedureReplacements::skipsDrawPhase()` le relit à la tâche, et `RiftboundTurnEngine` `#la-pioche-sautee` n'accomplit
pas la 315.4.b — ni pioche, ni Burn Out, rien de crié ; la tâche reste dans la file. Mesure : [task-202](../../../../docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md#mesures).

<a id="le-trash-remplace"></a>
**« *IF A CARD WOULD GO TO YOUR TRASH …, BANISH IT INSTEAD* » SE LIT AU POINT DE PASSAGE DE TOUTE ARRIVÉE AU TRASH**
(369.1, 370.1.b, 370.1.c, 370.4, 428.3, 127.1, task-202 — `Endless Riches`). Les six sites qui posent une carte au
Trash (`Discard`, `Kill`, `Burn`, `PlaceInZone`, `LeaveChain`, le retrait des cartes cachées du `Cleanup`) passent
par `ZoneTransfer::into()` (`#vers-le-trash`) ; `TrashReplacement` (les origines écartées : « *other than your Main
Deck* ») y est relu sur les objets du Board que le PROPRIÉTAIRE de la carte contrôle, la source comprise quand elle
part elle-même (370.4). La carte va au Bannissement, le Bannissement est crié et noté par la source (428.3) ;
`left_board` reste crié, aucune entrée au Trash. Un appelant qui passe un autre Trash que celui du propriétaire LÈVE,
et `ZoneTransferTest` tient le `grep` des sites. Mesure : [task-202](../../../../docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md#mesures).

<a id="une-condition-niee"></a>
**« *IF YOUR SCORE IS NOT WITHIN 3 POINTS OF THE VICTORY SCORE, I ENTER READY* » EST UNE CONDITION NIÉE** (369.3, 194.3, 485.3,
task-197 — `Corrupted Dragon`). `EntryStateShape` `#une-condition-niee` lit un `logical: not` à un membre par le lecteur
de sa nature, puis l'enveloppe dans `Not` ; relue à l'instant de l'entrée. Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="remplacer-ce-qui-me-choisit"></a>
**« *IF A SPELL OR ABILITY THAT CHOOSES ME WOULD STUN ME, GIVE ME -[M], OR RETURN ME TO HAND, GIVE ME +3 [M] INSTEAD* »
EST UN REPLACEMENT D'INSTRUCTION** (369.1, 370.1.b, 370.1.c, 355.9, 828.1.c, task-197 — `Gangplank, Naval`).
`ChosenReplacement` (lu par `ChosenReplacementShape`, servi par `PrintedCharacteristics::chosenReplacements()`) nomme les
instructions qualifiantes (`ChosenInstruction`) et le `+N [M]` posé à la place ; `EffectExecutor`
`#remplacer-ce-qui-me-choisit` l'applique avant l'instruction, quand l'objet figure parmi les désignations de l'item et
que la Dependent Ability est active. Une population (`each`) ne choisit pas : rien n'est remplacé. Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="une-population-sous-lenveloppe"></a>
**« *[EMPOWERED][>] YOUR UNITS THAT ARE [EMPOWERED] HAVE +2 [M]* » EST UNE PASSIVE AMIE SOUS L'ENVELOPPE** (828.1.b.1, 363,
task-199 — `Aurok General`). Un `[Text]` qui vise une population se lit par `PassiveAbility::friendlyGrantsIn()`, la
condition `is_empowered` de la source relue à chaque calcul (`EmpoweredAbility` `#une-population-sous-lenveloppe`) ; les
deux populations de `Mel` ont leurs lecteurs (`#deux-populations-sous-lenveloppe`).
Mesure : [task-199](../../../../../docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md#mesures).

<a id="une-activee-sous-lenveloppe"></a>
**« *[EMPOWERED][>] [1], [E]: READY 2 GEAR* » EST UNE ACTIVÉE QUI N'EXISTE QUE SOUS L'ENVELOPPE** (828.1.b.1, 828.1.c,
task-200 — `Defender of Tomorrow`). `EmpoweredAbility::activatedIn()` la reconnaît, `RiftboundEffectCompiler::
empoweredActivations()` l'adresse par le rang de sa Dependent Ability, et l'offre ne la lit que sur une source Empowered
— ni offerte ni grisée autrement. Mesure : [task-200](../../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#mesures).

<a id="deux-populations-sous-lenveloppe"></a>
**« *IF A SPELL OR ABILITY YOU CONTROL WOULD GIVE -[M] TO A UNIT IT CHOOSES, IT GIVES AN ADDITIONAL -1 [M]* » EST UN
REPLACEMENT D'INSTRUCTION SOUS L'ENVELOPPE** (370.1.b, 355.9, 372, 828.1.b.1, task-207 — `Mel, Newly Awakened`).
`EmpoweredAbility::readsPopulations()` lit un `[Text]` fait de restrictions de population et d'amplificateurs
(`MightReductionAmplifierShape`) ; l'amplificateur est relu en UN site, là où l'exécuteur arrête le montant d'un
modificateur de Might négatif posé sur une unité que l'item a choisie (`EffectExecutor` `#amplifier-un-moins`), pour
chaque source Empowered que le contrôleur de l'item contrôle — deux `Mel` font -2 → -4, et l'ordre de la 372 ne change
pas une somme (`MightReductionAmplification` `#deux-sources-deux-remplacements`). L'interdiction de contre est
`#ne-pas-etre-contre` (13). Mesure : [task-207](../../../../../docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md#mesures).

<a id="la-creation-dun-jeton-remplacee"></a>
**« *ONCE EACH TURN, IF YOU WOULD PLAY A TOKEN UNIT WHILE I'M AT A BATTLEFIELD, YOU MAY PLAY THAT TOKEN AND AN ADDITIONAL
COPY OF IT INSTEAD* » EST LA SECONDE SORTE DE QUESTION DE REPLACEMENT** (370.1.c, 371.1, 371.2.a, 371.2.b, 374, task-209
— `Zilean, Time Mage`). Le site est la création d'un jeton par un effet (`CreateToken::create()`
`#le-site-de-creation`) : la décision est lue AVANT l'événement sous l'identifiant que le jeton recevra, et sans
décision le pas s'arrête et sera rejoué (`ReplacementChoices` `#rejouer-le-pas`) — la mécanique de la mort, avec
`ReplacementSite::TokenCreation` (`#deux-sites`, schéma 1.94, ADR 0136). Appliquer pose le jeton et ses copies à la même
case et s'inscrit au registre du tour (371.1) ; décliner n'use pas la limite (371.2.b). La question ne sert aucun coût
(`RiftboundReplacementChoice` `#la-creation-dun-jeton`), et la politique CPU est `applies_token_copies`
(`Game/Decision/Replacement/`, un aveu). Une seule source s'applique par création (370.2).
Mesure : [task-209](../../../../../docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md#mesures).

<a id="le-retarde-qui-sarrete"></a>
**UNE CAPACITÉ RETARDÉE A UNE IDENTITÉ, ET ELLE S'ARRÊTE SUR SON « *YOU MAY* »** (391.2, 393, 383.3.a.3, 359.3.f.3.a,
359.3.f.3.b, task-209 — `Iascylla` : « *When I hold, at the start of your next Main Phase, you may move an enemy unit to
this battlefield* »). L'entrée qui la fait partir la nomme (`ChainItem` `#lidentite-dun-retarde`, schéma 1.94), donc sa
cible à l'étape 2 et son « *you may* » en résolution sont deux arrêts qui nomment le même item
(`ChainItem::waitingKey()`). Le lieu que l'effet nommera est NOTÉ à l'inscription (`DelayedAbility` `#le-lieu-note`) :
celui du fait générateur — le Hold porte son lieu (`EventFact::At`) — ou celui de la source à la création, et
`EffectExecutor` `#le-lieu-dun-retarde` le lit quand la source manque. Un « *you may* » NU et une porte de coût passent ;
les autres arrêts (une main, le dessus du deck, une case, un jeu) restent refusés par leur nom
(`RiftboundEffectCompiler` `#une-retardee-ne-suspend-pas`), sans occupant.
Mesure : [task-209](../../../../../docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md#mesures).

<a id="la-question-a-lentree"></a>
**« *YOU MAY HAVE ME ENTER READY. IF YOU DO, I CAN'T MOVE THIS TURN* » EST LA TROISIÈME SORTE DE QUESTION DE
REPLACEMENT** (369.3, 371.2, 374, task-210 — `Entrenched Boar`). Le site est l'entrée sur le Board (`ReplacementSite::BoardEntry`,
schéma 1.95, ADR 0137) : la décision est lue avant l'événement sous l'instance qui entre, sans décision l'acte s'arrête et
se rejoue (`EntryStateResolver` `#la-question-a-lentree`) ; appliquer fait entrer prête et pose « *can't move this turn* »
(`EntryState` `#si-vous-le-faites`). Aucun coût (`servesNoCost()`), et la politique CPU est `applies_optional_entry_state`
(`Game/Decision/Replacement/`, un aveu). Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="tout-controleur"></a>
**« *OTHER UNITS ENTER READY* » PARLE DES DEUX SIÈGES** (369.3, 363, task-210 — `Firebrand Raider`) : un filtre sans
contrôleur atteint toute unité qui entre, amie ou ennemie (`FriendlyEntryState` `#tout-controleur`) ; « *friendly* » garde
son balayage du seul siège de l'entrant. Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="un-modificateur-a-la-place"></a>
**« *[BUFF] A UNIT. IF IT'S ALREADY BUFFED, GIVE IT +2 [M] THIS TURN INSTEAD* » CHOISIT ENTRE DEUX INSTRUCTIONS PAR L'ÉTAT DE
LA CIBLE** (427.1.b.1, task-210 — `Iridescent Avian`) : la réécriture d'`Existential Dread` (`InsteadOnTheTargetStateShape`)
admet une branche MODIFICATEUR ; « *already* » se lit avant le Buff qu'il remplace. Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="n-fois"></a>
**« *THE NEXT THREE TIMES YOU PLAY A UNIT THIS TURN, DRAW 1* » PART N FOIS** (391.2, task-211 — `Fanfare`) : le `times` de
l'artefact (CardAst 2.180) devient `DelayedInstruction::$times`, recopié à l'inscription en compte restant sur l'entrée
(`DelayedAbility` `#n-fois`, schéma 1.96) ; le détecteur ne la fait pas partir plus de fois qu'il ne reste, la décrémente
(`Boardgame::spendDelayedAbility()`) et la retire à zéro — la fenêtre du tour la retire sinon (317.2.c). Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="un-jeton-nomme-a-la-place"></a>
**« *IF YOU WOULD PLAY A UNIT TOKEN …, YOU MAY PLAY A 3 [M] MECH UNIT TOKEN TO THAT SAME LOCATION INSTEAD* » REMPLACE UN JETON
PAR UN AUTRE** (369.1, 370.1.b, 370.2, 371.2, task-213 — `Heimerdinger, Academy Instructor`) : le site de création de
`Zilean` (`CreateToken` `#le-site-de-creation`) sert une seconde forme, `TokenCopyReplacement` `#un-autre-jeton` — le
jeton imprimé, résolu en identité par `RiftboundTokenIdentity` `#un-jeton-a-poser`, naît seul à la case de l'événement
remplacé ; sans limite écrite il s'applique à chaque création (371.1). La politique CPU reste l'aveu
`applies_token_copies`. Mesure : [task-213](../../../../../docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#mesures).

<a id="un-accelerate-retarde"></a>
**« *THE NEXT UNIT YOU PLAY THIS TURN HAS [ACCELERATE]* » EST UNE PASSIVE RETARDÉE LUE À L'OFFRE** (805, 391.4, task-215 —
`Firelights' Hideout`) : `DelayedInstruction::$grantsAccelerate` ouvre le coût additionnel de la 805.1.b à la prochaine
unité (`CostResolver` `#un-accelerate-accorde`), consommée par la première unité jouée. Mesure : [task-215](../../../../../docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#mesures).

<a id="une-permission-retardee"></a>
**« *THE NEXT UNIT YOU PLAY THIS TURN (EVEN FROM FACE DOWN) CAN BE PLAYED TO ANY BATTLEFIELD* » EST UNE PASSIVE RETARDÉE LUE À
L'OFFRE** (355.2.b, 391.4, 811.1.d.1, task-218 — `Last Caress`) : `DelayedInstruction::$grantsPermission`
(`GrantedPermission::PlayToAnyBattlefield`) est lue par `PlayPermissions` `#trois-origines` et consommée au jeu de l'unité ;
`$evenFromFacedown` lève la Location forcée d'une carte cachée. La lecture « *la prochaine carte jouée* » est UNE
(`NextPlayedCard`), pour le droit, l'`[Accelerate]` et le `[Repeat]`. Mesure : [task-218](../../../../../docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#mesures).

<a id="une-capacite-accordee-par-une-retardee"></a>
**UNE CAPACITÉ ACCORDÉE PAR L'EFFET D'UNE RETARDÉE A UNE ADRESSE** (479.3.a, 391.2, task-218 — `Boy Who Shattered Time`) :
l'effet retardé porte le rang de son inscription (`EffectAddress::$delayedStep`), et l'accord s'adresse par un entier
(`GrantedAbilityIndex` `#deux-adresses`) que le détecteur relit comme celui d'un sort. Mesure : [task-218](../../../../../docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#mesures).

<a id="le-compte-note"></a>
**« *KILL ANY NUMBER OF FRIENDLY BOMB TOKENS. AT END OF TURN, PLAY THAT MANY BOMB TOKENS TO A SINGLE BATTLEFIELD* » EST UNE
RETARDÉE QUI PORTE UN COMPTE** (391.2, 393, 359.3.e.11, 440.2.b.1, task-228 — `Hexplosive Minefield`) : l'inscription compte
les désignées du rang qui ont rejoint un Trash (`DelayedInstruction` `#le-compte-note`, ⚖️ n°3 en A), zéro n'inscrit rien ;
le compte voyage dans les `choices` de l'adresse (`DelayedAbility::countKey()`, aucune clef d'état) et `compileAt()` le
rejoue en N créations au même rang, une question de case pour les N (son contrôleur, l'arrêt clefé par
`ChainItem::waitingKey()`). Mesure : [task-228](../../../../../docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#mesures).

<a id="un-replacement-paye-par-un-kill"></a>
**« *ONCE EACH TURN, IF I WOULD DIE, YOU MAY KILL A FRIENDLY UNIT TO HEAL ME, EXHAUST ME, AND RECALL ME INSTEAD* » EST UN
REPLACEMENT OPTIONNEL PAYÉ PAR UN KILL** (371.1, 371.2.a, 204.3, 429, task-229 — `Mordekaiser, Twice Slain`) : la population
est la source seule (`DeathReplacement` `#la-source-seule`), le coût un Kill d'une unité amie que le contrôleur choisit,
jamais la source (`ReplacementCost` `#tuer-une-unite-amie`, ⚖️ n°1 en A) ; la question sert un `accept` par unité payable
(`RiftboundReplacementChoice` `#une-reponse-par-unite`), la décision `{applies, kills}` la nomme (`ReplacementChoices`
`#lunite-tuee`, schéma 1.105), l'unité meurt par une Kill Instruction (ses Deathknells partent) et l'usage s'inscrit au
registre du tour quand le Replacement s'applique (`#une-fois-par-tour`). Un siège CPU tue l'unité amie la plus faible
(`kills_weakest_friendly_unit`, ⚖️ n°4 en B). Mesure : [task-229](../../../../../docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md#mesures).

<a id="les-faits-de-litem-a-lentree"></a>
**« *I ENTER READY IF YOU SHOWED OFF* » : CE QUE LA FINALISATION A NOTÉ SE LIT À L'ENTRÉE** (832.1.d.1, 369.3, 370.1.c,
task-230 — `Incorrigible Construct`). `EntryStateResolver::writtenFor()` reçoit les faits de l'item qui fait entrer
(`ChainItem::playFacts()`, `#les-faits-de-litem`) — le chemin de `Crescent Guardian` écrit pour toute condition d'entrée ;
une création passe `EventFacts::none()`. La condition nommée `showed_off` est lue par `ShowedOffShape`
(`EntryStateShape` `#un-fait-de-la-finalisation`), toute autre condition nommée garde son refus.
Mesure : [task-230](../../../../../docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#mesures).

<a id="la-destination-de-lentree"></a>
**« *UNITS YOU PLAY TO BATTLEFIELDS YOU CONTROL ENTER READY* » : LA CASE EST RELUE À L'INSTANT DE L'ENTRÉE** (174.6,
190.4.a, 190.5, 370.1.c, task-230 — `The Exile`). Les deux sites d'entrée passent leur Location (`#la-destination`) ;
`FriendlyEntryState::$toControlledBattlefield` exige un Battlefield que le contrôleur de la SOURCE contrôle
(`Battlefield::controllerIndex()`), donc la Base, un Battlefield sans contrôleur ou tenu par l'autre siège ne font pas
entrer prêt. ⚖️ n°1 en B : un token UNIT créé à la case contrôlée entre prêt comme une carte jouée, un token gear reste
dehors par le type. Un permanent résout à sa finalisation (337.2) : aucune réponse ne s'intercale entre le choix de la case
et l'entrée. Mesure : [task-230](../../../../../docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#mesures).
