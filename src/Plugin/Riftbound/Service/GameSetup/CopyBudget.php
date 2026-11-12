<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Decision\Chain\Gate;

/**
 * **Le budget de copies d'UNE décision de la chaîne** (task E3/3.5.1,
 * [ADR 0174](../../../../../docs/adr/0174-le-balayage-terminal-a-un-budget-de-copies-par-decision-dit-dans-la-trace.md)) :
 * créé par {@see ChainViewFactory::build()} pour la décision, passé à tout ce qui joue une copie pendant la
 * construction de la vue, et lu par l'arbitre pour la trace, le journal et `riftbound:game:measure`. **Jamais en temps mural** :
 * l'arbitre ne lit pas l'heure (`RiftboundTimeDeclarationTest`), et la même graine joue donc le même coup quelle que
 * soit la charge du processeur.
 *
 * <a id="la-valeur"></a>
 * ## La valeur, et d'où elle vient
 *
 * {@see self::PER_DECISION} = **200 copies de recherche par décision**, provisoire, côté arbitre et hors de
 * `Game/Decision/Chain/` (RFT-IA-006 : la décision ne porte aucun littéral). Une constante et non un paramètre de
 * `config/services.yaml`, pour la raison de {@see RiftboundLookahead::MAX_STEPS} : c'est la borne d'une boucle et pas
 * un réglage — un paramètre pourrait différer d'un environnement à l'autre, et la même graine y jouerait deux coups
 * différents. Provenance : la 3.6 a compté **6 à 18** copies par décision (balayage court compris) et la 3.7 **54** au
 * plus avant l'explosion de la porte 2 ; 200 est un ordre de grandeur au-dessus des positions normales. Une copie coûte
 * **≈ 30 ms** hors debug sur la position gelée (la 3.7 : 8 000 copies en ~4 min ; `#mesures-3-5-1`), donc 200 copies
 * bornent la recherche d'une décision à quelques secondes, jamais à des minutes. **La 4.1 la remesure** sur la
 * distribution réelle des copies par décision que `game:measure` imprime.
 *
 * <a id="ce-qui-compte"></a>
 * ## Ce qui est compté, et ce qui peut l'épuiser
 *
 * - **Les copies de RECHERCHE** — balayages des portes 1 et 2, essais de parade et leurs balayages — passent par
 *   {@see self::spend()} : décomptées, et refusées à zéro. Le premier refus nomme la porte qui l'a atteint ; à partir
 *   de là, chaque balayage de la même décision répond `not_found` / `search_budget_exhausted`
 *   (`TerminalSweep#budget-de-copies`).
 * - **Les copies d'ARRIVÉE** ({@see ChainArrivals}, une par option) sont **comptées** ({@see self::arrival()}) mais ne
 *   peuvent pas l'épuiser : leur nombre est celui des options de l'offre, fini et petit (`|A(S)|`, la 3.6 en a vu 6 à
 *   10), et sans elles la vue n'a aucune option à comparer — la décision ne pourrait pas être prise du tout.
 * - **Les copies du REJEU de la porte 3** ({@see self::replayed()}) sont décomptées mais jamais refusées : elles
 *   rejouent une séquence déjà TROUVÉE, bornée par sa longueur, et refuser de la vérifier ferait d'un `found` établi
 *   une ligne non vérifiée.
 *
 * Les **états reconnus** ({@see self::knownState()}) — une branche fermée parce que son état d'arrivée avait déjà été
 * atteint dans le même balayage (`TerminalSweep#etats-distincts`) — sont comptés pour la mesure : ce ne sont pas des
 * copies épargnées (la copie a été jouée pour connaître l'état), ce sont des sous-arbres qui ne se rejouent pas.
 */
final class CopyBudget
{
    /** `#la-valeur` — provisoire, remesurée par la 4.1. */
    public const PER_DECISION = 200;

    private int $searched = 0;

    private int $arrivals = 0;

    private int $known = 0;

    private ?Gate $exhaustedAt = null;

    /** @throws \InvalidArgumentException un budget qui ne permettrait aucune copie de recherche */
    public function __construct(public readonly int $copies = self::PER_DECISION)
    {
        if ($copies < 1) {
            throw new \InvalidArgumentException('A copy budget allows at least one search copy.');
        }
    }

    /** Une copie de recherche pour cette porte : `true` et décomptée s'il en reste, `false` à zéro. */
    public function spend(Gate $gate): bool
    {
        if ($this->searched >= $this->copies) {
            $this->exhaustedAt ??= $gate;

            return false;
        }
        ++$this->searched;

        return true;
    }

    /** Une copie d'arrivée : comptée, jamais refusée, jamais décomptée (`#ce-qui-compte`). */
    public function arrival(): void
    {
        ++$this->arrivals;
    }

    /** Une copie du rejeu de la porte 3 : décomptée, jamais refusée (`#ce-qui-compte`). */
    public function replayed(): void
    {
        ++$this->searched;
    }

    /** Une branche fermée sur un état déjà atteint dans le même balayage. */
    public function knownState(): void
    {
        ++$this->known;
    }

    /** La porte qui a demandé une copie à zéro, `null` tant qu'aucune. */
    public function exhaustedAt(): ?Gate
    {
        return $this->exhaustedAt;
    }

    /** Toutes les copies que la décision a jouées : arrivées, recherche et rejeu. */
    public function played(): int
    {
        return $this->arrivals + $this->searched;
    }

    /**
     * Ce que `detail.copies` porte (`ChainMainPhaseArbiter#detail`).
     *
     * @phpstan-impure
     *
     * @return array{played: int, search: int, arrivals: int, budget: int, known_states: int, exhausted_at: ?string}
     */
    public function toArray(): array
    {
        return [
            'played' => $this->played(),
            'search' => $this->searched,
            'arrivals' => $this->arrivals,
            'budget' => $this->copies,
            'known_states' => $this->known,
            'exhausted_at' => $this->exhaustedAt?->value,
        ];
    }
}
