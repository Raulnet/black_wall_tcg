<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckBuild;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundImportReview;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * La relecture d'une liste collée, et la propriété qui la distingue du parseur du corpus :
 * **elle ne s'arrête jamais à la première ligne fautive**.
 *
 * `RiftboundDeckListParser` lève, et c'est correct pour un fichier du dépôt — un fichier qui
 * ne parse pas est un bug qu'il faut voir. Pour une liste collée par quelqu'un, s'arrêter à
 * la première faute de frappe fait perdre les cinquante-neuf autres lignes.
 *
 * **Test d'intégration et non unitaire**, délibérément : `RiftboundDeckCardResolver` est
 * `final`, et le déclarer ouvert pour permettre un double de test reviendrait à modifier du
 * code de production pour la commodité d'un test. Or ce qui compte ici est justement qu'un
 * nom soit résolu contre le **vrai** corpus — un double qui répond ce qu'on lui a dit de
 * répondre ne prouverait rien de ce que cette classe fait.
 */
final class RiftboundImportReviewTest extends KernelTestCase
{
    private RiftboundImportReview $review;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();

        $game = static::getContainer()->get(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound corpus in the database — run `make db-test` first.');
        }

        $this->game = $game;
        $this->review = static::getContainer()->get(RiftboundImportReview::class);
    }

    public function test_it_keeps_the_valid_lines_and_reports_the_others(): void
    {
        $report = $this->review->review($this->game, <<<'TXT'
            MainDeck:
            3 Disintegrate
            3 Nonexistent Card
            notaline

            Runes:
            6 Fury Rune
            TXT);

        self::assertCount(2, $report['lines'], 'The two readable lines survive the two broken ones.');
        self::assertCount(2, $report['errors']);
        self::assertSame(3, $report['counts']['main']);
        self::assertSame(6, $report['counts']['rune']);
    }

    /**
     * Le numéro de ligne est ce qui rend l'erreur corrigeable : « carte introuvable » sur
     * soixante lignes n'est pas une information.
     */
    public function test_every_error_carries_its_line_number(): void
    {
        $report = $this->review->review($this->game, "MainDeck:\n3 Disintegrate\n2 Nonexistent Card\n");

        self::assertSame(3, $report['errors'][0]['line']);
        self::assertStringContainsString('Nonexistent Card', $report['errors'][0]['reason']);
    }

    /**
     * La suggestion est ce qui transforme le rapport en correction : sans elle, il reste à
     * comparer une ligne à un corpus de 1181 cartes à l'œil.
     */
    public function test_a_typo_gets_the_closest_known_name(): void
    {
        $report = $this->review->review($this->game, "MainDeck:\n3 Disintegrat\n");

        self::assertSame('Disintegrate', $report['errors'][0]['suggestion']);
    }

    /** Une suggestion douteuse est pire que pas de suggestion : au-delà du seuil, rien. */
    public function test_a_name_close_to_nothing_gets_no_suggestion(): void
    {
        $report = $this->review->review($this->game, "MainDeck:\n1 Zzzzqqqxxxwww\n");

        self::assertNull($report['errors'][0]['suggestion']);
    }

    public function test_an_unknown_section_is_an_error_not_a_silent_skip(): void
    {
        $report = $this->review->review($this->game, "Bogus:\n1 Disintegrate\n");

        self::assertStringContainsString('Unknown section', $report['errors'][0]['reason']);
        self::assertSame(1, $report['errors'][0]['line']);
    }

    public function test_a_quantity_below_one_is_refused(): void
    {
        $report = $this->review->review($this->game, "MainDeck:\n0 Disintegrate\n");

        self::assertSame([], $report['lines']);
        self::assertStringContainsString('below one', $report['errors'][0]['reason']);
    }

    /**
     * Sans section déclarée, le groupe est déduit du type — la même règle que pour un clic
     * dans le catalogue, sinon coller une liste et cliquer donneraient deux résultats.
     */
    public function test_the_group_falls_back_to_the_card_type(): void
    {
        $report = $this->review->review($this->game, '2 Fury Rune');

        self::assertSame(RiftboundGroupResolver::RUNE, $report['lines'][0]['group']);
    }

    /** Le format de la vue Texte se relit tel quel — c'est ce qui en fait un export. */
    public function test_the_exported_headers_are_all_understood(): void
    {
        $report = $this->review->review($this->game, <<<'TXT'
            Legend:
            1 Dark Child - Starter

            MainDeck:
            1 Disintegrate

            Runes:
            1 Fury Rune
            TXT);

        self::assertSame([], $report['errors']);
        self::assertSame(1, $report['counts']['legend']);
    }
}
