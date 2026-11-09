<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Command\RiftboundBuildDeckIndexCommand;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Playbook\DeckCardSource;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexCompiler;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexWriter;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Plugin\Riftbound\Service\Playbook\PreconditionBoxChecker;
use App\Plugin\Riftbound\Service\Playbook\UsageCompiler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`riftbound:deck-index:build`** (task E2/4.3) — sur un dossier de decks temporaire, jamais `Resources/Decks/`.
 *
 * La commande ne prend que des services : le test les construit sur le dossier temporaire, comme
 * `DeckIndexCompilerTest` (3.4) — le Playbook v2 de fixture `Fixtures/DeckIndexCompiler/test_deck.playbook.json`, le
 * magasin `Fixtures/PlayStore/served/`, un index général 1.3 de trois cartes écrit ici, et une liste de quatre cartes
 * par un double de {@see DeckCardSource} (aucune base). Le deck `test_deck` compile donc **2 usages** (`ogn-001` aux
 * deux étapes de `validated-play`), **1 refus** (`card_unclassified`), **2 Plays non servis** et **2 non classées**.
 * Un second Playbook `other_deck` (copie du premier), que la source ne connaît pas, porte le refus `no_deck`.
 *
 * **`--check`** (task E2/5.1, `RiftboundBuildDeckIndexCommand#check`) : l'index écrit par un premier passage, puis
 * retouché à la main, puis recompilé et comparé hors `compiledAt` — rien n'est jamais écrit par le garde.
 */
final class RiftboundBuildDeckIndexCommandTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures';

    private const DECK = ['ogn-001-298', 'ogn-002-298', 'ogn-003-298', 'ogn-004-298'];

    private const ROW = '/test_deck\s+4\s+2\s+1\s+2\s+2\s+%s/u';

    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/deck-index-build-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
        $this->declarePlaybook('test_deck');
        file_put_contents($this->dir . '/InteractionIndex.json', json_encode(self::interactionIndex()));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    public function testDryRunCompilesAndReportsButWritesNothing(): void
    {
        file_put_contents($this->dir . '/ghost.index.json', '{}');

        [$code, $display] = $this->play(['--dry-run' => true]);

        self::assertSame(0, $code);
        self::assertMatchesRegularExpression(sprintf(self::ROW, 'dry-run'), $display);
        self::assertStringContainsString('1 index sans Playbook à retirer', $display);
        self::assertFileDoesNotExist($this->dir . '/test_deck.index.json');
        self::assertFileExists($this->dir . '/ghost.index.json');
    }

    public function testTheReportCountsAndASecondPassChangesNothing(): void
    {
        [$code, $display] = $this->play([]);

        self::assertSame(0, $code);
        self::assertMatchesRegularExpression(sprintf(self::ROW, 'écrit'), $display);
        self::assertStringContainsString('1 deck(s) — 1 écrit(s), 0 inchangé(s), 0 refusé(s)', $display);
        self::assertStringContainsString('Classification : ' . self::classification(), $display);
        $bytes = (string) file_get_contents($this->dir . '/test_deck.index.json');

        [, $again] = $this->play([]);
        self::assertMatchesRegularExpression(sprintf(self::ROW, 'inchangé'), $again);
        self::assertStringContainsString('0 écrit(s), 1 inchangé(s)', $again);
        self::assertSame($bytes, file_get_contents($this->dir . '/test_deck.index.json'));
    }

    /** L'index écrit se relit frais, aux versions du Playbook et de la classification. */
    public function testTheWrittenIndexIsReadFresh(): void
    {
        $this->play([]);

        $index = (new DeckIndexReader())->readFresh(
            $this->dir . '/test_deck.index.json',
            'sha256:3434343434343434343434343434343434343434343434343434343434343434',
            self::classification(),
        );
        self::assertSame(self::DECK, array_keys($index->cards));
    }

    /** `--deck` prend un slug ou un nom, et n'écrit que ce deck — le refus de l'autre n'est pas joué. */
    public function testANamedDeckWritesOneFileOnly(): void
    {
        $this->declarePlaybook('other_deck');

        [$code, $display] = $this->play(['--deck' => 'Test Deck']);

        self::assertSame(0, $code);
        self::assertStringContainsString('1 deck(s) — 1 écrit(s)', $display);
        self::assertSame([$this->dir . '/test_deck.index.json'], glob($this->dir . '/*.index.json'));
    }

    public function testAnOrphanIndexIsRemovedAndCounted(): void
    {
        file_put_contents($this->dir . '/ghost.index.json', '{}');

        [$code, $display] = $this->play([]);

        self::assertSame(0, $code);
        self::assertStringContainsString('1 index sans Playbook retiré(s)', $display);
        self::assertMatchesRegularExpression('/sans Playbook\s+ghost/u', $display);
        self::assertFileDoesNotExist($this->dir . '/ghost.index.json');
        self::assertFileExists($this->dir . '/test_deck.index.json');
    }

    /** Un refus est rapporté avec son motif, ne stoppe pas les autres decks, et rend un code non nul. */
    public function testARefusalIsReportedAndFailsTheCommandWithoutStoppingTheOthers(): void
    {
        $this->declarePlaybook('other_deck');

        [$code, $display] = $this->play([]);

        self::assertSame(1, $code);
        self::assertStringContainsString('2 deck(s) — 1 écrit(s), 0 inchangé(s), 1 refusé(s)', $display);
        self::assertMatchesRegularExpression('/other_deck\s+no_deck\s+No deck in the database/u', $display);
        self::assertFileExists($this->dir . '/test_deck.index.json');
        self::assertFileDoesNotExist($this->dir . '/other_deck.index.json');
    }

    public function testCheckIsGreenOnAnIndexUpToDate(): void
    {
        $this->play([]);
        $bytes = (string) file_get_contents($this->indexPath());

        [$code, $display] = $this->play(['--check' => true]);

        self::assertSame(0, $code);
        self::assertStringContainsString('1 index recompilé(s), identiques aux fichiers suivis', $display);
        self::assertSame($bytes, file_get_contents($this->indexPath()));
    }

    /** La date n'est pas du contenu : `compiledAt` seul retouché reste vert, et n'est pas réécrit. */
    public function testCheckIgnoresCompiledAt(): void
    {
        $this->play([]);
        $this->edit(static function (\stdClass $index): void {
            $index->compiledAt = '1999-01-01';
        });

        [$code] = $this->play(['--check' => true]);

        self::assertSame(0, $code);
        self::assertStringContainsString('1999-01-01', (string) file_get_contents($this->indexPath()));
    }

    /** Un contenu retouché à versions égales rougit, le deck nommé, sans que le garde réécrive le fichier. */
    public function testCheckFailsOnContentAloneAndNamesTheDeck(): void
    {
        $this->play([]);
        $this->edit(static function (\stdClass $index): void {
            $index->unclassified = ['ogn-003-298'];
        });
        $bytes = (string) file_get_contents($this->indexPath());

        [$code, $display] = $this->play(['--check' => true]);

        self::assertSame(1, $code);
        self::assertMatchesRegularExpression('/test_deck\s+diverge\s+contenu seul, à versions égales/u', $display);
        self::assertSame($bytes, file_get_contents($this->indexPath()));
    }

    public function testCheckNamesThePlaybookVersionThatMoved(): void
    {
        $this->play([]);
        $this->edit(static function (\stdClass $index): void {
            \assert($index->versions instanceof \stdClass);
            $index->versions->playbook = 'sha256:' . str_repeat('0', 64);
        });

        [$code, $display] = $this->play(['--check' => true]);

        self::assertSame(1, $code);
        self::assertMatchesRegularExpression('/test_deck\s+diverge\s+playbook sha256:0{64} → sha256:3434/u', $display);
    }

    public function testCheckFailsOnAnOrphanIndex(): void
    {
        $this->play([]);
        file_put_contents($this->dir . '/ghost.index.json', '{}');

        [$code, $display] = $this->play(['--check' => true]);

        self::assertSame(1, $code);
        self::assertMatchesRegularExpression('/ghost\s+orphelin\s+index suivi sans Playbook/u', $display);
        self::assertFileExists($this->dir . '/ghost.index.json');
    }

    public function testCheckFailsOnAPlaybookWithoutTrackedIndex(): void
    {
        [$code, $display] = $this->play(['--check' => true]);

        self::assertSame(1, $code);
        self::assertMatchesRegularExpression('/test_deck\s+sans index\s+aucun index suivi/u', $display);
        self::assertFileDoesNotExist($this->indexPath());
    }

    /** `#rien-a-verifier` — sans index général, le garde le dit et ne rougit pas. */
    public function testCheckSaysNothingIsCheckedWithoutTheInteractionIndex(): void
    {
        unlink($this->dir . '/InteractionIndex.json');

        [$code, $display] = $this->play(['--check' => true]);

        self::assertSame(0, $code);
        self::assertStringContainsString('RIEN N\'EST VÉRIFIÉ', $display);
        self::assertStringContainsString('riftbound:index:build', $display);
    }

    /** `#rien-a-verifier` — aucun deck en base : le garde le dit et ne rougit pas. */
    public function testCheckSaysNothingIsCheckedWithoutAnyDeckInTheDatabase(): void
    {
        unlink($this->dir . '/test_deck.playbook.json');
        $this->declarePlaybook('other_deck');

        [$code, $display] = $this->play(['--check' => true]);

        self::assertSame(0, $code);
        self::assertStringContainsString('aucun deck n\'est en base', $display);
    }

    private function indexPath(): string
    {
        return $this->dir . '/test_deck.index.json';
    }

    /**
     * Une retouche à la main : décodé en objets, pour qu'un `{}` du fichier ne se réécrive pas `[]`.
     *
     * @param callable(\stdClass): void $change
     */
    private function edit(callable $change): void
    {
        $index = json_decode((string) file_get_contents($this->indexPath()));
        \assert($index instanceof \stdClass);
        $change($index);
        $encoded = json_encode($index, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        file_put_contents($this->indexPath(), $encoded . "\n");
    }

    private function declarePlaybook(string $slug): void
    {
        copy(self::FIXTURES . '/DeckIndexCompiler/test_deck.playbook.json', $this->dir . '/' . $slug . '.playbook.json');
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array{int, string}
     */
    private function play(array $input): array
    {
        $source = new class () implements DeckCardSource {
            public function cardIdsOf(string $slug): ?array
            {
                return 'test_deck' === $slug ? ['ogn-001-298', 'ogn-002-298', 'ogn-003-298', 'ogn-004-298'] : null;
            }
        };
        $loader = new DeckPlaybookLoader($this->dir);
        $index = new InteractionIndex($this->dir . '/InteractionIndex.json');
        $compiler = new DeckIndexCompiler(
            $loader,
            $source,
            $index,
            new PlayStore(self::FIXTURES . '/PlayStore/served', new PlayReader()),
            new UsageCompiler(new PreconditionBoxChecker()),
        );
        $application = new Application();
        $application->addCommand(new RiftboundBuildDeckIndexCommand(
            $loader,
            $compiler,
            new DeckIndexWriter($this->dir),
            new RiftboundDeckListParser(),
            $index,
        ));
        $tester = new CommandTester($application->find('riftbound:deck-index:build'));
        $code = $tester->execute($input);

        return [$code, $tester->getDisplay()];
    }

    /** @return array<string, mixed> un index général 1.3 de trois cartes, la section de `DeckIndexCompilerTest` */
    private static function interactionIndex(): array
    {
        return [
            'schemaVersion' => '1.3',
            'cards' => 3,
            'provides' => ['event:card_drawn' => ['ogn-002-298']],
            'requires' => ['event:card_drawn' => ['ogn-001-298']],
            'selfReplays' => [],
            'mechanics' => ['entries' => [], 'byVerb' => []],
            'classification' => ['version' => (string) self::classification()] + self::section(),
        ];
    }

    private static function classification(): ClassificationVersion
    {
        return ClassificationVersion::fromSection('1.3', self::section());
    }

    /** @return array{cards: array<string, mixed>, unclassified: list<string>} */
    private static function section(): array
    {
        /** @var array<string, mixed> $cards */
        $cards = json_decode((string) json_encode([
            'ogn-001-298' => self::card('ogn-001-298', 2, EffectFamily::BoardPresence),
            'ogn-002-298' => self::card('ogn-002-298', 5, EffectFamily::Draw),
            'ogn-003-298' => self::card('ogn-003-298', 1, null),
        ]), true);

        return ['cards' => $cards, 'unclassified' => ['ogn-003-298']];
    }

    private static function card(string $cardId, int $energy, ?EffectFamily $family): CardClassification
    {
        $effects = null === $family ? [] : [new ClassifiedEffect($family, Cadence::OneShot, Side::Own, Speed::Action)];

        return new CardClassification(
            $cardId,
            'OGN-001/298',
            $energy,
            null,
            3,
            $effects,
            [],
            [] === $effects ? ReplaceablePower::CheapBody : ReplaceablePower::None,
            null,
        );
    }
}
