<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceDurability;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceForm;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceRestriction;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSource;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceTrigger;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CardFilter;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStep;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use App\Plugin\Riftbound\Service\Playbook\CompiledUsages;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PreconditionBoxChecker;
use App\Plugin\Riftbound\Service\Playbook\UsageCompiler;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Du Playbook et de la classification aux usages d'une carte (task E2/2.8). Le Playbook de test référence
 * `early-pressure` v1 (task 1.10, lu par `PlayReader`) et `first-entrant-punish` à une version que le magasin n'a
 * pas.
 *
 * **Le refus `hidden_at_level` est atteint depuis la task E3/1.10** : le Play v2 de fixture `flexibility-gate` nomme
 * `flexibility`, une dérivée qui requiert `own_hand` (`PreconditionVariable.php#derivees`) ; compilé sous des cases
 * sans la main, son étape se refuse par `UsageCompiler::refusalsOf()` (`UsageCompiler.php#refus`), et au niveau 1
 * elle sert. Les autres refus nommés ici sont le Play non servable (`CompiledUsages::$unservable`, que la 3.4 écrit
 * dans `unservable[]`) et `card_unclassified`.
 */
final class UsageCompilerTest extends TestCase
{
    private const STORE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Plays';
    private const V2_FIXTURE = __DIR__ . '/../../Fixtures/Plays/v2/flexibility-gate.json';

    public function test_a_card_serving_two_steps_has_two_usages_and_the_others_none(): void
    {
        $result = $this->compile();

        self::assertSame(['ogn-001-298'], array_keys($result->usages));
        $usages = $result->usages['ogn-001-298'];
        self::assertSame(['contest-battlefield', 'deploy-cheap-unit'], array_map(
            static fn ($usage): string => $usage->step,
            $usages,
        ));
        foreach ($usages as $usage) {
            self::assertSame('early-pressure', $usage->play->id);
            self::assertSame(1, $usage->play->version);
            self::assertSame(PlayRole::Main, $usage->play->role);
            self::assertCount(1, $usage->preconditions);
            self::assertSame(PreconditionVariable::TurnNumber, $usage->preconditions[0]->variable);
            self::assertSame(InformationBox::PublicInformation, $usage->preconditions[0]->box);
        }
        self::assertEquals(Reservation::fromArray(['might' => 1]), $usages[0]->reservation);
        self::assertEquals(Reservation::fromArray(['energy' => 2]), $usages[1]->reservation);
    }

    public function test_an_unclassified_card_is_listed_and_serves_nothing(): void
    {
        $result = $this->compile();

        self::assertSame(['ogn-003-298'], $result->unclassified);
        self::assertArrayNotHasKey('ogn-003-298', $result->usages);
        self::assertArrayNotHasKey('ogn-002-298', $result->usages);
        self::assertSame([], $result->refused, 'early-pressure filters by family: the unclassified card is not kept');
    }

    public function test_a_pinned_version_absent_from_the_store_is_not_servable(): void
    {
        $result = $this->compile();

        self::assertEquals([new PlayReference('first-entrant-punish', 2, PlayRole::Defense)], $result->unservable);
        foreach ($result->usages as $usages) {
            foreach ($usages as $usage) {
                self::assertNotSame('first-entrant-punish', $usage->play->id);
            }
        }
    }

    public function test_an_unclassified_card_the_filter_keeps_is_refused_by_name(): void
    {
        $store = $this->play('early-pressure');
        $play = new Play(
            $store->id,
            $store->version,
            $store->scope,
            $store->deck,
            $store->status,
            $store->horizon,
            [new PlayStep('cheap', [], Reservation::zero(), new CardFilter(maxEnergy: 2))],
            $store->normalLine,
            $store->responses,
            [],
            $store->abandonWhen,
            $store->discovery,
            $store->revisions,
        );

        $result = (new UsageCompiler(new PreconditionBoxChecker()))->compile(
            $this->playbook([new PlayReference('early-pressure', 1, PlayRole::Main)]),
            self::cards(),
            [$play],
            InformationBoxes::fromLevel(InformationLevel::One, true),
        );

        self::assertCount(1, $result->refused);
        $refusal = $result->refused[0];
        self::assertSame(
            ['ogn-003-298', 'early-pressure', 'cheap'],
            [$refusal->cardId, $refusal->play, $refusal->step],
        );
        self::assertSame(RefusalReason::CardUnclassified, $refusal->reason);
        self::assertNull($refusal->variable);
        self::assertSame(['ogn-001-298', 'ogn-002-298'], array_keys($result->usages));
        self::assertSame([], $result->usages['ogn-002-298'][0]->preconditions);
    }

    public function test_a_derived_variable_hidden_by_the_boxes_refuses_the_step_and_level_one_serves_it(): void
    {
        $compile = fn (InformationBoxes $boxes): CompiledUsages => (new UsageCompiler(new PreconditionBoxChecker()))
            ->compile(
                $this->playbook([new PlayReference('flexibility-gate', 1, PlayRole::Main)]),
                self::cards(),
                [(new PlayReader())->read(self::V2_FIXTURE)],
                $boxes,
            );

        $boxes = InformationBoxes::forPlay(InformationBox::OwnDecklist, InformationBox::PublicInformation);
        $hidden = array_values(array_filter(
            $compile($boxes)->refused,
            static fn ($refusal): bool => RefusalReason::HiddenAtLevel === $refusal->reason,
        ));
        self::assertCount(1, $hidden);
        $refusal = $hidden[0];
        self::assertSame(['ogn-001-298', 'flexibility-gate', 'second'], [$refusal->cardId, $refusal->play, $refusal->step]);
        self::assertSame(PreconditionVariable::Flexibility, $refusal->variable);
        self::assertSame(InformationBox::OwnHand, $refusal->box);

        $read = $compile(InformationBoxes::fromLevel(InformationLevel::One, true));
        foreach ($read->refused as $refusal) {
            self::assertSame(RefusalReason::CardUnclassified, $refusal->reason, 'only the unclassified card is refused');
        }
        $second = array_values(array_filter(
            $read->usages['ogn-001-298'],
            static fn ($usage): bool => 'second' === $usage->step,
        ));
        self::assertCount(1, $second);
        self::assertSame(PreconditionVariable::Flexibility, $second[0]->preconditions[0]->variable);
        self::assertSame(InformationBox::OwnHand, $second[0]->preconditions[0]->box);
    }

    public function test_two_calls_give_equal_results(): void
    {
        self::assertEquals($this->compile(), $this->compile());
    }

    public function test_a_key_that_is_not_its_card_id_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new UsageCompiler(new PreconditionBoxChecker()))->compile(
            $this->playbook([]),
            ['ogn-009-298' => self::cards()['ogn-001-298']],
            [],
            InformationBoxes::fromLevel(InformationLevel::One, true),
        );
    }

    public function test_two_plays_at_the_same_version_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new UsageCompiler(new PreconditionBoxChecker()))->compile(
            $this->playbook([]),
            [],
            [$this->play('early-pressure'), $this->play('early-pressure')],
            InformationBoxes::fromLevel(InformationLevel::One, true),
        );
    }

    /** @return iterable<string, array{CardFilter, bool}> sur `ogn-001-298` (energy 2, power 1, cheap_body) */
    public static function filters(): iterable
    {
        yield 'famille présente' => [new CardFilter(families: [EffectFamily::Movement]), true];
        yield 'famille absente' => [new CardFilter(families: [EffectFamily::Removal]), false];
        yield 'unclassified sur une carte classée' => [new CardFilter(families: [EffectFamily::Unclassified]), false];
        yield 'cadence sur un autre effet que la famille' => [
            new CardFilter(families: [EffectFamily::BoardPresence], cadence: [Cadence::Repeatable]),
            true,
        ];
        yield 'cadence absente' => [new CardFilter(cadence: [Cadence::Static]), false];
        yield 'côté' => [new CardFilter(side: [Side::Opponent]), false];
        yield 'vitesse' => [new CardFilter(speed: [Speed::Reaction, Speed::Action]), true];
        yield 'maxEnergy égal' => [new CardFilter(maxEnergy: 2), true];
        yield 'maxEnergy dépassé' => [new CardFilter(maxEnergy: 1), false];
        yield 'maxPower dépassé' => [new CardFilter(maxPower: 0), false];
        yield 'source de ressources exigée' => [new CardFilter(hasResourceSource: true), true];
        yield 'aucune source exigée' => [new CardFilter(hasResourceSource: false), false];
        yield 'puissance remplaçable' => [new CardFilter(replaceablePower: [ReplaceablePower::CheapBody]), true];
        yield 'tag de champion' => [new CardFilter(championTag: 'Lux'), false];
        yield 'deux champs, l\'un faux' => [new CardFilter(families: [EffectFamily::Movement], maxEnergy: 1), false];
    }

    #[DataProvider('filters')]
    public function test_the_card_filter_reads_each_field(CardFilter $filter, bool $matches): void
    {
        self::assertSame($matches, $filter->matches(self::cards()['ogn-001-298']));
    }

    public function test_the_card_filter_on_cards_without_cost_or_power(): void
    {
        $free = self::card('ogn-004-298', null, null, [self::effect(EffectFamily::Draw)], ReplaceablePower::None);

        self::assertFalse((new CardFilter(maxEnergy: 5))->matches($free), 'no printed cost fails maxEnergy');
        self::assertTrue((new CardFilter(maxPower: 0))->matches($free), 'no power asked passes maxPower');
        $unclassified = new CardFilter(families: [EffectFamily::Unclassified]);
        self::assertTrue($unclassified->matches(self::cards()['ogn-003-298']));
    }

    private function compile(): CompiledUsages
    {
        return (new UsageCompiler(new PreconditionBoxChecker()))->compile(
            $this->playbook([
                new PlayReference('early-pressure', 1, PlayRole::Main),
                new PlayReference('first-entrant-punish', 2, PlayRole::Defense),
            ]),
            self::cards(),
            [$this->play('early-pressure'), $this->play('first-entrant-punish')],
            InformationBoxes::fromLevel(InformationLevel::One, true),
        );
    }

    /** @param list<PlayReference> $plays */
    private function playbook(array $plays): DeckPlaybook
    {
        return new DeckPlaybook(
            'Usage Compiler Test',
            null,
            [new PlaybookEntry('any', null, 'at_least_one_playable_card')],
            formatVersion: DeckPlaybook::FORMAT_V2,
            plays: $plays,
            values: DeckValues::notDerived(),
        );
    }

    private function play(string $id): Play
    {
        return (new PlayReader())->read(self::STORE . "/{$id}.json");
    }

    /**
     * Une carte qui sert (présence et mouvement, 2 Energy), une qui ne passe aucun filtre d'`early-pressure`
     * (retrait, 1 Energy), une non classée (1 Energy, aucun effet ni source) — dans le désordre, pour le tri.
     *
     * @return array<string, CardClassification>
     */
    private static function cards(): array
    {
        $source = new ResourceSource(
            ResourceTrigger::OnPlay,
            ResourceForm::Energy,
            ResourceDurability::OneShot,
            null,
            ResourceRestriction::None,
        );

        return [
            'ogn-003-298' => self::card('ogn-003-298', 1, null, [], ReplaceablePower::CheapBody),
            'ogn-001-298' => self::card(
                'ogn-001-298',
                2,
                1,
                [self::effect(EffectFamily::BoardPresence), self::effect(EffectFamily::Movement, Cadence::Repeatable)],
                ReplaceablePower::CheapBody,
                [$source],
            ),
            'ogn-002-298' => self::card(
                'ogn-002-298',
                1,
                null,
                [self::effect(EffectFamily::Removal)],
                ReplaceablePower::None,
            ),
        ];
    }

    /**
     * @param list<ClassifiedEffect> $effects
     * @param list<ResourceSource>   $resources
     */
    private static function card(
        string $id,
        ?int $energy,
        ?int $power,
        array $effects,
        ReplaceablePower $replaceable,
        array $resources = [],
    ): CardClassification {
        return new CardClassification(
            $id,
            strtoupper($id),
            $energy,
            $power,
            null,
            $effects,
            $resources,
            $replaceable,
            null,
        );
    }

    private static function effect(EffectFamily $family, Cadence $cadence = Cadence::OneShot): ClassifiedEffect
    {
        return new ClassifiedEffect($family, $cadence, Side::Own, Speed::Action);
    }
}
