<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.19, first slice — three capabilities on REAL cards and their REAL artefacts: the condition `includes`
 * (`IsConditions#inclut`), `trash` from the top of the deck (`VerbForms#defausser-du-deck`), and a cost paid with a
 * Life card (`Cost/CostPart#la-vie`).
 */
final class SecondLotFirstSliceTest extends TestCase
{
    private const string WHITEBEARD = 'OP02-021'; // [Main] If your Leader's type includes "Whitebeard Pirates", K.O. …
    private const string BLUE = 'OP11-080';       // [On Play] If your Leader's colors include blue, …
    private const string MILL = 'EB03-047';       // [On Play] Trash 3 cards from the top of your deck.
    private const string MAYBE = 'OP03-050';      // [On K.O.] You may trash 1 card from the top of your deck.
    private const string LIFE = 'EB01-056';       // [On Play] You may add 1 card from the top or bottom of your Life …
    private const string TOP = 'OP06-017';        // … add 1 card from the top of your Life cards to your hand: …

    /** « If your Leader's type includes "Whitebeard Pirates" » — Ace's type contains it, Robin's does not (2.4.3.1). */
    public function test_the_type_of_the_leader_includes_the_text(): void
    {
        $readers = FieldGames::readers();
        $condition = self::instructions(self::WHITEBEARD)[0]->node('condition');
        self::assertNotNull($condition);
        self::assertNull($readers->conditions->gap($condition));
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);

        self::assertFalse($readers->conditions->holds($game->state, 0, $condition), 'Straw Hat Crew');
        $ace = self::leader($game, 0, 'OP16-001');
        self::assertTrue($readers->conditions->holds($ace->state, 0, $condition), 'Whitebeard Pirates');
    }

    /** « If your Leader's colors include blue » — the colour filter on the Leader (2.3): green and blue, not yellow. */
    public function test_the_colours_of_the_leader_include_a_colour(): void
    {
        $readers = FieldGames::readers();
        $condition = self::instructions(self::BLUE)[0]->node('condition');
        self::assertNotNull($condition);
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);

        self::assertFalse($readers->conditions->holds($game->state, 0, $condition), 'green and yellow');
        self::assertTrue($readers->conditions->holds(self::leader($game, 0, 'OP16-022')->state, 0, $condition));
    }

    /** EB03-047 — the three top cards of the deck, one at a time on top of the trash: the third ends on top (3.2.3). */
    public function test_trash_the_top_cards_of_the_deck(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::MILL);
        [$a, $b, $c] = array_slice($game->state->seat(0)->zone(ZoneKind::Deck)->ids(), 0, 3);
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->count();

        $done = PlayGames::effectAnswers(ResolveGames::play($game, $card));

        $side = $done->state->seat(0);
        self::assertSame([$c, $b, $a], array_slice($side->zone(ZoneKind::Trash)->ids(), 0, 3));
        self::assertSame($deck - 3, $side->zone(ZoneKind::Deck)->count());
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * EB01-056 — the cost asked (8.3.1.4), then the top or the bottom Life card chosen (« from the top or bottom »):
     * the bottom one goes to the hand, no `[Trigger]` revealed (no damage), and the card is drawn; ONE fact carries it.
     */
    public function test_a_life_card_pays_the_cost(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::LIFE);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();
        $bottom = $life[count($life) - 1];
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $asked = ResolveGames::play($game, $card);
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        $choosing = ResolveGames::answer($asked, 'apply_effect');
        $choices = ['choose_target:' . $life[0], 'choose_target:' . $bottom];
        sort($choices);
        self::assertSame(['choose_nothing', ...$choices, 'decline_cost'], ResolveGames::ids($choosing));
        $done = PlayGames::effectAnswers(ResolveGames::answer($choosing, 'choose_target:' . $bottom));

        $side = $done->state->seat(0);
        self::assertContains($bottom, $side->zone(ZoneKind::Hand)->ids());
        self::assertSame(array_slice($life, 0, -1), $side->zone(ZoneKind::Life)->ids());
        self::assertSame($hand - 1 + 1 + 1, $side->zone(ZoneKind::Hand)->count(), 'played, the Life card, the draw');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** 8.3.1.3 — with no Life card, the cost cannot be paid: the effect is not activated, nothing is asked. */
    public function test_no_life_card_does_not_activate_the_effect(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = ResolveGames::keep($game, 0, 'life', 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::LIFE);

        $done = ResolveGames::play($game, $card);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(['not_activated', '8.3.1.3'], [$done->state->resolution->outcomes[0]->status,
            $done->state->resolution->outcomes[0]->missing]);
    }

    /** Cards of the three forms are executable in full, without a game. */
    public function test_the_forms_are_whole(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());

        foreach ([self::WHITEBEARD, self::BLUE, self::MILL, self::MAYBE, self::LIFE, self::TOP, 'OP01-008'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** @return list<\App\Plugin\OnePieceCardGame\Game\Card\Node> */
    private static function instructions(string $number): array
    {
        return (new ArtefactFiles())->effects($number)[0]->instructions();
    }

    /** `$seat`'s Leader becomes `$number` (the identity stays). */
    private static function leader(LiveGame $game, int $seat, string $number): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $data['zones']['leader'][0]['card'] = $number;

            return $data;
        });
    }
}
