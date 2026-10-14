<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * Ce qu'un siège a sous la main : sa Base, les cartes qu'il peut payer, et la liste d'actions que
 * l'état de la Chain en tire.
 *
 * **Elle existe parce que la réponse a désormais deux moitiés et trois lecteurs.** Le plateau
 * (430.2, 164.2) et la main (353) répondent chacun d'une partie de la 316.5.a, et la projection,
 * le chemin humain et le journal veulent tous les trois exactement le même couple. `RiftboundBaseView`
 * portait déjà cet argument pour la Base seule ; l'étendre était plus juste que de laisser chaque
 * appelant assembler les deux à sa façon — deux assemblages divergent sur la question qu'un joueur
 * remarque, une carte cliquable et refusée.
 *
 * Elle n'ajoute **aucune règle** : elle appelle les deux vues et l'énumérateur, dans cet ordre,
 * une fois.
 *
 * <a id="hors-phase"></a>
 * ## Pourquoi elle ne s'appelle plus `RiftboundMainPhaseView`
 *
 * Le nom était devenu faux, et il l'était déjà à moitié : **`of()` n'a jamais consulté la phase**.
 * Elle lit une Base et une main, c'est-à-dire ce qu'un siège tient, ce qui ne dépend d'aucun moment
 * du tour. Seule la traduction en actions en dépend, et c'est exactement la ligne que cette classe
 * trace désormais :
 *
 * | Méthode | Quand | Règle |
 * |---|---|---|
 * | `of()` | toujours — l'offre est un fait, pas un moment | 316.5.a, 353 |
 * | `legalActions()` / `assertLegal()` | Neutral Open, la Main Phase du joueur actif | 411.1, 316.5.b |
 * | `reactionActions()` / `assertLegalReaction()` | Closed State, la fenêtre de la 359.3.c | 338.1, 813.1.c.1 |
 * | `paymentActions()` / `assertLegalPayment()` | Closed State, un item Pending qui attend son coût | 445, 445.2.c, 445.2.a, 383.3.a |
 *
 * C'est **la vue de paiement indépendante de la phase** que `.agent/roadmap.md` nommait comme le
 * seul obstacle à l'offre de Reaction : il ne manquait pas une règle, il manquait de séparer ces
 * deux lignes. Le second couple filtre le premier au lieu d'énumérer de son côté, ce qui rend
 * structurellement impossible qu'une carte soit payable en Main Phase et pas dans la fenêtre pour
 * une raison autre que `[Reaction]`.
 *
 * <a id="douze-methodes"></a>
 * ## Douze méthodes publiques, au-delà des dix de `.agent/conventions.md`
 *
 * C'est écrit plutôt que découpé, et le motif est celui du seuil lui-même : il signale d'ordinaire
 * une classe qui **accumule des responsabilités**, or celle-ci n'en a qu'une et le compte suit
 * mécaniquement le nombre de **moments** où une règle demande quelque chose à un siège. Chaque
 * moment vaut un couple `…Actions()` / `assertLegal…()`, parce que ce sont les deux faces d'une
 * même liste — la table ci-dessus les recense. La sous-tranche 5.1.5 n'en a **pas** ajouté : la
 * reprise (445.2.a) est une réponse de plus à l'attente `pay`, donc une ligne de plus dans une liste
 * qui existait, et pas un moment de plus.
 *
 * **Découper par moment serait exactement ce que cette classe existe pour empêcher.** Son argument
 * est qu'une seule liste soit énumérée, servie et contrôlée ; quatre classes en produiraient quatre,
 * et la divergence se lirait à l'écran sous la forme d'une carte cliquable et refusée.
 */
final readonly class RiftboundSeatOffer
{
    public function __construct(
        private RiftboundBaseView $baseView,
        private RiftboundPlayableCards $playables,
        private RiftboundTurnActions $actions,
        private RiftboundMoveView $moves,
        private RiftboundActivations $activations,
        private RiftboundOptionalBaseCost $optionalCosts,
        // 422 / 811.1.b — la NEUVIÈME clef, et la seule dont la question soit « que puis-je poser
        // SANS le jouer ? » ({@see RiftboundHideView}). En QUEUE du constructeur pour la raison qui
        // y range déjà les autres : c'est l'ordre d'arrivée, et rien ici ne se lit par position.
        private RiftboundHideView $hides,
    ) {
    }

    /**
     * Les **trois** moitiés de la 316.5.a, depuis la task-06 : le plateau (430.2, 164.2), la main
     * (353) et les Locations (144).
     *
     * `moves` est la seule des trois qui dépende du **moment** du tour, et c'est
     * `RiftboundMoveView` qui le porte plutôt que cette classe : la 144.1 restreint le Standard
     * Move à une Main Phase en Neutral Open, là où « ce qu'un siège tient » n'a jamais dépendu de
     * la phase (`#hors-phase`). Hors de ce moment, la liste est vide — donc `of()` reste un fait,
     * et c'est un fait vide.
     *
     * <a id="unplayable"></a>
     * **`unplayable` est la quatrième clef, et elle ne coûte pas un passage de plus** : elle sort du
     * même appel que `plays` (`RiftboundPlayableCards::verdicts()` `#verdicts`), qui constatait déjà
     * ces refus et les jetait. Aucune des méthodes ci-dessous ne la lit — offrir n'est pas expliquer,
     * et une action ouverte parce qu'une carte est écartée serait une contradiction. Son seul
     * lecteur est la projection, qui la sert au siège qui regarde.
     *
     * <a id="pending"></a>
     * **`pending` est la cinquième clef, et c'est ce qu'un siège DOIT** (337.1) plutôt que ce qu'il
     * peut. Elle porte l'item Pending dont il est le contrôleur — la carte qu'il est en train de
     * jouer — et `null` partout ailleurs, ce qui couvre trois situations d'un coup : la Chain est
     * vide, l'item est celui d'en face (312.1.b ne lui donne aucune parole), ou c'est une capacité
     * déclenchée, qui n'a aucun acte de jeu à défaire (383.3).
     *
     * **Elle est calculée ICI et pas chez les appelants**, pour la raison qui a fait naître cette
     * classe : trois lecteurs partagent `paymentActions()` (la projection, le journal,
     * l'appartenance), et trois calculs séparés finiraient par diverger sur exactement la question
     * qu'un joueur remarque — une reprise offerte à l'écran et refusée par le serveur.
     *
     * @return array{base: array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}, plays: list<RiftboundPlayableCard>, unplayable: list<UnplayableHandCard>, moves: list<array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>}>, activations: list<RiftboundActivation>, restricted: list<RiftboundActivation>, restrictedMoves: list<string>, pending: ChainItem|null, optionalCost: PendingOptionalCost|null, hides: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>, simultaneousMoves: list<array{instanceIds: list<string>, destination: string}>}
     */
    public function of(Boardgame $board, int $seatIndex): array
    {
        $base = $this->undoableMarked($board, $seatIndex, $this->baseView->of($board, $seatIndex));
        $verdicts = $this->playables->verdicts($board, $seatIndex, $base);
        // 377/381 — les deux listes d'activation sortent d'un SEUL balayage
        // (`RiftboundActivations::onBoard()`), pour la raison qui a fait naître cette classe : deux
        // appels résoudraient deux fois le même paiement par capacité.
        $activations = $this->activations->onBoard($board, $seatIndex, $base);
        $moves = $this->moves->of($board, $seatIndex);

        return [
            'base' => $base,
            'plays' => $verdicts['plays'],
            'unplayable' => $verdicts['unplayable'],
            'moves' => $moves,
            // La SIXIÈME clef, et le second geste de ce fait unique à porter un coût : les
            // capacités du Board que ce siège peut déclarer.
            'activations' => $activations['offered'],
            // 377.2.b — la SEPTIÈME clef, et la seule qui porte ce que l'offre a **écarté** plutôt
            // que retenu : les activations dont la condition d'usage est le seul obstacle
            // (`RiftboundActivations` `#restriction`). Elle ne nourrit ni `POST /action` ni le
            // journal — un geste refusé n'est pas une alternative — mais le verdict grisé que
            // `gestures` sert, seul endroit où un joueur peut lire pourquoi son `[Empower]` a
            // disparu.
            'restricted' => $activations['restricted'],
            // 144 (task-177) — les unités dont la restriction est le seul obstacle au Move : même
            // statut que `restricted`, un verdict grisé et jamais une alternative
            // (`StandardMove` `#grisee-par-sa-restriction`).
            'restrictedMoves' => $this->moves->restricted($board, $seatIndex),
            'pending' => $this->pendingOf($board, $seatIndex),
            // 383.3.a — la HUITIÈME clef, et la seule qui décrive une **question ouverte** plutôt
            // que ce qu'un siège tient : le « you may » d'une capacité déclenchée attend son
            // contrôleur. `null` partout ailleurs, ce qui couvre l'immense majorité des plateaux.
            //
            // Elle est lue ici et non dans `paymentActions()` pour la raison qui a fait naître
            // cette classe : une seule énumération, servie à la projection, au chemin humain et au
            // journal ({@see RiftboundOptionalBaseCost} `#un-seul-lecteur`).
            'optionalCost' => $this->optionalCosts->pendingOn($board, $seatIndex),
            // 422 — la NEUVIÈME clef : les cartes `[Hidden]` que ce siège peut poser face cachée, et
            // à quel Battlefield. Vide hors de son tour, en Closed State, sans lieu libre contrôlé
            // ou sans pool qui couvre — une offre doit être vraie
            // ({@see RiftboundHideView} `#une-offre-doit-etre-vraie`).
            'hides' => $this->hides->of($board, $seatIndex),
            // 144.3 (task-232) — la DIXIÈME clef : les Moves SIMULTANÉS, un par destination (`StandardMove`
            // `#le-move-simultane`). Elle ne nourrit que `POST /action` et le journal : ni `gestures` ni l'écran
            // (`plateau.md`, l'écran ne sait pas encore sélectionner plusieurs unités).
            'simultaneousMoves' => $this->moves->simultaneous($board, $seatIndex, $moves),
        ];
    }

    /**
     * <a id="annulation-offerte"></a>
     * ## `undoable` — l'annulation d'un `[Add]` n'est offerte que si elle est encore possible
     *
     * Un `add:ready:` (redresser une carte épuisée) et un `add:takeback:` (reprendre une rune
     * recyclée) sont **refusés dès que ce qu'ils ont produit a servi** — `AddAbilities` `#undo`,
     * la garde que le ⚖️ de la sous-tranche 5.1.5 a posée (« *reviennent les runes dont le produit
     * est ENCORE dans le pool* »). L'offre, elle, les listait pour **toute** carte épuisée et
     * **toute** rune flottante, donc un joueur qui avait posé une carte avec cette Energy lisait un
     * `422` en cliquant, et le journal consignait comme « décliné » un geste que rien n'autorisait.
     *
     * C'est ce que `#plus-de-legalactions` interdit d'un mot : « *`POST /action` vérifie
     * l'appartenance à l'offre* » suppose que l'offre soit **vraie**.
     *
     * **La garde est la MÊME fonction et jamais une seconde lecture du pool** —
     * `AddAbility::stillInPool()` `#encore-la`, que `AddAbilities::takeBackResources()` pose avant
     * de dépenser et que `RiftboundPaymentAction::poolHolds()` pose avant d'appeler. Trois
     * lecteurs, une définition (`RiftboundSessionProjection` `#jamais-deux-listes`).
     *
     * **La marque est posée ICI et non dans `RiftboundBaseView`**, qui est l'autre endroit ayant le
     * plateau sous la main : `of()` de cette vue-là est **recopiée dans la projection**, donc la
     * clef serait servie au navigateur — un second champ disant ce que `gestures` dit déjà
     * (`RiftboundSeatGestures` `#pourquoi`), c'est-à-dire la seconde vérité que ce dossier refuse.
     * Le prix est qu'un `$base` construit ailleurs ne la porte pas ; `RiftboundTurnActions`
     * `#undoable-requis` **lève** plutôt que de deviner.
     *
     * **`assertLegal` n'est PAS touché** : le refus 430.1 reste pour qui contourne la liste, avec
     * son code (`RefusalCode::AddedResourcesSpent`). Une offre plus juste ne remplace pas une garde
     * d'exécution — elle lui évite d'être la seule à parler.
     *
     * @param array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function undoableMarked(Boardgame $board, int $seatIndex, array $base): array
    {
        $player = $board->player($seatIndex);

        foreach ($base['adds'] as $position => $card) {
            // Une carte PRÊTE n'a rien à défaire — c'est un `add:exhaust:` qu'elle offre, jamais
            // un `add:ready:`. La marque est posée quand même, à `false`, parce que la lire ne doit
            // pas dépendre de savoir laquelle des deux branches l'énumérateur prendra.
            $adds = AddAbility::fromDescription(
                is_array($card['adds'] ?? null) ? $card['adds'] : null,
            );

            $base['adds'][$position]['undoable'] = $adds !== null && $adds->stillInPool($player);
        }

        foreach ($base['floating'] as $position => $rune) {
            // 164.2.b.1 — le Power d'une rune recyclée est celui de son DOMAINE, que seul le corpus
            // dit. Un domaine inconnu ne peut pas être repris (`AddAbilities::takeBack()` refuse et
            // en inventer un rendrait du Power d'une couleur que la carte n'a pas), donc l'offre
            // s'aligne sur ce refus plutôt que de le laisser arriver au clic.
            $domain = $this->baseView->domainOf($rune);

            $base['floating'][$position]['undoable'] = $domain !== null
                && AddAbility::recycledRunePower($domain)->stillInPool($player);
        }

        return $base;
    }

    /**
     * 337.1 — l'item que CE siège doit finir de jouer, et qui est une **carte**. Voir `#pending`.
     */
    private function pendingOf(Boardgame $board, int $seatIndex): ?ChainItem
    {
        $pending = $board->chain()->oldestPending();

        if ($pending === null || $pending->controllerIndex !== $seatIndex) {
            return null;
        }

        // <a id="pending-activation"></a>
        // **La borne est `awaitsItsController()` et non plus le `kind`** (task-29) : depuis la
        // 402.1 une capacité peut avoir été DÉCLARÉE par ce siège, et elle lui doit alors les
        // mêmes étapes qu'une carte — payer (405) ou renoncer (405.2 → 358.5). Lire le `kind`
        // ici lui retirerait sa porte de paiement au motif que c'est une capacité, c'est-à-dire
        // au motif exact qui la lui donne. Une DÉCLENCHÉE reste dehors, et pour la raison
        // inchangée : le moteur la finalise seul (383.3), personne n'a rien à lui répondre.
        return $pending->awaitsItsController() ? $pending : null;
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>, simultaneousMoves?: list<array{instanceIds: list<string>, destination: string}>} $offer
     *
     * @return list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, destination?: string, instanceIds?: list<string>}>
     */
    public function legalActions(array $offer): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        /** @var list<array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>}> $moves */
        $moves = $offer['moves'] ?? [];
        /** @var list<RiftboundActivation> $activations */
        $activations = $offer['activations'] ?? [];
        /** @var list<array{instanceId: string, cardId: string, battlefieldIndex: int}> $hides */
        $hides = $offer['hides'] ?? [];
        /** @var list<array{instanceIds: list<string>, destination: string}> $simultaneous */
        $simultaneous = $offer['simultaneousMoves'] ?? [];

        return $this->actions->forMainPhase($base, $offer['plays'], $moves, $activations, $hides, $simultaneous);
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>, simultaneousMoves?: list<array{instanceIds: list<string>, destination: string}>} $offer
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegal(string $actionId, array $offer): void
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        /** @var list<array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>}> $moves */
        $moves = $offer['moves'] ?? [];
        /** @var list<RiftboundActivation> $activations */
        $activations = $offer['activations'] ?? [];
        /** @var list<array{instanceId: string, cardId: string, battlefieldIndex: int}> $hides */
        $hides = $offer['hides'] ?? [];
        /** @var list<array{instanceIds: list<string>, destination: string}> $simultaneous */
        $simultaneous = $offer['simultaneousMoves'] ?? [];

        $this->actions->assertLegal($actionId, $base, $offer['plays'], $moves, $activations, $hides, $simultaneous);
    }

    /**
     * **813.1.c.1 / 309.1.a — ce que ce siège peut jouer alors que la Chain existe.**
     *
     * <a id="filtre"></a>
     * Un **filtre** de `of()` et surtout pas une seconde énumération : la 813.3 dit que `[Reaction]`
     * « *does not alter the function of any instruction… It is **only** Permission* », donc être
     * jouable dans la fenêtre, c'est être jouable **et** porter le mot-clef. Rien de plus n'entre,
     * rien d'autre ne sort — le coût se paie de la même façon (357, 445), depuis les mêmes sources
     * (164.2), et une carte que la Main Phase refuserait n'a aucun chemin pour arriver ici.
     *
     * La 813.3.a le confirme depuis l'autre bout pour ce qui n'est pas offert : « *Playing **Units**
     * with Reaction still has the inherent restrictions of playing Units without Reaction* ».
     *
     * <a id="ambush"></a>
     * **C'est un filtre qui RESTREINT parfois, depuis la task-28 (tranche 2).** Une unité `[Ambush]`
     * n'a `[Reaction]` que « *as long as I'm being played to a battlefield where you control Units* »
     * (822.1.b), donc elle entre dans la fenêtre avec **moins** de Locations qu'en Main Phase. Le
     * choix vit sur la carte offerte (`RiftboundPlayableCard::forReactionWindow()` `#ambush`) et non
     * ici, pour la raison qui a fait naître cette classe : trois lecteurs partagent cette liste, et
     * un quatrième qui la recalculerait divergerait sur exactement le clic qu'un joueur remarque.
     *
     * **Ce n'est toujours pas une seconde énumération** : `forReactionWindow()` rend la **même**
     * carte ou une copie dont les Locations sont un sous-ensemble des siennes, jamais une carte que
     * la Main Phase n'offrirait pas.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @return list<RiftboundPlayableCard>
     */
    public function reactions(array $offer): array
    {
        return array_values(array_filter(array_map(
            static fn (RiftboundPlayableCard $play): ?RiftboundPlayableCard => $play->forReactionWindow(),
            $offer['plays'],
        )));
    }

    /**
     * **308.1.a — ce que ce siège peut jouer pendant un Showdown.**
     *
     * <a id="filtre-showdown"></a>
     * Un **filtre** de `of()` comme `reactions()`, et pour la même raison : la 813.3 fait
     * d'`[Action]` et de `[Reaction]` des permissions pures, donc être jouable dans un Showdown,
     * c'est être jouable **et** porter l'un des deux. Le filtre est plus large que celui d'un état
     * Closed, ce qui est exactement ce que la 813.1 décrit — une Reaction est une Action qui peut
     * en plus jouer sur la Chain.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     *
     * @return list<RiftboundPlayableCard>
     */
    public function showdownPlays(array $offer): array
    {
        return array_values(array_filter(
            $offer['plays'],
            static fn (RiftboundPlayableCard $play): bool => $play->isAction,
        ));
    }

    /**
     * **347.1 / 806.1.c.2 — les CAPACITÉS que ce siège peut activer pendant un Showdown.**
     *
     * <a id="pas-un-second-filtre"></a>
     * ## Ce n'est pas le pendant de `showdownPlays()`, et c'est ce qu'il faut lire une fois
     *
     * `showdownPlays()` **filtre** une liste que le plateau ne borne pas : une carte de la main est
     * offerte à tout moment, donc la fenêtre décide seule de ce qui en sort. Une capacité, elle,
     * est déjà bornée par la 380 et par son moment — `RiftboundActivations::of()` a résolu la
     * permission exigée avant de rendre sa liste (`#un-seul-enumerateur`) —, donc il n'y a **rien à
     * refiltrer** ici : ce qui arrive dans cette clef est ce que la 347.1 autorise.
     *
     * La méthode existe quand même, et pour la raison qui a fait naître cette classe : trois
     * lecteurs partagent cette liste (l'offre, la validation, le journal), et l'un d'eux qui
     * lirait `$offer['activations']` en direct cesserait de suivre le jour où une quatrième
     * fenêtre s'ouvrirait.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     *
     * @return list<RiftboundActivation>
     */
    public function showdownActivations(array $offer): array
    {
        return $offer['activations'] ?? [];
    }

    /**
     * **338.1.a / 813.1.c.2 — les CAPACITÉS que ce siège peut activer alors que la Chain existe.**
     *
     * Même stance que `showdownActivations()` `#pas-un-second-filtre` : la liste arrive déjà bornée
     * par le moment, et cette méthode est le nom sous lequel les trois lecteurs la demandent.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     *
     * @return list<RiftboundActivation>
     */
    public function reactionActivations(array $offer): array
    {
        return $offer['activations'] ?? [];
    }

    /**
     * **347 / 308.1.a** — les deux gestes du Showdown : jouer une Action, ou passer le Focus.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     *
     * @return non-empty-list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, abilityIndex?: int}>
     */
    public function showdownActions(array $offer): array
    {
        return $this->actions->forShowdown(
            $this->showdownPlays($offer),
            $this->showdownActivations($offer),
            $this->boardBase($offer),
        );
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegalInShowdown(string $actionId, array $offer): void
    {
        $this->actions->assertLegalInShowdown(
            $actionId,
            $this->showdownPlays($offer),
            $this->showdownActivations($offer),
            $this->boardBase($offer),
        );
    }

    /**
     * 164.2 / 430.3 — le plateau dont les `[Add]` sont offerts au Focus d'un Showdown et à la Priority
     * d'une fenêtre de Reactions (`RiftboundTurnActions` `#les-taps-du-showdown`).
     *
     * @param array{base: array<string, mixed>} $offer
     *
     * @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function boardBase(array $offer): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $base;
    }

    /**
     * **338.1** — les deux gestes de l'étape Execute : jouer une Reaction, ou passer Priority.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, activations?: list<RiftboundActivation>} $offer
     *
     * @return non-empty-list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, abilityIndex?: int}>
     */
    public function reactionActions(array $offer): array
    {
        return $this->actions->forReactionWindow(
            $this->reactions($offer),
            $this->reactionActivations($offer),
            $this->boardBase($offer),
        );
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, activations?: list<RiftboundActivation>} $offer
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegalReaction(string $actionId, array $offer): void
    {
        $this->actions->assertLegalInReactionWindow(
            $actionId,
            $this->reactions($offer),
            $this->reactionActivations($offer),
            $this->boardBase($offer),
        );
    }

    /**
     * **445 / 445.2.c** — la seule réponse qu'un item **Pending** laisse à son contrôleur : **taper
     * ses runes**.
     *
     * <a id="deux-reponses"></a>
     * ## Un seul écrivain, parce qu'ils sont trois à lire
     *
     * La projection (ce que l'écran reçoit), le journal (`alternatives`, ce parmi quoi le siège a
     * choisi) et l'exécution (l'appartenance qu'`assertLegalPayment()` contrôle) doivent voir la
     * **même** liste — deux énumérations divergeraient sur la question qu'un joueur remarque, une
     * carte cliquable et refusée. C'est l'argument qui a fait naître cette classe pour la Main
     * Phase, appliqué tel quel à l'attente que la sous-tranche 5.1.2 a ouverte.
     *
     * <a id="plus-de-rangs"></a>
     * **Elle assemblait DEUX listes jusqu'à la sous-tranche 5.1.3**, et la seconde est partie avec
     * `RiftboundPaymentActions` : les rangs `pay:{n}` étaient des combinaisons de runes que le
     * serveur énumérait pour que le navigateur en rejoue une, c'est-à-dire un choix pré-fait — ce
     * que le ⚖️ de 5.1 refuse (« *rien n'est énuméré, rien n'est choisi pour lui* »). Ce que
     * l'attente sert à la place est **ce qui reste à payer** (`awaiting.detail`,
     * `RiftboundPlayCardAction` `#reste-a-payer`), qui ne nomme aucune rune et laisse la 357.2
     * grandir à côté. Les trois lecteurs n'ont pas bougé d'une ligne.
     *
     * <a id="deux-reponses-515"></a>
     * **Elle en offre DEUX depuis la sous-tranche 5.1.5**, et la seconde est la sortie que la 445.2
     * réservait : « *may* » veut dire qu'on peut refuser, et la 445.2.a fait de ce refus une
     * **reprise** de l'acte de jouer (358.5). `unplay:{instance}` la porte, sur l'item de `#pending`
     * et sur lui seul.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, pending?: ChainItem|null, optionalCost?: PendingOptionalCost|null} $offer
     *
     * @return list<array<string, mixed>>
     */
    public function paymentActions(array $offer): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $this->actions->forPayment(
            $base,
            $offer['pending'] ?? null,
            $offer['optionalCost'] ?? null,
        );
    }

    /**
     * Vérifie qu'un identifiant figure dans l'énumération ci-dessus — **appartenance, pas
     * revalidation**, même stance qu'`assertLegal()`.
     *
     * Le refus cite la **445** parce que c'est l'attente qui refuse : la carte que le siège
     * essaierait de jouer par-dessus peut être parfaitement payable, elle n'a simplement rien à
     * faire ici (331.1.a). `AddAbilities` revérifie derrière pour un tap — mais il vérifie autre
     * chose : que la rune est bien dans l'état où le geste la prend (416.1, 417.1.b).
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, pending?: ChainItem|null, optionalCost?: PendingOptionalCost|null} $offer
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegalPayment(string $actionId, array $offer): void
    {
        foreach ($this->paymentActions($offer) as $action) {
            if ($action['id'] === $actionId) {
                return;
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not one of the ways this cost can be paid.', $actionId),
            (string) AwaitingKind::Pay->rule(),
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * **Le Smart Pass** (UX §45-46, arbitrage Raulnet du 2026-08-14) — la fenêtre s'ouvre-t-elle sur
     * *rien* pour ce siège ?
     *
     * <a id="smart-pass"></a>
     * ## Des alternatives vides ne sont pas une décision
     *
     * Quand la 359.3.c ouvre l'étape Execute pour un siège dont **aucune** carte ne porte
     * `[Reaction]` payable, la seule chose que la 338.1 lui laisse est la 338.1.b : passer. Lui
     * poser la question serait lui demander de choisir dans un ensemble à un élément — exactement ce
     * que ce dépôt refuse déjà ailleurs (`PlayCard` `#un-pas` pour la 445 à solution unique,
     * `RiftboundPlayableCard::location()` pour la 355.2). Le moteur passe donc **pour** lui : c'est
     * un pas avec son snapshot, sans ligne de `session_decisions`, au même titre qu'une tâche
     * imposée (`.agent/database.md` — « une tâche imposée par les règles n'y figure pas »).
     *
     * <a id="deux-fenetres"></a>
     * ## DEUX fenêtres depuis la task-24 (2026-08-25), et la seconde ne pouvait pas naître avant
     *
     * La 347 en ouvre une autre, au siège qui tient le **Focus** : jouer une carte à permission
     * (347.1) ou passer (347.2). Elle est entrée ici le jour où le corpus a livré une réponse à y
     * jouer — `Cleave` (ogn-004-298), la première carte exécutable à porter `[Action]` seul (806.1,
     * task-23 tranche 4). C'est l'ordre exact que la task-12 avait protégé pour la 338.1 : sans
     * réponse existante, un Smart Pass aurait fait disparaître la fenêtre **entière**, et le jour où
     * une `[Action]` serait entrée un joueur l'aurait vue apparaître sans comprendre.
     *
     * **Ce qui la déclenche est `showdown() !== null` et rien de plus** (⚖️ n°1 de la task-24,
     * tranché par Raulnet — option A) : un Combat Showdown est dans la fenêtre au même titre qu'un
     * Showdown sans Step, parce que la 343.1 met les deux en Showdown State et que « rien à jouer »
     * ne dépend d'aucun Step. C'est même là que le clic inutile est le plus fréquent — deux passes
     * par Combat. Les Steps 2 et 3, eux, ne sont pas une fenêtre (467.1, 468.2 en font des Tasks) et
     * n'atteignent jamais cette méthode : `CombatProcess::outstanding()` les rend au moteur avant
     * qu'aucun siège ne soit consulté.
     *
     * **Le FOCUS est vérifié ici et pas supposé de l'appelant.** `awaitedSeat()` rend déjà le
     * détenteur du Focus pendant un Showdown (335.1, et la 313.2 accorde Priority avec le Focus),
     * mais la branche de la 338.1 vérifie bien que sa fenêtre existe avant de lire l'offre, et
     * celle-ci fait pareil : une méthode qui rendrait `true` pour un siège qui ne tient pas le
     * Focus ferait passer un droit que personne ne lui a donné (347.2).
     *
     * **La Chain se lit AVANT le Showdown**, comme chez les deux appelants et pour la raison qu'ils
     * donnent : un Showdown *Closed* (310.4) est d'abord une fenêtre de Reactions (336), et
     * confondre les deux ferait répondre `showdown:pass_focus` là où la 339 attend une passe de
     * Priority — deux passes distinctes, et les confondre est une faute de règle.
     *
     * **Dès qu'UNE réponse existe, l'arrêt est total** : il n'y a pas de degré, pas de « la carte
     * est mauvaise donc on passe ». Juger une réponse serait une stratégie, et une stratégie que
     * rien ne mesure est ce que ce chantier refuse d'écrire en passant.
     *
     * <a id="pas-la-fenetre"></a>
     * **Ce n'est pas « sauter la fenêtre »**, et la distinction se voit dans le journal : le pas
     * existe, il est daté, il porte la 338.1.b, et le replay le rejoue. Ce qui disparaît est
     * l'*attente*, pas l'*événement* — sans quoi la 339.1 ne pourrait plus compter les passes.
     *
     * <a id="hors-smart-pass"></a>
     * ## Deux choses qu'il ne fait pas, nommées
     *
     * - **il ne regarde pas le contrôleur du siège.** « Humain ou machine » se lit dans
     *   `game_session_seats` et pas sur un plateau ; l'appelant ajoute cette moitié. Un siège CPU a
     *   déjà son répondeur nommé (`PassAlwaysPolicy`), et le laisser passer par là plutôt qu'ici est
     *   ce qui garde sa ligne de journal ;
     * - **il ne connaît pas la 445.** Un item Pending est un DEVOIR et non une fenêtre (337.1) : son
     *   contrôleur doit répondre même si une seule façon de payer subsiste — et dans ce cas le
     *   moteur ne pose déjà aucune question (`PlayCard` `#un-pas`). D'où la lecture de
     *   `oldestPending()` ci-dessous, qui n'est pas une précaution mais la borne de la règle.
     *
     * <a id="ni-la-419-3"></a>
     * **ET IL NE CONNAÎT PAS DAVANTAGE LA 420.3**, ce qui est la même borne un cran plus profond et
     * un défaut daté (task-23, tranche 1). Une résolution suspendue (423.1.a) laisse son item
     * **Finalized** sur la Chain, donc les deux lectures ci-dessus la laissaient passer : le moteur
     * « passait pour » un joueur à qui personne n'avait offert de fenêtre, et `passPriority()`
     * levait — 312.1.b n'accorde Priority à personne pendant une résolution.
     *
     * Le cas était inatteignable jusqu'au jour où une carte du corpus a produit une suspension
     * (`Chemtech Enforcer`, ogn-003-298) : la tranche 7b l'avait éprouvée depuis un plateau monté à
     * la main, où le siège attendu répondait sans qu'on redemande un pas au moteur.
     */
    public function smartPasses(Boardgame $board, int $seatIndex): bool
    {
        // 420.3 / 340.1 — une résolution suspendue n'est pas une fenêtre (`#ni-la-419-3`).
        // Une frame PARQUÉE n'en est pas une (`Boardgame` `#une-question-ouverte`, task-161).
        if ($board->hasOpenQuestion()) {
            return false;
        }

        // 337.1 — un item Pending est un DEVOIR et non une fenêtre, et c'est vrai des DEUX branches
        // ci-dessous (`#hors-smart-pass`) : la Chain n'est jamais vide quand il y en a un.
        if ($board->chain()->oldestPending() !== null) {
            return false;
        }

        // 309.1 / 337.3 — la fenêtre de la 359.3.c : une Chain qui existe et dont plus rien
        // n'attend d'être finalisé. Elle a le sol (336) même pendant un Showdown, d'où l'ordre.
        if (!$board->chainIsEmpty()) {
            return $this->nothingButThePass($this->reactionActions($this->of($board, $seatIndex)));
        }

        // 347 — la fenêtre du Showdown, Chain vide, et le siège qui tient le Focus (`#deux-fenetres`).
        return $board->showdown() !== null
            && $board->focusIndex() === $seatIndex
            && $this->nothingButThePass($this->showdownActions($this->of($board, $seatIndex)));
    }

    /**
     * **La fenêtre n'offre-t-elle QUE sa passe ?** — la question que le Smart Pass pose, écrite une
     * fois pour les deux fenêtres.
     *
     * <a id="la-liste-entiere"></a>
     * ## Il lisait une liste de CARTES, et les deux règles disent « *or Activated Ability* »
     *
     * `smartPasses()` comparait `reactions()` et `showdownPlays()` à `[]`, c'est-à-dire deux listes
     * de **cartes de la main** — exact tant qu'une carte était la seule réponse possible, et faux
     * dès la tranche 3 : la 338.1.a et la 347.1 écrivent toutes deux « *Play a **Card or Activated
     * Ability** that is legally timed* », donc une capacité activable EST une réponse, et passer
     * pour un joueur qui en a une lui retirerait un droit.
     *
     * Il lit désormais la liste **entière** que la fenêtre offre — la même que la projection sert,
     * que le journal consigne en `alternatives` et que `POST /action` vérifie —, dont le premier
     * élément est la passe et le seul élément garanti (`forReactionWindow()`, `forShowdown()` la
     * posent en tête et rendent un `non-empty-list`). « *Une seule action* » se lit donc « *rien à
     * répondre* », et c'est vrai d'une réponse d'un genre qui n'existe pas encore : c'est ce que le
     * ⚖️ `#jamais-deux-listes` achète, vérifié ici pour la seconde fois.
     *
     * @param non-empty-list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, abilityIndex?: int}> $actions
     */
    private function nothingButThePass(array $actions): bool
    {
        // 430.2.a — un tap n'est pas une réponse (`RiftboundTurnActions` `#un-tap-nest-pas-une-reponse`).
        return count(RiftboundTurnActions::answersIn($actions)) === 1;
    }
}
