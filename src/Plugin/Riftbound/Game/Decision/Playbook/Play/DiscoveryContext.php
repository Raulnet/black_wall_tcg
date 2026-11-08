<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;

/**
 * **Le contexte de découverte d'un Play** — `discovery` de `Play.schema.json` (task 1.8, note du 2026-10-21 §3) : le
 * deck et le matchup de la découverte, les cases d'information cochées pour son siège (des {@see InformationBox},
 * `full_state` compris : une simulation qui a triché le dit), les versions de ce qui l'a produite, son origine, et le
 * motif d'écart d'un Play `discarded`.
 *
 * `null` dit qu'un champ est absent du fichier ; `versions` y est aplati en quatre champs (`evaluatorVersion`,
 * `beliefVersion`, `playbookVersion`, `classificationVersion`), tous `null` quand l'objet est absent. Que le motif
 * d'écart accompagne `discarded` et lui seul est tenu par {@see Play}, qui seul connaît le statut.
 */
final readonly class DiscoveryContext
{
    private const PATH = 'discovery';

    /**
     * @param list<InformationBox> $boxes sans doublon ; vide : la clef est absente
     */
    public function __construct(
        public DiscoveryOrigin $origin,
        public ?string $deck = null,
        public ?string $matchup = null,
        public array $boxes = [],
        public ?string $evaluatorVersion = null,
        public ?string $beliefVersion = null,
        public ?string $playbookVersion = null,
        public ?string $classificationVersion = null,
        public ?string $discardReason = null,
    ) {
        $texts = [
            'deck' => $deck,
            'matchup' => $matchup,
            'versions.evaluator' => $evaluatorVersion,
            'versions.belief' => $beliefVersion,
            'versions.playbook' => $playbookVersion,
            'versions.classification' => $classificationVersion,
            'discardReason' => $discardReason,
        ];
        foreach ($texts as $field => $value) {
            if ($value !== null) {
                PlayGuard::text($value, self::PATH . '.' . $field);
            }
        }
        PlayGuard::list($boxes, self::PATH . '.boxes', true);
    }
}
