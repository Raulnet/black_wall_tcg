<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use PHPUnit\Framework\TestCase;

/**
 * Le garde de la table effet → événement (`Resources/Knowledge/EffectEventMap.json`,
 * étape 12) — et surtout, **ce qu'un garde peut et ne peut pas tenir ici**.
 *
 * La table a été écrite après la découverte de six citations fausses dans les dictionnaires
 * (`document/deck-analyse/roadmap.md#etape-12-citations`). Le réflexe était d'écrire un balayage
 * qui vérifie l'existence de chaque numéro cité : **il n'aurait attrapé aucune des six.** 450,
 * 442.2, 451-455 et 187 existent tous, ils parlent d'autre chose. Un numéro se vérifie à la
 * lecture, et rien d'autre ne le fera.
 *
 * Ce qui reste automatisable est donc l'ossature, et c'est déjà beaucoup :
 *
 *  - les deux vocabulaires sont **fermés** — un `effectId` ou un `eventId` hors dictionnaire
 *    est l'erreur exacte que `lose_control` a incarnée pendant des mois (produit par
 *    `EffectVerbMap`, déclaré nulle part, invisible aux trois rapports) ;
 *  - **chaque effet a une réponse**, `∅` compris : un effet absent de la table est un oubli,
 *    alors qu'un `relation: none` est une décision citée ;
 *  - **aucune entrée sans règle**, parce que le dossier refuse le principe de l'appariement
 *    par ressemblance de nom ;
 *  - et les numéros cités **existent** — ce qui n'attrape pas une erreur de sens mais attrape
 *    une coquille et un numéro inventé, les deux autres façons de se tromper.
 */
final class EffectEventMapTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';
    private const RULEBOOK = __DIR__ . '/../../../../src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    /** @var array{relations: array<string, string>, links: list<array<string, mixed>>} */
    private static array $map;

    /** @var array<string, true> */
    private static array $effects = [];

    /** @var array<string, true> */
    private static array $events = [];

    public static function setUpBeforeClass(): void
    {
        /** @var array{relations: array<string, string>, links: list<array<string, mixed>>} $map */
        $map = self::decode(self::KNOWLEDGE . '/EffectEventMap.json');
        self::$map = $map;

        foreach (self::decode(self::KNOWLEDGE . '/EffectDictionary.json')['effects'] as $entry) {
            self::$effects[(string) $entry['id']] = true;
        }

        foreach (self::decode(self::KNOWLEDGE . '/EventDictionary.json')['events'] as $entry) {
            self::$events[(string) $entry['id']] = true;
        }
    }

    /**
     * **Le cas `lose_control`.** Le parseur produisait cet `effectId` sur Hostile Takeover
     * (sfd-202-221) sans qu'aucune entrée ne le déclare : un vocabulaire dit fermé avec une
     * fuite dedans. Aucun des trois rapports ne regarde cette appartenance-là.
     */
    public function test_both_sides_of_every_link_belong_to_their_closed_vocabulary(): void
    {
        foreach (self::$map['links'] as $link) {
            $effectId = (string) $link['effectId'];
            self::assertArrayHasKey($effectId, self::$effects, sprintf(
                'effectId "%s" absent de EffectDictionary — étendre le dictionnaire, jamais la table seule.',
                $effectId,
            ));

            if ($link['eventId'] !== null) {
                $eventId = (string) $link['eventId'];
                self::assertArrayHasKey($eventId, self::$events, sprintf(
                    'eventId "%s" absent de EventDictionary.',
                    $eventId,
                ));
            }
        }
    }

    /**
     * Un effet sans ligne est un oubli ; un effet avec `relation: none` est une décision. La
     * table ne vaut que si les deux sont distinguables, donc elle doit être **exhaustive**.
     */
    public function test_every_effect_of_the_vocabulary_gets_an_answer(): void
    {
        $answered = [];
        foreach (self::$map['links'] as $link) {
            $answered[(string) $link['effectId']] = true;
        }

        self::assertSame([], array_keys(array_diff_key(self::$effects, $answered)));
    }

    /** `eventId: null` et `relation: none` disent la même chose : l'un sans l'autre est un bug. */
    public function test_the_absence_of_an_event_is_stated_on_both_fields(): void
    {
        foreach (self::$map['links'] as $link) {
            self::assertSame(
                $link['eventId'] === null,
                $link['relation'] === 'none',
                sprintf('Incohérence none/eventId sur "%s".', (string) $link['effectId']),
            );

            self::assertArrayHasKey((string) $link['relation'], self::$map['relations']);
        }
    }

    /**
     * « Une entrée sans règle citée est une supposition, et le dossier en refuse le principe. »
     *
     * L'existence du numéro est vérifiée contre le **document**, pas contre la base : le
     * document est la source, la base en est une projection reconstruite à chaque import. Les
     * titres de section (`#### 469. Scoring`) comptent comme existants — les citer est
     * légitime, et un balayage qui les refuserait serait la deuxième façon de rendre un garde
     * inutile.
     */
    public function test_every_cited_rule_number_exists_in_the_rulebook(): void
    {
        $rulebook = (string) file_get_contents(self::RULEBOOK);

        foreach (self::$map['links'] as $link) {
            /** @var list<string> $rules */
            $rules = $link['rules'];
            self::assertNotEmpty($rules, sprintf('Entrée sans règle : "%s".', (string) $link['effectId']));

            foreach ($rules as $rule) {
                $quoted = preg_quote($rule, '/');
                $found = preg_match('/^\*{0,2}' . $quoted . '[.\s*]/m', $rulebook) === 1
                    || preg_match('/^#### ' . $quoted . '\./m', $rulebook) === 1;

                self::assertTrue($found, sprintf(
                    'La règle %s citée par "%s" n\'existe pas dans le règlement.',
                    $rule,
                    (string) $link['effectId'],
                ));
            }
        }
    }

    /**
     * Un même effet ne peut pas produire deux fois : la paire (effet, relation) est unique.
     * `deal_damage` apparaît bien deux fois dans la table — une fois produit, une fois
     * supprimé par `prevent_damage` — mais ce sont deux effets différents.
     *
     * **Une seule exception, et elle porte son champ** (task-233) : `kill`, `banish` et `return` produisent AUSSI
     * `left_board` (383.2.c.3), un second événement qui ne vaut que pour un objet sur le plateau — la ligne le dit
     * par `origin: board`. La paire unique devient donc (effet, relation, origine) : une seconde ligne sans origine
     * reste un doublon.
     */
    public function test_no_effect_answers_twice_with_the_same_relation(): void
    {
        $seen = [];
        foreach (self::$map['links'] as $link) {
            $key = $link['effectId'] . '|' . $link['relation'] . '|' . ($link['origin'] ?? '');
            self::assertArrayNotHasKey($key, $seen, sprintf('Doublon : %s.', $key));
            $seen[$key] = true;
        }
    }

    /**
     * Le garde qui manquait vraiment, et qui ne porte pas sur la table : **tout `effectId`
     * écrit dans un artefact doit être déclaré**.
     *
     * `lose_control` a vécu hors dictionnaire parce que rien ne regardait ce sens-là. Les trois
     * rapports lisent ce que la grammaire a perdu ; aucun ne lit ce qu'elle a **inventé**. Un
     * identifiant sorti du vocabulaire ne produit ni nœud non résolu, ni contexte non parsé, ni
     * rejet silencieux — il produit un artefact parfaitement valide qui nomme une mécanique
     * qu'aucun dictionnaire ne définit, donc qu'aucune table ne pourra apparier.
     *
     * Les artefacts étant gitignorés, l'absence saute le test plutôt que de le peindre en vert
     * sur zéro fichier — même précaution que `CardAstSchemaContractTest`, et pour la raison
     * qu'il énonce.
     */
    public function test_no_artifact_names_an_effect_the_dictionary_does_not_declare(): void
    {
        $artifacts = glob(self::KNOWLEDGE . '/CardAst/*.json') ?: [];
        if ($artifacts === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        $undeclared = [];
        foreach ($artifacts as $path) {
            $raw = (string) file_get_contents($path);
            if (preg_match_all('/"effectId"\s*:\s*"([^"]+)"/', $raw, $matches) === 0) {
                continue;
            }

            foreach ($matches[1] as $effectId) {
                if (!isset(self::$effects[$effectId])) {
                    $undeclared[$effectId] = basename($path, '.json');
                }
            }
        }

        self::assertSame([], $undeclared, sprintf(
            'effectId hors EffectDictionary : %s',
            json_encode($undeclared, \JSON_UNESCAPED_UNICODE),
        ));
    }

    /** @return array<string, mixed> */
    private static function decode(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true);
        self::assertIsArray($decoded, sprintf('JSON illisible : %s', $path));

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
