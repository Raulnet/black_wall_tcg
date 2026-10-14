# Moteur Riftbound — Le sujet d'un déclenchement, le plafond d'ordre, la Nième fois

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 2342 à 2504 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="le-sujet-est-un-objet"></a>
**LE SUJET EST UN OBJET FILTRÉ, ET SON CONTRÔLEUR SE LIT SUR LUI** (task-80). « *When a friendly
unit dies* » ne nomme aucun joueur : ce qui déclenche est un **objet**, et « friendly » se lit
relativement à la **source** (740.1.a) et non au siège dont l'action a produit le fait — une unité
amie peut mourir de l'action d'un adversaire. Quatre lectures entrent, toutes par le prédicat d'une
**cible** (`#jamais-deux-listes`) :

| Ce que le sujet porte | Lu par | Refusé quand |
|---|---|---|
| **aucun rôle** (`reference` redit le sujet) | `MATCHABLE_ROLES` gagne `none` **nommément** | la référence dit **plus** que le sujet (`role:none:reference_differs`) ; une enveloppe nichée qui restreint est `role:nested` |
| `role: opponent` | la comparaison de `controller` **inversée** | — (en Duel il n'y a qu'un adversaire ; `self_or_teammate` et `each_player` restent dehors, ils demandent QUI est allié) |
| `role: any_player` | **aucune comparaison** : le fait vient de n'importe quel siège, et l'ITEM dit lequel (`#un-fait-de-nimporte-quel-siege`) | — (il ne demande à savoir qui est allié de personne) |
| `filter.controller` | `TargetController::admits()`, relativement à la source | une troisième valeur, par son nom |
| `filter.excludes` | le participant ≠ la source (« *another* ») | toute forme autre que `{role: self}` |
| `filters[]: matches_filter` | **comme un filtre de sujet** — c'est la même phrase écrite par une grammaire d'avant la 71 | un `of.role` autre qu'`event_param`, un `eventParam` hors `card`/`unit`, ou un filtre qui **contredit** le sujet |

**`filter.namedConditions` — ce que le COUPLE (prédicat, événement) décide.** `SubjectCondition`
porte les quatre prédicats lisibles et **délègue** à `TargetState` les deux que la task-76 a écrits,
plutôt que d'élargir le vocabulaire d'une cible. Mais un état que le **changement de zone** fait
tomber n'est pas lisible au *look-back* : `CardInstance::moveTo()` remet `buffed` (705) et `stunned`
(124.1) à zéro, et le détecteur regarde **après** le Cleanup, donc sur un `permanent_killed` le
prédicat répondrait `false` par construction et la capacité ne partirait **jamais** — ce que
`#grain-action` interdit. Le refus porte son nom (`:looks_back`) pour `is_buffed`, et l'état Stunned
en est sorti par un **instantané dans `EmittedEvent`** (`#un-etat-note-par-le-fait`, schéma 1.57). Le contrôleur,
lui, **survit** (189), et c'est ce qui rend `filter.controller` lisible là où aucun état binaire ne
l'est. `is_mighty` (709) et `is_at_my_battlefield` restent nommés non écrits, le second doublant
`location`.

<a id="un-etat-note-par-le-fait"></a>
**UN ÉTAT QUI TOMBE AVEC LA ZONE PEUT ÊTRE NOTÉ PAR LE FAIT** (424.1.a, 359.3.e.13, schéma 1.57,
[ADR 0080](../../../../../docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md)). « *When you kill
a stunned enemy unit* » (`Solari Shrine`) lit un état que `moveTo()` fait tomber (124.1) : le site
unique du Kill (`Kill::announce()`, les deux causes de la 429.1.a) pose donc `stunned: true` dans la
charge utile de `permanent_killed` AVANT le déplacement, et `SubjectCondition::admits()` le relit
quand l'objet a quitté le Board (`#note-par-le-fait`). La charge utile décrit la SOURCE du fait :
le détecteur ne la passe au prédicat que pour cette instance-là. **`is_buffed` garde son refus**
(`:looks_back`, zéro occupant), et un état qu'aucun fait ne note n'y entre pas par ricochet :
`isRecordedByTheFact()` ne répond vrai que pour `Stunned` sur `permanent_killed`. Somme close et
mesures : [task-148](../../../../../docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md#mesures).

<a id="un-fait-de-nimporte-quel-siege"></a>
**`role: any_player` NE COMPARE AUCUN SIÈGE, ET L'ITEM PORTE DÉSORMAIS L'IDENTITÉ DE SON FAIT**
(383.4, 412.1, task-138 — schéma 1.52,
[ADR 0073](../../../../../docs/adr/0073-schema-1-52-lidentite-du-fait.md)). « *When a player plays a spell,
**they** may …* » part pour un fait de **n'importe quel** siège : c'est `none` sans comparaison pour
une autre raison — l'un ne nomme aucun joueur, l'autre les nomme tous.

**Ce qui n'était pas gratuit est la SUITE**, et c'est ce que le schéma porte : « *they* » est le
siège du FAIT (412.1), et ce siège **n'est pas le contrôleur de la capacité** — celui d'un
Battlefield est qui le tient (190.2), et le fait vient d'en face une fois sur deux.
`PendingTrigger::$seatIndex` porte le contrôleur (383.3.d en a besoin pour l'ordre), donc `eventSeat`
et `eventInstanceId` voyagent **à côté**, sur les deux porteurs sérialisés
({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity}).

**Ce n'est PAS une clef de plus d'`EventFacts`** : ce vocabulaire fermé porte des NOMBRES mesurés
(1.42) et sa relecture LÈVE sur une clef inconnue ; « qui » et « quoi » sont les deux **coordonnées**
du fait et non des mesures.

**DEUX lecteurs, deux drapeaux sur le PAS** — et chacun est exclusif de son voisin naturel :

| Drapeau | Ce qu'il lit | Exclusif de |
|---|---|---|
| `EffectStep::$onEventObject` | l'OBJET du fait, TROISIÈME antécédent d'un « *it* » (383.4.a) | `boundToStep` — un « *it* » a **un** antécédent |
| `EffectStep::$byPlayerOfEvent` | le SIÈGE du fait, QUATRIÈME façon de nommer un responsable (412.1) | `actorStep`, `ownerOfStep`, `byEachSeat` — « *up to ONE player* » |

**La grammaire écrit l'objet de DEUX façons et les deux disent le même** : `target_binding:
trigger_subject` (qui redit le sujet du déclencheur, et que `push()` ne retient donc pas) et
`event_param: card|unit`. Une instance PARTIE entre le fait et la résolution fait **ignorer**
l'instruction (359.3.e.6), par le même lecteur qu'une liaison morte.

**LA QUESTION D'UN COÛT DE BASE OPTIONNEL SUIT LE RESPONSABLE DE CE QU'ELLE DÉBLOQUE** (383.3.a +
412.1) : « *they may pay [1] to [Buff] it* » est posé au siège du fait et payé de **SON** pool
({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundOptionalBaseCost} `#a-qui-la-question`).
Poser la question au contrôleur du Battlefield aurait fait décider le mauvais joueur, silencieusement.

**Le détecteur rend la LISTE des objets et non leur compte** : la 383.1 fait partir la capacité une
fois par objet, donc chaque départ nomme le sien.

<a id="le-joueur-qui-choisit"></a>
**190.6.c — LE JOUEUR QU'UNE CAPACITÉ DE LIEU NOMME POUR CHOISIR LA CONTRÔLE** (task-187) : une déclenchée de
Battlefield qui ouvre sur un « *they may* » du joueur du fait part au siège de ce FAIT (`TriggerListener`
`#la-190-6-c`), et « *they control* » y est « *friendly* » (`ChooserControlsShape` `#ils-controlent`) — `Abandoned
Hall`, `Star Spring`, `Ripper's Bay`, `Valley of Idols`. « *Another unit* » sur un lieu exclut l'OBJET du fait
(`TargetExclusion` `#lobjet-du-fait`). « *Here* » écrit en prédicat sur le sujet est la Location du fait : là où la
carte a été JOUÉE (`#un-jeu-ici`, le fait `at`, schéma 1.83) ou celle qu'elle a QUITTÉE pour la main
(`#ici-ecrit-en-predicat`, le fait `moved_from`) ; « *non-token* » se lit (`#sans-cet-etat`).

**Ce qui restait refusé de ce chantier a un nom de plus** : `ordinal:filtered_subject:location` (`The Dreaming Tree`,
task-75 puis 150, ENTRÉE par la task-159) et `ready:determiner:self` (`Guards!` —
« *it* » y est l'objet d'un pas antérieur qui le **CRÉE**, or un `create_token` n'inscrit rien dans
la table de la 355.15 : ce qui le débloquerait est une liaison vers un objet créé À L'EXÉCUTION, qui
doit de surcroît survivre à l'arrêt de la 383.3.a.3 posé au rang suivant). Somme close des huit et
remesures CPU :
[task-138](../../../../../docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md#mesures).

**UN ÉVÉNEMENT À PLUSIEURS OBJETS FAIT PARTIR LA CAPACITÉ UNE FOIS PAR OBJET** qui satisfait le
filtre (383.1, ⚖️ n°1 de la task-80) — trois morts sont trois faits. La population lue est celle
qu'`EmittedEvent::concerns()` interroge déjà, source **et** participants (`#participants`), donc
`self` et `filtered` ne répondent pas sur deux plateaux. **Zéro occupant au corpus**, mesuré : aucun
sujet filtré n'écoute un événement à participants, et un `permanent_killed` est crié **par unité**.

<a id="le-plafond-dordre"></a>
**⚠️ ET LE PLAFOND DE LA 383.3.d A GAGNÉ UN OCCUPANT** : `Ravenbloom Student` devenant exécutable,
`Lux Proving Grounds` en pose **trois** exemplaires et produit **quatre** déclenchements simultanés
d'un même siège. `RiftboundOrderTriggersActions::MAX_ORDERED` passe de 3 à **4** — la 383.3.d reste
vraie, le joueur reçoit tous les ordres. Un cinquième ne fera **pas** monter ce chiffre : 5! vaut
120 entrées, et ce qu'il demandera est le geste **incrémental** que ce docblock nomme depuis la
task-40. Récit, somme close des 49 cartes et remesures CPU :
[task-80](../../../../../docs/tasks/task-80-le-sujet-est-un-objet-filtre.md#mesures).

**LE REFUS EST NOMMÉ PAR FAMILLE.** `unsupported_trigger_restriction` porte le **genre** en détail,
donc « N cartes au sujet inconnu » est devenu autant de chantiers cadrables — et chaque genre nomme
ce qui le fermerait (`EffectCompilationRefusal` `#par-famille`). **Trois des six sont écrits** :
`turn_owner` lit le Turn Player (304), `window` un Showdown ouvert (308.1) ou un Combat (466), et
`ordinal` le **registre du tour** (383.1, schéma 1.35 — voir `#la-nieme-fois`). Les trois autres
demandent un état que rien ne stocke — un `[Hidden]` pour `origin` (811, sans producteur), le compte
des unités d'un camp à l'instant du fait pour `designation`, une charge utile d'événement plus riche
que le siège, l'objet et les participants d'`EmittedEvent` pour `event_qualifier`.

**⚠️ QUATRE DES SIX SONT ÉCRITS DEPUIS LA TASK-98** : `event_qualifier` a reçu la charge utile qu'il
demandait (`#la-charge-utile-dun-fait`), et **quatre de ses cinq valeurs** sont lues — `with_spell`
(355.9.a.2), `after_attack` (466.2.c), `open_battlefield` (170.11.c), `with_mighty_units` (708). La
cinquième, `of_gear`, garde son refus **par son nom** : zéro occupant au corpus. `origin` est lu
depuis la task-135 et `designation` depuis la task-145 (`#seul-a-la-detection`) : les six genres
sont écrits.

<a id="seul-a-la-detection"></a>
**« *When a friendly unit attacks or defends ALONE* » SE LIT À LA DÉTECTION** (740.2.a/b, 323.2,
task-145 — `Mask of Foresight`). Le genre `designation` attendait « *le compte des unités d'un camp à
l'instant du fait* » : c'est le Board de la détection, la 323.2 posant les désignations pendant le
Cleanup que le détecteur suit immédiatement. `TriggerListener::$designation` (`TriggerDesignation`,
`alone` / `one_on_one`) est interrogé sur la SOURCE du cri `gains_*_designation` — l'unité désignée —
par `UnitIsAlone` (131), « *one on one* » étant deux `alone` (740.2.b). Le compilateur ne l'accepte
que sous ces deux événements. « *give **it** +1 [M] this turn* » lit l'objet du fait
(`EffectStep::$onEventObject`, 383.4.a), lu désormais pour un modificateur comme pour une action.
**`Fiora, Peerless` reste dehors** : sa désignation se lit, et c'est la durée « *this combat* »
(`double:duration:this_combat`) qui bute — une valeur de plus d'`EffectDuration`, donc un schéma que
ce chantier ne monte pas.

<a id="la-nieme-fois"></a>
**« *THE [Nth] TIME … EACH TURN* » (383.1) SE COMPTE AU REGISTRE DU TOUR**, que `Boardgame` porte
depuis le schéma 1.35 ([ADR 0048](../../../../../docs/adr/0048-schema-1-35-le-registre-du-tour.md)) : la liste
ordonnée des `EmittedEvent` du tour courant, appendue au seul site d'émission et vidée là où
`scoredThisTurn` l'est (472). Il se **stocke** parce que rien ne le redérive — un snapshot porte
l'état d'une partie et jamais ce qui s'y est produit —, et ce n'est **pas** l'`events[]` que §12.12
interdit : il ne porte qu'un tour, il n'est servi à aucun navigateur, et c'est un compteur de règle.

**La grammaire écrit la même question sous DEUX clefs** — `trigger.filters[]: ordinal_occurrence` et
`subject.restrictions[]: ordinal` (la famille B de la task-71) — et le compilateur les réconcilie en
**un** rang, deux rangs différents étant refusés par leur nom. **Le compte a deux portées, celles du
sujet** : l'objet quand le sujet exige la source (383.4.a), le siège sinon.

<a id="ton-nieme-objet"></a>
**« *YOUR SECOND CARD EACH TURN* » N'EST PAS UNE TROISIÈME ÉCRITURE DU RANG — c'est un SUJET QUI NE
DÉCRIT AUCUN OBJET** (task-137, ⚖️ n°2 option A), et la mesure a corrigé le cadrage : les quatre
cartes (`Astral Heron`, `Darius, Trifarian` ×2, `Frigid Jewel`) portent leur rang dans
`subject.restrictions[]: ordinal`, c'est-à-dire la **seconde** clef ci-dessus, lue depuis la
task-75. Ce qui les refusait est le `determiner: each` posé sur le **filtre** du sujet.

Or ce filtre ne dit que `controller: friendly`, exactement le siège que `reference.role: controller`
nomme déjà : un sujet qui ne restreint **rien** de l'objet n'est pas un sujet filtré. Il entre donc
par la branche `any`, le compte reste par **SIÈGE**, et `ordinal:filtered_subject` gardait ses zéro
occupant — il ne refuse plus que ce qui décrit réellement un objet.

**QUATRE conditions, et la quatrième est celle qui empêche la lecture d'être fausse**
({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#le-siege-redit`) :
l'objet n'est décrit par rien, le contrôleur est `friendly`, le rôle est `controller`, et
**l'ÉVÉNEMENT rend l'objet au siège du fait**. La dernière est une liste **FERMÉE et mesurée** —
`card_played` (420.4.a) et `draw` (414.1) : une unité AMIE peut mourir de l'action d'un adversaire
(`#le-sujet-est-un-objet`), donc `permanent_killed` n'y est pas et n'y sera jamais. Cinq refus
nommés, **zéro occupant chacun**.

**⚠️ `Astral Heron` N'ENTRE PAS POUR AUTANT**, et son refus DESCEND d'un cran : son texte n'écrit
aucune fenêtre (« *your next card costs [2][A][A] less* », sans « *this turn* »), donc sa passive
retardée bute sur `delayed:scope:none` (`#une-capacite-retardee`) — le premier occupant de ce refus.
Somme close des huit, les deux paires CPU et le schéma que le ⚖️ n°1 demande :
[task-137](../../../../../docs/tasks/task-137-a-player-et-your-second-card.md#mesures).

**La 383.1.b est tenue par l'ORDRE et par aucune question** : le registre est rempli fait par fait,
donc de deux morts simultanées la première ne trouve rien avant elle et part, la seconde en trouve
une et ne part pas. Le contrôleur ne désigne donc pas l'instance que la règle lui accorde — un aveu
nommé, parce qu'aucune carte du corpus ne fait dépendre son EFFET de l'instance retenue.

**Ce qui reste refusé, et ce que chacun attend** : un rang sur un sujet filtré dont le filtre lit
ce qui NE SURVIT PAS (`#le-nieme-objet-filtre`), une portée de **partie**
(`scope: this_game`, 2 cartes — un registre de partie, pas de tour), une **phase**
(`phase: beginning`, 1 carte — c'est une circonstance de la famille C, qui ne connaît que le
Showdown et le Combat). Les deux autres lecteurs possibles du même registre sont **nommés et non
écrits**, faute d'occupant : `cost_modifier.appliesToOrdinal` (`CostModifierShape`
`#ordinal-sans-occupant`) et `static.condition: ordinal_occurrence` (`PassiveAbility`
`#ordinal-nest-pas-le-frein`), dont les trois cartes butent toutes plus haut. Récit, somme close des
seize et mesures : [task-75](../../../../../docs/tasks/task-75-les-compteurs-par-tour.md#couverture-75).

<a id="le-nieme-objet-filtre"></a>
**« *THE FIRST TIME A FRIENDLY UNIT DIES EACH TURN* » EST UN RANG SUR UN SUJET FILTRÉ, ET IL SE COMPTE**
(383.1.b, task-150, ⚖️ n°2 option A — `Wraith of Echoes`, que la règle cite). Le registre porte
l'INSTANCE de chaque fait (1.52), et le détecteur redécrit chaque objet passé par le MÊME prédicat
que l'objet courant ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector}
`#le-nieme-objet-filtre`) : une unité morte se retrouve au Trash (808.1.d.3), et son contrôleur a
survécu au changement de zone (189). Une mort ENNEMIE n'avance donc pas le rang d'une capacité qui
écoute une mort AMIE, et la 383.1.b reste tenue par l'ORDRE.

**Le rang n'est admis que sur des critères qui SURVIVENT** — le contrôleur, les types, les coûts
imprimés, « *another* » (l'identité de l'instance). Trois formes gardent leur refus, chacune sous
son nom : un ÉTAT qui tombe (`ordinal:filtered_subject:state`, 124.1), un LIEU
(`ordinal:filtered_subject:location` — `The Dreaming Tree`, dont l'unité « *here* » passée peut avoir
bougé depuis) et une CIRCONSTANCE du fait (`ordinal:filtered_subject:qualifier`).

**Un token qui a cessé d'exister (186.1) n'est retrouvé ni pour son propre fait ni pour un fait
passé** : le sujet filtré l'ignore dans les deux sens, un écart NOMMÉ plutôt que deux réponses pour
une même question. Somme close et remesures : [task-150](../../../../../docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md#mesures).

<a id="la-troisieme-ecriture"></a>
**`event_param: object` EST LA TROISIÈME ÉCRITURE DE L'OBJET DU FAIT** (383.4.a, task-151, ⚖️ n°2
option A — `Pirate's Haven`, « *When you ready a friendly unit, give it +1 [M]* », et `Blast Cone` que
le cadrage n'annonçait pas). `EVENT_OBJECT_PARAMS` la lit avec `card` et `unit`, et un test tient que
les trois produisent le même pas. Somme close : [task-151](../../../../../docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md#mesures).

<a id="la-premiere-de-la-partie"></a>
**« *EACH PLAYER'S FIRST BEGINNING PHASE* » SE LIT SANS REGISTRE** (115.2, 485.7, task-155). Le seul
`scope: this_game` lu : à l'instant où sa Beginning Phase commence, un siège qui n'a jamais channelé
(`Boardgame::hasChannelled()`, le fait de la 487.7) en est à sa première, tour supplémentaire compris
(`RiftboundEffectCompiler` `#la-premiere-de-la-partie`). « *each player's* » d'une phase est `any_player`
(315.2, `#each-player-dune-phase`) et « *that player* » le siège du fait (412.1).

<a id="un-battlefield-sans-controleur"></a>
**UN BATTLEFIELD SANS CONTRÔLEUR ÉCOUTE, POUR LE TURN PLAYER** (190.6.b, task-155). L'exemple de la
règle est `The Arena's Greatest` : ses capacités partent, le Turn Player en étant le contrôleur, mais
seul un rôle qui ne nomme pas « *you* » y répond (190.6.d — `RiftboundTriggerDetector`
`#personne-na-dit-you`). `Frozen Fortress` entre par la même porte. Mesure : [task-155](../../../../../docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md#mesures).

<a id="buffed-au-moment-du-fait"></a>
**L'ÉTAT BUFFED NOTÉ AU MOMENT DE LA MORT** (705, 359.3.f.3, task-157 — `Vanguard Helm` : « *When a
buffed friendly unit dies* »). Le jumeau de l'état Stunned : le Kill pose `buffed` dans les `facts` AVANT
que la sortie ne retire le Buff (`EventFact` `#buffed`, schéma 1.65, ADR 0096), et `SubjectCondition`
le relit au look-back. Une sortie du Board sans mort (`left_board`) ne note rien et garde le refus
`is_buffed:looks_back`. Mesure : [task-157](../../../../../docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md#mesures).

<a id="sans-ce-tag"></a>
**« *ANOTHER NON-RECRUIT UNIT* » : UN TAG NIÉ SE LIT AU LOOK-BACK** (133.8.a, 187.1, task-158 — `Viktor,
Leader`). `TriggerListener::$lacksTags` porte les `originId` que l'objet du fait ne doit pas porter ; les
tags imprimés ou déclarés d'un token survivent au changement de zone, donc se relisent sur une unité déjà
au Trash. Sans ce filtre, Viktor bouclerait sur ses propres Recruits. Mesure : [task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures).

<a id="mighty"></a>
**« *WHEN YOU PLAY A [MIGHTY] UNIT* » LIT L'IMPRIMÉE SUR LA CHAIN** (708, 710, 711, task-158 —
`Relentless Storm`). `SubjectCondition::Mighty` reçoit la Might que le détecteur résout par
`LayersResolver::of()` — la courante sur le Board, l'imprimée hors du Board, et une unité jouée est sur la
Chain. Il survit au changement de zone (711). Mesure : [task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures).

<a id="depuis-le-trash"></a>
**UNE DÉCLENCHÉE ÉCOUTE DEPUIS LE TRASH QUAND ELLE S'Y DÉCRIT, OU QUAND SON FAIT L'Y POSE** (385.1, 385.2,
383.2.c.1). Deux formes, lues par le compilateur, portées par `TriggerListener::$listensFromTrash`, et le
détecteur balaie les Trashes (zone publique, 108.2.d) pour ces capacités seules :

- **elle se décrit** (385.2, `Super Mega Death Rocket!`) : « *return THIS from your trash* » sur l'effet
  (`RiftboundEffectCompiler` `#le-trash-se-decrit`) — elle n'écoute que là ;
- **son fait pose sa source au Trash** (383.2.c.1, `Flame Chompers`, `Mask Mother`, `Scrapheap`) : un sujet
  `self` et un fait dont `GameEvent::arrivesInTheTrash()` répond oui — la défausse, seule
  (`RiftboundEffectCompiler` `#elle-arrive-au-trash`). Une Condition à plusieurs faits se découpe : la défausse
  de `Scrapheap` s'entend du Trash, son jeu du Board, sa mort par le *look-back* (808.1.d.2), jamais deux fois
  (`TriggerListener` `#elle-arrive-au-trash`).

« *You may pay [X] to play me* » fait du coût de base (383.3.b) le prix du Limited Play qui suit : le coût
imprimé de la carte n'est pas payé une seconde fois (420.3.b, `#le-prix-du-jeu`). Mesures :
[task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures),
[task-178](../../../../../docs/tasks/task-178-les-retours-du-test-en-live.md#mesures-178-e1).

<a id="activer-les-conquer"></a>
**« *ACTIVATE THE CONQUER EFFECTS OF UNITS HERE* » EST UNE ÉMISSION SYNTHÉTIQUE** (383.4.g, 383.4.g.1,
383.4.c, task-159 — `Reckoner's Arena`). L'exécution crie un `conquered` par siège qui a des unités à la
Location de la source, entendu de ces unités SEULES (`EmittedEvent` `#une-activation`) et jamais inscrit
au registre du tour (`Boardgame::emitActivation()`) : aucun Conquer n'a eu lieu. Le reste de chaque
Condition s'évalue normalement — un Conquer Effect qui lit l'excédent de dégâts ne part pas, faute de
Combat. `Hunt` en fait partie, par ses participants. Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="un-choix-ici"></a>
**« *WHEN A PLAYER CHOOSES A FRIENDLY UNIT HERE WITH A SPELL FOR THE FIRST TIME EACH TURN* »** (355.8,
383.1, 355.9.a.2, task-159 — `The Dreaming Tree`). Le fait arrive à l'objet CHOISI et non au Battlefield,
donc « *here* » se compare au lieu que le choix a noté (`EventFact` `#le-lieu-du-choix`, schéma 1.66,
ADR 0097 — `TriggerListener::hearsAChoiceHere()`). Le rang se compte **par joueur** sur le registre, un
choix passé comptant s'il remplit la même Condition, charge utile comprise
(`RiftboundTriggerDetector` `#le-premier-choix-du-joueur`) ; « *they draw 1* » est le joueur du fait.
Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="un-battlefield-que-vous-controlez"></a>
**« *WHEN AN ENEMY UNIT ATTACKS A BATTLEFIELD YOU CONTROL* » COMPARE LE CONTRÔLE AU MOMENT DE LA DÉSIGNATION**
(190.2.b, 466.2.c.3, 740.1.a, task-160 — `Nine-Tailed Fox`). Le sujet porte `controlled_battlefield`
(CardAst 2.165) ; le contrôle du Battlefield attaqué est comparé au contrôleur de la source quand l'unité
gagne la désignation Attacker. Mesure : [task-160](../../../../../docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md#mesures).

<a id="le-cout-paye-est-dans-la-condition"></a>
**« *WHEN YOU PLAY ME, IF YOU PAID THE ADDITIONAL COST, …* » EST UNE CONDITION DE DÉCLENCHEMENT** (383.2.a.1,
356.4.f.1, task-164 — `Blast Corps Cadet`, `Frostcoat Cub`, `Zaun Punk`, `Masa`, `Zed, From the Shadows`). Le
`conditional` de tête est relevé dans la Condition (`TriggerEventConditionShape` `#le-cout-paye`) et lu sur le fait
`card_played` à la détection (`AdditionalCostWasPaid`) ; son `then` devient l'effet, qui cible à la mise sur la
Chain. Le relèvement reste borné aux conditions qui parlent du FAIT : `Sona, Harmonious` garde
`conditional:then:ready`. Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="role-self-ici"></a>
**« *WHEN A SHOWDOWN BEGINS HERE* » NE NOMME AUCUN JOUEUR** (359.3.f.1, 383.4.a, task-181 — `Diana, Lunari`) : `role: self`
sur un sujet `any/here` se lit `role: none` — le fait arrive à un lieu, `location: here` le compare déjà
(`EmittedEvent::concerns()`), et aucun siège n'est comparé. Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="depuis-une-location"></a>
**« *WHEN I MOVE FROM A LOCATION* » EST TOUT MOVE** (197, 421.1, task-181 — `Lillia, Fae Fawn`) : une Base et un
Battlefield sont deux Locations, donc la grammaire écrit `location: any` avec `direction: from`, et le compilateur
n'y pose aucune borne d'origine ; le « *there* » de l'effet relit l'origine sur la charge utile du fait
(`CreatedToken` `#la-ou-le-move-est-parti`). Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="un-tag-exige"></a>
**« *WHEN YOU PLAY ME OR ANOTHER DRAGON* » EXIGE UN TAG DU SUJET** (150.2, 383.2.a, task-182 — `Gentle Gemdragon`) :
`filter.tags` est lu comme `filter.lacksTags` (`TriggerListener` `#avec-ce-tag`), sur les tags imprimés ou déclarés de
l'objet du fait, qui survivent au changement de zone. Mesure : [task-182](../../../../../docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md#mesures).

<a id="la-condition-sort-du-sujet"></a>
**« *WHILE I'M AT A BATTLEFIELD* » DANS LA CLAUSE EST LA CONDITION DE LA SOURCE, PAS UN LIEU DU FAIT** (383.2.a.1,
task-184 — `Pyke, Returned`, `Vex, Apathetic`) : une condition que la grammaire reconnaît est retirée de la clause avant la
lecture du sujet (`AstAssembler`), donc « *an enemy unit dies* » garde un lieu `any` et « *an opponent plays a unit* »
retrouve son objet. Mesure : [task-184](../../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#mesures).

<a id="une-mort-ici"></a>
**« *WHEN AN ENEMY UNIT HERE DIES* » SE LIT SUR LA LOCATION QUE LA MORT NOTE** (359.3.f.1, 808.1.d.3, 383.3.e,
task-196 — `Nasus, Guardian of Knowledge`). `Kill::announce()` note la Location de l'objet (`EventFact::At`) avant de le
déplacer ; `is_at_my_battlefield` sur une mort est lu comme `location: here` (`RiftboundEffectCompiler`
`#ici-ecrit-en-predicat`) et comparé à la Location de la source (`TriggerListener` `#un-jeu-ici`). Mesure :
[task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="que-tu-possedes"></a>
**« *WHEN YOU BANISH A CARD YOU OWN* » LIT LE PROPRIÉTAIRE** (127.1, task-200 — `Master of Shadows`).
`TriggerListener::$ownedByController` : le propriétaire de l'objet du fait est le contrôleur de la source ; la propriété
ne change jamais, donc elle se relit au look-back sur une carte déjà bannie. Mesure : [task-200](../../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#mesures).

<a id="le-cout-de-base-dune-capacite"></a>
**« *WHEN YOU PLAY A UNIT, GEAR, OR ACTIVATED ABILITY WITH ENERGY COST [7] OR MORE* » EST UNE CONDITION À DEUX CLAUSES**
(206, 206.1, 377.2.a, 383.2.a, task-205 — `Curator of the Sands`). La tête écoute `card_played` (une unité ou un gear, le
coût IMPRIMÉ de la carte, 206), l'alternative `ability_activated` (le coût de BASE de la capacité, 206.1) ; le seuil ne lit
jamais le total payé (356.4). La base voyage de l'activation au fait (`EventFact::BaseEnergyCost`, schéma 1.91,
[ADR 0131](../../../../../docs/adr/0131-schema-1-91-le-cout-de-base-d-une-capacite-activee.md)) et le détecteur la lit
(`RiftboundTriggerDetector` `#le-cout-de-base-dune-capacite`). Mesure : [task-205](../../../../../docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md#mesures).

<a id="au-dessus-de-chaque-autre"></a>
**« *WHEN YOU PLAY A UNIT WITH MIGHT GREATER THAN EACH OTHER UNIT ON THE BOARD* » LIT UNE MARGE DE MIGHT** (710, 383.2.c,
task-212 — `Titanic Shrine`) : la Might courante de l'unité jouée contre la plus haute des autres unités du Board, à la
détection (`TriggerListener` `#au-dessus-de-chaque-autre`, `RiftboundTriggerDetector` `#la-marge`). « *a card with
Energy cost [7] or more* » (`Meticulous Restorationist`) est le seuil de coût imprimé que le filtre lisait déjà. Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="un-objet-a-un-battlefield"></a>
**« *WHEN A FRIENDLY GEAR AT A BATTLEFIELD DIES* » SE LIT SUR LE LIEU NOTÉ PAR LE FAIT** (141.1.a.1, 808.1.d.3, task-213 —
`Battlefield Armorer`) : le lieu que la grammaire pose sur l'objet devient `location: battlefield`
(`RiftboundEffectCompiler` `#un-objet-a-un-battlefield`), relu sur `EventFact::At` quand l'objet a quitté le Board. Mesure : [task-213](../../../../../docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#mesures).

<a id="le-controle-davant"></a>
**« *A BATTLEFIELD THAT WAS UNCONTROLLED* » EST UNE CIRCONSTANCE DU CONQUER** (170.11.b, task-214 — `Yone, Blademaster`
rad-181-167) : le fait `was_uncontrolled` (schéma 1.97) est posé au cri depuis le contrôleur d'avant et lu par
`EventQualifier::WasUncontrolled`. Mesure : [task-214](../../../../../docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#mesures).

<a id="chaque-joueur-sa-premiere-fois"></a>
**« *FOR EACH PLAYER, THE FIRST TIME … EACH TURN, THEY …* » EST UN DÉCLENCHEUR PAR JOUEUR** (190.6.c, 383.1, task-215 —
`Rakelstake`, `Black Rose Sanctum`) : la grammaire le normalise en déclencheur `any_player` marqué `forEachPlayer`
(CardAst 2.184), le joueur du fait le contrôle (`ChooserControlsShape` `#pour-chaque-joueur`) et le rang se compte par
son siège, une mort ici comprise (`Kill::announce()` note la Location). Mesure : [task-215](../../../../../docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#mesures).

<a id="lacte-de-pioche"></a>
**« *WHEN YOU DRAW 1 OR MORE CARDS* » ÉCOUTE L'ACTE, PAS LA CARTE** (414.1, 383.2.a.1, task-218 — `Zero Point Inflection`) : le
dernier cri d'un acte porte sa taille (`EventFact::ActSize`, schéma 1.98), la restriction `act` devient `DrawActOfAtLeast` et
« *9 or more OTHER cards* » une `HandSizeIs` comptée hors de l'acte, toutes deux sur l'oreille. Mesure : [task-218](../../../../../docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#mesures).

<a id="deploy-tenu-par-un-adversaire"></a>
**« *WHEN AN OPPONENT HOLDS HERE, KILL THIS* » EST SYNTHÉTISÉE** (830.1.b, 471.2, 383.4.d, task-222) : sur un `held` dont le
lieu (`at`) est celui du gear, et dont le siège n'est pas son contrôleur (`RiftboundTriggerDetector` `#deploy-synthetise`) ;
une par permanent (830.2), son item porte `sourceKeyword: deploy` (schéma 1.100). Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

<a id="un-mot-clef-sur-le-sujet"></a>
**« *WHEN YOU PLAY A GEAR WITH [DEPLOY]* » FILTRE LE SUJET PAR UN MOT-CLEF** (830.3, task-222 — `Exemplar of Demacia`) :
`TriggerListener::$keyword` (`#avec-ce-mot-clef`), relu sur l'objet du fait par `KeywordsResolver::has()`.

<a id="un-amplificateur-ici-sur-une-mort"></a>
**« *FRIENDLY [DEATHKNELL] EFFECTS HERE TRIGGER AN ADDITIONAL TIME* » LIT LE LIEU NOTÉ DE LA MORT** (808.2, 808.1.d.3,
task-222 — `Detonation Amplifier`) : le lieu d'un `permanent_killed` est sa clef `at` (`battlefieldOfEvent()`), comparé à
celui de l'amplificateur. Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

<a id="disarm-a-l-attaque"></a>
**« *WHEN I ATTACK, GIVE AN ENEMY UNIT HERE -X [M] THIS TURN* » EST SYNTHÉTISÉE, UNE FOIS PAR UNITÉ** (831.1.d, 831.1.d.1,
383.4.e, task-223) : sur le `gains_attacker_designation` de l'unité qui porte `[Disarm]` (`RiftboundTriggerDetector`
`#disarm-synthetise`), son item porte `sourceKeyword: disarm` (schéma 1.101) ; le X est la Disarm Value TOTALE relue à
l'exécution (359.3.f.2, `LayersResolver::disarmValueOf()`). Mesure : [task-223](../../../../../docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md#mesures).

<a id="une-might-reduite-ici"></a>
**« *WHEN YOU REDUCE THE MIGHT OF AN ENEMY UNIT HERE BY 1 OR MORE* » ÉCOUTE LE FAIT `might_reduced`** (479.4, task-223 —
`Ahri, Confident`) : crié par `EffectExecutor::modify()` pour une baisse d'au moins 1 posée par un effet (`GameEvent`
`#une-might-reduite`), « *here* » comparé à la Location notée (`TriggerListener::hearsAPlayHere()`), « *by N or more* » la
restriction `reduced_by` devenue `ReducedByAtLeast` sur l'oreille. Mesure : [task-223](../../../../../docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md#mesures).

<a id="les-objets-du-fait"></a>
**« *WHEN ONE OR MORE FRIENDLY UNITS ATTACK HERE, GIVE ONE OF THEM +2 [M]* » PART UNE FOIS PAR ACTE, ET DÉSIGNE DANS LE LOT**
(383.4.e, 383.4.e.2.a, 355.5, task-227 — `Demacian Standard`, schéma 1.103) : un sujet `at_least 1` fait un écouteur de
GROUPE (`TriggerListener` `#un-sujet-de-groupe`), qui part une fois pour les objets d'un même ACTE (`EmittedEvent`
`#un-acte` — la passe de désignations du Cleanup et un acte d'épuisement, `Exhaust` `#un-acte`, en déclarent un) ; l'item porte le LOT (`EventIdentity`
`#le-lot`, clef `eventLot` à partir de deux), et « *one of them* » désigne parmi lui (`TargetRequirement`
`#parmi-les-objets-du-fait`) — une unité arrivée par une autre action n'en est pas (⚖️ n°3 en A). Un fait sans acte est
le sien : « *one or more* » de discard, recycle, stun ou mort part comme avant, une fois par fait. « *Here* » sur une
désignation, ou sur une tenue, se compare au Battlefield que le fait NOTE (`RiftboundTriggerDetector` `#note-ici`) : un gear
posé là n'est ni l'objet ni un participant du cri. Mesure : [task-227](../../../../../docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#mesures).
