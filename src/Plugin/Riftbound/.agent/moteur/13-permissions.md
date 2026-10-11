# Moteur Riftbound — Permissions retirées et accordées, le tag d'une population

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 1670 à 1848 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="la-permission-retiree"></a>
**UN EFFET PEUT RETIRER UN DROIT, et c'est la TROISIÈME sorte d'`ActiveEffect`** (schéma 1.36,
[ADR 0049](../../../../../docs/adr/0049-schema-1-36-la-permission-retiree.md)) : « *They can't move it this
turn* » pose `permission: move`, à côté de l'arithmétique (479.4) et du mot-clef accordé (479.3).

**Elle n'interdit que le Standard Move**, et la règle le dit depuis l'autre bout — la 810.1.c.1
précise qu'un `[Ganking]` « *does not restrict or remove options from the Unit's Standard Move* » :
les deux parlent de la liste de la **144**, donc les deux se lisent au même endroit
(`StandardMove::destinations()`). Un Move par **effet** (451) reste possible, la carte disant
« *THEY can't move it* » — le joueur (421.2.a) —, donc `destinationsByInstruction()` ne la lit pas.

**Elle expire à la 317.2.c et jamais au 3d de la 424.1.a.2** : la même carte pose aussi un Stun, les
deux durent le tour, et ce sont deux règles. **Elle n'entre dans aucune somme** — son `amount` vaut
`0` et toute autre valeur lève, la stance d'un mot-clef redondant (810.2) — et les deux boucles de
mot-clef du résolveur l'ignorent **par construction**, comparant un `keyword` non nul.

**TROIS permissions d'EFFET sont lisibles** (schéma **1.43**,
[ADR 0060](../../../../../docs/adr/0060-schema-1-43-deux-droits-retires-par-un-effet.md)) : `move` (144),
`chosen_by_enemy_spells` (757, « *this turn* ») et `be_countered` (426.1). Les deux dernières
n'ont demandé **aucune machinerie** — leur lecteur existait pour la passive qui dit la même chose,
et il ne manquait que la valeur. `play_cards` et `play_spells` retirent un droit à un **JOUEUR** et
ont leur porteur depuis le schéma 1.54 (`#un-droit-retire-a-un-joueur`) ; `activate_this_ability`
n'en est pas un quand il BORNE son activée (« *Use this ability only while I'm at a battlefield* »,
une condition d'USAGE de la 377.2.b, `16-grain-du-refus-et-declenchements.md#la-borne-en-queue-deffet`),
et garde son refus **par son nom** (`modifier:permission:activate_this_ability`) pour la seule autre
forme du corpus (`Hungry Wolf`, une condition de tour).

**UNE QUESTION, DEUX SOURCES** : `chosen_by_enemy_spells` est le premier droit que le corpus écrit
en passive **et** en effet, et `PermissionRestrictions::forbid()` consulte les deux — donc le site
qui refuse une cible n'a pas une ligne de plus, et un défaut de lecture ne peut pas naître d'un côté
seulement. Les deux **vocabulaires** restent séparés : l'un est stocké et relu par un `from()` qui
lève, l'autre se relit de l'artefact.

**⚠️ La protection de `Decree of Rage` n'est OBSERVABLE dans aucune partie**, et c'est nommé plutôt
que promis : la grammaire écrit son « *can't be countered* » comme un pas de sa **résolution**, donc
l'effet se pose une fois le sort résolu — l'item a alors quitté la Chain (359.3.d). Ce qui le
rendrait réel est une lecture **statique** du texte à la finalisation, qu'aucun site n'a.

**`ActiveEffect::$permission` a un lecteur UNIQUE** depuis la task-100 —
`PermissionRestrictions::forbiddenByEffect()` —, interrogé par le Move (144), le ciblage (757) et le
contre (426). Trois `foreach` identiques auraient divergé au premier champ ajouté à `ActiveEffect`.

<a id="une-passive-qui-interdit"></a>
**ET UNE PASSIVE AUSSI, sans rien stocker** (363, 054.1, task-89) : « *I can't be chosen by enemy
spells and abilities* » (757-758), « *Units can't move to base* » (144.4) et « *Units can't move
from here to base* » (359.3.e.6) sont lues par {@see PassiveAbility::restrictionsIn()} et posées
sur le plateau par `PermissionRestrictions`.

**Ce n'est PAS la même famille que celle du dessus, et trois choses les séparent** :

| | l'EFFET (task-76) | la PASSIVE (task-89) |
|---|---|---|
| ce qui la porte | un `ActiveEffect` **stocké** (schéma 1.36) | rien — l'artefact se **relit** à chaque question (363) |
| ce qui la finit | la 317.2.c | la source qui quitte le Board |
| le vocabulaire | `RestrictedPermission`, dont la relecture **lève** | `PassivePermission`, qu'aucun snapshot ne porte |

**Le balayage porte sur les DEUX Boards** — une interdiction est écrite par l'adversaire aussi
souvent que par soi (la stance de `#le-total-cost` et non celle de `LayersResolver` `#chaque-ami`)
— et **la carte d'un LIEU en est une source** : `Vilemaw's Lair`, que la 359.3.e.6 cite mot pour
mot, n'est ni à une Base ni dans une garnison, elle EST le lieu, donc son « *here* » se résout à
son propre index là où `Boardgame::locationOf()` ne rendrait rien.

<a id="le-here-dun-lieu-cible-aussi"></a>
**ET LE CÔTÉ CIBLAGE LE LIT DEPUIS LA TASK-118**, ce qu'il ne faisait pas : la même règle (359.3.f.1)
vaut pour la 355.9, donc `RiftboundTargetView::locationOf()` `#la-carte-dun-lieu-est-le-lieu` résout
lui aussi le « *here* » d'une carte de Battlefield à son **propre index**. Sans lui, une capacité de
LIEU qui cible « ici » n'avait **aucune** candidate et partait pour être retirée aussitôt
(383.3.a.2) — mesuré sur `Dusk Rose Lab` (unl-209-219, « *you may kill a unit you control here to
draw 1* »), dont la déclenchée partait 45 fois et était retirée 45 fois sur 30 parties.

**Un Move par EFFET la lit, à la différence de la permission ci-dessus**, et c'est le règlement qui
le veut : la 76 borne le JOUEUR (« *THEY can't move it* », 421.2.a), celle-ci borne l'objet **et sa
destination**, donc la 359.3.e.6 fait ignorer l'instruction — l'exemple que le règlement donne.

**QUATRE droits de plus sont lus depuis la task-100**, chacun sur un site déjà écrit ou un site
unique : `deal_combat_damage` (467.2.a/b — un `continue` jumeau de celui du Stun dans
`CombatProcess::totalMight()`), `played_here` et `play_to_battlefield_not_conquered_this_turn`
(355.2.a et 054.2 — un **FILTRE** sur l'offre de Locations, `PlayPermissions::forbids()`), et
`be_readied` (416 — le point de passage unique du Readying).

**Un `[Level N]` peut INTERDIRE**, et c'est le miroir de `grantsIn()` : `LevelAbility::
restrictionsIn()` rend un `PassiveRestriction` **conditionné** par le seuil d'XP, relu à chaque
question comme un accord de niveau (824.1.c) et jamais stocké. La forme est lue par le lecteur de la
passive, seul le nom du refus étant re-préfixé `static:level:`.

**La 054.2 est une restriction écrite à l'ENVERS** — elle ne nomme pas ce qu'elle interdit mais la
seule circonstance qu'elle permet —, et « *conquered this turn* » se lit au **registre du tour**
(1.35) et nulle part ailleurs : le Board dit qui contrôle un lieu *maintenant*, jamais qu'on l'a
conquis pendant CE tour. Une carte qui entre sur le Board et dont toutes les cases sont retirées
n'est **pas offerte** : `UnplayableReason` gagne `no_legal_location` (355.2), le jumeau de
`no_legal_target` sur l'autre choix de l'étape 2.

**Les DEUX autres droits gardent leur refus par leur nom** (`static:permission:{id}`), chacun
nommant le site qu'il faudrait écrire : `score_points` (les sites de la 471, et un droit retiré à un
JOUEUR que rien ne porte) et `multiple_buffs` (704). **`revealed_here` est LU depuis la task-144**,
comme le retrait du jeu depuis la face cachée (`08-cacher-et-face-cachee.md#le-saboteur`). **Un quatrième refus n'est pas un droit mais une PORTÉE** :
`be_readied:target:each` — la grammaire écrit le même `permissionId` pour « *je ne peux pas être
redressé* » (`Maduli`) et « *les sorts et capacités ne peuvent pas redresser les unités ennemies* »
(`Mageseeker Warden`), donc le moteur n'honore que la portée `self` et applique **moins** que la
carte plutôt que de figer un camp entier. Sommes closes, entrantes nommées et remesures CPU :
[task-89](../../../../../docs/tasks/task-89-les-passives-qui-retirent-un-droit.md#mesures) et
[task-100](../../../../../docs/tasks/task-100-les-droits-retires-seconde-moitie.md#mesures).

<a id="le-only-dun-adversaire"></a>
**UN « *ONLY* » PEUT VISER L'ADVERSAIRE, ET UNE POPULATION NE SE REDRESSE PLUS SOUS UN EFFET**
(054.2, 355.2.a, 416, task-148, ⚖️ n°2 option A) — `Mageseeker Warden` : « *While I'm at a
battlefield, opponents can only play units to their base. While I'm at a battlefield, spells and
abilities can't ready enemy units and gear* ».

- **La première clause est une RESTRICTION que la grammaire range en accord**
  (`grant_permission: play_units_to_base`) : `PassiveAbility` `#un-only-range-en-accord` la ramène à
  `PassivePermission::PlayUnitsOnlyToBase`, et les DEUX aiguillages (`isRestriction()`,
  `isPermissionGrant()`) la lisent par le même prédicat. `PlayPermissions::forbids()` retire toute
  Location d'Unit sauf la Base aux ADVERSAIRES du contrôleur de la source (740.1.a), y compris le jeu
  depuis la face cachée (054.1 sur la 811.1.d.1) ;
- **la seconde est `be_readied` sur une POPULATION** (« *enemy units and gear* »,
  `PassiveRestriction::$cardTypes`) : le Readying ne la lit **que sous un effet**
  (`Ready` `#un-readying-sans-effet`) — l'Awakening Phase (416.3.a) n'est ni un sort ni une capacité,
  et la grammaire n'écrit pas « *spells and abilities* ». Une restriction de SOURCE (« *I can't be
  readied* », `Maduli`) est lue à tout Readying ;
- **les deux sous « *While I'm at a battlefield* »**, relue à chaque question (363). Rien n'est
  stocké, aucun schéma ne monte. Somme close : [task-148](../../../../../docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md#mesures).

<a id="la-permission-accordee"></a>
**ET UNE PASSIVE PEUT EN ACCORDER UN, ce qui est le MIROIR de la 89 et non sa symétrie** (task-93,
355.2.b, 144.4) : « *I can be played to a battlefield where there are enemy units* » ajoute une
**Location** à une liste que la 355.2.a a déjà construite, là où une interdiction porte sur une
offre entière. `GrantedPermission` est donc un vocabulaire à part de `PassivePermission` — **six**
valeurs, chacune citant sa règle — et **rien n'est stocké** : un accord se relit de l'artefact à
chaque question (363), donc **aucun schéma ne monte**.

**LE MÊME DROIT S'ÉCRIT SOUS DEUX GRAMMAIRES, ET UN SEUL VOCABULAIRE ARRIVE AU MOTEUR** (task-122) :
les quatre premières valeurs viennent d'un modificateur qui **nomme** son droit (`permissionId`),
les deux dernières — `play_to_occupied_enemy_battlefield` (170.11.a + 190.2) et
`play_to_open_battlefield` (170.11.c, « *unoccupied **and** uncontrolled* ») — d'un « *You may play
me to …* » que la grammaire écrit en modificateur `optional` enveloppant une action `play` vers une
Location **décrite**. `Miss Fortune, Buccaneer` imprime les deux sur la même carte, et c'est ce qui
ferme la question : le fait imprimé est le même, donc l'enum ne se dédouble pas et `PlayPermissions`
ne sait pas laquelle des deux portes a servi ({@see OptionalPlayShape} `#deux-grammaires-un-fait`).
Ce qui reste dehors est le coût **ALTERNATIF** d'un `[Legion]` (`static:optional:alternate_cost:legion`,
`Undying Legion`) : `AlternatePlayCost` n'a qu'une valeur et ne porte aucune condition.

**Il a DEUX origines, et la 002 explique la première** : la carte jouée elle-même, qui est encore
en MAIN et n'est donc pas un Game Object (401, 108.7) — « *Card text supersedes rules text* » —, et
une passive **amie du Board** (`Arachnoid Horror`, « *Friendly units can be played…* »), lue sur
les deux Boards parce que le camp est une **donnée** de l'accord (740.1.a). Un prédicat par droit,
chacun citant sa règle : « occupé, un ennemi seul » (170.11.a, 740.2.a), « que tu attaques »
(466.2.c.1), « où il y a des unités ennemies » (822.1.d, que le règlement cite mot pour mot),
« occupé et à l'ennemi » (170.11.a + 190.2.b — `null` n'est pas un ennemi) et « ouvert » (170.11.c,
dont les deux moitiés sont lues : la 190.4.a laisse un Battlefield contrôlé sans unité le temps
d'un Cleanup, donc « vide » ne veut pas dire « ouvert »).

**La 054.1 (« *Can't beats Can* ») est LUE, et elle a TROIS occupants depuis la task-100** : une
unité qu'un effet interdit de bouger (144) n'obtient rien de ce qu'une Location ouvre, et sur les
Locations de **jeu** `played_here` retire un Battlefield quand le « *only* » de la 054.2 retire tout
le reste — **la Base comprise**. L'ordre de lecture est écrit des deux côtés : accord PUIS
restriction, un accord n'ajoutant qu'à une liste que la restriction filtre en sortie.

**Ce qui reste refusé porte son nom, et sous un nom DISTINCT de celui d'une restriction** :
`static:granted_permission:{id}` — `multiple_buffs` (427.1.b.2) et `be_empowered_again`
(442.1.c.1) demandent un **compteur** là où le plateau stocke un booléen,
`hide_additional_card_here` demande le Hide (811.1.c, sans handler), et `play_units_to_base` est
une **restriction** que la grammaire a rangée en accord. Somme close des 12 et remesures :
[task-93](../../../../../docs/tasks/task-93-les-passives-qui-accordent-un-droit.md#mesures) ; les six entrantes
de la seconde grammaire :
[task-122](../../../../../docs/tasks/task-122-trois-formes-de-passive.md#mesures).

<a id="plusieurs-buffs"></a>
**UNE PASSIVE PEUT ACCORDER PLUSIEURS BUFFS** (427.1.b.2, 703, schéma 1.58,
[ADR 0081](../../../../../docs/adr/0081-schema-1-58-plusieurs-buffs.md)) — `Lee Sin, Ascetic`, « *I can
have any number of buffs* ». Le compteur de la 702.3 est un ENTIER (`CardInstance` `#un-compteur`),
`GrantedPermission::MultipleBuffs` est relue par `Buff::place()` à chaque pose (`#plusieurs`), et
sans elle la borne reste un : `placeBuff()` ne pose un second compteur que si l'appelant le dit. La
couche 703 compte `+1 [M]` par compteur, `spendBuff()` en retire UN (702.2.b), et `is_buffed` (76)
comme `FriendlyGrant::$state` (145) lisent `isBuffed()` sans changer. La projection sert toujours
`buffed` (un booléen) : le compte n'y est pas, remontée consignée (`../plateau.md#unite-blessee`).
Le token Buff (`unl-t04`) écrit `multiple_buffs` en RESTRICTION et garde son refus ;
`be_empowered_again` (442.1.c.1) demanderait la même montée sur `$empowered`.

<a id="un-droit-retire-a-un-joueur"></a>
**UN DROIT RETIRÉ À UN JOUEUR A SON PORTEUR : LE JOUEUR** (054.1, schéma 1.54, task-145,
[ADR 0077](../../../../../docs/adr/0077-schema-1-54-un-droit-retire-a-un-joueur.md)). « *Opponents
can't play cards this turn* » (`Brynhir Thundersong`) et « *Its controller can't play spells this
turn* » (`Lilting Lullaby`) posent une entrée dans `Player::$restrictions` — vocabulaire fermé
`PlayerRestriction` (`play_cards`, `play_spells`), vidée à la **317.2.c** avec les autres effets
« *this turn* ». Ce n'est pas un `ActiveEffect` : celui-ci vit sur un objet, et poser le droit sur la
Legend ferait d'elle le joueur (107.4.d).

**Le lecteur est UNIQUE** (`Player::forbiddenToPlay()`) et deux sites le consultent : la cascade de
l'offre (`RiftboundPlayableCards` `#un-droit-retire`, commune à la main, à la Champion Zone, au Trash
et à la face cachée — verdict `play_forbidden`, couche `restricted`) et le refus doublé de
`PlayCard::begin()` (`#un-droit-retire-a-un-joueur`, code `action_not_offered`), qui vaut aussi pour
une Limited Action (420.3.a). `Game/` ne lisant pas le corpus, « est-ce un sort ? » s'y lit sur la
sorte de Chain Item.

**Deux façons de nommer le joueur** (`PlayerRestrictionInstruction` `#qui`) : les ADVERSAIRES du
contrôleur de la résolution (`all_opponents`, 740.1.a) et le CONTRÔLEUR de l'objet qu'un pas
antérieur a désigné (`controller_of_binding`, 189). Tout autre rôle, une autre durée, un montant ou
un attribut sont refusés par leur nom (`restrict_player:*`). Somme close et remesures :
[task-145](../../../../../docs/tasks/task-145-brynhir-draven-shakedown-volibear-defy-mask-of-foresight-reinforce-et-spirits-refuge.md#mesures).

<a id="une-population-bornee-par-un-etat"></a>
**ET UNE POPULATION DE PASSIVE SE BORNE PAR UN ÉTAT** (704, 185.1, task-145) : « *Friendly
**buffed** units have [Deflect]* » (`Spirit's Refuge`), « *Your **token** units have [Tank]* »
(`Lillia`) — `FriendlyGrant::$state`, le CINQUIÈME prédicat de population après le type,
l'exclusion, le « *here* » et le tag, lu par le **même** dictionnaire qu'une cible (`TargetState`,
qui gagne `is_token`, 185.1). Un compteur de Buff (1.17) et la nature de token (1.28) sont stockés
sur l'instance et ne sont **pas** des Might, donc la relecture à chaque passe du point fixe ne relance
pas la 478. Deux états sur un filtre sont refusés par leur nom
(`static:target:filter:namedConditions:states:*`).

<a id="le-tag-dune-population"></a>
**ET UNE POPULATION DE PASSIVE SE BORNE PAR UN TAG** (150.2, task-113) : « *Your **Mechs** have
[Shield]* » vise un sous-ensemble par ÉTIQUETTE, ce que le ⚖️ n°1 de la task-43 n'avait jamais
couvert. **La liste des SOURCES du `LayersResolver` ne gagne rien** — c'est un **prédicat de plus**
sur la sixième (`FriendlyGrant` `#le-quatrieme-predicat`), à côté du type, de l'exclusion et du
« *here* » —, et rien n'est stocké : un tag est une caractéristique **imprimée**
(`PrintedCharacteristics::tagsOf()`), relue à chaque calcul comme le reste d'une passive (363).

**La valeur voyage en `originId` du corpus** (`mech`, `sand_soldier`) et jamais en étiquette
imprimée : {@see \App\Plugin\Riftbound\Service\GameSetup\TagVocabulary} traduit une fois, à la
compilation, et un tag hors du dictionnaire fermé **lève** — le slugifier quand même donnerait une
population **vide**, sans erreur et sans trace. `TargetTag` (le ciblage) garde son vocabulaire d'un
mot : le ciblage lit un tag pour DÉSIGNER (821.1.c), la passive pour PEUPLER.

**`equipment` est le seul tag dont la population DONNE au lieu de recevoir** (⚖️ n°2, option A,
Raulnet 2026-09-14) : « *Your Equipment each give [Assault]* » accorde à l'unité que le gear ÉQUIPE
(719, 137.3 — le rappel imprimé dit « *while **equipped unit** is an attacker* »), un Equipment non
attaché ne donne rien (137.3.a), et « *each* » est un **compte** — deux gears donnent deux fois
(807.2). Le contrôleur de l'ATTACHÉ est relu (718.5.f) : un gear adverse ne donne pas. Ce qui décide
est le TAG et non une forme de phrase, la grammaire rendant « *have* » et « *each give* » byte pour
byte identiques.

**Le point fixe de la 478 ne se relance pas** : ni un tag ni une attache n'est une Might, ce qu'un
espion tient plutôt qu'une valeur.

**Un mot-clef de permission ou de capacité synthétisée accordé à la population est LU** depuis la
task-149 (`#un-mot-clef-accorde-a-une-population`) : `KeywordsResolver::has()` relit les passives du
Board par la collecte du `LayersResolver`, donc `static:grant_keyword:{id}:no_continuous_reader` ne
garde aucun occupant parmi les trois familles lues par `has()`.

<a id="un-mot-clef-accorde-a-une-population"></a>
**UN MOT-CLEF ACCORDÉ À UNE POPULATION A UN LECTEUR** (479.3, 363, task-149) : « *Other friendly
units have [Vision]* » (`Gemcraft Seer`, l'exemple que la 479.3.b cite mot pour mot) accorde une
capacité synthétisée (817) à chaque AUTRE ami du Board, et `KeywordsResolver::has()` la trouve par
**la même collecte** que la couche Ability — sources des deux Boards, camp, exclusion de la source,
condition, tags, attache ({@see \App\Plugin\Riftbound\Game\Layers\LayersResolver::grantsKeywordFromAPassive()}
`#un-mot-clef-accorde-a-une-population`). Une seule définition de « qui reçoit cette passive », donc
l'offre de Move (810), la permission de pose (822) et le détecteur qui synthétise un `[Vision]` à
l'entrée (`RiftboundTriggerDetector` `#vision-synthetise`) lisent tous la même réponse. **Une carte
en MAIN ne reçoit rien** (363, 108.7) : la question n'est posée qu'à un objet du Board. Rien n'est
stocké, et la 478 n'est pas relancée — aucune Might n'est lue.

**La 817.2 reste offerte à MOINS** : « *Multiple instances of Vision trigger separately* » demanderait
un COMPTE, et `has()` rend un booléen ; une unité qui imprime `[Vision]` ET le reçoit de `Gemcraft
Seer` prédit donc une fois. Écart nommé, `#817-2-na-pas-doccupant` chez le détecteur. Entrent
`Gemcraft Seer`, `Forecaster` et `Breakneck Mech` (`[Ganking]`) ; `Emperor of the Sands` ×2 tombe sur
son obstacle suivant (`activated:use_restriction:event_occurred`). Somme close et remesures :
[task-149](../../../../../docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md#mesures).

<a id="mes-mots-clefs"></a>
**« *GIVE A FRIENDLY UNIT MY KEYWORDS* » ACCORDE CE QUE LA SOURCE A À L'APPLICATION** (479.3.a, 809.2,
task-167 — `Kato the Arm`) : ce n'est pas une copie (479.1) ; CardAst 2.167 l'écrit `grant_keywords_of`, et
`ModifierInstruction::$keywordsOfSource` pose un `grant_keyword` ordinaire par mot-clef que
`KeywordsResolver::grantableKeywordsOf()` rend — imprimé, accordé à durée ou continu, la valeur sommée
recopiée. Un mot-clef hors de `GrantableKeywords` n'est pas transmis (zéro occupant). « *and +[M] equal to my
Might this turn* » vise la MÊME unité et retient la Might courante de la source (479.4.b). Mesure :
[task-167](../../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="une-passive-de-soi"></a>
**UNE PASSIVE QUI NE VISE QUE SA SOURCE A UN LECTEUR** (363, task-144) : « *If you've discarded a
card this turn, I have [Assault] and [Ganking]* » (`Raging Soul`) s'accorde une permission de Move,
et `KeywordsResolver::has()` relit les accords `sourceOnly` de la carte ELLE-MÊME
(`#une-passive-de-soi`), sous leur condition et seulement sur le Board — sans le balayage des
sources amies qu'une population demanderait. **`Bilgewater Bully`** (« *While I'm buffed, I have
[Ganking]* ») butait sur ce refus et entre avec elle, sans que le cadrage l'ait annoncée. Somme close des douze, la SORTANTE que ce
refus retrouve (`Gemcraft Seer`, exécutable depuis la task-61 en promettant un mot inerte) et
remesures CPU : [task-113](../../../../../docs/tasks/task-113-le-tag-dune-population-de-passive.md#mesures).

<a id="ne-pas-subir-de-degats"></a>
**« *I DON'T TAKE DAMAGE* » EST UN PREVENT « *ALL* » TENU PAR UNE PASSIVE** (438.1.b.1.b, 363, task-155).
`Kayn, Unleashed` : `PassivePermission::TakeDamage`, lue par `DamagePrevention` (`#ne-pas-subir`) à tout
Deal et à toute assignation de combat — le létal de la 438.5.a devient hors d'atteinte. Sa condition,
« *if I have moved twice this turn* », est le compte des Moves de la source au registre du tour
(`SourceMovedThisTurn` `#au-moins`, `of: self` CardAst 2.164), un plancher. Mesure : [task-155](../../../../../docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md#mesures).

<a id="accelerer-hors-de-la-main"></a>
**`[ACCELERATE]` ACCORDÉ HORS DE LA MAIN EST UNE PERMISSION DE JEU** (805, 805.2.a, 805.3, 420.1.a, 356.1.b.3,
task-164 — `Rek'Sai, Breacher`). Le mot-clef ne sert qu'au moment de jouer, donc l'accord n'entre dans aucune
couche : `AccelerateGrantShape` le lit en `GrantedPermission::AccelerateOutsideTheHand`, et
`PlayPermissions::grantsAccelerate()` l'offre au site de l'imprimé selon l'ORIGINE du jeu — Champion Zone, Trash,
face cachée, item Pending d'un jeu en résolution (le ⚖️ n°2 : même quand la 356.1.b ignore le coût de base).
Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="quick-draw-en-main"></a>
**`[QUICK-DRAW]` ACCORDÉ AUX EQUIPMENT EN MAIN EST LU AUX DEUX SITES OÙ IL SERT** (819.1.b, 819.1.d, 366.2.a,
task-165 — `Jax, Unmatched`). `QuickDrawGrantShape` le lit en `GrantedPermission::QuickDrawInHand` ;
`PermissionGrants::grantsQuickDraw()` répond à l'offre (`[Reaction]` d'un Equipment en main,
`RiftboundEffectCompiler::wouldHaveReaction()`) et au détecteur (l'attache de la 819.1.d sur le `card_played` parti
de la main). Écart nommé : l'accord est relu à la détection, une source partie entre le jeu et la détection ne
l'accorde plus. Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="ne-pas-marquer"></a>
**« *OPPONENTS CAN'T SCORE POINTS* » RETIRE LE GAIN DE LA 473.1, PAS LE SCORE** (470, 471, 473.1, 054.1, 383.4.c.2.c,
383.4.d.2.c, task-166 — `Tianna Crownguard`). `PassivePermission::ScorePoints`, un droit retiré aux ADVERSAIRES du
contrôleur de la source, lu par `PermissionRestrictions::forbidsSeat()` aux deux sites du Score (`ScoreHolds`,
`CombatProcess::conquer()`) : le Conquer ou le Hold a lieu, le Battlefield est scoré (472), ses capacités partent. Un
`gain_point` d'effet n'est pas un Score (470.1) et passe.

<a id="le-facteur-des-attaches"></a>
**« *EACH EQUIPMENT ATTACHED TO ME GIVES DOUBLE ITS BASE MIGHT BONUS* » EST UN FACTEUR SUR UN TERME** (137.1, 137.3,
479.4.d, 718.4, task-166 — `Gearhead`). `AttachedMightBonusShape` ; `PrintedCharacteristics::attachedMightBonusFactor()`
multiplie la valeur imprimée de chaque attaché dans `LayersResolver` `#le-facteur`, et ce terme seul — ce n'est pas la
433. Mesure : [task-166](../../../../../docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="ne-pas-marquer-ici"></a>
**« *PLAYERS CAN'T SCORE HERE UNTIL THEIR THIRD TURN* » EST UN SCORE RETIRÉ À UN LIEU, PAR JOUEUR** (470, 472, 473.1,
115.1.c, task-171 — `Forgotten Monument`, ⚖️ n°1 en A). `PassivePermission::ScoreHere` borné à la Location de la source,
chaque joueur visé tant qu'il n'a pas commencé son troisième tour (`PassiveRestriction::$untilOwnTurn`), compte DÉRIVÉ du
numéro de tour et du premier joueur (`Boardgame::turnsStartedBy()`) ; lu par `PermissionRestrictions::forbidsSeat()`
quand le Score nomme son lieu (`#un-score-a-un-lieu`). Le Conquer ou le Hold a lieu, le lieu est scoré (472) et ses
capacités partent (383.4.c.2.c, 383.4.d.2.c). Un Additional Turn (737, `Time Warp`) n'est pas vu
(`Boardgame` `#lecart-du-tour-additionnel`). Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="regarder-les-cartes-cachees"></a>
**« *YOU CAN LOOK AT THEIR FACEDOWN CARDS THIS TURN* » EST UNE PERMISSION DE LECTURE POUR LE TOUR** (128.4, 129.4,
task-181 — `Scuttle Crab`) : la onzième charge d'une entrée retardée (`DelayedInstruction`
`#regarder-les-cartes-cachees`), posée sur le contrôleur ; `RiftboundBattlefieldView` `#lire-par-permission` sert alors
`facedown.cards` de chaque Facedown Zone à ce siège. « *their* » n'est pas porté par l'artefact : en Duel, l'adversaire
choisi est le seul. Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="ne-pas-etre-jouee"></a>
**« *I CAN'T BE PLAYED ON YOUR FIRST, SECOND, OR THIRD TURNS* » EST UNE PASSIVE LUE DEPUIS LA MAIN** (366.1, 115.1.c,
task-194 — `Ol' Poro`). `PassivePermission::BePlayed` (`#etre-jouee`), bornée par `PassiveRestriction::$untilOwnTurn`
(ordinal 4) et lue par `PlayPermissions::forbids()` : aucune Location n'est ouverte tant que le siège qui joue n'a pas
commencé son quatrième tour (`Boardgame::turnsStartedBy()`, avec l'écart du tour additionnel qu'elle nomme). Mesure :
[task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="une-regle-de-construction"></a>
**« *YOUR DECK CAN HAVE ANY NUMBER OF CARDS NAMED SPIDERLING* » NE FAIT RIEN EN PARTIE** (002, 103.3.b, task-197 —
`Spiderling`). `PassiveAbility` `#une-regle-de-construction` n'en tire aucun accord, la stance de `[Unique]` : la légalité
du deck la lit sur le texte imprimé (`RiftboundDeckLegality`). Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="un-flow-accorde"></a>
**UN `[FLOW]` ACCORDÉ VIT SUR UNE CARTE DU TRASH** (829, 479.3, schéma 1.87, task-198 — `Kennen, Storm of Shuriken`).
`AlternateCostKeyword::Flow`, septième famille des mots-clefs accordés ; le Cleanup le garde tant que la carte est au
Trash, l'offre la joue pour son coût IMPRIMÉ (« *equal to its cost* ») et la 829.1.b la bannit. Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="plusieurs-empowerments"></a>
**« *I CAN BE [EMPOWERED] UP TO THREE TIMES* » EST UNE PERMISSION BORNÉE** (442.1.c.1, schéma 1.88, task-200 — `Kayle,
Justified`). `GrantedPermission::MultipleEmpowerments` porte sa borne (`PassiveGrant::$times`) ; `PermissionGrants::
empowermentBound()` la lit pour `Empower` et pour la restriction `not_empowered` de `[Empower]` (827.1.c.1), au même
compte. L'instance compte ses Empower (`CardInstance` `#un-compte-sous-permission`), le booléen de la 442.1.a se lit
dessus, et « *three times* » est une comparaison sur ce compte (`SourceEmpowermentsAre`). Mesure : [task-200](../../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#mesures).

<a id="ne-pas-etre-contre"></a>
**« *YOUR SPELLS AND ABILITIES CAN'T BE COUNTERED* » EST UNE PASSIVE LUE À LA RÉSOLUTION DU CONTRE** (426.1, 054.1,
359.3.e.6, task-207 — `Mel, Newly Awakened`, sous `[Empowered]`). `PassivePermission::BeCountered` vise les items de la
Chain que le contrôleur de la source contrôle (les capacités quand la carte les nomme, `PassiveRestriction::
$includesAbilities`) ; `PermissionRestrictions::forbidsCountering()` est lue par `Counter::perform()` seul : le contre se
joue et se résout, son instruction est ignorée (`Counter` `#une-passive-qui-protege`). Mesure : [task-207](../../../../../docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md#mesures).

<a id="pas-pendant-lawaken"></a>
**« *UNITS DON'T READY DURING THE AWAKEN PHASE* » RETIRE UNE POPULATION DE LA TÂCHE DE LA 315.1.b** (416.3.a, task-210 —
`Firebrand Raider`) : ni un Skip (444) ni un droit de joueur — la tâche a lieu et ne redresse pas ces objets ; un effet qui
redresse n'est pas concerné (`PassivePermission` `#pas-pendant-lawaken`, `Ready` `#pas-pendant-lawaken`). « *It / I can't
move this turn* » est le `restrict_permission` `move` de l'objet sujet (421.1, `Hunker Down`, `Entrenched Boar`). Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="les-gear-dune-population"></a>
**« *YOUR GEAR HAVE [DEFLECT]* » BORNE LA POPULATION AUX GEAR** (133.4.a.2, 809.2, 809.3, task-211 — `Watchful Curator`) :
`FriendlyGrant::$gearOnly` (`#les-gear`), lu sur le type imprimé dans la collecte du résolveur ; seul un mot-clef
s'accorde à cette population (un gear n'a pas de Might), et deux sources se somment (809.2). Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="le-supertype-dune-population"></a>
**« *CHAMPION UNITS HERE HAVE +1 [M]* » BORNE LA POPULATION PAR SUPERTYPE** (133.7.a, task-215 — `Packed Amphitheater`) :
`FriendlyGrant::$superTypes` (`#un-supertype`), lu sur les classifications imprimées (CardAst 2.184 `superTypeIds`).
Mesure : [task-215](../../../../../docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#mesures).

<a id="un-droit-de-location-retarde"></a>
**UN DROIT DE LOCATION VIENT AUSSI D'UNE FENÊTRE DU SIÈGE** (355.2.b, 391.4, task-218 — `Last Caress`) : la troisième origine de
`PlayPermissions::permissionsFor()`, après la carte jouée et les passives du Board ; `liftsFacedownLocation()` rend à une carte
cachée les Locations d'une carte jouée depuis la main. Mesure : [task-218](../../../../../docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#mesures).

<a id="deploy-la-pose"></a>
**UN GEAR `[DEPLOY]` SE POSE À N'IMPORTE QUEL BATTLEFIELD, ET JAMAIS À LA BASE** (830.1.b / 830.1.b.1, 149.2, task-222) :
l'« *unless an effect specifies otherwise* » de la 149.2, lu sur le mot-clef imprimé — l'offre de la main
(`RiftboundPlayableCards::locationsFor()`), la carte jouée par un effet (`PlayDestinations::forCard()`) et le garde
d'exécution (`PlayCard` `#le-gear-deploye`, refus `830.1.b` à la Base) ; la 054.1 s'applique toujours. `[Deploy]` est un
`TriggeredKeyword` (`#deploy`), relu par `KeywordsResolver::has()`. Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

<a id="action-accordee-en-main"></a>
**« *YOUR GEAR WITH [DEPLOY] HAVE [ACTION]* » EST UN TIMING ACCORDÉ EN MAIN** (806.4, task-222 — `Jarvan IV`) :
`ActionGrantShape` (`#un-timing-lu-en-main`) rend un `PassiveGrant` `ActionInHand` dont la `population` (types, mot-clef)
borne les cartes, relu par `PermissionGrants::grantsAction()` (`#action-en-main`) dans l'`isAction` de l'offre — la forme
de `#quick-draw-en-main`. Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

<a id="reaction-accordee-en-main"></a>
**« *WHILE I'M IN A SHOWDOWN, YOUR SPELLS HAVE [REACTION]* » EST UN TIMING ACCORDÉ EN MAIN SOUS CONDITION** (813.4, task-223 —
`Kai'Sa, Rebel`) : `ReactionGrantShape` (`#une-reaction-conditionnee`) rend un `PassiveGrant` `ReactionInHand` dont la
condition de source (`SourceIsInShowdown`) est relue à chaque offre par `PermissionGrants::grantsReaction()`
(`#reaction-en-main`), dans l'`isReaction` de l'offre — la forme de `#action-accordee-en-main`. Mesure : [task-223](../../../../../docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md#mesures).

<a id="une-cachee-de-plus-sous-condition"></a>
**« *WHILE YOU OR AN ALLY CONTROL THIS BATTLEFIELD, THAT PLAYER MAY HIDE AN ADDITIONAL CARD HERE* » EST LA PERMISSION DE
`BANDLE TREE` SOUS CONDITION** (107.3.b.1, 811.1.b, 363, task-227 — `Bushwhack Trap`) : `PermissionGrants::maximumOccupancy()`
relit le « *While …* » de l'accord à chaque question, relativement à la source ; « *that player* » est le contrôleur, « *or an
ally* » réduit à lui en Duel (⚖️ n°4 en A, `ControlledBattlefieldShape` `#le-battlefield-de-la-source`). Mesure : [task-227](../../../../../docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#mesures).
