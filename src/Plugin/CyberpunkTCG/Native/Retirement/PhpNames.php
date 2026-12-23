<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/**
 * The names one PHP file refers to, read from its TOKENS and never from its text (cyberpunk E12/0.1).
 *
 * <a id="ce-qui-est-un-nom"></a>
 * A `use` (grouped or aliased), a fully qualified name in the body, a name qualified from an import or from the
 * namespace, and a bare name, which PHP resolves in the file's own namespace when no `use` declares it — two classes of
 * one directory refer to each other without any `use`, and the graph needs that edge. A docblock or a string naming a
 * class is not a name: it runs nothing.
 */
final readonly class PhpNames
{
    /**
     * @param list<string> $names      the names referred to, resolved, a bare name of the namespace included
     * @param list<string> $implements the interfaces the class declares, resolved
     */
    private function __construct(public string $namespace, public array $names, public array $implements)
    {
    }

    public static function of(string $source): self
    {
        $tokens = array_values(array_filter(
            \PhpToken::tokenize($source),
            static fn (\PhpToken $token): bool => !$token->isIgnorable(),
        ));
        $namespace = self::namespaceOf($tokens);
        [$imports, $body] = self::split($tokens);
        $names = array_fill_keys(array_values($imports), true);
        $implements = [];
        $declaring = false;
        foreach ($body as $token) {
            $declaring = match (true) {
                $token->is(\T_IMPLEMENTS) => true,
                '{' === $token->text => false,
                default => $declaring,
            };
            $name = self::resolve($token, $namespace, $imports);
            if (null === $name) {
                continue;
            }
            $names[$name] = true;
            if ($declaring) {
                $implements[] = $name;
            }
        }

        return new self($namespace, array_map('strval', array_keys($names)), $implements);
    }

    /** @return list<string> the names under one of these prefixes, sorted */
    public function under(string ...$prefixes): array
    {
        $found = array_filter($this->names, static function (string $name) use ($prefixes): bool {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($name, $prefix)) {
                    return true;
                }
            }

            return false;
        });
        sort($found);

        return $found;
    }

    /** @param list<\PhpToken> $tokens */
    private static function namespaceOf(array $tokens): string
    {
        foreach ($tokens as $index => $token) {
            if ($token->is(\T_NAMESPACE)) {
                return $tokens[$index + 1]->text;
            }
        }

        return '';
    }

    /**
     * The imports of the file, by alias, and the tokens left once they are taken out. A `use` inside braces is a
     * trait's or a closure's, never an import.
     *
     * @param list<\PhpToken> $tokens
     *
     * @return array{array<string, string>, list<\PhpToken>}
     */
    private static function split(array $tokens): array
    {
        $imports = [];
        $body = [];
        $depth = 0;
        for ($i = 0, $count = \count($tokens); $i < $count; ++$i) {
            $token = $tokens[$i];
            if ($token->is(\T_USE) && 0 === $depth && '(' !== $tokens[$i + 1]->text) {
                $statement = '';
                for (++$i; $i < $count && ';' !== $tokens[$i]->text; ++$i) {
                    $statement .= $tokens[$i]->is(\T_AS) ? ' as ' : $tokens[$i]->text;
                }
                $imports += self::imports($statement);
                continue;
            }
            $depth += match (true) {
                '{' === $token->text, $token->is([\T_CURLY_OPEN, \T_DOLLAR_OPEN_CURLY_BRACES]) => 1,
                '}' === $token->text => -1,
                default => 0,
            };
            $body[] = $token;
        }

        return [$imports, $body];
    }

    /** @return array<string, string> alias → name, for `A\B`, `A\B as C`, `A\{B, C\D as E}` and `A\B, C\D` */
    private static function imports(string $statement): array
    {
        $prefix = '';
        if (1 === preg_match('/^([^{]*)\{(.*)\}$/s', $statement, $group)) {
            [, $prefix, $statement] = $group;
        }
        $imports = [];
        foreach (array_filter(explode(',', $statement)) as $one) {
            $parts = explode(' as ', $one);
            $name = ltrim($prefix . $parts[0], '\\');
            $segments = explode('\\', $name);
            $imports[$parts[1] ?? end($segments)] = $name;
        }

        return $imports;
    }

    /** @param array<string, string> $imports */
    private static function resolve(\PhpToken $token, string $namespace, array $imports): ?string
    {
        if ($token->is(\T_NAME_FULLY_QUALIFIED)) {
            return ltrim($token->text, '\\');
        }
        if (!$token->is([\T_NAME_QUALIFIED, \T_STRING])) {
            return null;
        }
        $segments = explode('\\', $token->text, 2);
        $base = $imports[$segments[0]] ?? ltrim($namespace . '\\' . $segments[0], '\\');

        return isset($segments[1]) ? $base . '\\' . $segments[1] : $base;
    }
}
