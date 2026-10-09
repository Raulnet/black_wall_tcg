<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableReason;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-148, tranche 1 — `[Backline]` (826), `Mageseeker Warden` (054.2, 416) et `Leona, Zealot`
 * (471.1, 479.4.b)**, mesurées sur les artefacts réels, plus la borne d'usage de `Caitlyn,
 * Patrolling` (377.2.b) qui l'attendait derrière son mot-clef.
 */
final class OgnBacklineWardenLeonaTest extends KernelTestCase
{
    private const CAITLYN = 'ogn-068-298';

    /**
     * **Les huit impressions qui ENTRENT par cette tranche**, et la raison que chacune bute encore
     * quand elle ne compile pas — la somme close se lit au dossier de la task.
     *
     * @return iterable<string, array{0: string}>
     */
    public static function entering(): iterable
    {
        yield 'Caitlyn, Patrolling' => [self::CAITLYN];
        yield 'Mageseeker Warden' => ['ogn-070-298'];
        yield 'Leona, Zealot' => ['ogn-079-298'];
        yield 'Leona, Zealot (alt)' => ['ogn-079a-298'];
        yield 'Enthusiastic Promoter' => ['unl-043-219'];
        yield 'Xerath, Freed' => ['unl-026-219'];
        yield 'Ultrasoft Poro' => ['unl-160-219'];
        // Tranche 3 — l'état Stunned lu au moment du fait (schéma 1.57).
        yield 'Solari Shrine' => ['ogn-072-298'];
        // Tranche 3 — plusieurs Buffs (schéma 1.58).
        yield 'Lee Sin, Ascetic' => ['ogn-078-298'];
        yield 'Lee Sin, Ascetic (alt)' => ['ogn-078a-298'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('entering')]
    public function test_the_card_compiles(string $cardId): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile($cardId);

        self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
    }

    /**
     * **377.2.b — « *Use this ability only while I'm at a battlefield* »** : la borne que la
     * grammaire écrit en QUEUE d'effet est une condition d'USAGE, lue par l'offre.
     */
    public function test_caitlyn_is_restricted_at_her_base_and_offered_at_a_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->mainPhase();
        $caitlyn = new CardInstance('p0:caitlyn', self::CAITLYN, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($caitlyn);
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:target', self::CAITLYN, 1, 1, ZoneId::Battlefield));

        $offer = $this->seatOffer()->of($board, 0);
        self::assertSame([], $this->ids($offer['activations']), 'rule 377.2.b : à la Base');
        self::assertSame(['p0:caitlyn'], $this->ids($offer['restricted']));
        self::assertSame(ActivationRestriction::AtABattlefield, $offer['restricted'][0]->restriction);
        self::assertSame(
            UnplayableReason::NotAtABattlefield,
            UnplayableReason::forRestriction(ActivationRestriction::AtABattlefield),
        );

        $board->player(0)->base->remove('p0:caitlyn');
        $caitlyn->moveTo(ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($caitlyn);

        $offer = $this->seatOffer()->of($board, 0);
        self::assertSame(['p0:caitlyn'], $this->ids($offer['activations']), 'rule 377.2.b : à un Battlefield');
    }

    /**
     * @param list<RiftboundActivation> $activations
     *
     * @return list<string>
     */
    private function ids(array $activations): array
    {
        return array_values(array_unique(array_map(
            static fn (RiftboundActivation $a): string => $a->instanceId,
            $activations,
        )));
    }

    private function mainPhase(): Boardgame
    {
        $board = Boardgame::newDuel('m-148', 'Alice', 'Bo', rngSeed: 148);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', 'another-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::CAITLYN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
