<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkImportFlow;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputOption;

/**
 * The options of a Cyberpunk card import that cannot go together are refused by {@see CyberpunkImportFlow::guard()},
 * which reads the input alone: a command calls it before it writes its first row.
 */
final class CyberpunkImportFlowTest extends TestCase
{
    /** @param array<string, mixed> $options */
    #[DataProvider('refused')]
    public function test_refresh_goes_with_none_of_the_three(array $options): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CyberpunkImportFlow::guard(self::input(['--refresh' => true] + $options));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function refused(): iterable
    {
        yield 'no-images' => [['--no-images' => true]];
        yield 'dry-run' => [['--dry-run' => true]];
        yield 'corpus' => [['--corpus' => 'other.json']];
    }

    public function test_every_other_combination_passes(): void
    {
        CyberpunkImportFlow::guard(self::input(['--refresh' => true]));
        CyberpunkImportFlow::guard(self::input(['--no-images' => true, '--dry-run' => true, '--corpus' => 'o.json']));
        CyberpunkImportFlow::guard(self::input([]));

        $this->addToAssertionCount(3);
    }

    /** @param array<string, mixed> $options */
    private static function input(array $options): ArrayInput
    {
        $command = new Command('probe');
        $command
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED)
            ->addOption('dry-run', null, InputOption::VALUE_NONE);
        CyberpunkImportFlow::configure($command);

        return new ArrayInput($options, $command->getDefinition());
    }
}
