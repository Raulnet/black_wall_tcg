<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Ce qui arrive dans une partie et qu'une capacité pourrait écouter** (§50, 382) — le vocabulaire
 * fermé des événements que les pas de ce moteur **produisent réellement**.
 *
 * <a id="deux-emetteurs"></a>
 * ## Vingt-cinq émetteurs, et deux lecteurs
 *
 * **Le compte de ce titre avait DÉRIVÉ, et il est corrigé le 2026-08-25 (task-37) plutôt que
 * recopié** : il disait « sept » alors que l'enum en portait **huit** depuis la task-30, qui a
 * ajouté `attach` sans relire la phrase. Le compte se fait en une ligne (`grep -c '^    case '`),
 * et personne ne l'avait faite — la même leçon que `#vacuite` demande pour les affirmations de
 * vacuité vaut donc aussi pour les dénombrements. Il a valu **onze** le 2026-08-26 (task-40,
 * tranche 1), les deux désignations de Combat de la 466.2.c.3 ayant rejoint la liste, **treize**
 * le même jour (tranche 2) avec `combat_won` (468.3) et `conquered` (471.1), et **quatorze** le
 * 2026-08-27 (task-41, tranche 1) avec `became_empowered` (442.2.a).
 *
 * **Et il avait DÉRIVÉ une seconde fois** — corrigé le 2026-09-05 (task-70) en refaisant la ligne
 * plutôt qu'en incrémentant : les tasks 53, 57, 60 et 64 avaient ajouté leurs `case` sans relire la
 * phrase.
 *
 * **⚠️ ET LA CORRECTION ELLE-MÊME ÉTAIT FAUSSE D'UN**, ce que la task-72 a trouvé en refaisant la
 * ligne le lendemain : `grep -c '^    case '` rendait **vingt-trois** *après* `unit_stunned` et non
 * avant, donc le titre annonçait vingt-quatre émetteurs pour vingt-trois `case`. `reveal` (425,
 * `#reveal-releve`) fait le vingt-quatrième, et le titre redevient vrai par accident — ce qui est
 * exactement la façon dont un compte recopié se répare mal. La leçon se répète une troisième fois :
 * **le compte n'est pas une donnée à recopier, c'est une ligne à refaire.**
 *
 * **Refaite le 2026-09-06 (task-79)** : `grep -c '^    case '` rend **vingt-cinq**, `burn` (441,
 * `#burn-releve`) étant le vingt-cinquième.
 *
 * Chaque valeur a un **producteur réel** — c'est la condition d'entrée dans cet enum, pas une
 * ambition : `PlayCard::begin()` émet `card_played` (353/420.1), `ScoreHolds` émet un `held` par
 * battlefield tenu (471.2), le `Cleanup` émet un `permanent_killed` par unité qui meurt (808.1.d.2,
 * 429), `Discard` émet un `card_discarded` par carte qui quitte une main (423.1), `Buff` émet un
 * `unit_buffed` par compteur **réellement posé** (427.1.b, `UnitBuffed` `#pas-si-deja`) **et un
 * `buff_spent` par compteur réellement retiré** (702.2.b, `BuffSpent` `#pas-si-nu`), et le
 * `Cleanup` — une seconde fois, à sa dernière passe — émet un `became_mighty` par Might qui
 * franchit 5 vers le haut (709, `BecameMighty` `#premier-detecteur-de-transition`), `Attach` émet
 * un `attach` par carte réellement attachée (435, `Attached` `#pas-si-deja-attache`), et
 * `StandardMove` émet un `move_completed` par unité qui a fini de bouger (455, `MoveCompleted`
 * `#avant-le-cleanup`), et le `Cleanup` — une **troisième** fois, à sa sous-étape 323.2 — émet un
 * `gains_attacker_designation` ou un `gains_defender_designation` par unité qui gagne un marqueur
 * qu'elle n'avait pas (466.2.c.3, `GainsAttackerDesignation`
 * `#la-transition-est-la-premiere-fois`), et `CombatProcess` émet un `combat_won` par Combat qui a
 * un vainqueur (468.3, `CombatWon` `#la-466-3-a-se-calcule`) et un `conquered` par Battlefield
 * conquis (471.1, `Conquered` `#le-final-point-conquiert-quand-meme`), et `Empower` émet un
 * `became_empowered` par statut **réellement posé** (442.1.c, `BecameEmpowered`
 * `#pas-si-deja-empowered`). Ils partent
 * dans la file transitoire de `Boardgame` (`#transitoire`), que `RiftboundTriggerDetector` draine à
 * la fin de chaque pas.
 *
 * **`became_mighty` n'est pas de la même nature que les autres, et il faut le lire une fois** :
 * un geste crie ce qu'il fait, ce détecteur-là crie ce qu'il **constate**. C'est le seul émetteur
 * dont le fait ne suive aucune ligne de code qui le produise — il suit une comparaison, ce que la
 * 709 demande en toutes lettres.
 *
 * **Les deux désignations sont à mi-chemin, et c'est nommé plutôt que rangé de force** : le geste
 * existe (la 323.2 pose le marqueur) mais le cri suit sa **transition** et non son appel, parce que
 * la 383.4.e demande « *for the first time* » et que la sous-étape repose à chaque passe. C'est le
 * même partage qu'`UnitBuffed` `#pas-si-deja` : le cri suit ce qui a réellement changé.
 *
 * **Un producteur réel n'est pas une instruction du corpus qui l'atteint**, et deux valeurs le
 * montrent : `unit_buffed` est crié par un handler qu'aucune carte ne compile
 * (`.agent/mesures.md#buff-sans-carte`), et `buff_spent` par une Game Action dont le premier
 * appelant sera le coût de la 357.2 (`Buff` `#hors-effectexecutor`). La condition d'entrée porte
 * sur le **moteur**, jamais sur le corpus — c'est `riftbound:effects:coverage` qui mesure l'autre
 * moitié, et le refus d'une carte qui écouterait est ce que `UnemittedEvent` empêche.
 *
 * L'autre lecteur pose une question différente, et à la compilation : `RiftboundEffectCompiler`
 * demande « cette capacité écoute-t-elle quelque chose que ce moteur **crie** ? ». Sinon, il pose
 * aussitôt la seconde moitié de la question — « quelle action ferait arriver ce fait ? » — et c'est
 * `UnemittedEvent` qui y répond. Un `conquered` se produit et personne ne le crie : la carte est
 * refusée en le disant plutôt qu'acceptée avec une capacité qui ne partirait **jamais**, en
 * silence. C'est le pire comportement possible, et c'est celui que ces deux vocabulaires empêchent.
 *
 * **Ajouter un `case` sans son émetteur rendrait donc des cartes jouables et muettes** : le contrat
 * de cet enum est qu'une valeur qui y figure est une valeur que quelque chose produit.
 *
 * <a id="complement"></a>
 * **`UnemittedEvent` est son complément exact, et les deux sont disjoints** (`UnemittedEventTest`).
 * Déplacer un identifiant d'un enum à l'autre est ce que fait une tranche d'émetteurs : le jour où
 * quelque chose crie `move_completed`, il entre ici et sort de là-bas, et les cartes que son
 * inertie rendait jouables redeviennent refusées si leur effet ne compile pas.
 *
 * **Trois valeurs sont maintenant dans ce cas, et la troisième a des OREILLES** : `became_empowered`
 * est crié par un geste qu'aucune carte du corpus n'atteint (`Empower` `#pas-encore-atteinte`), et
 * pourtant **dix** cartes l'écoutent (828.1.d, `BecameEmpowered` `#dix-oreilles`). C'est la
 * situation inverse de `buff_spent` — là un cri sans écoutante, ici des écoutantes sans cri
 * atteignable — et les deux moitiés se referment à la même tranche 2.
 *
 * <a id="deux"></a>
 * ## Pourquoi quatorze valeurs, et lesquelles
 *
 * `EventDictionary.json` en compte **48**, et les artefacts CardAst en emploient **34** sur 581
 * capacités déclenchées. Les quatorze ci-dessous sont celles dont le **fait** se produit déjà à un
 * endroit nommé du moteur : jouer une carte (`PlayCard::begin()`, 353), tenir un battlefield
 * (`ScoreHolds`, 471.2), mourir (`Cleanup`, 323.4), défausser (`Discard`, 423.1), Buffer et
 * dépenser un Buff (`Buff`, 427 / 702.2.b), franchir 5 de Might (`Cleanup::observeMight()`, 709),
 * attacher (`Attach`, 435), **finir un Move** (`StandardMove`, 455), **gagner une désignation de
 * Combat** (`Cleanup::assignCombatDesignations()`, 466.2.c.3), **gagner un Combat**
 * (`CombatProcess::resolveCombat()`, 468.3), **conquérir** (`CombatProcess::conquer()`, 471.1) et
 * **devenir Empowered** (`Empower::perform()`, 442.1). Les 20 autres attendent toutes quelque chose
 * de nommé — `might_changed` (710) attendrait un cri à chaque delta et non à un seuil,
 * `combat_ended` (468.7) et `combat_opened` (467) attendent leur premier auditeur exécutable.
 *
 * **Le partage 14 / 20 se vérifie sur les artefacts** et non sur cette phrase :
 * `UnemittedEventTest` compte les identifiants que le corpus écoute et exige qu'ils se
 * répartissent sans reste entre les deux enums.
 *
 * <a id="internes"></a>
 * **Ces événements sont internes, et le restent** : consommés dans le pas qui les produit, jamais
 * sérialisés, jamais exposés. `docs/getdesign.md` §12.12 interdit d'écrire un `events[]` à côté de
 * la suite des snapshots, qui *est* déjà le flux d'une partie — un événement est le moyen qu'a le
 * moteur de se parler à lui-même, pas un fait de la partie. Ce qu'un pas laisse derrière lui, c'est
 * l'item de Chain que le déclenchement a posé ; `BoardgameSerializationTest` vérifie que la file,
 * elle, n'atteint aucun snapshot.
 */
enum GameEvent: string
{
    /**
     * 353 / 420 — un joueur **joue une carte**, c'est-à-dire la pose sur la Chain.
     *
     * L'événement le plus écouté du corpus (205 déclenchements sur 581), et celui dont le fait se
     * produit à chaque partie depuis la task-04 tranche 1.
     *
     * **Le fait a lieu à la RÉSOLUTION, et non à la pose** (420.4.a, task-72) : « *the act of
     * playing the card has been completed by the resolution of the card* », et la 420.4.a.1 le dit
     * dans l'autre sens — un sort **contré** (426) ne crie jamais celui-ci. Un permanent résout dès
     * sa finalisation (337.2), donc pour lui le cri part à la pose et les deux moments coïncident
     * ({@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#419-4-a`).
     *
     * **Ce n'est donc PAS le fait que la 812.1.c compte** — elle demande une carte *Finalized*, ce
     * qu'un sort contré a bel et bien été : voir {@see self::CardFinalized}.
     */
    case CardPlayed = 'card_played';

    /**
     * 329.3 — une **CARTE** vient d'être Finalized : son item a passé la 358 (Check Legality) et
     * cessé d'être Pending, que son effet ait lieu ou non.
     *
     * <a id="finalisee-nest-pas-resolue"></a>
     * ## Pourquoi il existe à côté de `card_played`, qui a l'air de dire la même chose
     *
     * ```
     * 812.1.c. As long as a card different than the one with the Legion ability has been Finalized
     *          by you on the same turn then the Dependent Ability is Active on the card with Legion.
     * ```
     *
     * `[Legion]` (812) compte une carte **Finalized**, pas une carte résolue, et les deux divergent
     * sur exactement un cas : un sort **contré** (426.1) est finalisé, quitte la Chain sans
     * résoudre et ne crie **jamais** `card_played` (420.4.a.1) — il compte pourtant pour la 812.1.c.
     * Lire le registre du tour sur `card_played` aurait donc éteint une Legion que la règle
     * déclare Active, sans erreur et sans trace.
     *
     * **Un cri par CARTE et par acte de finalisation**, jamais par cible : `GameEvent::Chosen` part
     * du même site (`#un-cri-par-cible`) et ne pouvait pas servir — une carte sans cible n'en crie
     * aucun, et une carte à trois cibles en crierait trois.
     *
     * **Une CAPACITÉ n'en crie aucun** : la 812.1.c dit « *a card* », et un item `Ability` n'en est
     * pas une (401) — la source ne quitte même pas sa zone (377.3.a.1).
     *
     * **Un SEUL site crie** : {@see \App\Plugin\Riftbound\Game\Chain\ChainProcess::finalize()},
     * le seul endroit du moteur où la 329.3 a lieu.
     *
     * ⚠️ **Aucune carte du corpus ne l'écoute**, mesuré sur les 1 180 artefacts : il n'entre donc
     * dans aucun déclencheur et n'est lu que par le registre du tour (383.1.b), pour la 812.1.c.
     * C'est la raison pour laquelle il ne porte **aucune charge utile** — ce qu'un lecteur en
     * demande est « qui, quand », pas ce qui a été payé.
     */
    case CardFinalized = 'card_finalized';

    /**
     * 471.2 — un joueur **Hold** un battlefield qu'il contrôlait au début de son tour.
     *
     * La seule des deux façons de Scorer que ce moteur atteigne (le Conquer de la 471.1 demande le
     * combat), et elle a une propriété rare : elle se produit **toute seule, chaque tour**, sans
     * que personne joue quoi que ce soit.
     */
    case Held = 'held';

    /**
     * 429 / 323.4 — un **permanent est tué** et part au Trash.
     *
     * Le troisième émetteur du moteur, et le premier qui ne soit ni un geste de joueur ni une tâche
     * du tour : c'est le **Cleanup** qui le produit (`Cleanup::deathTriggers()`), à sa sous-étape
     * 808.1.d.2, et il le produit **avant** que la carte ne bouge — ce que la 808.1.d.2 exige mot pour
     * mot (« *The trigger will be added to the chain as a Pending Item **before** the card … is
     * moved to the trash* »).
     *
     * <a id="look-back"></a>
     * **Le seul événement qui regarde en arrière.** Quand le détecteur le lit, à la fin du pas, la
     * carte est déjà au Trash : elle n'est plus dans une zone qui écoute. La 808.1.d.3 prévoit
     * exactement ça — « *Before the card is moved to the Trash, note its location, its attributes,
     * and any other details related to the effect of its triggered ability to process the trigger
     * after it has been Finalized* » — et c'est `looksBack()` qui porte la note.
     */
    case PermanentKilled = 'permanent_killed';

    /**
     * 423.1 — une carte passe **de la main directement au Trash**, « *without activating or
     * executing its normal rules text* ».
     *
     * Le quatrième émetteur du moteur, et le premier dont la règle dit **explicitement quand
     * annoncer** : 423.1.b — « *"When I am discarded" abilities or other Triggered Abilities that
     * trigger on discarding are executed **after** discarding has occurred* ».
     *
     * <a id="apres-et-pas-avant"></a>
     * **C'est l'inverse exact du Kill**, et il faut le lire une fois pour ne pas uniformiser les
     * deux : la 808.1.d.2 fait annoncer une mort **avant** de déplacer la carte (`Kill`
     * `#annoncer-avant`), la 423.1.b fait annoncer une défausse **après**. Deux règles, deux
     * moments, et `Discard::fromHand()` suit celle qui la concerne.
     *
     * **Il ne regarde donc PAS en arrière** (`looksBack()` rend `false`), et ce n'est pas une
     * économie : la capacité d'une carte défaussée était active dans la **main**, qui n'est pas une
     * zone qui écoute (383.2.c.1, `RiftboundTriggerDetector` `#ou`). Il n'y a rien à rattraper —
     * une carte morte, elle, avait sa capacité active sur le Board à l'instant du fait, ce que la
     * 808.1.d.3 demande justement de noter.
     */
    case CardDiscarded = 'card_discarded';

    /**
     * 427 — un **compteur de Buff est posé** sur une Unit, et elle en devient Buffée (702.2.a).
     *
     * Le cinquième émetteur du moteur, et le premier dont le fait **ne se produit pas à chaque
     * fois qu'on le demande** :
     *
     * ```
     * 427.1.c. Units with Buff Counters can still be chosen for actions that Buff units, but will
     *          not be Buffed as part of the execution. Example: A unit reads "When you buff me,
     *          ready me." If that unit is chosen for a game effect that would buff it and it is
     *          already buffed, its ability will not trigger.
     * ```
     *
     * <a id="pas-si-deja"></a>
     * **Il n'est donc PAS émis quand l'unité portait déjà un compteur**, et c'est la règle qui
     * l'écrit — pas une optimisation. `Buff::place()` rend un booléen exactement pour ça
     * (`Buff` `#rien-est-un-fait`) : le cri suit le geste, et un cri inconditionnel ferait partir
     * la capacité que la 427.1.c donne en exemple pour dire qu'elle ne part pas.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : l'unité est toujours sur le
     * Board, elle n'a pas bougé, et sa capacité y est active à l'instant du fait. La 808.1.d.3 ne
     * vise qu'un objet qui **quitte** sa zone d'écoute avant qu'on lise l'événement, ce qui reste
     * le seul cas de la mort.
     */
    case UnitBuffed = 'unit_buffed';

    /**
     * 702.2.b — un **compteur de Buff est dépensé**, donc retiré de l'unité qui le portait.
     *
     * ```
     * 702.2.   Buffs can be added or spent.
     * 702.2.b. Spending a Buff removes a single Buff counter from a Unit.
     * 702.2.b.1. A buff cannot be spent from a Unit that does not have a buff.
     * ```
     *
     * <a id="buff-spent-releve"></a>
     * **Le verdict `NoProducer` a été LEVÉ le 2026-08-25 (task-26), et son docblock est déménagé
     * ici plutôt qu'effacé** — précédent de `CardDiscarded`, d'`UnitBuffed` et de `BecameMighty`.
     * Il disait ceci, et son motif avait déjà été remplacé une fois :
     *
     * > 702.2.b — un compteur de Buff est retiré en étant **dépensé**. Le motif a changé le
     * > 2026-08-25, et le verdict pas. Il disait « il n'y a pas de compteur à dépenser : rien n'en
     * > pose » ; la tranche 3 de la task-23 pose des compteurs (427, `GameEvent::UnitBuffed`), donc
     * > l'argument est mort et la ligne reste — ce qui manque désormais est le **geste** : aucun
     * > handler `spend_buff`, et la 702.2.b en fait un retrait que seul un Game Effect ordonne.
     *
     * Le geste est écrit (`Buff::spend()`), donc l'événement entre. **Ce qui reste vrai de la
     * seconde moitié du motif** est nommé et n'a pas disparu : `spend_buff` n'est toujours pas une
     * `ExecutableEffect` — sa règle n'est pas une Game Action 4xx et la 704.1 lui refuse une cible
     * (`Buff` `#hors-effectexecutor`) —, donc **aucune instruction du corpus n'atteint ce cri**. Il
     * est écrit avec son geste, et son premier appelant réel sera le **coût** de la 357.2.
     *
     * <a id="pas-si-nu"></a>
     * **Il n'est PAS émis quand l'unité ne portait aucun compteur** (702.2.b.1), et c'est la
     * symétrie exacte d'`UnitBuffed` `#pas-si-deja` : `Buff::spend()` rend un booléen et le cri le
     * suit. Ce sont les deux seuls événements de ce moteur dont le fait ne se produit pas à chaque
     * fois qu'on le demande, et les deux le tiennent de la même règle — un compteur unique (702.3)
     * qu'on ne peut ni doubler ni retirer deux fois.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`), pour la raison d'`UnitBuffed` :
     * l'unité est toujours sur le Board et n'a pas bougé, donc sa capacité y est active à l'instant
     * du fait. La 808.1.d.3 ne vise qu'un objet qui **quitte** sa zone d'écoute.
     */
    case BuffSpent = 'buff_spent';

    /**
     * 709 — une Unit **devient Mighty**, c'est-à-dire que sa Might franchit 5 vers le haut.
     *
     * ```
     * 708. A Unit "is Mighty" as long as its Might is 5 or greater.
     * 709. A Unit "becomes Mighty" at the moment its Might changes from being less than 5 to
     *      being 5 or greater. Example: A Unit with Might 4 that gets +1 [M] becomes Mighty.
     *      Example: A Unit with Might 5 that gets +1 [M] does not become Mighty, because it was
     *      already Mighty.
     * ```
     *
     * <a id="premier-detecteur-de-transition"></a>
     * ## Le sixième émetteur, et le premier qui ne suive AUCUN geste
     *
     * Les cinq précédents partent d'un endroit qui *fait* quelque chose — poser une carte, tenir un
     * battlefield, tuer, défausser, buffer. Celui-ci part d'une **comparaison** :
     * `Cleanup::observeMight()` lit la Might courante de chaque Unit du Board et la confronte à
     * celle qu'il avait lue la fois d'avant (`CardInstance::$lastObservedMight`). C'est ce que la
     * 709 demande — « *at the moment its Might **changes*** » — et un moteur qui DÉRIVE la Might
     * (475-482) n'a par construction rien d'autre à comparer.
     *
     * <a id="became-mighty-relu"></a>
     * ## Le refus qu'il lève, gardé avec sa date
     *
     * Ce paragraphe vivait sur `UnemittedEvent::BecameMighty` et **déménage ici plutôt que d'être
     * effacé** (le précédent de `CardDiscarded` et d'`UnitBuffed`) : l'erreur est le renseignement,
     * et c'est la seule ligne du dépôt dont la table ait dit « vacuité » d'un fait qui **arrive**.
     *
     * Le fait a acquis QUATRE producteurs le 2026-08-25, un par tranche de la task-23 — une
     * désignation posée par le Cleanup qui active un `[Assault X]` (323.2, 807.1.d.1), la
     * résolution d'un `modifier` arithmétique (479.4, et la 710 en donne l'exemple mot pour mot),
     * la pose d'un compteur de Buff (703) et un mot-clef accordé (479.3). Le refus a été reconduit
     * **trois fois** avec le même motif, qui était juste : « *un détecteur écrit dans le seul
     * handler de cette tranche crierait pour un sort et se tairait pour un `[Assault 2]`, ce qui
     * est pire qu'un silence* ». Sa condition de levée était écrite avec lui — « *il arrive avec
     * les quatre producteurs, pas avec le deuxième* » — et elle est remplie : la task-25 (2026-08-25)
     * écrit le point de passage unique que le motif réclamait, et les quatre capacités qui
     * l'écoutent (`Fiora, Worthy` ×2, `Grand Duelist` ×2) **retournent au refus**.
     *
     * <a id="il-ne-regarde-pas-en-arriere"></a>
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : la 710 borne le fait aux
     * « *Units on the board* », donc l'unité est sur le Board à l'instant où on le constate et sa
     * capacité y est active. La 808.1.d.3 ne vise qu'un objet qui **quitte** sa zone d'écoute avant
     * qu'on lise l'événement, ce qui reste le seul cas de la mort — et une unité qui meurt au même
     * Cleanup a vu sa Might tomber avec elle, jamais monter.
     */
    case BecameMighty = 'became_mighty';

    /**
     * 435 / 818.2 — une carte devient **Attachée** à un Top-Most Card.
     *
     * ```
     * 435.1.   Attaching is the act of linking two cards on the board together…
     * 818.2.   When the Attach action completes from this keyword, the Unit that was chosen is
     *          considered to have been Equipped by the Gear with this ability.
     * 818.2.a. This is an event other Game Effects and Triggered Abilities can reference.
     * ```
     *
     * <a id="attach-releve"></a>
     * **Le verdict `NoProducer` a été LEVÉ le 2026-08-25 (task-30, tranche 2), et son docblock est
     * déménagé ici plutôt qu'effacé** — précédent de `CardDiscarded`, `UnitBuffed`, `BuffSpent`.
     * Il disait ceci :
     *
     * > 435 — deux cartes sont liées, l'une devenant Attached et l'autre Top-Most. 435.2.a :
     * > « *Players may only Attach cards when directed to by Game Effects.* » Aucun `effectId`
     * > d'attachement n'a de handler, et `CardInstance::attachTo()` n'a **aucun appelant** dans le
     * > moteur — la vacuité est vérifiable par un grep.
     *
     * Les deux moitiés du motif sont mortes dans le même commit : le handler existe
     * (`ExecutableEffect::Attach`) et `attachTo()` a un appelant (`Attach::perform()`).
     *
     * <a id="pas-si-deja-attache"></a>
     * **Il n'est PAS émis quand la carte était déjà attachée à CE Top-Most** (435.1.g, 435.1.i), et
     * c'est le troisième événement de ce moteur dont le fait ne se produit pas à chaque appel —
     * après `UnitBuffed` `#pas-si-deja` et `BuffSpent` `#pas-si-nu`. `Attach::perform()` rend un
     * booléen et le cri le suit ; un cri inconditionnel ferait partir un « *when you equip me* »
     * une seconde fois sans qu'aucune attache ait bougé.
     *
     * <a id="attach-et-pas-equipped"></a>
     * **Il s'appelle `attach` et non `equipped`, et les deux ne sont pas synonymes.** La 818.2 fait
     * de « *Equipped* » l'état d'un Top-Most attaché par une carte **Equipment** (818.3), donc un
     * `equipped` serait un fait plus étroit : la 435 attache n'importe quelle carte, et huit cartes
     * du corpus l'ordonnent hors de tout `[Equip]`. Le corpus n'écoute d'ailleurs que `attach` —
     * `equipped` n'existe dans aucun `trigger.events`. Le jour où une carte l'écrira, ce sera un
     * **second** `case` fondé sur la 818.2.a et non un renommage.
     *
     * **Il porte l'objet ATTACHÉ et non le porteur**, comme `UnitBuffed` porte l'unité buffée :
     * c'est lui qui vient de changer d'état (718), et un déclenchement qui dit « quand je suis
     * attaché » a besoin de savoir lequel (383.4.a).
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`), pour la raison d'`UnitBuffed` :
     * la 435.4 le déplace **sur le Board** (« *its location becomes the same as the new Top-Most
     * Card* »), donc sa capacité y est active à l'instant du fait. La 808.1.d.3 ne vise qu'un objet
     * qui **quitte** sa zone d'écoute.
     */
    case Attached = 'attach';

    /**
     * 455 / 319.8 — une **action de Move est terminée**, et un Cleanup suit.
     *
     * ```
     * 455.   When a Move action is complete, perform a Cleanup.
     * 319.8. After a Move is completed
     * 144.2. Exhausting the Unit is the Cost for this action.
     * ```
     *
     * <a id="le-cas-2"></a>
     * ## Le verdict `OwnStandardMove` a été LEVÉ le 2026-08-25 (task-37), et il emporte le cas 2
     *
     * Ce docblock vivait sur `UnemittedEvent::MoveCompleted` et **déménage ici plutôt que d'être
     * effacé** — le précédent de `CardDiscarded`, `UnitBuffed`, `BuffSpent`, `BecameMighty` et
     * `Attached`. Il disait ceci, et c'était juste jusqu'à la ligne près :
     *
     * > **Le seul événement du corpus dont l'unique producteur soit une action discrétionnaire de
     * > l'objet lui-même**, et donc le seul qui puisse être retenu :
     * >
     * > - le **Standard Move** (144) le produit, et son coût est d'épuiser l'unité qui bouge
     * >   (144.2) — personne d'autre ne le déclenche ;
     * > - le handler d'effet `move` n'existe pas (`riftbound:effects:coverage`, motif
     * >   `unsupported_effect: move`), donc aucun sort ne déplace ;
     * > - un **Recall** n'est pas un Move (458), ce que la règle prend soin d'écrire — les recalls
     * >   du Cleanup (323.6) et du Combat (468.1.a.2) ne produisent donc pas ce fait ;
     * > - le Move simultané de la 144.3 est écarté (`StandardMove` `#ecarte`), et resterait de
     * >   toute façon le Move de l'unité elle-même.
     *
     * **Les quatre lignes restent vraies ; ce qui est mort est la conclusion.** Le fait n'était
     * retenu que parce que personne ne le criait, et `StandardMove::perform()` le crie désormais.
     * Le **cas 2** de `EventProducer` `#grain` disparaît donc avec ce `case` — c'était son unique
     * porteur —, et avec lui `RefusalCode::ListenerEventUnemitted` et la retenue du Standard Move
     * de `RiftboundMoveView`. `Traveling Merchant` (ogn-185-298), la carte qui avait fait naître la
     * doctrine du grain en partie 95, **bouge**.
     *
     * <a id="avant-le-cleanup"></a>
     * ## Il part APRÈS le Move et AVANT le Cleanup, et l'ordre est celui de la règle
     *
     * La 455 se lit dans l'ordre où elle est écrite : « *When a Move action **is complete**, perform
     * a Cleanup* » — le Move s'achève, **puis** le Cleanup court. Le cri est donc posé après le
     * déplacement (449) et après Contested (452), juste avant
     * `Cleanup::becomesOutstanding()` ; il est ainsi le **premier** de la file, devant les
     * `permanent_killed` (808.1.d.2) et le `became_mighty` (709) que ce Cleanup-là peut ajouter.
     *
     * **Ce n'est pas un détail d'écriture** : la file est drainée en fin de pas et son ordre est
     * celui dans lequel les capacités arrivent sur la Chain (383.3.d.1, `RiftboundTriggerDetector`
     * `#ordre`). Crier après le Cleanup ferait passer un « *when I move* » derrière un Deathknell né
     * du même Cleanup, c'est-à-dire derrière une conséquence de son propre Move.
     *
     * <a id="ganking-aussi"></a>
     * **Un Move `[Ganking]` le crie comme les autres** (144.4.c.1, 810.1.b) : la 810 ajoute une
     * **origine** légale au Standard Move, jamais une seconde sorte de Move — c'est le même
     * `perform()`, donc le même cri, et un test le tient.
     *
     * **Un gear emporté par la 719.3.a ne le crie PAS**, et c'est déjà écrit là où ça se décide
     * (`StandardMove::perform()`) : la 718.5.c dit qu'il « *cannot be moved separately* » et la
     * 435.4.a qu'un changement de location d'attache « *is not a Move* ». Le cri suit la liste des
     * unités qui ont bougé, qui ne le contient pas.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : une unité qui vient de bouger
     * est toujours sur le Board — la 141.1.a.1 en fait les deux Locations d'un même Board — donc sa
     * capacité y est active à l'instant du fait. La 808.1.d.3 ne vise qu'un objet qui **quitte** sa
     * zone d'écoute, ce qui reste le seul cas de la mort.
     */
    case MoveCompleted = 'move_completed';

    /**
     * 466.2.c.3 / 383.4.e — une **Unit gagne la désignation d'Attacker**, pour la première fois de
     * ce Combat.
     *
     * ```
     * 466.2.c.3.   The attacker and defender gain the Attacker or Defender designation now… Units
     *              at the Contested Battlefield controlled by the Attacker or Defender gain the
     *              Attacker or Defender designation now, as appropriate.
     * 466.2.c.3.a. If a Unit … becomes present at this Battlefield after this moment, it will gain
     *              the Attacker or Defender designation during the Cleanup phase following the
     *              action that caused it to become present.
     * 383.4.e.     Attack Triggers … trigger when a Unit or Player gains the Attacker designation
     *              for the FIRST TIME during a combat.
     * 383.4.e.2.a. These triggers will only have their condition checked once per combat, despite a
     *              Unit being able to gain and lose the Attacker designation multiple times in the
     *              same combat.
     * ```
     *
     * <a id="la-transition-est-la-premiere-fois"></a>
     * ## « La première fois » n'est pas stockée, elle est DÉRIVÉE (⚖️ n°2 de la task-40, option A)
     *
     * La 383.4.e.2.a demande que la condition ne soit évaluée qu'**une fois par combat**, et rien
     * ne le mémorise ici : `Cleanup::assignCombatDesignations()` est le **seul écrivain** des
     * désignations d'unités (323.2), il retire puis pose à chaque passe, et le cri ne part que
     * quand le marqueur voulu **n'était pas là avant**. Gagner un marqueur qu'on n'avait pas EST
     * donc la première fois, et le point fixe de la 322 se tait tout seul à la seconde passe.
     *
     * Ce que ça suppose est vrai du règlement et vérifiable : pendant un Combat une unité ne peut
     * pas quitter le Battlefield puis y revenir — la 144.1.c interdit le Move, un Recall (458) ne
     * revient pas, un Kill non plus. Le seul cas que cette dérivation ne couvrirait pas est un
     * effet qui **retire** une désignation en plein Combat, et aucune carte du corpus n'en a le
     * producteur : la 323.2 est seule à écrire, et elle ne retire que ce qu'aucun Combat ne
     * justifie. Le jour où l'un arrivera, c'est une mémoire sur `Showdown` qu'il faudra (option B
     * du ⚖️, schéma 1.24), pas une retouche d'ici.
     *
     * <a id="le-joueur-ne-crie-pas"></a>
     * ## Le fait du JOUEUR (466.2.c.1) n'est PAS crié, et c'est mesuré
     *
     * La 383.4.e dit « *a Unit **or Player*** », et `CombatProcess::open()` désigne bien les deux
     * joueurs. Ce cri-là n'est pourtant pas écrit, pour deux raisons qui se additionnent :
     *
     * - **aucune carte du corpus ne porte la forme qui l'entendrait.** Les 65 capacités qui
     *   écoutent une désignation se répartissent en `self/any` (50), `unrecorded` (8),
     *   `filtered/unrecorded` (3), `any/here`+`controller` (3) et `any/unrecorded` (1) — **zéro**
     *   `any/any`+`controller`, c'est-à-dire zéro « *When **you** attack* » sans localité ;
     * - **l'émettre à côté des cris d'unités ferait partir une telle capacité N+1 fois.** Un
     *   `object: any` / `location: any` ne compare aucun `sourceInstanceId`
     *   (`TriggerListener::requiresTheSource()`), donc il entend déjà chaque unité désignée ; lui
     *   ajouter le joueur ajouterait un départ de plus, pas un départ *à la place*.
     *
     * <a id="le-joueur-est-servable-et-non-servi"></a>
     * ## ⚠️ Le champ EXISTE depuis la tranche 2, et le cri n'est TOUJOURS pas écrit
     *
     * `participantInstanceIds` est écrit (`EmittedEvent` `#participants`), donc la forme qui
     * servirait le fait du joueur est connue et tient en une phrase : **un** événement par siège et
     * par passage de Cleanup qui pose réellement des marqueurs, `sourceInstanceId` = le carton du
     * Battlefield contesté, `participantInstanceIds` = les unités qui viennent de gagner la
     * désignation. Les trois formes de sujet du corpus y répondraient alors chacune par son bout,
     * exactement comme pour un Conquer — `self/any` par les participants, `any/here` par la source,
     * `any/any` par le siège seul.
     *
     * **Elle n'est pas écrite, et ce n'est pas un oubli** : les deux raisons ci-dessus tiennent
     * toujours, et une troisième s'y ajoute que la forme elle-même introduirait.
     *
     * - **le corpus n'a toujours aucun auditeur.** Zéro `any/any`+`controller`, et les trois
     *   `any/here`+`controller` — `Fortified Position`, `Reaver's Row`, `Ravenbloom Conservatory` —
     *   **ne compilent pas** (`unsupported_node: choose`, `: optional`,
     *   `unsupported_effect: reveal`), re-mesuré à la tranche 2. Le silence que ce cri lèverait
     *   n'existe donc **pas** : il n'y a personne pour ne pas l'entendre ;
     * - **la forme par lot ROUVRIRAIT la 383.4.e.2.a**, que la tranche 1 avait fermée par la
     *   dérivation. Un renfort qui arrive après l'ouverture (466.2.c.3.a) est un **second** lot pour
     *   le même siège, donc un `any/any` partirait **deux** fois dans un Combat là où la règle dit
     *   « *for the FIRST TIME* ». Le fermer demanderait une mémoire sur `Showdown` — l'option B du
     *   ⚖️ n°2, écartée nommément — pour un auditeur qui n'existe pas ;
     * - **le cri par unité, lui, reste EXACT** : une unité ne gagne son marqueur qu'une fois par
     *   Combat (la dérivation ci-dessus), donc rien de ce qui est écrit aujourd'hui ne ment.
     *
     * Ce qui le débloquera est donc une **carte**, et non plus un champ : le jour où l'une des
     * trois `any/here` compilera, c'est ce paragraphe qu'il faudra relire — et le test daté de
     * `RiftboundPlayableCardsTest` `#designations-sans-auditeur` rougira ce jour-là.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : une unité qu'on vient de
     * désigner est présente au Battlefield, donc sur le Board (141.1.a.1, 107.1.d), et sa capacité
     * y est active. La 808.1.d.3 ne vise qu'un objet qui **quitte** sa zone d'écoute.
     */
    case GainsAttackerDesignation = 'gains_attacker_designation';

    /**
     * 466.2.c.2 / 383.4.f — une **Unit gagne la désignation de Defender**.
     *
     * Le jumeau exact du précédent : la 383.4.f est la 383.4.e mot pour mot, et la 323.2 les pose
     * du même geste (`Cleanup::assignCombatDesignations()`). Tout ce que
     * `GainsAttackerDesignation` `#la-transition-est-la-premiere-fois` et `#le-joueur-ne-crie-pas`
     * disent vaut ici sans une nuance.
     *
     * <a id="on-defend-parce-que-lautre-attaque"></a>
     * **C'est le cas 3 canonique de `EventProducer` `#grain`, et il le reste** : la 466.2.c.1 fait
     * de l'Attacker celui qui a appliqué Contested, donc **on défend parce que l'adversaire
     * attaque**. Il n'y a aucune action du contrôleur à retenir — ce qui n'a jamais été un motif de
     * *silence*, seulement un motif de refuser la carte entière tant que rien ne criait. Le cri
     * existe, donc le refus n'a plus lieu d'être et les écoutantes redeviennent des écoutantes.
     *
     * **`EventDictionary.json` le disait `triggerable: false`**, et c'était faux au regard de la
     * 383.4.f : 26 capacités du corpus l'écoutent. Corrigé avec cet émetteur, jamais avant — un
     * dictionnaire qui promet un déclenchement que rien ne produit est le mensonge que ces deux
     * vocabulaires existent pour empêcher.
     */
    case GainsDefenderDesignation = 'gains_defender_designation';

    /**
     * 468.3 / 468.3.a — un joueur **gagne un Combat** au Combat Result de la Resolution Step.
     *
     * ```
     * 468.3.a. A Player has won a combat if they received either the attacker or defender
     *          designation and are the only Player that has units remaining at this battlefield
     *          during this step.
     * 468.3.c. Units at this battlefield inherit the same combat result as their controllers.
     * 468.3.d. There is "No Result" if units were recalled during step 3d of the Combat Cleanup, if
     *          both Players have units present during this task, or if neither player has units
     *          present during this task.
     * ```
     *
     * <a id="la-466-3-a-se-calcule"></a>
     * ## Les deux moitiés de la 468.3.a se lisent à deux endroits différents
     *
     * `establishControl()` (468.5) ne lit que les **occupants**, ce qui suffit à savoir qui prend le
     * Battlefield et **pas** à savoir qui a gagné le Combat : la 468.5.e dit en toutes lettres que
     * celui qui établit le contrôle « *does not have to be the player that applied Contested* ».
     * Gagner demande la **désignation**, et elle n'est plus lisible sur les unités du camp perdant —
     * il n'en reste aucune. Elle est donc lue sur le `Showdown`, qui la porte depuis
     * `CombatProcess::open()` (466.2.c.1) et jusqu'à la 468.7.
     *
     * <a id="trois-fois-no-result"></a>
     * ## « No Result » ne crie rien, et il a TROIS causes et non deux
     *
     * La 468.3.d en nomme trois, et la première est celle qu'on oublie en lisant vite : **un Recall
     * pendant l'étape 3d du Combat Cleanup** suffit à annuler le résultat, même si un seul camp
     * reste debout. Les deux autres sont les symétriques évidents — les deux camps présents, ou
     * aucun. Un cri dans l'un de ces trois cas ferait piocher `Glorious Executioner` sur un combat
     * que le règlement déclare sans vainqueur.
     *
     * **Il est émis AVANT la 468.5**, donc avant le Conquer qui peut en découler, et c'est l'ordre
     * du règlement (468.3 puis 468.5) et non une préférence : la 383.3.d.1 ordonne les capacités
     * qui **répondent**, pas les faits, donc l'ordre de la file est celui des faits eux-mêmes.
     *
     * **La source est le Battlefield et les participants sont les unités survivantes du vainqueur**
     * (468.3.c, `EmittedEvent` `#participants`) — « *When **I** win a combat* » (6 capacités) et
     * « *When **you** win a combat* » (5) entendent ainsi le même événement une seule fois chacune.
     */
    case CombatWon = 'combat_won';

    /**
     * 471.1 — un joueur **Conquiert** : il gagne le contrôle d'un Battlefield qu'il n'a pas encore
     * scoré ce tour.
     *
     * ```
     * 471.1.     Conquer: A player gains Control of a Battlefield they did not yet Score this turn.
     * 468.5.d.   Establishing Control results in a Conquer if that player has not yet scored this
     *            Battlefield this turn.
     * 348.2.a.1. [le même Conquer à la fermeture d'un Non-Combat Showdown]
     * ```
     *
     * **Le plus écouté des événements que ce moteur ne criait pas** — 86 capacités dans les
     * artefacts, 38 cartes au motif de refus — et son fait se produisait depuis la task-06 : les
     * remesures CPU vs CPU comptent 30 parties sur 30 finies par les points. Il est crié dans
     * `CombatProcess::conquer()`, **le point unique** des deux chemins de la règle, ce qui est ce
     * qui permet de ne l'écrire qu'une fois.
     *
     * <a id="le-final-point-conquiert-quand-meme"></a>
     * ## Un Conquer refusé au Final Point (473.1.b) CRIE, et c'est la règle qui le dit
     *
     * La 473.1.b parle de « *tries to **Gain a Point** through a Conquer* » : elle borne le
     * **point**, pas le Conquer, et le nomme même comme le véhicule d'un fait qui a eu lieu. La
     * 471.1, elle, définit le Conquer comme « *gains **Control*** » — or le contrôle est déjà
     * établi quand cette méthode est appelée (`establishControl()` a posé le contrôleur). Une carte
     * qui dit « *When I conquer, draw 1* » pioche donc même quand le point est refusé, ce qui est
     * la lecture littérale des deux règles et la seule qui ne fasse pas dépendre un déclenchement
     * du score de son contrôleur.
     *
     * **La garde de la 472 est l'inverse et se lit avant** : « *a Battlefield they did not yet
     * Score this turn* » est dans la **définition** de la 471.1, donc reprendre un Battlefield déjà
     * scoré ce tour n'est pas un Conquer du tout et ne crie rien. Le premier refus porte sur le
     * fait, le second seulement sur le point.
     *
     * **La source est le Battlefield, les participants sont les unités du vainqueur qui y restent**
     * (`EmittedEvent` `#participants`) : c'est ce qui laisse « *When I conquer* » (32) et « *When
     * you conquer here* » (13) entendre un seul et même cri.
     */
    case Conquered = 'conquered';

    /**
     * 442.2.a — un Game Object **devient Empowered** par l'action Empower (442.1).
     *
     * ```
     * 442.2.a. When a Game Object becomes Empowered as a result of the Empower game action, that is
     *          an event that can similarly be referenced by game effects and abilities.
     * 827.2.   When the Empower action completes from this keyword, the source permanent or legend
     *          becomes Empowered.
     * 827.2.a. This is an event other Game Effects and Triggered Abilities can reference.
     * ```
     *
     * <a id="empowered-releve"></a>
     * **Le verdict `NoProducer` a été LEVÉ le 2026-08-27 (task-41, tranche 1), et son docblock est
     * déménagé ici plutôt qu'effacé** — précédent de `CardDiscarded`, d'`UnitBuffed`, de
     * `BuffSpent`, de `BecameMighty`, d'`Attached`, de `MoveCompleted`, des deux désignations et de
     * `Conquered`. Il disait ceci :
     *
     * > 442.2.a — le moment où un objet devient Empowered, que la règle nomme explicitement comme
     * > un événement référençable.
     * >
     * > 442.3.a : Limited Action réservée aux Game Effects, et aucun handler `empower` n'existe.
     *
     * Le handler existe (`ExecutableEffect::Empower`) et le geste avec lui (`Empower::perform()`),
     * donc l'événement entre. **La seconde moitié du motif reste vraie et est nommée** : aucune
     * instruction du corpus n'atteint ce cri aujourd'hui — les 67 cartes qui portent un `empower`
     * sont refusées plus tôt (`Empower` `#pas-encore-atteinte`) —, donc c'est un émetteur écrit et
     * **sans auditeur**, comme `became_mighty` l'a été à la task-25.
     *
     * <a id="dix-oreilles"></a>
     * **Il a pourtant DIX écoutantes au corpus, et c'est ce qui le distingue de `buff_spent`** :
     * dix cartes de Vendetta portent un déclenchement dont `trigger.events` nomme
     * `became_empowered` (828.1.d, « *a Triggered Ability whose condition is “When I become
     * Empowered”* »). Toutes les dix sont refusées par leur capacité activée
     * (`activated:use_restriction`), donc leur déclenchement n'était même pas **inerte** au sens du
     * cas 1 de `#grain-action` — leur carte tombait avant qu'on lui pose la question. C'est
     * pourquoi le compte des déclencheurs neutralisés ne bouge pas d'un cran ici.
     *
     * <a id="pas-si-deja-empowered"></a>
     * **Il n'est PAS émis quand l'objet portait déjà le statut** (442.1.c), et c'est la troisième
     * fois que ce moteur écrit cette phrase après `UnitBuffed` `#pas-si-deja` et `BuffSpent`
     * `#pas-si-nu`. `Empower::perform()` rend un booléen exactement pour ça : la 442.1.c dit
     * « *nothing additional happens* » et la 442.2.a réserve l'événement à ce qui **devient**
     * Empowered — crier quand même dirait qu'un objet est devenu ce qu'il était.
     *
     * <a id="pas-le-symetrique"></a>
     * **Il n'a PAS de symétrique, et c'est mesuré et non supposé** : la 443 (Disempower) retire le
     * statut, et la 442.2.a ne nomme un événement que dans un sens. Aucun `became_disempowered`
     * n'existe au dictionnaire — `EffectEventMap.json` l'écrit en toutes lettres — et l'inventer
     * par symétrie serait la supposition que ce dossier refuse partout.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : l'objet est toujours sur le
     * Board — la 442.2 y borne l'état — et il n'a pas bougé, donc sa capacité y est active à
     * l'instant du fait. La 808.1.d.3 ne vise qu'un objet qui **quitte** sa zone d'écoute, ce qui
     * reste le seul cas de la mort.
     */
    case BecameEmpowered = 'became_empowered';

    /**
     * **424 — une Unit du Board devient Stunned**, le geste que la 424.1 nomme.
     *
     * ```
     * 424.1.     Stunning is the act of selecting one or more Units on the Board and rendering them
     *            Stunned.
     * 424.1.a.1. A Stunned Unit can not be Stunned again. Example: Eclipse Herald has the ability
     *            "When you stun an enemy unit, ready me and give me +1 [M] this turn." … They may
     *            choose a unit that's already stunned, but if they do, Eclipse Herald will not
     *            trigger.
     * ```
     *
     * <a id="stun-releve"></a>
     * **Le verdict `NoProducer` a été LEVÉ le 2026-09-05 (task-70, tranche 2), et son docblock est
     * déménagé ici plutôt qu'effacé** — le précédent de `CardDiscarded`, d'`UnitBuffed`, de
     * `BuffSpent`, de `BecameMighty`, d'`Attached`, de `MoveCompleted`, des deux désignations, de
     * `Conquered`, de `BecameEmpowered` et de `Returned`. Il disait ceci :
     *
     * > 424 — une unité est rendue Stunned.
     * >
     * > 424.2.a : Limited Action réservée aux Game Effects, et aucun handler `stun`.
     *
     * Le handler existe (`ExecutableEffect::Stun`) et le geste avec lui (`Stun::perform()`), donc
     * l'événement entre.
     *
     * <a id="six-oreilles"></a>
     * **Il a SIX écoutantes au corpus, et c'est ce qui le distingue de `became_empowered`** : les
     * six capacités que `riftbound:effects:coverage` comptait en `no_producer: unit_stunned` étaient
     * **inertes par vacuité** (cas 1 de `EventProducer` `#grain`), donc leurs cartes étaient
     * jouables *parce que* rien ne criait. Elles redeviennent refusées, et le compte des
     * déclencheurs neutralisés descend — ce que la 41 n'avait pas produit, ses dix écoutantes
     * tombant plus tôt.
     *
     * <a id="pas-si-deja-stunnee"></a>
     * **Il n'est PAS émis quand l'unité portait déjà le statut** (424.1.a.1), et c'est la cinquième
     * fois que ce moteur écrit cette phrase après `UnitBuffed` `#pas-si-deja`, `BuffSpent`
     * `#pas-si-nu`, `BecameEmpowered` `#pas-si-deja-empowered` et `Returned`. La différence est que
     * la règle **nomme la carte** que ça change : l'exemple de la 424.1.a.1 écrit qu'`Eclipse
     * Herald` « *will not trigger* » alors même que la désignation reste légale. `Stun::perform()`
     * rend un booléen exactement pour ça.
     *
     * <a id="pas-le-symetrique-non-plus"></a>
     * **Il n'a PAS de symétrique**, comme `became_empowered` : la 424.1.a.2 retire le statut au 3d
     * du ménage de fin de tour et ne nomme aucun événement pour ce retrait. Aucun `unit_unstunned`
     * n'existe au dictionnaire, et l'inventer par symétrie serait la supposition que ce dossier
     * refuse partout.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : l'unité est toujours sur le
     * Board — la 424.1 y borne le geste — et elle n'a pas bougé, donc sa capacité y est active à
     * l'instant du fait. La 808.1.d.3 ne vise qu'un objet qui **quitte** sa zone d'écoute.
     */
    case UnitStunned = 'unit_stunned';

    /**
     * **425 — des cartes sont présentées à tous les joueurs depuis une zone privée** (task-72).
     *
     * ```
     * 425.1.   Revealing is the act of presenting a card to all players from a zone that one or
     *          more players do not have access to the information of.
     * 425.2.   Revealing is a Limited Action.
     * 425.2.a. Players may only Reveal cards from Private or Secret zones when instructed to do
     *          so by Game Effects.
     * ```
     *
     * <a id="reveal-releve"></a>
     * **Le verdict `NoProducer` a été LEVÉ le 2026-09-05 (task-72, tranche 2)**, le lendemain de
     * `unit_stunned`, et son docblock est déménagé ici plutôt qu'effacé. Il disait ceci :
     *
     * > 425 — une carte est présentée à tous les joueurs depuis une zone privée.
     * >
     * > 425.2.a : Limited Action réservée aux Game Effects, et aucun handler `reveal`.
     *
     * Le handler existe (`ExecutableEffect::Reveal` `#reveal`), donc le fait a lieu.
     *
     * <a id="deux-oreilles-qui-nentendent-rien"></a>
     * **Il a DEUX écoutantes au corpus et n'en referme AUCUNE**, ce qui est l'inverse exact de
     * `unit_stunned` `#six-oreilles` et vaut d'être lu : `sfd-018-221` (`Void Hatchling`) l'écoute
     * par une capacité de **remplacement** (367), refusée en bloc, et `sfd-175-221` (`Undertitan`,
     * « *As I'm revealed from your deck* ») l'écoute depuis le **Main Deck**, qui n'est pas une des
     * trois zones qui écoutent. Le compte des déclencheurs neutralisés ne descend donc pas — ces
     * deux cartes ne le faisaient pas monter.
     *
     * <a id="une-fois-pour-n-cartes"></a>
     * **UN seul événement pour les N cartes**, avec `sourceInstanceId: null` et les instances en
     * **participants** (`EmittedEvent` `#participants`). C'est la forme du Conquer, et pour la
     * raison qui l'a tranchée : la 425.3 décrit **une** action qui présente N cartes, donc N
     * événements feraient partir deux fois une écoutante qui ne compare aucun identifiant. La
     * source est `null` parce qu'un **deck** n'est pas un Game Object qu'un `here` puisse nommer.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : la 425.1.a.2 laisse les cartes
     * dans leur zone, donc rien n'en quitte une — le cas de la 808.1.d.3 ne se pose pas.
     */
    case Reveal = 'reveal';

    /**
     * **441 — les N cartes du dessus du Main Deck sont parties au Trash** (task-79).
     *
     * ```
     * 441.1.   Burning is the act of moving cards from the top of a player's Main Deck to their
     *          trash.
     * 441.1.a. "When you burn" abilities or other Triggered Abilities that trigger on burning are
     *          executed after burning has occurred.
     * ```
     *
     * <a id="burn-releve"></a>
     * **Le verdict `NoProducer` a été LEVÉ le 2026-09-06 (task-79, tranche 2)**, et son docblock est
     * déménagé ici plutôt qu'effacé — précédent de `Returned`, de `Reveal` et de `UnitStunned`. Il
     * disait ceci :
     *
     * > 441 — les N cartes du dessus du Main Deck partent au trash, observé plutôt qu'exécuté.
     * >
     * > Aucun handler `burn`. **À ne pas confondre avec le Burn Out** (432, deck vide), qui lui se
     * > produit — le dictionnaire d'événements les sépare exprès, et `BurnOut` ne défausse rien du
     * > dessus du deck.
     *
     * Le handler existe ({@see \App\Plugin\Riftbound\Game\Action\Burn}), donc le fait a lieu — et
     * la mise en garde qu'il portait reste vraie : **`burn_out` n'est PAS entré avec lui.** Aucune
     * carte du corpus ne l'écoute (`effect:burn_out` compte zéro nœud), donc lui donner un `case`
     * serait la machinerie sans entrée que ce dossier refuse.
     *
     * <a id="un-cri-par-acte"></a>
     * **UN seul événement pour les N cartes**, avec `sourceInstanceId: null` et les instances en
     * **participants** — la forme du Reveal (`#une-fois-pour-n-cartes`) et du Conquer. La 441.2
     * décrit **une** action qui déplace X cartes, donc X événements feraient partir X fois une
     * écoutante qui ne compare aucun identifiant ; et `Forgotten Relic` (ven-108-166) écrit « *when
     * you burn a unit **this way*** », c'est-à-dire une lecture des cartes **de cet acte**. La source
     * est `null` parce qu'un **deck** n'est pas un Game Object qu'un `here` puisse nommer.
     *
     * **Un Burn Out au milieu ne coupe pas l'acte en deux** (441.4) : le règlement décrit un Burn
     * *interrompu* par un Burn Out, pas deux Burns, donc l'unique cri porte les cartes des deux
     * segments.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : les cartes brûlées sont au
     * Trash, qui n'est pas une zone qui écoute — le cas de la 808.1.d.3 est celui d'un objet dont la
     * capacité était active sur le Board à l'instant du fait, et une carte de Main Deck n'en a
     * aucune.
     */
    case Burn = 'burn';

    /**
     * Une carte du Board est renvoyée **en main** — le *bounce* que le corpus écrit `return`
     * (task-53).
     *
     * <a id="returned-releve"></a>
     * **Le verdict `NoProducer` a été LEVÉ le 2026-08-31**, et son docblock est déménagé ici plutôt
     * qu'effacé — précédent de `CardDiscarded`, d'`UnitBuffed`, de `BuffSpent`, de `BecameMighty`,
     * d'`Attached`, de `MoveCompleted`, des deux désignations, de `Conquered` et de
     * `BecameEmpowered`. Il disait ceci :
     *
     * > Une carte est renvoyée **en main** — distinct d'un Recall (456-460), qui va toujours à la
     * > Base.
     * >
     * > Aucun handler `return` (`unsupported_effect: return`, 17 cartes).
     *
     * Le handler existe (`ExecutableEffect::Return`) et le geste avec lui
     * (`ReturnToHand::perform()`), donc l'événement entre.
     *
     * <a id="pas-de-numero"></a>
     * **C'est le SEUL événement de cette énumération dont la règle ne soit pas un numéro de Game
     * Action**, et l'aveu est le même que celui qu'`UnemittedEvent` portait : aucune règle ne nomme
     * un « retour en main » — la 456-460 ne couvre que le **Recall**, qui va toujours à la Base et
     * que la 458 déclare explicitement ne pas être un Move. Ce que ce moteur cite est donc la règle
     * du **fait** plutôt que celle du verbe : la **124.1**, qui décrit ce qui arrive à un Game
     * Object qui franchit la frontière du Board — et c'est exactement ce que le geste produit.
     *
     * <a id="apres-le-geste"></a>
     * **Il est crié APRÈS le déplacement**, à l'inverse de `PermanentKilled` (`#look-back`) : la
     * 808.1.d.2 fait annoncer une mort avant que la carte ne bouge parce qu'un `[Deathknell]` vit
     * sur la carte morte, et rien de tel n'existe ici — les trois écoutantes du corpus sont un
     * **Battlefield** (`Ripper's Bay`, unl-214-219) et deux `replacement` de Vendetta, aucune n'est
     * la carte qui part. Le jour où une carte dira « *quand je suis renvoyée en main* », c'est
     * `looksBack()` qu'il faudra ouvrir, et pas l'ordre de ces deux lignes.
     *
     * **Il n'est PAS émis quand rien n'a bougé**, la quatrième fois que ce moteur écrit cette
     * phrase après `UnitBuffed` `#pas-si-deja`, `BuffSpent` `#pas-si-nu` et
     * `BecameEmpowered` `#pas-si-deja-empowered` : `ReturnToHand::perform()` rend un booléen, et
     * une cible qui a déjà quitté le Board (359.3.e.2) n'est pas une carte qu'on vient de renvoyer.
     */
    case Returned = 'returned';

    /**
     * **315.2 — la Beginning Phase d'un joueur commence**, et c'est le PREMIER émetteur de PHASE de
     * ce moteur (task-57, 2026-09-03).
     *
     * ```
     * 315.2.   The Beginning Phase has two steps.
     * 315.2.a. The first step is the Beginning Step … a1. Game effects take place.
     * ```
     *
     * <a id="une-phase-nest-pas-un-objet"></a>
     * ## Il ne nomme AUCUN objet, et c'est le premier de cet enum dans ce cas
     *
     * Les quinze précédents disent « *ceci est arrivé à cette carte* » : une carte jouée (353), un
     * battlefield conquis (471.1), une unité qui devient Mighty (709). Celui-ci dit « *un moment du
     * tour a commencé* », donc son `EmittedEvent` porte un `sourceInstanceId` **`null`** et rien
     * d'autre que le siège. Ce n'est pas une information manquante : la 315.2 ne parle d'aucun
     * objet, et un `instanceId` fabriqué (« la Legend du joueur ») ferait satisfaire un sujet
     * `self` à une carte que la règle ne nomme pas.
     *
     * Le corpus est d'accord, mesuré : les **quatorze** capacités qui l'écoutent portent toutes
     * `subject.object: any`, et se départagent par le seul `reference.role` — `controller` (onze)
     * ou `each_player` (trois). Aucune ne demande « *me* ».
     *
     * <a id="le-siege-est-celui-du-TOUR"></a>
     * ## Le siège est celui dont la phase commence, jamais « les deux »
     *
     * La 315.2 ouvre la Beginning Phase **du joueur du tour** : une seule phase commence, celle
     * d'un seul siège. `role: each_player` (trois capacités) n'en fait pas deux événements — c'est
     * la capacité qui dit « peu importe de qui », pas le fait qui arriverait deux fois. Émettre par
     * siège ferait partir chaque capacité `controller` **deux fois par tour**, une fois pour un
     * tour qui n'est pas le sien.
     *
     * <a id="temporary-le-lit"></a>
     * ## C'est la Trigger Condition de `[Temporary]` (816.1.c), et c'est pour ça qu'il est écrit
     *
     * La 816.1.c dit « *The Trigger Condition is the controller of the permanent's Beginning Phase
     * starting* » : cet événement **est** la condition du mot-clef. Il n'est donc pas écrit pour
     * ses quatorze écoutantes du corpus — dont aucune n'entre par lui — mais parce que sans lui le
     * mot-clef n'a rien à écouter. La règle « *un cri arrive avec ce qui l'écoute* » est tenue par
     * `TriggeredKeyword`, pas par les artefacts.
     *
     * **Les quatre autres émetteurs de phase restent DEHORS** (`cleanup_started`, `main_phase_started`,
     * `showdown_started`, `combat_opened`) et c'est le périmètre de la task-57 : cette task n'émet
     * que celui-ci, parce que c'est celui que `[Temporary]` écoute. Ils gardent leur verdict
     * `EngineFact` dans `UnemittedEvent`, donc leurs écoutantes restent refusées.
     */
    case BeginningPhaseStarted = 'beginning_phase_started';

    /**
     * 317.1.a — l'**Ending Step** du joueur du tour commence, et « *at the end of the turn Game
     * Effects take place* ».
     *
     * ```
     * 317.1.   Ending Step
     * 317.1.a. At the end of the turn Game Effects take place.
     * 318.     Cleanup
     * 319.     [un Cleanup devient Outstanding] after every Move, resolution, transition.
     * ```
     *
     * <a id="pas-le-cleanup"></a>
     * ## Ce n'est PAS le Cleanup de la 318, et la distinction décide d'une partie
     *
     * Les dix cartes qui disent « *At the end of your turn* » étaient rangées par la grammaire sous
     * `cleanup_started` (318). Un Cleanup devient Outstanding après **chaque** Move, résolution et
     * transition (319) — des dizaines de fois par tour —, donc les émettre là ferait readier les
     * runes de `Sona, Harmonious` à chaque pas. La 317.1.a arrive **une** fois, à la position que
     * `TurnTaskId::EndingEffects` occupe.
     *
     * **Il ne nomme AUCUN objet**, comme `beginning_phase_started` et pour la même raison
     * (`#une-phase-nest-pas-un-objet`) : la 317.1 ne parle d'aucun Game Object, donc
     * `sourceInstanceId` vaut `null`. Le corpus est d'accord — les onze capacités qui l'écoutent
     * portent toutes `subject.object: any` et `reference.role: controller`.
     *
     * **Il crie pour le JOUEUR DU TOUR et personne d'autre** (`#le-siege-est-celui-du-TOUR`) :
     * une seule Ending Phase se produit, celle d'un seul siège.
     */
    case EndingStepStarted = 'ending_step_started';

    /**
     * 316.4 — la **Main Phase** du joueur du tour s'ouvre, et « *at the start of Main Phase game
     * effects take place* ».
     *
     * ```
     * 316.2. The following Tasks become Outstanding in the specified order:
     * 316.3. 1. Each player's Rune Pool empties.
     * 316.4. 2. At the start of Main Phase game effects take place.
     * ```
     *
     * <a id="dans-la-tache-du-pool"></a>
     * ## Il est crié DANS la tâche `MainRunePool`, et pas dans une tâche à lui
     *
     * La 316.2 rend les deux Tasks Outstanding « *in the specified order* », donc la 316.4 vient
     * bien après la 316.3 — mais **aucune fenêtre ne s'ouvre entre les deux**, et c'est le critère
     * de découpe d'un pas ([ADR 0008](../../../../../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md)) :
     * un pas se termine là où une fenêtre d'opportunité s'ouvre, jamais au milieu d'une tâche
     * imposée. Les deux runes de `ChannelRunes` sont un pas pour la même raison. Un snapshot par
     * tour pour un cri ne se justifierait pas, et `TurnTaskId::advancesPosition()` ne bouge pas.
     *
     * **Il ne nomme aucun objet et crie pour le joueur du tour**, comme les deux autres émetteurs
     * de phase.
     */
    case MainPhaseStarted = 'main_phase_started';

    /**
     * 416 — un Game Object est marqué **Ready**.
     *
     * ```
     * 416.1.   Readying is an action that marks a non-spell Game Object on the board as available.
     * 416.3.a. A player Readies all non-spell Game Objects they Control.
     * ```
     *
     * <a id="un-seul-point-de-passage"></a>
     * ## DEUX producteurs, UN point de passage — la leçon de `became_mighty`
     *
     * Le fait a deux causes : l'Awakening Phase, qui redresse **tout** ce qu'un joueur contrôle
     * (416.3.a, `Game/Action/ReadyAll`), et le handler d'effet `ready` (une instruction de carte).
     * `GameEvent::BecameMighty` `#became-mighty-relu` a nommé la faute qu'un cri écrit dans un seul
     * des producteurs commet : il se tairait pour l'autre. Les deux passent donc par
     * `Game/Action/Ready`, le point de passage unique — le motif de `Game/Action/ZoneTransfer`,
     * adopté par Kill, Discard, Return et Recycle à la task-55.
     *
     * **Il n'est crié que sur la TRANSITION** : la 416.1 marque « *as available* », donc redresser
     * ce qui est déjà prêt ne change rien et ne crie rien. C'est la lecture de `ReadyAll`, qui
     * ignorait déjà une carte non épuisée.
     *
     * **La SOURCE est l'objet redressé, et le siège est SON contrôleur** — pas celui qui a joué
     * l'effet : la 416.3.a fait redresser « *Game Objects **they Control*** ». C'est ce qui laisse
     * « *when I become ready* » (`subject.object: self`) et « *when you ready a friendly unit* »
     * (`filtered`) entendre le même cri, chacun par son bout.
     *
     * **⚠️ Il est le plus FRÉQUENT de cet enum, et c'est ce que les cartes disent** : l'Awakening
     * Phase en crie un par objet redressé, donc une capacité qui l'écoute part une fois par unité
     * et par tour. Ce n'est pas un défaut à borner — le compte par partie est publié dans
     * `docs/tasks/task-60-emetteurs-de-phase.md`.
     */
    case UnitReadied = 'unit_readied';

    /**
     * 415 — un Game Object du Board est **épuisé** (task-211, schéma d'état 1.96).
     *
     * ```
     * 415.1. Exhausting is an action that marks a non-spell Game Object on the board as "spent."
     * 415.2. "Exhausted" is a state for Game Objects on the board that other game effects and rules
     *        can reference.
     * ```
     *
     * Le jumeau d'`unit_readied`, par le même point de passage
     * ({@see \App\Plugin\Riftbound\Game\Action\Exhaust} `#le-jumeau-de-ready`) : crié sur la seule
     * transition (415.1.c), un cri par objet, la SOURCE est l'objet épuisé et le siège son contrôleur —
     * ce qui laisse « *when I become exhausted* » (`self`) et « *when another friendly unit becomes
     * exhausted* » (`filtered`) entendre le même cri, chacun par son bout. **Un `[Add]` ne le crie PAS**
     * (`Exhaust` `#pas-un-add`) : son paiement peut être défait (445.2.a), la stance de `#pas-un-add`.
     */
    case UnitExhausted = 'unit_exhausted';

    /**
     * 355.8 — un Game Object est **choisi** comme cible d'un sort ou d'une capacité.
     *
     * ```
     * 355.8.   In order to put a spell or ability on the chain, valid choices must be made for all
     *          targets.
     * 809.1.c. … "cost an amount of Power equal to [Deflect Value] more to play as an additional
     *          cost for each time they choose [me/this]."
     * ```
     *
     * <a id="a-la-finalisation"></a>
     * ## Il est crié à la FINALISATION, et pas au moment où le joueur désigne (⚖️ n°1, task-87)
     *
     * **Aucune règle ne DATE ce fait** — « chosen » est le participe de la 355.7-355.10, pas une
     * Game Action numérotée comme le Conquer (471.1) ou le Reveal (425) —, donc c'est le moteur qui
     * le date, et la 809.1.c est ce qui tranche : « *each time they choose* » y est un **coût
     * additionnel**, payé à l'étape 3 (356.2). Un choix est donc un fait au moment où l'item est
     * finalisé, c'est-à-dire là où la 358.1 vérifie que « *all chosen targets are legal* ».
     *
     * L'autre site possible était `RiftboundTargetChoice::record()`, où le choix se **pose**. Il est
     * refusé pour une raison qui n'a rien d'esthétique : un item Pending peut être **repris**
     * (445.2.a → 358.5, « *the actions taken in this process are undone* »), et le cri serait alors
     * parti pour un choix défait — or rien dans ce moteur ne sait décrier un événement. Poser tard
     * est ce qui rend l'annulation gratuite.
     *
     * <a id="un-cri-par-cible"></a>
     * **UN cri par CIBLE RETENUE**, `sourceInstanceId` = l'objet choisi, `participants` = `[]`. La
     * 809.1.c compte « *each time* », donc un sort qui désigne deux unités les choisit deux fois ;
     * et l'objet est la **source** parce que c'est à lui que le fait arrive (383.4.a) — ce qui laisse
     * « *when you choose a friendly unit* » (`subject.object: filtered`) et « *when I am chosen* »
     * (`self`) entendre le même cri, chacun par son bout, comme `unit_readied` `#un-seul-point-de-passage`.
     *
     * **Le SIÈGE est le contrôleur de l'item** et jamais celui de l'objet : c'est *lui* qui choisit,
     * et les quatre écoutantes du corpus disent « *when **you** choose* » (`reference.role:
     * controller`). Une cible ennemie choisie par moi est donc bien mon fait.
     *
     * **Le point de passage est `ChainProcess::finalize()`**, qui sert les trois familles d'item —
     * une carte (`PlayCard::complete()`), une capacité activée par le même chemin, et une
     * **déclenchée** (`RiftboundPlayCardAction`, 383.3.b). Crier dans `complete()` aurait tu les
     * cibles des déclenchées, qui ciblent depuis la task-40 (355.5.b).
     */
    case Chosen = 'chosen';

    /**
     * 417 — une ou plusieurs cartes vont au **fond** de leur deck.
     *
     * ```
     * 417.1. Recycling cards is the action in which a player takes one or more cards from a
     *        specific zone and then puts it on the bottom of the corresponding deck.
     * 417.5. If 2 or more cards are Recycled to the Main Deck simultaneously, they are placed on
     *        the bottom of that deck in a random order.
     * ```
     *
     * <a id="un-cri-par-acte"></a>
     * ## UN cri par ACTE, jamais un par carte (⚖️ n°2, task-87)
     *
     * La forme de {@see self::Burn} `#un-cri-par-acte` au caractère près : `sourceInstanceId` vaut
     * `null` et les cartes recyclées voyagent en **participants**. La 417.1 décrit **une** action
     * qui déplace « *one or more cards* », et la 417.5 la traite comme simultanée — un cri par
     * carte ferait partir « *When you recycle one or more cards* » (`Karma, Channeler`) trois fois
     * sur un « *Recycle 3* », c'est-à-dire plus que la carte. Un filtre sur la sorte des cartes
     * (« *when you recycle a rune* », `Battle Mistress`) se lit sur les participants.
     *
     * **QUATRE sites crient**, et c'est la liste entière : le point de passage de la 417.5
     * ({@see \App\Plugin\Riftbound\Game\Action\Recycle::toMainDeck()}) en sert trois — la
     * prédiction (437.1), le Mulligan (117.3) et le Burn Out (432.2.b, qui recycle le Trash entier
     * en **un** acte) —, et la rune de la 164.2.b passe à côté
     * ({@see \App\Plugin\Riftbound\Game\Action\AddAbilities::recycle()}, 417.1.b), sa destination
     * étant le Rune Deck que `toMainDeck()` ne sert pas.
     *
     * **Le Mulligan crie PENDANT le Setup**, où aucun détecteur ne tourne : un fait sans écoutante
     * reste un fait, et le taire ici aurait fait de la 117.3 un recyclage d'une autre nature que
     * les trois autres.
     *
     * **Le SIÈGE est le PROPRIÉTAIRE** (417.1.c, « *each player recycles to their own decks* ») :
     * les quatre sites recyclent aujourd'hui les cartes de celui qui agit, donc les deux lectures
     * coïncident — c'est la règle qui décide, pas la coïncidence.
     */
    case Recycle = 'recycle';

    /**
     * 414 — un joueur prend une carte du dessus de son Main Deck et la met en main.
     *
     * ```
     * 414.1. Drawing a card takes a single card from a zone and adds it to the player's Hand.
     * ```
     *
     * <a id="un-cri-par-carte"></a>
     * ## UN cri par CARTE, et c'est l'inverse du Recycle (⚖️ n°3, task-87)
     *
     * La 414.1 écrit « *a single card* » : piocher trois cartes est trois pioches, et le corpus le
     * demande — `Frigid Jewel` (unl-074-219) écoute « *your **second** card each turn* », un rang
     * que le registre du tour (383.1, schéma 1.35) compte en **faits**. Un cri par acte ne saurait
     * pas dire laquelle est la seconde.
     *
     * **TROIS sites crient**, tous par le même point de passage
     * ({@see \App\Plugin\Riftbound\Game\Action\Draw::fromMainDeck()}) : la pioche de tour (315.4.b
     * par `TurnDraw`), un « *Draw N* » d'effet, et la repioche du Mulligan (117.2, qui appelle
     * l'action nue — « *a Mulligan must not burn out mid-Setup* »). Un Burn Out au milieu d'un
     * « *Draw 3* » (414.4) ne coupe rien : les cris partent carte par carte autour de lui.
     *
     * **La carte piochée est de l'Information Privée** (108.7), donc elle voyage en participant
     * d'un événement **interne** que nulle projection ne sert — `EmittedEvent` ne quitte jamais le
     * moteur, et aucun champ de `projection` ne le recopie.
     */
    case Draw = 'draw';

    /**
     * 344 — un **Showdown** commence à un Battlefield contesté.
     *
     * ```
     * 344. A Showdown begins when Control of a Battlefield is Contested during a Cleanup …
     * ```
     *
     * **La SOURCE est le carton du Battlefield** (107.2), le précédent exact de `Zaun Warrens` et
     * de son « *when you conquer here* » (`Conquered` `#participants`) : les écoutantes du corpus
     * disent « *when a showdown begins **here*** » (`subject.location: here`), donc le détecteur
     * compare la Location de l'écoutante à celle du fait par `EmittedEvent::concerns()`, et les
     * unités présentes sont les **participants**.
     *
     * **Il est crié pour le siège qui CONTESTE** (190.3.a.1) : c'est lui dont l'acte ouvre la
     * fenêtre, et c'est celui à qui la 345 donne le Focus.
     */
    case ShowdownStarted = 'showdown_started';

    /**
     * 466.1 — un **Combat** s'ouvre à un Battlefield contesté.
     *
     * ```
     * 466.1. Combat will open in one of two ways …
     * ```
     *
     * **DEUX VOIES, UN FAIT** (task-225, ⚖️ n°1 en A) : la 466.1 ouvre un Combat quand le Turn Player
     * initie un Showdown sur un Combat staged (`CombatProcess::open()`, qui crie celui-ci ou
     * `showdown_started` selon `asCombat`), ou quand un Combat se stage au Battlefield d'un Showdown déjà
     * ouvert (la promotion de la 323.13, `Cleanup::showdownBecomesCombat()`). Les deux crient par le même
     * émetteur, {@see \App\Plugin\Riftbound\Game\Combat\CombatOpening}. Un Combat n'est **pas** un
     * Showdown qui crierait deux fois — la 343.1 les met dans le même Showdown State et la 344 les
     * distingue par leur cause.
     *
     * **Sa source et ses participants sont ceux de `showdown_started`**, pour la même raison.
     */
    case CombatOpened = 'combat_opened';

    /**
     * 468.7 — le **Combat se termine**, à la fin de sa Resolution.
     *
     * ```
     * 468.7.   1. Combat ends.
     * 468.7.a. [les désignations tombent]
     * ```
     *
     * <a id="a-combat-i-was-in"></a>
     * ## « *a combat that I was in* » se lit sur les PARTICIPANTS et jamais sur la source
     *
     * Les deux écoutantes du corpus disent « *When a combat that I was in ends* »
     * (`subject.object: self`), donc l'unité doit se reconnaître dans le fait :
     * `participantInstanceIds` porte les unités des **deux** camps encore présentes, et la source
     * reste le carton du Battlefield — la forme de `combat_won` (468.3.c, `EmittedEvent`
     * `#participants`), qui laisse un « here » et un « me » entendre le même cri.
     *
     * <a id="une-unite-morte-ny-est-plus"></a>
     * ## Une unité MORTE dans ce Combat n'y écoute plus, et ce n'est pas un oubli
     *
     * Elle est au Trash quand la 468.7 arrive — le Combat Cleanup (468.1) l'y a envoyée —, donc sa
     * capacité n'est plus active sur le Board. Le *look-back* de la 808.1.d.3 est concédé au seul
     * `permanent_killed` (`looksBack()`), et l'ouvrir ici ferait écouter un objet qui n'existe plus
     * pour un fait qui ne le nomme pas. C'est le refus daté de `Mask Mother` (task-52) sous une
     * autre forme.
     *
     * **Il est crié APRÈS `combat_won` (468.3) et APRÈS le contrôle (468.5)**, parce que la 468.7
     * est l'étape 7 et que le règlement l'ordonne ainsi.
     */
    case CombatEnded = 'combat_ended';

    /**
     * 428 — une carte est placée en Banishment, depuis n'importe quelle zone.
     *
     * ```
     * 428.1.   Banishing is the action of placing a card from any other zone into Banishment.
     * 428.2.a. Banish is not a subset of Kill.
     * 428.2.b. Banish is not a subset of Discard.
     * ```
     *
     * <a id="ni-mort-ni-defausse"></a>
     * **Il ne double AUCUN des deux voisins**, et les deux lignes ci-dessus sont la raison :
     * `permanent_killed` (429) et `card_discarded` (423) ne partent pas quand une carte est bannie,
     * donc une écoutante de l'un des deux ne voit rien passer. C'est ce qui rend ce `case` nécessaire
     * plutôt que commode — sans lui, les deux écoutantes du corpus (`ven-143-166`, `ven-191-166`)
     * n'auraient aucun fait à entendre.
     *
     * <a id="un-cri-par-carte"></a>
     * **UN cri par CARTE**, la forme du Kill et non celle du Burn
     * ({@see \App\Plugin\Riftbound\Game\Action\Banish} `#un-cri-par-carte`) : la source est la
     * carte bannie, et le siège est son **contrôleur** à l'instant du fait — la carte, elle, part au
     * Bannissement de son **propriétaire** (108.6), deux lectures que la 189 distingue.
     *
     * **Un SEUL site crie** : {@see \App\Plugin\Riftbound\Game\Action\Banish::announce()}. La
     * sortie de Chain d'un `[Flow]` (829.1.b.1) n'en est pas un — c'est un **remplacement** de
     * destination au sein de la 359.3.d, pas la Game Action de la 428 ({@see \App\Plugin\Riftbound\Game\Action\LeaveChain}
     * `#la-sortie`), et lui donner ce cri ferait entendre un bannissement là où le règlement n'en
     * ordonne aucun.
     */
    case Banish = 'banish';

    /**
     * **422 — une carte est posée FACE CACHÉE à un Battlefield qu'on contrôle** (la Game Action
     * Hide, 422.1), et le vingt-septième émetteur de ce moteur.
     *
     * ```
     * 422.1.     Hiding a card is the act of placing a card facedown at a Battlefield you control.
     * 422.2.     Hiding is a Discretionary Action.
     * 811.1.c.1. Hide is not a subset of Play.
     * 811.1.c.2. Hiding a card does not open a chain.
     * ```
     *
     * <a id="ni-un-play-ni-une-defausse"></a>
     * **Il ne double AUCUN voisin**, et c'est la 811.1.c.1 qui le dit : cacher n'est pas jouer, donc
     * `card_played` (420.4.a) ne part pas ; la carte quitte une main sans être défaussée, donc
     * `card_discarded` (423) non plus. Le motif de `#ni-mort-ni-defausse` un cran plus haut,
     * appliqué à un troisième geste — sans ce `case`, `Katarina, Reckless` (unl-023-219, « *When you
     * hide a card, ready me* ») n'aurait aucun fait à entendre, et c'est la **seule** écoutante du
     * corpus.
     *
     * <a id="un-cri-par-carte-cachee"></a>
     * **UN cri par CARTE**, la forme du Kill et de la défausse : la source est la carte cachée, et le
     * siège est celui qui **accomplit** l'action (412.1), c'est-à-dire son contrôleur — la 107.3.c
     * n'ouvre la zone qu'à lui.
     *
     * Il est crié **APRÈS** le déplacement, la forme de la 423.1.b (« *executed after discarding has
     * occurred* ») et non celle du Kill (808.1.d.2, qui annonce avant) : un déclenchement qui
     * regarderait le plateau à cet instant doit y voir la Facedown Zone occupée
     * ({@see \App\Plugin\Riftbound\Game\Action\Hide} `#le-cri`).
     *
     * **Il ne regarde PAS en arrière** (`looksBack()` rend `false`) : la carte cachée est **sur le
     * Board** (107.3) au moment du fait, donc rien n'a quitté une zone qui écoute et il n'y a rien à
     * rattraper.
     */
    case CardHidden = 'card_hidden';

    /**
     * **319.6 / 124.1 — un Game Object QUITTE le Board** pour une zone hors Board (task-155).
     *
     * ```
     * 319.6. [A Cleanup becomes Outstanding] After any number of Game Objects enter or leave the Board
     * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
     *        Modifications of all kinds cease to be tracked on it in all capacities.
     * ```
     *
     * <a id="un-seul-point"></a>
     * **Il est crié au POINT COMMUN des changements de zone** (`ZoneTransfer` `#quitter-le-board`) et
     * non par action : le Kill, le Bannissement, le retour en main, le recyclage et le placement en
     * sortent tous, et une écoutante (`Treasure Trove`, « *When this leaves the board* ») doit les
     * entendre tous sans qu'aucune action ait à s'en souvenir. Il **double** donc `permanent_killed`,
     * `banish` ou `returned` à chaque sortie, et c'est exact : ce sont deux faits distincts d'un même
     * geste — la mort et la sortie —, que deux capacités différentes écoutent.
     *
     * <a id="quitter-regarde-en-arriere"></a>
     * **Il regarde en arrière** (`looksBack()` rend `true`), le second après la mort : il part APRÈS
     * le déplacement, donc l'objet n'est plus dans une zone qui écoute quand le détecteur le lit. La
     * 359.3.f.3 fixe ce qu'une telle capacité lit — l'information de la condition de déclenchement,
     * relevée **quand elle est remplie** — et le siège de l'événement porte le contrôleur d'avant.
     * Le numéro retenu est la 319.6, qui nomme le fait ; le dictionnaire citait la 351.1 (« *Permanents
     * become Game Objects when Played* »), qui ne parle que de l'entrée.
     */
    case LeftBoard = 'left_board';

    /** Le numéro de règle qui fait arriver cet événement. */
    /**
     * <a id="des-degats-infliges"></a>
     * **418 — une unité SUBIT des dégâts** (task-157, `Imperial Decree` : « *When any unit takes
     * damage this turn, kill it* »).
     *
     * ```
     * 418.1.e.1. Only Valid Damage is Dealt.
     * ```
     *
     * Crié par les TROIS sites où un dégât se marque — un sort ou une capacité
     * (`EffectExecutor::dealDamage()`), une répartition (`dealSplit()`) et le Combat Damage Step
     * (`CombatProcess`, 467.2.d) —, APRÈS le marquage et seulement pour un dégât non nul : un
     * dégât entièrement prévenu n'est pas infligé (418.1.e.1, 438.4). L'objet du fait est l'unité
     * blessée ; le siège est celui qui inflige (418.6.b.4). Il ne regarde pas en arrière : l'unité
     * est encore sur le Board quand le détecteur la lit — la mort éventuelle vient au Cleanup.
     */
    case DamageDealt = 'deal_damage';

    /**
     * <a id="une-activee-a-resolu"></a>
     * **377.2.a — « *When you use an activated ability of a gear* »** (`Prize of Progress`, task-171).
     *
     * ```
     * 377.2.   Card text will refer to activating Activated Abilities with the word "use" or "play."
     * 377.2.a. If "using" or "playing" an Activated Ability is part of a trigger condition, that
     *          condition is fulfilled when the Activated Ability resolves.
     * 430.2.   Triggered and activated abilities that Add resources resolve as soon as they are
     *          finalized.
     * ```
     *
     * **Crié à la RÉSOLUTION**, par `PlayCard::resolveTopItem()`, le site unique où un item de la
     * Chain résout — la source en `sourceInstanceId`, et le fait `of_gear` quand elle est un gear
     * ({@see EventFact::OfGear}). Seul un item que la 402.1 a posé (`ChainItem::isAnActivation()`)
     * le crie : une déclenchée ne s'« utilise » pas.
     *
     * <a id="pas-un-add"></a>
     * **Une capacité d'`[Add]` ne le crie PAS, et c'est nommé** : la 430.2 la fait résoudre hors de la
     * Chain, dès la finalisation, et la 445.2.a laisse défaire un paiement — rune tapée comprise
     * (`AddAbilities` `#undo`) —, donc un Add défait n'a « pas été utilisé » et le crier
     * déclencherait une capacité sur un fait que la règle reprend. Le moteur ne le crie donc que pour
     * les capacités qui passent par la Chain ; une activée d'Add d'un gear (`Ancient Henge`) ne fait
     * pas grandir `Prize of Progress`, soit MOINS que la carte, jamais plus.
     */
    case AbilityActivated = 'ability_activated';

    /**
     * <a id="une-might-reduite"></a>
     * **479.4 — un effet RÉDUIT la Might d'une unité** (task-223, `Ahri, Confident` : « *When you reduce the Might of
     * an enemy unit here by 1 or more, give me +1 [M] this turn* »).
     *
     * ```
     * 479.4.a.   This layer deals with the mathematics of increasing and decreasing the numeric values of the traits
     *            of Game Objects.
     * 479.4.e.2. 2. Decreases
     * ```
     *
     * Crié par le site unique où un effet pose un modificateur arithmétique NÉGATIF sur une unité
     * (`EffectExecutor::modify()`), APRÈS la pose et seulement pour un montant d'au moins 1 : un effet posé à `0`
     * (le plancher de la 479.4.b, `#snapshot`) ne réduit rien. L'objet du fait est l'unité ; le siège est le contrôleur
     * de l'effet qui réduit (« *you* ») ; le fait porte le montant (`EventFact::ReducedBy`) et la Location de l'unité
     * (`EventFact::At`, « *here* »). Une baisse continue d'une passive (363) n'est pas un effet qui « réduit » à un
     * instant : elle ne crie pas. Il ne regarde pas en arrière : l'unité est sur le Board quand le détecteur la lit.
     *
     * <a id="deux-lectures-dun-identifiant"></a>
     * ⚠️ **Le même identifiant a DEUX lectures, et aucune ne lit l'autre** : `ChosenInstruction::MightReduced` (370.1,
     * task-197) est l'INSTRUCTION « *give me -[M]* » qu'un Replacement « *that chooses me* » remplace (`Gangplank,
     * Naval`) — remplacée, elle ne pose rien et ce fait n'est pas crié ; celui-ci est le FAIT qu'un effet a réduit.
     * `EventDictionary.json` le disait `triggerable` sans émetteur : corrigé avec lui, ses paramètres posés.
     */
    case MightReduced = 'might_reduced';

    public function rule(): string
    {
        return match ($this) {
            self::CardPlayed => '353',
            // 329.3 — la finalisation elle-même, et jamais la résolution (`#finalisee-nest-pas-resolue`).
            self::CardFinalized => '329.3',
            self::Reveal => '425',
            self::Burn => '441',
            self::Held => '471.2',
            self::PermanentKilled => '429',
            self::CardDiscarded => '423',
            self::CardHidden => '422',
            self::UnitBuffed => '427',
            self::BuffSpent => '702.2.b',
            self::BecameMighty => '709',
            self::Attached => '435',
            self::MoveCompleted => '455',
            self::GainsAttackerDesignation => '466.2.c',
            self::GainsDefenderDesignation => '466.2.c.2',
            self::CombatWon => '468.3',
            self::Conquered => '471.1',
            self::BecameEmpowered => '442.2.a',
            self::UnitStunned => '424.1',
            // Aucune Game Action ne nomme un « retour en main » — voir `#pas-de-numero`.
            self::Returned => '124.1',
            // Pas une Game Action non plus : une STRUCTURE de tour (`#une-phase-nest-pas-un-objet`).
            self::BeginningPhaseStarted => '315.2',
            self::EndingStepStarted => '317.1',
            self::MainPhaseStarted => '316.4',
            self::UnitReadied => '416',
            self::UnitExhausted => '415',
            self::Chosen => '355.8',
            self::Recycle => '417',
            self::Draw => '414',
            self::ShowdownStarted => '344',
            self::CombatOpened => '466.1',
            self::CombatEnded => '468.7',
            self::Banish => '428',
            self::LeftBoard => '319.6',
            self::DamageDealt => '418',
            self::AbilityActivated => '377.2.a',
            self::MightReduced => '479.4',
        };
    }

    /**
     * L'objet auquel ce fait est arrivé peut-il avoir **quitté** sa zone d'écoute avant qu'on lise
     * l'événement ? (808.1.d.3, `#look-back`)
     *
     * `true` pour la seule mort, et c'est une réponse étroite exprès. Le détecteur cherche des
     * oreilles dans les zones durables (`RiftboundTriggerDetector` `#ou`) ; y ajouter en bloc les
     * objets que les événements nomment ferait écouter un **sort** à son propre `card_played`
     * depuis la Chain, ce que la 383.4.a réserve aux permanents entrés sur le Board. Une carte
     * morte, elle, a une capacité qui était active sur le Board à l'instant du fait — c'est
     * précisément ce que la règle demande de noter avant de la déplacer.
     */
    public function looksBack(): bool
    {
        return $this === self::PermanentKilled || $this === self::LeftBoard;
    }

    /**
     * <a id="arrive-au-trash"></a>
     * **Ce fait POSE-t-il son objet au Trash ?** (383.2.c.1, task-178) — `true` pour la seule
     * défausse : la 423 envoie la carte de la main au Trash, et « *When you discard me* » se remplit
     * à l'instant où elle y entre. La mort n'en est pas, bien qu'elle finisse au Trash : la 808.1.d.2
     * pose sa capacité AVANT le déplacement, depuis le Board, et `looksBack()` la rattrape là.
     */
    public function arrivesInTheTrash(): bool
    {
        return $this === self::CardDiscarded;
    }

    /**
     * L'événement, ou `null` si aucun pas de ce moteur ne le produit.
     *
     * `tryFrom()` sous un autre nom, et il porte le sens : « ça n'arrive pas ici » est une réponse
     * normale que la couverture compte, pas une erreur à lever (`#pas-un-emetteur`).
     */
    public static function emitted(string $eventId): ?self
    {
        return self::tryFrom($eventId);
    }
}
