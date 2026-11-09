<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassifier;
use App\Plugin\Riftbound\Ast\Index\Classification\NormalizedCards;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePowerReader;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSourceReader;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use PHPUnit\Framework\TestCase;

/**
 * **La facette de mécanique de l'index 1.2** (task-234, `MechanicFacet#facette`), éprouvée sur le corpus réel.
 *
 * Deux familles de tests, et la seconde est celle qui fonde la task : le relevé de la 233 fait À LA MAIN comptait 10
 * remises en main amies là où l'index en rangeait 17 — six payées en coût. Une recherche de mécanique qui ne passe
 * pas par l'index perd des cartes ; la facette ne doit en perdre AUCUNE de celles que l'index range déjà, et le
 * test parcourt le corpus, jamais une liste.
 *
 * Les artefacts étant gitignorés, leur absence saute les tests (même raison que `InteractionIndexTest`).
 */
final class MechanicFacetTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';

    /** @var array<string, mixed> */
    private static array $index;

    private static InteractionIndex $reader;

    private static string $path;

    public static function setUpBeforeClass(): void
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        self::$index = self::builder()->build();
        self::$path = (string) tempnam(sys_get_temp_dir(), 'interaction-index');
        file_put_contents(self::$path, json_encode(self::$index));
        self::$reader = new InteractionIndex(self::$path);
    }

    public static function tearDownAfterClass(): void
    {
        if (isset(self::$path) && is_file(self::$path)) {
            unlink(self::$path);
        }
    }

    public function test_the_schema_is_the_builder_s_and_carries_a_mechanics_section(): void
    {
        self::assertSame(InteractionIndexBuilder::SCHEMA_VERSION, self::$index['schemaVersion']);
        foreach (['entries', 'byVerb', 'byAs', 'byWhose', 'byWhat', 'byFrom', 'byTo'] as $section) {
            self::assertArrayHasKey($section, self::$index['mechanics']);
        }
    }

    /** Le cas qui fonde la task : une remise en main PAYÉE en coût additionnel, invisible à un parcours des `action`. */
    public function test_ekko_ingenious_returns_a_friendly_unit_as_a_cost(): void
    {
        self::assertContains(
            $this->entry('return', 'cost', 'friendly', ['unit'], null, 'hand', 'additional_cost'),
            self::$reader->mechanicsOf('rad-061-167'),
        );
    }

    public function test_pack_of_wonders_returns_a_friendly_unit_or_gear_as_an_effect_and_replays_it(): void
    {
        $entries = self::$reader->mechanicsOf('ogn-181-298');

        self::assertContains($this->entry('return', 'effect', 'friendly', ['gear', 'unit'], null, 'hand'), $entries);
        // La famille `replay:` est un VERBE de la facette, tel que la 233 l'a écrit — pas une dimension de plus.
        self::assertContains(
            $this->entry(ReplayRoute::HAND_SELF, 'effect', 'friendly', ['gear', 'unit'], null, 'hand'),
            $entries,
        );
    }

    public function test_scuttle_crab_draws_and_listens_to_its_own_entry(): void
    {
        $entries = self::$reader->mechanicsOf('unl-053-219');

        self::assertContains($this->entry('draw', 'effect', 'friendly', ['any'], 'main_deck', 'hand'), $entries);
        self::assertContains($this->entry('listen:card_played', 'trigger', 'self', ['unit'], null, null), $entries);
    }

    public function test_fizz_plays_a_spell_from_the_trash(): void
    {
        self::assertContains(
            $this->entry('play', 'effect', 'friendly', ['spell'], 'trash', null),
            self::$reader->mechanicsOf('sfd-140-221'),
        );
    }

    /** Les `alternatives` d'un déclencheur, lues par `TriggerListening` comme l'index les lit depuis la 233. */
    public function test_runeblade_anvil_listens_to_its_alternative(): void
    {
        self::assertContains(
            $this->entry('listen:left_board', 'trigger', 'self', ['gear'], null, null),
            self::$reader->mechanicsOf('rad-012-167'),
        );
    }

    /** `selfReplays` dit qu'Ekko Recurrent se recycle en coût de son Deathknell : la facette le dit aussi. */
    public function test_ekko_recurrent_recycles_itself_as_a_cost(): void
    {
        self::assertContains(
            $this->entry('recycle', 'cost', 'self', ['unit'], null, 'main_deck', 'cost_gated'),
            self::$reader->mechanicsOf('ogn-110-298'),
        );
    }

    /**
     * **L'invariant de non-perte, côté index** : toute carte sous `fills:{verbe}:{côté}` est sous `byVerb[{verbe}]` — la
     * facette ne peut pas voir moins que la clef qu'elle raffine.
     */
    public function test_every_card_under_a_fills_key_is_under_its_verb(): void
    {
        $checked = 0;
        foreach (self::$index['provides'] as $key => $cardIds) {
            if (!str_starts_with($key, 'fills:')) {
                continue;
            }

            $verb = explode(':', $key)[1];
            $byVerb = self::$index['mechanics']['byVerb'][$verb] ?? [];
            $lost = array_values(array_diff($cardIds, $byVerb));
            self::assertSame([], $lost, sprintf('%s perdues par byVerb[%s].', $key, $verb));
            $checked += \count($cardIds);
        }

        self::assertGreaterThan(500, $checked);
    }

    /** Ce qu'une carte écoute : la facette lit le même nœud que `requires`, donc les deux listes sont égales. */
    public function test_every_listened_event_is_the_requires_side_of_the_index(): void
    {
        foreach (self::$index['requires'] as $key => $cardIds) {
            if (str_starts_with($key, 'event:')) {
                self::assertSame($cardIds, self::$index['mechanics']['byVerb']['listen:' . substr($key, 6)] ?? []);
            }
        }
    }

    /**
     * **L'invariant de non-perte, côté artefact** : tout nœud à `effectId` de tout artefact a une entrée de ce verbe,
     * et tout fait `selfReplays` a son entrée `whose: self`.
     */
    public function test_every_node_with_an_effect_id_has_an_entry(): void
    {
        $nodes = 0;
        foreach (glob(self::KNOWLEDGE . '/CardAst/*.json') ?: [] as $path) {
            $artifact = json_decode((string) file_get_contents($path), true);
            self::assertIsArray($artifact);
            $verbs = array_column(self::$reader->mechanicsOf((string) $artifact['cardId']), 'verb');

            foreach ($this->effectIds($artifact) as $effectId) {
                self::assertContains($effectId, $verbs, sprintf('%s : `%s` sans entrée.', $artifact['cardId'], $effectId));
                ++$nodes;
            }
        }

        self::assertGreaterThan(1000, $nodes);
    }

    public function test_every_self_replay_has_its_entry(): void
    {
        foreach (self::$index['selfReplays'] as $cardId => $facts) {
            $entries = self::$reader->mechanicsOf($cardId);
            foreach ($facts as $fact) {
                // `[Flow]` (829) : le mot-clef porte le geste, depuis la trash.
                $found = array_filter($entries, static fn (array $entry): bool => $entry['whose'] === 'self' && (
                    $fact['gesture'] === 'alternate_play_cost'
                        ? str_starts_with($entry['verb'], 'keyword:') && $entry['from'] === 'trash'
                        : $entry['verb'] === $fact['gesture'] && $entry['as'] === ($fact['cost'] ? 'cost' : 'effect')
                ));
                self::assertNotSame([], $found, sprintf('%s : %s sans entrée.', $cardId, json_encode($fact)));
            }
        }
    }

    /**
     * **L'intersection se tranche sur l'ENTRÉE** : `Hallowed Tomb` rend une unité amie depuis la trash vers la zone
     * de champion, pas vers la main — l'index la range sous `fills:return:self` par la table, la facette lit le nœud.
     */
    public function test_a_query_intersects_the_dimensions_on_a_single_entry(): void
    {
        $criteria = ['verb' => 'return', 'whose' => 'friendly', 'to' => 'hand'];
        $cards = self::$reader->cardsWithMechanic($criteria);

        self::assertContains('rad-061-167', $cards);
        self::assertContains('ogn-181-298', $cards);
        self::assertNotContains('ogn-281-298', $cards);
        $toChampionZone = self::$reader->cardsWithMechanic(['verb' => 'return', 'to' => 'champion_zone']);
        self::assertContains('ogn-281-298', $toChampionZone);

        $naive = array_intersect(
            self::$index['mechanics']['byVerb']['return'],
            self::$index['mechanics']['byWhose']['friendly'],
            self::$index['mechanics']['byTo']['hand'],
        );
        self::assertLessThan(\count($naive), \count($cards), 'L\'intersection par carte rend plus que l\'entrée.');
    }

    public function test_an_unknown_value_is_no_card_and_never_every_card(): void
    {
        self::assertSame([], self::$reader->cardsWithMechanic(['verb' => 'teleport']));
        self::assertSame([], self::$reader->cardsWithMechanic(['verb' => 'draw', 'from' => 'banishment']));
    }

    public function test_the_whitelist_is_what_the_index_publishes(): void
    {
        $values = self::$reader->mechanicValues();

        self::assertSame(['verb', 'as', 'whose', 'what', 'from', 'to'], array_keys($values));
        self::assertSame(['cost', 'effect', 'keyword', 'trigger'], $values['as']);
        self::assertSame(['any', 'enemy', 'friendly', 'self'], $values['whose']);
        self::assertContains('replay:hand:self', $values['verb']);
        self::assertContains('keyword:flow', $values['verb']);
    }

    /** `riftbound:index:build` est idempotent : deux passages, un diff vide hors `generatedAt`. */
    public function test_two_builds_are_identical_but_for_the_date(): void
    {
        $second = self::builder()->build();
        unset($second['generatedAt']);
        $first = self::$index;
        unset($first['generatedAt']);

        self::assertSame(json_encode($first), json_encode($second));
    }

    private static function builder(): InteractionIndexBuilder
    {
        return new InteractionIndexBuilder(
            self::KNOWLEDGE . '/CardAst',
            new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'),
            new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
            new NodeEffect(),
            new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json'),
            new ReplayRoute(new NodeEffect()),
            new CardClassifier(
                self::KNOWLEDGE . '/EffectDictionary.json',
                new ResourceSourceReader(
                    self::KNOWLEDGE . '/EffectDictionary.json',
                    new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
                ),
                new ReplaceablePowerReader(),
                new RiftboundGroupResolver(),
            ),
            new NormalizedCards(self::KNOWLEDGE . '/../Cards/cards.normalized.json'),
        );
    }

    /**
     * @param list<string> $what
     *
     * @return array<string, mixed>
     */
    private function entry(
        string $verb,
        string $as,
        string $whose,
        array $what,
        ?string $from,
        ?string $to,
        ?string $costOf = null,
    ): array {
        $entry = ['verb' => $verb, 'as' => $as, 'whose' => $whose, 'what' => $what, 'from' => $from, 'to' => $to];

        return $costOf === null ? $entry : [...$entry, 'costOf' => $costOf];
    }

    /**
     * @param array<mixed> $node
     *
     * @return \Generator<string>
     */
    private function effectIds(array $node): \Generator
    {
        if (\is_string($node['effectId'] ?? null)) {
            yield $node['effectId'];
        }

        foreach ($node as $value) {
            if (\is_array($value)) {
                yield from $this->effectIds($value);
            }
        }
    }
}
