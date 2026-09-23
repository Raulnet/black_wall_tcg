<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * <a id="pourquoi"></a>
 * **Un droit retiré à un JOUEUR** (054.1, 353) — « *opponents can't play cards this turn* »
 * (`Brynhir Thundersong`), « *its controller can't play spells this turn* » (`Lilting Lullaby`) — le
 * vocabulaire fermé du schéma **1.54** (task-145, ⚖️ n°1 option A,
 * [ADR 0077](../../../../docs/adr/0077-schema-1-54-un-droit-retire-a-un-joueur.md)).
 *
 * ```
 * 054.1. Cards that forbid actions or effects, as a broad method of determination, supersede
 *        cards that allow or permit that same action or effect.
 * 353.   The Process of Play
 * ```
 *
 * **Le porteur est le JOUEUR** et non un objet : un {@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect}
 * vit sur un objet (schéma 1.36, `move`, `chosen_by_enemy_spells`, `be_countered`), et poser celui-ci
 * sur la Legend aurait fait d'elle le joueur, ce que la 107.4.d dément. Il expire à la **317.2.c**
 * avec les autres effets « *this turn* », et c'est la seule durée que le corpus écrive.
 *
 * <a id="deux-valeurs"></a>
 * **Deux valeurs, et une troisième reste dehors par son nom** : `activate_this_ability` retire un
 * droit sur UNE capacité (399), donc un troisième porteur — ni l'objet, ni le joueur —, et il
 * garde son refus (`modifier:permission:activate_this_ability`).
 *
 * <a id="un-lecteur"></a>
 * **Le lecteur est UNIQUE** — {@see Player::mayPlay()} —, et deux sites le consultent : l'offre de
 * la main (les deux fenêtres comprises, un verdict `restricted`) et le refus doublé de
 * `PlayCard::begin()`. Une liste peut être contournée, une règle non.
 */
enum PlayerRestriction: string
{
    /** 353 — aucune carte, d'aucune zone. */
    case PlayCards = 'play_cards';

    /** 353 — aucun SORT ; une unité ou un gear reste jouable. */
    case PlaySpells = 'play_spells';

    public function rule(): string
    {
        return '054.1';
    }

    /**
     * Ce droit retiré interdit-il de jouer une carte de ces classifications ?
     *
     * @param list<string> $cardTypeIds
     */
    public function forbids(array $cardTypeIds): bool
    {
        return match ($this) {
            self::PlayCards => true,
            self::PlaySpells => in_array('spell', $cardTypeIds, true),
        };
    }
}
