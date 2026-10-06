<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckImport;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckCardResolver;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-188, T0 — une liste résout une impression de façon DÉTERMINISTE, et un changement se dit**
 * (132.1, 132.3 ; `RiftboundDeckCardResolver#une-impression-par-nom`).
 *
 * Deux impressions d'un même nom sont la même carte (132.3) ; laquelle une liste reçoit n'est pas
 * une question de règle, mais un identifiant d'instance et un artefact CardAst sont par impression.
 * Les trois tests tiennent les trois branches : un Set qui entre ne gagne pas une égalité (le Set le
 * plus ancien départage), un Set que la liste ne connaît pas se range après tous, et le cas resté
 * OUVERT — une réimpression sous un numéro de collection plus bas — est rapporté, jamais tu.
 */
final class RiftboundDeckPrintingTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound corpus in the database — run `make db-test` first.');
        }

        $this->game = $game;
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->rollback();
        parent::tearDown();
    }

    public function test_a_reprint_under_the_same_code_does_not_take_the_name_from_the_older_set(): void
    {
        $this->reprint('Chaos Rune', 'rad-r05', 'RAD-R05', 'RAD');

        self::assertSame('ven-r05', $this->resolve('Chaos Rune'));
    }

    public function test_a_set_the_resolver_does_not_list_sorts_after_every_listed_one(): void
    {
        $this->reprint('Chaos Rune', 'zzz-r05', 'ZZZ-R05', 'ZZZ');
        $this->reprint('Chaos Rune', 'aaa-r05', 'AAA-R05', 'AAA');

        self::assertNotContains('AAA', RiftboundDeckCardResolver::SETS_BY_RELEASE);
        self::assertSame('ven-r05', $this->resolve('Chaos Rune'), 'an unlisted Set never wins a tie by its id');
    }

    /**
     * Le cas que la règle laisse ouvert : un numéro plus bas l'emporte. L'import le RAPPORTE.
     */
    public function test_a_lower_collector_number_takes_the_name_and_the_import_reports_it(): void
    {
        $importer = static::getContainer()->get(RiftboundDeckImporter::class);
        \assert($importer instanceof RiftboundDeckImporter);
        $path = $this->deckList();

        self::assertSame([], $importer->import([$path], $this->game)->printingsChanged);
        $this->entityManager->flush();

        $this->reprint('Fight or Flight', 'rad-001-167', 'RAD-001/167', 'RAD');
        $report = $importer->import([$path], $this->game);

        self::assertSame([[
            'deck' => 'Printing Probe',
            'name' => 'Fight or Flight',
            'from' => 'ogn-168-298',
            'to' => 'rad-001-167',
        ]], $report->printingsChanged);
        self::assertInstanceOf(Deck::class, $this->entityManager->getRepository(Deck::class)->findOneBy(['name' => 'Printing Probe']));
    }

    /**
     * Le runbook d'ingestion d'un Set (task-188) l'ajoute à `SETS_BY_RELEASE` : un Set du corpus qui
     * n'y serait pas se rangerait comme le plus récent, ce qui est sûr mais tairait son âge.
     */
    public function test_every_set_of_the_corpus_is_listed_by_release(): void
    {
        $path = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
        $cards = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);
        $sets = array_values(array_unique(array_map(static fn (array $card): string => $card['set']['id'], $cards)));

        self::assertSame([], array_values(array_diff($sets, RiftboundDeckCardResolver::SETS_BY_RELEASE)));
    }

    private function resolve(string $name): string
    {
        $resolver = static::getContainer()->get(RiftboundDeckCardResolver::class);
        \assert($resolver instanceof RiftboundDeckCardResolver);
        $resolver->prime($this->game);

        return (string) $resolver->resolve($name)?->getOriginId();
    }

    private function reprint(string $name, string $originId, string $publicCode, string $set): void
    {
        $cardSet = $this->entityManager->getRepository(CardSet::class)->findOneBy(['originId' => $set, 'game' => $this->game])
            ?? (new CardSet())->setName($set)->setOriginId($set)->setGame($this->game);
        $this->entityManager->persist($cardSet);
        $this->entityManager->persist((new CardRiftbound())
            ->setPublicCode($publicCode)
            ->setRarity('common')
            ->setName($name)
            ->setOriginId($originId)
            ->setGame($this->game)
            ->setCardSet($cardSet));
        $this->entityManager->flush();
    }

    private function deckList(): string
    {
        $path = sys_get_temp_dir() . '/printing_probe.txt';
        file_put_contents($path, "MainDeck:\n3 Fight or Flight\n");

        return $path;
    }
}
