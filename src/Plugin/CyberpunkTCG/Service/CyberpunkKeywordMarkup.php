<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service;

/**
 * A card's text → the markup the card sheet poses as is (cyberpunk E1/1.4): every term printed between braces
 * (`{Go Solo}`, `{Blocker}`) is drawn at its place as the glyph the printed card and the official site draw, and
 * everything else is escaped. It is the ONE escaping boundary of that text: the sheet no longer escapes it with Twig.
 *
 * **The glyph manifest is the only source** (`Cards/symbol-manifest.json`): a term is looked up, case insensitively,
 * among the symbols' `name`, then among their `aliases`. A term the manifest does not know stays in letters, as the
 * theme's `.rb-keyword` label, its braces removed — a brace is never shown. The braces are those
 * {@see CardImport\CyberpunkKeywordReader} reads (ADR 0503), never across a line.
 *
 * **The glyph is the manifest's SVG, posed as is**: a file of this repository, not a datum of the card source. An
 * entry whose `svg` does not start with `<svg` is refused when the manifest is loaded, never skipped in silence. The
 * colour of the manifest becomes a tone class of `public/css/app.css` ({@see self::TONES}), and a symbol whose
 * `scale` is 1 is the small size (`cp-kw--sm`) — no inline style.
 *
 * **A colon the glyph already draws is not posed twice** (cyberpunk E1/1.5, ADR 0519): the Spend icon carries its
 * colon, as on the printed card, and the source serves `{Spend}:` on two cards and `{Spend}` on the others. A `:` that
 * IMMEDIATELY follows a term whose glyph draws one ({@see CyberpunkGlyphColon}, read from the SVG) is dropped from the
 * rendering — never from the text, which stays the source's. Any other colon stays, `{Call}:` included: Call's glyph
 * draws none.
 *
 * Pure: no database, the manifest is read once, and the same text always gives the same markup. Modelled on One
 * Piece's `OnePieceKeywordMarkup`, read and not imported (ADR 0064).
 */
final readonly class CyberpunkKeywordMarkup
{
    /** The colours of the manifest → the tone classes of `app.css`; a colour not listed (or none) has no tone. */
    public const TONES = [
        '#fcee17' => 'primary',
        '#ed3193' => 'accent',
        '#33a94c' => 'success',
        '#ed1c2a' => 'danger',
    ];

    /** A braced term, as the keyword reader reads it, never across a line. */
    private const BRACES = '/(\{[^{}\n]+\})/u';

    /** @var array<string, array{name: string, class: string, svg: string, colon: bool}> lower-cased name or alias */
    private array $glyphs;

    public function __construct(string $manifestPath = __DIR__ . '/../Cards/symbol-manifest.json')
    {
        $this->glyphs = self::load($manifestPath);
    }

    /** The text, escaped, each braced term the manifest knows drawn as its glyph, each line break a `<br>`. */
    public function markup(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }
        $pieces = preg_split(self::BRACES, $text, -1, \PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $html = '';
        $colon = false;
        foreach ($pieces as $index => $piece) {
            if ($index % 2 === 1) {
                $term = trim(substr($piece, 1, -1));
                $glyph = $this->glyphs[mb_strtolower($term)] ?? null;
                $html .= self::term($term, $glyph);
                $colon = $glyph['colon'] ?? false;
                continue;
            }
            $html .= self::text($colon && str_starts_with($piece, ':') ? substr($piece, 1) : $piece);
        }

        return $html;
    }

    /** @param array{name: string, class: string, svg: string, colon: bool}|null $glyph */
    private static function term(string $term, ?array $glyph): string
    {
        if ($glyph === null) {
            return '<span class="rb-keyword">' . self::escape($term) . '</span>';
        }
        $name = self::escape($glyph['name']);

        return '<span class="' . $glyph['class'] . '" role="img" aria-label="' . $name . '" title="' . $name . '">'
            . $glyph['svg'] . '</span>';
    }

    /** @return array<string, array{name: string, class: string, svg: string, colon: bool}> */
    private static function load(string $path): array
    {
        $manifest = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($manifest) || !\is_array($manifest['symbols'] ?? null)) {
            throw new \UnexpectedValueException(\sprintf('Manifeste de symboles illisible : « %s ».', $path));
        }
        $names = [];
        $aliases = [];
        foreach ($manifest['symbols'] as $key => $symbol) {
            $glyph = self::glyph((string) $key, $symbol);
            $names[mb_strtolower($glyph['name'])] ??= $glyph;
            foreach ((array) ($symbol['aliases'] ?? []) as $alias) {
                $aliases[mb_strtolower((string) $alias)] ??= $glyph;
            }
        }

        return $names + $aliases;
    }

    /** @return array{name: string, class: string, svg: string, colon: bool} */
    private static function glyph(string $key, mixed $symbol): array
    {
        $svg = \is_array($symbol) ? ($symbol['svg'] ?? null) : null;
        if (!\is_string($svg) || !str_starts_with($svg, '<svg') || !\is_string($symbol['name'] ?? null)) {
            throw new \UnexpectedValueException(\sprintf(
                'Le symbole « %s » du manifeste n\'a pas de nom ou son svg ne commence pas par « <svg ».',
                $key,
            ));
        }
        $tone = self::TONES[strtolower((string) ($symbol['color'] ?? ''))] ?? null;
        $class = 'cp-kw' . ($tone === null ? '' : ' cp-kw--' . $tone)
            . ((float) ($symbol['scale'] ?? 1.5) === 1.0 ? ' cp-kw--sm' : '');

        return [
            'name' => $symbol['name'],
            'class' => $class,
            'svg' => $svg,
            'colon' => CyberpunkGlyphColon::draws($svg),
        ];
    }

    private static function text(string $text): string
    {
        return str_replace("\n", "<br>\n", self::escape($text));
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8');
    }
}
