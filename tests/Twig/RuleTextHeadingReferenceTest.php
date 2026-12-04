<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Core\Rule\Entity\GameRule;
use App\Twig\RuleTextExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A citation of an unnumbered table-of-contents title (ADR 0535) is a link to the section's page at the title's
 * anchor, only when the import resolved it; and the capitalised `EXAMPLE:` of the Cyberpunk TCG rulebook is an
 * example block like the other spellings (cyberpunk E0/4.1). Nothing else of the filter moves.
 */
final class RuleTextHeadingReferenceTest extends TestCase
{
    private RuleTextExtension $extension;

    protected function setUp(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => $route === 'app_rule_index'
                ? sprintf('/rules?section=%s#%s', $parameters['section'], $parameters['_fragment'])
                : '/rules/' . $parameters['index'],
        );

        $this->extension = new RuleTextExtension($urlGenerator);
    }

    public function test_the_anchor_is_the_section_and_the_title(): void
    {
        self::assertSame('h-4-general', RuleTextExtension::headingAnchor('4', 'GENERAL'));
        self::assertSame('h-5-general', RuleTextExtension::headingAnchor('5', 'GENERAL'));
        self::assertSame('h-2-can-t-supersedes-can', RuleTextExtension::headingAnchor('2', '“CAN’T” SUPERSEDES “CAN”'));
        self::assertSame('h-11-2-game-actions', RuleTextExtension::headingAnchor('11.2', 'GAME ACTIONS'));
    }

    public function test_a_resolved_citation_of_a_title_is_a_link_to_its_anchor(): void
    {
        $rule = (new GameRule())->setRuleIndex('3.18.3')->setHeadingRefs([
            ['section' => '4', 'heading' => 'GEARS', 'citation' => '4 CARD TYPES > Gears'],
        ]);

        self::assertSame(
            'It inherits the text. See <a class="rb-rule__xref" href="/rules?section=4#h-4-gears">'
            . '4 CARD TYPES &gt; Gears</a>.',
            $this->extension->render('It inherits the text. See 4 CARD TYPES > Gears.', $rule),
        );
    }

    /**
     * The chapter number a citation starts with is a resolved number too when the same rule cites the chapter: it is
     * never linked on its own inside the title's link.
     */
    public function test_a_number_inside_a_title_link_is_not_linked_again(): void
    {
        $rule = (new GameRule())->setRuleIndex('9.1')->setOutgoingRefs(['4'])->setHeadingRefs([
            ['section' => '4', 'heading' => 'GEARS', 'citation' => '4 CARD TYPES > Gears'],
        ]);

        $rendered = $this->extension->render('See 4 CARD TYPES > Gears. See 4 CARD TYPES.', $rule);

        self::assertSame(2, substr_count($rendered, '<a '));
        self::assertStringContainsString('See <a class="rb-rule__xref" href="/rules/4">4</a> CARD TYPES.', $rendered);
    }

    public function test_an_unresolved_citation_of_a_title_stays_words(): void
    {
        $rendered = $this->extension->render(
            'See 4 CARD TYPES > Gears.',
            (new GameRule())->setRuleIndex('3.18.3'),
        );

        self::assertStringNotContainsString('<a', $rendered);
    }

    public function test_a_capitalised_example_is_an_example_block(): void
    {
        $rendered = $this->extension->render('You lose immediately. EXAMPLE: A card effect says “Draw 2”.');

        self::assertSame(1, substr_count($rendered, '<div class="rb-example">'));
        self::assertStringStartsWith('You lose immediately. <div class="rb-example">', $rendered);
        self::assertStringNotContainsString('EXAMPLE:', $rendered);
    }

    public function test_an_empty_list_of_titles_is_stored_as_null_and_read_as_empty(): void
    {
        $rule = (new GameRule())->setHeadingRefs([]);

        self::assertSame([], $rule->getHeadingRefs());
    }
}
