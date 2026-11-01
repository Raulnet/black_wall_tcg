<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InvalidDeckListException;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;

/**
 * A riftbound.gg list → the format of `Resources/Decks/*.txt`, text to text at a given corpus
 * (task-236, T2 ; `docs/guideline-ia-coach.md` §9.4).
 *
 * - **the code resolves, the name never does** (`RiftboundDeckCardResolver#resolution-par-code`);
 * - **the section comes from the card type** (`RiftboundGroupResolver::deduce()`, 103.2-103.5),
 *   `Side Board:` → `sideboard` whatever the type; a token (no section) is a refusal;
 * - **the Chosen Champion** (103.3.a.2) is the champion unit of the main deck carrying a champion
 *   tag of the Legend. Exactly one candidate → one copy moves to `Champion:`, its other copies stay
 *   in `MainDeck:`. Zero or several → a refusal that lists the candidates, never a pick
 *   (missing data → ask, `.junie/agent.riftbound.json`); `$champion` is the caller's answer, and
 *   it can only name one of the candidates;
 * - **the output** uses the parser's `HEADERS` and `EXPORT_ORDER`, prints no empty section, keeps
 *   the source order inside a section and merges a `(card, section)` printed twice. A legend is
 *   written `<tag>, <title>` with ` - Starter` dropped, the way every list of the folder writes it
 *   (`Viktor, Herald of the Arcane`, `Annie, Dark Child`); any other card under its corpus name.
 *
 * It never throws and never writes: refusals are collected (`RiftboundGgConversionReport`), and
 * deciding what to do with them belongs to the caller — the command, or later the deck builder
 * (`RiftboundImportReview` could call it before its own review without a line changing here).
 */
final readonly class RiftboundGgDeckListConverter
{
    public function __construct(
        private RiftboundGgDeckListReader $reader,
        private RiftboundDeckCardResolver $resolver,
        private RiftboundGroupResolver $groups,
    ) {
    }

    public function convert(Game $game, string $text, ?string $champion = null): RiftboundGgConversionReport
    {
        try {
            $entries = $this->reader->read($text);
        } catch (InvalidDeckListException $exception) {
            return new RiftboundGgConversionReport('', [['line' => null, 'reason' => $exception->getMessage()]], [], []);
        }

        $this->resolver->prime($game);
        $refusals = [];
        $notes = [];
        $rows = [];
        foreach ($entries as $entry) {
            $row = $this->row($entry, $refusals, $notes);
            if ($row !== null) {
                $rows[] = $row;
            }
        }

        if ($refusals === []) {
            $rows = $this->withChampion($rows, $champion, $refusals);
        }

        $counts = $this->counts($rows);

        return new RiftboundGgConversionReport(
            $refusals === [] ? $this->render($rows) : '',
            $refusals,
            $notes,
            $counts,
        );
    }

    /**
     * @param array{line: int, quantity: int, name: string, code: string, side: bool} $entry
     * @param list<array{line: ?int, reason: string}>                                   $refusals
     * @param list<array{line: int, code: string, name: string, printing: string}>      $notes
     * @return array{line: int, quantity: int, card: CardRiftbound, section: string}|null
     */
    private function row(array $entry, array &$refusals, array &$notes): ?array
    {
        try {
            $card = $this->resolver->resolveByCode($entry['code']);
        } catch (InvalidDeckListException $exception) {
            $refusals[] = ['line' => $entry['line'], 'reason' => $exception->getMessage()];

            return null;
        }

        if ($card === null) {
            $refusals[] = ['line' => $entry['line'], 'reason' => sprintf(
                'Code "%s" ("%s") matches no imported card',
                $entry['code'],
                $entry['name'],
            )];

            return null;
        }

        // A token is refused in the sideboard too: `Side Board:` overrides the section, never the
        // question of whether a deck is built from the card at all.
        $section = $this->groups->deduce($card);
        if ($section === null) {
            $refusals[] = ['line' => $entry['line'], 'reason' => sprintf(
                '"%s" (%s) is not a card a deck is built from',
                (string) $card->getName(),
                $entry['code'],
            )];

            return null;
        }

        $section = $entry['side'] ? RiftboundGroupResolver::SIDEBOARD : $section;
        $byName = $this->resolver->resolve((string) $card->getName());
        if ($byName !== null && $byName->getOriginId() !== $card->getOriginId()) {
            $notes[] = [
                'line' => $entry['line'],
                'code' => $entry['code'],
                'name' => (string) $card->getName(),
                'printing' => (string) $byName->getOriginId(),
            ];
        }

        return ['line' => $entry['line'], 'quantity' => $entry['quantity'], 'card' => $card, 'section' => $section];
    }

    /**
     * 103.3.a.2 — one copy of the single candidate becomes the Chosen Champion.
     *
     * @param list<array{line: int, quantity: int, card: CardRiftbound, section: string}> $rows
     * @param list<array{line: ?int, reason: string}>                                     $refusals
     * @return list<array{line: int, quantity: int, card: CardRiftbound, section: string}>
     */
    private function withChampion(array $rows, ?string $champion, array &$refusals): array
    {
        $legends = array_values(array_filter($rows, static fn (array $row): bool
            => $row['section'] === RiftboundGroupResolver::LEGEND));
        $copies = array_sum(array_column($legends, 'quantity'));
        if ($copies !== 1) {
            $refusals[] = ['line' => null, 'reason' => sprintf('A deck holds exactly one Legend, the list has %d', $copies)];

            return $rows;
        }

        $candidates = $this->candidates($rows, $legends[0]['card'], $champion);
        if (count($candidates) !== 1) {
            $refusals[] = ['line' => null, 'reason' => sprintf(
                'Exactly one champion unit tagged like the Legend must be the Chosen Champion, %d found%s%s',
                count($candidates),
                $candidates === [] ? '' : ': ' . implode(', ', $candidates),
                $champion === null ? '' : sprintf(' (asked for "%s")', $champion),
            )];

            return $rows;
        }

        return $this->promote($rows, $candidates[0]);
    }

    /**
     * The names of the main-deck champion units sharing a tag with the Legend — narrowed to the
     * one the caller named, when it did.
     *
     * @param list<array{line: int, quantity: int, card: CardRiftbound, section: string}> $rows
     * @return list<string>
     */
    private function candidates(array $rows, CardRiftbound $legend, ?string $champion): array
    {
        $tags = $this->groups->tags($legend);
        $names = [];
        foreach ($rows as $row) {
            $card = $row['card'];
            if ($row['section'] === RiftboundGroupResolver::MAIN
                && $this->groups->isChampionUnit($card)
                && array_intersect($this->groups->tags($card), $tags) !== []) {
                $names[] = (string) $card->getName();
            }
        }

        $names = array_values(array_unique($names));
        if ($champion === null) {
            return $names;
        }

        $wanted = [mb_strtolower(trim($champion)), mb_strtolower((string) $this->resolver->resolve($champion)?->getName())];

        return array_values(array_filter($names, static fn (string $name): bool
            => in_array(mb_strtolower($name), $wanted, true)));
    }

    /**
     * @param list<array{line: int, quantity: int, card: CardRiftbound, section: string}> $rows
     * @return list<array{line: int, quantity: int, card: CardRiftbound, section: string}>
     */
    private function promote(array $rows, string $name): array
    {
        foreach ($rows as $index => $row) {
            if ($row['section'] !== RiftboundGroupResolver::MAIN || (string) $row['card']->getName() !== $name) {
                continue;
            }

            $rows[] = ['line' => $row['line'], 'quantity' => 1, 'card' => $row['card'], 'section' => RiftboundGroupResolver::CHAMPION];
            unset($rows[$index]);
            if ($row['quantity'] > 1) {
                $rows[$index] = ['quantity' => $row['quantity'] - 1] + $row;
            }

            break;
        }

        return array_values($rows);
    }

    /**
     * @param list<array{line: int, quantity: int, card: CardRiftbound, section: string}> $rows
     */
    private function render(array $rows): string
    {
        $blocks = [];
        foreach (RiftboundDeckListParser::EXPORT_ORDER as $section) {
            $lines = [];
            foreach ($rows as $row) {
                if ($row['section'] === $section) {
                    $name = $this->printedName($row['card'], $section);
                    $lines[$name] = ($lines[$name] ?? 0) + $row['quantity'];
                }
            }

            if ($lines === []) {
                continue;
            }

            $block = RiftboundDeckListParser::HEADERS[$section] . ':';
            foreach ($lines as $name => $quantity) {
                $block .= sprintf("\n%d %s", $quantity, $name);
            }

            $blocks[] = $block;
        }

        return implode("\n\n", $blocks) . "\n";
    }

    /**
     * `<tag>, <title>` for a Legend, the corpus name otherwise. The tag kept is the first one the
     * resolver reads back to this very card; none does → the corpus name, which resolves head-on.
     * The tag is written by its LABEL (`Rek'Sai`), not by the slug `RiftboundGroupResolver::tags()`
     * compares on (`rek-sai`).
     */
    private function printedName(CardRiftbound $card, string $section): string
    {
        $name = (string) $card->getName();
        if ($section !== RiftboundGroupResolver::LEGEND) {
            return $name;
        }

        $title = preg_replace('/\s*-\s*Starter$/i', '', $name) ?? $name;
        $parts = explode(', ', $title, 2);
        $title = count($parts) === 2 ? $parts[1] : $title;

        foreach ($this->tagLabels($card) as $tag) {
            $written = sprintf('%s, %s', $tag, $title);
            if ($this->resolver->resolve($written)?->getName() === $name) {
                return $written;
            }
        }

        return $name;
    }

    /**
     * @return list<string>
     */
    private function tagLabels(CardRiftbound $card): array
    {
        $labels = [];
        foreach ($card->getClassifications() as $classification) {
            if ($classification->getCategory() === Classification::CATEGORY_TAG) {
                $labels[] = (string) $classification->getName();
            }
        }

        return $labels;
    }

    /**
     * @param list<array{line: int, quantity: int, card: CardRiftbound, section: string}> $rows
     * @return array<string, int>
     */
    private function counts(array $rows): array
    {
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['section']] = ($counts[$row['section']] ?? 0) + $row['quantity'];
        }

        return $counts;
    }
}
