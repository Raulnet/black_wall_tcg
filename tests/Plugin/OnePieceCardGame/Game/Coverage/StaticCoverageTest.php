<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\CardState;
use App\Plugin\OnePieceCardGame\Game\Coverage\EffectReading;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 4.2 — the engine's ledger read without a game, on the artefacts: a window the engine never opens, a keyword
 * carried alone, a replacement, two effects of one card opening together, a text the compiler did not read — each
 * by the executor's own readers, each with its cause.
 */
final class StaticCoverageTest extends TestCase
{
    public function test_a_card_whose_effects_are_all_read_is_whole(): void
    {
        $card = self::coverage()->card('EB04-058'); // [Blocker] carried alone, and an [On Play]

        self::assertSame(CardState::Whole, $card->state());
        self::assertSame([], $card->remainders);
    }

    public function test_a_window_the_engine_never_opens_is_an_engine_gap(): void
    {
        $card = self::coverage()->card('EB04-053'); // its t1 opens [On Block]

        self::assertSame(CardState::Partial, $card->state());
        self::assertSame('t1', $card->remainders[0]->effect);
        self::assertSame(EffectOutcome::CAUSE_ENGINE, $card->remainders[0]->cause);
        self::assertSame('fenêtre `on_block` que le moteur n\'ouvre pas', $card->remainders[0]->missing);
    }

    public function test_a_text_not_read_is_the_compilers_gap_with_its_text(): void
    {
        $card = self::coverage()->card('OP12-081');
        $unread = array_values(array_filter(
            $card->remainders,
            static fn ($remainder): bool => EffectOutcome::CAUSE_AST === $remainder->cause,
        ));

        self::assertSame(CardState::Partial, $card->state(), 'its t0 is read since fiche 3.6.7');
        self::assertSame(['t1'], array_map(static fn ($remainder): string => $remainder->effect, $card->remainders));
        self::assertNotSame([], $unread);
        self::assertNotNull($unread[0]->text);
    }

    /**
     * Fiche 3.6.5 — a replacement of a K.O. is executable when `KoGuards` reads it and `KoReplacements` applies its
     * action: OP17-015's « … you may K.O. this Character instead » is; OP17-095's « … place 3 cards from your trash at
     * the bottom of your deck in any order instead » is not, named.
     */
    public function test_a_replacement_of_a_ko_is_executable_when_its_action_is_applied(): void
    {
        $missing = array_map(
            static fn ($remainder): string => $remainder->effect . ' ' . $remainder->missing,
            self::coverage()->card('OP17-095')->remainders,
        );

        $marco = array_map(static fn ($remainder): string => $remainder->effect, self::coverage()->card('OP17-015')
            ->remainders);
        self::assertNotContains('t0', $marco);
        self::assertContains('t1 remplacement `would leave` : action `place` de 3 cartes de la Défausse dans l\'ordre '
            . 'choisi, le choix des cartes puis de leur ordre n\'est pas écrit (8.4.4.1, 3.1.7)', $missing);
    }

    public function test_two_effects_of_one_card_opening_together_are_skipped_for_the_order(): void
    {
        $texts = new ArtefactFiles();
        $effect = $texts->effects('EB04-018')[0];
        $twin = new CompiledEffect($effect->number, $effect->section, new Node(['id' => 't9'] + $effect->node->data));
        $check = new EffectCheck(Readers::of(new TrackedCorpus(), $texts)->conditions, new EffectActivation($texts));
        $reading = new EffectReading($check);

        self::assertNull($reading->gap($effect, OnePieceCardCategory::Character, [$effect]));
        $gap = $reading->gap($effect, OnePieceCardCategory::Character, [$effect, $twin]);
        self::assertSame(PlayEffects::ORDER, $gap?->missing);
        self::assertSame(
            'fenêtre `on_play` d\'une carte `leader` que le moteur n\'ouvre pas',
            $reading->gap($effect, OnePieceCardCategory::Leader, [$effect])?->missing,
        );
    }

    public function test_the_state_vocabulary_is_closed(): void
    {
        self::assertSame(CardState::NoEffect, CardState::of(0, 0));
        self::assertSame(CardState::Whole, CardState::of(2, 2));
        self::assertSame(CardState::Partial, CardState::of(2, 1));
        self::assertSame(CardState::NotExecuted, CardState::of(2, 0));
    }

    private static function coverage(): StaticCoverage
    {
        return StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
    }
}
