<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Twig\RuleTextExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A resolved reference becomes a link whatever sentence carries it — `(voir 6.5.6.)` as well as
 * `rule 197` (one-piece E0/5.1.2, ⚖️ E0-8).
 *
 * What is tested is what the second pass must refuse: the rule's own number, a number that is only
 * the prefix of a longer one, the inside of a link the first pass posed, an attribute or an entity,
 * and any number the import did not resolve. Each would look like a working link until it pointed
 * at the wrong rule.
 */
final class RuleTextBareReferenceTest extends TestCase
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

    public function test_a_resolved_number_is_a_link_and_its_final_period_stays_outside(): void
    {
        self::assertSame(
            'Il gagne. (voir <a class="rb-rule__xref" href="/rules/6.5.6">6.5.6</a>.)',
            $this->extension->render('Il gagne. (voir 6.5.6.)', $this->rule('7.1.4.1.1.1', ['6.5.6'])),
        );
    }

    public function test_every_resolved_number_of_a_sentence_is_linked(): void
    {
        $rendered = $this->extension->render(
            '(voir 6.5.6. et 7.1.1.)',
            $this->rule('7.1.4.1.1.1', ['6.5.6', '7.1.1']),
        );

        self::assertStringContainsString('<a class="rb-rule__xref" href="/rules/6.5.6">6.5.6</a>.', $rendered);
        self::assertStringContainsString('<a class="rb-rule__xref" href="/rules/7.1.1">7.1.1</a>.)', $rendered);
    }

    public function test_the_rule_does_not_link_its_own_number(): void
    {
        $rendered = $this->extension->render('7.1. renvoie à 6.5.6.', $this->rule('7.1', ['7.1', '6.5.6']));

        self::assertSame(1, substr_count($rendered, '<a '));
        self::assertStringNotContainsString('href="/rules/7.1"', $rendered);
    }

    /**
     * `6.5` is resolved, `6.5.6` is not: the number in the text is `6.5.6`, and its prefix is not a
     * reference to anything. Nor is `6.5.6A`, which no backtracking may shorten into `6.5`.
     */
    public function test_a_number_is_never_linked_through_a_longer_one(): void
    {
        $rule = $this->rule('7.1', ['6.5']);

        self::assertStringNotContainsString('<a', $this->extension->render('(voir 6.5.6.)', $rule));
        self::assertStringNotContainsString('<a', $this->extension->render('(voir 6.5.6A)', $rule));
        self::assertStringNotContainsString('<a', $this->extension->render('(voir 16.5)', $rule));
    }

    public function test_a_letter_suffixed_number_is_taken_whole(): void
    {
        $rendered = $this->extension->render('See 103.2 and 103.2.a.', $this->rule('107', ['103.2.a']));

        self::assertSame('See 103.2 and <a class="rb-rule__xref" href="/rules/103.2.a">103.2.a</a>.', $rendered);
    }

    /**
     * The first pass links `rule 103.2` — the word and the number; the second must find neither the
     * number inside that link nor the one in its `href`.
     */
    public function test_it_never_links_inside_a_link_or_an_attribute(): void
    {
        $rendered = $this->extension->render('See rule 103.2.', $this->rule('107', ['103.2']));

        self::assertSame('See <a class="rb-rule__xref" href="/rules/103.2">rule 103.2</a>.', $rendered);
    }

    /**
     * The escaping writes `&#039;` for an apostrophe: three digits the second pass must not see.
     */
    public function test_an_entity_the_escaping_wrote_is_not_a_number(): void
    {
        self::assertSame(
            'l&#039;un et l&#039;autre',
            $this->extension->render("l'un et l'autre", $this->rule('1.1', ['039'])),
        );
    }

    public function test_a_decimal_or_a_version_nobody_resolved_stays_text(): void
    {
        self::assertSame(
            'Version 1.2.1, ratio 1.5 (voir 9.9.)',
            $this->extension->render('Version 1.2.1, ratio 1.5 (voir 9.9.)', $this->rule('1.1', ['6.5.6'])),
        );
    }

    public function test_a_number_inside_emphasis_is_linked_and_the_emphasis_kept(): void
    {
        self::assertSame(
            '<strong>Voir <a class="rb-rule__xref" href="/rules/6.5.3.1">6.5.3.1</a></strong>.',
            $this->extension->render('**Voir 6.5.3.1**.', $this->rule('1.1', ['6.5.3.1'])),
        );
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
