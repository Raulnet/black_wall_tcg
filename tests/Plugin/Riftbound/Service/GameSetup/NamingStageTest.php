<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Decision\Naming\MostReadNamingPolicy;
use App\Plugin\Riftbound\Game\Decision\Naming\NamingView;
use App\Plugin\Riftbound\Game\Decision\Naming\OfferedName;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\NamedChoice;
use App\Plugin\Riftbound\Game\Effect\NameInstruction;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Layers\CopyOf;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundNamingChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-204, T1 — le MÉCANISME de l'arrêt `naming`** (762 / 763, schéma 1.90) : la suspension, la réponse
 * écrite sur la source, la reprise, la relecture qui LÈVE, les trois énumérateurs et la politique nommée.
 * Aucune carte n'entre à cette tranche : l'effet est monté à la main.
 */
final class NamingStageTest extends KernelTestCase
{
    /** `Shipyard Skulker`, 3 [M], sans texte. */
    private const THREE = 'ogn-175-298';

    /** Recrue, 1 [M], sans texte. */
    private const ONE = 'ogn-271-298';

    public function test_a_resolution_stops_to_name_writes_on_its_source_and_resumes(): void
    {
        $board = $this->boardWithAnAbilityOnTheChain();
        $effect = new CompiledEffect([new EffectStep(new NameInstruction(NamingVocabulary::Tag))]);

        $this->playCard()->resolveTopItem($board, $effect);

        self::assertSame(SuspensionStage::Naming, $board->suspendedResolution()?->stage, 'rule 762 : la résolution attend');
        self::assertSame(0, $board->suspendedResolution()->seatIndex, 'le contrôleur de l’item');
        self::assertSame(
            SuspensionStage::Naming,
            Boardgame::fromArray(json_decode((string) json_encode($board), true))->suspendedResolution()?->stage,
            'schéma 1.90 : l’arrêt se relit',
        );

        $choice = $this->playCard()->name($board, 0, $effect, 'poro');

        self::assertSame(['rules_text:0' => ['vocabulary' => 'tag', 'value' => 'poro']], array_map(
            static fn (NamedChoice $named): array => $named->jsonSerialize(),
            $board->findCard('p0:source')?->named() ?? [],
        ), 'la valeur est sur la SOURCE, sous la clef de sa capacité');
        self::assertSame('poro', $choice->value);
        self::assertSame('poro', $board->findCard('p0:source')?->namedValue(NamingVocabulary::Tag));

        $this->playCard()->resumeResolution($board, $effect);

        self::assertNull($board->suspendedResolution());
        self::assertSame([], $board->chain()->items(), 'la capacité a fini de résoudre');
    }

    public function test_only_the_controller_names(): void
    {
        $board = $this->boardWithAnAbilityOnTheChain();
        $effect = new CompiledEffect([new EffectStep(new NameInstruction(NamingVocabulary::Tag))]);
        $this->playCard()->resolveTopItem($board, $effect);

        $this->expectException(TurnRuleViolationException::class);
        $this->playCard()->name($board, 1, $effect, 'poro');
    }

    public function test_a_source_gone_from_the_board_asks_nothing(): void
    {
        $board = $this->boardWithAnAbilityOnTheChain();
        $board->player(0)->base->remove('p0:source');
        $effect = new CompiledEffect([new EffectStep(new NameInstruction(NamingVocabulary::Tag))]);

        $this->playCard()->resolveTopItem($board, $effect);

        self::assertNull($board->suspendedResolution(), 'rule 359.3.e.6 : personne pour s’en souvenir');
    }

    public function test_no_other_friendly_unit_asks_nothing_and_one_is_offered_by_the_single_reader(): void
    {
        $board = $this->boardWithAnAbilityOnTheChain();
        $effect = new CompiledEffect([new EffectStep(new NameInstruction(NamingVocabulary::OtherFriendlyUnit))]);
        $this->playCard()->resolveTopItem($board, $effect);
        self::assertNull($board->suspendedResolution(), 'rule 355.5 : aucune autre unité amie');

        $board = $this->boardWithAnAbilityOnTheChain();
        $board->player(0)->base->add(new CardInstance('p0:other', self::ONE, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:enemy', self::ONE, 1, 1, ZoneId::Base));
        $this->playCard()->resolveTopItem($board, $effect);

        self::assertSame(SuspensionStage::Naming, $board->suspendedResolution()?->stage);
        $item = $board->topChainItem();
        self::assertNotNull($item);
        self::assertSame(
            [['p0:other', 'Recruit (DE)']],
            array_map(
                static fn (array $option): array => [$option[0], $option[1]],
                $this->naming()->options($board, $item, NamingVocabulary::OtherFriendlyUnit, 0),
            ),
            'ni la source, ni une unité ennemie',
        );

        $this->expectException(TurnRuleViolationException::class);
        $this->playCard()->name($board, 0, $effect, 'p1:enemy');
    }

    public function test_the_three_vocabularies_are_closed_and_enumerated(): void
    {
        $board = $this->boardWithAnAbilityOnTheChain();
        $item = $board->topChainItem();
        self::assertNotNull($item);

        $spells = array_column($this->naming()->options($board, $item, NamingVocabulary::SpellName, 0), 0);
        self::assertGreaterThan(200, count($spells), 'rule 762 : tout le corpus, pas la main');
        self::assertContains('Hextech Ray', $spells);
        self::assertNotContains('Recruit', $spells, 'une unité n’est pas un sort');
        self::assertSame($spells, array_values(array_unique($spells)), 'un nom une fois');

        $tags = array_column($this->naming()->options($board, $item, NamingVocabulary::Tag, 0), 0);
        self::assertContains('poro', $tags, 'rule 763.1');
        self::assertContains('miss_fortune', $tags);
    }

    public function test_a_named_value_reads_back_and_an_unknown_one_raises(): void
    {
        $card = new CardInstance('p0:x', self::THREE, 0, 0, ZoneId::Base);
        $card->name(NamedChoice::keyOf(AbilitySection::RulesText, 1), new NamedChoice(NamingVocabulary::SpellName, 'Hextech Ray'));
        $payload = $card->jsonSerialize();

        self::assertSame(['rules_text:1' => ['vocabulary' => 'spell_name', 'value' => 'Hextech Ray']], $payload['named']);
        self::assertSame($payload, CardInstance::fromArray($payload)->jsonSerialize(), 'schéma 1.90 : relecture exacte');
        self::assertArrayNotHasKey('named', (new CardInstance('p0:y', self::THREE, 0, 0, ZoneId::Base))->jsonSerialize(), 'ABSENTE quand vide');

        $card->moveTo(ZoneId::Trash);
        self::assertSame([], $card->named(), 'rule 124.1 : un nouvel objet n’a rien nommé');

        $payload['named'] = ['rules_text:1' => ['vocabulary' => 'colour', 'value' => 'red']];
        $this->expectException(\ValueError::class);
        CardInstance::fromArray($payload);
    }

    public function test_a_malformed_ability_key_raises(): void
    {
        $payload = (new CardInstance('p0:x', self::THREE, 0, 0, ZoneId::Base))->jsonSerialize();
        $payload['named'] = ['nowhere' => ['vocabulary' => 'tag', 'value' => 'poro']];

        $this->expectException(\InvalidArgumentException::class);
        CardInstance::fromArray($payload);
    }

    public function test_a_copy_held_by_an_attachment_reads_back_and_reverts(): void
    {
        $unit = new CardInstance('p0:u', self::ONE, 0, 0, ZoneId::Base);
        $copy = $unit->becomingACopyOf(self::THREE, 1, 'p0:gear');

        self::assertSame(['ownCardId' => self::ONE, 'ownMight' => 1, 'whileAttachedBy' => 'p0:gear'], $copy->jsonSerialize()['copyOf']);
        self::assertSame($copy->jsonSerialize(), CardInstance::fromArray($copy->jsonSerialize())->jsonSerialize());
        self::assertSame(self::ONE, $copy->revertingTheCopy()->cardId, 'rule 718.1 : rendue à ce qu’elle était');
        self::assertArrayNotHasKey('copyOf', $copy->revertingTheCopy()->jsonSerialize());
        self::assertArrayNotHasKey('whileAttachedBy', $unit->becomingACopyOf(self::THREE, 1)->jsonSerialize()['copyOf'] ?? [], 'une copie permanente');

        $this->expectException(\InvalidArgumentException::class);
        CopyOf::fromArray(['ownCardId' => self::ONE, 'ownMight' => 1, 'whileAttachedBy' => 7]);
    }

    public function test_the_stage_reads_back_and_resumes_a_resolution(): void
    {
        self::assertFalse(SuspensionStage::Naming->onAPendingItem());
        self::assertTrue(SuspensionStage::Naming->asksForAName());
        self::assertFalse(SuspensionStage::Naming->asksForACardInHand());
        self::assertSame('762', SuspensionStage::Naming->rule());
    }

    public function test_the_policy_names_the_most_read_value_and_avows_when_nothing_decides(): void
    {
        $policy = new MostReadNamingPolicy();
        $read = new NamingView(0, 0, NamingVocabulary::Tag, [
            new OfferedName('name:0:0', 'bird', 0),
            new OfferedName('name:0:1', 'poro', 2),
            new OfferedName('name:0:2', 'yordle', 2),
        ]);

        self::assertSame('name:0:1', $policy->choose($read), 'la plus forte lecture, la première à égalité');
        self::assertSame(MostReadNamingPolicy::NAME, $policy->decidedBy($read));

        $blind = new NamingView(0, 0, NamingVocabulary::SpellName, [
            new OfferedName('name:0:0', 'A', 0),
            new OfferedName('name:0:1', 'B', 0),
        ]);

        self::assertSame('name:0:0', $policy->choose($blind));
        self::assertSame(MostReadNamingPolicy::AVOWAL, $policy->decidedBy($blind), 'un aveu, pas une décision');
    }

    private function boardWithAnAbilityOnTheChain(): Boardgame
    {
        $board = Boardgame::newDuel('m-204-t1', 'Alice', 'Bo', rngSeed: 204, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::THREE, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::THREE, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->player(0)->base->add(new CardInstance('p0:source', self::THREE, 0, 0, ZoneId::Base));
        $board->pushChainItem(new ChainItem('p0:source', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));

        return $board;
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }

    private function naming(): RiftboundNamingChoice
    {
        $service = static::getContainer()->get(RiftboundNamingChoice::class);
        \assert($service instanceof RiftboundNamingChoice);

        return $service;
    }
}
