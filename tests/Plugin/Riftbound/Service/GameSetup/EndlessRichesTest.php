<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Turn\ProcedureReplacements;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskId;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-202 — `Endless Riches`, ses quatre textes** : chacun par la règle qu'il ouvre, à l'étage de la
 * COMPILATION et à celui du PLATEAU (les services réels, l'artefact réel).
 *
 * > *When you play this, banish your hand and trash, then [Burn 7]. / Skip your Draw Phase. / You may play cards
 * > from your trash. / If a card would go to your trash from anywhere other than your Main Deck, banish it instead.*
 */
final class EndlessRichesTest extends KernelTestCase
{
    private const ENDLESS_RICHES = 'ven-022-166';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** `Acceptable Losses` — un sort [Action] à 1 Energy et aucun Power. */
    private const CHEAP_SPELL = 'ogn-179-298';

    /** La carte entre, VRAIE, avec ses quatre textes. */
    public function test_the_card_compiles_with_its_four_texts(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::ENDLESS_RICHES);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertTrue($this->compiler()->opensTrashToPlay(self::ENDLESS_RICHES), 'rule 419.1.a');
    }

    /**
     * 419.1.a / 366.1 — « *You may play cards from your trash* » : le Trash du contrôleur est ouvert pour le coût
     * IMPRIMÉ, tant que la source est sur le Board et sous son contrôle ; ni avant, ni chez l'adversaire.
     */
    public function test_cards_in_your_trash_are_offered_for_their_printed_cost(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->setEnergy(1);
        $board->player(0)->trash->add(new CardInstance('p0:spell', self::CHEAP_SPELL, 0, 0, ZoneId::Trash));
        self::assertNull($this->trashPlayOf($board, 0, 'p0:spell'), 'rule 419.1.a : « by default »');

        $board->player(1)->base->add(new CardInstance('p1:riches', self::ENDLESS_RICHES, 1, 1, ZoneId::Base));
        self::assertNull($this->trashPlayOf($board, 0, 'p0:spell'), '« YOUR trash » : la source adverse n’ouvre rien');

        $board->player(0)->base->add(new CardInstance('p0:riches', self::ENDLESS_RICHES, 0, 0, ZoneId::Base));
        self::assertSame(AlternatePlayCost::TrashPermission, $this->trashPlayOf($board, 0, 'p0:spell'));

        $board->player(0)->setEnergy(0);
        self::assertNull($this->trashPlayOf($board, 0, 'p0:spell'), 'rule 356 : le coût imprimé se paie');
    }

    /**
     * 354 / 356 — la carte jouée a quitté sa zone pour la Chain avant que son coût ne soit déterminé : `Rhasa the
     * Sunderer` (« *I cost [1] less for each card in your trash* ») jouée depuis le Trash ne se compte pas elle-même.
     * L'offre, qui la lit encore au Trash, dit le prix que le paiement exigera (le gel de la graine 3 d'`Endless Jinx`).
     */
    public function test_a_card_played_from_the_trash_does_not_count_itself_in_the_trash(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $rhasa = new CardInstance('p0:rhasa', 'ogn-195-298', 0, 0, ZoneId::Trash);
        $board->player(0)->trash->add($rhasa);

        for ($i = 0; $i < 3; ++$i) {
            $board->player(0)->trash->add(new CardInstance('p0:dead:'.$i, self::VANILLA, 0, 0, ZoneId::Trash));
        }

        $total = $this->service(CostResolver::class)->totalFor($board, 0, new CardCost(10, 1, ['chaos']), $rhasa, playedFrom: ZoneId::Trash);

        self::assertSame(7, $total->energy, 'rule 356 : trois cartes au Trash, pas quatre');
    }

    /** Schéma 1.89 — la valeur d'item `trash_permission` survit au snapshot, et la relecture la rend telle quelle. */
    public function test_the_trash_permission_survives_a_round_trip(): void
    {
        $board = $this->board();
        $board->pushChainItem(new ChainItem(
            instanceId: 'p0:spell',
            controllerIndex: 0,
            kind: ChainItemKind::Spell,
            origin: ZoneId::Trash,
            alternateCost: AlternatePlayCost::TrashPermission,
        ));

        /** @var array<string, mixed> $payload */
        $payload = json_decode(json_encode($board, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(AlternatePlayCost::TrashPermission, Boardgame::fromArray($payload)->topChainItem()?->alternateCost);
    }

    /**
     * 427.1 / 427.5 / 440.1 — « *banish your hand and trash, then [Burn 7]* » : la population ENTIÈRE des deux
     * zones du contrôleur (`#toute-la-zone`), puis sept cartes du dessus du Main Deck au Trash — qui y RESTENT,
     * le quatrième texte écartant le Main Deck.
     */
    public function test_the_play_effect_banishes_the_whole_hand_and_trash_then_burns_seven(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAt(new EffectAddress(self::ENDLESS_RICHES, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::Banish, $effect->steps[0]->effect);
        self::assertSame(TargetZone::Hand, $effect->steps[0]->eachRequirement?->zone, 'rule 427.1 : la main');
        self::assertSame(TargetZone::Trash, $effect->steps[1]->eachRequirement?->zone, 'rule 427.1 : le Trash');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:riches', self::ENDLESS_RICHES, 0, 0, ZoneId::Base));
        $board->player(0)->hand->add(new CardInstance('p0:held', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:field', self::BATTLEFIELD, 0, 0, ZoneId::Hand));
        $board->player(0)->trash->add(new CardInstance('p0:dead', self::VANILLA, 0, 0, ZoneId::Trash));
        $board->player(1)->hand->add(new CardInstance('p1:held', self::VANILLA, 1, 1, ZoneId::Hand));

        for ($i = 0; $i < 9; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck:'.$i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        $this->executor()->execute($board, 0, $effect, sourceInstanceId: 'p0:riches');

        self::assertSame(0, $board->player(0)->hand->count(), '« banish your hand » : sans filtre');
        self::assertSame(ZoneId::Banishment, $board->findCard('p0:dead')?->zone(), '« and trash »');
        self::assertSame(ZoneId::Hand, $board->findCard('p1:held')?->zone(), '« YOUR hand »');
        self::assertSame(3, $board->player(0)->banishment->count());
        self::assertSame(7, $board->player(0)->trash->count(), 'rule 440.1 : [Burn 7], depuis le Main Deck');
    }

    /**
     * 443.1 / 443.2 / 315.4.b — « *Skip your Draw Phase* » : la tâche 315.4.b est remplacée par rien pour le
     * contrôleur de la source, et pour lui seul ; rien n'est pioché.
     */
    public function test_skip_your_draw_phase_replaces_the_task_with_nothing_for_its_controller_only(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:riches', self::ENDLESS_RICHES, 0, 0, ZoneId::Base));
        $procedures = $this->service(ProcedureReplacements::class);
        self::assertTrue($procedures->skipsDrawPhase($board, 0), 'rule 443.2');
        self::assertFalse($procedures->skipsDrawPhase($board, 1), '« YOUR Draw Phase »');

        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::VANILLA, 0, 0, ZoneId::MainDeck));
        $board->setPhase(Phase::Draw);
        $outcome = $this->service(RiftboundTurnEngine::class)->perform($board, TurnTaskId::DrawCard);

        self::assertTrue($outcome->detail['skipped'] ?? false);
        self::assertSame(0, $board->player(0)->hand->count(), 'rule 443.2 : remplacée par rien');
        self::assertSame(1, $board->player(0)->mainDeck->count());
    }

    /**
     * 369.1 / 370.1.b — « *If a card would go to your trash from anywhere other than your Main Deck, banish it
     * instead* », lu par le service réel au point de passage (`ZoneTransfer` `#vers-le-trash`).
     */
    public function test_a_discard_goes_to_banishment_while_the_card_is_on_the_board(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:riches', self::ENDLESS_RICHES, 0, 0, ZoneId::Base));
        $board->player(0)->hand->add(new CardInstance('p0:held', self::VANILLA, 0, 0, ZoneId::Hand));

        $this->service(Discard::class)->fromHand($board, 0, 'p0:held');

        self::assertSame(ZoneId::Banishment, $board->findCard('p0:held')?->zone(), 'rule 370.1.b');
        self::assertSame('p0:riches', $board->findCard('p0:held')->banishedBy(), 'rule 427.3');
    }

    private function trashPlayOf(Boardgame $board, int $seat, string $instanceId): ?AlternatePlayCost
    {
        foreach ($this->service(RiftboundSeatOffer::class)->of($board, $seat)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return $play->alternateCost;
            }
        }

        return null;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-202', 'Alice', 'Bo', rngSeed: 202, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::ENDLESS_RICHES) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
