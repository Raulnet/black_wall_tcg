<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck\Interaction;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceCardInteractions;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionDemand;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionIndex;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionProvision;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionUnread;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceNodeSide;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceInteractionIndex` on the tracked corpus and the artifacts `onepiece:ast:generate` wrote — one-piece E8/2.1.
 *
 * The dictionary of the 1.1 names a witness card for each side a form is demanded on and for each provider: each one
 * is held here to make that demand, or that provision, through the index — the dictionary and the index cannot drift
 * apart in silence. The decisions are held on their cards: the composed key (ADR 0612), Wire (ADR 0621), Teach (the
 * open doubt), an opponent's printed characteristic (`withoutKey`), a card the compiler does not read whole.
 */
final class OnePieceInteractionIndexTest extends TestCase
{
    private OnePieceTrackedDecks $decks;
    private OnePieceInteractionIndex $index;

    protected function setUp(): void
    {
        self::assertTrue(OnePieceTrackedDecks::artifactsOnDisk(), 'make onepiece-ast-generate, onepiece-index-build');
        $this->decks = new OnePieceTrackedDecks();
        $this->index = OnePieceInteractionIndex::fromProjectDir(OnePieceTrackedDecks::PROJECT);
    }

    public function test_every_demand_witness_of_the_dictionary_demands_its_form_on_its_side(): void
    {
        $missed = [];
        foreach ($this->dictionary()['keys'] as $key) {
            foreach ((array) ($key['demand']['witnesses'] ?? []) as $side => $number) {
                $demands = $this->of((string) $number)->demandsOf($key['id'], OnePieceInteractionSide::from($side));
                if ([] === $demands) {
                    $missed[] = $key['id'] . ' ' . $side . ' ' . $number;
                }
            }
        }

        self::assertSame([], $missed);
    }

    public function test_every_provider_witness_of_the_dictionary_provides_its_form(): void
    {
        $missed = [];
        foreach ($this->dictionary()['keys'] as $key) {
            foreach ((array) ($key['providers'] ?? []) as $provider) {
                if ('rule' === $provider['by']) {
                    continue;
                }
                if ([] === $this->of((string) $provider['card'])->provisionsOf($key['id'], $provider['by'])) {
                    $missed[] = $key['id'] . ' ' . $provider['by'] . ' ' . $provider['card'];
                }
            }
        }

        self::assertSame([], $missed);
    }

    public function test_the_rule_providers_are_the_seven_numbers_of_adr_0610(): void
    {
        $rules = [];
        foreach ((new OnePieceInteractionVocabulary(OnePieceTrackedDecks::PROJECT))->ruleProviders() as $providers) {
            foreach ($providers as $provider) {
                $rules[$provider['rule']] = true;
            }
        }
        ksort($rules);

        self::assertSame(['2.9.2', '3.5.1', '4.6.2.1', '6.4.1', '6.5.5.1', '7.1.1.1', '7.1.4.1.2'], array_keys($rules));
    }

    public function test_a_key_is_the_complete_description(): void
    {
        $impel = $this->of('OP16-045')->demandsOf('type', OnePieceInteractionSide::Own);
        $bound = $this->of('OP16-045')->demandsOf('bound', OnePieceInteractionSide::Own);

        self::assertSame(['type:character_card|cost:or_less:2&type:Impel Down'], self::keys($impel));
        self::assertSame('type:Impel Down', $impel[0]->value);
        self::assertSame(['bound:character|cost:or_more:2'], self::keys($bound), 'its cost, your Character returned');
        self::assertSame(['type:card|type:Elbaph'], self::keys($this->of('OP17-080')->demandsOf('type')));
    }

    public function test_wire_puts_the_type_of_its_leader_condition_in_the_graph_and_names_its_power(): void
    {
        $wire = $this->of('OP09-017');

        self::assertSame(['leader_condition:type:Kid Pirates'], self::keys($wire->demandsOf('leader_condition')));
        self::assertSame(
            [[OnePieceInteractionUnread::LEADER_FORM, 'leader_condition', 'power']],
            array_map(
                static fn (OnePieceInteractionUnread $u): array => [$u->reason, $u->form, $u->detail],
                $wire->unread,
            ),
        );
        self::assertSame(['don_given'], self::keys($wire->demandsOf('don_given', OnePieceInteractionSide::Self)));
    }

    public function test_teach_reads_its_ownerless_removal_by_the_one_switch(): void
    {
        $teach = $this->of('ST27-005');
        $removal = array_values(array_filter(
            $teach->demands,
            static fn (OnePieceInteractionDemand $d): bool => str_ends_with($d->key, ':character|cost:or_less:3'),
        ));

        self::assertCount(1, $removal);
        self::assertSame(['opponent' => 'opponent_bound'][$removal[0]->side->value] ?? 'bound', $removal[0]->form);
        self::assertSame(OnePieceNodeSide::OWNERLESS, $removal[0]->side, 'the one switch decides its side');
        $own = OnePieceInteractionSide::Own;
        self::assertSame(['color:card|color:noir'], self::keys($teach->demandsOf('color', $own)));
        self::assertSame(['trash'], self::keys($teach->demandsOf('trash', OnePieceInteractionSide::Own)));
        self::assertSame(['ko'], self::keys($teach->demandsOf('ko', OnePieceInteractionSide::Self)));
    }

    public function test_an_opponent_printed_characteristic_is_named_without_key(): void
    {
        $reasons = array_map(
            static fn (OnePieceInteractionUnread $u): string => $u->reason,
            $this->of('OP04-097')->unread,
        );

        self::assertContains(OnePieceInteractionUnread::OPPONENT_CHARACTERISTIC, $reasons);
    }

    public function test_the_printed_characteristics_and_the_leader_provide(): void
    {
        $robin = $this->of('EB05-010');
        $by = static fn (OnePieceCardInteractions $i, string $form): array => array_map(
            static fn (OnePieceInteractionProvision $p): ?string => $p->value,
            $i->provisionsOf($form, OnePieceInteractionProvision::CHARACTERISTIC),
        );

        self::assertSame(['Nico Robin'], $by($robin, 'name'));
        self::assertSame(['sagesse'], $by($robin, 'attribute'));
        self::assertCount(1, $robin->provisionsOf('leader_condition', OnePieceInteractionProvision::LEADER));
        self::assertSame([], $this->of('EB05-056')->provisionsOf('leader_condition'), 'a Character is no Leader');
    }

    public function test_a_card_the_compiler_does_not_read_whole_is_outside_the_index(): void
    {
        $outside = [];
        foreach ($this->decks->numbers() as $number) {
            $state = $this->decks->state($number);
            if (\in_array($state, ['partial', 'unread'], true)) {
                $outside[$state] = $this->of($number);
            }
        }

        ksort($outside);

        self::assertSame(['partial', 'unread'], array_keys($outside));
        foreach ($outside as $state => $interactions) {
            self::assertFalse($interactions->isRead());
            self::assertSame($state, $interactions->state);
            self::assertSame([[], [], []], [$interactions->demands, $interactions->provisions, $interactions->unread]);
        }
    }

    private function of(string $number): OnePieceCardInteractions
    {
        return $this->index->of(
            $this->decks->populationCard($number),
            $this->decks->artifact($number),
            $this->decks->state($number),
        );
    }

    /**
     * @param list<OnePieceInteractionDemand> $demands
     *
     * @return list<string>
     */
    private static function keys(array $demands): array
    {
        return array_values(array_unique(array_map(
            static fn (OnePieceInteractionDemand $d): string => $d->key,
            $demands,
        )));
    }

    /** @return array{keys: list<array<string, mixed>>} */
    private function dictionary(): array
    {
        $file = OnePieceTrackedDecks::PROJECT . OnePieceInteractionVocabulary::PATH;
        /** @var array{keys: list<array<string, mixed>>} $document */
        $document = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return $document;
    }
}
