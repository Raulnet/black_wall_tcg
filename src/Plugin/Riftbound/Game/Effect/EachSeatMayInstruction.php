<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;

/**
 * **« *You and each opponent may play a Gold gear token exhausted. For each opponent who did, you
 * play a Gold gear token exhausted.* »** (`Card Sharp`, task-171) — un oui/non PAR SIÈGE, et ce que
 * le « oui » d'un adversaire rapporte au contrôleur.
 *
 * ```
 * 383.3.a.3. … the controller of the ability makes the decision … on resolution.
 * 411.1.     Game Actions may be the responsibility of up to one player.
 * 303.2.a.   … starting with the Turn Player and proceeding in Turn Order.
 * ```
 *
 * <a id="un-oui-par-siege"></a>
 * ## Une question par siège, à un rang
 *
 * La forme de {@see ForEachInstruction} (`#n-questions-a-un-rang`, task-151) posée sur les SIÈGES
 * et non sur les membres d'une population : la boucle d'`EffectExecutor::execute()` s'arrête sur ce
 * rang, `PlayCard` demande au PREMIER siège qui n'a pas répondu — dans l'ordre du tour à partir du
 * Turn Player (303.2.a), la stance d'`EachSeatKeepsInstruction` —, sous l'arrêt `ResolutionCost` de
 * la 83, et la réponse (`rescost:accept:{source}` / `rescost:decline:{source}`) est figée dans les
 * choix de l'item sous `eachseat:{rang}:{siège}` (`choiceKey()`, opaque, 355.15). La question va au
 * siège qui décide (411.1), comme celle d'un « *unless its controller* » (`PlayCard`
 * `#la-question-a-lautre-siege`).
 *
 * <a id="pour-chaque-adversaire-qui-la-fait"></a>
 * ## « *For each opponent who did* » se paie au « oui » de l'adversaire
 *
 * `$then` s'exécute au nom du siège qui accepte (sa Gold gear) ; quand ce siège n'est pas le
 * contrôleur, `$forEachOpponentWhoDid` s'exécute aussitôt au nom du contrôleur (« *you play* »).
 * L'ordre diffère de l'impression — tous les « may » puis les jetons comptés — et l'écart n'est pas
 * observable : aucun déclenchement ne se lit entre deux pas d'une même résolution (les faits sont
 * relevés à la fin du pas), et aucune instruction de la carte ne lit le plateau entre les deux.
 *
 * **« *opponent* » est lu sur la GRAMMAIRE et non sur l'artefact**, et c'est nommé : le
 * `ForEachChoiceEffectNode` (`matchingOption: did`) ne porte aucun rôle, et son parseur
 * (`SequenceEffectParser::tryParseEachPlayerOptionalThenForEachWhoDid()`) documente qu'il ne compte
 * que les ADVERSAIRES — « *self is excluded by "each opponent" in the sentence's own wording* ».
 * Le compilateur ne lit la paire que sous cette forme exacte, la seule du corpus.
 */
final readonly class EachSeatMayInstruction implements CompiledInstruction
{
    /**
     * @param list<EffectStep> $then                  ce que le « oui » d'un siège fait, à son nom
     * @param list<EffectStep> $forEachOpponentWhoDid ce que le « oui » d'un adversaire rapporte au
     *                                                contrôleur, à son nom
     */
    public function __construct(
        public array $then,
        public array $forEachOpponentWhoDid,
    ) {
        if ($then === []) {
            throw new \LogicException('Rule 383.3.a.3: "each player may" offers something.');
        }
    }

    /** La clef du choix figé d'un siège (`#un-oui-par-siege`). */
    public static function choiceKey(int $stepIndex, int $seatIndex): string
    {
        return sprintf('eachseat:%d:%d', $stepIndex, $seatIndex);
    }

    /** 303.2.a — le premier siège, dans l'ordre du tour à partir du Turn Player, qui n'a pas répondu. */
    public static function nextSeat(Boardgame $game, ChainItem $item, int $stepIndex): ?int
    {
        $seats = count($game->players());

        for ($offset = 0; $offset < $seats; ++$offset) {
            $seat = ($game->turnPlayerIndex() + $offset) % $seats;

            if ($item->choice(self::choiceKey($stepIndex, $seat)) === null) {
                return $seat;
            }
        }

        return null;
    }

    public function rule(): string
    {
        return '383.3.a.3';
    }

    public function label(): string
    {
        return 'each_seat_may';
    }

    /** `false` — chaque siège répond pour lui-même, personne ne désigne (411.1). */
    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
