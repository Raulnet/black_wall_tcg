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

    /**
     * La page et sa taille se lisent de `page` / `per` ; une valeur forgée retombe sur le défaut
     * au lieu de lever — une URL modifiée à la main ne fait jamais un 500.
     */
    public function test_page_and_page_size_are_read_from_the_query(): void
    {
        $filter = DeckListFilter::fromQuery(null, '', null, null, null, '3', '25');

        self::assertSame(3, $filter->page);
        self::assertSame(25, $filter->perPage);
    }

    public function test_a_forged_page_or_page_size_falls_back_to_the_default(): void
    {
        foreach ([['abc', '7'], ['0', '-50'], ['-4', 'many'], [null, null]] as [$page, $per]) {
            $filter = DeckListFilter::fromQuery(null, '', null, null, null, $page, $per);

            self::assertSame(1, $filter->page, sprintf('page=%s', var_export($page, true)));
            self::assertSame(DeckListFilter::DEFAULT_PER_PAGE, $filter->perPage);
        }

        self::assertContains(DeckListFilter::DEFAULT_PER_PAGE, DeckListFilter::PER_PAGES);
    }

    /**
     * `per` voyage dans l'URL hors défaut, `page` jamais : un lien de tri ou un formulaire soumis
     * repart en page 1, et le paginateur pose lui-même le numéro — deux `page` dans un lien
     * seraient l'un écrasant l'autre.
     */
    public function test_the_page_size_travels_in_the_query_and_the_page_never_does(): void
    {
        $filter = DeckListFilter::fromQuery(null, '', null, 'cards_desc', null, '2', '25');

        self::assertSame(['sort' => 'cards_desc', 'per' => 25], $filter->toQuery());

        $default = DeckListFilter::fromQuery(null, '', null, null, null, '2', '50');
        self::assertSame([], $default->toQuery());
    }

    /** Une taille de page choisie est un critère : elle allume « Reset » ; une page seule, non. */
    public function test_a_non_default_page_size_makes_the_filter_active_and_a_page_alone_does_not(): void
    {
        self::assertTrue(DeckListFilter::fromQuery(null, '', null, null, null, null, '100')->isActive());
        self::assertFalse(DeckListFilter::fromQuery(null, '', null, null, null, '4', null)->isActive());
    }
}
