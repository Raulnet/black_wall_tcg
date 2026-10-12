# Moteur Riftbound — Le coût d'un « you may » en résolution, composite ou obligatoire

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 418 à 551 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="le-cout-en-resolution"></a>
**Ce que la 383.3.a.3 ajoute au genre `choice`** : un « *you may* » écrit plus loin dans un effet se
décide **en résolution** et non à la finalisation — `SuspensionStage::ResolutionCost` (schéma 1.37,
[ADR 0050](../../../../../docs/adr/0050-schema-1-37-le-cout-en-resolution.md)), deux réponses composées
(`rescost:accept:{instance}`, `rescost:decline:{instance}`) et **aucun énumérateur** : la réponse ne
désigne rien.

**UNE question, QUATRE formes, et ce qui les sépare est une CLEF** : le « you may » **nu**
(« *you may kill a gear* »), celui qui demande un **coût** (« *you may pay X. If you do, Y* »), celui
dont le coût **DÉSIGNE** (« *you may kill a gear. If you do, buff me* », task-117) et, depuis la
task-126, celui qui fait les **deux** (« *you may pay [1] and return a unit you control here to its
owner's hand* », `Emperor's Dais`). La règle ne
les distingue pas, la 359.3.e.6 les referme pareil, donc ils partagent l'arrêt, le genre et la
politique ; `awaiting.detail` porte `cost` dès qu'une part de ressources est due — un `{energy: 0}`
serait le fait fabriqué que le ⚖️ n°1 de la task-52 refusait, et une désignation seule n'a rien à
payer au Rune Pool, son objet ayant été choisi à l'étape 2. **Aucun dixième `AwaitingKind`**
(⚖️ n°1 de la task-83, décision Raulnet du 2026-09-06), et `pay` est renommé **`accept`** : un pas
gratuit ne se paie pas.

<a id="un-unless"></a>
**« *… UNLESS ITS CONTROLLER …* » EST UNE PORTE INVERSÉE, POSÉE À L'AUTRE SIÈGE** (383.3.a.3, 189 —
task-145, ⚖️ n°2 option A). « *Deal 6 to it unless its controller has you draw 2* » (`Shakedown`) et
« *Counter a spell unless its controller pays [2]* » (`Hard Bargain`) ouvrent l'arrêt `ResolutionCost`
au CONTRÔLEUR de la cible, lu à la résolution — le précédent est la défausse de la 97, une question
posée à l'autre siège en pleine résolution. `CostGatedInstruction` y est **`punitive`** : `accept`
paie le prix et **SAUTE** l'instruction, `decline` la laisse s'exécuter au nom du contrôleur de la
résolution. Le prix est des ressources du pool du PAYEUR (445.1) ou des instructions faites par le
lanceur (« *has you draw 2* »). Une cible partie ne demande rien. **Aucun arrêt ni schéma de plus.**
La politique CPU reste `declines_optional_costs` : un siège CPU subit toujours. La porte navigateur
est consignée (`plateau.md#unless-a-lautre-siege`).

<a id="un-cout-composite"></a>
**UN COÛT OPTIONNEL EST UN `ActivationCosts` ENTIER, ET SES PARTS S'ADDITIONNENT** (356.7, 357.2,
task-126, ⚖️ n°1 option A). « *you may pay [1] and exhaust this* » écrit son coût en **LISTE**, et
`optionalCostOf()` la somme : Energy, Power par domaine, Power **universel** (135.2.e.5, le `[A]`),
composantes non standard que la source paie avec elle-même (357.2), et une composante qui
**DÉSIGNE** (355.12). Les trois motifs qui refusaient un composite sont tombés un par un — la 112 a
donné un pool au Power universel, la 102 les composantes non standard, la 117 le coût qui désigne —,
donc ce qui restait n'était pas une arithmétique mais l'autorisation d'en faire la somme.
**Aucun schéma ne monte** : l'arrêt `ResolutionCost` (1.37) portait déjà un coût, et ce qui change
est ce que ce coût peut ÊTRE.

**`cost` et `designates` ne sont PLUS exclusifs** ({@see CostGatedInstruction}
`#les-deux-colonnes-cohabitent`) : l'Energy se paie au Rune Pool (445.1) et l'objet se choisit à
l'étape 2, sur le **même** pas. Ce qui reste interdit est « ni l'une ni l'autre » — une porte qui ne
coûte rien ne pose aucune question.

**LES DEUX LECTEURS DE COUVERTURE PASSENT PAR `CardCost::coveredBy()`** (`#un-seul-lecteur`) là où ils
lisaient le seul domaine : sans ça, l'offre aurait porté « payer » sur un pool que le paiement
refuse dès qu'un `[A]` est demandé — le désaccord exact que ce site existe pour empêcher. Le
reste-à-payer sert `anyPower` par la même arithmétique que le Total Cost d'une carte.

**⚠️ LE NŒUD `recall` D'UN COÛT EST UN `Return`, ET SON NOM MENT SUR SA RÈGLE.** La 457 fait d'un
Recall un retour à la **Base** ; le seul nœud que la grammaire écrive sous ce `kind` est gardé par
« *to its owner's hand* » et le `$comment` de `RecallCostNode` au schéma le définit ainsi. Le moteur
exécute donc {@see \App\Plugin\Riftbound\Game\Action\ReturnToHand} et jamais
{@see \App\Plugin\Riftbound\Game\Action\Recall}. **Le renommer est un travail de GRAMMAIRE**,
nommé ici plutôt que corrigé en passant : tant qu'il ne l'est pas, un vrai Recall de coût arriverait
sous le même `kind` et serait renvoyé en main.

**Trois collisions de somme sont refusées par leur nom**, zéro occupant chacune : deux domaines de
Power (`composite:two_domains` — `CardCost` `#domaine` ne dit pas la répartition), la même
composante non standard deux fois (`composite:twice:{id}`, 415.4) et deux montants d'XP
(`composite:twice:xp`, 730.2) ; s'y ajoutent deux désignations (`composite:two_designations`, une
cible par rang, 355.15) et une liste vide (`composite:empty`). Somme close des cinq cartes,
l'entrante qui change de camp pour la quatrième fois et remesures CPU :
[task-126](../../../../../docs/tasks/task-126-un-cout-optionnel-composite.md#mesures).

**Il partage sa QUESTION avec le coût optionnel de la 383.3.a et pas sa façon de se refermer**, et
c'est ce qui interdit de réemployer l'arrêt : décliner un coût de **base** retire la capacité de la
Chain (383.3.a.2), décliner celui-ci fait **ignorer l'instruction** (359.3.e.6) et la carte finit de
résoudre. Le `then` d'un coût vit donc DANS le pas (`CostGatedInstruction`), sans quoi décliner
reprendrait sur ce qu'on vient de refuser de payer ; le « you may » nu, lui, n'a **rien à
débloquer** — c'est le pas lui-même qui est marqué (`EffectStep::$optional`), donc il garde son RANG.

**LA CIBLE EST CHOISIE À LA FINALISATION, ET C'EST LA 355.12 QUI LE DIT** : « *If a spell specifies
that a player may perform a Game Action on some number of Game Objects, then all choices are
considered targeted and chosen **independently of the decision** to perform the Game Action* ». Un
« *you may kill a gear* » désigne donc son gear avec les autres cibles (355.5, 355.8), et seul le
oui/non se déplace. **Conséquence assumée** : une carte dont l'unique « you may » ne trouve aucune
cible légale reste **injouable** (355.8) — le moteur offre moins que la règle, jamais plus.

**ET C'EST VRAI DU COÛT D'UN `cost_gated` DEPUIS LA TASK-117** (⚖️ n°1, option A) : le `kill` d'un
« *you may kill a gear. If you do, buff me* » est lu comme un `TargetRequirement` au **rang du pas**,
donc la capacité n'a plus de coût de base du tout et `CostGatedInstruction` porte un `cost` **nul**
à côté de son `designates`. Accepter tue (429) puis exécute le `then` ; décliner saute le pas
(359.3.e.6) ; une cible partie entre l'étape 2 et ce rang rend l'instruction ignorée, donc le `then`
non plus. **Une déclenchée dont ce coût n'a aucune cible légale est RETIRÉE** (383.3.a.2) — un
« you may » sans objet aurait pu être décliné, donc le moteur offre là encore **moins** que la carte.

**Et la question a CHANGÉ DE MOMENT** : la 383.3.a décide un « you may » de TÊTE à la finalisation,
la 383.3.a.3 un « you may » plus loin en résolution ; ces coûts-là sont de tête et se décident
désormais en résolution. Ce qui est observable est une chose et une seule — l'item RÉSOUT au lieu
d'être retiré —, et aucune carte du corpus n'écrit quoi que ce soit après son `then`.

**Le paiement se fait depuis les SOURCES, par la 445.2.c** : le pool est vide en résolution (la 445
paie à la finalisation), donc `rescost:accept:` n'est offert que si les trois colonnes de la 356.7
sont payables **maintenant** quand un coût est dû, et **toujours** quand il n'y en a pas. La
politique CPU est `declines_optional_costs` pour les deux formes — même aveu, même question, même
nom : un siège CPU ne fait jamais un « you may ».

**Ce qui reste refusé porte le nom de l'EFFET INTERNE, et sa FAMILLE** : `unsupported_effect:
optional:play` (12 cartes, un `play` en résolution — 420.3, le chantier voisin),
`targeting_effect:optional:*`, `unsupported_field:optional:*` — et le détail de l'effet interne est
**préfixé** plutôt que remplacé pour TOUS depuis la task-125, donc chaque ligne nomme son chantier.
**DEUX lignes refusent l'ENVELOPPE elle-même**, toutes deux pour une raison de structure — une
suspension porte UN rang, donc un « you may » qui produirait plusieurs pas (`:sequence`) ou dont le
pas s'arrête déjà pour sa propre question (`:suspends`, une main) n'a nulle part où s'écrire.

**`:suspends` A PERDU LA CASE** (task-125, ⚖️ n°1) : un `move` dont la destination est CHOISIE pose
ses deux questions l'une APRÈS l'autre au même rang — le oui/non, puis la case une fois accepté —,
donc rien n'est niché dans rien. C'est le geste que la 88 a écrit pour un `play`
(`LimitedPlay` `#deux-questions-un-rang`), et la frame répondue se dépile **au moment de suspendre**
et jamais avant : sans case, l'instruction est ignorée (359.3.e.6) et c'est cette frame-là qui doit
pouvoir répondre. Un `create_object` garde son refus — sa case se demande AVANT que l'objet existe,
donc avant qu'il y ait un oui/non à poser. Somme close et remesures :
[task-83](../../../../../docs/tasks/task-83-you-may-en-resolution.md#mesures).

**Du côté du coût qui DÉSIGNE, trois refus restent, chacun nommant son chantier** :
`cost_gated:optional:kill:several` (355.15, une cible par rang — `Bottled Constellation` en désigne
trois), `cost_gated:resolution:then:{effet}` (un `then` à cible NEUVE, qu'un pas de branche n'a nulle
part où poser — les deux `Jayce, Man of Progress`) et
`cost_gated:resolution:kill:unrecorded_restriction` (`Pickpocket`, dont la grammaire jetait
« *with Energy cost no more than [1]* » **en silence** jusqu'à ce que la task-117 lève l'aveu). Les
`{genre}:other` des cinq autres familles de la 357.2 sont inchangés : `kill` est le seul geste que
l'exécuteur sache faire sur une cible du Board. Somme close, le défaut de grammaire et remesures :
[task-117](../../../../../docs/tasks/task-117-le-cout-optionnel-qui-designe.md#mesures).

<a id="un-cout-obligatoire-est-une-sequence"></a>
**UN COÛT NICHÉ OBLIGATOIRE N'EN EST PAS UN** (135.2.b) : « *Discard 1, then draw 2* », « *Kill a
friendly unit to give +[M]* » ont la FORME d'un coût et sont une **suite d'instructions**, exécutées
dans l'ordre du texte (359.3.d). Le compilateur les lit en deux rangs plats, et le lien entre les
deux moitiés est l'**ORDRE** plutôt qu'une garde — la 359.3.e.11 fait nier une instruction qui
échoue et laisse la suivante courir, ce qui est aussi pourquoi « *If you do* » n'apparaît dans aucun
de ces textes. **La défausse de TÊTE d'une déclenchée en est une aussi** (423.4 : « *Discard 2, then draw
2* » d'`Undercover Agent`, NIÉE sur une main vide, la pioche a lieu) : elle n'est plus un coût de base
(`RiftboundEffectCompiler` `#defausser-puis-est-une-suite`). Les coûts de base de la 383.3.b restent ceux
qu'elle cite — « *Recycle me TO* », « *exhaust me TO* ». Mesure : [task-225](../../../../../docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#t2-ignoree-ou-niee).

<a id="lissue-dune-instruction"></a>
**UNE INSTRUCTION EST EXÉCUTÉE, IGNORÉE OU NIÉE** (359.3.e.6, 359.3.e.14.a/b) : `InstructionOutcome`, porté par
`EffectExecutor::execute()` le temps d'une résolution et jamais stocké. Ignorée : sa cible du Board en est partie ;
niée : un Kill dont la mort a été remplacée. Une instruction LIÉE (`boundToStep`, `controllerOfStep`) à une ignorée est
ignorée ; liée à une niée, elle s'exécute — la liée qui référence l'action (« *if you do* ») est une porte, qui ne suit
que si le coût a été payé. La Location d'une cible restée sur le Board n'est pas relue (359.3.e.2, écart nommé). Mesure :
[task-225](../../../../../docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#t2-ignoree-ou-niee).

**Ce que la 437.1 ajoute au genre `choice`** : `[Vision]` (817) et les 26 nœuds `predict` du corpus
font regarder le dessus du **Main Deck** (108.2.a) et choisir ce qu'on y recycle (417) —
`SuspensionStage::Predict`, un énumérateur à lui (`RiftboundPredictChoice`), et **une réponse de plus
dans la même offre** : `predict:{rang}:keep`, parce que la 437.1.a écrit que **zéro est une réponse**
là où la 423.4 impose l'inverse. Rien des cartes regardées n'est stocké — recycler l'une d'elles
l'envoie au fond, donc le dessus se referme tout seul. Les trois mots-clefs synthétisés de la
task-61 (`[Hunt]` 823, `[Quick-Draw]` 819, `[Vision]` 817), leurs sujets et leurs écarts nommés :
[task-61](../../../../../docs/tasks/task-61-hunt-quick-draw-vision.md).

<a id="pour-chaque-membre"></a>
**« *FOR EACH FRIENDLY UNIT, YOU MAY SPEND ITS BUFF TO READY IT* » : N QUESTIONS À UN RANG**
(355.10.d, 383.3.a.3, task-151, ⚖️ n°7 option A — `Overt Operation`). `ForEachInstruction` porte la
population et le `then` ; la boucle d'`execute()` s'arrête sur son rang et `PlayCard` pose l'arrêt
`ResolutionCost` pour le PREMIER membre qui n'a pas répondu (`#une-question-par-membre`) — les
identifiants `rescost:accept|decline:{membre}` portent l'instance du membre, la réponse est figée dans
les choix de l'item (`foreach:{rang}:{instance}`, 355.15) et la reprise revient au même rang tant qu'un
membre reste. **Aucun schéma** ; la population est RELUE à chaque question, et `accept` n'est offert
que sur un membre buffé (702.2.b.1). Les quatre autres `for_each` du corpus sont des populations de
JOUEURS, refusées sous `for_each:reference:{rôle}`. Somme close : [task-151](../../../../../docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md#mesures).

<a id="depenser-un-buff-en-resolution"></a>
**« *YOU MAY SPEND A BUFF TO BUFF ME AND READY ME* » : LA TROISIÈME FAMILLE QUI DÉSIGNE** (702.2.b,
355.12, task-151, ⚖️ n°6 option A — `Wildclaw Shaman`, et `Monastery of Hirana` que le cadrage
n'annonçait pas). `designatedFamily()` gagne `spend_buff` → `ExecutableEffect::SpendBuff`, qui n'existe
qu'en coût qui désigne : l'unité buffée amie est une cible de l'étape 2, accepter la dépense
(`Buff::spend()`) puis exécute le `then` ; un pas `spend_buff` NU garde son refus. La grammaire a
perdu « *and ready me* » hors de la porte tant que `spend` se lisait sur sa forme canonique (`lose`) :
corrigé sur le mot brut, un artefact. Détail : [task-151](../../../../../docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md#journal-des-agent).

<a id="des-buffs-depenses"></a>
**« *SPEND ANY NUMBER OF BUFFS. FOR EACH BUFF SPENT, …* » EST UN « *FOR EACH* » SUR LES UNITÉS AMIES
BUFFÉES** (702.2.b.2, 702.3, 355.13, task-158 — `Albus Ferros`). Un buff par unité, dépensé seulement
sur les siennes : n'importe quel nombre de buffs est un oui/non par unité, donc le compilateur fait des
deux nœuds le `ForEachInstruction` d'`Overt Operation` (`RiftboundEffectCompiler` `#des-buffs-depenses`).
La grammaire lie le `for_each` au `spend_buff` par sa liaison ; sans ce lien, les deux nœuds gardent
leurs refus. Mesure : [task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures).

<a id="un-montant-choisi"></a>
**« *PAY ANY AMOUNT OF [A] TO DEAL THAT MUCH* » EST UNE PORTE AU MONTANT CHOISI** (204.3.a, 445.1,
445.2, task-158, ⚖️ n°1 en A — `Bullet Time`, `Hextech Anomaly`). `CostGatedInstruction::$chosenAmount` :
l'arrêt `resolution_cost` offre une réponse `rescost:amount:{X}:{source}` par X que le Rune Pool couvre en
Power de n'importe quel domaine (135.2.e.5), plus `decline` (445.2 — l'instruction ignorée) ; X est payé
et le `then` s'exécute avec X dans le geste même, donc rien n'est stocké. Le siège CPU paie le plus grand
X offert : l'aveu `pays_all_it_can` (`RiftboundAdvanceSession` `#payer-tout-ce-quil-peut`, ADR 0065).
Mesure : [task-158](../../../../../docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md#mesures).

<a id="un-add-a-montant-choisi"></a>
**UN `[ADD]` AU MONTANT CHOISI RESTE REFUSÉ** (204.3.a, 430.2, 430.2.a, 430.3, task-167 — `Ancient Henge`) :
« *Pay any amount of Energy to [Add] that much [A]* » a la forme de `#un-montant-choisi`, mais un `[Add]` activé
résout hors Chain, sans Priority, et s'active pendant un paiement par le geste `add:` qui ne pose aucune question.
Le servir par la Chain contredirait la 430.2.a : refus `cost_gated:any_amount:add`, jusqu'à ce que le geste
`add:` porte un montant. Mesure : [task-167](../../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="une-porte-dans-une-branche"></a>
**UNE PORTE DE COÛT DANS UNE BRANCHE EST REFUSÉE PAR SON NOM** (383.3.a.3, task-159). `Protective Sands`
(ven-162-166) compilait une porte de coût dans le `then` d'un `conditional`, que `branch()` n'arrête pas :
l'exécuteur LEVAIT (`Rule 340.1: instruction "cost_gated" is neither a Game Action nor a layered
effect`) — trouvé par la paire `Renekton Nexus` / `Garen Proving Grounds`, qui plantait à la première
graine. Elle garde désormais `conditional:branch:cost_gated:suspends` ; ce qui la rouvrirait est une
continuation qui reprenne DANS une branche. Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="la-seconde-designation"></a>
**LA SECONDE DÉSIGNATION D'UNE PORTE QUI DÉSIGNE DÉJÀ SE FAIT AU RANG D'AVANT LA PORTE** (355.5, 359.3.e.14, 420.3,
task-166 — `Rumble, Hotheaded`). Un pas de branche ne porte pas de cible ; quand le `then` d'une porte optionnelle est
UNE action à cible décrite, sa cible est hissée en désignation (`gate_then_designation`, un littéral) juste avant la
porte, et le `then` agit sur cette liaison (`RiftboundEffectCompiler` `#la-seconde-designation`). Un Trash propre se
désigne (`chooseZone()`), et `PlayEffectShape` joue la carte qu'une désignation a nommée dans la zone d'où elle part.
**Écart nommé** : la désignation se fait à l'étape 2 et non en résolution, comme l'Equipment d'`Azir`. Une porte nichée
dans une branche y pousse sa désignation et garde un refus (`conditional:then:choose`, `Piltover Enforcer`).

<a id="une-inscription-derriere-une-porte"></a>
**UNE INSCRIPTION SEULE DERRIÈRE UNE PORTE PORTE LE RANG DE LA PORTE** (391, 383.3.a.3, task-166 — `Jayce, Man of
Progress`). `branchSteps()` admet une `DelayedInstruction` quand elle est le seul pas du `then` d'une porte de coût ;
`payCostGate()` l'exécute au rang de la porte avec l'adresse de l'effet, et `delayedAt()` la retrouve à ce rang dans le
`then`. Mesure : [task-166](../../../../../docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-may-en-tete-dune-sequence"></a>
**« *YOU MAY PAY [1]. IF YOU DO, …* » EN TÊTE D'UNE SÉQUENCE EST LE COÛT DE BASE** (383.3.a, 383.3.b, task-181 —
`Diana, Lunari`) : la porte de tête dont le coût est de ressources devient celle de la capacité, sa suite l'effet
(`RiftboundEffectCompiler` `#le-may-en-tete-dune-sequence`). Une porte qui désigne ou épuise sa source garde la lecture
en résolution (`Void Burrower`). Mesure : [task-181](../../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures).

<a id="la-designation-en-tete-du-then"></a>
**UNE PORTE DE COÛT DONT LE `THEN` S'OUVRE SUR SA PROPRE DÉSIGNATION LA HISSE** (355.12, 425.3.a, 412.1, task-183 —
`Insightful Investigator`) : la désignation est choisie avec les autres cibles, le `then` la relit par sa liaison ; les
pas d'avant la porte amorcent la lecture (la main d'en face, désignée par un rang antérieur), un `discard` LIÉ ne
s'arrête pas (lu sur le pas), et « *they draw 1* » est pioché par le joueur désigné (`Draw`, huitième effet
`performedByChosenSeat()`). Mesure : [task-183](../../../../../docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md#mesures).

<a id="n-objets-pour-un-cout"></a>
**« *YOU MAY KILL 3 OTHER FRIENDLY UNITS AND/OR GEAR TO SCORE 1 POINT* » DÉSIGNE N OBJETS À UN RANG** (355.12, 355.13,
task-196 — `Bottled Constellation`). Un coût qui tue EXACTEMENT N objets porte une contrainte `minimum = maximum = N` au
rang de la porte (`RiftboundEffectCompiler` `#n-objets-pour-un-cout`) ; payer les tue tous ou n'en tue aucun quand l'un
est parti (`EffectExecutor` `#n-objets-pour-un-cout`, `ChainItem::designationsAt()`). « *up to N* » garde son refus.
Mesure : [task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="desempouvoir-pour-payer"></a>
**« *YOU MAY DISEMPOWER SOMETHING YOU CONTROL TO …* » DÉSIGNE UN OBJET EMPOWERED** (443.1.a, 355.12, task-197 —
`Profiteer`). `disempower` est la cinquième famille du coût qui désigne (`RiftboundEffectCompiler`
`#desempouvoir-pour-payer`) : l'objet est choisi au rang de la porte parmi ce que le contrôleur contrôle d'Empowered
(« *something* » : unité, gear, rune, Legend) ; payer le prive de l'état, et un objet qui l'a perdu ne paie rien
(443.1.a.1, `EffectExecutor` `#payer-la-designation`). Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="you-may-burn"></a>
**« *YOU MAY [BURN 1] TO …* » EST UN COÛT DE BASE QUI NE POSE AUCUNE QUESTION** (383.3.a, 441.3.a, 441.4, task-197 —
`Shadow Order Disciple`). La forme de `#you-may-discard` : le oui/non à la finalisation, puis un Burn payé dans le même
pas (`RiftboundPlayCardAction::baseCostStep()`, `PlayCard` `#bruler-pour-payer`) — il ne désigne rien et se paie toujours,
Burn Out compris, crié une fois (`EffectExecutor::burnAsCost()`). Mesure : [task-197](../../../../../docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md#mesures).

<a id="you-may-discard-and"></a>
**« *YOU MAY DISCARD 1 AND EXHAUST ME TO …* » : UN « YOU MAY » POUR UN COÛT DE BASE COMPOSÉ** (383.3.a, 383.3.b, 356.7,
423.3, task-208 — `Deceiver`, CardAst 2.178). La grammaire écrit UN `cost_gated` au coût en liste ; le « *you may* » de tête
en fait le coût de BASE de la déclenchée, décidé à la finalisation : le oui paie les autres composantes (l'épuisement de
la source), puis la défausse de la 423.1.a qu'il ouvre (`RiftboundEffectCompiler` `#you-may-discard`) ; une main trop
courte retire « payer » de l'offre. Le cadrage citait la 383.3.a.3 (résolution) : le « *you may* » est la tête de
l'effet. Mesure : [task-208](../../../../../docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md#mesures).

<a id="le-cout-impose-qui-designe"></a>
**UN COÛT OBLIGATOIRE QUI DÉSIGNE UNE CARTE D'UN TRASH SE PAIE SANS QUESTION** (383.3.b, 355.10.a, 428.1, task-198 —
`Gust Monk`). « *banish a card from any trash to give a unit [Assault 2]* » : `banish` est la sixième famille du coût qui
désigne, sa carte est une cible de l'item (zone publique), et la porte `CostGatedInstruction::$mandatory` est payée en
passant par la boucle d'`EffectExecutor` ; le `then` ne suit que si la carte est encore au Trash (359.3.e.6). Écart : la
383.3.b.1 le paierait à la finalisation, ce moteur à la résolution sur la cible choisie à l'étape 2. Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="une-porte-gardee"></a>
**« *IF YOU CONTROL 4 OR FEWER RUNES, YOU MAY PAY [1] TO DRAW 1* » EST UNE PORTE GARDÉE** (359.3.d, 383.3.a.3, 383.4.c,
task-201 — `Protective Sands`). Une branche qui n'est qu'une porte de coût sur des ressources devient la porte, sa
condition portée en `CostGatedInstruction::$guard` (`RiftboundEffectCompiler` `#la-porte-dune-branche`) et relue au rang de
la porte : fausse, aucune question. Mesure : [task-201](../../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#mesures).

<a id="sinon"></a>
**« *YOU MAY PAY [A]. IF YOU DO, … OTHERWISE, COUNTER IT* » : DÉCLINER EXÉCUTE LA BRANCHE** (383.3.a.3, 426, task-200 —
`Rebuttal`). `CostGatedInstruction::$otherwise`, exécutée par `EffectExecutor::performDeclinedGate()` quand le
contrôleur décline la porte ; une porte qui désigne garde son refus avec un « sinon » (`cost_gated:resolution:designates:
else`), une suite obligatoire aussi (`cost_gated:sequence:else`). Mesure : [task-200](../../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#mesures).

<a id="ma-propre-amelioration"></a>
**« *SPEND MY BUFF TO [STUN] AN ENEMY UNIT* » EST UNE PORTE IMPOSÉE SUR LA SOURCE** (204.3.a, 702.2.b, 702.2.b.1,
task-211 — `Riven, Broken Blade`) : le coût d'une instruction se paie à la résolution pour obtenir l'effet, sans
question ; une suite plate étourdirait même sans buff. Sans buff à dépenser, rien n'est payé et le mode est inerte
(`CostGatedInstruction` `#ma-propre-amelioration`, `RiftboundEffectCompiler` `#ma-propre-amelioration`). Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="exhaust-me"></a>
**« *WHEN YOU PLAY A UNIT …, EXHAUST ME TO DRAW 1* » EST UN COÛT DE BASE PAYÉ À LA FINALISATION** (204.1.c, 383.3.b,
383.3.b.1, 415.1.c, task-212 — `Titanic Shrine`) : en tête de l'effet d'une déclenchée, le coût d'une instruction est
son coût de base ; la source s'épuise sans question (`PlayCard` `#epuiser-la-source`), et une source déjà épuisée ne paie
rien — la capacité est retirée (`chain:base_cost_unpaid`). Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="tuer-la-source"></a>
**« *WHEN YOU HOLD HERE, KILL THIS TO …* » EST UN COÛT DE BASE PAYÉ À LA FINALISATION** (383.3.b, 383.3.b.1, 429.1.a.1,
task-228 — `Dockside Lock-Up`) : la forme de `#exhaust-me` ; la source meurt par la Kill Instruction sans question (`PlayCard`
`#tuer-la-source`), une source qui a quitté le Board ne paie rien — la capacité est retirée (`chain:base_cost_unpaid`). Le
paiement n'est conditionné à rien : une suite sans objet est niée à la résolution (359.3.e.11, ⚖️ n°2 en A). Mesure : [task-228](../../../../../docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#mesures).

<a id="payer-est-deja-un-choix"></a>
**« *PAY [CHAOS] TO DRAW 1* » EST UNE QUESTION, JAMAIS UN COÛT IMPOSÉ** (445.2, 204.3.a, 383.3.a.3, task-212 — `Reckless
Innovator`) : la 445.2 laisse le joueur ne pas payer, l'instruction étant alors ignorée ; la porte est celle d'un
« *you may pay X to* » (`RiftboundEffectCompiler` `#payer-est-deja-un-choix`). Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="un-may-sur-deux-instructions"></a>
**« *YOU MAY DISCARD 1 AND CHANNEL 1 RUNE EXHAUSTED* » EST UN OUI À LA FINALISATION PUIS LA DÉFAUSSE** (383.3.a, 423.1.a,
task-215 — `Ruined Monastery`) : la grammaire met les deux instructions sous le « *may* », le compilateur les relit en
coût de base optionnel qui défausse (`RiftboundEffectCompiler` `#discard-puis-la-suite`) — main vide, rien n'est
channelé, un écart nommé. Mesure : [task-215](../../../../../docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#mesures).
