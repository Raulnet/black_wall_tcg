<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The deck's coverage by the engine — one-piece E3/2.8, `engine_coverage`, documented in
 * `document/deck-analyse/kpi-engine-coverage.md`.
 *
 * **Read, never recomputed**: the engine's static reading is `onepiece:engine:coverage`, and the engine is Draft code
 * that nothing outside `Game/` may name (ADR 0250, `DraftGuardTest`). What this KPI reads is that reading's TRACKED
 * OUTPUT, `resources/engine-coverage/one_piece.json` — a data file, guarded by `make onepiece-engine-coverage
 * ARGS=--check` — card by card: its state (`jouable_en_entier`, `partielle`, `non_executee`, `sans_effet`), its
 * effects, those executable in full, and its remainders (the missing piece named), copied as the ledger writes them.
 *
 * The ledger covers the cards of the lists of `Resources/Decks/`: a card of the deck it does not hold is listed in
 * `not_in_ledger`, counted in no state. Without the file, the payload is « not measured », never a zero.
 */
final class OnePieceEngineCoverageKpi
{
    public const ID = 'engine_coverage';
    public const LEDGER = '/resources/engine-coverage/one_piece.json';
    public const STATES = ['jouable_en_entier', 'non_executee', 'partielle', 'sans_effet'];

    /** @var array<string, array<string, mixed>>|null */
    private ?array $cards = null;

    public function __construct(private readonly string $projectDir)
    {
    }

    /** @return array<string, mixed> */
    public function payload(OnePieceCompiledDeck $deck, OnePiecePopulation $population): array
    {
        $ledger = $this->ledger();
        if (null === $ledger) {
            return ['reason' => 'registre du moteur absent : make onepiece-engine-coverage',
                'status' => 'not_measured'];
        }
        $byState = array_fill_keys(self::STATES, ['cards' => 0, 'copies' => 0]);
        $cards = [];
        $missing = [];
        foreach ($this->deckCards($population) as $number => $copies) {
            $line = $ledger[$number] ?? null;
            $state = \is_array($line) ? (string) ($line['state'] ?? '') : '';
            if (!isset($byState[$state])) {
                $missing[] = $number;
                continue;
            }
            ++$byState[$state]['cards'];
            $byState[$state]['copies'] += $copies;
            $cards[] = ['copies' => $copies, 'effects' => (int) ($line['effects'] ?? 0),
                'executable' => (int) ($line['executable'] ?? 0), 'number' => $number,
                'remainders' => array_values((array) ($line['remainders'] ?? [])), 'state' => $state];
        }

        return [
            'by_state' => $byState,
            'cards' => $cards,
            'not_in_ledger' => $missing,
            'status' => 'measured',
            'unread' => $deck->isMeasured() ? $deck->unreadList() : null,
        ];
    }

    /** @return array<string, int> number => copies, the Leader first */
    private function deckCards(OnePiecePopulation $population): array
    {
        $cards = [(string) $population->leader->getCardNumber() => 1];
        foreach ($population->cards as $card) {
            $cards[$card->number] = $card->copies;
        }

        return $cards;
    }

    /** @return array<string, array<string, mixed>>|null */
    private function ledger(): ?array
    {
        if (null === $this->cards) {
            $file = $this->projectDir . self::LEDGER;
            if (!is_file($file)) {
                return null;
            }
            $document = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            $cards = \is_array($document) && \is_array($document['cards'] ?? null) ? $document['cards'] : [];
            $this->cards = array_filter($cards, 'is_array');
        }

        return $this->cards;
    }
}
