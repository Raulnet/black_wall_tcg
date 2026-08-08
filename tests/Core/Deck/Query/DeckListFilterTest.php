<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Query;

use App\Core\Deck\Query\DeckListFilter;
use PHPUnit\Framework\TestCase;

/**
 * `toQuery()` existe pour les en-têtes de colonne triables (`getdesign.md` §15.2) : chacun
 * pointe sur la liste courante avec la seule clé `sort` changée. Un critère qui n'y survit
 * pas est un filtre effacé par un clic sur un tri — et le tableau qui suit ce clic n'est
 * alors plus le même jeu de decks, sans que rien ne le signale.
 */
final class DeckListFilterTest extends TestCase
{
    public function test_the_criteria_survive_a_sort_change(): void
    {
        $filter = DeckListFilter::fromQuery('1', 'aggro', DeckListFilter::OWNERSHIP_OWNED, 'cards_desc');

        $sorted = DeckListFilter::fromQuery(
            ...array_values(array_replace(
                ['game' => null, 'q' => null, 'ownership' => null, 'sort' => null],
                $filter->toQuery(),
                ['sort' => 'name_desc'],
            )),
        );

        self::assertSame(1, $sorted->gameId);
        self::assertSame('aggro', $sorted->search);
        self::assertSame(DeckListFilter::OWNERSHIP_OWNED, $sorted->ownership);
        self::assertSame('name_desc', $sorted->sort);
    }

    /** Les valeurs par défaut restent hors de l'URL : un lien de tri lisible dit `?sort=…`. */
    public function test_default_criteria_are_absent_from_the_query_parameters(): void
    {
        self::assertSame([], DeckListFilter::fromQuery(null, '', null, null)->toQuery());
    }

    /**
     * L'état d'analyse est le seul critère qui n'est pas une colonne : il vient d'un relevé
     * fait hors requête. Il n'en reste pas moins un critère de la liste — donc il survit à un
     * tri, il se voit dans l'URL, et il allume le bouton « Reset ». Un critère invisible qui
     * filtre est exactement ce que §10.2 interdit.
     */
    public function test_the_analysis_criterion_behaves_like_the_others(): void
    {
        $filter = DeckListFilter::fromQuery(null, '', null, null, DeckListFilter::ANALYSIS_OUTDATED);

        self::assertSame(['analysis' => DeckListFilter::ANALYSIS_OUTDATED], $filter->toQuery());
        self::assertTrue($filter->isActive());
        self::assertTrue($filter->needsFreshnessSurvey());
    }

    /**
     * Une valeur inconnue retombe sur « tous », comme les autres listes blanches : une URL
     * modifiée à la main ne doit ni lever, ni surtout filtrer sur un état qui n'existe pas.
     */
    public function test_an_unknown_analysis_state_falls_back_to_all(): void
    {
        $filter = DeckListFilter::fromQuery(null, '', null, null, 'stale-ish');

        self::assertSame(DeckListFilter::ANALYSIS_ALL, $filter->analysis);
        self::assertFalse($filter->needsFreshnessSurvey());
    }
}
