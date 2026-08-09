<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganView;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **A policy sees what a player can see, and this is the test that keeps it true.**
 *
 * It guards the one property whose violation would make every later measurement look *better*
 * than it is rather than worse. A policy that could read the shuffled order would close the
 * "cost of not knowing" gap to zero and read as a perfect strategy; nothing else in the suite
 * would go red, and the number would simply be wrong in a flattering direction.
 *
 * **Parameterised over the policies, not written per policy**, following
 * `RiftboundDrawablePopulationTest`: the implementations are discovered by scanning
 * `Game/Decision/Mulligan/`, so the fourth policy is covered the moment its file lands. A fixed
 * list would cover exactly the policies somebody remembered — which is not the failure mode.
 */
final class MulliganInformationRuleTest extends TestCase
{
    /**
     * Classes a policy must not reach for. All live outside `Game\Decision\Mulligan`, so using
     * one requires an import or a fully-qualified name — both of which this test can see.
     *
     * `Boardgame`, `Player` and `Zone` are the whole match: `Zone::cards()` returns the ordered
     * list of either deck. `RiftboundDeckComposition` is subtler and no less forbidden — it holds
     * Doctrine entities, and from an entity one navigates anywhere.
     */
    private const OUT_OF_REACH = [
        'App\Plugin\Riftbound\Game\Boardgame',
        'App\Plugin\Riftbound\Game\Player',
        'App\Plugin\Riftbound\Game\Zone',
        'App\Plugin\Riftbound\Game\CardInstance',
        'App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition',
        'App\Plugin\Riftbound\Entity\CardRiftbound',
    ];

    /** What rule 117 lets a seat consult. A sixth entry is a decision, never an oversight. */
    private const VISIBLE = ['hand', 'opponentHandCount', 'runeSupply', 'runesAtTurnOne', 'seatIndex'];

    public function test_at_least_one_policy_was_discovered(): void
    {
        self::assertNotEmpty(
            iterator_to_array(self::policies()),
            'the scan found nothing, so every other case here is vacuously true',
        );
    }

    /**
     * The masked view, asserted on its shape. Adding a property is how the rule would be relaxed
     * by accident — a seat learning the opponent's hand, or the seed, would be one field away.
     */
    public function test_the_view_exposes_only_what_a_player_may_consult(): void
    {
        $exposed = array_map(
            static fn (\ReflectionProperty $p): string => $p->getName(),
            (new \ReflectionClass(MulliganView::class))->getProperties(\ReflectionProperty::IS_PUBLIC),
        );
        sort($exposed);

        $expected = self::VISIBLE;
        sort($expected);

        self::assertSame($expected, $exposed);
    }

    /** @param class-string<MulliganPolicy> $policy */
    #[DataProvider('policies')]
    public function test_a_policy_is_handed_the_masked_view_and_nothing_else(string $policy): void
    {
        $parameters = (new \ReflectionMethod($policy, 'decide'))->getParameters();

        self::assertCount(1, $parameters, 'a second argument would be a second source of truth');
        self::assertSame(MulliganView::class, (string) $parameters[0]->getType());
    }

    /**
     * The signature alone is not enough: a policy could take a `Boardgame` in its **constructor**
     * and keep it. This reads the source for anything that would let it.
     *
     * @param class-string<MulliganPolicy> $policy
     */
    #[DataProvider('policies')]
    public function test_a_policy_names_nothing_that_would_reveal_an_order(string $policy): void
    {
        $file = (new \ReflectionClass($policy))->getFileName();
        self::assertIsString($file);
        $source = (string) file_get_contents($file);

        // The docblocks explain what is out of reach, so only code is searched.
        $code = (string) preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $source);

        foreach (self::OUT_OF_REACH as $forbidden) {
            self::assertStringNotContainsString(
                $forbidden,
                $code,
                sprintf('%s reaches for %s — see MulliganView for why it may not', $policy, $forbidden),
            );
        }
    }

    /** Le nom du plan que le critère bouchon annonce — ce que le nom d'une politique doit citer. */
    public const STUB_PLAN = 'stub_plan';

    /**
     * A policy whose name the catalogue cannot read back would label a stored measurement with
     * something nothing resolves — and the measurement would stop being comparable to anything
     * without any test going red.
     *
     * <a id="deux-familles"></a>
     * **Sauf qu'il y a deux familles depuis l'étape 10, et la seconde ne peut pas se résoudre par
     * son nom.** Une politique bâtie sur un **plan** (`KeepsForPlanPolicy`) reçoit un critère, et
     * ce critère vient d'une dérivation sur un deck donné : aucun catalogue ne peut le
     * reconstruire depuis une chaîne de caractères, exactement comme `HoldsComboPiecesCriterion`
     * n'a pas de forme « service » puisqu'il se construit avec une combo nommée.
     *
     * La famille se reconnaît **par la signature** et non par une liste — une politique de plus
     * demain est rangée sans que personne y pense. Et l'exigence n'est pas levée, elle est
     * remplacée : ce qui ne peut pas se relire doit au moins **citer son plan dans son nom**,
     * sans quoi deux mesures de deux plans porteraient la même étiquette.
     *
     * @param class-string<MulliganPolicy> $policy
     */
    #[DataProvider('policies')]
    public function test_a_policy_name_resolves_back_to_that_policy(string $policy): void
    {
        $instance = self::instantiate($policy);
        $name = $instance->name();

        self::assertNotSame('', $name);

        if (self::isPlanDriven($policy)) {
            self::assertStringContainsString(
                self::STUB_PLAN,
                $name,
                sprintf('%s ne cite pas le plan qu\'elle sert, donc deux plans porteraient un même nom', $policy),
            );

            return;
        }

        self::assertInstanceOf(
            $policy,
            (new MulliganPolicyCatalog())->fromSpec($name, 0),
            sprintf('%s names itself "%s", which the catalogue resolves elsewhere', $policy, $name),
        );
    }

    public function test_no_two_policies_answer_to_the_same_name(): void
    {
        $names = [];
        foreach (self::policies() as [$policy]) {
            $names[] = self::instantiate($policy)->name();
        }

        self::assertSame(count($names), count(array_unique($names)), 'two strategies, one name');
    }

    /**
     * Discovered by scanning, so a policy added tomorrow is guarded the moment its file lands.
     *
     * @return iterable<string, array{class-string<MulliganPolicy>}>
     */
    public static function policies(): iterable
    {
        $directory = dirname(__DIR__, 6).'/src/Plugin/Riftbound/Game/Decision/Mulligan';

        foreach (glob($directory.'/*.php') ?: [] as $file) {
            $class = 'App\Plugin\Riftbound\Game\Decision\Mulligan\\'.basename($file, '.php');
            if (!class_exists($class)) {
                continue;
            }

            // `is_a(..., true)` rather than `implementsInterface`: it narrows `class-string` to
            // `class-string<MulliganPolicy>`, which is what every case below relies on.
            if (!is_a($class, MulliganPolicy::class, true) || (new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            yield (new \ReflectionClass($class))->getShortName() => [$class];
        }
    }

    /**
     * `DeclaredMulliganPolicy` needs its indices, une politique de plan a besoin d'un critère ;
     * les autres ne prennent rien. Bâti depuis la **signature** et non depuis une liste, pour
     * qu'une politique ajoutée demain soit couverte le jour où son fichier arrive.
     *
     * @param class-string<MulliganPolicy> $policy
     */
    private static function instantiate(string $policy): MulliganPolicy
    {
        $constructor = (new \ReflectionClass($policy))->getConstructor();
        if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
            return new $policy();
        }

        if (self::isPlanDriven($policy)) {
            return new $policy(self::stubCriterion(), ['a-plan-card']);
        }

        return new $policy([]);
    }

    /**
     * Une politique **du plan** se reconnaît à ce qu'elle réclame un critère : son plan vient
     * d'une dérivation sur un deck, donc rien ne la reconstruit depuis son seul nom
     * ([les deux familles](#deux-familles)).
     *
     * @param class-string<MulliganPolicy> $policy
     */
    private static function isPlanDriven(string $policy): bool
    {
        foreach ((new \ReflectionClass($policy))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof \ReflectionNamedType && $type->getName() === MulliganCriterion::class) {
                return true;
            }
        }

        return false;
    }

    private static function stubCriterion(): MulliganCriterion
    {
        return new class () implements MulliganCriterion {
            public function name(): string
            {
                return MulliganInformationRuleTest::STUB_PLAN;
            }

            public function isSatisfied(array $hand, int $resources, array $supply): bool
            {
                return false;
            }
        };
    }
}
