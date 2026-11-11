<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Exception\OfflineReadingAbsent;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory;
use App\Plugin\Riftbound\Service\GameSetup\SeatOfflineReadings;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexCompiler;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexWriter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Les trois lectures précalculées que la fabrique porte au contexte** (task E3/3.2, ⚖️ E3-6) : le Playbook v2 du
 * siège, l'index de son deck au niveau de ses cases — le fichier suivi au niveau 1, recompilé en mémoire sinon et
 * jamais écrit — et la classification de l'index général ; absentes et dites quand le deck n'a pas de Playbook v2 ou
 * que l'index général manque. Sur deux parties persistées (`PlayedSessionFixture`) : Lux / Garen Proving Grounds,
 * qui n'ont ni Playbook ni index, et Utrecht Rq 1 Azir / Rq 2 Viktor, qui ont les deux.
 */
final class PlayGameContextOfflineReadingsTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const WITH_INDEX = ['utrecht_rq_1_azir', 'utrecht_rq_2_viktor'];

    /** Ce que la fabrique et son lecteur peuvent importer de `Ast\` : le lecteur de l'index général, la section. */
    private const PERMITTED_AST = [
        'App\Plugin\Riftbound\Ast\Index\InteractionIndex',
        'App\Plugin\Riftbound\Ast\Index\Classification\\',
    ];

    public function testWithoutPlaybookThePlaybookAndTheDeckIndexAreAbsentAndSaid(): void
    {
        $session = $this->playedSession(4);
        $context = $this->contextFactory()->contextFor($session, $this->last($session), 0, self::levelOne());

        self::assertFalse($context->hasPlaybook());
        self::assertFalse($context->hasDeckIndex());
        self::assertTrue($context->hasClassification());
        $general = $this->generalIndex()->classificationVersion() ?? self::fail('the general index has a section');
        self::assertTrue($context->classification()->version?->equals($general));
        $absent = [OfflineReadingAbsent::PLAYBOOK => 'playbook', OfflineReadingAbsent::DECK_INDEX => 'deckIndex'];
        foreach ($absent as $r => $m) {
            try {
                $context->{$m}();
                self::fail(sprintf('Reading the absent "%s" should be refused.', $r));
            } catch (OfflineReadingAbsent $refused) {
                self::assertSame($r, $refused->reading);
            }
        }
    }

    /** Au niveau 1 : le Playbook v2, le fichier suivi lu frais, et la classification — les trois lectures. */
    public function testAtLevelOneTheContextCarriesTheTrackedIndexThePlaybookAndTheClassification(): void
    {
        $session = $this->playedSession(4, self::WITH_INDEX);

        foreach ([0, 1] as $seat) {
            $context = $this->contextFactory()->contextFor($session, $this->last($session), $seat, self::levelOne());
            $slug = self::WITH_INDEX[$seat];
            $playbook = $this->playbooks()->load($slug) ?? self::fail(sprintf('%s has a playbook', $slug));

            self::assertTrue($context->hasPlaybook() && $context->hasDeckIndex() && $context->hasClassification());
            self::assertSame(2, $context->playbook()->formatVersion);
            self::assertSame($playbook, $context->playbook());
            self::assertEquals($this->reader()->read($this->files()->pathFor($slug)), $context->deckIndex());
            self::assertSame($slug, $context->deckIndex()->deck);
            self::assertSame($playbook->version, $context->deckIndex()->version->playbook);
            self::assertTrue($context->deckIndex()->version->classification->equals(
                $context->classification()->version ?? self::fail('a carried classification has a version'),
            ));
        }
    }

    /** Hors du niveau 1 : l'index est recompilé en mémoire sous les cases du siège ; le fichier suivi ne bouge pas. */
    public function testUnderOtherBoxesTheIndexIsRecompiledInMemoryAndNeverWritten(): void
    {
        $session = $this->playedSession(4, self::WITH_INDEX);
        $path = $this->files()->pathFor(self::WITH_INDEX[0]);
        $before = [hash_file('sha256', $path), filemtime($path)];
        $boxes = [
            InformationBoxes::fromLevel(InformationLevel::Two, true),
            InformationBoxes::forPlay(InformationBox::OwnDecklist, InformationBox::PublicInformation),
        ];

        foreach ($boxes as $seatBoxes) {
            $context = $this->contextFactory()->contextFor($session, $this->last($session), 0, $seatBoxes);

            self::assertTrue($context->hasDeckIndex());
            self::assertEquals($this->compiler()->compile(self::WITH_INDEX[0], $seatBoxes), $context->deckIndex());
            self::assertTrue($context->hasPlaybook() && $context->hasClassification());
        }
        clearstatcache();
        self::assertSame($before, [hash_file('sha256', $path), filemtime($path)], 'the tracked index is not written');
    }

    /** Sans index général : ni classification ni index du deck, le Playbook reste — une partie sans index joue. */
    public function testWithoutTheGeneralIndexTheClassificationAndTheDeckIndexAreAbsent(): void
    {
        $readings = new SeatOfflineReadings(
            new RiftboundDeckListParser(),
            $this->playbooks(),
            new InteractionIndex(sys_get_temp_dir() . '/no-interaction-index-' . bin2hex(random_bytes(4)) . '.json'),
            $this->reader(),
            $this->compiler(),
            $this->files(),
        );
        $deck = (new Deck())->setName('Utrecht Rq 1 Azir');

        foreach ([self::levelOne(), InformationBoxes::fromLevel(InformationLevel::Two, true)] as $boxes) {
            $offline = $readings->of($deck, $boxes);

            self::assertNull($offline['classification']);
            self::assertNull($offline['deckIndex']);
            self::assertSame(2, $offline['playbook']?->formatVersion);
        }
    }

    /** `contextFor()` ne lit jamais l'AST : les `use` de la fabrique et de son lecteur, rien d'autre de `Ast\`. */
    public function testTheFactoryAndItsReaderImportNothingOfTheAst(): void
    {
        $seen = 0;
        foreach ([PlayGameContextFactory::class, SeatOfflineReadings::class] as $class) {
            $file = (new \ReflectionClass($class))->getFileName();
            self::assertIsString($file);
            $source = (string) file_get_contents($file);
            preg_match_all('/^use (App\\\\Plugin\\\\Riftbound\\\\Ast\\\\[^;]+);/m', $source, $imports);
            foreach ($imports[1] as $import) {
                ++$seen;
                $permitted = array_filter(
                    self::PERMITTED_AST,
                    static fn (string $prefix): bool => $import === $prefix || str_starts_with($import, $prefix),
                );
                self::assertNotSame([], $permitted, sprintf('%s imports %s', $class, $import));
            }
            $code = (string) preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $source);
            self::assertStringNotContainsString('CardAst', $code, $class);
            self::assertStringNotContainsString('Resources/Knowledge', $code, $class);
        }
        self::assertGreaterThan(0, $seen, 'the sweep reads at least one import');
    }

    private static function levelOne(): InformationBoxes
    {
        return InformationBoxes::fromLevel(InformationLevel::One, true);
    }

    private function last(GameSession $session): GameSnapshot
    {
        $last = null;
        foreach ($session->getSnapshots() as $snapshot) {
            if (null === $last || $snapshot->getSequence() > $last->getSequence()) {
                $last = $snapshot;
            }
        }

        return $last ?? self::fail('the session has no snapshot');
    }

    private function generalIndex(): InteractionIndex
    {
        $index = static::getContainer()->get(InteractionIndex::class);
        \assert($index instanceof InteractionIndex);
        if (!$index->exists()) {
            self::markTestSkipped('No InteractionIndex.json — run `riftbound:index:build` first.');
        }

        return $index;
    }

    private function playbooks(): DeckPlaybookLoader
    {
        $loader = static::getContainer()->get(DeckPlaybookLoader::class);
        \assert($loader instanceof DeckPlaybookLoader);

        return $loader;
    }

    private function reader(): DeckIndexReader
    {
        return new DeckIndexReader();
    }

    private function compiler(): DeckIndexCompiler
    {
        $this->generalIndex();
        $compiler = static::getContainer()->get(DeckIndexCompiler::class);
        \assert($compiler instanceof DeckIndexCompiler);

        return $compiler;
    }

    private function files(): DeckIndexWriter
    {
        $writer = static::getContainer()->get(DeckIndexWriter::class);
        \assert($writer instanceof DeckIndexWriter);

        return $writer;
    }
}
