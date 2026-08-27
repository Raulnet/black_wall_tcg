<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\RefusalCode;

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
 * siège attendu est le contrôleur de l'item Pending, que la question soit la 355.8 ou la 444.
 *
 * <a id="une-reponse"></a>
 * ## Une seule cible légale n'est pas une décision
 *
 * Même arbitrage que la 444 à solution unique (`PlayCard` `#un-pas`) et que la Location de la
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
final readonly class RiftboundTargetChoice
{
    /** 355 — le préfixe des clefs de choix d'un item (`#marque`). */
    public const CHOICE_PREFIX = 'target';

    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundTargetView $targets,
        private RiftboundTargetActions $actions,
    ) {
    }

    /**
     * **355.8** — l'instruction dont la cible reste à choisir, ou `null` s'il n'y en a plus.
     *
     * Rend le **premier** rang non résolu, dans l'ordre du texte (359.3.d), ce qui fait de chaque
     * cible un pas et une ligne de journal — voir `TargetView` `#un-pas`.
     *
     * @return array{item: ChainItem, stepIndex: int, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string, location: string}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        $item = $board->chain()->oldestPending();

        if ($item === null) {
            return null;
        }

        foreach ($this->requirementsOf($board, $item) as $stepIndex => $requirement) {
            if ($item->choice(self::choiceKey($stepIndex)) !== null) {
                continue;
            }

            return [
                'item' => $item,
                'stepIndex' => $stepIndex,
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
                    ),
                ),
            ];
        }

        return null;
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
    public function resolveObviousChoices(Boardgame $board, ChainItem $item): void
    {
        foreach ($this->requirementsOf($board, $item) as $stepIndex => $requirement) {
            if ($item->choice(self::choiceKey($stepIndex)) !== null) {
                continue;
            }

            $legal = $this->targets->legalFor($board, $item->controllerIndex, $requirement, $item->instanceId);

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
        $item->choose(self::choiceKey($stepIndex), $instanceId);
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
        $prefix = self::CHOICE_PREFIX . ':';
        $chosen = [];

        foreach ($item->choices() as $key => $value) {
            // La clef est cast plutôt que testée : PHP recoerce une clef numérique en entier au
            // décodage d'un snapshot, et `str_starts_with()` refuserait un `int`. Aucune clef de
            // choix n'est numérique aujourd'hui (`location`, `target:0`), et le cast est ce qui
            // garde la boucle vraie si l'une le devenait.
            $key = (string) $key;

            if (str_starts_with($key, $prefix) && is_string($value)) {
                $chosen[(int) substr($key, strlen($prefix))] = $value;
            }
        }

        return $chosen;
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
    public function assertSatisfiable(Boardgame $board, int $seatIndex, string $cardId): void
    {
        if ($this->satisfiable($board, $seatIndex, $cardId)) {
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
    public function satisfiable(Boardgame $board, int $seatIndex, string $cardId): bool
    {
        foreach ($this->effects->compile($cardId)->effect?->targetRequirements() ?? [] as $requirement) {
            // <a id="ici-sans-carte"></a>
            // **Aucune source n'est passée, et c'est exact** : la question porte sur une carte
            // **en main**, qui n'a ni instance sur le Board ni Location (108.7). Un « *here* » y
            // serait sans référent (359.3.f.1) — et il n'y en a aucun, mesuré : les **106**
            // `is_at_my_battlefield` du corpus vivent tous dans une capacité (`triggered` 75,
            // `static` 29, `activated` 2), et `compile()` `#une-capacite` n'accumule les pas
            // d'aucune des trois. Un test daté le tient sur le corpus entier plutôt qu'ici.
            if ($this->targets->legalFor($board, $seatIndex, $requirement) === []) {
                return false;
            }
        }

        return true;
    }

    public static function choiceKey(int $stepIndex): string
    {
        return sprintf('%s:%d', self::CHOICE_PREFIX, $stepIndex);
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
        // `#cible-capacite`, 355.5.b). La 402.2 ouvre l'autre porte — une capacité **activée** fait
        // ses choix à l'étape 2 de son propre process, par son contrôleur, exactement comme une
        // carte — donc son item cible pour de bon.
        //
        // La chercher dans la seule Zone de la Chain la rendait introuvable, et le défaut aurait
        // été **silencieux** : `[]` se lit « cette capacité ne cible rien », donc elle aurait résolu
        // en visant `null` et n'aurait affecté personne (359.3.e.6), avec l'air de fonctionner.
        // C'est la lecture que `RiftboundPlayCardAction::resolving()` fait déjà en résolvant, et
        // les deux doivent la faire pareil.
        if ($item->sourceAbilityIndex !== null) {
            $source = $board->findCard($item->instanceId);

            return $source === null
                ? []
                : $this->effects->compileAbility($source->cardId, $item->sourceAbilityIndex, $item->sourceAbilitySection)
                    ->effect?->targetRequirements() ?? [];
        }

        $card = $board->chain()->zone->find($item->instanceId);

        if ($card === null) {
            return [];
        }

        return $this->effects->compile($card->cardId)->effect?->targetRequirements() ?? [];
    }
}
