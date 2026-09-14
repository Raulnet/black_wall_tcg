<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Showdown;

use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Showdown\FirstShowdownPlayPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\OfferedShowdownAction;
use App\Plugin\Riftbound\Game\Decision\Showdown\PassFocusAlwaysPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownActionKind;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use PHPUnit\Framework\TestCase;

/**
 * **Ce que les deux politiques de Showdown décident, sur la vue et sur elle seule** (347).
 *
 * Le pendant de ce que `GameSessionCpuShowdownTest` `#ce-quil-garde` ne peut PAS dire : ce fichier
 * prouve le **choix** sur une liste fabriquée, l'autre prouve que l'identifiant choisi est
 * réellement exécutable par le chemin de l'humain. Les deux ensemble ferment la boucle ; ni l'un ni
 * l'autre seul ne suffirait.
 */
final class ShowdownPolicyTest extends TestCase
{
    /** 347.2 — l'aveu rend le Focus, quoi que la fenêtre porte. */
    public function test_the_default_passes_the_focus_even_when_it_was_offered_something(): void
    {
        self::assertNull((new PassFocusAlwaysPolicy())->choose($this->windowWithTwoAnswers()));
        self::assertSame('pass_focus_always', (new PassFocusAlwaysPolicy())->name());
    }

    /** 347.1 — le premier geste de l'offre qui ne soit pas la passe, dans l'ordre du moteur. */
    public function test_the_first_showdown_play_takes_the_first_offered_answer(): void
    {
        self::assertSame(
            'play:p1:card:0',
            (new FirstShowdownPlayPolicy())->choose($this->windowWithTwoAnswers()),
            'l’ordre est celui de `forShowdown()` : la passe, puis les cartes, puis les capacités',
        );
        self::assertSame('first_showdown_play', (new FirstShowdownPlayPolicy())->name());
    }

    /**
     * **Une fenêtre qui n'offre que la passe rend `null`, et ce n'est PAS une décision de passer.**
     *
     * La nuance se lit dans le journal et non ici ({@see FirstShowdownPlayPolicy::choose()}) :
     * `RiftboundAdvanceSession::showdownWindow()` `#passe` consigne `only_legal_action` quand
     * l'offre n'avait qu'une entrée, donc cette politique ne peut pas se voir créditer d'un choix
     * qu'elle n'a pas eu à faire.
     */
    public function test_a_window_with_nothing_to_answer_yields_null_under_both_policies(): void
    {
        $window = new ShowdownView(1, [$this->pass()], battlefieldIndex: 0, friendlyUnits: 0, enemyUnits: 1);

        self::assertNull((new FirstShowdownPlayPolicy())->choose($window));
        self::assertNull((new PassFocusAlwaysPolicy())->choose($window));
        self::assertSame(1, $window->count(), 'c’est ce compte que l’appelant lit pour décider du nom');
    }

    /**
     * **Le genre se lit de la VUE et jamais d'un `substr`** ({@see ShowdownActionKind}
     * `#trois-comme-la-338-1`) : un identifiant d'instance contient lui-même des deux-points.
     */
    public function test_the_kind_of_an_action_is_read_from_the_view(): void
    {
        $window = $this->windowWithTwoAnswers();

        self::assertSame(ShowdownActionKind::Pass, $window->kindOf(RiftboundTurnActions::PASS_FOCUS));
        self::assertSame(ShowdownActionKind::Play, $window->kindOf('play:p1:card:0'));
        self::assertSame(ShowdownActionKind::Activate, $window->kindOf('activate:p1:source:0'));
        self::assertNull($window->kindOf('play:p1:absent:0'), 'ce que l’offre ne porte pas n’a aucun genre');
    }

    /**
     * **La fenêtre dit OÙ elle se tient, et ce n'est pas du décor** ({@see ShowdownView}
     * `#la-fenetre-est-un-lieu`) : c'est ce qui distingue cette vue de `ReactionView`, dont
     * l'étape Execute de la 338.1 ne se tient nulle part. Le ⚖️ n°1 de la task-115 a reconduit les
     * deux vues séparées, et une vue qui ne porterait que l'offre n'aurait rien pour le justifier.
     */
    public function test_the_view_carries_the_place_of_the_showdown_and_its_garrisons(): void
    {
        $window = $this->windowWithTwoAnswers();

        self::assertSame(1, $window->seatIndex, '308.1.a — le siège interrogé EST le détenteur du Focus');
        self::assertSame(1, $window->battlefieldIndex, 'rule 335 — un Showdown se tient à un Battlefield');
        self::assertSame(2, $window->friendlyUnits, 'rule 190.3.a.1 — la garnison de CE siège');
        self::assertSame(3, $window->enemyUnits, 'rule 190.3.a.1 — celle d’en face');
    }

    /**
     * **Le catalogue résout les deux noms, et rien d'autre** ({@see ShowdownPolicyCatalog}
     * `#jamais-deux-listes`) : un nom inconnu est un REFUS et jamais un repli sur le défaut, parce
     * que l'appelant en fait un `422` à la création de la partie.
     */
    public function test_the_catalogue_resolves_its_two_names_and_refuses_the_rest(): void
    {
        $catalogue = new ShowdownPolicyCatalog();

        self::assertSame(['pass_focus_always', 'first_showdown_play'], $catalogue->names(), 'le défaut d’abord');
        self::assertInstanceOf(PassFocusAlwaysPolicy::class, $catalogue->fromName('pass_focus_always'));
        self::assertInstanceOf(FirstShowdownPlayPolicy::class, $catalogue->fromName('first_showdown_play'));
        self::assertNull($catalogue->fromName('first_reaction'), 'un nom d’un AUTRE genre n’est pas résolu ici');
        self::assertNull($catalogue->fromName('bogus'));
    }

    /**
     * **Les trois vocabulaires du préfixe `deck_plan:` sont DISJOINTS**, et c'est ce qui autorise
     * `RiftboundSeatPolicyResolver` `#un-prefixe-trois-genres` à les lire l'un après l'autre.
     *
     * Le `RiftboundSessionSetup` publie les trois listes bout à bout : un nom partagé ferait qu'un
     * `behaviour` accepté à la création désigne un genre au client et un autre au résolveur.
     */
    public function test_the_showdown_names_collide_with_no_other_genre(): void
    {
        self::assertSame(
            [],
            array_values(array_intersect(
                (new ShowdownPolicyCatalog())->names(),
                (new ReactionPolicyCatalog())->names(),
            )),
            'aucun nom n’appartient à deux catalogues',
        );
    }

    private function windowWithTwoAnswers(): ShowdownView
    {
        return new ShowdownView(
            1,
            [
                $this->pass(),
                new OfferedShowdownAction('play:p1:card:0', ShowdownActionKind::Play, '347.1'),
                new OfferedShowdownAction('activate:p1:source:0', ShowdownActionKind::Activate, '347.1'),
            ],
            battlefieldIndex: 1,
            friendlyUnits: 2,
            enemyUnits: 3,
        );
    }

    private function pass(): OfferedShowdownAction
    {
        return new OfferedShowdownAction(RiftboundTurnActions::PASS_FOCUS, ShowdownActionKind::Pass, '347.2');
    }
}
