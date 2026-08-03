<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\DeckMutationRefusedException;
use App\Plugin\Riftbound\Query\RiftboundDeckSerializer;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDeckMutator;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundImportReview;
use App\Repository\CardRepository;
use App\Repository\DeckCardRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Reading and mutating a deck under construction.
 *
 * Three mechanisms make "persist on every click" safe, and each answers a failure that has
 * been observed rather than imagined:
 *
 * - **`If-Match` + `revision`.** Two tabs on one deck is how people compare versions. Without
 *   a token the second write silently wins; with it, the loser gets a `409` **carrying the
 *   real state**, so it re-synchronises without a second request.
 * - **`Idempotency-Key`.** A double-click on `+` is the most common gesture of this screen,
 *   and a retried request is indistinguishable from a second intent. The first response is
 *   replayed for five minutes, so a double send adds one card, not two.
 * - **One transaction per mutation.** A refused mutation leaves nothing behind — no orphan
 *   line, no bumped revision.
 *
 * What is cached for idempotency is the **payload and its status**, not the `Response`
 * object: a response carries headers computed at send time, and replaying those a few
 * minutes later would ship a stale `Date` and whatever else the framework had added.
 */
#[Route('/api/decks/{id}', requirements: ['id' => '\d+'])]
final class DeckBuildController extends AbstractController
{
    /** Long enough to cover a retry storm, short enough not to become a second deck store. */
    private const IDEMPOTENCY_TTL = 300;

    /** Les deux modes d'import, choisis explicitement — jamais un défaut implicite (§5.6). */
    private const MODE_REPLACE = 'replace';

    private const MODE_MERGE = 'merge';

    public function __construct(
        private readonly CardRepository $cards,
        private readonly DeckCardRepository $deckCards,
        private readonly RiftboundDeckMutator $mutator,
        private readonly RiftboundDeckSerializer $serializer,
        private readonly EntityManagerInterface $entityManager,
        private readonly CacheInterface $cache,
    ) {
    }

    #[Route('', name: 'api_deck_show', methods: ['GET'])]
    public function show(Deck $deck): JsonResponse
    {
        return $this->json($this->state($deck));
    }

    /**
     * Renommer — `PATCH /api/decks/42` avec `{name}`.
     *
     * Le nom est la seule chose qu'un deck porte et que les règles ne dictent pas, donc la
     * seule qui se modifie sans passer par le mutateur. Il est **borné et non vide** :
     * `Deck::$name` est en `varchar(255)` et un deck sans nom ne se retrouve pas dans une
     * liste — deux contraintes que le formulaire ne peut pas garantir seul, puisque cet
     * endpoint est appelé en `fetch`.
     */
    #[Route('', name: 'api_deck_rename', methods: ['PATCH'])]
    public function rename(Deck $deck, Request $request): JsonResponse
    {
        $guard = $this->refuseUnwritableDeck($deck);
        if ($guard !== null) {
            return $guard;
        }

        $payload = json_decode($request->getContent(), true);
        $name = is_array($payload) && is_string($payload['name'] ?? null) ? trim($payload['name']) : '';

        if ($name === '') {
            return $this->respond($this->failure('EMPTY_NAME', 'A deck needs a name.', 422));
        }

        $deck->setName(mb_substr($name, 0, 255));
        // Renommer est une modification comme une autre : la révision bouge, donc un second
        // onglet qui écrivait en même temps le saura au lieu d'écraser en silence.
        $deck->touch();
        $this->entityManager->flush();

        return $this->json($this->state($deck));
    }

    /**
     * Supprimer — `DELETE /api/decks/42`.
     *
     * Irréversible, donc l'écran confirme **en nommant le deck** avant d'appeler. Les
     * `DeckCard` et les `DeckAnalyse` partent avec lui : les deux relations sont en
     * `orphanRemoval`, donc rien à orchestrer ici — mais rien non plus à récupérer.
     *
     * Un deck importé est refusé par le garde commun, et c'est le bon comportement : il
     * reviendrait au prochain `{jeu}:decks:import`, ce qui ferait de sa suppression une
     * illusion qui dure jusqu'au prochain `make db`.
     */
    #[Route('', name: 'api_deck_delete', methods: ['DELETE'])]
    public function delete(Deck $deck): JsonResponse
    {
        $guard = $this->refuseUnwritableDeck($deck);
        if ($guard !== null) {
            return $guard;
        }

        $this->entityManager->remove($deck);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            // L'url de repli est donnée par le serveur plutôt que codée dans le JS : après
            // une suppression il n'y a plus rien à afficher, et le client doit partir
            // quelque part.
            'data' => ['deleted' => true, 'redirect' => $this->generateUrl('app_deck_index')],
            'meta' => [],
        ]);
    }

    /**
     * `POST /api/decks/42/cards` with `{cardId, group?, delta|qty}`.
     *
     * `group` is optional and normally absent: the server deduces it from the card type
     * (`RiftboundGroupResolver`). The client only names one for the two choices the rules
     * genuinely leave open — the Chosen Champion and the sideboard.
     */
    #[Route('/cards', name: 'api_deck_mutate', methods: ['POST'])]
    public function mutate(Deck $deck, Request $request): JsonResponse
    {
        $guard = $this->refuseUnwritableDeck($deck);
        if ($guard !== null) {
            return $guard;
        }

        $key = $request->headers->get('Idempotency-Key');
        if ($key === null) {
            return $this->respond($this->applyMutation($deck, $request));
        }

        $replayed = $this->cache->get(
            sprintf('deck-mutation-%d-%s', (int) $deck->getId(), $key),
            function (ItemInterface $item) use ($deck, $request): array {
                $item->expiresAfter(self::IDEMPOTENCY_TTL);

                return $this->applyMutation($deck, $request);
            },
        );

        return $this->respond($replayed);
    }

    /**
     * `POST /api/decks/42/import` — relit une liste collée et, si on le lui demande,
     * l'applique.
     *
     * **L'import n'est pas tout-ou-rien.** Trois fautes de frappe sur soixante lignes ne
     * doivent pas coûter les cinquante-sept autres : la réponse porte les lignes valides,
     * les lignes fautives avec leur numéro et leur raison, et les compteurs par groupe
     * **avant** validation — de quoi attraper un main deck à 39 pendant qu'il est encore
     * temps de corriger le texte.
     *
     * `dryRun` est le mode par défaut, et ce n'est pas une précaution : c'est le mode dans
     * lequel on lit le rapport. L'écriture demande un second appel, donc une décision.
     */
    #[Route('/import', name: 'api_deck_import', methods: ['POST'])]
    public function import(Deck $deck, Request $request, RiftboundImportReview $review): JsonResponse
    {
        $guard = $this->refuseUnwritableDeck($deck);
        if ($guard !== null) {
            return $guard;
        }

        $payload = json_decode($request->getContent(), true);
        $text = is_array($payload) && is_string($payload['text'] ?? null) ? $payload['text'] : '';
        $mode = is_array($payload) && ($payload['mode'] ?? null) === self::MODE_REPLACE
            ? self::MODE_REPLACE
            : self::MODE_MERGE;
        $dryRun = !is_array($payload) || ($payload['dryRun'] ?? true) !== false;

        $game = $deck->getGame();
        if ($game === null) {
            return $this->respond($this->failure('UNKNOWN_GAME', 'This deck has no game.', 404));
        }

        $report = $review->review($game, $text);

        if ($dryRun) {
            return $this->json([
                'success' => true,
                'data' => ['report' => $report, 'mode' => $mode, 'applied' => false],
                'meta' => ['revision' => $deck->getRevision()],
            ]);
        }

        $refusals = $this->applyImport($deck, $report['lines'], $mode);

        return $this->json([
            'success' => true,
            'data' => [
                // Les refus métier rejoignent les erreurs de lecture : du point de vue de
                // celui qui colle sa liste, une carte hors identité et un nom mal écrit sont
                // deux lignes qui ne sont pas passées, et il veut les deux listes ensemble.
                'report' => ['lines' => $report['lines'], 'errors' => [...$report['errors'], ...$refusals],
                    'counts' => $report['counts']],
                'mode' => $mode,
                'applied' => true,
                'deck' => $this->serializer->deck($deck, $this->deckCards->findByDeckGroupedBySection($deck)),
            ],
            'meta' => ['revision' => $deck->getRevision()],
        ]);
    }

    /**
     * `POST /api/decks/42/clear` — vide un groupe, ou le deck entier.
     *
     * Destructif, donc l'écran demande confirmation **en énumérant ce qui sera détruit**
     * avant d'appeler ; ici on se contente d'exécuter. Le serveur ne redemande pas : une
     * confirmation côté serveur serait une seconde barrière que le client devrait de toute
     * façon franchir seul.
     */
    #[Route('/clear', name: 'api_deck_clear', methods: ['POST'])]
    public function clear(Deck $deck, Request $request): JsonResponse
    {
        $guard = $this->refuseUnwritableDeck($deck);
        if ($guard !== null) {
            return $guard;
        }

        $payload = json_decode($request->getContent(), true);
        $group = is_array($payload) && is_string($payload['group'] ?? null) ? $payload['group'] : null;

        $this->entityManager->wrapInTransaction(function () use ($deck, $group): void {
            foreach ($deck->getDeckCards()->toArray() as $line) {
                if ($group === null || $line->getSection() === $group) {
                    $deck->removeDeckCard($line);
                    $this->entityManager->remove($line);
                }
            }

            $deck->touch();
        });

        return $this->json($this->state($deck));
    }

    /**
     * Applique les lignes valides, et rend les refus métier ligne par ligne.
     *
     * **Un refus n'interrompt pas l'import.** Cinquante-sept lignes correctes ne doivent pas
     * être perdues parce que trois violent une règle — c'est le tout-ou-rien que cet écran
     * refuse, et la raison d'être du rapport.
     *
     * Le piège est dans la façon d'y arriver : `EntityManager::wrapInTransaction` **ferme
     * l'EntityManager** quand sa callback lève. Une ligne par transaction paraissait donc
     * isoler les refus, alors que le premier condamnait tous les suivants — un import qui
     * échouait *entièrement* à cause d'une seule carte, exactement le contraire de
     * l'intention. Le refus est donc levé hors de toute transaction : `apply()` valide avant
     * d'écrire quoi que ce soit, donc une ligne refusée ne laisse rien à annuler, et un seul
     * `flush` termine le lot.
     *
     * @param list<array<string, mixed>> $lines
     *
     * @return list<array{line: int, text: string, reason: string, suggestion: null}>
     */
    private function applyImport(Deck $deck, array $lines, string $mode): array
    {
        if ($mode === self::MODE_REPLACE) {
            foreach ($deck->getDeckCards()->toArray() as $line) {
                $deck->removeDeckCard($line);
                $this->entityManager->remove($line);
            }
        }

        $refusals = [];

        foreach ($lines as $line) {
            $card = $this->cards->find($line['cardId']);
            if (!$card instanceof CardRiftbound) {
                continue;
            }

            try {
                // `replace` pose une quantité absolue, `merge` l'ajoute à l'existante —
                // c'est toute la différence entre les deux modes, et elle est explicite
                // parce que l'écran fait choisir avant d'écrire.
                $this->mutator->apply(
                    $deck,
                    $card,
                    $line['group'],
                    $mode === self::MODE_MERGE ? $line['quantity'] : null,
                    $mode === self::MODE_REPLACE ? $line['quantity'] : null,
                );
            } catch (DeckMutationRefusedException $refusal) {
                $refusals[] = [
                    'line' => $line['line'],
                    'text' => sprintf('%d %s', $line['quantity'], $line['name']),
                    'reason' => sprintf('%s (rule %s)', $refusal->getMessage(), $refusal->rule),
                    'suggestion' => null,
                ];
            }
        }

        $this->entityManager->flush();

        return $refusals;
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    private function applyMutation(Deck $deck, Request $request): array
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->failure('MALFORMED_BODY', 'The request body is not a JSON object.', 400);
        }

        $expected = $request->headers->get('If-Match');
        if ($expected !== null && (int) $expected !== $deck->getRevision()) {
            // 409 **avec l'état complet** : le client se resynchronise et rejoue son
            // intention sans un second aller-retour, ce qui rend la divergence invisible à
            // l'utilisateur au lieu de bloquante.
            return [
                'status' => Response::HTTP_CONFLICT,
                'body' => $this->state($deck, [
                    'code' => 'STALE_REVISION',
                    'message' => sprintf('The deck moved to revision %d.', $deck->getRevision()),
                ]),
            ];
        }

        $card = $this->cards->find((int) ($payload['cardId'] ?? 0));
        if (!$card instanceof CardRiftbound || $card->getGame() !== $deck->getGame()) {
            return $this->failure('UNKNOWN_CARD', 'No such card in this game.', 404);
        }

        $delta = $this->integer($payload['delta'] ?? null);
        $quantity = $this->integer($payload['qty'] ?? null);
        if (($delta === null) === ($quantity === null)) {
            return $this->failure(
                'AMBIGUOUS_QUANTITY',
                'Send either "delta" or "qty", never both and never neither.',
                400,
            );
        }

        $group = isset($payload['group']) && is_string($payload['group']) ? $payload['group'] : null;

        try {
            $this->entityManager->wrapInTransaction(function () use ($deck, $card, $group, $delta, $quantity): void {
                $this->mutator->apply($deck, $card, $group, $delta, $quantity);
            });
        } catch (DeckMutationRefusedException $refusal) {
            // 422 avec son numéro de règle : un refus qu'on ne peut pas vérifier est un
            // refus qu'il faut deviner.
            return $this->failure('REFUSED', $refusal->getMessage(), 422, [
                'rule' => $refusal->rule,
                'group' => $refusal->group,
            ]);
        }

        return ['status' => Response::HTTP_OK, 'body' => $this->state($deck)];
    }

    /**
     * Un deck importé est de la donnée dérivée : `{jeu}:decks:import` réécrit ses lignes à
     * chaque `make db`. L'écriture est donc refusée ici plutôt que perdue là-bas, où elle
     * disparaîtrait sans conflit et sans trace.
     */
    private function refuseUnwritableDeck(Deck $deck): ?JsonResponse
    {
        if ($deck->isImported()) {
            return $this->respond($this->failure(
                'IMPORTED_DECK',
                'This deck is rebuilt from Resources/Decks on every import — duplicate it to edit it.',
                Response::HTTP_FORBIDDEN,
            ));
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->respond($this->failure('NOT_AUTHENTICATED', 'Sign in to edit a deck.', 401));
        }

        if ($deck->getOwner() !== null && $deck->getOwner() !== $user) {
            return $this->respond($this->failure('NOT_YOURS', 'This deck belongs to someone else.', 403));
        }

        return null;
    }

    /**
     * @param array{code: string, message: string}|null $error
     *
     * @return array<string, mixed>
     */
    private function state(Deck $deck, ?array $error = null): array
    {
        $body = [
            'success' => $error === null,
            'data' => $this->serializer->deck($deck, $this->deckCards->findByDeckGroupedBySection($deck)),
            'meta' => ['revision' => $deck->getRevision()],
        ];

        if ($error !== null) {
            $body['error'] = $error;
        }

        return $body;
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    private function failure(string $code, string $message, int $status, array $extra = []): array
    {
        return [
            'status' => $status,
            'body' => [
                'success' => false,
                'error' => ['code' => $code, 'message' => $message] + array_filter($extra),
            ],
        ];
    }

    /**
     * @param array{status: int, body: array<string, mixed>} $result
     */
    private function respond(array $result): JsonResponse
    {
        return $this->json($result['body'], $result['status']);
    }

    private function integer(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
