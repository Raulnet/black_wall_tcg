<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * **Ce qu'un profil pense de chaque lecture**, et son nom.
 *
 * <a id="injectes"></a>
 * ## Les poids sont INJECTÉS, jamais écrits dans une politique
 *
 * ⚖️ n°1 de la task-31 le suppose et `.agent/ai.md` l'exige en toutes lettres — « *ne jamais coder
 * de score en dur dans le code PHP* ». Une politique reçoit donc ce vecteur et ne le fabrique
 * jamais : `BestScoreMainPhasePolicy` ne contient pas un seul nombre, et un grep sur ses trois
 * fichiers ne remonte aucun littéral flottant.
 *
 * <a id="le-nom-voyage-avec"></a>
 * ## Le nom voyage avec les poids, et c'est ce qui rend une mesure lisible
 *
 * `session_decisions.decided_by` porte `best_score:{profil}`, donc deux parties jouées sous deux
 * jeux de poids ne se confondent pas après coup. Séparer le nom des valeurs aurait laissé écrire
 * une partie sous des poids que rien ne nomme — l'exact contraire de ce que `.agent/database.md`
 * demande d'un siège CPU (« *une partie mesurée doit pouvoir nommer la stratégie qui l'a jouée* »).
 *
 * <a id="uniform-est-le-seul-mesurable"></a>
 * **`uniform` est le seul profil comparable aujourd'hui.** Les quatre profils de `.agent/ai.md`
 * (agressif, défensif, midrange, combo) arrivent en tranche 2 avec des valeurs de **conception** et
 * non de mesure, et leur fixture le dit. Celui-ci n'a besoin d'aucune mesure pour être honnête,
 * puisqu'il ne choisit rien ({@see ActionFeature::uniform()} `#uniform`).
 */
final readonly class SeatWeights
{
    /** Le profil que ce chantier a le droit d'écrire sans mesure — tous les poids à 1. */
    public const UNIFORM = 'uniform';

    /**
     * @param array<string, float> $weights clefés par {@see ActionFeature::value}
     */
    private function __construct(
        public string $profile,
        public array $weights,
    ) {
    }

    /**
     * Le vecteur uniforme, nommé.
     *
     * C'est la seule fabrique que la tranche 1 expose : les poids d'un profil mesuré viennent de
     * `heuristic_weights` (tranche 2), donc de la base et non d'un appel de code.
     */
    public static function uniform(): self
    {
        return new self(self::UNIFORM, ActionFeature::uniform());
    }

    /**
     * Un vecteur nommé, tel que la base le porte.
     *
     * **Il n'est pas complété.** Une feature que ce profil ne pondère pas reste absente, et le Core
     * ne lui invente aucun poids ({@see \App\Core\Contract\FeatureScorerInterface::score()}
     * `#absente`) — « ce profil n'a rien à dire de cette lecture » est une réponse, et la remplacer
     * par un `1.0` en ferait une opinion que personne n'a écrite.
     *
     * @param array<string, float> $weights
     */
    public static function named(string $profile, array $weights): self
    {
        if ($profile === '') {
            // Un vecteur anonyme rendrait `decided_by` muet sur ce qui a décidé, ce que
            // `.agent/database.md` refuse d'un siège CPU.
            throw new \InvalidArgumentException('A weight vector must be named to be measurable.');
        }

        return new self($profile, $weights);
    }

    /**
     * Le nom que `session_decisions.decided_by` consigne — `best_score:uniform`, et jamais `uniform`
     * seul : c'est le couple **politique × profil** qui a décidé, et le lire d'un mot est ce qui
     * permet de le compter.
     */
    public function decidedBy(): string
    {
        return 'best_score:' . $this->profile;
    }
}
