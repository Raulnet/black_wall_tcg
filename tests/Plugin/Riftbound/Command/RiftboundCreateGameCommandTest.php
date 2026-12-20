<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use App\Plugin\Riftbound\Command\RiftboundCreateGameCommand;
use App\Plugin\Riftbound\Service\CardImport\RiftboundCardImporter;
use App\Repository\CardSetRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `riftbound:game:create` judges its options BEFORE its first write (ADR 0881): `--refresh` with `--no-images` is
 * refused with no Game looked up, nothing persisted and nothing flushed. No database and no corpus are needed — the
 * refusal comes before either is read.
 */
final class RiftboundCreateGameCommandTest extends TestCase
{
    #[DataProvider('withoutImages')]
    public function test_refresh_without_images_is_refused_before_anything_is_written(string $option): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $games = $this->createMock(GameRepository::class);
        $games->expects(self::never())->method('findOneBy');
        $command = new RiftboundCreateGameCommand(
            '/nowhere',
            $entityManager,
            $games,
            self::createStub(CardSetRepository::class),
            (new \ReflectionClass(RiftboundCardImporter::class))->newInstanceWithoutConstructor(),
            (new \ReflectionClass(RiftboundCardNormalizer::class))->newInstanceWithoutConstructor(),
        );
        $tester = new CommandTester($command);

        self::assertSame(Command::FAILURE, $tester->execute(['--refresh' => true, $option => true]));
        self::assertStringContainsString('--no-images asks for none', $tester->getDisplay());
    }

    /** @return iterable<string, array{string}> */
    public static function withoutImages(): iterable
    {
        yield 'no-images' => ['--no-images'];
        yield 'skip-images' => ['--skip-images'];
    }
}
