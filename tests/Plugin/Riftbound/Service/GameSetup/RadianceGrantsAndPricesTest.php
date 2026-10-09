<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\BanishFromDeckTopInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-211, T3 — les accords et les prix** : `Watchful Curator` (133.4.a.2 / 809.2 : « *Your gear have
 * [Deflect]* »), `Clocktower Guardian` (420.1.a / 383.3.a.3 / 356.1.b.2 : « *[Deathknell][>] Banish the top card of
 * your Main Deck. You may play it, ignoring its Energy cost.* ») et `Orianna, Mechanical Marvel`, qui garde un refus
 * nommé (`CostModifierShape` `#une-remise-offerte`).
 */
final class RadianceGrantsAndPricesTest extends KernelTestCase
{
    private const CURATOR = 'rad-037-167';

    private const CLOCKTOWER = 'rad-067-167';

    private const ORIANNA = 'rad-068-167';

    /** `Resplendent Rostrum` — un gear. */
    private const GEAR = 'rad-046-167';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_the_curator_gives_deflect_to_friendly_gear_only(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::CURATOR)->isExecutable);

        $board = $this->board();
        $gear = new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Base);
        $unit = new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base);
        $enemyGear = new CardInstance('p1:gear', self::GEAR, 1, 1, ZoneId::Base);
        $board->player(0)->base->add($gear);
        $board->player(0)->base->add($unit);
        $board->player(1)->base->add($enemyGear);

        self::assertSame(0, $this->might()->deflectValueOf($board, $gear), 'sans la source, rien');

        $board->player(0)->base->add(new CardInstance('p0:curator', self::CURATOR, 0, 0, ZoneId::Base));

        self::assertSame(1, $this->might()->deflectValueOf($board, $gear), 'rule 809.1.b.3 / 133.4.a.2 : « Your gear have [Deflect] »');
        self::assertSame(0, $this->might()->deflectValueOf($board, $unit), 'une unité n’est pas un gear');
        self::assertSame(0, $this->might()->deflectValueOf($board, $enemyGear), 'rule 740.1.a : « your »');

        $board->player(0)->base->add(new CardInstance('p0:curator2', self::CURATOR, 0, 0, ZoneId::Base));
        self::assertSame(2, $this->might()->deflectValueOf($board, $gear), 'rule 809.2 : deux sources se somment');
    }

    public function test_the_clocktower_banishes_the_top_card_and_may_play_it_ignoring_its_energy(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAt(new EffectAddress(self::CLOCKTOWER, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        self::assertInstanceOf(BanishFromDeckTopInstruction::class, $effect->steps[0]->effect);
        self::assertSame(ExecutableEffect::Play, $effect->steps[1]->effect);
        self::assertSame(0, $effect->steps[1]->boundToStep, '« play IT » : la carte que le rang 0 a bannie');
        self::assertTrue($effect->steps[1]->play->fromBanishment ?? false, 'rule 419.1.a : depuis le Bannissement');

        $board = $this->board();
        $clocktower = new CardInstance('p0:clocktower', self::CLOCKTOWER, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($clocktower);
        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->setEnergy(3);

        $this->service(Kill::class)->byInstruction($board, $clocktower);
        self::assertCount(1, $this->service(RiftboundTriggerDetector::class)->detect($board), 'rule 808.1.c : « When I die »');

        $this->resolveAccepting($board);

        self::assertNull($board->player(0)->mainDeck->find('p0:top'), 'rule 427.1 : bannie');
        self::assertNull($board->player(0)->banishment->find('p0:top'), 'rule 419.1.a : puis jouée depuis le Bannissement');
        self::assertNotNull($board->player(0)->base->find('p0:top'), 'rule 359.2 : sur le Board');
        self::assertSame(3, $board->player(0)->energy(), 'rule 356.1.b.2 : l’Energy est ignorée, rien n’est payé');
    }

    public function test_orianna_keeps_a_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::ORIANNA);
        self::assertFalse($compiled->isExecutable);
        self::assertSame(EffectCompilationRefusal::UnsupportedAbility, $compiled->refusal);
        self::assertSame('static:cost_modifier:optional', $compiled->detail, '`#une-remise-offerte` : une remise offerte, une fois par tour');
    }

    private function resolveAccepting(Boardgame $board): void
    {
        for ($guard = 0; $guard < 12 && !$board->chainIsEmpty(); ++$guard) {
            $costs = $this->action()->pendingResolutionCosts($board);

            if ($costs !== []) {
                foreach ($costs as $cost) {
                    if (str_contains((string) $cost['id'], 'accept')) {
                        $this->action()->decideResolutionCost($board, 0, (string) $cost['id']);

                        break;
                    }
                }

                if ($board->suspendedResolution()?->isAnswered() === true) {
                    $this->action()->resumeResolution($board);
                }

                continue;
            }

            $locations = $this->action()->pendingLocations($board);

            if ($locations !== []) {
                $this->action()->chooseLocation($board, 0, (string) $locations[0]['id']);

                continue;
            }

            // 383.3.b — la déclenchée se finalise d'abord (rien à choisir ni à payer ici).
            if ($board->chain()->oldestPending()?->kind === ChainItemKind::Ability) {
                $board->chain()->oldestPending()->finalize();

                continue;
            }

            if ($board->chain()->oldestPending()?->kind === ChainItemKind::Permanent) {
                $this->action()->pay($board, 0, $this->base($board));

                continue;
            }

            $this->action()->resolve($board);
        }
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-211-t3', 'Alice', 'Bo', rngSeed: 211, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    private function might(): LayersResolver
    {
        return $this->service(LayersResolver::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::CURATOR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
