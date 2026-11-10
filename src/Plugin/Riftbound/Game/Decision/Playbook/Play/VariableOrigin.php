<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **D'où vient une variable de précondition** — la colonne `Origine` de `docs/etude/variables.md`, réduite à ce
 * qu'un Play peut lire en partie. Règle 2 du catalogue : « *l'origine décide de l'accès* » ; l'origine « état
 * complet » n'y est donc pas — elle n'existe que pour l'analyse, jamais dans une condition jouée.
 *
 * Fermé à cinq, et un cas peut n'être porté par aucune variable : `own_hand` et `context` n'en ont aucune
 * ({@see PreconditionVariable} `#releve`), parce que rien de ce qu'un siège reçoit aujourd'hui ne les sert.
 * `derived` est entré avec les dérivées de E3 (task E3/1.10, ADR 0171) : sa case n'est pas celle d'une origine mais
 * celle que les entrées du terme demandent ({@see PreconditionVariable} `#derivees`).
 */
enum VariableOrigin: string
{
    /** Ce que le règlement rend public — servi par `PublicFacts` / `SeatPublicFacts`. */
    case Public = 'public';

    /** La main du siège, privée pour les autres (108.7.c) et lisible par lui — aucun cas en E2. */
    case OwnHand = 'own_hand';

    /** Ce que le deck sait de lui-même — servi par son `DeckPlaybook`. */
    case Deck = 'deck';

    /** Le contexte de la partie (mode, matchup, réglage) — aucun cas en E2. */
    case Context = 'context';

    /**
     * Calculée par un lecteur de l'évaluateur depuis d'autres lectures (E3, `Play.schema.json` v2) — la case qu'elle
     * demande est celle des entrées de son terme, jamais celle d'une origine.
     */
    case Derived = 'derived';
}
