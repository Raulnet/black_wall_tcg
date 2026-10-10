<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\ActivationRestriction;

/**
 * **Pourquoi cette carte-ci n'est pas offerte** — le vocabulaire fermé que la projection sert au
 * navigateur, et que la console du joueur imprime tel quel.
 *
 * <a id="ferme"></a>
 * ## Fermé, et composé par le moteur — jamais par le client
 *
 * Un motif est un **identifiant**, pas une phrase. Le navigateur l'imprime sans le traduire et sans
 * en fabriquer un second : composer « tu ne peux pas jouer ça parce que… » côté client demanderait
 * de connaître les règles, ce que `docs/getdesign.md` §12.12 lui interdit — c'est la même
 * discipline que l'offre du moteur, dont le front **compose** un identifiant sans dériver aucune
 * légalité (`RiftboundSessionProjection` `#plus-de-legalactions`).
 *
 * <a id="deux-sources"></a>
 * ## Deux sources de motifs, et l'autre n'est pas ici
 *
 * La couche `not_executable` (340.1) tire son motif d'`EffectCompilationRefusal` et non de cet
 * enum, **délibérément** : c'est le vocabulaire que `riftbound:effects:coverage` compte, et le
 * recopier ici en produirait une seconde liste qui divergerait au premier motif ajouté. Le joueur
 * lit donc `unemitted_event` — le mot exact de la mesure et de `.agent/roadmap.md`.
 *
 * <a id="homonymes"></a>
 * ## Cinq valeurs partagent leur orthographe avec `RefusalCode`, et c'est voulu
 *
 * `not_your_seat`, `not_a_reaction`, `no_legal_target`, `nobody_is_awaited` et `cost_not_payable`
 * y répondent de la même règle. Les deux enums restent **séparés** parce qu'ils répondent à deux
 * moments : `RefusalCode` nomme un refus **après** qu'un siège a posté quelque chose (il naît d'un
 * `throw`, et `RefusalCodeTest` le vérifie site par site), celui-ci nomme une absence d'offre
 * **avant** tout geste. Les fusionner ferait de `RefusalCode` un vocabulaire dont la moitié des
 * valeurs n'aurait aucun `throw`, ce que son propre contrat refuse.
 */
enum UnplayableReason: string
{
    /** 351 / 179 — ni unité ni sort : rien ne la joue depuis une main (le Gear, 148.1.a.1). */
    case NotPlayableFromHand = 'not_playable_from_hand';

    /**
     * 163.2 — le coût n'est pas **lisible**, donc pas payable : un Power « un de chaque » né d'une
     * addition de deux couleurs, ou un Power sans domaine (`CardCost::isRepresentable()`). Le `[C]`
     * d'une carte bi-domaine n'y tombe plus depuis la task-163 : la 135.2.e.6.c le lit « l'un ou
     * l'autre » (`CardCost` `#lun-ou-lautre`), et aucune carte imprimée du corpus n'a ce motif.
     *
     * **Distinct de `CostNotPayable` exprès**, et c'est la distinction qui compte le plus pour un
     * joueur : celui-ci ne s'ouvrira jamais dans cette partie, l'autre s'ouvre en préparant une
     * rune. Les confondre ferait attendre un tour qui n'arrivera pas.
     */
    case CostNotRepresentable = 'cost_not_representable';

    /** 445 — aucune façon de payer le Total Cost avec ce que ce siège a sur son plateau. */
    case CostNotPayable = 'cost_not_payable';

    /** 355.8 — « *valid choices must be made for all targets* », et il n'y a rien à viser. */
    case NoLegalTarget = 'no_legal_target';

    /**
     * 355.2 / 054.2 — « *For Units, choose a valid **Location*** », et une passive les a toutes
     * retirées (054.1). Le jumeau exact de `NoLegalTarget` sur l'autre choix de l'étape 2, et il
     * partage sa couche pour la même raison : il s'ouvre quand le PLATEAU change — un Conquer, ou
     * la mort de la carte qui ferme son lieu —, jamais de lui-même.
     *
     * `Perched Grimwyrm` (sfd-015-221) en est le premier occupant : « *Play me only to a
     * battlefield you conquered this turn* » ne laisse **aucune** case avant le premier Conquer du
     * tour, la Base comprise.
     */
    case NoLegalLocation = 'no_legal_location';

    /** 303 — rien n'attend un joueur : une tâche imposée attend le moteur, ou la partie est finie. */
    case NobodyIsAwaited = 'nobody_is_awaited';

    /** 117 — la partie attend le Mulligan de ce siège, et rien d'autre. */
    case AwaitingMulligan = 'awaiting_mulligan';

    /** 316.5.b / 312.1 — c'est un autre siège qu'on attend. */
    case NotYourSeat = 'not_your_seat';

    /** 355.8 — une carte en cours de jeu attend sa cible : c'est la seule question ouverte. */
    case AwaitingTarget = 'awaiting_target';

    /** 445 — une carte en cours de jeu attend son paiement (354.1, l'état est Closed). */
    case AwaitingPayment = 'awaiting_payment';

    /**
     * 423.1.a — une **résolution en cours** attend qu'on lui désigne une carte à défausser.
     *
     * Distinct d'`AwaitingTarget` alors que les deux disent « une question est ouverte », et pour
     * la raison qui vaut partout dans ce vocabulaire fermé : le client **imprime l'identifiant** et
     * un joueur qui le cherche doit tomber sur la bonne règle. Une cible se choisit à l'étape 2 du
     * Process of Play, avant de payer ; une défausse au milieu d'une résolution (340.1), et rien de
     * ce que le joueur tient ne se joue tant qu'il n'a pas répondu.
     */
    case AwaitingChoice = 'awaiting_choice';

    /** 338.1.a.2 — la Chain existe, et cette carte ne porte pas `[Reaction]` (813). */
    case NotAReaction = 'not_a_reaction';

    /** 308.1.a — un Showdown est ouvert, et cette carte ne porte ni `[Action]` ni `[Reaction]`. */
    case NotAnAction = 'not_an_action';

    /**
     * **827.1.c.1 / 377.2.b** — la source de cette capacité est **déjà Empowered**, donc son
     * `[Empower]` ne peut pas être activé.
     *
     * <a id="le-premier-motif-hors-main"></a>
     * **Le premier motif de ce vocabulaire qui ne parle PAS d'une carte de la main**, et c'est ce
     * qui l'a fait entrer : il décrit un geste sur une carte déjà posée (une **activation**), servi
     * par `gestures` et jamais par `seats[i].hand[].unplayable`. Le vocabulaire est resté le même
     * plutôt que d'en ouvrir un second — le client imprime l'identifiant sans le traduire, donc
     * deux listes de motifs pour un même champ seraient deux choses à tenir d'accord
     * (`RiftboundSeatGestures` `#unavailable`).
     *
     * **Il nomme l'ÉTAT et non la règle**, la stance de `RefusalCode::CardAlreadyEmpowered` : un
     * `use_restricted` générique aurait été exact et muet, alors qu'un joueur qui lit
     * `already_empowered` sait immédiatement ce qui bloque et peut le chercher au règlement.
     */
    case AlreadyEmpowered = 'already_empowered';

    /**
     * **812.1.c / 377.2.b** — la capacité `[Legion]` de cette source n'est pas Active : aucune AUTRE
     * carte n'a été Finalized par son contrôleur ce tour-ci (task-144). La couche est
     * `restricted` comme pour `already_empowered`, et ce qui l'ouvre est un geste du même joueur
     * — jouer une carte —, jamais le pas suivant.
     */
    case NoOtherCardPlayed = 'no_other_card_played';

    /**
     * **377.2.b** — « *Use this ability only while I'm at a battlefield* » : la source n'est à aucun
     * Battlefield (task-148, {@see ActivationRestriction::AtABattlefield}). Couche `restricted` :
     * ce qui l'ouvre est un Move de la source.
     */
    case NotAtABattlefield = 'not_at_a_battlefield';

    /** 377.2.b (task-165) — « *Use only once per turn* » : la capacité a déjà servi ce tour. */
    case AlreadyUsedThisTurn = 'already_used_this_turn';

    /** 377.2.b / 420.4.b (task-170) — le fait que la capacité exige n'a pas eu lieu ce tour. */
    case TurnHistoryNotMet = 'turn_history_not_met';

    /**
     * **054.1 — ce JOUEUR s'est vu retirer le droit de jouer cette carte** (schéma 1.54, task-145) :
     * « *opponents can't play cards this turn* » (`Brynhir Thundersong`). Couche `restricted` —
     * ce qui l'ouvre n'est pas le pas suivant mais la fin du tour (317.2.c) —, et le détail porte
     * le droit retiré ({@see \App\Plugin\Riftbound\Game\PlayerRestriction}).
     */
    case PlayForbidden = 'play_forbidden';

    /**
     * **144 — « *They can't move it this turn* »** (`Vex, Apathetic`, task-177) : le verdict d'un
     * geste `move` que la restriction seule retire (`StandardMove` `#grisee-par-sa-restriction`).
     * Couche `restricted` : ce qui la rouvre est la fin du tour (317.2.c), jamais le pas suivant.
     */
    case MoveForbidden = 'move_forbidden';

    /**
     * **Le motif que porte une condition d'usage non satisfaite** (377.2.b).
     *
     * La traduction vit ici et non sur {@see ActivationRestriction}, pour la raison qui garde
     * `RefusalCode` hors du Core : `Game/` est une fonction pure d'un plateau et ne connaît pas le
     * vocabulaire que la **projection** sert. La restriction nomme une condition de règle, ce
     * `match` nomme ce qu'un écran en dit — et il **lève** sur un cas neuf plutôt que de retomber
     * sur un motif générique, la stance de `RiftboundSeatGestures::kindOf()`.
     */
    public static function forRestriction(ActivationRestriction $restriction): self
    {
        return match ($restriction) {
            ActivationRestriction::NotEmpowered => self::AlreadyEmpowered,
            ActivationRestriction::Legion => self::NoOtherCardPlayed,
            ActivationRestriction::AtABattlefield => self::NotAtABattlefield,
            ActivationRestriction::OncePerTurn, ActivationRestriction::OncePerOwnTurn => self::AlreadyUsedThisTurn,
            ActivationRestriction::TurnHistory => self::TurnHistoryNotMet,
        };
    }

    /**
     * La couche de ce motif — dérivée ici plutôt que recopiée par chaque site qui le pose, sans quoi
     * un motif pourrait être servi sous deux couches selon l'appelant.
     */
    public function layer(): UnplayableLayer
    {
        return match ($this) {
            self::NotPlayableFromHand => UnplayableLayer::NotFromHand,
            self::CostNotRepresentable, self::CostNotPayable => UnplayableLayer::NotPayable,
            self::NoLegalTarget, self::NoLegalLocation => UnplayableLayer::NoLegalChoice,
            self::AlreadyEmpowered, self::NoOtherCardPlayed, self::NotAtABattlefield, self::AlreadyUsedThisTurn,
            self::TurnHistoryNotMet,
            self::PlayForbidden, self::MoveForbidden => UnplayableLayer::Restricted,
            default => UnplayableLayer::NotNow,
        };
    }

    /**
     * Le numéro de règle qui fonde le refus — **à côté du motif et jamais à sa place**, même
     * répartition que `RefusalCode` `#codes` : le motif dit *ce qui* n'allait pas, la règle dit
     * *qui* refuse. `NotYourSeat` en cite deux selon le moment, et porte celle de la phase.
     */
    public function rule(): string
    {
        return match ($this) {
            self::NotPlayableFromHand => '351',
            self::CostNotRepresentable => '163.2',
            self::CostNotPayable, self::AwaitingPayment => '445',
            self::NoLegalTarget, self::AwaitingTarget => '355.8',
            self::NoLegalLocation => '355.2',
            self::AwaitingChoice => '423.1.a',
            self::NobodyIsAwaited => '303',
            self::AwaitingMulligan => '117',
            self::NotYourSeat => '316.5.b',
            self::NotAReaction => '338.1.a.2',
            self::NotAnAction => '308.1.a',
            // 827.1.c.1 et non 377.2.b : la 377.2.b dit qu'une condition d'usage doit être vraie,
            // celle-ci dit LAQUELLE — et c'est celle que le joueur doit pouvoir chercher.
            self::AlreadyEmpowered => '827.1.c.1',
            self::NoOtherCardPlayed => '812.1.c',
            self::NotAtABattlefield, self::AlreadyUsedThisTurn, self::TurnHistoryNotMet => '377.2.b',
            self::PlayForbidden => '054.1',
            self::MoveForbidden => '144',
        };
    }
}
