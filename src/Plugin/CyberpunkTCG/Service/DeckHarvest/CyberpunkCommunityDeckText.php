<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckList;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListHeading;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListRefusal;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDomainCode;

/**
 * A community deck → the text of its list, in the plugin's format (`document/deck/README.md`), or its refusal.
 *
 * Refused: a deck the source calls invalid, of another format than `standard`, without its cards, without a name, whose
 * name carries its author's ({@see CyberpunkCommunityDeck}), or with a card the tracked corpus does not know. The text
 * is then **read back** by the plugin's own parser and judged by its checklist, without a database: a line refused, a
 * count that differs, a rule failed or left open refuses the deck too. The hand-curated banlist lives in base and is
 * therefore not read here; `cyberpunk:decks:import --community` reads it.
 */
final readonly class CyberpunkCommunityDeckText
{
    public const string FORMAT = 'standard';

    /** The comment carrying the source's UUID, by which a file is found again. */
    public const string ID_LINE = '// Deck: ';

    /** The comment carrying the source's `updated_at`, by which a file is known to be behind. */
    public const string DATE_LINE = '// Updated: ';

    private const array SECTIONS = ['legends' => 'Legends', 'deck' => null, 'sideboard' => 'Sideboard'];

    private const array TYPES = ['Unit' => 'Units', 'Gear' => 'Gears', 'Program' => 'Programs'];

    public function __construct(
        private CyberpunkPrintedCards $cards,
        private CyberpunkDeckListParser $parser,
        private CyberpunkDeckLegality $legality,
        private CyberpunkListDomains $domains,
    ) {
    }

    /**
     * The domain code its file and its title carry, read from its Legends.
     *
     * @throws CyberpunkCommunityDeckRefused
     */
    public function domains(CyberpunkCommunityDeck $deck): CyberpunkDomainCode
    {
        $reasons = $this->refusals($deck);
        if ([] !== $reasons) {
            throw new CyberpunkCommunityDeckRefused($reasons);
        }
        $legends = [];
        foreach ($this->headings($deck->zones ?? [])['Legends'] as $name => $quantity) {
            array_push($legends, ...array_fill(0, $quantity, $name));
        }
        try {
            return $this->domains->ofLegends($legends);
        } catch (\InvalidArgumentException $unreadable) {
            throw new CyberpunkCommunityDeckRefused([$unreadable->getMessage()]);
        }
    }

    /**
     * @param string $title the deck's name, made unique by {@see CyberpunkCommunityDeckShelf::title()}
     *
     * @throws CyberpunkCommunityDeckRefused
     */
    public function of(CyberpunkCommunityDeck $deck, string $title): string
    {
        $reasons = $this->refusals($deck);
        if ([] !== $reasons) {
            throw new CyberpunkCommunityDeckRefused($reasons);
        }
        $lines = ['# '.$title, '', self::ID_LINE.$deck->id, self::DATE_LINE.$deck->updatedAt];
        foreach ($this->headings($deck->zones ?? []) as $heading => $cards) {
            if ([] !== $cards) {
                array_push($lines, '', \sprintf('// %s (%d)', $heading, array_sum($cards)));
                foreach ($cards as $name => $quantity) {
                    $lines[] = $quantity.' '.$name;
                }
            }
        }
        $text = implode("\n", $lines)."\n";
        $this->readBack($text, $title);

        return $text;
    }

    /** @return list<string> */
    private function refusals(CyberpunkCommunityDeck $deck): array
    {
        $served = $deck->valid && self::FORMAT === $deck->format;

        return array_keys(array_filter([
            'invalide selon la source' => !$deck->valid,
            \sprintf('format « %s »', $deck->format) => self::FORMAT !== $deck->format,
            'détail du deck absent' => $served && null === $deck->zones,
            'sans nom' => '' === $deck->name,
            'son nom porte celui de son auteur' => $deck->namesItsAuthor(),
        ]));
    }

    /**
     * The cards under the headings of a list, in the source's order, a card on two lines added up.
     *
     * @param array<string, list<array{quantity: int, name: string}>> $zones
     *
     * @return array<string, array<string, int>> heading => display name => quantity
     */
    private function headings(array $zones): array
    {
        $headings = array_fill_keys(['Legends', ...array_values(self::TYPES), 'Sideboard'], []);
        $issues = [];
        foreach ($zones as $zone => $lines) {
            foreach ($lines as ['quantity' => $quantity, 'name' => $name]) {
                $card = $this->cards->find($name);
                $type = (string) $card?->getCardType();
                $heading = self::SECTIONS[$zone] ?? self::TYPES[$type] ?? null;
                $issue = match (true) {
                    null === $card => \sprintf('carte inconnue du corpus : « %s »', $name),
                    !\array_key_exists($zone, self::SECTIONS) => \sprintf('zone inconnue : « %s »', $zone),
                    null === $heading, ('legends' === $zone) !== (CyberpunkDeckSection::LEGEND_TYPE === $type)
                        => \sprintf('« %s » (%s) n\'a pas sa place dans la zone « %s »', $name, $type, $zone),
                    default => null,
                };
                if (null !== $issue) {
                    $issues[$issue] = $issue;
                    continue;
                }
                $printed = (string) $card->getName();
                $headings[(string) $heading][$printed] = ($headings[(string) $heading][$printed] ?? 0) + $quantity;
            }
        }
        if ([] !== $issues) {
            throw new CyberpunkCommunityDeckRefused(array_values($issues));
        }

        return $headings;
    }

    private function readBack(string $text, string $title): void
    {
        $list = $this->parser->parse($text);
        $reasons = [
            ...($list->title === $title ? [] : ['titre relu autrement']),
            ...array_map(
                static fn (CyberpunkDeckListRefusal $line): string => \sprintf('ligne « %s » refusée', $line->text),
                $list->refusals,
            ),
            ...array_map(
                static fn (CyberpunkDeckListHeading $heading): string => 'compte faux sous '.$heading->heading,
                $list->countGaps(),
            ),
            ...$this->illegal($list),
        ];
        if ([] !== $reasons) {
            throw new CyberpunkCommunityDeckRefused($reasons);
        }
    }

    /** @return list<string> the lines of the checklist that do not pass */
    private function illegal(CyberpunkDeckList $list): array
    {
        $sections = [];
        foreach ($list->lines as $line) {
            $sections[$line->section->value][] = (new DeckCard())
                ->setCard($this->cards->find($line->displayName()))
                ->setSection($line->section->value)
                ->setQuantity($line->quantity);
        }
        $failed = array_filter(
            $this->legality->checks(new Deck(), $sections, self::FORMAT),
            static fn (LegalityCheck $check): bool => LegalityCheck::PASS !== $check->status,
        );

        return array_values(array_map(
            static fn (LegalityCheck $c): string => \sprintf('%s — %s', $c->rule ?? 'sans règle', $c->label),
            $failed,
        ));
    }
}
