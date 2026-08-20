<?php

declare(strict_types=1);

namespace App\Core\Session\Stage;

/**
 * Le **manifeste** des plateaux pré-montés — `var/e2e-stage.json`.
 *
 * Même contrat que `var/cardast-run.json` et `var/kpi-coverage-run.json` : *le lecteur lit une
 * production, il ne recalcule rien*. Un parcours Playwright y trouve, sous un nom d'état, la
 * session et le **rang** où cet état a été écrit — et rien d'autre. Pas de carte, pas de phase, pas
 * de résumé : tout ce qu'on voudrait savoir d'un état se demande à `GET /state?sequence=N`, qui est
 * le seul chemin par lequel un état atteint un écran.
 *
 * ```json
 * {
 *   "generatedAt": "2026-08-20T21:00:00+00:00",
 *   "scenarios": {"main-phase-runes": {"sessionId": 1, "fingerprint": "…"}},
 *   "states":    {"main-phase-runes": {"sessionId": 1, "sequence": 17, "seatIndex": 0}}
 * }
 * ```
 *
 * <a id="deux-blocs"></a>
 * ## Pourquoi deux blocs et non un
 *
 * `states` est ce que les parcours lisent, et il est clefé par **nom d'état** : un scénario en
 * produit plusieurs (⚖️ n°3 de la task-22 — « le manifeste mappe des noms d'état vers
 * `(session, séquence)`, pas des scénarios vers des sessions »). `scenarios` est ce que la
 * **production** lit d'un passage à l'autre, clefé par scénario, et il porte l'empreinte sans
 * laquelle « déjà monté » et « monté puis modifié » seraient le même constat.
 *
 * <a id="base-reconstruite"></a>
 * ## Il survit à `db-e2e`, et c'est ce qu'il faut savoir avant de le croire
 *
 * `make db-e2e` détruit la base ; ce fichier, lui, reste sur le disque. Une entrée de `scenarios`
 * peut donc désigner une session qui n'existe plus, avec des identifiants qu'une base fraîche
 * réattribuera. Le manifeste **n'est donc jamais l'autorité à lui seul** : la production confronte
 * chaque entrée à l'étiquette du siège en base (`StagedScenario` `#etiquette`) avant d'en conclure
 * quoi que ce soit. Ce fichier dit ce qui a été produit ; la base dit ce qui existe.
 */
final class StageManifest
{
    /** @var array<string, array{sessionId: int, fingerprint: string}> */
    private array $scenarios = [];

    /** @var array<string, array{sessionId: int, sequence: int, seatIndex: int}> */
    private array $states = [];

    private function __construct(private readonly string $path)
    {
    }

    /**
     * Charge le manifeste, ou en ouvre un vide.
     *
     * **Son absence est un cas nominal**, pas une erreur : un clone frais n'en a aucun, et `var/`
     * n'est pas versionné. Un fichier illisible l'est aussi — il est traité comme absent plutôt que
     * comme un refus, parce que la production le réécrit entièrement et qu'échouer sur un journal
     * qu'on va remplacer n'apprendrait rien à personne.
     */
    public static function at(string $path): self
    {
        $manifest = new self($path);
        $raw = is_file($path) ? @file_get_contents($path) : false;
        $payload = $raw === false ? null : json_decode($raw, true);

        if (!\is_array($payload)) {
            return $manifest;
        }

        foreach (['scenarios', 'states'] as $block) {
            foreach ((array) ($payload[$block] ?? []) as $key => $row) {
                if (\is_string($key) && \is_array($row)) {
                    /** @var array<string, mixed> $row */
                    $manifest->restore($block, $key, $row);
                }
            }
        }

        return $manifest;
    }

    public function path(): string
    {
        return $this->path;
    }

    /** L'empreinte du scénario tel qu'il a été produit, ou `null` s'il ne l'a jamais été. */
    public function fingerprintOf(string $slug): ?string
    {
        return $this->scenarios[$slug]['fingerprint'] ?? null;
    }

    /** La session que ce scénario a montée, ou `null`. */
    public function sessionIdOf(string $slug): ?int
    {
        return $this->scenarios[$slug]['sessionId'] ?? null;
    }

    /** @return array<string, array{sessionId: int, sequence: int, seatIndex: int}> */
    public function states(): array
    {
        return $this->states;
    }

    /**
     * Inscrit ce qu'une production vient d'écrire — l'entrée du scénario **et** ses états nommés.
     *
     * Elle **remplace** les états de ce scénario au lieu de les ajouter : un scénario qui perdrait
     * un checkpoint laisserait sinon dans le manifeste un nom que plus rien ne produit, et le
     * parcours qui le lit reprendrait un rang que la partie courante n'a jamais atteint.
     *
     * @param list<array{name: string, sequence: int, seatIndex: int}> $states
     */
    public function record(StagedScenario $scenario, int $sessionId, array $states): void
    {
        foreach ($this->states as $name => $row) {
            if ($row['sessionId'] === $sessionId) {
                unset($this->states[$name]);
            }
        }

        $this->scenarios[$scenario->slug] = [
            'sessionId' => $sessionId,
            'fingerprint' => $scenario->fingerprint,
        ];

        foreach ($states as $state) {
            $this->states[$state['name']] = [
                'sessionId' => $sessionId,
                'sequence' => $state['sequence'],
                'seatIndex' => $state['seatIndex'],
            ];
        }
    }

    /**
     * Écrit le manifeste et rend le chemin écrit.
     *
     * `JSON_PRETTY_PRINT` pour la raison qui le met sur la ligne de base de corpus : un journal
     * qu'on ouvre pour comprendre un passage rouge doit se lire, et une ligne unique ne se lit pas.
     * Les deux blocs sont triés — un manifeste dont l'ordre suivrait celui du disque changerait à
     * chaque passage sans rien dire de neuf.
     */
    public function save(): string
    {
        ksort($this->scenarios);
        ksort($this->states);

        $directory = \dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Impossible de créer %s', $directory));
        }

        $json = json_encode([
            'generatedAt' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            'scenarios' => $this->scenarios,
            'states' => $this->states,
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            throw new \RuntimeException('Manifeste non sérialisable en JSON.');
        }

        file_put_contents($this->path, $json . "\n");

        return $this->path;
    }

    /** @param array<string, mixed> $row */
    private function restore(string $block, string $key, array $row): void
    {
        if ($block === 'scenarios' && \is_int($row['sessionId'] ?? null) && \is_string($row['fingerprint'] ?? null)) {
            $this->scenarios[$key] = ['sessionId' => $row['sessionId'], 'fingerprint' => $row['fingerprint']];

            return;
        }

        if ($block === 'states'
            && \is_int($row['sessionId'] ?? null)
            && \is_int($row['sequence'] ?? null)
            && \is_int($row['seatIndex'] ?? null)
        ) {
            $this->states[$key] = [
                'sessionId' => $row['sessionId'],
                'sequence' => $row['sequence'],
                'seatIndex' => $row['seatIndex'],
            ];
        }
    }
}
