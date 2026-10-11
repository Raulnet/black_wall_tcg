<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **À quel MOMENT du parcours d'un Chain Item la question a été posée** — la seule chose qui
 * distingue les arrêts que ce moteur sache produire, et elle décide de ce qui se passe quand
 * la réponse arrive.
 *
 * <a id="pourquoi-un-champ"></a>
 * ## Pourquoi un champ et non une seconde liste
 *
 * Les deux arrêts posent **la même question** — la 423.1.a, « quelles cartes de ta main » — au
 * **même siège**, le contrôleur de l'item, et se répondent par **la même action** (`choice:`). Ce
 * qui les sépare est ce que le moteur fait ensuite : reprendre l'exécution au rang suivant (340.1),
 * ou finaliser la capacité à la Chain (383.3.b.1).
 *
 * Un second état parallèle sur `Boardgame` aurait donné deux lecteurs à `awaitedSeat()`, deux
 * énumérations de candidates à `RiftboundDiscardChoice`, et deux façons pour la projection de dire
 * « ce siège doit défausser » — c'est-à-dire exactement les deux listes que
 * `RiftboundAdvanceSession` `#un-seul-lecteur` a déjà payées deux fois. Un discriminant sur l'état
 * qui existe garde **un** lecteur par question.
 *
 * <a id="jamais-les-deux"></a>
 * ## Ils ne peuvent pas coexister, et c'est structurel
 *
 * Une suspension de **résolution** suppose un item Finalized en train de résoudre ; les deux autres
 * supposent un item Pending qui n'est pas encore finalisé. Or la 321 interdit qu'un Cleanup coure
 * pendant une résolution — « *A cleanup cannot occur during a Resolution* » — donc aucun
 * déclenchement n'est posé pendant qu'une résolution attend, et rien ne résout pendant qu'une
 * finalisation attend (337.1 fait finir le plus ancien Pending d'abord). Le champ n'a donc jamais à
 * arbitrer entre deux arrêts simultanés : il dit lequel des huit est ouvert.
 *
 * <a id="deux-axes"></a>
 * ## Huit arrêts, TROIS questions à leur poser — et elles sont orthogonales
 *
 * Les prédicats de cette énumération ne se déduisent pas les uns des autres, et c'est ce qui
 * empêche un appelant de lire l'un pour répondre à l'autre :
 *
 * | | l'item est-il encore **Pending** ? | la réponse est-elle une **carte** ? où ? |
 * |---|---|---|
 * | `Resolution` (420.3) | non — il résout (340.1) | oui — la main (423.1.a) |
 * | `BaseCost` (383.3.b.1) | oui | oui — la main (423.1.a) |
 * | `Target` (355.5.b) | oui | **non** — un objet du Board (355.9.a.1) |
 * | `OptionalCost` (383.3.a) | oui | **non** — des ressources, ou un renoncement |
 * | `Mode` (355.3) | oui | **non** — un rang dans une liste à puces |
 * | `Predict` (437.1) | non — il résout | oui — le dessus du Main Deck (108.2.a) |
 * | `Location` (451.1) | non — il résout | **non** — une CASE du Board, pas un objet |
 * | `ResolutionCost` (383.3.a.3) | non — il résout | **non** — un oui/non sur un COÛT |
 *
 * La première décide **qui referme** l'arrêt : `RiftboundPlayCardAction::pendingAbility()` pour un
 * item Pending, `resumeResolution()` pour une résolution. Les deux autres décident **quelle
 * question** l'attente pose, donc quel énumérateur la sert — `RiftboundDiscardChoice` pour une
 * main, `RiftboundPredictChoice` pour un dessus de deck, `RiftboundTargetChoice` pour une cible,
 * `RiftboundLocationChoice` pour une case. Les confondre ferait offrir sa main à un joueur à qui on
 * demande de désigner une unité.
 */
enum SuspensionStage: string
{
    /**
     * **420.3 / 423.1.a** — une RÉSOLUTION s'est arrêtée pour demander (task-19, tranche 7b).
     *
     * `stepIndex` y est le rang de l'instruction qui a posé la question, et la réponse fait
     * reprendre l'exécution au rang **suivant** (`PlayCard` `#reprendre`).
     */
    case Resolution = 'resolution';

    /**
     * **383.3.b.1** — le COÛT DE BASE d'une capacité déclenchée attend d'être payé pour qu'elle
     * puisse être finalisée (task-39).
     *
     * ```
     * 383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of
     *            the effect …, that cost is treated as the base cost of the Triggered Ability.
     * 383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
     * ```
     *
     * L'item est encore **Pending** (329), rien n'a résolu, et la réponse ne reprend aucune
     * exécution : elle rend la capacité finalisable. `stepIndex` y vaut le rang du nœud de coût,
     * c'est-à-dire **0** — la 383.3.b ne parle que du coût « *at the beginning of the effect* », et
     * le corpus n'en écrit qu'un seul par capacité (`RiftboundEffectCompiler` `#cout-de-base`).
     */
    case BaseCost = 'base_cost';

    /**
     * **355.5.b** — la CIBLE d'une capacité déclenchée est choisie « *quand la capacité part* »,
     * donc par son contrôleur, sur un item encore Pending (task-40, tranche 3).
     *
     * ```
     * 355.5.b. This does not include making choices for Triggered Abilities … The target will be
     *          chosen when the ability triggers.
     * 355.8.   In order to put a spell or ability on the chain, valid choices must be made for all
     *          targets.
     * ```
     *
     * <a id="pourquoi-un-arret"></a>
     * **Le rang n'est PAS ce que cet arrêt porte, à la différence des deux autres.** Quelle
     * instruction attend se **dérive** — `RiftboundTargetChoice::outstanding()` compare les clefs
     * `target:{rang}` déjà posées sur l'item aux instructions que le corpus recompile
     * (`RiftboundTargetChoice` `#pas-de-marqueur`), et cette dérivation existait avant cette
     * tranche : elle sert déjà les cartes (355.5) et les capacités **activées** (403.2).
     *
     * Ce que le plateau ne saurait pas retrouver est autre chose : **que le moteur doit s'arrêter**.
     * Un item de capacité déclenchée répond `false` à `awaitsItsController()` (`ChainItem`
     * `#devoir`) — 383.3 la pose toute faite —, donc `RiftboundTurnEngine::awaitedSeat()` rend
     * `null` et le moteur la finalise seul. C'est cet arrêt-là qui est stocké, et rien d'autre :
     * `stepIndex` y recopie le rang que la dérivation vient de rendre, `remaining` y vaut **1**,
     * une désignation à la fois (355.8 en demande une par instruction).
     */
    case Target = 'target';

    /**
     * **383.3.a** — un « *you may* » en TÊTE d'effet : le contrôleur dit s'il paie, sur un item
     * encore Pending (task-52).
     *
     * ```
     * 383.3.a.   If a Triggered Ability says "you may" … as the first part of its Effect, the
     *            controller … chooses whether or not to perform the Triggered Ability during
     *            finalization.
     * 383.3.a.2. [décliné] the Triggered Ability is removed from the chain and is considered to
     *            have not triggered.
     * ```
     *
     * <a id="pourquoi-un-quatrieme"></a>
     * ## Ce qu'aucun des trois autres ne disait
     *
     * Il aurait été tentant de réemployer {@see self::BaseCost} : les deux paient pour finaliser, et
     * la 383.3.b range bien le coût qui suit le « you may » parmi les coûts de base. Mais les deux
     * arrêts ne se **referment pas pareil**, et c'est ce qu'un `stage` existe pour dire :
     *
     * | | `BaseCost` (383.3.b.1) | `OptionalCost` (383.3.a) |
     * |---|---|---|
     * | ne pas pouvoir payer | la capacité est RETIRÉE, sans que personne ait choisi | — |
     * | ne pas VOULOIR payer | n'existe pas : le coût est obligatoire | la capacité est retirée (383.3.a.2) |
     * | la réponse | une carte de la main (423.1.a) | **payer ou renoncer**, deux gestes composés |
     *
     * Les confondre ferait chercher une main à qui l'on demande des ressources, et surtout ferait
     * **payer** un coût que la carte laisse décliner — l'exact défaut que `CostGatedEffectNode.
     * optional` (CardAst 2.152) a été écrit pour empêcher à la task-39.
     *
     * <a id="jamais-auto-repondu"></a>
     * ## Il s'ouvre TOUJOURS, même quand le pool couvre — ⚖️ n°3 de la task-52
     *
     * La 445 fait payer le moteur **sans insérer de pas** quand le Rune Pool couvre le coût d'une
     * carte : personne n'a rien à décider, l'annonce valant engagement. Ici c'est l'inverse — la
     * 383.3.a donne le choix au contrôleur, donc payer d'office déciderait **oui** à sa place. Un
     * pool qui couvre ne referme donc rien : il rend seulement le geste « payer » offrable.
     */
    case OptionalCost = 'optional_cost';

    /**
     * <a id="mode"></a>
     * **355.3 — le contrôleur choisit son MODE** (task-58), le cinquième arrêt et le premier posé
     * par l'étape 2 sur une capacité qui n'a encore ni coût ni cible à décider.
     *
     * ```
     * 355.3. For Spells and Abilities with a bulleted list of modes to choose from, make the
     *        appropriate choices now.
     * ```
     *
     * Il se lit **avant** {@see self::Target}, et l'ordre est celui du règlement plutôt qu'une
     * commodité : un mode décide *quelles instructions existent*, donc *quelles cibles* seront
     * demandées. L'inverse ferait désigner la cible d'une branche que le joueur n'a pas prise.
     *
     * **Aucune main n'est décrite** (`asksForACardInHand()` faux) : la réponse est un **rang** dans
     * une liste imprimée sur la carte, que la 328 pose face visible sur la Chain — donc rien à
     * masquer, à l'inverse de la 423.1.a.
     */
    case Mode = 'mode';

    /**
     * <a id="predict"></a>
     * **437.1 — le contrôleur regarde le dessus de son Main Deck et choisit ce qu'il y recycle**
     * (task-61 T3), le SIXIÈME arrêt et le second qui suspend une **résolution** après la 423.1.a.
     *
     * ```
     * 437.1.   Predicting a card is the act of looking at a single card from the top of the Main
     *          Deck and choosing whether or not to Recycle it.
     * 437.1.a. … the Predicting player looks at that many cards and Recycles ANY NUMBER of them
     *          before putting the rest back on top of their Main Deck in any order.
     * 437.4.   … as many as possible …
     * ```
     *
     * **Un arrêt à lui plutôt que `Resolution` réutilisé**, et c'est ce qui garde chaque prédicat
     * vrai : `asksForACardInHand()` doit répondre **non** ici — la zone est le Main Deck (108.2.a)
     * et non la main (108.7) —, donc `RiftboundDiscardChoice` ne décrit rien et
     * `RiftboundPredictChoice` décrit le dessus du deck. Sans lui, un même arrêt aurait servi deux
     * énumérateurs et il aurait fallu recompiler l'effet pour savoir lequel — une seconde
     * dérivation d'un fait que le plateau porte déjà.
     *
     * **Zéro est une RÉPONSE ici et une seule fois dans ce dossier** : la 437.1.a écrit
     * « *any number of them* » là où la 423.4 impose de défausser autant que possible. La sortie
     * s'appelle `predict:{rang}:keep` et vit dans la MÊME offre que les `choice:`, le précédent de
     * `basecost:decline:` (383.3.a).
     */
    case Predict = 'predict';

    /**
     * <a id="location"></a>
     * **451.1 — le contrôleur nomme la DESTINATION d'un Move que la carte ne dit pas** (task-73),
     * le SEPTIÈME arrêt et le troisième qui suspend une **résolution** après la 423.1.a et la 437.1.
     *
     * ```
     * 451.   Spells, Abilities, or other effects may cause a Move to occur.
     * 451.1. The source of the Move will provide details on any restrictions on legality for
     *        Destination.
     * 448.1. A Permanent changing its position from any space on the Board to another space on the
     *        Board is a Move …
     * ```
     *
     * <a id="pourquoi-en-resolution"></a>
     * ## Pourquoi la question se pose ICI et non à l'annonce (⚖️ n°1 de la task-73)
     *
     * La 355.2 fait choisir la Location d'une **unité jouée** à l'étape 2, et ce choix vit déjà dans
     * `ChainItem::$choices` sous la clef `location`. Celui-ci n'est pas le même : l'objet déplacé
     * est une **cible** (355.8), que la 359.3.e.5 autorise à avoir bougé ou disparu entre l'annonce
     * et la résolution — et la 451.1 fait porter la légalité de la destination par « *the source of
     * the Move* », c'est-à-dire au moment où le Move a lieu. Choisir à l'annonce nommerait une case
     * légale pour une unité qui n'y sera plus, et réemployer la clef `location` ferait porter à un
     * sort le choix d'entrée d'une unité qu'il n'est pas.
     *
     * **La réponse ne désigne aucun objet**, et c'est ce qui la sépare des trois autres arrêts de
     * résolution : `location:{stepIndex}:{locationId}` porte le vocabulaire de
     * {@see \App\Plugin\Riftbound\Game\Play\PlayLocation} (`base`, `battlefield:N`), jamais
     * une instance — le précédent est `mode:{stepIndex}:{rank}` (355.3), qui porte un rang.
     *
     * **Rien n'est masqué** : le Board est de l'Information Publique (107.1.d), donc le `detail` de
     * cette attente est servi aux deux sièges, à l'inverse de la 423.1.a et de la 437.1.
     */
    case Location = 'location';

    /**
     * <a id="resolution-cost"></a>
     * **383.3.a.3 — le contrôleur décide EN RÉSOLUTION s'il paie un coût que la carte lui laisse**
     * (task-81 T2), le HUITIÈME arrêt et le quatrième qui suspend une **résolution** après la
     * 423.1.a, la 437.1 et la 451.1.
     *
     * ```
     * 383.3.a.3. If "you may" or "they may" appears in any later part of the Effect of a triggered
     *            ability, it is decided on resolution.
     * 359.3.e.6. Instructions that can't be followed because of illegal targets … are Ignored.
     * 420.3.     Game effects may result in cards being played as part of their resolution.
     * ```
     *
     * <a id="pourquoi-pas-optionalcost"></a>
     * ## Pourquoi ce n'est PAS `OptionalCost` avec un `stepIndex` (⚖️ n°2 de la task-81, option A)
     *
     * Les deux posent bien la même question — « payes-tu ? » — et **ne se referment pas pareil**,
     * ce qui est exactement ce que ce champ existe pour dire :
     *
     * | | `OptionalCost` (383.3.a) | **`ResolutionCost`** (383.3.a.3) |
     * |---|---|---|
     * | l'item est | **Pending** (329) | Finalized, en train de résoudre (340.1) |
     * | décliner | **RETIRE** la capacité (383.3.a.2) | **SAUTE un pas** et la résolution continue |
     * | qui referme | `pendingAbility()` | `resumeResolution()`, au rang suivant |
     * | l'identifiant | `basecost:pay:` / `basecost:decline:` | `rescost:accept:` / `rescost:decline:` |
     *
     * La deuxième ligne est celle qui décide : la 383.3.a.2 déclare la capacité « *to have not
     * triggered* », alors qu'ici la 359.3.e.6 ne fait ignorer **que l'instruction** — le reste du
     * texte s'exécute. Réemployer un arrêt aurait fait retirer une capacité pour un « you may »
     * décliné au milieu de son effet, c'est-à-dire perdre tout ce qui suivait.
     *
     * **La règle citée nomme une capacité DÉCLENCHÉE, et l'arrêt sert aussi les sorts** : la
     * 383.3.a.3 est la seule qui écrive « *decided on resolution* » en toutes lettres, et un « you
     * may » plus loin dans un `spell_effect` est le même moment sous la 359.3.d (les instructions
     * dans l'ordre du texte). Citer la règle qui le dit vaut mieux que n'en citer aucune.
     *
     * <a id="deux-reponses-et-pas-de-candidates"></a>
     * **Il n'énumère RIEN**, à la différence des trois autres arrêts de résolution : la réponse est
     * un oui ou un non, donc il n'a **aucun énumérateur** — ce que l'attente sert est le coût
     * lui-même, la forme du reste-à-payer de la 445. `remaining` y vaut **1** : une décision, prise
     * une fois.
     */
    case ResolutionCost = 'resolution_cost';

    /**
     * <a id="activation-cost"></a>
     * **417.3 / 417.6 — le contrôleur DÉSIGNE dans son Trash ce qu'il recycle pour payer sa propre
     * capacité activée** (task-102), le NEUVIÈME arrêt et le second qui attend sur un item
     * **Pending** sans rien reprendre.
     *
     * ```
     * 417.3. When Recycling is listed as a Cost, the action must be able to be completed for the
     *        cost to be paid.
     * 417.6. "Recycle X from [Zone]." … X cards of the instructed player's choice …
     * 403.3. If legal options are not available for an Activated Ability, it is not legal to
     *        activate it.
     * ```
     *
     * <a id="pourquoi-pas-basecost"></a>
     * ## Pourquoi ce n'est PAS `BaseCost`, alors que les deux attendent sur un item Pending
     *
     * Ils partagent la FORME — un item Pending, N désignations, puis une finalisation — et rien
     * d'autre :
     *
     * | | `BaseCost` (383.3.b) | **`ActivationCost`** (417.3) |
     * |---|---|---|
     * | la capacité est | **déclenchée** (383.3) | **activée** (377), déclarée par son contrôleur |
     * | la zone désignée | la **MAIN** (108.7), privée | le **TRASH** (108.2.d), public |
     * | impayable ⇒ | la capacité est **RETIRÉE** (383.3.b.1) | elle n'est **jamais offerte** (403.3) |
     * | le `stepIndex` | 0, le nœud de coût unique | 0, pour la même raison |
     *
     * La deuxième ligne est celle qui décide, et elle décide **par ce fichier** : c'est le `stage`
     * qui dit quel énumérateur répond, donc réemployer `BaseCost` aurait fait décrire une main
     * devant une question de Trash — `asksForACardInHand()` cesserait d'être une propriété du
     * `stage` et deviendrait une question à poser au plateau, ce que ces prédicats existent pour
     * éviter. La troisième dit pourquoi l'arrêt n'a pas de branche « impayable » : la 403.3 est lue
     * **avant** que l'item existe ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations}
     * `#completable`), alors que la 383.3.b.1 est lue après.
     *
     * <a id="publique-et-pas-privee"></a>
     * **C'est le seul arrêt dont le MASQUAGE dépende de ce qu'il paie** (task-114). Un coût
     * d'activation a deux composantes possibles et elles ne désignent pas dans la même zone : un
     * recyclage désigne dans le Trash (417.6), de l'Information Publique (108.2.d), donc son
     * `detail` voyage aux deux sièges ; une **défausse** désigne dans la MAIN (423.1.a), qui ne
     * l'est pas (108.7), donc son `detail` est ABSENT pour l'autre siège — la forme de la 423.1.a
     * mot pour mot. Les sept autres arrêts se masquent ou non par leur seul `case` ; celui-ci pose
     * la question au COÛT ({@see \App\Plugin\Riftbound\Service\GameSetup\
     * RiftboundActivationCostChoice} `#la-composante`).
     *
     * <a id="la-zone-est-le-geste"></a>
     * **La ZONE n'est donc PAS une propriété de ce `case`**, et c'est ce qui distingue cet arrêt des
     * trois autres qui désignent des cartes. Le discriminant vit chez l'énumérateur, qui recompile
     * le coût ; ce qui reste ici est `paysAnActivationCost()`, et ce qui protège une réponse mal
     * aiguillée est le **retrait** lui-même — une carte du Trash n'est pas dans la main, donc
     * `PlayCard::discardForCost()` la refuse par sa zone (423.1) et `recycleForCost()` refuse
     * l'inverse (417.6). Une garde de zone dans `Game/` aurait demandé le corpus (§7.3).
     */
    case ActivationCost = 'activation_cost';

    /**
     * <a id="split"></a>
     * **355.14.e — « *deal 5 damage SPLIT among any number of enemy units here* »** (`Volibear,
     * Furious`, task-145, ⚖️ n°4 option A, schéma 1.55,
     * [ADR 0078](../../../../../docs/adr/0078-schema-1-55-la-repartition-dun-split.md)).
     *
     * ```
     * 355.14.b. The Targets are chosen when the spell or ability is finalized on the chain.
     * 355.14.e. The choice of how much damage is divided across the split is not decided until the
     *           resolution of the spell or ability.
     * 355.14.f. Each Target must receive a valid amount of damage.
     * 355.14.g. Valid damage is a positive integer amount, greater than or equal to 1 damage.
     * ```
     *
     * Le DIXIÈME arrêt, et le troisième qui suspende une résolution après la destination (451.1)
     * et le coût (383.3.a.3). La désignation est un « *up to N* » déjà écrit (355.13, task-132) ;
     * ce qui est neuf est la **répartition**, une question que la règle met en RÉSOLUTION. Ce qui
     * la distingue des neuf autres : `remaining` n'y compte pas des désignations mais le **montant
     * restant à répartir**, et chaque réponse (`split:{rang}:{instance}:{montant}`) en retire son
     * montant. Une cible à la fois ; la DERNIÈRE prend le reste sans qu'on le lui demande
     * (355.10.d.2), et chaque cible reçoit au moins 1 (355.14.f/g).
     */
    case Split = 'split';

    /**
     * <a id="chaque-siege-choisit"></a>
     * **412.1 / 355.10.e — « *Each player kills one of their units* »** (`Cull the Weak`, task-154,
     * schéma 1.63, [ADR 0094](../../../../../docs/adr/0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md)).
     * Le ONZIÈME arrêt, et le seul dont le siège attendu ne soit pas le contrôleur de l'item : chaque
     * joueur désigne un objet qu'il contrôle, en RÉSOLUTION et dans l'ordre du tour
     * ({@see EachSeatDesignation} `#pas-une-cible`). La réponse est un `choice:{rang}:{instance}`
     * sur le Board — de l'Information Publique (107.1.d), donc servie aux deux sièges.
     */
    case EachSeatChoice = 'each_seat_choice';

    /**
     * <a id="dans-son-trash"></a>
     * **417.6 — « *recycle 3 from your trash* »** (`Dr. Mundo, Expert`, task-156, schéma 1.64) : le
     * contrôleur désigne en RÉSOLUTION les cartes de son Trash qu'il recycle, une à une, et ce ne
     * sont pas des cibles (« *does not target the recycled cards* »). La zone est PUBLIQUE (108.2.d),
     * à la différence de la main de la 423.1.a ; l'arrêt ne s'ouvre que quand le Trash en porte plus
     * que le nombre (417.4, `EffectStep` `#recycler-depuis-le-trash`).
     */
    case TrashChoice = 'trash_choice';

    /**
     * <a id="nouveaux-choix"></a>
     * **751 / 752.1 — « *You may make new choices for it* »** (`Mystic Reversal`, task-162, schéma
     * 1.68) : une RÉSOLUTION arrêtée pendant que le nouveau contrôleur d'un item finalisé en refait
     * les cibles, par la question de cible de la 355.8 (`NewChoicesInstruction` `#un-arret-par-rang`).
     */
    case NewChoices = 'new_choices';

    /**
     * <a id="le-sous-ensemble"></a>
     * **355.11.b — le groupe ne tient plus sa restriction à la résolution** (`Fox-Fire`, task-175,
     * schéma 1.70) : le contrôleur choisit un sous-ensemble des cibles d'ORIGINE qui la tient, par la
     * question de cible de la 355.13 bornée à ces cibles (`RiftboundTargetChoice` `#le-sous-ensemble`).
     * Le sous-ensemble est MAXIMAL (355.11.b.1, task-225) : s'arrêter n'est offert que quand plus aucune cible
     * d'origine ne peut le rejoindre. La réponse fait REJOUER le même rang, sur le sous-ensemble.
     */
    case Subset = 'subset';

    /**
     * <a id="lordre-des-runes"></a>
     * **417.5.a — des runes recyclées ENSEMBLE au Rune Deck, dans l'ordre de leur propriétaire**
     * (`Divine Judgment`, task-175, schéma 1.70) : le propriétaire désigne, une à une, la rune qui
     * passe sous son Rune Deck. La question n'est posée qu'entre des runes de domaines DIFFÉRENTS
     * (⚖️ n°2, option A) : deux runes identiques ne font aucune différence observable.
     */
    case RuneOrder = 'rune_order';

    /**
     * <a id="nommer"></a>
     * **762 / 763 — « *name a spell* », « *name a tag* », « *choose another friendly unit* »**
     * (task-204, schéma 1.90, [ADR 0130](../../../../../docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md)) :
     * une RÉSOLUTION arrêtée pendant que son contrôleur nomme une valeur dans un vocabulaire fermé
     * ({@see \App\Plugin\Riftbound\Game\Effect\NamingVocabulary}), énuméré par le service et jamais saisi
     * libre. La réponse écrit la valeur sur la SOURCE (`CardInstance` `#ce-qui-a-ete-nomme`) ; la
     * reprise repart au rang suivant. Le vocabulaire se relit sur le pas recompilé, jamais ici.
     */
    case Naming = 'naming';

    /**
     * <a id="show-off"></a>
     * **832.1.c / 832.1.c.2 / 355.1 — « *As you play [me/this], you may reveal [Object] from your hand and/or pick
     * [Object] from among friendly game objects on the board* »** (task-224, schéma 1.102,
     * [ADR 0147](../../../../../docs/adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md)).
     *
     * ```
     * 832.1.c.2. The decision of whether or not to Show Off is made by the controller of the chain item with
     *            Show Off during the process of finalizing it. See rule 355.
     * 355.1.     If the card has an effect that specifies a choice or instructs an action that is not a cost
     *            "As I am played," or "As you play me," those choices or actions are made or performed now.
     * ```
     *
     * Un arrêt de l'**étape 2**, sur l'item Pending, posé juste après la déclaration des coûts et AVANT les modes
     * et les cibles : la 355.1 précède la 355.3 et la 355.5, et la 832.1.d.1 fige ce que les instructions liées
     * liront. Une question par instance du mot-clef (832.2), `stepIndex` en porte le rang.
     *
     * **Il s'ouvre TOUJOURS, même sans candidate** — la stance d'`OptionalCost` `#jamais-auto-repondu` : la règle
     * donne le choix au contrôleur, et décliner est une réponse (`show_off:{rang}:decline`, toujours offerte).
     *
     * **`asksForACardInHand()` reste FAUX**, alors que la moitié de la population est une main : ce prédicat est
     * celui de `RiftboundDiscardChoice`, qui décrirait la main entière devant une question qui n'en veut qu'une
     * partie, et sans l'objet du Board. L'offre a son propre énumérateur
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundShowOffChoice}), qui masque à l'adversaire la part
     * de main (108.7, 425.1 : révéler montre la carte quand on la RÉVÈLE, pas quand on hésite) et sert la part du
     * Board aux deux (107.1.d).
     */
    case ShowOff = 'show_off';

    /** La règle qui fonde cet arrêt, pour le pas et le refus qui la citent. */
    public function rule(): string
    {
        return match ($this) {
            self::Resolution => '420.3',
            self::BaseCost => '383.3.b.1',
            self::Target => '355.5.b',
            self::OptionalCost => '383.3.a',
            self::Mode => '355.3',
            self::Predict => '437.1',
            self::Location => '451.1',
            self::ResolutionCost => '383.3.a.3',
            self::ActivationCost => '417.3',
            self::Split => '355.14.e',
            self::EachSeatChoice => '412.1',
            self::TrashChoice => '417.6',
            self::NewChoices => '751',
            self::Subset => '355.11.b',
            self::RuneOrder => '417.5.a',
            self::Naming => '762',
            self::ShowOff => '832.1.c.2',
        };
    }

    /**
     * **329** — l'item que cet arrêt fait attendre est-il encore **Pending** ?
     *
     * Ce qui en découle est *qui referme la question* (`#deux-axes`) : un item Pending est le
     * travail de `RiftboundPlayCardAction::pendingAbility()`, qui referme puis finalise ; une
     * résolution est celui de `resumeResolution()`, qui repart au rang suivant. Un appelant qui
     * lirait le mauvais ferait reprendre l'exécution d'un effet que personne n'a commencé — le
     * défaut exact que la 1.23 avait nommé en ajoutant ce champ.
     */
    public function onAPendingItem(): bool
    {
        return match ($this) {
            // 437.1 — comme la 423.1.a : c'est une RÉSOLUTION qui s'est arrêtée, donc c'est
            // `resumeResolution()` qui repart au rang suivant, jamais `pendingAbility()`.
            // 451.1 — comme la 423.1.a et la 437.1 : c'est une RÉSOLUTION arrêtée, donc c'est
            // `resumeResolution()` qui repart au rang suivant, jamais `pendingAbility()`.
            // 383.3.a.3 — comme les trois autres : c'est une RÉSOLUTION arrêtée, donc c'est
            // `resumeResolution()` qui repart au rang suivant. C'est la ligne qui la distingue
            // d'`OptionalCost`, avec laquelle elle partage la question (`#pourquoi-pas-optionalcost`).
            // 355.14.e — la répartition se décide en RÉSOLUTION, comme les quatre au-dessus.
            self::Resolution, self::Predict, self::Location, self::ResolutionCost, self::Split => false,
            // 355.10.e — « *chooses a unit to kill AS THE SPELL RESOLVES* ».
            self::EachSeatChoice => false,
            // 417.6 — « *As that ability resolves* » : une RÉSOLUTION arrêtée.
            // 751 — l'item dont on refait les cibles est FINALISÉ, et c'est une résolution qui demande.
            self::TrashChoice, self::NewChoices => false,
            // 355.11.b / 417.5.a — une résolution arrêtée, qui reprend (task-175).
            self::Subset, self::RuneOrder => false,
            // 762 / 763 (task-204) — une résolution arrêtée, qui reprend au rang suivant.
            self::Naming => false,
            // 417.3 — comme le `BaseCost` : l'item est Pending, personne n'a résolu, et la réponse
            // rend la capacité finalisable plutôt qu'elle ne reprend une exécution
            // (`#pourquoi-pas-basecost`).
            self::BaseCost, self::Target, self::OptionalCost, self::Mode, self::ActivationCost => true,
            // 832.1.c.2 — « *during the process of finalizing it* » : l'item est Pending, rien n'a résolu.
            self::ShowOff => true,
        };
    }

    /**
     * **423.1.a** — la réponse attendue est-elle une carte de la **main** du siège ?
     *
     * Les deux arrêts de défausse la posent (`#deux-axes`) ; celui de la 355.5.b demande un objet
     * du **Board** (355.9.a.1), donc un énumérateur différent et une action différente
     * (`target:` et non `choice:`). C'est ce prédicat que `RiftboundDiscardChoice` consulte avant
     * de décrire une main : sans lui, il décrirait la main du contrôleur devant une question de
     * cible, et la projection la servirait à l'écran.
     */
    public function asksForACardInHand(): bool
    {
        return match ($this) {
            self::Resolution, self::BaseCost => true,
            // 383.3.a — la réponse est un geste sur des RESSOURCES (payer) ou un renoncement, donc
            // il n'y a aucune main à décrire : `RiftboundDiscardChoice` ne doit rien servir ici.
            // 437.1 — et la prédiction regarde le MAIN DECK (108.2.a), pas la main : elle a son
            // propre énumérateur, `RiftboundPredictChoice` (`#predict`).
            // 451.1 — et la destination d'un Move est une CASE du Board (448.1), donc ni une main
            // ni un deck : `RiftboundLocationChoice` la sert, et rien de cette classe ne la décrit.
            // 383.3.a.3 — la réponse est un oui/non sur un COÛT, donc aucune zone n'est décrite :
            // ce que l'attente sert est le coût lui-même (`#deux-reponses-et-pas-de-candidates`).
            // 417.3 / 423 — et le coût d'une activée a son propre énumérateur,
            // `RiftboundActivationCostChoice`, qui décide de la zone en recompilant le coût
            // (`#la-zone-est-le-geste`). Ce prédicat-ci nomme la défausse de la RÉSOLUTION
            // (423.1.a, l'arrêt de la 7b) et jamais celle d'un coût : les deux désignent dans une
            // main et ne se referment pas au même endroit (`#pourquoi-pas-basecost`).
            self::Target, self::OptionalCost, self::Mode, self::Predict, self::Location,
            self::ResolutionCost, self::ActivationCost, self::Split => false,
            // 412.1 — un objet du BOARD que le siège contrôle, jamais une main.
            // 417.6 — et le TRASH, jamais une main (`#dans-son-trash`).
            // 751 — les cibles d'un item finalisé, jamais une main.
            self::EachSeatChoice, self::TrashChoice, self::NewChoices => false,
            // 355.11.b — des cibles du Board ; 417.5.a — des runes de la Base.
            self::Subset, self::RuneOrder => false,
            // 762 / 763 — une valeur d'un vocabulaire, jamais une carte d'une main.
            self::Naming => false,
            // 832.1.c — une carte de la main OU un objet du Board, servis par leur propre énumérateur (`#show-off`).
            self::ShowOff => false,
        };
    }

    /**
     * <a id="paie-un-cout-dactivation"></a>
     * **417.3 / 423 — cet arrêt PAIE-T-IL un coût d'activation ?**
     *
     * Le seul prédicat de cette classe qui ne nomme **aucune zone**, et c'est le ⚖️ n°1 de la
     * task-114 (option A, Raulnet 2026-09-14) : deux composantes d'un même coût désignent dans deux
     * zones — le recyclage dans le Trash (417.6, public), la défausse dans la MAIN (423.1.a,
     * privée) —, donc ce que le `stage` peut dire s'arrête à « *un coût d'activation attend* ».
     * **Quelle** zone se dérive de la composante encore impayée du coût **recompilé**
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice}
     * `#la-composante`), et un dixième `case` n'aurait fait que redire ce que le coût dit déjà.
     *
     * **Ce que le prédicat garde** est ce dont les gardes de `Game/` ont besoin : refermer l'arrêt,
     * le compter comme pas du moteur, refuser un répondeur qui n'est pas le siège attendu. Aucune
     * de ces trois questions ne demande de savoir où l'on désigne — c'est le RETRAIT de la zone qui
     * échoue s'il se trompe (`#la-zone-est-le-geste`), et `Game/` ne lit aucun corpus (§7.3).
     */
    public function paysAnActivationCost(): bool
    {
        return $this === self::ActivationCost;
    }

    /**
     * **437.1 — la réponse attendue est-elle une carte du DESSUS du Main Deck ?**
     *
     * Le pendant exact d'`asksForACardInHand()`, et les deux sont **mutuellement exclusifs** : une
     * question porte sur une zone privée et une seule. C'est ce prédicat que
     * {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPredictChoice} consulte avant de
     * décrire un dessus de deck.
     */
    public function asksForACardOnTopOfTheDeck(): bool
    {
        return $this === self::Predict;
    }

    /**
     * **451.1 — la réponse attendue est-elle une LOCATION du Board ?**
     *
     * Le troisième prédicat de zone, et le seul dont la réponse ne soit pas une carte : les deux
     * autres nomment une zone **privée** dont on désigne un occupant (108.7, 108.2.a), celui-ci
     * nomme une **case** de l'aire publique (107.1.d) que rien n'occupe forcément. C'est ce qui
     * décide que {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundLocationChoice} réponde
     * et que les deux autres énumérateurs se taisent — et c'est aussi pourquoi la projection sert
     * son `detail` aux **deux** sièges là où elle masque les leurs.
     */
    public function asksForALocation(): bool
    {
        return $this === self::Location;
    }

    /**
     * **383.3.a.3 — la réponse attendue est-elle un OUI/NON sur un coût ?**
     *
     * Le quatrième prédicat de ce genre, et le seul dont la réponse ne désigne **rien du tout** :
     * les trois autres nomment une zone (privée ou publique) dont on tire une candidate, celui-ci
     * ne fait tirer personne — payer ou renoncer, deux gestes composés (`#deux-reponses-et-pas-de-
     * candidates`). C'est ce qui fait taire les trois énumérateurs et ce qui décide que
     * {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost} réponde.
     */
    public function asksForACost(): bool
    {
        return $this === self::ResolutionCost;
    }

    /** 412.1 — chaque siège désigne un objet qu'il contrôle, en résolution (`#chaque-siege-choisit`). */
    public function asksEachSeatToChoose(): bool
    {
        return $this === self::EachSeatChoice;
    }

    /** 355.14.e — la question est une RÉPARTITION de dégâts entre des cibles figées (`#split`). */
    /** 417.6 — `#dans-son-trash`. */
    public function asksForACardInTrash(): bool
    {
        return $this === self::TrashChoice;
    }

    public function asksForASplit(): bool
    {
        return $this === self::Split;
    }

    /** 751 — le nouveau contrôleur refait les cibles d'un item finalisé (`#nouveaux-choix`). */
    public function asksForNewChoices(): bool
    {
        return $this === self::NewChoices;
    }

    /** 355.11.b — le contrôleur rechoisit un sous-ensemble de ses cibles (`#le-sous-ensemble`). */
    public function asksForASubset(): bool
    {
        return $this === self::Subset;
    }

    /** 417.5.a — le propriétaire ordonne ses runes recyclées (`#lordre-des-runes`). */
    public function asksForARuneOrder(): bool
    {
        return $this === self::RuneOrder;
    }

    /** 832.1.c.2 — le contrôleur montre, ou non, un objet que l'« *[Object]* » admet (`#show-off`). */
    public function asksToShowOff(): bool
    {
        return $this === self::ShowOff;
    }

    /** 762 / 763 — le contrôleur nomme une valeur dans un vocabulaire fermé (`#nommer`). */
    public function asksForAName(): bool
    {
        return $this === self::Naming;
    }
}
