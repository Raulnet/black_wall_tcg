<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use PHPUnit\Framework\TestCase;

/**
 * The vocabulary of the requests and of their answers: what the spec proposed, what the rulebook adds, and the rule
 * that a declining answer names what it declines — never « passer », never « ok ».
 */
final class ActionVocabularyTest extends TestCase
{
    /** Words that say nothing of what is given up, in either language — as a whole word, case-insensitive. */
    private const array NEUTRAL_WORDS = [
        'pass', 'passer', 'ok', 'okay', 'skip', 'done', 'next', 'continue', 'continuer', 'valider', 'confirm',
        'confirmer', 'suivant', 'terminé', 'fini',
    ];

    public function test_the_request_kinds_are_the_spec_s_without_none_and_with_first_or_second(): void
    {
        $expected = ['mulligan', 'first_or_second', 'main', 'attack_target', 'block', 'counter', 'trigger',
            'discard_character', 'pay', 'target', 'order', 'choice'];
        self::assertSame(RequestKind::cases(), array_map(RequestKind::from(...), $expected));
    }

    /** `none` is served by a projection to the seat that is not asked; the state never holds it. */
    public function test_none_is_no_request_kind(): void
    {
        $this->expectException(\ValueError::class);
        RequestKind::from('none');
    }

    public function test_no_value_nor_label_is_a_neutral_word(): void
    {
        $pattern = '/\b(' . implode('|', self::NEUTRAL_WORDS) . ')\b/iu';
        foreach (ActionKind::cases() as $kind) {
            foreach (explode('_', $kind->value) as $word) {
                self::assertNotContains($word, self::NEUTRAL_WORDS, $kind->name);
            }
            self::assertDoesNotMatchRegularExpression($pattern, $kind->label(), $kind->name);
        }
    }

    public function test_every_request_has_an_answer_and_its_labels_are_distinct(): void
    {
        foreach (RequestKind::cases() as $request) {
            $labels = array_map(
                static fn (ActionKind $kind): string => $kind->label(),
                array_values(array_filter(
                    ActionKind::cases(),
                    static fn (ActionKind $kind): bool => $kind->request() === $request,
                )),
            );
            self::assertNotEmpty($labels, $request->value);
            self::assertSame(array_unique($labels), $labels, $request->value);
        }
    }

    /** A declining answer starts with a negation or names the gesture made instead — the spec's three examples. */
    public function test_a_declining_answer_names_what_it_declines(): void
    {
        self::assertSame('Ne pas bloquer', ActionKind::NoBlock->label());
        self::assertSame('Ne pas contrer', ActionKind::NoCounter->label());
        self::assertSame('Ajouter à ma main', ActionKind::AddToHand->label());
        foreach (ActionKind::cases() as $kind) {
            if ($kind->declines()) {
                self::assertMatchesRegularExpression('/^(Ne |Garder |Ajouter |Fin de )/u', $kind->label(), $kind->name);
            }
        }
    }

    /** The two decisions of the Setup that the spec's §10.5 lists: first or second, then keep or redraw. */
    public function test_the_setup_decisions_have_their_two_answers(): void
    {
        self::assertSame(RequestKind::FirstOrSecond, ActionKind::PlayFirst->request());
        self::assertSame(RequestKind::FirstOrSecond, ActionKind::PlaySecond->request());
        self::assertSame(RequestKind::Mulligan, ActionKind::KeepHand->request());
        self::assertSame(RequestKind::Mulligan, ActionKind::RedrawHand->request());
    }
}
