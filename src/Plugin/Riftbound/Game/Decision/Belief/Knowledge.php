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
 * ## Les hypothèses de plans adverses : toujours là, derrière aucune case
 *
 * {@see self::opponentPlans()} rend une `list<PlanHypothesis>` (guideline §3.2) **quel que soit le niveau de
 * cases** : la §2.2 ne met les plans adverses derrière aucune case, et en E1 ce ne sont que des **noms** — trois
 * familles génériques (`OpponentPlanFamily`), chacune `PlanHypothesis::unsupported()`, plausibilité indisponible
 * (`PlanHypothesis.php#plausibilite`). Ce n'est donc pas une information que RFT-IA-003 retiendrait : nommer une
 * famille ne dit rien de la partie. La liste n'est **jamais vide** (`06-4-3` §8, point 2) : une liste vide est
 * refusée à la construction, et ne rien fournir pose les trois familles non soutenues.
 *
 * <a id="vide"></a>
 * ## `empty()` : aucune case cochée
 *
 * La Connaissance d'avant la 3.8 n'a rien inféré, et le dire honnêtement est ne cocher **aucune** case : tout
 * accesseur de case refuse, et seules les trois familles non soutenues restent (`#plans`). Ce n'est pas un
 * niveau 1 aux faits vides — des faits publics vides affirmeraient une table vide que personne n'a regardée.
 * Que les cases de la Connaissance soient celles du contexte qui la porte est le couplage de la 3.9, pas d'ici.
 *
 * <a id="trace"></a>
 * ## La trace : ce qu'un pas de plus doit savoir
 *
 * `BeliefService::extend()` rend exactement ce que `rebuild()` rendrait sur l'historique prolongé, sans le relire
 * (task 3.8). Il lui faut donc ce que le dernier pas ne redit pas — le siège, le rang du dernier pas, sa propre
 * decklist, les instances adverses déjà vues : c'est {@see BeliefTrail}, couplée aux cases comme les champs
 * (`own_decklist`, `seen_cards_count`). Aucun accesseur existant n'en change de sens, et la Connaissance n'est
 * toujours dans aucun snapshot.
 */
final readonly class Knowledge
{
    private ?PublicFacts $publicFacts;

    private ?SeenCards $seenCards;

    private ?RiftboundDeckComposition $opponentDecklist;

    private ?DrawProbabilities $drawProbabilities;

    /** @var list<PlanHypothesis> */
    private array $opponentPlans;

    private ?BeliefTrail $trail;

    /** @param list<PlanHypothesis>|null $opponentPlans `null` pose les trois familles non soutenues (`#plans`) */
    public function __construct(
        public InformationBoxes $boxes,
        ?PublicFacts $publicFacts = null,
        ?SeenCards $seenCards = null,
        ?RiftboundDeckComposition $opponentDecklist = null,
        ?DrawProbabilities $drawProbabilities = null,
        ?array $opponentPlans = null,
        ?BeliefTrail $trail = null,
    ) {
        self::couple($boxes, InformationBox::PublicInformation, $publicFacts);
        self::couple($boxes, InformationBox::SeenCardsCount, $seenCards);
        self::couple($boxes, InformationBox::OpponentDecklist, $opponentDecklist);
        self::couple($boxes, InformationBox::DrawProbabilities, $drawProbabilities);
        if (null !== $trail) {
            self::couple($boxes, InformationBox::OwnDecklist, $trail->ownDecklist);
            self::couple($boxes, InformationBox::SeenCardsCount, $trail->seenTally);
        }
        $this->trail = $trail;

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
        $this->opponentPlans = self::plans($opponentPlans);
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

    /**
     * Les hypothèses de plans adverses, derrière aucune case et jamais vides (`#plans`).
     *
     * @return list<PlanHypothesis>
     */
    public function opponentPlans(): array
    {
        return $this->opponentPlans;
    }

    /**
     * Ce que `BeliefService::extend()` relit pour prolonger cette Connaissance d'un pas (`#trace`) ; `null` pour une
     * Connaissance que `BeliefService` n'a pas produite, `empty()` comprise — elle ne s'étend pas, elle se recalcule.
     */
    public function trail(): ?BeliefTrail
    {
        return $this->trail;
    }

    /**
     * @param list<PlanHypothesis>|null $plans
     *
     * @return list<PlanHypothesis>
     */
    private static function plans(?array $plans): array
    {
        if (null === $plans) {
            return PlanHypothesis::all();
        }
        if ([] === $plans) {
            throw new \InvalidArgumentException('The opponent plan hypotheses are never empty.');
        }

        return $plans;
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
