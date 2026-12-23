<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Retirement;

use App\Plugin\CyberpunkTCG\Native\Retirement\EngineGraph;
use App\Plugin\CyberpunkTCG\Native\Retirement\MakeTargets;
use App\Plugin\CyberpunkTCG\Native\Retirement\PhpNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** What the inventory of the PHP engine's readers takes for a dependency (cyberpunk E12/0.1). */
final class PhpNamesTest extends TestCase
{
    private const string STATE = 'App\Plugin\CyberpunkTCG\Game\State\GameState';

    #[DataProvider('dependencies')]
    public function test_every_way_to_name_a_class_is_a_dependency(string $namespace, string $code): void
    {
        $names = PhpNames::of(sprintf("<?php\nnamespace %s;\n%s", $namespace, $code));

        self::assertSame([self::STATE], $names->under(EngineGraph::ENGINE));
    }

    /** @return iterable<string, array{string, string}> */
    public static function dependencies(): iterable
    {
        yield 'an import' => ['X', 'use ' . self::STATE . ';'];
        yield 'an alias' => ['X', 'use ' . self::STATE . ' as Position; new Position();'];
        yield 'a group' => ['X', 'use App\Plugin\CyberpunkTCG\{Game\State\GameState, Schema\Other};'];
        yield 'a fully qualified name in the body' => ['X', 'class A { function b(\\' . self::STATE . ' $c) {} }'];
        yield 'a name qualified from an import' => [
            'X',
            'use App\Plugin\CyberpunkTCG\Game; new Game\State\GameState();',
        ];
        yield 'a name qualified from the namespace' => ['App\Plugin\CyberpunkTCG', 'new Game\State\GameState();'];
    }

    public function test_a_docblock_a_string_a_trait_and_a_closure_are_not_imports(): void
    {
        $names = PhpNames::of("<?php\nnamespace X;\n/** " . self::STATE . " */\nfinal class A { use B;\n"
            . "function c() { \$d = '" . self::STATE . "'; return function () use (\$d) { return \"{\$d}\"; }; } }");

        self::assertSame([], $names->under('App\\'));
        self::assertContains('X\B', $names->names);
    }

    public function test_the_graph_follows_the_namespace_and_the_contracts_to_the_fixed_point(): void
    {
        $plugin = 'App\Plugin\CyberpunkTCG';
        $graph = new EngineGraph([
            "$plugin\\S\\Direct" => PhpNames::of("<?php namespace $plugin\\S; use " . self::STATE . ';'),
            "$plugin\\S\\Near" => PhpNames::of("<?php namespace $plugin\\S; class Near implements \\App\\Core\\Port "
                . '{ function a(Direct $b) {} }'),
            'App\Core\Port' => PhpNames::of('<?php namespace App\Core; interface Port {}'),
            'App\Command\Far' => PhpNames::of('<?php namespace App\Command; use App\Core\Port;'),
        ]);

        self::assertSame(["$plugin\\S\\Direct", "$plugin\\S\\Near"], array_keys($graph->chains()));
        self::assertSame(
            ['App\Command\Far', 'App\Core\Port', "$plugin\\S\\Near", "$plugin\\S\\Direct"],
            $graph->chains(true)['App\Command\Far'],
        );
    }

    public function test_a_target_runs_the_commands_of_its_prerequisites_and_of_its_calls(): void
    {
        $commands = MakeTargets::commands("V := a:b\nexport: ## x\n\tphp bin/console a:export \$(ARGS)\n"
            . "check: export\n\t@\$(MAKE) --no-print-directory other\nother:\n\tphp bin/console a:other --check\n");

        self::assertSame(['export', 'check', 'other'], array_keys($commands));
        self::assertSame(['a:export', 'a:other'], $commands['check']);
    }
}
