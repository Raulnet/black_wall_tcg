<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Stylesheet;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `public/css/deck-build-op.css`, the One Piece deck builder's sheet (one-piece E2/1.5, ADR 0196): it only adds to
 * Neon Rift, so it is held to four guards, each read on the file as served.
 *
 * - **No literal colour.** A hex (`#abc`), a colour function (`rgb(`, `rgba(`, `hsl(`, `hsla(`, `hwb(`, `lab(`,
 *   `lch(`, `oklab(`, `oklch(`, `color(`) or a CSS named colour (the 148 of CSS Color 4) in a declaration value.
 *   `transparent`, `currentColor`, `inherit`, `initial`, `unset` are NOT literal colours: they name no hue.
 * - **No `.op-*` class**: that prefix is Ink Panel's, the board's layer (ADR 0184).
 * - **Every class is `.rb-*`** (`.rb-op-*` included). A state class `.is-*` / `.has-*` is admitted only when it sits
 *   in the SAME compound selector as an `.rb-*` class (`.rb-quota.is-full`), never on its own (`.is-full`).
 * - **Every `var(--rb-…)` it reads is defined** in a sheet of `public/css/`, itself included (its six `--rb-op-*`
 *   colour aliases).
 *
 * The guards are first shown to bite on hand-written bad snippets, so a green run on the sheet means something.
 */
final class OnePieceDeckBuildStylesheetTest extends TestCase
{
    private const SHEET = '/public/css/deck-build-op.css';

    private const NAMED_COLOURS = 'aliceblue antiquewhite aqua aquamarine azure beige bisque black blanchedalmond blue '
        . 'blueviolet brown burlywood cadetblue chartreuse chocolate coral cornflowerblue cornsilk crimson cyan '
        . 'darkblue darkcyan darkgoldenrod darkgray darkgreen darkgrey darkkhaki darkmagenta darkolivegreen '
        . 'darkorange darkorchid darkred darksalmon darkseagreen darkslateblue darkslategray darkslategrey '
        . 'darkturquoise darkviolet deeppink deepskyblue dimgray dimgrey dodgerblue firebrick floralwhite '
        . 'forestgreen fuchsia gainsboro ghostwhite gold goldenrod gray green greenyellow grey honeydew hotpink '
        . 'indianred indigo ivory khaki lavender lavenderblush lawngreen lemonchiffon lightblue lightcoral lightcyan '
        . 'lightgoldenrodyellow lightgray lightgreen lightgrey lightpink lightsalmon lightseagreen lightskyblue '
        . 'lightslategray lightslategrey lightsteelblue lightyellow lime limegreen linen magenta maroon '
        . 'mediumaquamarine mediumblue mediumorchid mediumpurple mediumseagreen mediumslateblue mediumspringgreen '
        . 'mediumturquoise mediumvioletred midnightblue mintcream mistyrose moccasin navajowhite navy oldlace olive '
        . 'olivedrab orange orangered orchid palegoldenrod palegreen paleturquoise palevioletred papayawhip '
        . 'peachpuff peru pink plum powderblue purple rebeccapurple red rosybrown royalblue saddlebrown salmon '
        . 'sandybrown seagreen seashell sienna silver skyblue slateblue slategray slategrey snow springgreen '
        . 'steelblue tan teal thistle tomato turquoise violet wheat white whitesmoke yellow yellowgreen';

    public function testTheSheetCarriesNoLiteralColour(): void
    {
        self::assertSame([], self::literalColours(self::sheet()));
    }

    public function testTheSheetUsesOnlyRbClassesAndNeverInkPanelOnes(): void
    {
        self::assertSame([], self::foreignClasses(self::sheet()));
    }

    public function testEveryTokenTheSheetReadsIsDefinedInPublicCss(): void
    {
        $defined = [];
        foreach (glob(dirname(__DIR__, 4) . '/public/css/*.css') ?: [] as $file) {
            $defined[] = self::definedTokens(self::stripComments((string) file_get_contents($file)));
        }

        self::assertSame([], array_values(array_diff(self::readTokens(self::sheet()), array_merge(...$defined))));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badSnippets(): iterable
    {
        yield 'hex' => ['.rb-x { color: #ff0; }', 'colour'];
        yield 'rgb function' => ['.rb-x { background: rgba(0, 0, 0, .5); }', 'colour'];
        yield 'named colour' => ['.rb-x { border: 1px solid Black; }', 'colour'];
        yield 'Ink Panel class' => ['.op-ink { gap: 0; }', 'class'];
        yield 'unprefixed class' => ['.card-tile { gap: 0; }', 'class'];
        yield 'lone state class' => ['.rb-x .is-full { gap: 0; }', 'class'];
        yield 'undefined token' => ['.rb-x { gap: var(--rb-nowhere); }', 'token'];
    }

    #[DataProvider('badSnippets')]
    public function testEachGuardRefusesWhatItForbids(string $css, string $guard): void
    {
        $found = match ($guard) {
            'colour' => self::literalColours($css),
            'class' => self::foreignClasses($css),
            default => array_diff(self::readTokens($css), self::definedTokens($css)),
        };

        self::assertNotSame([], $found);
    }

    public function testTheAdmittedKeywordsAndAttachedStateClassesPass(): void
    {
        $css = '.rb-x.is-full .rb-y.has-noir::after { background: transparent; color: currentColor; fill: inherit; }';

        self::assertSame([], self::literalColours($css));
        self::assertSame([], self::foreignClasses($css));
    }

    private static function sheet(): string
    {
        $css = file_get_contents(dirname(__DIR__, 4) . self::SHEET);
        self::assertIsString($css);

        return self::stripComments($css);
    }

    private static function stripComments(string $css): string
    {
        return (string) preg_replace('#/\*.*?\*/#s', '', $css);
    }

    /**
     * @return list<string> the offending declarations
     */
    private static function literalColours(string $css): array
    {
        $names = str_replace(' ', '|', self::NAMED_COLOURS);
        $literal = '/#[0-9a-f]{3,8}\b|(?<![\w-])(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(|(?<![\w-])(?:'
            . $names . ')(?![\w-])/i';
        $found = [];
        foreach (self::blocks($css) as [, $body]) {
            foreach (explode(';', $body) as $declaration) {
                $value = explode(':', $declaration, 2)[1] ?? '';
                if (1 === preg_match($literal, $value)) {
                    $found[] = trim($declaration);
                }
            }
        }

        return $found;
    }

    /**
     * @return list<string> each refused class, with the compound selector it sits in
     */
    private static function foreignClasses(string $css): array
    {
        $found = [];
        foreach (self::blocks($css) as [$prelude]) {
            $prelude = (string) preg_replace('/\[[^\]]*\]/', '', $prelude);
            foreach (preg_split('/[\s,>+~]+/', $prelude) ?: [] as $compound) {
                preg_match_all('/\.(-?[A-Za-z_][\w-]*)/', $compound, $classes);
                $anchored = [] !== preg_grep('/^rb-/', $classes[1]);
                foreach ($classes[1] as $class) {
                    $admitted = str_starts_with($class, 'rb-')
                        || ($anchored && 1 === preg_match('/^(is|has)-/', $class));
                    if (!$admitted) {
                        $found[] = '.' . $class . ' in ' . $compound;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Each rule as `[prelude, body]`; an at-rule prelude (`@media …`) is skipped, its inner rules are kept.
     *
     * @return list<array{string, string}>
     */
    private static function blocks(string $css): array
    {
        $blocks = [];
        foreach (explode('}', $css) as $chunk) {
            $parts = explode('{', $chunk);
            $body = array_pop($parts);
            $prelude = trim((string) end($parts));
            if ([] !== $parts && !str_starts_with($prelude, '@')) {
                $blocks[] = [$prelude, $body];
            }
        }

        return $blocks;
    }

    /**
     * @return list<string>
     */
    private static function readTokens(string $css): array
    {
        preg_match_all('/var\(\s*(--rb-[\w-]+)/', $css, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * @return list<string>
     */
    private static function definedTokens(string $css): array
    {
        preg_match_all('/(?<![\w(-])(--rb-[\w-]+)\s*:/', $css, $matches);

        return array_values(array_unique($matches[1]));
    }
}
