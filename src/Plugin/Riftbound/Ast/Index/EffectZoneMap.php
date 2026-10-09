<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Lecture de `Resources/Knowledge/EffectZoneMap.json` — quelle zone un effet remplit, laquelle
 * il vide, et de qui.
 *
 * La table existe parce que **l'artefact ne le dit presque jamais** : sur les 41 cartes du
 * corpus qui tuent, six seulement portent un `toZone` explicite. La destination d'un `kill` est
 * une conséquence des règles (429.1, 108.2.b), pas une propriété écrite carte par carte — donc
 * elle est citée une fois ici plutôt que devinée 41 fois.
 *
 * `side` est le champ délicat : `actor` désigne les zones du joueur qui agit, `target` celles de
 * la carte visée — et ce sont deux joueurs différents dès qu'on tue une unité adverse (056.2).
 * `node` signifie que seul le nœud sait, ce qui est le cas de `place_in_zone` et de lui seul.
 */
final readonly class EffectZoneMap
{
    /** @var array<string, array{fills: ?string, empties: ?string, side: ?string}> */
    private array $zones;

    public function __construct(string $path)
    {
        $payload = json_decode((string) file_get_contents($path), true);
        $rows = \is_array($payload) && \is_array($payload['zones'] ?? null) ? $payload['zones'] : [];

        $zones = [];
        foreach ($rows as $row) {
            if (!\is_array($row) || !\is_string($row['effectId'] ?? null)) {
                continue;
            }

            $zones[$row['effectId']] = [
                'fills' => \is_string($row['fills'] ?? null) ? $row['fills'] : null,
                'empties' => \is_string($row['empties'] ?? null) ? $row['empties'] : null,
                'side' => \is_string($row['side'] ?? null) ? $row['side'] : null,
            ];
        }

        $this->zones = $zones;
    }

    /**
     * Si la table connaît ce verbe — ce qui est aussi la façon de distinguer un nœud de coût
     * (`kind: "discard"`) d'un nœud de structure (`kind: "cost_gated"`), sans contexte de
     * parcours.
     */
    public function knows(string $effectId): bool
    {
        return isset($this->zones[$effectId]);
    }

    public function fills(string $effectId): ?string
    {
        return $this->zones[$effectId]['fills'] ?? null;
    }

    public function empties(string $effectId): ?string
    {
        return $this->zones[$effectId]['empties'] ?? null;
    }

    public function side(string $effectId): ?string
    {
        return $this->zones[$effectId]['side'] ?? null;
    }
}
