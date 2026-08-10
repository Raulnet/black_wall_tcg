<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Contract\GameSessionPlayInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\Phase;

/**
 * Ce qu'un siège a le droit de voir d'une partie de Riftbound, et ce qu'il a le droit d'y faire.
 *
 * **C'est un masque avant d'être un format.** Un `Boardgame` porte l'ordre des deux decks de
 * chaque joueur, c'est-à-dire la partie entière ; ce qui sort d'ici est ce qu'un joueur assis à la
 * table peut voir — sa main, les comptes de tout le reste, jamais un ordre. La graine n'en sort
 * pas non plus, et pour une raison plus forte que la discrétion : `Boardgame::deriveSeed()` est
 * publique et statique, donc un siège qui la tient rejoue tous les mélanges à venir.
 *
 * **`awaiting` est le seul champ que l'interface consulte** (`docs/getdesign.md` §12.12), et deux
 * valeurs seulement en sortent : `mulligan` tant qu'un siège doit la 117, `none` ensuite. Les sept
 * autres valeurs d'`AwaitingKind` supposent la pile et le combat, que personne n'a écrits — les
 * produire ici demanderait d'inventer ce qu'elles attendent.
 *
 * **`legalActions` n'est pas un format d'affichage**, c'est le contrat : le front rejoue une
 * action par son identifiant et ne calcule jamais la légalité. Aujourd'hui la liste ne porte que
 * les onze décisions de 117.1, ce qui est la vérité du moteur et non une simplification.
 */
final readonly class RiftboundSessionProjection implements GameSessionPlayInterface
{
    public const SLUG = 'riftbound';

    public function __construct(
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundHandView $hands,
        private RiftboundApplySessionAction $actions,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::SLUG;
    }

    /**
     * @return array<string, mixed>
     */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat = null): array
    {
        $board = Boardgame::fromArray($snapshot->getState());
        $awaitingSeats = $board->seatsAwaitingMulligan();
        $awaited = $awaitingSeats[0] ?? null;

        return [
            'seq' => $snapshot->getSequence(),
            'lifecycle' => $session->getStatus()->value,
            // Qui regarde, dit par le serveur plutôt que déduit par l'écran. Le front pourrait
            // le retrouver — c'est le seul siège dont `hand` n'est pas nul — mais une déduction
            // qui marche par coïncidence est une déduction qui casse quand le masquage bouge.
            'viewerSeat' => $forSeat,
            'turn' => [
                'n' => $board->turnNumber(),
                'player' => $board->turnPlayerIndex(),
                'phase' => $board->currentPhase()->value,
                'step' => $board->currentStep()?->value,
                // La séquence, servie par le moteur plutôt que recopiée dans le JS : `Phase` est
                // un vocabulaire fermé du plugin, et une liste écrite côté navigateur en serait
                // une seconde — qui divergerait le jour où une phase est ajoutée. Elle en compte
                // **six** et non sept : `Cleanup` (318) n'est pas un `case` de l'enum, ce que
                // l'épreuve de design suppose. Servir l'enum plutôt que la maquette.
                'phases' => array_map(static fn (Phase $phase): string => $phase->value, Phase::cases()),
            ],
            'state' => $this->turnState($board),
            'awaiting' => $this->awaiting($awaited, $board),
            'legalActions' => $this->legalActions($awaited, $forSeat, $board),
            'seats' => array_map(
                fn (int $index): array => $this->seat($board, $index, $forSeat),
                array_keys($board->players()),
            ),
        ];
    }

    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        return $this->actions->apply($session, $actionId, $bySeat);
    }

    public function advance(GameSession $session): ?GameSnapshot
    {
        return $this->actions->advance($session);
    }

    /**
     * Les deux axes de la règle 310 — **dérivés, jamais stockés**.
     *
     * 309.1 dit « *if a Chain exists* » : `closed` se lit donc sur la longueur de la chaîne, et
     * rien d'autre. 308.1 dit « *if a Showdown or Combat is in progress* », et ce moteur n'a **ni
     * showdown ni combat** — pas une case, pas un champ. La réponse est donc `null` et surtout pas
     * `false` : le second affirmerait « il n'y a pas de showdown », ce que rien ici ne sait, alors
     * que `null` dit « ce moteur ne modélise pas la question ». L'écran n'affiche la bande d'état
     * que sur une valeur vraie, donc l'un et l'autre se taisent — mais seul `null` reste honnête
     * le jour où quelqu'un lira ce payload pour autre chose que l'affichage.
     *
     * @return array{closed: bool, showdown: null}
     */
    private function turnState(Boardgame $board): array
    {
        return [
            'closed' => $board->chain->count() > 0,
            'showdown' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function awaiting(?int $awaitedSeat, Boardgame $board): array
    {
        if ($awaitedSeat === null || $board->isGameOver()) {
            return ['kind' => AwaitingKind::None->value, 'seat' => null, 'rule' => null];
        }

        return [
            'kind' => AwaitingKind::Mulligan->value,
            'seat' => $awaitedSeat,
            'rule' => AwaitingKind::Mulligan->rule(),
            // 117.1 — « up to two », donc zéro est une réponse et non une abstention.
            'min' => 0,
            'max' => MulliganDecision::MAX_SET_ASIDE,
        ];
    }

    /**
     * Les actions ouvertes **au siège qui regarde**, et à personne d'autre.
     *
     * Un spectateur — ou le siège adverse — en reçoit une liste vide plutôt que celle du siège
     * attendu : le front rejouant une action par son identifiant, lui envoyer les identifiants
     * d'autrui reviendrait à lui donner le moyen de décider à sa place.
     *
     * @return list<array{id: string, type: string, setAside: list<int>}>
     */
    private function legalActions(?int $awaitedSeat, ?int $forSeat, Boardgame $board): array
    {
        if ($awaitedSeat === null || $forSeat !== $awaitedSeat) {
            return [];
        }

        return $this->mulliganActions->forHandSize($board->player($awaitedSeat)->hand->count());
    }

    /**
     * Un siège vu par `$forSeat` : sa main s'il s'agit du sien, des comptes sinon.
     *
     * Le nombre de cartes en main de l'adversaire est public à une table — on les voit — là où
     * leur identité ne l'est pas. C'est la même frontière que `MulliganView` trace pour une
     * politique d'IA, et elle doit à terme n'avoir qu'une définition : deux masquages qui se
     * ressemblent finiraient par diverger, et le jour où celui-ci se resserrerait sans que
     * l'autre suive, l'IA tricherait sans qu'aucun test ne le dise.
     *
     * @return array<string, mixed>
     */
    private function seat(Boardgame $board, int $index, ?int $forSeat): array
    {
        $player = $board->player($index);
        $isSelf = $index === $forSeat;

        return [
            'index' => $index,
            'name' => $player->displayName,
            'points' => $player->points(),
            'handCount' => $player->hand->count(),
            'mainDeckCount' => $player->mainDeck->count(),
            'runeDeckCount' => $player->runeDeck->count(),
            'hasMulliganed' => $board->hasMulliganed($index),
            // Jamais l'ordre d'un deck, jamais la main d'en face.
            'hand' => $isSelf ? $this->hands->describe($player->hand->cards()) : null,
            'legend' => $this->firstCardId($player->legendZone->cards()),
            'champion' => $this->firstCardId($player->championZone->cards()),
        ];
    }

    /**
     * @param list<CardInstance> $cards
     */
    private function firstCardId(array $cards): ?string
    {
        return $cards === [] ? null : $cards[0]->cardId;
    }
}
