<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="go-solo"></a>
 * `go_solo` — cyberpunk E8/2.22, 11.29.1: « Pay this Legend's cost to play it as a ready Unit. It can attack this turn.
 * If it leaves the field, remove it from the game. » An action of the Main Phase, beside `play_legend` (4.5): a Legend
 * with {Go Solo} may be played either way (FAQ A11, A24, A279).
 *
 * Offered for each Legend of the Legends area that is **face up** (its keyword is known: 3.4.1, ADR 0694; called this
 * turn or not, FAQ A8), ready or spent (FAQ A9), whose keyword line prints {Go Solo}, whose cost is not null (4.5.3),
 * and whose cost — plus what its Rival's lines make it pay more (« Rivals must pay +2 €$ to use {Go Solo} »,
 * `Persistents::useCost()`) — is payable **the Legend itself included** (FAQ A10: it may be spent for an Eddie to pay
 * its own {Go Solo}). The consequence is [`Turn\GoSolo`](../../Turn/GoSolo.php).
 */
final readonly class GoSoloRules implements ActionRules
{
    public function __construct(
        private Abilities $abilities,
        private CharacteristicsReader $cards,
        private Payment $payment,
        private Persistents $persistents,
    ) {
    }

    public function kinds(): array
    {
        return [ActionKind::GoSolo];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return array_map(
            static fn (CardInstance $legend): LegalAction => new LegalAction(ActionKind::GoSolo, [$legend->id]),
            Board::bodies($state->seat($seat), ZoneKind::Legends),
        );
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 1);
        if (null !== $arity) {
            return $arity;
        }
        $owner = $state->seat($seat);
        $id = $action->designates[0];
        $legend = Board::card($owner, ZoneKind::Legends, $id);
        if (null === $legend || null !== $legend->equippedTo) {
            return ActionVerdict::refuse('11.29.1', sprintf('%s is not a Legend of the Legends area.', $id));
        }
        if (!$legend->faceUp) {
            return ActionVerdict::refuse('5.7.4.1', sprintf('%s is face down: its keywords are not known.', $id));
        }
        if (!$this->printsGoSolo($legend->card)) {
            return ActionVerdict::refuse('11.29', sprintf('%s has no {Go Solo}.', $id));
        }
        $cost = $this->cards->characteristics($legend->card)->cost;
        if (null === $cost) {
            return ActionVerdict::refuse('4.5.3', sprintf('%s has a null cost: it cannot be played.', $id));
        }

        return $this->payment->shortfall($owner, self::cost($this->persistents, $state, $seat, $cost, $id), $id);
    }

    /**
     * What {Go Solo} costs `$seat` for the Legend `$legend`: its cost, plus what its Rival's lines add, changed by what
     * an effect lets it pay (11.1.2.1, E8/2.23.3).
     */
    public static function cost(
        Persistents $persistents,
        GameState $state,
        int $seat,
        int $printed,
        string $legend,
    ): int {
        return $persistents->useCost($state, $seat, 'go_solo', $printed, $legend);
    }

    private function printsGoSolo(string $card): bool
    {
        foreach ($this->abilities->abilities($card)->lines as $line) {
            if (LineGenre::Keyword === $line->genre && \in_array('go_solo', $line->keywords, true)) {
                return true;
            }
        }

        return false;
    }
}
