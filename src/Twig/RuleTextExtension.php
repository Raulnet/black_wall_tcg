<?php

declare(strict_types=1);

namespace App\Twig;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Renders a stored rule body to HTML — `docs/getdesign.md` §12.5.
 *
 * The text is stored exactly as the rulebook writes it, markdown marks included, and this
 * is the only place that turns those marks into elements. Three of them carry meaning and
 * each gets a different treatment:
 *
 * | Source | Rendered as | Why |
 * |---|---|---|
 * | `**Main Deck**` | `<strong>` | a defined term — see the deliberate omission below |
 * | `_Example:_ …` | `.rb-example` block | pulled out of the sentence (§12.5) |
 * | `rule 197`, `voir 6.5.6.` | `.rb-rule__xref` link | only when the import resolved it |
 *
 * **Bold is not coloured and not linked, and that is the design.** The document bolds
 * 4 107 times; colouring or underlining all of them turns a page of rules into a minefield,
 * the same reason §12.2 refuses to colour card text. Linking them would need the glossary —
 * which rule *defines* `**Battlefield**` among its 106 bold occurrences — and that index
 * does not exist (getdesign §20 lists it as an open assumption). Rather than guess a target,
 * the term stays plain bold: a term with no known definition must never become a dead link.
 *
 * **A cross-reference is a link only if the importer resolved it.** The `outgoingRefs` list
 * is the authority, never the text: a number cited loosely, or one whose rule left the
 * document in a later revision, renders as the plain words it always was. Same principle as
 * the reference chip in §12.6 — a rule reference leads somewhere or it is not a reference.
 */
final class RuleTextExtension extends AbstractExtension
{
    /**
     * What opens an example block — and it is not one spelling but three, which is why this
     * pattern is wider than the obvious one.
     *
     * Riftbound writes `_Example:_` 237 times… and plain `Example:` 17 more, plus a
     * `Example:_` with an unbalanced underscore. Magic writes `Example:` bare, 277 times, on
     * its own line. Matching only the italicised form — which is what "the" Riftbound
     * convention looks like until you count — left those 17 rules rendering their example
     * inline, doubling the perceived length of the rule it illustrates: exactly the effect
     * §12.5 pulls examples out of the sentence to avoid.
     */
    private const EXAMPLE = '/_Examples?:_\s*|(?<![A-Za-z_])Examples?:_?\s*/u';

    private const BOLD = '/\*\*(.+?)\*\*/su';

    private const ITALIC = '/_(.+?)_/su';

    /**
     * A rule number taken whole, possessively, so that no backtracking can shorten it into a prefix
     * (`6.5` out of `6.5.6`, or out of `6.5.6A`). Not preceded by a letter, a digit, a dot, or the `#`
     * and `&` of an HTML entity the escaping wrote (`&#039;`); not followed by a letter or a digit.
     */
    private const BARE_NUMBER = '/(?<![0-9A-Za-z_.#&\/-])\d++(?:\.[0-9a-z]++)*+(?![0-9A-Za-z_])/u';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('rule_text', $this->render(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * @param GameRule|null $rule the rule the text belongs to — its resolved references are
     *                            what decides which numbers become links
     * @param bool $permalink append the discreet `#` linking to the rule's own page
     */
    public function render(?string $text, ?GameRule $rule = null, bool $permalink = false): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        // The examples are pulled out of the sentence rather than left in it: 231 rules
        // carry one, and inside the flow they double the perceived length of the rule they
        // illustrate — when it is the rule the reader came for, the example only serving in
        // case of doubt.
        $segments = preg_split(self::EXAMPLE, $text) ?: [$text];
        $body = $this->inline((string) array_shift($segments), $rule);

        // Before the examples, not after: the `#` belongs at the end of the *sentence*, and
        // the example blocks below it would otherwise leave it stranded on a line of its own.
        if ($permalink && $rule !== null) {
            $body .= $this->permalink($rule);
        }

        foreach ($segments as $example) {
            $body .= sprintf(
                '<div class="rb-example"><span class="rb-example__label">Example</span>%s</div>',
                $this->inline($example, $rule),
            );
        }

        return $body;
    }

    private function permalink(GameRule $rule): string
    {
        return sprintf(
            '<a class="rb-rule__anchor" href="%s" aria-label="Fiche de la règle %s">#</a>',
            $this->urlGenerator->generate('app_rule_show', [
                'index' => $rule->getRuleIndex(),
                'game' => $rule->getGame()?->getId(),
            ]),
            htmlspecialchars((string) $rule->getRuleIndex(), ENT_QUOTES, 'UTF-8'),
        );
    }

    /**
     * Emphasis first, links second.
     *
     * The order is forced by the source: the canonical citation is written
     * `**_rule 197. Locations_**`, so the number sits inside two levels of emphasis. Linking
     * before converting them would put an `<a>` inside text that still has to be scanned for
     * `**` pairs, and the tags would be cut in half by the next replacement.
     */
    private function inline(string $text, ?GameRule $rule): string
    {
        $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = (string) preg_replace(self::BOLD, '<strong>$1</strong>', $html);
        $html = (string) preg_replace(self::ITALIC, '<em>$1</em>', $html);

        return $this->linkReferences($html, $rule);
    }

    /**
     * Two passes, in this order, and the first one is the one every rulebook already had.
     *
     * 1. The citation written `rule N` / `rules N` — the link wraps the word and the number, exactly as
     *    it always did. This pass is kept verbatim so that a rulebook which only cites that way renders
     *    byte for byte what it rendered (one-piece E0/5.1.2, ⚖️ E0-8).
     * 2. Any other occurrence of a **resolved** number, whatever the sentence around it — `(voir 6.5.6.)`
     *    in a rulebook that is not written in English. The import's list stays the only authority: a
     *    decimal, a version or a number nobody resolved is never touched.
     */
    private function linkReferences(string $html, ?GameRule $rule): string
    {
        $resolved = $rule?->getOutgoingRefs() ?? [];
        if ($resolved === []) {
            return $html;
        }

        $game = $rule?->getGame();

        $html = (string) preg_replace_callback(
            '/(?<![A-Za-z0-9])(rules?\s+)(\d+(?:\.[0-9a-z]+)*)/iu',
            function (array $matches) use ($resolved, $game): string {
                if (!in_array($matches[2], $resolved, true)) {
                    return $matches[0];
                }

                return $this->xref($matches[2], $matches[1] . $matches[2], $game);
            },
            $html,
        );

        return $this->linkBareNumbers($html, $resolved, (string) $rule->getRuleIndex(), $game);
    }

    /**
     * A resolved number standing anywhere in the text, outside a link and outside a tag.
     *
     * The text is cut on its tags — the filter escaped the source first, so every tag is one it wrote
     * itself — and only the text between them is searched, never an attribute and never the inside of
     * an `<a>` the first pass posed. `self::BARE_NUMBER` takes a number whole: `6.5` is not found inside
     * `6.5.6`, and the final period of `6.5.6.` is left out of the link. The rule's own number is not
     * a reference to itself.
     *
     * @param list<string> $resolved
     */
    private function linkBareNumbers(string $html, array $resolved, string $own, ?Game $game): string
    {
        $pieces = preg_split('/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
        $insideLink = 0;

        foreach ($pieces as $position => $piece) {
            if (str_starts_with($piece, '<')) {
                $insideLink += match (true) {
                    preg_match('/^<a[\s>]/i', $piece) === 1 => 1,
                    preg_match('/^<\/a\s*>/i', $piece) === 1 => -1,
                    default => 0,
                };

                continue;
            }

            if ($insideLink > 0 || $piece === '') {
                continue;
            }

            $pieces[$position] = (string) preg_replace_callback(
                self::BARE_NUMBER,
                fn (array $matches): string => $matches[0] !== $own && in_array($matches[0], $resolved, true)
                    ? $this->xref($matches[0], $matches[0], $game)
                    : $matches[0],
                $piece,
            );
        }

        return implode('', $pieces);
    }

    private function xref(string $index, string $label, ?Game $game): string
    {
        return sprintf(
            '<a class="rb-rule__xref" href="%s">%s</a>',
            $this->urlGenerator->generate('app_rule_show', [
                'index' => $index,
                'game' => $game?->getId(),
            ]),
            $label,
        );
    }
}
