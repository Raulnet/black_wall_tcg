<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Query;

use App\Core\Card\Entity\Card;
use App\Core\Card\Query\CardListFilter;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Repository\CardRepository;
use App\Repository\DomainRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Ce que « les cartes de CE deck » VEUT DIRE, mesuré sur le corpus (task-103, ⚖️ n°1).
 *
 * `CardListFilterTest` verrouille la lecture de la query string ; ce qui ne peut pas s'y
 * éprouver est le **résultat**, et cette famille-là en a deux propriétés à elle :
 *
 * - **toutes les sections** — un catalogue montre la liste telle qu'elle est écrite, Legend,
 *   Champion et sideboard compris ; la population qui les écarte est celle d'une pioche,
 *   une question de KPI ;
 * - **une carte, deux sections, une ligne** — la contrainte unique de `DeckCard` est
 *   `(deck, card, section)`, donc `Guardian Angel` en main ET en sideboard est deux lignes
 *   de `deck_card` pour une seule carte. La jointure la satisfait deux fois et le
 *   `SELECT DISTINCT` de la requête d'identifiants de `Paginator` la rend une fois : c'est
 *   le **second occupant** de la propriété que `CardListDomainUnionTest` tient pour le
 *   domaine, et elle est de nouveau éprouvée ici parce qu'elle appartient au mécanisme de
 *   pagination et non au filtre — rien dans `CardRepository` ne la rappellerait le jour où
 *   la pagination changerait, et la liste se mettrait à doubler des lignes en silence.
 *
 * La liste est **construite ici** plutôt que cherchée : `make db-test` n'importe aucune
 * liste (« *les tests créent les leurs* »), donc supposer un deck du corpus ferait sauter ce
 * test là où il doit garder. Comme `CardListDomainUnionTest`, il **saute** quand le corpus
 * n'est pas chargé — un clone frais n'a aucune carte, et un échec y dirait « le code est
 * cassé » là où il dit « la base est vide ».
 */
final class CardListDeckTest extends KernelTestCase
{
    /** @var list<int> */
    private array $deckIds = [];

    protected function tearDown(): void
    {
        if (self::$booted && $this->deckIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            foreach ($this->deckIds as $deckId) {
                $deck = $entityManager->find(Deck::class, $deckId);
                if ($deck !== null) {
                    $entityManager->remove($deck);
                }
            }

            $entityManager->flush();
        }

        $this->deckIds = [];

        parent::tearDown();
    }

    /**
     * Le cas que la contrainte unique `(deck, card, section)` rend possible et qu'aucun autre
     * critère de cette vue ne produit : la même carte sur deux lignes de la même liste.
     */
    public function test_a_card_listed_in_two_sections_of_one_deck_comes_back_once(): void
    {
        $cards = $this->corpus();
        $listed = $this->cardsOfTheCorpus(3);
        $twice = $listed[0];

        $deckId = $this->deckOf([
            [$twice, 'main'],
            [$twice, 'sideboard'],
            [$listed[1], 'legend'],
            [$listed[2], 'battlefield'],
        ]);

        $page = $cards->search(CardListFilter::fromQuery(['deck' => (string) $deckId]));

        self::assertSame(3, $page->total, 'Trois cartes distinctes pour quatre lignes de liste.');
        self::assertCount(3, $page->items);
        self::assertSame(
            1,
            count(array_filter(
                $page->items,
                fn (Card $card): bool => $card->getId() === $twice->getId(),
            )),
            'La carte des deux sections sort UNE fois.',
        );
    }

    /**
     * ⚖️ n°1, option A : Legend, Champion, main deck, Battlefields, runes et sideboard sont
     * tous « ses cartes ». Ce qui est affirmé est l'appartenance de CHAQUE section — un
     * filtre qui n'aurait gardé que le main deck ferait manquer l'identité du deck (103.1.b).
     */
    public function test_every_section_of_the_list_is_part_of_the_deck(): void
    {
        $cards = $this->corpus();
        $listed = $this->cardsOfTheCorpus(5);
        $sections = ['legend', 'champion', 'main', 'battlefield', 'rune'];

        $lines = [];
        foreach ($listed as $index => $card) {
            $lines[] = [$card, $sections[$index]];
        }

        $deckId = $this->deckOf($lines);

        $page = $cards->search(CardListFilter::fromQuery(['deck' => (string) $deckId]));

        self::assertSame(5, $page->total);

        // By id and not by `originId`: a corpus number is not unique (a Cyberpunk collection number is unique only in
        // its Set — cyberpunk E1/1.2), and the first cards by `originId` are now three printings of `001`.
        $returned = array_map(static fn (Card $card): ?int => $card->getId(), $page->items);
        foreach ($listed as $card) {
            self::assertContains($card->getId(), $returned);
        }
    }

    /**
     * Intersection entre critères, comme partout ailleurs dans cette vue : « les Fury de ce
     * deck » est `deck` ET `domain`, jamais l'union des deux.
     */
    public function test_the_deck_intersects_with_the_other_criteria(): void
    {
        $cards = $this->corpus();
        $listed = $this->cardsOfTheCorpus(4);

        $lines = [];
        foreach ($listed as $card) {
            $lines[] = [$card, 'main'];
        }

        $deckId = $this->deckOf($lines);
        $name = (string) $listed[0]->getName();

        $byName = $cards->search(CardListFilter::fromQuery([
            'deck' => (string) $deckId,
            'q' => $name,
        ]));

        self::assertLessThanOrEqual(4, $byName->total);
        self::assertGreaterThanOrEqual(1, $byName->total);
        foreach ($byName->items as $card) {
            self::assertStringContainsStringIgnoringCase($name, (string) $card->getName());
        }

        // Le domaine restreint encore, jamais n'élargit : un `deck` seul est un majorant.
        $furyId = $this->domainId('fury');
        $withDomain = $cards->search(CardListFilter::fromQuery([
            'deck' => (string) $deckId,
            'domain' => [(string) $furyId],
        ]));

        self::assertLessThanOrEqual(4, $withDomain->total);
    }

    /**
     * Une liste inexistante rend une grille vide, jamais le catalogue entier : un filtre qui
     * s'annulerait faute de correspondance mentirait sur ce qu'il montre.
     */
    public function test_an_unknown_deck_narrows_the_list_to_nothing(): void
    {
        $cards = $this->corpus();

        self::assertSame(0, $cards->search(CardListFilter::fromQuery(['deck' => '99999999']))->total);
    }

    private function corpus(): CardRepository
    {
        self::bootKernel();

        $cards = static::getContainer()->get(CardRepository::class);
        \assert($cards instanceof CardRepository);

        if ($cards->count([]) === 0) {
            self::markTestSkipped('Aucune carte en base — lancer `make db-test`.');
        }

        return $cards;
    }

    /**
     * @return list<Card>
     */
    private function cardsOfTheCorpus(int $count): array
    {
        $cards = static::getContainer()->get(CardRepository::class);
        \assert($cards instanceof CardRepository);

        /** @var list<Card> $found */
        $found = $cards->findBy([], ['originId' => 'ASC'], $count);

        if (count($found) < $count) {
            self::markTestSkipped(sprintf('Moins de %d cartes en base — lancer `make db-test`.', $count));
        }

        return $found;
    }

    /**
     * @param list<array{0: Card, 1: string}> $lines carte et section
     */
    private function deckOf(array $lines): int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Aucun jeu « riftbound » en base — lancer `make db-test`.');
        }

        $deck = (new Deck())
            ->setName('Task 103 deck ' . uniqid())
            ->setGame($game)
            ->setImported(true);

        foreach ($lines as [$card, $section]) {
            $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity(2);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }

        $entityManager->persist($deck);
        $entityManager->flush();

        $deckId = (int) $deck->getId();
        $this->deckIds[] = $deckId;

        return $deckId;
    }

    private function domainId(string $originId): int
    {
        $domains = static::getContainer()->get(DomainRepository::class);
        \assert($domains instanceof DomainRepository);

        $domain = $domains->findOneBy(['originId' => $originId]);

        if ($domain === null) {
            self::markTestSkipped(sprintf('Aucun domaine « %s » en base.', $originId));
        }

        return (int) $domain->getId();
    }
}
