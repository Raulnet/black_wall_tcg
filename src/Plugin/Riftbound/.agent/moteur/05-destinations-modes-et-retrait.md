# Moteur Riftbound — Destination d'un Move ou d'un token, modes, retrait d'une déclenchée

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 552 à 689 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="la-destination-dun-move"></a>
**Ce que la 451.1 ajoute au genre `choice`** : un `move` dont la carte n'écrit pas la destination
fait NOMMER une case au contrôleur, en pleine résolution — `SuspensionStage::Location` (schéma 1.34,
[ADR 0046](../../../../../docs/adr/0046-schema-1-34-location-en-resolution.md)), un énumérateur à lui
(`RiftboundLocationChoice`), et l'action `location:{rang}:{id}` en vocabulaire de `PlayLocation`.
C'est la **seule** des cinq sources du genre dont la réponse ne désigne aucun objet : `choice:`
porte une instance, `mode:` un rang de branche, celle-ci une **case** (448.1) — et rien n'y est
masqué, le Board étant public (107.1.d).

**Ce que la 448.1 laisse viser est toute Location du Board SAUF l'origine**, Battlefield vers
Battlefield compris et **sans** `[Ganking]` : la 144.4 borne le *Standard* Move (421.2.b, 450), pas
un Move par effet, et la 810.1.c.1 ne parle que du premier. `destinationsByInstruction()` est donc
écrite à côté de `destinations()` et jamais à sa place — les trois gardes du geste discrétionnaire
(le moment 144.1, le coût 144.2, la liste 144.4) ne bornent aucun Move par effet
(`StandardMove` `#pas-la-144-4`). **En Duel la question a toujours au moins deux réponses**, donc
la 355.10.d.2 n'a ici aucun occupant.

**Rien de la destination n'est stocké** : les cases se relisent du Board depuis l'origine
**courante** de l'unité à chaque question, et `EffectExecutor::destinationsForStep()` en est le
lecteur **unique** — l'arrêt, l'énumérateur et la garde d'exécution le consultent tous les trois.
L'exécution passe par le **même** `byInstruction()` que la Base, donc Contested (452), le Showdown
(453), le Combat (454) et le cri de la 455 sont gratuits.

<a id="la-destination-derivee-dun-move"></a>
**ET LA DESTINATION SE DÉRIVE AUSSI SOUVENT QU'ELLE SE DEMANDE** (task-125) : trois formes du corpus
ne posent AUCUNE question, parce que la carte NOMME le lieu — « *to here* » (359.3.f.1), « *that
battlefield* » (le lieu où la source vient d'arriver, lu comme « *here* » : les deux nœuds du corpus
pendent sous un `move_completed` de sujet `self`, et
{@see \App\Tests\Plugin\Riftbound\Service\GameSetup\DerivedMoveDestinationTest} le tient sur
les artefacts) et « *there* » (le Battlefield du Showdown COURANT, 466.2.c — la désignation est
criée dans le Showdown qu'elle décrit, encore ouvert quand la déclenchée résout). Une LECTURE, jamais
une question : faire choisir la case là où la carte l'écrit offrirait **plus** que la carte.

**Et la question, elle, se BORNE** : « *to a different battlefield* » (355.10.b) retire la Base de la
liste de la 448.1 — l'origine en est déjà exclue —, au seul lecteur des destinations.

**Ce qui reste refusé porte son nom** : `ref:location_of_event_param` (`Vex, Mocking` ×2, « *move me
to that battlefield* » où le lieu est celui de l'unité STUNNED) demande un objet du fait que ni
`PendingTrigger` ni `ChainItem` ne portent jusqu'à la résolution — le lire du plateau demanderait de
désigner « l'unité stunned » quand il peut y en avoir deux, donc ce qui le débloquerait est une clef
de plus de la charge utile (1.42) et non une branche. Somme close des quatre entrantes, l'aveu CPU et
les deux paires : [task-125](../../../../../docs/tasks/task-125-un-move-optionnel.md#mesures).

<a id="la-destination-dun-token"></a>
**LA 440.2.b.1 EST LE TROISIÈME APPELANT DU MÊME ARRÊT** (task-96) — après le Move de la 451.1 et
la carte que la 420.3 fait jouer —, et la règle renvoie elle-même à la liste du Play : « *Permanents
will be Created at any location on the Board that they can be played to* », c'est-à-dire la 355.2.a.
`PlayDestinations::forToken()` la sert donc par le **même** énumérateur que la 88, sans une seconde
liste. **Aucun schéma ne monte** : l'arrêt existe depuis la 1.34, `SuspensionStage::Location` est
réemployé tel quel, et l'identifiant reste `location:{rang}:{id}`.

**La 440.2.c est ce qui l'autorise** — « *specified implicitly by the Game Action being performed* »,
avec pour exemple le texte même des cartes du corpus (« *Play a 1 [M] Recruit token* ») : la liste
vient du Play sans que le token traverse la Chain. Ce n'en reste pas moins un **Create** (440) et
non un Play — aucun coût, aucune fenêtre, aucun Chain Item.

**Ce que « *here* » fait est une LECTURE et jamais une question** (359.3.f.1, 6 nœuds) : la Location
de la source, relue à l'exécution comme celle d'un Move « *to here* ». Une source qui n'est à aucun
Battlefield fait **ignorer** l'instruction (359.3.e.6) plutôt que poser à la Base — « la Base » sans
dire de qui n'est pas ce que la carte a écrit.

**LA 355.10.d.2 A ICI SON PREMIER OCCUPANT HORS GEAR** : un contrôleur sans Battlefield contrôlé n'a
que sa Base, donc les quatre tokens de `Recruit the Vanguard` sont posés **sans question** — ce qui
distingue ce geste d'un Move, dont la question a toujours deux réponses en Duel. Et **N tokens sont
N questions** : un `repeat` est déroulé en N pas à la compilation (`#executer-n-fois`), donc « *You
may play them to different locations* » est gratuit.

**Contested est appliqué par la 190.3.a et non par la 190.3.a.1** : la sous-règle ne parle que
d'unités « *moving to or being played to* », or la 185.2.a distingue « created » de « played » ; la
règle mère écrit « *or otherwise becomes present there* », ce qui est exactement ce qu'un token fait.

**Ce qui reste refusé porte son nom** : `create_token:destination:battlefield:{role}` (un lieu que
le nœud dérive au lieu de le nommer « here ») et `:battlefield:non_unit` (359.2.d, zéro occupant).
Somme close des 14, entrantes carte par carte et remesures CPU :
[task-96](../../../../../docs/tasks/task-96-la-destination-dun-token.md#mesures).

**ET LE TOKEN N'A PAS TOUJOURS UNE CARTE POUR LE DÉCRIRE** (440.2, task-123, schéma 1.48) : cinq
familles du corpus n'ont aucune carte token, donc leur `cardId` est **SYNTHÉTIQUE** (`token:mech:unit:3`)
et leurs caractéristiques — types, Might, tags — voyagent sur l'objet créé, ce qui permet à
« *Your Mechs have +1 [M]* » de compter celui qu'une autre carte a posé
([ADR 0069](../../../../../docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md)).

**ET LE QUATRIÈME ÉNUMÉRATEUR EST ARRIVÉ PAR LA TASK-119**, derrière le même arrêt et le même
identifiant : un « *Deal 3 to all enemy units **at a battlefield*** » (355.10.b) ne déplace ni ne
crée rien — ce que le contrôleur nomme est le LIEU où sa population se trouve —, et sa liste est
**tous** les Battlefields du Board, contrôlés ou non, la carte ne restreignant rien
([task-119](../../../../../docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md#mesures)).

<a id="un-mode-injouable-nest-pas-offert"></a>
**UN MODE DONT LA 355.8 NE SATISFAIT AUCUNE CIBLE N'EST PAS OFFERT** (355.3, task-96), et c'est le
défaut de la `#la-402-3-avait-un-trou` une couche plus bas : `satisfiable()` autorise l'annonce dès
qu'**une** branche est jouable — la 355.3 fait choisir le mode APRÈS —, donc l'offre de modes doit
ne porter que ces branches-là. Sans ça, `first_mode` prenait la première, l'item restait Pending
sans qu'aucune cible soit demandée, et le paiement **levait**.

**Le lecteur est UNIQUE** : `RiftboundTargetChoice::satisfiableWithMode()` répond à l'annonce
(« au moins une ? ») et à l'offre (« lesquelles ? »). Quand il n'en reste **qu'une**, la 355.10.d.2
la pose sans demander (`RiftboundModeChoice::resolveObviousMode()`), et zéro mode jouable **lève** —
l'annonce l'aurait interdit. **Une capacité modale n'est pas filtrée** (`satisfiableAbility()` n'a
pas de variante par branche) : zéro occupant, aucun `choice` d'artefact ne compile à la racine d'une
capacité.

<a id="un-mode-pose-a-ladversaire"></a>
**UN MODE PEUT SE POSER À L'ADVERSAIRE** (355.3, 487, task-148, ⚖️ n°3 option A) : « *Each other
player chooses Cards or Runes* » (`Party Favors`) est une liste de branches que quelqu'un tranche,
donc `OptionChoiceShape` SYNTHÉTISE le nœud `choose_option` en `choice` à N modes — la stance de
« *top or bottom* » (`PlacementShape`) — et `ModeQuestion::$askedToAnOpponent` dit à qui la question
va. La 487 ne met qu'un adversaire en face, donc « *each other player* » est UN siège (355.10.d.2),
« *for each player that chooses X* » est LA branche retenue, et « *you and that player each draw 1* »
est un pas accompli par CHAQUE joueur (`byEachSeat`, 303.2.a).

**Le Process of Play d'un sort ne fait attendre que son contrôleur** (337.1) : la question posée à
un autre siège ouvre donc l'arrêt `SuspensionStage::Mode` (schéma 1.30) au siège d'en face, que
`awaitedSeat()` rend. Sa réponse REFERME l'arrêt et le Process of Play reprend chez le contrôleur —
cibles, coût qui désigne, puis pool (`RiftboundPlayCardAction` `#un-mode-a-un-autre-siege`). **Aucun
schéma ne monte** : l'arrêt, l'identifiant `mode:{rang}:{k}` et la politique `first_mode` servent
tels quels, et `SuspendedResolution::$seatIndex` porte un autre siège depuis la task-97.

**⚠️ L'ÉCART NOMMÉ est un MOMENT** (`OptionChoiceShape` `#le-moment`) : la carte fait choisir en
RÉSOLUTION, le mode se tranche à l'étape 2 — l'adversaire décide avant la fenêtre de la 359.3.c.
Aucune carte du corpus ne réagit à ce choix. **Ce qui reste refusé porte son nom** :
`choose_option:chosen_option:grant_tag` (`Ivern, Friend to All` ×2 — le tag choisi nourrit un pas de
la couche Trait, 479.2, que la task-149 n'écrit que pour une Might — `#la-couche-trait`), `choose_option:chooser:{rôle}`,
`choose_option:chosen_player:{effet}` (un pas du joueur choisi sans jumeau du contrôleur) et
`choose_option:sequence`, zéro occupant chacun. Somme close : [task-148](../../../../../docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md#mesures).

<a id="le-retrait-rend-la-parole"></a>
**UNE CAPACITÉ DÉCLENCHÉE RETIRÉE REND LA PAROLE** (383.3.a.2 + 340.2 + 346.1). Vider la Chain
retire Priority à tout le monde ; les deux sorties par RÉSOLUTION repassent par
`ChainProcess::returnToAnOpenState()`, le **retrait** ne le faisait pas — donc une déclenchée sans
cible légale, retirée pendant un **Showdown**, laissait le détenteur du Focus sans Priority et
personne ne pouvait plus faire avancer le plateau. Le Focus **ne passe pas** : la 383.3.a.2 déclare
la capacité « *to have not triggered* ». Mesuré, et le défaut est ANTÉRIEUR à la task qui l'a
atteint : **20 parties sur 30** gelaient sur `Kennen Draft` / `Shen Champion Deck`
([task-95](../../../../../docs/tasks/task-95-les-conditions-composees-dun-declencheur.md#le-gel)).

<a id="le-retrait-devant-un-item-finalise"></a>
**ET UN RETRAIT DEVANT UN ITEM FINALISÉ REND LA PAROLE À SON CONTRÔLEUR** (383.3.b.1 + 337.4 +
340.4). Les TROIS sorties de la Chain — résolution, résolution immédiate (337.2), retrait —
passent par un seul site, `ChainProcess::giveTheFloorBack()` `#la-parole-apres-un-depart` : si la
Chain garde des items et aucun Pending, le contrôleur du plus récent gagne Priority, puis
`returnToAnOpenState()` sert la Chain vide. Le retrait ne faisait que la seconde moitié : deux
`Traveling Merchant` d'un même siège bougent, le premier paie sa défausse de base et se finalise,
le second n'a plus de main (383.3.b.1) et est retiré — le premier restait finalisé sur la Chain,
`priority: null`. Mesuré : **1 partie sur 30** gelait sur `Renekton Draft` / `Zed Look At The
Moves` (graine 17), et le défaut est ANTÉRIEUR à la task qui l'a atteint
([task-147](../../../../../docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md#la-bissection)).

<a id="pas-de-drain-sous-une-resolution-ouverte"></a>
**UNE RÉPONSE QUI LAISSE LA RÉSOLUTION OUVERTE NE DRAINE AUCUN DÉCLENCHEMENT** (321, « *A cleanup
cannot occur during a Resolution* »). `detect()` pose les capacités déclenchées **sur la Chain**,
donc au-dessus de l'item suspendu : `topChainItem()` cesse alors de désigner celui que la suspension
nomme, la reprise résout le mauvais item, et la question se repose au rang 0 du premier —
indéfiniment. **Ce n'est pas une hypothèse** : une partie a bouclé sur 3 732 résolutions d'un seul
`Ride the Wind`, et ni les 2 548 tests ni la paire de référence ne le voyaient
([task-73](../../../../../docs/tasks/task-73-move-vers-une-location-choisie.md#le-gel)).

**Ce qui distingue la défausse, et c'est la règle qu'il faut relire avant de recopier un site** : la
423.1.b crie **sans** rendre de Cleanup Outstanding, donc `chooseDiscard()` peut drainer ; la 455
fait les deux. Un garde de source le tient (`CleanupTimingTest`
`#pas-de-drain-sous-une-suspension`).

**Ce que la 355.3 ajoute au genre `choice`** : le contrôleur d'un item **Pending** tranche une liste
à puces avant tout ciblage, `SuspensionStage::Mode` se lit **avant** `Target` (un mode décide
*quelles instructions existent*), le rang retenu vit dans `ChainItem::$choices` (355.15) et rien de
l'effet n'est stocké — une compilation reste une fonction pure de (`cardId`, choix figés).
L'action est `mode:{stepIndex}:{rank}` et pas `choice:`, qui porte déjà une **instance**.

**Pourquoi `reaction` est arrivée avec les sorts et pas avant — à lire une fois pour ne pas le
réimplémenter de travers.** La 337.2 fait résoudre un **Unit** ou un **Gear** *dès sa finalisation* :
les étapes 2 (Execute) et 3 (Pass) de la FEPR sont sautées, personne ne reçoit Priority, et jouer
une unité **est un seul pas**. La 359.2 le dit depuis l'autre bout — « *A Permanent leaves the Chain
and becomes a Game Object* ». La fenêtre appartient aux **sorts**.

<a id="deux-destinations-de-plus"></a>
**DEUX DESTINATIONS DÉRIVÉES DE PLUS** (448.1, task-154), relues à l'exécution comme les trois autres :
la Location de l'objet du FAIT (« *I may be moved WITH IT* », `Stealthy Pursuer` —
`EffectStep` `#avec-lobjet-du-fait`) et celle d'un objet DÉSIGNÉ à un autre rang (« *Move an enemy
unit. Then choose another enemy unit AT ITS DESTINATION* », `Dragon's Rage` —
`RiftboundEffectCompiler` `#a-sa-destination`). Pour la seconde, les deux objets sont désignés à
l'étape 2 et la destination en découle ; une seconde unité déjà à la Location de la première laisse le
Move ignoré (448.1, 359.3.e.6) — moins que la carte, jamais plus. Mesure :
[task-154](../../../../docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md#mesures).

<a id="echanger-deux-places"></a>
**« *MOVE ME TO ITS LOCATION AND IT TO MY ORIGINAL LOCATION* » EST DEUX MOVES EN UN PAS** (421.1,
task-155 ; à la racine d'une séquence depuis la task-165, `Azir, Ascendant`). `Tideturner` s'exécute par `exchangesWithSource` (`EffectStep` `#echanger-avec-la-source`) :
les deux Locations sont lues avant le premier Move, donc « *my original location* » n'est stockée nulle
part, et chacun des deux Moves crie son `move_completed` (455). C'est la Game Action Move et non le Swap
de la 434, qui échange deux valeurs numériques (`Switcheroo`) ; l'exemple de la 383.3.a est ce texte.
« *to THAT enemy unit's battlefield* » (`Zenith Blade`) est la destination d'un objet désigné à un autre
rang : `location_of_binding` se lit comme la cinquième destination dérivée (CardAst 2.164,
`RiftboundEffectCompiler` `#la-ou-est-le-designe`). Mesure : [task-155](../../../../../docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md#mesures).

<a id="un-mode-deja-choisi-ce-tour"></a>
**UN MODE DÉJÀ PRIS CE TOUR N'EST PAS OFFERT, ET UNE CAPACITÉ MODALE EST FILTRÉE MODE PAR MODE**
(355.3, 355.8, 403.3, task-154, ⚖️ n°1 en A, schéma 1.63). « *Choose one you've not chosen this turn* »
(`Udyr, Wildman`) s'écrit `modeRestriction: not_chosen_this_turn` (CardAst 2.163) ; le mode retenu entre
au registre du tour (`TurnLedger` `#les-modes-deja-choisis`) et tombe avec lui. Un lecteur unique
(`RiftboundTargetChoice::abilityModeIsOpen()`) sert l'offre d'activation et l'offre de modes : un mode
sans cible ou déjà pris n'est pas offert, et l'activation ne l'est plus quand aucun ne l'est. L'idiome
[Repeat] (« *you haven't already chosen* », `Curtain Call`) garde son aveu. Mesure :
[task-154](../../../../docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md#mesures).

<a id="la-champion-zone"></a>
**LA CHAMPION ZONE EST UNE DESTINATION, VÉRIFIÉE VIDE À CHAQUE CARTE** (108.3.c.1, 103.3.a.3, task-159 —
`Hallowed Tomb`). `PlacementDestination::ChampionZone` ; `PlaceInZone` ne déplace rien quand la zone du
propriétaire est occupée, donc une seconde copie reste au Trash. Le Chosen Champion est un STATUT posé au
montage sur la carte et sur ses copies du même nom (`CardInstance` `#chosen-champion`, schéma 1.66,
ADR 0097), lu comme critère de cible (`TargetState::ChosenChampion`). Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="vers-ou-depuis-la-base"></a>
**« *MOVE A FRIENDLY UNIT TO OR FROM ITS BASE* » EST UNE BRANCHE DÉTERMINÉE PAR L'ÉTAT** (144.4.a, 144.4.b,
421.1, task-160 — `Unforgiven`). `ToOrFromBaseShape` fond les deux modes : l'unité seule est désignée, et
`EffectStep::$movesToOrFromBase` la mène à sa Base quand elle est à un Battlefield, ou pose la question de la
451.1 bornée aux Battlefields quand elle est à sa Base. Mesure : [task-160](../../../../../docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md#mesures).

<a id="un-choix-niche"></a>
**UN `CHOICE` NICHÉ DANS LA SÉQUENCE DE RACINE EST LE MODE DE L'EFFET ENTIER** (355.3, task-164 — `Angle Shot` :
« *Attach that Equipment … or detach that Equipment …* »). `NestedChoiceShape` `#distribuer` : « A, (B ou C), D »
devient « (A, B, D) ou (A, C, D) », donc les rangs se lisent sur l'effet retenu. Deux `choice`, ou un `choice` plus
profond, gardent `choice:nested`. Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="attacher-entre-deux-designes"></a>
**ATTACHER OU DÉTACHER ENTRE DEUX OBJETS DÉSIGNÉS** (435, 435.1.f, 436, 436.1.a.1, 436.4.a, task-164).
`ExecutableEffect::Detach` et `EffectStep::$attachesToStep` (`#entre-deux-designes`) : la carte de `boundToStep`
s'attache au Top-Most désigné à un autre rang, ou à la SOURCE (`attachesChosen`, « *attach it to me* », `Rell`) ;
détacher ne défait que le lien avec CE Top-Most, ou le lien courant quand la carte n'en nomme aucun (`Veiled
Temple`). `EffectExecutor` `#lier-deux-designes` passe par `Attach::perform()` (435.1.f). Écrit une fois pour
`Azir`, `Strike Down`, `Relentless Pursuit`, `Grandmaster at Arms`, `Forge of the Fluft`. Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="detacher-une-de-ses-armes"></a>
**« *THEN DETACH AN EQUIPMENT FROM IT* » DÉSIGNE UN DE SES EQUIPMENT** (436, 436.3, task-167 — `Strike Down`) :
un `detach` dont la cible est « *an Equipment* » et le Top-Most un rang lié devient une désignation bornée par
`attachedToStep` (`10-ciblage.md#attache-au-designe`), faite à l'étape 2 et non à la résolution (écart nommé,
celui d'`Azir`) ; une unité qui n'en porte plus à la résolution ne détache rien (436.1.a.1). Mesure :
[task-167](../../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="la-ou-sont-les-siens"></a>
**« *MOVE AN ENEMY UNIT TO A LOCATION WHERE THERE'S A UNIT WITH THE SAME CONTROLLER* » BORNE LA QUESTION DE LA 451.1**
(451.1, 198.1, 448.1, task-168 — `Temptation`). `EffectStep::$destinationHoldsAFellow` : `destinationsForStep()` ne garde
que les Locations — un Battlefield ou la Base de ce contrôleur (198.1) — où une AUTRE unité du contrôleur de l'objet
déplacé se trouve, sur le Board de l'instant ; l'origine n'en est jamais (448.1). La grammaire écrit le lieu
`battlefield` pour le mot « *location* » : la Base est lue par la règle. Mesure : [task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="leurs-proprietaires"></a>
**« *RETURN X AND Y TO THEIR OWNERS' HANDS* » : CHACUN CHEZ LE SIEN** (056, 056.2, 186.1, task-168 — `Beast Below`,
`Star-Crossed`). La grammaire donne à la seconde moitié sa propre liaison (`ActionEffectParser::rebindSharedOwner()`)
au lieu de recopier celle de la première ; un token renvoyé cesse d'exister (186.1). Mesure : [task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="un-battlefield-open"></a>
**« *MOVE ANY NUMBER OF YOUR UNITS TO AN OPEN BATTLEFIELD* » : LA QUESTION DE LA 451.1 BORNÉE AUX BATTLEFIELDS OPEN**
(170.11.c, 451.1, 355.13, task-169 — `Bard, Mercurial` ×3). `EffectStep::$destinationIsOpen` : `destinationsForStep()`
ne garde que les Battlefields sans unité ni contrôleur ; aucun, aucun Move (359.3.e.6). UNE case pour toutes les
unités du rang (`EffectExecutor` `#n-objets-une-case`) : la légalité de chacune est lue AVANT le premier départ, la
case était open quand elle a été nommée. Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-filtre-de-lieux"></a>
**« *TO A BATTLEFIELD YOU CONTROL* », « *TO AN OCCUPIED ENEMY BATTLEFIELD* », « *WHERE YOU HAVE UNITS* » : UN FILTRE DE
LIEUX** (451.1, 355.4, 170.11.a, 199.1, task-192 — `Call to Battle`, `Maduli the Gatekeeper`, `Moonfall` ; `Shadow
Dash` et `Resonating Strike` en VEN, `Cataclysm` en RAD). `LocationFilter` dit d'un Battlefield son contrôleur (lu sur
le Battlefield, jamais sur son carton) et ce qui l'occupe (« *occupied* » = une unité présente ; la grammaire l'écrit
`containsFilter`, CardAst 2.170). UN filtre, lu à deux endroits : la destination d'un Move
(`EffectStep::$destinationFilter`, par `destinationsForStep()`) et un Battlefield désigné
(`TargetRequirement::$battlefieldIs`, par `RiftboundTargetView`). Une destination liée (« *the same battlefield* ») est
inscrite au rang du Move, là où son objet est arrivé. Mesure : [task-192](../../../../../docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md#mesures).

<a id="la-condition-de-la-destination"></a>
**« *MOVE ME TO … IF MY MIGHT IS GREATER THAN THE TOTAL MIGHT OF ENEMY UNITS THERE* » SE LIT À LA CASE NOMMÉE**
(359.3.f.2, 451.1, task-192 — `Maduli the Gatekeeper`). `MightAgainstDestination` compare deux montants dérivés — la
Might courante de l'objet déplacé, la somme des Might courantes d'une population à la destination —, lue après la
réponse et juste avant le Move (`EffectStep::$destinationGate`) ; fausse, le Move n'a pas lieu. La 377.2.b ne s'y
applique pas : la carte ne conditionne pas l'activation, elle pose un « *if* » sur l'instruction.

<a id="echanger-deux-designes"></a>
**« *MOVE EACH TO THE OTHER'S LOCATION* » : DEUX DÉSIGNÉS ÉCHANGENT LEURS LOCATIONS** (421.1, 816.3, task-192 —
`Smoke and Mirrors`). Le jumeau d'`#echanger-deux-places` entre deux objets désignés (`EffectStep::$exchangesWithStep`) :
les deux Locations sont lues avant le premier Move, et « *if at least one of them has [Temporary]* » se lit à
l'exécution par `KeywordsResolver::has()` (imprimé, accordé à durée ou en continu). Mesure : [task-192](../../../../../docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md#mesures).

<a id="vers-ta-base"></a>
**« *MOVE AN ENEMY GEAR TO YOUR BASE* » : LA BASE DU SIÈGE DE L'INSTRUCTION** (451.1, 740.1.a, task-169 — `Akshan,
Mischievous`). `role: controller` sur une cible ennemie n'a qu'une lecture — le corpus écrit `controller_of_binding`
pour « *their base* » — donc `EffectStep::$movesToControllersBase` et `StandardMove` `#la-base-dun-autre`. L'objet
peut se trouver un instant dans une Base qui n'est pas celle de son contrôleur ; la 323.6 l'en rappelle au ménage.
Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-lieu-du-fait"></a>
**« *MOVE ME TO THAT BATTLEFIELD* » EST LE LIEU OÙ LE FAIT EST ARRIVÉ** (383.4.a, 424.1, task-181 — `Vex, Mocking`) : le
Stun note la Location de l'unité étourdie (`EventFact::At`, schéma 1.79), et la destination « *with it / that
battlefield* » la lit avant le plateau — l'unité a pu mourir ou bouger depuis. Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="la-ou-le-move-est-parti"></a>
**« *PLAY A SPRITE THERE* » NAÎT À L'ORIGINE DU MOVE** (421.1, 197, task-181 — `Lillia, Fae Fawn`) :
`CreatedToken::$atTheMoveOrigin`, lu sur `moved_from` à la résolution, Base comprise ; un fait sans origine fait
ignorer l'instruction. Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="la-ou-le-fait-a-eu-lieu"></a>
**« *PLAY A READY REFLECTION UNIT TOKEN THERE. IT BECOMES A COPY OF ANOTHER UNIT THERE* » : LE BATTLEFIELD DU FAIT**
(383.4.c, 383.4.d, 440.2, 479.1, 355.5, task-208 — `Deceiver`). Sous une conquête ou une tenue, « *there* » est le
Battlefield objet du fait : le jeton y naît (`CreatedToken` `#la-ou-le-fait-a-eu-lieu`), et la source de copie est une
DÉSIGNATION de l'item parmi les unités qui s'y trouvent (`RiftboundEffectCompiler` `#la-source-est-une-designation`,
`atEventLocations`, `RiftboundTargetChoice` `#la-ou-le-fait-a-eu-lieu`) ; « *another* » est le jeton, qui n'existe pas
encore quand elle se choisit. Mesure : [task-208](../../../../../docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md#mesures).

<a id="le-tag-choisi"></a>
**« *CHOOSE BIRD, CAT, DOG, OR PORO. I GAIN THAT TAG* » EST UN MODE PAR OPTION** (355.3, 479.2.a, task-185 — `Ivern,
Friend to All`, schéma 1.82, [ADR 0117](../../../../../docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md)) : le pas qui réemploie l'option est écrit avec SA valeur dans chaque branche
(`OptionChoiceShape` `#ivern`), `GainTagInstruction` pose le tag sur la source (`CardInstance` `#les-tags-gagnes`), et
tout lecteur de tags l'entend. Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="nommer-en-resolution"></a>
**« *NAME A SPELL* », « *NAME A TAG* », « *CHOOSE ANOTHER FRIENDLY UNIT* » SONT UN SEUL ARRÊT** (762, 763, 355.5,
task-204 — `Fallen Feline`, `The List`, `Shady Spectacles`, schéma 1.90, [ADR 0130](../../../../../docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md)) :
`SuspensionStage::Naming`, une résolution arrêtée pendant que son contrôleur nomme une valeur d'un vocabulaire FERMÉ
(`NamingVocabulary` — les noms des sorts du corpus, `TagVocabulary`, les autres unités amies du Board), énuméré par
`RiftboundNamingChoice` et répondu par `name:{étape}:{k}` ; la valeur est écrite sur la SOURCE, clefée par la capacité
qui nomme (`CardInstance` `#ce-qui-a-ete-nomme`), et relue par trois lecteurs : le sort nommé refusé aux adversaires
(`PermissionRestrictions` `#le-sort-nomme`), la cible « *with the named tag* » (`TargetRequirement` `#du-tag-nomme`) et
la copie tenue par un attaché (`CopyOf` `#tant-que-attache`, rendue par le Cleanup). Le moment est celui de l'item qui
résout — la déclenchée de pose, ou l'`[Equip]` de la carte pour « *As this is attached* » (`AttachedChoiceShape`). La
politique CPU `most_read_name` lit une vue publique et avoue `first_offered_name`. Mesure : [task-204](../../../../../docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md#mesures).

<a id="deviner-un-type"></a>
**« *CHOOSE AN OPPONENT. THEY GUESS A CARD TYPE* » EST LE MÊME ARRÊT, SERVI AU SIÈGE DÉSIGNÉ** (760, 103.3, 412.1, task-228 —
`Scrutinizing Scope`, schéma 1.104) : le quatrième vocabulaire `card_type` offre unité, gear, sort (⚖️ n°4 en A,
`RiftboundNamingChoice` `#trois-enumerateurs`) ; la question va au joueur que le pas `choose` a désigné
(`EffectStep::actingSeat()`, `RiftboundEffectCompiler` `#lautre-siege-nomme`), sa vue CPU y répond, et la valeur reste
écrite sur la source. « *If it has that type* » la relit sur la carte révélée (`BoundObjectHasNamedType`, couche 0). Mesure : [task-228](../../../../../docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#mesures).

<a id="plusieurs-modes"></a>
**« *CHOOSE TWO —* » EST UNE QUESTION DE LA 355.3 DONT LES RÉPONSES SONT LES PAIRES** (task-214 — `Encore`) : chaque paire
est la suite de ses deux modes dans l'ordre imprimé (`RiftboundEffectCompiler` `#plusieurs-modes`, CardAst 2.183
`count`). Mesure : [task-214](../../../../../docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#mesures).

<a id="le-jeton-deploye"></a>
**UN JETON GEAR `[DEPLOY]` NAÎT À UN BATTLEFIELD CHOISI** (440.2.b.1 / 830.1.b, task-222 — le `Bomb` de la 187.12) : « *play a
Bomb gear token to a battlefield* » fait `choosesLocation` (`RiftboundEffectCompiler::tokenDestination()`), et
`PlayDestinations::forToken()` n'offre que les Battlefields quand le token porte `[Deploy]` (`tokenDeploys()`, lu sur son
artefact de règle) ; `CreateToken::place()` ne pose Contested que pour une unité (190.3.a). Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

<a id="le-move-dun-gear"></a>
**UN GEAR `[DEPLOY]` SE DÉPLACE PAR UN EFFET** (830.1.b.2, 448.1, 452, task-222 — `Command: Attack`) : la liste de
`StandardMove::destinationsByInstruction()` vaut pour tout objet du Board, et le Move d'un gear non-unité ne conteste rien
(452 : « *the Unit or Units that moved* »). Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

<a id="show-off-a-letape-2"></a>
**`[SHOW OFF]` EST UN ARRÊT DE L'ÉTAPE 2, POSÉ AVANT LES MODES ET LES CIBLES** (832.1.c, 832.1.c.2, 355.1, task-224, schéma
1.102, [ADR 0147](../../../../../docs/adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md)) :
`SuspensionStage::ShowOff`, une question par instance (832.2), ouverte TOUJOURS sur l'item Pending par
`RiftboundPlayCardAction::play()` (`#show-off-avant-tout`). UNE offre à deux parts — les cartes de la main que l'« *[Object]* »
admet, les permanents AMIS du Board qu'il admet — et `show_off:{rang}:decline` toujours offert (`RiftboundShowOffChoice`
`#deux-parts`) ; une réponse après laquelle une instruction n'aurait aucune cible n'est pas offerte (355.8,
`#la-355-8-apres-le-montre`). « *Pick* » n'est pas « *choose* » (355.7) : clef `shown_off:{rang}`, jamais `target:`. La
part de la main se tait devant l'autre siège (108.7). Un siège CPU répond par `OptionalCostPolicy::performs()` (le « *you
may* » nu, l'aveu décline). Mesure : [task-224](../../../../../docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md#mesures).

<a id="un-mode-garde"></a>
**UN MODE DONT LA CONDITION EST FAUSSE RESTE SERVI, NON SÉLECTIONNABLE** (355.3, task-227 — `Demon Shade`, CardAst 2.189
`modeConditions`, ⚖️ n°2 en A précisé) : la condition se compile par le lecteur des conditions d'instruction
(`RiftboundEffectCompiler` `#un-mode-garde`, `ModeQuestion::$conditions`) et se lit au Board de l'étape 2
(`RiftboundModeChoice` `#un-mode-garde-reste-servi`) : le mode n'est pas une action offerte, `awaiting.detail.modes[]`
le porte avec `selectable: false` et sa `reason`, et `mode:{étape}:{rang}` posté pour lui est refusé (`422`,
`action_not_offered`, 355.3). La question se pose même quand un seul mode reste sélectionnable ; un siège CPU y répond
`only_legal_action`. Une annonce n'est légale que si un mode à condition vraie a ses cibles (`#par-mode`). Mesure : [task-227](../../../../../docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#mesures).

<a id="la-taxe-dun-move"></a>
**« *OPPONENTS MUST PAY [1][A] TO MOVE ONE OR MORE UNITS TO THIS BATTLEFIELD* » EST UN COÛT APPLIQUÉ QUE LE MOTEUR PAIE**
(204.4.b, 204.4.c, 445.1, 740.1.b, 830.1.b.1, task-229 — `Gravity Field`) : relu à chaque question (`AppliedMoveCosts`
`#rien-nest-stocke`), payé par le siège qui CAUSE le Move — jamais le contrôleur de l'unité déplacée, et jamais le
contrôleur de la source (`#le-payeur`, ⚖️ n°2 en B précisé). Au Standard Move, la destination taxée n'est offerte que si le
pool la couvre et `perform()` la paie (`StandardMove` `#la-taxe`, `moves[].costs`) ; au Move par effet, le point d'entrée
unique `byInstruction()` abandonne le pas et pose la question au payeur (`ReplacementSite` `#le-site-dune-taxe`, ses taps
445.2.c), un refus fait tomber le Move et le reste du pas continue (`#la-taxe-par-effet`). Un paiement par cause : le
déclencheur du Move payé est couvert vers ce même Battlefield (`EventFact` `#la-taxe-payee`, `#un-paiement-par-cause`).
Deux Moves séparés paient deux fois ; un Move SIMULTANÉ (144.3) est une action et paie une fois (`AppliedMoveCosts`
`#un-move-groupe`). Un siège CPU tape puis paie ce qu'il couvre (`pays_applied_cost_it_covers`). Mesures : [task-229](../../../../../docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md#mesures),
[task-232](../../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232).

<a id="le-move-simultane"></a>
**LE STANDARD MOVE DE PLUSIEURS UNITÉS EST UNE ACTION** (144.3, 144.3.a, 144.3.b, 144.3.c, 455 — `Seraphine, Inspiring`,
`Gravity Field`, `Mageseeker Investigator`) : par destination, le groupe MAXIMAL des unités prêtes qui peuvent y aller par
leur propre Standard Move, d'où qu'elles partent, offert si le pool couvre la taxe de l'action entière
(`StandardMove` `#le-move-simultane`, `RiftboundMoveView::simultaneous()`, identifiant `moves:{id},{id}…:{location}` —
`RiftboundTurnActions` `#moves`). L'action épuise les unités en UN acte (`#un-acte-depuisement`), paie la taxe une fois,
fait arriver et crier chaque unité, puis UN Cleanup. Un sous-groupe se compose par des Moves seuls ; aucun siège CPU ne
la choisit (`MainPhaseActionKind::MoveGroup` `#le-cpu-ne-le-choisit-pas`, ni en regardant plus loin) ; l'écran ne sait pas
la composer (`plateau.md` `#un-move-groupe`). Mesure : [task-232](../../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232).
