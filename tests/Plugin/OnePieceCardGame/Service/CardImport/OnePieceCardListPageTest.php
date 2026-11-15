<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\CardListPrinting;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListSet;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **One page of the official list read AS PRINTED, held against a reduced copy of the real page** (one-piece
 * E1/2.1.1).
 *
 * `Fixtures/cardlist-op16-sample.html` is the page `POST /cardlist/` `series=622116` rendered on 2026-11-15, reduced
 * to its complete `<select name="series">` and ten `<dl class="modalCol">` blocks copied byte for byte, in page
 * order: the six cards of the 1.2 fixture and the parallels of four of them. No network here.
 */
final class OnePieceCardListPageTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../../Fixtures/cardlist-op16-sample.html';
    private const ERRATA = __DIR__ . '/../../Fixtures/cardlist-errata-notes.html';
    private const NOTE = '<div class="getInfo remarks"><h3>Notes</h3><a href="/a">Cartes Errata</a></div>';
    private const NBSP = "\u{A0}";

    public function test_the_selector_gives_39_sets_with_their_series_id(): void
    {
        $sets = (new OnePieceCardListPage())->sets(self::html());
        $labels = array_column(
            array_map(static fn (CardListSet $set): array => $set->toArray(), $sets),
            'label',
            'seriesId',
        );

        self::assertCount(39, $sets);
        self::assertCount(39, $labels, 'a series id is met twice');
        self::assertSame('622302', $sets[0]->seriesId);
        self::assertSame('622801', $sets[38]->seriesId);
        foreach (array_keys($labels) as $seriesId) {
            self::assertMatchesRegularExpression('/^[0-9]+$/', (string) $seriesId);
        }
        // The placeholder and `TOUT` have an empty `value`: they name no Set and are left out.
        self::assertNotContains('Enregistrement', $labels);
        self::assertNotContains('TOUT', $labels);
    }

    public function test_a_label_is_read_as_printed_with_its_double_escaping_undone(): void
    {
        $labels = self::labels();

        // `&#039;` escaped once, and `&lt;br class=&quot;spInline&quot;&gt;` read again as markup.
        self::assertSame("BOOSTER\n-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]", $labels[622116]);
        // `L&amp;apos;` — an entity escaped twice.
        self::assertSame("BOOSTER\n-L'HÉRITAGE DU MAÎTRE- [OP-12]", $labels[622112]);
        self::assertSame('BOOSTER -SANG ROYAL- [OP-10]', $labels[622110]);
        self::assertSame("BOOSTER\n-AVENTURE SUR L'ÎLE DE DIEU- [OP15-EB04]", $labels[622115]);
        self::assertSame("DECK POUR DÉBUTANT\n-JAUNE Eustass \"Captain\" Kidd- [ST-36]", $labels[622036]);
        self::assertSame("Carte d'autres produits", $labels[622801]);
    }

    public function test_exactly_two_sets_print_no_code_between_brackets(): void
    {
        $withoutCode = array_filter(
            self::labels(),
            static fn (string $label): bool => preg_match('/\[[^]]+]$/', $label) !== 1,
        );

        self::assertSame([622901 => 'Carte promo', 622801 => "Carte d'autres produits"], $withoutCode);
    }

    public function test_the_ten_blocks_are_read_in_page_order_and_none_is_reported(): void
    {
        $reading = (new OnePieceCardListPage())->printings(self::html());

        self::assertSame([], $reading->reports);
        self::assertSame(
            ['OP16-001', 'OP16-001_p1', 'OP16-019', 'OP16-021', 'OP16-021_p1', 'OP16-022', 'OP16-022_p1', 'OP16-034',
                'OP16-034_p1', 'OP16-051'],
            array_map(static fn (CardListPrinting $printing): string => $printing->id, $reading->printings),
        );
    }

    /**
     * @param array<string, string|null> $expected
     */
    #[DataProvider('cards')]
    public function test_a_card_is_read_field_by_field(string $id, array $expected): void
    {
        $printing = self::printing($id)->toArray('622116', 'fr');
        $image = "https://fr.onepiece-cardgame.com/images/cardlist/card/{$id}.webp?261016";
        $base = ['seriesId' => '622116', 'language' => 'fr', 'id' => $id, 'number' => $id];
        $tail = ['extension' => "-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]", 'note' => null, 'image' => $image];

        self::assertSame([...$base, ...$expected, ...$tail], $printing);
    }

    /**
     * @return iterable<string, array{string, array<string, string|null>}>
     */
    public static function cards(): iterable
    {
        $nbsp = self::NBSP;
        $field = static fn (string ...$values): array => array_combine(
            ['rarity', 'category', 'name', 'costLabel', 'cost', 'attribute', 'power', 'counter', 'color', 'block',
                'types'],
            $values,
        );

        yield 'a Leader: its `.cost` is labelled Vie' => ['OP16-001', [
            ...$field(
                'L',
                'LEADER',
                'Portgas D. Ace',
                'Vie',
                '5',
                'Spécial',
                '5000',
                '-',
                'Rouge',
                '5',
                'Équipage de Barbe Blanche',
            ),
            'text' => "[Activation{$nbsp}: Principale] [Une fois par tour] Jusqu'à 1 de vos [Monkey D. Luffy] ou "
                . "jusqu'à 1 de vos Personnages incluant «Équipage de Barbe Blanche» dans son type, ayant 8000 de "
                . 'puissance ou plus, gagne [Initiative] pour tout le tour.',
            'trigger' => null,
        ]];
        yield 'an Event with a [Déclenchement], its power and counter `-`' => ['OP16-019', [
            ...$field(
                'C',
                'ÉVÉNEMENTS',
                "On va leur montrer de quoi on est capables{$nbsp}!!",
                'Coût',
                '9',
                '-',
                '-',
                '-',
                'Rouge',
                '5',
                'Équipage de Barbe Blanche',
            ),
            'text' => "[Principale] Jouez jusqu'à 2 cartes Personnage de votre main ayant 8000 de puissance et "
                . 'incluant «Équipage de Barbe Blanche» dans leur type.',
            'trigger' => '[Déclenchement] Votre Leader gagne +1000 de puissance pour tout le tour.',
        ]];
        yield 'a Stage, two lines of text' => ['OP16-021', [
            ...$field(
                'R',
                'LIEU',
                'Moby Dick',
                'Coût',
                '1',
                '-',
                '-',
                '-',
                'Rouge',
                '5',
                'Équipage de Barbe Blanche',
            ),
            'text' => "[Jouée] Si votre Leader est de type {Équipage de Barbe Blanche}, regardez 3 cartes du dessus "
                . "de votre deck et ajoutez jusqu'à 1 carte à votre main. Puis, placez les cartes restantes "
                . "au-dessous de votre deck dans l'ordre de votre choix.\n[Activation{$nbsp}: Principale] Vous pouvez "
                . "placer ce Lieu dans votre Défausse{$nbsp}: Donnez jusqu'à 1 carte DON!! épuisée à votre "
                . 'Leader ou '
                . 'à 1 de vos Personnages.',
            'trigger' => null,
        ]];
        yield 'a two-colour Leader, two types' => ['OP16-022', [
            ...$field(
                'L',
                'LEADER',
                'Monkey D. Luffy',
                'Vie',
                '4',
                'Frappe',
                '5000',
                '-',
                'Vert/Bleu',
                '5',
                'Impel Down/Équipage de Chapeau de paille',
            ),
            'text' => "[Activation{$nbsp}: Principale] [Une fois par tour] Si tous vos Personnages sont de type "
                . "{Impel Down}, redressez jusqu'à 2 de vos cartes DON!!.",
            'trigger' => null,
        ]];
        yield 'a Character whose power is `-`' => ['OP16-034', [
            ...$field(
                'R',
                'PERSONNAGE',
                'Monkey D. Luffy',
                'Coût',
                '1',
                'Frappe',
                '-',
                '1000',
                'Vert',
                '5',
                'Impel Down/Équipage de Chapeau de paille',
            ),
            'text' => "[DON!!{$nbsp}x1] [Votre tour] Pour chacun de vos Personnages ayant un nom différent, ce "
                . "Personnage gagne +1000 de puissance.\n[Jouée] Regardez 3 cartes du dessus de votre deck, révélez "
                . "jusqu'à 1 carte de type {Impel Down} et ajoutez-la à votre main. Puis, placez les cartes "
                . 'restantes '
                . "au-dessous de votre deck dans l'ordre de votre choix.",
            'trigger' => null,
        ]];
        yield 'a Character with two attributes' => ['OP16-051', [
            ...$field(
                'C',
                'PERSONNAGE',
                'Morge et Cabaji',
                'Coût',
                '6',
                'Tranche/Sagesse',
                '7000',
                '1000',
                'Bleu',
                '5',
                'Cross Guild',
            ),
            'text' => '[Jouée] Si vous avez 5 cartes ou moins dans votre main, piochez 2 cartes.',
            'trigger' => null,
        ]];
    }

    #[DataProvider('parallels')]
    public function test_a_parallel_prints_its_card_and_another_image(string $parallel, string $card): void
    {
        $printed = self::printing($parallel)->toArray('622116', 'fr');
        $base = self::printing($card)->toArray('622116', 'fr');

        self::assertSame($card, $printed['number']);
        self::assertNotSame($base['image'], $printed['image']);
        self::assertStringEndsWith("/{$parallel}.webp?261016", self::printing($parallel)->image);
        unset($printed['id'], $printed['image'], $base['id'], $base['image']);
        self::assertSame($base, $printed);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function parallels(): iterable
    {
        foreach (['OP16-001', 'OP16-021', 'OP16-022', 'OP16-034'] as $card) {
            yield "{$card}_p1" => ["{$card}_p1", $card];
        }
    }

    public function test_no_value_carries_markup_an_entity_or_layout_whitespace(): void
    {
        $page = new OnePieceCardListPage();
        $values = array_map(static fn (CardListSet $set): string => $set->label, $page->sets(self::html()));
        foreach ($page->printings(self::html())->printings as $printing) {
            foreach ($printing->toArray('622116', 'fr') as $value) {
                if (\is_string($value)) {
                    $values[] = $value;
                }
            }
        }

        foreach ($values as $value) {
            self::assertDoesNotMatchRegularExpression('/[<>]|&[#a-zA-Z0-9]+;|[\t\r\f]|  |^\s|\s$| \n|\n /u', $value);
        }
        // 39 labels, 19 strings of 10 printings (the series and the language included), less the nine `trigger` that
        // are null; no printing of the fixture has a note.
        self::assertCount(39 + 10 * 19 - 9, $values);
    }

    public function test_the_whitespace_rule_folds_layout_and_keeps_a_no_break_space(): void
    {
        $block = OnePieceCardListPageBlocks::block(['text' => "<h3>Effet</h3>\r\n\t  [Activation&nbsp;: Principale]"
            . "   un\t\ttexte <b>en  gras</b>  <br>\r\n   [Jouée]  suite.<br><br>fin  \r\n  "]);
        $reading = (new OnePieceCardListPage())->printings(OnePieceCardListPageBlocks::page($block));

        self::assertSame([], $reading->reports);
        self::assertSame(
            "[Activation" . self::NBSP . ": Principale] un texte en gras\n[Jouée] suite.\n\nfin",
            $reading->printings[0]->text,
        );
        self::assertNull($reading->printings[0]->trigger);
    }

    /**
     * @param array<string, string|null> $changes
     * @param list<string>               $reasons
     */
    #[DataProvider('mutilations')]
    public function test_a_mutilated_block_is_reported_with_its_id_never_skipped(
        array $changes,
        string $id,
        array $reasons,
    ): void {
        $page = OnePieceCardListPageBlocks::page(
            OnePieceCardListPageBlocks::block(['id' => 'XX01-001']),
            OnePieceCardListPageBlocks::block($changes),
        );
        $reading = (new OnePieceCardListPage())->printings($page);

        self::assertCount(1, $reading->printings);
        self::assertSame('XX01-001', $reading->printings[0]->id);
        self::assertCount(1, $reading->reports);
        self::assertSame($id, $reading->reports[0]->id);
        self::assertSame(1, $reading->reports[0]->position);
        self::assertSame($reasons, $reading->reports[0]->reasons);
    }

    /**
     * @return iterable<string, array{array<string, string|null>, string, list<string>}>
     */
    public static function mutilations(): iterable
    {
        yield 'a field absent' => [['power' => null], 'XX01-002', ['.power absent']];
        yield 'a field twice' => [
            ['counter' => '<h3>Contre</h3>-</div><div class="counter"><h3>Contre</h3>1000'],
            'XX01-002',
            ['.counter présent 2 fois'],
        ];
        yield 'an empty id' => [['id' => ''], '', ['identifiant vide']];
        yield 'an .infoCol of two spans' => [
            ['infoCol' => '<span>XX01-002</span> | <span>C</span>'],
            'XX01-002',
            ['.infoCol porte 2 <span>, 3 attendus'],
        ];
        yield 'a value without its label' => [
            ['power' => '5000'],
            'XX01-002',
            ['.power porte 0 libellé <h3>, 1 attendu'],
        ];
        yield 'two triggers' => [
            ['trigger' => '<h3>T</h3>a</div><div class="trigger"><h3>T</h3>b'],
            'XX01-002',
            ['.trigger présent 2 fois'],
        ];
        yield 'no image' => [['image' => null], 'XX01-002', ['.frontCol porte 0 img[data-src], 1 attendue']];
        yield 'two extensions' => [
            ['getInfo' => '<h3>Extension</h3>-A- [XX-01]</div><div class="getInfo"><h3>Extension</h3>-B- [XX-02]'],
            'XX01-002',
            ['.getInfo présent 2 fois'],
        ];
        yield 'two notes' => [
            ['getInfo' => '<h3>Extension</h3>-A- [XX-01]</div>' . self::NOTE . self::NOTE . '<div>'],
            'XX01-002',
            ['.remarks présent 2 fois'],
        ];
        yield 'a note without its link' => [
            ['getInfo' => '<h3>Extension</h3>-A- [XX-01]</div><div class="getInfo remarks"><h3>Notes</h3>Errata'],
            'XX01-002',
            ['.remarks porte 0 a[href], 1 attendu'],
        ];
        yield 'every defect at once' => [
            ['id' => '', 'cardName' => null, 'cost' => null],
            '',
            ['identifiant vide', '.cardName absent', '.cost absent'],
        ];
    }

    /**
     * The seven blocks the 4.1 reported (`.getInfo présent 2 fois`), copied as served on 2026-11-15: each is READ,
     * its extension is the `.getInfo` that is not `.remarks`, and its note is the errata link, made absolute.
     */
    public function test_the_seven_blocks_with_an_errata_note_are_read_with_their_note(): void
    {
        $reading = (new OnePieceCardListPage())->printings((string) file_get_contents(self::ERRATA));
        $notes = [];
        foreach ($reading->printings as $printing) {
            $notes[$printing->id] = [$printing->extension, $printing->note?->text, $printing->note?->url];
        }

        $errata = "Cartes Errata\u{200B}";
        $site = 'https://fr.onepiece-cardgame.com';
        self::assertSame([], $reading->reports);
        self::assertSame([
            'OP14-009' => ["-LES SEPT DE LA MER D'AZUR- [OP14-EB04]", $errata, "{$site}/topics/notice-op14-009.php"],
            'OP14-009_p1' => ["-LES SEPT DE LA MER D'AZUR- [OP14-EB04]", $errata, "{$site}/topics/notice-op14-009.php"],
            'OP13-057' => ['-SUCCESSEURS-[OP-13]', $errata, "{$site}/news/notice_op13-057.html"],
            'OP13-077' => ['-SUCCESSEURS-[OP-13]', $errata, "{$site}/topics/notice_op13.php"],
            'OP10-042' => ['-SANG ROYAL- [OP-10]', $errata, "{$site}/rules/errata_card/#errata_01"],
            'OP10-042_p1' => ['-SANG ROYAL- [OP-10]', $errata, "{$site}/rules/errata_card/#errata_01"],
            'ST29-016' => ['-EGG HEAD-[ST-29]', $errata, "{$site}/topics/notice-st29.php"],
        ], $notes);
    }

    public function test_a_block_without_a_note_has_a_null_note(): void
    {
        self::assertNull(self::printing('OP16-001')->note);
        self::assertNull(self::printing('OP16-001')->toArray('622116', 'fr')['note']);
    }

    public function test_the_image_url_is_made_absolute_against_the_page(): void
    {
        $reading = (new OnePieceCardListPage())->printings(
            OnePieceCardListPageBlocks::page(OnePieceCardListPageBlocks::block([])),
            'https://example.test/a/cardlist/',
        );

        self::assertSame('https://example.test/a/images/cardlist/card/XX01-002.webp?1', $reading->printings[0]->image);
        self::assertSame(
            'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp?261016',
            self::printing('OP16-001')->image,
        );
    }

    public function test_a_page_without_the_selector_is_refused(): void
    {
        $this->expectException(\RuntimeException::class);

        (new OnePieceCardListPage())->sets('<html><body><p>rien</p></body></html>');
    }

    /**
     * @return array<int, string> keyed by series id, an integer key as PHP makes it
     */
    private static function labels(): array
    {
        $labels = [];
        foreach ((new OnePieceCardListPage())->sets(self::html()) as $set) {
            $labels[(int) $set->seriesId] = $set->label;
        }

        return $labels;
    }

    private static function printing(string $id): CardListPrinting
    {
        foreach ((new OnePieceCardListPage())->printings(self::html())->printings as $printing) {
            if ($printing->id === $id) {
                return $printing;
            }
        }
        self::fail("{$id} n'est pas dans la fixture");
    }

    private static function html(): string
    {
        return (string) file_get_contents(self::FIXTURE);
    }
}
