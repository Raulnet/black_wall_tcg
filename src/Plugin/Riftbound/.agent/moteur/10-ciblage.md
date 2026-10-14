# Moteur Riftbound — Choisir un joueur, « up to N », « another », l'état d'un objet

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 1244 à 1402 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="choisir-un-joueur"></a>
**UN JOUEUR EST UNE CIBLE, ET LE SIÈGE DÉSIGNÉ ACCOMPLIT L'ACTION** (355.9.a, 412.1, task-97).
`TargetRequirement` gagne une forme **`player`** — le HUITIÈME champ et le seul EXCLUSIF : posé,
`cardTypeIds` est vide et tout autre critère fait **lever** le constructeur, parce qu'un joueur n'a
ni classification, ni Location, ni tag, ni état, ni coût imprimé. Les candidates sont des **SIÈGES**,
rendues par le **même** `legalFor()` que les objets (`#jamais-deux-listes`), et le choix est figé
dans `choices['target:{rang}']` sous `player:{siège}` — un préfixe et non une seconde clef : les deux
se lisent au même endroit, et un entier nu serait ambigu avec un identifiant d'instance.

**Le CardAst le dit en propre depuis le schéma 2.160**
([ADR 0058](../../../../../docs/adr/0058-schema-cardast-2-160-le-role-du-joueur-choisi.md)) : « *a player* » et
« *an opponent* » laissent tous deux un filtre VIDE, donc les douze impressions produisaient le
même nœud byte pour byte. Les confondre laisserait le contrôleur se désigner **lui-même** là où
onze cartes sur douze l'interdisent (740.2.a) — PLUS que la carte. **En Duel, « *an opponent* » ne
pose donc AUCUNE question** (355.10.d.2, une réponse unique) ; « *a player* » ouvre l'attente
`target` avec une TROISIÈME forme de `detail`, `players[{index}]` (`.agent/routing.md`).

**QUI accomplit voyage par un RANG et jamais par un siège** (412.1, `EffectStep` `#qui-accomplit`) :
la désignation est un choix de partie que la 355.15 fige, donc le pas ne peut porter que l'adresse
de la question — la stance exacte de `boundToStep`. **Quatre effets** acceptent d'être accomplis par
un autre, et la liste est MESURÉE sur ce que le corpus écrit après « *Choose a player. **They** …* » :
la défausse (423), le Burn (441), le point (194.1.c) et le token (440.4, dont le désigné est
PROPRIÉTAIRE). Tout autre effet dont le `source` nomme un joueur désigné est refusé par son nom
(`{effet}.source:player`) : laisser passer ferait agir le contrôleur, c'est-à-dire quelqu'un que la
carte ne nomme pas.

**ET LE SIÈGE DU FAIT EST LA QUATRIÈME FAÇON, celle qui ne DÉSIGNE personne** (412.1, 412.4,
task-138) : « *When a player plays a unit here, **they** may …* » ne fige aucun choix de partie — le
siège est une **coordonnée du fait**, portée par l'item (schéma 1.52,
`#un-fait-de-nimporte-quel-siege`) et non par un rang. `EffectStep::$byPlayerOfEvent` entre donc dans
le compte de « *up to ONE player* » avec les trois autres, et la liste des effets qu'il peut
accomplir est **fermée et mesurée** sur ce que le corpus écrit après « *a player … they* » : la
pioche (414.1), le Buff (427) et le Move (421.2.a).

**LE CHANNEL EST LE CINQUIÈME, ET IL NOMME SON RESPONSABLE DEUX AUTRES FAÇONS** (431, task-107) :
« *Its **owner** channels 1 rune exhausted* » (`Retreat`) lit le PROPRIÉTAIRE d'un objet qu'un pas
antérieur a visé — un RANG qui voyage, comme ci-dessus, la 127.1 rendant le propriétaire stable d'une
zone à l'autre — et « *each player* channels » (`The Papertree`) est un rôle FIXE que rien ne
désigne, donc le pas s'exécute une fois par siège dans l'ordre du tour (303.2.a). Les trois façons
sont EXCLUSIVES — la 412.1 écrit « *up to ONE player* » — et tout autre rôle est refusé par son nom
(`channel.source:{rôle}`). Somme close des onze cartes et remesures :
[task-107](../../../../../docs/tasks/task-107-qui-channel-et-dans-quel-etat.md#mesures).

**« *They discard 1* » EST LA PREMIÈRE QUESTION DE CE MOTEUR POSÉE À L'AUTRE SIÈGE EN PLEINE
RÉSOLUTION** : la 423.1.a donne le choix des cartes à « *the player who is performing the action* »,
qui « *may use Private Information to do so* ». `SuspendedResolution::$seatIndex` porte donc le siège
désigné, et le bornage de la 423.4, l'énumérateur et l'attente suivent ce siège-là **sans une ligne
de plus**.

**La politique CPU est `first_legal_target` et non un nom à elle** : un profil résout une politique
par GENRE d'attente, et désigner un joueur est une attente `target`. L'aveu est déplacé dans
l'ORDRE de l'offre — l'adversaire en tête (`RiftboundTargetView` `#les-sieges`) —, ce qui est ce
qu'un joueur ferait sans que rien ne l'ait mesuré.

**Ce qui reste refusé porte son nom** : la **révélation d'une main** (`unsupported_field:
reveal.from:hand`, 5 cartes — `Decree of Strength`, `Mindsplitter`, `Sabotage`, `Insightful
Investigator`, `Scuttle Crab`), un `play` depuis le Trash d'un AUTRE propriétaire (`Kharox`), et le
second `choose` d'`Ashe, Focused`, seul occupant restant de `choose:filter:no_type`. Somme close des
douze et remesures CPU : [task-97](../../../../../docs/tasks/task-97-choisir-un-joueur.md#mesures).

<a id="jusqu-a-n-objets"></a>
### « *Up to N* » est une réponse de plus dans la même offre (355.13, 355.11)

```
355.13. If a card specifies that a player chooses "any number" or "up to" some number of Game
        Objects to be affected, they may choose any number of available targets, INCLUDING ZERO.
        If they choose zero, the spell or ability can be played without any targets.
```

`TargetRequirement` gagne `maximum` (task-132), et le genre `target` ne gagne **aucun** arrêt : le
rang pose jusqu'à N questions successives, `awaiting.detail` porte `remaining` (la forme de la
423.5) et l'offre porte **`target:{rang}:done`** dès la première.

**LA 355.8 NE S'APPLIQUE PAS À CETTE CLAUSE**, et c'est la dernière phrase de la règle : un sort à
« *up to* » s'annonce sur un plateau vide, et un rang sans aucune candidate se referme **sans
qu'un pas s'insère** (355.10.d.2 — s'arrêter est alors la seule réponse). Il ne renchérit rien non
plus : le minimum qu'une telle clause impose au Total Cost est **zéro** (809.1.c).

**Trois choses que le rang tient, et chacune est une règle** : on ne désigne pas deux fois le même
objet ; sous une contrainte de GROUPE la **PREMIÈRE** désignée pose la Location que les suivantes
partagent (355.11, « *at the same location* » — `Bellows Breath`, seul occupant du corpus) ; et
l'exécution est celle d'un `each` (`#chacun`) sur une population que le contrôleur a **choisie** au
lieu d'une que le filtre décrit, donc zéro objet fait exactement ce que le texte dit — rien, sans
erreur.

**AUCUN SCHÉMA NE MONTE** : les N désignations d'un rang vivent dans `ChainItem::$choices` sous
`target:{rang}:{ordinal}`, une clef de plus dans une table **opaque** — la stance de `mode:{rang}`
(schéma 1.30) —, et la fermeture explicite est une clef à elle dont la valeur n'est pas une
chaîne, donc les deux lecteurs de désignations la sautent par construction.

<a id="nimporte-quel-nombre"></a>
**« *ANY NUMBER* » (355.13) VAUT `TargetRequirement::ANY_NUMBER`** (task-161) : les lecteurs de la 355.13
le traitent comme un « *up to N* » qu'aucun N ne referme. **« *with TOTAL Might 4 or less* »** (`Fox-Fire`)
borne le GROUPE et non la candidate (`TargetRequirement::$totalMightAtMost`, 710) : l'offre n'admet jamais
une candidate qui ferait dépasser la somme (355.11.a, 355.16), et « *any number of units at a battlefield* »
lie le groupe au Battlefield de la première désignée (355.11.b). La somme est RELUE à la résolution
(`EffectExecutor` `#la-somme-relue`) ; **un groupe qui ne la tient plus ARRÊTE la résolution** (task-175) :
son contrôleur rechoisit un sous-ensemble des cibles d'origine par la question de cible (`stage` `subset`,
`RiftboundTargetChoice` `#le-sous-ensemble`), et le même rang est rejoué sur lui (schéma
1.70, [ADR 0102](../../../../../docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md)). `Emperor's Divide` et `Azir, Sovereign` entrent par la même lecture.

<a id="le-sous-ensemble-maximal"></a>
**LE SOUS-ENSEMBLE EST MAXIMAL, ET TOUT GROUPE LE POSE** (355.11.b, 355.11.b.1) : la question s'ouvre pour tout groupe
que sa restriction lie — une somme de Might, un même lieu (`Bellows Breath`, « *up to three units at the same location* »),
un même contrôleur (`TargetRequirement::constrainsTheGroup()`) — quand le groupe ne la tient plus, jamais pour un autre
arrêt du même rang (une répartition, 355.14.e). « S'arrêter » n'est servi que quand plus aucune cible d'origine ne peut
rejoindre le sous-ensemble ; une réponse en-deçà est refusée (`action_not_offered` sous la 355.11.b.1). Mesure :
[task-225](../../../../../docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#t4-sous-ensemble). Mesure : [task-161](../../../../../docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md#mesures).

**Ce qui reste refusé porte son nom** : un `determiner:any` qui porterait un nombre ; un `up_to` dont la quantité est DÉRIVÉE du plateau (zéro
occupant — la 355.13 demande le nombre à l'étape 2, la 359.3.f.4 le lirait à l'exécution) ; et une
contrainte de groupe posée sur une clause qui ne désigne qu'un objet (zéro occupant).

<a id="le-split"></a>
### Le SPLIT : N cibles à la pose, la répartition à la résolution (355.14, schéma 1.55)

```
355.14.b. The Targets are chosen when the spell or ability is finalized on the chain.
355.14.c. A number of Targets can only be chosen up to … the initial amount of damage …
355.14.e. The choice of how much damage is divided across the split is not decided until the
          resolution of the spell or ability.
355.14.g. Valid damage is a positive integer amount, greater than or equal to 1 damage.
```

« *Deal 5 damage split among any number of enemy units here* » (`Volibear, Furious`, task-145,
[ADR 0078](../../../../../docs/adr/0078-schema-1-55-la-repartition-dun-split.md)) a **deux moitiés** :
la désignation est un « *up to 5* » (`#jusqu-a-n-objets`, N le montant imprimé — le compilateur
réécrit le `determiner: any` en `up_to`), et la **répartition** est le DIXIÈME arrêt,
`SuspensionStage::Split`. `remaining` y compte le MONTANT restant, chaque réponse
(`split:{rang}:{instance}:{montant}`) en retire son montant, chaque cible reçoit au moins 1, et la
dernière prend le reste sans question (355.10.d.2) — la répartition entière est alors infligée d'un
coup. **Une seule cible ne pose aucune question** : elle prend tout.

**La 715.3 s'applique AVANT** : le Bonus Damage s'ajoute au montant réparti (`EffectExecutor`
`#le-montant-a-repartir`), une fois, et **ne fait pas grandir N** — offrir moins que la règle, jamais
plus. Les parts vivent dans `ChainItem::$choices` (`split:{rang}:{instance}`), opaque ; le lecteur
unique est `RiftboundSplitChoice`. La politique CPU par défaut est `lethal_in_order` : la plus petite part
létale à la première cible qu'elle peut tuer, sinon l'aveu `first_legal_target` (ADR 0065,
[ADR 0118](../../../../../docs/adr/0118-le-split-se-repartit-en-resolution-et-tue-dans-l-ordre.md)). Somme close :
[task-145](../../../../../docs/tasks/task-145-brynhir-draven-shakedown-volibear-defy-mask-of-foresight-reinforce-et-spirits-refuge.md#mesures).

<a id="au-plus-sa-might"></a>
**UN SPLIT DONT LE MONTANT EST LA MIGHT DE CELUI QUI FRAPPE** (355.14.c, 418, task-186 — `Alpha Strike`) : la
clause est « *any number* » à la compilation et `TargetRequirement` `#au-plus-sa-might` lui fait chiffrer son
maximum à la QUESTION, sur la Might courante du désigné qui frappe (`RiftboundTargetChoice` `#au-plus-sa-might`) ;
le montant se relit en résolution (`EffectExecutor::splitTotal()`).

<a id="moins-de-degats-que-de-cibles"></a>
**PLUS DE CIBLES QUE DE DÉGÂTS : LE CONTRÔLEUR GARDE AUTANT DE CIBLES QUE DE DÉGÂTS, 1 CHACUNE** (355.14.h,
355.14.h.1) : c'est la question de répartition elle-même (`PlayCard::splitCeiling()`), et les cibles restées sans
part quand le montant est épuisé ont cessé d'être des cibles. « *For each unit this kills* » compte les désignées du
rang dont les dégâts sont létaux (`DerivedAmount` `#les-tues-dun-rang`). Mesure : [task-186](../../../../../docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md#mesures).

<a id="un-item-finalise"></a>
**« *A SPELL* » SUR LA CHAIN EST UN ITEM FINALISÉ** (355.9.a, 355.9.a.2 — RUP5 écrit « *FINALIZED objects on the
Chain* ») : `RiftboundTargetView::onTheChain()` saute tout item non finalisé, donc un contre joué pendant qu'un autre sort
est en cours de jeu ne le voit pas — tenu par construction, figé par la
[task-225](../../../../../docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#t3-item-finalise).

<a id="le-plafond-dun-contre"></a>
**UN CONTRE SE BORNE PAR LE COÛT IMPRIMÉ DU SORT VISÉ** (426, 355.9.a.2, 356.1 — `Defy`,
task-145) : « *Counter a spell that costs no more than [4] and no more than [1 Power]* ». Le plafond
de la task-88 (`TargetCostBound`) est lu sur un Chain Item comme sur une carte en zone, parce qu'un
item de la Chain n'a pas de Might à borner (711) : `statComparisons` y est un coût ou rien. C'est
l'IMPRIMÉ qui est comparé (`RiftboundTargetView` `#le-cout-imprime`), jamais le Total Cost — un sort
remisé reste contrable selon son imprimé.

<a id="another-est-une-exclusion"></a>
### « *Another* » est une EXCLUSION sur la contrainte, par SOURCE ou par RANG (355.9.b)

`TargetRequirement::$excludes` porte un vocabulaire fermé de **deux** formes — la SOURCE de la
capacité (740.1.a lue à l'envers, ce qu'`excludesTheSource()` lit déjà pour un SUJET depuis la
task-80) et l'objet qu'un pas ANTÉRIEUR a désigné (359.3.e.14, un RANG et jamais une instance). Un
`each` qui exclut est la population **moins** la source. Elle est lue par `admits()` en DERNIER des
critères de la contrainte, avec l'état binaire et pour la même raison : ce qu'elle compare n'est
pas une caractéristique du corpus mais un fait que la PARTIE a écrit.

**Rien n'est stocké** : l'exclusion se recompile avec le reste de la contrainte, et ce qu'elle lit
— la source de l'item, ou la table figée de la 355.15 — est déjà porté par le plateau.

**Sur un SORT, « *another* » écrit `role: self` désigne la cible SŒUR** (`#another-sur-un-sort`) ; toute autre
forme garde `excludes:self:on_spell`. Somme close des vingt entrantes et remesures
CPU : [task-132](../../../../../docs/tasks/task-132-deux-formes-de-ciblage.md#mesures).

<a id="letat-dun-objet"></a>
**UN ÉTAT BINAIRE DU PLATEAU EST UN CRITÈRE, sur une cible comme sur une existence** (task-76).
`TargetRequirement` porte `state: ?TargetState` — un vocabulaire fermé à **huit** valeurs,
`is_stunned` (424.1.a), `is_exhausted` (415.1), `is_ready` (416.2, le même champ lu à l'envers),
`is_buffed` (704), `is_empowered` (442.2), `is_attacker` et **`is_defender`** (466.2.c.3 / 323.2, la
task-131 — la 323.2 pose les deux marqueurs au même pas, donc le jumeau n'a coûté qu'un `case`), les seuls prédicats
nommés que le plateau **stocke** et qu'aucune couche de la 479 ne recalcule. Les deux dernières sont
entrées avec la task-116, et par le même dictionnaire : ce qu'une cible sait exiger est exactement
ce qu'une condition de montant sait demander ({@see SubjectHasState}), donc une seule liste sert les
deux — et `is_attacker` a **vidé** les quatre refus `{move,stun}:filter:namedConditions:is_attacker`
au passage. Il est lu par **deux** sites : la candidate
d'un ciblage (`RiftboundTargetView::admits()`, en dernier — c'est son seul critère qui interroge ce
que la PARTIE a écrit) et une condition d'**existence** (`UnitExists`, qui balaie le Board avec le
même `TargetRequirement`).

**Une existence ne passe PAS par la vue de ciblage**, et c'est ce qui la garde juste : la vue
vérifie le surcoût d'un `[Deflect]` (809.1.c), or une existence n'achète rien et ne désigne personne
— en dépendre ferait répondre « *non* » à « *un adversaire contrôle-t-il une unité stunned ?* »
faute de runes pour la cibler.

**La grammaire est lue UNE fois pour trois familles de refus** (`ExistenceConditionShape`
`#trois-appelants`) : un `conditional` d'effet, une passive et un modificateur de coût posent la
même question et la nomment différemment, donc le lecteur rend le détail nu et chaque appelant le
préfixe. Le HUITIÈME, `is_token` (185.1), est entré avec la task-145 — ce n'est pas un état mais une
catégorie intrinsèque stockée sur l'instance (1.28) — parce qu'une population de passive le
DEMANDE (`#une-population-bornee-par-un-etat`).

**Le SUJET d'un déclenchement les lit AUSSI depuis la task-80** ({@see SubjectCondition}, qui
délègue ici plutôt que de recopier), **mais pas sur un fait de look-back** : la 124.1 fait tomber
`stunned` au changement de zone, donc une unité tuée arrive au Trash **sans** son statut et la
808.1.d.3 n'a rien à lire. Le refus le dit par son nom (`#le-sujet-est-un-objet`), et l'unique
occupant du corpus (`Solari Shrine`) n'écoute que `permanent_killed`.

**`is_ready` est le MÊME champ qu'`is_exhausted` lu à l'envers** (task-84) : la 415.1 et la 416.1
décrivent les deux orientations d'une carte, donc « ready » est exactement « pas exhausted » et
jamais un troisième état stocké. `Dune Drake` (ogn-131-298) en est le premier occupant.

**`is_attacker` est le seul des six qui ne soit pas un champ nommé de `CardInstance`** : il vit dans
`statusMarkers()`, que le Cleanup repose à chaque passage (323.2). Ce n'est pas une exception au
critère — un marqueur est posé ou il ne l'est pas, et personne ne le dérive —, et le lire est la
lecture que `LayersResolver` fait déjà pour `[Assault]` (807.1.d.1).

<a id="en-combat"></a>
**« *IN COMBAT* » EST UN CRITÈRE DE POPULATION, PAS UN ÉTAT** (466.2.c.3, task-150, ⚖️ n°5 option A —
`Cannon Barrage`, « *Deal 2 to all enemy units in combat* »). `TargetRequirement::$inCombat` n'entre
pas dans `TargetState` : un état est un fait que le plateau STOCKE sur l'objet, « en combat » se
DÉRIVE de sa Location et du Showdown ouvert (344.1). Il est lu par le MÊME prédicat que la condition
de source `is_in_combat` (`SourceIsInShowdown` `combatOnly`) appliqué à chaque candidate, plus la
désignation Attacker ou Defender que la 323.2 pose — dans `RiftboundTargetView::admits()` comme dans
`BoardPopulation`. **Hors Combat la population est VIDE** et le sort fait « rien » (359.3.e.6) : le
cas d'usage est la `[Reaction]` jouée pendant un Combat. Remesure : [task-150](../../../../../docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md#cpu-150).

<a id="une-des-relations"></a>
**« *THAT'S IN COMBAT WITH AN ENEMY FURY UNIT OR THAT'S BEING CHOSEN BY AN ENEMY FURY SPELL* » : UNE DISJONCTION DE
RELATIONS** (355.9.b, 461, 466.2.c.3, 464, 355.6, 355.15, task-208 — `Decree of Focus`, CardAst 2.178). Une relation lie la
candidate à un AUTRE objet décrit par sa classification, son camp et ses domaines (`TargetRelation`) ; la clause en porte
N en disjonction (`TargetRequirement` `#une-des-relations`, `TargetRelationShape` `#une-disjonction-de-relations`), et la
vue des cibles les tient sur le plateau (`RiftboundTargetView` `#une-relation-tient`) : en Combat contre une unité de
l'autre désignation au même Battlefield, ou désignée par un sort de la Chain. Mesure : [task-208](../../../../../docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md#mesures).

<a id="une-des-clauses"></a>
**« *A UNIT WITH 3 [M] OR LESS OR A GEAR* » : UNE DISJONCTION DE FILTRES** (355.9.b, 710, 758.1, task-231 — `Burn Away`,
`Fading Memories`, CardAst 2.193). Une alternative est une classification et ce que la carte dit d'elle seule — une borne de
Might constante ou « *at a battlefield* » (`TargetClause`) ; la clause en porte N en disjonction (`TargetRequirement`
`#une-des-clauses`, `TargetClauseShape` `#une-disjonction-de-filtres`), la vue des cibles en exige une (`RiftboundTargetView`
`#une-clause-tient`) et la résolution la relit (758.1). `Fading Memories` ne vise plus une unité à la Base. Mesure :
[task-231](../../../../../docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md#ecarts-231).

<a id="ready-me-lit-la-source"></a>
**« *READY ME* » ET « *BUFF ME* » LISENT LA SOURCE** (355.10.d, task-151). Les deux handlers lisaient
la table des cibles seule (`onBoard()`), donc un pas `onSource` résolvait sans rien faire, en silence
— le défaut que la task-119 avait trouvé sur `modify()`, trouvé ici sur `Wildclaw Shaman` et vérifié
sur `Eclipse Herald`. Ils passent par `actedUpon()` (`EffectExecutor` `#ready-me-et-buff-me`), et tout
« *ready me* » / « *buff me* » du corpus en hérite. Remesure : [task-151](../../../../../docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md#mesures).

<a id="trois-lectures-de-plus"></a>
**TROIS LECTURES DE CIBLE DE PLUS** (task-154, CardAst 2.163) : « *damaged* » est un ÉTAT lu,
`TargetState::Damaged` (142.2 — `Warwick, Hunter`), et non l'historique du tour ; « *something else
that's exhausted* » borne une population SANS classification par l'état (416.1, 355.9.a, 355.9.a.4 — la
Legend Zone est balayée, `RiftboundEffectCompiler` `#quelque-chose-dexhausted`, `Miss Fortune,
Captain`) ; « *a non-unit card* » est `lacksCardTypeIds`, le jumeau nié de `cardTypeIds`
(`TargetRequirement` `#le-type-exclu`, `Sabotage`). Mesure : [task-154](../../../../docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md#mesures).

<a id="une-carte-face-cachee-ciblee"></a>
**UNE CARTE FACE CACHÉE SE DÉSIGNE PAR SON MOT-CLEF IMPRIMÉ** (811.5, 107.3, task-155, CardAst 2.164).
« *Return another friendly gear, unit, or [Hidden] card* » (`Pack of Wonders`) porte une population en
UNION, `alternativeKeywordIds` → `TargetRequirement::$alternativeKeyword` (`#la-population-alternative`) :
la seule qui visite les Facedown Zones (`RiftboundTargetView` `#la-carte-face-cachee`). Bornée à un
`return` à cible unique ; la carte rendue est révélée en changeant de zone (422.4, `ReturnToHand`
`#depuis-une-facedown-zone`). Mesure : [task-155](../../../../../docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md#mesures).

<a id="exactement-n"></a>
**« *GIVE TWO FRIENDLY UNITS EACH +2 [M]* » : N DÉSIGNATIONS DISTINCTES ET OBLIGATOIRES** (355.8,
task-156 — `Back to Back`, `Bonds of Strength`). La grammaire écrit `determiner: exactly` et un nombre ;
le compilateur le lit pour un modificateur en plancher ET plafond (`TargetRequirement` `#le-quinzieme`,
`RiftboundEffectCompiler` `#exactement-n`) : aucun `done` avant N, et **une carte à moins de N
candidates n'est pas offerte** (`RiftboundTargetChoice::satisfiable()`), la 355.8 exigeant un choix
valide par cible. Mesure : [task-156](../../../../../docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md#mesures).

<a id="recycler-une-cible"></a>
**UN RECYCLAGE QUI DÉSIGNE** (355.9.a, 417.1, task-156 — `Sigil of the Storm`, `Forge of the Future`).
« *recycle one of your runes* » désigne une rune AMIE du Board, qui retourne sous le Rune Deck de son
propriétaire (417.1.b, 161.2.b, `Recycle` `#une-rune-sous-son-deck`) ; « *up to 4 cards from trashes* »
désigne dans le Trash de CHAQUE joueur (`TargetRequirement` `#toutes-les-zones`), chaque carte chez son
propriétaire (417.1.c). **Un par un, écart nommé** : la 417.5 mélangerait les cartes recyclées ensemble
(`EffectExecutor` `#recycler-une-cible`). Tout autre objet du Board refuse `recycle.target:board`.
Mesure : [task-156](../../../../../docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md#mesures).

<a id="la-zone-comme-perimetre"></a>
**LA ZONE COMME PÉRIMÈTRE : « *THERE* », « *AT THE SAME BATTLEFIELD* », « *IN YOUR BASE* »** (198, 355.10.b,
task-157 — `Facebreaker`, `Siphon Power`, `Showstopper`, `Stormbringer`, `Yone, Blademaster`, `Akali,
Deadly Weapon`, `Heroic Charge`, `Stare Down`, `Rocket Barrage`). Une zone posée sur une cible restreint sa
population sans être une cible, et l'artefact en écrit cinq formes, lues par un seul lecteur
(`RiftboundEffectCompiler` `#la-zone-comme-perimetre`) : `atBattlefield`, `atLocationOfStep` (la Location
de l'objet d'un rang antérieur — un Battlefield désigné est sa propre Location, 199.1,
`Boardgame::locationOfDesignated()`), `atEventLocations` (« *a battlefield I moved to or from* », les deux
Locations du fait, 421.1), `atBase` et `baseOwner` (198.1). Un `each` borné à un rang désigné est filtré
à l'exécution (`EffectExecutor` `#lensemble-du-lieu-designe`) ; une cible unique l'est à l'offre
(`RiftboundTargetView` `#au-lieu-dun-designe`). Toute autre forme garde `{effet}:zone:{zoneId}`.

<a id="un-battlefield-designe"></a>
**UN BATTLEFIELD EST UNE CANDIDATE** (355.9.a, 199.1, task-157). « *Choose a battlefield* » balaie le carton
de chaque Battlefield quand la clause admet la classification `battlefield`, et seulement alors
(`RiftboundTargetView` `#un-battlefield-designe`) ; le Battlefield d'un `each` (« *all enemy units at a
battlefield, then move your unit there* ») est une cible de l'étape 2, poussée en pas de désignation avant
l'instruction (355.10.b, `RiftboundEffectCompiler` `#le-battlefield-cible`).

<a id="le-lieu-que-la-suite-exige"></a>
**355.16 — UNE DÉSIGNATION QUI LAISSERAIT LA SUIVANTE SANS RÉPONSE N'EST PAS OFFERTE** (task-157). Quand
un rang se borne à la Location d'un rang antérieur, `CompiledEffect::targetRequirements()` pose sur ce
dernier la clause qui le suit (`TargetRequirement` `#le-lieu-que-la-suite-exige`), et l'énumérateur ne
garde que les candidates où elle a une réponse : `Facebreaker` n'offre pas une unité amie de la Base, et
n'est pas offerte quand aucun Battlefield ne porte les deux camps.

<a id="une-borne-sur-un-ensemble"></a>
**UNE BORNE DE MIGHT SUR UN ENSEMBLE SE LIT SUR LA TABLE FIGÉE** (355.9.b, 355.15, task-157 — `Stare Down` :
« *with less Might than the chosen unit* »). `AffectedObjects::matching()` reçoit les cibles de l'item ;
sans elles, la borne n'avait aucun référent et l'ensemble était vide. Mesure : [task-157](../../../../../docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md#mesures).

<a id="champion-zone-ou-board"></a>
**UNE CIBLE PEUT VENIR DE LA CHAMPION ZONE OU DU BOARD** (108.3.e, 107.1.d, 127.1, 133.8.a, task-160 —
`Swift Scout` : « *Put a Teemo unit you own into your hand from your Champion Zone or the board* »).
`TargetZone::ChampionZone`, l'union « *or the board* » par `TargetRequirement::$alsoOnBoard`, « *you own* » par
`TargetRequirement::$ownedByChooser` (le propriétaire, pas le contrôleur), et un tag imprimé se lit
(`targetTags()`) ; une disjonction de tags garde son refus. Mesure : [task-160](../../../../../docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md#mesures).

<a id="another-sur-un-sort"></a>
**« *THEN DEAL 2 TO UP TO ONE OTHER UNIT* » : SUR UN SORT, « *OTHER* » EST LA CIBLE SŒUR** (355.9.b, 355.13,
820.2.a, task-164 — `Piercing Light`). Un sort n'a aucune source sur le Board, donc le `role: self` que la grammaire
écrit désigne l'objet de l'instruction sœur qui précède (`OtherThanTheDesignatedShape` `#sur-un-sort`) ; un
`[Repeat]` décale l'exclusion dans sa moitié (`TargetRequirement` `#les-rangs-dune-seconde-execution`). Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-meme-controleur"></a>
**« *A UNIT AND AN EQUIPMENT WITH THE SAME CONTROLLER* »** (740.1, 355.16, task-164 — `Angle Shot`).
`TargetRequirement::$controllerOfStep` : la candidate a le contrôleur de l'objet désigné à ce rang, et le rang cité
n'offre que ce qui laissera une réponse au suivant (`boundRank()`, la 355.16 de `#le-lieu-que-la-suite-exige`).
Un `role: target_binding` sans identifiant cite la dernière liaison posée (359.3.e.14). Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="un-tag-sans-type"></a>
**UN TAG BORNE UNE CIBLE SANS TYPE** (133.8.a, task-164 — `Bubble Bot`, `Danger Zone`, `Angle Shot`, `Rell`) :
« *another friendly Mech* », « *an Equipment* » se lisent sur le Board comme dans une zone, la population étant
celle des cartes qui portent le tag. Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="un-sort-ou-une-capacite"></a>
**« *COUNTER AN ENEMY SPELL OR ABILITY THAT CHOOSES A FRIENDLY UNIT OR GEAR* »** (426, 426.1.a, 355.9.a.2, 383.4.b.3,
task-165 — `Not So Fast`). `TargetRequirement::$includesAbilities` ouvre les CAPACITÉS de la Chain, désignées par
leur SOURCE (aucune carte ne les représente, 377.3.a.1) — sans type ni `[Deflect]` à lire sur elle ;
`$chooses` exige que l'item visé ait désigné un objet que la seconde contrainte admet, relativement au
choisisseur. `Counter::perform()` retire la plus haute capacité de cette source, rien ne va au Trash. Deux capacités
d'une même source sur la Chain se désignent par le même identifiant : écart nommé, zéro occupant. `Repulse` (UNL)
descend sur `counter:filter:lacksTargetsFilter`. Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="une-legende"></a>
**« *READY OR EXHAUST A LEGEND* »** (355.9.a.4, 355.10.a, 415, 416, task-165 — `Royal Entourage`) : la grammaire
partage l'objet du second verbe avec le premier, et la Legend Zone des deux sièges est balayée depuis la task-154.
Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="attache-au-designe"></a>
**« *ONE OF ITS EQUIPMENT* »** (718, 818.3, 355.13, task-165 — `Azir, Ascendant`) : `TargetRequirement::$attachedToStep`
borne la population aux cartes attachées à l'objet du rang lié. « *If it's equipped, you may attach one of its
Equipment to me* » compile en UNE attache vers la source d'au plus un Equipment : une unité non équipée n'offre
aucune candidate. Écart nommé : la désignation se fait à l'étape 2. Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="equipee"></a>
**« *CHOOSE AN EQUIPPED FRIENDLY UNIT* »** (818.3, task-167 — `Strike Down`) : `TargetRequirement::$equipped`,
lu par `RiftboundTargetView` sur les cartes attachées de l'instant et leur tag (`equipment`, l'`originId`). La
grammaire écrit « *equipped* » `is_equipped` sur une population d'unités (le lexique fond « *equipped* » et
« *attached* » en un seul token ; le type de la tête les sépare), `is_attached` sur une population de gears.
Mesure : [task-167](../../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-plafond-dun-objet-du-board"></a>
### Un objet du Board se borne aussi par son coût IMPRIMÉ (206, 185.3.a.1)

« *Kill a gear with Energy cost no more than [1]* » (`Pickpocket`, task-166) : quand toutes les `statComparisons`
d'une cible portent sur un coût, `TargetCostBound` s'applique à un objet du Board comme à une carte en zone — l'imprimé,
et un token vaut zéro. La grammaire lit ce plafond sur un coût `kill` (`CostClauseParser::energyCeiling()`) au lieu de
l'aveu `unrecordedRestriction`. Mesure : [task-166](../../../../../docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="another-que-lunite-tuee"></a>
**« *KILL A FRIENDLY UNIT TO GIVE +[M] EQUAL TO ITS MIGHT TO ANOTHER FRIENDLY UNIT* » : « ANOTHER » QUE L'UNITÉ TUÉE**
(355.16, 808.1.d.3, task-169 — `Deathgrip`). La grammaire écrivait l'exclusion de la SOURCE, qu'un sort n'a pas sur le
Board (`excludes:self:on_spell`) ; elle lie désormais l'exclusion à l'unité que la même phrase tue
(`EffectWrapperParser::tryParseKillToGiveEqualToItsStat()`), la relation de `Dragon's Rage`. La 355.16 la tient à la
désignation : une clause obligatoire d'un objet qui exclut celui d'un rang antérieur lie ce rang
(`TargetRequirement` `#lautre-que-celui-la`), donc la seule unité amie ne se désigne pas au premier — sans quoi l'item
restait Pending sans rien à payer (le gel de la graine 1 d'`Azir Emperor`/`Garen`, trouvé par la mesure). Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="attacher-un-equipment-decrit"></a>
**« *YOU MAY ATTACH AN EQUIPMENT WITH THE SAME CONTROLLER TO IT* » : L'ATTACHÉ DÉCRIT, LE TOP-MOST LIÉ** (435, 740.1,
383.3.a.3, 355.12, task-169 — `Relentless Pursuit`). La carte attachée est désignée à l'étape 2
(`RiftboundEffectCompiler` `#attacher-un-equipment-decrit`), la relation « *same controller* » est celle d'`Angle Shot`,
et le « you may » se décide à la résolution. Le pas optionnel recopie désormais `attachesToStep` et trois autres champs
qu'il laissait tomber (`#ce-que-le-you-may-perdait`). Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="attacher-deux-decrits"></a>
**« *ATTACH A DETACHED EQUIPMENT YOU CONTROL TO A UNIT YOU CONTROL* »** (435.3, 718.1, task-170 — `Grandmaster at Arms`) :
le Top-Most est désigné par un pas propre, l'Equipment par le pas d'attache, son état d'Attachement par
`TargetState::Attached` / `Detached` (`RiftboundEffectCompiler` `#attacher-deux-objets-decrits`). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-type-qui-departage"></a>
**« *COUNTER THAT SPELL AND GIVE THAT UNIT* » REDISENT LEUR ANTÉCÉDENT PAR SON TYPE** (359.3.e.14, 426, task-170 —
`Riposte`, `Tools of Empire`) : une liaison dont le filtre ne porte que des types est lue comme la liaison seule
(`RiftboundEffectCompiler` `#le-type-qui-departage`, `#redit-lobjet-lie`). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-meme-controleur-du-groupe"></a>
**« *ANY NUMBER OF ENEMY UNITS WITH THE SAME CONTROLLER* » BORNE LE GROUPE** (355.11, 740, task-181 — `Tricksy
Tentacles`) : `TargetRequirement::$sameController`, le jumeau de `sameLocation` — la première désignation pose le
contrôleur, les suivantes le partagent, et la 355.11.b le relit à la résolution. Satisfait par construction en Duel
avec « *enemy* », écrit pour le Mode à équipes. Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="un-plancher"></a>
**« *A SPELL WITH ENERGY COST [4] OR MORE* » EST UN PLANCHER DU COÛT IMPRIMÉ** (206, 355.9.b, task-181 — `Fate
Weaver`) : `TargetCostBound` lit `greater_than_or_equal` comme le plafond lit `less_than_or_equal`
(`#un-plancher`). Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="lui-et-aucun-autre"></a>
**« *AN ENEMY SPELL OR ABILITY THAT CHOOSES IT AND NO OTHER FRIENDLY UNIT* » BORNE CE QUE L'ITEM A CHOISI** (359.3.e.9.a,
383.4.b.3, task-182 — `Repulse`) : `TargetRequirement::$choosesOnlyStep` nomme le rang de l'unité choisie, et l'item visé
doit l'avoir désignée SEULE parmi ce que `chooses` admet — un objet resté sur le Board compte même invalidé, un objet
parti hors du Board ne compte plus. Le rang cité porte la 355.16 (`boundRank()`) : on ne choisit pas une unité qu'aucun
item ennemi ne vise seule. Mesure : [task-182](../../../../../docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md#mesures).

<a id="le-trash-den-face"></a>
**« *UP TO 3 CARDS FROM OPPONENTS' TRASHES* » EST UNE POPULATION DE CIBLES** (355.10.a, 355.13, 417.5, task-182 —
`Disposal Order`) : le Trash est Public, ses cartes sont des cibles ; `chooseZone()` rend le Trash du camp ennemi
(`zoneOwner: Enemy`, un seul adversaire en Duel), et « *their owners recycle them* » redit les cartes du rang lié,
toutes ensemble, chacune sous le Main Deck de son propriétaire (`recycleTargets()`). Mesure : [task-182](../../../../../docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md#mesures).

<a id="ailleurs-que-la-source"></a>
**« *AT A DIFFERENT LOCATION* » EST LE CONTRAIRE DE « *HERE* »** (359.3.f.1, 448.1, task-183 — `Evelynn, Entrancing`) :
`TargetRequirement::$awayFromSource`, lu par la même comparaison de deux Locations ; « *to my battlefield* » est la
Location de la source (la grammaire l'écrit comme « *to here* »). Mesure : [task-183](../../../../../docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md#mesures).

<a id="ailleurs-que-le-designe"></a>
**« *AND ANOTHER UNIT YOU CONTROL AT A DIFFERENT LOCATION* » BORNE LA SECONDE CIBLE PAR LA PREMIÈRE** (355.5, 355.16,
811.1.d.4, task-192 — `Smoke and Mirrors` ; `Resonating Strike` en VEN) : `TargetRequirement::$notAtLocationOfStep`,
le jumeau inversé de `$atLocationOfStep` (CardAst 2.170, `notAtLocationOf`) ; la 355.16 tient la première par
`colocated`, et la seconde n'est pas bornée au Battlefield caché (`admitsALocationBound()`, la 811.1.d.4 cite la
carte). Mesure : [task-192](../../../../../docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md#mesures).

<a id="lun-de-ces-tags"></a>
**« *A BIRD, CAT, DOG, OR PORO* » EST UNE DISJONCTION DE TAGS** (150.2, 133.8.a, task-185 — `Starhound`, `Stalking
Wolf`) : une liste de plusieurs tags se range dans `TargetRequirement::$anyTags` (un seul suffit), jamais dans `$tags`
(tous exigés) ; `readsTags()` garde la lecture des deux. Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="sans-ce-mot-clef"></a>
**« *WITHOUT [TEMPORARY]* » EXCLUT UN MOT-CLEF IMPRIMÉ OU ACCORDÉ** (479.3.a, 816.3, task-185 — `Shadow's Call`) :
`TargetRequirement::$lacksKeyword`, lu par `KeywordsResolver::has()` dans `RiftboundTargetView` — la couche 2 comprise.
Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="la-liaison-de-pas"></a>
**UN PAS LIT CE QU'UN PAS ANTÉRIEUR A DÉSIGNÉ SANS EN FAIRE UNE CIBLE PAR LA LIAISON DE PAS** (355.10.c, 357.2, 425.1,
task-191 — `Forgotten Signpost`, `Heedless Resurrection`, `Ivern, Nurturer`) : `StepBinding` porte le rang source et ce
qu'on y lit ; l'objet d'un coût a le rang `StepBinding::PAID_COST`, avant le premier pas, et la table des désignations
d'une résolution le porte (`ChainItem` `#lobjet-du-cout`, `#la-carte-revelee`, schéma 1.84,
[ADR 0120](../../../../../docs/adr/0120-schema-1-84-la-liaison-de-pas.md)). Mesure :
[task-191](../../../../../docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md#mesures).

<a id="la-cible-et-son-cout"></a>
**LA CIBLE ET L'OBJET DU COÛT SE BORNENT L'UN PAR L'AUTRE** (355.16, 357.2) : la cible se choisit à l'étape 2, le
coût se paie à l'étape 4 — la population du coût est bornée par la cible du rang (exclusion, coût imprimé au moins
égal), et la clause de la cible porte celle du coût en `colocated` (`TargetRequirement`
`#au-plus-le-cout-du-designe`, `RiftboundEffectCompiler` `#la-cible-et-le-cout`, `#la-cible-bornee-par-le-tue`).

<a id="un-par-lieu"></a>
**« *CHOOSE UP TO ONE ENEMY UNIT AT EACH LOCATION* » : UNE DÉSIGNATION PAR LOCATION** (355.13, 141.1.a.1, task-193 —
`Elder Dragon`). Le nombre de désignations n'est pas borné autrement (`ANY_NUMBER`) ; une candidate à une Location où
le rang a déjà désigné n'est plus offerte (`TargetRequirement` `#un-par-lieu`, CardAst 2.171 `perLocation`). Mesure :
[task-193](../../../../../docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md#mesures).

<a id="un-filtre-de-domaine"></a>
**« *AN ENEMY CALM UNIT* » FILTRE PAR DOMAINE** (164.1, task-194 — les Decrees de VEN). Les domaines imprimés de la
candidate (`PrintedCharacteristics::domainsOf()`), au moins un des demandés (`TargetRequirement` `#lun-de-ces-domaines`),
lus par la vue de ciblage et par le balayage du Board ; le vocabulaire est fermé aux six domaines des Basic Runes.
`Decree of Rage`, `Decree of Discord`, `Decree of Unity` entrent ; `Decree of Strength` garde un refus nommé
(`recycle.source:player`). Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="le-nom-de-la-source"></a>
**« *A CARD WITH MY NAME* » COMPARE DEUX NOMS IMPRIMÉS** (132.1, task-194). Une relation à la source, jamais un `cardId` —
deux impressions ont deux identifiants et un nom (`TargetRequirement` `#du-nom-de-la-source`, `PrintedCharacteristics`
`#le-nom`) ; lue par la vue, `BoardPopulation` et `CostResolver::countedInTrash()`. Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="un-choix-sous-condition"></a>
**« *IF YOU CONTROL 7 OR MORE RUNES, CHOOSE AN ENEMY GEAR* » EST UN CHOIX GARDÉ** (355.5, 359.3.e.6, 359.3.e.14.a,
task-195 — `Tomb-Raider Barbara`). Un `choose` qui est le seul `then` d'un `conditional` sans `else` est un pas GARDÉ par
le prédicat (`RiftboundEffectCompiler` `#un-choix-sous-condition`, `EffectStep` `#garde-par-un-seuil`) : sa cible n'est
demandée que si la condition tient à la mise sur la Chain, et ce qui lit la liaison ensuite est ignoré avec lui. L'état
de la cible (Empowered) se lit ensuite sur le rang lié. Mesure : [task-195](../../../../../docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md#mesures).

<a id="sous-la-might-de-la-source"></a>
**« *A GEAR WITH ENERGY COST NO MORE THAN MY MIGHT* » EST UN PLAFOND DÉRIVÉ** (206, 710, 355.9.b, task-196 — `Noxian
Demolitionist`). `TargetCostBound::$energyAtMostSourceMight` borne le coût imprimé de la candidate par la Might COURANTE de
la source, lue par `RiftboundTargetView` une fois pour le lot ; sans Might lue, rien n'est admis. Mesure :
[task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="le-designe-par-son-role"></a>
**« *GIVE THE FRIENDLY UNIT +2 [M]* » RENVOIE AU CHOIX DE MÊME FILTRE** (359.3.e.14, 355.15, task-197 — `Rampage`).
`DefiniteReferenceShape` réécrit, avant l'aplatissement, un `determiner: the` sans référence en référence à la liaison
de l'UNIQUE `choose` antérieur dont le filtre est égal ; zéro ou deux candidats laissent le refus `:determiner:the`. Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="quelque-chose-ici"></a>
**« *SOMETHING HERE* » EST UN PERMANENT DE CE BATTLEFIELD** (355.9.a, 442.2, task-198 — `Tornado Warrior`). Sans
classification, une clause bornée par « *here* » désigne une unité ou un gear à la Location de la source
(`RiftboundEffectCompiler` `#quelque-chose-ici`) ; sans lieu, l'absence de type garde son refus. Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="echanger-avec-le-designe"></a>
**« *MOVE ME AND A SHADOW CLONE YOU CONTROL TO EACH OTHER'S LOCATIONS* » EST L'ÉCHANGE DE `TIDETURNER`** (421.1,
task-198 — `Zed, Without a Sound`), en deux nœuds dont le second porte la désignation (`#echanger-avec-le-designe`).
Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="sans-ce-tag"></a>
**« *A NON-DRAGON UNIT* » ÉCARTE UN TAG** (133.8.a, 150.2, task-199 — `Ocean Drake`). `TargetRequirement::$lacksTags`, le
jumeau négatif de `$tags`, lu par le même `admitsTags()` : aucune candidate ne porte l'un de ces tags. Mesure : [task-199](../../../../../docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md#mesures).

<a id="en-showdown"></a>
**« *A FRIENDLY UNIT IN A SHOWDOWN* » SE DÉRIVE DU SHOWDOWN OUVERT** (308.1, 344.1, task-200 — `Rogue Assassin`).
`TargetRequirement::$inShowdown`, lu par le prédicat de source `SourceIsInShowdown` appliqué à chaque candidate ; hors
Showdown la population est vide. « *If it's your turn* » (304, `ItIsYourTurn`) garde la suite entière, sa cible désignée à
l'étape des choix (`RiftboundEffectCompiler` `#une-suite-sous-le-tour`). Mesure : [task-200](../../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#mesures).

<a id="un-split-situe"></a>
**« *DEAL 5 DAMAGE SPLIT AMONG UNITS AT A SINGLE BATTLEFIELD* » EST UN SPLIT DONT LE GROUPE PARTAGE UN LIEU** (355.14,
355.11.b, task-210 — `Scorched Earth`) : jusqu'à 5 cibles (355.14.c), toutes au même Battlefield (`is_at_same_location`,
`TargetRequirement::$sameLocation`), réparties en résolution (`SuspensionStage::Split`). Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="au-battlefield-designe"></a>
**« *CHOOSE AN OCCUPIED ENEMY BATTLEFIELD. PLAY THREE … TOKENS THERE* » POSE LES JETONS AU BATTLEFIELD DÉSIGNÉ** (355.5,
170.11.a, 440.2.c, task-210 — `Rally for War`) : « *occupied* » est le `containsFilter` d'une unité, « *enemy* » le
contrôle du lieu (`LocationFilter`), et « *there* » la table figée du rang qui a désigné (`CreatedToken`
`#au-battlefield-designe`). Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="qui-a-bouge-ce-tour"></a>
**« *MOVE AN ENEMY UNIT THAT MOVED THIS TURN* » DÉSIGNE PARMI LES UNITÉS QUE LE REGISTRE DU TOUR A VU BOUGER** (421.1,
task-212 — `Siren's Song`) : `has_moved_this_turn` (CardAst 2.181) est le prédicat de source « *if I moved this turn* »
posé sur chaque candidate (`TargetRequirement` `#qui-a-bouge-ce-tour`). Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="dans-les-bases"></a>
**« *DEAL 3 TO ALL UNITS IN BASES* » ATTEINT LA BASE DE CHAQUE JOUEUR** (418.1, 107.1, 355.10.d, task-212 — `Avalanche`) :
le pluriel sans déterminant est le `allLocations` de « *at battlefields* », zone `base`. Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="la-designation-dun-you-may-garde"></a>
**« *IF THERE ARE 4 OR MORE UNITS THERE, YOU MAY RETURN AN ENEMY UNIT THERE* » DÉSIGNE À L'ÉTAPE 2 ET DEMANDE À LA
RÉSOLUTION** (355.5, 383.3.a.3, 359.3.e.6, 056.2, task-212 — `Bedeviling Stranger`) : la cible de l'action gardée est
hissée avant le `conditional` (`RiftboundEffectCompiler` `#la-designation-dun-you-may-garde`), le « *you may* » ne se pose
que si la condition tient. Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).
