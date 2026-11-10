<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Exception\InvalidPublicHistory;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * **Le service de croyance** — la Connaissance d'un siège, produite « *à partir de trois entrées et de rien
 * d'autre : l'historique public, les decklists connues selon les cases, les cases cochées* », par « *deux modes
 * d'appel, une logique : incrémental en partie, recalcul depuis l'historique en analyse* » (guideline §3.1) ; le
 * nom, le dossier et les deux méthodes sont le ⚖️ n°7 de l'ADR 0166.
 *
 * <a id="deux-modes"></a>
 * ## Deux modes, une logique
 *
 * {@see self::rebuild()} recalcule depuis un historique entier ; {@see self::extend()} prolonge une Connaissance du
 * pas suivant et rend **exactement** ce que `rebuild()` rendrait sur l'historique prolongé — `BeliefServiceTest`
 * le prouve à chaque rang d'une partie jouée, sur les trois niveaux. Les deux finissent dans le même assemblage
 * ({@see self::assemble()}), depuis le DERNIER pas et la trace ({@see BeliefTrail}) :
 *
 * | Champ | Case | Lu depuis |
 * |---|---|---|
 * | `publicFacts` | `public_information` | le dernier masque (`PublicFactsReader`) |
 * | `seenCards` | `seen_cards_count` | le relevé de la trace, que chaque pas prolonge (`SeenCardsCounter.php#pli`) |
 * | `opponentDecklist` | `opponent_decklist` | la liste reçue, portée telle quelle |
 * | `drawProbabilities` | `draw_probabilities` | le dernier masque et le relevé (`#pioche`) |
 * | `opponentPlans` | aucune | les trois familles non soutenues, toujours (`Knowledge.php#plans`, ⚖️ D1) |
 *
 * <a id="pioche"></a>
 * ## Les probabilités de pioche
 *
 * Pour soi : la composition, le relevé « copies sorties » du dernier masque (`OwnOutOfDeck`), la taille de son Main
 * Deck servie par le masque, et UNE pioche — celle de la Draw Phase (315.4.b), « au prochain tour ». Pour
 * l'adversaire, quand sa liste est cochée : ses cartes vues et la taille de son Main Deck. Un Main Deck vide est
 * refusé par le calculateur (fiche 2.14, `#refus`) : la 315.4.b.2 fait piocher après le Burn Out (432), dans un deck
 * que le masque ne décrit pas encore.
 *
 * <a id="refus"></a>
 * ## Refus
 *
 * `full_state` : la Connaissance est celle d'un siège, l'état complet n'en est pas une. `opponent_decklist` cochée
 * sans liste. Une Connaissance sans trace (`Knowledge::empty()`) ne s'étend pas, elle se recalcule ; un pas qui ne
 * vient pas après le dernier, ou qu'un autre siège a vu, n'est pas « le pas suivant ». Une case cochée sans sa
 * dépendance est déjà refusée par `InformationBoxes` et ne l'est pas une seconde fois ici.
 *
 * Pur : aucun état, aucune entité Doctrine, aucun `Boardgame` — des tableaux de masque et des objets valeur.
 */
final readonly class BeliefService
{
    /**
     * **La version du service de croyance** — guideline §10 : chaque décision porte « *la version […] du service de
     * croyance* ». Une constante montée **par ADR** quand une famille de croyance (un champ de {@see Knowledge}, sa
     * case, ce qu'il lit) change de sens — la forme d'`EvaluatorVersion` (`EvaluatorVersion.php#montee`), et non une
     * empreinte : ce qui change une croyance est le code. Écrite dans `detail.versions.belief` (cadrage E3, ⚖️ E3-10).
     */
    public const VERSION = '1';

    /** 315.4.b — « *The Turn Player draws 1* » : la pioche du prochain tour. */
    private const NEXT_TURN_DRAWS = 1;

    public function __construct(
        private SeenCardsCounter $counter,
        private DrawProbabilityCalculator $draws,
        private PublicFactsReader $facts,
        private OwnOutOfDeck $outOfDeck,
    ) {
    }

    public function rebuild(
        PublicHistory $history,
        InformationBoxes $boxes,
        RiftboundDeckComposition $ownDecklist,
        ?RiftboundDeckComposition $opponentDecklist,
    ): Knowledge {
        if ($boxes->has(InformationBox::FullState)) {
            throw InformationBoxesException::notCheckableInPlay(InformationBox::FullState);
        }
        $opponent = $boxes->has(InformationBox::OpponentDecklist) ? $opponentDecklist : null;
        if ($boxes->has(InformationBox::OpponentDecklist) && null === $opponent) {
            throw new \InvalidArgumentException(sprintf(
                'Information box "%s" is checked: the opponent decklist must be given.',
                InformationBox::OpponentDecklist->value,
            ));
        }

        $trail = new BeliefTrail(
            $history->seatIndex,
            $history->last()->rank,
            $boxes->has(InformationBox::OwnDecklist) ? $ownDecklist : null,
            $boxes->has(InformationBox::SeenCardsCount) ? $this->counter->tally($history) : null,
        );

        return $this->assemble($boxes, $trail, $history->last(), $opponent);
    }

    public function extend(Knowledge $knowledge, PublicStep $step): Knowledge
    {
        $trail = $knowledge->trail() ?? throw new \LogicException(
            'This knowledge was not produced by the belief service: rebuild it from its history.',
        );
        if ($step->rank === $trail->lastRank) {
            throw InvalidPublicHistory::duplicateRank($step->rank);
        }
        if ($step->rank < $trail->lastRank) {
            throw InvalidPublicHistory::outOfOrder($step->rank, $trail->lastRank);
        }
        $viewer = $step->projection['viewerSeat'] ?? $trail->seatIndex;
        if ($viewer !== $trail->seatIndex) {
            throw new \InvalidArgumentException(sprintf(
                'Rank %d was seen by seat %s, not by seat %d.',
                $step->rank,
                var_export($viewer, true),
                $trail->seatIndex,
            ));
        }

        $next = new BeliefTrail(
            $trail->seatIndex,
            $step->rank,
            $trail->ownDecklist,
            null === $trail->seenTally ? null : $this->counter->extend($trail->seenTally, $step),
        );
        $opponent = $knowledge->has(InformationBox::OpponentDecklist) ? $knowledge->opponentDecklist() : null;

        return $this->assemble($knowledge->boxes, $next, $step, $opponent);
    }

    /** La seule fabrique de la Connaissance : les deux modes y finissent (`#deux-modes`). */
    private function assemble(
        InformationBoxes $boxes,
        BeliefTrail $trail,
        PublicStep $last,
        ?RiftboundDeckComposition $opponentDecklist,
    ): Knowledge {
        $seen = $trail->seenTally?->seenCards();

        return new Knowledge(
            $boxes,
            $boxes->has(InformationBox::PublicInformation) ? $this->facts->read($last->projection) : null,
            $seen,
            $opponentDecklist,
            $boxes->has(InformationBox::DrawProbabilities)
                ? $this->drawProbabilities($trail, $last, $seen, $opponentDecklist)
                : null,
            null,
            $trail,
        );
    }

    private function drawProbabilities(
        BeliefTrail $trail,
        PublicStep $last,
        ?SeenCards $seen,
        ?RiftboundDeckComposition $opponentDecklist,
    ): DrawProbabilities {
        // `draw_probabilities` requiert `own_decklist` et `seen_cards_count` (`InformationBox::requires()`).
        $own = $trail->ownDecklist ?? throw new \LogicException('Draw probabilities need the own decklist.');
        $seat = $trail->seatIndex;
        $probabilities = $this->draws->forSeat(
            $own,
            $this->outOfDeck->of($last->projection, $seat, $own),
            self::mainDeckCount($last, $seat),
            self::NEXT_TURN_DRAWS,
        );
        if (null === $opponentDecklist || null === $seen) {
            return $probabilities;
        }

        return $this->draws->forOpponent(
            $probabilities,
            $opponentDecklist,
            $seen,
            1 - $seat,
            self::mainDeckCount($last, 1 - $seat),
            self::NEXT_TURN_DRAWS,
        );
    }

    /** 108.4.d — la taille du Main Deck d'un siège, que le masque sert aux deux. */
    private static function mainDeckCount(PublicStep $step, int $seat): int
    {
        foreach (\is_array($step->projection['seats'] ?? null) ? $step->projection['seats'] : [] as $entry) {
            if (\is_array($entry) && ($entry['index'] ?? null) === $seat) {
                return (int) ($entry['mainDeckCount'] ?? 0);
            }
        }

        throw new \InvalidArgumentException(sprintf('Rank %d serves no seat %d.', $step->rank, $seat));
    }
}
