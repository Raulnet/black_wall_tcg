<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Le Might **imprimé**, lu dans le corpus — l'implémentation de `UnitMight` que la partie réelle
 * utilise.
 *
 * <a id="imprime"></a>
 * ## Imprimé, et le mot est un aveu
 *
 * La 142.4.b compare les dégâts au Might **courant** de l'unité, celui que les couches 473-480
 * calculent ; ce que cette classe rend est celui que la carte porte. Les deux coïncident tant que
 * rien ne modifie un Might, ce qui est le cas aujourd'hui — aucun effet `buff` n'a de handler, et
 * les Attached Gear n'existent pas. Le jour où l'un des deux arrive, c'est **cette classe** qu'un
 * `LayersResolver` remplace, sans qu'un appelant du Cleanup change : c'est toute la raison d'être
 * de l'interface (`UnitMight` `#pourquoi-une-couture`).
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
final class RiftboundPrintedMight implements UnitMight
{
    /** @var array<string, int|null> */
    private array $cache = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function of(CardInstance $card): ?int
    {
        if (!array_key_exists($card->cardId, $this->cache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $this->cache[$card->cardId] = $found?->getMight();
        }

        return $this->cache[$card->cardId];
    }
}
