<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-222 T2/T3 — le jeton Bomb (187.12) et les cartes qui LISENT `[Deploy]` (830.3)** : le jeton compilé une fois
 * depuis le règlement (`RuleTokens.json`), créé « *to a battlefield* » (440.2.b.1), son `[Deathknell]` lu à la Location
 * notée (808.1.d.3) ; `Overloaded Traveler`, `Command: Attack`, `Jarvan IV` (806.4), `Detonation Amplifier` (808.2).
 */
final class RadianceBombAndDeployReadersTest extends KernelTestCase
{
    private const BOMB = 'token:bomb:gear:none';

    private const DEMOLITIONIST = 'rad-001-167';

    private const COMMAND_ATTACK = 'rad-033-167';

    private const TRAVELER = 'rad-072-167';

    private const JARVAN = 'rad-091-167';

    private const BANNER = 'rad-002-167';

    private const VANILLA = 'ogn-175-298';

    /** `Detonation Amplifier` — « *Friendly [Deathknell] effects here trigger an additional time* ». */
    private const AMPLIFIER = 'rad-017-167';

    private const EXEMPLAR = 'rad-155-167';

    /** `Arena Bar` — un gear sans `[Deploy]`. */
    private const BAR = 'ogn-124-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_the_bomb_is_compiled_once_from_the_rule_and_its_creators_compile(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::BOMB);
        self::assertIsArray($artifact, 'rule 187.12 : `CardAst/rule-tokens/` porte le jeton');
        self::assertSame('deploy', $artifact['abilities'][0]['keywordId']);
        self::assertSame(['permanent_killed'], $artifact['abilities'][1]['trigger']['events'], 'rule 808.1.c');

        foreach ([self::BOMB, self::DEMOLITIONIST, 'rad-023-167', 'rad-096-167', 'rad-141-167', 'rad-169-167'] as $cardId) {
            $compilation = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertSame($cardId !== 'rad-023-167', $compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
        }

        $create = $this->effectAt(self::DEMOLITIONIST, 0)->steps[0];
        self::assertSame(ExecutableEffect::CreateObject, $create->effect);
        self::assertTrue($create->choosesLocation, 'rule 440.2.b.1 : « to a battlefield » se choisit');
        self::assertSame(self::BOMB, $create->token?->cardId);
    }

    public function test_a_bomb_is_created_at_a_battlefield_never_the_base_and_contests_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $effect = $this->effectAt(self::DEMOLITIONIST, 0);

        self::assertSame(
            ['battlefield:0', 'battlefield:1'],
            array_map(static fn (PlayLocation $l): string => $l->id(), $this->executor()->destinationsForStep($board, $effect, 0, [], 'p0:demo', 0)),
            'rule 830.1.b : « created to any battlefield », « only to a battlefield »',
        );

        $this->executor()->createTokenAtChosenLocation($board, 0, $effect, 0, PlayLocation::battlefield(0));

        $bombs = $this->bombsAt($board, 0);
        self::assertCount(1, $bombs);
        self::assertSame(['gear'], $this->printed()->cardTypesOf($bombs[0]));
        self::assertTrue($this->printed()->hasKeyword($bombs[0], TriggeredKeyword::Deploy), 'rule 187.12 : « [Deploy] »');
        self::assertNull($board->battlefieldAt(0)->contestedBy(), 'rule 190.3.a : un gear ne conteste rien');

        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);
        self::assertCount(1, $this->bombsAt($board, 0), 'rule 830.1.b.3 : pas de rappel');
    }

    public function test_the_bomb_deathknell_reads_the_location_noted_at_its_death(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $dead = $this->bomb('p0:bomb1');
        $board->player(0)->trash->add($dead);
        $board->battlefieldAt(0)->units->add($this->bomb('p0:bomb2'));
        $board->battlefieldAt(1)->units->add($this->bomb('p0:bomb3'));

        $effect = $this->effectAt(self::BOMB, 1);
        $this->executor()->execute(
            $board,
            0,
            $effect,
            [0 => 'p1:vanilla'],
            sourceInstanceId: 'p0:bomb1',
            facts: EventFacts::none()->with(EventFact::At, 'battlefield:0'),
        );

        self::assertSame(2, $board->findCard('p1:vanilla')?->damage(), 'rule 187.12 : « Deal 2 to an enemy unit here »');
        self::assertNull($board->battlefieldAt(0)->units->find('p0:bomb2'), '« kill all other Bombs you control here »');
        self::assertNotNull($board->battlefieldAt(1)->units->find('p0:bomb3'), 'rule 808.1.d.3 : « here » est la Location notée');
    }

    public function test_the_enemy_unit_here_is_offered_at_the_noted_location_and_the_amplifier_doubles_the_bomb(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->trash->add($this->bomb('p0:bomb1'));
        $requirement = $this->effectAt(self::BOMB, 1)->steps[0]->requirement;
        self::assertNotNull($requirement);
        $view = $this->service(RiftboundTargetView::class);

        self::assertSame([], $view->legalFor($board, 0, $requirement, 'p0:bomb1'), 'sans note, aucune Location');
        self::assertSame(
            ['p1:vanilla'],
            array_column($view->legalFor($board, 0, $requirement, 'p0:bomb1', notedSourceLocation: 'battlefield:0'), 'instanceId'),
            'rule 808.1.d.3 : « here » est la Location notée',
        );

        $amplified = $this->board();
        $amplified->battlefieldAt(0)->units->add(new CardInstance('p0:amp', self::AMPLIFIER, 0, 0, ZoneId::Battlefield));
        $bomb = $this->bomb('p0:bomb2');
        $amplified->battlefieldAt(0)->units->add($bomb);
        $this->service(Kill::class)->byInstruction($amplified, $bomb);
        $this->service(RiftboundTriggerDetector::class)->detect($amplified);
        $departed = [
            ...array_column($amplified->pendingTriggers()->jsonSerialize(), 'instanceId'),
            ...array_map(static fn ($item): ?string => $item->instanceId, $amplified->chain()->items()),
        ];

        self::assertSame(
            ['p0:bomb2', 'p0:bomb2'],
            array_values(array_filter($departed, static fn (?string $id): bool => $id === 'p0:bomb2')),
            'rule 808.2 : « Friendly [Deathknell] effects here trigger an additional time » ; 186.1 : le token tué reste noté',
        );
        self::assertNotNull($amplified->findCard('p0:bomb2'), 'rule 808.1.d.3 : `#les-tokens-qui-ont-cesse`');
        self::assertNull($amplified->locationOf('p0:bomb2'), 'rule 186.1 : il n’est plus à aucune Location');
    }

    public function test_a_ceased_token_round_trips_until_nothing_names_it(): void
    {
        $board = $this->board();
        $board->noteCeasedToken($this->bomb('p0:bomb1'));

        $payload = json_decode((string) json_encode($board), true);
        self::assertSame(Boardgame::SCHEMA_VERSION, $payload['schemaVersion']);
        self::assertSame('p0:bomb1', $payload['ceasedTokens'][0]['instanceId'], 'schéma 1.100 : `ceasedTokens`');
        self::assertNotNull(Boardgame::fromArray($payload)->findCard('p0:bomb1'));

        $board->forgetCeasedTokens();
        self::assertNull($board->findCard('p0:bomb1'), 'rule 186.1 : plus rien ne le nomme');
        self::assertArrayNotHasKey('ceasedTokens', $board->jsonSerialize(), 'ABSENTE quand vide');

        $this->expectException(\InvalidArgumentException::class);
        Boardgame::fromArray([...$payload, 'ceasedTokens' => 'bomb']);
    }

    public function test_exemplar_hears_the_play_of_a_deploy_gear_only(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:exemplar', self::EXEMPLAR, 0, 0, ZoneId::LegendZone));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:banner', self::BANNER, 0, 0, ZoneId::Battlefield));
        $board->player(0)->base->add(new CardInstance('p0:bar', self::BAR, 0, 0, ZoneId::Base));

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:bar', facts: EventFacts::none()->with(EventFact::At, 'base:0')));
        self::assertSame([], $this->service(RiftboundTriggerDetector::class)->detect($board), 'rule 830.3 : un gear sans Deploy');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:banner', facts: EventFacts::none()->with(EventFact::At, 'battlefield:1')));
        self::assertSame(['p0:exemplar'], array_column($this->service(RiftboundTriggerDetector::class)->detect($board), 'instanceId'));
    }

    public function test_overloaded_traveler_reads_a_friendly_deploy_gear_at_its_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $traveler = new CardInstance('p0:traveler', self::TRAVELER, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(1)->units->add($traveler);
        $printed = $this->service(LayersResolver::class)->of($board, $traveler);

        $board->battlefieldAt(0)->units->add(new CardInstance('p0:banner', self::BANNER, 0, 0, ZoneId::Battlefield));
        self::assertSame($printed, $this->service(LayersResolver::class)->of($board, $traveler), '« at my battlefield »');

        $board->battlefieldAt(1)->units->add(new CardInstance('p0:banner2', self::BANNER, 0, 0, ZoneId::Battlefield));
        self::assertSame(($printed ?? 0) + 1, $this->service(LayersResolver::class)->of($board, $traveler), 'rule 830.3');
    }

    public function test_command_attack_moves_a_friendly_deploy_gear_to_another_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->service(RiftboundEffectCompiler::class)->compile(self::COMMAND_ATTACK);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertCount(2, $compilation->mode->modes ?? [], 'rule 355.3 : deux modes, et le second est un seul geste (425)');

        $move = $this->service(RiftboundEffectCompiler::class)->compile(self::COMMAND_ATTACK, ['mode:0' => 0])->effect;
        self::assertInstanceOf(CompiledEffect::class, $move);
        $rank = null;
        foreach ($move->steps as $index => $step) {
            if ($step->effect === ExecutableEffect::Move) {
                $rank = $index;
            }
        }
        self::assertNotNull($rank);
        self::assertSame(TriggeredKeyword::Deploy, $move->steps[$rank]->requirement?->keyword, 'rule 830.3');

        $board = $this->board();
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:banner', self::BANNER, 0, 0, ZoneId::Battlefield));
        self::assertSame(
            ['battlefield:0'],
            array_map(static fn (PlayLocation $l): string => $l->id(), $this->executor()->destinationsForStep($board, $move, $rank, [$rank => 'p0:banner'], 'p0:command', 0)),
            'rule 830.1.b.2 : un gear Deploy se déplace par un effet, « to a battlefield »',
        );

        $this->executor()->moveToChosenLocation($board, $move, $rank, [$rank => 'p0:banner'], 'p0:command', PlayLocation::battlefield(0), seatIndex: 0);
        self::assertSame('battlefield:0', $board->locationOf('p0:banner'));
        self::assertNull($board->battlefieldAt(0)->contestedBy(), 'rule 452 : « the Unit or Units that moved »');
    }

    public function test_jarvan_gives_action_to_a_deploy_gear_in_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:banner', self::BANNER, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:vanilla', self::VANILLA, 0, 0, ZoneId::Hand));
        self::assertFalse($this->isAction($board, 'p0:banner'), 'rule 806 : un gear n’a pas [Action]');

        $board->player(0)->base->add(new CardInstance('p0:jarvan', self::JARVAN, 0, 0, ZoneId::Base));

        self::assertTrue($this->isAction($board, 'p0:banner'), 'rule 806.4 : « Your gear with [Deploy] have [Action] »');
        self::assertFalse($this->isAction($board, 'p0:vanilla'), 'la population de l’accord : un gear avec Deploy');
    }

    private function isAction(Boardgame $board, string $instanceId): bool
    {
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);

        foreach ($offer['plays'] as $play) {
            if (($play->card['instanceId'] ?? null) === $instanceId) {
                return $play->isAction;
            }
        }

        return false;
    }

    /** @return list<CardInstance> */
    private function bombsAt(Boardgame $board, int $battlefield): array
    {
        return array_values(array_filter(
            $board->battlefieldAt($battlefield)->units->cards(),
            static fn (CardInstance $card): bool => $card->cardId === self::BOMB,
        ));
    }

    private function bomb(string $instanceId): CardInstance
    {
        return new CardInstance(
            instanceId: $instanceId,
            cardId: self::BOMB,
            ownerIndex: 0,
            controllerIndex: 0,
            zone: str_contains($instanceId, 'bomb1') ? ZoneId::Trash : ZoneId::Battlefield,
            isToken: true,
            declared: new DeclaredTokenCharacteristics(['gear'], null, ['bomb']),
        );
    }

    private function effectAt(string $cardId, int $abilityIndex): CompiledEffect
    {
        $effect = $this->service(RiftboundEffectCompiler::class)
            ->compileAt(new EffectAddress($cardId, AbilitySection::RulesText, $abilityIndex))->effect;
        self::assertNotNull($effect, $cardId);

        return $effect;
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function printed(): PrintedCharacteristics
    {
        return $this->service(PrintedCharacteristics::class);
    }

    /** Battlefield 0 : tenu par le siège 1, une unité à lui. Battlefield 1 : ouvert. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-222-t2', 'Alice', 'Bo', rngSeed: 222, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->setController(1);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:vanilla', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(0)->setEnergy(12);
        $board->player(0)->addPower('fury', 2);

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::BOMB) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
