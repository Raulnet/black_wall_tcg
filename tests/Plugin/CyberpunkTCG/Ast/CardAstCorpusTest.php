<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\Ast\AstCard;
use App\Plugin\CyberpunkTCG\Ast\Coverage\CyberpunkAstCoverage;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Ast\LineReader;
use PHPUnit\Framework\TestCase;

/**
 * **The compiler on the tracked corpus** (cyberpunk E2/2.1): every artifact validates its schema — the priority Set
 * « Welcome to Night City — Retail » first —, two compilations give the same bytes, every recorded doubt keeps its
 * sentence unread, every genre cites a rule of the tracked rulebook, every tag a target names is a classification the
 * corpus prints, and the tracked coverage is the recompilation's.
 */
final class CardAstCorpusTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const PRIORITY_SET = 'welcometonightcityretail';
    private const RULEBOOK = '/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';

    /** @var list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}>|null */
    private ?array $compiled = null;

    public function testEveryArtifactOfThePrioritySetValidatesItsSchema(): void
    {
        $prioritySet = $this->compilation()->compile(self::PRIORITY_SET);

        self::assertCount(140, $prioritySet);
        foreach ($prioritySet as ['card' => $card, 'errors' => $errors]) {
            self::assertSame([], $errors, $card->slug);
        }
    }

    public function testEveryArtifactOfTheCorpusValidatesItsSchema(): void
    {
        foreach ($this->compiled() as ['card' => $card, 'errors' => $errors]) {
            self::assertSame([], $errors, $card->slug);
        }
    }

    public function testTwoCompilationsOfTheCorpusGiveTheSameBytes(): void
    {
        $encode = static fn (array $c): string => CyberpunkAstRun::encode($c['artifact']);

        self::assertSame(array_map($encode, $this->compiled()), array_map($encode, $this->compilation()->compile()));
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        return json_decode((string) file_get_contents(self::ROOT.$path), true, 512, \JSON_THROW_ON_ERROR);
    }

    public function testEveryRecordedQuestionKeepsASentenceOfItsCardUnread(): void
    {
        $questions = self::json('/src/Plugin/CyberpunkTCG/Resources/Dictionary/questions.json');
        $found = [];
        foreach ($this->compiled() as ['card' => $card, 'artifact' => $artifact]) {
            foreach (CyberpunkAstCoverage::unparsed($artifact) as $node) {
                if (isset($node['question'])) {
                    $found[$node['question']] = $card->slug;
                }
            }
        }
        // A doubt on who bears a line of a Gear (`about: bearer`) leaves its sentence read: CardAstGearBearerTest ;
        // so does a doubt on when part of it reads (`about: resolution`): CardAstFaqFormsTest.
        $recorded = array_column(array_filter(
            $questions['questions'],
            static fn (array $question): bool => !isset($question['about']),
        ), 'card', 'id');
        ksort($recorded);
        ksort($found);

        // Both ways: a recorded question keeps its card's sentence unread, and no unread node names a question
        // the register no longer holds (the three of cyberpunk E2/2.1 were closed by ADR 0537 to 0539).
        self::assertSame($recorded, $found);
    }

    public function testEveryGenreCitesARuleOfTheTrackedRulebook(): void
    {
        $document = (string) file_get_contents(self::ROOT.self::RULEBOOK);
        foreach (LineReader::GENRES as $genre => $rule) {
            if ($rule !== null) {
                $pattern = '/^(?:##### )?'.preg_quote($rule, '/').' /m';
                self::assertMatchesRegularExpression($pattern, $document, $genre);
            }
        }
    }

    public function testEveryTagATargetNamesIsAClassificationTheCorpusPrints(): void
    {
        $corpus = self::json('/src/Plugin/CyberpunkTCG/Cards/cards.json');
        $classifications = [];
        foreach ($corpus['cards'] as $card) {
            foreach ($card['classifications'] ?? [] as $classification) {
                $classifications[mb_strtoupper((string) $classification)] = true;
            }
        }
        foreach ($this->compiled() as ['card' => $card, 'artifact' => $artifact]) {
            foreach (self::tags($artifact) as $tag) {
                self::assertArrayHasKey($tag, $classifications, $card->slug.' names '.$tag);
            }
        }
    }

    public function testTheTrackedCoverageIsTheRecompilation(): void
    {
        $coverage = new CyberpunkAstCoverage();

        self::assertSame(
            CyberpunkAstRun::encode($coverage->coverage($this->compiled())),
            file_get_contents(self::ROOT.'/'.CyberpunkAstCoverage::COVERAGE),
            'make cyberpunk-ast-coverage',
        );
        self::assertSame(
            CyberpunkAstRun::encode($coverage->ledger($this->compiled())),
            file_get_contents(self::ROOT.'/'.CyberpunkAstCoverage::LEDGER),
            'make cyberpunk-ast-coverage',
        );
    }

    /** @return list<string> */
    private static function tags(mixed $node): array
    {
        if (!\is_array($node)) {
            return [];
        }
        $tags = \is_array($node['tags'] ?? null) ? array_values($node['tags']) : [];
        foreach ($node as $child) {
            $tags = [...$tags, ...self::tags($child)];
        }

        return $tags;
    }

    /** @return list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> */
    private function compiled(): array
    {
        return $this->compiled ??= $this->compilation()->compile();
    }

    private function compilation(): CyberpunkAstRun
    {
        return new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus());
    }
}
