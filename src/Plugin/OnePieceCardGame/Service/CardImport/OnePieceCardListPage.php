<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **Reads ONE page of the official card list and returns its data AS PRINTED** (one-piece E1/2.1.1, ADR 0182) —
 * pure: HTML in, value objects out, no network, no database, no interpretation.
 *
 * **The page's language is its caller's** (E1/2.1.5, ADR 0199): `new self()` reads the French list, `new self('en')`
 * the English one, which the Sets the French list does not serve are taken from, `new self('asia-en')` the Asian
 * English one, which only the numbers neither of the two others serves are taken from (4.1.2). The caller names a
 * LIST — the `source` of the Sets its selector names —, and a list is printed in a language
 * ({@see self::languageOf()}): the Asian English list prints English words, so its printings are `en`, its Sets
 * `asia-en`. The lists render the same markup — the same classes, the same `<h3>` per field — with their own labels
 * and values; the language is never guessed from the content. It names the list's page URL ({@see self::PAGE_URLS}),
 * against which every relative URL is resolved, and the `source` of the Sets its selector names. A list without a
 * page URL is refused at construction.
 *
 * The page is what `POST https://fr.onepiece-cardgame.com/cardlist/` (`freewords=&series={id}`) renders: a
 * `<select name="series">` listing the Sets, and one `<dl class="modalCol" id="…">` block per printing. Where each
 * characteristic sits in a block is the table of the 0.1 (`#mesures-e1-0-1`); how a value is read off its element —
 * the `<h3>` label dropped, `<br>` as `\n`, layout whitespace folded, a no-break space kept — is
 * {@see CardListText}.
 *
 * This class knows the page's MARKUP (its classes, its `<h3>` labels as a position), never the game's vocabulary:
 * no enum of `Entity/`, no dictionary, no category or colour compared to anything. A `-` stays `-`, `Vert/Bleu`
 * stays `Vert/Bleu`. Turning those into the normalized corpus (1.2) is the normalizer's (2.1); fetching the page is
 * the command's (4.1); its result is serialized by {@see OnePieceCardsRaw}.
 *
 * A block is READ or REPORTED, never skipped: an expected element absent or present twice (`.infoCol`,
 * `.cardName`, the nine labelled fields, `.frontCol`), a labelled field without exactly one `<h3>`, an `.infoCol`
 * without three `<span>`, a `.frontCol` without exactly one `img[data-src]`, more than one `.trigger`, more than one
 * note, a note without exactly one `<h3>` and one `a[href]`, or an empty `id` — each is a reason of
 * {@see CardListBlockReport}, all of them listed.
 *
 * **The note** (one-piece E1/2.1.2, ADR 0187): the source adds to a few blocks
 * `<div class="getInfo remarks"><h3>Notes</h3><a href='…'>Cartes Errata</a></div>`, whose class also holds
 * `getInfo`. The extension is therefore the `.getInfo` that is NOT `.remarks`, and the `.remarks` element, when there
 * is one, is the printing's note: its text and its links made absolute ({@see CardListNote}) — one link at least, and
 * every one kept: the English list prints two on five blocks (`OP01-016`, 2.1.5, ADR 0202).
 */
final readonly class OnePieceCardListPage
{
    /** The page every relative URL of the French list is resolved against. */
    public const PAGE_URL = 'https://fr.onepiece-cardgame.com/cardlist/';
    /** The language of the list {@see self::PAGE_URL} serves (`OnePieceCardLanguage`, 1.2.1): its Sets' `source`. */
    public const LANGUAGE = 'fr';
    /** The language of the English list (2.1.5, ADR 0199). */
    public const ENGLISH = 'en';
    /** The Asian English list (4.1.2, ADR 0314): English text, the images of the Japanese printings. */
    public const ASIA_ENGLISH = 'asia-en';
    /** Each list's page, by the list: the base of its relative URLs. */
    public const PAGE_URLS = [
        self::LANGUAGE => self::PAGE_URL,
        self::ENGLISH => 'https://en.onepiece-cardgame.com/cardlist/',
        self::ASIA_ENGLISH => 'https://asia-en.onepiece-cardgame.com/cardlist/',
    ];
    /** The language a list prints in, when it is not its own name (`OnePieceCardLanguage`). */
    private const LANGUAGES = [self::ASIA_ENGLISH => self::ENGLISH];

    /** The labelled fields of a block read exactly once each: printing property => class of its element. */
    private const FIELDS = [
        'cost' => 'cost', 'attribute' => 'attribute', 'power' => 'power', 'counter' => 'counter',
        'color' => 'color', 'block' => 'block', 'types' => 'feature', 'text' => 'text', 'extension' => 'getInfo',
    ];
    private const BLOCKS = '//dl[contains(concat(" ", normalize-space(@class), " "), " modalCol ")]';
    private const BY_CLASS = './/*[contains(concat(" ", normalize-space(@class), " "), " %s ")]';
    /** A class read only on the elements that do not ALSO carry the other: `.getInfo` but not `.remarks`. */
    private const EXCLUDED = ['getInfo' => 'remarks'];
    private const NOT_CLASS = ' and not(contains(concat(" ", normalize-space(@class), " "), " %s "))]';
    private const NOTE = 'remarks';
    private const LINK = './/a[normalize-space(@href) != ""]';
    private const IMAGE = './/img[normalize-space(@data-src) != ""]';
    private const INFO_SPANS = 3;

    /**
     * @param string $language the language of the list the pages read come from — a key of {@see self::PAGE_URLS}
     */
    public function __construct(private string $language = self::LANGUAGE)
    {
        if (!isset(self::PAGE_URLS[$language])) {
            throw new \InvalidArgumentException(\sprintf(
                'Aucune liste officielle en « %s » : %s attendues.',
                $language,
                implode(', ', array_keys(self::PAGE_URLS)),
            ));
        }
    }

    /** The language of the list this page reads: the list its caller named, or the language that list prints in. */
    public function language(): string
    {
        return self::languageOf($this->language);
    }

    /** The language a list of {@see self::PAGE_URLS} prints in — `asia-en` prints English (4.1.2). */
    public static function languageOf(string $list): string
    {
        return self::LANGUAGES[$list] ?? $list;
    }

    /** The page of that list, every relative URL of a block is resolved against it. */
    public function pageUrl(): string
    {
        return self::PAGE_URLS[$this->language];
    }

    /**
     * The Sets of the selector, in page order, their `source` the page's language. An option whose `value` is empty
     * or missing — the placeholder (`Enregistrement`, `Recording`) and the `TOUT` / `ALL` of the source — names no Set
     * and is left out.
     *
     * @return list<CardListSet>
     */
    public function sets(string $html): array
    {
        $xpath = CardListText::load($html);
        $selects = CardListText::elements($xpath, '//select[@name="series"]');
        if (count($selects) !== 1) {
            throw new \RuntimeException(\sprintf(
                'La page porte %d sélecteur <select name="series">, 1 attendu.',
                count($selects),
            ));
        }
        $sets = [];
        foreach (CardListText::elements($xpath, './option', $selects[0]) as $option) {
            $value = trim($option->getAttribute('value'));
            if ($value !== '') {
                $sets[] = new CardListSet($value, CardListText::ofMarkup($option->textContent), $this->language);
            }
        }

        return $sets;
    }

    /**
     * One answer per `<dl class="modalCol">` block, in page order: read, or reported with why. Relative URLs are
     * resolved against `$pageUrl`, the page of the list by default ({@see self::pageUrl()}).
     */
    public function printings(string $html, ?string $pageUrl = null): CardListReading
    {
        $pageUrl ??= $this->pageUrl();
        $xpath = CardListText::load($html);
        $printings = [];
        $reports = [];
        foreach (CardListText::elements($xpath, self::BLOCKS) as $position => $dl) {
            $read = $this->block($xpath, $dl, $pageUrl);
            if ($read instanceof CardListPrinting) {
                $printings[] = $read;
            } else {
                $reports[] = new CardListBlockReport($dl->getAttribute('id'), $position, $read);
            }
        }

        return new CardListReading($printings, $reports);
    }

    /**
     * @return CardListPrinting|list<string> the printing, or every reason the block is not one
     */
    private function block(\DOMXPath $xpath, \DOMElement $dl, string $pageUrl): CardListPrinting|array
    {
        $reasons = [];
        $id = trim($dl->getAttribute('id'));
        if ($id === '') {
            $reasons[] = 'identifiant vide';
        }
        $info = $this->infoSpans($xpath, $dl, $reasons);
        $name = $this->one($xpath, $dl, 'cardName', false, $reasons);
        $fields = [];
        foreach (self::FIELDS as $property => $class) {
            $fields[$property] = $this->one($xpath, $dl, $class, true, $reasons);
        }
        $triggers = CardListText::elements($xpath, sprintf(self::BY_CLASS, 'trigger'), $dl);
        $trigger = $triggers === [] ? null : $this->one($xpath, $dl, 'trigger', true, $reasons);
        $image = $this->image($xpath, $dl, $reasons);
        $note = $this->note($xpath, $dl, $pageUrl, $reasons);
        $values = array_map(static fn (?\DOMElement $field): string => $field === null
            ? '' : CardListText::ofElement($field), $fields);
        if ($reasons !== [] || $info === null || $name === null || $image === null || $fields['cost'] === null) {
            return $reasons;
        }
        $costLabel = CardListText::elements($xpath, './h3', $fields['cost'])[0] ?? $fields['cost'];

        return new CardListPrinting(
            $id,
            $info[0],
            $info[1],
            $info[2],
            CardListText::ofElement($name),
            CardListText::ofElement($costLabel),
            $values['cost'],
            $values['attribute'],
            $values['power'],
            $values['counter'],
            $values['color'],
            $values['block'],
            $values['types'],
            $values['text'],
            $trigger === null ? null : CardListText::ofElement($trigger),
            $values['extension'],
            $note,
            CardListImageUrl::absolute(trim($image->getAttribute('data-src')), $pageUrl),
        );
    }

    /**
     * @param list<string> $reasons
     *
     * @return list<string>|null the three `<span>` of `.infoCol`: number, rarity, category
     */
    private function infoSpans(\DOMXPath $xpath, \DOMElement $dl, array &$reasons): ?array
    {
        $info = $this->one($xpath, $dl, 'infoCol', false, $reasons);
        if ($info === null) {
            return null;
        }
        $spans = array_map(CardListText::ofElement(...), CardListText::elements($xpath, './span', $info));
        if (count($spans) !== self::INFO_SPANS) {
            $reasons[] = \sprintf('.infoCol porte %d <span>, %d attendus', count($spans), self::INFO_SPANS);

            return null;
        }

        return $spans;
    }

    /**
     * The block's only element of that class — its only `<h3>` label too when `$labelled` — or `null` and a reason.
     *
     * @param list<string> $reasons
     */
    private function one(
        \DOMXPath $xpath,
        \DOMElement $dl,
        string $class,
        bool $labelled,
        array &$reasons,
    ): ?\DOMElement {
        $found = CardListText::elements($xpath, self::byClass($class), $dl);
        if (count($found) !== 1) {
            $reasons[] = $found === [] ? ".{$class} absent" : \sprintf('.%s présent %d fois', $class, count($found));

            return null;
        }
        $labels = count(CardListText::elements($xpath, './h3', $found[0]));
        if ($labelled && $labels !== 1) {
            $reasons[] = \sprintf('.%s porte %d libellé <h3>, 1 attendu', $class, $labels);
        }

        return $found[0];
    }

    /**
     * The block's note, `null` when it has none: one `.remarks` at most, labelled by one `<h3>`, with one link at least
     * — every one kept, in order.
     *
     * @param list<string> $reasons
     */
    private function note(\DOMXPath $xpath, \DOMElement $dl, string $pageUrl, array &$reasons): ?CardListNote
    {
        if (CardListText::elements($xpath, sprintf(self::BY_CLASS, self::NOTE), $dl) === []) {
            return null;
        }
        $note = $this->one($xpath, $dl, self::NOTE, true, $reasons);
        if ($note === null) {
            return null;
        }
        $links = CardListText::elements($xpath, self::LINK, $note);
        if ($links === []) {
            $reasons[] = \sprintf('.%s porte 0 a[href], 1 attendu', self::NOTE);

            return null;
        }
        $urls = [];
        foreach ($links as $link) {
            $urls[] = CardListImageUrl::absolute(trim($link->getAttribute('href')), $pageUrl);
        }

        return new CardListNote(CardListText::ofElement($note), $urls[0], array_slice($urls, 1));
    }

    private static function byClass(string $class): string
    {
        $query = sprintf(self::BY_CLASS, $class);
        if (!isset(self::EXCLUDED[$class])) {
            return $query;
        }
        $excluded = sprintf(self::NOT_CLASS, self::EXCLUDED[$class]);

        return substr($query, 0, -1) . $excluded;
    }

    /**
     * @param list<string> $reasons
     */
    private function image(\DOMXPath $xpath, \DOMElement $dl, array &$reasons): ?\DOMElement
    {
        $front = $this->one($xpath, $dl, 'frontCol', false, $reasons);
        if ($front === null) {
            return null;
        }
        $images = CardListText::elements($xpath, self::IMAGE, $front);
        if (count($images) !== 1) {
            $reasons[] = \sprintf('.frontCol porte %d img[data-src], 1 attendue', count($images));

            return null;
        }

        return $images[0];
    }
}
