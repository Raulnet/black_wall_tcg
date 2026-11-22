<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentReading;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.12 — on REAL cards of the lists: a count of different card names (ADR 0258, `Count.distinct: card_name`,
 * 2.1) and a clause in two parts under one « if » (ADR 0259, 4.10.1, 4.10.2).
 */
final class NamesAndClauseTest extends TestCase
{
    private const string LUFFY_LIST = 'demonstration-luffy-vert-bleu';
    private const string ACE_LIST = 'demonstration-ace-rouge';
    private const string LUFFY = 'OP16-034';      // Monkey.D.Luffy, power « - »
    private const string OTHER_LUFFY = 'OP16-052'; // Monkey.D.Luffy, another number
    private const string ARLONG = 'OP16-023';
    private const string BUNKOV = 'OP16-025';
    private const string CROCODILE = 'OP16-045';
    private const string KING = 'EB04-031';

    /**
     * OP16-034 « [DON!! x1] [Your Turn] This Character gains +1000 power for each of your Characters with a different
     * card name. » — its power printed « - » is 0 (ADR 0253), +1000 for the DON!! given in its turn (6.5.5.2), and
     * +1000 per NAME among its player's Characters, itself included (ADR 0258).
     *
     * @return iterable<string, array{0: list<string>, 1: int}>
     */
    public static function fields(): iterable
    {
        yield 'alone: its own name' => [[], 2000];
        yield 'three Characters of three names' => [[self::ARLONG, self::BUNKOV, self::CROCODILE], 5000];
        yield 'three Characters of one name' => [[self::ARLONG, self::ARLONG, self::ARLONG], 3000];
        yield 'a second copy of itself' => [[self::LUFFY], 2000];
        yield 'another card of its name' => [[self::OTHER_LUFFY], 2000];
    }

    /** @param list<string> $others */
    #[DataProvider('fields')]
    public function test_a_count_of_different_card_names(array $others, int $power): void
    {
        $game = ResolveGames::atTurnFive(self::LUFFY_LIST, self::ACE_LIST);
        [$game, $luffy] = FieldGames::place($game, 0, self::LUFFY);
        foreach ($others as $number) {
            [$game] = FieldGames::place($game, 0, $number);
        }
        [$game] = FieldGames::give($game, 0, $luffy);

        self::assertSame($power, self::power($game, 0, $luffy));
    }

    /** Without its DON!! x1, or out of its turn (its DON!! given count only in its owner's turn too): nothing. */
    public function test_names_are_not_counted_without_its_don_or_out_of_its_turn(): void
    {
        $game = ResolveGames::atTurnFive(self::LUFFY_LIST, self::ACE_LIST);
        [$game, $luffy] = FieldGames::place($game, 0, self::LUFFY);
        [$game] = FieldGames::place($game, 0, self::ARLONG);
        self::assertSame(0, self::power($game, 0, $luffy), 'no DON!! given: [DON!! x1] fails');

        $game = ResolveGames::atTurnFive(self::ACE_LIST, self::LUFFY_LIST);
        [$game, $luffy] = FieldGames::place($game, 1, self::LUFFY);
        [$game] = FieldGames::place($game, 1, self::ARLONG);
        [$game] = FieldGames::give($game, 1, $luffy);
        self::assertSame(0, self::power($game, 1, $luffy), 'seat 0\'s turn: [Your Turn] fails');
    }

    /**
     * A name given by a text (2.1.3, `treat_name_as`) is not read: no card of the lists carries one, and a counted card
     * that does — OP01-121 « Also treat this card's name as [Kouzuki Oden] » — throws rather than counting silently.
     */
    public function test_a_name_given_by_a_text_is_not_counted_silently(): void
    {
        $game = ResolveGames::atTurnFive(self::LUFFY_LIST, self::ACE_LIST);
        [$game, $luffy] = FieldGames::place($game, 0, self::LUFFY);
        [$game] = FieldGames::place($game, 0, 'OP01-121');
        [$game] = FieldGames::give($game, 0, $luffy);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('2.1.3');
        self::power($game, 0, $luffy);
    }

    /** The permanent is read — the reading the registry asks (`Coverage/EffectReading`): its Count is counted. */
    public function test_the_permanent_is_read(): void
    {
        $effect = (new ArtefactFiles())->effects(self::LUFFY)[0];
        self::assertSame('t0', $effect->id());
        $read = PermanentReading::of($effect);
        self::assertNotNull($read);
        self::assertSame('t0.i0.count', $read[0]['count'] ?? null);
    }

    /**
     * EB04-031 King « [Activate: Main] [Once Per Turn] If your Leader has the {Animal Kingdom Pirates} type and you
     * have no other [King] Characters, add up to 1 DON!! card from your DON!! deck and set it as active, and add up to
     * 1 additional DON!! card and rest it. » — the condition held (Kaido's Leader, King alone): offered; one DON!!
     * added and set as active, then one added and rested.
     */
    public function test_king_condition_held_adds_one_active_and_one_rested(): void
    {
        [$game, $king] = self::king();
        $active = count($game->state->seat(0)->donsIn(DonState::Active));
        $rested = count($game->state->seat(0)->donsIn(DonState::Rested));

        $done = self::takeAll(ResolveGames::answer($game, 'activate_effect:' . $king . '=1'));

        $side = $done->state->seat(0);
        self::assertCount($active + 1, $side->donsIn(DonState::Active), 'added and set as active');
        self::assertCount($rested + 1, $side->donsIn(DonState::Rested), 'the additional one, rested');
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
        self::assertSame([], GameStateInvariants::violations($done->state));
    }

    /**
     * A second King on the field: the head « si » fails — the effect is offered, said idle (ADR 0309); activated, no
     * DON!! is added, and nothing of the clause in two parts happens.
     */
    public function test_king_with_another_king_adds_nothing(): void
    {
        [$game, $king] = self::king();
        [$game] = FieldGames::place($game, 0, self::KING);
        $dons = $game->state->seat(0)->dons;

        self::assertContains('activate_effect:' . $king . '=1', ResolveGames::idle($game), 'offered, idle');
        $done = ResolveGames::answer($game, 'activate_effect:' . $king . '=1');

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame($dons, $done->state->seat(0)->dons, 'no DON!! added');
    }

    /** « Up to 1 » refused twice: nothing added; refused then taken: one DON!! added, rested. */
    public function test_king_up_to_one_refused(): void
    {
        [$game, $king] = self::king();
        $side = $game->state->seat(0);
        [$active, $rested] = [count($side->donsIn(DonState::Active)), count($side->donsIn(DonState::Rested))];
        $asked = ResolveGames::answer($game, 'activate_effect:' . $king . '=1');
        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertContains('choose_nothing', ResolveGames::ids($asked));

        $second = ResolveGames::answer($asked, 'choose_nothing');
        self::assertSame(RequestKind::Target, $second->state->pending?->kind, 'the additional DON!! is asked');
        $none = ResolveGames::answer($second, 'choose_nothing');
        self::assertCount($active, $none->state->seat(0)->donsIn(DonState::Active));
        self::assertCount($rested, $none->state->seat(0)->donsIn(DonState::Rested));

        $one = self::takeAll($second);
        self::assertCount($active, $one->state->seat(0)->donsIn(DonState::Active));
        self::assertCount($rested + 1, $one->state->seat(0)->donsIn(DonState::Rested));
    }

    /**
     * The reach of a « si » read on the LINKS (ADR 0259, 4.10.1, 4.10.2): instructions linked by `and` are the clause
     * of the « si »; `then` starts the next clause, which 4.10.2 blocks too. EB04-031 `t1` (`and`, `and`, `and`: one
     * clause) and OP06-115 `g0` (« If …, you may add … Then, trash 1 card from your hand. »: two) have no gap; the same
     * OP06-115 with a second « Then » clause that designates on its own is the question the rulebook leaves open.
     */
    public function test_the_reach_of_an_if_is_counted_in_clauses(): void
    {
        $texts = new ArtefactFiles();
        $check = new EffectCheck(FieldGames::readers()->conditions, new EffectActivation($texts));
        self::assertNull($check->gap($texts->effects(self::KING)[1]));
        $trigger = $texts->effects('OP06-115')[1];
        self::assertSame('g0', $trigger->id());
        self::assertNull($check->gap($trigger));

        $data = $trigger->node->data;
        $third = $data['instructions'][1];
        $third['id'] = 'g0.i2';
        $third['target']['id'] = 'g0.i2.target';
        $data['instructions'][] = $third;
        $beyond = new CompiledEffect('OP06-115', CompiledEffect::TRIGGER, new Node($data));
        self::assertSame(
            'portée d\'un « si » au-delà de la clause suivante (4.10.2)',
            $check->gap($beyond)?->missing,
            'a third clause, which no anaphora ties to a blocked one',
        );
    }

    /** @return array{0: LiveGame, 1: string} seat 0 (Kaido's list) at turn 5, King on its field */
    private static function king(): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);

        return FieldGames::place($game, 0, self::KING);
    }

    /** Every `target` request of the effect answered by its first choice that takes something. */
    private static function takeAll(LiveGame $game): LiveGame
    {
        while (RequestKind::Target === $game->state->pending?->kind) {
            $taking = array_values(array_filter(
                ResolveGames::ids($game),
                static fn (string $id): bool => 'choose_nothing' !== $id,
            ));
            $game = ResolveGames::answer($game, $taking[0]);
        }

        return $game;
    }

    private static function power(LiveGame $game, int $seat, string $id): ?int
    {
        $card = $game->state->seat($seat)->cardsById()[$id];

        return FieldGames::readers()->power->of($game->state, $seat, $card);
    }
}
