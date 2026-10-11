<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\ModeQuestion;
use App\Plugin\Riftbound\Game\Effect\NewChoicesInstruction;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\DeflectBudget;
use App\Plugin\Riftbound\Game\Play\NewChoicesReader;
use App\Plugin\Riftbound\Game\Play\NewChoicesSettlement;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **L'étape 2 du Process of Play, moitié « cibles »** (355.5 à 355.9) — ce qu'il reste à choisir
 * pour l'item qui attend, et ce que choisir veut dire sur le plateau.
 *
 * <a id="ou-dans-l-ordre"></a>
 * ## Elle vient AVANT le paiement, et c'est le règlement qui le décide
 *
 * ```
 * 354. 1. Move the card from its current zone to the Chain.
 * 355. 2. Make relevant choices.          ← ici
 * 356. 3. Determine Total Cost.
 * 357. 4. Pay the card's costs.
 * 358. 5. Check legality.
 * 359. 6. Finish finalizing…
 * ```
 *
 * L'ordre n'est pas une commodité d'implémentation : la 356.2.a.2 fait du surcoût de `[Deflect]`
 * un **Mandatory Additional Cost**, c'est-à-dire un coût qui dépend de la cible qu'on vient de
 * choisir. Choisir après avoir payé rendrait ce surcoût inexprimable pour toujours. Ce moteur ne
 * sait pas l'appliquer (`RiftboundTargetView` `#deflect`), et il place quand même l'étape à sa
 * place — c'est ce qui fera de son arrivée un ajout et non une reprise.
 *
 * <a id="marque"></a>
 * ## Une clef de choix par instruction, et pas une table unique
 *
 * `ChainItem::$choices` porte une entrée `target:{rang}` par instruction qui cible, et la 355.15 la
 * fige (`ChainItem::choose()` refuse un second passage sur une clef déjà posée). Une table unique
 * écrite d'un coup aurait été plus courte et **fausse** dès la première carte mixte : `Void Seeker`
 * (ogn-024-298) inflige à une unité puis pioche, et un plateau où une seule unité est visée doit
 * appliquer ce choix-là **sans insérer de pas** (`#une-reponse`) tout en demandant les autres. Une
 * table qui ne s'écrit qu'à la fin n'a nulle part où garder ce premier choix en attendant.
 *
 * **Le rang est celui du pas de `CompiledEffect`** (`#par-rang` là-bas), parce que `Icathian Rain`
 * (ogn-248-298) porte six « Deal 1 to a unit » d'affilée qui sont six cibles distinctes.
 *
 * <a id="pas-de-marqueur"></a>
 * **Rien ne marque « l'étape 2 est finie », et rien n'en a besoin.** L'attente se dérive en
 * comparant les clefs posées aux instructions de la carte, ce qui demande le corpus — et les trois
 * lecteurs concernés l'ont déjà (`RiftboundSessionProjection`, `RiftboundApplySessionAction`,
 * `RiftboundAdvanceSession`). `RiftboundTurnEngine::awaitedSeat()`, lui, n'a rien à changer : le
 * siège attendu est le contrôleur de l'item Pending, que la question soit la 355.8 ou la 445.
 *
 * <a id="une-reponse"></a>
 * ## Une seule cible légale n'est pas une décision
 *
 * Même arbitrage que la 445 à solution unique (`PlayCard` `#un-pas`) et que la Location de la
 * 355.2 (`RiftboundPlayableCard::location()`) : quand une instruction n'a qu'une cible possible, le
 * moteur l'applique **sans insérer de pas**. La 355.10.d.2 prend soin de préciser que la cible
 * *reste* une cible dans ce cas — « *"Kill a unit at a battlefield" always targets a unit, even if
 * that unit is the only unit currently at a battlefield* » — et c'est bien ce qui est écrit ici :
 * le choix est fait et consigné, il n'est simplement demandé à personne.
 *
 * <a id="aucune"></a>
 * ## Aucune cible légale : la carte n'est pas jouable du tout
 *
 * 355.8 : « *In order to put a spell or ability on the chain, valid choices **must** be made for
 * all targets.* » Une instruction sans cible légale rend donc la carte injouable, et le refus est
 * pris **en amont** — `RiftboundPlayableCards` ne l'offre pas — plutôt qu'à mi-parcours. C'est la
 * discipline `PlayCard` `#avant` : la 358.5 dit « défaire », ce moteur préfère ne pas faire.
 * `assertSatisfiable()` est le filet pour qui contournerait la liste.
 */
final readonly class RiftboundTargetChoice implements NewChoicesReader
{
    /**
     * 355 — le préfixe des clefs de choix d'un item (`#marque`).
     *
     * **Il est DÉFINI sur `ChainItem` depuis la task-87** ({@see ChainItem::TARGET_CHOICE_PREFIX}) :
     * `ChainProcess::finalize()` crie un `chosen` (355.8) par cible retenue et vit dans `Game/`,
     * qui ne connaît aucun service. Deux littéraux auraient été deux façons de lire un même
     * `choices`, et l'un des deux aurait fini par bouger seul.
     */
    public const CHOICE_PREFIX = ChainItem::TARGET_CHOICE_PREFIX;

    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundTargetView $targets,
        private RiftboundTargetActions $actions,
        // 809.1.c — ce que les cibles DÉJÀ choisies coûtent, et ce que les suivantes coûteront au
        // minimum (`#le-surcout-court`).
        private RiftboundDeflectCost $deflect,
        // 355.3 / 136.2.c (task-190) — combien d'exemplaires d'une capacité modale la source porte
        // (`#un-mode-par-exemplaire`), lu par la source unique (`TextCopies` `#la-source-unique`).
        private PrintedCharacteristics $printed,
        // 355.14.c (task-186) — la Might de celui qui frappe borne un split dérivé (`#au-plus-sa-might`).
        private UnitMight $might,
    ) {
    }

    /**
     * <a id="un-cout-qui-designe-a-de-quoi"></a>
     * **403.3 / 357.2 — chaque composante qui DÉSIGNE un objet du Board a-t-elle une candidate ?**
     * (task-156, `Cruel Patron`, `Meditation`).
     *
     * Le Kill (429.1.a), le buff dépensé (702.2.b) et l'objet épuisé (415.4) d'un coût additionnel de
     * carte : une offre doit être vraie, donc une forme dont une désignation n'aurait aucune candidate
     * n'est pas offerte — et une carte à coût OBLIGATOIRE (356.2.a.1) ne l'est pas du tout. Le MÊME
     * lecteur que l'énumérateur de l'arrêt ({@see RiftboundActivationCostChoice}), donc ce qui est
     * promis ici est ce qui sera demandé.
     */
    public function costDesignations(Boardgame $board, int $seatIndex, ActivationCosts $costs): bool
    {
        foreach ([$costs->kill?->requirement, $costs->spendBuff?->requirement, $costs->exhaust?->requirement, $costs->returned?->requirement] as $requirement) {
            if ($requirement !== null && $this->targets->legalFor($board, $seatIndex, $requirement) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * **809.1.c** — le surcoût que les cibles déjà figées sur cet item imposent.
     *
     * <a id="le-surcout-court"></a>
     * ## Le prix COURT d'une désignation à l'autre
     *
     * Une carte à plusieurs instructions choisit ses cibles un pas à la fois (`#un-pas`), et chaque
     * choix renchérit la pose. Sans ce cumul, une seconde cible à `[Deflect]` serait offerte à un
     * siège qui vient de dépenser son dernier Power sur la première — et l'item resterait Pending
     * sans que personne puisse répondre. Un siège CPU ne tape pas ses runes une fois la carte posée
     * (`.agent/mesures.md#duree-cpu-16`), donc ce serait un **gel**, pas une gêne.
     */
    public function committedSurchargeOn(Boardgame $board, ChainItem $item): int
    {
        // 809.1.c — « *each time they choose* » : un rang « *up to N* » a taxé N fois, donc la
        // liste lue est celle de TOUTES les désignations et non la première de chaque rang.
        $designations = [];
        foreach ($this->designationsOn($item) as $chosen) {
            foreach ($chosen as $instanceId) {
                $designations[] = $instanceId;
            }
        }

        // `RiftboundDeflectCost` `#ignorer-en-payant` (task-196) — la carte de l'item.
        return $this->deflect->surchargeOn($board, $item->controllerIndex, $designations, $board->findCard((string) $item->instanceId)?->cardId);
    }

    /**
     * **355.8** — l'instruction dont la cible reste à choisir, ou `null` s'il n'y en a plus.
     *
     * Rend le **premier** rang non résolu, dans l'ordre du texte (359.3.d), ce qui fait de chaque
     * cible un pas et une ligne de journal — voir `TargetView` `#un-pas`.
     *
     * <a id="privee"></a>
     * **`private` dit si les candidates sont de l'Information Privée** (108.7) — vrai pour la
     * seule zone que la 420.3 ouvre sur une main (task-88), faux pour tout objet du Board (107.1.d),
     * pour le Trash (108.2.d) et pour un Chain Item (328). C'est la projection qui en tire le
     * masquage, jamais cette classe : la liste servie au siège attendu est la même dans les deux
     * cas, et l'offre que `POST /action` vérifie aussi.
     *
     * @return array{item: ChainItem, stepIndex: int, remaining: int|null, private: bool, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}>}|null
     */
    public function outstanding(Boardgame $board, ?DeflectBudget $budget = null): ?array
    {
        // 751 (task-162) — l'arrêt `new_choices` pose la question de cible d'un item FINALISÉ
        // (`#nouveaux-choix`), sans coût (755), sur l'offre courante (753).
        $subject = $this->newChoicesSubject($board);

        if ($subject !== null) {
            return $this->outstandingOn($board, $subject['item'], null);
        }

        // 355.11.b (task-175) — le sous-ensemble d'un groupe, sur l'item qui RÉSOUT (`#le-sous-ensemble`).
        $resolving = $this->subsetSubject($board);

        if ($resolving !== null) {
            return $this->subsetOn($board, $resolving);
        }

        $item = $board->chain()->oldestPending();

        return $item === null ? null : $this->outstandingOn($board, $item, $budget);
    }

    /**
     * <a id="nouveaux-choix"></a>
     * **751 / 753 — l'item dont les choix se refont**, et ses choix d'origine (repris si l'instruction est niée,
     * 753.2), quand l'arrêt `new_choices` est la question ouverte (`NewChoicesInstruction` `#un-arret-par-rang`) ;
     * `null` sinon. L'item qui RÉSOUT porte les deux sous les clefs de ce rang.
     *
     * @return array{item: ChainItem, former: array<string, mixed>}|null
     */
    public function newChoicesSubject(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();
        $resolving = $board->topChainItem();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForNewChoices() || $resolving === null) {
            return null;
        }

        $named = $resolving->choice(NewChoicesInstruction::subjectKey($suspended->stepIndex));
        $former = $resolving->choice(NewChoicesInstruction::formerKey($suspended->stepIndex));

        foreach ($board->chain()->items() as $item) {
            if (is_string($named) && $item->instanceId === $named && $item !== $resolving) {
                return ['item' => $item, 'former' => is_array($former) ? $former : []];
            }
        }

        return null;
    }

    /**
     * <a id="le-sous-ensemble"></a>
     * **355.11.b — l'item qui résout, quand l'arrêt `subset` est la question ouverte** ; `null` sinon.
     */
    public function subsetSubject(Boardgame $board): ?ChainItem
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForASubset()) {
            return null;
        }

        return $board->topChainItem();
    }

    /**
     * **355.11.b — la question de cible du rang défait, bornée aux cibles d'ORIGINE** : « *They can't
     * choose to affect units at the same battlefield that weren't initially chosen as targets* ». La
     * somme (`$totalMightAtMost`) et le lieu unique (355.11.a) se relisent par l'offre ordinaire du
     * « *any number* », donc une candidate qui ferait dépasser n'est jamais servie ; « garder » n'a
     * pas de sens (le groupe d'origine ne tient plus) et n'est pas servi ; « s'arrêter » ne l'est
     * que quand plus aucune cible d'origine ne tient (355.11.b.1, `#le-maximum`).
     *
     * @return array{item: ChainItem, stepIndex: int, remaining: int|null, private: bool, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}>}|null
     */
    private function subsetOn(Boardgame $board, ChainItem $item): ?array
    {
        $outstanding = $this->outstandingOn($board, $item, null);
        $original = $outstanding === null ? null : $item->choice(ChainItem::subsetKey($outstanding['stepIndex']));

        if ($outstanding === null || !is_array($original)) {
            return null;
        }

        $rank = $outstanding['stepIndex'];
        $designating = array_values(array_filter(
            $outstanding['actions'],
            static fn (array $action): bool => !RiftboundTargetActions::isDone($action['id'], $rank)
                && in_array($action['instanceId'], $original, true),
        ));

        // <a id="le-maximum"></a>
        // 355.11.b.1 (task-225, RUP5) — « *Any legal subset must include the maximum number of legal targets possible
        // for that subset* » : tant qu'une cible d'origine peut encore rejoindre le sous-ensemble en le gardant légal,
        // s'arrêter n'est PAS offert. Zéro n'est donc une réponse que quand plus aucune ne tient.
        $outstanding['actions'] = $designating !== [] ? $designating : array_values(array_filter(
            $outstanding['actions'],
            static fn (array $action): bool => RiftboundTargetActions::isDone($action['id'], $rank),
        ));

        return $outstanding;
    }

    /**
     * `#le-sous-ensemble` — les réponses uniques sont prises d'office : quand plus aucune cible
     * d'origine ne tient, « s'arrêter » est la seule réponse, et elle referme le rang.
     */
    public function settleSubset(Boardgame $game, ChainItem $item, int $rank): bool
    {
        while (($outstanding = $this->subsetOn($game, $item)) !== null && $outstanding['stepIndex'] === $rank) {
            $designating = array_filter(
                $outstanding['actions'],
                static fn (array $action): bool => !RiftboundTargetActions::isDone($action['id'], $rank),
            );

            if ($designating !== []) {
                return true;
            }

            $this->recordDone($item, $rank);
        }

        return false;
    }

    /**
     * **753 / 753.2 — tout se refait, une réponse unique est prise d'office, et rien de légal nie l'instruction**
     * ({@see NewChoicesReader}).
     *
     * Le MODE d'abord (752.1), puis chaque rang dans l'ordre du texte, sur l'offre COURANTE où l'ancienne cible est une
     * candidate comme une autre (753 : « *even if they choose to make the same choice* »). Un rang à une seule réponse
     * la reçoit sans question (355.10.d.2) ; un rang SANS aucune réponse légale nie l'instruction entière (753.2,
     * task-226 ⚖️ n°1 en A) — l'item reprend tous ses choix d'origine, ceux déjà refaits compris.
     */
    public function settle(Boardgame $game, ChainItem $item, array $former): NewChoicesSettlement
    {
        // 752.1 (task-175) — le MODE d'abord : il décide des instructions, donc des cibles à refaire.
        $modes = $this->settleModes($game, $item, $former);

        if ($modes !== NewChoicesSettlement::Made) {
            return $modes === NewChoicesSettlement::Negated ? self::negate($item, $former) : $modes;
        }

        while (($outstanding = $this->outstandingOn($game, $item, null)) !== null) {
            $actions = $outstanding['actions'];
            $rank = $outstanding['stepIndex'];

            if ($actions === []) {
                // 753.2 — « *if there aren't legal choices that they could make in this way* ».
                return self::negate($item, $former);
            }

            if (count($actions) > 1) {
                return NewChoicesSettlement::Asking;
            }

            // 355.10.d.2 — la seule réponse, l'ancienne cible comprise, est un choix fait et consigné.
            if (RiftboundTargetActions::isDone($actions[0]['id'], $rank)) {
                $this->recordDone($item, $rank);
            } else {
                $this->record($item, $rank, $actions[0]['instanceId']);
            }
        }

        return NewChoicesSettlement::Made;
    }

    /**
     * **753.2 — l'instruction de nouveaux choix est NIÉE** : ce qui a été refait part, les choix d'origine reviennent
     * tels quels (cibles et modes).
     *
     * @param array<string, mixed> $former
     */
    private static function negate(ChainItem $item, array $former): NewChoicesSettlement
    {
        $item->forgetTargets();
        $item->forgetModes();

        foreach ($former as $key => $value) {
            $item->choose($key, $value);
        }

        return NewChoicesSettlement::Negated;
    }

    /**
     * <a id="refaire-le-mode"></a>
     * **752.1 / 753 / 753.1 / 753.2 — les modes défaits d'un item dont on refait les choix.** Le mode se rechoisit
     * parmi ceux qui gardent des cibles légales pour le NOUVEAU contrôleur (753.1) — le mode d'origine compris, et le
     * rechoisir est un choix (753) ; une seule réponse est posée d'office, aucune nie l'instruction (753.2). **Un mode
     * qu'un AUTRE joueur a choisi n'est pas refait** (« *Each other player chooses* », `Party Favors`) : la 751 fait
     * refaire ses choix au joueur que l'effet nomme, pas ceux d'un autre — l'écart est nommé, le mode d'origine reste.
     *
     * @param array<string, mixed> $former
     */
    private function settleModes(Boardgame $game, ChainItem $item, array $former): NewChoicesSettlement
    {
        foreach ($former as $key => $rank) {
            if (!str_starts_with($key, RiftboundEffectCompiler::MODE_CHOICE_KEY) || $item->choice($key) !== null) {
                continue;
            }

            if ($this->remadeModeQuestion($game, $item) === null) {
                $item->choose($key, $rank);

                continue;
            }

            $playable = $this->remakeableModes($game, $item);

            if ($playable === []) {
                return NewChoicesSettlement::Negated;
            }

            if (count($playable) > 1) {
                return NewChoicesSettlement::Asking;
            }

            $item->choose($key, $playable[0]);
        }

        return NewChoicesSettlement::Made;
    }

    /**
     * `#refaire-le-mode` — les rangs de mode qu'un item finalisé peut prendre pour son contrôleur
     * COURANT (753.1 : chacun doit avoir ses cibles légales ; 755 : sans coût), ou `[]` quand aucun ne le peut ou
     * que son mode ne se refait pas (une capacité, un mode choisi par un autre joueur).
     *
     * @return list<int>
     */
    public function remakeableModes(Boardgame $game, ChainItem $item): array
    {
        $question = $this->remadeModeQuestion($game, $item);
        $card = $question === null || $item->instanceId === null ? null : $game->findCard($item->instanceId);

        if ($question === null || $card === null) {
            return [];
        }

        $ranks = [];

        foreach (array_keys($question->modes) as $rank) {
            if ($this->satisfiableWithMode($game, $item->controllerIndex, $card->cardId, (int) $rank, null)) {
                $ranks[] = (int) $rank;
            }
        }

        return $ranks;
    }

    /** `#refaire-le-mode` — la question de mode qu'un item finalisé refait, ou `null` quand son mode ne se refait pas. */
    private function remadeModeQuestion(Boardgame $game, ChainItem $item): ?ModeQuestion
    {
        $address = $item->effectAddress($game);
        $question = $address === null ? null : $this->effects->compileAt($address, $item->delayedStepIndex)->mode;
        $card = $item->sourceAbilityIndex === null && $item->instanceId !== null ? $game->findCard($item->instanceId) : null;

        return $question === null || $question->askedToAnOpponent || $card === null ? null : $question;
    }

    /**
     * La question de cible de `$item` — le corps d'`outstanding()`, pour l'item Pending de la
     * finalisation, pour l'item FINALISÉ dont on refait les cibles (751) ou pour le rang dont un sous-ensemble se
     * rechoisit (355.11.b).
     *
     * @return array{item: ChainItem, stepIndex: int, remaining: int|null, private: bool, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string|null, name: string|null, location: string|null, seatIndex: int|null}>}|null
     */
    private function outstandingOn(Boardgame $board, ChainItem $item, ?DeflectBudget $budget): ?array
    {
        $requirements = $this->requirementsOf($board, $item);
        $committed = $this->committedSurchargeOn($board, $item);

        $designations = $this->designationsOn($item);

        foreach ($requirements as $stepIndex => $requirement) {
            if ($this->isAnswered($item, $stepIndex, $requirement, $designations)) {
                continue;
            }

            $designated = $designations[$stepIndex] ?? [];

            return [
                'item' => $item,
                'stepIndex' => $stepIndex,
                // 355.13 — ce qu'il reste à désigner à ce rang, `null` sur une clause à cible
                // unique (`TargetRequirement` `#le-treizieme`).
                'remaining' => $requirement->remainingAfter(count($designated)),
                // 108.7 / 425.1 — voir `#privee`, et {@see TargetRequirement}
                // `#une-main-revelee-est-publique` : une main que la 425.3.a vient de présenter
                // « *to all players* » ne se masque pas, c'est la RÈGLE qui l'a ouverte.
                'private' => $requirement->hidesItsCandidates(),
                'actions' => $this->actions->forCandidates(
                    $stepIndex,
                    $this->targets->legalFor(
                        $board,
                        $item->controllerIndex,
                        $requirement,
                        // 359.3.f.1 — « *here* » parle de la SOURCE, et `instanceId` la désigne
                        // dans les deux cas : le carton sur la Chain pour une carte (328), l'objet
                        // qui n'a pas bougé pour une capacité (`ChainItem` `#zone`). Le premier
                        // n'est à aucune Location du Board, donc `legalFor()` `#source-introuvable`
                        // n'y admet rien — et aucune carte du corpus n'y tombe (`#ici-sans-carte`).
                        $item->instanceId,
                        $budget,
                        // 358.2 — ce qui est déjà dû, PLUS ce que les instructions suivantes
                        // devront au minimum (`#le-surcout-court`). Sans la seconde moitié, un
                        // premier choix abordable pourrait rendre le suivant sans candidate.
                        $committed + $this->cheapestElsewhere($board, $item, $requirements, $stepIndex, $budget),
                        // 355.9.b / 359.3.e.14 — « *with less Might than **it*** » compare à un
                        // objet désigné à un rang ANTÉRIEUR, donc la table figée voyage jusqu'ici.
                        // Elle est vide pour tout le reste, et c'est pourquoi le paramètre est
                        // optionnel plutôt qu'imposé aux vingt-deux appelants de `legalFor()`.
                        $this->chosenOn($item),
                        // 355.13 / 355.11 — les objets déjà retenus à CE rang : on ne les
                        // réoffre pas, et le premier pose la Location du groupe.
                        $designated,
                        // 811.1.d.2 — le Battlefield où la carte était cachée, ou `null`
                        // (`#la-borne-dune-carte-cachee`).
                        self::facedownBound($item),
                        // 421.1 — les Locations du fait (`#la-ou-le-fait-a-eu-lieu`).
                        self::eventLocations($board, $item),
                        // 808.1.d.3 (task-222) — `RiftboundTargetView` `#ici-apres-la-mort`.
                        notedSourceLocation: self::notedSourceLocation($board, $item),
                        // 383.4.e.2.a (task-227) — `RiftboundTargetView` `#parmi-les-objets-du-fait`.
                        eventLot: $item->identity->objects(),
                    ),
                    // 355.13 — « *including zero* » : la réponse « je m'arrête » est une entrée de
                    // la MÊME offre, en QUEUE pour que `first_legal_target` ne renonce pas par
                    // accident — le précédent exact de `predict:{rang}:keep` (437.1.a,
                    // {@see RiftboundPredictChoice}). Elle n'existe que pour une clause à
                    // `maximum` : ailleurs, s'arrêter n'est pas une réponse (355.8).
                    // 355.14 — et jamais AVANT le plancher : « *Ready 2 runes* » n'offre aucune
                    // façon de s'arrêter à une ({@see TargetRequirement} `#le-quinzieme`).
                    $requirement->mayStopAfter(count($designated)),
                ),
            ];
        }

        return null;
    }

    /**
     * <a id="n-designations-un-rang"></a>
     * **355.13 — ce rang a-t-il fini de désigner ?**
     *
     * Trois façons de répondre oui, et elles ne disent pas la même chose :
     *
     * | | Clause à cible unique | Clause « *up to N* » |
     * |---|---|---|
     * | résolue quand | `target:{rang}` est posé | le contrôleur a répondu `done`, ou N objets sont retenus |
     * | zéro désignation | impossible (355.8) | **une réponse** (355.13, « *including zero* ») |
     *
     * La fermeture explicite est une clef à elle (`target:{rang}:done`) et non une valeur
     * fabriquée dans la table des désignations : un rang fermé à zéro cible et un rang qu'on n'a
     * pas encore posé rendraient tous deux une liste vide, et ce sont les deux réponses opposées
     * — la distinction qu'`.agent/routing.md` tient entre une clef absente et une clef vide.
     *
     * @param array<int, list<string>> $designations
     */
    private function isAnswered(
        ChainItem $item,
        int $stepIndex,
        TargetRequirement $requirement,
        array $designations,
    ): bool {
        if ($requirement->maximum === null) {
            return $item->choice(self::choiceKey($stepIndex)) !== null;
        }

        return $item->choice(self::doneKey($stepIndex)) !== null
            || count($designations[$stepIndex] ?? []) >= $requirement->maximum;
    }

    /**
     * **809.1.c / 358.2** — le surcoût minimum que les AUTRES instructions non résolues imposeront.
     *
     * Le minimum et pas le maximum, et c'est ce qui rend l'offre juste dans les deux sens : une
     * seconde instruction qui a une candidate gratuite ne doit rien retirer de la première, et une
     * qui n'en a aucune doit en retirer ce qu'elle coûtera de moins cher.
     *
     * <a id="le-minimum-est-exact"></a>
     * **Il est calculé à `committed: 0` et c'est exact** : le prédicat est décroissant
     * (`DeflectBudget` `#monotone`), donc une candidate écartée à zéro l'est à tout prix — le
     * minimum sur ce qui reste admis EST le minimum sur ce qui est payable.
     *
     * @param array<int, TargetRequirement> $requirements
     */
    private function cheapestElsewhere(
        Boardgame $board,
        ChainItem $item,
        array $requirements,
        int $skip,
        ?DeflectBudget $budget,
    ): int {
        $total = 0;

        $designations = $this->designationsOn($item);

        foreach ($requirements as $stepIndex => $requirement) {
            if ($stepIndex === $skip || $this->isAnswered($item, $stepIndex, $requirement, $designations)) {
                continue;
            }

            // 355.13 — « *including zero* » : le MINIMUM qu'une clause « *up to N* » imposera est
            // zéro, puisque le contrôleur a le droit de ne désigner personne. Lui compter la
            // candidate la moins chère retirerait de l'offre une première cible que rien n'oblige
            // à payer (`#le-minimum-est-exact`).
            //
            // 355.14 — une clause à PLANCHER tombe dans le cas ordinaire et compte UNE candidate,
            // ce qui reste un minimum vrai : elle en désignera N, mais aucune de ses occupantes
            // (« *Ready N runes* ») ne porte de surcoût de `[Deflect]`, donc resserrer le nombre
            // n'aurait aucun occupant à corriger.
            if ($requirement->mayDesignateNone()) {
                continue;
            }

            $total += $this->cheapestOf($board, $item->controllerIndex, $this->targets->legalFor(
                $board,
                $item->controllerIndex,
                $requirement,
                $item->instanceId,
                $budget,
                // 811.1.d.2 — la même borne qu'à l'offre : un minimum calculé sur des candidates
                // que la règle exclut renchérirait une carte qui ne peut pas les viser.
                boundLocation: self::facedownBound($item),
                eventLocations: self::eventLocations($board, $item),
                eventLot: $item->identity->objects(),
            ), $board->findCard((string) $item->instanceId)?->cardId);
        }

        return $total;
    }

    /**
     * **809.1.b.2** — la plus petite Deflect Value de cette liste de candidates, `0` si elle est
     * vide.
     *
     * `0` sur une liste vide n'est pas un aveu : une instruction sans candidate rend la carte
     * injouable par la 355.8, et c'est ce refus-là qui doit parler — pas un surcoût inventé.
     *
     * @param list<array<string, mixed>> $candidates
     */
    private function cheapestOf(Boardgame $board, int $controllerIndex, array $candidates, ?string $payingCardId = null): int
    {
        $cheapest = null;

        foreach ($candidates as $candidate) {
            $value = $this->deflect->valueOf(
                $board,
                $controllerIndex,
                $board->findCard((string) $candidate['instanceId']),
                $payingCardId,
            );

            $cheapest = $cheapest === null ? $value : min($cheapest, $value);
        }

        return $cheapest ?? 0;
    }

    /**
     * **355.10.d.2** — pose tous les choix qui n'en sont pas : une instruction à cible unique est
     * résolue sur place, sans qu'un pas ne s'insère (`#une-reponse`).
     *
     * Appelée juste après la 354, donc **avant** le calcul du Total Cost (356) et le paiement (357),
     * ce qui est l'ordre du Process of Play. Elle s'arrête à la première instruction qui offre un
     * vrai choix : les suivantes seront posées au pas d'après, une fois celle-là tranchée — la
     * 355.16 interdit de faire des choix qui rendraient la suite illégale, et le seul moyen de ne
     * pas y contrevenir est de ne pas décider en avance de ce qu'on n'a pas encore demandé.
     */
    public function resolveObviousChoices(Boardgame $board, ChainItem $item, ?DeflectBudget $budget = null): void
    {
        $requirements = $this->requirementsOf($board, $item);

        foreach ($requirements as $stepIndex => $requirement) {
            if ($this->isAnswered($item, $stepIndex, $requirement, $this->designationsOn($item))) {
                continue;
            }

            // 809.1.c — le cumul est relu à CHAQUE tour de boucle et non une fois d'avance : le
            // choix qu'on vient de poser renchérit les suivants (`#le-surcout-court`).
            $legal = $this->targets->legalFor(
                $board,
                $item->controllerIndex,
                $requirement,
                $item->instanceId,
                $budget,
                $this->committedSurchargeOn($board, $item)
                    + $this->cheapestElsewhere($board, $item, $requirements, $stepIndex, $budget),
                // 355.9.b — voir `outstanding()` : la borne d'une Might peut nommer un rang
                // antérieur, et `resolveObviousChoices()` avance rang par rang comme lui.
                $this->chosenOn($item),
                // 811.1.d.2 — la borne d'une carte jouée depuis la face cachée
                // (`#la-borne-dune-carte-cachee`). Sans elle, la 355.10.d.2 poserait « la seule
                // cible légale » sur un objet que la règle exclut.
                boundLocation: self::facedownBound($item),
                eventLocations: self::eventLocations($board, $item),
                notedSourceLocation: self::notedSourceLocation($board, $item),
                eventLot: $item->identity->objects(),
            );

            // 355.13 / 355.10.d.2 — une clause « *up to N* » dont AUCUNE candidate n'est légale
            // n'a plus qu'une réponse, `done` : elle est posée sans qu'un pas s'insère, exactement
            // comme une cible unique. Avec au moins une candidate, la question en a deux (celle-ci
            // ou `done`) et elle se pose.
            if ($requirement->maximum !== null) {
                if ($legal !== []) {
                    return;
                }

                $this->recordDone($item, $stepIndex);

                continue;
            }

            if (count($legal) !== 1) {
                return;
            }

            $this->record($item, $stepIndex, (string) $legal[0]['instanceId']);
        }
    }

    /**
     * **355.5 / 355.15** — le choix est posé sur l'item, et il ne changera plus.
     *
     * Un second appel pour le même rang est refusé par `ChainItem::choose()` lui-même, qui porte la
     * 355.15 : c'est là que la règle vit, et la répéter ici en ferait une seconde implémentation.
     */
    public function record(ChainItem $item, int $stepIndex, string $instanceId): void
    {
        // 355.13 — la N-ième désignation d'un même rang porte son ordinal, parce que la 355.15
        // interdit d'écraser une clef posée et qu'écraser serait exactement ce qu'un rang unique
        // ferait (`#n-designations-un-rang`).
        $ordinal = count($this->designationsOn($item)[$stepIndex] ?? []);

        $item->choose(
            $ordinal === 0 ? self::choiceKey($stepIndex) : self::ordinalKey($stepIndex, $ordinal),
            $instanceId,
        );
    }

    /**
     * **355.13** — le contrôleur s'arrête : ce rang ne désignera plus rien.
     *
     * La valeur est un booléen et jamais une chaîne, ce qui suffit à la tenir hors des deux
     * lectures de désignations ({@see chosenOn()}, {@see ChainItem::chosenTargets()}) : les deux
     * filtrent sur `is_string`, donc une fermeture n'est jamais criée comme un `chosen` (355.8).
     */
    public function recordDone(ChainItem $item, int $stepIndex): void
    {
        $item->choose(self::doneKey($stepIndex), true);
    }

    /**
     * Les cibles déjà figées sur cet item, prêtes pour `EffectExecutor::execute()`.
     *
     * Lues sur les **clefs de l'item** et pas sur les instructions de la carte, ce qui est la seule
     * lecture qui reste juste si le corpus bouge entre le choix et la résolution : ce qui a été
     * choisi est un fait de la partie (`ChainItem` `#choices`), pas une dérivation.
     *
     * @return array<int, string>
     */
    public function chosenOn(ChainItem $item): array
    {
        $chosen = [];

        foreach ($this->designationsOn($item) as $rank => $designations) {
            if ($designations !== []) {
                $chosen[$rank] = $designations[0];
            }
        }

        return $chosen;
    }

    /**
     * **355.13 / 355.15 — TOUTES les cibles figées, clefées par le rang du pas.**
     *
     * Le pluriel de {@see chosenOn()}, et l'écart entre les deux est celui qu'une clause « *up to
     * N* » ouvre : un rang porte de zéro à N objets. Les lecteurs qui n'en veulent qu'UN — la
     * borne de Might d'un rang antérieur, le propriétaire d'un `channel`, la remise d'une
     * activation — gardent le premier, et c'est exact : aucun de leurs occupants au corpus ne
     * référence un rang multiple, et prendre le premier est la seule lecture qu'un texte de carte
     * puisse vouloir dire par « *it* ».
     *
     * Les désignations d'un rang sont rendues **dans l'ordre où elles ont été faites**, ce qui est
     * l'ordre des ordinaux et non celui du tableau `choices` : un snapshot relu ne garantit pas
     * l'ordre d'insertion d'une table JSON.
     *
     * @return array<int, list<string>>
     */
    public function designationsOn(ChainItem $item): array
    {
        $prefix = self::CHOICE_PREFIX . ':';
        $byRank = [];

        foreach ($item->choices() as $key => $value) {
            // La clef est cast plutôt que testée : PHP recoerce une clef numérique en entier au
            // décodage d'un snapshot, et `str_starts_with()` refuserait un `int`. Aucune clef de
            // choix n'est numérique aujourd'hui (`location`, `target:0`), et le cast est ce qui
            // garde la boucle vraie si l'une le devenait.
            $key = (string) $key;

            if (!str_starts_with($key, $prefix) || !is_string($value)) {
                continue;
            }

            // Le découpage vit sur `ChainItem` avec le préfixe (`ChainItem` `#un-rang-porte-n-designations`) :
            // deux façons de lire un même `choices` auraient fini par ne plus s'accorder sur ce
            // qu'est une désignation.
            [$rank, $ordinal] = ChainItem::rankAndOrdinal(substr($key, strlen($prefix)));

            if ($rank !== null) {
                $byRank[$rank][$ordinal] = $value;
            }
        }

        // 359.3.e.14 (task-168) — l'objet qu'un `create_token` CITÉ vient de produire est rendu au
        // rang qui l'a créé (`EffectExecutor` `#le-token-cite`) : ce n'est pas une désignation de
        // l'étape 2, donc il ne remplace jamais une désignation du même rang — aucun rang n'a les deux.
        $created = [];
        foreach ($item->choices() as $key => $value) {
            [$rank, $ordinal] = ChainItem::createdRankAndOrdinal((string) $key);

            if ($rank !== null && is_string($value) && !isset($byRank[$rank])) {
                // 440 (task-170) — un rang peut en avoir créé N (`EffectExecutor` `#n-tokens`).
                $created[$rank][$ordinal] = $value;
            }
        }
        foreach ($created as $rank => $values) {
            $byRank[$rank] = $values;
        }

        $designations = [];
        foreach ($byRank as $rank => $values) {
            ksort($values);
            $designations[$rank] = array_values($values);
        }

        return $designations;
    }

    /**
     * **355.8** — toutes les instructions de cette carte ont-elles au moins une cible légale ?
     *
     * Le filet de `#aucune`, posé là où `RiftboundPlayCardAction` commence à jouer une carte. Il
     * double le filtre de `RiftboundPlayableCards` exprès, et pour la raison que
     * `PlayCard::assertTiming()` double celui de `RiftboundTurnActions` : une liste peut être
     * contournée, une règle non.
     *
     * @throws TurnRuleViolationException
     */
    public function assertSatisfiable(
        Boardgame $board,
        int $seatIndex,
        string $cardId,
        ?DeflectBudget $budget = null,
        ?string $boundLocation = null,
    ): void {
        if ($this->satisfiable($board, $seatIndex, $cardId, $budget, $boundLocation)) {
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 355.8: "%s" has an instruction with no legal target, so it cannot be put on the Chain.',
            $cardId,
        ), '355.8', RefusalCode::NoLegalTarget);
    }

    /**
     * La même question sans exception — ce que l'énumération consulte avant d'offrir une carte.
     *
     * Une carte sans effet compilé, ou dont l'effet ne cible pas, est satisfaisable par vacuité :
     * c'est le cas de tout le corpus jouable d'avant cette tranche.
     */
    public function satisfiable(
        Boardgame $board,
        int $seatIndex,
        string $cardId,
        ?DeflectBudget $budget = null,
        ?string $boundLocation = null,
    ): bool {
        $compilation = $this->effects->compile($cardId);

        // <a id="par-mode"></a>
        // **355.3 avant 355.8 — une carte MODALE est satisfaisable si l'UN de ses modes l'est.**
        //
        // Tant que le rang n'est pas figé, `compile()` ne rend aucun pas ({@see ModeQuestion}
        // `#pourquoi-pas-un-pas`), donc la boucle ci-dessous ne verrait aucune cible et offrirait la
        // carte sur un plateau où **aucun** mode ne peut être joué — une offre fausse, ce que
        // `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource` interdit d'un mot. Le contrôleur choisit
        // son mode APRÈS avoir annoncé (étape 2), donc ce qui rend l'annonce légale est qu'**au
        // moins une** branche ait ses cibles ; c'est la 355.8 lue par mode et non un assouplissement.
        //
        // Le refus reste doublé à l'exécution : le mode retenu recompile en pas ordinaires, et une
        // branche dont la cible a disparu entre-temps retombe sur la 359.3.e.6.
        if ($compilation->mode !== null) {
            foreach (array_keys($compilation->mode->modes) as $rank) {
                // 355.3 (task-227) — un mode dont la condition est fausse ne rend pas l'annonce légale
                // (`ModeQuestion` `#un-mode-garde`) : la carte est encore en main, sans sujet.
                if (($compilation->mode->conditions[$rank] ?? null)?->isSatisfiedBy($board, $seatIndex, null) === false) {
                    continue;
                }

                if ($this->satisfiableWithMode($board, $seatIndex, $cardId, $rank, $budget, $boundLocation)) {
                    return true;
                }
            }

            return false;
        }

        $cheapest = 0;

        // 824.1.c — le seuil d'un `[Level N]` de sort est lu sur le plateau de la question
        // (`CompiledEffect` `#un-pas-garde`) : sous le seuil, son instruction n'a rien à désigner.
        foreach ($compilation->effect?->targetRequirements($board, $seatIndex) ?? [] as $requirement) {
            // <a id="ici-sans-carte"></a>
            // **Aucune source n'est passée, et c'est exact** : la question porte sur une carte
            // **en main**, qui n'a ni instance sur le Board ni Location (108.7). Un « *here* » y
            // serait sans référent (359.3.f.1) — et il n'y en a aucun, mesuré : les **106**
            // `is_at_my_battlefield` du corpus vivent tous dans une capacité (`triggered` 75,
            // `static` 29, `activated` 2), et `compile()` `#une-capacite` n'accumule les pas
            // d'aucune des trois. Un test daté le tient sur le corpus entier plutôt qu'ici.
            // <a id="jusqu-a-n-nest-jamais-injouable"></a>
            // 355.13 — « *If they choose zero, the spell or ability can be played without any
            // targets* » : une clause « *up to N* » ne rend JAMAIS la carte injouable, donc la
            // 355.8 ne s'applique pas à elle. Elle ne renchérit rien non plus, zéro cible étant une
            // réponse (`cheapestElsewhere()`).
            // 355.14 — un PLANCHER referme la porte : « *Ready 2 runes* » exige une candidate comme
            // n'importe quelle cible unique ({@see TargetRequirement} `#zero-est-une-reponse`).
            if ($requirement->mayDesignateNone()) {
                continue;
            }

            $legal = $this->targets->legalFor(
                $board,
                $seatIndex,
                $requirement,
                null,
                $budget,
                // 811.1.d — « *A card cannot be played from Hidden if it is a spell with no valid
                // targets under these restrictions* ». La 355.8 est donc lue SOUS la borne, et
                // c'est cette phrase-là qui rend le refus exact plutôt que trop permissif.
                boundLocation: $boundLocation,
                payingCardId: $cardId,
            );

            // 355.8 / 355.14 (task-156) — un PLANCHER de N exige N candidates DISTINCTES : « *two
            // friendly units each* » ne se joue pas sur une seule (`#exactement-n` chez le
            // compilateur). Une clause à cible unique en exige une, ce que `[]` disait seul.
            if ($legal === [] || count($legal) < ($requirement->minimum ?? 1)) {
                return false;
            }

            $cheapest += $this->cheapestOf($board, $seatIndex, $legal, $cardId);
        }

        // 358.2 / 809.1.c — chaque instruction a une candidate, et il reste à savoir si la MOINS
        // chère de chacune tient ensemble. Un `Falling Star` qui peut taxer 1 sur chacun de ses deux
        // pas en doit 2, et une carte offerte pour la moitié du prix serait une carte qu'on ne peut
        // pas finir de jouer (`#le-surcout-court`).
        return $cheapest === 0 || ($budget !== null && $budget->affords($cheapest));
    }

    /**
     * 355.3 / 355.8 — la même question, posée d'une **branche** que le contrôleur pourrait prendre.
     *
     * Elle recompile la carte avec le rang figé et retombe sur la boucle ordinaire : c'est le même
     * lecteur et le même `legalFor()`, donc l'offre et l'énumération ne peuvent pas diverger
     * (`#jamais-deux-listes` appliqué à un mode).
     *
     * <a id="deux-appelants"></a>
     * **Elle est PUBLIQUE depuis la task-96, et le second appelant est l'offre de MODES.**
     * `satisfiable()` demande « *au moins une* branche est-elle jouable ? » pour autoriser
     * l'annonce ; {@see RiftboundModeChoice} `#un-mode-injouable-nest-pas-offert` demande
     * « *laquelle* ? » pour n'offrir que celles-là. Deux questions, un seul lecteur — les écrire
     * séparément aurait fait offrir un mode que l'annonce n'avait pas fondé.
     */
    public function satisfiableWithMode(
        Boardgame $board,
        int $seatIndex,
        string $cardId,
        int $rank,
        ?DeflectBudget $budget,
        ?string $boundLocation = null,
    ): bool {
        $choices = [RiftboundEffectCompiler::MODE_CHOICE_KEY . RiftboundEffectCompiler::ROOT_MODE_STEP => $rank];
        $cheapest = 0;

        $requirements = $this->effects->compile($cardId, $choices)->effect?->targetRequirements($board, $seatIndex);

        foreach ($requirements ?? [] as $requirement) {
            // 355.13 — voir `#jusqu-a-n-nest-jamais-injouable` : une clause « *up to N* » ne rend
            // aucun mode injouable, la 355.8 ne s'appliquant pas à elle. Un PLANCHER (355.14) en
            // rend un injouable comme n'importe quelle cible unique.
            if ($requirement->mayDesignateNone()) {
                continue;
            }

            $legal = $this->targets->legalFor(
                $board,
                $seatIndex,
                $requirement,
                null,
                $budget,
                // 811.1.d — « *A card cannot be played from Hidden if it is a spell with no valid
                // targets under these restrictions* ». La 355.8 est donc lue SOUS la borne, et
                // c'est cette phrase-là qui rend le refus exact plutôt que trop permissif.
                boundLocation: $boundLocation,
                payingCardId: $cardId,
            );

            if ($legal === []) {
                return false;
            }

            $cheapest += $this->cheapestOf($board, $seatIndex, $legal, $cardId);
        }

        return $cheapest === 0 || ($budget !== null && $budget->affords($cheapest));
    }

    /**
     * **403.3 — cette CAPACITÉ a-t-elle au moins une cible légale par instruction ?**
     *
     * <a id="la-402-3-a-un-producteur"></a>
     * ## Le pendant de la 355.8, et il a attendu quinze tasks
     *
     * La règle est explicite — « *If legal options are not available for an Activated Ability, it
     * is not legal to activate it* » — et la task-29 tranche 1 l'avait nommée **sans sujet** :
     * « *la 403.3 sans sujet (aucune activation compilable du corpus ne cible)* ». Sa tranche 2 a
     * fait entrer les `[Equip]` (818), donc quarante activations qui ciblent (818.1.b.1) — et le
     * trou est resté **inatteignable** pour une seule raison : `FirstPlayThenFirstMovePolicy`
     * `#never-activates`, aucun siège CPU n'activait jamais.
     *
     * **La task-44 le rend atteignable en faisant NOTER les activations**, et il s'est manifesté
     * comme un **plantage** et non comme un silence — mesuré sur `Fiora Champion Deck` /
     * `Garen Proving Grounds`, graine 1 : un `[Equip]` offert alors qu'aucune unité amie n'est sur
     * le Board pose son item, la 403.2 ouvre un rang de cible à **zéro candidate**, et plus rien ne
     * peut avancer — `RiftboundActivateAction` rendait la main sur `outstanding() !== null` pendant
     * que `RiftboundPlayCardAction::pendingTargets()` lisait `['actions'] === []` et laissait le
     * moteur tomber sur le paiement, qui levait à son tour. **Deux lecteurs du même fait qui ne
     * répondaient pas la même chose**, ce que `#jamais-deux-listes` nomme ailleurs — et la cause
     * n'était ni l'un ni l'autre : c'est l'offre qui n'aurait pas dû énumérer cette activation.
     *
     * <a id="la-source-est-sur-le-board"></a>
     * ## Ce qui la distingue de `satisfiable()`, et ce n'est pas seulement l'index
     *
     * Une carte en main n'a ni instance sur le Board ni Location (`#ici-sans-carte`), donc la 355.8
     * se demande **sans source**. Une capacité, elle, a une source qui n'a pas bougé (377.3.a.1) et
     * qui est *quelque part* : son `instanceId` est donc passé à `legalFor()`, ce qui rend le
     * « *here* » de la 359.3.f.1 lisible — les **deux** `is_at_my_battlefield` que le corpus porte
     * dans une capacité `activated` en dépendent, et les omettre offrirait une activation dont
     * aucune candidate ne serait à la bonne Location.
     *
     * **Aucun budget de Deflect ne s'y applique** : la 809.1.c taxe qui **joue une carte** (356.2),
     * et `RiftboundPlayableCards` `#pas-pour-une-capacite` le dit déjà de l'autre côté.
     *
     * Une capacité qui ne cible rien est satisfaisable **par vacuité**, comme une carte — c'est le
     * cas des 105 `exhaust:self` du corpus.
     */
    /**
     * **403.3 — la même question avec exception**, posée là où l'activation commence.
     *
     * Le doublon volontaire d'`assertSatisfiable()` et pour la raison qu'il énonce : « *une liste
     * peut être contournée, une règle non* ». Il est posé **avant** que `PlayCard::activate()` ne
     * pose l'item — la 358.5 dit « défaire », ce moteur préfère ne pas faire (`PlayCard` `#avant`)
     * —, et c'est ce qui l'empêche de laisser derrière lui l'item que cette tranche a mesuré :
     * Pending, avec un rang de cible à zéro candidate, que plus aucun pas ne pouvait finir.
     *
     * @throws TurnRuleViolationException
     */
    public function assertSatisfiableAbility(
        Boardgame $board,
        int $seatIndex,
        string $cardId,
        int $abilityIndex,
        string $sourceInstanceId,
    ): void {
        if ($this->satisfiableAbility($board, $seatIndex, $cardId, $abilityIndex, $sourceInstanceId)) {
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 403.3: ability #%d of "%s" has no legal target, so it cannot be activated.',
            $abilityIndex,
            $cardId,
        ), '403.3', RefusalCode::NoLegalTarget);
    }

    /**
     * **403.3** — cette capacité a-t-elle de quoi être activée ?
     *
     * @param array<string, mixed> $choices 355.15 — un mode figé (`#une-capacite-modale`)
     */
    public function satisfiableAbility(
        Boardgame $board,
        int $seatIndex,
        string $cardId,
        int $abilityIndex,
        string $sourceInstanceId,
        AbilitySection $section = AbilitySection::RulesText,
        array $choices = [],
    ): bool {
        $compilation = $this->effects->compileAbility($cardId, $abilityIndex, $section, $choices);

        // <a id="une-capacite-modale"></a>
        // 355.3 avant 403.3 — une capacité MODALE s'active si l'UN de ses modes le peut (`#par-mode`
        // lu pour une capacité, task-154 — `Udyr, Wildman`). Un mode qu'elle a déjà pris CE tour
        // n'en est pas un quand la carte l'écrit (`ModeQuestion` `#pas-deux-fois-par-tour`) : les
        // quatre pris, l'activation n'est plus offerte (355.16).
        if ($compilation->mode !== null) {
            foreach (array_keys($compilation->mode->modes) as $rank) {
                if ($this->abilityModeIsOpen($board, $seatIndex, $cardId, $abilityIndex, $sourceInstanceId, $section, $compilation->mode, $rank)) {
                    return true;
                }
            }

            return false;
        }

        $requirements = $compilation->effect?->targetRequirements() ?? [];

        foreach ($requirements as $requirement) {
            // 355.13 — voir `#jusqu-a-n-nest-jamais-injouable` : la 403.3 refuse une activation
            // « *if legal options are not available* », et zéro cible EST une option légale. Un
            // PLANCHER (355.14) en fait à nouveau une option qui doit exister.
            if ($requirement->mayDesignateNone()) {
                continue;
            }

            if ($this->targets->legalFor($board, $seatIndex, $requirement, $sourceInstanceId) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * **355.3 / 403.3 — ce mode d'une capacité modale est-il offrable ?** Pas déjà pris ce tour quand
     * la carte le borne ainsi, et ses cibles existent (355.8) — le lecteur UNIQUE que l'offre
     * d'activation et l'offre de modes consultent (`RiftboundModeChoice`
     * `#un-mode-de-capacite-est-filtre`).
     */
    public function abilityModeIsOpen(
        Boardgame $board,
        int $seatIndex,
        string $cardId,
        int $abilityIndex,
        string $sourceInstanceId,
        AbilitySection $section,
        ModeQuestion $question,
        int $rank,
    ): bool {
        // <a id="un-mode-par-exemplaire"></a>
        // 355.3 / 136.2.c (task-190) — « *Choose one you haven't chosen this turn* » borne CHAQUE
        // exemplaire de la capacité : une source qui la porte N fois peut retenir un même mode N fois
        // par tour, un par exemplaire. Les exemplaires sont identiques, donc le registre compte et ne
        // dit pas lequel a servi — toute suite dont chaque mode tient sous N se répartit entre eux.
        if ($question->notChosenThisTurn
            && $board->turnLedger()->modeChoices($sourceInstanceId, $abilityIndex, $rank) >= $this->copiesOf($board, $sourceInstanceId, $section)
        ) {
            return false;
        }

        return $this->satisfiableAbility(
            $board,
            $seatIndex,
            $cardId,
            $abilityIndex,
            $sourceInstanceId,
            $section,
            [RiftboundEffectCompiler::MODE_CHOICE_KEY . RiftboundEffectCompiler::ROOT_MODE_STEP => $rank],
        );
    }

    public static function choiceKey(int $stepIndex): string
    {
        return sprintf('%s:%d', self::CHOICE_PREFIX, $stepIndex);
    }

    /** 355.13 — la clef de la N-ième désignation d'un même rang (`#n-designations-un-rang`). */
    public static function ordinalKey(int $stepIndex, int $ordinal): string
    {
        return sprintf('%s:%d:%d', self::CHOICE_PREFIX, $stepIndex, $ordinal);
    }

    /** 355.13 — la clef qui dit « ce rang ne désignera plus rien » (`#n-designations-un-rang`). */
    public static function doneKey(int $stepIndex): string
    {
        return sprintf('%s:%d:%s', self::CHOICE_PREFIX, $stepIndex, RiftboundTargetActions::DONE);
    }

    /**
     * <a id="la-borne-dune-cachee"></a>
     * **811.1.d.2 — la Location à laquelle cet item borne ses cibles**, ou `null`.
     *
     * Deux champs de l'item suffisent et **rien n'est stocké de plus** (⚖️ n°2 de la task-135) :
     * son `origin` (420.1.a, schéma 1.51) dit qu'il vient d'une face cachée, sa Location (355.15)
     * dit de LAQUELLE — la 811.1.d.1 l'y a forcée, donc les deux ensemble disent le Battlefield où
     * la carte était cachée.
     *
     * La chaîne rendue est celle de {@see RiftboundCardLocator}, la **même** que `collect()`
     * compose pour chaque candidate : en fabriquer une seconde forme ferait deux façons de nommer
     * un endroit, ce que `#jamais-deux-listes` refuse d'un nom comme d'une liste.
     */
    /**
     * <a id="la-ou-le-fait-a-eu-lieu"></a>
     * **421.1 / 383.4.a — les Locations que le FAIT nomme** (task-157, `Akali, Deadly Weapon`) :
     * l'origine du Move (`moved_from`, schéma 1.63) et la Location où l'objet du fait se trouve
     * maintenant, qui est sa destination. `null` quand le fait n'est pas un Move — la clause
     * `atEventLocations` n'a alors aucune candidate, ce que {@see RiftboundTargetView}
     * `#au-lieu-dun-designe` rend par une liste vide.
     *
     * @return list<string>|null
     */
    private static function eventLocations(Boardgame $board, ChainItem $item): ?array
    {
        $from = $item->facts->movedFrom();

        // 383.4.c / 383.4.d (task-208) — un fait de conquête ou de tenue nomme son BATTLEFIELD pour objet (`CombatProcess`,
        // `Holds`) : il est sa propre Location (199.1). « *another unit THERE* » (`Deceiver`) la lit.
        if ($from === null) {
            foreach ($board->battlefields() as $index => $battlefield) {
                if ($item->identity->instanceId !== null && $battlefield->card->instanceId === $item->identity->instanceId) {
                    return [RiftboundCardLocator::at(ZoneId::Battlefield, $index)];
                }
            }

            return null;
        }

        $object = $item->identity->instanceId ?? $item->instanceId;
        $to = $object === null ? null : $board->locationOf($object);

        return array_values(array_unique(array_filter([$from, $to], static fn (?string $l): bool => $l !== null)));
    }

    /**
     * 808.1.d.3 (task-222) — la Location que la mort de la source a NOTÉE (la clef `at` du fait), quand la source n'est
     * plus au Board ; `null` sinon (`RiftboundTargetView` `#ici-apres-la-mort`).
     */
    private static function notedSourceLocation(Boardgame $board, ChainItem $item): ?string
    {
        if ($item->instanceId === null || $board->locationOfDesignated($item->instanceId) !== null) {
            return null;
        }

        $at = $item->facts->at();

        return $at !== null && str_starts_with($at, ZoneId::Battlefield->value . ':') ? $at : null;
    }

    private static function facedownBound(ChainItem $item): ?string
    {
        // 811.1.d.2 (task-175) — la carte cachée ET la déclenchée de pose d'un permanent caché
        // (`ChainItem` `#le-battlefield-cache`), un seul lecteur.
        $at = $item->hiddenAt();

        if ($at === null && $item->origin === ZoneId::FacedownZone) {
            throw new \LogicException(sprintf(
                'Rule 811.1.d.1: chain item "%s" comes from a Facedown Zone and must name its Battlefield.',
                $item->instanceId,
            ));
        }

        return $at;
    }

    /**
     * Ce que l'item Pending doit choisir, rang par rang.
     *
     * **Recompilé depuis le corpus plutôt que relu du snapshot**, même argument que
     * `RiftboundPlayCardAction::resolve()` : la compilation est une fonction pure d'un `cardId`,
     * donc la recalculer rend la même réponse et ne peut pas se désynchroniser d'un état stocké. Ce
     * qu'un snapshot doit porter est ce qu'aucun calcul ne retrouve — ici, le **choix**.
     *
     * @return array<int, TargetRequirement>
     */
    private function requirementsOf(Boardgame $board, ChainItem $item): array
    {
        // 328 — le carton d'une carte jouée attend dans la zone de la Chain ; la source d'une
        // capacité, elle, n'a pas bougé (`ChainItem` `#zone`).
        //
        // <a id="deux-compilations"></a>
        // **Les deux branches ont une entrée depuis la task-29**, et l'ancien commentaire n'est plus
        // vrai : il disait « *seule la première branche a une entrée aujourd'hui* » parce qu'une
        // capacité **déclenchée** qui cible refuse sa carte (`RiftboundEffectCompiler`
        // `#cible-capacite`, 355.5.b). La 403.2 ouvre l'autre porte — une capacité **activée** fait
        // ses choix à l'étape 2 de son propre process, par son contrôleur, exactement comme une
        // carte — donc son item cible pour de bon.
        //
        // La chercher dans la seule Zone de la Chain la rendait introuvable, et le défaut aurait
        // été **silencieux** : `[]` se lit « cette capacité ne cible rien », donc elle aurait résolu
        // en visant `null` et n'aurait affecté personne (359.3.e.6), avec l'air de fonctionner.
        // C'est la lecture que `RiftboundPlayCardAction::resolving()` fait déjà en résolvant, et
        // les deux doivent la faire pareil.
        // <a id="la-troisieme-branche"></a>
        // 816.1.b / 821.1.c — une capacité **synthétisée** par un mot-clef n'a ni rang ni artefact,
        // donc ni l'une ni l'autre des deux branches ci-dessous ne la lisait : la seconde serait
        // allée chercher sa source dans la zone de la Chain, où une capacité n'est jamais, et
        // aurait rendu `[]` — c'est-à-dire « cette capacité ne cible rien », en silence. C'est la
        // MÊME lecture que `RiftboundPlayCardAction::resolving()` `#deux-compilations` fait déjà
        // pour résoudre, et les deux doivent la faire pareil : sans elle, l'attache de la 819
        // comme celle de la 821 résoudrait en visant `null` (359.3.e.6) avec l'air de fonctionner.
        // 812 — `synthesizesItsAbility()` et non « ce champ est-il posé ? » : un item de
        // `[Legion]` porte le mot-clef ET son rang, et c'est le rang qui le compile
        // ({@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword} `#ecrite-sur-la-carte`).
        if ($item->sourceKeyword?->synthesizesItsAbility() === true) {
            $source = $board->findCard($item->sourceInstanceId());

            return $source === null
                ? []
                : $this->effects->compileKeywordAbility($item->sourceKeyword, $source->cardId)
                    ->effect?->targetRequirements() ?? [];
        }

        // 355.15 / 393 — l'aiguillage vit sur l'item ({@see ChainItem} `#ladresse`), et il porte
        // les trois formes que ces branches distinguaient à la main : une carte, une capacité d'une
        // source vivante, et une capacité RETARDÉE — dont la source n'est nulle part, donc dont
        // aucune des deux lectures de carte n'aurait rendu autre chose que « ne cible rien », en
        // silence. `null` reste « la source a disparu du plateau », ce que la suite traitait déjà.
        $address = $item->effectAddress($board);

        if ($address === null) {
            return [];
        }

        // 824.1.c (task-180, ⚖️ n°1 en A) — un pas gardé par un `[Level N]` n'est demandé que si son
        // contrôleur tient le seuil à l'instant de la question (`CompiledEffect` `#un-pas-garde`).
        return self::withTheEventObjectExcluded($item, $this->cappedByMight(
            $board,
            $item,
            $this->effects->compileAt($address, $item->delayedStepIndex)
                ->effect?->targetRequirements($board, $item->controllerIndex) ?? [],
        ));
    }

    /**
     * <a id="lobjet-du-fait-exclu"></a>
     * **383.4.a — « *ANOTHER unit* » que l'objet du fait** (`Star Spring`, task-187) : l'exclusion
     * compilée sans instance est liée ici à l'objet que l'identité de l'item nomme
     * ({@see \App\Plugin\Riftbound\Game\Play\TargetExclusion} `#lobjet-du-fait`). Un item sans fait
     * n'exclut personne.
     *
     * @param array<int, TargetRequirement> $requirements
     *
     * @return array<int, TargetRequirement>
     */
    private static function withTheEventObjectExcluded(ChainItem $item, array $requirements): array
    {
        foreach ($requirements as $stepIndex => $requirement) {
            if ($requirement->excludes?->eventObject === true) {
                $requirements[$stepIndex] = $requirement->withExclusion($requirement->excludes->boundTo($item->identity->instanceId));
            }
        }

        return $requirements;
    }

    /**
     * <a id="au-plus-sa-might"></a>
     * **355.14.c — « *up to, and not exceeding, the initial amount of damage available* »** (`Alpha
     * Strike`, task-186) : une clause bornée par la Might de celui qui frappe reçoit son maximum ICI,
     * à la question, sur la Might COURANTE de l'objet que son rang a désigné
     * ({@see TargetRequirement} `#au-plus-sa-might`). Un frappeur pas encore désigné ou parti ne
     * laisse rien désigner (359.3.f.2.a).
     *
     * @param array<int, TargetRequirement> $requirements
     *
     * @return array<int, TargetRequirement>
     */
    private function cappedByMight(Boardgame $board, ChainItem $item, array $requirements): array
    {
        foreach ($requirements as $stepIndex => $requirement) {
            if ($requirement->atMostMightOfStep === null) {
                continue;
            }

            $dealer = $this->designationsOn($item)[$requirement->atMostMightOfStep][0] ?? null;
            $card = $dealer === null ? null : $board->findCard($dealer);
            $requirements[$stepIndex] = $requirement->withMaximum(
                $card === null ? 0 : ($this->might->of($board, $card) ?? 0),
            );
        }

        return $requirements;
    }

    /** `#un-mode-par-exemplaire` — un Effect Text ou une capacité accordée vient d'un autre texte, une fois. */
    private function copiesOf(Boardgame $board, string $sourceInstanceId, AbilitySection $section): int
    {
        $source = $board->findCard($sourceInstanceId);

        return $section === AbilitySection::RulesText && $source !== null
            ? TextCopies::of($board, $source, $this->printed)
            : 1;
    }
}
