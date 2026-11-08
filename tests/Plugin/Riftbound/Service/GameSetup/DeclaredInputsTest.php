<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\DeclaredInputsOutsideTests;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredChoicePolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredOrderTriggersPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredPaymentPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredShowdownPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredTargetPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredInputs;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Finder\Finder;

/**
 * Garde (b) de la task 3.6 — `DeclaredInputs` est la seule fabrique des entrées déclarées, elle reçoit
 * `%kernel.environment%` et refuse tout sauf `test` (RFT-IA-011) ; et le profil entièrement déclaré
 * (`RiftboundSeatPolicyResolver` `#entierement-declare`) répond à chaque genre de `policyFor()` par UNE
 * `DeclaredAnswers`.
 */
final class DeclaredInputsTest extends KernelTestCase
{
    /** @return iterable<string, array{string}> */
    public static function environmentsOutsideTests(): iterable
    {
        yield 'prod' => ['prod'];
        yield 'dev' => ['dev'];
    }

    #[DataProvider('environmentsOutsideTests')]
    public function test_no_random_operations_outside_tests(string $environment): void
    {
        try {
            $this->outside($environment)->randomOperations([], [], []);
            self::fail('A declared draw source must not exist outside APP_ENV=test.');
        } catch (DeclaredInputsOutsideTests $refusal) {
            self::assertSame($environment, $refusal->environment);
            self::assertSame('random_operations', $refusal->input);
        }
    }

    #[DataProvider('environmentsOutsideTests')]
    public function test_no_declared_seat_outside_tests(string $environment): void
    {
        try {
            $this->outside($environment)->seatProfile(new DeclaredAnswers([]), 1);
            self::fail('A fully declared seat must not exist outside APP_ENV=test.');
        } catch (DeclaredInputsOutsideTests $refusal) {
            self::assertSame($environment, $refusal->environment);
            self::assertSame('seat_profile', $refusal->input);
        }
    }

    /** Le conteneur de cette suite est celui de `APP_ENV=test` : la fabrique câblée y rend. */
    public function test_the_wired_factory_builds_under_app_env_test(): void
    {
        self::assertSame(DeclaredInputs::ENVIRONMENT, static::getContainer()->getParameter('kernel.environment'));

        $this->inputs()->randomOperations([], [], []);
        $this->addToAssertionCount(1);
    }

    /**
     * Chacun des huit genres de `policyFor()` répond par sa politique déclarée, nommée par le contenu déclaré, et
     * toutes lisent LA MÊME instance : ce que l'une consomme, les autres le voient.
     */
    public function test_a_declared_profile_answers_every_kind_from_one_instance(): void
    {
        $answers = new DeclaredAnswers([
            'mulligan' => ['0', '2'],
            'discretionary' => ['pass'],
            'pay' => ['add:exhaust:calm-1'],
            'reaction' => ['pass'],
            'showdown' => ['pass'],
            'target' => ['unit-1'],
            'choice' => ['card-1'],
            'order_triggers' => ['order:a,b'],
        ]);
        $profile = $this->inputs()->seatProfile($answers, 1);

        $expected = [
            AwaitingKind::Mulligan->value => DeclaredMulliganPolicy::class,
            AwaitingKind::Discretionary->value => DeclaredMainPhasePolicy::class,
            AwaitingKind::Pay->value => DeclaredPaymentPolicy::class,
            AwaitingKind::Reaction->value => DeclaredReactionPolicy::class,
            AwaitingKind::Showdown->value => DeclaredShowdownPolicy::class,
            AwaitingKind::Target->value => DeclaredTargetPolicy::class,
            AwaitingKind::Choice->value => DeclaredChoicePolicy::class,
            AwaitingKind::OrderTriggers->value => DeclaredOrderTriggersPolicy::class,
        ];
        foreach ($expected as $kind => $class) {
            $policy = $profile->policyFor(AwaitingKind::from($kind));
            self::assertInstanceOf($class, $policy, $kind);
            self::assertSame($answers->nameFor(AwaitingKind::from($kind)), $policy->name(), $kind);
            if ($kind !== AwaitingKind::Mulligan->value) {
                self::assertSame($answers, $this->answersOf($policy), "{$kind} : une seule instance par siège");
            }
        }

        // Une réponse réelle, et la file commune avance.
        $energy = new AddAbility(AddAbility::ENERGY, null);
        $fury = new PaymentOption([new PaymentSource('fury-1', 'ogn-001', PaymentMode::Exhaust, $energy, 'fury')]);
        $tap = new PaymentOption([new PaymentSource('calm-1', 'ogn-002', PaymentMode::Exhaust, $energy, 'calm')]);
        self::assertSame($tap, $profile->payment->choose([$fury, $tap]));
        self::assertSame(0, $answers->remaining(AwaitingKind::Pay));
        self::assertSame(1, $answers->remaining(AwaitingKind::Discretionary), 'les autres files n’ont pas bougé');
        self::assertNull($profile->planSlug, 'aucun plan n’a décidé : le mulligan est déclaré');
    }

    /**
     * Les interfaces secondaires (coût optionnel, mode, prédiction, case, split, nommage) n'ont pas de politique
     * déclarée en 2.5 → 2.11 : elles gardent celle du profil `deck_plan`, jamais une réponse inventée.
     */
    public function test_the_secondary_interfaces_keep_the_deck_plan_policies(): void
    {
        $declared = $this->inputs()->seatProfile(new DeclaredAnswers([]), 0);
        $deckPlan = $this->resolver()->resolve(RiftboundSeatPolicyResolver::DEFAULT, null, 0, true);

        foreach (['optionalCost', 'mode', 'predict', 'location', 'split', 'naming'] as $field) {
            self::assertSame($deckPlan->{$field}->name(), $declared->{$field}->name(), $field);
        }
        self::assertSame('declared:none', $declared->mulligan->name(), 'une file vide est un garder déclaré');
        self::assertNull($declared->lookahead);
    }

    /**
     * « Ne se construisent que par une fabrique » se vérifie sur le code : aucun autre fichier de `src/` ne
     * construit une `DeclaredRandomOperations` ni n'appelle `resolveDeclared()`.
     */
    public function test_no_other_file_of_src_builds_a_declared_input(): void
    {
        $offenders = [];
        $finder = (new Finder())->files()->in(\dirname(__DIR__, 5).'/src')->name('*.php');
        foreach ($finder as $file) {
            if ($file->getFilename() === 'DeclaredInputs.php') {
                continue;
            }
            $code = $file->getContents();
            $pattern = '/new\s+(\\\\?[\w\\\\]*\\\\)?DeclaredRandomOperations\s*\(|->resolveDeclared\s*\(/';
            if (preg_match($pattern, $code) === 1) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        self::assertSame([], $offenders);
    }

    private function outside(string $environment): DeclaredInputs
    {
        return new DeclaredInputs($environment, $this->resolver());
    }

    private function inputs(): DeclaredInputs
    {
        $inputs = static::getContainer()->get(DeclaredInputs::class);
        \assert($inputs instanceof DeclaredInputs);

        return $inputs;
    }

    private function resolver(): RiftboundSeatPolicyResolver
    {
        $resolver = static::getContainer()->get(RiftboundSeatPolicyResolver::class);
        \assert($resolver instanceof RiftboundSeatPolicyResolver);

        return $resolver;
    }

    private function answersOf(object $policy): DeclaredAnswers
    {
        $answers = (new \ReflectionProperty($policy, 'answers'))->getValue($policy);
        \assert($answers instanceof DeclaredAnswers);

        return $answers;
    }
}
