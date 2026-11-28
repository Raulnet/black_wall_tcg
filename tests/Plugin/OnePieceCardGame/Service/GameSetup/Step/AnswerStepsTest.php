<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.23 — the answer to an effect that asks (`AnswerSteps`, `AnswerLines`), on the RANKS of the seventy
 * games of `make onepiece-draft-measure` as a session writes them (`DraftRanks`):
 *
 * - every `respond_to_effect` whose rank changes nothing but the resolution is said in full — `choose` for the cards it
 *   designates, nothing for a refusal or an option, then its `effect` moves —, any other stays `partial`;
 * - each answer writes its line in English and in French; a card chosen from a secret zone is its place to the seat
 *   that does not see it;
 * - `order_effects`, which none of the seventy games plays, on the arranged End phase of `EffectStepsTest`.
 */
final class AnswerStepsTest extends TestCase
{
    private const array NAMES = ['Player 1', 'Player 2'];
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /** The line of each answer, its card named `X` — English then French. */
    private const array TEXTS = [
        'effect.choose' => ['Player 1 choose X', 'Player 1 choisit X'],
        'effect.choose_count' => ['Player 1 choose %d cards', 'Player 1 choisit %d cartes'],
        'effect.choose_nothing' => ['Player 1 choose nothing', 'Player 1 ne choisit rien'],
        'effect.decline' => ['Player 1 decline the effect of X', 'Player 1 refuse l\'effet de X'],
        'effect.option' => ['Player 1 choose option %d', 'Player 1 choisit l\'option %d'],
    ];

    /** @var array{answers: list<list<mixed>>, ranks: int, partial: int}|null the census, read once */
    private static ?array $census = null;

    private static ?CurrentPower $power = null;

    /** The census holds states of seventy games: released once the class is done, the suite runs in one process. */
    public static function tearDownAfterClass(): void
    {
        self::$census = null;
    }

    public function test_an_answer_that_changes_only_the_resolution_is_said_in_full_by_what_it_chose(): void
    {
        $said = 0;
        foreach (self::census()['answers'] as [$before, $after, $fact, $moves]) {
            self::assertSame(!self::alone($before, $after), $moves->partial, self::at($fact));
            if ($moves->partial) {
                continue;
            }
            ++$said;
            $served = $moves->served(new StepNames(null));
            $chooses = RequestKind::Target === $before->pending?->kind && [] !== $fact->cards;
            $cards = array_map(static fn (string $card): array => ['card' => $card], $fact->cards);
            $expected = $chooses ? [['kind' => 'choose', 'seat' => $fact->seat, 'cards' => $cards,
                ...self::top($fact)]] : [];
            $others = array_values(array_filter($served, static fn (array $move): bool => !in_array(
                $move['kind'],
                ['effect', 'mark', 'rest', 'ready', 'power', 'cost'], // what an effect posed: E5/4.21
                true,
            )));
            self::assertSame($expected, $others, self::at($fact));
        }
        self::assertGreaterThan(1000, $said);
    }

    public function test_each_answer_writes_its_line_in_both_languages(): void
    {
        $keys = [];
        foreach (self::census()['answers'] as [$before, $after, $fact, $moves]) {
            $lines = RankLines::of(1, $before, $moves, $fact, self::NAMES, $after);
            $line = $lines[0];
            if ($moves->partial) {
                self::assertSame([$fact->kind, null], [$line->key, $line->params['cardname'] ?? null]);
                continue;
            }
            $keys[$line->key] = true;
            if (!isset(self::TEXTS[$line->key])) {
                self::assertContains($fact->option, ['apply', null], self::at($fact)); // no template: the admission
                continue;
            }
            $count = $line->params['count'] ?? null;
            $texts = 'effect.choose_count' === $line->key && 1 === $count
                ? ['Player 1 choose 1 card', 'Player 1 choisit 1 carte'] : self::TEXTS[$line->key];
            self::assertSame(
                array_map(static fn (string $text): string => sprintf($text, $count), $texts),
                self::texts(self::first($line, $fact)),
            );
        }
        ksort($keys);
        self::assertSame(['effect.choose', 'effect.choose_count', 'effect.choose_nothing', 'effect.decline',
            'effect.option', 'respond_to_effect'], array_keys($keys));
    }

    public function test_a_card_chosen_from_a_secret_zone_is_its_place_to_the_seat_that_does_not_see_it(): void
    {
        foreach (self::census()['answers'] as [$before, $after, $fact, $moves]) {
            $other = 1 - $fact->seat;
            $hidden = OnePieceHiddenCards::for($before, $other);
            $secret = array_values(array_filter($fact->cards, $hidden->hides(...)));
            if ($moves->partial || [] === $secret) {
                continue;
            }
            $mine = $moves->served(new StepNames($fact->seat));
            $theirs = $moves->served(new StepNames($other));
            self::assertSame($fact->cards, array_column($mine[0]['cards'], 'card'));
            self::assertSame([], array_filter(array_column($mine[0]['cards'], 'hidden')));
            self::assertSame(
                array_map(static fn (string $card): array => $hidden->hides($card)
                ? ['card' => $hidden->name($card), 'hidden' => true] : ['card' => $card], $fact->cards),
                $theirs[0]['cards'],
            );
            self::assertSame($moves->served(new StepNames($other)), $theirs, 'pure');

            return;
        }
        self::fail('No card chosen from a secret zone.');
    }

    /**
     * 8.6.1.1 — the two `[End of Your Turn]` of `EffectStepsTest`: the answer `order_effects` is said in full by no
     * move, and the imposed rank after it serves the effect chosen first.
     */
    public function test_an_order_chosen_serves_no_move_and_its_effect_is_served_where_it_is_taken(): void
    {
        $board = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $first] = FieldGames::place($board, 0, 'OP02-049');
        [$game] = FieldGames::place($game, 0, 'EB01-022');
        $game = PlayGames::answer($game, 'end_main_phase');
        for ($answers = 0; 0 === $game->state->activeSeat; ++$answers) {
            self::assertLessThan(20, $answers);
            $ids = PlayGames::ids($game);
            $order = 'resolve_first:' . $first . '=0';
            $game = PlayGames::answer($game, in_array($order, $ids, true) ? $order : $ids[0]);
        }
        $ranks = iterator_to_array(DraftRanks::of($game->log), false);
        foreach ($ranks as $index => [$before, $after, $fact]) {
            if ('order_effects' !== $fact?->kind) {
                continue;
            }
            $moves = StepMoves::of($before, $after, $fact, self::power());
            self::assertFalse($moves->partial);
            self::assertSame([], $moves->served(new StepNames(null)));
            [$was, $is] = $ranks[$index + 1];
            $next = array_values(array_filter(
                StepMoves::of($was, $is, null, self::power())->served(new StepNames(null)),
                static fn (array $move): bool => 'effect' === $move['kind'],
            ));
            self::assertSame([$first, 'end_of_your_turn'], [$next[0]['card'], $next[0]['window']]);

            return;
        }
        self::fail('No order chosen.');
    }

    /** The measure of the fiche, written only when asked (`ONEPIECE_ANSWER_MEASURE=1`): the ranks still `partial`. */
    public function test_the_seventy_games_are_measured(): void
    {
        $census = self::census();
        if ('1' === getenv('ONEPIECE_ANSWER_MEASURE')) {
            $path = dirname(__DIR__, 6) . '/var/onepiece/answer-measure.json';
            $measure = ['ranks' => $census['ranks'], 'partial' => $census['partial']];
            file_put_contents($path, json_encode($measure) . "\n");
        }
        self::assertGreaterThan(0, $census['ranks']);
    }

    /**
     * @return array{answers: list<list<mixed>>, ranks: int, partial: int} every rank of an answer to an effect: before,
     *     after, fact, moves; and the count of all ranks and of the `partial` ones
     */
    private static function census(): array
    {
        if (null !== self::$census) {
            return self::$census;
        }
        [$answers, $ranks, $partial] = [[], 0, 0];
        foreach (DraftRanks::all() as [, , $before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, self::power());
            [$ranks, $partial] = [$ranks + 1, $partial + ($moves->partial ? 1 : 0)];
            if (in_array($fact?->kind, ['respond_to_effect', 'order_effects'], true)) {
                $answers[] = [$before, $after, $fact, $moves];
            }
        }

        return self::$census = ['answers' => $answers, 'ranks' => $ranks, 'partial' => $partial];
    }

    /** The rank changes nothing but the resolution and the request, no replacement around it — read independently. */
    private static function alone(GameState $before, GameState $after): bool
    {
        $keys = ['resolution' => true, 'pending' => true, 'policyPicks' => true, 'effects' => true];
        $replacing = null !== $before->resolution->knockOut || null !== $after->resolution->knockOut
            || 'asked' === $before->battle?->replacement;
        $kept = $before->effects->toArray();
        $posed = $kept === array_slice($after->effects->toArray(), 0, count($kept)); // E5/4.21: effects posed

        return !$replacing && [] === $after->resolution->revealed && $posed
            && self::still(array_diff_key($before->toArray(), $keys))
            === self::still(array_diff_key($after->toArray(), $keys));
    }

    /**
     * E5/4.21 — `$state` without the side of the cards of the field, which `rest` and `ready` say.
     *
     * @param array<string, mixed> $state
     *
     * @return array<string, mixed>
     */
    private static function still(array $state): array
    {
        foreach ($state['seats'] as $index => $seat) {
            foreach (['leader', 'character', 'stage'] as $zone) {
                foreach ($seat['zones'][$zone] as $at => $card) {
                    unset($state['seats'][$index]['zones'][$zone][$at]['state']);
                }
            }
        }

        return $state;
    }

    /** @return array<string, int> */
    private static function top(StepFact $fact): array
    {
        return 1 === preg_match('/^top(\d+)$/', (string) $fact->option, $match) ? ['top' => (int) $match[1]] : [];
    }

    /** The line, its subject the first seat's: what `TEXTS` writes. */
    private static function first(JournalEntry $line, StepFact $fact): JournalEntry
    {
        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            'subject' => self::NAMES[0],
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
        ]);
    }

    /** @return list<string> the line in English then in French */
    private static function texts(JournalEntry $line): array
    {
        return array_map(static function (string $locale) use ($line): string {
            $translator = new Translator($locale);
            $translator->addLoader('yaml', new YamlFileLoader());
            foreach (['en', 'fr'] as $one) {
                $translator->addResource('yaml', sprintf(self::POOL, $one), $one, JournalText::DOMAIN . '+intl-icu');
            }

            return (string) (new JournalText($translator))->text($line);
        }, ['en', 'fr']);
    }

    private static function at(StepFact $fact): string
    {
        $cards = implode(',', $fact->cards);

        return sprintf('%s seat %d %s [%s]', $fact->kind, $fact->seat, $fact->option ?? '-', $cards);
    }

    private static function power(): CurrentPower
    {
        return self::$power ??= Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
    }
}
