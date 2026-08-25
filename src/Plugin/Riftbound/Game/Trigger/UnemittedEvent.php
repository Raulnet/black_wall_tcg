<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Les événements que le corpus écoute et que ce moteur n'émet pas** — le complément exact de
 * `GameEvent`, et la table de « qui produirait quoi » que la décision du 2026-08-16 exigeait.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi une table, et pas une intuition
 *
 * Jusqu'ici, « cet événement n'est pas dans `GameEvent` » suffisait à refuser la carte entière.
 * C'était juste dans un sens et faux dans l'autre : `Traveling Merchant` (« *When I move, you may
 * discard 1 to draw 1* ») était injouable alors que **jouer** l'unité ne ment sur rien — elle entre
 * sur le Board, ce que la 359.2.c décrit et que ce moteur fait. Ce qui mentirait serait de la
 * laisser **bouger**, puisque le Move produirait le fait dont personne ne crie l'événement.
 *
 * Cet enum est ce qui rend la distinction calculable : chaque événement y porte le **producteur**
 * que ce moteur lui connaît (`EventProducer`), donc le refus peut se poser sur l'action plutôt que
 * sur la carte. Les trois issues sont documentées sur `EventProducer` `#grain`.
 *
 * <a id="ferme"></a>
 * ## Fermé sur le corpus, et vérifié
 *
 * Les 34 événements que les artefacts CardAst emploient se répartissent **sans reste** entre
 * `GameEvent` (4, qui ont un émetteur) et cet enum (30, qui n'en ont pas) —
 * `UnemittedEventTableTest` le vérifie sur les artefacts eux-mêmes plutôt que sur une liste
 * recopiée. Un set qui arriverait avec un événement neuf fait donc rougir ce test, et **en
 * attendant** la carte est refusée : `of()` rend `null` et le compilateur retombe sur son refus
 * historique, ce qui est le comportement sûr (`EventProducer` `#conservateur`).
 *
 * <a id="date"></a>
 * ## Chaque verdict est daté du moteur qui le porte
 *
 * Un `NoProducer` dit « aujourd'hui, rien ne fait arriver ça ici » — pas « la règle l'interdit ».
 * Écrire le handler `stun` (423) déplace `unit_stunned` vers `EngineFact` et **referme** les cartes
 * qui l'écoutent. C'est la re-mesure que la task-18 doit faire en livrant les émetteurs de combat,
 * et c'est pourquoi `riftbound:effects:coverage` compte ces cartes dans une colonne à elles.
 */
enum UnemittedEvent: string
{
    /**
     * 399 / 429 — une capacité activée est posée sur la Chain et traitée.
     *
     * **Ambigu, donc refusé** (`EventProducer` `#conservateur`). Les seules capacités activées de ce
     * moteur sont les deux de la 164.2 que porte toute rune de base, et la 429.2 les fait résoudre
     * **hors** de la Chain — sous la lettre du dictionnaire (« *put on the Chain and processed* »),
     * aucune n'est donc produite. Mais le fait « un joueur a activé une capacité » se produit bel et
     * bien à chaque Main Phase, et trancher que non pour une seule carte du corpus ne vaut pas le
     * risque.
     */
    case AbilityActivated = 'ability_activated';

    /**
     * 434 — deux cartes sont liées, l'une devenant Attached et l'autre Top-Most.
     *
     * 434.2.a : « *Players may only Attach cards when directed to by Game Effects.* » Aucun
     * `effectId` d'attachement n'a de handler, et `CardInstance::attachTo()` n'a **aucun appelant**
     * dans le moteur — la vacuité est vérifiable par un grep.
     */
    case Attach = 'attach';

    /**
     * 427 — une carte est placée en Banishment.
     *
     * 427.4.a : Limited Action, réservée aux Game Effects. La zone `Banishment` existe sur
     * `Player`, et **rien** ne l'écrit hors d'un test de sérialisation.
     */
    case Banish = 'banish';

    /**
     * 441.2.a — le moment où un objet devient Empowered, que la règle nomme explicitement comme un
     * événement référençable.
     *
     * 441.3.a : Limited Action réservée aux Game Effects, et aucun handler `empower` n'existe.
     */
    case BecameEmpowered = 'became_empowered';

    /**
     * 709 — « *A Unit "becomes Mighty" at the moment its Might **changes** from being less than 5 to
     * being 5 or greater.* »
     *
     * C'est un **changement**, pas un seuil : une unité imprimée à 5 qui entre sur le plateau ne
     * devient pas Mighty, elle l'est déjà (l'exemple de la 709 le dit).
     *
     * <a id="le-fait-arrive-desormais"></a>
     * **LE FAIT SE PRODUIT DEPUIS LE 2026-08-25, et cette ligne reste** — c'est le premier cas du
     * dépôt où « vacuité » cesse d'être vrai sans que la classification bouge. La tranche 1 de la
     * task-23 fait appliquer `[Assault X]` (807) et `[Shield X]` (814), donc une unité à 3 Might
     * désignée attaquante avec `[Assault 2]` **franchit** 5 au milieu d'un Combat, et le fait de la
     * 709 arrive pour de bon.
     *
     * Ce qui manque n'est donc plus le **fait** mais l'**émetteur**, et c'est exactement ce que le
     * cas 1 juge (`EventProducer` `#vacuite`) : il faudrait un détecteur de transition — lire la
     * Might avant et après chaque changement de désignation — que rien ne porte. Les quatre
     * capacités qui écoutent restent donc inertes, leurs cartes jouables, et le jour où cet émetteur
     * naît elles reviennent au refus. La prédiction d'origine (« la tranche 2 sera la première où
     * une Might puisse franchir 5 ») était fausse d'une tranche, et elle est corrigée plutôt
     * qu'effacée.
     *
     * <a id="became-mighty-relu"></a>
     * **RELU À LA TRANCHE 2 (2026-08-25), et le refus est RECONDUIT avec son motif.** Un second
     * producteur du fait est né — le `modifier` arithmétique à durée : « *A unit with a base Might
     * of 3 … "A unit gets +3 [M] this turn." As that spell resolves, its Might changes from 3 to 6,
     * and it becomes **Mighty*** » (710, l'exemple du règlement mot pour mot). La règle de
     * `#grain-action` cas 3 s'applique donc pleinement : un handler sans son cri ment.
     *
     * **Le cri n'est pas écrit, et c'est parce qu'il serait PARTIEL.** La 709 dit « *at the moment
     * its Might changes* », et ce moteur fait changer une Might depuis **deux** endroits qui n'ont
     * aucun point de passage commun — la résolution d'un `modifier` (`EffectExecutor`) et la pose
     * d'une désignation par le Cleanup (323.2) — auxquels s'ajouteront un compteur de Buff
     * (tranche 3) et un mot-clef accordé (tranche 4). Un détecteur écrit dans le seul handler de
     * cette tranche crierait pour un sort et se tairait pour un `[Assault 2]`, ce qui est **pire**
     * qu'un silence : une carte qui écoute partirait une fois sur deux, et rien ne dirait laquelle.
     *
     * Ce qui le débloque est nommé : un point de passage unique qui compare la Might **avant et
     * après** chaque changement d'état — le Cleanup est le seul candidat, la 319 en rendant un
     * Outstanding après chaque Move, résolution et transition —, ce qui demande de **retenir** qui
     * était Mighty, donc un champ de plus dans le snapshot. Il arrive avec les quatre producteurs,
     * pas avec le deuxième.
     */
    case BecameMighty = 'became_mighty';

    /** 315.2 — la Beginning Phase d'un joueur commence, à chaque tour. */
    case BeginningPhaseStarted = 'beginning_phase_started';

    /**
     * 702.2.b — un compteur de Buff est retiré en étant **dépensé**.
     *
     * <a id="buff-spent-relu"></a>
     * **Le motif a changé le 2026-08-25, et le verdict pas.** Il disait « il n'y a pas de compteur
     * à dépenser : rien n'en pose » ; la tranche 3 de la task-23 pose des compteurs (426,
     * `GameEvent::UnitBuffed`), donc l'argument est mort et la ligne reste — ce qui manque
     * désormais est le **geste** : aucun handler `spend_buff`, et la 702.2.b en fait un retrait que
     * seul un Game Effect ordonne. Quatre cartes du corpus portent un `spend_buff` en effet, toutes
     * refusées par ailleurs (`determiner:any`, `reference` de la 355.15), et douze de plus le
     * portent comme **coût** (357.2, un autre chantier).
     *
     * C'est la seconde fois que ce fichier remplace un motif sans déplacer une ligne, et c'est ce
     * que `EventProducer` `#vacuite` demande de refaire à chaque chantier : un `NoProducer` est daté
     * du moteur qui le porte, jamais une propriété de la règle.
     */
    case BuffSpent = 'buff_spent';

    /**
     * 440 — les N cartes du dessus du Main Deck partent au trash, observé plutôt qu'exécuté.
     *
     * Aucun handler `burn`. **À ne pas confondre avec le Burn Out** (431, deck vide), qui lui se
     * produit — le dictionnaire d'événements les sépare exprès, et `BurnOut` ne défausse rien du
     * dessus du deck.
     */
    case Burn = 'burn';

    /**
     * 421 — une carte est posée face cachée à un Battlefield qu'on contrôle.
     *
     * L'action Hide est **discrétionnaire** (421.2) et n'est pas écrite : rien ne peuple la
     * `FacedownZone`, ce que `.agent/roadmap.md` nomme déjà comme le verrou de la 811.
     */
    case CardHidden = 'card_hidden';

    /**
     * Une carte est vue en regardant le dessus du deck sans la piocher.
     *
     * **Aucune règle ne nomme ce moment** — le dictionnaire le dit lui-même —, et rien ici ne
     * regarde le dessus d'un deck.
     */
    case CardSeenWhileLooking = 'card_seen_while_looking';

    /**
     * 355.7-355.10 — un Game Object est choisi comme cible.
     *
     * **Produit depuis la task-16** : le producteur de la 355.8 existe, sept sorts du corpus visent,
     * et `RiftboundTargetChoice` fait le choix. Le fait se produit à chaque sort ciblé.
     */
    case Chosen = 'chosen';

    /** 318 — un Cleanup commence, ce qui arrive après chaque Move, résolution et transition (319). */
    case CleanupStarted = 'cleanup_started';

    /** 466.7 — « *1. Combat ends.* », l'étape que la 466.7.b désigne comme le moment d'accroche. */
    case CombatEnded = 'combat_ended';

    /** 465 / 323.13 — un Combat s'ouvre à un Battlefield contesté (`CombatProcess::open()`). */
    case CombatOpened = 'combat_opened';

    /** 466.3 — un joueur gagne un Combat au Combat Result de la Resolution Step. */
    case CombatWon = 'combat_won';

    /**
     * 469.1 — un joueur Score en prenant le contrôle d'un Battlefield qu'il n'a pas scoré ce tour.
     *
     * Le plus écouté des événements sans émetteur (30 cartes), et il se produit **vraiment** depuis
     * la task-06 : la remesure CPU vs CPU compte 30 parties sur 30 finies par les points.
     */
    case Conquered = 'conquered';

    /** 413 — un joueur pioche. 413.2.a en fait une pioche par tour, sans que personne la demande. */
    case Draw = 'draw';

    /**
     * 464.2.c — une unité gagne la désignation d'Attacker.
     *
     * **Le contre-exemple qui borne le cas 2**, et il en faut trois pour le voir : la 464.2.c.3
     * désigne d'un coup **toutes** les unités du Contested Battlefield, la 464.2.c.3.a en désigne
     * une qui y arrive plus tard — par un Move **ou** par la 355.2, qui pose une unité directement
     * à un Battlefield — et la 323.2 l'écrit au Cleanup. Retenir le Standard Move d'une unité ne
     * l'empêcherait donc pas de gagner la désignation.
     */
    case GainsAttackerDesignation = 'gains_attacker_designation';

    /**
     * 464.2.c.2 — une unité gagne la désignation de Defender.
     *
     * Le cas motivant de la task-18 (`Overzealous Fan`, sfd-128-221) et le cas 3 canonique : la
     * 464.2.c.1 fait de l'Attacker celui qui a appliqué Contested, donc **on défend parce que
     * l'adversaire attaque**. Il n'y a aucune action du contrôleur à retenir.
     */
    case GainsDefenderDesignation = 'gains_defender_designation';

    /**
     * 351.1 — le pendant symétrique : un Game Object cesse d'en être un.
     *
     * Se produit à chaque Kill (`Game/Action/Kill`), qui envoie le permanent au Trash à la
     * sous-étape 323.5.
     */
    case LeftBoard = 'left_board';

    /** 316 — le début de la Main Phase, à chaque tour. */
    case MainPhaseStarted = 'main_phase_started';

    /**
     * La Might d'un objet change (couche arithmétique).
     *
     * Même vacuité que `BecameMighty`, dont la 709 fait la décomposition (« un changement + un test
     * de seuil ») : rien ici ne modifie une Might.
     */
    case MightChanged = 'might_changed';

    /**
     * 453 — une action de Move se termine, et un Cleanup suit.
     *
     * <a id="le-cas-2"></a>
     * **Le seul événement du corpus dont l'unique producteur soit une action discrétionnaire de
     * l'objet lui-même**, et donc le seul qui puisse être retenu :
     *
     * - le **Standard Move** (144) le produit, et son coût est d'épuiser l'unité qui bouge (144.2) —
     *   personne d'autre ne le déclenche ;
     * - le handler d'effet `move` n'existe pas (`riftbound:effects:coverage`, motif
     *   `unsupported_effect: move`), donc aucun sort ne déplace ;
     * - un **Recall** n'est pas un Move (456), ce que la règle prend soin d'écrire — les recalls du
     *   Cleanup (323.7) et du Combat (466.1.a.2) ne produisent donc pas ce fait ;
     * - le Move simultané de la 144.3 est écarté (`StandardMove` `#ecarte`), et resterait de toute
     *   façon le Move de l'unité elle-même.
     */
    case MoveCompleted = 'move_completed';

    /**
     * 416 — des cartes retournent au fond de leur deck.
     *
     * **Deux producteurs, tous deux écrits** : la 164.2.b recycle une rune au fond du Rune Deck
     * (416.1.b, `Game/Action/Recycle`) et le Mulligan de la 117 recycle les cartes écartées au fond
     * du Main Deck (416.5, `PerformMulligan`).
     */
    case Recycle = 'recycle';

    /**
     * Une carte est renvoyée **en main** — distinct d'un Recall (454-458), qui va toujours à la
     * Base.
     *
     * Aucun handler `return` (`unsupported_effect: return`, 17 cartes).
     */
    case Returned = 'returned';

    /**
     * 424 — une carte est présentée à tous les joueurs depuis une zone privée.
     *
     * 424.2.a : Limited Action réservée aux Game Effects, et aucun handler `reveal`.
     */
    case Reveal = 'reveal';

    /** 344 — un Showdown commence, de Combat (465) ou non (348.2). Écrit par la task-06. */
    case ShowdownStarted = 'showdown_started';

    /**
     * 415 — un Game Object est marqué Ready.
     *
     * 415.3.a le fait arriver **tout seul** à chaque Awakening Phase (`Game/Action/ReadyAll`), et le
     * handler `ready` existe par ailleurs.
     */
    case UnitReadied = 'unit_readied';

    /**
     * 423 — une unité est rendue Stunned.
     *
     * 423.2.a : Limited Action réservée aux Game Effects, et aucun handler `stun`.
     */
    case UnitStunned = 'unit_stunned';

    /**
     * L'événement, ou `null` si ce vocabulaire ne le connaît pas.
     *
     * `tryFrom()` sous un autre nom, et il porte le sens : un identifiant inconnu **doit** faire
     * refuser la carte, parce qu'on ne sait alors rien de son producteur (`EventProducer`
     * `#conservateur`).
     */
    public static function of(string $eventId): ?self
    {
        return self::tryFrom($eventId);
    }

    /**
     * Ce qui, dans ce moteur, ferait arriver ce fait — le verdict de la décision du 2026-08-16.
     *
     * Le `match` est exhaustif par construction : ajouter un `case` sans lui donner de verdict ne
     * compile pas, ce qui est exactement la garantie qu'on veut d'une table.
     */
    public function producer(): EventProducer
    {
        return match ($this) {
            self::MoveCompleted => EventProducer::OwnStandardMove,

            self::Attach,
            self::Banish,
            self::BecameEmpowered,
            self::BecameMighty,
            self::BuffSpent,
            self::Burn,
            self::CardHidden,
            self::CardSeenWhileLooking,
            self::MightChanged,
            self::Returned,
            self::Reveal,
            self::UnitStunned => EventProducer::NoProducer,

            self::AbilityActivated,
            self::BeginningPhaseStarted,
            self::Chosen,
            self::CleanupStarted,
            self::CombatEnded,
            self::CombatOpened,
            self::CombatWon,
            self::Conquered,
            self::Draw,
            self::GainsAttackerDesignation,
            self::GainsDefenderDesignation,
            self::LeftBoard,
            self::MainPhaseStarted,
            self::Recycle,
            self::ShowdownStarted,
            self::UnitReadied => EventProducer::EngineFact,
        };
    }

    /** Le numéro de règle qui définit ce fait — celui que le dictionnaire d'événements cite. */
    public function rule(): string
    {
        return match ($this) {
            self::AbilityActivated => '399',
            self::Attach => '434',
            self::Banish => '427',
            self::BecameEmpowered => '441.2.a',
            self::BecameMighty => '709',
            self::BeginningPhaseStarted => '315.2',
            self::BuffSpent => '702.2.b',
            self::Burn => '440',
            self::CardHidden => '421',
            self::CardSeenWhileLooking => '—',
            self::Chosen => '355.8',
            self::CleanupStarted => '318',
            self::CombatEnded => '466.7',
            self::CombatOpened => '465',
            self::CombatWon => '466.3',
            self::Conquered => '469.1',
            self::Draw => '413',
            self::GainsAttackerDesignation => '464.2.c',
            self::GainsDefenderDesignation => '464.2.c.2',
            self::LeftBoard => '351.1',
            self::MainPhaseStarted => '316',
            self::MightChanged => '710',
            self::MoveCompleted => '453',
            self::Recycle => '416',
            // Aucune règle ne nomme un « retour en main » : la 454-458 ne couvre que le Recall,
            // qui va toujours à la Base. Le dictionnaire d'événements l'écrit déjà.
            self::Returned => '—',
            self::Reveal => '424',
            self::ShowdownStarted => '344',
            self::UnitReadied => '415',
            self::UnitStunned => '423',
        };
    }
}
