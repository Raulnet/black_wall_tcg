<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Pourquoi une règle a refusé — **le nom du refus, à côté du numéro qui le fonde**.
 *
 * <a id="lexique"></a>
 * ## Le lexique, écrit une fois
 *
 * Ce fichier porte aussi le vocabulaire que le moteur, l'API, les tests et les journaux
 * emploient, parce qu'il est le premier vocabulaire **fermé** que le chantier « workflow de
 * partie » ajoute et qu'il faut bien que les quatre termes vivent quelque part sous `Game/`.
 * Quatre mots que rien n'autorise à confondre, et chacun a déjà été confondu au moins une fois :
 *
 * | Terme | Ce que c'est | Ce que ce n'est pas |
 * |---|---|---|
 * | **Command** | l'intention d'un joueur transmise au moteur — `{seq, actionId}` sur `POST /action`, ou un pas de Mulligan. Terme **logiciel**, aucun numéro de règle. | « une action », dans du code moteur neuf |
 * | **Game Action** | la catégorie de la règle 408 : Discretionary (410.1) ou Limited. Terme **de règle**. | une notion HTTP |
 * | **Action** | un **keyword** imprimé sur une carte (801, 806) : la permission de jouer pendant les Showdowns. | un usage logiciel générique |
 * | **Reaction** | le keyword de la 813 : Action, plus le droit de jouer en Closed State. | « la réponse du serveur » |
 *
 * **Les routes et les champs existants ne sont pas renommés** — `/action`, `actionId`,
 * `legalActions` restent. Le churn coûterait plus que l'ambiguïté qu'il corrige, et
 * `legalActions` désigne bel et bien des Game Actions. Le lexique gouverne le code **neuf** :
 * une classe, un test ou une ligne de journal écrits à partir de maintenant.
 *
 * <a id="codes"></a>
 * ## Pourquoi un code en plus du message et du numéro
 *
 * Un refus portait jusqu'ici une phrase et un `rule`, et il manquait la troisième chose : un
 * **identifiant stable**. La phrase bouge (elle cite l'action, le siège, la carte), donc un test
 * qui s'y accroche casse au premier reformulage ; le numéro de règle, lui, ne discrimine pas —
 * la 415.1 refuse aussi bien « déjà épuisée » que « déjà prête », et la 107.1.c est levée de deux
 * endroits différents. Le code est ce qui manque pour qu'un écran distingue deux refus sans lire
 * une phrase, et pour qu'un journal se compte par motif.
 *
 * **Dérivé, jamais inventé d'avance.** Les valeurs ci-dessous sont exactement les refus que le
 * code lève **aujourd'hui** — même discipline que `AwaitingKind::producers()`, que les
 * dictionnaires fermés du pipeline CardAst et que `resources/deck-baseline/` : un vocabulaire de
 * ce projet est mesuré sur l'existant ou n'existe pas. Un code qu'aucun `throw` n'utilise serait
 * une promesse d'API que rien ne tient, et `RefusalCodeTest` le refuse dans les deux sens : pas
 * de site sans code, pas de code sans site. Chaque tranche suivante du chantier ajoute les siens
 * **au moment où elle crée le refus**, dans le même commit.
 *
 * <a id="un-code-retire"></a>
 * **ET UN CODE A ÉTÉ RETIRÉ POUR LA PREMIÈRE FOIS LE 2026-08-25 (task-37)** — la même discipline
 * lue dans l'autre sens, et c'est ce qui la rend vérifiable. `ListenerEventUnemitted` (144 / 453)
 * refusait le Standard Move d'une unité dont la capacité écoutait son propre Move, faute d'un
 * émetteur pour `move_completed` ; l'émetteur existe (`GameEvent::MoveCompleted` `#le-cas-2`), donc
 * son unique site (`RiftboundMoveAction::assertMovable()`) est parti et le code avec lui.
 *
 * Son docblock disait « *jusqu'au jour où l'émetteur existe, et ce jour-là c'est la **carte** qui
 * redevient refusée* ». **La prédiction était à moitié juste, et la mesure l'a corrigée** : c'est
 * vrai des cartes dont l'effet ne compile pas, et faux de `Traveling Merchant` (ogn-185-298) — son
 * « *discard 1, then draw 1* » compile en entier depuis la tranche 7b de la task-19 et la tranche 2
 * de la task-23, donc elle devient jouable **et** mobile. Un émetteur ne referme une carte que si
 * son effet la retient par ailleurs.
 *
 * **Un code n'est pas un numéro de règle, et ne le remplace pas.** Le code dit *ce qui* n'allait
 * pas, le `rule` dit *qui* l'a refusé — d'où deux cas qui partagent un code en citant deux règles
 * (`AddedResourcesSpent` vaut pour la 429.1 et la 164.2.b, `NotYourSeat` pour la 117 et la
 * 316.5.b). Fusionner les deux champs perdrait l'un ou l'autre.
 *
 * Le Core, lui, ne connaît pas cet enum : `SessionActionRefusedException::$code` est une chaîne
 * **opaque**, exactement comme `$rule` — un second jeu nommera ses refus autrement, et un enum
 * côté Core devrait énumérer le vocabulaire de tous les jeux (`.agent/database.md`).
 */
enum RefusalCode: string
{
    /**
     * 117.1 / 316.5.a — l'identifiant posté ne figure pas dans l'énumération des actions ouvertes.
     *
     * Un seul code pour les deux sites, parce que c'est une seule question : l'appartenance à une
     * liste que le moteur a construite. `RiftboundMulliganActions::decisionFor()` la pose pour la
     * 117.1, `RiftboundTurnActions::assertLegal()` pour la Main Phase — et aucune des deux ne
     * revalide la règle, ce qui en produirait une seconde implémentation.
     */
    case ActionNotOffered = 'action_not_offered';

    /**
     * 429.1 / 164.2.b — l'annulation est refusée : ce que la carte avait ajouté a été dépensé.
     *
     * La borne des deux annulations d'interface d'`AddAbilities` (voir son docblock `#undo`) :
     * une ressource dépensée a produit des conséquences ailleurs, et reprendre le geste
     * fabriquerait de la ressource. Le `rule` distingue l'Energy de la 429.1 du Power de la
     * 164.2.b ; le motif est le même.
     */
    case AddedResourcesSpent = 'added_resources_spent';

    /**
     * **356.2.b / 805.2** — le coût additionnel déclaré n'est pas un coût que cette carte offre.
     *
     * <a id="pas-cost-not-payable"></a>
     * **Un code neuf plutôt que `CostNotPayable`**, et la distinction est celle que `#codes` impose :
     * le code dit *ce qui* n'allait pas. « Ce pool ne couvre pas » envoie préparer une rune ; « cette
     * carte n'a pas ce coût-là » ne s'ouvrira jamais, quel que soit le pool. Les confondre ferait
     * attendre un tour qui ne changera rien — la faute exacte que la couche d'`unplayable`
     * (`UnplayableLayer` `#ordre`) existe pour éviter.
     *
     * Il n'est atteignable qu'en contournant l'offre, comme les trois `IllegalLocation` du Process
     * of Play : la liste n'énumère la forme accélérée que pour une carte qui l'imprime
     * (`PlayCard::assertDeclaredCosts()` `#offerts`).
     */
    case AdditionalCostNotOffered = 'additional_cost_not_offered';

    /** 429.2 — la carte désignée ne porte aucune capacité `[Add]` à activer. */
    case CardAddsNothing = 'card_adds_nothing';

    /** 415.1 — la carte est déjà épuisée, donc un coût d'épuisement ne peut pas être payé avec. */
    case CardAlreadyExhausted = 'card_already_exhausted';

    /**
     * **827.1.c.1 / 441.1.b** — la source est déjà Empowered, donc son `[Empower]` ne peut pas être
     * activé.
     *
     * <a id="un-etat-et-pas-une-regle"></a>
     * **Le troisième « déjà » de cet enum**, après `CardAlreadyExhausted` et `CardAlreadyReadied`,
     * et c'est la même raison qui lui donne un code à lui : la 415.1 fonde ces deux-là et ne les
     * confond pas, parce que ce qu'un joueur doit lire est l'**état** de l'objet et non le numéro
     * qui l'interdit. « Cette capacité a une condition d'usage » serait générique et ne dirait
     * laquelle qu'au prix d'une phrase, alors que le client **imprime l'identifiant** sans le
     * traduire.
     *
     * **Distinct de `NotDuringShowdown` et de `NotYourSeat`**, qui refusent le **moment** d'une
     * activation (381, 145.2) : ceux-là s'ouvrent au pas suivant ou au tour suivant, celui-ci ne
     * s'ouvre jamais tant que rien ne Disempower — le règlement en a une action (442) qu'aucun
     * handler n'écrit. Les confondre enverrait attendre un tour qui ne changera rien, exactement ce
     * que `CostNotRepresentable` évite déjà côté `UnplayableReason`.
     */
    case CardAlreadyEmpowered = 'card_already_empowered';

    /** 415.1 — la carte est déjà prête, donc il n'y a rien à remettre en place (415.1.b). */
    case CardAlreadyReadied = 'card_already_readied';

    /**
     * 107.1.c — ce siège ne contrôle aucune carte de cet identifiant sur le plateau.
     *
     * Levé de deux endroits qui vérifient la même chose contre deux sources : `AddAbilities`
     * contre le plateau, `RiftboundApplySessionAction` contre la vue qui a construit la liste
     * d'actions. Le jour où les deux cessent d'être d'accord, c'est le même refus.
     */
    case CardNotOnBoard = 'card_not_on_board';

    /**
     * 305 — une Chain existe, donc la phase ne peut pas se terminer.
     *
     * La 305 conditionne la fin d'une phase à « *when there are no items on the Chain* », et la
     * 331.1.a/309.1.a disent la même chose pour tout le reste : en Closed State, par défaut, rien
     * ne se joue hors Reaction. C'est le refus qui distingue « je ne fais rien de plus » de « je
     * ferme une fenêtre que l'adversaire n'a pas encore eue ».
     */
    case ChainNotEmpty = 'chain_not_empty';

    /**
     * 358.2 — le paiement proposé ne couvre pas le Total Cost de la carte.
     *
     * **Il double l'énumération plutôt que de la remplacer**, et c'est la même stance que partout
     * ailleurs : `legalActions` n'offre « jouer X » que si un paiement existe (444, `PaymentSolver`
     * `#payable`), et le moteur revérifie derrière — mais il vérifie autre chose. La liste répond
     * « ce coût était payable au moment où je l'ai construite » ; ce refus répond « ce paiement-ci
     * couvre ce coût-ci », ce qu'un client en retard d'un pas rate.
     *
     * **Une SECONDE règle depuis la task-52 — la 444.1**, et c'est le même « ce qui n'allait pas »
     * : le Rune Pool ne porte pas ce que le geste promettait. `PlayCard::payOptionalBaseCost()`
     * (383.3.a) le pose quand un contrôleur accepte un coût optionnel que son pool ne couvre pas —
     * un geste que l'offre n'énumère que couvert ({@see
     * \App\Plugin\Riftbound\Service\GameSetup\PendingOptionalCost} `#couvert-nest-pas-paye`),
     * donc y arriver est un contournement de la liste. Deux règles derrière un même code, ce que
     * `#codes` prévoit explicitement.
     */
    case CostNotPayable = 'cost_not_payable';

    /**
     * 340.1 / 359.3.d — ce moteur ne sait pas exécuter tous les effets de cette carte, donc elle
     * n'est pas jouable.
     *
     * <a id="tout-ou-rien"></a>
     * **Refuser en amont plutôt que résoudre à moitié.** La 340.1 dit « *execute its game effects
     * in their entirety* » et la 359.3.d « *from top to bottom of the rules text* » : une carte
     * dont la moitié du texte s'exécute n'est pas une approximation acceptable, c'est un état de
     * jeu faux que rien ne signale. Le refus est donc porté **avant** que la carte quitte la main —
     * elle n'est pas offerte par `legalActions`, et le poster quand même donne ce code.
     *
     * C'est la contrepartie runtime de la discipline `SILENT_DISCARD` du pipeline CardAst : ce qui
     * est perdu est nommé et compté (`riftbound:effects:coverage`), jamais absorbé en silence. La
     * différence avec `UnknownAbilityVerb`, qui refuse un **verbe** que le vocabulaire ne connaît
     * pas, est que celui-ci refuse un verbe parfaitement connu dont ce moteur n'a pas encore écrit
     * le handler — ou une **structure** (une condition, un choix, une cible) qu'aucun `EffectStep`
     * ne sait porter.
     */
    case EffectNotExecutable = 'effect_not_executable';

    /**
     * 355.2.a — cette Location n'est pas valide pour l'unité qu'on joue.
     *
     * Une Location valide est la Base du contrôleur ou un Battlefield qu'il contrôle ; rien n'en
     * contrôle dans ce moteur, donc c'est le refus de toute Location autre que la Base.
     */
    case IllegalLocation = 'illegal_location';

    /**
     * 312.1 — ce siège ne détient pas Priority, donc il ne peut pas la passer.
     *
     * « *The singular exclusive right to take Discretionary Actions* » : le refus couvre les deux
     * façons de ne pas l'avoir — personne ne l'a (312.1.b, pendant qu'un item est en cours de
     * finalisation) ou c'est l'adversaire qui l'a. Une seule question, donc un seul code ; le
     * message dit lequel des deux.
     *
     * **Distinct de `NotYourSeat`**, qui répond d'une phase (316.5.b) ou d'un Mulligan (117) :
     * Priority se déplace *pendant* une phase et revient à l'adversaire sur la Chain, si bien
     * qu'un siège peut être refusé ici en étant parfaitement chez lui.
     */
    case NoPriority = 'no_priority';

    /**
     * 303 / 305 — rien n'attend un joueur : une tâche imposée attend le moteur, ou la partie est
     * finie.
     *
     * C'est le refus qui dit à un client en retard d'un pas d'appeler `POST /advance` plutôt que
     * `POST /action`. L'accepter sans effet serait moins honnête que de le nommer.
     */
    case NobodyIsAwaited = 'nobody_is_awaited';

    /**
     * 355.8 — une instruction de cette carte n'a **aucune cible légale**, donc la carte ne peut pas
     * être posée sur la Chain.
     *
     * ```
     * 355.8. In order to put a spell or ability on the chain, valid choices must be made for all
     *        targets.
     * ```
     *
     * **Distinct de `EffectNotExecutable`**, et les deux se lisent différemment pour le joueur :
     * celui-là dit « ce moteur ne comprend pas cette carte » et ne changera pas d'avis dans la
     * partie, celui-ci dit « il n'y a rien à viser **maintenant** » et s'ouvre dès qu'une unité
     * arrive sur le plateau. Les confondre ferait croire à une limite du logiciel là où c'est
     * l'état du plateau qui refuse.
     *
     * **Distinct d'`ActionNotOffered` aussi** : l'énumération n'offre déjà pas la carte
     * (`RiftboundTargetChoice` `#aucune`), donc ce code ne s'écrit que pour qui contourne la liste
     * — et il doit alors citer la règle qui refuse vraiment, pas l'absence d'un bouton.
     */
    case NoLegalTarget = 'no_legal_target';

    /**
     * **812.1.c** — la capacité `[Legion]` n'est pas Active : son contrôleur n'a Finalized aucune
     * AUTRE carte ce tour-ci (task-144). Distinct de `CardAlreadyEmpowered`, qui ne s'ouvre jamais
     * de lui-même : celui-ci s'ouvre en jouant une carte.
     */
    case NoOtherCardFinalized = 'no_other_card_finalized';

    /**
     * **377.2.b** — « *Use this ability only while I'm at a battlefield* » : la source n'est à aucun
     * Battlefield (task-148, `ActivationRestriction::AtABattlefield`).
     */
    case SourceNotAtABattlefield = 'source_not_at_a_battlefield';

    /**
     * **377.2.b** — « *Use only once per turn* » : cette capacité a déjà été utilisée ce tour-ci
     * (task-165, `ActivationRestriction::OncePerTurn`).
     */
    case AbilityAlreadyUsedThisTurn = 'ability_already_used_this_turn';

    /**
     * 338.1.a.2 — une Chain existe, et cette carte n'a pas `[Reaction]` (813).
     *
     * **Distinct de `ChainNotEmpty`**, qui refuse de *terminer une phase* pendant qu'un item est en
     * cours (305). Celui-ci refuse d'en *commencer un second* : la 331.1.a interdit par défaut de
     * jouer quoi que ce soit en Closed State, et la 338.1.a.2 nomme la seule exception. Il est
     * atteignable dès cette tranche parce que le plateau reste Closed pendant qu'un paiement attend
     * sa réponse (444).
     */
    case NotAReaction = 'not_a_reaction';

    /**
     * **145.2 / 151.2** — un Showdown est en cours, et une capacité activée ne s'y utilise pas.
     *
     * ```
     * 145.2. The Activated Ability of Units may be executed at any time during the controlling
     *        player's Main Phase during an Open State, and not during a Showdown.
     * 151.2. [le même, mot pour mot, pour les Gear]
     * ```
     *
     * <a id="pourquoi-un-code-de-plus"></a>
     * **Aucun des codes voisins ne dit ça**, et c'est ce qui le fait exister plutôt que de
     * réemployer l'un d'eux :
     *
     * | Code voisin | Ce qu'il refuse | Pourquoi il ne convient pas |
     * |---|---|---|
     * | `NotAReaction` | une **Chain** existe (338.1.a.2) | un Showdown **Open** n'a pas de Chain |
     * | `WrongTurnPosition` | le tour n'est pas à la bonne position (303) | on est bien en Main Phase |
     * | `NotYourSeat` | c'est le tour d'un autre (381) | c'est bien son tour |
     *
     * **La 381 seule ne suffisait pas**, et c'est tout l'objet de ce code : elle borne l'activation
     * à un **Open State**, or la 310 fait du « Showdown Open » un Open State — donc elle laisserait
     * passer ce que ces deux règles-ci refusent. Deux règles derrière un code, comme
     * `NotYourSeat` en a déjà deux : ce qui n'allait pas est le même des deux côtés.
     *
     * Ce qu'il **ne** refuse **pas** est le mot-clef : une capacité `[Reaction]` échappe aux trois
     * bornes de la 381 (338.1.a, 347.1), et c'est le paramètre d'`assertActivationTiming()` qui la
     * laisse passer avant d'arriver ici.
     */
    case NotDuringShowdown = 'not_during_showdown';

    /**
     * **419.1.a** — la carte qu'on veut jouer n'est **ni** dans la main de ce siège **ni** dans sa
     * Champion Zone.
     *
     * ```
     * 419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion
     *          zone.
     * ```
     *
     * <a id="deux-zones"></a>
     * **Le nom est plus étroit que ce qu'il refuse, et il le reste** (sous-tranche 5.1.4 de la
     * task-19). Il disait « la main » parce que la main était la seule origine que ce moteur eût,
     * et son docblock renvoyait la seconde à « un chantier nommé » ; ce chantier est fait, la 354
     * a cédé la citation à la 419.1.a, et la valeur `not_in_hand` **n'a pas bougé** — c'est un
     * vocabulaire fermé, miroité par la table `REFUSALS` d'`api.js`, et la renommer coûterait un
     * identifiant de plus pour le même refus. La phrase du client, elle, nomme bien les deux zones.
     *
     * Ce qu'il **ne** refuse **pas** est ce que le « *By default* » de la règle laisse à un texte
     * de carte : le Trash, qui a désormais son propre code ({@see self::NotPlayableFromTrash}), et
     * la Facedown Zone d'une carte `[Hidden]` (811.1.d), qui reste un chantier nommé de
     * `.agent/roadmap.md` avec ses restrictions propres.
     */
    case NotInHand = 'not_in_hand';

    /**
     * **419.1.a / 829.1.b — cette carte est au Trash, et rien n'autorise à l'en jouer.**
     *
     * <a id="pas-le-meme-refus"></a>
     * Un code à lui plutôt qu'un `not_in_hand` de plus, parce que les deux ne demandent pas le même
     * travail au joueur : « *elle n'est nulle part où tu peux jouer* » est définitif, « *elle est au
     * Trash* » s'ouvre dès qu'un `[Flow]` (829) ou un effet le permet — et c'est la seule zone dont
     * le contenu soit de l'Information Publique (108.2.d), donc la seule où un joueur puisse voir la
     * carte qu'il ne peut pas jouer.
     *
     * Il n'est **pas atteignable depuis l'offre** : celle-ci n'énumère au Trash que ce qu'un texte
     * autorise, donc ce refus est le filet de qui contourne la liste — la stance
     * d'`assertSatisfiable` mot pour mot, « une liste peut être contournée, une règle non ».
     */
    case NotPlayableFromTrash = 'not_playable_from_trash';

    /**
     * 117 / 316.5.b — le siège qui poste n'est pas celui qu'on attend.
     *
     * Le refus inter-sièges, et il vit dans le moteur et non dans la vue : `legalActions` vide
     * bien la liste pour qui n'est pas attendu, mais un client n'a pas besoin de la lire pour
     * poster un identifiant. Deux règles le fondent selon le moment — la 117 fait décider chaque
     * joueur pour lui-même, la 316.5.b donne la Main Phase au seul Turn Player.
     */
    case NotYourSeat = 'not_your_seat';

    /**
     * 358.5 — il n'y a **pas d'item Pending de ce siège dont l'acte de jeu puisse être défait**.
     *
     * ```
     * 444.2.a. If the instruction to Pay resources is part of paying costs for a card or ability,
     *          choosing not to pay those resources will cause the act of playing the card or
     *          ability to be undone.
     * 358.5.   If any of the above checks fail, the actions taken in this process are undone and
     *          the action is cancelled.
     * ```
     *
     * **Un seul code pour trois façons de se tromper**, et c'est la phrase ci-dessus qui les
     * couvre toutes les trois : la Chain ne porte aucun item Pending, celui qu'elle porte est
     * **Finalized** — le Process of Play est fini, il n'y a plus rien à défaire —, ou il appartient
     * à quelqu'un d'autre (337.1). Les distinguer donnerait trois codes pour une seule réponse
     * d'écran, alors que `RefusalCode` `#codes` réserve la distinction au `rule`.
     *
     * **Il n'est atteignable que par qui contourne la liste** : la reprise est offerte sous
     * l'attente `pay`, sur l'item que la 337.1 désigne et sur lui seul, donc l'appartenance
     * (`ActionNotOffered`) refuse d'abord tout ce qu'un écran pourrait poster.
     */
    case NothingToWithdraw = 'nothing_to_withdraw';

    /** 416.1.b — la rune n'est plus là où on l'avait recyclée : rien ne peut être repris. */
    case RecycledRuneMoved = 'recycled_rune_moved';

    /**
     * 164.2.b.1 — le corpus ne dit pas le Domaine de cette rune, donc son Power n'a pas de couleur.
     *
     * Refuser est la seule réponse honnête : en inventer un ferait payer un coût dans une couleur
     * que la carte n'a pas.
     */
    case RuneDomainUnknown = 'rune_domain_unknown';

    /** 416.1 — seule une rune recyclée **inutilisée** dans cette Main Phase peut être reprise. */
    case RuneNotFloating = 'rune_not_floating';

    /**
     * 117 — un siège CPU incapable de décider : ni comportement, ni deck.
     *
     * La partie reste en attente plutôt que de décider mal (`RiftboundCpuMulligan`) : une partie
     * mesurée dont personne ne peut nommer la stratégie ne mesure rien.
     */
    case SeatCannotDecide = 'seat_cannot_decide';

    /** 110 — la partie n'a aucun état sur lequel agir : son Setup Process n'a rien écrit. */
    case SessionHasNoState = 'session_has_no_state';

    /**
     * **702.2.b.2** — « *A player can only spend buffs on units they control.* »
     *
     * <a id="pourquoi-un-refus"></a>
     * Le seul refus que la 702 pose, et il n'a **aucun jumeau du côté du Buff** : la 426.2.a laisse
     * un Game Effect buffer n'importe quelle unité (`Buff` `#qui-buffe`), là où la 702.2.b.2 borne
     * la dépense au contrôleur (189). Deux gestes sur le même compteur, deux règles opposées — les
     * uniformiser ferait dépenser le compteur d'en face.
     *
     * **Il est distinct de `NotYourSeat`**, qui répond à « ce n'est pas ton tour de parler »
     * (117, 316.5.b) : ici le siège **est** celui qu'on attend, c'est l'**objet** qui n'est pas à
     * lui. Les confondre enverrait un joueur attendre un tour qui ne changera rien.
     *
     * **Et il n'est PAS l'issue de la 702.2.b.1** — une unité sans compteur ne refuse rien, elle ne
     * fait rien (`CardInstance::spendBuff()` `#le-miroir`). Un refus là serait une exception sur
     * une instruction que la 359.3.e.6 dit d'ignorer.
     */
    case UnitNotControlled = 'unit_not_controlled';

    /**
     * 316.5.a — l'identifiant est bien formé mais son verbe n'est pas quelque chose qu'une carte
     * sur le plateau sache faire.
     *
     * Le garde-fou entre l'énumération et l'exécution : il ne se déclenche que si les deux
     * cessent d'être d'accord, et il vaut mieux qu'il soit bruyant.
     */
    case UnknownAbilityVerb = 'unknown_ability_verb';

    /**
     * 303 — le tour n'est pas à la position que la tâche demandée suppose.
     *
     * « Les phases d'un tour sont rigides » : l'appelant a lu un état, écrit un snapshot et il est
     * revenu, et le plateau qu'il rend n'est peut-être plus celui qu'il regardait. C'est la
     * différence entre une requête périmée et une Channel Phase jouée deux fois.
     */
    case WrongTurnPosition = 'wrong_turn_position';
}
