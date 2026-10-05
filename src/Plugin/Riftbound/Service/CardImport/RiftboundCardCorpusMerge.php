<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\CardImport;

/**
 * Confronte les cartes de la galerie à celles de `cards.json`, par `id`, et rend le corpus fusionné
 * avec ce qui a bougé. Fonction pure : ni réseau, ni fichier.
 *
 * **Par défaut, seules les cartes NEUVES entrent** ; une carte déjà suivie n'est pas réécrite. La
 * raison est mesurée (2026-10-05) : la galerie a changé la forme de cartes existantes — le nom de
 * 301 d'entre elles est désormais coupé en `name` + `subtitle` (« Ahri, Alluring » → « Ahri » /
 * « Alluring »), 40 `might` et 5 `cardType` diffèrent — et les listes de decks comme les artefacts
 * CardAst sont clefés sur l'ancienne forme. Les réécrire est une décision, donc une option
 * (`$updateExisting`), jamais l'effet de bord d'un ajout de Set.
 *
 * Une carte que la galerie ne porte plus est **signalée et gardée** : un retrait de la source ne
 * retire rien du corpus en silence.
 */
final readonly class RiftboundCardCorpusMerge
{
    /**
     * @param list<array<string, mixed>> $tracked les entrées `cards` de cards.json, dans leur ordre
     * @param list<array<string, mixed>> $gallery les cartes de la galerie
     */
    public function merge(array $tracked, array $gallery, bool $updateExisting = false): RiftboundCardCorpusMergeResult
    {
        $galleryById = [];
        foreach ($gallery as $card) {
            $galleryById[$this->idOf($card)] ??= $card;
        }

        $trackedIds = [];
        $changed = [];
        $cards = [];
        foreach ($tracked as $card) {
            $id = $this->idOf($card);
            $trackedIds[$id] = true;
            $fields = isset($galleryById[$id]) ? $this->changedFields($card, $galleryById[$id]) : [];

            if ($fields !== []) {
                $changed[$id] = $fields;
            }

            $cards[] = $updateExisting && isset($galleryById[$id]) ? $galleryById[$id] : $card;
        }

        // Les neuves s'ajoutent à la SUITE, dans l'ordre de la galerie : les entrées suivies ne
        // bougent pas de place, donc le diff du fichier ne montre que ce qui est entré.
        $added = array_values(array_diff_key($galleryById, $trackedIds));

        return new RiftboundCardCorpusMergeResult(
            [...$cards, ...$added],
            $added,
            $changed,
            array_keys(array_diff_key($trackedIds, $galleryById)),
            $updateExisting,
        );
    }

    /**
     * @param array<string, mixed> $card
     */
    private function idOf(array $card): string
    {
        $id = $card['id'] ?? null;

        if (!\is_string($id) || $id === '') {
            throw new \RuntimeException('Une carte sans `id` ne peut pas être confrontée au corpus.');
        }

        return $id;
    }

    /**
     * Les champs de premier niveau qui diffèrent, **libellés mis à part** : un `label` est un texte
     * d'interface que la locale traduit (« Set de cartes » / « Card Set », « Unleashed » /
     * « Déchaînement ») et ne dit rien de la carte.
     *
     * @param array<string, mixed> $tracked
     * @param array<string, mixed> $gallery
     *
     * @return list<string>
     */
    private function changedFields(array $tracked, array $gallery): array
    {
        $fields = [];
        foreach (array_keys($tracked + $gallery) as $field) {
            if ($this->withoutLabels($tracked[$field] ?? null) != $this->withoutLabels($gallery[$field] ?? null)) {
                $fields[] = (string) $field;
            }
        }

        return $fields;
    }

    private function withoutLabels(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }

        unset($value['label']);

        return array_map($this->withoutLabels(...), $value);
    }
}
