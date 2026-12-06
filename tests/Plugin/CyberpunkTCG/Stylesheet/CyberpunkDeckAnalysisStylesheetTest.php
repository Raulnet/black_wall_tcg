<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Stylesheet;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `public/css/deck-analysis-cp.css`, the design's layer for a Cyberpunk deck's analysis (cyberpunk E6/3.1, ADR 0628):
 * it only adds to Neon Rift, so it is held to five guards, each read on the file as served.
 *
 * - **No literal colour.** A hex, a colour function (`rgb(`, `hsl(`, `oklch(`, `color(`…) or a CSS named colour in a
 *   declaration value. `color-mix(` over tokens, `transparent`, `currentColor`, `none` name no hue.
 * - **Every class it introduces is `.rb-cp-*`.** A class without that prefix is admitted only when another sheet of
 *   `public/css/` already styles it (the theme's `.rb-table`, `.rb-stat__value`, `.rb-kpi-drawer`: the layer reads
 *   them as a context, it does not define them). A state class (`.is-*`, `.has-*`, Bootstrap's `.active`) is
 *   admitted only in a selector that carries an `.rb-*` class.
 * - **Every `var(--rb-…)` and `var(--cp-…)` it reads is defined** in a sheet of `public/css/`.
 * - **It doubles `deck-build-cp.css` on the named selectors only**: the per-turn table's two selectors, which the
 *   common deck sheet needs and the constructor's sheet carries until the drawer task removes its copy. A selector
 *   that both sheets define and this list does not name is a new double.
 *
 * The guards are first shown to bite on hand-written bad snippets, so a green run on the sheet means something.
 */
final class CyberpunkDeckAnalysisStylesheetTest extends TestCase
{
    private const SHEET = '/public/css/deck-analysis-cp.css';

    private const BUILD_SHEET = '/public/css/deck-build-cp.css';

    private const NAMED_DOUBLES = [
        '[data-bs-theme="neon-rift"] .rb-cp-analysis__turns .rb-table > tbody > tr > td',
        '[data-bs-theme="neon-rift"] .rb-cp-analysis__turns .rb-table > thead > tr > th',
    ];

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

    public function testEveryClassIsRbCpOrAThemeContextOrAnAnchoredState(): void
    {
        self::assertSame([], self::foreignClasses(self::sheet(), self::classesStyledElsewhere()));
    }

    public function testEveryTokenTheSheetReadsIsDefinedInPublicCss(): void
    {
        $defined = [];
        foreach (self::publicSheets() as $css) {
            $defined[] = self::definedTokens($css);
        }

        self::assertSame([], array_values(array_diff(self::readTokens(self::sheet()), array_merge(...$defined))));
    }

    public function testItDoublesTheConstructorSheetOnTheNamedSelectorsOnly(): void
    {
        $build = self::stripComments((string) file_get_contents(self::root() . self::BUILD_SHEET));
        $common = array_values(array_intersect(self::selectors(self::sheet()), self::selectors($build)));
        sort($common);

        self::assertSame(self::NAMED_DOUBLES, $common);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badSnippets(): iterable
    {
        yield 'hex' => ['.rb-cp-x { color: #ff0; }', 'colour'];
        yield 'rgb function' => ['.rb-cp-x { background: rgba(0, 0, 0, .5); }', 'colour'];
        yield 'named colour' => ['.rb-cp-x { border: 1px solid Black; }', 'colour'];
        yield 'unprefixed new class' => ['.rb-ruleref-like { gap: 0; }', 'class'];
        yield 'foreign class' => ['.card-tile { gap: 0; }', 'class'];
        yield 'lone state class' => ['.is-wide { gap: 0; }', 'class'];
        yield 'undefined token' => ['.rb-cp-x { gap: var(--rb-nowhere); }', 'token'];
        yield 'undefined colour alias' => ['.rb-cp-x { color: var(--cp-nowhere); }', 'token'];
    }

    #[DataProvider('badSnippets')]
    public function testEachGuardRefusesWhatItForbids(string $css, string $guard): void
    {
        $found = match ($guard) {
            'colour' => self::literalColours($css),
            'class' => self::foreignClasses($css, ['rb-table']),
            default => array_diff(self::readTokens($css), self::definedTokens($css)),
        };

        self::assertNotSame([], $found);
    }

    public function testTheAdmittedKeywordsContextsAndStatesPass(): void
    {
        $css = '.rb-cp-x > .is-wide, .rb-table tr.is-cited, a.rb-cp-y.active::after '
            . '{ background: color-mix(in srgb, var(--rb-info) 8%, transparent); color: currentColor; fill: none; }';

        self::assertSame([], self::literalColours($css));
        self::assertSame([], self::foreignClasses($css, ['rb-table']));
    }

    private static function root(): string
    {
        return dirname(__DIR__, 4);
    }

    private static function sheet(): string
    {
        $css = file_get_contents(self::root() . self::SHEET);
        self::assertIsString($css);

        return self::stripComments($css);
    }

    /**
     * @return array<string, string> every sheet of `public/css/`, comments stripped, by path
     */
    private static function publicSheets(): array
    {
        $sheets = [];
        foreach (glob(self::root() . '/public/css/*.css') ?: [] as $file) {
            $sheets[$file] = self::stripComments((string) file_get_contents($file));
        }

        return $sheets;
    }

    /**
     * @return list<string> the classes another sheet of `public/css/` puts in a selector
     */
    private static function classesStyledElsewhere(): array
    {
        $classes = [];
        foreach (self::publicSheets() as $file => $css) {
            if (str_ends_with($file, self::SHEET)) {
                continue;
            }
            foreach (self::blocks($css) as [$prelude]) {
                preg_match_all('/\.(-?[A-Za-z_][\w-]*)/', $prelude, $matches);
                array_push($classes, ...$matches[1]);
            }
        }

        return array_values(array_unique($classes));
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
     * @param list<string> $context the classes another sheet styles
     *
     * @return list<string> each refused class, with the selector it sits in
     */
    private static function foreignClasses(string $css, array $context): array
    {
        $found = [];
        foreach (self::selectors($css) as $selector) {
            preg_match_all('/\.(-?[A-Za-z_][\w-]*)/', (string) preg_replace('/\[[^\]]*\]/', '', $selector), $classes);
            $anchored = [] !== preg_grep('/^rb-/', $classes[1]);
            foreach ($classes[1] as $class) {
                $admitted = str_starts_with($class, 'rb-cp-')
                    || (str_starts_with($class, 'rb-') && in_array($class, $context, true))
                    || ($anchored && 1 === preg_match('/^(?:(?:is|has)-[\w-]+|active)$/', $class));
                if (!$admitted) {
                    $found[] = '.' . $class . ' in ' . $selector;
                }
            }
        }

        return $found;
    }

    /**
     * @return list<string> every selector of every rule, one per comma, whitespace collapsed
     */
    private static function selectors(string $css): array
    {
        $selectors = [];
        foreach (self::blocks($css) as [$prelude]) {
            foreach (explode(',', $prelude) as $selector) {
                $selectors[] = trim((string) preg_replace('/\s+/', ' ', $selector));
            }
        }

        return $selectors;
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
        preg_match_all('/var\(\s*(--(?:rb|cp)-[\w-]+)/', $css, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * @return list<string>
     */
    private static function definedTokens(string $css): array
    {
        preg_match_all('/(?<![\w(-])(--(?:rb|cp)-[\w-]+)\s*:/', $css, $matches);

        return array_values(array_unique($matches[1]));
    }
}
