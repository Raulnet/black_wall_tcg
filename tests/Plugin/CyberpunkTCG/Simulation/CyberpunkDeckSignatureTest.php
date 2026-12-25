<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkListDomains;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkPrintedCards;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkDeckSignature;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkSimulationCampaign;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E14/2.1 — the signature of each reference list is the one `document/engine/campaign.md` publishes, and it
 * depends on the Legends alone.
 */
final class CyberpunkDeckSignatureTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../..';

    private const string PLUGIN = self::ROOT.'/src/Plugin/CyberpunkTCG/';

    #[DataProvider('lists')]
    public function test_a_reference_list_has_the_signature_the_document_publishes(string $list): void
    {
        $signature = self::signatures()->of(self::text($list));

        self::assertSame(self::published()[$list] ?? null, $signature);
        self::assertContains($signature, CyberpunkSimulationCampaign::schema()['$defs']['Signature']['enum']);
    }

    /** @return iterable<string, array{string}> */
    public static function lists(): iterable
    {
        foreach (glob(self::PLUGIN.'Resources/Decks/*.txt') ?: [] as $path) {
            $list = basename($path, '.txt');
            yield $list => [$list];
        }
    }

    public function test_the_document_publishes_the_reference_lists_and_no_other(): void
    {
        self::assertSame(array_keys(iterator_to_array(self::lists())), array_keys(self::published()));
    }

    public function test_two_lists_with_the_same_legends_have_the_same_signature(): void
    {
        self::assertSame(self::legends('yyr'), self::legends('yyr_river'));
        self::assertNotSame(self::text('yyr'), self::text('yyr_river'));

        self::assertSame(self::signatures()->of(self::text('yyr')), self::signatures()->of(self::text('yyr_river')));
    }

    public function test_neither_the_order_of_the_legends_nor_the_main_deck_counts(): void
    {
        $legends = self::legends('hanako_control_bbg');
        foreach ([$legends, array_reverse($legends), [$legends[1], $legends[0], $legends[2]]] as $order) {
            $list = "# Any\n\n// Legends (3)\n".implode("\n", $order)."\n";

            self::assertSame('bbg', self::signatures()->of($list));
        }
    }

    public function test_a_list_without_three_legends_has_no_signature(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('1 Légende(s) au lieu de 3');

        self::signatures()->of("# Any\n\n// Legends (1)\n".self::legends('yyr')[0]."\n");
    }

    /** @return array<string, string> the signature the document prints, by list */
    private static function published(): array
    {
        $document = (string) file_get_contents(self::PLUGIN.'document/engine/campaign.md');
        $section = explode('<a id="', explode('<a id="signature"></a>', $document)[1] ?? '')[0];
        preg_match_all('/^\| `(?<list>[a-z0-9_]+)` \| `(?<signature>[a-z]+)` \|$/m', $section, $rows);

        return array_combine($rows['list'], $rows['signature']);
    }

    /** @return list<string> its Legend lines, in the order of the list */
    private static function legends(string $list): array
    {
        preg_match('~^// Legends \(3\)\n(?<lines>(?:1 .+\n){3})~m', self::text($list), $section);

        return explode("\n", trim($section['lines'] ?? ''));
    }

    private static function text(string $list): string
    {
        return (string) file_get_contents(self::PLUGIN.'Resources/Decks/'.$list.'.txt');
    }

    private static function signatures(): CyberpunkDeckSignature
    {
        return new CyberpunkDeckSignature(
            new CyberpunkDeckListParser(),
            new CyberpunkListDomains(new CyberpunkPrintedCards(self::ROOT)),
        );
    }
}
