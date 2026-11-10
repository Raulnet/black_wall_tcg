<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingLevel;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.11 — `Option` et `OptionGroup`, la clef de regroupement d'une action (guideline §7.2, Q26). Aucun service :
 * ce test tient l'égalité par `(niveau, clef)`, la normalisation du niveau (1), l'ordre de l'offre, les refus, et la
 * frontière du dossier `Game/Decision/Chain/`.
 */
final class OptionTest extends TestCase
{
    private const SOURCES = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Chain';

    /** E3/2.17 — les deux noms que `DecisionDraw.php` seul importe hors de la frontière. */
    private const DRAW_SOURCE = [
        'App\\Plugin\\Riftbound\\Game\\Random\\RandomOperations',
        'App\\Plugin\\Riftbound\\Exception\\NoDeclaredOrder',
    ];

    public function testTheVocabularyOfLevels(): void
    {
        self::assertSame(
            ['mechanical_equivalence', 'play_step', 'classification', 'unclassified', 'pass'],
            array_values(array_map(
                static fn (\ReflectionEnumBackedCase $case): int|string => $case->getBackingValue(),
                (new \ReflectionEnum(GroupingLevel::class))->getCases(),
            )),
        );
    }

    public function testTwoGroupsAreEqualByLevelAndKey(): void
    {
        $one = OptionGroup::playStep('pressure', 'clear_battlefield');
        $same = OptionGroup::playStep('pressure', 'clear_battlefield');
        $other = OptionGroup::playStep('pressure', 'force_combat');

        self::assertTrue($one->equals($same));
        self::assertSame($one->id(), $same->id());
        self::assertFalse($one->equals($other));
        self::assertNotSame($one->id(), $other->id());
        self::assertTrue(OptionGroup::pass()->equals(OptionGroup::pass()));
    }

    /** `OptionGroup.php#normalisation` — l'ordre de paiement est indifférent, les doublons comptent. */
    public function testTheMechanicalKeyIsNormalised(): void
    {
        $one = OptionGroup::mechanicalEquivalence('ogn-043-298', ['fury', 'calm'], 'unit-a');
        $reordered = OptionGroup::mechanicalEquivalence(' ogn-043-298 ', ['calm', 'fury'], 'unit-a');

        self::assertTrue($one->equals($reordered));
        self::assertSame(['card' => 'ogn-043-298', 'paid' => 'calm+fury', 'target' => 'unit-a'], $one->key);
        self::assertFalse($one->equals(OptionGroup::mechanicalEquivalence('ogn-043-298', ['calm'], 'unit-a')));
        self::assertFalse(
            OptionGroup::mechanicalEquivalence('ogn-043-298', ['calm', 'calm'], null)
                ->equals(OptionGroup::mechanicalEquivalence('ogn-043-298', ['calm'], null)),
        );
        self::assertFalse($one->equals(OptionGroup::mechanicalEquivalence('ogn-043-298', ['calm', 'fury'], null)));
        self::assertSame('', OptionGroup::mechanicalEquivalence('ogn-043-298', [], null)->key['paid']);
    }

    /** Q26 : deux « jouer Charm » qui servent deux étapes sont deux options. */
    public function testTheSameCardTowardTwoStepsMakesTwoOptions(): void
    {
        $attack = new Option(OptionGroup::playStep('attack', 'force_combat'), ['play:charm:1:a']);
        $control = new Option(OptionGroup::playStep('control', 'clear_battlefield'), ['play:charm:1:b']);

        self::assertFalse($attack->group->equals($control->group));
        $byGroup = [];
        foreach ([$attack, $control] as $option) {
            $byGroup[$option->group->id()] = $option;
        }
        self::assertCount(2, $byGroup);
    }

    public function testUnclassifiedIsNotClassification(): void
    {
        $unclassified = OptionGroup::unclassified('ogn-001-298');
        $classified = OptionGroup::classification(EffectFamily::Removal, Cadence::OneShot, Side::Opponent);

        self::assertSame(GroupingLevel::Unclassified, $unclassified->level);
        self::assertSame(GroupingLevel::Classification, $classified->level);
        self::assertFalse($unclassified->equals($classified));
        self::assertFalse(
            $unclassified->equals(OptionGroup::mechanicalEquivalence('ogn-001-298', [], null)),
            'the card of an unclassified group is not the card of a mechanical equivalence',
        );
    }

    public function testTheOrderOfTheOfferIsKept(): void
    {
        $option = new Option(OptionGroup::unclassified('ogn-001-298'), ['play:c', 'play:a', 'play:b']);

        self::assertSame(['play:c', 'play:a', 'play:b'], $option->actionIds);
        self::assertSame('play:c', $option->representative());
        self::assertSame(3, $option->count());
    }

    public function testLabelsAreReadable(): void
    {
        self::assertSame('pass', OptionGroup::pass()->label());
        self::assertSame(
            'mechanical_equivalence (card=ogn-043-298, paid=calm, target=none)',
            OptionGroup::mechanicalEquivalence('ogn-043-298', ['calm'], null)->label(),
        );
        self::assertSame(
            'classification (family=removal, cadence=one_shot, side=opponent)',
            OptionGroup::classification(EffectFamily::Removal, Cadence::OneShot, Side::Opponent)->label(),
        );
    }

    /** @return iterable<string, array{\Closure(): mixed, string}> */
    public static function refusals(): iterable
    {
        $group = OptionGroup::pass();
        yield 'option without action' => [static fn (): Option => new Option($group, []), 'at least one action'];
        yield 'empty action id' => [static fn (): Option => new Option($group, ['pass', '']), 'empty action id'];
        yield 'action twice' => [static fn (): Option => new Option($group, ['pass', 'pass']), 'twice'];
        yield 'empty card' => [static fn (): OptionGroup => OptionGroup::unclassified(' '), 'empty printed card'];
        yield 'empty target' => [
            static fn (): OptionGroup => OptionGroup::mechanicalEquivalence('ogn-043-298', [], ''),
            'empty target',
        ];
        yield 'empty rune' => [
            static fn (): OptionGroup => OptionGroup::mechanicalEquivalence('ogn-043-298', [''], null),
            'empty paid rune',
        ];
        yield 'empty step' => [static fn (): OptionGroup => OptionGroup::playStep('p', ''), 'empty step id'];
        yield 'unclassified family' => [
            static fn (): OptionGroup => OptionGroup::classification(
                EffectFamily::Unclassified,
                Cadence::OneShot,
                Side::Own,
            ),
            'never as a family',
        ];
    }

    /** @param \Closure(): mixed $build */
    #[DataProvider('refusals')]
    public function testRefusals(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }

    /** Aucun seuil : hors docblocks, commentaires et `declare(strict_types=1)`, aucun littéral numérique. */
    public function testNoNumericLiteral(): void
    {
        foreach (self::sources() as $file => $source) {
            $literals = [];
            foreach (token_get_all(str_replace('declare(strict_types=1);', '', $source)) as $token) {
                if (is_array($token) && in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                    $literals[] = $token[1];
                }
            }
            self::assertSame([], $literals, $file);
        }
    }

    /**
     * La frontière : rien de `Game\` hors `Game\Decision\` (sauf `RefusalCode`, un nom de refus, E3/1.12), rien que
     * `Ast\Index\Classification\` hors de `Game\`, et aucun lecteur de l'index ni de la classification — ces types
     * portent une clef, ils ne la calculent pas (2.12).
     */
    public function testTheBoundaryOfTheChainFolder(): void
    {
        $allowed = [
            'App\\Plugin\\Riftbound\\Game\\Decision\\',
            'App\\Plugin\\Riftbound\\Ast\\Index\\Classification\\',
            'App\\Core\\Evaluation\\',
            // E3/1.12 — le nom d'un refus du moteur, que la porte 3 rapporte (`LegalityResult.php#refus`).
            'App\\Plugin\\Riftbound\\Game\\RefusalCode',
        ];
        $readers = ['DeckIndex', 'ClassificationSection', 'ClassificationCatalog'];
        foreach (self::sources() as $file => $source) {
            preg_match_all('/^use\s+([^;]+);/m', $source, $uses);
            foreach ($uses[1] as $use) {
                if ('ProfileStage.php' === $file && 'App\\Core\\AI\\Scoring\\LinearFeatureScorer' === $use) {
                    // E3/2.16 — l'étage 4 APPELLE le scorer existant, conservé tel quel (guideline §13) ;
                    // lui seul, et `LineComparatorBoundaryTest` interdit ce même import aux étages 1 à 3.
                    continue;
                }
                if ('DecisionDraw.php' === $file && \in_array($use, self::DRAW_SOURCE, true)) {
                    // E3/2.17 — le recours tire par le contrat du hasard du moteur (⚖️ E3-7), et lit son refus d'une
                    // opération non déclarée comme « première option sans graine » ; lui seul, ces deux noms seuls.
                    continue;
                }
                $inside = array_filter($allowed, static fn (string $prefix): bool => str_starts_with($use, $prefix));
                self::assertNotSame([], $inside, sprintf('%s uses %s', $file, $use));
                if (\in_array($file, ['OptionGrouper.php', 'ResponseAudit.php'], true)) {
                    // E3/2.12 — le regroupeur EST le lecteur que ces types attendaient
                    // (`OptionGroup#porte-ne-lit-pas`) ;
                    // E3/2.13 — l'audit de réponse lit la classification (vitesse, coût, cadence) de la plage adverse
                    continue;
                }
                self::assertNotContains(substr((string) strrchr('\\' . $use, '\\'), 1), $readers, $file);
            }
        }
    }

    /** @return array<string, string> */
    private static function sources(): array
    {
        $sources = [];
        foreach ((array) glob(self::SOURCES . '/*.php') as $path) {
            $sources[basename((string) $path)] = (string) file_get_contents((string) $path);
        }
        self::assertNotSame([], $sources);

        return $sources;
    }
}
