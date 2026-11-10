<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **Une classe d'importance du deck** (`04-2-1` §8, granularité `11-9-4`) — *haute / moyenne / basse*, jamais un
 * coefficient. L'ordre des cas EST l'ordre des classes, de la plus à la moins importante : {@see OptionPertinence}
 * cherche la plus haute qui change en parcourant {@see self::cases()}.
 *
 * Trois classes et non cinq : `11-9-4` laisse « trois ou cinq » ouvert, et cinq ne se poseront que si trois ne
 * séparent pas deux decks jugés très différents (`04-2-1`, « ce qui ferait changer la décision »).
 */
enum ImportanceClass: string
{
    case High = 'high';

    case Medium = 'medium';

    case Low = 'low';
}
