<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game;

use PHPUnit\Framework\TestCase;

/**
 * The guard of the two layers (ADR 0662): no class of `src/Plugin/CyberpunkTCG/Game/` names Doctrine, Symfony, the
 * Core or another plugin. The connection to the Core lives under `Service/GameSetup/` and imports `Game/`, never the
 * other way round.
 *
 * It reads the TOKENS, not the text: a `use`, a qualified name in an attribute, a `new \Fully\Qualified` are names; a
 * docblock that mentions Doctrine is not.
 */
final class GameLayerGuardTest extends TestCase
{
    private const string GAME = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Game';

    /** Every namespace prefix `Game/` may not name. */
    private const array FORBIDDEN = [
        'Doctrine\\',
        'Symfony\\',
        'App\\Core\\',
        'App\\Plugin\\Riftbound\\',
        'App\\Plugin\\OnePieceCardGame\\',
        'App\\Plugin\\Magic\\',
    ];

    public function test_no_class_of_the_engine_imports_another_layer(): void
    {
        self::assertSame([], $this->scan(self::GAME));
    }

    public function test_the_guard_reddens_on_a_fabricated_import(): void
    {
        $directory = sys_get_temp_dir() . '/cyberpunk-layer-guard-' . bin2hex(random_bytes(4));
        mkdir($directory . '/State', 0o777, true);
        $clean = "<?php\nnamespace X;\n/** Doctrine\\ORM in a docblock. */\nfinal class Clean {}\n";
        $fabricated = "<?php\nnamespace X;\nuse Doctrine\\ORM\\Mapping as ORM;\n"
            . "#[ORM\\Entity]\nfinal class Fabricated {}\n";
        file_put_contents($directory . '/State/Clean.php', $clean);
        file_put_contents($directory . '/State/Fabricated.php', $fabricated);

        try {
            self::assertSame(['State/Fabricated.php:3 Doctrine\\ORM\\Mapping'], $this->scan($directory));
        } finally {
            array_map('unlink', [$directory . '/State/Clean.php', $directory . '/State/Fabricated.php']);
            rmdir($directory . '/State');
            rmdir($directory);
        }
    }

    public function test_every_forbidden_form_is_seen(): void
    {
        $source = <<<'PHP'
            <?php
            namespace App\Plugin\CyberpunkTCG\Game\State;
            use Symfony\Component\Uid\Uuid;
            use App\Core\{Card\Entity\Card, Game\Entity\Game};
            use App\Plugin\Riftbound\Game\Boardgame;
            use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
            final class Fabricated
            {
                public function x(): void { new \App\Plugin\OnePieceCardGame\Game\Draft(); }
            }
            PHP;

        self::assertSame([
            '3 Symfony\\Component\\Uid\\Uuid',
            '4 App\\Core',
            '5 App\\Plugin\\Riftbound\\Game\\Boardgame',
            '9 App\\Plugin\\OnePieceCardGame\\Game\\Draft',
        ], self::forbidden($source));
    }

    /** @return list<string> one `file:line name` per forbidden name */
    private function scan(string $directory): array
    {
        $found = [];
        $iterator = new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($iterator);
        foreach ($files as $file) {
            $path = (string) $file;
            if (!str_ends_with($path, '.php')) {
                continue;
            }
            foreach (self::forbidden((string) file_get_contents($path)) as $line) {
                $found[] = substr($path, strlen($directory) + 1) . ':' . $line;
            }
        }
        sort($found);

        return $found;
    }

    /** @return list<string> one `line name` per qualified name that starts with a forbidden prefix */
    private static function forbidden(string $source): array
    {
        $found = [];
        foreach (\PhpToken::tokenize($source) as $token) {
            if (!$token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                continue;
            }
            $name = ltrim($token->text, '\\');
            foreach (self::FORBIDDEN as $prefix) {
                if (str_starts_with($name . '\\', $prefix)) {
                    $found[] = $token->line . ' ' . $name;
                    break;
                }
            }
        }

        return $found;
    }
}
