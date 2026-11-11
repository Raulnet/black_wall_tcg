<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Exception\DeckIndexNotCompiled;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use App\Plugin\Riftbound\Service\Playbook\DeckCardSource;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexCompiler;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexWriter;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Plugin\Riftbound\Service\Playbook\PreconditionBoxChecker;
use App\Plugin\Riftbound\Service\Playbook\UsageCompiler;
use PHPUnit\Framework\TestCase;

/**
 * **Du Playbook d'un deck à son index, et l'index sur disque** (task E2/3.4).
 *
 * Tout sur fixtures, sans base : un dossier de decks temporaire où l'on copie
 * `Fixtures/DeckIndexCompiler/test_deck.playbook.json` (un Playbook v2 qui épingle `validated-play` v1,
 * `candidate-play` v1 et `integrated-play` v3, que le magasin `Fixtures/PlayStore/served/` n'a pas à cette
 * version), un index général 1.3 écrit ici avec trois cartes, et une liste de deck de quatre cartes écrite à la main
 * ({@see DeckCardSource} en double — la source Doctrine n'est lue que par la mesure des 34 slugs).
 *
 * **Le refus `hidden_at_level` est atteint ici depuis la task E3/3.2** : le compilateur compile au niveau des cases
 * qu'on lui donne (`DeckIndexCompiler#niveau-1`), et le Play v2 de fixture `flexibility-gate`, servi, se refuse sous
 * des cases sans `own_hand` et se sert au niveau 1. Les autres refus nommés ici sont `card_unclassified` et les Plays
 * non servis.
 */
final class DeckIndexCompilerTest extends TestCase
{
    private const SLUG = 'test_deck';

    private const PLAYBOOK = 'sha256:3434343434343434343434343434343434343434343434343434343434343434';

    private const FIXTURES = __DIR__ . '/../../Fixtures';

    private const DECK = ['ogn-001-298', 'ogn-002-298', 'ogn-003-298', 'ogn-004-298'];

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/deck-index-compiler-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
        copy(self::FIXTURES . '/DeckIndexCompiler/test_deck.playbook.json', $this->dir . '/test_deck.playbook.json');
    }

    protected function tearDown(): void
    {
        foreach ([...glob($this->dir . '/plays/*') ?: [], ...glob($this->dir . '/*') ?: []] as $file) {
            is_dir($file) ? rmdir($file) : unlink($file);
        }
        rmdir($this->dir);
    }

    public function testTheUsagesAreThoseOfTheServedPlayAtLevelOne(): void
    {
        $index = $this->compiler()->compile(self::SLUG);

        self::assertSame(self::SLUG, $index->deck);
        self::assertSame(self::DECK, array_keys($index->cards));
        $usages = $index->usagesOf('ogn-001-298');
        self::assertCount(2, $usages);
        self::assertSame(
            ['validated-play', 'first', 1],
            [$usages[0]->play->id, $usages[0]->step, $usages[0]->play->version],
        );
        self::assertSame(PlayRole::Main, $usages[0]->play->role);
        self::assertSame(InformationBox::PublicInformation, $usages[0]->preconditions[0]->box);
        self::assertSame(1, $usages[0]->reservation->of(CostDimension::Energy));
        self::assertSame('second', $usages[1]->step);
        self::assertSame(InformationBox::PublicInformation, $usages[1]->preconditions[0]->box);
        self::assertSame([], $index->usagesOf('ogn-002-298'));
        self::assertSame(['ogn-001-298'], $index->servesStep('validated-play', 'first'));
    }

    /** Une carte non classée dans la section se refuse ; une carte absente de la section est listée sans refus. */
    public function testUnclassifiedCardsAreListedAndOnlyTheSectionsOneIsRefused(): void
    {
        $index = $this->compiler()->compile(self::SLUG);

        self::assertSame(['ogn-003-298', 'ogn-004-298'], $index->unclassified);
        self::assertSame([], $index->usagesOf('ogn-003-298'));
        self::assertSame([], $index->usagesOf('ogn-004-298'));
        self::assertCount(1, $index->refused);
        $refusal = $index->refused[0];
        self::assertSame(
            ['ogn-003-298', 'validated-play', 'first', RefusalReason::CardUnclassified],
            [$refusal->cardId, $refusal->play, $refusal->step, $refusal->reason],
        );
    }

    /** Le Play `candidate` et la version que le magasin n'a pas sont non servis, avec leur statut. */
    public function testTheUnservablePlaysCarryTheirStatus(): void
    {
        $unservable = $this->compiler()->compile(self::SLUG)->unservable;

        self::assertCount(2, $unservable);
        self::assertSame(['candidate-play', 1, PlayRole::Variant], [
            $unservable[0]->reference->id,
            $unservable[0]->reference->version,
            $unservable[0]->reference->role,
        ]);
        self::assertSame(PlayStatus::Candidate, $unservable[0]->status);
        self::assertSame(['integrated-play', 3], [$unservable[1]->reference->id, $unservable[1]->reference->version]);
        self::assertNull($unservable[1]->status);
    }

    public function testTheVersionIsThePlaybookFingerprintTimesTheClassification(): void
    {
        $version = $this->compiler()->compile(self::SLUG)->version;

        self::assertSame(self::PLAYBOOK, $version->playbook);
        self::assertTrue($version->classification->equals(self::classification()));
    }

    /** `#niveau-1` : sans case passée, le compilateur compile au niveau 1 — celui des fichiers suivis. */
    public function testWithoutBoxesTheLevelIsOne(): void
    {
        self::assertEquals(
            $this->compiler()->compile(self::SLUG, DeckIndexCompiler::levelOne()),
            $this->compiler()->compile(self::SLUG),
        );
    }

    /**
     * **Le test que les fiches 2.5 et 2.8 de E2 n'ont pas pu écrire, en vrai** (task E3/3.2, RFT-IA-010) : le Play v2
     * de fixture `flexibility-gate` (`flexibility`, une dérivée de case `own_hand`, ADR 0171), servi par le magasin et
     * épinglé par le Playbook, compilé par CE compilateur sous des cases sans `own_hand` → l'étape `second` est
     * refusée `hidden_at_level` pour la carte qui la sert ; compilé au niveau 1 → servie.
     */
    public function testADerivedVariableHiddenByTheSeatsBoxesIsRefusedAndServedAtLevelOne(): void
    {
        $plays = $this->dir . '/plays';
        mkdir($plays);
        // La fixture est `candidate` (le magasin ne la servirait pas) : la copie est `validated`, le texte intact.
        $play = (string) file_get_contents(self::FIXTURES . '/Plays/v2/flexibility-gate.json');
        file_put_contents(
            $plays . '/flexibility-gate.json',
            str_replace('"status": "candidate"', '"status": "validated"', $play, $replaced),
        );
        self::assertSame(1, $replaced);
        $playbook = json_decode((string) file_get_contents($this->dir . '/test_deck.playbook.json'), true);
        \assert(\is_array($playbook));
        $playbook['plays'] = [['id' => 'flexibility-gate', 'version' => 1, 'role' => 'main']];
        file_put_contents($this->dir . '/test_deck.playbook.json', json_encode($playbook, \JSON_THROW_ON_ERROR));

        $hidden = $this->compiler(playsDir: $plays)->compile(
            self::SLUG,
            InformationBoxes::forPlay(InformationBox::OwnDecklist, InformationBox::PublicInformation),
        );
        $refused = array_values(array_filter(
            $hidden->refused,
            static fn ($refusal): bool => RefusalReason::HiddenAtLevel === $refusal->reason,
        ));
        self::assertCount(1, $refused);
        self::assertSame(
            ['ogn-001-298', 'flexibility-gate', 'second', PreconditionVariable::Flexibility, InformationBox::OwnHand],
            [$refused[0]->cardId, $refused[0]->play, $refused[0]->step, $refused[0]->variable, $refused[0]->box],
        );
        self::assertSame([], $hidden->servesStep('flexibility-gate', 'second'));
        self::assertSame(['ogn-001-298'], $hidden->servesStep('flexibility-gate', 'first'));

        $served = $this->compiler(playsDir: $plays)->compile(self::SLUG);
        foreach ($served->refused as $refusal) {
            self::assertSame(RefusalReason::CardUnclassified, $refusal->reason, 'only the unclassified is refused');
        }
        self::assertSame(['ogn-001-298'], $served->servesStep('flexibility-gate', 'second'));
        $second = array_values(array_filter(
            $served->usagesOf('ogn-001-298'),
            static fn ($usage): bool => 'second' === $usage->step,
        ));
        self::assertSame(PreconditionVariable::Flexibility, $second[0]->preconditions[0]->variable);
        self::assertSame(InformationBox::OwnHand, $second[0]->preconditions[0]->box);
    }

    public function testTwoCompilationsAreEqual(): void
    {
        self::assertEquals($this->compiler()->compile(self::SLUG), $this->compiler()->compile(self::SLUG));
    }

    public function testWithoutPlaybookNothingIsCompiled(): void
    {
        unlink($this->dir . '/test_deck.playbook.json');

        $this->expectRefusal(
            DeckIndexNotCompiled::NO_PLAYBOOK,
            fn (): DeckIndex => $this->compiler()->compile(self::SLUG),
        );
    }

    public function testWithoutDeckInTheDatabaseNothingIsCompiled(): void
    {
        $this->expectRefusal(
            DeckIndexNotCompiled::NO_DECK,
            fn (): DeckIndex => $this->compiler(deck: null)->compile(self::SLUG),
        );
    }

    public function testAnInteractionIndexWithoutClassificationIsRefused(): void
    {
        $this->expectRefusal(
            DeckIndexNotCompiled::NO_CLASSIFICATION,
            fn (): DeckIndex => $this->compiler(withClassification: false)->compile(self::SLUG),
        );
    }

    public function testAPlaybookWithoutFingerprintIsRefused(): void
    {
        $path = $this->dir . '/test_deck.playbook.json';
        $content = (string) file_get_contents($path);
        file_put_contents($path, str_replace('"contentFingerprint": "' . self::PLAYBOOK . '",', '', $content));

        $this->expectRefusal(
            DeckIndexNotCompiled::NO_PLAYBOOK_VERSION,
            fn (): DeckIndex => $this->compiler()->compile(self::SLUG),
        );
    }

    /** Deux écritures du même index : la seconde n'écrit rien, octets et date conservés. */
    public function testTheWriterIsIdempotent(): void
    {
        $writer = new DeckIndexWriter($this->dir);
        $index = $this->compiler()->compile(self::SLUG);
        $path = $writer->pathFor(self::SLUG);

        self::assertSame($this->dir . '/test_deck.index.json', $path);
        self::assertTrue($writer->write($index, '2026-11-09'));
        $bytes = (string) file_get_contents($path);
        touch($path, 1_000_000_000);
        clearstatcache();

        self::assertFalse($writer->write($this->compiler()->compile(self::SLUG), '2026-12-25'));
        clearstatcache();
        self::assertSame($bytes, file_get_contents($path));
        self::assertSame(1_000_000_000, filemtime($path));
        self::assertStringContainsString('"compiledAt": "2026-11-09"', $bytes);
    }

    public function testAChangedContentTakesTodaysDate(): void
    {
        $writer = new DeckIndexWriter($this->dir);
        $writer->write($this->compiler()->compile(self::SLUG), '2026-11-09');

        $smaller = $this->compiler(deck: ['ogn-001-298', 'ogn-002-298'])->compile(self::SLUG);
        self::assertTrue($writer->write($smaller, '2026-12-25'));
        $written = (string) file_get_contents($writer->pathFor(self::SLUG));
        self::assertStringContainsString('"compiledAt": "2026-12-25"', $written);
    }

    /** Ce que l'écrivain écrit, le lecteur de la 2.9 le relit frais, aux versions de la compilation. */
    public function testTheWrittenIndexIsReadFreshByTheReader(): void
    {
        $writer = new DeckIndexWriter($this->dir);
        $index = $this->compiler()->compile(self::SLUG);
        $writer->write($index, '2026-11-09');

        $path = $writer->pathFor(self::SLUG);
        $read = (new DeckIndexReader())->readFresh($path, self::PLAYBOOK, self::classification());

        self::assertSame(array_keys($index->cards), array_keys($read->cards));
        self::assertEquals($index->refused, $read->refused);
        self::assertSame($index->unclassified, $read->unclassified);
        self::assertEquals($index->unservable, $read->unservable);
        self::assertCount(2, $read->usagesOf('ogn-001-298'));
        [$first, $second] = $index->usagesOf('ogn-001-298');
        [$readFirst, $readSecond] = $read->usagesOf('ogn-001-298');
        self::assertEquals($second->reservation, $readSecond->reservation);
        self::assertEquals($first->preconditions, $readFirst->preconditions);
    }

    public function testRemoveRetiresTheIndexAndSaysSo(): void
    {
        $writer = new DeckIndexWriter($this->dir);
        $writer->write($this->compiler()->compile(self::SLUG), '2026-11-09');

        self::assertTrue($writer->remove(self::SLUG));
        self::assertFileDoesNotExist($writer->pathFor(self::SLUG));
        self::assertFalse($writer->remove(self::SLUG));
    }

    /** @param \Closure(): DeckIndex $compile */
    private function expectRefusal(string $refusal, \Closure $compile): void
    {
        try {
            $compile();
            self::fail('The compilation should have been refused.');
        } catch (DeckIndexNotCompiled $refused) {
            self::assertSame($refusal, $refused->refusal, $refused->getMessage());
        }
    }

    /** @param list<string>|null $deck */
    private function compiler(
        ?array $deck = self::DECK,
        bool $withClassification = true,
        string $playsDir = self::FIXTURES . '/PlayStore/served',
    ): DeckIndexCompiler {
        $source = new class ($deck) implements DeckCardSource {
            /** @param list<string>|null $cards */
            public function __construct(private ?array $cards)
            {
            }

            public function cardIdsOf(string $slug): ?array
            {
                return $this->cards;
            }
        };
        $indexPath = $this->dir . '/InteractionIndex.json';
        file_put_contents($indexPath, json_encode(self::interactionIndex($withClassification), \JSON_THROW_ON_ERROR));

        return new DeckIndexCompiler(
            new DeckPlaybookLoader($this->dir),
            $source,
            new InteractionIndex($indexPath),
            new PlayStore($playsDir, new PlayReader()),
            new UsageCompiler(new PreconditionBoxChecker()),
        );
    }

    /** @return array<string, mixed> un index général 1.3, ou 1.2 sans section `classification` */
    private static function interactionIndex(bool $withClassification): array
    {
        $index = [
            'schemaVersion' => $withClassification ? '1.3' : '1.2',
            'cards' => 3,
            'provides' => ['event:card_drawn' => ['ogn-002-298']],
            'requires' => ['event:card_drawn' => ['ogn-001-298']],
            'selfReplays' => [],
            'mechanics' => ['entries' => [], 'byVerb' => []],
        ];
        if ($withClassification) {
            $index['classification'] = ['version' => (string) self::classification()] + self::section();
        }

        return $index;
    }

    private static function classification(): ClassificationVersion
    {
        return ClassificationVersion::fromSection('1.3', self::section());
    }

    /**
     * Trois cartes : `ogn-001` (coût 2, présence) sert les deux étapes de `validated-play` ; `ogn-002` (coût 5,
     * pioche) n'en passe aucune ; `ogn-003` (coût 1, sans effet) est non classée et retenue par `maxEnergy: 2`.
     * `ogn-004` n'y est pas.
     *
     * @return array{cards: array<string, mixed>, unclassified: list<string>}
     */
    private static function section(): array
    {
        /** @var array<string, mixed> $cards */
        $cards = json_decode((string) json_encode([
            'ogn-001-298' => self::card('ogn-001-298', 2, [self::effect(EffectFamily::BoardPresence)]),
            'ogn-002-298' => self::card('ogn-002-298', 5, [self::effect(EffectFamily::Draw)]),
            'ogn-003-298' => self::card('ogn-003-298', 1, []),
        ]), true);

        return ['cards' => $cards, 'unclassified' => ['ogn-003-298']];
    }

    /** @param list<ClassifiedEffect> $effects */
    private static function card(string $cardId, int $energy, array $effects): CardClassification
    {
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

    private static function effect(EffectFamily $family): ClassifiedEffect
    {
        return new ClassifiedEffect($family, Cadence::OneShot, Side::Own, Speed::Action);
    }
}
