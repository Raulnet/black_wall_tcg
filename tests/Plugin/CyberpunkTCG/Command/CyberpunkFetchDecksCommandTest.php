<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkFetchDecksCommand;
use App\Plugin\CyberpunkTCG\Command\CyberpunkImportDecksCommand;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListClient;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckClient;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckHarvest;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckText;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkPrintedCards;
use App\Tests\Plugin\CyberpunkTCG\Service\DeckHarvest\CommunityAnswers;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * `cyberpunk:decks:fetch --from`, without network nor database: a deck written as a legal list, found again by its
 * UUID, updated in place, renamed with its slug, never doubled; the refusals reported, their file left; no author.
 */
final class CyberpunkFetchDecksCommandTest extends KernelTestCase
{
    private const string LATER = '2027-01-01T00:00:00.000Z';

    private string $project;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->project = sys_get_temp_dir().'/cyberpunk-fetch-'.bin2hex(random_bytes(6));
        mkdir($this->project.CyberpunkImportDecksCommand::DECKS_DIR, 0o775, true);
        mkdir($this->project.'/answers');
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->project));
        parent::tearDown();
    }

    public function testTheSourceAnswersAsTheyAreGiveOneLegalListAndTwoRefusals(): void
    {
        $tester = $this->execute(['--from' => CommunityAnswers::FOLDER]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertSame(['byy-turbo-placide.txt'], $this->files());
        $text = $this->list('byy-turbo-placide.txt');
        self::assertStringStartsWith(
            "# BYY Turbo Placide\n\n// Deck: ".CommunityAnswers::ID."\n// Updated: 2026-12-23T21:56:12.473Z\n\n"
            ."// Legends (3)\n1 Alt Cunningham: Soulkiller Architect\n",
            $text,
        );
        self::assertStringContainsString("\n// Units (14)\n", $text);
        self::assertStringContainsString("\n// Gears (9)\n", $text);
        self::assertStringContainsString("\n// Programs (17)\n", $text);
        self::assertTrue((new CyberpunkDeckListParser())->parse($text)->isReadable());
        $display = $this->display($tester);
        self::assertStringContainsString('invalide selon la source', $display);
        self::assertStringContainsString('format « sealed »', $display);
        self::assertStringContainsString('1 nouveau(x), 0 mis à jour, 0 inchangé(s), 2 refusé(s)', $display);
        self::assertStringNotContainsStringIgnoringCase('factice', $text.$display);

        $again = $this->execute(['--from' => CommunityAnswers::FOLDER]);

        self::assertStringContainsString('0 nouveau(x), 0 mis à jour, 1 inchangé(s)', $this->display($again));
        self::assertSame($text, $this->list('byy-turbo-placide.txt'));
    }

    public function testADeckIsUpdatedByItsUuidWhateverItsFileIsCalled(): void
    {
        $this->fetch([CommunityAnswers::deck()]);
        $folder = $this->folder();
        rename($folder.'/byy-turbo-placide.txt', $folder.'/renamed-by-hand.txt');

        $display = $this->fetch([CommunityAnswers::deck(['name' => 'BYY v2', 'updated_at' => self::LATER])]);

        self::assertStringContainsString('0 nouveau(x), 1 mis à jour', $display);
        self::assertSame(['byy-turbo-placide.txt'], $this->files(), 'one file for one deck');
        self::assertStringStartsWith('# BYY v2'."\n", $this->list('byy-turbo-placide.txt'));
        self::assertStringContainsString('// Updated: '.self::LATER, $this->list('byy-turbo-placide.txt'));
    }

    public function testAChangedSlugRenamesTheFile(): void
    {
        $this->fetch([CommunityAnswers::deck()]);

        $display = $this->fetch([CommunityAnswers::deck(['slug' => 'byy-final', 'updated_at' => self::LATER])]);

        self::assertSame(['byy-final.txt'], $this->files());
        self::assertStringContainsString('renommé depuis byy-turbo-placide.txt', $display);
    }

    public function testTheSameDateOrAnEarlierOneTouchesNothing(): void
    {
        $this->fetch([CommunityAnswers::deck()]);
        $before = $this->list('byy-turbo-placide.txt');

        foreach (['2026-12-23T21:56:12.473Z', '2026-12-01T00:00:00.000Z'] as $date) {
            $display = $this->fetch([CommunityAnswers::deck(['slug' => 'other', 'updated_at' => $date])]);
            self::assertStringContainsString('1 inchangé(s)', $display);
        }

        self::assertSame(['byy-turbo-placide.txt'], $this->files());
        self::assertSame($before, $this->list('byy-turbo-placide.txt'));
    }

    public function testTwoDecksOfOneSlugAndNameKeepTheirSuffixThroughAnUpdate(): void
    {
        $other = ['id' => CommunityAnswers::OTHER_ID];
        $this->fetch([CommunityAnswers::deck(), CommunityAnswers::deck($other)]);
        $files = ['byy-turbo-placide-11111111.txt', 'byy-turbo-placide.txt'];

        self::assertSame($files, $this->files());
        self::assertStringStartsWith("# BYY Turbo Placide (11111111)\n", $this->list($files[0]));

        $display = $this->fetch([CommunityAnswers::deck([...$other, 'updated_at' => self::LATER])]);

        self::assertStringContainsString('1 mis à jour', $display);
        self::assertSame($files, $this->files());
        self::assertStringStartsWith("# BYY Turbo Placide (11111111)\n", $this->list($files[0]));
    }

    public function testANameOfAReferenceListIsSuffixed(): void
    {
        file_put_contents(
            $this->project.CyberpunkImportDecksCommand::DECKS_DIR.'/reference.txt',
            "# byy turbo placide\n// Units (1)\n1 Corpo Security\n",
        );

        $this->fetch([CommunityAnswers::deck()]);

        self::assertStringStartsWith("# BYY Turbo Placide (9d33727f)\n", $this->list('byy-turbo-placide.txt'));
    }

    public function testADeckRefusedSinceKeepsItsFile(): void
    {
        $this->fetch([CommunityAnswers::deck()]);
        $before = $this->list('byy-turbo-placide.txt');

        $display = $this->fetch([CommunityAnswers::deck(['is_valid' => false, 'updated_at' => self::LATER])]);

        self::assertStringContainsString('son fichier byy-turbo-placide.txt est laissé tel quel', $display);
        self::assertSame($before, $this->list('byy-turbo-placide.txt'));
    }

    public function testAnUnknownCardAnIllegalDeckAndAnAuthorInTheNameAreRefused(): void
    {
        $deck = CommunityAnswers::deck();
        \assert(\is_array($deck['zones']));
        $unknown = $illegal = $deck['zones'];
        $unknown[1]['cards'][0]['card']['display_name'] = 'No Such Card';
        $illegal[1]['cards'][0]['quantity'] = 4;

        $display = $this->fetch([CommunityAnswers::deck(['zones' => $unknown])]);
        self::assertStringContainsString('carte inconnue du corpus : « No Such Card »', $display);

        $display = $this->fetch([CommunityAnswers::deck(['zones' => $illegal])]);
        self::assertStringContainsString('7.3.3', $display);

        $display = $this->fetch([CommunityAnswers::deck(['name' => 'Le deck d\'Auteur Factice'])]);
        self::assertStringContainsString('son nom porte celui de son auteur', $display);
        self::assertStringNotContainsStringIgnoringCase('factice', $display);
        self::assertSame([], $this->files());
    }

    public function testDryRunWritesNothingAndDeckPicksOne(): void
    {
        $this->fetch([CommunityAnswers::deck()], ['--dry-run' => true]);
        self::assertSame([], $this->files());

        $other = CommunityAnswers::deck(['id' => CommunityAnswers::OTHER_ID, 'slug' => 'other', 'name' => 'Other']);
        $this->fetch([CommunityAnswers::deck(), $other], ['--deck' => CommunityAnswers::OTHER_ID]);
        self::assertSame(['other.txt'], $this->files());
    }

    public function testBadOptionsFail(): void
    {
        $bad = [['--deck' => '../x'], ['--limit' => 'x'], ['--sort' => 'views'], ['--from' => 'a', '--refresh' => true]];
        foreach ($bad as $options) {
            self::assertSame(Command::FAILURE, $this->execute($options)->getStatusCode());
        }
    }

    /**
     * @param list<array<string, mixed>> $decks the answers of the source, one file each
     * @param array<string, mixed> $options
     */
    private function fetch(array $decks, array $options = []): string
    {
        array_map('unlink', glob($this->project.'/answers/*') ?: []);
        file_put_contents($this->project.'/answers/list.json', CommunityAnswers::page($decks, \count($decks)));
        foreach ($decks as $rank => $deck) {
            file_put_contents($this->project.'/answers/'.$rank.'.json', CommunityAnswers::json($deck));
        }
        $tester = $this->execute(['--from' => 'answers', ...$options]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());

        return $this->display($tester);
    }

    /** @param array<string, mixed> $options */
    private function execute(array $options): CommandTester
    {
        $legality = static::getContainer()->get(CyberpunkDeckLegality::class);
        \assert($legality instanceof CyberpunkDeckLegality);
        $http = new MockHttpClient(static fn () => throw new \LogicException('no request'));
        $tester = new CommandTester(new CyberpunkFetchDecksCommand(
            new CyberpunkCommunityDeckHarvest(new CyberpunkCommunityDeckClient(new CyberpunkCardListClient($http))),
            new CyberpunkCommunityDeckText(
                new CyberpunkPrintedCards(\dirname(__DIR__, 4)),
                new CyberpunkDeckListParser(),
                $legality,
            ),
            $this->project,
        ));
        $tester->execute($options);

        return $tester;
    }

    /** The display on one line, its wrapping undone. */
    private function display(CommandTester $tester): string
    {
        return (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
    }

    private function folder(): string
    {
        return $this->project.CyberpunkImportDecksCommand::COMMUNITY_DIR;
    }

    /** @return list<string> */
    private function files(): array
    {
        return array_map(basename(...), glob($this->folder().'/*') ?: []);
    }

    private function list(string $file): string
    {
        return (string) file_get_contents($this->folder().'/'.$file);
    }
}
