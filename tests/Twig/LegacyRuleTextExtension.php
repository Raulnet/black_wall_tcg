<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Core\Rule\Entity\GameRule;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * THE ORACLE — `App\Twig\RuleTextExtension` as it stood on `11d43f0b`, before a resolved reference
 * became a link in any sentence (one-piece E0/5.1.2). Kept verbatim, save one `?->` written `->` where
 * the rule is already known to be non-null (PHPStan level 8); `RulebookXrefIdentityTest` compares the
 * two on every rule that carries a reference. Not a service: nothing outside that test constructs it.
 *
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
 * | `rule 197` | `.rb-rule__xref` link | only when the import resolved it |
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
final class LegacyRuleTextExtension extends AbstractExtension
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

    private function linkReferences(string $html, ?GameRule $rule): string
    {
        $resolved = $rule?->getOutgoingRefs() ?? [];
        if ($resolved === []) {
            return $html;
        }

        $game = $rule->getGame();

        return (string) preg_replace_callback(
            '/(?<![A-Za-z0-9])(rules?\s+)(\d+(?:\.[0-9a-z]+)*)/iu',
            function (array $matches) use ($resolved, $game): string {
                if (!in_array($matches[2], $resolved, true)) {
                    return $matches[0];
                }

                return sprintf(
                    '<a class="rb-rule__xref" href="%s">%s%s</a>',
                    $this->urlGenerator->generate('app_rule_show', [
                        'index' => $matches[2],
                        'game' => $game?->getId(),
                    ]),
                    $matches[1],
                    $matches[2],
                );
            },
            $html,
        );
    }
}
