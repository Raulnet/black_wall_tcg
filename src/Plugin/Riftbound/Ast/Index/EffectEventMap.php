<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Lecture de `Resources/Knowledge/EffectEventMap.json` — la table effet → événement de
 * l'étape 12 tâche 1, dont chaque ligne porte son numéro de règle.
 *
 * Le lecteur ne juge rien : il rend ce que la table dit. Ce qu'elle ne dit pas — `relation:
 * none` — sort comme une liste vide, ce qui est la réponse citée et non un trou.
 *
 * `suppresses` n'est pas rendu par `produces()` et c'est le point : une carte qui contre ne
 * fournit pas `card_played`, elle l'empêche. Confondre les deux ferait d'un `Counter` un
 * fournisseur pour toutes les cartes qui se déclenchent sur un jeu de carte, soit l'inverse
 * exact de ce que la règle 425.1.b énonce.
 */
final readonly class EffectEventMap
{
    /** @var array<string, list<string>> effectId => événements produits */
    private array $produces;

    /** @var array<string, list<string>> effectId => événements supprimés */
    private array $suppresses;

    public function __construct(string $path)
    {
        $payload = json_decode((string) file_get_contents($path), true);
        $links = \is_array($payload) && \is_array($payload['links'] ?? null) ? $payload['links'] : [];

        $produces = [];
        $suppresses = [];
        foreach ($links as $link) {
            if (!\is_array($link) || !\is_string($link['effectId'] ?? null) || !\is_string($link['eventId'] ?? null)) {
                continue;
            }

            if ($link['relation'] === 'produces') {
                $produces[$link['effectId']][] = $link['eventId'];
            } elseif ($link['relation'] === 'suppresses') {
                $suppresses[$link['effectId']][] = $link['eventId'];
            }
        }

        $this->produces = $produces;
        $this->suppresses = $suppresses;
    }

    /** @return list<string> */
    public function produces(string $effectId): array
    {
        return $this->produces[$effectId] ?? [];
    }

    /** @return list<string> */
    public function suppresses(string $effectId): array
    {
        return $this->suppresses[$effectId] ?? [];
    }
}
