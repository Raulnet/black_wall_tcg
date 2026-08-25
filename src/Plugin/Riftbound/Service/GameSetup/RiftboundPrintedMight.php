<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Le Might **imprimé**, lu dans le corpus — la **couche 0** que le `LayersResolver` interroge en
 * partie réelle.
 *
 * <a id="imprime"></a>
 * ## Imprimé, et le mot était un aveu — il est devenu une description
 *
 * La 142.4.b compare les dégâts au Might **courant** de l'unité, celui que les couches 473-480
 * calculent ; ce que cette classe rend est celui que la carte porte. Elle a répondu aux **deux**
 * questions sous le même nom tant qu'aucun effet ne modifiait un Might, et son docblock le disait
 * ainsi : « le jour où l'un des deux arrive, c'est **cette classe** qu'un `LayersResolver`
 * remplace, sans qu'un appelant du Cleanup change ».
 *
 * **C'est fait (task-23, tranche 0, 2026-08-25), et ce n'est pas un remplacement mais un
 * enveloppement** : elle n'implémente plus `UnitMight` — `LayersResolver` est seul à le faire —
 * mais `PrintedCharacteristics`, l'entrée du calcul (`#couche-zero`). Aucun appelant du Cleanup ni
 * du Combat n'a changé, ce que la prédiction annonçait ; le seul changement visible est que la
 * question posée ici s'appelle enfin par son nom.
 *
 * <a id="cache"></a>
 * ## Un cache par `cardId`, et pourquoi il est sans risque
 *
 * Un Cleanup se produit des dizaines de fois par tour et parcourt le Board à chaque fois : sans
 * mémoire, une partie ferait une requête par unité et par Cleanup. La clef est le `cardId` — la
 * **définition** de carte, pas l'objet de jeu — donc ce qui est mémorisé est une donnée du corpus,
 * immuable pendant une requête. Rien de l'état de la partie n'y entre.
 *
 * **Une carte introuvable est mémorisée comme telle** (`null`), pour la même raison : un corpus qui
 * ne connaît pas un `cardId` ne le connaîtra pas davantage au Cleanup suivant. `null` veut dire
 * « ce n'est pas une Unit » (`UnitMight` `#null`), donc elle est hors de portée du 323.5 — ne pas
 * savoir décrire un objet n'autorise pas à le tuer.
 */
final class RiftboundPrintedMight implements PrintedCharacteristics
{
    /** @var array<string, int|null> */
    private array $cache = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function mightOf(CardInstance $card): ?int
    {
        if (!array_key_exists($card->cardId, $this->cache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $this->cache[$card->cardId] = $found?->getMight();
        }

        return $this->cache[$card->cardId];
    }
}
