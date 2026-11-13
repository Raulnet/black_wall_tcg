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
 *
 * <a id="deux-familles"></a>
 * ## Dans la chaîne, deux familles de clefs et une ligne par lecture (E3/3.6.1)
 *
 * Le vecteur de l'étage 4 de la chaîne porte les {@see ActionFeature} sous leur nom et les lectures de l'arrivée sous
 * `state:{lecture}` ({@see StateReading} `#dans-la-chaine`). {@see self::withArrivalReadings()} rend les poids que ce
 * vecteur lit : ceux du profil, plus, pour chaque lecture d'état, le poids de la ligne `state:{lecture}` si le profil
 * en porte une, **sinon celui de la ligne `{lecture}`** — une ligne de `heuristic_weights` par lecture sert les deux
 * familles tant qu'un profil ne les distingue pas, et rien n'est inventé : une lecture que le profil ne pondère sous
 * aucun des deux noms reste absente (`#absente` de `FeatureScorerInterface`).
 *
 * **Ce que `riftbound:ai:profiles:import` écrit, inchangé** : `uniform` porte les neuf `ActionFeature` à 1, donc
 * `might` à 1 sert la Might de l'action **et** `state:might` ; les sept autres lectures d'état n'ont pas de ligne et
 * ne pèsent pas, comme avant. Les quatre profils de conception ne pondèrent ni `might` ni aucune lecture d'état. Un
 * profil nommé **distingue** les deux familles en écrivant une ligne `state:{lecture}` (l'optimiseur, phase 5) : aucune
 * n'existe aujourd'hui. La trace de la chaîne n'en montre rien — elle ne porte aucun score ni poids
 * (`StageVerdict.php#aucun-nombre`), seulement l'étage qui tranche et les identifiants gardés.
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
     * `#deux-familles` — les poids que lit le vecteur de l'étage 4 de la chaîne : ceux du profil, et pour chaque
     * lecture d'état sa clef `state:{lecture}`, pondérée par la ligne de ce nom si le profil en porte une, sinon par
     * la ligne `{lecture}`, sinon absente. Le nom du profil ne change pas.
     */
    public function withArrivalReadings(): self
    {
        $weights = $this->weights;
        foreach (StateReading::cases() as $reading) {
            $weight = $this->weights[$reading->arrivalKey()] ?? $this->weights[$reading->value] ?? null;
            if (null !== $weight) {
                $weights[$reading->arrivalKey()] = $weight;
            }
        }

        return new self($this->profile, $weights);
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
