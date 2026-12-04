<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * The three closed vocabularies of the AST criteria of `/cards` (cyberpunk E2/5.1), read from the plugin's own files —
 * never a list rewritten in the template:
 *
 * - **keyword**: the entries of `Resources/Dictionary/keywords.json` printed between braces (`{Go Solo}` → `go_solo`,
 *   labelled « Go Solo »); `☆` and `€$` are symbols, not braced terms, and the AST never names them as a keyword;
 * - **genre**: the `genre` enum of `Resources/Schema/CardAst.schema.json`, labelled by its id as the schema writes it;
 * - **verb** — « what the card does »: the entries of `Resources/Dictionary/verbs.json`, labelled by their first
 *   printed form (`look_at` → « look at »), **as they are**, then one **effect on a keyword** per braced keyword
 *   (`on_blocker`, « effect on Blocker », its rule the keyword's — ADR 0549, {@see CyberpunkAstFacets}).
 *
 * - **group** — the effect groups of « what the card does » (ADR 0550), `Resources/Dictionary/effect-groups.json`
 *   (schema `Resources/Schema/EffectGroups.schema.json`): each groups values of the verb vocabulary, every value in
 *   one group and one only — {@see self::members()}.
 *
 * Each vocabulary is `id => ['label' => …, 'rule' => ?string]`, in the file's order.
 */
final class CyberpunkFacetDictionary
{
    public const KEYWORD = 'keyword';

    public const GENRE = 'genre';

    public const VERB = 'verb';

    public const GROUP = 'group';

    public const GROUPS_FILE = 'effect-groups.json';

    /** @var array<string, array<string, array{label: string, rule: ?string}>>|null */
    private ?array $vocabularies = null;

    /** @var array<string, list<string>> group id => its values of the verb vocabulary */
    private array $members = [];

    public function __construct(private readonly string $projectDir)
    {
    }

    /** @return array<string, array{label: string, rule: ?string}> id => entry, for one of the three criteria */
    public function entries(string $criterion): array
    {
        $this->vocabularies ??= $this->read();

        return $this->vocabularies[$criterion] ?? [];
    }

    /** @return list<string> */
    public function ids(string $criterion): array
    {
        return array_keys($this->entries($criterion));
    }

    /**
     * The values of « what the card does » a group ranges, in the file's order; none for an unknown group.
     *
     * @return list<string>
     */
    public function members(string $group): array
    {
        $this->vocabularies ??= $this->read();

        return $this->members[$group] ?? [];
    }

    /** The label of an id, or the id itself when the dictionary no longer has it — a chip never disappears. */
    public function label(string $criterion, string $id): string
    {
        return $this->entries($criterion)[$id]['label'] ?? $id;
    }

    /** @return array<string, array<string, array{label: string, rule: ?string}>> */
    private function read(): array
    {
        $directory = $this->projectDir.'/'.CyberpunkAstVocabulary::DIRECTORY;
        $keywords = [];
        foreach (self::list(self::json($directory.'/keywords.json')['keywords'] ?? null) as $entry) {
            $printed = (string) ($entry['printed'] ?? '');
            if (preg_match('/^\{([^{}]+)\}$/u', $printed, $m) === 1) {
                $keywords[(string) $entry['id']] = ['label' => $m[1], 'rule' => self::rule($entry)];
            }
        }
        $verbs = [];
        foreach (self::list(self::json($directory.'/verbs.json')['entries'] ?? null) as $entry) {
            $printed = self::list($entry['printed'] ?? null)[0]['text'] ?? $entry['id'];
            $verbs[(string) $entry['id']] = ['label' => (string) $printed, 'rule' => self::rule($entry)];
        }
        foreach ($keywords as $id => $keyword) {
            $verbs[CyberpunkAstFacets::ON_KEYWORD.$id] = ['label' => 'effect on '.$keyword['label']] + $keyword;
        }
        $genres = [];
        foreach (self::genreIds($this->projectDir.'/'.CyberpunkAstRun::SCHEMA) as $id) {
            $genres[$id] = ['label' => str_replace('_', ' ', $id), 'rule' => null];
        }

        $groups = [];
        foreach (self::list(self::json($directory.'/'.self::GROUPS_FILE)['groups'] ?? null) as $entry) {
            $groups[(string) $entry['id']] = ['label' => (string) $entry['label'], 'rule' => null];
            $this->members[(string) $entry['id']] = self::strings($entry['members'] ?? null);
        }

        return [self::KEYWORD => $keywords, self::GENRE => $genres, self::VERB => $verbs, self::GROUP => $groups];
    }

    /** @return list<string> the `genre` enum of a line, as the CardAst schema writes it */
    private static function genreIds(string $schema): array
    {
        $document = self::json($schema);
        $enum = $document['$defs']['Line']['properties']['genre']['enum'] ?? null;

        return \is_array($enum) ? array_values(array_filter($enum, 'is_string')) : [];
    }

    /** @param array<mixed> $entry */
    private static function rule(array $entry): ?string
    {
        return \is_string($entry['rule'] ?? null) ? $entry['rule'] : null;
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : [];
    }

    /** @return list<string> */
    private static function strings(mixed $value): array
    {
        return \is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }

    /** @return list<array<mixed>> */
    private static function list(mixed $value): array
    {
        return \is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }
}
