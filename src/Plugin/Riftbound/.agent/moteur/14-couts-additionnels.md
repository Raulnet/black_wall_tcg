# Moteur Riftbound — Exécuter N fois, coûts additionnels, ce qui est écarté

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 1849 à 2009 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="la-seule-unite-gear"></a>
**UNE carte du corpus est `unit` ET `gear`** — `Patched Porobot` (ven-058-166), mesurée avant
d'écrire une ligne : 1 sur 1 180. Les deux règles qui la concernent disent « *Non-Unit Gear* »
en toutes lettres (359.2.d pour l'entrée, 149.3 pour le rappel), donc les deux lecteurs
demandent `unit` **d'abord** et `gear` ensuite — l'ordre du règlement, pas une préférence. Les
écrire dans l'autre sens la ferait entrer prête et sans choix de Location, deux fautes pour un
`in_array` inversé. Elle est refusée aujourd'hui par son texte, et un test daté vérifie
qu'elle tombe bien à la couche du **texte** et non à celle de la sorte de Chain Item.

<a id="executer-n-fois"></a>
**EXÉCUTER N FOIS SE DÉROULE À LA COMPILATION, et l'exécuteur ne gagne aucune boucle** (task-82).
Deux mécaniques portent ce mot et rien d'autre ne les rapproche que le titre — ce qui les sépare est
**qui décide de N** :

| Ce qui répète | Règle | N | Comment |
|---|---|---|---|
| un nœud `repeat` de grammaire | 135.2.b | écrit sur la **carte** | « *Play four Recruit tokens* » est QUATRE instructions, et le compilateur écrit N copies du pas enveloppé |
| le mot-clef **`[Repeat]`** | 820.1.d | **payé** (0 ou 1) | un Optional Additional Cost déclaré à l'annonce (820.1.c.1) ; le `CompiledEffect` d'un item qui l'a déclaré est `steps ++ steps` |

**N copies plutôt qu'un montant, et la raison est la même des deux côtés** : trois mécanismes du
moteur sont clefés par le RANG du pas — la table des cibles, les modes, les arrêts de résolution —,
donc dédoubler les rangs rend la salve de choix de la 820.2.a **gratuite** (« *Choices … do not have
to be the same* ») sans une ligne dans `RiftboundTargetChoice`. Un compteur sur un pas unique aurait
demandé de ranger deux jeux de choix sous une seule clef.

**`[Repeat]` est le SECOND coût additionnel écrit, et l'écart avec `[Accelerate]` est QUI ÉCRIT LE
MONTANT** : la 805.1.b écrit `[1][C]` dans la règle, la 820.1.c le laisse à la carte — donc il
traverse en **argument**, le chemin de la Deflect Value (`AdditionalCost` `#qui-ecrit-le-montant`).
Deux bornes de la 805 sont devenues des règles du **coût** et non de la famille : la 820 ne réserve
rien aux unités, donc `play:{instance}:repeat` existe **sans** Location.

**Aucun schéma ne monte** : la déclaration vit dans `ChainItem::$choices`, opaque par contrat, et
une compilation reste une fonction pure de (`cardId`, choix).

**Ce qui reste refusé porte son nom**, mesuré carte par carte : `repeat:times:for_each` (un N lu au
plateau) côté grammaire — `repeat:times:until` garde son refus hors de la seule forme lue, le lot
« *reveal until* » (`03-fenetres-continuations-et-regards.md#reveler-jusqua`) ;
`additional_cost:repeat:discard` (un coût non standard, 357.2) et `additional_cost:repeat:instances`
(820.3, une offre en combinaisons) côté mot-clef. **Une carte chacun.** Sommes closes et remesures :
[task-82](../../../../../docs/tasks/task-82-executer-n-fois.md#mesures).

<a id="le-cout-additionnel-dune-carte"></a>
**UN COÛT ADDITIONNEL PEUT ÊTRE ÉCRIT PAR LA CARTE, ET IL A DEUX MOITIÉS** (356.2, task-143) :
« *As you play me, you may discard 1 as an additional cost. If you do, reduce my cost by [2]* ».
Ce qu'il faut **payer** (356.7, 357.2) et ce que payer **déclenche** (356.4.f.1) sont deux choses
qui bloquent séparément, et le refus les nomme dans l'ordre du Process of Play
({@see \App\Plugin\Riftbound\Service\GameSetup\AdditionalCostShape} `#ce-quon-nomme`).

**UNE SEULE CLEF DE DÉCLARATION, `additional`** (⚖️ n°1 de la task-143, option A, Raulnet
2026-09-22) : `play:{instance}[:{location}]:additional`, le TROISIÈME `case` d'`AdditionalCost`
après `[Accelerate]` (805) et `[Repeat]` (820). Un `case` par verbe aurait dit ce que la carte dit
déjà, et une carte à deux verbes aurait demandé deux clefs pour **un** choix — la 355.1.a en parle
au singulier par carte. Ce que la clef porte est lu **sur la carte à la compilation**
({@see CardAdditionalCost}), jamais dans l'identifiant.

**Ce qu'on paie est un `ActivationCosts`**, et ce n'est pas un raccourci : la 356.7 et la 404.1.a
décrivent le **même** vocabulaire de coût, à un MOMENT près — l'étape 2 d'un Play au lieu d'une
activation. Un second type aurait fait deux arithmétiques à tenir d'accord et deux `paidWith` à
servir.

**LE COÛT ENTIER EST APPLIQUÉ AU SITE UNIQUE DU TOTAL COST** (`#le-total-cost`), et jamais par
l'addition de la 356.2 : ses trois parts ne se rangent pas au même étage de la chaîne — la
composante de base ÉCRASÉE en tête (356.1.b, « *ignore this spell's cost* »), les ressources
AJOUTÉES (356.2), la remise RETRANCHÉE avec les autres sous le plancher de la 356.6 (356.4.f,
« *including to 0* »). `AdditionalCost::appliedTo()` **lève** donc pour cette clef.

**UN OBLIGATOIRE NE SE DÉCLARE PAS** (356.2.a.1, « *don't include the word "may"* ») : il entre
dans le prix **offert** et n'est jamais repassé au paiement, là où un optionnel est une **seconde
entrée d'offre** publiée seulement si le pool couvre son total, si le siège a l'XP (730.2) et si la
main peut payer sa défausse (423.1). Une offre doit être vraie.

**LE COÛT QUI DÉSIGNE PARTAGE L'ARRÊT DE LA 1.44** (`#deux-couts-qui-demandent`) : un item de
**CARTE** ouvre `SuspensionStage::ActivationCost` comme un item de capacité, ce que
l'[ADR 0061](../../../../../docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md) n'excluait pas — il
parle d'« un item Pending ». **Aucun schéma ne monte** : l'énumérateur, `awaiting.detail`,
l'identifiant `choice:{rang}:{instance}` et la politique `first_card_in_hand` servent tels quels,
et ce qui change est où le coût se **lit**. Il s'ouvre APRÈS les cibles et AVANT le pool, l'ordre
exact d'une activation, et **une fois** : c'est un pas du MOTEUR qui le referme et achève la carte
({@see RiftboundPaymentAction::completeActivationCost()} `#une-carte-aussi`).

<a id="le-fait-du-cout-declare"></a>
**« *IF YOU PAID* » EST UN FAIT, PAS UNE RELECTURE DE L'ITEM** (356.4.f.1, schéma 1.53,
[ADR 0075](../../../../../docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md)) : la déclaration vit dans
`ChainItem::$choices` (355.15), or **une déclenchée de POSE ne peut plus la lire** — l'item a quitté
la Chain quand elle résout (337.2, 420.4.a). `EventFacts` gagne donc `additional_cost_paid`, posé
par `PlayCard::begin()` sur l'item **et** sur le cri `card_played`, et lu par les deux endroits où
le corpus écrit la phrase. **C'est un BOOLÉEN** — « *It doesn't matter how much the player actually
paid* » —, **ABSENT** quand la carte n'écrit aucun coût optionnel et `false` quand il a été décliné.

**⚠️ AUCUNE POLITIQUE CPU NE DÉCLARE**, et c'est l'aveu publié plutôt que caché
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
`first_play_*` prend la forme **nue**, toujours offerte en tête, exactement comme pour un
`[Repeat]`. **Mesuré : 35 `additional` OFFERTS sur 30 parties** (`Zed Champion Deck` /
`Garen Proving Grounds`, qui joue trois `Ruthless Strike`), **ZÉRO déclaré** — et **zéro offre**
sur la paire de référence, qui n'en porte aucune.

**Ce qui reste refusé porte son nom** : un coût qu'un **AUTRE objet** impose (`applies_to_other`,
356.2.a.1 « *or another card* » — `Dragon Roost`), un `kill` ou un `exhaust` dont le lecteur de cibles
ne lit pas la population (« *a friendly [Mighty] unit* » — `Sacrifice` ; « *your legend* », un `each` —
les trois `Bard, Mercurial`), une conséquence d'OBLIGATOIRE (`Stalking Wolf`, `:mandatory:kill:action`),
une remise comptée autrement que par les morts ou les buffs du coût (`Atakhan`, deux remises liées), et le coût
additionnel qu'une **passive CONDITIONNELLE** pose (`static:additional_cost`,
`Crescent Guardian`).

**⚠️ UNE CARTE JOUÉE PENDANT UNE RÉSOLUTION (420.3) NE PASSE PAS PAR CET ARRÊT**, et l'écart est
nommé plutôt que supposé impossible : `LimitedPlay` appelle `PlayCard::begin()`/`complete()` en
direct, donc un coût additionnel à désignations n'y serait pas demandé. **Zéro occupant** — aucune
des cartes que la 420.3 fait jouer n'écrit de coût additionnel lisible.

**⚠️ ET UNE CARTE DONT LA FORME NUE EST IMPAYABLE N'EST PAS OFFERTE, même quand sa forme DÉCLARÉE
l'est** : l'offre chiffre le prix nu d'abord et écarte la carte sur `CostNotPayable` avant d'énumérer
les formes. C'est offrir **moins** que la règle, la stance de l'ADR 0006 ; ce qui le débloquerait est
un verdict d'`unplayable` calculé sur l'ensemble des formes plutôt que sur la première.

Somme close des 36, entrantes carte par carte, couverture par Set et remesures CPU :
[task-143](../../../../../docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md#mesures).

Écarté nommément, avec ce qui le débloquerait :

- **une destination LIÉE reste refusée, et par famille** (task-73 T2). Une destination *choisie*
  se demande désormais (`#la-destination-dun-move`) ; ce qui reste dehors est une destination que le
  nœud **dérive**, et le refus dit lequel des quatre travaux il faudrait : `ref:location_of_binding`
  demande une table qui rende un **lieu** et non un rang de PAS, `ref:self_before_move` l'origine
  d'un objet avant son propre Move (que rien ne stocke), et `:chosen` la question de la 451.1 avec
  un **filtre de Location** que rien ne sait appliquer — la borne « *a different battlefield* » est
  lue depuis la task-125, celle d'`is_open` (170.11.c) non. Les deux premières n'ont **aucune carte
  au premier refus** — leurs porteuses butent plus haut —, donc les écrire n'ouvrirait personne
  aujourd'hui. **`ref:event_param` a quitté cette liste** (`#la-destination-derivee-dun-move`) :
  ses deux formes se lisent du plateau, et ce qui reste dehors est `ref:location_of_event_param` ;
- **une ORIGINE qui nomme un Battlefield particulier reste refusée** (`from:battlefield:chosen`,
  1 carte). Les deux autres formes de `fromZone` se lisent en **restrictions de cible** (355.10.b,
  359.3.f.1) plutôt qu'en propriétés du Move, ce que `TargetRequirement` exprimait déjà ; celle-ci
  n'a aucun champ qui la dise, et l'ignorer offrirait une unité qui n'est pas au bon lieu ;
- **`[Hidden]` est IGNORÉ À LA COMPILATION** et la carte reste jouable normalement (811.3,
  [ADR 0006](../../../../../docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md)) — ce qui reste vrai, la
  811.3 disant qu'une carte à `[Hidden]` « *may be played for its cost as normal* ». **Les DEUX
  moitiés de la règle sont écrites** : le Hide (`#cacher-une-carte`) et le jeu depuis la face
  cachée (`#jouer-depuis-la-face-cachee`). Ce qui reste dehors est le **Hide de la 811.1.c** comme
  Discretionary Action d'un texte de carte autre que le mot-clef, et la borne de la 811.1.d.2 sur
  la déclenchée de pose d'un permanent caché — nommée là-bas ;
- **les unités qui ne portent que des mots-clefs.** Le critère est écrit et vérifié : un mot-clef
  **purement permissif** (n'ajoute que des façons ou des moments de jouer, rien à la résolution) est
  ignoré, les autres refusent la carte. `quick_draw` est le contre-exemple qui fixe le critère — la
  819.1 en fait un mot-clef Permissive **et** un Triggered Ability keyword ;
- **un Power « un de chaque »** né de l'addition de deux coûts de couleurs différentes : `CardCost::
  isRepresentable()` répond `false` et la forme n'est pas offerte. Le `[C]` d'une carte bi-domaine, lui,
  se lit « l'un ou l'autre » (135.2.e.6.c, [`15-rune-pool-et-total-cost.md#le-power-bi-domaine`](15-rune-pool-et-total-cost.md#le-power-bi-domaine)) ;
- **la 356.5** (« *ignoring any and all costs* ») ; la 356.1 et les **coûts non standard sur une
  CARTE** (357.2) sont écrits depuis la task-143 (`#le-cout-additionnel-dune-carte`), et ce qui reste
  de la 356.4.f.1 est sa **conséquence en instruction** — « *If you do, draw 1* » ajoute un pas que
  rien ne pose, là où un `[Repeat]` répète ce que la carte fait déjà ;
- **359.2.a/359.2.b** — « les passives deviennent actives, le texte s'exécute de haut en bas » :
  vraies par vacuité côté permanents, aucune unité jouable n'ayant de texte à exécuter. La 359.3.d,
  son équivalent pour les sorts, est écrite.

**`events[]` dans la réponse d'action — résolu en n'existant pas.** `POST /advance` fait un pas et
un seul, et chaque pas écrit son propre snapshot : la suite des états d'une partie *est* le flux que
l'écran anime et que le replay rejouera. Le client redemande un pas tant qu'il en revient un — il
donne le rythme, jamais la décision.

<a id="le-buff-designe"></a>
**« *YOU MAY SPEND A BUFF AS AN ADDITIONAL COST* » : LE QUATRIÈME COÛT QUI DÉSIGNE** (356.2.b,
702.2.b, 356.1.b, task-151, ⚖️ n°5 option A — `Wallop`, `Call to Glory`). `AdditionalCostShape`
lit `spend_buff` en `ActivationSpendBuff` (une unité buffée amie, la population de la 702.2.b) ; la
question est l'arrêt de la 1.44 et la réponse `PlayCard::spendBuffForCost()`. **Une carte payable
DÉCLARÉE seule est offerte** (`RiftboundPlayableCards` `#la-forme-declaree-seule`) : « *ignore this
spell's cost* » rend jouable à 0 une carte que la forme nue ne permet pas, et la forme nue n'est alors
pas énumérée. « *Any number* » (355.13, `Kraken Hunter`) est `#des-buffs-depenses-pour-payer`. Somme close :
[task-151](../../../../../docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md#mesures).

<a id="tuer-ou-epuiser"></a>
**« *KILL A FRIENDLY UNIT* », « *EXHAUST A FRIENDLY UNIT* » : LE KILL ET L'ÉPUISEMENT QUI DÉSIGNENT**
(356.2, 429.1.a, 415.4, task-156 — `Cruel Patron`, `Meditation`). Leur population est un FILTRE, lu par
le lecteur de cibles du compilateur que le namer EMPRUNTE (`AdditionalCostReaders` `#pourquoi-emprunter`)
: un namer, un lecteur. Le Kill réemploie `ActivationKill` et `PlayCard::killForCost()` (task-149) ;
l'épuisement est `ActivationExhaust` (un objet ami PRÊT — l'exemple de la 415.4 est le texte de
`Meditation`) et `PlayCard::exhaustForCost()`. **Un OBLIGATOIRE sans candidate rend la carte
injouable** (204.2.a, 403.3 — `RiftboundTargetChoice` `#un-cout-qui-designe-a-de-quoi`), un optionnel
sans candidate n'offre pas sa forme déclarée. La 355.10.c dit qu'un coût ne cible pas : ni la 809 ni un
« *can't be chosen* » ne s'y appliquent. Mesure : [task-156](../../../../../docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md#mesures).

<a id="la-consequence-dun-permanent"></a>
**« *IF YOU DO, DRAW 1* » S'EXÉCUTE QUAND LE PERMANENT RÉSOUT** (359.2.b, 356.4.f.1, task-156 —
`Clockwork Keeper`). La conséquence est une ligne du texte de la carte et non une déclenchée : compilée
avec le coût (`CardAdditionalCost::$consequence`, par le `flatten()` du compilateur), exécutée par
`PlayCard::complete()` après l'entrée sur le Board, seulement quand le coût lui arrive dû. Elle ne peut
rien désigner (un arrêt ici n'aurait aucun item à reprendre) ; celle d'un SORT est dans son effet, gardée
par `additional_cost_paid`. Mesure : [task-156](../../../../../docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md#mesures).

<a id="tuer-autant-quon-veut"></a>
**« *KILL ANY NUMBER OF FRIENDLY UNITS … REDUCE MY COST BY [ORDER] FOR EACH KILLED THIS WAY* »** (355.13,
356.4.f, schéma 1.64, [ADR 0095](../../../../../docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md),
task-156 — `Commander Ledros`). `ActivationKill::$anyNumber` : l'arrêt de la 1.44 s'ouvre sur une
question par candidate et l'entrée `keep` de la 437.1.a (règle 355.13) arrête à tout moment, zéro
compris ; chaque mort est inscrite sur l'item (`ChainItem` `#tues-pour-payer`) et le site unique du Total
Cost multiplie la remise (`CostResolver`, `CardAdditionalCost::$reducesPerKill`). **La forme déclarée se
chiffre à l'offre au prix de la forme nue** — personne n'est encore mort —, donc une carte payable
SEULEMENT en tuant n'est pas offerte (ADR 0006). Mesure : [task-156](../../../../../docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md#mesures).

<a id="des-buffs-depenses-pour-payer"></a>
**« *SPEND ANY NUMBER OF BUFFS* » MULTIPLIE LA REMISE PAR LES BUFFS INSCRITS SUR L'ITEM** (356.4.f, 355.13,
702.2.b, task-160 — `Kraken Hunter` : « *Reduce my cost by [Body] for each buff you spend* »). La grammaire
lie « *for each buff you spend* » à la liaison du coût ; `ActivationSpendBuff::$anyNumber`, et une clef
`additional_spend_buff:{rang}` par buff sur l'item (`ChainItem` `#buffs-depenses-pour-payer`, schéma 1.67,
[ADR 0098](../../../../../docs/adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md)), comptée au site unique du Total Cost — le jumeau de `additional_kill:`. Mesure : [task-160](../../../../../docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md#mesures).

<a id="recycler-une-unite-en-cout"></a>
**« *YOU MAY RECYCLE ANOTHER FRIENDLY UNIT TO …* » : LA QUATRIÈME FAMILLE DE COÛT QUI DÉSIGNE** (417.1.c, 383.3.b,
task-164 — `Rumble, Hotheaded`). L'unité se désigne à l'étape 2 et se recycle au paiement, sous le Main Deck de son
propriétaire (`EffectExecutor` `#recycler-du-board`), et sa Might est NOTÉE avant le départ sur l'item qui résout
(808.1.d.3, `ChainItem` `#la-might-notee`, schéma 1.69) : la remise « *by the Might of the unit you recycled* » la
relit (`LimitedPlayCost` `#une-remise-notee`), au chiffrage comme au paiement du jeu en résolution (`PlayCard::playByEffect()`).
Le Mech à jouer est désigné au rang d'avant la porte ([`04-cout-en-resolution.md#la-seconde-designation`](04-cout-en-resolution.md#la-seconde-designation)),
et le recyclage se paie AVANT le Process of Play (`EffectExecutor` `#payer-la-designation`). Mesures : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures), [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures), [task-166](../../../../../docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="rendre-un-gear-en-cout"></a>
**« *AS AN ADDITIONAL COST TO PLAY ME, RETURN A FRIENDLY GEAR TO ITS OWNER'S HAND* »** (356.2.a.1, 357.2, 203.3, 124,
task-165 — `Legion Quartermaster`). CardAst 2.166 `ReturnCostNode` ; `ActivationReturn`, la sixième composante qui
désigne, payée par `PlayCard::returnForCost()` au geste unique du *bounce* (`ReturnToHand`). Obligatoire : sans gear
ami, la carte n'est pas offerte. Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="epuiser-sa-legende"></a>
**« *YOU MAY EXHAUST YOUR LEGEND AS AN ADDITIONAL COST* » : LA légende, puisqu'un joueur n'en a qu'une** (103.2, 415.4,
356.2.b.1, task-166 — `Bard, Mercurial`). La grammaire écrit `each` sur le possessif ; `additionalCostDesignation()` le
lit `a` pour une légende amie, et l'épuisement désigne une légende prête (415.4). La carte descend sur la destination
de son Move, `move:to:battlefield:filter:is_open` (170.11.c) : « *any number of your units to an open battlefield* »
est une population dans une branche `conditional` vers une case bornée, trois choses qu'une branche ne porte pas.
Mesure : [task-166](../../../../../docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="la-condition-couvre-tout-leffet"></a>
**« *WHEN YOU PLAY ME, IF YOU PAID THE ADDITIONAL COST, X. Y. Z.* » : LA CONDITION COUVRE TOUTES LES INSTRUCTIONS**
(383.2.a.1, task-169 — `Akshan, Mischievous`). Une condition écrite juste après la Condition fait partie de la Trigger
Condition, pas de l'Effet ; la grammaire n'en entourait que la première phrase. `AstAssembler::foldPaidCostCondition()`
replie les suivantes dans la branche, pour `paid_additional_cost` seule (la seule tête qui précède plusieurs phrases au
corpus : Akshan). Mesure : [task-169](../../../../../docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-may-porte-les-deux-couts"></a>
**« *YOU MAY EXHAUST ME AND PAY [A] TO …* » EST UN SEUL COÛT DE BASE OPTIONNEL** (383.3.a, 383.3.b, 356.7, task-170 —
`Blade Dancer`) : la séquence que la grammaire écrit est relue en `cost_gated` optionnel au coût composé
(`RiftboundEffectCompiler` `#le-may-porte-les-deux-couts`). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="la-designation-decidee-par-le-cout"></a>
**« *IF YOU PAID THE ADDITIONAL COST, CHOOSE … INSTEAD* » EST UNE SEULE DÉSIGNATION** (355.1.a, 356.4.f.1, task-183 —
`Conscription`) : payer et désigner se décident à la même étape 2, donc la désignation conditionnelle REMPLACE la
première avant la compilation, selon `choices['additional']` (`PaidCostChoiceShape` `#une-decision-de-letape-2`). L'offre
vérifie encore la forme nue (la population la plus étroite) : moins que la carte, jamais plus. Mesure : [task-183](../../../../../docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md#mesures).

<a id="un-cout-sous-condition"></a>
**UN COÛT ADDITIONNEL OFFERT SOUS CONDITION, ET « *IF YOU DO, I ENTER READY* »** (356.2.b.1, 363, 369.3, 805.6,
task-183 — `Crescent Guardian`) : la passive qui offre le coût porte sa condition (un fait du tour, relu à chaque offre,
`CardAdditionalCost` `#sous-condition`), et payer arme le remplacement de l'entrée (`#entrer-pret`) — jamais un
redressement après coup. Mesure : [task-183](../../../../../docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md#mesures).

<a id="la-borne-mighty"></a>
**« *KILL A FRIENDLY [MIGHTY] UNIT* » EST UNE BORNE DE MIGHT** (708, 710, task-185 — `Sacrifice`) : `is_mighty` est lu en
`MightBound::mighty()` sur la Might COURANTE de chaque candidate (`RiftboundEffectCompiler` `#une-cible-mighty`), et la
population du coût la garde (`additionalCostDesignation()`). Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="le-lieu-du-tue"></a>
**« *YOU MAY PLAY ME TO ITS BATTLEFIELD* » GARDE LA LOCATION DE L'OBJET TUÉ POUR PAYER** (355.2.b, 822.3.a, task-185 —
`Stalking Wolf`, schéma 1.82, [ADR 0117](../../../../../docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md)) : `PlayCard::killForCost()` note la Location avant le Kill (`ChainItem`
`#le-lieu-du-tue`), et la garde de la 822.3 la relit à la finalisation (`CardAdditionalCost` `#vers-le-lieu-du-tue`).
L'offre n'est pas étendue : Ambush offre déjà la case tant que l'objet désigné y est (822.1.b). Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="le-cout-de-lobjet-tue"></a>
**UNE REMISE LUE SUR LE COÛT IMPRIMÉ DE L'OBJET TUÉ** (356.4.b, 356.4.c, 206, task-185 — `Atakhan`) : deux remises par
composante, liées au Kill du coût, deviennent UN `CardAdditionalCost::$reducesByKilledCost` ; le Total Cost multiplie
chaque composante par l'Energy et le Power imprimés de l'objet que l'item a inscrit à sa mort (`ChainItem`
`#tues-pour-payer`). Sans item, la forme déclarée se chiffre au prix nu — moins que la carte. Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="lobjet-rendu-relu-par-la-pose"></a>
**« *IF YOU PAID THE ADDITIONAL COST, … EQUAL TO THE ENERGY COST OF THE GEAR YOU RETURNED* » : L'OBJET DU COÛT ATTEINT LA
DÉCLENCHÉE DE POSE** (356.2.b, 355.10.c, 356.1.c, 420.4.a, task-230 — `Spirit of the Forge`). `PlayCard::returnForCost()`
note le gear rendu comme un Kill ou un Exhaust (`ChainItem` `#lobjet-du-cout`) ; le cri `card_played` d'un permanent dont
le play paie un coût qui désigne part une fois l'objet désigné (`PlayCard` `#le-cri-attend-lobjet-du-cout`) et porte le
fait `paid_designation` (schéma 1.106, ADR 0153), que l'item de la déclenchée relit comme son objet de coût
(`ChainItem::paidDesignation()`) sous le rang `StepBinding::PAID_COST` (`RiftboundEffectCompiler`
`#lobjet-du-cout-relu-par-la-pose`). Le coût lu est l'IMPRIMÉ (356.1.c) ; un gear token rendu cesse d'exister et ne donne
rien. Le CPU décline (⚖️ n°2 en A : la forme nue en tête). Mesure : [task-230](../../../../../docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#mesures).
