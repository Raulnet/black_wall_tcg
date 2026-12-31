<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkPlaybookHandCommand;
use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\BookReader;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * `cyberpunk:playbook:hand` on a book of files alone (cyberpunk E18/4.1), that of the example of the opening hand
 * (`document/playbook/README.md#exemple-main`), in a temporary directory.
 */
final class CyberpunkPlaybookHandCommandTest extends KernelTestCase
{
    private const string EXAMPLES = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/playbook/';

    private const string LIST = 'yyr_river';

    private const string RIVER = 'river-ward-detective-on-the-hunt';

    private string $root;

    private CommandTester $tester;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/playbook-hand-'.bin2hex(random_bytes(4));
        $lists = self::getContainer()->get(CyberpunkCampaignLists::class);
        self::assertInstanceOf(CyberpunkCampaignLists::class, $lists);
        $this->tester = new CommandTester(new CyberpunkPlaybookHandCommand(
            new BookReader(new BookFiles($this->root), $lists),
        ));
        $example = self::json('hands-example.json');
        $this->write(
            self::json('playbook-example.json') + ['plans' => $example['plans'], 'hands' => $example['hands']],
        );
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
        parent::tearDown();
    }

    /** The five answers of the example, as the contract has them, with the sample of each card held. */
    public function testTheAnswersOfTheExampleAreGiven(): void
    {
        $hands = array_column(self::json('hands-example.json')['hands']['matchups'], null, 'signature');
        $decisions = [];
        foreach (self::json('hands-example.json')['asked'] as $one) {
            $given = json_decode($this->runs(Command::SUCCESS, $one['hand'], [
                '--opponent' => $one['signature'], '--position' => $one['position'], '--format' => 'json',
            ]), true, 512, \JSON_THROW_ON_ERROR);
            self::assertSame($one['answer'], $given['answer'], $one['case']);
            self::assertSame([$one['board'], $one['faceDown']], [$given['board'], $given['faceDown']]);
            $written = $hands[$one['signature']][$one['position']];
            self::assertSame($written['kept'], $given['sample']['kept']);
            $cards = array_column($written['cards'], null, 'card');
            foreach ($given['sample']['cards'] as $card) {
                self::assertSame($cards[$card['card']]['weight'], $card['weight']);
                self::assertSame($cards[$card['card']]['hands'], $card['hands']);
            }
            self::assertSame(\count($one['hand']), array_sum(array_column($given['sample']['cards'], 'held')));
            $decisions[$one['case']] = $given['answer']['decision'];
        }
        self::assertCount(5, $decisions);
        self::assertEqualsCanonicalizing(['keep', 'mulligan', 'unmeasured'], array_values(array_unique($decisions)));
    }

    public function testAPersonReadsTheThreeAnswers(): void
    {
        $asked = array_column(self::json('hands-example.json')['asked'], null, 'case');
        $kept = $this->reads($asked['ultimate']['hand'], ['--opponent' => 'bbg']);
        self::assertStringContainsString('GARDER : la main vaut 49,40, une repioche 5,21.', $kept);
        self::assertStringContainsString('100 mains gardées, 400 parties, 200 victoires', $kept);
        self::assertStringContainsString('zetatech-faceplate 1 12,50 40 160 92 oui', $kept);
        self::assertStringContainsString('make cyberpunk-playbook-mulligan DECK=yyr_river', $kept);
        self::assertStringContainsString('Les plans ouverts : 5', $kept);
        self::assertStringContainsString(
            'manque : adrenaline-converter ; 8,8 % au tour 1, sa moyenne sur 4 parties',
            $kept,
        );
        self::assertStringContainsString('à retourner : '.self::RIVER, $kept);
        self::assertSame($kept, $this->reads($asked['ultimate']['hand'], ['--opponent' => 'bbg']));

        $changed = $this->reads($asked['to change']['hand'], ['--opponent' => 'bbg']);
        self::assertStringContainsString('CHANGER : la main vaut −37,74, une repioche 5,21.', $changed);
        self::assertStringContainsString('bootleg-black-sapphire-show 2 −12,50', $changed);
        self::assertStringContainsString('Un second exemplaire ne compte pas', $changed);

        $unmeasured = $this->reads($asked['ultimate']['hand'], ['--opponent' => 'rrg']);
        self::assertStringContainsString(
            'NON MESURÉ : la main vaut 60,42, une repioche —. Sans poids : sketchy-ripper.',
            $unmeasured,
        );
        self::assertStringContainsString('aucune campagne n\'a relevé le parcours à cette position', $unmeasured);
    }

    public function testWithoutAnOpponentItAnswersFromTheGeneralistAndSaysSo(): void
    {
        $hand = self::json('hands-example.json')['asked'][0]['hand'];
        $given = $this->reads($hand, []);
        self::assertStringContainsString('Aucun adversaire nommé : la réponse vient du plan généraliste', $given);
        // In first, the example has nothing written, for anybody.
        $nothing = $this->reads($hand, ['--position' => 'first']);
        self::assertStringContainsString('NON MESURÉ', $nothing);
        self::assertStringContainsString('Aucune main gardée n\'a été relevée ici', $nothing);
        self::assertStringContainsString('Main fonctionnelle : inconnue', $nothing);
    }

    /** The board takes a Legend away or turns it up, and nothing else. */
    public function testTheBoardOnlyMovesLegends(): void
    {
        $hand = self::json('hands-example.json')['asked'][0]['hand'];
        $up = $this->reads($hand, ['--opponent' => 'bbg', '--face-up' => self::RIVER]);
        self::assertStringContainsString('face visible : '.self::RIVER, $up);
        self::assertStringNotContainsString('à retourner', $up);
        // Without River Ward, only the plan of rank 4 is still opened.
        $gone = $this->reads($hand, ['--opponent' => 'bbg', '--board' => '']);
        self::assertStringContainsString('Board : aucune Legend', $gone);
        self::assertStringContainsString('Les plans ouverts : 1 ', $gone);

        $refused = $this->runs(Command::FAILURE, $hand, [
            '--position' => 'second', '--board' => 'zetatech-faceplate', '--face-up' => self::RIVER,
        ]);
        self::assertStringContainsString('zetatech-faceplate : sur le board, et n\'est pas une Legend', $refused);
        self::assertStringContainsString(self::RIVER.' : face visible, et n\'est pas sur le board', $refused);
    }

    /**
     * @param list<string>         $hand
     * @param array<string, mixed> $options
     */
    #[DataProvider('refused')]
    public function testWhatItRefusesIsNamed(int $status, array $hand, array $options, string $named): void
    {
        $said = $this->runs($status, $hand, $options + ['--position' => 'second']);
        self::assertStringContainsString($named, (string) preg_replace('/\s+/', ' ', $said));
    }

    /** @return iterable<string, array{int, list<string>, array<string, mixed>, string}> */
    public static function refused(): iterable
    {
        $hand = [
            'cyberpsychosis', 'mandibular-upgrade', 'mantis-blades', 'mantis-blades', 'secondhand-bombus',
            'sketchy-ripper',
        ];
        $five = \array_slice($hand, 0, 5);
        yield 'five cards' => [Command::FAILURE, $five, [], '5 cartes en main au lieu de 6'];
        yield 'an unknown card' => [Command::FAILURE, [...$five, 'nope'], [], 'nope : 1 en main, 0 dans le main deck'];
        yield 'a card of another list' => [
            Command::FAILURE, [...$five, 'kiroshi-optics'], [], 'kiroshi-optics : 1 en main, 0 dans le main deck',
        ];
        yield 'too many copies' => [
            Command::FAILURE, [...\array_slice($hand, 1), 'sketchy-ripper'], [],
            'sketchy-ripper : 2 en main, 1 dans le main deck',
        ];
        yield 'the main deck beside it' => [Command::FAILURE, $five, [], 'Le main deck : 2 6th-street-recruits,'];
        yield 'an opponent the book has not' => [
            Command::FAILURE, $hand, ['--opponent' => 'BBG'], 'adversaire « BBG » : le playbook a joué contre bbg, rrg',
        ];
        yield 'a position' => [Command::INVALID, $hand, ['--position' => 'third'], '--position : first ou second.'];
        yield 'a format' => [Command::INVALID, $hand, ['--format' => 'xml'], '--format : text ou json.'];
        yield 'no such list' => [Command::FAILURE, $hand, ['list' => 'nope'], 'Aucune liste « nope »'];
        yield 'no playbook' => [Command::FAILURE, $hand, ['list' => 'yyr'], 'n\'a pas de playbook'];
    }

    public function testAPlaybookWithoutHandsHasNoAnswer(): void
    {
        $this->write(self::json('playbook-example.json'));
        $hand = self::json('hands-example.json')['asked'][0]['hand'];
        $said = $this->runs(Command::FAILURE, $hand, ['--position' => 'second']);
        self::assertStringContainsString('Seule la seconde passe', (string) preg_replace('/\s+/', ' ', $said));
    }

    /** @param array<string, mixed> $playbook */
    private function write(array $playbook): void
    {
        $files = new Filesystem();
        $files->dumpFile(
            $this->root.'/'.BookFiles::playbook(self::LIST),
            json_encode($playbook, \JSON_THROW_ON_ERROR),
        );
        $files->copy(self::EXAMPLES.'playbook-example-library.json', $this->root.'/'.BookFiles::LIBRARY);
    }

    /**
     * @param list<string>         $hand
     * @param array<string, mixed> $options in second unless they say otherwise
     */
    private function reads(array $hand, array $options): string
    {
        $said = $this->runs(Command::SUCCESS, $hand, $options + ['--position' => 'second']);

        return (string) preg_replace('/\s+/', ' ', $said);
    }

    /**
     * @param list<string>         $hand
     * @param array<string, mixed> $options
     */
    private function runs(int $status, array $hand, array $options): string
    {
        $input = $options + ['list' => self::LIST, 'hand' => $hand];
        self::assertSame($status, $this->tester->execute($input), $this->tester->getDisplay());

        return $this->tester->getDisplay();
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::EXAMPLES.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
