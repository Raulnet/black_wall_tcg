# Moteur Riftbound — Smart Pass, pas du moteur, pile de continuations, regarder et révéler

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 244 à 417 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="le-smart-pass"></a>
**LE SMART PASS** — quand une fenêtre s'ouvre sur un siège **humain** dont l'offre ne porte que la
passe, le moteur passe pour lui : un pas, un snapshot, **aucune ligne de `session_decisions`**
(des alternatives vides ne sont pas une décision). Il couvre **deux** fenêtres, la 338.1 (Priority)
et le Showdown (347.2, Focus). Quatre bornes :

- **il lit « la fenêtre est ouverte » et non « l'état est Closed »** : un item **Pending** ferme
  aussi l'état (354.1) et n'est pas une fenêtre — c'est un DEVOIR (337.1), et personne n'y détient
  Priority (312.1.b). Une **résolution suspendue** (420.3) n'en est pas une non plus
  (`RiftboundSeatOffer::smartPasses()` `#ni-la-419-3`) ;
- **il lit les RÉPONSES de la fenêtre**, pas une liste de cartes : la 338.1.a et la 347.1
  écrivent « *Play a Card **or Activated Ability*** », donc « une seule réponse, la passe » se lit
  « rien à répondre » **quel que soit le genre de la réponse**. Les taps de la Base n'en sont pas
  (430.2.a, `#les-taps-du-showdown`) : `RiftboundTurnActions::answersIn()` les écarte, et
  `only_legal_action` compte la même liste ;
- **il ne juge aucune réponse**, et **il ne regarde pas le contrôleur du siège** — ça se lit dans
  `game_session_seats`, pas sur un plateau. Un siège CPU garde son chemin **et sa ligne de journal**,
  dont `alternatives` porte ce qu'il a **décliné** ;
- **`smartPass()` porte un `match` qui LÈVE** — Chain non vide → Priority (338.1.b), Showdown →
  Focus (347.2), et rien d'autre. Ce sont trois passes distinctes et les confondre est une faute de
  règle. La **Chain se lit AVANT le Showdown** : un Showdown dont la Chain n'est pas vide est
  d'abord un Closed State (310.2, 336).

[ADR 0005](../../../../../docs/adr/0005-le-smart-pass.md). **Écarté nommément** : le mode MANUAL du §46 et la
fuite d'information du §47, sans objet en solo contre un CPU, à rouvrir le jour d'un PvP.

**Trois passes, trois identifiants, et les confondre est une faute de règle** : `pass` finit une
phase (305), `chain:pass_priority` rend la parole sur la Chain (339), `showdown:pass_focus` fait
tourner le Focus — et c'est elle seule que la 347.2.a compte pour fermer la fenêtre.

<a id="les-taps-du-showdown"></a>
**LE SIÈGE QUI TIENT LA FENÊTRE TAPE SES RUNES — LE FOCUS D'UN SHOWDOWN COMME LA PRIORITY D'UNE CHAIN**
(164.2, 347.1, 338.1.a, 430.3). Les deux capacités d'une rune sont `[Reaction]`, donc legally timed, et
la 430.3 les ouvre avant l'annonce d'une carte : `forShowdown()` (sous la 347.1) et `forReactionWindow()`
(sous la 338.1.a) offrent les quatre `add:` du plateau (épuiser, recycler, et les deux annulations) par
l'émetteur de la Main Phase (`#un-seul-emetteur-add`), juste après la passe ; `RiftboundShowdownAction`
et `RiftboundReactionAction` les exécutent par `RiftboundAddAbilityAction`. **Un tap n'est pas un
« Play »** : la 430.2 le résout sur-le-champ, aucun item ne se pose, la 430.2.a garde le Focus ou la
Priority au siège, et ni la suite de passes de la 347.2.a ni celle de la 339.1 ne bougent. **Aucune
politique ne tape d'avance** : `ShowdownView::firstAnswer()` saute le genre `Add`, la vue d'une fenêtre
de Reactions ne reçoit que ses réponses (`RiftboundTurnActions::answersIn()`, le regard d'un pas plus
loin compris), et un CPU paie sous l'attente `pay` (`most_runes_ready`). Récit et mesures :
[task-178](../../../../../docs/tasks/task-178-les-retours-du-test-en-live.md#livree-e4).

<a id="un-lot-nest-pas-un-pas"></a>
**UN LOT DE DÉCLENCHEMENTS QUI ATTEND SON ORDRE N'EST PAS UN PAS DU MOTEUR** (383.3.d).
`engineStepIsOutstanding()` répond `false` tant que `pendingTriggers()->awaitedSeat()` nomme
quelqu'un, parce que `advance()` pose la question du **moteur** avant celle du **siège** et que seul
`RiftboundTurnEngine::awaitedSeat()` lisait le lot. Sans ça, un lot doublé d'une tâche de tour
(315-317) faisait gagner la tâche, dont `RiftboundTriggerDetector::detect()` **LÈVE** — drainer la
file d'événements par-dessus écraserait des déclenchements que rien ne pourrait reconstruire
(`Boardgame` `#transitoire`). Le lot est la question d'un siège, que la branche des sièges dispatche
déjà. Récit et mesure :
[task-70](../../../../../docs/tasks/task-70-stun.md#mesures).

<a id="showdown-ne-se-refermait-pas"></a>
**IL N'EXISTE QU'UNE LISTE DE PAS DE MOTEUR**, et c'est ce qu'une fenêtre de Showdown qui ne se
refermait pas a coûté : `RiftboundAdvanceSession::engineStepIsOutstanding()` `#un-seul-lecteur` est
la source unique (« reste-t-il un pas que le moteur ferait seul sur ce plateau ? »),
`performEngineStep()` dispatche la **même** liste dans l'ordre du règlement, et un désaccord entre
les deux **lève**. La projection n'ajoute que ce qui lui est propre — la 117 d'un siège CPU et « le
siège attendu répondra-t-il tout seul ? », deux questions de `game_session_seats` et non de plateau.
Récit et mesure : [task-19](../../../../../docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#showdown-ne-se-refermait-pas).

<a id="long-etait-vert-sur-un-gel"></a>
**UNE PARTIE CPU CONTRE CPU S'ARRÊTE POUR DEUX RAISONS — elle est gagnée, ou le moteur a perdu le
fil — et un parcours qui ne les sépare pas ne prouve pas ce que son titre annonce.** Un gel rend
`awaiting: none` sans règle citée, exactement comme une victoire ; le seul garde est
`lifecycle === 'finished'`, que `session-skeleton.spec.js` demande désormais. C'est le seul chiffre
de ce dépôt à avoir été publié faux, et il l'a été parce que le parcours ne demandait jamais à la
partie si elle était finie. Récit et mesure :
[task-19](../../../../../docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#long-etait-vert-sur-un-gel).

**Une capacité ACTIVÉE traverse le même Process of Play qu'une carte** (400, 402-407) et entre dans
les **trois** fenêtres — Main Phase, 338.1.a et 347.1 — par le même énumérateur et le même
exécuteur. La permission est lue sur la **capacité** et jamais sur la fenêtre appelante
(`ActivationPermission`), et la vérification est un **aiguillage** : elle teste les deux fenêtres
puis **retombe** sur les trois bornes (806.2, 813.2 — une permission *ajoute* une fenêtre sans en
retirer aucune).

<a id="les-capacites-empruntees"></a>
**UNE SOURCE PEUT JOUER LE TEXTE D'UNE AUTRE CARTE** (479.3, task-149, schéma 1.60,
[ADR 0083](../../../../../docs/adr/0083-schema-1-60-les-capacites-empruntees.md)) : « *I have all
[Exhaust] abilities of all friendly legends, units, and gear* » (`Heimerdinger, Inventor`).
L'offre relit à chaque question les activées `[Exhaust]` des amis du Board et de la Legend Zone, la
source exceptée (`RiftboundActivations` `#emprunter`), et l'identifiant gagne un segment —
`activate:{instance}:borrowed:{cardId}:{index}`. L'item garde la SOURCE pour instance (elle
s'épuise, « *me* » la désigne, 359.3.f.1) et porte `borrowedCardId`, que `ChainItem::effectAddress()`
lit pour recompiler le texte ; le coût, la reprise et le paiement relisent la capacité dans la liste
de cette carte-là. **Seules les capacités IMPRIMÉES sont prêtées** : deux emprunteurs face à face ne
se prêtent rien. Le menu contextuel compose l'identifiant emprunté et nomme la carte prêteuse
(`../plateau.md#emprunter-au-navigateur`).

**`[Reaction]` se lit DEUX fois et c'est voulu** : `RiftboundEffectCompiler` l'**ignore** en
compilant (813.3, « *It is only Permission* ») et le **demande** par `isReaction()`. La lecture est
**surchargée** plutôt que doublée pour la Reaction conditionnelle d'`[Ambush]` (822.1.b) :
`wouldHaveReaction()` lit d'abord la forme nue, puis la circonstance. La 811.6 (une carte cachée qui
gagne le mot-clef) **s'y est ajoutée de la même façon** depuis la task-135, et dans la MÊME méthode
comme ce docblock l'annonçait depuis la task-29 : ce qu'elle lit est l'ÉTAT — être dans une Facedown
Zone depuis un tour antérieur (`08-cacher-et-face-cachee.md#reaction-le-tour-suivant`) — et jamais un mot-clef imprimé, la 811.3 laissant une carte `[Hidden]` se jouer normalement
depuis la main (`#jouer-depuis-la-face-cachee`).

<a id="la-pile-de-continuations"></a>
**Une résolution SAIT S'ARRÊTER pour demander** (420.3) : `EffectExecutor` rend le rang de
l'instruction au lieu de l'exécuter, le plateau porte l'arrêt et `resumeResolution()` reprend au rang
**suivant**. Le plateau porte aussi **lequel des dix arrêts** est ouvert (`SuspensionStage`, schéma
1.55 — le dixième est la répartition d'un split, `10-ciblage.md#le-split`) — dix moments écrivent le même objet, donc rien d'autre ne le dirait, et c'est lui qui décide
**quel énumérateur** répond quand plusieurs questions se posent sous le même genre. Ce qui reste NON
payé de la 420.3 est le **rejeu depuis une zone**, sans occupant exécutable.

**Ce que le plateau porte est une PILE depuis le schéma 1.49** (task-124,
[ADR 0070](../../../../../docs/adr/0070-schema-1-49-la-pile-de-continuations.md)) : `Boardgame::$continuations`,
une liste de **frames** dont la TÊTE est la question ouverte et dont les frames dessous attendent.
L'enregistrement plat de la 1.15 tenait neuf arrêts sans jamais empiler — chacun demande quelque
chose à celui qui exécute, il répond, la résolution repart, et 340.1 comme 321 interdisent qu'autre
chose se produise entretemps. **Ce qui casse cette forme est la 420.3 appliquée à un SORT** : il
« *lingers* » (359.3), la fenêtre de la 359.3.c s'ouvre à l'**autre** siège, et deux résolutions
peuvent être ouvertes à la fois.

**RIEN DU CONTRAT N'A BOUGÉ** : les dix arrêts, leurs énumérateurs, `awaiting.detail`, les
identifiants d'action et `advance()` (un pas, un snapshot) opèrent sur la **tête**, c'est-à-dire sur
ce qu'ils lisaient déjà. Une frame PARQUÉE — `awaitsChainItem`, l'item dont elle attend la sortie de
Chain — n'attend **personne** et laisse la Chain avoir le sol. **Mesuré sur 60 parties CPU contre
CPU** (32 197 snapshots) : profondeur maximale **1**, aucune frame parquée, aucun payload portant
encore la clef `suspended` ([task-124](../../../../../docs/tasks/task-124-la-pile-de-continuations.md#mesures)).

**La frame PARQUÉE a un producteur** : un sort joué en résolution (`19-play-en-resolution.md#un-sort-joue-en-resolution`) ; une
frame parquée n'est pas une question ouverte (`Boardgame::hasOpenQuestion()`). **Une famille ne passe pas par la pile** : le
Replacement optionnel de la mort se pose par un pas REJOUÉ et non par une frame (`#un-pas-rejoue`).

<a id="reveler-une-main-un-regard"></a>
**RÉVÉLER (425) A DEUX FORMES, ET AUCUNE DES DEUX N'EST UN ARRÊT DE PLUS** (task-99).

**La MAIN d'un joueur désigné** (425.3.a) se présente en entier — aucun nombre, la main courante
(`EffectStep` `#deux-formes-un-nombre`) —, et le `choose` qui suit cherche dans **cette** main :
`TargetRequirement::$zoneOwner` dit à qui est la zone hors Board, là où la 88 ne connaissait que
celle du choisisseur. Le ROLE voyage et jamais le rang — la question se pose à l'étape 2 du Process
of Play, où aucune table de cibles n'est encore lue, et la 487 ne met qu'un adversaire en face
(`RiftboundEffectCompiler` `#le-role-plutot-que-le-rang`). **Elle ne se masque PAS** : la 425.1 la
présente « *to all players* », donc c'est la seule main de ce moteur dont les candidates soient
publiques (`TargetRequirement` `#une-main-revelee-est-publique`).

**« *Look at the top N, you may reveal one from among them and draw it, then recycle the rest* »**
(425.4.a) est une **COMPOSITION** de deux arrêts déjà écrits, et le genre `choice` gagne une SOURCE
sans gagner un arrêt (⚖️ n°2 de la task-99, option A) : le regard est un `predict` qui ne pose
aucune question — personne n'y recycle (437.1) —, le « you may » est le `ResolutionCost` NU de la
383.3.a.3, et **accepter REMPLACE cet arrêt par celui de la 437.1 au même rang**. C'est le geste
que la 81 avait écrit pour un `play` (`LimitedPlay` `#deux-questions-un-rang`), repris pour une
seconde question.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** (⚖️ n°3, option A) : les N cartes se relisent du
dessus du deck à chaque question, et ce que le pas de recyclage a besoin de savoir — une carte
est-elle partie — voyage par la table de cibles de la 355.15.

**`ExecutableEffect::Recycle` (417) entre pour UNE forme**, « *recycle the rest* » : le geste servait
déjà trois sites depuis la task-87, ce qui manquait était une façon pour une **carte** de le
demander. Toute autre forme garde un refus par son nom.

**La politique CPU DÉCLINE** (`declines_optional_costs`), donc un siège CPU recycle tout et ne
pioche jamais par ces huit cartes : c'est l'aveu, et la mesure le publie. Somme close des quatorze
et remesures : [task-99](../../../../../docs/tasks/task-99-reveler-une-main-un-regard.md#mesures).

<a id="choisir-dans-un-lot-regarde"></a>
**ET LA COMPOSITION A DEUX SORTIES DE PLUS — JOUER, ou METTRE EN MAIN** (task-136, ⚖️ n°1 option A).
« *Reveal the top 2 of your Main Deck. You may play one. Then recycle the rest.* » (`Rek'Sai, Swarm
Queen` ×2, `Void Burrower`, `Void Rush`) et « *Look at the top 3. Put 1 into your hand and recycle
the rest.* » (`Stacked Deck`) sont le **même** geste du règlement que la 425.4.a, à ceci près que ce
qu'on fait de la carte prise est un **Play** (420.3) ou un changement de zone (124) au lieu d'une
pioche.

**LES TROIS NŒUDS COMPILENT EN UN SEUL PAS**, et c'est ce qui les sépare de la 99 : le « *you may* »
de tête enveloppe le geste **entier** — « *you may reveal …* » (`Rek'Sai`), « *you may exhaust me to
reveal …* » (`Void Burrower`) —, or une suspension porte UN rang (schéma 1.15). Trois rangs auraient
laissé la prise et le recyclage courir après un refus. Le regard, la prise et « *the rest* » vivent
donc au même rang ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#un-seul-rang`), et
la porte est le drapeau `optional` du pas ou sa {@see CostGatedInstruction}.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** : le lot est un **PRÉFIXE** du Main Deck relu à
chaque question, et ce qui en sort en sort par le dessus — donc « le reste » vaut les `N - 1`
premières cartes une fois la prise faite, sans qu'aucun `lookedAt[]` n'existe.

**Le masquage suit la FORME du regard et jamais l'arrêt**, la discipline de la task-114 : un
`reveal` présente « *to all players* » (425.1) et ses candidates voyagent aux **deux** sièges — la
stance de la main révélée —, un `predict`/« *Look at* » (108.2.a) ne présente rien et les sert au
**seul** siège attendu. `SuspensionStage::Predict` est réemployé avec un **TROISIÈME** énumérateur,
donc l'identifiant (`predict:{rang}:keep` pour « aucune »), la politique CPU et le navigateur ne
distinguent rien de plus.

**Les termes de la 420.3.b entrent par les champs de `LimitedPlay`** (⚖️ n°2, option A) : la remise
de la 356.4.a (« *reducing its cost by [2]* ») était déjà lue, et `LimitedPlayDestination` gagne
`SourceLocation` pour « *you may play it here* » (359.3.f.1). La clause « *if the played card is a
unit* » est **vérifiée à la compilation** plutôt que portée jusqu'à l'exécution : la 359.2.d la rend
vraie — seule une unité choisit une Location, un Gear non-Unit entrant à la Base quoi qu'il arrive.

<a id="un-sort-du-lot"></a>
**UN SORT DU LOT EST OFFERT QUAND IL EST JOUABLE ET PAYABLE** (420.3, 359.3, task-175 —
`PoolCandidates` `#moins-que-la-carte`) : pour le siège qui le jouerait, texte exécutable, cibles légales
(355.8) et prix couvert (`LimitedSpellPrice`, le calcul que le geste lit aussi). Choisi, il est posé
Pending depuis le dessus du Main Deck (420.1.a, `#la-sixieme`) ou le Bannissement, et la résolution se
PARQUE jusqu'à sa sortie de Chain (ADR 0070) ; « *the rest* » attend cette sortie (`pool_rest:{rang}`,
`PlayCard` `#le-reste-attend-le-sort`), et « *each player plays those cards* » reprend au même rang pour le
siège suivant (`#chaque-siege-joue`). Schéma 1.70, [ADR 0102](../../../../../docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md). Mesure : [task-175](../../../../../docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md#mesures).

**La politique CPU GARDE TOUT** (`keeps_top_card`) : un siège CPU ne joue ni ne prend jamais une
carte d'un lot, ce qui est l'aveu et non une stratégie
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
Somme close des cinq, les deux paires CPU et le verdict e2e :
[task-136](../../../../../docs/tasks/task-136-choisir-dans-un-lot-regarde.md#mesures).

<a id="chaque-joueur-regarde"></a>
**« *EACH PLAYER LOOKS AT THE TOP 5, CHOOSES ONE … STARTING WITH THE NEXT PLAYER, EACH PLAYER PLAYS
THOSE CARDS* » EST LE LOT DE LA 136 POSÉ À CHAQUE SIÈGE** (437.1, 420.3, 303.2.a, task-150, ⚖️ n°1
option A — `Promising Future`). Quatre nœuds, deux pas :

| Rang | Ce qui s'y passe | Ordre |
|---|---|---|
| k | chaque siège désigne une carte de SON lot (`PoolSelection::$holdsForLater`), figée dans les choix de l'item (`predict:{rang}:{siège}`, 355.15), le reste recyclé | le Turn Player d'abord (303.2.a), un siège à la fois au MÊME rang |
| k+1 | chaque siège joue la carte qu'il a gardée (420.3, Energy ignorée — 356.1.b.1, le Power dû de SON pool) | en partant du joueur SUIVANT (`EffectStep::$startsWithNextPlayer`) |

**Une frame à la fois, jamais deux** (`PlayCard` `#chaque-siege-regarde`, `#chaque-siege-joue`) : la
question passe au siège suivant en REMPLAÇANT la frame répondue au même rang, la stance de
`#deux-questions-un-rang`, et un siège est marqué joué AVANT que sa case soit demandée. La case est
demandée au siège qui JOUE. **Aucun schéma ne monte** — les choix sont opaques depuis la task-82.

**La référence AVANT de la grammaire est LUE** (le propriétaire de la zone est écrit vers le `choose`
qui suit, alors que `source: each_player` dit déjà « *their* Main Deck ») : la forme est vérifiée
nœud par nœud, **aucune ligne de `Ast/`**. **Un sort n'est pas désignable** — le moteur ne joue pas
de sort en résolution (`#le-play-en-resolution`) — donc un lot sans permanent est recyclé en entier :
c'est offrir MOINS que la carte, et la seconde illustration de la 738 (deux `Time Warp` joués ainsi)
reste hors de portée. Somme close et remesures : [task-150](../../../../../docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md#mesures).

<a id="bannir-dans-un-lot"></a>
**ET UNE TROISIÈME SORTIE : BANNIR, PUIS JOUER** (428, 420.3 — task-145). « *Look at the top 5. You
may banish a unit from among them, then play it, reducing its cost by [5]. Recycle the remaining.* »
(`Reinforce`) et « *You may banish one, then play it. Recycle the rest.* » (`Void Burrower`) écrivent
la prise en `cost_gated` — le `banish` en coût, le `play` en `then` — que `play:binding:unrecorded`
refusait faute de rang. **Lue dans l'idiome, la liaison a celui du lot** : la prise désigne dans le
lot (bornée par « *a unit* », `PoolSelection::$cardTypeIds`), la carte est bannie de son deck par la
Game Action de la task-94, puis jouée depuis le Bannissement (`LimitedPlay::$fromBanishment`, la
quatrième origine) avec la remise de la 356.4.a. **La grammaire ne bouge pas.**

<a id="piocher-dans-un-lot"></a>
**ET UNE QUATRIÈME SORTIE : PIOCHER LA CARTE DÉSIGNÉE** (414.1, 417, 108.2.a, task-167 — `Called Shot`) :
« *Look at the top 2 cards of your Main Deck. Draw one and recycle the other* ». La prise du lot est une pioche — la
414.1 ne lie la pioche au dessus du deck que par défaut (414.1.a) —, donc `PlayCard::takeFromPool()` la fait par
`Draw::named()` et l'événement `draw` crie ; ce n'est pas un « you may », l'offre ne porte aucun `keep`
(`RiftboundEffectCompiler` `#piocher-dans-un-lot`). Mesure : [task-167](../../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-lot-dun-autre"></a>
**LE LOT D'UN AUTRE JOUEUR EST LE LOT DE LA 136, AU DESSUS DU DECK ADVERSE** (425.1, 425.1.a.2, 428.1,
108.6.a, task-161 — `Blind Fury`). « *Choose one and banish it, then play it* » est normalisé par la
grammaire en « *Banish one, then play it* » avec une prise OBLIGATOIRE (355.5,
`SequenceEffectParser::chooseOneAndActOnIt()`) ; `PoolSelection::$fromOpponent` fait regarder le deck
d'en face (`deckOf()`, le lecteur unique), le choix reste au contrôleur, la carte part au Bannissement de
son propriétaire et le contrôleur la joue depuis là, coût ignoré (356.1.b.1) — il en devient le
contrôleur (191.2, `PlayCard` `#qui-joue-controle`) ; le reste retourne sous le deck adverse (417.1.c).
Un sort révélé est joué par le contrôleur quand il est jouable (`#un-sort-du-lot`), recyclé sinon. Mesure : [task-161](../../../../../docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md#mesures).

<a id="la-branche-reflexe"></a>
**« *DO ONE OF THE FOLLOWING BASED ON ITS DOMAIN* » POSE UN CHAIN ITEM DE PLUS** (388, 388.1.b, 389.1,
402.2, task-162 — `Twisted Fate, Gambler`, schéma 1.68, [ADR 0099](../../../../../docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md)).
Le `reveal` du dessus du Rune Deck, le `recycle` qui le relit et le `domain_branch` compilent en UN pas
`ReflexiveTriggerInstruction` (`RiftboundEffectCompiler` `#la-branche-reflexe`), le dernier de sa
capacité ; à la résolution la rune est révélée, recyclée (417.1.b), et son domaine imprimé
(`PrintedCharacteristics::domainsOf()`) choisit la branche (355.10.d). La branche n'est PAS exécutée :
elle devient un item Pending de la même capacité (`ChainItem::$reflexiveBranch`), posé au-dessus de
l'item qui résout — qui sort de la Chain par son identité (`ChainProcess` `#la-branche-au-dessus`) —
puis finalisée comme toute capacité déclenchée (403.2) : ses cibles se choisissent là, et l'adversaire
peut y répondre. Aucun autre « *Do one of the following* » ni « *Do this* » au corpus. Mesure :
[task-162](../../../../../docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md#mesures).

<a id="reveler-jusqua"></a>
**« *REVEAL UNTIL YOU REVEAL A UNIT* » EST UN LOT DONT LA TAILLE SE LIT AU DECK** (432.1.c, task-154,
`Dazzling Aurora`). Le `repeat` borné par un prédicat compile en UN pas du lot de la task-136 :
`PoolSelection::$untilCardTypeIds` et un lecteur unique de la taille (`PoolCandidates::sizeOf()`),
jusqu'à la première carte de la classification comprise, tout le deck quand aucune ne l'est (432.1.c,
sans Burn Out). La prise n'est PAS une question — la seule candidate est la dernière carte révélée —,
le reste part au fond (417.5) et la carte est jouée par la 420.3, coût ignoré (356.1.b.1)
(`PlayCard` `#reveler-jusqua`). Mesure : [task-154](../../../../docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md#mesures).

<a id="chaque-siege-designe"></a>
**« *EACH PLAYER KILLS ONE OF THEIR UNITS* » N'EST PAS UNE CIBLE, C'EST UN ARRÊT PAR SIÈGE** (412.1,
355.10.e, task-154, schéma 1.63). Chaque siège désigne en RÉSOLUTION un objet qu'il contrôle, dans
l'ordre du tour à partir du Turn Player (303.2.a) : le ONZIÈME arrêt (`SuspensionStage::EachSeatChoice`),
servi sous l'attente `choice` avec des candidates du Board, publiques (107.1.d). Un siège sans objet
éligible n'est pas interrogé (359.3.e.11), et les objets désignés meurent ENSEMBLE une fois le dernier
passé. Un lecteur unique de la population (`EachSeatDesignation`) sert la boucle, l'offre et la garde
(`PlayCard` `#chaque-siege-designe`). Mesure : [task-154](../../../../docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md#mesures).

<a id="chaque-siege-garde"></a>
**« *EACH PLAYER CHOOSES 2 UNITS, 2 GEAR, 2 RUNES, AND 2 CARDS IN THEIR HANDS. RECYCLE THE REST* » EST LE
MÊME ARRÊT, RETOURNÉ** (412.1, 355.10.e, 303.2.a, 359.3.e.11, 417.1.b / 417.1.c, task-162 — `Divine
Judgment`, `Cataclysmic Duel`, aucun schéma). Le `for_each` sur `each_player` et ses N actions « *the
rest* » compilent en UN pas `EachSeatKeepsInstruction` (`EachSeatKeepsShape`) : chaque siège GARDE parmi
ses objets (ou sa main, choisie en privé, 108.7), dans l'ordre du tour, une population puis l'autre, un
objet à la fois (`kept:{rang}:{siège}:{population}:{n}`) ; une population sous son nombre est gardée
entière sans question ; le complément subit le `kill` ou le `recycle` en une instruction (`PlayCard`
`#chaque-siege-garde` / `#le-reste-ensemble`). « *2 units* » sans possessif se lit « *les siens* »
(`EachSeatKeepsShape` `#leurs-objets`, lecture nommée). Les runes recyclées ensemble suivent la 417.5.a
(task-175, `PlayCard` `#lordre-des-runes`) : de domaines différents, leur propriétaire désigne celle qui
passe sous son Rune Deck, puis la suivante sous elle (`stage` `rune_order`, `choice:{rang}:{instance}`) ;
d'un seul domaine, aucune question (⚖️ n°2 de la task-175, A — [ADR 0102](../../../../../docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md)). Mesure : [task-162](../../../../../docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md#mesures).

<a id="les-autres-choisissent"></a>
**« *EACH OTHER PLAYER CHOOSES A UNIT YOU DON'T CONTROL … KILL THOSE UNITS* » EST LE MÊME ARRÊT, VU DU
LANCEUR** (412.1, 355.10.e, 303.2.a, 740.1.a, task-161 — `King's Edict`, aucun schéma). Le `for_each` sur
les adversaires et le `kill` qui le suit compilent en UN pas `each_seat_choice` : les AUTRES sièges
désignent en partant du suivant, la population se lit du point de vue du contrôleur du sort, et un objet
déjà désigné à ce rang n'est plus offert (« *hasn't been chosen for this spell* »,
`EachSeatDesignation::chosenAt()`, `EffectStep` `#les-autres-choisissent`). Le lanceur ne choisit rien.
Mesure : [task-161](../../../../../docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md#mesures).

<a id="chaque-siege-peut-rendre"></a>
**« *EACH PLAYER MAY RETURN A UNIT* » EST LE MÊME ARRÊT, AVEC UN REFUS OFFERT** (412.1, 355.10.e,
task-155, aucun schéma). `Whirlwind` réemploie `each_seat_choice` pour un `return` : la population n'a
pas de contrôleur (« *a unit* », 740.1.a — `EachSeatDesignation` lit le contrôleur du `TargetRequirement`),
l'ordre part du joueur qui SUIT le contrôleur (`EffectStep` `#en-partant-du-suivant`), et chaque siège
qui a des candidates peut décliner par l'entrée sans instance de la même offre
(`RiftboundEachSeatChoice` `#decliner`, `EffectStep` `#chaque-siege-peut`). Les unités désignées
retournent ensemble à la main de leur propriétaire. Mesure : [task-155](../../../../../docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md#mesures).

<a id="un-siege-deplace-le-sien"></a>
**« *CHOOSE AN OPPONENT. THEY MOVE A UNIT THEY CONTROL TO THE SAME BATTLEFIELD* » EST LE MÊME ARRÊT, POUR UN MOVE**
(412.1, 355.10.e, 355.4.a, task-192 — `Call to Battle`). L'unité n'est pas une cible : l'adversaire la désigne en
résolution parmi les siennes (`onlyOpponentsDesignate`, un seul adversaire en Duel), une unité déjà à la destination
n'est pas offerte (`PlayCard::eachSeatViewpoint()`, `awayFrom`), et le Move va là où est l'objet du rang lié — la case
où le premier Move vient d'arriver (`EffectExecutor` `#un-siege-deplace-le-sien`). Mesure : [task-192](../../../../../docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md#mesures).

<a id="vers-la-case-de-la-source"></a>
**« *CHOOSE AN OPPONENT. THEY MUST MOVE A UNIT THEY CONTROL TO MY BATTLEFIELD* » : LE MÊME ARRÊT, VERS LA CASE DE LA
SOURCE** (412.1, 355.10.e, 359.3.f.1, 359.3.e.6, 452, task-231 — `Angler Wyrm`). La destination est la Location de la
source, relue à l'exécution (`EffectExecutor::moveDesignatedToTheSource()`) ; une unité déjà là n'est pas offerte. Source
hors de tout Battlefield : l'activée reste offerte, l'instruction est ignorée et l'adversaire n'est pas interrogé (⚖️ n°3
en A). Mesure : [task-231](../../../../../docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md#ecarts-231).

<a id="dans-son-trash"></a>
**« *RECYCLE 3 FROM YOUR TRASH* » : L'ARRÊT `trash_choice`** (417.6, schéma 1.64,
[ADR 0095](../../../../../docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md), task-156 — `Dr. Mundo,
Expert`). Le contrôleur désigne en résolution, une carte à la fois, dans SA zone publique (108.2.d) ; ce
ne sont pas des cibles. Le pas ne s'arrête que quand le Trash en porte plus que le nombre — sinon tout
le Trash part sans question (417.4, `EffectStep` `#recycler-depuis-le-trash`). Le même énumérateur et la
même forme d'offre que la défausse de la 423.1.a (`RiftboundDiscardChoice`), la réponse
`PlayCard::recycleFromTrash()`. Mesure : [task-156](../../../../../docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md#mesures).

<a id="le-you-may-dune-branche"></a>
**UN « *YOU MAY* » QUI EST TOUTE UNE BRANCHE SE POSE AU RANG DU CONDITIONAL** (383.3.a.3, task-159 —
`Hallowed Tomb` : « *you may return your Chosen Champion … if it is empty* »). `branch()` ne s'arrête
devant rien : le compilateur hisse le drapeau optionnel sur le pas du `conditional` quand sa branche
n'est qu'un « *you may* » (`RiftboundEffectCompiler` `#le-you-may-dune-branche`), et l'exécuteur ne pose
la question que si la condition tient — une question sans issue ne se pose pas. Tout autre arrêt niché
dans une branche est refusé par son nom (`conditional:branch:{effet}:suspends`). Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="un-pas-rejoue"></a>
**UNE QUESTION POSÉE AU MILIEU D'UN CLEANUP REJOUE LE PAS AU LIEU DE LE REPRENDRE** (371.2.a, 370.1.c,
task-160). Aucune frame ne sait reprendre une mort au milieu du Cleanup ; un pas étant une fonction du
plateau d'avant lui, `RiftboundAdvanceSession::advance()` et `RiftboundApplySessionAction::apply()`
abandonnent le pas qui lève `ReplacementChoiceRequired`, réécrivent l'état d'avant lui avec la question
(`Boardgame::replacementChoices()`), et rejouent le MÊME pas une fois la décision retenue — le geste d'un
humain par le chemin de `POST /action` (`ReplacementChoices` `#rejouer-le-pas`). La question est plus
profonde que tout ce que le pas rejoué ouvrirait (`RiftboundTurnEngine::awaitedSeat()`). Une question sans
« oui » possible ne se pose pas (`RiftboundReplacementChoice` `#une-offre-doit-etre-vraie`). Mesure : [task-160](../../../../../docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md#mesures).

<a id="le-token-cite"></a>
**« *PLAY A TOKEN. YOU MAY PAY [Y] TO READY IT* » : L'OBJET CRÉÉ EST NOTÉ À SON RANG** (359.3.e.14, 440.2, 416, task-168
— `Guards!`). La liaison d'un `create_token` cité entre dans la table du compilateur (`#le-token-cite`) ; l'exécuteur note
l'instance créée sur une clef de travail de l'item (`ChainItem::createdKey()`), que `RiftboundTargetChoice::designationsOn()`
rend au rang du `create_token` — la table qu'une reprise d'après le « *you may pay* » relit. Aucun schéma. Mesure : [task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="chaque-siege-peut-jouer"></a>
**« *YOU AND EACH OPPONENT MAY PLAY A GOLD GEAR TOKEN … FOR EACH OPPONENT WHO DID, YOU PLAY ONE* » EST UN OUI/NON PAR
SIÈGE** (383.3.a.3, 412.1, 303.2.a, task-171 — `Card Sharp`, schéma 1.75). `EachSeatMayInstruction` : la question de
l'arrêt `resolution_cost` posée à chaque siège dans l'ordre du tour (`rescost:accept` / `rescost:decline` sur la source),
la réponse figée sous `eachseat:{rang}:{siège}` ; le « oui » d'un adversaire rapporte aussitôt son jeton au contrôleur.
« *opponent* » est lu sur la convention du parseur, l'artefact ne le portant pas. Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="do-this-sans-condition"></a>
**« *THEN YOU MAY DO THIS: …* » EST UN REFLEXIVE TRIGGER SANS CONDITION** (388.1, 388.2, 389.1, 383.3.a.3, task-199 —
`Kharox`, CardAst 2.174 `reflexive`). Le pas porte une `ReflexiveTriggerInstruction` `always` marquée « *you may* » :
accepter pose la branche en item Pending de la même capacité (ses cibles se choisissent à sa finalisation), décliner ne
pose rien. « *their trash* » nomme le joueur que le rang antérieur a désigné, lu en rôle (`#le-role-plutot-que-le-rang`).
Posé par un SORT, il est la branche de la carte (`#un-reflexe-pose-par-un-sort`). Mesure : [task-199](../../../../../docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md#mesures).

<a id="un-reflexe-pose-par-un-sort"></a>
**UN SORT POSE AUSSI UN REFLEXIVE TRIGGER, ET IL LUI SURVIT** (388.2, 389.1, 359.3.e.14, schéma 1.93, task-207 — `Wild
Claw`, « *Then you may do this: Empower it* »). L'item est une capacité de la carte du sort SANS rang de capacité
(`ChainItem` `#la-branche-dun-sort`), recompilée depuis l'effet de la carte retrouvée au Trash ; son « *it* » — l'objet
qu'un rang antérieur a désigné — est figé sur l'item comme objet du fait (`ReflexiveTriggerInstruction`
`#lobjet-du-pas-precedent`), rien de désigné ne pose rien. Derrière une question, la reprise finit le plus récent item
FINALISÉ (`Boardgame` `#litem-qui-resout`). Seul un Reflexive sans condition est lu sur un sort. Mesure :
[task-207](../../../../../docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md#mesures).

<a id="quand-ils-le-font"></a>
**« *WHEN THEY DO, [STUN] IT* » EST UNE DÉCLENCHÉE ENGENDRÉE PAR LE JEU QUE L'EFFET PROVOQUE** (391.5, 391.5.a, 389.1,
task-208 — `Bone Skewer`, CardAst 2.178). La grammaire l'écrit en `delayed_ability` liée (`linkedTo`) à la carte jouée ;
le compilateur la pose derrière le `play` (`RiftboundEffectCompiler` `#quand-ils-le-font`) et l'exécuteur ne la crée que
si ce rang a JOUÉ sa carte (`ReflexiveTriggerInstruction` `#quand-ils-le-font`, la note `played:N` de `PlayCard`
`#note-le-jeu`, posée pour un permanent comme pour un sort) : un item Pending dont l'objet est la carte jouée, posé par un
sort comme la branche de `#un-reflexe-pose-par-un-sort`. Rien de joué, rien de posé. Mesure : [task-208](../../../../../docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md#mesures).

<a id="le-reste-au-trash"></a>
**« *YOU MAY CHOOSE A CARD FROM AMONG THEM AND DRAW IT. PUT THE REST INTO YOUR TRASH* »** (425, 414.1, 124, task-200 —
`Lightning Rush`). La prise est un `choose` optionnel suivi d'une pioche liée (`RiftboundEffectCompiler`
`#choisir-puis-piocher`), « *a card* » ne borne rien (le lot est la population), et le reste part au Trash par
`PlaceInZone` (`PoolRest::Trash`). Mesure : [task-200](../../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#mesures).

<a id="le-deck-de-chaque-adversaire"></a>
**« *REVEAL THE TOP CARD OF EACH OPPONENT'S MAIN DECK* » EST LE LOT DE `Blind Fury`, RÉVÉLÉ PAR LE CONTRÔLEUR** (425.1, 428.1,
356.1.b.1, task-210 — `Drakehound Packmaster`) : le propriétaire du deck est écrit dans la phrase (`all_opponents`, aucune
liaison), et le lot, la prise bannie puis jouée sans coût et le reste recyclé sont ceux de `#le-lot-dun-autre`
(`PoolSelection::$fromOpponent`). Mesure : [task-210](../../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#mesures).

<a id="un-lot-par-joueur"></a>
**« *EACH PLAYER REVEALS THE TOP CARD OF THEIR MAIN DECK* » EST UN LOT PAR JOUEUR, COMPARÉ ENTRE JOUEURS** (425.1, 206, 414.1.a,
417.1.c, task-219 — `Mechanical Bandit`) : trois nœuds (le Reveal de chacun, la comparaison du coût IMPRIMÉ dans le lot, le
Recycle du reste) font un pas sans désignation, `EachPlayerRevealsInstruction` (`RiftboundEffectCompiler`
`#un-lot-par-joueur`). Chaque joueur révèle dans l'ordre du tour ; le contrôleur pioche sa carte si elle porte le coût extrême
(une égalité compte) ; chaque autre carte est recyclée par son propriétaire. Rien n'est stocké. Mesure : [task-219](../../../../../docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#mesures).
