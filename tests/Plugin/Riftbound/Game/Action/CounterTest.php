<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Counter;
use App\Plugin\Riftbound\Game\Action\LeaveChain;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **425 — Counter**, la Game Action de la tranche 3 de la task-72 : un sort **finalisé** quitte la
 * Chain et sa carte va au Trash.
 *
 * ```
 * 425.1.a.   A card or ability that is Countered does nothing and is cleared from the chain.
 * 425.1.a.1. Cards that are cleared from the chain in this way are placed in the trash.
 * 337.1.      The oldest Pending Chain Item must be finished being played by its controller.
 * 829.1.b.1. If the spell would leave the Chain after becoming a finalized chain item, and
 *            leaving the chain wasn't instructed by its own execution, banish it instead.
 * ```
 *
 * <a id="quatre-choses"></a>
 * Quatre choses, et chacune est une phrase du règlement :
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | l'item part et sa carte est au Trash **du propriétaire** | 425.1.a, 425.1.a.1, 359.3.d |
 * | un `[Flow]` contré est **banni** et non mis au Trash | 829.1.b.1 |
 * | un item **Pending** n'est pas contrable | 337.1 |
 * | une cible disparue rend `false` et n'est pas une erreur | 359.3.e.6 |
 */
final class CounterTest extends TestCase
{
    /** **425.1.a / 425.1.a.1** — « *cleared from the chain* », puis « *placed in the trash* ». */
    public function test_a_finalized_spell_leaves_the_chain_for_its_owners_trash(): void
    {
        $game = $this->board();
        $item = $this->put($game, 'p1:spell:0', 1);

        self::assertTrue($this->counter()->perform($game, 'p1:spell:0'));

        self::assertSame([], $game->chain()->items(), 'rule 425.1.a');
        self::assertNull($game->chain()->zone->find('p1:spell:0'));
        self::assertNotNull($game->player(1)->trash->find('p1:spell:0'), 'rule 425.1.a.1');
        self::assertSame(ChainItemKind::Spell, $item->kind);
    }

    /**
     * **829.1.b.1 — un `[Flow]` contré est BANNI**, et c'est la règle qui le veut : elle dit « *if
     * the spell would leave the Chain* » sans nommer la cause, et n'écarte que ce que « *its own
     * execution* » a ordonné. Un contre est l'exécution d'un **autre** sort.
     */
    public function test_a_flow_spell_that_is_countered_is_banished_instead(): void
    {
        $game = $this->board();
        $this->put($game, 'p1:flow:0', 1, AlternatePlayCost::Flow);

        self::assertTrue($this->counter()->perform($game, 'p1:flow:0'));

        self::assertNull($game->player(1)->trash->find('p1:flow:0'), 'rule 829.1.b.1 : pas le Trash');
        self::assertNotNull($game->player(1)->banishment->find('p1:flow:0'));
    }

    /**
     * **337.1 — un item PENDING n'a pas fini d'être joué**, donc il n'est pas contrable. C'est aussi
     * ce qui écarte la source d'un « *Counter a spell* » par un second chemin que la 355.9.c.
     */
    public function test_a_pending_item_is_not_countered(): void
    {
        $game = $this->board();
        $this->put($game, 'p1:spell:0', 1, finalized: false);

        self::assertFalse($this->counter()->perform($game, 'p1:spell:0'), 'rule 337.1');
        self::assertCount(1, $game->chain()->items());
    }

    /** **359.3.e.6** — une cible qui n'est plus là est ignorée, jamais une erreur. */
    public function test_a_target_that_is_gone_is_ignored(): void
    {
        $game = $this->board();

        self::assertFalse($this->counter()->perform($game, 'p1:spell:0'));
    }

    private function counter(): Counter
    {
        return new Counter(new LeaveChain());
    }

    private function put(
        Boardgame $game,
        string $instanceId,
        int $seat,
        ?AlternatePlayCost $alternateCost = null,
        bool $finalized = true,
    ): ChainItem {
        $card = new CardInstance($instanceId, 'spell', $seat, $seat, ZoneId::Chain);
        $game->chain()->zone->add($card);

        $item = new ChainItem(
            $instanceId,
            $seat,
            ChainItemKind::Spell,
            origin: ZoneId::Hand,
            alternateCost: $alternateCost,
        );

        if ($finalized) {
            $item->finalize();
        }

        $game->pushChainItem($item);

        return $item;
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-counter', 'Alice', 'Bo', rngSeed: 7);
    }
}
