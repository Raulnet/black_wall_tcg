<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * **La Connaissance d'un siège** — « *ce que l'IA infère de l'historique public* », jamais l'état de jeu
 * (guideline §1, `docs/guideline-ia-coach.md#1-vocabulaire-ferme`). §3.1 la dit produite « *à partir de trois
 * entrées et de rien d'autre : l'historique public, les decklists connues selon les cases, les cases cochées* » ;
 * cet objet porte le résultat, `BeliefService` (task 3.8, ⚖️ n°7 de l'ADR 0166) le produit.
 *
 * <a id="cases"></a>
 * ## Un champ par case, et rien sans sa case
 *
 * | Accesseur | Case | Niveau | Rempli par |
 * |---|---|---|---|
 * | {@see self::publicFacts()} | `public_information` | 1 | 3.8 |
 * | {@see self::seenCards()} | `seen_cards_count` | 2 | 2.13 |
 * | {@see self::opponentDecklist()} | `opponent_decklist` | 2 | 3.8, depuis la decklist connue |
 * | {@see self::drawProbabilities()} | `draw_probabilities` | 2 | 2.14 |
 *
 * RFT-IA-003 : un champ dont la case n'est pas cochée est **absent, jamais vide ni nul** — son accesseur lève
 * {@see InformationNotChecked} en nommant la case, la forme de `PlayGameContext::opponentDecklist()`, et
 * {@see self::has()} se demande avant de lire. Le constructeur couple chaque champ à sa case : fournir l'un sans
 * l'autre est un refus. Les probabilités de l'adversaire suivent la même règle un cran plus bas : présentes si et
 * seulement si `opponent_decklist` est cochée (`DrawProbabilities.php#adverse`). Aucun nombre n'est calculé ici.
 *
 * <a id="plans"></a>
 * ## Les hypothèses de plans adverses ne sont pas encore ici
 *
 * `opponentPlans` (`list<PlanHypothesis>`, guideline §3.2) est la task 1.13 : son type n'existe pas encore, et une
 * dépendance ne va pas vers l'avant. La 1.13 ajoute le champ et son accesseur à cet objet.
 *
 * <a id="vide"></a>
 * ## `empty()` : aucune case cochée
 *
 * La Connaissance d'avant la 3.8 n'a rien inféré, et le dire honnêtement est ne cocher **aucune** case : tout
 * accesseur refuse. Ce n'est pas un niveau 1 aux faits vides — des faits publics vides affirmeraient une table
 * vide que personne n'a regardée. Que les cases de la Connaissance soient celles du contexte qui la porte est le
 * couplage de la 3.9, pas d'ici.
 */
final readonly class Knowledge
{
    private ?PublicFacts $publicFacts;

    private ?SeenCards $seenCards;

    private ?RiftboundDeckComposition $opponentDecklist;

    private ?DrawProbabilities $drawProbabilities;

    public function __construct(
        public InformationBoxes $boxes,
        ?PublicFacts $publicFacts = null,
        ?SeenCards $seenCards = null,
        ?RiftboundDeckComposition $opponentDecklist = null,
        ?DrawProbabilities $drawProbabilities = null,
    ) {
        self::couple($boxes, InformationBox::PublicInformation, $publicFacts);
        self::couple($boxes, InformationBox::SeenCardsCount, $seenCards);
        self::couple($boxes, InformationBox::OpponentDecklist, $opponentDecklist);
        self::couple($boxes, InformationBox::DrawProbabilities, $drawProbabilities);

        if (null !== $drawProbabilities
            && $drawProbabilities->hasOpponent() !== $boxes->has(InformationBox::OpponentDecklist)) {
            throw new \InvalidArgumentException(sprintf(
                'The opponent draw probabilities go with information box "%s", and only with it.',
                InformationBox::OpponentDecklist->value,
            ));
        }

        $this->publicFacts = $publicFacts;
        $this->seenCards = $seenCards;
        $this->opponentDecklist = $opponentDecklist;
        $this->drawProbabilities = $drawProbabilities;
    }

    /** La Connaissance d'un siège qui n'a encore rien inféré : aucune case, tout accesseur refuse (`#vide`). */
    public static function empty(): self
    {
        return new self(InformationBoxes::forPlay());
    }

    public function has(InformationBox $box): bool
    {
        return $this->boxes->has($box);
    }

    /** Niveau 1 — ce que la règle rend public, seulement coché (`#cases`). */
    public function publicFacts(): PublicFacts
    {
        return $this->publicFacts ?? throw InformationNotChecked::box(InformationBox::PublicInformation);
    }

    /** Niveau 2 — les cartes adverses vues, seulement coché (`#cases`). */
    public function seenCards(): SeenCards
    {
        return $this->seenCards ?? throw InformationNotChecked::box(InformationBox::SeenCardsCount);
    }

    /** Niveau 2 — la decklist adverse, seulement cochée (`#cases`). */
    public function opponentDecklist(): RiftboundDeckComposition
    {
        return $this->opponentDecklist ?? throw InformationNotChecked::box(InformationBox::OpponentDecklist);
    }

    /** Niveau 2 — les probabilités de pioche, portées et jamais calculées ici (`#cases`). */
    public function drawProbabilities(): DrawProbabilities
    {
        return $this->drawProbabilities ?? throw InformationNotChecked::box(InformationBox::DrawProbabilities);
    }

    private static function couple(InformationBoxes $boxes, InformationBox $box, ?object $field): void
    {
        $checked = $boxes->has($box);
        if ($checked === (null !== $field)) {
            return;
        }

        throw new \InvalidArgumentException(sprintf(
            $checked
                ? 'Information box "%s" is checked: its knowledge must be given.'
                : 'Information box "%s" is not checked: its knowledge must not be given.',
            $box->value,
        ));
    }
}
