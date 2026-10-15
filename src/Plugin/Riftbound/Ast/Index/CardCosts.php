<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * **Le coût IMPRIMÉ d'une carte** — Energy et Power —, lu sur le corpus normalisé, la forme de {@see CardTypes}.
 *
 * Deux lecteurs du rejeu (task-233) en ont besoin, et aucun ne le trouve dans l'artefact CardAst, qui porte ce que la
 * carte FAIT et pas ce qu'elle coûte :
 *
 * - **le lien** de la route trash : `Fizz, Trickster` rejoue « *a spell … with Energy cost no more than 3* » — un sort à
 *   5 Energy est **démontré** hors de portée (`ChainLink#trois-issues` : `nominal`), et seul le coût imprimé le dit ;
 * - **le rendement** d'un rejeu : rejouer une carte la fait **repayer** (420.3 — le Process of Play, aux coûts près
 *   que l'effet remet), et ce que Scuttle Crab coûte une seconde fois est son coût imprimé.
 *
 * Un identifiant inconnu rend `null` aux deux colonnes — un aveu, jamais un zéro supposé.
 */
final readonly class CardCosts
{
    /** @var array<string, array{energy: ?int, power: ?int}> */
    private array $costs;

    public function __construct(string $path)
    {
        $payload = json_decode((string) @file_get_contents($path), true);
        $cards = \is_array($payload) ? ($payload['cards'] ?? $payload) : [];

        $costs = [];
        foreach (\is_array($cards) ? $cards : [] as $card) {
            if (!\is_array($card) || !\is_string($card['id'] ?? null)) {
                continue;
            }

            $printed = \is_array($card['costs'] ?? null) ? $card['costs'] : [];
            $costs[$card['id']] = [
                'energy' => \is_int($printed['energy'] ?? null) ? $printed['energy'] : null,
                'power' => \is_int($printed['power'] ?? null) ? $printed['power'] : null,
            ];
        }

        $this->costs = $costs;
    }

    /** @return array{energy: ?int, power: ?int} */
    public function of(string $cardId): array
    {
        return $this->costs[$cardId] ?? ['energy' => null, 'power' => null];
    }
}
