<?php

declare(strict_types=1);

namespace App\Core\Session\Stage;

/**
 * Un **scénario de plateau pré-monté**, lu depuis son fichier suivi.
 *
 * C'est la déclaration d'une partie qu'on joue **une fois**, à `make db-e2e`, pour que les
 * parcours Playwright reprennent son milieu au lieu de le rejouer chacun pendant des minutes
 * (`docs/tasks/task-22-plateaux-pre-montes-e2e.md`). Ce qu'il déclare est le **montage** (des decks
 * par leur nom, des sièges, une graine) et un **déroulé** — jamais un état.
 *
 * <a id="rien-nest-fabrique"></a>
 * ## Il ne fabrique aucun état, et c'est la seule chose à ne pas défaire
 *
 * `tests/js/e2e/_game.js` écrit « aucun raccourci de base de données, aucun état fabriqué — un
 * test qui monterait un plateau à la main éprouverait un plateau que personne ne joue ». Cette
 * doctrine tient entière ici : un scénario ne pose pas de carte, il en **joue**. Le déroulé n'a que
 * deux verbes, et ce sont les deux que le navigateur envoie :
 *
 * - `{"advance": N}` — au plus N pas de moteur, la boucle du bouton « Tour suivant ». **N est une
 *   BORNE et pas un compte** : la boucle s'arrête dès qu'un pas revient nul, exactement comme le
 *   client (`AdvancedStep` `#un-pas`). C'est ce qui rend un scénario indépendant de la graine — le
 *   premier joueur est tiré au sort (115), donc « combien de pas avant ma Main Phase » n'a pas de
 *   réponse fixe, là où « jusqu'à ce que le moteur n'ait plus rien à faire seul » en a une ;
 * - `{"act": {"seat": i, "action": "…"}}` — un geste, par l'identifiant canonique que le front
 *   compose. Il est **opaque** au Core : c'est le plugin qui le valide, comme sur `POST /action`.
 *
 * Un troisième mot n'est pas un verbe mais une **affirmation** : `{"checkpoint": {…}}` nomme
 * l'état atteint et dit ce qu'on attend de lui. Voir `#checkpoint`.
 *
 * <a id="empreinte"></a>
 * ## L'empreinte est celle du CONTENU, et c'est elle qui interdit le rejeu
 *
 * Une partie jouée ne se rejoue pas par-dessus : la production **saute** un scénario déjà monté et
 * **refuse** celui dont le fichier a changé depuis (le message dit `make db-e2e`). Distinguer les
 * deux demande de comparer le fichier à ce qui a été produit, donc une empreinte de son contenu —
 * même mécanisme que le `contentFingerprint` d'un playbook dérivé (`.agent/plan-de-deck.md`), et
 * pour la même raison : ce qui compte n'est pas sa valeur mais qu'elle **bouge** quand la
 * déclaration bouge.
 *
 * Elle porte sur le JSON **décodé puis ré-encodé** et non sur les octets du fichier : reformater
 * une accolade ou changer un commentaire d'indentation ne change pas la partie qu'on jouerait, et
 * un refus sur cette base enverrait reconstruire une base pour rien.
 */
final readonly class StagedScenario
{
    /** Le préfixe de la task-17, avec un segment qui dit le producteur. */
    public const PREFIX = 'e2e:stage:';

    /**
     * @param list<string>                                                                 $decks les listes, par leur NOM
     * @param list<array{controller: string, user: string|null, behaviour: string|null}>   $seats ordonnés : l'index EST la position
     * @param list<array<string, mixed>>                            $script le déroulé, dans l'ordre
     */
    public function __construct(
        public string $slug,
        public int $seed,
        public array $decks,
        public array $seats,
        public array $script,
        public string $fingerprint,
    ) {
    }

    /**
     * Lit un scénario depuis son fichier, ou refuse en nommant ce qui manque.
     *
     * Le refus est total et immédiat, comme le `cpu:BEHAVIOUR` de `{jeu}:game:init` : un scénario
     * mal formé doit échouer pendant qu'on lit encore la ligne de commande, jamais au douzième pas
     * d'une partie à moitié écrite.
     *
     * @throws StagingRefusedException
     */
    public static function fromFile(string $path): self
    {
        $slug = basename($path, '.json');
        $raw = @file_get_contents($path);
        $payload = $raw === false ? null : json_decode($raw, true);

        if (!\is_array($payload)) {
            throw new StagingRefusedException(sprintf('Scénario illisible : %s', $path));
        }

        /** @var array<string, mixed> $payload */
        return new self(
            $slug,
            self::readSeed($slug, $payload),
            self::readDecks($slug, $payload),
            self::readSeats($slug, $payload),
            self::readScript($slug, $payload),
            self::fingerprintOf($payload),
        );
    }

    /** L'identifiant de manche que le montage porte — `e2e:stage:{slug}`. */
    public function matchId(): string
    {
        return self::PREFIX . $this->slug;
    }

    /**
     * <a id="etiquette"></a>
     * Le nom d'affichage d'un siège, et **le seul repère du Core** pour reconnaître cette partie.
     *
     * `matchId()` voyage dans le payload d'état, que seul le plugin comprend (`SeedFactory`) : le
     * Core ne peut donc pas demander « existe-t-il une partie de ce `matchId` ? » sans ouvrir un
     * JSON dont il ne possède aucune clef. Ce qu'il possède est `game_session_seats.display_name`,
     * et l'étiquetage y est déjà la discipline de l'e2e (`_game.js` `#etiquetage`). Le nom d'un
     * siège **est** donc ici la forme lisible-du-Core du `matchId`, et les deux portent la même
     * chaîne pour qu'une lecture de l'un vérifie l'autre.
     */
    public function seatLabel(int $position): string
    {
        return sprintf('%s %d', $this->matchId(), $position);
    }

    /**
     * Les noms d'état que ce scénario promet — lus pour eux seuls, avant de jouer quoi que ce soit.
     *
     * Deux scénarios qui nommeraient le même état écraseraient silencieusement l'un l'autre dans le
     * manifeste, et le parcours qui le lit reprendrait une partie qui n'est pas la sienne.
     *
     * @return list<string>
     */
    public function stateNames(): array
    {
        $names = [];
        foreach ($this->script as $step) {
            $checkpoint = $step['checkpoint'] ?? null;
            if (\is_array($checkpoint) && \is_string($checkpoint['name'] ?? null)) {
                $names[] = $checkpoint['name'];
            }
        }

        return $names;
    }

    /** @param array<string, mixed> $payload */
    private static function readSeed(string $slug, array $payload): int
    {
        // Une graine tirée ferait d'un plateau pré-monté un plateau différent à chaque
        // reconstruction, donc d'un `expect` une loterie. Elle est déclarée ou le scénario est
        // refusé — c'est ce qui rend la production reproductible.
        if (!\is_int($payload['seed'] ?? null)) {
            throw new StagingRefusedException(sprintf('Scénario « %s » : « seed » entier obligatoire.', $slug));
        }

        return $payload['seed'];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return list<string>
     */
    private static function readDecks(string $slug, array $payload): array
    {
        $decks = $payload['decks'] ?? null;
        if (!\is_array($decks) || \count($decks) !== 2) {
            throw new StagingRefusedException(sprintf('Scénario « %s » : « decks » demande deux noms.', $slug));
        }

        $names = [];
        foreach (array_values($decks) as $name) {
            if (!\is_string($name) || trim($name) === '') {
                throw new StagingRefusedException(sprintf('Scénario « %s » : un deck sans nom.', $slug));
            }

            $names[] = trim($name);
        }

        return $names;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * <a id="behaviour"></a>
     * **`behaviour` est OPTIONNEL, et son absence est le défaut du plugin** (task-69). Un scénario
     * ne pouvait nommer que le *contrôleur* d'un siège — `human` ou `cpu` —, donc tout siège CPU
     * pré-monté jouait `deck_plan` et **n'activait jamais** : les trois plateaux que
     * `.agent/plateau.md` attend (`order_triggers`, `[Accelerate]`, `[Empower]`) étaient hors
     * d'atteinte par construction, et pas seulement improbables.
     *
     * La clef est lue **telle quelle** et jamais interprétée ici : c'est le plugin qui possède la
     * liste fermée, et `RiftboundSeatPolicyResolver` refuse bruyamment un nom inconnu — la stance
     * de `game_session_seats.behaviour`, opaque côté Core (`.agent/database.md`).
     *
     * **Elle n'a de sens que sur un siège CPU** : un siège humain attend qu'on lui demande, donc
     * une politique posée sur lui serait un champ que personne ne lirait — {@see ScenarioStager}
     * ne la passe que sous `SeatController::Cpu`, exactement comme il fait déjà du défaut.
     *
     * @return list<array{controller: string, user: string|null, behaviour: string|null}>
     */
    private static function readSeats(string $slug, array $payload): array
    {
        $rows = $payload['seats'] ?? null;
        if (!\is_array($rows) || \count($rows) !== 2) {
            throw new StagingRefusedException(sprintf('Scénario « %s » : « seats » demande deux sièges.', $slug));
        }

        $seats = [];
        foreach (array_values($rows) as $position => $row) {
            if (!\is_array($row) || !\is_string($row['controller'] ?? null)) {
                throw new StagingRefusedException(
                    sprintf('Scénario « %s » : siège %d sans « controller ».', $slug, $position),
                );
            }

            $user = $row['user'] ?? null;
            $behaviour = $row['behaviour'] ?? null;
            $seats[] = [
                'controller' => $row['controller'],
                'user' => \is_string($user) && trim($user) !== '' ? trim($user) : null,
                'behaviour' => \is_string($behaviour) && trim($behaviour) !== '' ? trim($behaviour) : null,
            ];
        }

        return $seats;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return list<array<string, mixed>>
     */
    private static function readScript(string $slug, array $payload): array
    {
        $script = $payload['script'] ?? null;
        if (!\is_array($script) || $script === []) {
            throw new StagingRefusedException(sprintf('Scénario « %s » : « script » vide.', $slug));
        }

        $steps = [];
        foreach (array_values($script) as $rank => $step) {
            if (!\is_array($step)) {
                throw new StagingRefusedException(sprintf('Scénario « %s » : pas %d illisible.', $slug, $rank));
            }

            /** @var array<string, mixed> $step */
            $steps[] = $step;
        }

        return $steps;
    }

    /** @param array<string, mixed> $payload */
    private static function fingerprintOf(array $payload): string
    {
        ksort($payload);

        return substr(hash('sha256', (string) json_encode($payload)), 0, 16);
    }
}
