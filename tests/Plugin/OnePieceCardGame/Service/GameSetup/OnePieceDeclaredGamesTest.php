<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use App\Plugin\OnePieceCardGame\Repository\OnePieceDeclarationRowRepository;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceDeclaredGames;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceDeclaredOutsideTests;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionSetup;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.4, ADR 0495, point 3 — a declared game is unreachable in a real game: its factory starts one in the
 * `test` environment only, and no other file of `src/` builds what it plays (the declared draws and the declared
 * policy) nor reaches it but the engine, which only reads it.
 */
final class OnePieceDeclaredGamesTest extends TestCase
{
    private const string FACTORY = 'Service/GameSetup/OnePieceDeclaredGames.php';

    /** The files of `src/` allowed to name the factory: itself, and the engine that reads what it holds. */
    private const array READERS = [
        self::FACTORY,
        'Service/GameSetup/OnePieceE2eFixtures.php', // task 242: the e2e fixtures' recorder starts by it
        'Service/GameSetup/OnePieceEngine.php',
    ];

    private const string BUILDS = '/new\s+\\\\?(?:\w+\\\\)*Declared(?:Draws|Answers)\s*\(/';

    /** Outside the plugin, a file builds its declared inputs only by naming their namespace (not Riftbound's). */
    private const string NAMESPACES = '/OnePieceCardGame\\\\Game\\\\(?:Declared|Policy)/';

    public function test_outside_the_test_environment_the_factory_starts_nothing(): void
    {
        foreach (['dev', 'prod'] as $environment) {
            $entityManager = $this->createMock(EntityManagerInterface::class);
            $entityManager->expects(self::never())->method('persist');
            $entityManager->expects(self::never())->method('wrapInTransaction');
            $factory = new OnePieceDeclaredGames(
                new OnePieceSessionSetup($entityManager),
                $entityManager,
                $this->createStub(OnePieceDeclarationRowRepository::class),
                $environment,
            );
            try {
                $factory->start(new Game(), [], Declaration::setup([], [], 0), 'm');
                self::fail(sprintf('A declared game started in `%s`.', $environment));
            } catch (OnePieceDeclaredOutsideTests $refused) {
                self::assertStringContainsString($environment, $refused->getMessage());
            }
        }
    }

    public function test_no_other_file_of_src_builds_the_declared_inputs_nor_names_the_factory(): void
    {
        $builders = [];
        $namers = [];
        $root = dirname(__DIR__, 5) . '/src/';
        $files = new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS);
        $iterator = new \RecursiveIteratorIterator($files);
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || 'php' !== $file->getExtension()) {
                continue;
            }
            $source = self::code((string) file_get_contents($file->getPathname()));
            $path = substr($file->getPathname(), strlen($root));
            $ours = str_starts_with($path, 'Plugin/OnePieceCardGame/') || 1 === preg_match(self::NAMESPACES, $source);
            $path = str_replace('Plugin/OnePieceCardGame/', '', $path);
            if ($ours && 1 === preg_match(self::BUILDS, $source)) {
                $builders[] = $path;
            }
            if (1 === preg_match('/\bOnePieceDeclaredGames\b/', $source)) {
                $namers[] = $path;
            }
        }
        sort($namers);

        self::assertSame([self::FACTORY], $builders);
        self::assertSame(self::READERS, $namers);
        self::assertSame(1, preg_match(self::BUILDS, self::code("<?php\n\$a = new Declared\\DeclaredDraws([]);")));
        self::assertSame(0, preg_match(self::BUILDS, self::code("<?php\n/** new DeclaredDraws([]) */")));
    }

    /** The source without its comments: a docblock that names a class does not reach it. */
    private static function code(string $source): string
    {
        $code = '';
        foreach (token_get_all($source) as $token) {
            if (!is_array($token)) {
                $code .= $token;
            } elseif (T_COMMENT !== $token[0] && T_DOC_COMMENT !== $token[0]) {
                $code .= $token[1];
            }
        }

        return $code;
    }
}
