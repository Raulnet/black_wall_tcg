<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **108.3 — « *your Champion Zone is empty* »**, la seconde forme d'`existence` que ce plateau
 * sache lire.
 *
 * ```
 * 108.3.d. A player may play their Chosen Champion from their Champion Zone.
 * 419.1.a. … a card may be played from a player's hand or Champion Zone.
 * ```
 *
 * <a id="pourquoi-celle-la"></a>
 * ## Pourquoi elle passe là où les seize autres `existence` du corpus ne passent pas
 *
 * Un compte d'objets ne se lit sans corpus que si la question ne porte ni sur un **type**, ni sur un
 * **tag**, ni sur un **nombre**. Celle-ci ne porte sur rien de tout ça : « *if it is empty* » demande
 * si une **zone** contient une carte, et une zone se compte. Les autres formes demandent « trois
 * Gear », « un Poro », « sept runes » ou « exactement une autre unité » — un type, un tag, un
 * compte, une Location — et `RiftboundEffectCompiler` `#conditional` les refuse chacune par son nom.
 *
 * <a id="pas-de-sujet"></a>
 * ## Elle n'a pas de sujet, et c'est une propriété et non un manque
 *
 * `BoardPredicate` `#le-sujet` prévoit qu'une condition parle de l'objet qu'une instruction
 * antérieure a visé (359.3.e.14) ; celle-ci parle d'une **zone du contrôleur**, donc l'argument est
 * ignoré. Elle est la preuve que le contrat vaut dans les deux sens — un prédicat qui n'a besoin
 * d'aucune liaison n'en réclame pas une.
 *
 * <a id="sans-carte"></a>
 * ## ⚠️ Aucune carte du corpus n'atteint ce prédicat, et ce n'est pas une raison de l'écrire
 *
 * `Hallowed Tomb` (ogn-281-298) est **la seule** à porter cette condition — « *When you hold here,
 * you may return your Chosen Champion from your trash to your Champion Zone if it is empty* » — et
 * elle reste refusée : son `optional` (« *you may* ») et son `return` n'ont aucun handler. Ce que
 * ce prédicat change pour elle est un refus **plus profond**, donc plus juste, ce que ce dépôt
 * cherche partout (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`).
 *
 * Il est écrit parce que la mesure d'entrée l'a trouvé, pas parce qu'on l'espérait : c'est la seule
 * `existence` du corpus qu'un plateau puisse honorer, et la refuser aurait demandé d'inventer un
 * motif pour une forme qui n'en a pas.
 */
final readonly class ChampionZoneIsEmpty implements BoardPredicate
{
    public function rule(): string
    {
        return '108.3';
    }

    public function label(): string
    {
        return 'champion_zone_empty';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        // `#pas-de-sujet` — la zone est celle du contrôleur de l'item qui résout, jamais celle d'un
        // objet visé : c'est ce que `owner: {role: controller}` dit dans l'artefact.
        return $game->player($seatIndex)->championZone->count() === 0;
    }
}
