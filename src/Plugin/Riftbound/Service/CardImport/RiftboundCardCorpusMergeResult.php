<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\CardImport;

/**
 * Ce qu'une confrontation galerie / `cards.json` a trouvé — voir `RiftboundCardCorpusMerge`.
 */
final readonly class RiftboundCardCorpusMergeResult
{
    /**
     * @param list<array<string, mixed>>  $cards           le corpus à écrire
     * @param list<array<string, mixed>>  $added           les cartes que cards.json n'avait pas
     * @param array<string, list<string>> $changed         id suivi → champs qui diffèrent dans la galerie
     * @param list<string>                $missing         ids suivis que la galerie ne porte plus
     * @param bool                        $existingUpdated `$changed` a été APPLIQUÉ (sinon seulement relevé)
     */
    public function __construct(
        public array $cards,
        public array $added,
        public array $changed,
        public array $missing,
        public bool $existingUpdated,
    ) {
    }

    /**
     * @return array<string, int> identifiant de Set → nombre de cartes ajoutées
     */
    public function addedBySet(): array
    {
        $counts = [];
        foreach ($this->added as $card) {
            $set = (string) ($card['set']['value']['id'] ?? '?');
            $counts[$set] = ($counts[$set] ?? 0) + 1;
        }
        ksort($counts);

        return $counts;
    }

    /**
     * @return array<string, int> champ → nombre de cartes suivies où il diffère
     */
    public function changedByField(): array
    {
        $counts = [];
        foreach ($this->changed as $fields) {
            foreach ($fields as $field) {
                $counts[$field] = ($counts[$field] ?? 0) + 1;
            }
        }
        arsort($counts);

        return $counts;
    }

    public function writesSomething(): bool
    {
        return $this->added !== [] || ($this->existingUpdated && $this->changed !== []);
    }
}
