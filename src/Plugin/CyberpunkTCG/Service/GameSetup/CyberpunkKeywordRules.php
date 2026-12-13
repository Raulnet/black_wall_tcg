<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Rule\Entity\RuleKind;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;

/**
 * <a id="un-mot-clef"></a>
 * **A keyword as « Info » shows it** — cyberpunk E9/4.4, ADR 0788: its name, its definition and its rule, read at the
 * first use of a request and never between two (`NoStaticDataTest`), never written by hand in PHP.
 *
 * - **`rule`** is the rule the closed dictionary `Resources/Dictionary/keywords.json` gives the keyword (`rule`): the
 *   numbered subtitle of chapter 11 that defines it (`11.28` for `{Blocker}`), the number `cp-anim-kit.html` prints;
 * - **`definition`** is the text of that subtitle's first rule, `{rule}.1`, word for word from the rulebook the
 *   dictionary names (`source.document`), read by the plugin's own parser (`CyberpunkRulebookParser`) — « The
 *   {BLOCKER} keyword is shorthand for … » (11.28.1). A subtitle carries no rule of its own number (measured: none of
 *   the 61 does), so its first rule is where the rulebook says what the term means;
 * - **`name`** is the term as a card prints it, braces off (`{Go Solo}` → « Go Solo »), a symbol by its reminder
 *   (`☆` → « Street Cred ») or as printed (`€$`).
 *
 * A keyword the dictionary does not declare serves its identifier as `name`, `definition` and `rule` `null`; a rule
 * with no first rule in the rulebook serves `definition: null`. The eleven entries the rulebook defines all have their
 * `{rule}.1`; the two it does not define yet (`[BREACH]`, `[CHROME X]`, ADR 0805) serve `rule` and `definition` `null`.
 */
final class CyberpunkKeywordRules
{
    private const string DICTIONARY = '/Resources/Dictionary/keywords.json';

    /** @var array<string, array{name: string, rule: string|null}>|null */
    private ?array $keywords = null;

    /** @var array<string, string>|null every numbered rule of the rulebook → its text */
    private ?array $rules = null;

    public function __construct(private readonly string $pluginDir)
    {
    }

    /** @return array{id: string, name: string, definition: string|null, rule: string|null} */
    public function of(string $id): array
    {
        $keyword = $this->keywords()[$id] ?? ['name' => $id, 'rule' => null];
        $rule = $keyword['rule'];

        return [
            'id' => $id,
            'name' => $keyword['name'],
            'definition' => null === $rule ? null : ($this->rules()[$rule . '.1'] ?? null),
            'rule' => $rule,
        ];
    }

    /** @return array<string, array{name: string, rule: string|null}> */
    private function keywords(): array
    {
        if (null !== $this->keywords) {
            return $this->keywords;
        }
        $this->keywords = [];
        foreach ((array) ($this->dictionary()['keywords'] ?? []) as $entry) {
            if (\is_array($entry) && \is_string($entry['id'] ?? null) && \is_string($entry['printed'] ?? null)) {
                $this->keywords[$entry['id']] = [
                    'name' => self::name($entry['printed'], (array) ($entry['reminders'] ?? [])),
                    'rule' => \is_string($entry['rule'] ?? null) ? $entry['rule'] : null,
                ];
            }
        }

        return $this->keywords;
    }

    /** @return array<string, string> */
    private function rules(): array
    {
        if (null !== $this->rules) {
            return $this->rules;
        }
        $document = (string) (((array) ($this->dictionary()['source'] ?? []))['document'] ?? '');
        $path = $this->pluginDir . '/document/' . basename($document);
        $this->rules = [];
        if ('' === $document || !is_file($path)) {
            return $this->rules;
        }
        foreach ((new CyberpunkRulebookParser())->parse((string) file_get_contents($path))->rules as $rule) {
            if (RuleKind::Rule === $rule->kind) {
                $this->rules[$rule->ruleIndex] = $rule->text;
            }
        }

        return $this->rules;
    }

    /** @param array<mixed> $reminders */
    private static function name(string $printed, array $reminders): string
    {
        if (1 === preg_match('/^\{(.+)\}$/u', $printed, $match)) {
            return $match[1];
        }
        $reminder = $reminders[0] ?? null;

        return \is_array($reminder) && \is_string($reminder['text'] ?? null) ? $reminder['text'] : $printed;
    }

    /** @return array<string, mixed> */
    private function dictionary(): array
    {
        $decoded = json_decode((string) file_get_contents($this->pluginDir . self::DICTIONARY), true);

        return \is_array($decoded) ? $decoded : [];
    }
}
