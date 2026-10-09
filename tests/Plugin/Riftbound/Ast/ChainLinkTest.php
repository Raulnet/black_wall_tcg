<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use PHPUnit\Framework\TestCase;

/**
 * La confrontation fournisseur → écouteur (14.1), éprouvée sur les **cartes réelles** du cas qui a
 * ouvert l'étape.
 *
 * `event:card_played` sur `Zed Lex 1` est le lien nominal au lien pratique vide : `Fizz, Trickster`
 * rejoue un **sort** depuis la corbeille, et aucun des cinq écouteurs du deck n'attend un sort. Les
 * tests ci-dessous prennent ces cartes-là plutôt qu'un artefact fabriqué, parce que le grief est un
 * fait du corpus et qu'un montage synthétique prouverait seulement que le code fait ce qu'il fait.
 *
 * **Chacun de ces tests aurait rougi avant 14.1** : `RiftboundDeckInteractions` ne rendait aucun
 * niveau de lien, et l'écran ne pouvait pas distinguer « ces cartes partagent un événement » de
 * « ces cartes se déclenchent entre elles ».
 */
final class ChainLinkTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private const CORPUS = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

    private ChainLink $link;

    protected function setUp(): void
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        $this->link = new ChainLink(
            new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()),
            new CardTypes(self::CORPUS),
        );
    }

    /**
     * Le cœur du grief : « quand tu joues **moi** » ne se déclenche pas parce qu'un autre joue.
     *
     * `Tideturner` est une **unité** dont la capacité écoute sa propre entrée (`subject.object:
     * self`, 383.4.a) ; `Fizz` rejoue un **sort**. Aucun rejeu de sort ne joue une unité, donc la
     * mesure le démontre au lieu de laisser croire à une chaîne.
     */
    public function test_a_play_effect_is_not_triggered_by_someone_else_playing_something_else(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('sfd-140-221', 'ogn-199-298', 'card_played'),
        );
    }

    /**
     * L'autre moitié du grief : deux restrictions écrites, disjointes.
     *
     * `Ravenbloom Prefect` attend un **gear** (« *When an opponent plays a gear* ») et Fizz rejoue
     * un **sort**. Les deux filtres portent la même dimension et ne se rencontrent pas.
     */
    public function test_two_written_filters_that_cannot_meet_are_demonstrated_nominal(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('sfd-140-221', 'ven-102-166', 'card_played'),
        );
    }

    /**
     * **`unrecorded` reste `unrecorded`** — et c'est ce qui empêche 14.1 de refaire, une couche
     * plus haut, l'erreur qu'elle corrige.
     *
     * `rad-155-167` (`Titanic Shrine` rad-089-167 jusqu'à la task-212, dont « *a unit with Might greater than each
     * other unit on the board* » se lit désormais ; `Seraphine, Not Alone` rad-138-167 jusqu'à la task-211) écoute un `card_played` dont la grammaire n'a pas su écrire l'objet
     * (`object: unrecorded`). Le compter comme `any` rendrait « pratique » un lien que le corpus ne
     * sait pas juger ; le compter comme `nominal` affirmerait une réfutation qu'on n'a pas.
     */
    public function test_a_restriction_the_grammar_did_not_record_stays_undecided(): void
    {
        // **task-216 : plus aucune carte du corpus n'écoute un `card_played` à l'objet `unrecorded`** — la dernière,
        // `rad-155-167` (`Exemplar of Demacia`), lit « *a card with [Deploy]* » depuis que `deploy` est déclaré. Le
        // contrat ne disparaît pas avec son dernier occupant : la consommatrice est son artefact, objet RETIRÉ.
        $consumer = $this->artifact('rad-155-167');
        self::assertIsArray($consumer['abilities'][0]['trigger'] ?? null);
        $consumer['abilities'][0]['trigger']['subject']['object'] = 'unrecorded';
        $consumer['abilities'][0]['trigger']['subject']['filter'] = null;

        self::assertSame(
            ChainLink::INDETERMINATE,
            $this->link->between($this->artifact('sfd-140-221'), 'sfd-140-221', $consumer, 'rad-155-167', 'card_played'),
        );
    }

    /**
     * `Vex, Apathetic` lit « *when an opponent plays a UNIT while I'm at a battlefield* » : depuis
     * la task-184, le « *while* » est la condition de la source et l'objet est écrit — une unité,
     * que Fizz (qui rejoue un sort) ne produit jamais. Ce qui était indéterminé est démontré.
     */
    public function test_vex_listens_for_a_unit_and_fizz_replays_a_spell(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('sfd-140-221', 'unl-150-219', 'card_played'),
        );
    }

    /**
     * Et le contre-exemple, sans lequel les trois précédents ne prouveraient qu'une chose : que
     * cette classe sait dire non.
     *
     * `Temporal Breach` banni une unité puis **son propriétaire la joue** ; `Kai'Sa` écoute sa
     * propre entrée et **est** une unité. Rien n'interdit que ce soit elle, donc le lien est
     * atteignable — ce que `practical` affirme, et rien de plus (un plafond, jamais une promesse).
     */
    public function test_nothing_forbidding_the_trigger_reads_practical(): void
    {
        self::assertSame(
            ChainLink::PRACTICAL,
            $this->between('ven-066-166', 'ven-069-166', 'card_played'),
        );
    }

    /**
     * Un Deathknell d'unité ne part pas parce qu'on a tué du **gear** (429.1, 808.1.c).
     *
     * C'est la chaîne que le plan de `Kai'Sa` retient aujourd'hui : `Brittle Steel` (« *Kill a
     * gear* ») face à `Ferrous Forerunner`, une unité dont la capacité lit « *When I die* ». La
     * confrontation démontre qu'aucune des deux ne déclenche l'autre.
     */
    public function test_killing_gear_never_fires_a_units_deathknell(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('ven-003-166', 'sfd-021-221', 'permanent_killed'),
        );
    }

    /**
     * **Le déterminant, et le grief de la task-105** : `Poro Snax` (sfd-046-221) paie son activation
     * en se tuant **lui-même** (`kill`, `determiner: self`), donc aucune autre carte ne meurt de
     * son fait. `Scuttle Crab` écoute sa PROPRE mort (383.4.a) : le couple est démontré vide.
     *
     * Avant la task-105 la confrontation lisait le seul filtre du nœud — vide ici, des deux
     * dimensions — et répondait `practical`, ce qui a donné à `Ornn Fire Below The Mountain` un
     * playbook fondé sur une chaîne qui ne se déclenche jamais.
     */
    public function test_a_cost_that_kills_only_itself_never_fires_another_cards_deathknell(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('sfd-046-221', 'unl-053-219', 'permanent_killed'),
        );
    }

    /**
     * Et la carte du MÊME deck que le déterminant n'atteint pas : `Disarming Rake` tue « *a gear* »
     * et `Sprite Fountain` **est** un gear qui écoute sa propre mort. Rien ne l'interdit, donc le
     * plafond reste `practical` — la lecture du déterminant ne ferme que ce qu'elle démontre.
     */
    public function test_a_kill_of_any_gear_still_reaches_a_gear_that_listens_to_its_own_death(): void
    {
        self::assertSame(
            ChainLink::PRACTICAL,
            $this->between('sfd-032-221', 'unl-078-219', 'permanent_killed'),
        );
    }

    /**
     * Le contre-épreuve du même mécanisme : un nœud SANS déterminant `self` est lu exactement comme
     * avant. `Brittle Steel` tue « *a gear* » (`determiner: a`) et le verdict reste celui de
     * `test_killing_gear_never_fires_a_units_deathknell` — la task-105 n'a rien déplacé là.
     */
    public function test_a_provider_without_a_self_determiner_is_unchanged(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('ven-003-166', 'sfd-021-221', 'permanent_killed'),
        );
    }

    /**
     * **UNE CARTE QUI SE TUE ELLE-MÊME ET ÉCOUTE SA PROPRE MORT N'EXISTE PAS AU CORPUS**, et c'est
     * mesuré plutôt que supposé : `degenerate` écarte les deux extrémités identiques chez le
     * dériveur de playbook (`.agent/plan-de-deck.md`, les quatre motifs), donc ce site ne la voit
     * jamais — mais le dire sans compter serait une affirmation en l'air.
     *
     * **10 cartes** paient en se tuant (`kill`, `determiner: self`, `reference.role: self`), aucune
     * n'écoute sa propre mort. Ce test rougira le jour où un Set en apportera une, et ce sera le
     * bon moment pour décider ce que la confrontation doit en dire.
     */
    public function test_no_corpus_card_both_kills_itself_and_listens_to_its_own_death(): void
    {
        $selfKillers = [];
        $selfListeners = [];

        foreach (glob(self::KNOWLEDGE . '/CardAst/*.json') ?: [] as $path) {
            $artifact = json_decode((string) file_get_contents($path), true);
            self::assertIsArray($artifact);

            $cardId = basename($path, '.json');
            foreach ($this->nodes($artifact) as $node) {
                if ($this->killsItself($node)) {
                    $selfKillers[$cardId] = true;
                }

                if ($this->listensToItsOwnDeath($node)) {
                    $selfListeners[$cardId] = true;
                }
            }
        }

        self::assertNotSame([], $selfKillers, 'Le corpus porte des coûts qui tuent leur source.');
        self::assertSame([], array_intersect_key($selfKillers, $selfListeners));
    }

    /**
     * @param array<string, mixed> $node
     */
    private function killsItself(array $node): bool
    {
        if (($node['kind'] ?? null) !== 'kill' && ($node['effectId'] ?? null) !== 'kill') {
            return false;
        }

        $target = $node['target'] ?? null;

        return \is_array($target)
            && ($target['determiner'] ?? null) === 'self'
            && \is_array($target['reference'] ?? null)
            && ($target['reference']['role'] ?? null) === 'self';
    }

    /**
     * @param array<string, mixed> $node
     */
    private function listensToItsOwnDeath(array $node): bool
    {
        $trigger = $node['trigger'] ?? null;
        if (!\is_array($trigger) || !\is_array($trigger['events'] ?? null)) {
            return false;
        }

        return \in_array('permanent_killed', $trigger['events'], true)
            && ($trigger['subject']['object'] ?? null) === 'self';
    }

    /**
     * @param array<mixed> $node
     *
     * @return \Generator<array<string, mixed>>
     */
    private function nodes(array $node): \Generator
    {
        if (!array_is_list($node)) {
            /** @var array<string, mixed> $node */
            yield $node;
        }

        foreach ($node as $value) {
            if (\is_array($value)) {
                yield from $this->nodes($value);
            }
        }
    }

    /** Un niveau ne se moyenne pas : le plus fort d'un lot l'emporte, et `practical` domine. */
    public function test_the_strongest_level_wins_and_practical_dominates(): void
    {
        self::assertSame(ChainLink::PRACTICAL, $this->link->strongest(ChainLink::NOMINAL, ChainLink::PRACTICAL));
        self::assertSame(ChainLink::PRACTICAL, $this->link->strongest(ChainLink::PRACTICAL, ChainLink::INDETERMINATE));
        // Un doute n'est pas une réfutation : l'inverse ferait passer pour démontré ce qui est inconnu.
        self::assertSame(ChainLink::INDETERMINATE, $this->link->strongest(ChainLink::NOMINAL, ChainLink::INDETERMINATE));
    }

    private function between(string $providerId, string $consumerId, string $eventId): string
    {
        return $this->link->between(
            $this->artifact($providerId),
            $providerId,
            $this->artifact($consumerId),
            $consumerId,
            $eventId,
        );
    }

    /** @return array<string, mixed> */
    private function artifact(string $cardId): array
    {
        $path = self::KNOWLEDGE . '/CardAst/' . $cardId . '.json';
        self::assertFileExists($path);

        $decoded = json_decode((string) file_get_contents($path), true);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
