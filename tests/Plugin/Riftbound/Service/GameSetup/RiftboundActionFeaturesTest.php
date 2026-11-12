<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActionFeatures;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHandView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Les neuf lectures, sur un vrai plateau** — et surtout : ce qui est ABSENT.
 *
 * `ActionFeature` `#absente` pose la règle (« *une lecture qui n'avait pas lieu d'être est absente,
 * jamais à zéro* ») et ce fichier la vérifie aux deux bouts, parce que les deux se comportent
 * pareil dans la somme et disent des choses opposées : un `0.0` posé partout ferait dire au journal
 * « on a regardé et il n'y avait rien », ce qui est faux, et une mesure qui compterait les lectures
 * faites se tromperait de la même façon.
 */
final class RiftboundActionFeaturesTest extends KernelTestCase
{
    private const BATTLEFIELD = 'ogn-283-298';
    private const UNIT = 'ogn-052-298';

    /**
     * 137 / 150.2 — un Equipment, c'est-à-dire le seul genre de carte qui imprime un Might Bonus.
     *
     * `sfd-095-221` n'est pas pris au hasard : c'est la carte que la mesure d'entrée de la task-44
     * a trouvée en plantant (`src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md#la-402-3-avait-un-trou`), et son `[Equip]` est
     * l'activation que cette tranche fait enfin distinguer d'une autre.
     */
    private const GEAR = 'sfd-095-221';

    /**
     * 820.1.c — `Bellows Breath`, la carte à `[Repeat]` de la liste de Viktor : « *[1][Mind]* », et
     * « *[Repeat] [1][Mind]* » écrit sur la carte. La forme déclarée coûte donc 2 Energy.
     */
    private const REPEAT_SPELL = 'sfd-080-221';

    /**
     * **305 — un `pass` ne touche aucun objet, donc il n'a AUCUNE lecture.** C'est le cas qui
     * distingue « absente » de « zéro » le plus nettement : ce n'est pas une action dont toutes les
     * lectures valent zéro, c'est une action dont aucune lecture n'a de sens.
     */
    public function test_an_action_that_touches_no_object_carries_no_reading(): void
    {
        $features = $this->features()->forOffers($this->board(), 0, [
            ['id' => 'pass', 'type' => 'pass', 'rule' => '305'],
        ]);

        self::assertSame([], $features['pass']);
    }

    /**
     * 142.4.b / 355.9.b / 415.1 — une unité amie au repos à sa Base : la Might est lue, le camp est
     * lu **à zéro** (la lecture a eu lieu), et le Battlefield est **absent** — elle n'est à aucun.
     */
    public function test_a_friendly_unit_at_its_base_reads_might_camp_and_rest(): void
    {
        $board = $this->board();
        $unit = new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'move:p0:unit:0:battlefield:0', 'type' => 'move', 'rule' => '144', 'instanceId' => 'p0:unit:0'],
        ])['move:p0:unit:0:battlefield:0'];

        self::assertSame(4.0, $read[ActionFeature::Might->value]);
        self::assertSame(0.0, $read[ActionFeature::EnemyControlled->value], 'la lecture a eu lieu, et elle vaut 0');
        self::assertSame(0.0, $read[ActionFeature::Exhausted->value]);
        self::assertSame(0.0, $read[ActionFeature::InCombat->value]);
        self::assertArrayNotHasKey(
            ActionFeature::ContestedBattlefield->value,
            $read,
            '190.3.a.1 ne se pose pas à la Base : la clef est absente, pas à zéro',
        );
    }

    /**
     * **355.9.b — une unité d'en face se lit à 1**, et c'est la lecture qui manquait le plus
     * ({@see ActionFeature} `#l-amie-au-repos`) : `first_legal_target` prend la tête d'une liste où
     * la 141.1.a.1 met les deux camps, donc elle vise volontiers une amie.
     */
    public function test_an_enemy_unit_reads_the_other_camp(): void
    {
        $board = $this->boardWithBattlefield();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:unit:0', self::UNIT, 1, 1, ZoneId::Battlefield));

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'target:0:p1:unit:0', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'p1:unit:0'],
        ])['target:0:p1:unit:0'];

        self::assertSame(1.0, $read[ActionFeature::EnemyControlled->value]);
    }

    /**
     * 190.3.a.1 / 415.1 / 466.2.c — une unité épuisée, désignée, à un Battlefield contesté : les
     * trois lectures que le Cleanup et le Combat font déjà.
     */
    public function test_a_designated_unit_at_a_contested_battlefield_reads_all_three(): void
    {
        $board = $this->boardWithBattlefield();
        $unit = new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Battlefield);
        $unit->setExhausted(true);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $board->battlefieldAt(0)->units->add($unit);
        $board->battlefieldAt(0)->applyContested(0);

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'target:0:p0:unit:0', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'p0:unit:0'],
        ])['target:0:p0:unit:0'];

        self::assertSame(1.0, $read[ActionFeature::Exhausted->value]);
        self::assertSame(1.0, $read[ActionFeature::InCombat->value]);
        self::assertSame(1.0, $read[ActionFeature::ContestedBattlefield->value]);
    }

    /**
     * **La DESTINATION l'emporte sur la position actuelle**, et l'ordre compte : un `move:` vers un
     * Battlefield contesté se lit sur sa cible, sans quoi la feature décrirait le passé du coup.
     */
    public function test_a_move_reads_its_destination_and_not_where_the_unit_stands(): void
    {
        $board = $this->boardWithBattlefield(2);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->applyContested(1);

        $read = $this->features()->forOffers($board, 0, [
            [
                'id' => 'move:p0:unit:0:battlefield:1',
                'type' => 'move',
                'rule' => '144',
                'instanceId' => 'p0:unit:0',
                'destination' => 'battlefield:1',
            ],
        ])['move:p0:unit:0:battlefield:1'];

        self::assertSame(1.0, $read[ActionFeature::ContestedBattlefield->value]);
    }

    /**
     * **163.1 — le coût imprimé, lu du corpus**, et la seule des six qui ne vienne pas du plateau.
     * C'est aussi la seule dont une carte de **main** dispose, donc tout ce que la 423.1.a a pour
     * décider ({@see \App\Plugin\Riftbound\Game\Decision\Choice\BestScoreChoicePolicy}
     * `#l-aveu-du-genre`).
     */
    public function test_a_hand_card_reads_its_printed_energy(): void
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:hand:0', self::UNIT, 0, 0, ZoneId::Hand));

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'choice:0:p0:hand:0', 'type' => 'choice', 'rule' => '423.1.a', 'instanceId' => 'p0:hand:0'],
        ])['choice:0:p0:hand:0'];

        self::assertArrayHasKey(ActionFeature::EnergyCost->value, $read);
        self::assertGreaterThan(0.0, $read[ActionFeature::EnergyCost->value]);
    }

    /**
     * **820.1.c / 356 — une forme à `[Repeat]` porte le TOTAL que le moteur ferait payer** (E3/4.1.1,
     * `RiftboundActionFeatures` `#le-cout-est-le-total`) : le montant écrit vient de la carte offerte,
     * et le nombre lu est celui de `RiftboundPlayableCard::totalCost()` sous la même forme.
     */
    public function test_a_repeat_form_reads_the_total_the_engine_would_charge(): void
    {
        $board = $this->board();
        $play = $this->repeatSpellInHand($board);
        $actions = (new RiftboundTurnActions())->forMainPhase(RiftboundTurnActions::NOTHING, [$play], [], []);

        $read = $this->features()->forOffers($board, 0, $actions, [$play]);

        $engine = $play->withDeclared(AdditionalCost::Repeat, AdditionalCost::Repeat->value)->totalCost();
        self::assertSame(2, $engine->energy, 'rule 820.1.c : [1] imprimé, [1] écrit par le Repeat');
        self::assertSame(1.0, $read['play:p0:bellows:0'][ActionFeature::EnergyCost->value], 'la forme nue');
        self::assertSame(
            (float) $engine->energy,
            $read['play:p0:bellows:0:repeat'][ActionFeature::EnergyCost->value],
            'le coût que le moteur ferait payer',
        );
    }

    /**
     * **Sans la carte offerte, le montant écrit n'est pas servi : la clef est ABSENTE**
     * (`#absente-jamais-zero`), et la lecture ne lève plus — elle levait la 820.1.c avant la 4.1.1.
     */
    public function test_a_repeat_form_without_its_offered_card_reads_no_energy_cost(): void
    {
        $board = $this->board();
        $play = $this->repeatSpellInHand($board);
        $actions = (new RiftboundTurnActions())->forMainPhase(RiftboundTurnActions::NOTHING, [$play], [], []);

        $read = $this->features()->forOffers($board, 0, $actions);

        self::assertSame(1.0, $read['play:p0:bellows:0'][ActionFeature::EnergyCost->value]);
        self::assertArrayNotHasKey(ActionFeature::EnergyCost->value, $read['play:p0:bellows:0:repeat']);
        self::assertSame(0.0, $read['play:p0:bellows:0:repeat'][ActionFeature::OnBoard->value], 'le reste est lu');
    }

    /**
     * **106 — la ZONE, et c'est la lecture que `ORDER = [Play, Move]` portait** (task-36).
     *
     * Le test tient les deux bords sur le **même** plateau, parce que la feature ne vaut que par sa
     * différence : une carte de main est hors du Board (108.7), une unité à sa Base y est (107.1),
     * donc un poids sur cette lecture est exactement ce qui sépare « poser » de « bouger ».
     *
     * <a id="jamais-le-verbe"></a>
     * **Et elle ne lit pas le VERBE de l'action**, ce que la forme du test rend visible : les deux
     * offres portent le même préfixe `target:` et rendent des valeurs opposées. Un lecteur qui
     * découperait l'identifiant les classerait pareil ({@see ActionFeature::OnBoard}
     * `#pourquoi-pas-le-genre`).
     */
    public function test_the_board_line_is_read_from_the_zone_and_not_from_the_verb(): void
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:hand:0', self::UNIT, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:base:0', self::UNIT, 0, 0, ZoneId::Base));

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'target:0:p0:hand:0', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'p0:hand:0'],
            ['id' => 'target:0:p0:base:0', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'p0:base:0'],
        ]);

        self::assertSame(0.0, $read['target:0:p0:hand:0'][ActionFeature::OnBoard->value], '108.7');
        self::assertSame(1.0, $read['target:0:p0:base:0'][ActionFeature::OnBoard->value], '107.1');
    }

    /**
     * **108.3 — la Champion Zone tombe du bon côté sans un cas particulier**, et c'est ce qui rend
     * la lecture de zone préférable à une lecture de verbe : un `play:` depuis la Champion Zone
     * (420.1.a) est une pose comme une autre, et `ZoneId::isOnBoard()` le dit déjà.
     */
    public function test_the_champion_zone_reads_as_off_board(): void
    {
        $board = $this->board();
        $board->player(0)->championZone->add(
            new CardInstance('p0:champion:0', self::UNIT, 0, 0, ZoneId::ChampionZone),
        );

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'play:p0:champion:0', 'type' => 'play', 'rule' => '353', 'instanceId' => 'p0:champion:0'],
        ])['play:p0:champion:0'];

        self::assertSame(0.0, $read[ActionFeature::OnBoard->value]);
    }

    /**
     * **137 — la HUITIÈME lecture, et elle est tenue dans les DEUX sens** (task-44, ⚖️ n°1).
     *
     * Une seule assertion ne suffirait pas ici, et c'est tout l'intérêt du test : ce que la lecture
     * doit rendre possible est de **distinguer** deux activations d'une même source
     * ({@see ActionFeature::MightBonus} `#pourquoi-une-huitieme`), donc il faut montrer qu'elle
     * répond pour un Equipment **et** qu'elle se tait pour ce qui n'en est pas un. Un test qui ne
     * ferait que la première moitié resterait vert si la clef était posée partout à `0.0`, ce qui
     * est exactement l'erreur que `#absente-jamais-zero` interdit.
     */
    public function test_a_gear_reads_its_printed_might_bonus_and_a_unit_reads_none(): void
    {
        $board = $this->boardWithBattlefield();
        $board->player(0)->base->add(new CardInstance('p0:gear:0', self::GEAR, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Base));

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'activate:p0:gear:0:0', 'type' => 'discretionary', 'rule' => '377', 'instanceId' => 'p0:gear:0'],
            ['id' => 'move:p0:unit:0:battlefield:0', 'type' => 'discretionary', 'rule' => '144', 'instanceId' => 'p0:unit:0'],
        ]);

        self::assertSame(2.0, $read['activate:p0:gear:0:0'][ActionFeature::MightBonus->value]);
        self::assertArrayNotHasKey(
            ActionFeature::MightBonus->value,
            $read['move:p0:unit:0:battlefield:0'],
            '137 — une unité n’imprime aucun Might Bonus : la clef est absente, pas à zéro',
        );
    }

    /** Une instance que le plateau ne connaît pas ne se lit pas — pas de clef inventée. */
    public function test_an_unknown_instance_reads_nothing(): void
    {
        $features = $this->features()->forOffers($this->board(), 0, [
            ['id' => 'target:0:ghost', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'ghost'],
        ]);

        self::assertSame([], $features['target:0:ghost']);
    }

    /**
     * **338.1.b — `answers_opponent` est posée sur les RÉPONSES et jamais sur la passe.**
     *
     * Les deux moitiés sur le même plateau : la passe ne touche aucun objet, donc elle garde son
     * vecteur vide (`#absente`) — et c'est ce qui donne son sens au score, puisque la lecture
     * déplace le rang des réponses **par rapport à** elle
     * ({@see ActionFeature::AnswersOpponent} `#elle-ne-classe-pas-entre-elles`).
     */
    public function test_the_reaction_window_reads_who_owns_the_top_chain_item(): void
    {
        $board = $this->boardWithBattlefield();
        $board->player(1)->base->add(new CardInstance('p1:unit:0', self::UNIT, 1, 1, ZoneId::Base));
        $this->closeTheStateFor($board, controller: 0);

        $features = $this->features()->forReactionWindow($board, 1, [
            ['id' => 'chain:pass_priority', 'type' => 'reaction', 'rule' => '338.1.b'],
            ['id' => 'play:p1:unit:0', 'type' => 'reaction', 'rule' => '338.1.a', 'instanceId' => 'p1:unit:0'],
        ]);

        self::assertSame([], $features['chain:pass_priority'], 'rule 338.1.b : rien à lire');
        self::assertSame(
            1.0,
            $features['play:p1:unit:0'][ActionFeature::AnswersOpponent->value],
            'rule 338.1.b : l’item du dessus est à l’adversaire',
        );
    }

    /**
     * **L'autre bord : répondre à SON PROPRE item lit `0.0`**, et la lecture a bien eu lieu.
     *
     * C'est le cas réel de la 337.4 — le contrôleur d'un item qui vient d'être finalisé reçoit
     * Priority le premier, donc la première fenêtre d'une Chain est toujours celle du joueur qui
     * vient de jouer. Un `1.0` inconditionnel aurait passé le test précédent et affirmé que ce
     * siège répond à quelqu'un d'autre.
     */
    public function test_answering_your_own_chain_item_reads_zero(): void
    {
        $board = $this->boardWithBattlefield();
        $board->player(0)->base->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Base));
        $this->closeTheStateFor($board, controller: 0);

        $features = $this->features()->forReactionWindow($board, 0, [
            ['id' => 'play:p0:unit:0', 'type' => 'reaction', 'rule' => '338.1.a', 'instanceId' => 'p0:unit:0'],
        ]);

        self::assertSame(0.0, $features['play:p0:unit:0'][ActionFeature::AnswersOpponent->value]);
    }

    /**
     * **Et elle est ABSENTE de `forOffers()`**, qui est la porte des trois autres genres notés.
     *
     * C'est ce qui garde la task-74 imputable à la fenêtre ({@see RiftboundActionFeatures}
     * `#pourquoi-une-porte-a-part`) : sans ce bord, une Chain existante aurait ajouté une lecture
     * aux ciblages et aux paiements, et déplacé des scores que trois tranches ont déjà mesurés.
     */
    public function test_the_other_genres_never_read_the_window(): void
    {
        $board = $this->boardWithBattlefield();
        $board->player(0)->base->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Base));
        $this->closeTheStateFor($board, controller: 1);

        $features = $this->features()->forOffers($board, 0, [
            ['id' => 'target:0:p0:unit:0', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'p0:unit:0'],
        ]);

        self::assertArrayNotHasKey(
            ActionFeature::AnswersOpponent->value,
            $features['target:0:p0:unit:0'],
            'la lecture appartient à la fenêtre, pas au ciblage',
        );
    }

    /** 359.3.c — un sort finalisé du siège nommé : la fenêtre que la 338.1 ouvre. */
    private function closeTheStateFor(Boardgame $board, int $controller): void
    {
        $item = new ChainItem('p' . $controller . ':spell:0', $controller, ChainItemKind::Spell);
        $item->finalize();
        $board->pushChainItem($item);
    }

    /** `Bellows Breath` en main, offerte nue et sous `[Repeat]` — la forme de `RiftboundPlayableCards`. */
    private function repeatSpellInHand(Boardgame $board): RiftboundPlayableCard
    {
        $board->player(0)->hand->add(new CardInstance('p0:bellows:0', self::REPEAT_SPELL, 0, 0, ZoneId::Hand));

        return new RiftboundPlayableCard(
            'p0:bellows:0',
            self::REPEAT_SPELL,
            ['instanceId' => 'p0:bellows:0', 'cardId' => self::REPEAT_SPELL],
            new CardCost(1, 1, ['mind']),
            ChainItemKind::Spell,
            [new PaymentOption()],
            locations: [],
            additionalCosts: [AdditionalCost::Repeat],
            additionalOptions: [AdditionalCost::Repeat->value => [new PaymentOption()]],
            additionalWritten: [AdditionalCost::Repeat->value => new CardCost(1, 1, ['mind'])],
        );
    }

    private function features(): RiftboundActionFeatures
    {
        self::bootKernel();

        /** @var RiftboundHandView $hands */
        $hands = self::getContainer()->get(RiftboundHandView::class);

        // Une Might DÉCLARÉE plutôt que lue du corpus : ce test mesure ce que la feature RECOPIE,
        // pas ce que le résolveur calcule (`LayersResolverTest` tient l'autre moitié).
        //
        // 137 — le MÊME objet sert de `PrintedCharacteristics` au troisième argument, et c'est ce
        // qui garde le test honnête : la lecture de Might Bonus vient de la même déclaration que
        // celle de Might, donc `self::GEAR` porte 2 et `self::UNIT` n'en porte aucun — l'absence
        // que `#absente-jamais-zero` exige est ainsi DÉCLARÉE plutôt que simulée.
        $printed = new DeclaredCharacteristics([self::UNIT => 4], [], [self::GEAR => 2]);

        return new RiftboundActionFeatures(new LayersResolver($printed), $hands, $printed);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-features', 'Alice', 'Bo', rngSeed: 31, firstPlayerIndex: 0);
    }

    private function boardWithBattlefield(int $count = 1): Boardgame
    {
        $board = $this->board();
        $battlefields = [];
        for ($index = 0; $index < $count; ++$index) {
            $battlefields[] = new Battlefield(
                new CardInstance('bf:' . $index, self::BATTLEFIELD, 0, 0, ZoneId::Battlefield),
            );
        }
        $board->setBattlefields($battlefields);

        return $board;
    }
}
