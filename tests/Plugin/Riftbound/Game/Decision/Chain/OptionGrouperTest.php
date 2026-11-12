<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingLevel;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingReport;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingResult;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGrouper;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind as Kind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexVersion;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use PHPUnit\Framework\TestCase;

/**
 * `OptionGrouper` (E3/2.12) — `A(S)` regroupé en options : les trois niveaux de Q26, le reste non classé compté,
 * `pass`, Charm vers deux étapes, et la partition.
 */
final class OptionGrouperTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Chain/OptionGrouper.php';

    private const CHARM = 'ogn-043-298';

    private const UNIT = 'ogn-010-298';

    private const LOOKUP = [
        'charm-1' => self::CHARM, 'charm-2' => self::CHARM, 'unit-1' => self::UNIT, 'unit-2' => self::UNIT,
        'rune-1' => 'ogn-r01-298', 'rune-2' => 'ogn-r01-298', 'removal' => 'ogn-020-298', 'quiet' => 'ogn-021-298',
        'ramp' => 'ogn-022-298',
    ];

    public function testTwoCopiesOfTheSameCardTowardTheSamePlaceAreOneOption(): void
    {
        $result = $this->group([
            $this->action('move:unit-1:bf-0', Kind::Move, 'unit-1', 'bf-0'),
            $this->action('move:unit-2:bf-0', Kind::Move, 'unit-2', 'bf-0'),
        ]);

        self::assertCount(1, $result->options);
        self::assertSame(['move:unit-1:bf-0', 'move:unit-2:bf-0'], $result->options[0]->actionIds);
        self::assertTrue($result->options[0]->group->equals(
            OptionGroup::mechanicalEquivalence(self::UNIT, [], 'bf-0', 'move'),
        ));
    }

    public function testTwoPlacesAreTwoOptions(): void
    {
        $result = $this->group([
            $this->action('move:unit-1:bf-0', Kind::Move, 'unit-1', 'bf-0'),
            $this->action('move:unit-2:bf-1', Kind::Move, 'unit-2', 'bf-1'),
        ]);

        self::assertCount(2, $result->options);
        self::assertSame(
            ['bf-0', 'bf-1'],
            array_map(static fn (Option $o): ?string => $o->group->key['target'], $result->options),
        );
    }

    public function testTheRunesPaidAndTheGestureArePartOfTheKey(): void
    {
        $lookup = new DeclaredCardLookup(
            self::LOOKUP,
            ['activate:unit-1:0:calm' => ['calm'], 'activate:unit-2:0:fury' => ['fury']],
            ['activate:unit-1:0:calm' => '0', 'activate:unit-2:0:fury' => '0', 'activate:unit-1:1' => '1'],
        );
        $result = (new OptionGrouper())->group(new MainPhaseView(0, [
            $this->action('activate:unit-1:0:calm', Kind::Activate, 'unit-1'),
            $this->action('activate:unit-2:0:fury', Kind::Activate, 'unit-2'),
            $this->action('activate:unit-1:1', Kind::Activate, 'unit-1'),
            $this->action('move:unit-1:bf-0', Kind::Move, 'unit-1', 'bf-0'),
            $this->action('hide:unit-2:bf-0', Kind::Hide, 'unit-2', 'bf-0'),
        ]), $lookup, null, null, []);

        // une capacité payée de deux domaines différents, une autre capacité, un déplacement et un Hide vers le même
        // lieu : cinq options
        self::assertCount(5, $result->options);
        self::assertSame('calm', $result->options[0]->group->key['paid']);
        self::assertSame('hide', $result->options[4]->group->key['gesture']);
    }

    /** ADR 0175 — deux `add`, un `undo`, un jeu et la passe : deux options, trois gestes de rune écartés et dits. */
    public function testRuneGesturesAreExcludedFromTheOptionsAndCounted(): void
    {
        $result = $this->group([
            $this->action('add:exhaust:rune-1', Kind::Add, 'rune-1'),
            $this->action('add:recycle:rune-2', Kind::Add, 'rune-2'),
            $this->action('add:ready:rune-1', Kind::Undo, 'rune-1'),
            $this->action('play:removal', Kind::Play, 'removal'),
            $this->action('pass', Kind::Pass, null),
        ]);

        self::assertCount(2, $result->options);
        self::assertSame(['play:removal', 'pass'], $result->actionIds());
        self::assertSame([GroupingReport::RUNE_GESTURES => 3], $result->report->excluded);
        self::assertSame(3, $result->report->excludedCount());
        self::assertSame(0, $result->report->optionsByLevel['mechanical_equivalence']);
        self::assertSame([GroupingReport::RUNE_GESTURES => 3], $result->report->toArray()['excluded']);
    }

    /** ADR 0175 — une offre de gestes de rune et de la passe : `A(S)` se réduit à la passe. */
    public function testAnOfferOfRuneGesturesAndPassIsThePassAlone(): void
    {
        $result = $this->group([
            $this->action('add:exhaust:rune-1', Kind::Add, 'rune-1'),
            $this->action('add:takeback:rune-2', Kind::Undo, 'rune-2'),
            $this->action('pass', Kind::Pass, null),
        ]);

        self::assertCount(1, $result->options);
        self::assertTrue($result->options[0]->group->equals(OptionGroup::pass()));
        self::assertSame([GroupingReport::RUNE_GESTURES => 2], $result->report->excluded);
    }

    /** Une offre sans geste de rune le dit aussi : la raison est présente, à zéro. */
    public function testWithoutRuneGestureTheReasonIsZero(): void
    {
        $result = $this->group([$this->action('pass', Kind::Pass, null)]);

        self::assertSame([GroupingReport::RUNE_GESTURES => 0], $result->report->excluded);
    }

    public function testPassIsAnOptionApart(): void
    {
        $result = $this->group([$this->action('pass', Kind::Pass, null)]);

        self::assertCount(1, $result->options);
        self::assertTrue($result->options[0]->group->equals(OptionGroup::pass()));
        self::assertSame(1, $result->report->optionsByLevel['pass']);
    }

    public function testWithoutIndexNorClassificationOnlyLevelOneUnclassifiedAndPassForm(): void
    {
        $result = $this->group($this->offer());

        self::assertFalse($result->report->indexRead);
        self::assertFalse($result->report->classificationRead);
        self::assertSame(
            ['mechanical_equivalence' => 0, 'play_step' => 0, 'classification' => 0, 'unclassified' => 4, 'pass' => 1],
            $result->report->optionsByLevel,
        );
        self::assertSame([GroupingReport::RUNE_GESTURES => 1], $result->report->excluded);
        self::assertSame(
            [self::CHARM => GroupingReport::NOT_READ, 'ogn-020-298' => GroupingReport::NOT_READ,
                'ogn-021-298' => GroupingReport::NOT_READ, 'ogn-022-298' => GroupingReport::NOT_READ],
            $result->report->unclassifiedCards,
        );
        // deux exemplaires de Charm sans classification : une seule option non classée, par carte
        self::assertSame(['play:charm-1', 'play:charm-2'], $result->options[0]->actionIds);
    }

    public function testClassifiedAndUnclassified(): void
    {
        $result = (new OptionGrouper())->group(
            new MainPhaseView(0, $this->offer()),
            new DeclaredCardLookup(self::LOOKUP),
            null,
            $this->classification(),
            [],
        );

        self::assertTrue($result->report->classificationRead);
        self::assertTrue($result->options[0]->group->equals(
            OptionGroup::classification(EffectFamily::Movement, Cadence::OneShot, Side::Opponent),
        ));
        self::assertTrue($result->options[1]->group->equals(
            OptionGroup::classification(EffectFamily::Removal, Cadence::OneShot, Side::Opponent),
        ));
        self::assertSame(
            ['ogn-021-298' => GroupingReport::UNCLASSIFIED, 'ogn-022-298' => GroupingReport::NO_EFFECT],
            $result->report->unclassifiedCards,
        );
        self::assertSame(2, $result->report->optionsByLevel['classification']);
        self::assertSame(2, $result->report->optionsByLevel['unclassified']);
    }

    public function testACardAbsentFromTheClassificationIsCountedUnclassified(): void
    {
        $lookup = new DeclaredCardLookup(['ghost' => 'ogn-999-298']);
        $result = (new OptionGrouper())->group(
            new MainPhaseView(0, [$this->action('play:ghost', Kind::Play, 'ghost')]),
            $lookup,
            null,
            $this->classification(),
            [],
        );

        self::assertSame(GroupingLevel::Unclassified, $result->options[0]->group->level);
        self::assertSame(['ogn-999-298' => GroupingReport::ABSENT], $result->report->unclassifiedCards);
    }

    public function testCharmTowardTwoStepsWithTwoActionsIsTwoOptions(): void
    {
        $result = $this->charm(['charm-1', 'charm-2'], ['play-attack', 'play-control']);

        self::assertCount(2, $result->options);
        self::assertTrue($result->options[0]->group->equals(OptionGroup::playStep('play-attack', 'force-combat')));
        self::assertTrue($result->options[1]->group->equals(OptionGroup::playStep('play-control', 'clear-field')));
        self::assertSame([], $result->report->alsoServes);
        self::assertSame(2, $result->report->optionsByLevel['play_step']);
    }

    public function testCharmTowardTwoStepsWithOneActionIsOneOptionThatAlsoServes(): void
    {
        $result = $this->charm(['charm-1'], ['play-attack', 'play-control']);

        self::assertCount(1, $result->options);
        self::assertTrue($result->options[0]->group->equals(OptionGroup::playStep('play-attack', 'force-combat')));
        self::assertSame([[
            'option' => 'play_step (play=play-attack, step=force-combat)',
            'card' => self::CHARM,
            'play' => 'play-control',
            'step' => 'clear-field',
        ]], $result->report->alsoServes);
    }

    public function testTheActivePlayIsTheFirstServed(): void
    {
        $result = $this->charm(['charm-1'], ['play-control', 'play-attack']);

        self::assertTrue($result->options[0]->group->equals(OptionGroup::playStep('play-control', 'clear-field')));
        self::assertSame('play-attack', $result->report->alsoServes[0]['play']);
    }

    public function testAPlayThatIsNotServedLeavesTheCardToTheClassification(): void
    {
        $result = $this->charm(['charm-1'], []);

        self::assertSame(GroupingLevel::Classification, $result->options[0]->group->level);
        self::assertTrue($result->report->indexRead);
        self::assertSame(0, $result->report->optionsByLevel['play_step']);
    }

    public function testAnActionWithoutAReadableCardIsItsOwnUnclassifiedOption(): void
    {
        $result = $this->group([
            $this->action('move_group:unit-1+unit-2:bf-0', Kind::MoveGroup, null, 'bf-0'),
            $this->action('move_group:unit-1+unit-3:bf-0', Kind::MoveGroup, null, 'bf-0'),
        ]);

        self::assertCount(2, $result->options);
        self::assertSame(
            ['move_group:unit-1+unit-2:bf-0', 'move_group:unit-1+unit-3:bf-0'],
            $result->report->withoutCard,
        );
    }

    public function testTheOptionsPartitionTheOffer(): void
    {
        $offer = [
            ...$this->offer(),
            $this->action('move:unit-1:bf-0', Kind::Move, 'unit-1', 'bf-0'),
            $this->action('add:ready:rune-1', Kind::Undo, 'rune-1'),
            $this->action('activate:unit-2:0', Kind::Activate, 'unit-2'),
            $this->action('move_group:unit-1+unit-2:bf-1', Kind::MoveGroup, null, 'bf-1'),
        ];
        foreach ([null, $this->classification()] as $classification) {
            $result = (new OptionGrouper())->group(
                new MainPhaseView(0, $offer),
                new DeclaredCardLookup(self::LOOKUP),
                $this->index(),
                $classification,
                ['play-attack', 'play-control'],
            );
            $ids = $result->actionIds();
            $counts = array_map(static fn (Option $o): int => $o->count(), $result->options);
            // `add:exhaust:rune-1` et `add:ready:rune-1` : deux gestes de rune, écartés et comptés (ADR 0175)
            self::assertSame([GroupingReport::RUNE_GESTURES => 2], $result->report->excluded);
            self::assertSame(\count($offer), array_sum($counts) + $result->report->excludedCount());
            self::assertSame(\count($ids), \count(array_unique($ids)));
            $kept = array_filter(
                $offer,
                static fn (OfferedAction $a): bool => !\in_array($a->kind, [Kind::Add, Kind::Undo], true),
            );
            $offered = array_values(array_map(static fn (OfferedAction $a): string => $a->id, $kept));
            sort($offered);
            sort($ids);
            self::assertSame($offered, $ids);
            self::assertSame(\count($result->options), array_sum($result->report->optionsByLevel));
        }
    }

    public function testAGroupingThatRepeatsAnActionIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $report = new GroupingReport(false, false, [], [], [], [], []);

        new GroupingResult([
            new Option(OptionGroup::pass(), ['pass']),
            new Option(OptionGroup::unclassified(self::CHARM), ['pass']),
        ], $report);
    }

    /** Aucun seuil : hors `declare(strict_types=1)`, aucun littéral numérique dans le regroupeur. */
    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }
        self::assertSame([], $literals);
    }

    /** La frontière : rien de `Game\` hors `Game\Decision\`, `Ast\Index\Classification\`, `Core\Evaluation\`. */
    public function testTheBoundary(): void
    {
        $allowed = [
            'App\\Plugin\\Riftbound\\Game\\Decision\\',
            'App\\Plugin\\Riftbound\\Ast\\Index\\Classification\\',
            'App\\Core\\Evaluation\\',
        ];
        $chain = \dirname(self::SOURCE);
        foreach (['OptionGrouper', 'CardLookup', 'GroupingReport', 'GroupingResult'] as $class) {
            $source = (string) file_get_contents($chain . '/' . $class . '.php');
            preg_match_all('/^use\s+([^;]+);/m', $source, $uses);
            foreach ($uses[1] as $use) {
                $inside = array_filter($allowed, static fn (string $prefix): bool => str_starts_with($use, $prefix));
                self::assertNotSame([], $inside, sprintf('%s uses %s', $class, $use));
            }
            self::assertStringNotContainsString('Boardgame', $source, $class);
        }
    }

    /** @param list<OfferedAction> $actions */
    private function group(array $actions): GroupingResult
    {
        $lookup = new DeclaredCardLookup(self::LOOKUP);

        return (new OptionGrouper())->group(new MainPhaseView(0, $actions), $lookup, null, null, []);
    }

    /**
     * @param list<string> $copies      les instances de Charm offertes
     * @param list<string> $servedPlays
     */
    private function charm(array $copies, array $servedPlays): GroupingResult
    {
        $actions = array_map(
            fn (string $copy): OfferedAction => $this->action('play:' . $copy, Kind::Play, $copy),
            $copies,
        );

        return (new OptionGrouper())->group(
            new MainPhaseView(0, $actions),
            new DeclaredCardLookup(self::LOOKUP),
            $this->index(),
            $this->classification(),
            $servedPlays,
        );
    }

    /** @return list<OfferedAction> deux Charm, un retrait, une carte non classée, un ramp sans effet, `pass` */
    private function offer(): array
    {
        return [
            $this->action('play:charm-1', Kind::Play, 'charm-1'),
            $this->action('play:charm-2', Kind::Play, 'charm-2'),
            $this->action('play:removal', Kind::Play, 'removal'),
            $this->action('play:quiet', Kind::Play, 'quiet'),
            $this->action('play:ramp', Kind::Play, 'ramp'),
            $this->action('pass', Kind::Pass, null),
            $this->action('add:exhaust:rune-1', Kind::Add, 'rune-1'),
        ];
    }

    private function action(string $id, Kind $kind, ?string $instance, ?string $destination = null): OfferedAction
    {
        return new OfferedAction($id, $kind, 'fixture', [], $instance, $destination);
    }

    /** Charm sert deux Plays : forcer un combat (attaque) ou dégager un champ (contrôle) — Q31, OGN-043. */
    private function index(): DeckIndex
    {
        $usage = static fn (string $play, string $step): CardUsage => new CardUsage(
            new PlayReference($play, 1, PlayRole::Main),
            $step,
            [],
            Reservation::zero(),
        );

        return new DeckIndex(
            'fixture_charm',
            new DeckIndexVersion(
                'sha256:' . str_repeat('cd', 32),
                new ClassificationVersion('1.3', 'sha256:' . str_repeat('ab', 32)),
            ),
            [self::CHARM => [$usage('play-attack', 'force-combat'), $usage('play-control', 'clear-field')]],
            [],
            [],
            [],
        );
    }

    private function classification(): ClassificationSection
    {
        $effect = static fn (string $family): array => [
            'family' => $family, 'cadence' => 'one_shot', 'side' => 'opponent', 'speed' => 'action',
        ];
        $resource = ['trigger' => 'activated', 'form' => 'energy', 'durability' => 'recurring', 'condition' => null,
            'restriction' => 'none'];
        $cards = [
            self::CHARM => [[$effect('movement')], []],
            'ogn-020-298' => [[$effect('removal'), $effect('draw')], []],
            'ogn-021-298' => [[], []],
            'ogn-022-298' => [[], [$resource]],
        ];
        $entries = [];
        foreach ($cards as $cardId => [$effects, $resources]) {
            $entries[$cardId] = [
                'cardId' => $cardId, 'publicCode' => strtoupper($cardId), 'energy' => 1, 'power' => null,
                'might' => null, 'effects' => $effects, 'resources' => $resources, 'replaceablePower' => 'none',
                'championTag' => null,
            ];
        }
        $content = ['cards' => $entries, 'unclassified' => ['ogn-021-298']];
        $section = ['version' => (string) ClassificationVersion::fromSection('1.3', $content)] + $content;

        return ClassificationSection::fromArray($section, '1.3');
    }
}
