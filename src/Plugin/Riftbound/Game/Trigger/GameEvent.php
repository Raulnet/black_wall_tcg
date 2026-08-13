<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Ce qui arrive dans une partie et qu'une capacité pourrait écouter** (§50, 382) — le vocabulaire
 * fermé des événements que les pas de ce moteur **produisent réellement**.
 *
 * <a id="pas-un-emetteur"></a>
 * ## Ce que cet enum est, et ce qu'il n'est pas
 *
 * Il n'y a **aucun émetteur** dans ce moteur, et c'est délibéré : rien ne pourrait consommer un
 * événement, puisque aucune capacité déclenchée n'est exécutable (voir
 * `EffectCompilationRefusal::TriggerSubjectUnknown` `#sujet`). Un émetteur écrivant dans une file
 * que personne ne draine serait du code mort, et ce dépôt en refuse ailleurs.
 *
 * Ce que cet enum sert **aujourd'hui** est une question et une seule, posée par
 * `RiftboundEffectCompiler` : « cette capacité écoute-t-elle quelque chose qui **peut arriver** dans
 * ce moteur ? ». Un `conquered` ne peut pas — il n'y a pas de combat — et la carte est refusée en le
 * disant (`UnemittedEvent`) plutôt qu'acceptée avec une capacité qui ne partirait jamais, en
 * silence. C'est le pire comportement possible, et c'est celui que ce vocabulaire empêche.
 *
 * <a id="deux"></a>
 * ## Pourquoi deux valeurs, et lesquelles
 *
 * `EventDictionary.json` en compte **48**, et les artefacts CardAst en emploient **34** sur 581
 * capacités déclenchées. Les deux ci-dessous sont celles dont le **fait** se produit déjà à un
 * endroit nommé du moteur : jouer une carte (`PlayCard::begin()`, 353) et tenir un battlefield
 * (`ScoreHolds`, 469.2). Les 32 autres attendent toutes quelque chose de nommé — `conquered`,
 * `combat_won` et `move_completed` attendent le combat (task-06), `permanent_killed` attend les
 * morts (task-05), `chosen` attend les cibles (756).
 *
 * <a id="internes"></a>
 * **Le jour où un émetteur existera, ces événements resteront internes** : consommés dans le pas
 * qui les produit, jamais sérialisés, jamais exposés. `docs/getdesign.md` §12.12 interdit d'écrire
 * un `events[]` à côté de la suite des snapshots, qui *est* déjà le flux d'une partie — un
 * événement est le moyen qu'a le moteur de se parler à lui-même, pas un fait de la partie.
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

    /** Le numéro de règle qui fait arriver cet événement. */
    public function rule(): string
    {
        return match ($this) {
            self::CardPlayed => '353',
            self::Held => '469.2',
        };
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
