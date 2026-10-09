<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\Decision\MainPhase\FirstPlayThenFirstMovePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OrderedMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoredCandidate;
use PHPUnit\Framework\TestCase;

/**
 * **AUCUNE politique CPU ne CACHE** (422, task-134), et c'est l'aveu publié plutôt que caché
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 *
 * Ce que la task livre est le **MÉCANISME** — un geste qui existe, s'énumère et se joue par le
 * chemin de l'humain ; ce qu'un siège **décide** est un produit du plan de jeu et des simulations,
 * pas une politique écrite à la main.
 *
 * <a id="deux-gardes-et-pas-une"></a>
 * ## Deux gardes, et elles ne disent pas la même chose
 *
 * | Ce qui tient | Ce que ça empêche |
 * |---|---|
 * | les trois ordres n'énumèrent que `Play`, `Activate`, `Move` | un aveu qui cacherait parce que `hide:` serait arrivé en tête |
 * | {@see MainPhaseView::candidates()} retire le genre `Hide` | un scoreur qui le classerait sur un vecteur **NUL**, donc par l'ordre de l'offre — `first_*` déguisé |
 *
 * La seconde est la moins évidente et la plus nécessaire : aucune `ActionFeature` ne lit quoi que
 * ce soit d'un Hide (pas de coût imprimé — il vient de la RÈGLE —, pas d'objet sur le Board, pas de
 * Might), donc le noter reviendrait à publier une opinion que rien n'a mesurée
 * ({@see MainPhaseActionKind::Hide} `#aucune-politique-ne-la-nomme`).
 *
 * <a id="loffre-na-rien-perdu"></a>
 * **L'offre, elle, n'a rien perdu** — et c'est ce qui rend l'aveu MESURABLE : `hide:` reste dans
 * `$view->actions`, donc le journal le consigne dans ses `alternatives` et « il n'avait rien à
 * cacher » se distingue après coup de « il a choisi de ne pas ».
 */
final class HideIsNeverDecidedTest extends TestCase
{
    private const HIDE = 'hide:p0:main-2:0:battlefield:0';

    /** Le défaut du plugin, `first_play_activate_move` : la passe plutôt qu'un Hide. */
    public function test_the_default_order_passes_rather_than_hides(): void
    {
        $view = $this->viewWithOnlyAHide();

        self::assertNull(OrderedMainPhasePolicy::activateBeforeMove()->choose($view));
    }

    /** Son voisin, `first_play_move_activate` : même réponse, même raison. */
    public function test_the_other_order_passes_too(): void
    {
        self::assertNull(OrderedMainPhasePolicy::moveBeforeActivate()->choose($this->viewWithOnlyAHide()));
    }

    /** Et l'aveu qui n'active jamais, `first_play_then_first_move`. */
    public function test_the_third_avowal_passes_too(): void
    {
        self::assertNull((new FirstPlayThenFirstMovePolicy())->choose($this->viewWithOnlyAHide()));
    }

    /**
     * **Un Hide n'est PAS une candidate à noter** (`#deux-gardes-et-pas-une`) — la garde qui tient
     * les politiques `best_score:{profil}`, que les trois ordres ci-dessus ne couvrent pas.
     */
    public function test_a_hide_is_not_among_the_scored_candidates(): void
    {
        $view = $this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Play, 'play:p0:main-1:0'],
            [MainPhaseActionKind::Hide, self::HIDE],
        );

        self::assertSame(
            ['pass', 'play:p0:main-1:0'],
            array_map(static fn (ScoredCandidate $c): string => $c->id, $view->candidates()),
        );
    }

    /**
     * **L'offre n'a rien perdu** (`#loffre-na-rien-perdu`) : le geste est toujours là, il n'est
     * simplement décidé par personne. C'est ce qui le rend lisible dans `alternatives`.
     */
    public function test_the_offer_still_carries_the_hide(): void
    {
        $view = $this->viewWithOnlyAHide();

        self::assertSame(self::HIDE, $view->first(MainPhaseActionKind::Hide));
        self::assertSame(2, $view->count(), 'la passe et le Hide');
    }

    private function viewWithOnlyAHide(): MainPhaseView
    {
        return $this->view([MainPhaseActionKind::Pass, 'pass'], [MainPhaseActionKind::Hide, self::HIDE]);
    }

    /**
     * @param array{0: MainPhaseActionKind, 1: string} ...$actions
     */
    private function view(array ...$actions): MainPhaseView
    {
        return new MainPhaseView(0, array_values(array_map(
            static fn (array $a): OfferedAction => new OfferedAction($a[1], $a[0], '411.1'),
            $actions,
        )));
    }
}
