<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * L'index inversé, chargé une fois et interrogé par clef — la moitié « lookup » de
 * `PROJECT_GUIDELINES.md` §5.3.
 *
 * `InteractionIndexBuilder` le construit sur tout le pool ; cette classe-ci ne fait que le
 * lire, et c'est délibérément tout ce qu'elle sait faire. Un deck ne le reconstruit jamais :
 * il interroge des clefs, ce qui est la différence entre le principe 6 et une comparaison
 * exhaustive déguisée.
 *
 * Les cinq **natures** de §5.2 sont dérivées du préfixe de la clef, jamais stockées dans
 * l'index : une clef `event:move_completed` est un appariement Trigger-enabling par ce qu'elle
 * est, pas par une étiquette qu'on lui aurait collée. Deux des cinq n'ont aucune clef
 * aujourd'hui, et elles sont déclarées ici plutôt que tues — voir `NATURES`.
 */
final readonly class InteractionIndex
{
    public const TRIGGER_ENABLING = 'trigger_enabling';

    public const COST_ENABLING = 'cost_enabling';

    public const TARGET_ENABLING = 'target_enabling';

    public const CONDITION_ENABLING = 'condition_enabling';

    public const KEYWORD_COMPOSITION = 'keyword_composition';

    /**
     * Les cinq colonnes de §5.2, et **ce que l'index sait en remplir**.
     *
     * `target_enabling` et `condition_enabling` n'ont aucun préfixe : rien ne les indexe
     * encore. Elles restent listées parce qu'une colonne vide et une colonne absente ne disent
     * pas la même chose — la première est un chantier nommé, la seconde un oubli invisible.
     * C'est la même règle que les `relation: none` des deux tables de règles.
     *
     * @var array<string, list<string>> nature => préfixes de clef qui l'alimentent
     */
    public const NATURES = [
        self::TRIGGER_ENABLING => ['event:'],
        self::COST_ENABLING => ['zone:', 'resource:'],
        self::TARGET_ENABLING => [],
        self::CONDITION_ENABLING => [],
        self::KEYWORD_COMPOSITION => ['keyword:'],
    ];

    /** @var array<string, list<string>> */
    private array $provides;

    /** @var array<string, list<string>> */
    private array $requires;

    public function __construct(private string $path)
    {
        $payload = json_decode((string) @file_get_contents($this->path), true);
        $payload = \is_array($payload) ? $payload : [];

        $this->provides = \is_array($payload['provides'] ?? null) ? $payload['provides'] : [];
        $this->requires = \is_array($payload['requires'] ?? null) ? $payload['requires'] : [];
    }

    /**
     * `false` sur un dépôt fraîchement cloné : l'index n'est pas versionné, comme les
     * artefacts dont il dérive. L'appelant a alors une commande à nommer, pas une exception à
     * lever.
     */
    public function exists(): bool
    {
        return $this->provides !== [] || $this->requires !== [];
    }

    /** @return list<string> les clefs qu'au moins une carte demande */
    public function demandedKeys(): array
    {
        return array_keys($this->requires);
    }

    /** @return list<string> */
    public function providersOf(string $key): array
    {
        return $this->provides[$key] ?? [];
    }

    /** @return list<string> */
    public function consumersOf(string $key): array
    {
        return $this->requires[$key] ?? [];
    }

    /**
     * La nature d'une clef, ou `null` si son préfixe n'est rattaché à aucune — ce qui est un
     * défaut de câblage, pas une donnée : un lecteur doit pouvoir le signaler.
     */
    public function natureOf(string $key): ?string
    {
        foreach (self::NATURES as $nature => $prefixes) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($key, $prefix)) {
                    return $nature;
                }
            }
        }

        return null;
    }
}
