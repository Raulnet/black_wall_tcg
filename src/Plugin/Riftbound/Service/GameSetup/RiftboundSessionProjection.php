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
use App\Plugin\Riftbound\Game\RunePocket;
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
 * **`awaiting` est le seul champ que l'interface consulte** (`docs/getdesign.md` §12.12), et cinq
 * valeurs en sortent — c'est `AwaitingKind::producers()` qui en tient la liste, et un test les
 * confronte :
 *
 * | Valeur | Quand | Règle |
 * |---|---|---|
 * | `mulligan` | tant qu'un siège doit la 117 | 117 |
 * | `pay` | une carte en cours de jeu peut être payée de plusieurs façons | 445 |
 * | `reaction` | un sort attend sur la Chain, tout le monde n'a pas passé | 309.1.a / 359.3.c |
 * | `discretionary` | pas de Chain, la Main Phase attend le joueur actif | 411.1 |
 * | `none` | le reste — y compris pendant qu'une tâche attend le **moteur**, qui n'attend personne | — |
 *
 * **`reaction` est arrivée avec les sorts, et pas avant, parce que c'est une règle et non un
 * calendrier.** La 337.2 fait résoudre un **Unit** ou un **Gear** dès sa finalisation : jouer une
 * unité n'ouvre aucune fenêtre d'opportunité, exactement comme une capacité `[Add]` (430.2). La
 * fenêtre appartient aux **sorts**, qui `linger on the chain` (359.3) et à qui la 359.3.c donne des
 * Reactions. Les quatre valeurs restantes supposent les cibles, les modes et le combat, que
 * personne n'a écrits.
 *
 * <a id="plus-de-legalactions"></a>
 * **`legalActions` N'EST PLUS SERVI** (sous-tranche 5.5 de la task-19, 2026-08-20). La clef est
 * **absente** de la réponse — ni `null`, ni `[]` : l'absence est le contrat, et un test l'affirme
 * sur les deux sièges d'une même réponse. Ce que l'écran lit à sa place est ce qu'il lisait déjà en
 * pratique — `awaiting` (quoi demander, avec `detail` pour ce qui reste dû) et `unplayable` par
 * carte (pourquoi le reste ne l'est pas) — et il **compose** l'identifiant canonique du geste qu'il
 * envoie, comme la 5.1.3 l'avait décidé pour les rangs de paiement : le serveur ne pré-compose plus
 * jamais un coup.
 *
 * Le champ était un contrat que plus personne n'honorait : les quatre tranches de front livrées
 * composent toutes leurs identifiants (`declared:…`, `pass`, `add:exhaust:`/`add:recycle:`,
 * `play:{instance}[:{location}]`, `unplay:{instance}`, `chain:pass_priority`) et pas une ligne de
 * `public/js/` ne nomme la clef. Continuer à la servir était une offre que personne ne consultait —
 * et la tentation permanente d'y revenir.
 *
 * **L'ÉNUMÉRATION, elle, reste** : `offeredActions()` ci-dessous la construit toujours, parce que
 * trois lecteurs en dépendent — `unplayable` (qui a besoin de savoir ce qui EST offert pour poser
 * `null` dessus, `handBlocks()`), la validation de `POST /action`
 * (`RiftboundApplySessionAction` `#refus-inter-sieges`) et les `alternatives` du journal
 * (`RiftboundAdvanceSession`). C'est la **sérialisation** qui est partie, pas l'offre : un
 * identifiant composé par le navigateur reste vérifié contre l'offre du moteur, et rien ne devient
 * « accepté parce que bien formé ».
 *
 * <a id="pourquoi-pas-jouable"></a>
 * **La main du spectateur dit pourquoi une carte n'est pas jouable, et elle est désormais la SEULE
 * à le dire.** Chaque carte décrite porte un `unplayable` — `null` quand le moteur l'offre, sinon
 * une couche et un motif du vocabulaire fermé (`UnplayableLayer`, `UnplayableReason`,
 * `EffectCompilationRefusal`). C'est une demande de Raulnet née de sa session 20 (2026-08-16), et
 * c'était bien une information que seul le moteur pouvait donner : une liste ne dit jamais pourquoi
 * quelque chose n'y figure pas, et la reconstruire côté navigateur y remettrait les règles
 * (`handBlocks()` `#pourquoi-pas`). Depuis 5.5, elle porte aussi l'autre moitié — `unplayable: null`
 * est la seule façon dont la réponse dise encore « celle-ci, je l'offre ».
 *
 * **`none` est ambigu à dessein, et `advance` lève l'ambiguïté.** « Le moteur a une tâche à faire »
 * et « la partie est finie » n'attendent ni l'un ni l'autre un joueur ; l'écran ne les distingue
 * pas pour décider quoi afficher, il les distingue pour savoir s'il faut redemander un pas. C'est
 * ce que dit le drapeau du même nom, et pas `awaiting` — l'attente parle des joueurs.
 */
final readonly class RiftboundSessionProjection implements GameSessionPlayInterface
{
    public const SLUG = 'riftbound';

    public function __construct(
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundSeatOffer $seatOffer,
        private RiftboundHandView $hands,
        private RiftboundBaseView $base,
        private RiftboundApplySessionAction $actions,
        private RiftboundAdvanceSession $steps,
        private RiftboundTurnEngine $engine,
        private RiftboundChainView $chainView,
        private RiftboundPlayCardAction $playCard,
        private RiftboundSeatPlanView $plans,
        // ONZIÈME dépendance, et `.agent/conventions.md` en fixe dix — le dépassement est
        // ponctuel et justifié ici plutôt que résolu par un découpage artificiel : cette classe
        // n'accumule pas une responsabilité de plus, elle sert un champ de plus, et chacune de
        // ces onze vues répond à une question du payload que la suivante ne sait pas poser.
        // Ce qui la découperait vraiment est un regroupement des vues de ZONE (Base, Chain,
        // Battlefields), et ce n'est pas le travail d'une tranche qui livre un résolveur.
        private RiftboundBattlefieldView $battlefields,
        // DOUZIÈME (task-32), et le dépassement se justifie une fois de plus par la même phrase :
        // celle-ci ne construit aucune vue de zone, elle **projette l'offre** que `project()` tenait
        // déjà en main. La ranger dans l'une des onze aurait mis « ce qu'un siège peut faire » dans
        // un service qui décrit un endroit — et il aurait fallu l'y remettre pour les six autres.
        private RiftboundSeatGestures $gestures,
        // TREIZIÈME (task-40, tranche 2b), et c'est la SEULE des trois dont le dépassement soit
        // évitable — et la façon de l'éviter serait pire. `RiftboundChainView` porte déjà ce
        // localisateur, donc router par elle aurait tenu le compte à douze ; ça aurait aussi fait
        // décrire une capacité **qui n'est pas sur la Chain** par la vue de la Chain, c'est-à-dire
        // un nom faux dans le seul fichier qui explique ce qu'est un item.
        //
        // C'est le MÊME localisateur et pas un second (`#jamais-deux-listes`) : la source d'une
        // capacité à ordonner et celle d'un item de Chain sont la même question — « où est la carte
        // qui porte cette capacité » —, donc les quatre clefs de la 7a sont servies par le même
        // geste des deux côtés.
        private RiftboundCardLocator $locator,
        // QUATORZIÈME (task-160) — ce que la question d'un Replacement optionnel DIT (371.2.a) : le
        // même service que le routeur et le chemin CPU, pour que l'écran ne décrive pas une autre
        // question que celle à laquelle `POST /action` répond (`#jamais-deux-listes`).
        private RiftboundReplacementChoice $replacementChoice,
        // QUINZIÈME (task-177) — ce qui vit sur un JOUEUR et sur le TOUR : les conditions, le
        // Bannissement, le « * » de la 738 et ce que le pas a montré. Une vue de plus plutôt que
        // cinq méthodes ici : chacune est une lecture du plateau que ce fichier ne ferait que relayer.
        private RiftboundSeatStateView $seatState,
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

        $awaiting = $this->awaiting($board, $mulliganSeat, $forSeat);
        // **Une seule fois, et pour le seul siège qui regarde.** Elle était construite à l'intérieur
        // de l'énumération ; la remonter ici est ce qui permet à la main annotée et à la liste
        // d'actions de sortir du MÊME calcul — deux appels rendraient la même réponse aujourd'hui et
        // n'ont aucune raison de continuer à le faire. Un spectateur (`$forSeat` nul) n'en paie
        // aucun : il n'a ni main décrite ni action ouverte.
        $offer = $forSeat === null ? null : $this->seatOffer->of($board, $forSeat);
        $awaiting = $this->withAnswers($board, $awaiting, $forSeat, $offer);
        $offered = $this->offeredActions($board, $mulliganSeat, $forSeat, $offer);
        $blocks = $offer === null ? [] : $this->handBlocks($offer, $awaiting, $offered, $forSeat);

        $payload = $this->payload($session, $snapshot, $board, $mulliganSeat, $awaiting, $blocks, $forSeat);
        // 377.2.b — la troisième entrée de `gestures`, et la seule qui vienne de ce que l'offre a
        // ÉCARTÉ : une activation dont la condition d'usage est le seul obstacle se sert grisée
        // avec son motif (`RiftboundSeatGestures` `#restriction`). Elle est vide pour un
        // spectateur, comme le reste — il n'a aucun geste, donc aucun verdict à lire.
        $gestures = $this->gestures->of($offered, $blocks, $offer['restricted'] ?? [], $offer['restrictedMoves'] ?? []);

        // <a id="pas-dans-awaiting"></a>
        // **Les TROIS surfaces de cartes, et `awaiting` n'en est pas une.** Le `detail` d'une
        // attente est une projection **délibérément minimale** de l'offre — quatre clefs sous
        // `target` (7a), cinq sous `choice` (7b), verrouillées par un test chacune parce que « ce
        // que l'attente doit dire, jamais une façon d'y répondre » est un contrat et pas un
        // cadrage. Une candidate y porte l'instance d'un objet du Board que `battlefields` décrit
        // déjà : y poser `gestures` en ferait une **seconde copie** du même fait, à tenir d'accord
        // avec la première, pour aucune question de plus.
        foreach (['seats', 'battlefields', 'chain'] as $surface) {
            /** @var array<string, mixed> $subtree */
            $subtree = $payload[$surface];
            $payload[$surface] = $this->pose($subtree, $gestures);
        }

        return $payload;
    }

    /**
     * <a id="les-reponses-sans-objet"></a>
     * **`awaiting.detail.answers` — les réponses sans objet offertes au siège QUI REGARDE** (task-172,
     * {@see AnswerVerb} `#le-contrat`).
     *
     * Posées pour le seul siège attendu : c'est son offre, et une clef absente dit « pas ta
     * question » — la stance d'`unplayable`. Rien n'est recalculé ici : la liste vient du routeur
     * d'actions, qui la valide (`RiftboundApplySessionAction` `#les-reponses-sans-objet`). La clef
     * est ABSENTE quand l'offre ne porte aucune réponse sans objet, jamais `[]`.
     *
     * @param array<string, mixed>      $awaiting
     * @param array<string, mixed>|null $offer
     *
     * @return array<string, mixed>
     */
    private function withAnswers(Boardgame $board, array $awaiting, ?int $forSeat, ?array $offer): array
    {
        $kind = AwaitingKind::tryFrom((string) ($awaiting['kind'] ?? ''));

        if ($forSeat === null || $offer === null || $kind === null || ($awaiting['seat'] ?? null) !== $forSeat) {
            return $awaiting;
        }

        /** @var array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer */
        $answers = $this->actions->answers($board, $forSeat, $offer, $kind);

        if ($answers === []) {
            return $awaiting;
        }

        /** @var array<string, mixed> $detail */
        $detail = $awaiting['detail'] ?? [];
        $awaiting['detail'] = [...$detail, ...$answers];

        return $awaiting;
    }

    /**
     * <a id="un-seul-poseur"></a>
     * **`gestures` est posé à UN SEUL endroit, sur toute carte décrite qui porte une instance.**
     *
     * Le champ traverse sept surfaces — la main, la Base, les runes flottantes, la garnison d'un
     * Battlefield, le Chosen Champion, le Champion Legend, la carte d'un item de Chain — et les
     * quatre vues qui les construisent sont des services distincts. Le poser dans chacune aurait
     * demandé quatre signatures de plus et **une surface de plus l'aurait oublié en silence** : une
     * carte sans `gestures` se lit « rien à faire de celle-ci », qui est une réponse, et une
     * réponse fausse.
     *
     * Une passe unique sur le payload assemblé le rend structurellement impossible. C'est le
     * raisonnement d'`annotate()` généralisé, et le même que `#jamais-deux-listes` côté offre :
     * quand deux endroits doivent dire la même chose, on n'en écrit qu'un.
     *
     * **La clef est TOUJOURS présente, `[]` compris**, et c'est ce qui la distingue d'`unplayable` :
     * ce dernier est un **verdict** que le moteur ne calcule que pour le spectateur, donc son
     * absence dit « pas ta question » (`#champion-unplayable`). `gestures` est un **fait sur le
     * spectateur** — « voici ce que TU peux faire de cette carte » — et la réponse pour la carte
     * d'en face est « rien », qui est un `[]` et non un silence. C'est la stance
     * d'`units[].attachments` (`.agent/routing.md`), où « rien n'est attaché » et « la question ne
     * se pose pas » sont la même chose.
     *
     * Elle reconnaît une carte décrite à sa clef `instanceId`, qui est ce que `RiftboundHandView`
     * garantit sur toute carte qu'il décrit et que rien d'autre ne porte dans ce payload. Un
     * `instanceId` sert déjà de porte à trois modules du navigateur, donc c'est la même définition
     * des deux côtés.
     *
     * @param array<string, mixed>                      $node
     * @param array<string, list<array<string, mixed>>> $gestures
     *
     * @return array<string, mixed>
     */
    private function pose(array $node, array $gestures): array
    {
        if (is_string($node['instanceId'] ?? null)) {
            $node['gestures'] = $gestures[$node['instanceId']] ?? [];
        }

        foreach ($node as $key => $value) {
            // <a id="pas-dans-source"></a>
            // **`source` est une PROVENANCE et non une surface de carte**, et `.agent/routing.md`
            // l'écrit déjà de son absence d'`id` : « *le navigateur ne compose aucun geste depuis
            // une source — il n'y a rien à envoyer* ». Elle dit d'où vient une capacité (401) pour
            // qu'un écran puisse la NOMMER, et sa forme est verrouillée à quatre clefs, les mêmes
            // que celles d'une candidate de la 7a — un test compare les deux jeux plutôt que de le
            // promettre en prose.
            //
            // La carte elle-même est décrite ailleurs dans le même payload, avec ses gestes : le
            // Champion Legend qui porte l'activation est dans `seats[i].legend`, et c'est là que le
            // menu s'ouvre. Poser le champ ici en ferait une seconde copie ET casserait la forme.
            if ($key === 'source') {
                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $node[$key] = $this->pose($value, $gestures);
            }
        }

        return $node;
    }

    /**
     * Le payload lui-même — extrait de `project()` pour que la passe de `gestures` ait quelque
     * chose à traverser, et pour qu'aucune de ses cinquante lignes ne bouge d'un caractère.
     *
     * @param array<string, mixed>                                                             $awaiting
     * @param array<string, array{layer: string, reason: string, rule: string, detail: string|null}> $blocks
     *
     * @return array<string, mixed>
     */
    private function payload(
        GameSession $session,
        GameSnapshot $snapshot,
        Boardgame $board,
        ?int $mulliganSeat,
        array $awaiting,
        array $blocks,
        ?int $forSeat,
    ): array {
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
                // 735-738 (task-177) — `additional` et `queue` (`RiftboundSeatStateView` `#le-tour`).
                ...$this->seatState->turn($board),
            ],
            // 194.3 — le seuil de victoire, servi ici parce que la piste de score en tire sa
            // longueur. Il vit dans le snapshot depuis toujours, et le servir dans la projection
            // est ce qui permet à l'écran de ne plus lire `state` pour une question à laquelle la
            // projection sait répondre (`.agent/roadmap.md`, « le masquage s'arrête à projection »).
            // Il est **altérable** (194.3.a) : l'écrire en dur dans le navigateur ferait mentir la
            // piste d'un mode qui le change.
            // 194.3.a (task-159) — le score COURANT, dérivé des passives du Board.
            'victoryScore' => $this->battlefields->victoryScoreOf($board),
            // 408.2 / 408.4 (task 3.3) — l'horloge du mode, publique et identique aux deux sièges (`#lhorloge`).
            'clock' => $this->clock($board),
            'state' => $this->turnState($board),
            // 327-331 — la Chain, servie depuis qu'elle a un producteur (task-02 renvoyait ce
            // champ à la tranche qui pose enfin quelque chose dessus). Elle est publique : voir
            // `RiftboundChainView` `#public`.
            'chain' => $this->chainView->of($board),
            // 425.1 / 428 (task-177, schéma 1.71) — ce que le pas qui a écrit ce snapshot a MONTRÉ,
            // public et identique aux deux sièges (`RiftboundSeatStateView` `#ce-que-le-pas-a-montre`).
            'shown' => $this->seatState->shown($board),
            // 107.1.d / 141.1.a.1 / 190 — les Battlefields, leur contrôleur, qui les conteste et
            // la garnison présente. Servi depuis la task-23 (⚖️ n°3, tranche 0) : c'est la dette
            // que `.agent/moteur.md` nommait depuis le 2026-08-16, le plateau lisant
            // `state.battlefields` faute d'autre source. Public et identique aux deux sièges
            // (`RiftboundBattlefieldView` `#public`), comme `chain` — **à une clef près** depuis la
            // task-134 : la CARTE d'une Facedown Zone est privée (107.3.f), d'où le siège qui
            // regarde passé ici (`RiftboundBattlefieldView` `#la-facedown-zone`).
            'battlefields' => $this->battlefields->of($board, $forSeat),
            'awaiting' => $awaiting,
            // **Pas de `legalActions` ici, et l'absence est le contrat** (`#plus-de-legalactions`).
            // La clef n'est ni nulle ni vide : elle n'existe pas, parce qu'un `[]` se lit « rien
            // n'est ouvert » — ce qui est une réponse, et une réponse fausse la plupart du temps.
            // L'énumération se poursuit dans `offeredActions()`, pour `unplayable`, la validation
            // de `POST /action` et les `alternatives` du journal.
            // **Ce champ ne parle pas des joueurs**, contrairement à `awaiting` : il dit s'il reste
            // un pas que le moteur ferait tout seul, donc si l'écran doit redemander. Sans lui,
            // `none` couvrirait aussi bien « le moteur a une tâche » que « la partie est finie »,
            // et le navigateur devrait deviner laquelle en tentant.
            'advance' => $this->advanceable($session, $board, $mulliganSeat),
            'seats' => array_map(
                fn (int $index): array => $this->seat($session, $board, $index, $forSeat, $blocks),
                array_keys($board->players()),
            ),
        ];
    }

    /**
     * <a id="lhorloge"></a>
     * **L'horloge servie** (task 3.3) : le payload de `ModeClock` tel que le snapshot le porte — `{"inert": true}` pour
     * une partie que personne n'a chronométrée —, et, déclarée, deux lectures DÉRIVÉES : `suddenDeath` (la partie
     * continue jusqu'au point suivant) et `result` (`win` / `draw` quand l'overtime a terminé la partie, `null` sinon).
     * La nulle n'a pas d'autre source : `GameSession::$winnerIndex` est nul aussi pour une partie en cours.
     *
     * @return array<string, mixed>
     */
    private function clock(Boardgame $board): array
    {
        $clock = $board->clock();
        if ($clock->isInert()) {
            return $clock->toArray();
        }

        $result = null;
        if ($clock->endedBy() !== null) {
            $result = $board->winnerIndex() === null ? 'draw' : 'win';
        }

        return [...$clock->toArray(), 'suddenDeath' => $clock->isSuddenDeath(), 'result' => $result];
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
     * rien d'autre. 308.1 dit « *if a Showdown or Combat is in progress* », et **la task-06 lui a
     * donné son producteur** : `showdown` est un vrai booléen depuis, dérivé du même `turnState()`
     * que son voisin.
     *
     * <a id="null-etait-un-aveu"></a>
     * **Il valait `null` et non `false`, et ce choix a servi exactement à ce qu'il annonçait.**
     * `false` aurait affirmé « il n'y a pas de Showdown », ce que le moteur ne savait pas ; `null`
     * disait « je ne modélise pas la question ». L'écran se taisait sur les deux, donc rien ne
     * pressait — mais le jour où le producteur est arrivé, le champ a changé de type et **un test
     * l'a vu**, là où un `false` posé d'avance serait passé de faux à vrai sans que personne ne
     * remarque qu'il avait menti entre-temps.
     *
     * @return array{closed: bool, showdown: bool}
     */
    private function turnState(Boardgame $board): array
    {
        $state = $board->turnState();

        return [
            'closed' => $state->isClosed(),
            'showdown' => !$state->isNeutral(),
        ];
    }

    /**
     * Ce que la partie attend **d'un joueur** — et `none` dès que la réponse est « rien », y
     * compris pendant qu'une tâche du tour attend le moteur.
     *
     * @return array<string, mixed>
     */
    private function awaiting(Boardgame $board, ?int $mulliganSeat, ?int $forSeat = null): array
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

        // 371.2.a (task-160) — la question d'un Replacement OPTIONNEL, plus profonde que tout ce que
        // le pas rejoué pourrait ouvrir. Servie aux DEUX sièges : l'objet, la source et le coût sont
        // publics (107.1.d). Ce que l'écran en dessine est une remontée consignée, zéro JS
        // (`src/Plugin/Riftbound/.agent/plateau.md#un-remplacement-optionnel-au-navigateur`).
        if ($board->replacementChoices()->question() !== null) {
            return [
                'kind' => AwaitingKind::Choice->value,
                'seat' => $awaited,
                // 372 (task-175) — une question d'ORDRE entre plusieurs Replacements cite la 372.
                'rule' => $this->replacementChoice->rule($board),
                'detail' => $this->replacementChoice->detail($board),
            ];
        }

        // Les trois attentes se distinguent par l'état de la Chain, et l'ordre de lecture est celui
        // de `RiftboundTurnEngine::awaitedSeat()` `#ordre` — le même, sinon l'écran et le moteur
        // finiraient par ne pas attendre la même chose du même siège :
        //
        // - un item **Pending** (337.1/445) : une carte est en cours de jeu et son contrôleur doit
        //   dire comment il la paie. C'est un DEVOIR et pas Priority ;
        // - une Chain non vide, tout Finalized (359.3.c) : la fenêtre de Reactions est ouverte et
        //   le siège prioritaire peut répondre ou passer ;
        // - pas de Chain (411.1) : Neutral Open, la Main Phase du joueur actif.
        $kind = match (true) {
            // 423.1.a AVANT tout le reste, et la 340.1 est pourquoi : une résolution suspendue est
            // plus profonde qu'un item Pending — rien d'autre ne se produit à l'intérieur d'une
            // résolution, donc la question qu'elle pose prime sur toutes les autres lectures du
            // plateau (`RiftboundTurnEngine` `#suspendue`).
            $this->playCard->pendingChoices($board) !== [] => AwaitingKind::Choice,
            // 451.1 — la MÊME profondeur, et la MÊME lecture que le routeur d'actions : c'est une
            // résolution suspendue, et les deux arrêts s'excluent par construction
            // (`SuspensionStage` `#jamais-les-deux`), donc l'ordre ne décide de rien.
            $this->playCard->pendingLocations($board) !== [] => AwaitingKind::Choice,
            // 383.3.a.3 — la MÊME profondeur encore, et la CINQUIÈME source de ce genre : une
            // résolution arrêtée sur un coût. Les huit arrêts s'excluent par construction
            // (`SuspensionStage` `#jamais-les-deux`), donc l'ordre entre ces trois lignes ne décide
            // de rien — elles sont écrites ensemble pour que la profondeur se lise.
            $this->playCard->pendingResolutionCosts($board) !== [] => AwaitingKind::Choice,
            // 355.14.e (task-145) — la MÊME profondeur : une résolution arrêtée sur une répartition.
            $this->playCard->pendingSplits($board) !== [] => AwaitingKind::Choice,
            // 762 / 763 (task-204) — la MÊME profondeur : une résolution arrêtée sur un nommage.
            $this->playCard->pendingNamings($board) !== [] => AwaitingKind::Choice,
            // 832.1.c.2 (task-224) — l'arrêt de `[Show Off]`, sur l'item Pending, AVANT les modes et les cibles (355.1).
            $this->playCard->pendingShowOffs($board) !== [] => AwaitingKind::Choice,
            // 383.3.d — plusieurs capacités d'un même siège sont parties et attendent leur ORDRE.
            // Lu APRÈS la suspension (321 interdit un Cleanup pendant une résolution, donc les deux
            // ne peuvent pas être ouverts ensemble) et AVANT la Chain, parce que ces capacités n'y
            // sont pas encore (`RiftboundTurnEngine` `#ordre-des-declenchements`).
            $board->pendingTriggers()->awaitedSeat() !== null => AwaitingKind::OrderTriggers,
            // 355.3 AVANT 355.8, l'ordre des deux alinéas de l'étape 2 : un mode décide **quelles
            // instructions existent**, donc quelles cibles seront demandées
            // (`RiftboundModeChoice` `#avant-la-cible`). C'est la SECONDE source d'`AwaitingKind::
            // Choice`, et elle lui rend sa règle d'ORIGINE (`AwaitingKind` `#pas-355-3`).
            $this->playCard->pendingModes($board) !== [] => AwaitingKind::Choice,
            // 355.8 avant 445, parce que la 355 est l'étape 2 du Process of Play et la 357
            // l'étape 4 — l'ordre du règlement, pas une préférence
            // (`RiftboundTargetChoice` `#ou-dans-l-ordre`).
            $this->playCard->pendingTargets($board) !== [] => AwaitingKind::Target,
            $board->chain()->oldestPending() !== null => AwaitingKind::Pay,
            !$board->chainIsEmpty() => AwaitingKind::Reaction,
            // 308.1.a / 347 — un Showdown est ouvert : le siège qui a le Focus peut jouer une
            // carte à permission Action ou Reaction, ou passer. Lu APRÈS la Chain parce que la
            // 310.4 existe : un Showdown Closed est d'abord une fenêtre de Reactions (309.1.a est
            // plus restrictive que la 308.1.a), et l'inverse offrirait des `[Action]` en Closed.
            $board->showdown() !== null => AwaitingKind::Showdown,
            default => AwaitingKind::Discretionary,
        };

        return [
            'kind' => $kind->value,
            'seat' => $awaited,
            'rule' => $kind->rule(),
            // **445 — ce qu'il RESTE à payer**, et jamais des façons de le payer (sous-tranche
            // 5.1.3). Deux clefs, `energy` et `power`, toujours présentes sous ce genre-là :
            // un item Pending est par définition impayé, donc un `detail` absent se lirait
            // « rien à payer » (`RiftboundPlayCardAction` `#reste-a-payer`). Rien ne fuit —
            // la Chain est publique (328) et les deux Rune Pools le sont aussi.
            ...($kind === AwaitingKind::Pay
                ? ['detail' => $this->playCard->remainingCost($board, $awaited)]
                : []),
            // **355.8 — la QUESTION posée**, et c'est la seconde attente à porter un `detail`
            // (tranche 7a de la task-19, ⚖️ n°1 tranché par Raulnet le 2026-08-21). Trois clefs,
            // toujours les trois : `stepIndex` (à quelle instruction on répond), `source` (quelle
            // carte demande) et `candidates` (parmi quels objets on choisit). Voir `targetDetail()`.
            // **108.7 (task-88) — et la SECONDE attente à se taire devant un siège.** La 420.3
            // fait désigner une carte dans une ZONE (355.9.a), et l'une des deux est une main : les
            // candidates y sont de l'Information Privée, donc la clef est **absente** pour l'autre
            // siège, la forme de la 423.1.a mot pour mot. Les cibles du Board (107.1.d), du Trash
            // (108.2.d) et de la Chain (328) restent servies aux deux.
            ...($kind === AwaitingKind::Target
                && ($awaited === $forSeat || !$this->playCard->pendingTargetIsPrivate($board))
                ? ['detail' => $this->targetDetail($board)]
                : []),
            // **423.1.a — la QUESTION posée, et la PREMIÈRE qui se taise devant un siège**
            // (tranche 7b de la task-19, ⚖️ n°1 tranché par Raulnet le 2026-08-22). La clef est
            // **absente** — ni `null`, ni un objet vide — pour qui n'est pas le siège attendu.
            // Voir `choiceDetail()`.
            // **355.3 — la SECONDE source de ce genre, et elle est servie aux DEUX sièges**
            // (task-58). C'est la seule attente du dossier dont le `detail` change de FORME sous un
            // même `kind`, et le masquage change avec lui : les modes sont **imprimés sur la
            // carte**, que la 328 pose face visible (`RiftboundModeChoice` `#rien-a-masquer`), là
            // où les candidates d'une défausse sont une main (108.7). Lue AVANT la branche de la
            // 423.1.a, parce que les deux ne peuvent pas être ouvertes ensemble — une suspension de
            // résolution suppose un item Finalized, un mode un item Pending.
            ...($kind === AwaitingKind::Choice && $this->playCard->pendingModes($board) !== []
                ? ['detail' => $this->modeDetail($board)]
                : []),
            // **451.1 — la QUATRIÈME source de ce genre, et la SECONDE servie aux deux sièges**
            // (task-73). Elle change de FORME comme celle de la 355.3 — `locations` au lieu de
            // `candidates`, aucune `remaining` — et pour la même raison qu'elle n'est pas masquée :
            // une case du Board est de l'Information Publique (107.1.d), là où les candidates d'une
            // défausse sont une main (108.7). Lue AVANT la branche de la 423.1.a, comme celle du
            // mode : les deux arrêts ne peuvent pas être ouverts ensemble
            // (`SuspensionStage` `#jamais-les-deux`).
            ...($kind === AwaitingKind::Choice && $this->playCard->pendingLocations($board) !== []
                ? ['detail' => $this->locationDetail($board)]
                : []),
            // **383.3.a.3 — la CINQUIÈME source de ce genre, et la TROISIÈME servie aux deux
            // sièges** (task-81). Elle change de FORME comme celles du mode et de la destination —
            // `cost` au lieu de `candidates`, aucune `remaining` — et ce qu'elle porte est le
            // reste-à-payer de la 445 au caractère près, parce que c'est le même reste. Elle n'est
            // pas masquée pour la raison qui décide des deux autres : l'Energy et le Power d'un
            // joueur sont de l'Information Publique (166.3), là où une main ne l'est pas (108.7).
            ...($kind === AwaitingKind::Choice && $this->playCard->pendingResolutionCosts($board) !== []
                ? ['detail' => $this->resolutionCostDetail($board)]
                : []),
            // 417.6 / 108.2.d — un coût de recyclage désigne dans le TRASH, qui est de
            // l'Information Publique : son `detail` voyage aux deux sièges, à l'inverse de celui
            // d'une défausse (108.7) et d'une prédiction (108.2.a). Ce qui le décide n'est PAS
            // l'arrêt depuis la task-114 : un même arrêt de coût peut désigner dans le Trash ou
            // dans la MAIN, donc la question est posée à la COMPOSITION du coût
            // ({@see RiftboundActivationCostChoice} `#le-masquage-suit-la-zone`). Le masquage
            // n'est donc ni une question de siège seul, ni une propriété d'un `case`.
            // **355.14.e — la SIXIÈME source de ce genre, servie aux DEUX sièges** (task-145) : une
            // répartition de dégâts entre des objets du Board (107.1.d). Elle change de FORME —
            // `remaining` y est le MONTANT restant, et chaque candidate porte ses bornes `min`/`max`.
            ...($kind === AwaitingKind::Choice && $this->playCard->pendingSplits($board) !== []
                ? ['detail' => $this->splitDetail($board)]
                : []),
            // **762 / 763 — la SEPTIÈME source de ce genre, servie aux DEUX sièges** (task-204) : un
            // vocabulaire du corpus ou du Board est de l'Information Publique (107.1.d). Elle change de
            // FORME — `vocabulary` et `options` (`{rank, value, label}`) au lieu de `candidates`
            // ({@see RiftboundNamingChoice::detail()}).
            ...($kind === AwaitingKind::Choice && $this->playCard->pendingNamings($board) !== []
                ? ['detail' => $this->playCard->pendingNamingDetail($board)]
                : []),
            // **832.1.c — la HUITIÈME source de ce genre, et la première servie EN PARTIE** (task-224) : les objets du
            // Board aux deux sièges (107.1.d), les cartes de la main au seul siège attendu (108.7) — une même question,
            // deux zones ({@see RiftboundShowOffChoice::detail()}).
            ...($kind === AwaitingKind::Choice && $this->playCard->pendingShowOffs($board) !== []
                ? ['detail' => $this->playCard->showOffDetail($board, $awaited === $forSeat)]
                : []),
            ...($kind === AwaitingKind::Choice
                && $this->playCard->pendingShowOffs($board) === []
                && $this->playCard->pendingModes($board) === []
                && $this->playCard->pendingLocations($board) === []
                && $this->playCard->pendingResolutionCosts($board) === []
                && $this->playCard->pendingSplits($board) === []
                && $this->playCard->pendingNamings($board) === []
                && ($awaited === $forSeat
                    || $this->playCard->activationCostIsPublic($board)
                    // 425.1 — un lot RÉVÉLÉ est présenté « *to all players* », donc ses candidates
                    // voyagent aux deux sièges (task-136) ; un lot seulement REGARDÉ (108.2.a) se
                    // tait comme une prédiction. Le masquage se lit sur ce que la carte a fait, pas
                    // sur l'arrêt ({@see RiftboundPlayCardAction} `#le-lot-est-il-public`).
                    || $this->playCard->poolSelectionIsPublic($board))
                ? ['detail' => $this->choiceDetail($board)]
                : []),
            // **383.3.d — les capacités à ordonner**, et c'est la quatrième attente à porter un
            // `detail` (task-40, tranche 2b). Elle est servie aux DEUX sièges, comme celui de la
            // 355.8 et à l'inverse de celui de la 423.1.a : ce qui a déclenché est public — la
            // 383.3 pose les items sur la Chain, où le carton est face visible (328), et
            // l'adversaire va les y voir un instant plus tard. Voir `orderTriggersDetail()`.
            ...($kind === AwaitingKind::OrderTriggers
                ? ['detail' => $this->orderTriggersDetail($board)]
                : []),
        ];
    }

    /**
     * <a id="detail-d-ordre"></a>
     * **Ce que l'attente `order_triggers` DIT — les capacités à ordonner, et rien pour les
     * ordonner.**
     *
     * ```
     * 383.3.d. If a player has multiple Abilities triggering at the same time, the player that
     *          controls the Abilities selects the order to place them on the Chain.
     * ```
     *
     * Forme : `{triggers: [{rank, event, abilityIndex, section, source: {instanceId, cardId, name,
     * location}}, …]}` — le rang qu'on renvoie, le fait qui l'a fait partir, l'adresse de la
     * capacité dans son artefact, et la carte qui la porte **décrite par le serveur**.
     *
     * Cinq choses, et un test tient chacune :
     *
     * - **`source` est la forme de la 7a et pas une cinquième** — les quatre clefs sont exactement
     *   celles de `awaiting.detail.candidates` sous `kind: target` et de `chain.items[].source`,
     *   servies par le **même** `RiftboundCardLocator`. Une capacité ne bouge pas sa source (401),
     *   donc `location` dit où elle est, comme pour un item de Chain ;
     * - **aucune entrée ne porte d'`id`.** Le navigateur compose `order:{rangs}` depuis les `rank`
     *   qu'on lui sert, exactement comme il compose `declared:0,2` (117.1) — c'est la même
     *   grammaire, une liste de rangs séparés par des virgules, et pour la même raison : servir
     *   l'identifiant tout fait ramènerait `legalActions` sous un autre nom ;
     * - **`rank` est SERVI et non compté par l'écran**, comme l'`index` d'un Battlefield : c'est le
     *   rang dans le lot que `POST /action` vérifiera, et le recomposer côté client ferait d'une
     *   position d'affichage une position de règle ;
     * - **elle est servie aux DEUX sièges**, à l'inverse du `detail` de la 423.1.a. Ce qui a
     *   déclenché n'est pas une main : la 383.3 met ces capacités sur la Chain, où la 328 les rend
     *   publiques, donc l'adversaire les verra de toute façon au pas suivant. Cacher l'ordre
     *   *choisi* n'aurait de toute façon aucun sens — c'est la Chain qui le montre ;
     * - **le lot est celui de TÊTE et jamais toute la file** (`PendingTriggers` `#tout-le-reste`) :
     *   la 383.3.d.1 fait répondre les sièges l'un après l'autre, donc servir les capacités du
     *   second à celui qu'on interroge lui offrirait des rangs que `POST /action` refuserait.
     *
     * @return array{triggers: list<array<string, mixed>>}
     */
    private function orderTriggersDetail(Boardgame $board): array
    {
        $batch = $board->pendingTriggers()->leadingBatch();
        // Le LOT plutôt que l'unité, la discipline de `RiftboundCardLocator::describeAll()` : c'est
        // la boucle qui décide du nombre de requêtes, et un lot de deux est le cas courant.
        $described = $this->locator->describeAll(
            $board,
            array_values(array_filter(array_map(
                static fn ($trigger): ?string => $trigger->instanceId,
                $batch,
            ))),
        );

        $triggers = [];
        foreach ($batch as $rank => $trigger) {
            $triggers[] = [
                'rank' => $rank,
                'event' => $trigger->event,
                'abilityIndex' => $trigger->abilityIndex,
                'section' => $trigger->section->value,
                // 393 — une capacité RETARDÉE n'a aucune source à situer (`RiftboundCardLocator`
                // `#la-source-dune-retardee`), et elle peut se retrouver dans le même lot qu'une
                // capacité d'un permanent : la 383.3.d ne les distingue pas.
                'source' => $trigger->delayedAddress !== null
                    ? RiftboundCardLocator::delayedSource($trigger->delayedAddress)
                    : $described[(string) $trigger->instanceId],
            ];
        }

        return ['triggers' => $triggers];
    }

    /**
     * <a id="detail-de-mode"></a>
     * **355.3 — les modes à trancher**, dans la forme que `.agent/routing.md` décrit.
     *
     * La source est décrite ici et non par `RiftboundPlayCardAction`, pour la raison de
     * `targetDetail()` : décrire une carte demande le corpus, et ce service est le seul de la
     * chaîne à le lire pour l'écran.
     *
     * @return array{stepIndex: int, source: array{instanceId: string, cardId: string, name: string}, modes: list<array{rank: int, steps: list<string>, selectable?: false, reason?: string}>}
     */
    private function modeDetail(Boardgame $board): array
    {
        $detail = $this->playCard->modeDetail($board)
            // Inatteignable : `awaiting()` n'a nommé ce genre qu'en constatant `pendingModes()` non
            // vide, par le même service. Bruyant plutôt que muet.
            ?? throw new \LogicException('Rule 355.3: the mode decision vanished between two reads of the same board.');

        $instanceId = $detail['sourceInstanceId'];

        // Les deux zones, comme pour une défausse : un sort attend dans la zone de la Chain (328),
        // la source d'une capacité n'a pas bougé (377.3.a.1).
        $card = $board->chain()->zone->find($instanceId)
            ?? $board->findCard($instanceId)
            ?? throw new \LogicException(sprintf(
                'Rule 355.3: the modal item "%s" is nowhere to be found.',
                $instanceId,
            ));

        $described = $this->hands->describe([$card])[0];

        return [
            'stepIndex' => $detail['stepIndex'],
            'source' => [
                'instanceId' => (string) $described['instanceId'],
                'cardId' => (string) $described['cardId'],
                'name' => (string) $described['name'],
            ],
            'modes' => $detail['modes'],
        ];
    }

    /**
     * <a id="detail-de-split"></a>
     * **355.14.e — le `detail` d'une répartition** : le rang, la source, le montant restant et les
     * cibles avec leurs bornes ({@see RiftboundSplitChoice::detail()}).
     *
     * @return array{stepIndex: int, source: array{instanceId: string, cardId: string, name: string}, remaining: int, candidates: list<array{instanceId: string, cardId: string, name: string|null, min: int, max: int}>}
     */
    private function splitDetail(Boardgame $board): array
    {
        $detail = $this->playCard->pendingSplitDetail($board)
            ?? throw new \LogicException('Rule 355.14.e: the split decision vanished between two reads of the same board.');

        return [
            'stepIndex' => $detail['stepIndex'],
            'source' => $this->describeResolvingItem($board, $detail['sourceInstanceId']),
            'remaining' => $detail['remaining'],
            'candidates' => $detail['candidates'],
        ];
    }

    /**
     * <a id="detail-de-location"></a>
     * **Ce que l'attente `choice` DIT sous la 451.1 — où l'unité peut aller, et rien d'autre.**
     *
     * ## Trois clefs, et deux ABSENCES qui disent chacune quelque chose
     *
     * `stepIndex` et `source` comme les trois autres sources du genre ; `locations` à la place de
     * `candidates`, parce qu'on ne désigne pas un objet mais une case (448.1). Ce qui **n'y est
     * pas** est la moitié du contrat :
     *
     * - **pas de `remaining`** — la 423.5 pose X questions successives pour un « *Discard X* », la
     *   451 n'écrit rien de tel : une instruction déplace un objet, une fois. Servir un `1` y
     *   ferait croire à un compte que rien ne décompte ;
     * - **pas d'`id` d'action**, comme partout : le navigateur compose `location:{stepIndex}:{id}`
     *   et `POST /action` vérifie l'appartenance à l'offre.
     *
     * **Une case porte `index` et `name` à `null` ENSEMBLE** : c'est la Base, qu'aucune carte ne
     * nomme (141.1). Un « Base » recopié là fabriquerait une étiquette que le moteur invente —
     * l'écran imprime l'identifiant servi, comme il imprime tout identifiant de ce dossier.
     *
     * @return array{stepIndex: int, source: array{instanceId: string, cardId: string, name: string}, locations: list<array{id: string, index: int|null, name: string|null}>}
     */
    private function locationDetail(Boardgame $board): array
    {
        $detail = $this->playCard->pendingLocationDetail($board)
            // Inatteignable : `awaiting()` n'a nommé ce genre qu'en constatant `pendingLocations()`
            // non vide, par le même service. Bruyant plutôt que muet.
            ?? throw new \LogicException(
                'Rule 451.1: the Destination decision vanished between two reads of the same board.',
            );

        return [
            'stepIndex' => $detail['stepIndex'],
            'source' => $this->describeResolvingItem($board, $detail['sourceInstanceId']),
            'locations' => $detail['locations'],
        ];
    }

    /**
     * **383.3.a.3 — le `detail` d'un coût demandé EN RÉSOLUTION** : le rang, la source, et ce qui
     * reste à payer.
     *
     * **La même forme de coût que la 445 et la 383.3.a**, produite par le même code
     * (`RiftboundPlayCardAction::remainingOptionalCost()`) : `{energy, power}`, plus `paidWith`
     * quand la 357.2 ou la 730.2 s'appliquent, absente sinon. Une sixième forme aurait été une
     * sixième chose à tenir d'accord pour aucune question de plus.
     *
     * **`cost` est ABSENTE pour un « *you may* » NU** (383.3.a.3, task-83) : la même question sans
     * rien à payer, donc rien à servir — jamais un `{energy: 0}` que personne n'a mesuré.
     *
     * @return array{stepIndex: int, sourceInstanceId: string, cost?: array<string, mixed>}
     */
    private function resolutionCostDetail(Boardgame $board): array
    {
        return $this->playCard->pendingResolutionCostDetail($board)
            // Inatteignable : `awaiting()` n'a nommé ce genre qu'en constatant
            // `pendingResolutionCosts()`, qui descend du même appel (`#jamais-deux-listes`).
            ?? throw new \LogicException('Rule 383.3.a.3: no cost is awaited, so none can be described.');
    }

    /**
     * **L'item qui RÉSOUT, décrit en trois clefs** — le lecteur partagé par les `detail` de la
     * 423.1.a et de la 451.1.
     *
     * **Les deux zones, et c'est leur NOMBRE qui distingue ce cas de celui de la cible** : une
     * résolution suspendue peut être celle d'une capacité, dont la source est restée sur le plateau
     * (383.3, `ChainItem` `#zone`) ; une carte qui cible, elle, attend toujours dans la zone de la
     * Chain (328).
     *
     * @return array{instanceId: string, cardId: string, name: string}
     */
    private function describeResolvingItem(Boardgame $board, string $instanceId): array
    {
        $card = $board->chain()->zone->find($instanceId)
            ?? $board->findCard($instanceId)
            ?? throw new \LogicException(sprintf(
                'Rule 340.1: the resolving item "%s" is nowhere to be found.',
                $instanceId,
            ));

        $described = $this->hands->describe([$card])[0];

        return [
            'instanceId' => (string) $described['instanceId'],
            'cardId' => (string) $described['cardId'],
            'name' => (string) $described['name'],
        ];
    }

    /**
     * <a id="detail-de-defausse"></a>
     * **Ce que l'attente `choice` DIT — et la première chose que ce payload cache par SIÈGE.**
     *
     * ## Pourquoi elle se tait, là où celle de la 355.8 parle
     *
     * Les candidates d'une cible sont des objets du **Board**, zone publique (107.1.d) : les servir
     * aux deux sièges ne révèle rien que le plateau ne montre. Les candidates d'une défausse sont
     * la **main du choisissant** (108.7, 128), et la 423.1.a le dit mot pour mot — « *may use
     * **Private Information** to do so* ». Servir ce détail au spectateur d'en face lui donnerait
     * les noms d'une main masquée, c'est-à-dire la première fuite de la projection.
     *
     * <a id="absente-et-pas-nulle"></a>
     * ## La clef est ABSENTE, et les trois formes disent trois choses
     *
     * Le précédent exact est `seats[i].champion.unplayable` (sous-tranche 5.1.4) : **absente** = « ce
     * n'est pas ta question », un objet = « voici la question ». Un `detail: null` sous ce genre-là
     * se lirait « on te demande de choisir, et il n'y a rien à choisir », ce qui est faux et
     * bloquant ; une liste vide serait pire encore, puisque `ChoiceView` refuse justement d'exister
     * sans candidate (423.4).
     *
     * **Ce que l'adversaire garde est l'attente elle-même** — `kind`, `seat`, `rule` —, et c'est ce
     * qu'il a le droit de savoir : « il doit défausser » est public, la capacité résolvant sur la
     * Chain, où le carton est posé face visible (328). *Ce qu'il tient* ne l'est pas.
     *
     * ## Trois clefs, comme la 355.8, plus une que la 423.5 impose
     *
     * `stepIndex`, `source` et `candidates` comme la cible ; `remaining` en plus, parce que
     * « *Discard X* » (423.5) pose **X questions successives** et qu'un écran qui ne le dirait pas
     * ferait croire à la dernière à chaque fois. Une candidate ne porte pas de `location` —
     * contrairement à la 355.8 — parce qu'elles sont toutes dans la même zone
     * (`RiftboundChoiceActions` `#candidates`).
     *
     * @return array{stepIndex: int, remaining: int, source: array{instanceId: string, cardId: string, name: string}, candidates: list<array{instanceId: string, cardId: string, name: string}>}
     */
    private function choiceDetail(Boardgame $board): array
    {
        $detail = $this->playCard->pendingChoiceDetail($board)
            // Inatteignable : `awaiting()` n'a nommé ce genre qu'en constatant `pendingChoices()`
            // non vide, par le même service. Bruyant plutôt que muet.
            ?? throw new \LogicException('Rule 423.1.a: the discard decision vanished between two reads of the same board.');

        return [
            'stepIndex' => $detail['stepIndex'],
            // 423.5 — combien de désignations restent dues, celle-ci comprise.
            'remaining' => $detail['remaining'],
            // Trois clefs et pas la carte entière, comme pour une cible : l'écran DIT qui demande,
            // il ne la redessine pas.
            'source' => $this->describeResolvingItem($board, $detail['sourceInstanceId']),
            'candidates' => $detail['candidates'],
        ];
    }

    /**
     * <a id="detail-de-cible"></a>
     * **Ce que l'attente `target` DIT — et la seule chose qu'elle sert en plus de la 445.**
     *
     * ## La tension avec la doctrine du `detail`, et ce qui la résout
     *
     * La sous-tranche 5.1.3 écrit « le `detail` porte ce que l'attente doit dire, et **jamais** une
     * façon d'y répondre » — or les candidates *sont* des façons d'y répondre. L'argument qui
     * tranche est de règle et non de forme, et `RiftboundTargetActions` le portait déjà en
     * docblock : une cible **est** un objet que le joueur désigne (355.8), donc l'énumérer ne
     * décide rien à sa place. Un rang de paiement, lui, était une combinaison de runes que le
     * serveur composait POUR lui — c'est ce que 5.1.3 a retiré, et ce n'est pas ce qui revient ici.
     *
     * **La différence se lit dans la forme servie** : aucune candidate ne porte d'identifiant
     * d'action (`RiftboundTargetActions` `#candidates`). Le navigateur compose
     * `target:{stepIndex}:{instanceId}` comme il compose `play:` et `move:`, et `POST /action`
     * vérifie l'appartenance à l'offre — rien ne devient « accepté parce que bien formé ».
     *
     * ## Ce qui fuirait, et la SEULE zone qui le ferait
     *
     * Les cibles de la 355.9 sont des objets du **Board**, zone publique (107.1.d), et l'item qui
     * les demande attend sur la Chain, publique elle aussi (328) — le carton y est posé face
     * visible précisément pour qu'on puisse y répondre. Depuis la task-88 la 355.9.a en ouvre une
     * troisième famille, « *a card in a zone other than the Board* » : le Trash est public
     * (108.2.d) et se sert comme le reste, une **main** ne l'est pas (108.7) et la clef est alors
     * absente pour l'autre siège. Le masquage est décidé par l'appelant, sur `private`, et jamais
     * par cette méthode — qui sert ce qu'on lui demande de servir.
     *
     * <a id="deux-candidates"></a>
     * **Une attente `target` en porte TOUJOURS au moins deux**, et un écran peut compter dessus :
     * la 355.10.d.2 fait poser une cible unique par le moteur **sans insérer de pas**, et la 355.8
     * rend la carte injouable quand il n'y en a aucune (`RiftboundTargetChoice` `#une-reponse`,
     * `#aucune`). Une question à réponse unique n'atteint jamais l'écran.
     *
     * <a id="troisieme-forme"></a>
     * **Une TROISIÈME forme depuis la task-97, et elle ne désigne aucune carte** : la 355.9.a fait
     * d'un JOUEUR une cible légale, donc `candidates` cède la place à `players[{index}]` — un rang
     * de siège et rien d'autre, aucun nom fabriqué. Les deux clefs sont **exclusives** : une
     * contrainte décrit un objet ou un joueur ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement}
     * `#le-huitieme`), donc l'écran lit celle qui est là. Rien n'y est masqué — la 328 fait des
     * choix de la Chain de l'Information Publique.
     *
     * <a id="reste-a-designer"></a>
     * **QUATRIÈME clef depuis la task-132, et elle est ABSENTE le plus souvent** : `remaining`
     * (355.13) dit combien d'objets ce rang peut encore recevoir, et il n'a de sens que sur une
     * clause « *up to N* ». Sur les 528 cartes qui désignent exactement une cible la clef ne
     * figure pas — servir `1` ferait lire « il en reste une à prendre » là où il en faut
     * exactement une, et c'est la distinction qu'`.agent/routing.md` tient partout entre une clef
     * absente et une clef vide.
     *
     * @return array{stepIndex: int, remaining?: int, source: array{instanceId: string|null, cardId: string, name: string|null}, candidates?: list<array{instanceId: string, cardId: string, name: string, location: string}>, players?: list<array{index: int}>}
     */
    private function targetDetail(Boardgame $board): array
    {
        $detail = $this->playCard->pendingTargetDetail($board)
            // Inatteignable : `awaiting()` n'a nommé ce genre qu'en constatant `pendingTargets()`
            // non vide, deux lignes plus haut et par le même service. Bruyant plutôt que muet —
            // un `detail` absent sous ce genre se lirait « rien à viser », qui est le contraire.
            ?? throw new \LogicException('Rule 355.8: the target decision vanished between two reads of the same board.');

        $instanceId = $detail['sourceInstanceId'];

        // 393 — une capacité RETARDÉE n'a aucune instance à situer, donc rien à décrire : la
        // recette porte le `cardId` et c'est tout ce qui est vrai (`RiftboundCardLocator`
        // `#la-source-dune-retardee`, où le même aveu est écrit pour `chain.items[].source`).
        if ($instanceId === null) {
            return $this->targetDetailOf($detail, [
                'instanceId' => null,
                'cardId' => (string) $detail['sourceCardId'],
                'name' => null,
            ]);
        }
        // 328 — le carton d'une carte jouée attend dans la zone de la Chain.
        //
        // <a id="deux-endroits-ou-chercher"></a>
        // **Mais la source d'une CAPACITÉ n'y est pas**, et c'est la seconde fois que ce dossier
        // paie la même lecture (task-29, tranche 2) : la 377.3.a.1 ne fait bouger la source de
        // nulle part, donc elle est sur le Board — la même correction que
        // `RiftboundTargetChoice` `#deux-compilations`, et la même que `chain.items[].source` a
        // demandée au `RiftboundCardLocator`.
        //
        // Le défaut était **bruyant** et non silencieux, ce qui l'a rendu trouvable au premier
        // test sur une carte réelle : `Bounty Hunter` cible, sa source est à la Base, et la
        // projection levait. Un `?? null` l'aurait rendu muet, donc l'ordre de lecture compte —
        // la Chain d'abord (une carte y attend vraiment), le Board ensuite.
        $card = $board->chain()->zone->find($instanceId)
            ?? $board->findCard($instanceId)
            ?? throw new \LogicException(sprintf(
                'Rule 328/377.3.a.1: the Chain item "%s" awaits a target with no card on the Chain nor the Board.',
                $instanceId,
            ));

        $described = $this->hands->describe([$card])[0];

        // Trois clefs et pas la carte entière : l'écran DIT qui demande (« *Final Spark* vise »),
        // il ne la redessine pas — `projection.chain` la sert déjà décrite, avec son coût et
        // son illustration, et deux descriptions du même carton seraient deux vérités.
        return $this->targetDetailOf($detail, [
            'instanceId' => (string) $described['instanceId'],
            'cardId' => (string) $described['cardId'],
            'name' => (string) $described['name'],
        ]);
    }

    /**
     * **355.9.a — `candidates` ou `players`, jamais les deux** (`#troisieme-forme`).
     *
     * L'absence est la réponse : une clef vide se lirait « on a regardé et il n'y a personne », qui
     * est le contraire de « la question ne porte pas là-dessus ».
     *
     * @param array{stepIndex: int, remaining: int|null, sourceInstanceId: string|null, sourceCardId: string|null, private: bool, candidates: list<array{instanceId: string, cardId: string, name: string, location: string}>, players: list<array{index: int}>} $detail
     *
     * @param array{instanceId: string|null, cardId: string, name: string|null} $source
     *
     * @return array{stepIndex: int, remaining?: int, source: array{instanceId: string|null, cardId: string, name: string|null}, candidates?: list<array{instanceId: string, cardId: string, name: string, location: string}>, players?: list<array{index: int}>}
     */
    private function targetDetailOf(array $detail, array $source): array
    {
        // 355.13 — voir `#reste-a-designer` : la clef n'est là que quand la question la pose.
        $head = ['stepIndex' => $detail['stepIndex']]
            + ($detail['remaining'] === null ? [] : ['remaining' => $detail['remaining']]);

        if ($detail['players'] !== []) {
            return [...$head, 'source' => $source, 'players' => $detail['players']];
        }

        return [...$head, 'source' => $source, 'candidates' => $detail['candidates']];
    }

    /**
     * @return array{kind: string, seat: null, rule: null}
     */
    private function awaitsNobody(): array
    {
        return ['kind' => AwaitingKind::None->value, 'seat' => null, 'rule' => null];
    }

    /**
     * <a id="offered"></a>
     * Les actions ouvertes **au siège qui regarde**, et à personne d'autre — **calculées, plus
     * servies**.
     *
     * ## Pourquoi elle survit au champ qu'elle remplissait
     *
     * Elle s'appelait `legalActions()` et portait le nom de la clef qu'elle sérialisait ; la
     * sous-tranche 5.5 a retiré la clef (`#plus-de-legalactions`) et le nom serait devenu faux —
     * il aurait désigné un champ de réponse qui n'existe plus. Ce qu'elle produit reste
     * l'**offre** du moteur, et un seul lecteur subsiste **ici** : `handBlocks()`, qui a besoin de
     * savoir ce qui EST offert pour poser `unplayable: null` dessus. Sans cette liste, la moitié
     * positive de la réponse disparaîtrait avec la clef, et une carte parfaitement jouable
     * porterait un motif de refus.
     *
     * Les deux autres lecteurs de l'offre vivent ailleurs et n'ont pas bougé : la validation de
     * `POST /action` (`RiftboundApplySessionAction` `#refus-inter-sieges`) et les `alternatives`
     * du journal (`RiftboundAdvanceSession`). Tous trois passent par `RiftboundSeatOffer`, dont
     * c'est l'argument d'existence — une seule liste énumérée, servie et contrôlée.
     *
     * Un spectateur — ou le siège adverse — en obtient une liste vide plutôt que celle du siège
     * attendu, et ça compte encore après le retrait : `handBlocks()` en tire « ce n'est pas ton
     * tour » plutôt qu'un `null` qui affirmerait une offre.
     *
     * @param array{base: array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>}|null $offer
     *
     * @return list<array<string, mixed>>
     */
    private function offeredActions(Boardgame $board, ?int $mulliganSeat, ?int $forSeat, ?array $offer): array
    {
        if ($mulliganSeat !== null) {
            return $forSeat === $mulliganSeat
                ? $this->mulliganActions->forHandSize($board->player($mulliganSeat)->hand->count())
                : [];
        }

        if ($this->engine->awaitedSeat($board) !== $forSeat || $forSeat === null || $offer === null) {
            return [];
        }

        // 355.8 — l'étape 2 du Process of Play passe AVANT la 445 : tant qu'une instruction attend
        // sa cible, les seules actions ouvertes sont les cibles légales. Lu avant `of()`, qui coûte
        // une résolution de main entière pour une liste qu'on n'utiliserait pas.
        $targets = $this->playCard->pendingTargets($board);
        if ($targets !== []) {
            return $targets;
        }

        // 445 — quand une carte attend son paiement, les seules actions ouvertes sont les capacités
        // `[Add]` que la 445.2.c ouvre à son contrôleur (`RiftboundSeatOffer` `#deux-reponses`) ;
        // les rangs énumérés sont partis avec la sous-tranche 5.1.3, et ce qui reste dû se lit dans
        // `awaiting.detail`. Servir la liste de la Main Phase là serait offrir de jouer une seconde
        // carte en Closed State, ce que la 331.1.a interdit.
        //
        // **La condition lit l'ITEM et non les options**, et c'est un correctif de la sous-tranche
        // 5.1.2 : `awaiting()` deux méthodes plus haut range un item Pending en `pay` sans regarder
        // s'il est payable, donc un coût momentanément impayable faisait tomber cette liste-ci dans
        // la branche des Reactions — l'attente disait `pay` et les actions offraient une passe de
        // Priority que personne ne détenait (312.1.b). C'est justement l'état qu'un tap traverse.
        if ($board->chain()->oldestPending() !== null) {
            return $this->seatOffer->paymentActions($offer);
        }

        // 338.1 / 359.3.c — un sort attend sur la Chain : la fenêtre de Reactions est ouverte, et
        // la Main Phase n'est pas ce qu'on offre. Même raison que ci-dessus, autre état de Chain.
        // **Ce n'est plus « passer et rien d'autre » depuis la task-12** : la 338.1.a rouvre le
        // Process of Play aux cartes que la 813.1.c.1 autorise, filtrées depuis la même offre.
        if (!$board->chainIsEmpty()) {
            return $this->seatOffer->reactionActions($offer);
        }

        // 347 / 308.1.a — un Showdown ouvert : le Focus peut jouer une Action ou passer. Même
        // ordre que dans `awaiting()`, et il doit le rester — deux lectures qui divergeraient
        // offriraient une action que l'attente ne réclame pas.
        if ($board->showdown() !== null) {
            return $this->seatOffer->showdownActions($offer);
        }

        return $this->seatOffer->legalActions($offer);
    }

    /**
     * **Pourquoi chaque carte de la main du spectateur n'est pas offerte** — demande de Raulnet
     * (2026-08-16, née de sa session 20 : « je ne peux pas jouer `Overzealous Fan` et rien ne me dit
     * pourquoi »).
     *
     * <a id="pourquoi-pas"></a>
     * ## Le front ne pouvait pas répondre, et il n'aurait pas dû essayer
     *
     * Il ne connaissait que `legalActions`, c'est-à-dire ce qui EST jouable ; une liste ne dit
     * jamais pourquoi quelque chose n'y figure pas — et depuis la sous-tranche 5.5 il n'a même plus
     * la liste (`#plus-de-legalactions`), ce qui fait de ce champ la réponse aux **deux** moitiés
     * de la question. Composer la réponse dans le navigateur demanderait d'y
     * relire le coût, l'artefact et la phase — la seconde implémentation des règles que
     * `docs/getdesign.md` §12.12 interdit. Le motif est donc servi par le moteur, dans un
     * vocabulaire fermé (`UnplayableReason`, `EffectCompilationRefusal`), et le client l'imprime
     * sans le traduire.
     *
     * <a id="deux-origines"></a>
     * ## Deux origines, et la seconde CONSOMME la première cascade au lieu de la refaire
     *
     * Les refus de carte (351, 340.1, 445, 355.8) viennent de l'offre elle-même, qui les constate
     * déjà (`RiftboundSeatOffer::of()` `#unplayable`). Le refus de **moment** ne s'applique qu'à ce
     * que l'offre a retenu, et il se lit dans `awaiting` — le champ que cette classe vient de
     * calculer, avec l'ordre de lecture qui décide aussi de l'offre (`#offered`). C'est ce qui garantit
     * qu'une carte ne peut pas être annoncée « injouable parce que la fenêtre de Reactions est
     * ouverte » alors que la liste, elle, l'offrait : les deux descendent du même verdict.
     *
     * **La Main Phase n'y figure pas, et ce n'est pas un oubli** : `forMainPhase()` offre *toutes*
     * les cartes que l'offre a retenues, donc en `discretionary` une carte jouable est toujours
     * dans la liste et n'a aucun moment à invoquer. Le `null` de `momentFor()` est cette
     * vacuité-là — pas un motif manquant.
     *
     * @param array{plays: list<RiftboundPlayableCard>, unplayable: list<UnplayableHandCard>} $offer
     * @param array<string, mixed>       $awaiting
     * @param list<array<string, mixed>> $offeredActions ce que `offeredActions()` `#offered` a
     *                                                   énuméré — la seule trace de l'offre qui
     *                                                   atteigne encore la réponse, depuis 5.5
     *
     * @return array<string, array{layer: string, reason: string, rule: string, detail: string|null}>
     */
    private function handBlocks(array $offer, array $awaiting, array $offeredActions, ?int $forSeat): array
    {
        $blocks = [];
        foreach ($offer['unplayable'] as $card) {
            $blocks[$card->instanceId] = $card->describe();
        }

        $offered = [];
        foreach ($offeredActions as $action) {
            if (is_string($action['instanceId'] ?? null)) {
                $offered[$action['instanceId']] = true;
            }
        }

        $kind = AwaitingKind::from((string) $awaiting['kind']);
        $awaited = ($awaiting['seat'] ?? null) === $forSeat;

        foreach ($offer['plays'] as $play) {
            $reason = isset($offered[$play->instanceId]) ? null : $this->momentFor($kind, $awaited, $play);
            if ($reason !== null) {
                $blocks[$play->instanceId] = UnplayableHandCard::because($play->instanceId, $reason)->describe();
            }
        }

        return $blocks;
    }

    /**
     * Ce que le **moment** refuse à une carte par ailleurs jouable — `null` quand il ne refuse rien.
     *
     * L'ordre est celui d'`awaiting()` `#ordre` parce que c'en est la lecture : le genre d'attente
     * a déjà tranché, on ne le retranche pas. Deux genres refusent selon la **carte** et non selon
     * le seul moment — la fenêtre de la 338.1 demande `[Reaction]`, celle de la 347 `[Action]` —
     * et c'est le seul endroit où la carte pèse.
     */
    private function momentFor(AwaitingKind $kind, bool $awaited, RiftboundPlayableCard $play): ?UnplayableReason
    {
        if (!$awaited) {
            // 303 — `none` ne dit pas « quelqu'un d'autre joue » mais « personne n'est attendu » :
            // une tâche du moteur, ou la partie finie. Les confondre enverrait le joueur attendre
            // son tour dans une partie terminée.
            return $kind === AwaitingKind::None
                ? UnplayableReason::NobodyIsAwaited
                : UnplayableReason::NotYourSeat;
        }

        return match ($kind) {
            AwaitingKind::Mulligan => UnplayableReason::AwaitingMulligan,
            // 423.1.a — on lui demande de DÉFAUSSER, donc rien de sa main ne se JOUE : la carte
            // qu'il désignera partira au Trash sans que son texte s'exécute (423.1).
            AwaitingKind::Choice => UnplayableReason::AwaitingChoice,
            AwaitingKind::Target => UnplayableReason::AwaitingTarget,
            AwaitingKind::Pay => UnplayableReason::AwaitingPayment,
            AwaitingKind::Reaction => $play->isReaction ? null : UnplayableReason::NotAReaction,
            AwaitingKind::Showdown => $play->isAction ? null : UnplayableReason::NotAnAction,
            default => null,
        };
    }

    /**
     * Reste-t-il un pas que `advance()` ferait tout seul ?
     *
     * **C'est la seule question de cette classe qui regarde la session et pas le plateau**, et elle
     * n'a pas le choix : « une tâche est en attente » se lit dans le plateau, mais « le siège
     * attendu répondra sans qu'on le lui demande » se lit dans `game_session_seats`. Une partie
     * humain contre humain à sa Main Phase n'a aucun pas à demander, la même partie contre une
     * machine en a un — même plateau, deux réponses.
     *
     * <a id="jamais-deux-listes"></a>
     * **Ce qui relève du PLATEAU est demandé à `RiftboundAdvanceSession` et jamais recopié**
     * ({@see RiftboundAdvanceSession::engineStepIsOutstanding()}), et c'est un correctif du
     * 2026-08-24 : cette méthode portait sa propre liste de sondes, et la copie a divergé deux
     * fois. La première (les deux pas de Chain) a été rattrapée en les écrivant ici à la main ; la
     * seconde a été trouvée **en partie réelle** — le pas `combat:close` de la 348.2 manquait, donc
     * ce champ valait `false` sur un Showdown que les deux sièges venaient de passer et l'écran
     * cessait de redemander, alors que `POST /advance` l'aurait fermé. Deux listes qui doivent dire
     * la même chose finissent par se contredire ; il n'y en a plus qu'une.
     *
     * Restent ici les deux questions que le plateau ne peut pas trancher, parce qu'elles se lisent
     * dans la session : la 117 d'un siège CPU, et le siège attendu qui répondra tout seul.
     */
    private function advanceable(GameSession $session, Boardgame $board, ?int $mulliganSeat): bool
    {
        if ($board->isGameOver()) {
            return false;
        }

        if ($mulliganSeat !== null) {
            return $this->answersItself($session, $mulliganSeat);
        }

        if ($this->steps->engineStepIsOutstanding($board)) {
            return true;
        }

        $awaited = $this->engine->awaitedSeat($board);
        if ($awaited === null) {
            return false;
        }

        // §45-46 — le Smart Pass : une fenêtre de Reactions (338.1) ou de Showdown (347) ouverte
        // sur un siège qui n'a aucune réponse légale est un pas du moteur et non une question. La
        // seconde est entrée avec la task-24 et cette ligne n'a PAS bougé — elle lit
        // `smartPasses()`, donc `projection.advance` a suivi sans qu'on y touche, ce qui est
        // exactement ce que `#jamais-deux-listes` existe pour obtenir. Il vaut pour un siège **humain**
        // (une machine passe déjà par sa politique, avec sa ligne de journal), mais l'écrire sans
        // condition de contrôleur est exact ici : un siège CPU rend déjà `true` par la ligne
        // suivante, et `RiftboundSeatOffer` `#hors-smart-pass` dit pourquoi la moitié « qui tient le
        // siège » n'appartient pas au plateau.
        return $this->answersItself($session, $awaited) || $this->seatOffer->smartPasses($board, $awaited);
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
     * <a id="plan-du-siege"></a>
     * **Et `plan` depuis la tranche 8** — `{slug, version}` quand ce siège suit le plan dérivé de
     * son deck, **clef absente** sinon (⚖️ n°1, Raulnet 2026-08-24). C'est le lecteur que
     * `.agent/plan-de-deck.md` réclame depuis la task-15 : le tiroir de journal rapproche cette
     * version de celle que la décision a consignée, et signale une dérive. Il **compare deux
     * chaînes servies** et n'en dérive aucune — voir `RiftboundSeatPlanView`, qui dit aussi
     * pourquoi la question posée est « que dérive le dépôt » et non « qui a décidé ».
     *
     * @param array<string, array{layer: string, reason: string, rule: string, detail: string|null}> $blocks
     *
     * @return array<string, mixed>
     */
    private function seat(GameSession $session, Boardgame $board, int $index, ?int $forSeat, array $blocks): array
    {
        $player = $board->player($index);
        $isSelf = $index === $forSeat;

        return [
            'index' => $index,
            'name' => $player->displayName,
            // Voir `#plan-du-siege` — un tableau vide, donc une clef qui n'existe pas.
            ...$this->plans->of($session->getSeat($index)),
            'points' => $player->points(),
            // 729.2 — « *XP is Public Information* », donc servi aux DEUX sièges et **toujours
            // présent** : `0` est un fait (le joueur n'en a pas gagné) et non une question qui ne
            // se pose pas. C'est la stance de `points`, et la 317.2.d ne fait tomber à l'Expiration
            // Step que l'Energy et le Power — l'XP est un compteur qui monte et ne redescend qu'en
            // étant dépensé (730.2).
            'xp' => $player->xp(),
            // 473.1 / les fenêtres du tour (task-177) — ce qui pèse sur ce joueur tant que ça dure
            // (`RiftboundSeatStateView` `#les-conditions`). Public, aux deux sièges, `[]` compris.
            'conditions' => $this->seatState->conditions($board, $index),
            // 108.6.e (task-177) — le Bannissement, décrit comme le Trash et pour les deux sièges.
            ...$this->seatState->banishment($board, $index),
            'handCount' => $player->hand->count(),
            'mainDeckCount' => $player->mainDeck->count(),
            'runeDeckCount' => $player->runeDeck->count(),
            // 359.3.d — servi depuis que quelque chose y met une carte : un sort qui résout va au
            // Trash de son propriétaire, et sans ce compte il disparaîtrait de toutes les vues.
            'trashCount' => $player->trash->count(),
            // **Et son contenu, depuis la task-11** — l'écran annoncé par le rétrécissement de la
            // task-04 existe : le tiroir de consultation du Trash (UX §67). La 108.2.d en fait de
            // l'information **publique**, donc il sort pour les DEUX sièges et non pour le seul
            // `$isSelf` : ce n'est pas un relâchement du masquage, c'est la règle — un joueur qui
            // ne pourrait pas compter les sorts déjà résolus en face jouerait à un autre jeu.
            //
            // L'ordre est celui de la zone, et il compte : la dernière entrée est la carte du
            // dessus, celle que la case du plateau montre déjà.
            'trash' => $this->hands->describe($player->trash->cards()),
            'hasMulliganed' => $board->hasMulliganed($index),
            // Jamais l'ordre d'un deck, jamais la main d'en face. Les raisons suivent la main et
            // ne peuvent donc pas fuir : elles sont attachées aux cartes décrites, et rien ne
            // décrit celles d'en face (108.7, 128).
            'hand' => $isSelf ? $this->annotate($this->hands->describe($player->hand->cards()), $blocks) : null,
            // <a id="legend-decrite"></a>
            // **107.4 — une carte DÉCRITE depuis la task-32, là où elle était un identifiant de
            // corpus nu.** L'asymétrie que ce champ portait — « seul le Chosen Champion se joue
            // depuis sa zone » (108.3.d) — reste vraie de *jouer* et a cessé de l'être de *faire* :
            // la 107.4 met la Legend Zone sur le **Board**, la 107.4.c fait du Champion Legend un
            // Game Object, et la 380 y vise ses capacités activées comme celles d'un permanent de
            // la Base. La task-29 (tranche 2) a ouvert cette porte côté moteur
            // (`RiftboundActivations` `#deux-zones`) ; la projection la laissait fermée côté écran.
            //
            // **Ce que ça coûtait est plus grave qu'un retard** : un identifiant de corpus n'a pas
            // d'`instanceId`, donc `cards.js face()` ne pose aucun `data-instance-id` sur ce nœud
            // et **aucun geste ne peut s'y accrocher**. Un Legend n'arrivant jamais par une main
            // (107.4.d), ses capacités seraient restées inatteignables **pour toujours** — le
            // défaut exact que la task-29 avait trouvé côté offre, à l'autre bout de la même
            // chaîne. C'est aussi, mesuré, la SEULE activation qu'une partie réelle atteigne
            // aujourd'hui : les huit cartes qu'`exhaust:self` a ouvertes sont deux Legends et deux
            // Gear, et les Gear ne sont pas encore jouables (351.1).
            //
            // Le précédent est celui du champion, mot pour mot (5.1.4 de la task-19) : « l'écran a
            // besoin de ce qu'il a pour n'importe quelle carte **jouable** » y devient « pour
            // n'importe quelle carte qui **porte un geste** ». `board.js single()` lisait déjà les
            // deux formes sans rien en déduire, donc la richesse arrive sans une ligne de JS.
            'legend' => $this->hands->describe($player->legendZone->cards())[0] ?? null,
            // 108.3.e — une carte DÉCRITE et pour les deux sièges : voir `#champion`.
            'champion' => $this->champion($player, $isSelf, $blocks),
            // Rule 417 — un compte par domaine, pas une zone : voir `Boardgame::$recycledRunes`.
            // Ils valent 0 tant qu'aucun effet ne recycle, et ils le valent honnêtement.
            'recycledRunes' => $this->recycled($board, $player, $index),
            // La Base séparée, et les runes flottantes à côté d'elle — la séparation demande de
            // savoir ce qu'est une rune, donc elle vit dans un service du plugin et jamais dans
            // le navigateur, qui en ferait une seconde définition de la carte.
            ...$this->base->of($board, $index),
            'energy' => $player->energy(),
            // 163.2.b / 166.3 — les colonnes du Power, dont **`universal`** depuis le schéma 1.47 :
            // « *Universal Power … may be spent as Power of any Domain* ». Servie sous SON nom et
            // jamais répartie sur un domaine — le navigateur imprime ce qu'on lui sert, et une
            // Energy universelle rangée en « fury » affirmerait une couleur que le pool n'a pas.
            // Ce n'est PAS la clef `power` d'un `pay.detail`, qui est le reste-à-PAYER et dont le
            // vocabulaire fermé est celui des domaines (`.agent/routing.md`) : ici on décrit ce
            // qu'on TIENT. **Aucun pixel ne la rend** (`src/Plugin/Riftbound/.agent/plateau.md#rangee-runes`).
            'powerPool' => $player->powerPool(),
            // 377.2.b / 166.3 — les POCHES FLÉCHÉES du pool, aux DEUX sièges : un Rune Pool est de
            // l'Information Publique, donc ce qu'il porte et ce que la carte en borne le sont
            // aussi. La borne voyage en **identifiants** et jamais en phrase — `{action,
            // cardTypes}` ou `{window}` —, la stance de tout ce payload : le client IMPRIME
            // l'identifiant, il ne le traduit pas. Clef TOUJOURS présente, `[]` compris : « ce
            // siège n'a aucune poche » est une réponse. **Aucun pixel ne les rend**
            // (`src/Plugin/Riftbound/.agent/plateau.md#rangee-runes`).
            'pockets' => array_map(
                static fn (RunePocket $pocket): array => [
                    'purpose' => $pocket->purpose->jsonSerialize(),
                    'energy' => $pocket->energy(),
                    // `RunePocket` `#une-seule-place` — par clef de POOL, `universal` compris : une
                    // poche fléchée peut porter un Power universel (`Daughter of the Void` en
                    // produit un « *only to play spells* »), et la servir sans lui ferait lire une
                    // poche vide là où le paiement en tirera quelque chose.
                    'power' => $pocket->powerByPoolKey(),
                ],
                $player->pockets(),
            ),
        ];
    }

    /**
     * Rule 417 — les runes recyclées, **un compte par domaine**.
     *
     * Les domaines montrés sont ceux du **Champion Legend** : 103.2.b.2 en fait l'identité de
     * domaine du deck, et 103.4.a.1 y soumet chaque carte du Rune Deck. C'est donc la seule
     * source correcte, et elle est PUBLIQUE — la légende est sur le plateau, face visible —
     * là où lire les domaines du Rune Deck reviendrait à en lire le contenu, qui est de
     * l'information secrète (108.5.d). Un deck en porte le plus souvent deux, jamais zéro.
     *
     * Les colonnes sont donc servies même à zéro : ce que le joueur lit, c'est « rien n'est
     * encore reparti dans ce domaine-ci », pas une absence de compteur.
     *
     * Un domaine compté hors de l'identité est ajouté à la suite plutôt que caché. Il ne
     * devrait pas exister (103.4.a.1), et c'est précisément pour ça qu'il doit se voir si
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
     * Chaque carte de la main gagne son `unplayable` — `null` quand le moteur l'offre.
     *
     * **Le champ est TOUJOURS présent**, et jamais posé seulement sur les cartes bloquées : une
     * clef absente et une clef nulle se lisent pareil dans un navigateur distrait, alors que
     * `unplayable: null` affirme « celle-ci, je l'offre ». C'est la même stance que `showdown` sur
     * `state` (`#null-etait-un-aveu`) — un aveu vaut mieux qu'un silence.
     *
     * @param list<array<string, mixed>>                                                             $hand
     * @param array<string, array{layer: string, reason: string, rule: string, detail: string|null}> $blocks
     *
     * @return list<array<string, mixed>>
     */
    private function annotate(array $hand, array $blocks): array
    {
        foreach ($hand as $position => $card) {
            $hand[$position]['unplayable'] = $blocks[(string) $card['instanceId']] ?? null;
        }

        return $hand;
    }

    /**
     * <a id="champion"></a>
     * **108.3 — le Chosen Champion, décrit comme une carte de la main** (⚖️ Raulnet, 2026-08-19,
     * sous-tranche 5.1.4 de la task-19).
     *
     * Il servait un identifiant de corpus nu, ce qui suffisait tant que personne ne pouvait le
     * jouer. La 420.1.a en fait une seconde zone d'origine du Process of Play, donc l'écran a
     * besoin de ce qu'il a pour n'importe quelle carte jouable — l'**instance** que l'action
     * nommera, le nom, l'illustration, le coût, les types. C'est `RiftboundHandView::describe()`
     * qui les donne, sans seconde description : la vue décrit n'importe quelle `CardInstance` (le
     * Trash passe déjà par elle) et son nom est plus étroit que ce qu'elle fait.
     *
     * **Servi pour les DEUX sièges** — la 108.3.e en fait de l'information publique — et `null`
     * quand la zone est vide, ce qui est le cas après que le champion a été joué.
     *
     * <a id="champion-unplayable"></a>
     * **`unplayable` est posé pour le spectateur et sa clef est ABSENTE pour l'autre**, et
     * l'absence n'est pas un détail : sur la main, `null` veut dire « le moteur l'offre »
     * (`annotate()`), donc servir `unplayable: null` sur le champion d'en face **affirmerait**
     * qu'on peut le jouer, alors que la question n'a pas été posée — les verdicts sont calculés
     * pour le seul siège qui regarde (`$blocks`). Trois formes, trois sens : clef absente = « pas
     * ta question », `null` = « offert », objet = « refusé, et voici pourquoi ».
     *
     * Le champion du spectateur sort du **même passage** que sa main, `verdicts()` balayant les
     * deux zones (`RiftboundPlayableCards` `#deux-origines`) : c'est le contrat `#verdicts`, compter
     * « pourquoi » là où l'on décide « quoi ».
     *
     * @param array<string, array{layer: string, reason: string, rule: string, detail: string|null}> $blocks
     *
     * @return array<string, mixed>|null
     */
    private function champion(Player $player, bool $isSelf, array $blocks): ?array
    {
        $card = $this->hands->describe($player->championZone->cards())[0] ?? null;

        if ($card === null) {
            return null;
        }

        return $isSelf ? $this->annotate([$card], $blocks)[0] : $card;
    }
}
