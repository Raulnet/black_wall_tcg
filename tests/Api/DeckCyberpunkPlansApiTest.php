<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Contract\PlaybookInterface;
use App\Core\Deck\Service\PlaybookService;
use App\Plugin\CyberpunkTCG\Command\CyberpunkPlaybookHandCommand;
use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\PlayAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Cyberpunk E18/4.2 — the plans, the answer to a hand and the index of the plays over HTTP, on the TRACKED book. It
 * moves with its campaigns, so what is expected is read from its files, or from the command that answers the same.
 */
final class DeckCyberpunkPlansApiTest extends WebTestCase
{
    use SimulationRoutes;

    private const string API = '/api/cyberpunk_tcg';

    private const string LIST = 'yyr_river';

    private const array HAND = [
        'gorilla-arms', 'zetatech-faceplate', 'mandibular-upgrade', 'offduty-malfini', 'satori-sword-of-saburo',
        'sketchy-ripper',
    ];

    /** @return iterable<string, array{string}> the two lists the second pass has played */
    public static function planned(): iterable
    {
        yield 'yyr_river' => ['yyr_river'];
        yield 'hanako_control_bbg' => ['hanako_control_bbg'];
    }

    #[DataProvider('planned')]
    public function test_the_plans_are_counted_then_served_a_slice_at_a_time(string $list): void
    {
        $path = self::API . "/playbooks/{$list}/plans";
        $plans = self::file(BookFiles::playbook($list))['plans'];
        $head = $this->call(200, 'GET', $path);
        self::assertSame(['deck', 'library', 'named', 'matchups', 'generalist'], array_keys($head));
        self::assertSame(
            array_column($plans['matchups'], 'signature'),
            array_column($head['matchups'], 'signature'),
        );

        $asked = [['', $plans['generalist'], $head['generalist'], null]];
        foreach ($plans['matchups'] as $rank => $matchup) {
            $signature = $matchup['signature'];
            $asked[] = ["&opponent={$signature}", $matchup, $head['matchups'][$rank], $signature];
        }
        foreach ($asked as [$opponent, $written, $counted, $named]) {
            foreach (['first', 'second'] as $position) {
                $at = $this->call(200, 'GET', "{$path}?position={$position}{$opponent}");
                self::assertSame([$named, $position], [$at['opponent'], $at['position']]);
                self::assertSame(\count($written[$position]['plans']), $at['total']);
                self::assertSame($counted[$position], array_intersect_key($at, $counted[$position]));
                self::assertSame([0, 20], [$at['offset'], $at['limit']]);
                self::assertSame(self::ranked($written[$position]['plans'], 0, 20), $at['plans']);
            }
        }
    }

    public function test_a_slice_starts_at_a_rank_and_may_be_past_the_last(): void
    {
        $path = self::API . '/playbooks/yyr_river/plans?position=first';
        $plans = self::file(BookFiles::playbook(self::LIST))['plans']['generalist']['first']['plans'];

        self::assertSame(
            self::ranked($plans, 7, 1),
            $this->call(200, 'GET', $path . '&offset=7&limit=1')['plans'],
        );
        self::assertCount(100, $this->call(200, 'GET', $path . '&limit=100')['plans']);
        $past = $this->call(200, 'GET', $path . '&offset=100000');
        self::assertSame([\count($plans), []], [$past['total'], $past['plans']]);
    }

    /** The same numbers as the command, whatever is asked: no second computation. */
    public function test_a_hand_is_answered_as_the_command_answers_it(): void
    {
        $command = static::getContainer()->get(CyberpunkPlaybookHandCommand::class);
        self::assertInstanceOf(CyberpunkPlaybookHandCommand::class, $command);
        $river = 'river-ward-detective-on-the-hunt';
        foreach ([
            [[], []],
            [['opponent' => 'bbg'], ['--opponent' => 'bbg']],
            [['opponent' => 'bbg', 'board' => ''], ['--opponent' => 'bbg', '--board' => '']],
            [['board' => $river, 'faceUp' => $river], ['--board' => $river, '--face-up' => $river]],
        ] as [$question, $options]) {
            $tester = new CommandTester($command);
            $tester->execute([
                'list' => self::LIST, 'hand' => self::HAND, '--position' => 'first', '--format' => 'json',
            ] + $options);
            self::assertSame(
                json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR),
                $this->hand($question),
            );
        }
    }

    /** Six cards that hold a part only of what the plans ask: what is missing is named, with its chance. */
    public function test_a_partial_hand_says_what_it_misses_and_what_it_may_still_join(): void
    {
        $answer = $this->hand(['opponent' => 'bbg'])['answer'];
        $plans = self::API . '/playbooks/yyr_river/plans?position=first&opponent=' . $answer['plans'];

        $partial = array_values(array_filter($answer['opened'], static fn (array $of): bool => [] !== $of['missing']));
        self::assertNotEmpty($partial);
        $held = [...self::HAND, ...$this->hand([])['board']];
        // Its rank leads to the plan itself.
        $plan = $this->call(200, 'GET', "{$plans}&offset={$partial[0]['plan']}&limit=1")['plans'][0];
        self::assertSame($partial[0]['plan'], $plan['rank']);
        self::assertSame([], array_diff($plan['steps'][0]['pool'], $held));
        self::assertEqualsCanonicalizing(
            array_values(array_unique(array_diff(array_merge(...array_column($plan['steps'], 'pool')), $held))),
            array_column($partial[0]['missing'], 'card'),
        );

        self::assertNotEmpty($answer['beliefs']);
        foreach ($answer['beliefs'] as $belief) {
            self::assertNotSame([], $belief['missing']);
            self::assertSame([], array_intersect($belief['missing'], $held));
            self::assertGreaterThan(0, $belief['chance']);
        }
    }

    /** @param list<string> $lines */
    #[DataProvider('refusedHands')]
    public function test_a_refused_hand_names_each_fault(string $question, array $lines): void
    {
        $error = $this->refuses(422, 'INVALID_QUESTION', '/playbooks/yyr_river/hand?' . $question);
        self::assertStringContainsString('Le main deck : ', $error['message']);
        self::assertStringContainsString('Les Legends : ', $error['message']);
        self::assertCount(\count($lines), $error['violations']);
        foreach ($lines as $rank => $line) {
            self::assertStringContainsString($line, $error['violations'][$rank]['message']);
        }
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function refusedHands(): iterable
    {
        $hand = 'hand=' . implode(',', self::HAND);
        $five = 'hand=' . implode(',', \array_slice(self::HAND, 0, 5));
        yield 'five cards' => ["position=first&{$five}", ['5 cartes en main au lieu de 6']];
        yield 'no hand, no position' => ['opponent=bbg', ['position «  » : first ou second', '0 cartes en main au lieu de 6']];
        yield 'an unknown card' => ["position=first&{$five},nope", ['nope : 1 en main, 0 dans le main deck']];
        yield 'an opponent the book has not' => [
            "position=first&{$hand}&opponent=BBG", ['adversaire « BBG » : le playbook a joué contre bbb, bbg'],
        ];
        yield 'a board that is no Legend' => [
            "position=first&{$hand}&board=mantis-blades&faceUp=nope",
            ['mantis-blades : sur le board', 'nope : face visible'],
        ];
    }

    public function test_a_card_leads_to_its_pools_and_a_pool_to_its_plays(): void
    {
        $index = self::file(BookFiles::INDEX);
        ['card' => $card, 'pools' => $pools] = array_find(
            $index['cards'],
            static fn (array $of): bool => 'zetatech-faceplate' === $of['card'],
        );
        $of = $this->call(200, 'GET', self::API . "/plays?cards={$card}");
        self::assertSame([$index['library'], [$card], []], [$of['library'], $of['cards'], $of['withoutPlay']]);
        $met = [...array_column($of['complete'], 'cards'), ...array_column($of['approached'], 'cards')];
        self::assertEqualsCanonicalizing($pools, $met);

        $approached = $of['approached'][0];
        self::assertSame([...array_diff($approached['cards'], [$card])], $approached['missing']);
        $plays = array_find(
            $index['pools'],
            static fn (array $pool): bool => $approached['cards'] === $pool['cards'],
        )['plays'];
        self::assertSame(\count($plays), $approached['count']);

        $path = self::API . '/plays?cards=' . implode(',', array_reverse($approached['cards']));
        $complete = array_find(
            $this->call(200, 'GET', $path)['complete'],
            static fn (array $pool): bool => $approached['cards'] === $pool['cards'],
        );
        self::assertSame(
            array_map(static fn (array $play): array => ['id' => PlayAddress::of($play)] + $play, $plays),
            $complete['plays'],
        );
        // What it names is an address of the route of a play.
        $id = $complete['plays'][0]['id'];
        self::assertSame($id, $this->call(200, 'GET', self::API . "/plays/{$id}")['play']['id']);
    }

    public function test_a_card_of_no_play_is_named(): void
    {
        $of = $this->call(200, 'GET', self::API . '/plays?cards=nope,sketchy-ripper,sketchy-ripper');
        self::assertSame([['nope', 'sketchy-ripper'], ['nope']], [$of['cards'], $of['withoutPlay']]);
        self::assertNotEmpty($of['approached']);
        $none = $this->call(200, 'GET', self::API . '/plays?cards=nope');
        self::assertSame([['nope'], [], []], [$none['withoutPlay'], $none['complete'], $none['approached']]);
    }

    public function test_what_cannot_be_served_is_named(): void
    {
        $hand = '/hand?position=first&hand=' . implode(',', self::HAND);
        foreach (['/plans', '/plans?position=first', $hand] as $route) {
            $this->refuses(404, 'NOT_IN_PLAYBOOK', "/playbooks/yyr{$route}");
            $this->refuses(404, 'UNKNOWN_LIST', "/playbooks/community/nobody{$route}");
        }
        foreach ([
            '/playbooks/yyr_river/plans?opponent=bbg', '/playbooks/yyr_river/plans?position=third',
            '/playbooks/yyr_river/plans?position=first&opponent=BBG',
            '/playbooks/yyr_river/plans?position=first&opponent[]=bbg',
            '/playbooks/yyr_river/plans?position=first&deck=yyr',
            '/playbooks/yyr_river/plans?position=first&offset=-1',
            '/playbooks/yyr_river/plans?position=first&limit=0',
            '/playbooks/yyr_river/plans?position=first&limit=101',
            "/playbooks/yyr_river{$hand}&turn=2", '/playbooks/yyr_river/hand?position=first&hand[]=nope',
            '/plays', '/plays?cards=', '/plays?cards[]=nope', '/plays?cards=nope&deck=yyr',
        ] as $path) {
            $this->refuses(422, 'INVALID_QUESTION', $path);
        }
    }

    /** « Ce jeu ne sert pas cela » is `null`, which is not a list without plans. */
    public function test_a_book_without_these_parts_says_the_game_does_not_serve_them(): void
    {
        $book = $this->createStub(PlaybookInterface::class);
        $book->method('supports')->willReturn(true);
        foreach (['plans', 'hand', 'plays'] as $part) {
            $book->method($part)->willReturn(null);
        }
        static::getContainer()->set(PlaybookService::class, new PlaybookService([$book]));
        foreach (['/playbooks/yyr_river/plans', '/playbooks/yyr_river/hand', '/plays'] as $path) {
            $this->refuses(404, 'UNSUPPORTED_GAME', $path);
        }
    }

    /** @return array<mixed> the error */
    private function refuses(int $status, string $code, string $path): array
    {
        $error = $this->call($status, 'GET', self::API . $path);
        self::assertSame($code, $error['code'], $path);

        return $error;
    }

    /**
     * @param array<string, string> $options
     *
     * @return array<mixed>
     */
    private function hand(array $options): array
    {
        $question = http_build_query(['position' => 'first', 'hand' => implode(',', self::HAND)] + $options);

        return $this->call(200, 'GET', self::API . '/playbooks/yyr_river/hand?' . $question);
    }

    /**
     * @param list<array<string, mixed>> $plans
     *
     * @return list<array<string, mixed>>
     */
    private static function ranked(array $plans, int $offset, int $limit): array
    {
        $ranked = [];
        foreach (\array_slice($plans, $offset, $limit) as $at => $plan) {
            $ranked[] = ['rank' => $offset + $at] + $plan;
        }

        return $ranked;
    }

    /** @return array<string, mixed> */
    private static function file(string $file): array
    {
        $text = (string) file_get_contents(__DIR__ . '/../../' . $file);

        return json_decode($text, true, 512, \JSON_THROW_ON_ERROR);
    }
}
