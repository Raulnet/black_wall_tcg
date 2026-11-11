<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;

/**
 * L'index inversé, chargé une fois et interrogé par clef — la moitié « lookup » de
 * `PROJECT_GUIDELINES.md` §5.3.
 *
 * `InteractionIndexBuilder` le construit sur tout le pool ; cette classe-ci ne fait que le
 * lire, et c'est délibérément tout ce qu'elle sait faire. Un deck ne le reconstruit jamais :
 * il interroge des clefs, ce qui est la différence entre le principe 6 et une comparaison
 * exhaustive déguisée.
 *
 * Les six **natures** de §5.2 (la sixième, `replay`, depuis la task-233) sont dérivées du préfixe
 * de la clef, jamais stockées dans l'index : une clef `event:move_completed` est un appariement
 * Trigger-enabling par ce qu'elle
 * est, pas par une étiquette qu'on lui aurait collée. Deux des six n'ont aucune clef
 * aujourd'hui, et elles sont déclarées ici plutôt que tues — voir `NATURES`.
 *
 * <a id="schema-1-3"></a>
 * ## Schéma 1.3 — la section `classification`
 *
 * ⚖️ E2-1 (ADR 0168) : la classification des cartes (guideline §4) vit DANS cet index, section `classification` —
 * `{version, cards, unclassified}` obligatoires, `medianEnergy` et `byFamily` permises, toute autre clef refusée.
 * La forme exacte et ses gardes sont {@see ClassificationSection#forme} ; c'est le contrat que le builder écrit
 * (E2 3.1). `version` est une {@see ClassificationVersion} : une section dont le contenu ne refait pas l'empreinte
 * déclarée est **refusée à la lecture**, dès le constructeur.
 *
 * Un index 1.2 n'a pas de section `classification`, et **le lire n'est jamais une erreur** : la version est `null`,
 * aucune carte n'est classée (`classificationOf()` rend `null`), `unclassified()` et `byFamily()` sont vides,
 * `medianEnergy()` est `null` — la règle de `mechanics` sur un index 1.1. Les accesseurs `provides` / `requires` /
 * `selfReplays` / `mechanics` n'en lisent rien et ne changent pas.
 *
 * La classe dépasse les dix méthodes publiques de `.agent/conventions.md` : les sept de la section ne font que
 * déléguer à {@see ClassificationSection}, qui porte la lecture et les gardes — les mettre ailleurs ferait lire
 * l'index général par deux objets, ce que ⚖️ E2-1 écarte (un seul index, une seule version).
 */
final readonly class InteractionIndex
{
    public const TRIGGER_ENABLING = 'trigger_enabling';

    public const COST_ENABLING = 'cost_enabling';

    public const TARGET_ENABLING = 'target_enabling';

    public const CONDITION_ENABLING = 'condition_enabling';

    public const KEYWORD_COMPOSITION = 'keyword_composition';

    /**
     * **La sixième nature** (task-233, ⚖️ n°1 A, `PROJECT_GUIDELINES.md` §5.2) : une carte change de zone et redevient
     * jouable, donc son effet se refait — `ReplayRoute#trajectoire`. Éligible comme plan au même titre que
     * `trigger_enabling`.
     */
    public const REPLAY = 'replay';

    /**
     * Les six colonnes de §5.2, et **ce que l'index sait en remplir**.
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
        self::REPLAY => [ReplayRoute::PREFIX],
    ];

    /** @var array<string, list<string>> */
    private array $provides;

    /** @var array<string, list<string>> */
    private array $requires;

    /** @var array<string, list<array{route: string, gesture: string, cost: bool}>> */
    private array $selfReplays;

    /** @var array<string, mixed> la section `mechanics` de l'index 1.2 — vide sur un index 1.1 */
    private array $mechanics;

    /** la section `classification` de l'index 1.3 — absente sur un index 1.2 (`#schema-1-3`) */
    private ClassificationSection $classification;

    public function __construct(private string $path)
    {
        $payload = json_decode((string) @file_get_contents($this->path), true);
        $payload = \is_array($payload) ? $payload : [];

        $this->provides = \is_array($payload['provides'] ?? null) ? $payload['provides'] : [];
        $this->requires = \is_array($payload['requires'] ?? null) ? $payload['requires'] : [];
        $this->selfReplays = \is_array($payload['selfReplays'] ?? null) ? $payload['selfReplays'] : [];
        $this->mechanics = \is_array($payload['mechanics'] ?? null) ? $payload['mechanics'] : [];
        $this->classification = ClassificationSection::ofIndex($payload);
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

    /**
     * Comment cette carte se déplace ELLE-MÊME et redevient jouable — un fait de la carte, jamais une chaîne
     * (⚖️ n°5 C, `ReplayRoute#rejeu-de-soi`). Vide pour une carte qui ne le fait pas, et pour un index 1.0.
     *
     * @return list<array{route: string, gesture: string, cost: bool}>
     */
    public function selfReplaysOf(string $cardId): array
    {
        return $this->selfReplays[$cardId] ?? [];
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

    /**
     * **La liste blanche de la facette** (`MechanicFacet#facette`) : par dimension, les valeurs qu'au moins une carte
     * porte — ce que l'index publie, et rien d'autre. Vide sur un index 1.1 ou absent : un filtre n'a alors rien à
     * offrir, et l'appelant le dit.
     *
     * @return array<string, list<string>>
     */
    public function mechanicValues(): array
    {
        $values = [];
        foreach (InteractionIndexBuilder::MECHANIC_INDEXES as $dimension => $index) {
            $bucket = \is_array($this->mechanics[$index] ?? null) ? $this->mechanics[$index] : [];
            $values[$dimension] = array_map(strval(...), array_keys($bucket));
        }

        return $values;
    }

    /**
     * **Les cartes qui portent une entrée satisfaisant TOUS les critères** — une valeur par dimension (⚖️ n°1 A).
     *
     * L'intersection des index inversés donne les candidates ; l'entrée les tranche : « *remet en main une unité
     * amie* » ne rend pas la carte qui rend une unité ADVERSE et pioche pour son contrôleur, ce que l'intersection
     * seule, par carte, aurait rendu. Une liste vide est une réponse (aucune carte), jamais « tout ».
     *
     * @param array<string, string> $criteria dimension => valeur
     *
     * @return list<string>
     */
    public function cardsWithMechanic(array $criteria): array
    {
        $candidates = null;
        foreach ($criteria as $dimension => $value) {
            $index = InteractionIndexBuilder::MECHANIC_INDEXES[$dimension] ?? null;
            $cards = $index === null ? [] : ($this->mechanics[$index][$value] ?? []);
            $candidates = $candidates === null ? $cards : array_values(array_intersect($candidates, $cards));
        }

        return array_values(array_filter(
            $candidates ?? [],
            fn (string $cardId): bool => $this->carries($cardId, $criteria),
        ));
    }

    /**
     * Les entrées de mécanique d'une carte, une par nœud porteur d'un verbe — vide pour une carte sans facette.
     *
     * @return list<array<string, mixed>>
     */
    public function mechanicsOf(string $cardId): array
    {
        $entries = $this->mechanics['entries'][$cardId] ?? [];

        return \is_array($entries) ? array_values($entries) : [];
    }

    /** `#schema-1-3` — `null` pour une carte que la section ne porte pas, et sur tout index 1.2 : une réponse. */
    public function classificationOf(string $cardId): ?CardClassification
    {
        return $this->classification->cardOf($cardId);
    }

    /**
     * `#schema-1-3` — la section elle-même, telle que le constructeur l'a lue ; `ClassificationSection::absent()` sur
     * un index 1.2 ou sur un fichier absent. C'est ce que le contexte de jeu porte (`PlayGameContext#precalcule`,
     * task E3/3.2) : la lecture déjà faite, jamais un second décodage du fichier.
     */
    public function classification(): ClassificationSection
    {
        return $this->classification;
    }

    /** `#schema-1-3` — `null` sur un index 1.2 (section absente). */
    public function classificationVersion(): ?ClassificationVersion
    {
        return $this->classification->version;
    }

    /**
     * `#schema-1-3` — les cartes de la section que rien ne classe (`CardClassification#non-classee`) ; vide sur 1.2.
     *
     * @return list<string>
     */
    public function unclassified(): array
    {
        return $this->classification->unclassified;
    }

    /** `#schema-1-3` — le nombre de cartes que la section porte, classées ou non ; 0 sur 1.2. */
    public function classifiedCards(): int
    {
        return $this->classification->size();
    }

    /** `#schema-1-3` — la borne de coût médiane que la section publie, `null` si elle ne la porte pas. */
    public function medianEnergy(): ?int
    {
        return $this->classification->medianEnergy;
    }

    /**
     * `#schema-1-3` — le compte par famille que la section publie, vide si elle ne le porte pas.
     *
     * @return array<string, int>
     */
    public function byFamily(): array
    {
        return $this->classification->byFamily;
    }

    /** @param array<string, string> $criteria */
    private function carries(string $cardId, array $criteria): bool
    {
        foreach ($this->mechanicsOf($cardId) as $entry) {
            $matches = true;
            foreach ($criteria as $dimension => $value) {
                $actual = $entry[$dimension] ?? null;
                if (\is_array($actual) ? !\in_array($value, $actual, true) : $actual !== $value) {
                    $matches = false;

                    break;
                }
            }

            if ($matches) {
                return true;
            }
        }

        return false;
    }
}
