<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Random;

/**
 * Les noms des opérations que le moteur confie au hasard AUJOURD'HUI — une liste fermée, nommée
 * par la règle qui demande le tirage (task 1.8, `docs/tasks/phase-3/E1-etage-information/`).
 *
 * **Chaque valeur EST la chaîne que le moteur emploie déjà**, et non un alias : les constantes
 * `OP_*` de `RiftboundGameSetup` et `Recycle::OPERATION` nomment les flux de
 * `Boardgame::randomizerFor()`, et ces noms sont écrits dans `rngOperationCounts` de chaque
 * snapshot persisté. Un nom différent ici ferait deux listes ; un nom changé là-bas ferait diverger
 * toutes les parties rejouées. `RandomOperationTest` tient l'égalité.
 *
 * Un nom d'opération **composé** (`shuffle:main_deck:0`, `recycle:mulligan:1`) est un cas suivi de
 * ses qualifiants — le siège, la raison d'un recyclage — et se forme par {@see qualified()}.
 */
enum RandomOperation: string
{
    /**
     * Rule 114 — « *Each player shuffles their Main and Rune Decks, separately* » : le Main Deck.
     * Qualifiant : le siège.
     */
    case ShuffleMain = 'shuffle:main_deck';

    /** Rule 114 — le Rune Deck, mélangé séparément du Main Deck. Qualifiant : le siège. */
    case ShuffleRune = 'shuffle:rune_deck';

    /**
     * Rule 487.5 — « *Each player randomly selects one (1) of their three (3) Battlefields* ».
     * Qualifiant : le siège. Un tirage d'index (`pickOne`), pas un mélange.
     */
    case Battlefield = 'battlefield_selection';

    /**
     * Rule 115 — « *Determine Turn Order using any fair random method* ». Sans qualifiant, et seul
     * tirage qui précède l'existence du `Boardgame` : il décide d'un argument de son constructeur
     * (`Boardgame::deriveSeed()` statique). Un tirage d'index (`pickOne` sur deux sièges).
     */
    case TurnOrder = 'turn_order';

    /**
     * Rule 417.5 — deux cartes ou plus recyclées ensemble au Main Deck y vont « *in a random
     * order* ». Qualifiants : la raison (`mulligan`, `burn_out`, …), puis le siège propriétaire.
     * La 417.5.a (Rune Deck, ordre du propriétaire) est une décision, pas un tirage.
     */
    case Recycle = 'recycle';

    /**
     * Le nom complet d'une occurrence de l'opération : le cas, puis chaque qualifiant, joints par
     * `:` — la forme exacte que les appelants écrivent aujourd'hui à la main
     * (`OP_SHUFFLE_MAIN.':'.$index`, `sprintf('%s:%s:%d', Recycle::OPERATION, $reason, $index)`).
     * Aucun appelant ne la lit encore : le câblage est la task 3.5.
     */
    public function qualified(string|int ...$qualifiers): string
    {
        return implode(':', [$this->value, ...array_map(strval(...), $qualifiers)]);
    }
}
