<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Twig\RuleTextExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The rule text is stored with its markdown marks because the marks carry meaning here —
 * bold is a defined term, italic an example or a citation — and this filter is the only
 * place that turns them into elements.
 *
 * What is tested is mostly what it refuses to do: link a term it has no definition for,
 * link a number the import did not resolve, and let raw HTML through. All three would look
 * like working features until the day they point at nothing.
 */
final class RuleTextExtensionTest extends TestCase
{
    private RuleTextExtension $extension;

    protected function setUp(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => '/rules/' . $parameters['index'],
        );

        $this->extension = new RuleTextExtension($urlGenerator);
    }

    public function test_it_renders_emphasis_as_elements(): void
    {
        self::assertSame(
            'To play <em>Riftbound</em>, a player must have a <strong>Main Deck.</strong>',
            $this->extension->render('To play _Riftbound_, a player must have a **Main Deck.**'),
        );
    }

    /**
     * The document bolds 4 107 times. Colouring or linking all of them turns a page of rules
     * into a minefield — the same reason §12.2 refuses to colour card text — and linking
     * them would need the glossary that `getdesign.md` §20 lists as still missing: nothing
     * says *which* of `**Battlefield**`'s 106 bold occurrences defines it.
     */
    public function test_a_defined_term_stays_plain_bold_and_never_becomes_a_link(): void
    {
        $rendered = $this->extension->render('Your **Main Deck** can include up to 3 copies.');

        self::assertStringContainsString('<strong>Main Deck</strong>', $rendered);
        self::assertStringNotContainsString('<a', $rendered);
    }

    /**
     * The 231 example blocks leave the sentence: inside it they double the perceived length
     * of the rule they illustrate, and it is the rule the reader came for.
     */
    public function test_it_pulls_every_example_out_of_the_sentence(): void
    {
        $rendered = $this->extension->render(
            'Must match the tag. _Example:_ Loose Cannon has the tag. _Example:_ Tibbers has the tag.',
        );

        self::assertSame(2, substr_count($rendered, '<div class="rb-example">'));
        self::assertStringStartsWith('Must match the tag. <div class="rb-example">', $rendered);
    }

    public function test_it_links_a_citation_the_import_resolved(): void
    {
        $rule = $this->rule('107.1.b', ['197']);

        self::assertStringContainsString(
            '<a class="rb-rule__xref" href="/rules/197">rule 197</a>',
            $this->extension->render('_See_ **_rule 197. Locations_** _for more information._', $rule),
        );
    }

    /**
     * The resolved list is the authority, never the text. A number cited loosely, or one
     * whose rule left the document in a later revision, is words — not a link to a 404.
     */
    public function test_it_leaves_an_unresolved_citation_as_plain_words(): void
    {
        $rendered = $this->extension->render('_See_ **_rule 999. Nowhere_**', $this->rule('107', ['197']));

        self::assertStringNotContainsString('rb-rule__xref', $rendered);
        self::assertStringContainsString('rule 999', $rendered);
    }

    /**
     * The `#` permalink is placed by the filter and not by the template, because it belongs
     * at the end of the *sentence*: after the example blocks it would sit alone on a line.
     */
    public function test_the_permalink_lands_before_the_examples(): void
    {
        $rendered = $this->extension->render(
            'This includes your Chosen Champion. _Example:_ A deck could include two more.',
            $this->rule('103.2.b.1', []),
            true,
        );

        self::assertLessThan(
            strpos($rendered, '<div class="rb-example">'),
            strpos($rendered, 'rb-rule__anchor'),
        );
    }

    public function test_it_escapes_the_source_text_before_rendering_it(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            $this->extension->render('<script>alert(1)</script>'),
        );
    }

    public function test_it_renders_an_empty_body_for_an_absent_translation(): void
    {
        self::assertSame('', $this->extension->render(null));
    }

    /**
     * @param list<string> $outgoingRefs
     */
    private function rule(string $index, array $outgoingRefs): GameRule
    {
        return (new GameRule())
            ->setGame(new Game())
            ->setRuleIndex($index)
            ->setOutgoingRefs($outgoingRefs)
        ;
    }
}
