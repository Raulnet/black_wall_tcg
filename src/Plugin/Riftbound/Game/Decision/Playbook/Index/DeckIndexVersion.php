<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Exception\InvalidDeckIndex;

/**
 * **Ce dont un index de deck est la compilation** — `versions.playbook` et `versions.classification` de
 * `DeckIndex.schema.json` (task E2/1.13) : le `derivedFrom.contentFingerprint` du Playbook compilé, et la
 * {@see ClassificationVersion} de l'index général (task 1.4).
 *
 * C'est la **cascade** de la note du 2026-10-22 §3 : un changement de l'AST déplace la classification et rend tous
 * les index périmés, un changement du Playbook d'un deck ne rend périmé que le sien. {@see self::isStaleAgainst()}
 * le dit ; lire ce qui est sur disque pour le savoir est la task 2.9.
 */
final readonly class DeckIndexVersion
{
    public function __construct(
        public string $playbook,
        public ClassificationVersion $classification,
    ) {
        if (1 !== preg_match(ClassificationVersion::FINGERPRINT_PATTERN, $playbook)) {
            throw InvalidDeckIndex::invalidVersion($playbook);
        }
    }

    public function equals(self $other): bool
    {
        return $this->playbook === $other->playbook && $this->classification->equals($other->classification);
    }

    /**
     * Vrai ssi l'index ne compile plus ce qui est courant : le Playbook a une autre empreinte, OU la classification
     * une autre version. Les deux égales : l'index est frais.
     */
    public function isStaleAgainst(string $playbookVersion, ClassificationVersion $classification): bool
    {
        return $this->playbook !== $playbookVersion || !$this->classification->equals($classification);
    }
}
