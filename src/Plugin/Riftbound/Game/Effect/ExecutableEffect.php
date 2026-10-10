<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * Les `effectId` que ce moteur sait **exécuter** — un `case` par handler d'`EffectExecutor`, et
 * jamais un par carte.
 *
 * <a id="pas-le-vocabulaire"></a>
 * ## Ce n'est pas le vocabulaire fermé, c'en est la part écrite
 *
 * Le vocabulaire fermé des effets est `Resources/Knowledge/EffectDictionary.json`, et il compte
 * **41** entrées. Cet enum en porte neuf. La différence n'est pas un oubli, c'est la mesure que
 * `riftbound:effects:coverage` publie : chaque `effectId` du dictionnaire est *exécutable* ou
 * *écarté nommément*, et un effet sans handler fait **refuser la carte** plutôt que la résoudre à
 * moitié (`RefusalCode::EffectNotExecutable`).
 *
 * C'est la même discipline que `AwaitingKind::producers()` et que `RefusalCode` : un vocabulaire de
 * ce projet est dérivé de ce que le code fait, jamais annoncé d'avance.
 *
 * <a id="cible"></a>
 * ## `needsTarget()` est recopié du dictionnaire, et un test le vérifie
 *
 * `EffectDictionary.json` porte déjà `targeting.required` par effet, et c'est lui qui fait
 * autorité — mais `Game/` ne lit aucun corpus (`RiftboundActivatedAdds` `#thesis` tient la même
 * frontière). La réponse est donc **recopiée ici** et `ExecutableEffectTest` la confronte au
 * dictionnaire, exactement comme `RefusalCodeTest` confronte l'enum aux sites de `throw` : deux
 * lectures qui doivent s'accorder, et un test qui rougit si elles cessent.
 *
 * La conséquence pratique est la liste des sorts jouables : la 355.8 (choisir une cible) n'a aucun
 * producteur dans cette tranche, donc **un effet qui cible n'est jamais compilé** depuis le corpus.
 * `Exhaust`, `Ready`, `DealDamage` et `Heal` sont donc écrits, testés, et **inatteignables par un
 * sort d'aujourd'hui** — ce que la commande de couverture dit noir sur blanc. Ils existent parce
 * que la task-05 (les morts) et la task-06 (le combat) consomment le suivi des dégâts que
 * `DealDamage` pose, et parce qu'un handler écrit au moment où sa Game Action est écrite est un
 * handler dont personne n'a à retrouver la règle plus tard.
 */
enum ExecutableEffect: string implements CompiledInstruction
{
    /** 414 — « *Drawing a card takes a single card from a zone and adds it to the player's Hand.* » */
    case Draw = 'draw';

    /** 431 — « *taking one or more Runes from the top of a player's Rune Deck and putting them on the board* ». */
    case Channel = 'channel';

    /**
     * <a id="burn"></a>
     * **441 — Burn** : les N cartes du **dessus du Main Deck** partent au Trash (task-79).
     *
     * ```
     * 441.1. Burning is the act of moving cards from the top of a player's Main Deck to their trash.
     * 441.2. This action is formatted as "Burn X."   441.2.a. X is the number of cards to be Burned.
     * 441.4. … If instructed to burn more cards than they have in their main deck, they burn that
     *        many cards, burn out and then burn the rest. See rule 432. Burn Out.
     * ```
     *
     * **Le CINQUIÈME effet de ce vocabulaire à ne nommer aucun objet** après `draw` (414),
     * `channel` (431), `gain_xp` (730.1) et `gain_point` (194.1.c) : ce qui brûle est un **joueur**,
     * donc rien à désigner (355.8) et rien à ignorer si le plateau a bougé. Le nombre EST le
     * paramètre (441.2.a), et il est **obligatoire** — « *Burn* » nu n'existe pas au règlement, à la
     * différence du « *Predict* » de la 437.3.a.
     *
     * <a id="pas-le-burn-out"></a>
     * **À ne pas confondre avec le Burn Out** (432), et le dictionnaire d'effets les sépare depuis
     * le premier jour : celui-ci prend N cartes du dessus, celui-là répare un deck vide. Le second
     * n'est l'effet d'aucune carte — `effect:burn_out` compte **zéro** nœud au corpus — et il n'a
     * donc pas de `case` ici ; il arrive **dans** celui-ci quand la 441.4 le demande
     * ({@see \App\Plugin\Riftbound\Game\Action\Burn} `#la-forme-de-la-pioche`).
     */
    case Burn = 'burn';

    /** 415 — marquer un Game Object du plateau comme « dépensé ». */
    case Exhaust = 'exhaust';

    /** 416 — marquer un Game Object du plateau comme disponible. */
    case Ready = 'ready';

    /** 418 — marquer des dégâts sur une unité. Voir `Damage` pour ce que « marquer » veut dire. */
    case DealDamage = 'deal_damage';

    /** 419 — effacer les dégâts d'une unité. */
    case Heal = 'heal';

    /**
     * 429.1.a.1 — l'**Active Kill** : un texte de carte ordonne d'emmener un permanent au Trash.
     *
     * <a id="actif"></a>
     * **Distinct du Kill passif, qui n'est pas un effet.** La 429.1.a.2 (une unité à Lethal Damage)
     * est constatée par la routine de fin de geste (323.4) et n'a jamais eu besoin d'un handler ;
     * celui-ci est l'autre moitié de la 429.1.a, et les deux partagent une seule implémentation
     * (`Kill` `#deux-appelants`) précisément pour qu'elles ne divergent pas sur l'annonce que la
     * 429.1.a.1.b impose.
     */
    case Kill = 'kill';

    /**
     * 423 — **Discard** : une carte passe de la main directement au Trash, « *without activating or
     * executing its normal rules text* » (423.1).
     *
     * <a id="pas-une-cible"></a>
     * ## Il ne CIBLE pas, et il demande quand même un choix
     *
     * `targeting.required` vaut `false` au dictionnaire, et c'est juste : une carte de main n'est
     * pas un Game Object du Board que la 355.9 rendrait visable — le mot « cible » a un sens précis
     * (355.8) et une défausse n'en emploie aucun. Ce que la 423.1.a demande est autre chose :
     * « *The player who is performing the action chooses which cards to send to their **Trash**, and
     * may use **Private Information** to do so.* »
     *
     * D'où {@see self::choosesFromHand()}, un **second axe** et pas un synonyme de
     * `needsTarget()` : l'un dit « on désigne un objet public à l'étape 2 du Process of Play »,
     * l'autre « on désigne une carte de sa propre main **à la résolution** ». Les confondre ferait
     * poser la question au mauvais moment et devant tout le monde.
     */
    case Discard = 'discard';

    /**
     * **427 — Buff** : poser un compteur de Buff sur une unité, « *if it does not have one
     * already* » (427.1.b).
     *
     * <a id="pas-un-modificateur"></a>
     * ## C'est une Game Action, et pas un `modifier` de la 479.4
     *
     * Un Buff **vaut** +1 Might (703), donc la tentation est de le ranger avec les effets de couche
     * que la tranche 2 a écrits. La règle dit l'inverse, et de trois façons : la 427.2 en fait une
     * **Limited Action** (« *Buffing is a Limited Action* »), la 427.1.b décrit un **geste** — poser
     * un compteur —, et la 704 fait de ce compteur un **Game Object**. Ce que l'exécution laisse
     * derrière elle n'est donc pas un effet à durée mais un objet posé sur l'unité, que la 705
     * retire quand elle quitte le jeu et que la 317.2.c ne regarde pas.
     *
     * La conséquence pratique est celle qui compte : ce `case` est ici parce que `buff` est un
     * `effectId` réel du vocabulaire fermé **et** que sa règle est une Game Action `4xx` — les deux
     * contrats qu'`ExecutableEffectTest` confronte, et que `modifier` ne pouvait tenir ni l'un ni
     * l'autre (`CompiledInstruction` `#pourquoi-deux`).
     *
     * **Il cible** (`targeting.required: true` au dictionnaire, 427.3 : « *Buff [one or more
     * units]* »), et il ne prend **aucun nombre** : « *Buff 2* » n'existe pas — la quantité est
     * portée par la cible, comme pour `Kill`, et la 702.3 borne à un ce qu'une unité peut porter.
     */
    case Buff = 'buff';

    /**
     * **435 — Attach**, la Game Action qui lie deux cartes du Board (task-30, tranche 2).
     *
     * ```
     * 435.2.     Attaching is a Limited Action.
     * 435.2.a.   Players may only Attach cards when directed to by Game Effects.
     * 818.1.b.   Equip has a cost to activate and Attaches the card with Equip to a chosen Unit
     *            when the cost is paid.
     * 818.1.b.1. Equip's choice is a Target.
     * 818.1.c.2. Equip is functionally short for "[Cost]: Attach this gear to a unit you control."
     * ```
     *
     * Les deux contrats d'`ExecutableEffectTest` sont tenus sans discussion : `attach` est un
     * `effectId` réel du vocabulaire fermé (`EffectDictionary.json`, `targeting.required: true`,
     * aucun paramètre) **et** sa règle est une Game Action `4xx`.
     *
     * <a id="deux-selecteurs"></a>
     * ## Le SEUL effet de ce moteur dont la cible ne se lise pas dans `target`
     *
     * Un nœud `attach` porte **deux** sélecteurs, et ils ne disent pas la même chose :
     * `target` désigne la carte **qu'on attache** — `determiner: self` sur les 40 Equipment du
     * corpus, la 818.1.b l'écrivant ainsi (« *Attaches the card with Equip* ») — et `attachTo`
     * désigne le **porteur**, qui est la Target de la 818.1.b.1. C'est donc `attachTo` que la
     * 355.8 met en question, et `targetField()` est ce qui le dit au compilateur.
     *
     * Les confondre aurait deux conséquences opposées et toutes deux fausses : lire `target`
     * demanderait au joueur de désigner le gear qu'il vient d'activer, et **ignorer** `attachTo`
     * attacherait à n'importe quoi — le piège du « structurellement valide, sémantiquement faux »
     * que `docs/CARDAST.md` décrit, dans sa forme la plus coûteuse.
     *
     * **Il ne prend AUCUN nombre** : on attache une carte à une autre, et la 435.1.b.1 traite le
     * cas de plusieurs attachés comme plusieurs attaches, pas comme une quantité.
     */
    case Attach = 'attach';

    /**
     * **436 — Detach**, le geste inverse (task-164, `Angle Shot`) : délier une carte ATTACHÉE de son
     * Top-Most. 436.1.a.1 : détacher une carte qui n'est pas attachée ne fait rien ; 436.4 : elle
     * reste à la Location du Top-Most, et un Gear laissé à un Battlefield sera rappelé au Cleanup
     * (436.4.a, 149.3). Il n'a d'autre forme que celle qui nomme deux objets désignés
     * ({@see EffectStep} `#entre-deux-designes`).
     */
    case Detach = 'detach';

    /**
     * **442 — Empower** : rendre un Game Object du Board *Empowered*, « *if it isn't already* »
     * (442.1.b).
     *
     * ```
     * 442.1.   Empowering is the act of rendering one or more Game Objects Empowered.
     * 442.3.   Empowering is a Limited Action.
     * 442.3.a. Players may only Empower Game Objects when directed to by Game Effects.
     * ```
     *
     * Les deux contrats d'`ExecutableEffectTest` sont tenus sans discussion : `empower` est un
     * `effectId` réel du vocabulaire fermé (`EffectDictionary.json`, `targeting.required: true`,
     * aucun paramètre) **et** sa règle est une Game Action `4xx`.
     *
     * <a id="sa-propre-source"></a>
     * ## Le SEUL effet de ce moteur qui puisse nommer sa propre source (827.1.b.1)
     *
     * ```
     * 827.1.b.1. The source game object is not a target of the Empower ability.
     * ```
     *
     * `needsTarget()` répond `true` — le dictionnaire le dit, et la 442.1 empowere « *one or more
     * Game Objects* » que l'effet peut nommer. Mais la forme du **mot-clef** (827.1.c.1, « *[Cost]:
     * Empower **this*** ») écrit `target: {determiner: self}` sur **64 des 68 nœuds du corpus**, et
     * la règle ci-dessus dit en toutes lettres que ce n'en est pas une cible.
     *
     * D'où {@see self::mayNameItsSource()}, qui n'est **ni** `needsTarget()` **ni** son contraire :
     * l'effet cible bel et bien quand la carte nomme un autre objet, et il ne pose **aucune**
     * question de la 355.8 quand elle se nomme elle-même. C'est le second axe de `Discard`
     * `#pas-une-cible` posé dans l'autre sens — là un effet qui ne cible pas et demande quand même
     * un choix, ici un effet qui cible et n'en demande parfois aucun.
     *
     * **`attach` a le même `target: self` et n'a pas eu besoin de cet axe**, parce qu'il porte un
     * SECOND sélecteur (`attachTo`, `#deux-selecteurs`) : sa cible de la 355.8 se lit ailleurs,
     * donc son `target` est vérifié et jeté par un garde à lui. `empower` n'a qu'un champ, et
     * c'est ce qui oblige à dire — sur le PAS et non sur l'effet — laquelle des deux lectures
     * s'applique ({@see EffectStep::$onSource}).
     *
     * **Il ne prend AUCUN nombre** : « *Empower 2* » n'existe pas, la 442.1.a en faisant un état
     * binaire ; « *Empower two units* » serait un nombre de CIBLES, comme pour `Buff` et `Kill`.
     */
    case Empower = 'empower';

    /**
     * <a id="disempower"></a>
     * **443 — Disempower** (task-195) : retirer le statut Empowered d'un Game Object du Board, la
     * jumelle d'`Empower` (`Disempower` `#la-441-a-lenvers-sauf-sur-un-point`).
     *
     * ```
     * 443.1.a.1. Game effects that instruct a player to Disempower a card that is not currently
     *            Empowered will do nothing.
     * 443.2.a.   Players may only Disempower Game Objects when directed to by Game Effects.
     * ```
     *
     * Sa Game Action existait comme COÛT (357.2, `ActivationCost::Disempower`) ; elle devient un effet
     * pour « *If it's [Empowered], disempower it* » (`Tomb-Raider Barbara`) et « *Disempower a unit
     * that's [Empowered]* » / « *Disempower it at end of turn* » (`Sanction`). Mêmes axes qu'`Empower`
     * — une cible, aucun nombre (443.1, un état binaire) —, et aucun cri : la 443 ne nomme aucun fait.
     */
    case Disempower = 'disempower';

    /**
     * **424 — Stun** : rendre Stunned une Unit du Board, « *if it isn't already* » (424.1.a.1).
     *
     * ```
     * 424.1.   Stunning is the act of selecting one or more Units on the Board and rendering them
     *          Stunned.
     * 424.2.   Stunning is a Limited Action.
     * 424.2.a. Players may only Stun Units when directed to by Game Effects.
     * ```
     *
     * Les deux contrats d'`ExecutableEffectTest` sont tenus sans discussion : `stun` est un
     * `effectId` réel du vocabulaire fermé (`EffectDictionary.json`, `targeting.required: true`,
     * `targetTypes: ["unit"]`, aucun paramètre) **et** sa règle est une Game Action `4xx`.
     *
     * <a id="stun-est-un-choix"></a>
     * ## La 355.5.a en fait un CHOICE, en le nommant
     *
     * ```
     * 355.5.a. This does not include cards that affect one or more Game Objects based on criteria.
     *          Example: "Stun a unit at a battlefield" is a Choice. Example: "Kill all gear" is not
     *          a Choice.
     * ```
     *
     * C'est la seule entrée de ce vocabulaire dont le règlement écrive l'exemple **avec son verbe**,
     * donc `needsTarget()` répond `true` sans qu'aucune lecture ne soit à faire : la désignation
     * passe par le même `RiftboundTargetChoice` que `kill` et la 355.8 s'applique — pas de cible
     * légale, pas de carte offerte (`no_legal_choice`).
     *
     * <a id="stun-ne-nomme-pas-sa-source"></a>
     * ## Il n'est PAS dans `mayNameItsSource()`, et c'est MESURÉ
     *
     * Cinq nœuds `stun` du corpus portent `target: {determiner: self}` — **trois** en
     * `reference.role: event_param`, **deux** en `target_binding` (mesuré sur les 28 nœuds), et
     * **aucun** en `role: self`. Ce sont donc des liaisons de la 359.3.e.14 et des paramètres
     * d'événement, que `boundToStep()` lit ; y ajouter cet effet ferait passer une cible déjà
     * choisie pour la carte qui parle. La règle de `#troisieme-axe` est tenue à la lettre : « *un
     * effet y entre le jour où une carte du corpus est refusée sur son `determiner:self`, jamais
     * avant* ».
     *
     * **Il ne prend AUCUN nombre** : « *Stun 2* » n'existe pas, la 424.1.a en faisant un état
     * binaire ; « *Stun two units* » serait un nombre de CIBLES, comme pour `Buff`, `Kill` et
     * `Empower`.
     */
    case Stun = 'stun';

    /**
     * **430 — Add** : créditer le Rune Pool du contrôleur (430.1), pour la partie du vocabulaire
     * que la 164.2 généralisée laissait sans handler (task-51, tranche 1).
     *
     * ```
     * 430.1.   Adding is the action of putting resources into a player's Rune Pool.
     * 430.2.   Triggered and activated abilities that Add resources resolve as soon as they are
     *          finalized.
     * ```
     *
     * <a id="pas-runes"></a>
     * ## Ce n'est PAS le chemin des runes, et les deux restent séparés
     *
     * `AddAbilities` (`Game/Action/`) reste l'unique implémentation qui crédite un pool — cette
     * Game Action l'appelle plutôt que d'en reposer une seconde. Ce que ce `case` apporte est le
     * chemin **général** : une capacité du corpus compilée par `RiftboundEffectCompiler`, activée
     * ou déclenchée, plutôt que la seule mécanique de la 164.2 (une rune, ou un Gear qui la mime)
     * que `RiftboundActivatedAdds` lisait déjà à part.
     *
     * <a id="formes-sures"></a>
     * ## Ce qui reste refusé PAR SON NOM, et les deux bornes qui sont tombées
     *
     * `RiftboundEffectCompiler::step()` refuse nommément un montant qui n'est pas une constante
     * (`add_resource:amount:chosen`) et un domaine écrit VIDE (`add_resource:power_domain_empty` —
     * une couleur que la grammaire a perdue, à ne pas confondre avec l'absence de couleur).
     *
     * **Les deux autres bornes de la tranche d'origine sont tombées, chacune par sa task** : la
     * ressource FLÉCHÉE (`add_resource:spend_restriction`) par la task-104, qui a donné au pool ses
     * POCHES ({@see \App\Plugin\Riftbound\Game\RunePocket} `#une-poche`), et le Power sans
     * domaine (`add_resource:power_without_domain`) par la task-112, qui a donné au pool sa colonne
     * `universal` (163.2.b, schéma 1.47). Les deux refus disaient la même chose — « ce crédit n'a
     * nulle part où atterrir » — et ni l'un ni l'autre n'était une décision de périmètre.
     *
     * Les capacités dont la restriction porte sur *l'usage de la capacité elle-même*
     * (`useRestriction`) sont lues par `activationRestriction()`, inchangé.
     *
     * **Il ne cible jamais** (430.1 ne parle que d'un Rune Pool, qui n'est pas un objet du Board),
     * et il prend un nombre — celui de la 430.5 (« *Add [2]* » veut dire 2 Energy), donc
     * `takesAmount()`/`needsAmount()` valent `true` comme pour `Draw`. Ce que ce `case` ajoute à
     * `EffectStep` est deux champs de plus, `$resource` et `$domain` (`EffectStep` `#resource`) :
     * le nombre seul ne dit pas *quoi* créditer, à la différence de `Draw` où « combien de cartes »
     * suffit.
     */
    case AddResource = 'add_resource';

    /**
     * **Le *bounce*** — un objet du Board repart dans la main de son **propriétaire** (task-53).
     *
     * <a id="sans-game-action"></a>
     * ## Le SEUL handler de cet enum dont la règle ne soit pas une Game Action 4xx
     *
     * Les douze autres citent un numéro de `408`-`444` ; celui-ci n'en a aucun. Le corpus imprime
     * « *return it to its owner's hand* », `EffectDictionary.json` le nomme `return` et le classe
     * `MOVE_ZONE`, et le règlement **ne définit ce verbe nulle part** — la 456-460 ne couvre que le
     * **Recall**, qui va toujours à la Base et que la 458 déclare ne pas être un Move. Le
     * dictionnaire l'écrit lui-même : « *no dedicated rule section of its own* ».
     *
     * Ce qui est cité à la place est la règle du **fait** : la **124.1**, ce qui arrive à un Game
     * Object qui franchit la frontière du Board — et c'est exactement ce que le geste produit.
     * `ExecutableEffectTest` porte donc l'exception **nommée** plutôt qu'un motif relâché : un
     * quatorzième handler sans Game Action devra se justifier là, et pas se glisser dans un `\d`.
     *
     * **Il CIBLE** (`targeting.required: true` au dictionnaire, 355.10.a donnant en exemple
     * « *Return a unit from your trash to your hand* »), et **il peut nommer sa propre source** —
     * `mayNameItsSource()`, sous la **355.10.d** cette fois et non la 827.1.b.1 : « *programmatically
     * selected … rather than chosen by the spell or ability's controller* », que la 355.10.d.1 borne
     * à « *objects for which no choice is ever possible* ». « *Return me to my owner's hand* » n'en
     * offre aucun.
     *
     * **Il ne prend AUCUN nombre** : le dictionnaire lui donne un paramètre `destination` et pas
     * d'`amount` — « *Return 2* » n'existe pas, et « *return two units* » serait un nombre de
     * CIBLES, comme pour `Kill` et `Buff`.
     */
    case Return = 'return';

    /**
     * **Une carte CHANGE DE ZONE parce qu'une instruction le demande** (108, 124 — task-129).
     *
     * <a id="place-in-zone"></a>
     * ## Le QUATORZIÈME handler sans Game Action, et il englobe le treizième
     *
     * Douze textes du corpus disent le même geste sous deux verbes — « *return a spell from your
     * trash to your hand* », « *put a card from your hand on the top or bottom of your Main
     * Deck* », « *put it in your trash* », « *its owner places it on the top or bottom of their
     * Main Deck* » — et aucun n'est une Game Action numérotée : ce n'est ni un Recycle (417, qui va
     * toujours au FOND et toujours au Main Deck), ni une défausse (423.1, « *from their hand* »),
     * ni un Recall (457, qui va à la Base), ni un Banish (428). Ce qui est cité est donc le **fait**
     * — la **124**, ce qui arrive à un Game Object qui change de zone — et `ExecutableEffectTest`
     * porte l'exception nommée, la stance de `#sans-game-action`.
     *
     * <a id="return-est-une-forme-de-celui-ci"></a>
     * ## `return … from your trash` entre par ICI et non par `Return`
     *
     * {@see self::Return} est le *bounce* : un objet du **Board** qui repart en main (124), donc sa
     * destination est écrite dans la règle et jamais choisie. « *Return a unit from your trash to
     * your hand* » ne bouge aucun objet du Board — c'est une **carte** d'une zone hors Board que la
     * 355.9.a fait désigner, la famille que le règlement illustre mot pour mot (« *"Recycle a unit
     * from your trash" targets a unit card in your trash* »). Le compilateur aiguille donc sur la
     * FORME du nœud plutôt que sur son verbe ({@see \App\Plugin\Riftbound\Service\GameSetup\PlacementShape}
     * `#deux-verbes-un-geste`), et `return:from:trash` cesse d'être un refus.
     *
     * **La destination est un vocabulaire FERMÉ** ({@see PlacementDestination}) porté par le pas
     * ({@see CardPlacement}) et non par ce `case` : un handler par destination aurait appelé
     * {@see \App\Plugin\Riftbound\Game\Action\ZoneTransfer} quatre fois pour un seul geste, et la
     * 124 n'en décrit qu'un (⚖️ n°1 de la task-129, option A).
     *
     * **Il CIBLE** — la 355.9.a range « *a card in a zone other than the Board* » parmi les cibles,
     * et la 355.12 la fait choisir à l'étape 2 avec les autres. **Il ne prend aucun nombre** : le
     * paramètre est la DESTINATION. Son `amount` est FACULTATIF au dictionnaire et **refusé par le
     * compilateur** : aucune carte du corpus ne l'écrit, et un pas qui l'accepterait déplacerait UNE
     * carte en prétendant avoir suivi la carte. **Il ne nomme jamais sa propre source** : aucun texte du corpus
     * n'écrit « *put me* », et l'accepter ferait un pas sans cible là où tous en ont une.
     */
    case PlaceInZone = 'place_in_zone';

    /**
     * **421 / 451 — le Move causé par un EFFET**, c'est-à-dire un objet qui change de Location sur
     * le Board sans que personne n'ait pris de Standard Move (task-53).
     *
     * ```
     * 421.2.   Moving is a Limited Action.
     * 421.2.a. Players may only move Game Objects when instructed to do so by Game Effects or costs.
     * 451.     Spells, Abilities, or other effects may cause a Move to occur.
     * ```
     *
     * Les deux contrats d'`ExecutableEffectTest` sont tenus sans discussion : `move` est un
     * `effectId` réel du vocabulaire fermé (`targeting.required: true`) **et** sa règle est la Game
     * Action **421**, dont la 421.2.a décrit précisément cet appelant-ci.
     *
     * <a id="pas-une-seconde-implementation"></a>
     * ## Il ne réécrit RIEN — c'est `StandardMove` qui bouge la carte
     *
     * `StandardMove::byInstruction()` `#la-meme-machinerie` : Contested (452), le Showdown et le
     * Combat (453-454), le Cleanup (455), les attachés (719.3.a) et le cri `move_completed` sont
     * gratuits parce que les deux causes du Move partagent une seule implémentation. Ce que le
     * handler apporte est la **destination**, et rien d'autre.
     *
     * **Il peut nommer sa propre source** (`mayNameItsSource()`), sous la même 355.10.d que
     * `Return` : « *move me to my base* » ne laisse aucun choix. La forme existe au corpus — 22 des
     * 81 nœuds `move` écrivent `determiner: self`.
     *
     * **Il ne prend AUCUN nombre** : `destination` est son seul paramètre au dictionnaire, et
     * « *move two units* » serait un nombre de cibles.
     */
    case Move = 'move';

    /**
     * **440 — Create** : produire un Game Object qui n'existait pas (task-55).
     *
     * ```
     * 440.1.   Creating is the act of producing a Game Object that previously did not exist in
     *          the game.
     * 440.6.   Creating is a Limited Action.
     * 440.6.a. Players may only Create Game Objects when directed to by Game Effects.
     * ```
     *
     * <a id="pas-un-case-de-plus"></a>
     * ## Le nœud s'appelle `create_token`, l'effet s'appelle `create_object`, et l'alias EXISTAIT
     *
     * `NodeEffect::ALIASES` apparie les deux **depuis l'étape 14.2** — « *`create_token` est le nœud
     * dédié que le parseur produit là où `create_object` est l'entrée du vocabulaire fermé* ». Ce
     * `case` ne décide donc rien : il reprend la traduction que la couche d'index avait déjà écrite,
     * sous la règle qu'elle cite (440.1 + 351.1). C'est ce qui évite les deux issues que ce dépôt
     * refuse — un mot de plus dans `EffectDictionary.json` (un vocabulaire fermé ne s'étend pas pour
     * la commodité d'un moteur), et une troisième `CompiledInstruction` pour un geste qui **est** une
     * Game Action numérotée.
     *
     * <a id="ce-quil-ne-cree-pas"></a>
     * ## Il crée un TOKEN, et le corpus n'en connaît pas d'autre forme
     *
     * `create_object` est le nom **générique** du dictionnaire ; les 101 nœuds du corpus sont tous
     * des `create_token`, et **zéro** carte écrit un `action` / `effectId: create_object` — mesuré,
     * et c'est un écart au docblock de `NodeEffect`, qui en annonçait trois (la grammaire a changé
     * depuis). Le jour où une carte en écrira un, elle passera par ce même `case` : c'est
     * l'appariement qui l'y amènera, pas une branche de plus.
     *
     * **Il ne CIBLE pas** — `targeting.required: false` au dictionnaire, et la 440.2 dit pourquoi :
     * un objet créé va « *directly to the zones in question* », donc il n'y a rien à désigner. C'est
     * la 185.2.a lue à l'endroit : un token « *can be played* », mais le **créer** n'est pas le
     * jouer.
     *
     * **Il ne prend AUCUN nombre** : le dictionnaire lui donne `objectType` et `zone`, jamais un
     * `amount`. « *Play TWO 1 [M] Tentacle unit tokens* » est un nœud `repeat` qui enveloppe UN
     * `create_token` (`RiftboundRecursionProfiler` le dit depuis longtemps), donc deux tokens sont
     * deux exécutions et jamais une quantité.
     *
     * Ce que le pas porte à la place est {@see EffectStep::$token} — l'identité de corpus et l'état
     * d'entrée, les deux seules choses qu'un handler ait besoin de savoir (`CreatedToken`).
     */
    case CreateObject = 'create_object';

    /**
     * <a id="gain-xp"></a>
     * **730.1 — augmenter l'XP marqué sur un JOUEUR.**
     *
     * ```
     * 729.   XP is a resource … 729.2. XP is Public Information.
     * 730.1. To Gain XP, increase the value of XP marked on the Player.
     * ```
     *
     * Le second effet de ce vocabulaire à ne nommer **aucun objet** après `draw` (414) et
     * `channel` (431) : ce qui gagne est le contrôleur de l'item qui résout, donc rien à désigner
     * (355.8) et rien à ignorer si le plateau a bougé.
     *
     * **Sa règle n'est pas une Game Action 4xx**, et c'est le second cas du dossier après `return`
     * (124.1) : la 730 est une règle de **ressource** et le règlement ne lui donne pas de section
     * 4xx. `ExecutableEffectTest` porte l'exception NOMMÉE plutôt qu'un motif relâché.
     */
    case GainXp = 'gain_xp';

    /**
     * <a id="predict"></a>
     * **437.1 — regarder le dessus du Main Deck, et choisir combien y recycler.**
     *
     * ```
     * 437.1.   Predicting a card is the act of looking at a single card from the top of the Main
     *          Deck and choosing whether or not to Recycle it.
     * 437.1.a. … the Predicting player looks at that many cards and Recycles ANY NUMBER of them
     *          before putting the rest back on top of their Main Deck in any order.
     * 437.2.   Predict is a Limited Action.
     * 437.3.a. If omitted, X is presumed to be 1.
     * 437.4.   … as many as possible …
     * ```
     *
     * **Le second effet de ce dossier à SUSPENDRE une résolution** après `discard` (423.1.a), et
     * l'axe est distinct plutôt que partagé (`#quatrieme-axe`) : la zone, le geste de la réponse et
     * le statut de « zéro » diffèrent tous les trois.
     *
     * **Sa règle n'est pas une Game Action 4xx non plus** : la 437.2 en fait une **Limited
     * Action**, troisième cas du dossier après `return` (124.1) et `gain_xp` (730.1), et
     * `ExecutableEffectTest` porte l'exception NOMMÉE.
     */
    case Predict = 'predict';

    /**
     * <a id="gain-point"></a>
     * **194.1.c — augmenter le total de points d'un JOUEUR par un sort ou une capacité.**
     *
     * ```
     * 194.1.c. [Players can gain points via] Spells, Triggered Abilities and Activated Abilities
     *          that instruct them to gain one or more points.
     * 194.4.   Players cannot have less than 0 points.
     * ```
     *
     * <a id="pas-un-score"></a>
     * ## Ce n'est PAS un Score, et le dictionnaire le disait déjà
     *
     * La 469 décrit le **Scoring** — conquérir ou tenir un Battlefield (471) —, c'est-à-dire un fait
     * de plateau dont un point est la conséquence. La 194.1.c décrit l'autre porte : un texte de
     * carte qui **instruit** un joueur de gagner des points, sans qu'aucun Battlefield ne change de
     * main. Le corpus imprime les deux avec le même verbe (« *you score 1 point* »), et l'alias
     * `score` de `EffectDictionary.json` est là pour ça — mais les rejouer par `ScoreHolds` ferait
     * tenir un lieu que personne n'occupe.
     *
     * **Le quatrième effet de ce vocabulaire à ne nommer aucun objet** après `draw` (414),
     * `channel` (431) et `gain_xp` (730.1) : ce qui gagne est un **joueur**, donc rien à désigner
     * (355.8) et rien à ignorer si le plateau a bougé.
     *
     * **Sa règle n'est pas une Game Action 4xx** — quatrième exception nommée du dossier, après
     * `return` (124.1), `gain_xp` (730.1) et `predict` (437.1). Le règlement range le point dans les
     * **Game Concepts** (194) et ne lui donne aucune section 4xx : la 469 nomme le *Score*, pas
     * l'action de gagner un point.
     *
     * <a id="qui-gagne"></a>
     * ## QUI gagne se lit sur `source`, et deux rôles sur quatre sont refusés
     *
     * Le nœud porte un champ `source` que le pas ne transporte pas, donc il est **consommé** à la
     * compilation comme `attachTo`, `resource` ou `toZone` (`RiftboundEffectCompiler`
     * `#qui-gagne-le-point`). Le corpus en écrit quatre formes ; deux disent « le contrôleur » et
     * les deux autres sont refusées **par leur nom**, faute d'un moyen de nommer le joueur.
     */
    case GainPoint = 'gain_point';

    /**
     * <a id="win-game"></a>
     * **195 — « *A player also wins the game if an effect instructs them to do so* »** (`The Grand
     * Plaza`, ogn-293-298, task-159).
     * ```
     * 195.   A player also wins the game if an effect instructs them to do so, or if they are the
     *        only player remaining in the game.
     * 474.   … they Win the Game.
     * ```
     * <a id="par-conclude"></a>
     * ## Une seule façon de gagner
     * L'exécution écrit la fin de partie sur le plateau par le MÊME geste que le Victory Check
     * (`Boardgame::winGame()`, le jumeau de `checkVictoryCondition()`), et c'est `conclude` qui la
     * constate ensuite — le monopole que la transition du workflow garde (`.agent/routing.md`).
     * Aucune écriture de statut n'a lieu ici : une seconde façon de gagner rendrait les mesures
     * incomparables. Comme le point, un JOUEUR gagne : rien à désigner (355.8), et `source` se lit
     * comme celui de `gain_point` (`#qui-gagne`).
     */
    case WinGame = 'win_game';

    /**
     * <a id="reveal"></a>
     * **425 — présenter à TOUS les joueurs des cartes d'une zone qu'ils ne voient pas.**
     *
     * ```
     * 425.1.     Revealing is the act of presenting a card to all players from a zone that one or
     *            more players do not have access to the information of.
     * 425.1.a.2. Cards remain in the zone they are being Revealed from.
     * 425.1.b.   Unless otherwise described, Revealed cards do nothing else beyond become
     *            temporarily known information to all players.
     * 425.2.     Revealing is a Limited Action.
     * 425.3.     This action is formatted as "Reveal cards from [zone]."
     * ```
     *
     * <a id="ne-fait-rien"></a>
     * ## Le seul handler de ce dossier dont la règle dise qu'il ne fait RIEN
     *
     * La 425.1.b est explicite : une carte révélée « *does nothing else beyond become temporarily
     * known information* ». Ce pas ne déplace donc aucune carte (425.1.a.2 — le dessus du Main Deck
     * reste le dessus du Main Deck), ne pose aucun état sur un `CardInstance`, et ne monte **aucune
     * version de schéma** : la 425.1.a.3 fait durer le statut jusqu'à la fin de la résolution, donc
     * il ne survit à aucun pas et rien n'a à le stocker. C'est la stance de `predict` (437.1) mot
     * pour mot — « *rien des cartes regardées n'est stocké* ».
     *
     * **Ce qu'il produit est un CRI**, et c'est tout : `GameEvent::Reveal` `#reveal-releve`, avec le
     * siège et les instances présentées. Un fait qui a lieu s'émet, même sans auditeur exécutable —
     * la doctrine d'`EventProducer`.
     *
     * <a id="le-nombre-est-dans-la-cible"></a>
     * ## Le nombre se lit dans `target.quantity`, comme pour `predict`
     *
     * Le dictionnaire lui donne un paramètre `amount` **obligatoire**, et **aucun** des 33 nœuds du
     * corpus ne le remplit : ils écrivent tous « *reveal the top N cards of your Main Deck* », donc
     * un `target` à `determiner: exactly` dont la `quantity` porte le nombre et dont la `zone` porte
     * la zone. `RiftboundEffectCompiler::revealCount()` `#combien-de-cartes-revelees` lit les deux
     * et refuse toute autre forme en la nommant ; `takesAmount()` et `needsAmount()` continuent de
     * dire ce que le dictionnaire dit, parce que c'est lui qui fait autorité (`#cible`).
     *
     * **Il ne CIBLE pas** (`targeting.required: false`) : « *reveal the top card of your deck* » ne
     * désigne aucun objet du Board, et personne ne choisit lequel — le dessus est le dessus.
     */
    case Reveal = 'reveal';

    /**
     * <a id="counter"></a>
     * **426 — nier l'exécution d'un sort posé sur la Chain** (task-72).
     *
     * ```
     * 426.1.     Countering is the act of negating the execution, activation, or otherwise playing
     *            of a card or ability by a player.
     * 426.1.a.   A card or ability that is Countered does nothing and is cleared from the chain.
     * 426.1.a.1. Cards that are cleared from the chain in this way are placed in the trash.
     * 426.1.b.   A card that is Countered is not considered to have been played for abilities that
     *            trigger on cards being played.
     * 426.1.c.   Countering does not refund any costs paid…
     * ```
     *
     * <a id="la-425-1-b-est-gratuite"></a>
     * ## La 426.1.b est vraie SANS une ligne de code, et c'est ce que la 420.4.a a payé
     *
     * Un sort ne crie plus `card_played` à la pose mais à sa **résolution** (420.4.a,
     * `PlayCard` `#419-4-a`). Un sort contré ne résout pas, donc rien n'a été crié : la 426.1.b est
     * une conséquence de l'endroit où le cri part, jamais une exception à traiter. La 420.4.a.1
     * l'écrit dans ce sens exact — « *If a game effect prevents the resolution of the card—for
     * example, because the card was countered—abilities that trigger on playing cards will not
     * trigger* ».
     *
     * **Il CIBLE, et sur la Chain** (`targeting.required: true` au dictionnaire) : la 355.9.a.2
     * range « spell » sur la Chain et la 355.9.c interdit à la source de se viser elle-même. C'est
     * le seul effet de ce vocabulaire dont la cible ne soit pas un objet du Board, ce que
     * `TargetRequirement::$onChain` porte (`#sur-la-chain`).
     *
     * **Il ne prend AUCUN nombre** : le dictionnaire ne lui donne aucun paramètre, et « *Counter
     * two spells* » n'existe pas — deux sorts seraient deux cibles.
     *
     * <a id="pas-une-capacite"></a>
     * **« *Counter an ability* » n'est PAS écrit**, et le motif est mesuré : les 11 nœuds `counter`
     * du corpus écrivent tous `cardTypeIds: ['spell']`, et les deux qui ajoutent
     * `includesAbilities` sont refusées avant sur ce champ. Une capacité contrée demanderait de
     * désigner un **item** plutôt qu'une carte — son `instanceId` est celui de sa source, qui n'a
     * pas quitté sa zone (377.3.a.1) —, donc aucun identifiant de ce moteur ne sait la nommer.
     */
    case Counter = 'counter';

    /**
     * <a id="play"></a>
     * **420.3 — jouer une carte PENDANT la résolution d'un effet**, ce que la règle appelle une
     * Limited Action.
     *
     * ```
     * 420.3.   Game effects may result in cards being played as part of their resolution.
     * 420.3.a. This treats Play as a Limited Action.
     * 420.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
     *          Limited Play Effect.
     * ```
     *
     * **Le seul handler de ce vocabulaire qui ne soit pas une Game Action du bloc 4xx** : jouer une
     * carte est une Discretionary Action (353) que la 420.3 emprunte, donc la règle citée est la
     * 420.3 et non un numéro de la famille 409-445.
     *
     * **Il ne s'exécute JAMAIS dans la boucle** ({@see EffectExecutor} `#suspendre`) : le geste est
     * un Process of Play entier, que seul {@see \App\Plugin\Riftbound\Game\Play\PlayCard} sait
     * dérouler — et l'y appeler depuis l'exécuteur ferait de deux services collaborateurs un
     * cycle. La boucle s'arrête à ce rang, `PlayCard::executeFrom()` joue, et la résolution reprend
     * au rang suivant. C'est le CINQUIÈME arrêt, et le premier dont la raison ne soit pas une
     * question posée à un joueur.
     *
     * **Borné aux PERMANENTS** (⚖️ n°1 de la task-88) : voir
     * {@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#le-perimetre`.
     */
    case Play = 'play';

    /**
     * <a id="banish"></a>
     * **428 — Banish** : la carte quitte sa zone pour le Bannissement, et ce n'est ni un Kill ni une
     * défausse.
     *
     * ```
     * 428.1.   Banishing is the action of placing a card from any other zone into Banishment.
     * 428.2.a. Banish is not a subset of Kill.
     * 428.2.b. Banish is not a subset of Discard.
     * 428.4.   Banishing is a Limited Action.
     * ```
     *
     * **Le seul handler dont la ZONE D'ORIGINE ne soit pas bornée** : la 429.2.a réserve le Kill au
     * Board, la 423.1.a la défausse à la main, et la 428.1 écrit « *any other zone* » — d'où la
     * **Chain** comme origine possible, celle d'un « *Banish this* » que le sort écrit dans son
     * propre texte ({@see \App\Plugin\Riftbound\Game\Action\Banish} `#depuis-nimporte-ou`).
     */
    case Banish = 'banish';

    /**
     * <a id="replace"></a>
     * **439 — Replace, et son Swap Back** (task-179) : un jeton de Battlefield prend la place d'un
     * lieu sous la MÊME instance (439.1.a), ou rend sa place à la carte qu'il avait remplacée
     * (439.7.b). Le pas porte le jeton dans `token` ; `null` y dit le Swap Back. Le geste est celui
     * de {@see \App\Plugin\Riftbound\Game\Action\Replace}.
     */
    case Replace = 'replace';

    /**
     * <a id="recycle"></a>
     * **417 — placer une carte SOUS son Main Deck**, et le vingt-cinquième mot de ce vocabulaire.
     *
     * ```
     * 417.1. Recycling is the act of placing a card on the bottom of its owner's Main Deck.
     * 417.5. If 2 or more cards are Recycled to the Main Deck simultaneously, they are placed on
     *        the bottom of that deck in a random order.
     * ```
     *
     * <a id="recycle-une-seule-forme"></a>
     * **Il entre pour UNE forme et une seule, et c'est mesuré** : « *Then recycle the rest* »,
     * c'est-à-dire les cartes qu'un `predict` vient de faire regarder et qu'aucun `draw` n'a
     * prises (425.4.a). Toute autre forme garde un refus **par son nom**
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
     * `#regarder-et-prendre`), donc ce `case` n'ouvre la porte à aucune carte hors des huit que la
     * task-99 instruit — ce que la couverture vérifie plutôt que ce docblock ne le promette.
     *
     * **Le geste lui-même existait déjà** ({@see \App\Plugin\Riftbound\Game\Action\Recycle}) :
     * trois sites l'appellent — la prédiction (437.1), le Mulligan (117.3) et le Burn Out
     * (432.2.b). Ce qui manquait était un mot du vocabulaire des EFFETS, donc une façon pour une
     * **carte** de le demander.
     */
    case Recycle = 'recycle';

    /**
     * <a id="gain-control"></a>
     * **189 — le CONTRÔLEUR d'un objet du Board change**, et c'est une écriture sur un champ que
     * l'instance porte depuis le premier jour.
     *
     * ```
     * 189.   Control is the association between a Game Object and the player who has the ability to
     *        use it or make decisions for it.
     * 127.1. The Owner of a card is the player whose deck it started the game in. Ownership never
     *        changes.
     * ```
     *
     * <a id="le-nouveau-controleur-est-lacteur"></a>
     * ## Le nouveau contrôleur est celui qui ACCOMPLIT l'action (412.1)
     *
     * Les trois impressions du corpus le disent de deux façons et une seule lecture les couvre :
     * « *Take control of it* » (`Possession`, `Hostile Takeover`) n'ajoute rien, donc l'acteur est
     * le contrôleur de la résolution ; « *Choose a player. **They** gain control of this* »
     * (`Glowstone`) nomme un joueur DÉSIGNÉ, ce que `performedByChosenSeat()` laisse passer et que
     * `EffectStep::actingSeat()` résout. Le handler reçoit donc le siège déjà tranché et n'a
     * personne à deviner.
     *
     * **Rien d'autre n'est écrit, et c'est tout l'intérêt** : la garnison d'un Battlefield est une
     * liste d'instances dont le camp se lit sur `controllerIndex()` (740.1.a), donc « friendly »,
     * les passives amies, le Contested (190.3.a) et les désignations de Combat (466.2.c.3.a) se
     * RELISENT — aucun schéma ne monte, et aucune de ces lectures n'a une ligne de plus.
     */
    case GainControl = 'gain_control';

    /**
     * <a id="lose-control"></a>
     * **189 / 127.1 — le même verbe à l'envers, et la règle ne laisse qu'une valeur** : le contrôle
     * revient au **PROPRIÉTAIRE**.
     *
     * « *Lose control of that unit … at end of turn* » (`Hostile Takeover`) ne nomme personne à qui
     * rendre, et il n'y a rien à nommer : la 127.1 fait du propriétaire la seule association qu'un
     * changement de contrôle n'a jamais touchée. Stocker un « contrôleur d'origine » pour le rendre
     * aurait donc été un champ de plus disant ce qu'`ownerIndex()` dit déjà — le ⚖️ n°1 de la
     * task-130, option B, refusée pour ça.
     *
     * **Elle ne nomme jamais sa propre source** : la seule impression du corpus vise l'objet qu'un
     * pas antérieur a désigné, donc `mayNameItsSource()` répond `false` — la stance de `Heal` et de
     * `Attach`, un effet n'entrant dans cette liste que le jour où une carte l'écrit.
     */
    case LoseControl = 'lose_control';

    /**
     * <a id="recall"></a>
     * **456-460 — Recall** : le permanent retourne à la Base de son CONTRÔLEUR, et ce n'est pas un
     * Move.
     *
     * ```
     * 457. A Recall is when a Permanent is relocated from anywhere to its Base without it being a
     *      Move.
     * 458. Recalls are not Moves.
     * 460. Recalls do not affect the state of the Permanent being recalled.
     * ```
     *
     * **Le geste existait depuis la task-120** ({@see \App\Plugin\Riftbound\Game\Action\Recall}) :
     * trois sites l'appellent — la 323.6, la 468.1.a.2 et le Replacement de mort de la 370. Ce qui
     * manquait était un mot du vocabulaire des EFFETS, donc une façon pour une **carte** de le
     * demander — exactement la situation de `Recycle` avant la task-99.
     *
     * <a id="lacteur-ne-change-pas-la-base"></a>
     * ## Il accepte un acteur DÉSIGNÉ, et cet acteur ne décide de rien
     *
     * « *They gain control of this and recall it. (Send it to **their** base.)* » (`Glowstone`)
     * nomme le joueur choisi sur les DEUX pas, donc `performedByChosenSeat()` répond `true` ici
     * aussi — sans quoi la carte serait refusée sur `recall.source:player`. Ce que l'acteur change
     * est **rien** : la 457 écrit « *its Base* », c'est-à-dire celle du contrôleur de l'objet, que
     * le `gain_control` du rang précédent vient de rendre égal au joueur désigné. Le parenthésé de
     * la carte décrit donc la conséquence de la 457, il n'ajoute pas une destination.
     */
    case Recall = 'recall';

    /**
     * <a id="un-tour-apres-celui-ci"></a>
     * **735 — « *Take a turn after this one* »** (`Time Warp`, task-150, ⚖️ n°4 option A, schéma 1.61).
     *
     * ```
     * 735. Certain Game Effects will instruct a player to "take a turn after this." These effects
     *      create a temporary Additional Turn owned by that player that is inserted into the turn
     *      queue after the current turn.
     * ```
     *
     * Un JOUEUR et aucun objet : rien à désigner (355.8), aucun nombre (le corpus n'écrit jamais
     * « deux tours » — deux `Time Warp` font deux tours, 738). Le tour est inséré pour le siège qui
     * ACCOMPLIT (412.1), le contrôleur de la résolution, dans la file que `Boardgame` porte
     * (`Boardgame` `#la-file-des-tours`).
     */
    case TakeAdditionalTurn = 'take_additional_turn';

    /**
     * <a id="spend-buff"></a>
     * **702.2.b — « *Spend a buff* »** (task-151, ⚖️ n°6 option A) : retirer le compteur de Buff
     * d'une unité que ce siège contrôle, par `Buff::spend()`.
     *
     * ```
     * 702.2.b.   A player can spend a buff … A player can only spend buffs on units they control.
     * 702.2.b.1. If a player spends a buff from a unit that has none, nothing happens.
     * ```
     *
     * **Il n'existe qu'en COÛT qui désigne** (`CostGatedInstruction::$designates`, 355.12) : « *you
     * may spend a buff to buff me and ready me* » (`Wildclaw Shaman`) désigne l'unité à l'étape 2 et
     * la dépense à l'acceptation. **Une INSTRUCTION nue reste refusée par son nom** à la compilation
     * (`RiftboundEffectCompiler` `#spend-buff-nest-pas-une-instruction`) : la 704.1 fait des buffs
     * des compteurs que rien ne cible, donc le dictionnaire ne donne à l'effet aucune cible
     * (`targeting.required: false`) et un pas nu ne saurait sur QUELLE unité agir.
     *
     * **Ce n'est pas une Game Action du bloc 4xx** : la 702 est une règle de CONCEPT (les buffs), la
     * stance de `gain_point` (194.1.c) et du contrôle (189).
     */
    case SpendBuff = 'spend_buff';

    /**
     * <a id="prevent"></a>
     * **438 — « *Prevent the next 7 damage that would be dealt to it this turn* »** (`Ki Barrier`,
     * task-151, ⚖️ n°4 option A, schéma 1.62) : poser un Prevent Value sur l'unité désignée, pour le
     * tour. Le handler écrit un `ActiveEffect` de sorte `prevent` (`ModifierOperation` `#prevent`),
     * que le site des dégâts consomme ({@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention}).
     * « *All spell and ability damage* » (`Unyielding Spirit`) n'est PAS ce handler : c'est une passive
     * retardée ({@see DelayedInstruction} `#prevenir-une-categorie`).
     */
    case PreventDamage = 'prevent_damage';

    /**
     * **`CompiledInstruction::label()`** — et c'est l'`effectId` lui-même, jamais autre chose.
     *
     * Le nom d'une Game Action est le mot du vocabulaire fermé qui la désigne ; le journal, la
     * couverture et les refus l'imprimaient déjà en lisant `->value` directement, et cette méthode
     * n'a fait que leur donner un nom commun avec l'autre implémentation
     * (`ModifierInstruction` `#pas-un-effet`).
     */
    public function label(): string
    {
        return $this->value;
    }

    /** Le numéro de la Game Action (409-445) que ce handler effectue. */
    public function rule(): string
    {
        return match ($this) {
            self::Draw => '414',
            self::Channel => '431',
            self::Burn => '441',
            self::Exhaust => '415',
            self::Ready => '416',
            self::DealDamage => '418',
            self::Heal => '419',
            self::Kill => '429',
            self::Discard => '423',
            self::Buff => '427',
            self::Attach => '435',
            self::Detach => '436',
            self::Empower => '442',
            self::Disempower => '443',
            self::Stun => '424',
            self::AddResource => '430',
            // 421.2.a — « *only move Game Objects when instructed to do so by Game Effects* ».
            self::Move => '421',
            // Aucune Game Action ne nomme le *bounce* — voir `#sans-game-action`.
            self::Return => '124.1',
            // 124 — « *A Game Object that changes zones … becomes a new object* » : aucune Game
            // Action ne nomme ce geste non plus (`#place-in-zone`).
            self::PlaceInZone => '124',
            // 440.1 — « *the act of producing a Game Object that previously did not exist* ».
            self::CreateObject => '440',
            self::GainXp => '730.1',
            self::Predict => '437.1',
            // 194.1.c — le point se gagne dans les Game Concepts, hors du bloc 4xx (`#gain-point`).
            self::GainPoint => '194.1.c',
            // 195 — gagner par une instruction, hors du bloc 4xx comme le point (`#win-game`).
            self::WinGame => '195',
            self::TakeAdditionalTurn => '735',
            // 425 — la Game Action que ce handler effectue, et son seul geste est un cri.
            self::Reveal => '425',
            self::Counter => '426',
            // 420.3 — une Discretionary Action empruntée par une résolution (`#play`).
            self::Play => '420.3',
            // 428.1 — « *placing a card from any other zone into Banishment* ».
            self::Banish => '428',
            self::Replace => '439',
            // 417.1 — « *placing a card on the bottom of its owner's Main Deck* ».
            self::Recycle => '417',
            // 189 — le contrôle est décrit dans les Game Concepts, hors du bloc 4xx : ce n'est pas
            // une Game Action nommée mais une ASSOCIATION que la règle laisse changer.
            self::GainControl, self::LoseControl => '189',
            // 457 — « *relocated from anywhere to its Base without it being a Move* ».
            self::Recall => '456',
            // 702.2.b — un concept (les buffs), hors du bloc 4xx (`#spend-buff`).
            self::SpendBuff => '702.2.b',
            // 438.1 — « *Preventing damage is the act of reducing the Damage … * ».
            self::PreventDamage => '438',
        };
    }

    /**
     * L'effet demande-t-il une **cible** au sens de la 355.8 ?
     *
     * Voir `#cible` : la réponse fait autorité dans `EffectDictionary.json` et n'est recopiée ici
     * que parce que cette couche ne lit aucun corpus. Un `true` veut dire qu'aucun sort ne peut
     * être compilé sur cet effet tant que `AwaitingKind::Target` n'a pas de producteur.
     */
    public function needsTarget(): bool
    {
        return match ($this) {
            // 423.1.a — une défausse fait choisir, mais pas une CIBLE (`Discard` `#pas-une-cible`) :
            // le dictionnaire dit `targeting.required: false` et `choosesFromHand()` porte l'autre
            // axe.
            // 430.1 — un Rune Pool n'est pas un objet du Board : rien à désigner (`#pas-runes`).
            // 440.2 — un objet créé va « *directly to the zones in question* » : rien à désigner
            // (`#ce-quil-ne-cree-pas`).
            // 730.1 — un joueur, pas un objet : rien à désigner (`#gain-xp`).
            // 437.1 — on regarde le dessus de SON deck : rien à désigner sur le Board (`#predict`).
            // 441.1 — le dessus de SON deck aussi : un joueur brûle, pas un objet (`#burn`).
            self::Draw, self::Channel, self::Discard, self::AddResource, self::CreateObject, self::Burn,
            // 194.1.c — un joueur, pas un objet : rien à désigner (`#gain-point`).
            // 425.3 — « *the top N cards of your Main Deck* » : rien à désigner (`#reveal`).
            // 417 — « *recycle the rest* » ne désigne personne : les cartes sont celles qu'un
            // `predict` a fait regarder, et rien n'est choisi (`#recycle-une-seule-forme`).
            self::GainXp, self::Predict, self::GainPoint, self::Reveal, self::Recycle => false,
            // 195 — un joueur, pas un objet : rien à désigner (`#win-game`).
            self::WinGame => false,
            // 735 — un joueur prend un tour : rien à désigner (`#un-tour-apres-celui-ci`).
            self::TakeAdditionalTurn => false,
            // 704.1 — les buffs sont des compteurs que rien ne cible (`#spend-buff`).
            self::SpendBuff => false,
            // 438.1.b.1 — « *… dealt to a [unit]* » : le dictionnaire dit `targeting.required: true`.
            self::PreventDamage => true,
            // 427.3 — « *Buff [one or more units]* » : le dictionnaire dit `targeting.required:
            // true`, et le compilateur n'accepte que la forme à cible unique (355.9).
            // 818.1.b.1 — « *Equip's choice is a Target.* » La cible d'un `attach` est le PORTEUR
            // et se lit dans `attachTo` (`#deux-selecteurs`), jamais dans `target`.
            // 442.1 — « *Empowering is the act of rendering one or more Game Objects Empowered* » :
            // le dictionnaire dit `targeting.required: true`. La forme du mot-clef nomme sa propre
            // source, ce que `mayNameItsSource()` porte et non ce booléen (`#sa-propre-source`).
            // 355.10.a — « *Return a unit from your trash to your hand* targets a unit card* » ;
            // 451 — un Move d'effet désigne l'objet qu'il déplace. Les deux nomment parfois leur
            // propre source, ce que `mayNameItsSource()` porte et non ce booléen.
            self::Exhaust, self::Ready, self::DealDamage, self::Heal, self::Kill, self::Buff,
            // 355.5.a — « *"Stun a unit at a battlefield" is a Choice* », l'exemple du règlement
            // lui-même (`#stun-est-un-choix`).
            // 355.9.a.2 — la cible d'un `counter` est sur la CHAIN (`#counter`), et c'est bien
            // une cible de la 355.8 : le dictionnaire dit `targeting.required: true`.
            // 355.9.a / 420.3 — « *Play a unit from your trash* » désigne une CARTE dans une zone
            // nommée, et la 355.9.a en donne l'exemple mot pour mot (`TargetZone` `#pourquoi-ici`).
            // La 355.12 la fait choisir à l'étape 2, avec les autres cibles.
            // 428.1 / dictionnaire — « *Banish target card or permanent* » : `targeting.required:
            // true`. La forme `self` (« *Banish this* ») nomme sa propre source, ce que
            // `mayNameItsSource()` porte et non ce booléen.
            // 355.9.a — « *a card in a zone other than the Board* » est une famille de cibles, et
            // la 355.12 la fait choisir à l'étape 2 avec les autres (`#return-est-une-forme-de-celui-ci`).
            self::Attach, self::Detach, self::Empower, self::Disempower, self::Return, self::Move, self::Stun,
            self::Counter,
            // 189 — le dictionnaire dit `targeting.required: true` pour les deux verbes de
            // contrôle : « *Take control of **an enemy unit at a battlefield*** » désigne un objet
            // du Board comme n'importe quelle cible de la 355.8.
            // 457 / dictionnaire — « *Recall a unit* » aussi : `targeting.required: true`. Les
            // formes `self` des deux (« *gain control of **this*** », « *recall **it*** ») nomment
            // leur propre source, ce que `mayNameItsSource()` porte et non ce booléen.
            self::GainControl, self::LoseControl, self::Recall,
            self::Play, self::Banish, self::PlaceInZone, self::Replace => true,
        };
    }

    /**
     * <a id="par-un-autre-siege"></a>
     * **412.1** — cette Game Action peut-elle être accomplie par un joueur DÉSIGNÉ plutôt que par
     * le contrôleur de la résolution ?
     *
     * ```
     * 412.1. Some Game Actions are performed by a player … The player that performs the Game Action
     *        is responsible for it.
     * ```
     *
     * **La liste est MESURÉE et non ouverte** : quatre effets, exactement ceux que le corpus écrit
     * après « *Choose a player. **They** …* » — la défausse (423), le Burn (441), le point (194.1.c,
     * que la 429.1.a.1.b paraphrase en « *gain* ») et le token (440.4, dont le joueur désigné est
     * PROPRIÉTAIRE). Un cinquième s'ajoutera avec la carte qui l'écrit, jamais avant : chaque
     * handler doit avoir été relu pour savoir si son « qui » est bien un paramètre et non le
     * contrôleur en dur.
     *
     * **Ce qu'un `false` produit est un refus NOMMÉ** et jamais un silence : le pas garderait
     * sinon `source` non lu, donc l'action serait accomplie par le contrôleur — c'est-à-dire par
     * quelqu'un que la carte ne nomme pas.
     */
    public function performedByChosenSeat(): bool
    {
        return match ($this) {
            // 425.3.a — « *reveal **your** hand* » : c'est le joueur DÉSIGNÉ qui présente sa main,
            // pas le contrôleur de la résolution. La cinquième, et la seule dont l'action ne
            // change rien au plateau (425.1.b).
            // 189 / 457 — « *Choose a player. **They** gain control of this and recall it* »
            // (`Glowstone`) : les SIXIÈME et SEPTIÈME, et la première paire dont les deux moitiés
            // arrivent ensemble. Les deux handlers ont été relus pour ça — le premier écrit
            // l'acteur en contrôleur (`#le-nouveau-controleur-est-lacteur`), le second n'en fait
            // rien (`#lacteur-ne-change-pas-la-base`), et c'est la règle qui décide de l'écart.
            self::GainControl, self::Recall,
            // 414 (task-183) — « *they discard that card and draw 1* » (`Insightful Investigator`) : la
            // HUITIÈME. `TurnDraw::forSeat()` prend le siège en paramètre, donc le joueur désigné
            // pioche dans SON deck — relu pour ça.
            self::Draw,
            // 417 (task-197) — « *They recycle that card* » (`Decree of Strength`) : la NEUVIÈME. Le recyclage
            // d'une carte désignée la pose sous le Main Deck de son PROPRIÉTAIRE (417.1, `recycleDesignated()`,
            // `recycleTarget()`), qui est le joueur désigné quand la carte vient de sa main ; le reste d'un lot
            // (`recycleTheRest()`) part sous le deck du siège qui accomplit — relu pour ça.
            self::Recycle,
            self::Discard, self::Burn, self::GainPoint, self::CreateObject, self::Reveal => true,
            default => false,
        };
    }

    /**
     * <a id="par-le-siege-du-fait"></a>
     * **412.1 / 412.4 — l'effet peut-il être accompli par le siège qui a produit le FAIT ?**
     *
     * ```
     * 412.1. Game Actions may be the responsibility of up to one player. The player that performs
     *        the Game Action is responsible for it.
     * 412.4. If an ability triggers when "you" do something, it triggers when a Game Action that
     *        you are responsible for occurs.
     * ```
     *
     * **La QUATRIÈME façon de nommer un responsable**, et la seule qui ne soit pas un choix de
     * partie : « *When a player plays a unit here, **they** may pay [1] to [Buff] it* »
     * (`Valley of Idols`), « *… **they** draw 1* » (`The Dreaming Tree`). Le contrôleur d'un
     * Battlefield est qui le TIENT (190.2), et le fait vient d'en face une fois sur deux — le
     * pronom nomme donc un siège que ni le contrôleur ni un rang ne disent
     * ({@see EffectStep} `#le-siege-du-fait-accomplit`).
     *
     * **La liste est FERMÉE et MESURÉE sur ce que le corpus écrit après « *a player … they* »** :
     * la pioche (414.1), le Buff (427) et le Move (421.2.a). Tout autre effet dont le `source`
     * nomme le siège du fait est refusé par son nom — laisser passer ferait agir le contrôleur,
     * c'est-à-dire quelqu'un que la carte ne nomme pas. C'est la discipline de
     * `performedByChosenSeat()` mot pour mot.
     */
    public function performedByPlayerOfEvent(): bool
    {
        return match ($this) {
            self::Draw, self::Buff, self::Move => true,
            // 431 / 194.1.c (task-155) — « *THAT PLAYER channels 1 rune* », « *… gains 1 point* »
            // (`Obelisk of Power`, `The Arena's Greatest`) : le joueur dont la phase commence.
            self::Channel, self::GainPoint => true,
            default => false,
        };
    }

    /**
     * <a id="par-le-proprietaire"></a>
     * **412.1 / 127.1 — l'effet peut-il être accompli par le PROPRIÉTAIRE d'un objet désigné ?**
     *
     * La seconde façon dont le corpus nomme un responsable qui n'est pas le contrôleur, et elle ne
     * ressemble pas à la première : `#par-un-autre-siege` lit un joueur que la 355.9.a a fait
     * DÉSIGNER, celle-ci lit le propriétaire d'un OBJET qu'un pas antérieur a visé — « *Return a
     * friendly unit to its owner's hand. **Its owner** channels 1 rune exhausted* » (`Retreat`).
     *
     * **La liste est MESURÉE et non ouverte** : un seul effet, le `channel` (431), parce que c'est
     * la seule carte du corpus qui l'écrive. Un second s'ajoutera avec la carte qui le demande,
     * jamais avant — chaque handler doit avoir été relu pour savoir si son « qui » est bien un
     * paramètre et non le contrôleur en dur.
     */
    public function performedByOwnerOfTarget(): bool
    {
        // 127.1 — le SECOND, et il arrive comme le paragraphe ci-dessus l'annonçait : « *Choose an
        // enemy unit at a battlefield. **Its owner** places it on the top or bottom of **their**
        // Main Deck* » (`Keeper's Verdict`, unl-204-219). Le handler a été relu pour ça — sa zone
        // d'arrivée était DÉJÀ celle du propriétaire (127.1, {@see
        // \App\Plugin\Riftbound\Game\Action\PlaceInZone} `#le-proprietaire-et-jamais-le-controleur`),
        // donc ce que le `source` ajoute est QUI choisit le dessus ou le dessous (355.3).
        return $this === self::Channel || $this === self::PlaceInZone;
    }

    /**
     * <a id="par-chaque-siege"></a>
     * **412.1 / 303.2.a — l'effet peut-il être accompli par CHAQUE joueur ?**
     *
     * La troisième façon, et la seule dont le rôle soit FIXE : « *When you hold here, **each
     * player** channels 1 rune exhausted* » (`The Papertree`) ne désigne personne, donc rien ne
     * voyage — le pas est exécuté une fois par siège, dans l'ordre du tour.
     *
     * **Même liste mesurée que ci-dessus**, et pour la même raison : `ogn-201-298` et
     * `ven-111-166` écrivent « *each player discards their hand* », et la 423 appliquée à
     * plusieurs sièges reste un chantier à part (`RiftboundEffectCompiler` `#defausse-nue`).
     */
    public function performedByEachSeat(): bool
    {
        // 412.1 / 107 — les trois seuls effets que le corpus fasse accomplir par TOUT LE MONDE :
        // « *each player channels 1 rune* » (`The Papertree`, 431) et « *Each player discards their
        // hand, then draws 4* » (`Invert Timelines`, 423 puis 414), qui en nomme deux d'une phrase.
        // Les trois s'exécutent une fois par siège, dans l'ordre du tour (303.2.a), et aucun des
        // trois ne pose de question — le channel n'en a jamais eu, la pioche non plus (414.1), et
        // la défausse d'une main entière n'en laisse aucune (423.1.a).
        // 430.1 / 190.6.c (task-201) — « *the attacker and defender each [Add] [1]* » (`Threshold of the
        // Gray`) : le Rune Pool de CHAQUE joueur — les deux seuls joueurs d'un Combat en Duel —, aucune
        // question non plus.
        return $this === self::Channel || $this === self::Discard || $this === self::Draw || $this === self::AddResource;
    }

    /**
     * **Le champ du nœud `action` où se lit la cible de la 355.8.**
     *
     * `target` pour les six effets qui n'en ont qu'un, `attachTo` pour l'`attach` (`#deux-selecteurs`).
     * La question est posée à l'EFFET et pas devinée par le compilateur, pour la raison qui met déjà
     * `needsTarget()` ici : la forme d'un nœud est une propriété du vocabulaire fermé, et un
     * compilateur qui essaierait les deux champs à la suite accepterait un artefact où les deux sont
     * remplis — c'est-à-dire deux cibles pour une instruction qui n'en demande qu'une.
     *
     * **Elle n'a de sens que si `needsTarget()` répond `true`**, et rien ne l'appelle autrement :
     * la valeur rendue pour un effet qui ne cible pas est celle du cas commun, jamais un aveu.
     */
    public function targetField(): string
    {
        return match ($this) {
            // 436 — le détaché est la `target`, le Top-Most l'`attachTo` : les deux sont LIÉS
            // (`EffectStep` `#entre-deux-designes`), et le premier est ce qu'on désigne.
            self::Attach => 'attachTo',
            self::Detach, self::Draw, self::Channel, self::Discard, self::Exhaust, self::Ready,
            self::DealDamage, self::Heal, self::Kill, self::Buff, self::Empower, self::Disempower,
            self::AddResource, self::Return, self::Move, self::CreateObject, self::GainXp,
            self::Predict, self::GainPoint, self::WinGame, self::Reveal, self::Counter, self::Stun,
            self::Burn, self::Play, self::Banish, self::Recycle, self::PlaceInZone,
            self::GainControl, self::LoseControl, self::Recall, self::TakeAdditionalTurn,
            self::SpendBuff, self::PreventDamage, self::Replace => 'target',
        };
    }

    /**
     * **423.1.a — l'effet fait-il choisir des cartes dans la MAIN de celui qui l'exécute ?**
     *
     * <a id="second-axe"></a>
     * Le second axe de `#pas-une-cible`, et le seul champ de cette classe qui ne soit pas recopié du
     * dictionnaire : `EffectDictionary.json` ne modélise que le ciblage de la 355, et la 423.1.a
     * décrit une désignation d'une autre nature — dans une zone **privée** (108.7), **pendant** la
     * résolution et non à l'étape 2 du Process of Play.
     *
     * Ce que la réponse `true` déclenche, et c'est la tranche 7b entière : `EffectExecutor`
     * **s'arrête** sur un tel pas et rend son rang, la résolution est suspendue, et
     * `AwaitingKind::Choice` demande. Un `false` de trop ferait défausser une carte que le serveur
     * aurait choisie à la place du joueur — exactement ce que le ⚖️ de la sous-tranche 5.1 refuse.
     */
    public function choosesFromHand(): bool
    {
        return $this === self::Discard;
    }

    /**
     * <a id="quatrieme-axe"></a>
     * **437.1 — l'effet fait-il REGARDER le dessus du Main Deck ?**
     *
     * Le QUATRIÈME axe de cette classe, et le jumeau de `choosesFromHand()` — pas son synonyme.
     * Les deux arrêtent la résolution et ouvrent une `AwaitingKind::Choice` sur une zone privée ;
     * trois choses les séparent, et chacune ferait une faute si on les confondait :
     *
     * | | 423.1.a — la défausse | 437.1 — la prédiction |
     * |---|---|---|
     * | **où** | la main (108.7) | le dessus du Main Deck (108.2.a) |
     * | **le geste** | défausser (423) | recycler (417) |
     * | **zéro** | interdit — la 423.4 impose « *as many as possible* » | **une réponse**, que la 437.1.a écrit (« *any number of them* ») |
     *
     * C'est la troisième raison qui décide : une défausse a toujours au moins une candidate et se
     * referme quand `remaining` tombe à zéro ; une prédiction se referme aussi par un **renoncement
     * explicite** (`predict:{rang}:keep`), le précédent de `basecost:decline:` (383.3.a).
     */
    public function looksAtTheTopOfTheDeck(): bool
    {
        return $this === self::Predict;
    }

    /**
     * **827.1.b.1 — l'effet peut-il nommer sa propre SOURCE au lieu d'une cible ?**
     *
     * <a id="troisieme-axe"></a>
     * Le troisième axe de cette classe, après `needsTarget()` (355.8) et `choosesFromHand()`
     * (423.1.a), et le seul qui ne réponde **pas** pour tout le vocabulaire d'un effet : il dit
     * qu'un nœud de cet effet **a le droit** d'écrire `determiner: self`, pas qu'il le fait. C'est
     * donc le compilateur qui tranche nœud par nœud, et `EffectStep::$onSource` qui porte la
     * réponse jusqu'à l'exécution.
     *
     * ```
     * 827.1.b.1. The source game object is not a target of the Empower ability.
     * ```
     *
     * **La règle GÉNÉRALE est la 355.10.d et non celle-ci** (`ModifierInstruction`
     * `#sa-propre-source`) : la 827.1.b.1 est une clause du mot-clef `[Empower]`, la 355.10.d
     * l'exception qui couvre tous les autres — « *for which no choice is ever possible* ». Cette
     * méthode répond `true` pour cinq effets, et la liste s'allonge par la MESURE : un effet y
     * entre le jour où une carte du corpus est refusée sur son `determiner:self`, jamais avant.
     *
     * `Attach` écrit lui aussi
     * `target: {determiner: self}` sur ses quarante Equipment et n'est **pas** dans ce cas : sa
     * cible de la 355.8 vit dans un second champ (`#deux-selecteurs`), donc son pas en porte une et
     * son `target` est jeté par un garde à lui. Répondre `true` pour lui ferait un pas sans cible
     * là où la 818.1.b.1 en demande une (« *Equip's choice is a **Target*** »).
     */
    public function mayNameItsSource(): bool
    {
        return $this === self::Empower
            // 439.7 (task-179) — « *replace THIS with the battlefield it replaced* » (`Brush`).
            || $this === self::Replace
            // 355.10.d / 355.10.d.1 — « *programmatically selected … rather than chosen* », borné
            // aux objets « *for which no choice is ever possible* ». « Return ME to my owner's
            // hand » et « move ME to my base » n'en offrent aucun (task-53, `Return`
            // `#sans-game-action`). C'est une SECONDE règle sous le même axe, et non la 827.1.b.1
            // étendue : celle-là est une clause du mot-clef `[Empower]`, celle-ci une exception
            // générale de la 355.10.
            || $this === self::Return
            // 385.2 / 355.10.d (task-158) — « *return THIS from your trash to your hand* » (`Super Mega
            // Death Rocket!`) : un `return` depuis une zone hors Board est un `place_in_zone`
            // (`PlacementShape` `#deux-verbes-un-geste`), et « *this* » n'y offre aucun choix non plus.
            || $this === self::PlaceInZone
            || $this === self::Move
            // 355.10.d encore, et c'est la task-56 : « *ready me* » et « *buff me* » n'offrent
            // aucun choix non plus. Ils entrent parce que le corpus les ÉCRIT — 55 nœuds `ready` et
            // 18 nœuds `buff` en `determiner: self` + `reference.role: self` —, pas parce que la
            // règle les distinguerait des autres : la 355.10.d ne nomme aucun effet.
            //
            // **Les autres restent dehors faute d'OCCUPANT, jamais par une borne de règle**, et
            // c'est mesuré : `deal_damage` (2 nœuds), `kill` (3) et `heal` (0) écrivent aussi
            // cette forme, et aucune de leurs cartes n'est refusée là-dessus — elles butent avant.
            // Les ajouter serait la machinerie sans entrée que la task-04 a écrite puis retirée ;
            // le jour où l'une d'elles est refusée sur `determiner:self`, elle s'ajoute ici avec sa
            // mesure.
            || $this === self::Ready
            || $this === self::Buff
            // 204.1.c / 355.10.d (task-212) — « *EXHAUST ME to draw 1* » (`Titanic Shrine`) : le coût de base d'une
            // déclenchée nomme sa source, sans aucun choix possible (`RiftboundEffectCompiler` `#exhaust-me`).
            || $this === self::Exhaust
            // <a id="frapper-sa-propre-source"></a>
            // 355.10.d — **ce jour est arrivé pour `deal_damage` (task-121)**, et le paragraphe
            // ci-dessus décrit exactement la façon dont il entre. « *We deal damage equal to our
            // Mights to each other* » (`Carnivorous Snapvine`, ogn-149-298) frappe la source de la
            // capacité en second, et aucun choix n'y est jamais possible : l'autre moitié du duel
            // est la cible désignée, celle-ci est celle qui parle. La 355.10.d.1 mot pour mot.
            //
            // **Mesuré le 2026-09-15 : 2 nœuds, 2 cartes** — `Carnivorous Snapvine`, que la
            // task-121 rend exécutable, et `unl-019-219`, qui bute plus loin sur son `detach`.
            // Le compte n'a pas bougé depuis la task-56 ; ce qui a bougé est que la première de ces
            // deux cartes est désormais refusée LÀ, et plus avant.
            || $this === self::DealDamage
            // 816.1.b — et celui-ci entre pour la raison INVERSE des quatre précédents : son
            // occupant n'est pas un nœud du corpus mais **le règlement lui-même**. « *kill this* »
            // est le texte que la 816.1.b donne à `[Temporary]`, donc la capacité que
            // `RiftboundEffectCompiler::compileKeywordAbility()` synthétise n'a aucune autre forme
            // possible. Le paragraphe ci-dessus annonçait « *le jour où l'une d'elles est refusée
            // sur `determiner:self`, elle s'ajoute ici avec sa mesure* » : celle-ci s'ajoute sans
            // qu'aucune carte ne le demande, parce qu'une RÈGLE l'écrit.
            //
            // Les dix nœuds `kill:determiner:self` du corpus en profitent-ils ? **Non**, et c'est
            // mesuré : ils butent tous plus tôt, exactement comme avant (`#mesure-de-la-task-56`).
            || $this === self::Kill
            // 355.10.d — « *you may pay [Fury] to play me* » (`Flame Chompers`, ogn-006-298) ne
            // laisse aucun choix de carte : la seule qu'on puisse jouer est celle qui parle. Sa
            // ZONE se lit sur l'instance au moment de l'exécution, ce qui est ce que la 354 écrit
            // (« *from its current zone* ») et pourquoi l'artefact n'en nomme aucune.
            || $this === self::Play
            // 355.10.d — « *Banish this* » (`Arcane Shift`, sfd-200-221) n'offre aucun choix : la
            // seule carte qu'on puisse bannir est celle qui parle. Trois nœuds du corpus l'écrivent,
            // et c'est un OCCUPANT et non une extension de principe — la stance de `Ready` et de
            // `Buff` ci-dessus.
            || $this === self::Banish
            // 355.10.d — « *Disempower this, [Exhaust]: Choose a player. They gain control of
            // **this** and recall **it*** » (`Glowstone`, ven-133-166) : la seule carte qu'on
            // puisse prendre et renvoyer est celle qui parle, donc aucun choix n'y est jamais
            // possible. Deux OCCUPANTS mesurés — un nœud chacun —, la stance de `Banish`.
            || $this === self::GainControl
            || $this === self::Recall
            // 417.1.a / 355.10.d (task-213) — « *then recycle ME if I was played from face down* » (`Elnuk
            // Herd`) : la seule carte qu'on puisse recycler est celle qui parle. Un OCCUPANT, la stance de `Banish`.
            || $this === self::Recycle;
    }

    /**
     * <a id="cinquieme-axe"></a>
     * **355.9.a.2 — la cible de cet effet est-elle sur la CHAIN plutôt que sur le Board ?**
     *
     * Le CINQUIÈME axe de cette classe, après `needsTarget()` (355.8), `choosesFromHand()`
     * (423.1.a), `mayNameItsSource()` (355.10.d) et `looksAtTheTopOfTheDeck()` (437.1). Il répond
     * `true` pour un seul effet, et pour une raison de règle : la 355.9.a range les cibles en
     * familles, et « *a spell or ability on the chain* » en est une que les cinq champs de
     * `TargetRequirement` ne savaient pas nommer.
     *
     * **Il ne se lit pas sur le TYPE de la cible**, alors que le nœud écrit `cardTypeIds:
     * ['spell']` : un `deal_damage` visant « *a spell* » n'existe pas, mais s'il existait il
     * viserait la carte et non l'item. C'est l'EFFET qui dit où chercher, la stance de
     * `targetField()` et de `mayNameItsSource()`.
     */
    public function targetsTheChain(): bool
    {
        return $this === self::Counter;
    }

    /**
     * L'effet accepte-t-il un nombre ?
     *
     * Recopié du paramètre `amount` du dictionnaire, même contrat que `needsTarget()` (`#cible`) :
     * `Exhaust` et `Ready` marquent un statut et n'ont aucun paramètre, les quatre autres portent
     * un nombre.
     */
    public function takesAmount(): bool
    {
        return match ($this) {
            // 429.6 — « *Kill [one or more permanents]* » : la quantité est portée par la CIBLE
            // (« kill a unit », « kill all gear »), jamais par un paramètre de l'action.
            // 427.1.b / 702.3 — un Buff n'a pas de quantité : on en pose UN, ou aucun. « *Buff two
            // friendly units* » (427.3) est un nombre de CIBLES, pas un paramètre de l'action.
            // 435.1.b.1 — plusieurs attachés sont plusieurs attaches, jamais une quantité.
            // 442.1.a — un état BINAIRE : « *Empower 2* » n'existe pas, et « *Empower two units* »
            // serait un nombre de cibles (`#sa-propre-source`).
            // Le dictionnaire ne leur donne qu'un paramètre `destination` : « *Return 2* » et
            // « *Move 2* » n'existent pas, et deux objets déplacés sont deux CIBLES.
            // 424.1.a — un état BINAIRE, comme Empowered : « *Stun 2* » n'existe pas.
            self::Exhaust, self::Ready, self::Kill, self::Buff, self::Attach, self::Detach, self::Empower,
            // 443.1 — Disempowered n'a pas plus de nombre qu'Empowered.
            self::Disempower,
            // 426.3 — « *Counter [a card or ability on the chain]* » : aucun paramètre au
            // dictionnaire, et deux sorts contrés seraient deux CIBLES.
            // 420.3 — « *Play 2 units* » n'existe pas : deux cartes jouées seraient deux CIBLES,
            // et le corpus n'en écrit aucune.
            // 428.5 — « *one or more* » : la quantité est portée par la CIBLE (« banish a unit »),
            // jamais par un paramètre de l'action, exactement comme la 429.6 pour le Kill.
            // 189 / 457 — le dictionnaire ne donne de paramètre à aucun des trois : deux objets
            // pris ou renvoyés sont deux CIBLES, jamais une quantité.
            self::GainControl, self::LoseControl, self::Recall,
            self::Return, self::Move, self::Stun, self::Counter,
            // 735 — « *take a turn* » n'a pas de quantité : deux tours sont deux instructions (738).
            self::Play, self::Banish, self::TakeAdditionalTurn, self::Replace => false,
            // 195 — gagner n'a pas de quantité (`#win-game`).
            self::WinGame => false,
            // 702.2.b — le dictionnaire donne un `amount` facultatif (« *spend buffs* »).
            // 438.1.b.1.a — « *The X is referred to as the Prevent Value* » : le nombre EST le paramètre.
            self::SpendBuff, self::PreventDamage => true,
            // 440 / 359.3.f.4 (task-170) — le dictionnaire lui donne un `amount` FACULTATIF (« *one or
            // more game objects* ») : un N LU au plateau (« *a token for each Equipment you control* »,
            // `RiftboundEffectCompiler` `#des-tokens-comptes`). Un N imprimé reste un `repeat` déroulé
            // autour d'UN nœud (`#ce-quil-ne-cree-pas`) ; `needsAmount()` reste faux (un).
            self::CreateObject => true,
            // 423.5 — « *This action is formatted as "Discard X."* » : le nombre EST le paramètre.
            // 430.5 — « *Add [2]* » veut dire 2 Energy : le nombre est le montant crédité.
            // 823.1.c.1 / 730.1 — « *gains X XP* » : le nombre EST le paramètre.
            // 437.3.a — « *Predict X* » : le nombre EST le paramètre, et 1 quand il est omis.
            self::Draw, self::Channel, self::DealDamage, self::Heal, self::Discard,
            // 194.1.c — « *gain one or more points* » : le nombre EST le paramètre.
            // 441.2.a — « *X is the number of cards to be Burned* » : le nombre EST le paramètre.
            self::AddResource, self::GainXp, self::Predict, self::GainPoint, self::Reveal,
            // 417 — le nombre est celui que le `predict` a fait regarder, et le pas le porte
            // (`#recycle-une-seule-forme`).
            // 124 — le dictionnaire donne à `place_in_zone` un paramètre `amount` FACULTATIF
            // (« *put 2 cards* »), donc il existe. **Le compilateur le refuse quand même par son
            // nom** tant qu'aucun lecteur ne sait déplacer N cartes désignées
            // ({@see \App\Plugin\Riftbound\Service\GameSetup\PlacementShape}) : ce qui compte ici
            // est de dire ce que le dictionnaire dit, pas ce que le moteur exécute.
            self::Burn, self::Recycle, self::PlaceInZone => true,
        };
    }

    /**
     * Le nombre est-il **obligatoire** ?
     *
     * `Heal` est le seul à l'avoir optionnel, et l'absence y a un sens que le règlement donne :
     * la 419.1 fait du Heal l'effacement des dégâts, sans quantité — « Heal a unit » les efface
     * tous, « Heal 2 » en efface deux. Un `null` est donc une instruction, pas une donnée manquante.
     */
    public function needsAmount(): bool
    {
        return match ($this) {
            self::Draw, self::Channel, self::DealDamage, self::Discard, self::AddResource,
            // 425.3 — le dictionnaire l'exige, et le corpus l'écrit dans la CIBLE
            // (`#le-nombre-est-dans-la-cible`).
            // 441.2 — « *Burn X* » : le règlement n'écrit aucun défaut, donc un `burn` sans
            // montant est un artefact incomplet et non une instruction (`#burn`).
            // 417 — « *recycle the rest* » : le nombre est celui que le `predict` a fait regarder,
            // et le pas le porte (`#recycle-une-seule-forme`).
            self::GainXp, self::GainPoint, self::Reveal, self::Burn, self::Recycle => true,
            // 437.3.a — « *If omitted, X is presumed to be 1* » : le nombre est FACULTATIF, et
            // c'est le seul effet du vocabulaire dont la règle écrive le défaut. Le lire par
            // `amount()` seul refuserait les vingt-deux nœuds du corpus qui l'omettent
            // (`RiftboundEffectCompiler` `#combien-de-cartes`).
            self::Predict => false,
            self::WinGame => false,
            self::Exhaust, self::Ready, self::Heal, self::Kill, self::Buff, self::Attach, self::Detach,
            self::Empower, self::Disempower, self::Return, self::Move, self::CreateObject, self::Stun,
            self::GainControl, self::LoseControl, self::Recall,
            self::Counter, self::Play, self::Banish, self::PlaceInZone,
            // 735 — aucun nombre (`#un-tour-apres-celui-ci`).
            self::TakeAdditionalTurn, self::SpendBuff, self::Replace => false,
            // 438.1.b.1.a — le dictionnaire l'exige : un Prevent sans valeur n'absorbe rien.
            self::PreventDamage => true,
        };
    }

    /**
     * L'effet, ou `null` si ce moteur n'a pas de handler pour cet identifiant.
     *
     * `tryFrom()` sous un autre nom, et il porte le sens : « pas de handler » est une réponse
     * normale que la couverture compte, pas une erreur à lever.
     */
    public static function handlerFor(string $effectId): ?self
    {
        return self::tryFrom($effectId);
    }
}
