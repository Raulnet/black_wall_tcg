<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChainView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`items[].suspended` — l'item qui RÉSOUT et qui attend** (⚖️ n°2 de la tranche 8 de la task-19,
 * tranché par Raulnet le 2026-08-24).
 *
 * La 329 ne connaît que deux statuts, et il n'était pas question d'en inventer un troisième : un
 * item dont la résolution s'est arrêtée pour demander (420.3, 423.1.a) reste **Finalized**. Une
 * surimpression qui n'afficherait que ce statut dirait donc « finalisé » d'un item qui attend
 * quelqu'un — d'où ce champ, un fait de la **vue** dérivé de `Boardgame::suspendedResolution()`.
 *
 * Trois propriétés, une par méthode :
 *
 *  - la clef est **toujours présente**, `null` inclus. Ici « la question ne se pose pas » et « il
 *    n'attend rien » sont la même chose, à l'inverse du `detail` de la 423.1.a, qui se tait par
 *    siège parce que ses candidates sont une main (108.7) ;
 *  - **un seul item la porte** — la 420.3 n'en suspend qu'une à la fois, et
 *    `Boardgame::suspendResolution()` lève sur une seconde ;
 *  - **`remaining` seulement**, jamais le `stepIndex` : c'est un numéro de pas interne, il ne
 *    répond à aucune question d'affichage, et il vit déjà dans `awaiting.detail` — servi au seul
 *    siège qui doit répondre.
 *
 * Aucune carte n'est décrite ici : `RiftboundChainView` résout les cartes par leur `instanceId`
 * dans les zones du plateau, et un item dont la carte n'est nulle part rend `card: null`. C'est
 * exactement ce qu'on veut éprouver — le champ ne dépend d'aucune description.
 */
final class RiftboundChainViewSuspendedTest extends KernelTestCase
{
    /** La forme servie : un objet à UNE clef, et le compte de la 423.5. */
    public function test_the_suspended_item_carries_how_many_designations_remain(): void
    {
        $board = Boardgame::newDuel('m-suspended', 'Alice', 'Bo', rngSeed: 7);
        $item = $this->finalized('p0:resolving:0', 0);
        $board->pushChainItem($item);
        $board->suspendResolution(new SuspendedResolution($item->sourceInstanceId(), 0, 3, 2));

        $items = $this->view($board)['items'];

        self::assertSame(
            ['remaining' => 2],
            $items[0]['suspended'],
            '423.5 — « Discard X » pose X questions, donc un écran qui ne le dirait pas ferait '
            .'croire à la dernière à chaque fois',
        );
        self::assertArrayNotHasKey(
            'stepIndex',
            $items[0]['suspended'],
            'le rang de l’instruction ne répond à aucune question d’affichage',
        );
    }

    /**
     * Un item qui ne résout pas porte `null` — et la clef est là quand même.
     *
     * Deux items sur la Chain, un seul suspendu : c'est le cas réel d'une capacité posée au-dessus
     * d'une carte, et c'est ce qui distingue « le champ existe » de « le champ dit quelque chose ».
     */
    public function test_every_other_item_carries_a_present_null(): void
    {
        $board = Boardgame::newDuel('m-two-items', 'Alice', 'Bo', rngSeed: 7);
        $board->pushChainItem($this->finalized('p0:spell:0', 0));
        $resolving = $this->finalized('p1:ability:0', 1);
        $board->pushChainItem($resolving);
        $board->suspendResolution(new SuspendedResolution($resolving->sourceInstanceId(), 1, 0, 1));

        $items = $this->view($board)['items'];

        self::assertCount(2, $items);
        self::assertArrayHasKey('suspended', $items[0], 'la clef est TOUJOURS présente');
        self::assertNull($items[0]['suspended']);
        self::assertSame(['remaining' => 1], $items[1]['suspended']);
    }

    /** Aucune résolution suspendue : tous les items portent `null`, et rien ne dit le contraire. */
    public function test_without_a_suspended_resolution_no_item_claims_to_wait(): void
    {
        $board = Boardgame::newDuel('m-none', 'Alice', 'Bo', rngSeed: 7);
        $board->pushChainItem($this->finalized('p0:spell:0', 0));

        self::assertNull($this->view($board)['items'][0]['suspended']);
    }

    /**
     * **Il est servi aux DEUX sièges**, et c'est le ⚖️ n°1 de la 7b lu dans l'autre sens : « il doit
     * défausser » est public — l'item résout sur la Chain, où le carton est posé face visible
     * (328) —, *ce qu'il tient* ne l'est pas.
     *
     * La vue n'a d'ailleurs aucun paramètre de siège, et c'est ce qui rend la propriété
     * structurelle : il n'y a pas de branche à oublier.
     */
    public function test_the_chain_view_takes_no_seat_at_all(): void
    {
        $reflection = new \ReflectionMethod(RiftboundChainView::class, 'of');

        self::assertCount(
            1,
            $reflection->getParameters(),
            '328 — la Chain est publique : un paramètre de siège serait un masque à écrire',
        );
    }

    /** @return array{closed: bool, passes: int, items: list<array<string, mixed>>} */
    private function view(Boardgame $board): array
    {
        $view = static::getContainer()->get(RiftboundChainView::class);
        \assert($view instanceof RiftboundChainView);

        return $view->of($board);
    }

    private function finalized(string $instanceId, int $controller): ChainItem
    {
        $item = new ChainItem($instanceId, $controller, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $item->finalize();

        return $item;
    }
}
