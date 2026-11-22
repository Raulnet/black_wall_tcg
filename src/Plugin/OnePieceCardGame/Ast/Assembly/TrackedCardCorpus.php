<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The tracked corpus, as the assembler reads it** (one-piece E4/3.1): the English face of each card NUMBER of
 * `Cards/cards.normalized.json` (`english`: `name`, `types`, `text`, `triggerText` — ADR 0208), and the names and the
 * types it prints, against which a `Reference` is resolved (⚖️ E4-6).
 *
 * **How a name or a type compares** (`document/ast/assembler.md#references`): to the letter, case included — a card
 * name is a proper noun, and no fold of the lexicon reads a capital as a small letter inside a name —, after the
 * `typography` fold of the lexicon (the curly apostrophe read as the straight one, the no-break space as a space),
 * which both the printed reference and the corpus go through. A number counts once, whatever its printings
 * (ADR 0206); the example is the first number, in number order.
 *
 * Read once, on the first call.
 */
final class TrackedCardCorpus implements ReferenceCorpus
{
    private const LANGUAGE = 'en';
    private const TYPOGRAPHY = 'typography';

    /** @var array<string, CardFace|null>|null number => face, `null` when the number has no English face */
    private ?array $faces = null;

    /** @var array<string, list<string>> folded name => numbers */
    private array $names = [];

    /** @var array<string, list<string>> folded type => numbers */
    private array $types = [];

    /** @var array<string, string> */
    private array $fold = [];

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json')]
        private readonly string $corpusFile,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary')]
        private readonly string $dictionaryDirectory,
    ) {
    }

    /** @return list<string> every card number of the corpus, in number order */
    public function numbers(): array
    {
        return array_keys($this->faces());
    }

    /** The English face of a number, `null` when the corpus has the number without one. */
    public function face(string $number): ?CardFace
    {
        $faces = $this->faces();
        if (!\array_key_exists($number, $faces)) {
            throw new \OutOfBoundsException("{$number} is not a card number of the corpus.");
        }

        return $faces[$number];
    }

    public function named(string $name): ?ReferenceTarget
    {
        $this->faces();

        return self::target($this->names[$this->folded($name)] ?? []);
    }

    public function typed(string $type): ?ReferenceTarget
    {
        $this->faces();

        return self::target($this->types[$this->folded($type)] ?? []);
    }

    public function typedIncluding(string $text): ?ReferenceTarget
    {
        $this->faces();

        return $this->including($this->types, $text);
    }

    public function namedIncluding(string $text): ?ReferenceTarget
    {
        $this->faces();

        return $this->including($this->names, $text);
    }

    /**
     * The holders of every key of `$index` (a folded name or type) that includes `$text`, folded the same way.
     *
     * @param array<string, list<string>> $index
     */
    private function including(array $index, string $text): ?ReferenceTarget
    {
        $needle = $this->folded($text);
        $numbers = [];
        foreach ($index as $type => $holders) {
            if ($needle !== '' && str_contains((string) $type, $needle)) {
                array_push($numbers, ...$holders);
            }
        }
        $numbers = array_values(array_unique($numbers));
        sort($numbers);

        return self::target($numbers);
    }

    /** @return array<string, CardFace|null> */
    private function faces(): array
    {
        if ($this->faces !== null) {
            return $this->faces;
        }
        $this->fold = $this->typography();
        $corpus = json_decode((string) file_get_contents($this->corpusFile), true, 512, \JSON_THROW_ON_ERROR);
        $faces = [];
        foreach (\is_array($corpus) ? (array) ($corpus['cards'] ?? []) : [] as $card) {
            $number = (string) $card['number'];
            $english = $card['english'] ?? null;
            $faces[$number] = \is_array($english) ? $this->index($number, $english) : null;
        }
        ksort($faces, \SORT_STRING);
        $this->faces = $faces;

        return $faces;
    }

    /** @param array<string, mixed> $english */
    private function index(string $number, array $english): CardFace
    {
        if (\is_string($english['name'] ?? null)) {
            $this->names[$this->folded($english['name'])][] = $number;
        }
        foreach (array_unique((array) ($english['types'] ?? [])) as $type) {
            $this->types[$this->folded((string) $type)][] = $number;
        }
        $text = $english['text'] ?? null;
        $trigger = $english['triggerText'] ?? null;

        return new CardFace(self::LANGUAGE, \is_string($text) ? $text : null, \is_string($trigger) ? $trigger : null);
    }

    private function folded(string $text): string
    {
        return strtr($text, $this->fold);
    }

    /**
     * The `typography` fold of the reference language's lexicon: each character of a group read as the first.
     *
     * @return array<string, string>
     */
    private function typography(): array
    {
        $file = "{$this->dictionaryDirectory}/lexicon." . self::LANGUAGE . '.json';
        $lexicon = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        $map = [];
        foreach (\is_array($lexicon) ? (array) ($lexicon['folds'] ?? []) : [] as $fold) {
            if (($fold['id'] ?? null) !== self::TYPOGRAPHY) {
                continue;
            }
            foreach ((array) ($fold['equivalents'] ?? []) as $group) {
                $group = array_values((array) $group);
                foreach (\array_slice($group, 1) as $other) {
                    $map[(string) $other] = (string) $group[0];
                }
            }
        }

        return $map;
    }

    /** @param list<string> $numbers in number order */
    private static function target(array $numbers): ?ReferenceTarget
    {
        $numbers = array_values(array_unique($numbers));
        sort($numbers);

        return $numbers === [] ? null : new ReferenceTarget(\count($numbers), $numbers[0]);
    }
}
