<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\Condition\ControlsAFacedownCard;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-149, tranche 1 — cinq lectures sans schéma.**
 *
 * | Carte | Ce qui l'ouvre |
 * |---|---|
 * | `Gemcraft Seer`, `Forecaster`, `Breakneck Mech` | `KeywordsResolver` `#une-passive-de-soi` lit une POPULATION (477.2) |
 * | `Mushroom Pouch` | {@see ControlsAFacedownCard} (107.3.c) |
 * | `Ava Achiever` | `PlayEffectShape` `#ici-hors-dun-lot` et un mot-clef IMPRIMÉ en zone (811.5) |
 * | `Dr. Mundo, Expert` | la Might compte le Trash (`DerivedAmountShape` `#un-compte-de-zone`) — et la carte reste refusée sur son SECOND texte |
 * | `Ekko, Recurrent` | « *Recycle me* », coût de base (383.3.b, `PlayCard` `#recycler-la-source`) |
 */
final class OgnSeerPouchAvaMundoEkkoTest extends KernelTestCase
{
    /** @return iterable<string, array{string}> */
    public static function entering(): iterable
    {
        foreach ([
            'Gemcraft Seer' => 'ogn-100-298',
            'Forecaster' => 'sfd-065-221',
            'Breakneck Mech' => 'sfd-071-221',
            'Mushroom Pouch' => 'ogn-101-298',
            'Ava Achiever' => 'ogn-107-298',
            'Ekko, Recurrent' => 'ogn-110-298',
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
     * **416.6 — `Dr. Mundo` reste dehors sur « *recycle 3 from your trash* »** : le recyclage
     * laisse CHOISIR les cartes en pleine résolution, un énumérateur que ce cadrage n'a pas écrit.
     * Sa PREMIÈRE capacité, elle, se lit — le refus a descendu d'une capacité.
     */
    public function test_mundo_is_refused_on_his_second_text(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile('ogn-109-298');

        self::assertSame(EffectCompilationRefusal::UnsupportedField, $compiled->refusal);
        self::assertSame('recycle.fromZone', $compiled->detail);
    }

    /**
     * **477.2 / 817.1.b — « *Other friendly units have [Vision]* »** : un AUTRE objet ami du Board
     * l'a, la source ne se l'accorde pas, l'adversaire et une carte en main non plus (363).
     */
    public function test_a_population_passive_grants_a_triggered_keyword(): void
    {
        $game = $this->board();
        $seer = $this->place($game, 'seer', 0);
        $ally = $this->place($game, 'plain', 0);
        $enemy = $this->place($game, 'plain', 1);
        $inHand = new CardInstance('i-hand', 'plain', 0, 0, ZoneId::Hand);
        $game->player(0)->hand->add($inHand);

        $resolver = new KeywordsResolver(new DeclaredCharacteristics(
            ['plain' => 2, 'seer' => 3],
            friendlyGrantsByCardId: ['seer' => [new FriendlyGrant(
                new ContinuousGrant(EffectLayer::Ability, ModifierOperation::GrantKeyword, TriggeredKeyword::Vision, 0),
                unitsOnly: true,
                excludesSource: true,
                atSourceLocation: false,
            )]],
        ));

        self::assertTrue($resolver->has($game, $ally, TriggeredKeyword::Vision), '477.2 — un autre ami l’a');
        self::assertFalse($resolver->has($game, $seer, TriggeredKeyword::Vision), '« *Other* » — pas la source');
        self::assertFalse($resolver->has($game, $enemy, TriggeredKeyword::Vision), '740.1.a — pas l’adversaire');
        self::assertFalse($resolver->has($game, $inHand, TriggeredKeyword::Vision), '363 — une carte en main n’est pas un objet du Board');
    }

    /** **107.3.c — contrôler une carte face cachée**, c'est contrôler le lieu dont la zone n'est pas vide. */
    public function test_a_facedown_card_is_controlled_through_its_battlefield(): void
    {
        $game = $this->board(controllerOfZero: 0);
        $predicate = new ControlsAFacedownCard();

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'aucune carte cachée');

        $game->battlefieldAt(1)->facedownZone->add(new CardInstance('i-fd-1', 'plain', 1, 1, ZoneId::FacedownZone));
        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), '107.3.c — le lieu d’en face');
        self::assertTrue($predicate->isSatisfiedBy($game, 1, null), 'l’autre siège, lui, contrôle la sienne');

        $game->battlefieldAt(0)->facedownZone->add(new CardInstance('i-fd-0', 'plain', 0, 0, ZoneId::FacedownZone));
        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));
    }

    /** **416.6 / 108.2.d — la Might compte les cartes du Trash du CONTRÔLEUR**, relues à chaque calcul. */
    public function test_a_passive_counts_the_controllers_trash(): void
    {
        $game = $this->board();
        $mundo = $this->place($game, 'mundo', 0);
        $resolver = new LayersResolver(new DeclaredCharacteristics(
            ['mundo' => 6, 'plain' => 1],
            friendlyGrantsByCardId: ['mundo' => [new FriendlyGrant(
                new ContinuousGrant(
                    EffectLayer::Arithmetic,
                    ModifierOperation::Increase,
                    null,
                    1,
                    new TargetRequirement([], zone: TargetZone::Trash),
                ),
                unitsOnly: false,
                excludesSource: false,
                atSourceLocation: false,
                sourceOnly: true,
            )]],
        ));

        self::assertSame(6, $resolver->of($game, $mundo), 'un Trash vide');

        $game->player(1)->trash->add(new CardInstance('i-t-9', 'plain', 1, 1, ZoneId::Trash));
        self::assertSame(6, $resolver->of($game, $mundo), '740.1.a — le Trash d’en face ne compte pas');

        $game->player(0)->trash->add(new CardInstance('i-t-1', 'plain', 0, 0, ZoneId::Trash));
        $game->player(0)->trash->add(new CardInstance('i-t-2', 'plain', 0, 0, ZoneId::Trash));
        self::assertSame(8, $resolver->of($game, $mundo), '6 + deux cartes au Trash');
    }

    /**
     * **383.3.b.1 / 416.3 — « *Recycle me* »** : payé depuis le Trash du propriétaire, la carte passe
     * sous son Main Deck ; absente, la capacité est RETIRÉE.
     */
    public function test_recycle_me_is_paid_from_the_trash_or_withdraws_the_ability(): void
    {
        $game = $this->board();
        $ekko = new CardInstance('i-ekko', 'ekko', 0, 0, ZoneId::Trash);
        $game->player(0)->trash->add($ekko);
        $item = new ChainItem('i-ekko', 0, ChainItemKind::Ability, sourceAbilityIndex: 1);
        $game->pushChainItem($item);

        self::assertTrue($this->playCard()->payRecycledSourceBaseCost($game, $item));
        self::assertSame([], $game->player(0)->trash->cards());
        self::assertContains('i-ekko', array_map(static fn (CardInstance $c): string => $c->instanceId, $game->player(0)->mainDeck->cards()));
        self::assertSame(1, $this->chainSize($game), 'payé — la capacité reste pour être finalisée');

        self::assertFalse($this->playCard()->payRecycledSourceBaseCost($game, $item), '416.3 — elle n’est plus au Trash');
        self::assertSame(0, $this->chainSize($game), '383.3.b.1 — la capacité est retirée');
    }

    private function board(?int $controllerOfZero = null): Boardgame
    {
        $game = Boardgame::newDuel('m-149', 'Alice', 'Bo', rngSeed: 149, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone), $controllerOfZero),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone), 1),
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

    private function chainSize(Boardgame $game): int
    {
        return count($game->chain()->items());
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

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

        if ($reader->read('ogn-100-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
