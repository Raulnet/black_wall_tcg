# Moteur Riftbound — Le grain d'un refus, et les déclenchements

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 2164 à 2341 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="grain-action"></a>
### Le grain d'un refus est l'ACTION, jamais la carte

**« Jamais silencieusement faux » est le principe** : une carte ne doit pas être jouable en
promettant un texte qui ne s'exécutera jamais, sans erreur et sans trace. Ce qui serait faux est
d'en tirer « donc la carte entière est refusée ». Le refus se pose sur **la plus petite action qui
mentirait** (décision Raulnet, 2026-08-16).

La classification est calculée, jamais devinée : `UnemittedEvent` est la table fermée des événements
que le corpus écoute et que `GameEvent` n'émet pas, chacun avec son producteur (`EventProducer`) et
sa règle. `UnemittedEventTest` la tient fermée **sur les artefacts** — pas d'événement sans verdict,
pas de verdict sans carte qui l'écoute.

| Cas | Ce que la table constate | Issue |
|---|---|---|
| **1 — vacuité** | aucune action ni handler ne produit le fait | la capacité est inerte, la carte redevient **jouable** |
| **2 — auto-produit** | seul le Standard Move de l'unité **elle-même** produirait le fait | la carte est jouable et **son Move refusé** — **aucun occupant** |
| **3 — hétéro-produit** | le fait se produit et personne ne peut décliner ce qui le produit (la sortie de Board d'un Kill, 351.1) | la carte **reste refusée** |

**Le cas 2 est VIDE**, et c'est une issue possible plutôt qu'un exemple : le jour où un événement
n'aura pour producteur qu'une action discrétionnaire de son propre objet, il se réécrira
(`EventProducer` `#le-cas-2-est-vide`).

<a id="trois-engine-facts-de-moins"></a>
**IL RESTE DEUX `EngineFact`, et la task-87 en a retiré TROIS le même jour** — `chosen` (355.8),
`recycle` (417) et `draw` (414). C'est le premier départ de ce verdict-là, et il ne ressemble à
aucun des précédents : les onze événements partis avant attendaient un **geste** (un handler, une
Game Action), ceux-ci l'avaient et ce qui manquait était le **cri**. C'est exactement ce que le cas
3 dit — « le fait se produit, rien ne peut l'empêcher, la carte reste refusée » —, donc aucune
capacité n'a été rendue inerte et aucun chiffre de déclencheur neutralisé n'a bougé.

**Ce qu'il a fallu trancher n'était pas le producteur mais le GRAIN et le MOMENT**, ce qu'aucune
règle n'écrit pour `chosen` : il est crié à la **finalisation** de l'item (`GameEvent::Chosen`
`#a-la-finalisation`, la 809.1.c payant « *each time they choose* » à la 356.2), un cri par cible
retenue ; un recyclage crie par **ACTE** (417.1, « *one or more cards* ») et une pioche par
**CARTE** (414.1, « *a single card* »), parce que `Frigid Jewel` compte « *your second card each
turn* » et que le registre du tour compte des **faits**.

<a id="une-activee-a-resolu"></a>
**Il n'en reste aucun : `ability_activated` est crié à la RÉSOLUTION d'une capacité activée posée sur la Chain** (377.2.a,
task-171 — `Prize of Progress`, schéma 1.75), avec le fait `of_gear` ; un `[Add]` ne le crie pas — il résout hors Chain
(430.2) et un Add défait par la 445.2.a n'a pas été utilisé (`GameEvent` `#pas-un-add`). Mesure :
[task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures). `left_board` est crié au point commun des changements
de zone (`ZoneTransfer` `#quitter-le-board`, 319.6 / 124.1), après le déplacement, et il regarde en
arrière comme la mort (`GameEvent::LeftBoard` `#quitter-regarde-en-arriere`) — une carte face cachée
qui quitte sa Facedown Zone ne crie rien (422.3, 107.3.e). Mesure : [task-155](../../../../../docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md#mesures). Somme close des 16 écoutantes et remesures :
[task-87](../../../../../docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md#mesures).

**Le compte des déclencheurs neutralisés n'a pas à descendre, il a à être RELU.**
`riftbound:effects:coverage` les compte dans une section à eux, et un `no_producer` est **daté du
moteur qui le porte** : le jour où un émetteur ou un handler naît, ces cartes redeviennent refusées
et la liste jouable raccourcit. **C'est le seul chiffre de ce dossier dont une remontée soit une
bonne nouvelle.**

**Il vaut 1 aujourd'hui** (`card_seen_while_looking`), et **deux** handlers l'ont laissé **là où il
était** — `reveal` (425) et `burn` (441), l'inverse exact du `stun` ci-dessous. Le premier a deux
écoutantes qui butent ailleurs (une `replacement`, et une qui écoute depuis le Main Deck) ; le
second n'en neutralisait **aucune**, sa seule écoutante du corpus (`Forgotten Relic`, ven-108-166)
étant une capacité **retardée** que rien ne compile. Un `NoProducer` peut donc être levé sans qu'un
seul chiffre de la couverture bouge, et c'est ce que la task-79 a mesuré. Sa
descente de **7 à 1** est la
démonstration de la phrase ci-dessus plutôt qu'un progrès : le handler `stun` (424) fait exister le
fait, donc `unit_stunned` a quitté `UnemittedEvent` et les **six** capacités qu'il neutralisait ont
cessé d'être inertes — deux redeviennent refusées sur `trigger_subject_unknown`, quatre sur
`unsupported_trigger: filter.controller`. Une baisse de ce compteur n'est donc **pas** une bonne
nouvelle en soi : c'est une colonne qui se vide dans une autre, et il faut lire laquelle
([task-70](../../../../../docs/tasks/task-70-stun.md#mesures)).

### Les déclenchements

**Le CardAst dit de QUOI un déclenchement parle**, et le compilateur le lit au lieu de refuser en
bloc. Sans ce champ, deux cartes aux textes opposés produisaient des nœuds `triggered` **identiques
au byte près**, avec zéro diagnostic : c'est la meilleure illustration du piège que
`docs/CARDAST.md` décrit — structurellement valide, sémantiquement faux, invisible aux trois
rapports. Le récit et sa mesure : [task-04](../../../../../docs/tasks/task-04-effets-et-triggers.md).

`TriggerNode.subject` porte **quatre** questions, chacune fermée :

| champ | valeurs | ce qu'il dit |
|---|---|---|
| `object` | `self` / `filtered` / `any` / `unrecorded` | à QUOI le fait est arrivé (383.4.a) |
| `location` | `any` / `here` / `battlefield` / `other_battlefield` / `unrecorded` | OÙ (359.3.f.1, 141.1.a.1, 740.1.a) |
| `direction` | `to` / `from` / `null` | le SENS du lieu, que seul `move_completed` (455) ait |
| `restrictions[]` | **sept** genres `{kind, …}` | sous quelles CIRCONSTANCES |

<a id="une-condition-n-clauses"></a>
**ET UNE CAPACITÉ A N CONDITIONS, PAS UNE** (383.2.a, schéma CardAst 2.159,
[ADR 0057](../../../../../docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md)). La 383.3.a.3 cite
`Ornn, Blacksmith` mot pour mot — « *When you play me **or when I hold**, …* » — comme **UNE**
capacité dont la Condition tient deux clauses. `TriggerNode.alternatives[]` les porte, chacune avec
SES événements, SA référence et SON sujet ; les champs de tête restent la première clause, et la
clef est **absente** quand il n'y en a qu'une.

**Le RANG d'une capacité ne bouge pas**, et c'est la raison de la forme : `sourceAbilityIndex`
(1.22) et `delayedAbilityIndex` (1.39) sont des adresses que les snapshots portent, donc scinder en
deux `triggered` de même effet aurait déplacé toute capacité suivante de la carte.

**Une clause est un ÉCOUTEUR COMPLET** (`TriggerListener` `#alternatives`) : le détecteur lui pose
exactement les mêmes questions qu'à la tête, et **s'arrête à la première qui répond** — la 383.1 dit
« *once for each time its condition is met* », donc un fait fait partir la capacité une fois. Un
refus porte le **rang** de la clause qui bute (`alt:{n}:` devant le détail), sans quoi deux
chantiers distincts se compteraient sous un mot.

**La septième circonstance est `participant`** (435.1.a.1) — « *When you attach an Equipment **to
me*** » : le sujet est `self`, l'Equipment est ce **avec quoi** le fait arrive. `Attach::perform()` crie
l'objet ATTACHÉ en source et le Top-Most en participant, donc « *me* » se reconnaît par le participant
et le tag se lit sur l'attaché (`TriggerListener` `#lattache-a-moi`, task-165 — `Aphelios, Exalted`,
`Jax, Unrelenting`) ; toute autre forme garde un refus nommé (`participant:shape`). Mesures :
[task-95](../../../../../docs/tasks/task-95-les-conditions-composees-dun-declencheur.md#mesures),
[task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

**`unrecorded` reste l'aveu et il ne se dilue pas** : ce que la grammaire ne range dans aucun de ces
quatre champs y reste, et reste tarifé dans `report-gaps`
(`TriggerClauseParser::subjectRestriction`). Consommer sans représenter est pire que laisser
visible, et la task-71 a ajouté des champs sans jamais retirer cette porte.

<a id="le-legion"></a>
**`[Legion]` (812) EST LA TROISIÈME DEPENDENT ABILITY, ET SA CONDITION SE LIT AU REGISTRE DU TOUR**
(task-111) : « *[Legion] > When you play me, …* » n'est Active que si son contrôleur a **Finalized une
AUTRE carte** ce tour-ci (812.1.c), donc le contrôle se pose là où celui d'`[Empowered]` se pose déjà
— sur le `TriggerListener` (`#loreille-dune-legion`), rien n'étant stocké et tout étant relu à
l'instant où la capacité pourrait partir. La **812.2** est vraie sans une ligne : trois Legion d'un
même siège lisent le même registre.

**⚠️ FINALISÉE N'EST PAS RÉSOLUE, et c'est ce qui a décidé du fait à lire** : `card_played` part à la
RÉSOLUTION (420.4.a, `#419-4-a`), donc un sort **contré** (426) ne le crie jamais alors que la 812.1.c
le compte. Le registre porte donc `card_finalized` (329.3, schéma **1.46**,
[ADR 0066](../../../../../docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md)), crié par le
**seul** site où la 329.3 a lieu (`ChainProcess::finalize()` `#la-finalisation-est-un-fait`), un cri
par **CARTE** — une capacité n'en crie aucun (401), et la porteuse s'exclut par son instance (« *a
card different* »). **Aucune carte du corpus ne l'écoute**, mesuré : il n'entre dans aucun
déclencheur.

**L'item porte `legion` (812.3) EN PLUS de son rang**, et c'est ce qui distingue ce mot-clef des cinq
autres `TriggeredKeyword` : leur capacité est au **règlement** et se fabrique, le `[Text]` d'un
`[Legion]` est dans l'artefact et se compile par son adresse. Les trois lecteurs de `sourceKeyword`
demandent donc `synthesizesItsAbility()` là où ils demandaient « ce champ est-il posé ? »
({@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword} `#ecrite-sur-la-carte`).

<a id="le-legion-hors-dune-declenchee"></a>
**LE MÊME PRÉDICAT SERT UNE REMISE ET UNE ACTIVÉE** (812.1.c, task-144) : la question « *ce siège
a-t-il Finalized une AUTRE carte ce tour ?* » se pose hors de toute détection sur le registre ENTIER
(`TurnLedger` `#la-812-1-c-hors-detection`), et deux lecteurs la posent :

| Forme | Carte | Lecteur |
|---|---|---|
| un modificateur de coût (356.4.a) | `Noxus Hopeful` (« *[Legion] — I cost [2] less* ») | {@see \App\Plugin\Riftbound\Game\Effect\Condition\AnotherCardFinalizedThisTurn}, relu au site du Total Cost comme toute remise (131.4) |
| une condition d'USAGE (377.2.b) | `Sun Disc`, les trois `Hand of Noxus` | `ActivationRestriction::Legion` — la grammaire range `legion` parmi les `permissiveKeywordIds`, et ce n'est pas une permission (812.1) |

<a id="la-borne-en-queue-deffet"></a>
**« *USE THIS ABILITY ONLY WHILE I'M AT A BATTLEFIELD* » EST UNE TROISIÈME CONDITION D'USAGE**
(377.2.b, task-148) : la grammaire l'écrit en DERNIER pas de l'effet de l'activée — un
`restrict_permission: activate_this_ability` sur la source sous `while_condition: is_at_battlefield`
— et le compilateur l'en retire pour la lire en `ActivationRestriction::AtABattlefield`, par les trois
sites qui recompilent l'effet d'une activée (`RiftboundEffectCompiler` `#la-borne-en-queue-deffet`).
`Caitlyn, Patrolling`, `Xerath, Freed` et `Ultrasoft Poro` en sont les occupants ; le verdict grisé
est `UnplayableReason::NotAtABattlefield`, le refus doublé `RefusalCode::SourceNotAtABattlefield`. Deux
conditions d'usage sur une capacité sont refusées par leur nom (`activated:use_restriction:twice`,
zéro occupant). Somme close : [task-148](../../../../../docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md#mesures).

**Une activée `[Legion]` inactive est ÉCARTÉE et grisée**, la stance de l'`[Empower]` déjà Empowered :
`UnplayableReason::NoOtherCardPlayed` sous la couche `restricted`, `RefusalCode::NoOtherCardFinalized`
pour qui contourne l'offre. `Sun Disc` est le **troisième écrivain** de `delayedAbilities` après un
sort et une déclenchée — une passive retardée (391.4) posée par une ACTIVÉE, lue par
`EntryStateResolver` `#la-fenetre` sans une ligne.

**Ce qui reste dehors, et par son nom** : un `[Legion]` dont le `[Text]` n'est ni une déclenchée ni
une remise garde le refus que sa FORME lui donne — `static:action`,
`static:optional:alternate_cost:legion`, une carte chacun ; une activée qui porterait `[Legion]` ET
une autre condition d'usage est refusée sous `activated:dependent_keyword:legion:use_restriction`
(zéro occupant) ; un `[Legion]` **accordé** est refusé sous
`grant_keyword:legion:dependent` (zéro occupant) ; et la 812.3 comme **critère** d'une autre carte
n'a aucun occupant lisible. Somme close des huit et remesures CPU :
[task-111](../../../../../docs/tasks/task-111-legion.md#mesures).

<a id="toutes-mes-capacites"></a>
**« *USE MY ABILITIES ONLY WHILE I'M AT A BATTLEFIELD* » BORNE TOUTES LES ACTIVÉES DE LA CARTE** (377.2.b,
task-167 — `Renata Glasc, Mastermind`) : la grammaire l'écrit en passive (`restrict_permission:
activate_my_abilities`, `while_condition: is_at_battlefield` sur la source) ; ce n'est pas une passive mais la
condition d'usage de chaque activée, posée en `ActivationRestriction::AtABattlefield` par `activations()`
(`UseMyAbilitiesShape`). Le compilateur et `RiftboundPrintedCharacteristics::readRestrictions()` l'écartent des
passives ; une capacité qui porterait déjà une autre condition n'est pas offerte (zéro occupant). Mesure :
[task-167](../../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="lamplificateur"></a>
**UNE PASSIVE PEUT AJOUTER UN DÉPART, ET C'EST UN `PendingTrigger` DE PLUS** (383.1, task-122,
⚖️ n°2 option A) : « *Your [Deathknell] effects trigger an additional time* » (`Karthus, Eternal`),
« *Your hold / conquer effects for … **here*** » (`Blue Sentinel`, `Red Brambleback`) font partir la
capacité **deux fois**, et la seconde est une copie posée **juste après l'original** dans le lot que
la 383.3.d fait ordonner. L'autre lecture — résoudre l'item deux fois — est fausse par la règle : la
383.3.d ordonne des **ITEMS**, jamais des résolutions.

**Rien n'est stocké** : la copie est un item de plus dans `pendingTriggers` (schéma 1.24, déjà
porté) et l'amplificateur se **relit** de l'artefact à chaque détection (363), donc **aucun schéma
ne monte**.

**Deux critères, chacun cité par sa règle** ({@see TriggerAmplifier} `#deux-criteres-une-regle-chacun`) :
un `[Deathknell]` est lu comme « *this **and similar effects that trigger on their source's
death*** » (808.1.d) — le fait doit nommer la SOURCE de la capacité amplifiée, donc « *when a
friendly unit dies* » n'en est pas un —, et le « *here* » se compare au Battlefield que le Hold
(471.2) ou le Conquer (471.1) porte en source. Le « *Your* » est le contrôleur de la capacité
**amplifiée** (740.1.a) et jamais le siège du fait : un Deathknell part d'une mort que l'adversaire
a provoquée.

**⚠️ LE PLAFOND DE LA 383.3.d N'A PAS BOUGÉ, ET CE QUI EST PERMUTÉ A CHANGÉ** : `MAX_ORDERED` vaut
toujours **4** (`#le-plafond-dordre`), et un lot doublé le dépasse — **mesuré**, pas supposé :
`Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` lève sur **6** déclenchements simultanés au
premier Hold que `Blue Sentinel` amplifie. Ce qui est permuté est donc le **GROUPE** et non
l'entrée : deux `PendingTrigger` identiques champ pour champ sont deux copies d'une même capacité,
et elles sont posées côte à côte
({@see RiftboundOrderTriggersActions} `#deux-copies-restent-ensemble`).

**C'est OFFRIR MOINS que la 383.3.d, et c'est nommé** : la règle laisse intercaler une autre
capacité entre deux instances, et cet ordre-là n'est pas offert — la stance de l'ADR 0006, le moteur
offre moins que la carte, jamais plus. **Rien n'est stocké** pour ça : l'identité de deux entrées
est une fonction pure de leur payload, donc le schéma 1.24 ne bouge pas. Deux `[Deathknell]` d'un
même permanent (808.2.a) portent deux `abilityIndex` et restent **distincts**. Le geste
**incrémental** que le docblock nomme depuis la task-40 reste hors périmètre.

<a id="au-dela-du-plafond"></a>
**AU-DELÀ DU PLAFOND, L'OFFRE SE RÉDUIT ET NE LÈVE PLUS** (task-149) : `Ekko, Recurrent` fait partir
un `[Deathknell]` de plus, et un sort qui balaie le Board en fait partir **six** d'un même siège
(mesuré, `Lux Infinite 1` / `Leblanc Tempo Primer`, graine 6 — la partie levait). Au-delà de quatre
GROUPES, l'offre porte N entrées : l'identité en tête, puis chaque groupe placé EN PREMIER, les autres
dans l'ordre de pose ({@see RiftboundOrderTriggersActions} `#au-dela-du-plafond`). C'est OFFRIR MOINS
que la 383.3.d — N ordres et non N! —, et c'est une décision prise **HORS ⚖️**, soumise à Raulnet
([task-149](../../../../../docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md#au-dela-du-plafond)) :
l'alternative nommée depuis la task-40 est le geste INCRÉMENTAL, qui rendrait tous les ordres.

**Ce qui reste refusé porte son nom** (`static:trigger_amplifier:{forme}`), zéro occupant chacun :
un fait qu'aucun critère ne borne (`event:{id}`), une Location que la source ne nomme pas
(`location_scope:{id}`), un montant absent, et une passive **conditionnée**. Somme close des cinq
cartes : [task-122](../../../../../docs/tasks/task-122-trois-formes-de-passive.md#mesures).

<a id="le-controleur-de-lobjet-tue"></a>
**« *KILL A UNIT AT A BATTLEFIELD. ITS CONTROLLER DRAWS 2* » : DEUX INSTRUCTIONS LIÉES** (359.3.e.14,
359.3.e.14.a, 355.10.d, task-156 — `Hidden Blade`, `Detonate`). Le responsable de la pioche est le
contrôleur de l'objet que le rang PRÉCÉDENT tue, lu juste avant la mort (`EffectStep::$controllerOfStep`,
`EffectExecutor` `#le-controleur-lu-avant`) ; si le Kill est ignoré, la pioche l'est aussi. Ce joueur
n'est pas une cible (355.10.d). Seul le rang immédiatement précédent est lu : rien ne suspend entre les
deux. Mesure : [task-156](../../../../../docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md#mesures).


<a id="une-fois-par-tour"></a>
**« *USE ONLY ONCE PER TURN* » EST UNE QUATRIÈME CONDITION D'USAGE** (377.2.b, task-165 — `Azir, Ascendant`) :
`ActivationRestriction::OncePerTurn`, inscrite au registre du tour à l'activation (`TurnLedger`
`#les-capacites-utilisees`, schéma 1.69) et vidée avec lui. Verdict grisé `UnplayableReason::AlreadyUsedThisTurn`,
refus doublé `RefusalCode::AbilityAlreadyUsedThisTurn`. Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="depuis-un-battlefield"></a>
**« *WHEN I MOVE FROM A BATTLEFIELD* » LIT L'ORIGINE** (449.1, 458.1, task-168 — `Harpoon Squad`). Un sujet `direction:
from` au lieu `battlefield` compare la Location QUITTÉE que le cri `move_completed` porte (`TriggerListener` `#depuis-ici`) :
elle doit être un Battlefield, la destination ne compte pas. Un Recall n'est pas un Move et ne crie rien ici. Mesure :
[task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="accordee"></a>
**« *THIS TURN, THAT UNIT HAS "WHEN I CONQUER, YOU MAY MOVE ME TO MY BASE"* » : UNE CAPACITÉ DÉCLENCHÉE ACCORDÉE**
(479.3.a, 383.4.c, task-169 — `Relentless Pursuit`). Un effet actif `grant_ability` l'adresse (la carte, le rang du pas
qui l'accorde) ; le détecteur l'écoute comme une capacité de l'objet, et l'item porte la section `granted`, le rang et
`borrowedCardId` — la forme de la capacité empruntée, donc chaque site qui recompile un item la relit sans changer.
L'objet est la source : « *me* » et l'arrêt du « *you may* » (420.3) sont les siens. Seul l'effet d'une carte en accorde
(`grant_ability:in_ability`), et une capacité accordée autre que déclenchée garde son refus (`grant_ability:activated`).
Schéma 1.73, [ADR 0107](../../../../../docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md). Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="unique-sans-effet"></a>
**`[UNIQUE]` N'A AUCUN EFFET EN PARTIE** (825.3.a, 825.4, task-169 — `Forgefire Cape`, `Rabadon's Deathcrown`,
`Shurelya's Requiem`). Le mot-clef rejoint les ignorés du compilateur (`RiftboundEffectCompiler`
`#unique-est-une-contrainte-de-deck`) ; la contrainte de construction est tenue par `RiftboundDeckLegality`. Les trois
cartes entrent avec leur `[Equip]`, leur Effect Text étant honoré (`#effect-text-applique`). Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="effect-text-applique"></a>
**UN EFFECT TEXT EST HONORÉ QUAND CHAQUE CAPACITÉ ÉCOUTE OU EST UNE PASSIVE APPLIQUÉE** (136.2.b, 718.3, 435.4, task-170 —
`Rabadon's Deathcrown`, `Shurelya's Requiem`). Deux familles de passives sont lues depuis l'attaché, qui partage la
Location du porteur : le Bonus Damage (713) et une passive amie sans « *I* », sans « *other* » et sans condition
(`EffectTextPassive` `#lue-depuis-lattache`) ; tout autre `static` garde le refus de l'`[Equip]`. « *Me* » dans un
Effect Text est le porteur pour sa propre mort (136.2.d, 808.1.c — `RiftboundEffectCompiler` `#me-est-le-porteur`) ;
sous un autre fait il vise encore l'attaché, un écart nommé. Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-texte-deux-fois"></a>
**UN OBJET A SON TEXTE AUTANT DE FOIS QUE LA SOURCE UNIQUE LE DIT** (136.2.c, 718.3, 479.1, task-190 — `Svellsongur`).
`TextCopies` (`#la-source-unique`) rend `1 + N`, `N` étant le nombre de cartes attachées qui copient le texte IMPRIMÉ de
leur porteur (479.1.c : la copie, en couche 1, ne prend ni l'Effect Text d'un autre attaché ni elle-même) ; rien
n'est stocké, détaché le nombre retombe. Chaque lecteur du texte d'un objet y figure avec son verdict — `multiplied`
(une déclenchée part N fois, une valeur de mot-clef et un Bonus Damage se somment, une remise s'applique N fois, une
borne « *once per turn* » ou « *haven't chosen this turn* » compte N usages, N regards avant de révéler),
`redundant` (un booléen, un Replacement de mort que le premier exemplaire épuise) ou `not_on_a_unit` —, et
`TextCopiesReadersTest` rougit sur un lecteur qui n'a pas décidé. Une mort relit la note des attaches prise au départ
(`EmittedEvent` `#les-attaches-notees`). Mesure : [task-190](../../../../../docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md#mesures).

<a id="toi-ou-un-allie"></a>
**« *YOU OR AN ALLY* » SE LIT « *YOU* »** (383.4.d, 485.2.a, task-170 — `Chem-Baroness`, `Gloomist`) : le moteur ne
joue que le Duel, où le joueur n'a pas d'allié (`RiftboundEffectCompiler` `#toi-ou-un-allie`). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="selon-le-type"></a>
**« *DO THE FOLLOWING BASED ON THE DISCARDED CARD'S TYPE* » EST UN REFLEXIVE TRIGGER** (388.1.b, 389.1, task-181 —
`Hwei, Brooding Painter`) : la défausse en résolution note sa carte sur l'item (`discarded:{rang}:{instance}`,
schéma 1.79), et chaque type de cette carte pose sa branche en item Pending — deux types, deux branches (`Patched
Porobot`). Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="repeter-le-play-effect"></a>
**« *REPEAT THIS GEAR'S PLAY EFFECT* » REND L'EFFET DE LA PLAY EFFECT, PAR SON RANG** (383.4.a, task-181 — `Sprite
Fountain`) : le renvoi est résolu à la lecture de l'artefact (`RiftboundEffectCompiler` `#repeter-le-play-effect`) ; ce
n'est pas l'activation de la 383.4.g.1. Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="une-copie"></a>
**UN OBJET DEVENU COPIE PORTE LE `cardId` DE CE QU'IL COPIE** (479.1, task-181, ⚖️ n°1 en A — `Keeper of Masks`) :
les traits copiables (479.1.b.1) sont ceux d'un `cardId`, donc chaque lecteur lit la copie par son chemin ordinaire ;
la marque `copyOf` garde la Might de l'objet (non copiable) et ce qu'il était (`CopyOf`
`#la-copie-est-une-caracteristique-derivee`, [ADR 0114](../../../../../docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md)).
« *It becomes a copy of THAT unit* » (`Mirror Image`, task-186) lit le rang désigné (`CopyInstruction`
`#une-autre-source`) ; `Deceiver` garde un refus nommé. Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures),
[task-186](../../../../../docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md#mesures).

<a id="un-declenchement-retire"></a>
**« *YOUR [TEMPORARY] EFFECTS AT MY BATTLEFIELD DON'T TRIGGER* » RETIRE LA 816.1.c À UN LIEU** (816.1.c, 359.3.f.1,
task-182 — `LeBlanc, Everywhere at Once`) : `TriggerSuppressorShape` lit le mot-clef par sa Trigger Condition
(`beginning_phase_started`), et `RiftboundTriggerDetector` ne synthétise pas le `[Temporary]` d'un permanent dont une
unité du même siège, au même Battlefield, porte la passive ; rien n'est stocké. Mesure : [task-182](../../../../../docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md#mesures).

<a id="n-fois-par-tour"></a>
**« *ONCE EACH TURN, WHEN …* » BORNE LES DÉPARTS D'UNE DÉCLENCHÉE** (383.3.e.1, task-184 — `Pyke, Returned`) : le
compilateur pose `TriggerListener::$perTurn` et le détecteur compte au registre du tour, sous la clef des activées bornées
de la 377.2.b (`TurnLedger` `#les-capacites-utilisees`), en notant la capacité à son DÉPART. Un « *you may* » en tête
(383.3.e.2, `Seraphine, Inspiring`) s'inscrit à l'ACCEPTATION : l'oreille compte sans noter (`TriggerListener`
`#a-lacceptation`), l'effet compilé porte `usesTheTurnOnAcceptance` et le geste qui accepte l'écrit (`PlayCard`
`#lusage-a-lacceptation`) ; un refus n'écrit rien (383.3.e.2.b). Une cible qui manquerait (383.3.a.2) ferait moins que la
carte, zéro occupant. Mesures : [task-184](../../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#mesures),
[task-232](../../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232).

<a id="un-cout-applique-jamais-du"></a>
**UN COÛT APPLIQUÉ N'EST DÛ QUE PAR L'ACTION À LAQUELLE IL EST LIÉ** (204.4, 204.4.a, 144.3 — `Mageseeker Investigator`) :
« *Opponents must pay [A] for each unit beyond the first to move multiple units … at the same time* » n'est dû que par le
Move SIMULTANÉ (`StandardMove` `#le-move-simultane`), une fois par unité au-delà de la première (`AppliedMoveCost`
`#par-unite-au-dela-de-la-premiere`), et jamais par un Move d'une unité ni par plusieurs Moves par effet (451, nommé).
`AppliedCostShape` `#une-action-que-le-moteur-noffre-pas` ; tout autre coût appliqué garde son refus
(`static:applied_cost:{action}`). Mesures : [task-184](../../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#mesures),
[task-232](../../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232).

<a id="pendant-ta-phase"></a>
**« *THE FIRST TIME … DURING YOUR BEGINNING PHASE EACH TURN* » BORNE LE RANG À UNE PHASE** (383.1, 315, task-185 —
`Shard of Undoing`) : `TriggerListener::$ordinalPhase` ; le détecteur ne pose le rang qu'au tour du contrôleur et pendant
cette phase, et ne compte que les faits criés pendant elle (`TurnLedger` `#la-phase-dun-fait`). Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="pendant-un-paiement"></a>
**CE QUI PART PENDANT QU'UNE CARTE EST JOUÉE ATTEND SA FINALISATION** (357, 383.3, task-185 — `Sacrifice`) : la Deathknell de
l'unité tuée pour payer un coût additionnel est tenue dans `pendingTriggers` tant que l'item le plus ancien de la Chain
est une CARTE Pending (`Boardgame` `#une-carte-en-cours-de-jeu`) — ni posée, ni ordonnée (383.3.d) avant que le paiement
soit fini. Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="deux-conditions-dusage"></a>
**« *USE ONLY IF YOU'VE CHOSEN AN ENEMY UNIT THIS TURN AND ONLY ONCE EACH TURN* » SONT DEUX CONDITIONS D'USAGE** (377.2.b,
383.3.e, task-199 — `Hungry Wolf`). La fréquence est la restriction de la capacité (`#une-fois-par-tour`), le fait du tour
voyage à côté comme prédicat (`RiftboundActivation` `#deux-conditions`) ; le motif grisé nomme celle qui manque. Mesure :
[task-199](../../../../../docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md#mesures).

<a id="lepuisement-crie"></a>
**« *WHEN I BECOME EXHAUSTED* » ÉCOUTE UN FAIT CRIÉ PAR UN SEUL POINT DE PASSAGE** (415.1, 415.2, 415.3.a, task-211 —
`Riven, Broken Blade`, `Resplendent Rostrum`, `Seraphine, Not Alone`) : `unit_exhausted` part de `Game/Action/Exhaust`
(`#le-jumeau-de-ready`) sur la seule transition (415.1.c), depuis chaque site qui épuise un objet du Board — un coût
d'activée (la `[exhaust]` du Rostrum fait partir sa propre capacité), le Standard Move, un coût désigné, un Replacement,
l'instruction `exhaust`. Une carte qui entre épuisée ne crie rien, et un `[Add]` non plus : son paiement peut être défait
(445.2.a, `Exhaust` `#pas-un-add`). Schéma 1.96, ADR 0138. Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="un-acte-depuisement"></a>
**« *WHEN YOU EXHAUST THREE OR MORE FRIENDLY UNITS AT THE SAME TIME* » COMPTE UN ACTE** (144.3.c, 370.1.a.2, 412.1 —
`Seraphine, Inspiring`) : un site qui épuise plusieurs objets en une Game Action passe par `Exhaust::act()` — le Move
simultané, une instruction `each` (`Unchecked Power`), la remise de `Starry-Eyed Songstress` (ses désignations sans taille,
sa source la dernière) — et le DERNIER cri de l'acte porte sa taille (`EventFact::ActSize`, `Exhaust` `#un-acte`) ; un
épuisement seul est un acte de 1. La taille n'est posée que pour les objets du siège QUI AGIT (`#le-siege-qui-agit`) : un
épuisement accompli par l'adversaire crie sans taille, et « *you exhaust* » n'y part pas. La restriction `act` sur
`unit_exhausted` devient `ActOfAtLeast` (CardAst 2.194). Mesure : [task-232](../../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232).
