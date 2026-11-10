<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;

/**
 * **Les versions qu'une décision enregistre** — guideline §10 : « *Chaque décision et chaque Snapshot de l'IA
 * portent : la version de l'évaluateur, du service de croyance, du Playbook et des Plays épinglés, de la
 * classification des cartes (l'index général), la graine, les cases d'information. `session_decisions.detail` les
 * porte comme il porte aujourd'hui `plan = {slug, version}` et `scores` ; `decided_by` porte le couple politique ×
 * profil. Le Core stocke sans lire.* »
 *
 * <a id="e3-10"></a>
 * ## Un sous-objet `versions`, écrit par la seule politique qui lit ces données — ⚖️ E3-10
 *
 * {@see self::toArray()} est la forme exacte de `detail.versions` : **huit clefs**, triées, et pas une de plus —
 * `evaluator` (la constante de l'évaluateur, montée par ADR), `belief` (celle du service de croyance, même forme),
 * `playbook` (`{slug, version}`, celui que `plan` porte déjà), `plays` (`[{id, version}]` épinglés), `classification`
 * (la chaîne qu'expose la version de la classification des cartes, `classification()->version` du contexte),
 * `deckIndex` (la version de l'index du deck du siège), `seed` et `boxes`.
 *
 * L'objet est écrit par la **seule politique qui lit ces données** ; il est **absent** quand `deck_plan` répond : une
 * version d'une donnée non lue serait un mensonge (⚖️ E2-2). Le Core stocke sans lire : **aucune colonne, aucun enum
 * côté Core** — une colonne par version ferait énumérer au Core les versions de tous les jeux.
 *
 * <a id="null"></a>
 * ## `null` est une réponse
 *
 * Une version absente s'écrit `null`, sa clef présente : « ce siège n'avait pas de Playbook », « la classification
 * n'était pas portée », « aucune graine » sont des réponses, et une clef omise ne se distinguerait pas d'un oubli.
 * `evaluator` et `belief` ne sont jamais absents — la politique qui écrit cet objet a évalué et cru.
 *
 * <a id="boxes"></a>
 * ## Les cases, dans l'ordre du vocabulaire
 *
 * `boxes` passe par {@see InformationBoxes} : une case hors du vocabulaire, ou cochée sans sa dépendance, se refuse ;
 * les doublons fusionnent, et la liste se range dans l'ordre de déclaration du vocabulaire
 * (`InformationBoxes.php#ordre`), si bien que deux saisies du même ensemble écrivent la même liste. Le chemin est celui de l'**analyse**, qui accepte
 * toute case : dire qu'une partie ne coche pas `full_state` est le travail de qui construit l'ensemble, pas de qui
 * l'enregistre.
 *
 * <a id="construction"></a>
 * ## Ce type porte, il ne construit pas
 *
 * Aucune lecture du contexte ici : la construction depuis le contexte de jeu, l'évaluateur, le service de croyance et
 * la graine est la task 3.6, l'écriture dans `detail` la 3.7.
 */
final readonly class DecisionVersions
{
    /** @var list<array{id: string, version: int}> */
    public array $plays;

    /** @var list<string> */
    public array $boxes;

    /**
     * @param array{slug: string, version: string}|null $playbook
     * @param list<array{id: string, version: int}>      $plays    dans l'ordre où le Playbook les épingle
     * @param list<string>                               $boxes    des valeurs du vocabulaire des cases
     *
     * @throws \InvalidArgumentException une version vide, un Playbook ou un Play mal formé, une case refusée
     */
    public function __construct(
        public string $evaluator,
        public string $belief,
        public ?array $playbook,
        array $plays,
        public ?string $classification,
        public ?string $deckIndex,
        public ?int $seed,
        array $boxes,
    ) {
        self::assertVersion('evaluator', $evaluator);
        self::assertVersion('belief', $belief);
        null === $classification || self::assertVersion('classification', $classification);
        null === $deckIndex || self::assertVersion('deckIndex', $deckIndex);
        null === $playbook || self::assertPlaybook($playbook);
        $this->plays = self::plays($plays);
        $this->boxes = self::boxes($boxes);
    }

    /**
     * La forme de `detail.versions` (`#e3-10`) : huit clefs triées, `null` écrit tel quel (`#null`).
     *
     * @return array{
     *     belief: string,
     *     boxes: list<string>,
     *     classification: ?string,
     *     deckIndex: ?string,
     *     evaluator: string,
     *     playbook: array{slug: string, version: string}|null,
     *     plays: list<array{id: string, version: int}>,
     *     seed: ?int,
     * }
     */
    public function toArray(): array
    {
        return [
            'belief' => $this->belief,
            'boxes' => $this->boxes,
            'classification' => $this->classification,
            'deckIndex' => $this->deckIndex,
            'evaluator' => $this->evaluator,
            'playbook' => null === $this->playbook
                ? null
                : ['slug' => $this->playbook['slug'], 'version' => $this->playbook['version']],
            'plays' => $this->plays,
            'seed' => $this->seed,
        ];
    }

    private static function assertVersion(string $name, string $value): void
    {
        if ('' === trim($value)) {
            throw new \InvalidArgumentException(sprintf('The "%s" version is empty.', $name));
        }
    }

    /** @param array<mixed> $playbook */
    private static function assertPlaybook(array $playbook): void
    {
        $keys = array_keys($playbook);
        sort($keys);
        if (['slug', 'version'] !== $keys || !\is_string($playbook['slug']) || !\is_string($playbook['version'])) {
            throw new \InvalidArgumentException(
                'The playbook version must be exactly {slug: string, version: string}.',
            );
        }
        self::assertVersion('playbook.slug', $playbook['slug']);
        self::assertVersion('playbook.version', $playbook['version']);
    }

    /**
     * Chaque Play passe par la règle de sa référence épinglée ({@see PlayReference}) : un identifiant de Play, une
     * version qui commence à un. Le rôle n'est pas une version et n'est pas enregistré.
     *
     * @param array<mixed> $plays
     *
     * @return list<array{id: string, version: int}>
     */
    private static function plays(array $plays): array
    {
        if (!array_is_list($plays)) {
            throw new \InvalidArgumentException('The pinned plays must be a list.');
        }
        $written = [];
        foreach ($plays as $play) {
            if (!\is_array($play) || ['id', 'version'] !== array_keys($play)
                || !\is_string($play['id']) || !\is_int($play['version'])) {
                throw new \InvalidArgumentException('A pinned play must be exactly {id: string, version: int}.');
            }
            $reference = new PlayReference($play['id'], $play['version'], PlayRole::Unspecified);
            $written[] = ['id' => $reference->id, 'version' => $reference->version];
        }

        return $written;
    }

    /**
     * @param array<mixed> $boxes
     *
     * @return list<string>
     */
    private static function boxes(array $boxes): array
    {
        if (!array_is_list($boxes)) {
            throw new \InvalidArgumentException('The information boxes must be a list.');
        }
        $ids = [];
        foreach ($boxes as $box) {
            if (!\is_string($box)) {
                throw new \InvalidArgumentException('An information box must be a string.');
            }
            $ids[] = $box;
        }
        try {
            return InformationBoxes::fromIds($ids, false)->ids();
        } catch (\RuntimeException $refusal) { // `InformationBoxesException`, hors de la frontière du dossier
            throw new \InvalidArgumentException($refusal->getMessage(), previous: $refusal);
        }
    }
}
