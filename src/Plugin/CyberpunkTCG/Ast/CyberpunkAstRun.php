<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;

/**
 * **One compilation of the tracked corpus** (cyberpunk E2/2.1), shared by the `cyberpunk:ast:*` commands: the
 * corpus, the vocabularies and the compiler, each card compiled once and validated against the CardAst schema. No
 * database, no network ; a Set filter keeps the cards one of whose printings belongs to it.
 */
final class CyberpunkAstRun
{
    public const SCHEMA = 'src/Plugin/CyberpunkTCG/Resources/Schema/CardAst.schema.json';
    public const ARTIFACTS = 'src/Plugin/CyberpunkTCG/Resources/Knowledge/CardAst';

    public function __construct(
        private readonly string $projectDir,
        private readonly CyberpunkAstCorpus $corpus,
    ) {
    }

    /**
     * @return list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> in corpus order
     */
    public function compile(?string $set = null, ?string $slug = null): array
    {
        $directory = $this->projectDir.'/'.CyberpunkAstVocabulary::DIRECTORY;
        $vocabulary = CyberpunkAstVocabulary::fromDirectory($directory);
        $revision = self::json($directory.'/verbs.json')['source']['revision'] ?? '?';
        $compiler = new CyberpunkCardAstCompiler($vocabulary, \is_string($revision) ? $revision : '?');
        $schema = self::json($this->projectDir.'/'.self::SCHEMA);
        $compiled = [];
        foreach ($this->corpus->read($this->projectDir.'/'.CyberpunkGame::CORPUS_PATH) as $card) {
            if (($set !== null && !\in_array($set, $card->sets, true)) || ($slug !== null && $card->slug !== $slug)) {
                continue;
            }
            $artifact = $compiler->compile($card);
            $errors = CyberpunkJsonSchema::validate($artifact, $schema);
            $compiled[] = ['card' => $card, 'artifact' => $artifact, 'errors' => $errors];
        }

        return $compiled;
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : [];
    }

    /** The artifact as it is written: pretty JSON, one trailing newline — the same corpus, the same bytes. */
    public static function encode(mixed $document): string
    {
        return json_encode(
            $document,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR,
        )."\n";
    }
}
