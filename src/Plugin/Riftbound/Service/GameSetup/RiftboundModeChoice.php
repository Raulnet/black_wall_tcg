<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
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
 * (`.agent/moteur.md#plus-de-legalactions`).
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
 * rien à masquer — l'exact contraire du `detail` de la 422.1.a, dont les candidates sont une main
 * (108.7).
 */
final readonly class RiftboundModeChoice
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundModeActions $actions,
    ) {
    }

    /**
     * La question ouverte sur l'item Pending, ou `null`.
     *
     * @return array{item: ChainItem, stepIndex: int, actions: list<array{id: string, type: string, rule: string, stepIndex: int, rank: int, steps: list<string>}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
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
            'actions' => $this->actions->forModes($question->stepIndex, $question->modes),
        ];
    }

    /**
     * 355.15 — le rang retenu entre dans `choices`, et n'en ressort plus.
     *
     * `ChainItem::choose()` refuse d'écraser une clef déjà posée, donc c'est la règle qui garde
     * l'immuabilité et non un contrôle écrit ici.
     */
    public function record(ChainItem $item, int $stepIndex, int $rank): void
    {
        $item->choose(RiftboundEffectCompiler::MODE_CHOICE_KEY . $stepIndex, $rank);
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
        if ($item->sourceKeyword !== null) {
            // 816.1.b — la capacité que la règle écrit ne porte aucun mode : elle tue sa source,
            // et c'est tout. Le dire ici plutôt que de laisser passer garde les trois lecteurs
            // alignés sans qu'un `null` de compilation ait à valoir réponse.
            return null;
        }

        $isAbility = $item->kind === ChainItemKind::Ability;

        $card = $isAbility
            ? $board->findCard($item->instanceId)
            : $board->chain()->zone->find($item->instanceId);

        if ($card === null) {
            return null;
        }

        $compilation = $isAbility
            ? $this->effects->compileAbility(
                $card->cardId,
                (int) $item->sourceAbilityIndex,
                $item->sourceAbilitySection,
                $item->choices(),
            )
            : $this->effects->compile($card->cardId, $item->choices());

        return $compilation->mode;
    }
}
