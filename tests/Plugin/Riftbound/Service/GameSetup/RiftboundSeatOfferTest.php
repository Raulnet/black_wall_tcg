<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce qu'un état Closed laisse d'une offre**, mesuré sur les vraies cartes du corpus.
 *
 * `RiftboundPlayableCardsTest` répond à « qu'est-ce qui est jouable » ; celui-ci répond à la
 * question que la task-12 ajoute : **parmi ces cartes, lesquelles la 813.1.c.1 autorise pendant que
 * la Chain existe**, et que faire quand la réponse est « aucune » (le Smart Pass).
 *
 * <a id="trois"></a>
 * ## Les trois sorts du corpus, et pourquoi ils suffisent
 *
 * | Carte | Coût | `[Reaction]` |
 * |---|---|---|
 * | `Consult the Past` (`ogn-083-298`) | 4 Energy | **oui** (avec `[Hidden]`) |
 * | `Premonition` (`sfd-087-221`) | 2 Energy + 3 Power Mind | **oui** |
 * | `Progress Day` (`ogn-114-298`) | 6 Energy + 1 Power Mind | non |
 *
 * Deux permissions et un refus sur des cartes que le moteur sait jouer de bout en bout : c'est
 * exactement la partition dont le filtre a besoin, et elle vient du corpus plutôt que d'une fixture
 * — une carte inventée prouverait que le filtre lit un champ, pas qu'il lit la bonne carte.
 *
 * **Le plateau est tout en runes Mind**, et ce n'est pas un détail : deux des trois sorts demandent
 * du Power Mind, que seul le Recycle d'une rune Mind produit (164.2.b). Un plateau Fury les rendrait
 * injouables pour une raison juste et ferait mesurer le plateau au lieu du filtre.
 */
final class RiftboundSeatOfferTest extends KernelTestCase
{
    /** 4 Energy, `[Hidden]` + `[Reaction]`, « Draw 2 ». */
    private const REACTION_SPELL = 'ogn-083-298';

    /** 2 Energy + 3 Power Mind, `[Reaction]`, « Draw 3 ». */
    private const OTHER_REACTION_SPELL = 'sfd-087-221';

    /** 6 Energy + 1 Power Mind, **aucun mot-clef**, « Draw 4 ». */
    private const PLAIN_SPELL = 'ogn-114-298';

    /** `Shipyard Skulker` — une unité vanilla à 3 Energy, sans le moindre mot-clef. */
    private const UNIT = 'ogn-175-298';

    private const MIND_RUNE = 'ogn-089-298';

    /**
     * **813.1.c.1 — le filtre garde les Reactions et rien qu'elles.**
     *
     * Les quatre cartes sont payables, donc toutes les quatre sont dans `plays` ; deux seulement
     * survivent au filtre. C'est ce qui prouve que la ligne tracée est bien le mot-clef et non un
     * effet de bord du coût ou du type — une unité `[Reaction]` serait gardée aussi, la 813.3.a le
     * dit, et l'unité vanilla est ici pour montrer que ce n'est pas « les sorts » qu'on filtre.
     */
    public function test_only_reaction_cards_survive_the_closed_state(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([
            self::REACTION_SPELL,
            self::PLAIN_SPELL,
            self::OTHER_REACTION_SPELL,
            self::UNIT,
        ]);
        $offer = $this->offer()->of($board, 0);

        self::assertSame(
            [self::REACTION_SPELL, self::PLAIN_SPELL, self::OTHER_REACTION_SPELL, self::UNIT],
            array_map(static fn (object $play): string => $play->cardId, $offer['plays']),
            'les quatre sont payables : le filtre ne doit pas être une question de coût',
        );

        self::assertSame(
            [self::REACTION_SPELL, self::OTHER_REACTION_SPELL],
            array_map(static fn (object $play): string => $play->cardId, $this->offer()->reactions($offer)),
            'rule 813.1.c.1',
        );
    }

    /**
     * **338.1 — la liste offerte : passer d'abord, puis ce que la fenêtre autorise.**
     *
     * L'ordre est celui que `RiftboundTurnActions` `#fenetre` fixe, et la règle citée est **338.1.a**
     * et non 353 : un écran qui afficherait « 305 » ou « 353 » à côté d'une Reaction dirait que la
     * Main Phase autorise ce clic, ce qui est faux en état Closed.
     */
    public function test_the_window_offers_the_pass_first_then_each_reaction(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::REACTION_SPELL, self::PLAIN_SPELL]);
        $actions = $this->offer()->reactionActions($this->offer()->of($board, 0));

        self::assertSame(
            [ChainProcess::PASS_PRIORITY, 'play:p0:' . self::REACTION_SPELL . ':0'],
            array_column($actions, 'id'),
        );
        self::assertSame(['338.1.b', '338.1.a'], array_column($actions, 'rule'));
    }

    /**
     * **§45-46 — le Smart Pass ne se déclenche que sur une main sans réponse.**
     *
     * Les deux moitiés du contrat, sur le même plateau à une carte près : avec une Reaction en main
     * le moteur ne décide rien, sans elle il passe. C'est ce qui empêche le Smart Pass de dévorer la
     * fenêtre que ce chantier vient d'ouvrir.
     */
    public function test_the_smart_pass_fires_only_when_nothing_can_answer(): void
    {
        $this->skipWithoutArtifacts();

        $withAnAnswer = $this->boardHolding([self::REACTION_SPELL]);
        $this->closeTheState($withAnAnswer);
        self::assertFalse($this->offer()->smartPasses($withAnAnswer, 0), 'une réponse existe');

        $withNone = $this->boardHolding([self::PLAIN_SPELL]);
        $this->closeTheState($withNone);
        self::assertTrue($this->offer()->smartPasses($withNone, 0), 'rule 338.1 : seul le Pass reste');
    }

    /**
     * **Le Smart Pass est une propriété de la MAIN, jamais de la Chain.**
     *
     * Le même siège, la même main sans réponse — et pourtant `false`, parce qu'il n'y a pas de
     * fenêtre : sans Chain, la 359.3.c n'a rien ouvert et la Main Phase attend le joueur pour de
     * vraies raisons (410.1). Un Smart Pass qui répondrait `true` ici passerait Priority que
     * personne ne détient.
     */
    public function test_the_smart_pass_needs_a_window_to_exist(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAIN_SPELL]);

        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 309.1 : aucune Chain, aucune fenêtre');
    }

    /**
     * **444 + 444.2.c — ce qu'un état Closed laisse au CONTRÔLEUR de l'item Pending.**
     *
     * Deux réponses, assemblées en une liste et dans cet ordre : les capacités `[Add]` du plateau
     * d'abord (elles ne bougent pas d'un pas à l'autre), les rangs de paiement ensuite (recalculés
     * dès que le pool grossit). C'est la liste que trois lecteurs partagent — la projection, le
     * journal et l'appartenance (`RiftboundSeatOffer` `#deux-reponses`).
     *
     * **La règle citée n'est pas celle de la Main Phase**, et c'est la moitié du test : la 444.2.c
     * est la permission qui ouvre l'activation *ici*, quand la 429.2 est celle qui l'ouvre en
     * Neutral Open. Le `type` suit — `pay` et non `discretionary`, puisque personne ne détient
     * Priority pendant une finalisation (312.1.b).
     */
    public function test_a_pending_payment_offers_the_taps_then_the_ranks(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT]);
        $offer = $this->offer()->of($board, 0);
        $actions = $this->offer()->paymentActions($offer, $offer['plays'][0]->options);

        $ids = array_column($actions, 'id');
        self::assertSame('add:exhaust:p0:rune:0', $ids[0], 'rule 444.2.c : les taps en tête');
        self::assertSame('444.2.c', $actions[0]['rule'], 'la permission qui l’ouvre ICI');
        self::assertSame('pay', $actions[0]['type'], 'rule 312.1.b : ce n’est plus une Discretionary Action');

        // Douze runes Mind : douze épuisements puis douze recyclages, et rien de flottant.
        self::assertCount(24, array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'add:')));
        self::assertNotSame(
            [],
            array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'pay:')),
            'rule 444 : les rangs restent servis jusqu’à la sous-tranche 5.1.3',
        );
    }

    /**
     * **312.1.b — l'autre siège n'a RIEN de tout ça.**
     *
     * Le refus inter-sièges est pris en amont par `awaitedSeat()` (337.1) et la projection ne
     * construit alors aucune liste ; ce que ce test tient est l'autre bout, l'appartenance : un
     * identifiant que le contrôleur pourrait poster est refusé quand la liste offerte est celle
     * d'un siège qui ne tient rien. Sans ce garde, un client qui devinerait un identifiant
     * activerait la rune d'en face.
     */
    public function test_the_payment_membership_refuses_what_the_offer_never_carried(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT]);
        // Le siège 1 n'a ni rune ni main : son offre est vide, donc rien ne lui est légal.
        $offer = $this->offer()->of($board, 1);

        $this->expectException(SessionActionRefusedException::class);
        $this->offer()->assertLegalPayment('add:exhaust:p0:rune:0', $offer, []);
    }

    /**
     * **337.1 / 444 — un item Pending est un DEVOIR, et le Smart Pass n'y touche pas.**
     *
     * La distinction que `RiftboundSeatOffer` `#hors-smart-pass` nomme : pendant qu'une carte attend
     * son paiement, l'état est Closed (354.1) mais personne ne détient Priority (312.1.b) — il n'y a
     * donc rien à passer. Un Smart Pass qui lirait « Closed » au lieu de « fenêtre ouverte » ferait
     * passer Priority au milieu d'une finalisation.
     */
    public function test_a_pending_item_is_not_a_window_the_smart_pass_may_close(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAIN_SPELL]);
        $board->pushChainItem(new ChainItem('p0:elsewhere:0', 1, ChainItemKind::Spell));

        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 337.1 : un devoir, pas une fenêtre');
    }

    private function offer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    /**
     * Un item **Finalized** d'en face : la fenêtre de la 359.3.c telle qu'elle s'ouvre vraiment.
     *
     * Il appartient au siège 1 pour que rien ne soit Pending du côté de 0 — c'est la situation où
     * l'adversaire vient de lancer un sort et où le siège 0 tient Priority pour y répondre.
     */
    private function closeTheState(Boardgame $board): void
    {
        $item = new ChainItem('p1:spell:0', 1, ChainItemKind::Spell);
        $item->finalize();
        $board->pushChainItem($item);
    }

    /**
     * Un plateau à sa Main Phase ouverte, douze runes **Mind** prêtes, et ces cartes en main.
     *
     * @param list<string> $cardIds
     */
    private function boardHolding(array $cardIds): Boardgame
    {
        $board = Boardgame::newDuel('m-seat-offer', 'Alice', 'Bo', rngSeed: 3);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        foreach ($cardIds as $cardId) {
            $board->player(0)->hand->add(
                new CardInstance(sprintf('p0:%s:0', $cardId), $cardId, 0, 0, ZoneId::Hand),
            );
        }
        for ($i = 0; $i < 12; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), self::MIND_RUNE, 0, 0, ZoneId::Base),
            );
        }

        return $board;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est jouable ni Reaction. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::REACTION_SPELL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
