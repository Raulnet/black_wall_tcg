<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Core\Rule\Entity\RuleKind;
use App\Plugin\Riftbound\Service\RuleImport\RiftboundRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * Le contrôle croisé **dictionnaire ↔ règlement**, qui était une consigne de prose et devient
 * un test (task-47, tranche 1).
 *
 * `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » l'écrit depuis la task-45 : « *tout
 * mot-clé du règlement doit s'y retrouver, et toute entrée du dictionnaire doit s'ancrer dans une
 * règle* ». C'est ce contrôle, fait **à la main**, qui a rattrapé `Quick-Draw` — un mot-clé réel,
 * porté par six cartes du corpus, qu'un motif `[A-Za-z ]+` ratait à cause de son trait d'union.
 * Tant qu'il restait une phrase, il ne se refaisait que le jour où quelqu'un y pensait.
 *
 * **Il ROUGIRA le jour où un Set ajoute un mot-clé, et c'est son rôle.** Un nouveau PDF apporte
 * ses mécaniques ; `riftbound:keywords:discover` dit ce que le **corpus imprime**, ce test dit ce
 * que le **règlement nomme**, et les deux questions ne sont pas la même : un mot-clé peut être
 * défini par les règles avant qu'une carte ne le porte, et c'est exactement le moment où le
 * pipeline doit l'apprendre plutôt que de le découvrir sur un artefact.
 *
 * **Ce qu'il ne prétend PAS faire**, et le dossier l'a déjà payé une fois
 * (`document/deck-analyse/roadmap.md#etape-12-citations`) : vérifier qu'un numéro cité parle bien
 * de ce que l'entrée dit. Six citations fausses ont été trouvées en **lisant** les règles, et
 * aucune n'aurait été vue ici — 450, 442.2, 451-455 et 187 existent tous. Ce test tient
 * l'ossature : un mot-clé sans entrée, une action sans effet, une entrée sans ancrage, un numéro
 * inventé. La justesse d'une citation se vérifie à la lecture, et rien d'autre ne le fera.
 */
final class DictionaryRulebookAnchorTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';
    private const RULEBOOK = __DIR__
        . '/../../../../src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    /**
     * Les mots-clés du glossaire, `## 800. Keywords` — une règle de tête par mot-clé.
     */
    private const KEYWORDS_FROM = 805;
    private const KEYWORDS_TO = 829;

    /**
     * Les Game Actions, `408. (^) **Game Actions**`. La 413 les énumère ; les têtes nommées de cette
     * plage sont ce que le règlement appelle une action. La plage s'arrête à la 445 (`Pay`) : la 446
     * (`Copy`) est une règle NOUVELLE de la révision 2026-10-09, à accompagner par la task-217.
     */
    private const ACTIONS_FROM = 409;
    private const ACTIONS_TO = 445;

    /**
     * Les trois têtes nommées de la plage 409-445 qui ne sont PAS une action exécutable, avec le
     * motif de chacune. Une liste d'exceptions sans motif serait une façon de rendre le test vert.
     *
     * La clef est déclarée `int|string` parce que PHP retourne `'409'` en `int` : le numéro reste
     * une chaîne partout ailleurs dans ce fichier, et c'est le tableau qui ment, pas le code.
     *
     * @var array<int|string, string>
     */
    private const NOT_AN_EXECUTED_ACTION = [
        // Le titre de la famille, pas un de ses membres : la 409 ouvre la section que la 413
        // énumère.
        '409' => 'le titre de la famille des Game Actions',
        // « *Responsibility* » dit QUI accomplit une action, jamais laquelle. Il n'y a rien à
        // exécuter, donc rien à faire entrer dans un dictionnaire d'effets.
        '412' => 'qui accomplit une action, pas une action',
        // Payer est une ÉTAPE du Process of Play (l'étape 4 de la 357), pas une instruction qu'un
        // texte de carte demande. `AwaitingKind::Pay` la porte côté moteur ; aucun `effectId` ne
        // peut la produire, et lui en donner un ferait croire qu'une carte peut « payer » quelque
        // chose à la résolution.
        '445' => 'une étape du Process of Play, jamais une instruction de carte',
    ];

    /**
     * Les entrées de dictionnaire qu'aucune règle n'ancre, et pourquoi.
     *
     * @var array<string, string>
     */
    private const WITHOUT_A_DEFINING_RULE = [
        // `mighty` est une DESCRIPTION (la 706 définit l'état, la 709 la transition), pas un
        // mot-clé du glossaire 805-829 : il n'a donc pas de règle qui le « définisse » au sens où
        // les vingt-cinq autres en ont une. `src/Plugin/Riftbound/CLAUDE.md` le dit déjà —
        // « 26 entrées pour 25 mots-clés ».
        'mighty' => 'une description (706, 709), pas un mot-clé du glossaire',
        // « Return » n'a AUCUNE section de règle à lui, et c'est le résultat d'un audit de corpus
        // (`document/deck-analyse/roadmap.md#etape-12-invente`) : 36 cartes disent « return … to
        // HAND », une destination qu'un Recall ne produit jamais. L'entrée existe précisément
        // parce que le règlement ne nomme pas ce verbe.
        'return' => 'aucune section de règle ne nomme ce verbe (audit de corpus)',
    ];

    /**
     * Les citations que le recensement de la task-47 a trouvées **périmées**, et qui ne sont pas
     * corrigées ici — nommées et datées plutôt que tolérées en silence.
     *
     * `docs/rules-citations.md` § « Citations vers un numéro que le règlement ne porte pas » en
     * publie **79** (2026-08-27), presque toutes dans les docblocks de `Ast/Grammar/` : une
     * révision antérieure du règlement numérotait les couches en `472.x` et le « alone » en
     * `741.1`, et ces numéros ont bougé sans que rien ne rougisse. Les reprendre demande de
     * relire le règlement citation par citation, ce qui est un chantier à soi (⚖️ n°2 de la
     * task-47 : au-delà de vingt, on liste et on ouvre) — celle-ci est la seule qui tombe dans
     * le périmètre de ce test.
     *
     * **La liste est gardée dans les DEUX sens** : chaque numéro y est vérifié absent, donc le
     * jour où un Set le recrée, c'est cette liste qui rougit et non le contrôle qu'elle desserre.
     *
     * @var array<string, list<string>>
     */
    private const STALE_CITATIONS = [
        // « *Changes an object's controller … rule 464.1.b for battlefields* ». La 466 est le
        // Combat ; le contrôle d'un Battlefield par un Conquer se lit en 471.1, et la 189 que la
        // même description cite déjà porte le changement de contrôle lui-même.
        'gain_control' => ['464.1.b'],
    ];

    /** @var array<string, string> numéro de règle => nom, pour les entrées qui portent un nom */
    private static array $named = [];

    /** @var array<string, true> */
    private static array $numbers = [];

    public static function setUpBeforeClass(): void
    {
        $contents = file_get_contents(self::RULEBOOK);
        self::assertIsString($contents, 'Le règlement suivi est illisible.');

        foreach ((new RiftboundRulebookParser())->parse($contents)->rules as $rule) {
            self::$numbers[$rule->ruleIndex] = true;

            $name = $rule->kind === RuleKind::Rule
                ? self::boldName($rule->text)
                : $rule->title;

            if ($name !== null && !isset(self::$named[$rule->ruleIndex])) {
                self::$named[$rule->ruleIndex] = $name;
            }
        }
    }

    /**
     * Les vingt-cinq mots-clés que le glossaire nomme sont dans `KeywordDictionary.json`.
     *
     * C'est le contrôle qui a rattrapé `Quick-Draw`. Il compare des **noms normalisés** et jamais
     * des identifiants : le dictionnaire écrit `quick_draw` là où le règlement imprime
     * `**Quick-Draw**`, et un test qui comparerait les chaînes brutes serait rouge sur une
     * convention de nommage plutôt que sur un manque.
     */
    public function test_every_keyword_the_rulebook_names_is_in_the_dictionary(): void
    {
        $declared = [];
        foreach (self::keywords() as $entry) {
            $declared[self::slug((string) $entry['name'])] = (string) $entry['id'];
        }

        $expected = self::namedBetween(self::KEYWORDS_FROM, self::KEYWORDS_TO);
        self::assertCount(25, $expected, 'Le glossaire 805-829 nomme 25 mots-clés.');

        foreach ($expected as $number => $name) {
            self::assertArrayHasKey(
                self::slug($name),
                $declared,
                sprintf(
                    'Le règlement nomme `%s. %s` et KeywordDictionary.json ne le déclare pas. '
                    . "Un Set qui ajoute un mot-clé fait rougir ce test : c'est son rôle.",
                    $number,
                    $name,
                ),
            );
        }
    }

    /**
     * Chaque mot-clé du dictionnaire s'ancre dans une règle qui EXISTE — `mighty` excepté.
     *
     * Les deux moitiés comptent. Un `rules.defines` vide est un vocabulaire inventé ; un numéro
     * que le règlement ne porte pas est une coquille ou une citation périmée par une révision.
     */
    public function test_every_keyword_entry_anchors_in_a_rule_that_exists(): void
    {
        foreach (self::keywords() as $entry) {
            $id = (string) $entry['id'];
            /** @var list<string> $defines */
            $defines = $entry['rules']['defines'] ?? [];

            if (isset(self::WITHOUT_A_DEFINING_RULE[$id])) {
                self::assertSame([], $defines, sprintf(
                    "`%s` est déclaré sans règle (%s) : le jour où il en gagne une, c'est cette "
                    . 'liste qu\'il faut reprendre, pas ce test.',
                    $id,
                    self::WITHOUT_A_DEFINING_RULE[$id],
                ));

                continue;
            }

            self::assertNotSame([], $defines, sprintf(
                '`%s` ne cite aucune règle. Une entrée sans ancrage est un vocabulaire inventé.',
                $id,
            ));

            foreach ($defines as $number) {
                self::assertArrayHasKey(
                    $number,
                    self::$numbers,
                    sprintf('`%s` cite la règle %s, que le règlement ne porte pas.', $id, $number),
                );
            }
        }
    }

    /**
     * Chaque Game Action que le règlement nomme a son entrée dans `EffectDictionary.json`, ou est
     * nommée comme non exécutée.
     *
     * L'appariement se fait par le NUMÉRO cité dans la description et jamais par le nom : le
     * dictionnaire écrit `add_resource` pour la 430 « Add » et `swap_values` pour la 434 « Swap »,
     * donc comparer des noms rendrait rouge ce qui est simplement traduit.
     */
    public function test_every_game_action_has_an_effect_or_is_named_as_not_executed(): void
    {
        $anchored = [];
        foreach (self::effects() as $entry) {
            foreach (self::citedRules((string) ($entry['description'] ?? '')) as $number) {
                $anchored[$number][] = (string) $entry['id'];
            }
        }

        $actions = self::namedBetween(self::ACTIONS_FROM, self::ACTIONS_TO);
        self::assertCount(34, $actions, 'La plage 409-445 nomme 34 têtes.');

        foreach ($actions as $number => $name) {
            if (isset(self::NOT_AN_EXECUTED_ACTION[$number])) {
                self::assertArrayNotHasKey($number, $anchored, sprintf(
                    '`%s. %s` est déclarée non exécutée (%s) et un effet la cite pourtant : '
                    . "l'un des deux a changé d'avis.",
                    $number,
                    $name,
                    self::NOT_AN_EXECUTED_ACTION[$number],
                ));

                continue;
            }

            self::assertArrayHasKey($number, $anchored, sprintf(
                'La règle %s nomme la Game Action « %s » et aucun effet ne la cite. '
                . 'Soit le dictionnaire a un trou, soit cette action est à nommer comme '
                . 'non exécutée, avec son motif.',
                $number,
                $name,
            ));
        }
    }

    /**
     * Chaque effet du dictionnaire cite au moins une règle, et chaque numéro cité existe.
     *
     * ⚠️ **Ce test ne dit rien de la JUSTESSE d'une citation**, et c'est écrit ici parce que le
     * dossier s'y est déjà trompé : `recall` a cité `451-455` — les règles du **Move** — pendant
     * des mois, dans l'entrée dont tout l'intérêt est qu'un Recall n'est *pas* un Move. Le numéro
     * existait, donc rien ici ne l'aurait vu.
     */
    public function test_every_effect_entry_anchors_in_a_rule_that_exists(): void
    {
        foreach (self::effects() as $entry) {
            $id = (string) $entry['id'];
            $cited = self::citedRules((string) ($entry['description'] ?? ''));

            if (isset(self::WITHOUT_A_DEFINING_RULE[$id])) {
                continue;
            }

            self::assertNotSame([], $cited, sprintf(
                '`%s` ne cite aucune règle dans sa description. Une entrée sans ancrage est un '
                . 'vocabulaire inventé — ou une entrée à nommer comme telle, avec son motif.',
                $id,
            ));

            foreach ($cited as $number) {
                if (in_array($number, self::STALE_CITATIONS[$id] ?? [], true)) {
                    continue;
                }

                self::assertArrayHasKey(
                    $number,
                    self::$numbers,
                    sprintf('`%s` cite la règle %s, que le règlement ne porte pas.', $id, $number),
                );
            }
        }
    }

    /**
     * La liste des citations périmées est **toujours périmée** — sinon c'est elle qu'il faut
     * reprendre.
     *
     * Un desserrage nommé se garde des deux côtés : le jour où une révision recrée `464.1.b`, ce
     * test rougit et rappelle qu'une entrée du dictionnaire a cessé d'être fausse. Sans lui, la
     * liste survivrait à ce qu'elle décrit, et c'est exactement ce que ce dépôt reproche à un
     * fichier généré qui survit à sa dérivation.
     */
    public function test_the_stale_citations_are_still_stale(): void
    {
        foreach (self::STALE_CITATIONS as $id => $numbers) {
            foreach ($numbers as $number) {
                self::assertArrayNotHasKey($number, self::$numbers, sprintf(
                    'Le règlement porte de nouveau la règle %s : la citation de `%s` a cessé '
                    . "d'être périmée, et c'est cette liste qu'il faut reprendre.",
                    $number,
                    $id,
                ));
            }
        }
    }

    /**
     * Le nom en gras d'une règle : `432. **Burn Out**` rend `Burn Out`.
     *
     * `[^*]+` et non `[A-Za-z ]+` : c'est le trait d'union de `**Quick-Draw**` qui a fait rater ce
     * mot-clé une première fois, et le motif étroit est la seule cause du trou.
     */
    private static function boldName(string $text): ?string
    {
        if (preg_match('/^\*\*([^*]+?)\*\*/u', $text, $matches) !== 1) {
            return null;
        }

        return trim($matches[1], " ,.;:\t\n");
    }

    /**
     * Les numéros de règle qu'une description cite — `See 414. Draw.`, `(rule 189, rule 359.3.f.4)`.
     *
     * @return list<string>
     */
    private static function citedRules(string $description): array
    {
        preg_match_all('/(?<![\w.,-])(\d{3}(?:\.(?:\d{1,2}|[a-z]))*)(?![\w-])/u', $description, $m);

        /** @var list<string> $found */
        $found = array_values(array_unique($m[1]));

        return $found;
    }

    /**
     * Les têtes NOMMÉES d'une plage de numéros — celles qui portent un titre ou un nom en gras.
     *
     * @return array<int|string, string>
     */
    private static function namedBetween(int $from, int $to): array
    {
        $found = [];

        foreach (self::$named as $index => $name) {
            // PHP retourne une clef `'305'` en `int`, donc le numéro se relit en chaîne avant
            // toute comparaison — un `ctype_digit(305)` est déprécié et, surtout, `'103.3'` et
            // `103` ne doivent pas se ressembler ici.
            $number = (string) $index;

            if (!ctype_digit($number)) {
                continue;
            }

            $value = (int) $number;
            if ($value >= $from && $value <= $to) {
                $found[$number] = $name;
            }
        }

        ksort($found);

        return $found;
    }

    private static function slug(string $name): string
    {
        return strtolower((string) preg_replace('/[^A-Za-z0-9]+/u', '_', $name));
    }

    /** @return list<array<string, mixed>> */
    private static function keywords(): array
    {
        /** @var list<array<string, mixed>> $entries */
        $entries = self::decode(self::KNOWLEDGE . '/KeywordDictionary.json')['keywords'];

        return $entries;
    }

    /** @return list<array<string, mixed>> */
    private static function effects(): array
    {
        /** @var list<array<string, mixed>> $entries */
        $entries = self::decode(self::KNOWLEDGE . '/EffectDictionary.json')['effects'];

        return $entries;
    }

    /** @return array<string, mixed> */
    private static function decode(string $path): array
    {
        $contents = file_get_contents($path);
        self::assertIsString($contents, sprintf('%s est illisible.', $path));

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
