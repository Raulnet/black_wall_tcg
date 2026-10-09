<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Choice;

use App\Plugin\Riftbound\Game\Decision\Scoring\ScoredCandidate;

/**
 * Ce qu'un siège peut consulter pour désigner une carte à défausser (423.1.a) — **et rien d'autre**.
 *
 * <a id="masquage"></a>
 * ## Le masquage est structurel, comme pour `TargetView` — et il l'est ici DEUX fois
 *
 * Elle porte exactement l'offre du moteur : les cartes de la main du choisissant, sous leur
 * identifiant d'action, celui-là même contre lequel `POST /action` vérifie. Une machine et un
 * joueur décident donc **de la même liste**, ce qui est la forme la plus forte de RFT-GAME-023.
 *
 * **Et la liste est celle d'une zone PRIVÉE**, ce qu'aucune vue de décision n'avait encore eu à
 * porter : la 423.1.a dit « *may use **Private Information** to do so* », et la 108.7 fait de la
 * main une zone cachée. La conséquence n'est pas ici mais dans la projection — le `detail` de
 * l'attente est **absent** pour l'autre siège (⚖️ n°1 de la tranche 7b) — et elle est nommée ici
 * parce que c'est le seul endroit du moteur où « l'offre » et « ce que l'adversaire a le droit de
 * lire » cessent de coïncider.
 *
 * **Ce que ça écarte concrètement** : le plateau, la main d'en face, l'ordre des decks, la graine —
 * et le **contenu** des cartes offertes, dont `OfferedDiscard` ne porte rien. Une politique de
 * défausse ne peut donc pas jeter « la plus chère » ou « la moins utile » tant qu'aucun
 * `CardScorer` ne mesure ce jugement. `PolicyViewIsolationTest` le vérifie sur les signatures.
 *
 * <a id="une-a-la-fois"></a>
 * **Une vue par désignation, et pas une par instruction.** « Discard 2 » (423.5) pose **deux**
 * questions successives, comme la 355.5 pose une cible à la fois : c'est ce qui rend chaque choix
 * observable dans le journal, et ce qui évite d'inventer une forme d'action composite que le
 * navigateur devrait composer.
 */
final readonly class ChoiceView
{
    /**
     * @param int $remaining 423.5 — combien de désignations restent dues à ce rang, celle-ci
     *                       comprise. Portée parce qu'une politique doit pouvoir la **consigner**
     *                       sans la recompter, jamais pour en déduire quoi jeter
     * @param list<OfferedDiscard> $cards dans l'ordre de la main, qui est un engagement pour que
     *                                    deux journaux se comparent ligne à ligne
     */
    public function __construct(
        public int $seatIndex,
        public int $stepIndex,
        public int $remaining,
        public array $cards,
    ) {
        if ($cards === []) {
            // 423.4 — « *If instructed to discard more cards than they have in their hand, further
            // discard instructions are ignored.* » Une main vide n'ouvre donc **aucune** attente :
            // celui qui pose la question l'applique en amont (`RiftboundDiscardChoice`
            // `#main-vide`). Arriver ici avec une liste vide veut dire que l'offre et l'exécution
            // ont cessé d'être d'accord.
            throw new \LogicException('Rule 423.4: a discard decision was raised with an empty hand.');
        }
    }

    /**
     * L'identifiant de la **première** carte offerte.
     *
     * « Première » veut dire première dans l'ordre de la main, et c'est tout ce que ça veut dire —
     * voir {@see FirstCardInHandPolicy} `#aveu`.
     */
    public function first(): string
    {
        return $this->cards[0]->id;
    }

    /** Combien de cartes étaient en main — ce qui distingue un choix d'une réponse unique. */
    public function count(): int
    {
        return count($this->cards);
    }

    /**
     * Les options telles qu'un scoreur les voit — identifiant et lectures, rien d'autre.
     *
     * **Dans l'ordre de l'offre**, qui est celui de l'énumération du moteur : c'est lui qui
     * départage les ex æquo ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring}
     * `#egalite`), donc le réordonner ici ferait perdre l'information qui tranche.
     *
     * Elle vit sur la vue et non sur la politique pour que `choose()` et `explain()` reçoivent
     * **la même** liste, ce qui est ce qui rend impossible un journal expliquant un geste que la
     * politique n'a pas fait ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy}
     * `#pourquoi-pas-un-etat`).
     *
     * @return list<ScoredCandidate>
     */
    public function candidates(): array
    {
        $candidates = [];
        foreach ($this->cards as $offered) {
            $candidates[] = new ScoredCandidate($offered->id, $offered->features);
        }

        return $candidates;
    }

}
