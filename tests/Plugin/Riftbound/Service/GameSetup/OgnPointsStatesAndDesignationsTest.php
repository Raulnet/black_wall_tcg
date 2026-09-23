<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PlayerStat;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Trigger\TriggerDesignation;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-145, tranche 1 — six lectures sans schéma** : les points d'un joueur (194), deux bornes
 * sur un contre (425), une population d'ÉTAT (704, 185.1), « *alone* » à la détection (740.2) et
 * la prise d'un lot qui BANNIT avant de jouer (427, 419.3).
 *
 * | Carte | Ce qui l'ouvre |
 * |---|---|
 * | `Draven, Showboat` ×2 | {@see PlayerStat::Points} sur une passive `sourceOnly` — la Might lit les points comme `[Level N]` lit l'XP |
 * | `Defy` | le plafond de coût IMPRIMÉ lu sur un Chain Item (`RiftboundEffectCompiler` `#le-plafond-dun-contre`) |
 * | `Spirit's Refuge`, `Lillia` ×2 (et leurs compagnes) | `FriendlyGrant::$state` (`#un-etat`) |
 * | `Mask of Foresight` | {@see TriggerDesignation} et « *give **it** +1 [M]* » sur l'objet du fait |
 * | `Reinforce`, `Void Burrower` | `#bannir-puis-jouer-dans-un-lot` |
 */
final class OgnPointsStatesAndDesignationsTest extends KernelTestCase
{
    /** @return iterable<string, array{string}> */
    public static function entering(): iterable
    {
        foreach ([
            'Draven, Showboat' => 'ogn-028-298',
            'Draven, Showboat (VEN)' => 'ven-172-166',
            'Defy' => 'ogn-045-298',
            "Spirit's Refuge" => 'ogn-063-298',
            'Lillia, Protector of Dreams' => 'unl-058-219',
            'Lillia, Protector of Dreams (alt)' => 'unl-058a-219',
            'Mask of Foresight' => 'ogn-060-298',
            'Reinforce' => 'ogn-062-298',
            'Void Burrower' => 'sfd-243-221',
        ] as $name => $cardId) {
            yield $name => [$cardId];
        }
    }

    #[DataProvider('entering')]
    public function test_the_card_compiles(string $cardId): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile($cardId);

        self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->refusal?->value . ' ' . $compiled->detail);
    }

    /**
     * **`Fiora, Peerless` reste dehors, et son refus a DESCENDU d'un cran** : sa désignation
     * « *one on one* » (740.2.b) se lit, et c'est la DURÉE « *this combat* » qui bloque — un
     * compteur que `EffectDuration` ne porte pas (un schéma que ce cadrage ne monte pas).
     */
    public function test_fiora_is_refused_on_its_combat_duration(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['sfd-110-221', 'sfd-110a-221'] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertSame(EffectCompilationRefusal::UnsupportedNode, $compiled->refusal);
            self::assertSame('double:duration:this_combat', $compiled->detail);
        }
    }

    /**
     * **194 / 740.1.a — « *My Might is increased by your points* »** : les points du CONTRÔLEUR,
     * relus à chaque calcul ; ceux de l'adversaire ne comptent pas.
     */
    public function test_a_might_read_on_the_controller_points(): void
    {
        $game = $this->board();
        $draven = $this->place($game, 'draven', 0);
        $resolver = new LayersResolver(new DeclaredCharacteristics(
            ['draven' => 3],
            friendlyGrantsByCardId: ['draven' => [new FriendlyGrant(
                new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1, null, PlayerStat::Points),
                unitsOnly: false,
                excludesSource: false,
                atSourceLocation: false,
                sourceOnly: true,
            )]],
        ));

        self::assertSame(3, $resolver->of($game, $draven), 'aucun point — la Might imprimée');

        $game->player(1)->addPoints(5);
        self::assertSame(3, $resolver->of($game, $draven), '740.1.a — les points d’en face ne sont pas « your points »');

        $game->player(0)->addPoints(4);
        self::assertSame(7, $resolver->of($game, $draven), '194 — 3 + 4 points');
    }

    /**
     * **704 / 185.1 — une population de passive bornée par un ÉTAT** (`FriendlyGrant` `#un-etat`).
     */
    public function test_a_passive_population_bounded_by_a_state(): void
    {
        $game = $this->board();
        $this->place($game, 'refuge', 0);
        $buffed = $this->place($game, 'plain', 0);
        $bare = $this->place($game, 'plain', 0);
        $buffed->placeBuff();

        $token = new CardInstance('i-token', 'plain', 0, 0, ZoneId::Battlefield, isToken: true);
        $game->battlefieldAt(0)->units->add($token);

        $resolver = new LayersResolver(new DeclaredCharacteristics(
            ['plain' => 2, 'refuge' => 1],
            friendlyGrantsByCardId: ['refuge' => [
                new FriendlyGrant(
                    new ContinuousGrant(EffectLayer::Ability, ModifierOperation::GrantKeyword, GrantableKeywords::from('deflect'), 1),
                    unitsOnly: true,
                    excludesSource: false,
                    atSourceLocation: false,
                    state: TargetState::Buffed,
                ),
                new FriendlyGrant(
                    new ContinuousGrant(EffectLayer::Ability, ModifierOperation::GrantKeyword, GrantableKeywords::from('tank'), 0),
                    unitsOnly: true,
                    excludesSource: false,
                    atSourceLocation: false,
                    state: TargetState::Token,
                ),
            ]],
        ));

        self::assertSame(1, $resolver->deflectValueOf($game, $buffed), '704 — un compteur de Buff');
        self::assertSame(0, $resolver->deflectValueOf($game, $bare), 'sans compteur, rien');
        self::assertTrue($resolver->hasTank($game, $token), '185.1 — la nature de token');
        self::assertFalse($resolver->hasTank($game, $bare));
    }

    /**
     * **740.2.a / 740.2.b — « *alone* » et « *one on one* »**, lus sur le Board de l'instant.
     */
    public function test_alone_and_one_on_one_read_the_location(): void
    {
        $game = $this->board();
        $printed = new DeclaredCharacteristics(['plain' => 2]);
        $mine = $this->place($game, 'plain', 0);

        self::assertTrue(TriggerDesignation::Alone->holdsFor($game, $mine->instanceId, $printed));
        self::assertFalse(TriggerDesignation::OneOnOne->holdsFor($game, $mine->instanceId, $printed), '740.2.b — aucune unité ennemie');

        $enemy = $this->place($game, 'plain', 1);
        self::assertTrue(TriggerDesignation::OneOnOne->holdsFor($game, $mine->instanceId, $printed));

        $this->place($game, 'plain', 1);
        self::assertFalse(TriggerDesignation::OneOnOne->holdsFor($game, $mine->instanceId, $printed), 'deux ennemies : la sienne n’est plus seule');
        self::assertTrue(TriggerDesignation::Alone->holdsFor($game, $mine->instanceId, $printed));

        $this->place($game, 'plain', 0);
        self::assertFalse(TriggerDesignation::Alone->holdsFor($game, $mine->instanceId, $printed), '740.2.a — une amie de plus');
        self::assertFalse(TriggerDesignation::Alone->holdsFor($game, 'nobody', $printed));
        unset($enemy);
    }

    /**
     * **425 / 356.1 — `Defy` plafonne le coût IMPRIMÉ du sort visé**, jamais son Total Cost.
     */
    public function test_defy_bounds_the_printed_cost_of_a_spell_on_the_chain(): void
    {
        $this->skipWithoutArtifacts();

        $requirement = $this->compiler()->compile('ogn-045-298')->effect?->steps[0]->requirement;

        self::assertNotNull($requirement);
        self::assertTrue($requirement->onChain, '355.9.a.2 — un sort sur la Chain');
        self::assertNull($requirement->mightBound, '711 — un Chain Item n’a pas de Might à borner');
        self::assertTrue($requirement->admitsPrintedCost(4, 1));
        self::assertFalse($requirement->admitsPrintedCost(5, 0), 'no more than [4]');
        self::assertFalse($requirement->admitsPrintedCost(2, 2), 'no more than [1 Power]');
    }

    /**
     * **427 / 419.3 — la prise du lot BANNIT, puis joue depuis le Bannissement**, avec la remise de
     * la 356.4.a et la population bornée par « *a unit* ».
     */
    public function test_reinforce_takes_a_unit_by_banishing_it_first(): void
    {
        $this->skipWithoutArtifacts();

        $steps = $this->compiler()->compile('ogn-062-298')->effect->steps ?? [];

        self::assertCount(1, $steps, 'un seul rang : le regard, la prise et le reste');
        $step = $steps[0];
        self::assertSame(ExecutableEffect::Play, $step->effect);
        self::assertSame(['unit'], $step->fromPool?->cardTypeIds);
        self::assertTrue($step->play?->fromBanishment, '427 — la prise passe par le Bannissement');
        self::assertTrue($step->play->fromPool);
        self::assertSame(5, $step->play->cost->reduction, '356.4.a — « *reducing its cost by [5]* »');

        // 355.9 — la population du lot est bornée par le type, au lecteur UNIQUE de la 136.
        $game = $this->board();
        foreach (['a-spell', 'a-gear', 'a-unit'] as $i => $cardId) {
            $game->player(0)->mainDeck->add(new CardInstance('i-deck-' . $i, $cardId, 0, 0, ZoneId::MainDeck));
        }
        $candidates = (new PoolCandidates(new DeclaredCharacteristics(
            ['a-unit' => 2],
            typesByCardId: ['a-spell' => ['spell'], 'a-gear' => ['gear'], 'a-unit' => ['unit']],
        )))->forStep($game, 0, $step);

        self::assertSame(['i-deck-2'], array_map(static fn (CardInstance $card): string => $card->instanceId, $candidates));
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-145', 'Alice', 'Bo', rngSeed: 145, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $game;
    }

    private function place(Boardgame $game, string $cardId, int $seat): CardInstance
    {
        static $count = 0;
        $card = new CardInstance(sprintf('i-%s-%d-%d', $cardId, $seat, ++$count), $cardId, $seat, $seat, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($card);

        return $card;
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

        if ($reader->read('ogn-028-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
