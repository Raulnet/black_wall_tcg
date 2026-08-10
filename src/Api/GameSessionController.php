<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\SeatRequest;
use App\Core\Session\SeedFactory;
use App\Core\Session\Service\GameSessionPlayService;
use App\Core\Session\Service\GameSessionService;
use App\Core\Session\StartedSession;
use App\Repository\DeckRepository;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * **Démarrer une partie** — la première route de ce projet qui produit un *jeu* plutôt qu'une
 * analyse.
 *
 * Elle ne nomme aucun jeu. Elle résout des identifiants de deck, en déduit le jeu, et demande à
 * `GameSessionService` le plugin qui sait le monter — la même forme que l'analyse de deck, et
 * pour la même raison : ajouter un jeu ne doit toucher aucune ligne d'ici.
 *
 * Ce qu'elle porte en propre est donc uniquement du HTTP : lire un JSON, résoudre des
 * identifiants, traduire un refus de règle en code de statut. La manche elle-même est montée par
 * un service que `riftbound:game:init` appelle aussi — toute la stratégie du projet (analyse →
 * simulation → parties réelles) suppose que ces chemins traversent le **même** service, sans quoi
 * les trois deviennent incomparables.
 *
 * **Elle ne joue jamais le mulligan.** Une session s'arrête au moment où le jeu doit demander
 * quelque chose à quelqu'un : un siège humain doit pouvoir décider lui-même, et une partie qui
 * déciderait à sa place ne serait pas la sienne. Ce que les sièges déclarent ici est *qui*
 * décidera — un humain à qui on demandera, ou un CPU dont le comportement nommé répondra.
 *
 * <a id="authentification"></a>
 * **Elle demande d'être connecté, et le siège humain est ce compte-là.** Ce n'est pas une
 * protection d'écriture ajoutée par principe : « un humain décide » n'est actionnable que si la
 * partie sait *à qui* demander, et un siège humain anonyme est une partie qui s'arrêtera devant
 * une décision que personne ne peut prendre. Le corollaire est que le client ne choisit pas le
 * joueur — il n'y a rien à envoyer dans le payload, le siège reçoit l'utilisateur de la requête.
 *
 * <a id="un-seul-humain"></a>
 * **Un seul siège humain par partie**, décidé et refusé ici. Deux sièges humains seraient soit le
 * même compte des deux côtés — un hotseat, qui suppose une interface capable de cacher une main à
 * quelqu'un qui regarde le même écran — soit deux comptes, ce qui demande un multijoueur que rien
 * n'implémente. Refuser tout de suite vaut mieux que produire une partie qu'aucun écran ne sait
 * jouer. La commande, elle, n'est pas concernée : `--seat1=human --seat2=human` monte un état sans
 * personne à qui demander, ce qui est exactement son usage de mesure.
 */
#[Route('/api/sessions')]
final class GameSessionController extends AbstractController
{
    public function __construct(
        private readonly DeckRepository $decks,
        private readonly GameSessionService $sessions,
        private readonly GameSessionPlayService $play,
        private readonly SeedFactory $seeds,
    ) {
    }

    /**
     * `POST /api/sessions` avec `{seats: [{deck, controller?, behaviour?, name?}, …], seed?, matchId?}`.
     *
     * Les decks sont donnés par **identifiant** et non par nom, contrairement à la commande : une
     * ligne de commande est tapée par un humain qui connaît le nom de sa liste, un client HTTP
     * vient d'une page qui a déjà l'identifiant sous la main.
     *
     * `seats` est un tableau **ordonné** : sa position dans le tableau est la position du siège
     * dans l'état de la partie, celle que tout snapshot indexe. La porter par l'ordre plutôt que
     * par une clef évite qu'un client puisse envoyer deux sièges 0.
     */
    #[Route('', name: 'api_session_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        // Le refus est écrit ici plutôt que délégué à `IsGranted` : sur un pare-feu `form_login`,
        // un anonyme refusé déclenche le point d'entrée et reçoit une **redirection vers /login**,
        // que `fetch()` suit sans broncher pour finir par parser du HTML en JSON. Une route `/api/`
        // doit répondre en JSON y compris pour dire non (`.agent/routing.md`).
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->error(
                'UNAUTHENTICATED',
                'Starting a game requires being logged in: a human seat is that account.',
                Response::HTTP_UNAUTHORIZED,
            );
        }

        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload) || !is_array($payload['seats'] ?? null)) {
            return $this->error('INVALID_PAYLOAD', 'A JSON object with a "seats" array is required.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $seats = $this->readSeats(array_values($payload['seats']), $user);
            $game = $this->requireOneGame($seats);
            // Le comportement par défaut appartient au jeu, et le jeu se déduit des decks : il ne
            // peut donc être appliqué qu'ici, une fois les sièges lus. C'est ce qui permet à
            // l'écran de création de ne plus poser la question sans que la colonne devienne nulle.
            $seats = $this->applyDefaultBehaviour($game, $seats);
            $this->assertBehavioursExist($game, $seats);

            $started = $this->sessions->start(
                $game,
                $seats,
                $this->seeds->resolve(isset($payload['seed']) ? (int) $payload['seed'] : null),
                $this->seeds->matchId(isset($payload['matchId']) ? (string) $payload['matchId'] : null),
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error('INVALID_SEAT', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (UnsupportedGameSessionException $e) {
            return $this->error('UNSUPPORTED_GAME', $e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (SessionSetupRefusedException $e) {
            // Le refus porte toujours la règle qui l'a produit, recopiée dans `meta` sans être
            // lue : une réponse qui ne la nomme pas oblige le client à deviner.
            return $this->error('SETUP_REFUSED', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, ['rule' => $e->rule]);
        }

        // Le montage s'arrête à la règle 116 quels que soient les sièges ; la 117 est une étape,
        // et un siège CPU l'accomplit sans qu'on la lui demande. Sans cet appel, une partie humain
        // contre CPU s'ouvrirait sur le mulligan de la machine et n'en repartirait jamais.
        $advanced = $this->play->advance($started->session);

        return $this->json($this->describe($started, $advanced), Response::HTTP_CREATED);
    }

    /**
     * Les sièges du payload, chacun rattaché à qui le tiendra.
     *
     * **Le joueur ne vient pas du payload.** Un client qui pourrait nommer l'occupant d'un siège
     * pourrait démarrer une partie au nom de quelqu'un d'autre ; le siège humain reçoit donc
     * l'utilisateur authentifié de la requête, et rien d'autre n'est lu à ce sujet.
     *
     * @param list<mixed> $rows
     *
     * @return array<int, SeatRequest>
     */
    private function readSeats(array $rows, User $user): array
    {
        if (count($rows) !== 2) {
            throw new \InvalidArgumentException(sprintf('A duel needs exactly 2 seats, got %d.', count($rows)));
        }

        $seats = [];
        foreach ($rows as $position => $row) {
            if (!is_array($row)) {
                throw new \InvalidArgumentException(sprintf('Seat %d is not an object.', $position));
            }

            $deck = $this->findDeck($row['deck'] ?? null);
            if ($deck === null) {
                throw new \InvalidArgumentException(sprintf('Seat %d names no existing deck.', $position));
            }

            $controller = SeatController::tryFrom((string) ($row['controller'] ?? SeatController::Human->value));
            if ($controller === null) {
                throw new \InvalidArgumentException(sprintf('Seat %d has an unknown controller.', $position));
            }

            $name = trim((string) ($row['name'] ?? '')) ?: null;
            $behaviour = trim((string) ($row['behaviour'] ?? '')) ?: null;

            $seats[$position] = new SeatRequest(
                $position,
                $controller,
                $deck,
                $behaviour,
                $name,
                $controller === SeatController::Human ? $user : null,
            );
        }

        $this->assertOneHumanAtMost($seats);

        return $seats;
    }

    /**
     * Un siège humain au plus — voir « [un seul humain](#un-seul-humain) » en tête de classe.
     *
     * Le refus vise le second siège humain et non l'absence du premier : **zéro humain reste
     * valide**, c'est une partie CPU contre CPU, exactement ce que la mesure produit et ce que
     * cette route doit pouvoir lancer depuis un écran.
     *
     * @param array<int, SeatRequest> $seats
     */
    private function assertOneHumanAtMost(array $seats): void
    {
        $humans = array_keys(array_filter(
            $seats,
            static fn (SeatRequest $seat): bool => $seat->controller === SeatController::Human,
        ));

        if (count($humans) > 1) {
            throw new \InvalidArgumentException(sprintf(
                'Only one seat can be human; seats %s all are. Hand the others to a CPU behaviour.',
                implode(', ', $humans),
            ));
        }
    }

    /**
     * Le jeu de la partie, qui est celui de tous ses decks.
     *
     * Deux decks de jeux différents ne sont pas une partie : la règle qui les monterait n'existe
     * pas, et `game_id` ne saurait pas quoi porter. Le refus est ici parce que c'est une question
     * d'appariement des arguments, pas une règle d'un jeu donné.
     *
     * @param array<int, SeatRequest> $seats
     */
    private function requireOneGame(array $seats): Game
    {
        $game = $seats[0]->deck?->getGame();
        if ($game === null) {
            throw new \InvalidArgumentException('Seat 0 plays a deck attached to no game.');
        }

        foreach ($seats as $seat) {
            if ($seat->deck?->getGame()?->getId() !== $game->getId()) {
                throw new \InvalidArgumentException('Every seat must play a deck of the same game.');
            }
        }

        return $game;
    }

    /**
     * Donne son comportement par défaut à tout siège CPU qui n'en nomme aucun.
     *
     * **Le refus n'a pas disparu, il s'est déplacé d'un cran.** `.agent/database.md` exige qu'une
     * partie mesurée puisse nommer la stratégie qui l'a jouée, et c'est toujours vrai : un siège
     * CPU finit toujours avec une valeur nommée en base. Ce qui change, c'est qui la fournit — le
     * plugin plutôt que le client, parce qu'un formulaire qui fait choisir une politique de
     * mulligan demande au joueur une décision de moteur.
     *
     * @param array<int, SeatRequest> $seats
     *
     * @return array<int, SeatRequest>
     */
    private function applyDefaultBehaviour(Game $game, array $seats): array
    {
        $default = $this->sessions->defaultSeatBehaviour($game);

        return array_map(
            static fn (SeatRequest $seat): SeatRequest => $seat->withDefaultBehaviour($default),
            $seats,
        );
    }

    /**
     * **Un comportement inconnu échoue à la création**, pendant que le client est encore devant
     * son formulaire — pas à l'étape de décision, trois écrans plus loin.
     *
     * La vérification est générique alors que la liste ne l'est pas : le Core ne sait pas ce que
     * `unplayable_first_turn` veut dire, il sait seulement que le plugin ne propose qu'une liste
     * fermée d'identifiants, et qu'un identifiant absent est refusé.
     *
     * @param array<int, SeatRequest> $seats
     */
    private function assertBehavioursExist(Game $game, array $seats): void
    {
        $known = array_map(
            static fn ($behaviour) => $behaviour->id,
            $this->sessions->seatBehaviours($game),
        );

        foreach ($seats as $seat) {
            if ($seat->behaviour !== null && !in_array($seat->behaviour, $known, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Seat %d asks for behaviour "%s"; %s offers %s.',
                    $seat->position,
                    $seat->behaviour,
                    (string) $game->getName(),
                    implode(', ', $known),
                ));
            }
        }
    }

    private function findDeck(mixed $id): ?Deck
    {
        return is_numeric($id) ? $this->decks->find((int) $id) : null;
    }

    /**
     * L'état complet est dans la réponse, et pas seulement l'identifiant de session.
     *
     * C'est ce que le snapshot d'ouverture contient de toute façon, et l'appelant l'aurait
     * redemandé immédiatement. Le rendre ici évite surtout qu'un client re-sérialise un état de
     * son côté : la seule sérialisation qui fasse foi est celle qui a été écrite en base.
     *
     * @return array<string, mixed>
     */
    private function describe(StartedSession $started, ?GameSnapshot $advanced = null): array
    {
        // L'état rendu est le dernier écrit, pas celui du montage : les sièges CPU ont pu jouer
        // leur 117 entre-temps, et renvoyer le snapshot 0 ferait mentir une réponse `201` sur ce
        // que la partie contient déjà. `meta.setup` reste ce que le montage a produit — les deux
        // ne disent pas la même chose et doivent rester distincts.
        $snapshot = $advanced ?? $started->snapshot;
        return [
            'success' => true,
            'data' => [
                'sessionId' => $started->session->getId(),
                'status' => $started->session->getStatus()->value,
                'seed' => $started->session->getRngSeed(),
                'seats' => array_map(
                    static fn ($seat) => [
                        'position' => $seat->getPosition(),
                        'controller' => $seat->getController()->value,
                        'behaviour' => $seat->getBehaviour(),
                        'deck' => $seat->getDeck()?->getName(),
                        'name' => $seat->getDisplayName(),
                        // Qui tient le siège, et `null` pour un CPU. L'identifiant plutôt que
                        // l'adresse : c'est ce que `/sessions?user=` attend, et une réponse d'API
                        // n'a pas à publier l'e-mail de quelqu'un pour dire « c'est vous ».
                        'user' => $seat->getUser()?->getId(),
                    ],
                    $started->session->getSeats()->toArray(),
                ),
                'state' => $snapshot->getState(),
            ],
            'meta' => [
                'snapshotSequence' => $snapshot->getSequence(),
                'turn' => $snapshot->getTurnNumber(),
                'phase' => $snapshot->getPhase(),
                // Ce que le plugin a tenu à dire de son montage, recopié sans être lu.
                'setup' => $started->summary,
            ],
        ];
    }

    /** @param array<string, mixed> $meta */
    private function error(string $code, string $message, int $status, array $meta = []): JsonResponse
    {
        $body = ['success' => false, 'error' => ['code' => $code, 'message' => $message]];
        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return $this->json($body, $status);
    }
}
