<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHiddenCards;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHideView;
use App\Tests\Plugin\Riftbound\Game\Effect\DeclaredAffectedObjects;
use PHPUnit\Framework\TestCase;

/**
 * **811.1.b — l'OFFRE d'un Hide**, et les cinq prérequis que la règle écrit.
 *
 * ```
 * 811.1.b. While this card is in your hand or in your Champion Zone on your turn during an Open
 *          State, you may pay [A] to hide this facedown at a battlefield you control that doesn't
 *          already have a facedown card hidden there …
 * 107.3.b. Each Facedown Zone has a maximum occupancy of one card.
 * 107.3.c. Cards can only be placed in or occupy the Facedown Zone if the controller of the card
 *          also controls the associated Battlefield.
 * ```
 *
 * <a id="une-offre-doit-etre-vraie"></a>
 * **Ce que ces tests tiennent en plus de ceux de la Game Action** : la Game Action REFUSE, l'offre
 * N'ÉNUMÈRE PAS — et ce ne sont pas les mêmes questions. Un `hide:` énuméré sur un pool qui ne
 * couvre pas serait un `422` promis au clic, ce que
 * `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource` interdit partout ailleurs.
 *
 * <a id="le-mot-clef-est-lu-du-corpus"></a>
 * **Le mot-clef `[Hidden]` est la seule question que `Game/` ne peut pas poser** (811.5, §7.3) :
 * elle se lit dans l'artefact, donc elle vit ici et jamais dans la Game Action. C'est aussi ce qui
 * fait de cette classe la seule de tout le chemin à ouvrir un fichier.
 */
final class RiftboundHideViewTest extends TestCase
{
    private const HIDDEN = 'a-hidden';
    private const PLAIN = 'a-plain';
    private const SCOUT = 'a-scout';

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/hide-view-' . bin2hex(random_bytes(6));
        mkdir($this->dir);

        $this->artifact(self::HIDDEN, [['kind' => 'keyword', 'keywordId' => 'hidden', 'value' => null]]);
        $this->artifact(self::PLAIN, []);
        $this->artifact(self::SCOUT, [$this->swiftScout()]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->dir);
    }

    /** **811.1.b** — une entrée par couple (carte, Battlefield contrôlé dont la zone est libre). */
    public function test_a_hidden_card_is_offered_to_each_free_controlled_battlefield(): void
    {
        $game = $this->board();
        $this->inHand($game, self::HIDDEN);

        self::assertSame(
            [['instanceId' => 'p0:hand:0', 'cardId' => self::HIDDEN, 'battlefieldIndex' => 0]],
            $this->view()->of($game, 0),
        );
    }

    /**
     * **811.5 / §7.3** — une carte qui n'imprime pas `[Hidden]` n'est jamais offerte
     * (`#le-mot-clef-est-lu-du-corpus`).
     */
    public function test_a_card_without_the_keyword_is_never_offered(): void
    {
        $game = $this->board();
        $this->inHand($game, self::PLAIN);

        self::assertSame([], $this->view()->of($game, 0));
    }

    /** **107.3.c** — un lieu qu'on ne contrôle pas ne reçoit rien, même vide. */
    public function test_a_battlefield_this_seat_does_not_control_is_not_offered(): void
    {
        $game = $this->board();
        $this->inHand($game, self::HIDDEN);

        $offers = $this->view()->of($game, 0);

        self::assertSame([0], array_column($offers, 'battlefieldIndex'), 'ni le lieu d’en face, ni celui de personne');
    }

    /** **107.3.b** — « *a maximum occupancy of one card* ». */
    public function test_an_occupied_facedown_zone_is_not_offered(): void
    {
        $game = $this->board();
        $this->inHand($game, self::HIDDEN);

        $already = new CardInstance('p0:hidden:1', self::HIDDEN, 0, 0, ZoneId::FacedownZone);
        $already->markHiddenAt(1);
        $game->battlefieldAt(0)->facedownZone->add($already);

        self::assertSame([], $this->view()->of($game, 0));
    }

    /** **811.1.b** — « *on **your** turn* ». */
    public function test_nothing_is_offered_on_another_seats_turn(): void
    {
        $game = $this->board();
        $this->inHand($game, self::HIDDEN);

        self::assertSame([], $this->view()->of($game, 1));
    }

    /** **811.1.b** — « *during an **Open State*** » (310.2 : une Chain qui existe le ferme). */
    public function test_nothing_is_offered_while_the_state_is_closed(): void
    {
        $game = $this->board();
        $this->inHand($game, self::HIDDEN);
        $game->chain()->push(new ChainItem('p0:other:0', 0, ChainItemKind::Spell));

        self::assertSame([], $this->view()->of($game, 0));
    }

    /** **445.1** — une offre doit être vraie (`#une-offre-doit-etre-vraie`). */
    public function test_nothing_is_offered_when_the_pool_cannot_pay(): void
    {
        $game = $this->board();
        $this->inHand($game, self::HIDDEN);
        self::assertTrue($game->player(0)->spendPower('fury'));

        self::assertSame([], $this->view()->of($game, 0));
    }

    /** **811.1.b / 135.2.e.5** — le coût par défaut est celui de la RÈGLE, un `[A]`. */
    public function test_the_default_cost_is_the_any_power_of_the_rule(): void
    {
        $cost = $this->view()->costOf($this->board(), 0);

        self::assertSame(0, $cost->energy);
        self::assertSame(0, $cost->power);
        self::assertSame(1, $cost->anyPower, 'rule 135.2.e.5');
    }

    /**
     * **002 — « *Card text supersedes rules text* »** : `Swift Scout` remplace le `[A]` par `[1]`.
     *
     * C'est un coût **ALTERNATIF** et non une remise ({@see \App\Plugin\Riftbound\Service\GameSetup\
     * HideCostShape} `#un-cout-alternatif-et-pas-une-remise`) : deux composantes bougent en sens
     * opposés, ce qu'un `CostModifier` ne sait pas écrire.
     */
    public function test_a_board_card_can_write_the_cost_instead_of_the_rule(): void
    {
        $game = $this->board();
        $game->player(0)->base->add(new CardInstance('p0:scout:0', self::SCOUT, 0, 0, ZoneId::Base));

        $cost = $this->view()->costOf($game, 0);

        self::assertSame(1, $cost->energy, '002 : « *pay [1] … instead of [A]* »');
        self::assertSame(0, $cost->anyPower, 'le `[A]` de la règle est REMPLACÉ, pas cumulé');
    }

    /**
     * **131.4 / 358.2 — rien n'est stocké**, donc une `Swift Scout` qui meurt fait **remonter** le
     * prix au `[A]` de la règle. C'est la stance de `CostModifier` `#derive-jamais-stocke`.
     */
    public function test_the_written_cost_disappears_with_its_source(): void
    {
        $game = $this->board();
        $scout = new CardInstance('p0:scout:0', self::SCOUT, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($scout);

        $game->player(0)->base->remove($scout->instanceId);

        self::assertSame(1, $this->view()->costOf($game, 0)->anyPower, 'le prix remonte');
    }

    private function view(): RiftboundHideView
    {
        $reader = new RiftboundCardAstReader($this->dir);

        return new RiftboundHideView(
            new RiftboundHiddenCards($reader),
            // 356 — le site unique du coût. Ses trois collaborateurs ne sont PAS lus par
            // `totalForHide()`, et c'est la 811.1.c.1 qui le dit : « *Hide is not a subset of Play*
            // », donc aucun modificateur de la 356.4 ne l'atteint
            // ({@see CostResolver} `#aucun-modificateur-natteint-un-hide`). Ils sont donc montés au
            // plus simple, comme `GameScenarioRunner` le fait déjà.
            new CostResolver(new DeclaredCharacteristics(), new DeclaredAffectedObjects(), new NoDelayedAbilities(), new LayersResolver(new DeclaredCharacteristics())),
        );
    }

    /**
     * Le siège 0 joue, contrôle le Battlefield 0 et tient un Power ; le siège 1 contrôle le
     * Battlefield 1 ; **personne** ne contrôle le Battlefield 2 (190.2.b).
     */
    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-hide-view', 'Alice', 'Bo', rngSeed: 11, firstPlayerIndex: 0);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield), controllerIndex: 1),
            new Battlefield(new CardInstance('bf:2', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();
        $game->player(0)->addPower('fury');
        $game->player(1)->addPower('fury');

        return $game;
    }

    private function inHand(Boardgame $game, string $cardId): void
    {
        $game->player(0)->hand->add(new CardInstance('p0:hand:0', $cardId, 0, 0, ZoneId::Hand));
        $game->player(1)->hand->add(new CardInstance('p1:hand:0', $cardId, 1, 1, ZoneId::Hand));
    }

    /**
     * Le nœud de `Swift Scout` (ogn-263-298), recopié du corpus : un `cost_gated` **optionnel** dont
     * le `then` est une action `hide` visant « *a card with [Hidden]* ».
     *
     * @return array<string, mixed>
     */
    private function swiftScout(): array
    {
        return [
            'kind' => 'static',
            'condition' => null,
            'modifier' => [
                'kind' => 'cost_gated',
                'cost' => ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                'then' => [
                    'kind' => 'action',
                    'effectId' => 'hide',
                    'amount' => null,
                    'target' => [
                        'bindingId' => null,
                        'determiner' => 'a',
                        'quantity' => null,
                        'filter' => [
                            'cardTypeIds' => [],
                            'tags' => [],
                            'lacksTags' => [],
                            'controller' => null,
                            'namedConditions' => [],
                            'lacksNamedConditions' => [],
                            'hasKeywordIds' => ['hidden'],
                            'excludes' => null,
                            'statComparisons' => [],
                            'hasNamedTag' => null,
                        ],
                        'zone' => null,
                        'reference' => null,
                    ],
                ],
                'optional' => true,
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $abilities
     */
    private function artifact(string $cardId, array $abilities): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode(['schemaVersion' => '2.162', 'cardId' => $cardId, 'abilities' => $abilities]),
        );
    }
}
