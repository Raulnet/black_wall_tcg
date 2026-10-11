<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Effect\ModeQuestion;

/**
 * **355.3 — quel MODE l'item Pending attend, et parmi lesquels.**
 *
 * <a id="un-seul-lecteur"></a>
 * ## Le pendant exact de `RiftboundTargetChoice::outstanding()`
 *
 * Même forme, même contrat, et volontairement : `outstanding()` rend l'item, le rang du nœud et
 * l'**offre**, la projection en tire ce que l'attente doit dire, `POST /action` vérifie
 * l'appartenance à cette même offre, et le journal la consigne en `alternatives`. Une seconde
 * énumération finirait par servir à l'écran un mode que l'action refuserait
 * (`src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md#plus-de-legalactions`).
 *
 * <a id="avant-la-cible"></a>
 * ## Il se lit AVANT la cible, et c'est une règle
 *
 * La 355.3 est l'alinéa qui précède la 355.5 dans la même étape 2, et l'ordre porte du sens : un
 * mode décide **quelles instructions existent**, donc quelles cibles seront demandées. Lu dans
 * l'autre sens, ce moteur ferait désigner la cible d'une branche que le contrôleur n'a pas prise —
 * et la 355.15 la figerait.
 *
 * C'est aussi ce qui rend le reste du dossier inchangé : tant que le rang n'est pas figé,
 * `EffectCompilation::$effect` vaut `null` ({@see ModeQuestion} `#pourquoi-pas-un-pas`), donc
 * `RiftboundTargetChoice` ne trouve **aucune** cible à demander et rien n'a besoin de savoir qu'une
 * question de mode existe.
 *
 * <a id="rien-a-masquer"></a>
 * ## Servi aux DEUX sièges
 *
 * Les modes sont **imprimés sur la carte**, que la 328 pose face visible sur la Chain, et le nœud
 * `choice` d'une capacité est lisible sur sa source, qui est sur le Board (107.1.d). Il n'y a donc
 * rien à masquer — l'exact contraire du `detail` de la 423.1.a, dont les candidates sont une main
 * (108.7).
 */
final readonly class RiftboundModeChoice
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundModeActions $actions,
        // 355.8 — ce qu'une BRANCHE demande comme cibles, lu par le même service que l'annonce
        // (`#un-mode-injouable-nest-pas-offert`).
        private RiftboundTargetChoice $targets,
        // 809.1.c — le budget de l'item DÉJÀ posé, celui que l'offre de cibles consulte : un mode
        // dont la cible unique est taxée au-delà du pool n'est pas jouable non plus.
        private RiftboundPlayableCards $playables,
    ) {
    }

    /**
     * La question ouverte sur l'item Pending, ou `null`.
     *
     * `seat` est le siège à qui la question se pose : le contrôleur de l'item (337.1), ou son
     * adversaire quand le texte le nomme (`ModeQuestion` `#a-un-autre-siege`, task-148).
     *
     * @return array{item: ChainItem, stepIndex: int, seat: int, actions: list<array{id: string, type: string, rule: string, stepIndex: int, rank: int, steps: list<string>}>, unselectable?: array<int, array{steps: list<string>, reason: string}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        // 752.1 (task-175) — sous l'arrêt `new_choices`, le mode d'un item FINALISÉ se refait
        // (`#refaire-le-mode`).
        $subject = $this->targets->newChoicesSubject($board);

        if ($subject !== null) {
            return $this->remakeOn($board, $subject['item']);
        }

        $item = $board->chain()->oldestPending();

        if ($item === null) {
            return null;
        }

        $question = $this->questionOn($board, $item);

        if ($question === null) {
            return null;
        }

        return [
            'item' => $item,
            'stepIndex' => $question->stepIndex,
            // 487 — le Duel met UN adversaire en face : le siège qui n'est pas le contrôleur.
            'seat' => $question->askedToAnOpponent
                ? ($item->controllerIndex + 1) % count($board->players())
                : $item->controllerIndex,
            'actions' => $this->actions->forModes(
                $question->stepIndex,
                $this->playableModes($board, $item, $question),
            ),
            'unselectable' => $this->unselectableModes($board, $item, $question),
        ];
    }

    /**
     * <a id="un-mode-garde-reste-servi"></a>
     * **355.3 — un mode dont la condition est FAUSSE reste servi, non sélectionnable** (`Demon Shade`, task-227,
     * ⚖️ n°2 en A précisé par Raulnet) : la carte écrit la condition sur le mode pour dire QUAND il existe, donc il
     * n'est pas une action offerte (`actions`) — mais l'écran l'affiche grisé, avec sa raison, pour que la question
     * montre la carte entière. Une réponse qui le choisit est refusée ({@see RiftboundModeActions::rankFor()}).
     *
     * La condition se lit pour le siège de l'item et sur sa source, au Board de l'instant : rien ne résout pendant
     * qu'un item est Pending (310.2), donc la liste ne bouge pas avant la réponse.
     *
     * @return array<int, array{steps: list<string>, reason: string}> clefé par le rang IMPRIMÉ
     */
    private function unselectableModes(Boardgame $board, ChainItem $item, ModeQuestion $question): array
    {
        $unselectable = [];

        foreach ($question->conditions as $rank => $condition) {
            if (isset($question->modes[$rank])
                && !$condition->isSatisfiedBy($board, $item->controllerIndex, $item->sourceInstanceId())
            ) {
                $unselectable[$rank] = [
                    'steps' => $question->modes[$rank],
                    'reason' => sprintf('Rule %s: the condition of this mode (%s) is false.', $condition->rule(), $condition->label()),
                ];
            }
        }

        return $unselectable;
    }

    /**
     * <a id="refaire-le-mode"></a>
     * **752.1 / 753 — le mode d'un item dont on refait les choix**, demandé à son NOUVEAU contrôleur
     * tant qu'il n'est pas reposé (`RiftboundTargetChoice` `#refaire-le-mode`). Les modes offerts sont
     * ceux qui gardent des cibles légales (753.1), sans coût (755) ; le mode d'origine en est un, et le
     * rechoisir est un choix comme un autre (753). La forme est celle de la 355.3 (`mode:{rang}:{rank}`, `detail.modes`).
     *
     * @return array{item: ChainItem, stepIndex: int, seat: int, actions: list<array{id: string, type: string, rule: string, stepIndex: int, rank: int, steps: list<string>}>}|null
     */
    private function remakeOn(Boardgame $board, ChainItem $item): ?array
    {
        $question = $this->questionOn($board, $item);

        if ($question === null
            || $item->choice(RiftboundEffectCompiler::MODE_CHOICE_KEY . $question->stepIndex) !== null
        ) {
            return null;
        }

        $ranks = $this->targets->remakeableModes($board, $item);

        return [
            'item' => $item,
            'stepIndex' => $question->stepIndex,
            'seat' => $item->controllerIndex,
            'actions' => $this->actions->forModes(
                $question->stepIndex,
                array_filter($question->modes, static fn (int $rank): bool => in_array($rank, $ranks, true), ARRAY_FILTER_USE_KEY),
            ),
        ];
    }

    /**
     * <a id="un-mode-injouable-nest-pas-offert"></a>
     * **355.3 + 355.8 — un mode dont les choix ne peuvent PAS être faits n'est pas offert.**
     *
     * ```
     * 355.3.  If the card being played has modes, make the appropriate choices.
     * 355.8.  Valid choices must be made for all targets.
     * 403.3.  If legal options are not available for an Activated Ability, it is not legal to
     *         activate it.
     * ```
     *
     * <a id="le-meme-defaut-une-quatrieme-fois"></a>
     * ## C'est le défaut de la 403.3, une couche plus bas — et il gelait une partie
     *
     * `RiftboundTargetChoice` `#la-402-3-a-un-producteur` raconte le même accident au grain de
     * l'**activation** : une offre qui énumère un geste sans cible légale pose un item que plus
     * rien ne peut faire avancer. Ici c'est le grain du **mode**, et l'annonce n'y suffisait pas :
     * `satisfiable()` autorise la pose dès qu'**une** branche est jouable (`#par-mode`), donc
     * `Flurry of Feathers` (unl-044-219) — « *Counter a spell* » ou « *Play four Bird tokens* » —
     * était légitimement offerte sur une Chain vide, et `first_mode` prenait la première branche,
     * dont la 355.8 ne peut satisfaire aucune cible. L'item restait Pending, aucune cible n'était
     * demandée, et le paiement levait faute d'avoir quoi que ce soit à payer.
     *
     * **Mesuré** : `Viktor Champion Deck` / `Best Of Ivern Rqutrecht`, graine 3. Le défaut est
     * ANTÉRIEUR à la task qui l'a atteint — aucune carte modale à branche ciblée ne compilait avant
     * que la 96 n'ouvre la destination d'un token.
     *
     * **La liste ne peut pas être vide**, et le contrôle le dit bruyamment : l'annonce a déjà exigé
     * qu'une branche soit satisfaisable (355.8), et rien ne résout pendant qu'un item est Pending
     * (310.2, un Closed State), donc zéro mode jouable serait un désaccord entre deux lectures d'un
     * même fait — la stance de `#jamais-deux-listes`.
     *
     * <a id="un-mode-de-capacite-nest-pas-filtre"></a>
     * **Une capacité MODALE est filtrée depuis la task-154** (`Udyr, Wildman`, son premier
     * occupant) — voir `#un-mode-de-capacite-est-filtre`.
     *
     * @return array<int, list<string>> les modes offerts, clefés par leur rang IMPRIMÉ
     */
    private function playableModes(Boardgame $board, ChainItem $item, ModeQuestion $question): array
    {
        $ability = $this->abilityOf($board, $item);

        if ($ability !== null) {
            return $this->playableAbilityModes($board, $item, $question, $ability);
        }

        $card = $item->sourceAbilityIndex === null && $item->instanceId !== null
            ? $board->findCard($item->instanceId)
            : null;

        if ($card === null) {
            return array_diff_key($question->modes, $this->unselectableModes($board, $item, $question));
        }

        $budget = $this->playables->pendingDeflectBudget($board);
        $playable = [];
        $unselectable = $this->unselectableModes($board, $item, $question);

        foreach ($question->modes as $rank => $steps) {
            // 355.3 (task-227) — `#un-mode-garde-reste-servi` : servi à part, jamais offert.
            if (isset($unselectable[$rank])) {
                continue;
            }

            // 820.2 / 355.3 (task-206) — « *one you haven't already chosen* » : ce qu'une exécution précédente du
            // même item a pris n'est pas offert (`ModeQuestion` `#pas-deux-fois-par-item`).
            if (in_array($rank, $question->excludedModes, true)) {
                continue;
            }

            if ($this->targets->satisfiableWithMode($board, $item->controllerIndex, $card->cardId, $rank, $budget)) {
                $playable[$rank] = $steps;
            }
        }

        if ($playable === []) {
            throw new \LogicException(sprintf(
                'Rule 355.8: no mode of "%s" has a legal choice, so it should never have been announced.',
                $card->cardId,
            ));
        }

        return $playable;
    }

    /**
     * <a id="un-mode-de-capacite-est-filtre"></a>
     * **355.3 + 355.8 + 403.3, pour une CAPACITÉ modale** (task-154, `Udyr, Wildman` — le premier
     * occupant de ce chemin) : un mode dont les cibles manquent, ou que la capacité a déjà pris ce
     * tour quand la carte l'écrit, n'est pas offert — par le MÊME lecteur que l'offre d'activation
     * ({@see RiftboundTargetChoice::abilityModeIsOpen()}), donc l'activation n'est offerte que si
     * cette liste ne sera pas vide.
     *
     * @param array{cardId: string, index: int, source: string, section: \App\Plugin\Riftbound\Game\Chain\AbilitySection} $ability
     *
     * @return array<int, list<string>>
     */
    private function playableAbilityModes(Boardgame $board, ChainItem $item, ModeQuestion $question, array $ability): array
    {
        $playable = [];

        $unselectable = $this->unselectableModes($board, $item, $question);

        foreach ($question->modes as $rank => $steps) {
            if (!isset($unselectable[$rank]) && $this->targets->abilityModeIsOpen($board, $item->controllerIndex, $ability['cardId'], $ability['index'], $ability['source'], $ability['section'], $question, $rank)) {
                $playable[$rank] = $steps;
            }
        }

        if ($playable === []) {
            throw new \LogicException(sprintf(
                'Rule 403.3: no mode of ability #%d of "%s" is open, so it should never have been activated.',
                $ability['index'],
                $ability['cardId'],
            ));
        }

        return $playable;
    }

    /**
     * La capacité IMPRIMÉE d'une source vivante que cet item porte, ou `null` — une capacité
     * retardée, empruntée ou écrite par un mot-clef n'a aucune capacité modale au corpus, et reste
     * donc hors de ce filtre.
     *
     * @return array{cardId: string, index: int, source: string, section: \App\Plugin\Riftbound\Game\Chain\AbilitySection}|null
     */
    private function abilityOf(Boardgame $board, ChainItem $item): ?array
    {
        if ($item->sourceAbilityIndex === null || $item->delayedAddress !== null
            || $item->borrowedCardId !== null || $item->sourceKeyword !== null
        ) {
            return null;
        }

        $source = $board->findCard($item->sourceInstanceId());

        return $source === null ? null : [
            'cardId' => $source->cardId,
            'index' => $item->sourceAbilityIndex,
            'source' => $source->instanceId,
            'section' => $item->sourceAbilitySection,
        ];
    }

    /**
     * <a id="une-reponse-unique"></a>
     * **355.10.d.2 — le mode qui est le SEUL jouable est posé sans qu'on demande.**
     *
     * Le pendant exact de `RiftboundTargetChoice::resolveObviousChoices()` pour l'autre moitié de
     * l'étape 2 : filtrer l'offre (`#un-mode-injouable-nest-pas-offert`) fait qu'une carte à deux
     * branches peut n'en avoir qu'une de jouable, et **une question à une réponse ne se pose pas**
     * — `ModeQuestion` refuse d'ailleurs un « choix » d'un seul mode, la 355.3 disant la même chose
     * de l'autre côté.
     *
     * **Elle ne s'appelle qu'à l'ANNONCE** (`RiftboundPlayCardAction::play()`), au moment où
     * l'item vient d'être posé : rien ne résout pendant qu'il est Pending (310.2), donc la liste
     * des modes jouables ne peut plus bouger avant que le contrôleur réponde.
     *
     * @return bool `true` quand un mode a été posé, donc qu'il reste des cibles à relire
     */
    public function resolveObviousMode(Boardgame $board): bool
    {
        $item = $board->chain()->oldestPending();

        if ($item === null) {
            return false;
        }

        $resolved = false;

        // 820.2 (task-206) — une exécution répétée pose SA question une fois la précédente tranchée
        // (`RiftboundEffectCompiler` `#un-mode-par-execution`) : la réponse unique se repose à chaque fois.
        while (($question = $this->questionOn($board, $item)) !== null) {
            $playable = $this->playableModes($board, $item, $question);

            // 355.3 (task-227) — un mode servi non sélectionnable fait de la question une question à
            // plusieurs entrées (`#un-mode-garde-reste-servi`) : elle se pose, grisée, plutôt que d'être
            // tranchée en silence.
            if (count($playable) !== 1 || $this->unselectableModes($board, $item, $question) !== []) {
                return $resolved;
            }

            $this->record($board, $item, $question->stepIndex, (int) array_key_first($playable));
            $resolved = true;
        }

        return $resolved;
    }

    /**
     * 355.15 — le rang retenu entre dans `choices`, et n'en ressort plus.
     *
     * `ChainItem::choose()` refuse d'écraser une clef déjà posée, donc c'est la règle qui garde
     * l'immuabilité et non un contrôle écrit ici.
     */
    public function record(Boardgame $board, ChainItem $item, int $stepIndex, int $rank): void
    {
        $item->choose(RiftboundEffectCompiler::MODE_CHOICE_KEY . $stepIndex, $rank);

        // 355.3 — « *one you've not chosen this turn* » : le mode retenu entre au registre du tour
        // (`TurnLedger` `#les-modes-deja-choisis`), le seul endroit qui s'en souviendra une fois
        // l'item parti de la Chain.
        $ability = $this->abilityOf($board, $item);

        if ($ability !== null && $this->questionOn($board, $item)?->notChosenThisTurn === true) {
            $board->turnLedger()->recordChosenMode($ability['source'], $ability['index'], $rank);
        }
    }

    /**
     * **Ce que la source de l'item compile**, dans la lecture que `resolving()` fait déjà.
     *
     * Les trois branches sont celles de `RiftboundPlayCardAction::resolving()` et de
     * `RiftboundTargetChoice::requirementsOf()` — une capacité qu'un mot-clef écrit (816.1.b), une
     * capacité d'artefact, une carte —, et elles doivent rester d'accord : deux lectures d'une même
     * source qui divergeraient feraient poser une question sur un effet que la résolution
     * n'exécutera pas.
     */
    private function questionOn(Boardgame $board, ChainItem $item): ?ModeQuestion
    {
        // 812 — un item de `[Legion]` n'est PAS concerné : son `[Text]` est dans l'artefact, donc
        // l'aiguillage par adresse ci-dessous sait le lire ({@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword}
        // `#ecrite-sur-la-carte`).
        if ($item->sourceKeyword?->synthesizesItsAbility() === true) {
            // 816.1.b — la capacité que la règle écrit ne porte aucun mode : elle tue sa source,
            // et c'est tout. Le dire ici plutôt que de laisser passer garde les trois lecteurs
            // alignés sans qu'un `null` de compilation ait à valoir réponse.
            return null;
        }

        // 355.15 / 393 — l'aiguillage vit sur l'item ({@see ChainItem} `#ladresse`) : une carte,
        // une capacité d'une source vivante, ou une capacité RETARDÉE dont la source n'est nulle
        // part. `null` dit « la source a disparu du plateau », ce que la suite traitait déjà.
        $address = $item->effectAddress($board);

        if ($address === null) {
            return null;
        }

        return $this->effects->compileAt($address, $item->delayedStepIndex)->mode;
    }
}
