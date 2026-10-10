<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Index\ChainYield;
use PHPUnit\Framework\TestCase;

/**
 * Ce que la chaîne rend, en unités comptables (étape 12).
 *
 * Le premier test porte **le chiffre du cadrage** : `Traveling Merchant` déclenché trois fois
 * rend 3 pioches et 3 défausses. Les suivants portent la **retenue**, qui compte autant — ce que
 * la couche refuse de chiffrer, et ce qu'elle refuse d'additionner.
 */
final class ChainYieldTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private static ChainYield $yield;

    public static function setUpBeforeClass(): void
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        self::$yield = new ChainYield();
    }

    /**
     * **Trois pioches et trois défausses**, annoncées par le cadrage avant qu'une ligne de code
     * existe : `Traveling Merchant` fait une chose par mouvement achevé, et `Ride the Wind` en
     * autorise trois (le plafond de `ChainCeiling`).
     *
     * Les deux nombres sont rendus **séparément**, et c'est le fond du sujet : une défausse
     * est ici un coût, mais l'écrire « rendement net 0 » effacerait trois cartes envoyées au
     * trash — une zone que 57 cartes du corpus lisent.
     */
    public function test_the_reference_couple_renders_three_draws_and_three_discards(): void
    {
        $rendered = $this->forCard('ogn-185-298', 'move_completed', 3);

        self::assertSame(['gains' => ['draw' => 1], 'costs' => ['discard' => 1]], $rendered['perOccurrence']);
        self::assertSame(['gains' => ['draw' => 3], 'costs' => ['discard' => 3]], $rendered['total']);
        self::assertSame([], $rendered['unpriced']);
    }

    /**
     * **Aucun agrégat, et le vérifier structurellement plutôt que par une valeur.** Le payload
     * n'a que cinq clefs : ni score, ni net, ni total scalaire. C'est le même garde que celui
     * de la ligne de base de corpus, qui affirme l'absence de `severity` — un chiffre unique
     * réapparaîtrait un jour par commodité, et il serait lu comme une note de synergie.
     */
    public function test_the_payload_offers_no_way_to_net_the_two_columns(): void
    {
        // Relu depuis sa forme sérialisée, pour que ce soit la **structure produite** qui soit
        // vérifiée et non l'annotation de type qui la décrit : comparer un type à lui-même
        // passerait au vert même si le calcul rendait autre chose.
        $rendered = json_decode((string) json_encode($this->forCard('ogn-185-298', 'move_completed', 3)), true);
        self::assertIsArray($rendered);
        self::assertIsArray($rendered['total'] ?? null);

        self::assertSame(['watchers', 'occurrences', 'perOccurrence', 'total', 'unpriced'], array_keys($rendered));
        self::assertSame(['gains', 'costs'], array_keys($rendered['total']));
    }

    /**
     * `Hwei, Brooding Painter` : « draw 1, then discard 1. Then, based on the discarded card's
     * type: Spell — Draw 1. Gear — Ready up to 2 runes. Unit — Give me +3 Might. »
     *
     * Trois choses d'un coup, et chacune est une règle de la couche :
     *
     *  - **toutes les branches comptent**, chacune dans sa colonne — 2 pioches et 2 `ready` sont
     *    deux plafonds exacts qu'aucune partie ne réalisera ensemble ;
     *  - `up to 2` compte pour 2 : un plafond prend la borne haute d'un choix de joueur ;
     *  - **le Might n'est jamais chiffré** (étape 8), il sort nommé dans `unpriced`.
     *
     * C'est aussi la carte qui a révélé que les branches d'un `type_branch` sont des enveloppes
     * `{cardTypeId, effect}` : passées telles quelles à la descente, elles disparaissaient sans
     * bruit et cette carte ne rendait que 2 unités au lieu de 4.
     */
    public function test_every_branch_counts_in_its_own_column_and_might_never_does(): void
    {
        $rendered = $this->forCard('unl-080-219', 'move_completed', 1);

        self::assertSame(['discard' => 1, 'draw' => 2, 'ready' => 2], $rendered['total']['gains']);
        self::assertSame(['modifier:increase' => 1], $rendered['unpriced']);
    }

    /**
     * **Un facteur inconnu ne vaut pas 1.** `Dazzling Aurora` — dont le « *at the end of your
     * turn* » nomme l'Ending Step (317.1.a) depuis la task-60, et non le Cleanup de la 318 —
     * révèle des cartes « until you
     * reveal a unit » : la répétition est bornée par une condition et non par un compte, donc
     * son sous-arbre entier n'est pas chiffré — `reveal` n'apparaît nulle part — et la raison
     * est comptée. Remplacer le facteur par 1 publierait un nombre qui ne serait ni un plancher
     * ni un plafond.
     */
    public function test_an_unbounded_factor_prices_nothing_and_says_so(): void
    {
        $rendered = $this->forCard('ogn-160-298', 'ending_step_started', 1);

        self::assertArrayNotHasKey('reveal', $rendered['total']['gains']);
        self::assertArrayHasKey('factor:repeat', $rendered['unpriced']);
        // Ce qui est hors de la répétition, lui, est bien chiffré : « Play it, ignoring its
        // cost » reste une exécution et un coût écarté.
        self::assertSame(['cost_waived:all' => 1, 'play' => 1], $rendered['total']['gains']);
    }

    /**
     * Un coût **écarté** se compte en écarts, jamais en points : les points seraient le coût
     * imprimé d'une autre carte, et l'étape 11 a établi que le coût imprimé n'est pas le coût
     * payé. `Ava Achiever` paie un Power pour jouer une carte sans payer la sienne — un gain et
     * un coût dans la même capacité, sur deux colonnes.
     */
    public function test_a_waived_cost_is_counted_in_waivers_and_the_price_paid_stays_apart(): void
    {
        $rendered = $this->forCard('ogn-107-298', 'gains_attacker_designation', 2);

        self::assertSame(['cost_waived:all' => 2, 'play' => 2], $rendered['total']['gains']);
        self::assertSame(['resource:power' => 2], $rendered['total']['costs']);
    }

    /**
     * Une réduction chiffrée est chiffrée, elle. Le corpus ne place aujourd'hui aucune
     * `costReduction` **constante** sous une capacité déclenchée — les deux qu'il y met sont des
     * `stat_ref`, donc non chiffrables — d'où un nœud écrit à la main ici : la branche existe
     * dans le schéma, et une branche sans test est une branche qu'on croit tenir.
     */
    public function test_a_constant_cost_reduction_is_priced_in_points(): void
    {
        $rendered = self::$yield->forTrigger([
            'abilities' => [[
                'kind' => 'triggered',
                'trigger' => ['events' => ['card_played']],
                'effect' => [
                    'kind' => 'action',
                    'effectId' => 'play',
                    'costReduction' => ['kind' => 'constant', 'amount' => 2],
                ],
            ]],
        ], 'card_played', 3);

        self::assertSame(['cost_reduction' => 6, 'play' => 3], $rendered['total']['gains']);
    }

    /**
     * **Une capacité déclenchée n'est pas toujours au premier niveau.** `Baccai Witherclaw`
     * porte son `[Deathknell]` sous une capacité `static` conditionnée par `[Empowered]` :
     * « Channel 2 runes exhausted », soit 4 sur un plafond de 2.
     *
     * Ce test tient surtout l'**accord des deux dérivations**. L'index déclare cette carte
     * consommatrice de `permanent_killed` parce qu'il balaie tout l'artefact ; ne lire ici que
     * le premier niveau lui faisait répondre « rien », et un appariement affichait un plafond de
     * 2 pour un rendement vide. C'est la même divergence silencieuse que le plafond avait payée
     * sur les appariements « ≤0 », et elle s'est reproduite au nœud suivant.
     */
    public function test_a_trigger_nested_under_a_static_ability_still_renders(): void
    {
        self::assertSame(['channel' => 4], $this->forCard('ven-078-166', 'permanent_killed', 2)['total']['gains']);
    }

    /** Un événement auquel la carte ne répond pas ne rend rien — et pas « rien de connu ». */
    public function test_an_event_the_card_does_not_watch_renders_nothing(): void
    {
        $rendered = $this->forCard('ogn-185-298', 'draw', 5);

        self::assertSame(['gains' => [], 'costs' => []], $rendered['total']);
        self::assertSame([], $rendered['unpriced']);
    }

    /**
     * **Le garde de corpus : aucune forme d'effet ne quitte la couche sans nom.**
     *
     * La descente ne traite que les formes que le corpus montre sous une capacité déclenchée ;
     * tout le reste sort par le `default`, en `node:{kind}`. Ce test balaie les 1 180 artefacts
     * et exige que ce relevé soit **vide** — ce qui veut dire qu'un nœud d'un genre nouveau,
     * apporté par une extension, échoue ici plutôt que de disparaître d'un compte.
     *
     * Il a déjà servi avant d'être écrit : la première version ignorait `domain_branch`
     * (`Twisted Fate, Gambler`) et `action_exemption` (`Safety Inspector`), tous deux trouvés
     * par ce relevé et non par une lecture de code.
     */
    public function test_no_effect_shape_of_the_corpus_leaves_the_layer_unnamed(): void
    {
        $unnamed = [];
        foreach ($this->artifacts() as $artifact) {
            foreach ($this->triggerEventsOf($artifact) as $eventId) {
                foreach (array_keys(self::$yield->forTrigger($artifact, $eventId, 1)['unpriced']) as $reason) {
                    if (str_starts_with($reason, 'node:')) {
                        $unnamed[$reason][] = (string) ($artifact['cardId'] ?? '?');
                    }
                }
            }
        }

        // **task-188** — neuf cartes de Radiance (Set partiel, sans règlement publié) portent une
        // déclenchée dont l'effet est `unresolved` : la grammaire ne les lit pas encore, et elles sont
        // NOMMÉES ici plutôt qu'écartées — une dixième, ou un autre genre de nœud, rougit toujours.
        // **task-210** — six : `Runeblade Anvil` et les deux `Akali, Brash` sont lues (« *Until your next Ending
        // Phase, you may play that card* », CardAst 2.179).
        // **task-211** — quatre : `Piltovan Guidebot` et `Lulu, Whimsical` sont lus (« *have <X>'s base Might become
        // …* », CardAst 2.180).
        // **task-212** — trois : `Suave Negotiator` est lu (« *You and that player each draw 1* », CardAst 2.181).
        // **task-215** — deux : `Firelights' Hideout` est lue (« *the next unit you play this turn has [Accelerate]* »).
        // **task-220** — aucune : `Lady of Clockwork` ×2 est lue (« *It becomes a unit gear …* », CardAst 2.186).
        self::assertSame([], $unnamed, 'Un genre de nœud non traité disparaît du rendement.');
    }

    /**
     * **Les unités restent le vocabulaire fermé**, et ce test le vérifie contre les deux sources
     * qui le définissent : l'`EffectDictionary` pour ce qui est joué, les `kind` de `CostNode`
     * du schéma pour ce qui est payé. Sans lui, une unité mal nommée — un `draws` au pluriel —
     * ouvrirait une colonne de plus qu'aucune autre carte ne remplirait jamais, et personne ne
     * le verrait : deux colonnes voisines sont indiscernables d'une seule bien remplie.
     */
    public function test_every_unit_belongs_to_a_closed_vocabulary(): void
    {
        $allowed = array_merge(
            $this->dictionaryEffects(),
            // Deux unités qui ne sont pas des effets : un coût écarté (`ignoresCost`) et une
            // réduction chiffrée (`costReduction`), toutes deux des champs du schéma.
            ['cost_waived', 'cost_reduction'],
            $this->costKinds(),
        );

        $seen = [];
        foreach ($this->artifacts() as $artifact) {
            foreach ($this->triggerEventsOf($artifact) as $eventId) {
                $rendered = self::$yield->forTrigger($artifact, $eventId, 1);
                foreach ([...array_keys($rendered['total']['gains']), ...array_keys($rendered['total']['costs'])] as $unit) {
                    $seen[explode(':', $unit)[0]] = true;
                }
            }
        }

        self::assertNotSame([], $seen, 'Aucune unité mesurée : le balayage ne prouverait rien.');
        self::assertSame([], array_diff(array_keys($seen), $allowed));
    }

    /**
     * Les 1 180 artefacts, décodés une fois chacun.
     *
     * @return \Generator<array<string, mixed>>
     */
    private function artifacts(): \Generator
    {
        foreach (glob(self::KNOWLEDGE . '/CardAst/*.json') ?: [] as $path) {
            $artifact = json_decode((string) file_get_contents($path), true);
            if (\is_array($artifact)) {
                /** @var array<string, mixed> $artifact */
                yield $artifact;
            }
        }
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<string>
     */
    private function triggerEventsOf(array $artifact): array
    {
        $events = [];
        foreach ($artifact['abilities'] ?? [] as $ability) {
            if (!\is_array($ability) || ($ability['kind'] ?? null) !== 'triggered') {
                continue;
            }

            foreach ($ability['trigger']['events'] ?? [] as $eventId) {
                if (\is_string($eventId)) {
                    $events[$eventId] = true;
                }
            }
        }

        return array_keys($events);
    }

    /** @return list<string> les `effectId` déclarés, le vocabulaire fermé de ce qui est joué */
    private function dictionaryEffects(): array
    {
        $payload = json_decode((string) file_get_contents(self::KNOWLEDGE . '/EffectDictionary.json'), true);
        self::assertIsArray($payload);
        self::assertIsArray($payload['effects'] ?? null);

        $ids = [];
        foreach ($payload['effects'] as $effect) {
            if (\is_array($effect) && \is_string($effect['id'] ?? null)) {
                $ids[] = $effect['id'];
            }
        }

        self::assertNotSame([], $ids);

        return $ids;
    }

    /**
     * Les `kind` de coût, lus dans le schéma plutôt que recopiés : c'est lui le contrat.
     *
     * @return list<string>
     */
    private function costKinds(): array
    {
        $schema = json_decode(
            (string) file_get_contents(__DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Schema/CardAst.schema.json'),
            true,
        );
        self::assertIsArray($schema);

        $defs = $schema['$defs'] ?? [];
        self::assertIsArray($defs);

        $kinds = [];
        foreach ($defs['CostNode']['oneOf'] ?? [] as $branch) {
            $name = str_replace('#/$defs/', '', (string) ($branch['$ref'] ?? ''));
            $kind = $defs[$name]['properties']['kind']['const'] ?? null;
            if (\is_string($kind)) {
                $kinds[] = $kind;
            }
        }

        self::assertNotSame([], $kinds);

        return $kinds;
    }

    /**
     * @return array{
     *     watchers: int,
     *     occurrences: int,
     *     perOccurrence: array{gains: array<string, int>, costs: array<string, int>},
     *     total: array{gains: array<string, int>, costs: array<string, int>},
     *     unpriced: array<string, int>,
     * }
     */
    private function forCard(string $cardId, string $eventId, int $occurrences): array
    {
        $raw = json_decode((string) file_get_contents(self::KNOWLEDGE . '/CardAst/' . $cardId . '.json'), true);
        self::assertIsArray($raw);

        /** @var array<string, mixed> $raw */
        return self::$yield->forTrigger($raw, $eventId, $occurrences);
    }
}
