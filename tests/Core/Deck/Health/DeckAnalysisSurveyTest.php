<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Health;

use App\Core\Deck\Health\DeckAnalysisSurvey;
use PHPUnit\Framework\TestCase;

/**
 * Ce que la console affiche à partir du relevé — donc ce qu'un chiffre faux ferait croire.
 *
 * Le relevé existe parce que « analysés / total » rangeait dans la même case un deck jamais
 * analysé et un deck analysé par une version antérieure de l'algorithme. Les tests portent
 * sur cette distinction et sur les deux endroits où elle pourrait se reperdre : le compte des
 * à-jour, et la liste que suit le lien « N à recalculer ».
 */
final class DeckAnalysisSurveyTest extends TestCase
{
    public function test_up_to_date_excludes_both_kinds_of_outdated(): void
    {
        $survey = new DeckAnalysisSurvey(10, [1, 2], [3], ['riftbound' => '3.4']);

        self::assertSame(7, $survey->upToDateCount());
        self::assertSame(3, $survey->outdatedCount());
    }

    /**
     * Un deck ne peut pas être à la fois sans analyse et avec une analyse périmée, mais rien
     * dans les types ne l'interdit — et un doublon ferait afficher « 4 à recalculer » pour
     * trois decks, puis mènerait à une liste de trois. Le compteur et sa cible doivent
     * s'accorder, sinon c'est le lien qu'on croit cassé.
     */
    public function test_the_two_kinds_are_merged_without_double_counting(): void
    {
        $survey = new DeckAnalysisSurvey(5, [1, 2], [2, 3], []);

        self::assertSame([1, 2, 3], $survey->outdatedDeckIds());
        self::assertSame(3, $survey->outdatedCount());
    }

    /** Un seul jeu analysable : la version se lit seule, sans son slug qui n'apprendrait rien. */
    public function test_a_single_analyser_shows_its_version_alone(): void
    {
        self::assertSame('3.4', (new DeckAnalysisSurvey(1, [], [], ['riftbound' => '3.4']))->versionLabel());
    }

    /**
     * Dès qu'il y en a deux, « 3.4 » ne veut plus rien dire : deux jeux ont deux analyseurs et
     * deux versions, et la phrase du bandeau les couvre tous les deux.
     */
    public function test_several_analysers_are_named(): void
    {
        $survey = new DeckAnalysisSurvey(1, [], [], ['riftbound' => '3.4', 'magic' => '1.0']);

        self::assertSame('riftbound 3.4 · magic 1.0', $survey->versionLabel());
    }

    /** Aucun analyseur : un tiret, jamais une version inventée ni une chaîne vide. */
    public function test_no_analyser_at_all_is_said_rather_than_left_blank(): void
    {
        self::assertSame('—', (new DeckAnalysisSurvey(0, [], [], []))->versionLabel());
    }
}
