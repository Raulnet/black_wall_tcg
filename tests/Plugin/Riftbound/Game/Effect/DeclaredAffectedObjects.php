<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\AffectedObjects;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **Les objets d'un `each` (355.10.d) DÉCLARÉS**, pour les chemins qui n'ont pas de corpus.
 *
 * <a id="le-meme-aveu"></a>
 * ## Le même aveu que `DeclaredCharacteristics`, et pour la même frontière
 *
 * L'implémentation de production (`RiftboundTargetView`) demande au corpus si une carte est une
 * « unité » — c'est ce qui a mis {@see AffectedObjects} dans `Game/` avec son implémentation dans
 * `Service/`. Les chemins sans base de données (`GameScenarioRunner` `#cout-declare`, les tests
 * unitaires du moteur) ne peuvent pas poser cette question, donc ils **déclarent** la réponse,
 * exactement comme un scénario déclare une Might (142.4.b) ou un Total Cost (356).
 *
 * <a id="vide-par-defaut"></a>
 * ## Ne rien déclarer rend un ensemble VIDE, et c'est exact plutôt que commode
 *
 * Un `each` dont l'ensemble est vide ne fait rien, sans erreur ({@see AffectedObjects} `#vide`) —
 * donc un appelant qui ne déclare rien voit un pas `each` traverser sa résolution sans effet, ce
 * qui est **ce qu'un plateau sans objet affecté produit vraiment**. C'est le même contrat que
 * `resolveChain()` avec un effet `null` : la structure est éprouvée, le contenu est déclaré par qui
 * veut l'éprouver.
 *
 * **Elle ne filtre RIEN.** Rejouer `admits()` ici en ferait une seconde lecture de la 355.9.b, donc
 * une seconde façon de se tromper — et une qui mentirait, puisqu'elle n'a pas les types. Ce qu'elle
 * rend est ce qu'on lui a déclaré : c'est à l'appelant de déclarer ce que sa contrainte décrit.
 */
final readonly class DeclaredAffectedObjects implements AffectedObjects
{
    /**
     * @param list<CardInstance> $affected les objets que TOUT `each` de ce chemin affecte
     */
    public function __construct(private array $affected = [])
    {
    }

    public function matching(
        Boardgame $board,
        int $seatIndex,
        TargetRequirement $requirement,
        ?string $sourceInstanceId = null,
        array $chosen = [],
    ): array {
        return $this->affected;
    }
}
