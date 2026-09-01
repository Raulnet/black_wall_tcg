<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Chain;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\Chain;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\TurnState;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * La Chain (327-331) et l'état du tour qui en découle (309, 310).
 *
 * Trois questions, et la troisième est celle qu'on n'a pas envie de tester parce qu'elle a l'air
 * évidente :
 *
 * 1. **Open ↔ Closed suit exactement la Chain** — pas « à peu près », pas « une fois la
 *    résolution finie » : la 309.1 attache l'état à l'existence de la Chain, et la 330 attache
 *    cette existence à la présence d'un item ;
 * 2. **une seconde Chain est impossible** (330.1), et l'assertion porte sur l'identité de l'objet,
 *    pas sur un compte ;
 * 3. **une capacité `[Add]` n'y touche pas** (429.2) — y compris quand elle porte `[Reaction]`,
 *    qui est le piège que `Dragonsoul Sage` (unl-093-219) tend en toutes lettres.
 */
final class ChainTest extends TestCase
{
    public function test_a_board_starts_with_no_chain_and_an_open_state(): void
    {
        $game = $this->game();

        self::assertTrue($game->chainIsEmpty(), 'rule 330 — rien dessus, donc elle n’existe pas');
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'rule 310.1');
        self::assertFalse($game->turnState()->isClosed(), 'rule 309.2');
    }

    /** 309.1 puis 309.2, sur le même plateau : l'état ne fait que suivre la longueur de la liste. */
    public function test_open_and_closed_follow_the_chain_exactly(): void
    {
        $game = $this->game();

        $game->pushChainItem($this->spell('i-1', 0));
        self::assertSame(TurnState::NeutralClosed, $game->turnState(), 'rule 309.1 / 310.2');

        $game->pushChainItem($this->spell('i-2', 1));
        self::assertSame(TurnState::NeutralClosed, $game->turnState(), 'deux items, un seul état');

        $game->popChainItem();
        self::assertTrue($game->turnState()->isClosed(), 'rule 330 — il en reste un, la Chain existe');

        $game->popChainItem();
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'rule 309.2 / 340.2');
    }

    /**
     * 330.1 — « *only one Chain can exist at a time*. »
     *
     * L'assertion est l'**identité** de l'objet et non le nombre d'items : ce que la règle
     * interdit, c'est qu'un second sort ouvre sa propre Chain à côté (330.2 : « *it is placed on
     * the existing Chain* »). Un compte ne saurait pas faire la différence.
     */
    public function test_a_second_chain_cannot_exist(): void
    {
        $game = $this->game();
        $game->pushChainItem($this->spell('i-1', 0));
        $chain = $game->chain();

        $game->pushChainItem($this->spell('i-2', 1));

        self::assertSame($chain, $game->chain(), 'rule 330.2 — le second item rejoint la Chain existante');
        self::assertCount(2, $game->chain()->items());
        self::assertSame(
            [],
            array_filter(
                get_class_methods(Boardgame::class),
                static fn (string $method): bool => str_contains(strtolower($method), 'newchain')
                    || str_contains(strtolower($method), 'setchain'),
            ),
            'rule 330.1 — rien ne doit permettre de monter ou de remplacer une Chain',
        );
    }

    /** 337.1.b finalise le plus ancien, 340.1 résout le plus récent : deux ordres sur une liste. */
    public function test_the_oldest_is_finalized_and_the_newest_resolves(): void
    {
        $game = $this->game();
        $game->pushChainItem($this->spell('i-old', 0));
        $game->pushChainItem($this->spell('i-new', 1));

        self::assertSame('i-old', $game->chain()->oldestPending()?->instanceId, 'rule 337.1.b');
        self::assertSame('i-new', $game->topChainItem()?->instanceId, 'rule 340.1');
        self::assertSame('i-new', $game->popChainItem()?->instanceId, 'LIFO');
    }

    /** 329.2/329.3 — un item arrive Pending et devient Finalized une fois, jamais deux. */
    public function test_an_item_is_pending_until_it_is_finalized_and_only_once(): void
    {
        $item = $this->spell('i-1', 0);
        self::assertSame(ChainItemStatus::Pending, $item->status(), 'rule 329.2');

        $item->finalize();
        self::assertSame(ChainItemStatus::Finalized, $item->status(), 'rule 329.3');
        self::assertFalse($item->isPending());

        $this->expectException(\LogicException::class);
        $item->finalize();
    }

    /** 339.1 — le compte de passes est une propriété de la suite des passes, pas de l'état. */
    public function test_adding_an_item_restarts_the_count_of_passes(): void
    {
        $chain = new Chain();
        $chain->push($this->spell('i-1', 0));
        $chain->recordPass();
        self::assertSame(1, $chain->passesInSequence());

        $chain->push($this->spell('i-2', 1));

        self::assertSame(0, $chain->passesInSequence(), 'rule 339.1 — « without adding any items »');
    }

    /**
     * Une capacité `[Add]` **ne crée pas de Chain et ne déplace ni Priority ni Focus** (429.2).
     *
     * ```
     * 429.2.a. Priority and Focus will not pass from Add abilities being finalized or resolving.
     * 400.2.   When an Ability with the [Add] action is finalized it resolves immediately.
     * ```
     *
     * Le plateau est en Main Phase, donc le Turn Player a Priority par la 312.2.a : ce que ce test
     * garde, c'est que la ressource arrive **sans que rien d'autre bouge**.
     */
    public function test_an_add_ability_never_creates_a_chain(): void
    {
        $game = $this->game();
        $game->setPhase(Phase::Main);
        $game->player(0)->base->add($this->rune('p0:rune:0'));

        ($this->abilities())->exhaust($game, 0, 'p0:rune:0', AddAbility::ruleGrantedRuneEnergy());

        self::assertSame(1, $game->player(0)->energy(), 'rule 164.2.a — la capacité a bien résolu');
        self::assertTrue($game->chainIsEmpty(), 'rule 429.2 — elle ne passe pas par la Chain');
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'le tour reste ouvert');
        self::assertSame(0, $game->priorityIndex(), 'rule 429.2.a — Priority n’a pas bougé');
        self::assertNull($game->focusIndex(), 'rule 429.2.a / 313.5');
    }

    /**
     * **Le piège de la tranche : `[Reaction]` sur une capacité `[Add]`.**
     *
     * `Dragonsoul Sage` (unl-093-219) est une Unité dont le texte est
     * `[Reaction][>] :rb_exhaust:: [Add] :rb_energy_1:. (Abilities that add resources can't be
     * reacted to.)` — le rappel est imprimé sur la carte elle-même.
     *
     * Les deux keywords sont **orthogonaux**, et confondre les deux serait faux pour toute une
     * famille (runes, Seals, Dragonsoul Sage) :
     *
     * | | |
     * |---|---|
     * | 813.1.c.2 / 429.3 | `[Reaction]` dit **quand** on peut l'activer : même en Closed State, typiquement pour payer |
     * | 429.2 / 429.3.a | la 429.2 dit ce qui se passe **ensuite** : résolution immédiate, hors Chain, personne ne réagit |
     *
     * Coder « keyword Reaction ⇒ passe par la Chain avec fenêtre » serait donc faux ici. Ce test
     * l'active pendant qu'une Chain existe — le seul moment où la permission de la 813 sert à
     * quelque chose — et vérifie que la Chain ne s'allonge pas d'un item.
     */
    public function test_an_add_reaction_activated_in_a_closed_state_still_bypasses_the_chain(): void
    {
        $game = $this->game();
        $game->setPhase(Phase::Main);
        // unl-093-219 est une Unité : elle est sur le plateau de son contrôleur.
        $game->player(0)->base->add(
            new CardInstance('p0:sage:0', 'unl-093-219', 0, 0, ZoneId::Base),
        );

        // Un sort adverse est sur la Chain, finalisé : le tour est en Closed State et c'est
        // l'adversaire qui a Priority (337.4). C'est exactement la 429.3 — « they may activate Add
        // Reactions to add Energy or Power to pay costs ».
        $game->pushChainItem(new ChainItem('i-opp-spell', 1, ChainItemKind::Spell, ChainItemStatus::Finalized));
        $game->grantPriorityTo(1);
        self::assertSame(TurnState::NeutralClosed, $game->turnState(), 'rule 309.1');

        ($this->abilities())->exhaust($game, 0, 'p0:sage:0', AddAbility::ruleGrantedRuneEnergy());

        self::assertSame(1, $game->player(0)->energy(), 'rule 429.3.a — elle finalise et résout immédiatement');
        self::assertCount(1, $game->chain()->items(), 'rule 429.2 — aucun item de plus sur la Chain');
        self::assertSame('i-opp-spell', $game->topChainItem()?->instanceId);
        self::assertSame(1, $game->priorityIndex(), 'rule 429.2.a — Priority reste à l’adversaire');
        self::assertNull($game->focusIndex(), 'rule 429.2.a — et le Focus ne bouge pas non plus');
    }

    private function game(): Boardgame
    {
        return Boardgame::newDuel('m-chain', 'Alice', 'Bo', rngSeed: 327);
    }

    private function spell(string $instanceId, int $controllerIndex): ChainItem
    {
        return new ChainItem($instanceId, $controllerIndex, ChainItemKind::Spell);
    }

    private function rune(string $instanceId): CardInstance
    {
        return new CardInstance($instanceId, 'body-rune', 0, 0, ZoneId::Base);
    }

    /**
     * **319.6 / 319.7** — `AddAbilities` rend un Cleanup Outstanding depuis la sous-tranche 5.1.1
     * de la task-19 (`AddAbilities` `#menage`), donc il en reçoit un.
     *
     * Rien de ce fichier ne l'observe : un Cleanup sur un plateau où seule une rune a changé de
     * statut ne constate rien et s'arrête au premier tour de la 322. C'est `CleanupTimingTest` qui
     * en prouve la présence, et il est ici pour que ces cas restent des cas d'`AddAbilities`.
     */
    private function abilities(): AddAbilities
    {
        return new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));
    }
}
