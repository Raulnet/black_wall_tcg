<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Ce qui arrive dans une partie et qu'une capacité pourrait écouter** (§50, 382) — le vocabulaire
 * fermé des événements que les pas de ce moteur **produisent réellement**.
 *
 * <a id="deux-emetteurs"></a>
 * ## Cinq émetteurs, et deux lecteurs
 *
 * Chaque valeur a un **producteur réel** — c'est la condition d'entrée dans cet enum, pas une
 * ambition : `PlayCard::begin()` émet `card_played` (353/419.1), `ScoreHolds` émet un `held` par
 * battlefield tenu (469.2), le `Cleanup` émet un `permanent_killed` par unité qui meurt (323.4,
 * 428), `Discard` émet un `card_discarded` par carte qui quitte une main (422.1), et `Buff` émet un
 * `unit_buffed` par compteur **réellement posé** (426.1.b, `UnitBuffed` `#pas-si-deja`). Ils
 * partent dans la file transitoire de `Boardgame` (`#transitoire`), que `RiftboundTriggerDetector`
 * draine à la fin de chaque pas.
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
 * <a id="deux"></a>
 * ## Pourquoi cinq valeurs, et lesquelles
 *
 * `EventDictionary.json` en compte **48**, et les artefacts CardAst en emploient **34** sur 581
 * capacités déclenchées. Les cinq ci-dessous sont celles dont le **fait** se produit déjà à un
 * endroit nommé du moteur : jouer une carte (`PlayCard::begin()`, 353), tenir un battlefield
 * (`ScoreHolds`, 469.2), mourir (`Cleanup`, 323.5), défausser (`Discard`, 422.1) et Buffer
 * (`Buff`, 426). Les 29 autres attendent toutes quelque chose de nommé — `conquered`,
 * `combat_won` et `move_completed` attendent le combat (task-06), `chosen` attend les cibles
 * (355.8).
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
     * 353 / 419 — un joueur **joue une carte**, c'est-à-dire la pose sur la Chain.
     *
     * L'événement le plus écouté du corpus (205 déclenchements sur 581), et celui dont le fait se
     * produit à chaque partie depuis la task-04 tranche 1.
     *
     * **Le fait a lieu quand la carte est jouée, pas quand elle résout.** La 419.1 fait du Play le
     * placement sur la chaîne, et `Lecturing Yordle` dit « when you play a card », pas « when a card
     * resolves » : un sort contré aura bel et bien été joué.
     */
    case CardPlayed = 'card_played';

    /**
     * 469.2 — un joueur **Hold** un battlefield qu'il contrôlait au début de son tour.
     *
     * La seule des deux façons de Scorer que ce moteur atteigne (le Conquer de la 469.1 demande le
     * combat), et elle a une propriété rare : elle se produit **toute seule, chaque tour**, sans
     * que personne joue quoi que ce soit.
     */
    case Held = 'held';

    /**
     * 428 / 323.5 — un **permanent est tué** et part au Trash.
     *
     * Le troisième émetteur du moteur, et le premier qui ne soit ni un geste de joueur ni une tâche
     * du tour : c'est le **Cleanup** qui le produit (`Cleanup::deathTriggers()`), à sa sous-étape
     * 323.4, et il le produit **avant** que la carte ne bouge — ce que la 808.1.d.2 exige mot pour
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
     * 422.1 — une carte passe **de la main directement au Trash**, « *without activating or
     * executing its normal rules text* ».
     *
     * Le quatrième émetteur du moteur, et le premier dont la règle dit **explicitement quand
     * annoncer** : 422.1.b — « *"When I am discarded" abilities or other Triggered Abilities that
     * trigger on discarding are executed **after** discarding has occurred* ».
     *
     * <a id="apres-et-pas-avant"></a>
     * **C'est l'inverse exact du Kill**, et il faut le lire une fois pour ne pas uniformiser les
     * deux : la 808.1.d.2 fait annoncer une mort **avant** de déplacer la carte (`Kill`
     * `#annoncer-avant`), la 422.1.b fait annoncer une défausse **après**. Deux règles, deux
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
     * 426 — un **compteur de Buff est posé** sur une Unit, et elle en devient Buffée (702.2.a).
     *
     * Le cinquième émetteur du moteur, et le premier dont le fait **ne se produit pas à chaque
     * fois qu'on le demande** :
     *
     * ```
     * 426.1.c. Units with Buff Counters can still be chosen for actions that Buff units, but will
     *          not be Buffed as part of the execution. Example: A unit reads "When you buff me,
     *          ready me." If that unit is chosen for a game effect that would buff it and it is
     *          already buffed, its ability will not trigger.
     * ```
     *
     * <a id="pas-si-deja"></a>
     * **Il n'est donc PAS émis quand l'unité portait déjà un compteur**, et c'est la règle qui
     * l'écrit — pas une optimisation. `Buff::place()` rend un booléen exactement pour ça
     * (`Buff` `#rien-est-un-fait`) : le cri suit le geste, et un cri inconditionnel ferait partir
     * la capacité que la 426.1.c donne en exemple pour dire qu'elle ne part pas.
     *
     * **Il ne regarde pas en arrière** (`looksBack()` rend `false`) : l'unité est toujours sur le
     * Board, elle n'a pas bougé, et sa capacité y est active à l'instant du fait. La 808.1.d.3 ne
     * vise qu'un objet qui **quitte** sa zone d'écoute avant qu'on lise l'événement, ce qui reste
     * le seul cas de la mort.
     */
    case UnitBuffed = 'unit_buffed';

    /** Le numéro de règle qui fait arriver cet événement. */
    public function rule(): string
    {
        return match ($this) {
            self::CardPlayed => '353',
            self::Held => '469.2',
            self::PermanentKilled => '428',
            self::CardDiscarded => '422',
            self::UnitBuffed => '426',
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
        return $this === self::PermanentKilled;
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
