<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Choice;

use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Game\Decision\Choice\FirstCardInHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard;
use PHPUnit\Framework\TestCase;

/**
 * **423.1.a — ce qu'un siège CPU défausse**, et le nom qui l'avoue.
 *
 * La moitié « répondeur » de l'attente `choice`, écrite dans le commit qui l'ouvre : une résolution
 * suspendue que personne ne saurait reprendre serait une Chain qui ne se vide jamais.
 */
final class FirstCardInHandPolicyTest extends TestCase
{
    /** Le nom est le contrat : une mesure qui lit `decided_by` doit savoir qu'elle ne compare rien. */
    public function test_the_name_admits_what_it_does(): void
    {
        self::assertSame('first_card_in_hand', (new FirstCardInHandPolicy())->name());
    }

    /** « Première » veut dire première dans l'ordre de la main, et rien d'autre (`#aveu`). */
    public function test_it_takes_the_head_of_the_hand(): void
    {
        $view = new ChoiceView(0, 2, 1, [
            new OfferedDiscard('choice:2:p0:a:0', 2),
            new OfferedDiscard('choice:2:p0:b:0', 2),
        ]);

        self::assertSame('choice:2:p0:a:0', (new FirstCardInHandPolicy())->choose($view));
        self::assertSame(2, $view->count());
    }

    /**
     * **423.4 — une vue sans candidate est un défaut de moteur**, pas une question plus simple.
     *
     * La règle borne le nombre de désignations dues par la taille de la main **au moment où la
     * question se pose** (`PlayCard` `#quatre-vingt-deux-quatre`), donc une main vide ne suspend
     * rien. Arriver ici avec une liste vide voudrait dire que l'offre et l'exécution ont cessé
     * d'être d'accord — d'où une `LogicException` et non un refus poli.
     */
    public function test_a_view_with_no_card_is_refused_loudly(): void
    {
        $this->expectException(\LogicException::class);

        new ChoiceView(0, 0, 1, []);
    }

    /**
     * `remaining` est **porté** et jamais recompté : « Discard 2 » pose deux questions, et une
     * politique doit pouvoir le consigner sans relire le plateau — qu'elle n'a pas (`ChoiceView`
     * `#masquage`).
     */
    public function test_the_view_carries_how_many_designations_are_still_due(): void
    {
        $view = new ChoiceView(1, 0, 2, [new OfferedDiscard('choice:0:p1:a:0', 0)]);

        self::assertSame(2, $view->remaining, 'rule 422.5');
        self::assertSame(1, $view->seatIndex);
        self::assertSame(0, $view->stepIndex);
        self::assertSame('422.1.a', $view->cards[0]->rule);
    }
}
