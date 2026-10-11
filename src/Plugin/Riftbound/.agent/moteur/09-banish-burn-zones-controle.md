# Moteur Riftbound — Banish, Burn, changement de zone, changement de contrôle

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 1080 à 1243 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="le-banish"></a>
**LE BANISH (428) EST ÉCRIT, ET CE N'EST NI UN KILL NI UNE DÉFAUSSE** (task-94) : la 428.2.a et la
428.2.b écartent les deux routes voisines en toutes lettres, donc `Game/Action/Banish` est une Game
Action à elle — aucun `permanent_killed` n'est crié, aucun Deathknell (808.1.d) ne part, et la carte
ne passe **pas** par le Trash (un « *when a card arrives in your trash* » ne voit rien).

**Son unique écart de FORME avec le Kill est la zone d'origine** : la 429.2.a borne le Kill au Board,
la 428.1 écrit « *from any other zone* » — d'où la **Chain** comme origine d'un « *Banish this* »
qu'un sort écrit dans son propre texte. La sortie de la 359.3.d trouve alors un item **sans carte**
à trasher, et ce `null` est un fait plutôt qu'un défaut (⚖️ n°2, option A ; `LeaveChain`
`#deja-partie`) : c'est la réserve « *not instructed by its own execution* » de la 829.1.b.1 lue à
l'endroit.

**`GameEvent::Banish` est le vingt-sixième émetteur**, un cri par CARTE (la forme du Kill), et
`UnemittedEvent::Banish` quitte la table. **Le compteur d'inertie n'a pas bougé pour autant** — il
vaut 4 avant comme après —, ce qui est la troisième fois qu'un `NoProducer` est levé sans qu'aucun
chiffre de couverture bouge : les deux écoutantes du corpus butaient ailleurs
([task-94](../../../../../docs/tasks/task-94-banish-puis-rejouer.md#mesures)).

<a id="le-burn"></a>
**LE BURN (441) EST ÉCRIT, ET IL PORTE SON PROPRE BURN OUT** (task-79) : les N cartes du dessus du
Main Deck vont au Trash de leur propriétaire (441.1, 127.1) et la 441.4 est la 432.1.b — brûler ce
qu'on peut, `BurnOut::forPlayer()` (432.2.b recycle le Trash **entier**, y compris ce qu'on vient
d'y mettre ; 432.2.c donne un point), puis achever depuis le deck reconstitué. Un « *Burn 3* » sur
un deck de deux laisse donc **une** carte au Trash, et c'est le règlement qui le veut.

**Sa boucle est bornée par `amount`, et cette borne est NATURELLE** — un Burn Out ne s'obtient qu'en
devant une carte —, là où `TurnDraw` n'a aucune borne de ce genre et se donne le Victory Score plus
un en **levant** au-delà. Un deck **et** un trash vides (432.3) atteignent simplement la borne, et
« *as many as possible* » vaut alors zéro.

**Le fait est crié UNE fois par ACTE** (441.1.a, `GameEvent::Burn` — le vingt-cinquième émetteur),
source `null` et cartes brûlées en participants, la forme du Reveal : la 441.2 décrit **une** action
qui déplace X cartes. Un Burn Out au milieu ne coupe pas l'acte en deux. **`burn_out` n'a toujours
aucun `case`** — aucune carte du corpus ne l'écoute.

**QUI brûle est le siège qui ACCOMPLIT l'action** (412.1) : le contrôleur de la résolution pour
« *When **you** play me, [Burn 2]* », le joueur DÉSIGNÉ pour « *Choose a player. **They** [Burn
1]* » (`Blade Twirler`, ven-002-166) — voir `#choisir-un-joueur`.

<a id="une-carte-change-de-zone"></a>
**UNE CARTE CHANGE DE ZONE PAR INSTRUCTION, ET AUCUNE GAME ACTION NE LE NOMME** (108, 124,
task-129). Douze textes du corpus demandent le même geste sous **deux verbes** — « *return a spell
from your trash to your hand* », « *put a card from your hand on the top or bottom of your Main
Deck* », « *put it in your trash* », « *its owner places it on the top or bottom of their Main
Deck* » — et ce n'est ni un Recycle (417, toujours au FOND et toujours au Main Deck), ni une
défausse (423.1, « *from their hand* »), ni un Recall (457, qui va à la Base), ni un Banish (428).
`ExecutableEffect::PlaceInZone` cite donc le **fait** (124), la stance de `Return`.

**UN handler, quatre destinations, un vocabulaire FERMÉ** (⚖️ n°1, option A) :
{@see \App\Plugin\Riftbound\Game\Effect\PlacementDestination} porte `hand` (108.7), `trash`
(108.2), `deck_top` et `deck_bottom` — le Main Deck en vaut **deux** parce que la 108.2 en fait une
zone **ORDONNÉE**, et le geste passe par le point de passage de la 124.1 (`ZoneTransfer`), donc la
cessation d'un token (186.1) est gratuite. **La zone d'arrivée est TOUJOURS celle du PROPRIÉTAIRE**
(127.1) : `Keeper's Verdict` prend une unité **ennemie** et la fait poser sur le deck de son
propriétaire, jamais sur celui du contrôleur de la résolution.

**`return … from your trash` entre par CE handler, et l'aiguillage se lit sur la FORME** : le
règlement ne définit ni « return » ni « put », et `EffectDictionary.json` les classe tous les deux
`MOVE_ZONE`. Un `return` **sans** origine hors Board reste le *bounce* de la 124 (task-53, un objet
du **Board** qui repart en main) ; dès qu'un `fromZone` nomme le Trash ou une main, c'est une
**carte** que la 355.9.a fait désigner dans une zone — la famille dont le règlement donne l'exemple
mot pour mot (« *"Recycle a unit from your trash" targets a unit card in your trash* »), et la zone
balayée est celle que la task-88 avait écrite ({@see \App\Plugin\Riftbound\Service\GameSetup\PlacementShape}
`#deux-verbes-un-geste`).

**« *ON THE TOP OR BOTTOM* » EST UN CHOIX DE MODE** (355.3, ⚖️ n°2 option A), et c'est un **second
producteur** de `ModeQuestion` plutôt qu'un dixième arrêt : le compilateur SYNTHÉTISE un nœud
`choice` à deux branches avant tout aplatissement, donc `SuspensionStage::Mode` (schéma 1.30),
l'identifiant `mode:{rang}:{k}`, `resolveObviousMode()` et la politique `first_mode` servent tels
quels — la stance de la task-88 pour `Location`, un arrêt et deux énumérateurs. **Le rang 0 est le
dessus**, donc l'aveu prend le dessus. **Une destination écrite seule ne demande rien** : une
question à réponse unique ne se pose pas.

**Le LABEL d'un pas porte sa destination** ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep}
`#le-label-dun-pas`) : deux modes étiquetés `place_in_zone` seraient un choix dont rien ne dirait ce
qu'il tranche. Ses trois lecteurs sont ceux qui PUBLIENT — l'offre de modes, la couverture, et le
`detail.steps` d'une résolution consignée.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** : la destination vit sur le pas compilé, et une
compilation reste une fonction pure de (`cardId`, choix figés).

**CE GESTE NE CRIE RIEN**, et c'est mesuré plutôt qu'oublié : aucun `GameEvent` de ce moteur ne
nomme « une carte a changé de zone » — `Discarded` dit une défausse, `Recycle` un recyclage —, et en
crier un affirmerait un fait que la carte n'écrit pas, la faute que la 428.2.a interdit au Banish.
Un émetteur s'ajoutera avec la carte qui l'écoute.

**Ce qui reste refusé porte son nom** : `place_in_zone:pool_selection` — **sans occupant depuis la
task-136** (`Stacked Deck` ENTRE : « *Put 1 into your hand* » ne désigne toujours RIEN, mais sa
PLACE dans la séquence le dit, entre le regard et « *the rest* » —
`#choisir-dans-un-lot-regarde`) —, `return:from:trash:owner:none` (`Shadows of the Past`,
dont la grammaire perd le propriétaire de la zone — l'inventer dirait plus que la carte),
`{effet}:to:{zone}` (le Bannissement et la Champion Zone ne sont pas des destinations de ce
vocabulaire), `{effet}:amount` (« *put 2 cards* », zéro occupant — la 355.15 range UNE cible par
rang) et les deux formes de position que la 355.3 ne saurait trancher (`:position:several`,
`:position:in_mode`), zéro occupant chacune. Somme close des onze cartes, les deux paires CPU et le
compte par destination :
[task-129](../../../../../docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md#mesures).

<a id="le-controle-qui-change"></a>
**LE CONTRÔLE D'UN OBJET CHANGE, ET TOUT LE RESTE SE RELIT** (189, 127.1, 457 — task-130).

```
189.   Control is the association between a Game Object and the player who has the ability to use
       it or make decisions for it.
127.1. The Owner of a card is the player whose deck it started the game in. Ownership never changes.
457.   A Recall is when a Permanent is relocated from anywhere to its Base without it being a Move.
```

`gain_control` écrit `CardInstance::setController()` — **un champ DÉJÀ stocké**, donc **aucun schéma
ne monte** (⚖️ n°1, option A) — et ne touche à rien d'autre : la garnison d'un Battlefield est une
liste d'instances dont le camp se lit sur `controllerIndex()` (740.1.a), donc « friendly », les
passives amies, le Contested (190.3.a, « *or otherwise becomes present there* »), les désignations de
Combat (466.2.c.3.a, reposées par le ménage de la 323.2) et la perte d'un lieu sans unité (190.4.c,
323.5) **se relisent** au passage suivant.

**`lose_control` est le même verbe à l'envers, et la règle ne laisse qu'une valeur** : le contrôle
revient au **PROPRIÉTAIRE** (127.1). Un champ « contrôleur d'origine » — l'option B — aurait redit ce
qu'`ownerIndex()` dit déjà. Conséquence gratuite : un objet PRIS puis tué va au Trash de son
propriétaire (429.2), jamais à celui du preneur.

**LE NOUVEAU CONTRÔLEUR EST LE SIÈGE QUI ACCOMPLIT** (412.1) : le contrôleur de la résolution pour
« *Take control of it* », le joueur DÉSIGNÉ pour « *Choose a player. **They** gain control of this* »
(`Glowstone`) — d'où `gain_control` en SIXIÈME entrée de `performedByChosenSeat()`
(`#choisir-un-joueur`).

**`recall` (456-460) ENTRE AVEC EUX, et il le fallait** : les trois cartes écrivent « *… and recall
it* », donc sans un mot du vocabulaire des EFFETS ce chantier n'aurait ouvert personne. Le geste
existait depuis la task-120 et servait trois sites (323.6, 468.1.a.2, le Replacement de mort de la
370) ; ce qui manquait était une façon pour une **carte** de le demander — la situation de `Recycle`
avant la task-99. Il est le SEPTIÈME de la 412.1 et **son acteur ne décide de rien** : la 457 nomme
la Base de l'OBJET, que le `gain_control` du rang précédent vient de changer, et c'est l'ordre du
texte (359.3.d) qui rend « *their base* » vrai sans une ligne.

**AUCUN FAIT N'EST CRIÉ**, et c'est mesuré plutôt qu'oublié : `GameEvent` n'en porte aucun pour la
189, et **aucune carte du corpus n'écoute un changement de contrôle** — un émetteur sans écouteur est
ce qu'`UnemittedEventTest` mesure dans l'autre sens. Aucun `move_completed` non plus : la 458 écrit
qu'un Recall n'est pas un Move.

**Une clause qui REDIT la liaison est lue** (359.3.e.14) : « *Lose control of **that unit*** »
recopie la classification du pas lié, ce que `boundToStep()` refuse (une liaison ne décrit rien). La
redescription n'a pas le droit de **RESSERRER** — un filtre posé sur un objet déjà figé (355.15) ne
serait vérifié par personne —, d'où `:redescribes:narrows`, `:redescribes:{champ}` et
`:redescribes:shape`.

**`Hostile Takeover` ENTRE DEPUIS LA TASK-138, et le CHAMP que la 130 nommait est écrit** (schéma
1.52) : `DelayedAbility::$targetInstanceId` dit ce que l'effet retardé **VISE**, à côté de
`$boundToInstanceId` qui dit ce que son DÉCLENCHEUR **surveille** — les confondre ferait lire
`ending_step_started` comme « concerne cette unité », c'est-à-dire une capacité qui ne partirait
jamais. Le rang est résolu à l'**inscription**, au seul instant où la table de la 355.15 est encore
là (393), et voyage jusqu'à la résolution par l'identité de l'item
(`#un-fait-de-nimporte-quel-siege`).

<a id="le-controle-dun-sort"></a>
**LE CONTRÔLE D'UN SORT CHANGE SUR LA CHAIN, ET SES CIBLES SE REFONT** (191.3, 751-755, task-162 —
`Mystic Reversal`, schéma 1.68, [ADR 0099](../../../../../docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md)).
« *Gain control of a spell* » vise la Chain (355.9.a.2) et transfère le contrôle de l'ITEM
(`ChainItem::transferControl()`, seul écrivain de `controllerIndex`) ; le siège qui l'a JOUÉ reste lu
par le `card_played` de sa résolution (`playedBy`, 420.4.a). « *You may make new choices for it* » est
l'arrêt `new_choices` (`NewChoicesInstruction` `#un-arret-par-rang`) : le mode puis les cibles de l'item sont
défaits et TOUS refaits (753) — le mode par la question de la 355.3 parmi ceux qui gardent des cibles légales
(753.1, `RiftboundModeChoice` `#refaire-le-mode`), chaque rang par la question de cible de la finalisation, sans coût
(755), l'ancienne cible comprise parmi les candidates ; une réponse unique est prise d'office (355.10.d.2), chaque
cible crie `chosen`, la même comprise (754). <a id="nouveaux-choix-nies"></a>**Aucun choix légal NIE l'instruction**
(753.2, `NewChoicesSettlement::Negated`) : l'item reprend tous ses choix d'origine et rien ne crie. Le « *may* » n'a pas
de réponse à lui ([task-226](../../../../../docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md#ecarts)). Un mode choisi par un AUTRE joueur (`Party Favors`) n'est pas refait, et les destinations
se choisissent déjà à la résolution (451.1). Une capacité sur la Chain garde son
refus, `gain_control:on_chain` (191.5.b). Mesure : [task-162](../../../../../docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md#mesures).

**Un gear ATTACHÉ qui changerait de contrôleur (718.5) a ZÉRO occupant**, mesuré :
`Glowstone` est un gear **sans tag**, donc jamais un Equipment, et aucun chemin ne l'attache.

**⚠️ AUCUNE PARTIE DU CORPUS N'EN JOUE, et c'est mesuré** : aucune des 37 listes ne porte l'une des
quatre cartes, donc les deux paires CPU rendent **zéro** changement de contrôle et zéro retour au
propriétaire — les chiffres sont identiques avant et après, graine par graine. Somme close des
quatre, les deux paires et le verdict e2e :
[task-130](../../../../../docs/tasks/task-130-le-controle-qui-change.md#mesures).


<a id="tant-que-la-source"></a>
**« *YOU CONTROL IT UNTIL I LEAVE THE BOARD* » : UN CONTRÔLE BORNÉ PAR LA SOURCE** (479.2.a, 391.5.b, 323.6, task-169
— `Akshan, Mischievous`, ⚖️ n°2 de la task-167 en A). L'exécuteur écrit le contrôle sur l'objet et pose un effet actif
`gain_control` / `while_source_on_board` dont `amount` est le siège d'avant ; le Cleanup (`#rendre-le-controle`) le
retire quand la source n'est plus sur le Board et rend le contrôle, puis la 323.6 rappelle l'objet chez son
contrôleur. Une source partie avant la résolution ne prend rien. Schéma 1.73, [ADR 0107](../../../../../docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md).
Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="banni-avec"></a>
**« *BANISHED WITH THIS* » EST UNE PROVENANCE** (428.3, 428.3.a, 396, 398, task-170 — `The Zero Drive`). Toute instruction
de bannissement note l'objet dont elle vient sur la carte bannie (`CardInstance` `#banni-par`, schéma 1.74) ; un
changement de zone l'efface. « *Banish this* » est un coût de la source (`ActivationCost::Banish`, sans provenance).
« *Play all units banished with this* » joue chacune au même rang, une case par carte, dans l'ordre des Bannissements
(`PlayCard` `#chaque-carte-bannie`). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="joues-de-retour"></a>
**« *BANISH THAT MANY UNITS YOU CONTROL, THEN FOR EACH, ITS OWNER PLAYS THAT UNIT BACK TO THE SAME LOCATION OR TO THEIR
BASE* » EST UN GROUPE DE X DÉSIGNATIONS PUIS LE JEU DE CHAQUE BANNIE** (204.2, 355.5, 428.3, 420.3, 412.1, 448.1, task-220 —
`Chronobreak`) : le X déclaré (`#un-montant-choisi`) fait N désignations distinctes et obligatoires
(`TargetRequirement::withExactly()`), puis chaque carte que la source a bannie est jouée par son propriétaire, sans coût,
vers sa case d'avant le Banish ou sa Base (`LimitedPlayDestination` `#la-meme-case-ou-la-base`), une question de case par
carte, dans l'ordre de désignation (`RiftboundEffectCompiler` `#joues-de-retour`). La question va au contrôleur de
la résolution, pas au propriétaire. Mesure : [task-220](../../../../../docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md#mesures).

<a id="bannies-avec-moi"></a>
**« *IF THERE ARE FOUR SPELLS BANISHED WITH ME, PUT EACH IN ITS TRASH* » LIT LA MÊME PROVENANCE** (428.3, 124, task-186
— `Virtuoso`) : un compte au Bannissement de ce que la source a banni (`BanishedWithTheSource`), posé à la source
(359.3.f.1), et le rangement de chacune au Trash de son propriétaire (`CardPlacement` `#bannies-avec-moi`). Mesure :
[task-186](../../../../../docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md#mesures).

<a id="bannir-depuis-une-zone"></a>
**BANNIR DEPUIS UNE ZONE HORS BOARD, PUIS JOUER CE QU'ON A BANNI EN PAYANT** (428.1, 428.2, 428.3, 108.6, task-193 —
`Cursed Sarcophagus`). « *Banish all units from your trash* » désigne au Trash du contrôleur (`RiftboundEffectCompiler`
`#bannir-depuis-une-zone`) ; le Banish cherche la carte dans toute zone et la marque de la source. « *Play a unit
banished with this. (You must pay its costs.)* » désigne au Bannissement (`TargetZone::Banishment`) la seule carte
bannie par CETTE source (`TargetRequirement` `#bannie-par-la-source`, `PlayEffectShape` `#bannie-avec-la-source`) et la
joue depuis là sans aucune remise. Mesure : [task-193](../../../../../docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md#mesures).

<a id="toute-la-zone"></a>
**« *BANISH YOUR HAND AND TRASH* » EST LA POPULATION ENTIÈRE D'UNE ZONE** (428.1, 428.5, 355.10.d, task-202 —
`Endless Riches`). La grammaire écrit le déterminant `all` sans filtre avec la zone d'origine ; le compilateur le relit
en `each` marqué `wholeZone` (`RiftboundEffectCompiler` `#toute-la-zone`), et la MAIN du contrôleur n'est une origine
du Banish que sous cette marque (une population entière ne désigne rien, donc la main privée n'ouvre aucune question).
Mesure : [task-202](../../../../docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md#mesures).

<a id="replace"></a>
**REMPLACER (439) N'EST PAS BANNIR** (439.4, task-179 — `Green Father`, `Brush`). `Game/Action/Replace` pose un jeton
de Battlefield à la place d'un lieu sous la MÊME instance (439.1.a) : ce qui visait le lieu le vise encore, les effets
sont hérités, et le contrôle, Contested, les unités et la Facedown Zone restent ceux du lieu (`Battlefield::withCard()`).
Le remplacé part au Bannissement de son propriétaire sous une instance neuve marquée `replacedBy` (439.5.a, schéma
1.76) ; le Swap Back (439.7.b) le rend à sa place sous l'instance du jeton, rien à échanger ne fait rien (439.7.c), un
jeton remplacé cesse d'exister (439.6). Seul un lieu se remplace — les quatre impressions du corpus. Mesure :
[task-179](../../../../../docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md#mesures).

<a id="ils-recyclent"></a>
**« *THEY RECYCLE THAT CARD* » EST ACCOMPLI PAR LE JOUEUR DÉSIGNÉ** (417, 412.1, 425.3.a, task-197 — `Decree of
Strength`). `ExecutableEffect::Recycle` entre dans `performedByChosenSeat()` (`#par-un-autre-siege`) : la carte désignée
part sous le Main Deck de son PROPRIÉTAIRE, le reste d'un lot sous celui du siège qui accomplit. Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="tous-les-trashes"></a>
**« *FROM TRASHES* », « *FROM ANY TRASH* » NOMMENT LE TRASH DE CHAQUE JOUEUR** (108.2.a, 127.1, task-198 — `Shadows of
the Past`, `Gust Monk`). Une origine `trash` sans propriétaire est lue `everyOwner` (`PlacementShape` `#tous-les-trashes`),
la population de `TargetRequirement` `#toutes-les-zones` ; chaque carte rejoint la zone de son PROPRIÉTAIRE. Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="les-cartes-brulees"></a>
**LES CARTES QU'UN BURN A BRÛLÉES SONT NOTÉES SUR L'ITEM** (441.1, 388.1, schéma 1.87, task-198 — `Forgotten Relic`).
`burned:{rang}` (`ChainItem` `#les-cartes-brulees`) ; « *When you burn a unit this way, do this:* » est un Reflexive
Trigger dont la branche est choisie par le TYPE de la carte brûlée et lit sa Might imprimée (711) sur la charge utile de
l'item Pending (`ReflexiveTriggerInstruction` `#le-type-du-brule`). Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="bannir-le-dessus-du-deck"></a>
**« *BANISH THE TOP CARD OF YOUR MAIN DECK. UNTIL YOUR NEXT ENDING PHASE, YOU MAY PLAY THAT CARD* » EST UN PAS, ET LA
PERMISSION EST SUR LA CARTE** (428.1, 420.1.a, 317, task-210 — `Runeblade Anvil`, `Akali, Brash`). Le dessus du deck est
secret (108.2.a), rien n'y est désigné : le compilateur fusionne le Banish et la permission
(`BanishFromDeckTopInstruction`, `RiftboundEffectCompiler` `#bannir-le-dessus-du-deck`), l'exécuteur pose le siège sur
l'instance bannie (`CardInstance` `#jouable-depuis-le-bannissement`, schéma 1.95, ADR 0137), l'offre la sert au coût
imprimé depuis le Bannissement de son propriétaire (`RiftboundPlayableCards` `#le-bannissement-ouvert`) et la fenêtre se
ferme au début de l'Ending Phase de ce siège (`RiftboundTurnEngine` `#la-fenetre-se-ferme`). « *Banish me, then play
me* » joue la SOURCE depuis le Bannissement (`PlayEffectShape` `#la-source-bannie`, `Ekko, Revolutionary`). Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="recycler-ses-runes"></a>
**« *RECYCLE ALL YOUR RUNES* » EST UN ENSEMBLE** (417.1.b, 355.10.d, task-210 — `Coalesced Energy`) : chaque rune que le
contrôleur contrôle retourne au fond de son Rune Deck, une à une (`RiftboundEffectCompiler` `#recycler-ses-runes`) ; « *X,
then Y* » sur un groupe est une suite d'instructions et non une porte de coût (204.3, `EffectWrapperParser`
`#un-groupe-nest-pas-un-cout`). Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="jouer-la-bannie"></a>
**« *BANISH THE TOP CARD OF YOUR MAIN DECK. YOU MAY PLAY IT, IGNORING ITS ENERGY COST* » JOUE LA CARTE QUE LE PAS VIENT DE
BANNIR** (428.1, 420.1.a, 383.3.a.3, 356.1.b.2, task-211 — `Clocktower Guardian`) : le rang du Banish RETIENT la carte
sur l'item qui résout (`EffectExecutor` `#le-rang-retient-la-bannie`), et le `play` optionnel lié la joue depuis le
Bannissement, l'Energy seule ignorée. Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="recycler-la-source"></a>
**« *RECYCLE ME* » RECYCLE LA SOURCE DU BOARD** (417.1.a, 355.10.d, task-213 — `Elnuk Herd`) : `Recycle` nomme sa source
(`ExecutableEffect::mayNameItsSource()`), et `EffectExecutor` `#recycler-la-source` la recycle comme un objet désigné ;
partie du Board, rien. Mesure : [task-213](../../../../../docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#mesures).
