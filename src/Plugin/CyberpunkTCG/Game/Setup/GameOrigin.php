<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Setup;

use App\Plugin\CyberpunkTCG\Game\Card\PrintedCard;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The state a game starts from — cyberpunk E8/2.2: two decks read and a seed, BEFORE the pre-game setup (7.4).
 *
 * <a id="avant-la-mise-en-place"></a>
 * **Nothing is shuffled, drawn, rolled or asked**: each seat's main deck lies in its deck area in the order of its
 * list (7.6 shuffles it, fiche 2.3), its three Legends in its Legends area in the order of its list, face down and
 * ready (7.7.1 randomises them, 7.7.4 spends two), its six Gig dice in its fixer area (7.8.1, top first: d20 … d4,
 * each at its highest value — ADR 0666), its hand empty (7.9 draws it). The turn is 0, no seat is active, nobody has
 * said who goes first, no request is open, and no draw has been made from the seed (`randomDraws` 0).
 *
 * <a id="ce-que-l-etat-ne-sait-pas-dire"></a>
 * **What the state cannot say, and so does not**: a die « not yet placed » or a Legend « not yet placed ». The state
 * has two dice areas and six dice per seat (6.1.1, 7.2, `GameStateInvariants`), and its card areas hold every card of
 * a deck (the conservation is judged from this state on); there is no area « outside the playmat ». The origin is
 * therefore the state the invariants accept: the pieces in the areas 7.6 → 7.8 put them in, unshuffled. Saying « not
 * placed » would be a version of the state contract, by ADR.
 *
 * <a id="identites"></a>
 * **The identities** are `s{seat}-l{n}` for the Legends (1 to 3) and `s{seat}-m{nn}` for the main deck (01 to 50),
 * numbered in the order of the list: stable, independent of any draw, and sorted as they are numbered. A card
 * instance carries the card's KEY in the corpus, `PrintedCard::$slug` (a card, never a printing — ADR 0563).
 *
 * The seed is NULLABLE: `null` is a declared game (ADR 0665), whose draws are declared (fiche 2.1).
 */
final class GameOrigin
{
    public static function of(GameDeck $first, GameDeck $second, ?int $seed): GameState
    {
        return new GameState($seed, [self::seat(0, $first), self::seat(1, $second)]);
    }

    private static function seat(int $seat, GameDeck $deck): SeatState
    {
        $legends = [];
        foreach ($deck->legends as $index => $card) {
            $id = sprintf('s%d-l%d', $seat, $index + 1);
            $legends[] = new CardInstance($id, $card->slug, $seat, false, Readiness::Ready);
        }
        $main = array_map(
            static fn (int $index, PrintedCard $card): CardInstance => new CardInstance(
                sprintf('s%d-m%02d', $seat, $index + 1),
                $card->slug,
                $seat,
            ),
            array_keys($deck->main),
            $deck->main,
        );
        $fixer = array_map(
            static fn (DieShape $shape): GigDie => GigDie::atFixer($seat, $shape),
            array_reverse(DieShape::cases()),
        );

        return (new SeatState($seat))
            ->withCards(ZoneKind::Legends, $legends)
            ->withCards(ZoneKind::Deck, $main)
            ->withDice(ZoneKind::Fixer, $fixer);
    }
}
