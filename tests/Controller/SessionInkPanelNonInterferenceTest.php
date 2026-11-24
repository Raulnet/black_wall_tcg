<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\TestCase;

/**
 * One-piece E6/4.2 — the three non-interference rules of the Ink Panel layer (ADR 0184), held on the files themselves.
 *
 * 1. The layer is loaded by ONE template, the One Piece game page — never by `base.html.twig` nor any other screen.
 * 2. No `.op-*` class outside an `.op-ink` container: no other template writes one (the game page itself is checked
 *    rendered, `SessionOnePiecePagesTest`, ancestor by ancestor), and no JS outside the One Piece board composes one.
 * 3. No sheet of the platform is modified for it: no `public/css/` sheet (Neon Rift, `app.css`, the `rb-*` sheets)
 *    carries an `.op-*` selector or the `.op-ink` container. What a test cannot see — that a platform sheet was not
 *    edited at all — is the merge diff's to show; this one catches the edit that would serve the layer.
 *
 * Static: no kernel, no database. Lives under `tests/Controller/` with the page test it completes.
 */
final class SessionInkPanelNonInterferenceTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../';

    private const string GAME_PAGE = 'templates/session/one_piece/play.html.twig';

    private const array LAYER = ['theme-ink-panel.css', 'op-anim.css', 'op-fonts.css', 'op-anim.js', 'op-dnd.js',
        'op-look.js'];

    public function test_the_layer_is_loaded_by_the_one_piece_game_page_alone(): void
    {
        $loaders = [];
        foreach ($this->files('templates', 'twig') as $template) {
            $source = $this->read($template);
            foreach ([...self::LAYER, 'onepiece/ink-panel'] as $needle) {
                if (str_contains($source, $needle)) {
                    $loaders[$template] = true;
                }
            }
        }

        self::assertSame([self::GAME_PAGE], array_keys($loaders));
        foreach (self::LAYER as $file) {
            self::assertFileExists(self::ROOT . 'public/onepiece/ink-panel/' . $file);
            self::assertStringContainsString('/onepiece/ink-panel/' . $file, $this->read(self::GAME_PAGE));
        }
    }

    public function test_no_other_template_and_no_other_script_writes_an_op_class(): void
    {
        $writers = [];
        foreach ($this->files('templates', 'twig') as $template) {
            if ($template !== self::GAME_PAGE && preg_match('/class="(?:[^"]*\s)?op-/', $this->read($template))) {
                $writers[] = $template;
            }
        }
        foreach ($this->files('public/js', 'js') as $script) {
            if (!str_starts_with($script, 'public/js/session-onepiece/')
                && preg_match('/class="(?:[^"]*\s)?op-|classList\.\w+\([\'"]op-/', $this->read($script))) {
                $writers[] = $script;
            }
        }

        self::assertSame([], $writers);
        self::assertMatchesRegularExpression('/class="op-ink op-game"/', $this->read(self::GAME_PAGE));
    }

    public function test_no_platform_sheet_serves_the_layer(): void
    {
        $sheets = $this->files('public/css', 'css');
        self::assertContains('public/css/theme-neon-rift.css', $sheets);
        self::assertContains('public/css/app.css', $sheets);

        $serving = array_values(array_filter(
            $sheets,
            fn (string $sheet): bool => (bool) preg_match('/\.op-[a-z]|op-ink/', $this->read($sheet)),
        ));

        self::assertSame([], $serving);
        self::assertStringNotContainsString('ink-panel', $this->read('templates/base.html.twig'));
    }

    /** @return list<string> paths relative to the project root, sorted */
    private function files(string $directory, string $extension): array
    {
        $found = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . $directory));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && $file->getExtension() === $extension) {
                $found[] = substr((string) realpath($file->getPathname()), \strlen((string) realpath(self::ROOT)) + 1);
            }
        }
        sort($found);

        return $found;
    }

    private function read(string $path): string
    {
        return (string) file_get_contents(self::ROOT . $path);
    }
}
