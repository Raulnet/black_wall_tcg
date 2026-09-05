<?php

declare(strict_types=1);

namespace App\Core\Session\Stage;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Core\Session\Service\GameSessionService;
use App\Repository\DeckRepository;
use App\Repository\GameSessionRepository;
use App\Repository\GameSnapshotRepository;
use App\Repository\UserRepository;

/**
 * **Joue** un scénario de plateau pré-monté, et affirme ce qu'il promet.
 *
 * <a id="appelant-de-plus"></a>
 * ## Ce n'est pas un second moteur, c'est un appelant de plus
 *
 * Il monte par `GameSessionService` — le même service que `POST /api/sessions` et
 * `{jeu}:game:init` — et déroule par `GameSessionPlayService::advance()` / `::apply()`, les
 * **mêmes** méthodes que `/advance` et `/action` appellent. Aucun état n'est fabriqué, aucun
 * `INSERT` n'est écrit à la main, aucun snapshot n'est posé : chaque état produit ici est un
 * snapshot que le **moteur** a écrit en jouant un pas réel. Ce qui change est **quand** la partie
 * se joue (à `make db-e2e`), jamais **comment**.
 *
 * Le refus du « second runner à corpus » (`.agent/moteur.md`, task-07) n'est donc pas entamé : la
 * famille de scénarios rejouables court **sans base de données** et appelle les actions
 * directement, quand celui-ci traverse la persistance et les services de siège de bout en bout.
 * Les deux ne se ressemblent que de nom.
 *
 * <a id="aucun-jeu-nomme"></a>
 * ## Il ne nomme aucun jeu
 *
 * Les decks se résolvent par la table et le jeu s'en déduit — la forme de `GameSessionController`,
 * pour la raison qu'il documente. Les actions du déroulé sont des **identifiants opaques** que le
 * plugin valide comme il valide déjà ceux de `POST /action` ; les clefs d'un `expect` sont des
 * chemins dans la projection, que le plugin possède. Rien de ce fichier ne sait ce qu'est une rune.
 *
 * <a id="rien-ne-disparait"></a>
 * ## Il n'efface jamais rien
 *
 * Aucun `DELETE`, aucun élagage — la task-08 (« ne rien élaguer ») vaut ici comme partout. Une
 * production ne supprime pas la partie précédente : elle **refuse** de rejouer par-dessus, et
 * renvoie à `make db-e2e`, qui reconstruit la base entière.
 */
final readonly class ScenarioStager
{
    public function __construct(
        private DeckRepository $decks,
        private UserRepository $users,
        private GameSessionRepository $sessions,
        private GameSnapshotRepository $snapshots,
        private GameSessionService $setup,
        private GameSessionPlayService $play,
    ) {
    }

    /**
     * La partie déjà montée pour ce scénario, ou `null`.
     *
     * Elle se cherche par **l'étiquette du siège 0** et non par le `matchId`, qui ne vit que dans
     * le payload d'état du plugin : voir `StagedScenario` `#etiquette`. C'est la seule question de
     * cette classe à laquelle la base réponde sans traverser un plugin.
     */
    public function existing(StagedScenario $scenario): ?GameSession
    {
        return $this->sessions->findOneBySeatDisplayName($scenario->seatLabel(0));
    }

    /**
     * Monte la partie, déroule le script, affirme chaque checkpoint.
     *
     * @throws StagingRefusedException dès le premier écart — un scénario à moitié produit vaudrait
     *                                 moins que pas de scénario du tout
     */
    public function stage(StagedScenario $scenario): StagedRun
    {
        $session = $this->mount($scenario);
        $sessionId = (int) $session->getId();

        $states = [];
        $steps = 0;

        foreach ($scenario->script as $rank => $step) {
            if (\array_key_exists('advance', $step)) {
                $steps += $this->advanceUpTo($scenario, $session, $rank, $step['advance']);
                continue;
            }

            if (\array_key_exists('act', $step)) {
                $this->act($scenario, $session, $rank, $step['act']);
                ++$steps;
                continue;
            }

            if (\array_key_exists('checkpoint', $step)) {
                $states[] = $this->checkpoint($scenario, $session, $rank, $step['checkpoint']);
                continue;
            }

            throw new StagingRefusedException(sprintf(
                'Scénario « %s », pas %d : ni « advance », ni « act », ni « checkpoint ».',
                $scenario->slug,
                $rank,
            ));
        }

        return new StagedRun($sessionId, $states, $steps);
    }

    /** @throws StagingRefusedException */
    private function mount(StagedScenario $scenario): GameSession
    {
        $decks = array_map(fn (string $name): Deck => $this->requireDeck($scenario, $name), $scenario->decks);
        $game = $decks[0]->getGame();
        if ($game === null || $decks[1]->getGame()?->getId() !== $game->getId()) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s » : les deux listes doivent appartenir au même jeu.',
                $scenario->slug,
            ));
        }

        try {
            $seats = $this->seatRequests($scenario, $game, $decks);

            return $this->setup->start($game, $seats, $scenario->seed, $scenario->matchId())->session;
        } catch (UnsupportedGameSessionException|SessionSetupRefusedException|\InvalidArgumentException $e) {
            throw new StagingRefusedException(
                sprintf('Scénario « %s » : montage refusé — %s', $scenario->slug, $e->getMessage()),
                previous: $e,
            );
        }
    }

    /**
     * Les deux sièges, avec leur étiquette et leur compte.
     *
     * **Un siège humain porte le compte que le scénario nomme**, et c'est une décision de la
     * task-22 avec sa raison : `.agent/routing.md` écrit « le joueur ne s'envoie pas », mais cette
     * règle garde le chemin **HTTP**, où un client pourrait mentir. Une commande locale qui exécute
     * un fichier suivi est l'opérateur, pas un client — la même confiance que `--seat2=cpu:keep`.
     * Sans elle, le plateau serait regardable et jamais jouable : le `POST /rollback` d'un parcours
     * exige un compte **et** un siège, et `auth.setup.js` connecte `player`.
     *
     * Un compte inconnu échoue **ici**, pendant qu'on lit encore la ligne de commande, comme un
     * `cpu:BEHAVIOUR` mal tapé (`{jeu}:game:init`).
     *
     * @param array<int, Deck> $decks
     *
     * @return array<int, SeatRequest>
     */
    private function seatRequests(StagedScenario $scenario, Game $game, array $decks): array
    {
        $default = $this->setup->defaultSeatBehaviour($game);
        $seats = [];

        foreach ($scenario->seats as $position => $seat) {
            $controller = SeatController::tryFrom($seat['controller']);
            if ($controller === null) {
                throw new StagingRefusedException(sprintf(
                    'Scénario « %s » : siège %d, contrôleur « %s » inconnu.',
                    $scenario->slug,
                    $position,
                    $seat['controller'],
                ));
            }

            $seats[$position] = new SeatRequest(
                $position,
                $controller,
                $decks[$position],
                // task-69 — le scénario a le dernier mot sur un siège CPU, le défaut du plugin
                // sinon ({@see StagedScenario} `#behaviour`). Le Core ne lit pas la chaîne : un nom
                // inconnu est refusé par le plugin, comme sur `POST /api/sessions`.
                $controller === SeatController::Cpu ? ($seat['behaviour'] ?? $default) : null,
                $scenario->seatLabel($position),
                $controller === SeatController::Human ? $this->requireUser($scenario, $position, $seat['user']) : null,
            );
        }

        return $seats;
    }

    /**
     * Au plus `$bound` pas de moteur — et **la boucle s'arrête dès qu'un pas revient nul**.
     *
     * C'est exactement le protocole du navigateur : « le client rappelle tant qu'un pas revient »
     * (`.agent/routing.md`). `$bound` n'est donc pas un compte à atteindre mais une **borne** qui
     * fait échouer au lieu de tourner — un scénario qui la touche est un scénario dont le déroulé
     * ne s'arrête jamais, et c'est un défaut à voir plutôt qu'une boucle à subir.
     */
    private function advanceUpTo(StagedScenario $scenario, GameSession $session, int $rank, mixed $bound): int
    {
        if (!\is_int($bound) || $bound < 1) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s », pas %d : « advance » demande une borne entière positive.',
                $scenario->slug,
                $rank,
            ));
        }

        $done = 0;
        while ($done < $bound) {
            try {
                if ($this->play->advance($session) === null) {
                    return $done;
                }
            } catch (UnsupportedGameSessionException|SessionActionRefusedException $e) {
                throw new StagingRefusedException(sprintf(
                    'Scénario « %s », pas %d : le moteur a refusé d’avancer — %s',
                    $scenario->slug,
                    $rank,
                    $e->getMessage(),
                ), previous: $e);
            }

            ++$done;
        }

        throw new StagingRefusedException(sprintf(
            'Scénario « %s », pas %d : la borne de %d pas est atteinte sans que le moteur s’arrête.',
            $scenario->slug,
            $rank,
            $bound,
        ));
    }

    /** @throws StagingRefusedException */
    private function act(StagedScenario $scenario, GameSession $session, int $rank, mixed $act): void
    {
        if (!\is_array($act) || !\is_int($act['seat'] ?? null) || !\is_string($act['action'] ?? null)) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s », pas %d : « act » demande { seat: int, action: string }.',
                $scenario->slug,
                $rank,
            ));
        }

        try {
            $this->play->apply($session, $act['action'], $act['seat']);
        } catch (UnsupportedGameSessionException|SessionActionRefusedException $e) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s », pas %d : « %s » refusé pour le siège %d — %s',
                $scenario->slug,
                $rank,
                $act['action'],
                $act['seat'],
                $e->getMessage(),
            ), previous: $e);
        }
    }

    /**
     * <a id="checkpoint"></a>
     * Nomme l'état atteint, et **affirme** ce que le scénario attend de lui.
     *
     * L'assertion est le point du mécanisme et non une précaution : un changement de moteur qui
     * déplace la partie fait échouer `make db-e2e` **bruyamment**, au lieu de laisser un parcours
     * rougir une semaine plus tard sur un état qui n'est plus celui que son nom promet. C'est la
     * discipline « confrontable avant d'être juste » appliquée aux scénarios.
     *
     * @param mixed $checkpoint `{name: string, seat: int, expect: {chemin: valeur, …}}`
     *
     * @return array{name: string, sequence: int, seatIndex: int}
     */
    private function checkpoint(StagedScenario $scenario, GameSession $session, int $rank, mixed $checkpoint): array
    {
        if (!\is_array($checkpoint) || !\is_string($checkpoint['name'] ?? null) || !\is_int($checkpoint['seat'] ?? null)) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s », pas %d : « checkpoint » demande { name: string, seat: int, expect: {} }.',
                $scenario->slug,
                $rank,
            ));
        }

        $snapshot = $this->snapshots->findLatest($session);
        if ($snapshot === null) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s » : le checkpoint « %s » ne trouve aucun état.',
                $scenario->slug,
                $checkpoint['name'],
            ));
        }

        $this->verify(
            $scenario,
            $checkpoint['name'],
            $this->play->project($session, $snapshot, $checkpoint['seat']),
            (array) ($checkpoint['expect'] ?? []),
        );

        return [
            'name' => $checkpoint['name'],
            'sequence' => $snapshot->getSequence(),
            'seatIndex' => $checkpoint['seat'],
        ];
    }

    /**
     * Confronte la projection aux attentes, chemin par chemin.
     *
     * Les clefs sont des **chemins pointés** (`awaiting.kind`, `turn.player`) et non un vocabulaire
     * du Core : la projection appartient au plugin, donc cette classe la parcourt sans jamais
     * nommer un de ses champs. Un chemin absent est un échec au même titre qu'une valeur fausse —
     * « la clef n'existe pas » et « la clef vaut autre chose » sont deux façons pour un état de ne
     * plus être celui qu'on croyait.
     *
     * @param array<string, mixed> $projection
     * @param array<mixed, mixed>  $expect
     */
    private function verify(StagedScenario $scenario, string $name, array $projection, array $expect): void
    {
        foreach ($expect as $path => $expected) {
            $actual = $this->pathValue($projection, (string) $path);

            if (\is_array($expected) || \is_array($actual) ? $expected != $actual : $expected !== $actual) {
                throw new StagingRefusedException(sprintf(
                    'Scénario « %s », checkpoint « %s » : %s vaut %s, attendu %s.',
                    $scenario->slug,
                    $name,
                    $path,
                    json_encode($actual, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                    json_encode($expected, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                ));
            }
        }
    }

    /**
     * La valeur d'un chemin pointé, ou `null` si le chemin ne mène nulle part.
     *
     * @param array<mixed, mixed> $payload
     */
    private function pathValue(array $payload, string $path): mixed
    {
        $value = $payload;
        foreach (explode('.', $path) as $key) {
            if (!\is_array($value) || !\array_key_exists($key, $value)) {
                return null;
            }

            $value = $value[$key];
        }

        return $value;
    }

    /** @throws StagingRefusedException */
    private function requireDeck(StagedScenario $scenario, string $name): Deck
    {
        $deck = $this->decks->findOneBy(['name' => $name]);
        if ($deck === null) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s » : aucune liste nommée « %s » — `{jeu}:decks:import` a-t-il tourné ?',
                $scenario->slug,
                $name,
            ));
        }

        return $deck;
    }

    /** @throws StagingRefusedException */
    private function requireUser(StagedScenario $scenario, int $position, ?string $username): \App\User\Entity\User
    {
        if ($username === null) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s » : le siège humain %d doit nommer son compte (« user »).',
                $scenario->slug,
                $position,
            ));
        }

        $user = $this->users->findOneBy(['username' => $username]);
        if ($user === null) {
            throw new StagingRefusedException(sprintf(
                'Scénario « %s » : aucun compte « %s » — `fixtures/user.yaml` est-il chargé ?',
                $scenario->slug,
                $username,
            ));
        }

        return $user;
    }
}
