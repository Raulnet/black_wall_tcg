<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Tests\Plugin\CyberpunkTCG\Playbook\ShortCampaign;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Cyberpunk E17/4.2 — the book over HTTP. The tracked book moves with its campaigns: each test derives its own from two
 * short ones, the real one of *yyr_river* and the same one declared as played by *yyr*, into a temporary directory the
 * service reads. No game is played, and the engine is never asked.
 *
 * @phpstan-import-type Entry from DiscardedPlays
 */
final class DeckCyberpunkPlaybookApiTest extends WebTestCase
{
    use SimulationRoutes {
        setUp as private connect;
        tearDown as private disconnect;
    }

    private const string API = '/api/cyberpunk_tcg';

    private const string OTHER = 'yyr';

    private const array RIPPER = [
        'cards' => ['sketchy-ripper', 'zetatech-faceplate'],
        'links' => [['from' => 1, 'to' => 0, 'form' => 'equipped']],
    ];

    private string $root;

    protected function setUp(): void
    {
        $this->connect();
        $this->root = sys_get_temp_dir() . '/playbook-api-' . bin2hex(random_bytes(4));
        mkdir(\dirname($this->root . '/' . BookFiles::playbook('x')), 0o777, true);
        mkdir(\dirname($this->root . '/' . BookFiles::LIBRARY), 0o777, true);
        static::getContainer()->set(BookFiles::class, new BookFiles($this->root));
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            (new Filesystem())->remove($this->root);
        }
        $this->disconnect();
    }

    public function test_a_playbook_is_served_whole_but_its_weights_then_one_position_at_a_time(): void
    {
        $playbook = $this->write()[ShortCampaign::STUDIED];

        $head = $this->call(200, 'GET', self::API . '/playbooks/yyr_river');
        self::assertSame(['deck', 'library', 'points', 'matchups', 'discarded'], array_keys($head));
        self::assertSame($playbook['matchups'], $head['matchups']);

        foreach ($playbook['matchups'] as $rank => ['signature' => $signature]) {
            foreach (['first', 'second'] as $position) {
                $path = self::API . "/playbooks/yyr_river?opponent={$signature}&position={$position}";
                $at = $this->call(200, 'GET', $path);
                self::assertSame($head, array_intersect_key($at, $head));
                self::assertSame([$signature, $position], [$at['opponent'], $at['position']]);
                foreach (['plays', 'starts'] as $key) {
                    $served = array_map(static function (array $row): array {
                        unset($row['id']);

                        return $row;
                    }, $at[$key]);
                    self::assertSame(array_map(static fn (array $row): array => [
                        'cards' => $row['cards'],
                        'links' => $row['links'],
                    ] + $row['matchups'][$rank][$position], $playbook[$key]), $served);
                }
            }
        }
    }

    /** The line, a DRIFT and two BREAK of the example of the document. */
    public function test_a_start_says_its_line_and_its_outcomes(): void
    {
        $this->write();
        $starts = $this->call(200, 'GET', self::API . '/playbooks/yyr_river?opponent=bbg&position=first')['starts'];
        $viktor = array_values(array_filter(
            $starts,
            static fn (array $start): bool => ['viktor-vektor-sit-down-and-relax'] === $start['cards'],
        ))[0];

        self::assertSame(['viktor-vektor-sit-down-and-relax', 'adrenaline-converter'], $viktor['line']['cards']);
        self::assertSame(1, $viktor['outcomes']['held']['games']);
        self::assertSame('mantis-blades', $viktor['outcomes']['drifts'][0]['card']);
        self::assertSame(2, $viktor['outcomes']['break']['games']);
    }

    /** The same play, named by the `id` its playbook gives, weighed 16 by one list and 40 by the other. */
    public function test_a_play_is_read_across_the_lists_that_weigh_it_differently(): void
    {
        $books = $this->write();
        $answer = $this->call(200, 'GET', self::API . '/plays/' . $this->id(self::RIPPER));

        self::assertSame(self::RIPPER, array_intersect_key($answer['play'], self::RIPPER));
        self::assertSame('discovered', $answer['play']['lifecycle']['state']);
        $lists = array_column($answer['lists'], null, 'list');
        foreach ([ShortCampaign::STUDIED => 16, self::OTHER => 40] as $list => $value) {
            self::assertSame($books[$list]['deck']['legends'], $lists[$list]['legends']);
            self::assertSame('weighed', $lists[$list]['answer']);
            $rrg = array_column($lists[$list]['matchups'], null, 'signature')['rrg'];
            self::assertSame($value, $rrg['first']['value']['total']);
        }
        self::assertSame(['answer' => 'no_access'], array_diff_key(
            $lists['hanako_control_bbg'],
            $books['hanako_control_bbg']['deck'],
        ));
        self::assertContains('ola_rrg', $answer['withoutPlaybook']);
        self::assertNotContains(self::OTHER, $answer['withoutPlaybook']);
    }

    /** Cyberpunk E18/2.6: beside the weight that carries its sums, on both routes, and nowhere else. */
    public function test_a_weight_that_carries_its_sums_says_what_the_chain_brings_and_costs(): void
    {
        $campaigns = [ShortCampaign::gaining(), ShortCampaign::played(seed: 13)];
        $library = (new PlayLibrary())->of($campaigns, DiscardedPlays::none());
        $this->put(BookFiles::LIBRARY, PlayLibrary::text($library));
        $written = DeckPlaybook::text(ShortCampaign::derive($campaigns, $library));
        $this->put(BookFiles::playbook(ShortCampaign::STUDIED), $written);
        ['row' => $row, 'label' => $label] = ShortCampaign::gained();

        $path = self::API . '/playbooks/yyr_river?opponent=bbg&position=first';
        ['plays' => $plays, 'starts' => $starts] = $this->call(200, 'GET', $path);
        $labelled = array_values(array_filter($plays, static fn (array $play): bool => isset($play['label'])));
        self::assertSame([$row['cards']], array_column($labelled, 'cards'));
        self::assertSame($label, $labelled[0]['label']);
        self::assertSame($row['cardsGained'], $labelled[0]['cardsGained']);
        self::assertSame([], array_column($starts, 'label'));

        $play = $this->call(200, 'GET', self::API . '/plays/' . $labelled[0]['id']);
        self::assertSame($label, $play['lists'][0]['matchups'][0]['first']['label']);
        self::assertArrayNotHasKey('label', $play['lists'][0]['matchups'][0]['second']);
        self::assertStringNotContainsString('"label"', $written);
    }

    /** One campaign wrote the line of a play, the other list has its cards: unwritten, which is not a zero. */
    public function test_a_play_no_campaign_wrote_for_a_list_is_unwritten(): void
    {
        $this->write(without: true);
        $lists = array_column(
            $this->call(200, 'GET', self::API . '/plays/' . $this->id(self::RIPPER))['lists'],
            null,
            'list',
        );

        self::assertSame('weighed', $lists[ShortCampaign::STUDIED]['answer']);
        self::assertSame('unwritten', $lists[self::OTHER]['answer']);
        foreach ($lists[self::OTHER]['matchups'] as $matchup) {
            self::assertSame(['answer' => 'unwritten'], $matchup['first']);
            self::assertSame(['answer' => 'unwritten'], $matchup['second']);
        }
    }

    public function test_a_play_set_aside_says_for_whom(): void
    {
        $this->write();
        $path = self::API . '/plays/' . $this->id(self::RIPPER);

        $this->write(aside: [['lists' => [self::OTHER], 'reason' => 'Trop lent ici.'] + self::RIPPER]);
        $lists = array_column($this->call(200, 'GET', $path)['lists'], null, 'list');
        self::assertSame('weighed', $lists[ShortCampaign::STUDIED]['answer']);
        self::assertSame(
            ['answer' => 'discarded', 'for' => 'list', 'reason' => 'Trop lent ici.'],
            \array_slice($lists[self::OTHER], 3),
        );
        $head = $this->call(200, 'GET', self::API . '/playbooks/yyr');
        self::assertSame([basename($path)], array_column($head['discarded'], 'id'));

        $this->write(aside: [['lists' => 'all', 'reason' => 'Trop lent.'] + self::RIPPER]);
        $answer = $this->call(200, 'GET', $path);
        self::assertSame(['state' => 'discarded', 'reason' => 'Trop lent.'], $answer['play']['lifecycle']);
        foreach ($answer['lists'] as $list) {
            self::assertSame(
                ['answer' => 'discarded', 'for' => 'all', 'reason' => 'Trop lent.'],
                \array_slice($list, 3),
            );
        }
    }

    public function test_what_cannot_be_served_is_named(): void
    {
        // Nothing is written in this directory.
        $this->refuses(404, 'NO_PLAYBOOK', '/playbooks/yyr_river');
        $this->refuses(404, 'NO_BOOK', '/plays/0123456789ab');

        $this->write();
        $this->refuses(404, 'NO_PLAYBOOK', '/playbooks/ola_rrg');
        $this->refuses(404, 'UNKNOWN_LIST', '/playbooks/nobody');
        $this->refuses(404, 'UNKNOWN_LIST', '/playbooks/community/nobody');
        $this->refuses(404, 'UNKNOWN_PLAY', '/plays/0123456789ab');
        foreach ([
            'opponent=bbg', 'position=first', 'opponent=bbg&position=third', 'opponent=ggy&position=first',
            'opponent[]=bbg&position=first', 'opponent=bbg&position=first&deck=yyr',
        ] as $question) {
            $this->refuses(422, 'INVALID_QUESTION', '/playbooks/yyr_river?' . $question);
        }
    }

    public function test_a_playbook_of_another_library_is_refused(): void
    {
        $play = '/plays/' . $this->idOnce();
        $stale = $this->write()[self::OTHER];
        $this->put(BookFiles::playbook(self::OTHER), DeckPlaybook::text(['library' => str_repeat('0', 64)] + $stale));

        $this->refuses(409, 'INCONSISTENT_BOOK', '/playbooks/yyr');
        self::assertStringContainsString('`yyr`', $this->refuses(409, 'INCONSISTENT_BOOK', $play));
        $this->call(200, 'GET', self::API . '/playbooks/yyr_river');

        $this->put(BookFiles::LIBRARY, '<<<<<<< HEAD');
        $this->refuses(409, 'INCONSISTENT_BOOK', '/playbooks/yyr_river');
        unlink($this->root . '/' . BookFiles::LIBRARY);
        $this->refuses(409, 'INCONSISTENT_BOOK', '/playbooks/yyr_river');
    }

    public function test_a_game_without_a_book_and_a_reader_without_an_account(): void
    {
        self::assertSame('UNSUPPORTED_GAME', $this->call(404, 'GET', '/api/riftbound/playbooks/yyr_river')['code']);
        self::assertSame('UNSUPPORTED_GAME', $this->call(404, 'GET', '/api/riftbound/plays/0123456789ab')['code']);
        self::assertSame('UNKNOWN_GAME', $this->call(404, 'GET', '/api/nobody/plays/0123456789ab')['code']);

        $this->client->getCookieJar()->clear();
        $tokens = static::getContainer()->get('security.untracked_token_storage');
        \assert($tokens instanceof TokenStorageInterface);
        $tokens->setToken(null);
        $this->refuses(401, 'UNAUTHENTICATED', '/playbooks/yyr_river');
    }

    /** @return string its message */
    private function refuses(int $status, string $code, string $path): string
    {
        $error = $this->call($status, 'GET', self::API . $path);
        self::assertSame($code, $error['code'], $path);

        return $error['message'];
    }

    /** @param array<string, mixed> $play */
    private function id(array $play): string
    {
        $served = $this->call(200, 'GET', self::API . '/playbooks/yyr_river?opponent=rrg&position=first')['plays'];
        foreach ($served as $row) {
            if ($play === ['cards' => $row['cards'], 'links' => $row['links']]) {
                return $row['id'];
            }
        }
        self::fail('The playbook has not this play.');
    }

    private function idOnce(): string
    {
        $this->write();

        return $this->id(self::RIPPER);
    }

    /**
     * The library and the playbooks of three lists, as `cyberpunk:playbook:derive` writes them.
     *
     * @param list<Entry> $aside   entries of `discarded.json`
     * @param bool        $without *yyr* never wrote the line of {@see RIPPER}
     *
     * @return array<string, array<string, mixed>> the playbooks, by list
     */
    private function write(array $aside = [], bool $without = false): array
    {
        $change = static function (array $synthesis) use ($without): array {
            foreach (['first', 'second'] as $position) {
                foreach ($synthesis['opponents'] as $of => $opponent) {
                    $kept = [];
                    foreach ($opponent[$position]['combos']['deck']['chains']['suites'] as $row) {
                        $ripper = self::RIPPER === ['cards' => $row['cards'], 'links' => $row['links']];
                        if (!$ripper || !$without) {
                            $kept[] = $ripper ? ['value' => ['total' => 40, 'inWins' => 40]] + $row : $row;
                        }
                    }
                    $synthesis['opponents'][$of][$position]['combos']['deck']['chains']['suites'] = $kept;
                }
            }

            return $synthesis;
        };
        $campaigns = [
            ShortCampaign::played(),
            ShortCampaign::played($change, 13, ['deck' => self::OTHER]),
        ];
        $discarded = DiscardedPlays::of($aside);
        $library = (new PlayLibrary())->of($campaigns, $discarded);
        $this->put(BookFiles::LIBRARY, PlayLibrary::text($library));
        $books = [];
        foreach ([ShortCampaign::STUDIED, self::OTHER, 'hanako_control_bbg'] as $list) {
            $books[$list] = ShortCampaign::derive($campaigns, $library, $list, $discarded->forList($list));
            $this->put(BookFiles::playbook($list), DeckPlaybook::text($books[$list]));
        }

        return $books;
    }

    private function put(string $file, string $text): void
    {
        file_put_contents($this->root . '/' . $file, $text);
    }
}
