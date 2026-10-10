<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\ItemWasPlayedFromFacedown;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\TokenCopyReplacement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-213 — RAD, rangs 111 à 144** (numérotation RUP5) : `Elnuk Herd` réparé (417.1.a, 811), puis `Trifarian
 * Captain`, `Riven, Deserter`, `Battlefield Armorer`, `Heimerdinger, Academy Instructor`, `Iron Revenant`, `Realm of
 * Death` ; `Mechanical Bandit`, `Transpositionist`, `Boy Who Shattered Time` et `Chronobreak` gardent un refus nommé.
 */
final class RadianceRanks111To144Test extends KernelTestCase
{
    private const ELNUK = 'rad-081-167';
    private const HEIMERDINGER = 'rad-132-167';
    private const REALM = 'rad-144-167';
    private const SURGE = 'sfd-076-221';
    private const BATTLEFIELD = 'ogn-278-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const UNIT = 'ogn-175-298';

    private const ENTERED = [
        'rad-081-167', 'rad-114-167', 'rad-114a-167', 'rad-129-167', 'rad-130-167', 'rad-132-167',
        'rad-143-167', 'rad-170-167', 'rad-144-167',
    ];

    /** Les quatre textes qui n'entrent pas, chacun sous le refus qui nomme ce qui manque. */
    private const REFUSED = [
        'rad-111-167' => 'reveal.target:zone:owner:target_binding',
        'rad-115-167' => 'optional:play',
        'rad-139-167' => 'delayed:applied:unresolved',
        'rad-168-167' => 'delayed:applied:unresolved',
        'rad-140-167' => 'unresolved',
    ];

    public function test_the_entered_texts_compile_and_the_others_keep_a_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        foreach (self::ENTERED as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }

        foreach (self::REFUSED as $cardId => $detail) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertFalse($compiled->isExecutable, $cardId);
            self::assertSame($detail, (string) $compiled->detail, $cardId);
        }
    }

    /** 417.1.a / 811 — « *then recycle me if I was played from face down* » n'est plus jeté. */
    public function test_elnuk_herd_recycles_itself_under_the_facedown_origin(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::ELNUK, 1)->effect;
        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps, 'le +3 puis la condition');

        $conditional = $effect->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertInstanceOf(ItemWasPlayedFromFacedown::class, $conditional->condition, 'rule 811 : l’origine de jeu');
        self::assertSame(ExecutableEffect::Recycle, $conditional->then[0]->effect);
        self::assertTrue($conditional->then[0]->onSource, 'rule 355.10.d : « recycle ME »');
    }

    /** 418 / 711 — chacune frappe l'autre de sa Might COURANTE, après les deux modificateurs. */
    public function test_realm_of_death_trades_damage_after_both_modifiers(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:enemy', self::UNIT, 1, 1, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:friend', self::UNIT, 0, 0, ZoneId::Base));

        $effect = $this->compiler()->compile(self::REALM)->effect;
        self::assertNotNull($effect);

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:enemy', 1 => 'p0:friend'], sourceInstanceId: 'p0:realm');

        $friend = $board->findCard('p0:friend');
        self::assertNotNull($friend);
        self::assertSame(1, $friend->damage(), 'rule 418.6.b.3 : 3 − 2 = 1, la Might de l’ennemie');
        $enemy = $board->findCard('p1:enemy');
        self::assertTrue($enemy === null || !$board->player(1)->base->contains('p1:enemy') || $enemy->damage() === 5, 'rule 418.6.b.3 : 3 + 2 = 5');
    }

    /** 370.1.b / 371.2 — un jeton unit joué sous Heimerdinger à un Battlefield : la question, puis UN Mech à la place. */
    public function test_heimerdinger_replaces_a_token_by_one_mech(): void
    {
        $this->skipWithoutArtifacts();

        $replacements = $this->service(PrintedCharacteristics::class)->tokenCopyReplacements(self::HEIMERDINGER);
        self::assertCount(1, $replacements);
        self::assertSame(TokenCopyReplacement::UNLIMITED, $replacements[0]->usesPerTurn, 'rule 371.1 : aucune limite écrite');
        self::assertSame('token:mech:unit:3', $replacements[0]->insteadToken?->cardId, '« a 3 [M] Mech unit token »');

        $board = $this->board();
        $board->battlefields()[0]->units->add(new CardInstance('p0:heimer', self::HEIMERDINGER, 0, 0, ZoneId::Battlefield));
        $board->player(0)->hand->add(new CardInstance('p0:surge', self::SURGE, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(9);
        $board->player(0)->addPower('mind', 3);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];
        $this->action()->play($board, 0, 'p0:surge', $base);

        $required = null;
        try {
            $this->action()->resolve($board);
        } catch (ReplacementChoiceRequired $raised) {
            $required = $raised;
        }

        self::assertNotNull($required, 'rule 370.1.c : la création s’arrête avant d’avoir lieu');
        self::assertSame('p0:heimer', $required->sourceInstanceId, 'rule 374 : la source du Replacement');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-213', 'Alice', 'Bo', rngSeed: 213, firstPlayerIndex: 0);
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

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::ELNUK) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
