<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Contract\GameSessionPlayInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;

/**
 * Ce qu'un siège a le droit de voir d'une partie de Riftbound, et ce qu'il a le droit d'y faire.
 *
 * **C'est un masque avant d'être un format.** Un `Boardgame` porte l'ordre des deux decks de
 * chaque joueur, c'est-à-dire la partie entière ; ce qui sort d'ici est ce qu'un joueur assis à la
 * table peut voir — sa main, les comptes de tout le reste, jamais un ordre. La graine n'en sort
 * pas non plus, et pour une raison plus forte que la discrétion : `Boardgame::deriveSeed()` est
 * publique et statique, donc un siège qui la tient rejoue tous les mélanges à venir.
 *
 * **`awaiting` est le seul champ que l'interface consulte** (`docs/getdesign.md` §12.12), et trois
 * valeurs seulement en sortent : `mulligan` tant qu'un siège doit la 117, `discretionary` quand la
 * Main Phase attend le joueur actif, `none` le reste du temps — y compris pendant qu'une tâche du
 * tour est en attente du **moteur**, qui n'attend personne. Les six autres valeurs d'`AwaitingKind`
 * supposent la pile et le combat, que personne n'a écrits.
 *
 * **`legalActions` n'est pas un format d'affichage**, c'est le contrat : le front rejoue une
 * action par son identifiant et ne calcule jamais la légalité. La liste porte les onze décisions
 * de 117.1, ou la seule action de la 305, et sa brièveté est la vérité du moteur et non une
 * simplification.
 *
 * **`none` est ambigu à dessein, et `advance` lève l'ambiguïté.** « Le moteur a une tâche à faire »
 * et « la partie est finie » n'attendent ni l'un ni l'autre un joueur ; l'écran ne les distingue
 * pas pour décider quoi afficher, il les distingue pour savoir s'il faut redemander un pas. C'est
 * ce que dit le drapeau du même nom, et pas `awaiting` — l'attente parle des joueurs.
 */
final readonly class RiftboundSessionProjection implements GameSessionPlayInterface
{
    public const SLUG = 'riftbound';

    /**
     * La classification du corpus qui fait d'une carte une rune — l'identifiant que
     * `card/_types.html.twig` rend déjà en pictogramme, et le seul endroit du projet où
     * « c'est une rune » est écrit pour l'affichage du plateau.
     */
    private const RUNE_TYPE = 'rune';

    public function __construct(
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundTurnActions $turnActions,
        private RiftboundHandView $hands,
        private RiftboundApplySessionAction $actions,
        private RiftboundAdvanceSession $steps,
        private RiftboundTurnEngine $engine,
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
        // La 117 d'abord : tant qu'un siège la doit, le tour n'a pas commencé et le moteur ne rend
        // ni tâche ni attente. Les deux questions ne se recouvrent donc jamais.
        $mulliganSeat = $board->seatsAwaitingMulligan()[0] ?? null;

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
            'awaiting' => $this->awaiting($board, $mulliganSeat),
            'legalActions' => $this->legalActions($board, $mulliganSeat, $forSeat),
            // **Ce champ ne parle pas des joueurs**, contrairement à `awaiting` : il dit s'il reste
            // un pas que le moteur ferait tout seul, donc si l'écran doit redemander. Sans lui,
            // `none` couvrirait aussi bien « le moteur a une tâche » que « la partie est finie »,
            // et le navigateur devrait deviner laquelle en tentant.
            'advance' => $this->advanceable($session, $board, $mulliganSeat),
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

    public function advance(GameSession $session): ?AdvancedStep
    {
        return $this->steps->advance($session);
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
     * Ce que la partie attend **d'un joueur** — et `none` dès que la réponse est « rien », y
     * compris pendant qu'une tâche du tour attend le moteur.
     *
     * @return array<string, mixed>
     */
    private function awaiting(Boardgame $board, ?int $mulliganSeat): array
    {
        if ($board->isGameOver()) {
            return $this->awaitsNobody();
        }

        if ($mulliganSeat !== null) {
            return [
                'kind' => AwaitingKind::Mulligan->value,
                'seat' => $mulliganSeat,
                'rule' => AwaitingKind::Mulligan->rule(),
                // 117.1 — « up to two », donc zéro est une réponse et non une abstention.
                'min' => 0,
                'max' => MulliganDecision::MAX_SET_ASIDE,
            ];
        }

        $awaited = $this->engine->awaitedSeat($board);
        if ($awaited === null) {
            return $this->awaitsNobody();
        }

        return [
            'kind' => AwaitingKind::Discretionary->value,
            'seat' => $awaited,
            'rule' => AwaitingKind::Discretionary->rule(),
        ];
    }

    /**
     * @return array{kind: string, seat: null, rule: null}
     */
    private function awaitsNobody(): array
    {
        return ['kind' => AwaitingKind::None->value, 'seat' => null, 'rule' => null];
    }

    /**
     * Les actions ouvertes **au siège qui regarde**, et à personne d'autre.
     *
     * Un spectateur — ou le siège adverse — en reçoit une liste vide plutôt que celle du siège
     * attendu : le front rejouant une action par son identifiant, lui envoyer les identifiants
     * d'autrui reviendrait à lui donner le moyen de décider à sa place.
     *
     * Les deux listes n'ont pas la même forme (`setAside` pour la 117, `rule` pour la 305) et c'est
     * volontaire : une action porte ce que son type demande, et le front lit `type` avant de lire
     * le reste. Une forme commune imposerait des champs nuls dont personne ne saurait dire s'ils
     * sont absents ou vides.
     *
     * @return list<array<string, mixed>>
     */
    private function legalActions(Boardgame $board, ?int $mulliganSeat, ?int $forSeat): array
    {
        if ($mulliganSeat !== null) {
            return $forSeat === $mulliganSeat
                ? $this->mulliganActions->forHandSize($board->player($mulliganSeat)->hand->count())
                : [];
        }

        return $this->engine->awaitedSeat($board) === $forSeat && $forSeat !== null
            ? $this->turnActions->forMainPhase()
            : [];
    }

    /**
     * Reste-t-il un pas que `advance()` ferait tout seul ?
     *
     * **C'est la seule question de cette classe qui regarde la session et pas le plateau**, et elle
     * n'a pas le choix : « une tâche est en attente » se lit dans le plateau, mais « le siège
     * attendu répondra sans qu'on le lui demande » se lit dans `game_session_seats`. Une partie
     * humain contre humain à sa Main Phase n'a aucun pas à demander, la même partie contre une
     * machine en a un — même plateau, deux réponses.
     */
    private function advanceable(GameSession $session, Boardgame $board, ?int $mulliganSeat): bool
    {
        if ($board->isGameOver()) {
            return false;
        }

        if ($mulliganSeat !== null) {
            return $this->answersItself($session, $mulliganSeat);
        }

        if ($this->engine->outstanding($board) !== null) {
            return true;
        }

        $awaited = $this->engine->awaitedSeat($board);

        return $awaited !== null && $this->answersItself($session, $awaited);
    }

    private function answersItself(GameSession $session, int $seatIndex): bool
    {
        $seat = $session->getSeat($seatIndex);

        return $seat !== null && !$seat->isHuman();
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
            // Rule 416 — un compte par domaine, pas une zone : voir `Boardgame::$recycledRunes`.
            // Ils valent 0 tant qu'aucun effet ne recycle, et ils le valent honnêtement.
            'recycledRunes' => $this->recycled($board, $player, $index),
            ...$this->base($player),
        ];
    }

    /**
     * La Base d'un joueur, séparée en runes et permanents.
     *
     * **La séparation est ici et pas dans le navigateur, parce qu'elle demande de savoir ce
     * qu'est une rune** — une classification du corpus (`rune`), donc une connaissance de jeu.
     * `.agent/routing.md` interdit qu'elle vive dans `src/Api/` ; elle n'a pas davantage sa place
     * dans un `.js`, où elle serait une seconde définition de la carte, hors de portée des tests.
     *
     * **Ce n'est PAS une zone de plus** : 107.1.c dit que les permanents *et les runes* résident
     * dans la Base, et `ZoneId::Runes` n'existe pas — le découpage est un choix d'affichage
     * (ressources et permanents ne se lisent pas ensemble), pas une règle. Le snapshot, lui,
     * continue de ne porter qu'une Base, et c'est ce qui doit rester vrai.
     *
     * L'ordre est celui du channel (430.1) : c'est celui de la zone, et le tri éventuel est un
     * geste de lecture qui appartient à l'écran, pas une propriété de l'état.
     *
     * @return array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>}
     */
    private function base(Player $player): array
    {
        $instances = $player->base->cards();
        $described = $this->hands->describe($instances);

        $runes = [];
        $permanents = [];
        foreach ($described as $position => $card) {
            // L'état épuisé vit sur l'instance et non sur la carte : 415.1.a parle de CETTE
            // rune-ci, pas de la carte du corpus. Les deux listes sont dans le même ordre, ce
            // que `describe()` garantit en décrivant position par position.
            $card['exhausted'] = $instances[$position]->isExhausted();

            if (in_array(self::RUNE_TYPE, $card['types'], true)) {
                $runes[] = $card;

                continue;
            }

            $permanents[] = $card;
        }

        return ['runes' => $runes, 'permanents' => $permanents];
    }

    /**
     * Rule 416 — les runes recyclées, **un compte par domaine**.
     *
     * Les domaines montrés sont ceux du **Champion Legend** : 103.1.b.2 en fait l'identité de
     * domaine du deck, et 103.3.a.1 y soumet chaque carte du Rune Deck. C'est donc la seule
     * source correcte, et elle est PUBLIQUE — la légende est sur le plateau, face visible —
     * là où lire les domaines du Rune Deck reviendrait à en lire le contenu, qui est de
     * l'information secrète (108.5.d). Un deck en porte le plus souvent deux, jamais zéro.
     *
     * Les colonnes sont donc servies même à zéro : ce que le joueur lit, c'est « rien n'est
     * encore reparti dans ce domaine-ci », pas une absence de compteur.
     *
     * Un domaine compté hors de l'identité est ajouté à la suite plutôt que caché. Il ne
     * devrait pas exister (103.3.a.1), et c'est précisément pour ça qu'il doit se voir si
     * jamais un effet en produit un.
     *
     * @return list<array{domain: string, count: int}>
     */
    private function recycled(Boardgame $board, Player $player, int $index): array
    {
        $tally = $board->recycledRunes($index);
        $legend = $this->hands->describe($player->legendZone->cards())[0] ?? null;

        $recycled = [];
        foreach ($legend['domains'] ?? [] as $domain) {
            $recycled[] = ['domain' => $domain, 'count' => $tally[$domain] ?? 0];
            unset($tally[$domain]);
        }

        foreach ($tally as $domain => $count) {
            $recycled[] = ['domain' => (string) $domain, 'count' => $count];
        }

        return $recycled;
    }

    /**
     * @param list<CardInstance> $cards
     */
    private function firstCardId(array $cards): ?string
    {
        return $cards === [] ? null : $cards[0]->cardId;
    }
}
