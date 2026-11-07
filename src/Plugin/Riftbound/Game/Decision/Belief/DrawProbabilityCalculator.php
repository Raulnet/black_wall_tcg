<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * **Les probabilités de pioche** — la case `draw_probabilities` du niveau 2 (guideline §2.2, « *les probabilités
 * de pioche* »). Un service logique, pur : une liste déclarée, ce qui en est sorti, la taille du deck et un nombre
 * de pioches entrent ; des {@see DrawProbabilities} sortent. Il ne tient ni `Boardgame`, ni `Player`, ni `Zone`.
 *
 * <a id="calcul"></a>
 * ## Un appel de `Hypergeometric` par carte du deck principal
 *
 * Pour chaque carte de `RiftboundDeckComposition::$mainCards` :
 * `atLeastOne(population = cartes restantes dans le deck, wanted = copies restantes, drawn = pioches)`, où les
 * copies restantes sont les copies déclarées moins celles sorties du deck, bornées à `[0, population]`. Le
 * vocabulaire est celui des KPI de deck (`RiftboundComboKpi`) ; la différence est la population, qui est ici la
 * taille du deck **en partie** et non `$mainDeckSize`. Aucun seuil, aucun arrondi : la valeur rendue est celle de
 * `Hypergeometric`, sur l'échelle {@see DrawProbabilities::SCALE}, et rien ici ne la compare à un nombre
 * (RFT-IA-006).
 *
 * <a id="soi"></a>
 * ## Pour soi : un relevé des copies hors du deck, pas un `SeenCards`
 *
 * `SeenCards` (task 2.13) compte les cartes **adverses** vues dans le masque. Ses propres cartes sorties du deck
 * principal — en main, jouées, au trash, bannies — le siège les connaît toutes : sa main lui est servie, le reste
 * est public. {@see self::forSeat()} reçoit donc `array<string, int> $ownOutOfDeck` (carte → copies hors du deck),
 * que le service de croyance (task 3.8) calculera depuis les faits publics et sa propre main ; détourner un
 * `SeenCards` pour soi lui ferait porter une sémantique (« vue chez l'adversaire ») qui n'est pas la sienne. Le
 * relevé ne compte pas le Champion choisi : il n'a jamais été dans le deck (103.3.a.1).
 *
 * <a id="adverse"></a>
 * ## Pour l'adversaire : depuis ses cartes vues, quand sa liste est connue
 *
 * {@see self::forOpponent()} lit `SeenCards` pour le siège adverse. Une carte vue qui n'est pas dans le deck
 * principal (sa Légende, son Champion choisi seul, ses runes, un jeton) n'entre dans aucun calcul. **Le Champion
 * choisi est vu dans sa zone dès la mise en place** et n'est jamais sorti du deck (103.3.a.1) : pour sa carte, une
 * copie vue est retirée du compte avant la soustraction ({@see self::CHAMPION_SET_ASIDE}).
 *
 * **Ce que le compte ne distingue pas, nommé** : `SeenCard` porte la première zone, pas la zone courante. Une carte
 * révélée du dessus du deck puis remise dedans (`firstZone: main_deck`, 425.1) reste comptée comme sortie.
 *
 * <a id="refus"></a>
 * ## Trois refus, nommés
 *
 * - un deck vide ou négatif : il n'y a pas de population à tirer ;
 * - des pioches au-delà du deck (ou négatives) : la question n'a pas de sens, et `Hypergeometric` la bornerait en
 *   silence ;
 * - plus de copies sorties que de copies déclarées : **une liste incohérente avec ce qui a été vu est une
 *   information** (la liste n'est pas celle jouée), pas un défaut à avaler ; le refus nomme la carte.
 *
 * <a id="runes"></a>
 * ## Les runes, point d'extension
 *
 * Le deck de runes (103.4) est une seconde population, qu'on canalise et qu'on ne pioche pas ; aucune probabilité
 * n'en est calculée en E1. Le jour où une décision lit « quelle rune au prochain canal », c'est un second appel sur
 * `$runeCards` et `$runeDeckSize`, à côté de celui-ci.
 */
final readonly class DrawProbabilityCalculator
{
    /** 103.3.a.1 — l'exemplaire du Champion choisi, mis de côté avant la première pioche et vu dans sa zone. */
    private const CHAMPION_SET_ASIDE = 1;

    public function __construct(private Hypergeometric $hypergeometric)
    {
    }

    /**
     * @param array<string, int> $ownOutOfDeck carte → copies sorties du deck principal (`#soi`)
     */
    public function forSeat(
        RiftboundDeckComposition $ownDecklist,
        array $ownOutOfDeck,
        int $deckSize,
        int $draws,
    ): DrawProbabilities {
        return new DrawProbabilities($this->probabilities($ownDecklist, $ownOutOfDeck, $deckSize, $draws));
    }

    /**
     * Ajoute les probabilités adverses à celles de soi (`#adverse`) : la liste adverse est connue, donc la case
     * `opponent_decklist` est cochée.
     */
    public function forOpponent(
        DrawProbabilities $own,
        RiftboundDeckComposition $opponentDecklist,
        SeenCards $opponentSeen,
        int $opponentSeat,
        int $opponentDeckSize,
        int $draws,
    ): DrawProbabilities {
        $outOfDeck = [];
        $championId = $opponentDecklist->chosenChampion?->getOriginId();
        foreach (array_keys($opponentDecklist->mainCards) as $cardId) {
            $cardId = (string) $cardId;
            $seen = $opponentSeen->count($opponentSeat, $cardId);
            $outOfDeck[$cardId] = $cardId === $championId ? max(0, $seen - self::CHAMPION_SET_ASIDE) : $seen;
        }

        return new DrawProbabilities(
            $own->own(),
            $this->probabilities($opponentDecklist, $outOfDeck, $opponentDeckSize, $draws),
        );
    }

    /**
     * @param array<string, int> $outOfDeck
     *
     * @return array<string, float>
     */
    private function probabilities(
        RiftboundDeckComposition $decklist,
        array $outOfDeck,
        int $deckSize,
        int $draws,
    ): array {
        self::guardDraw($deckSize, $draws);
        $probabilities = [];
        foreach ($decklist->mainCards as $cardId => $entry) {
            $cardId = (string) $cardId;
            $out = $outOfDeck[$cardId] ?? 0;
            if ($out > $entry['quantity']) {
                throw new \InvalidArgumentException(sprintf(
                    'Card "%s" left the deck %d times but the list declares %d copies: the list is not the one played.',
                    $cardId,
                    $out,
                    $entry['quantity'],
                ));
            }
            $wanted = min($deckSize, max(0, $entry['quantity'] - $out));
            $probabilities[$cardId] = $this->hypergeometric->atLeastOne($deckSize, $wanted, $draws);
        }

        return $probabilities;
    }

    private static function guardDraw(int $deckSize, int $draws): void
    {
        if ($deckSize <= 0) {
            throw new \InvalidArgumentException(sprintf(
                'A draw probability needs a deck to draw from: deck size %d.',
                $deckSize,
            ));
        }
        if ($draws < 0 || $draws > $deckSize) {
            throw new \InvalidArgumentException(sprintf(
                'Cannot draw %d cards from a deck of %d.',
                $draws,
                $deckSize,
            ));
        }
    }
}
