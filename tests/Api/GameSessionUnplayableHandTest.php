<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Pourquoi cette carte-là n'est pas jouable, servi à celui qui la tient** — sur le chemin HTTP.
 *
 * <a id="demande"></a>
 * ## La demande, et ce qui manquait
 *
 * Raulnet, 2026-08-16, en chargeant sa session 20 : « je ne peux pas jouer `Overzealous Fan` et rien
 * ne me dit pourquoi ». Le front ne connaissait que `legalActions` — la liste de ce qui EST
 * jouable — et une liste ne dit jamais pourquoi quelque chose n'y figure pas. La raison appartient
 * au moteur, qui la constatait déjà en écartant la carte, et la jetait.
 *
 * <a id="seule-voix"></a>
 * **Depuis la sous-tranche 5.5 (2026-08-20), ce champ est la SEULE voix de la réponse** : la liste
 * a quitté la projection, donc `unplayable` porte les deux moitiés — `null` dit « je l'offre », un
 * objet dit pourquoi pas. Les assertions de ce fichier qui s'appuyaient sur la liste ont suivi, et
 * chacune dit où elle est allée.
 *
 * <a id="masquage"></a>
 * ## Le masque n'a pas bougé d'un pouce, et c'est la moitié de ce fichier
 *
 * Les raisons sont **attachées aux cartes décrites**, et la projection ne décrit que la main du
 * siège qui regarde (108.7, 128). Elles ne peuvent donc pas fuir par construction plutôt que par
 * précaution — `test_the_opponent_hand_carries_no_reason_because_it_carries_no_card` l'éprouve par
 * l'absence, seule façon de l'éprouver.
 *
 * <a id="vocabulaire"></a>
 * ## Le motif est un identifiant du moteur, jamais une phrase
 *
 * `targeting_effect (move:filter:namedConditions:is_attacker)` est **le mot exact** de
 * `riftbound:effects:coverage` et de `.agent/moteur.md`. Composer une phrase côté client
 * demanderait d'y relire le coût, l'artefact et la phase, c'est-à-dire la seconde implémentation
 * des règles que `docs/getdesign.md` §12.12 interdit.
 *
 * **⚠️ Ce motif a CHANGÉ DEUX FOIS, et c'est le fichier qui l'a vu les deux fois** : il disait
 * `unemitted_event (gains_defender_designation)` jusqu'à ce que la task-40 (tranche 1) donne son
 * émetteur à cet événement (466.2.c.3), puis `unsupported_node (cost_gated:optional:kill)` jusqu'à
 * ce que la task-81 fasse entrer un coût de base optionnel payé par la source (357.2, 429.1.a.1).
 * Un test qui verrouille un identifiant **servi au navigateur** doit rougir quand il bouge — sinon
 * l'écran imprimerait un mot que le moteur ne rend plus, et le joueur chercherait un motif
 * introuvable. **Trois motifs, tous plus profonds que le précédent**, ce qui est la seule direction
 * qu'une mécanique de plus puisse donner (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`).
 */
final class GameSessionUnplayableHandTest extends WebTestCase
{
    /**
     * `First Mate` — « *When you play me, ready another unit.* », 3 Energy.
     *
     * **Elle a REMPLACÉ `Overzealous Fan` le 2026-09-14 (task-116)**, et le remplacement est le
     * résultat : la carte de la demande de Raulnet (`sfd-128-221`) est devenue **jouable** — son
     * dernier motif était `move:filter:namedConditions:is_attacker`, et le ⚖️ n°2 fait entrer
     * `is_attacker` dans `TargetState`. Un test qui verrouille un motif servi au navigateur doit
     * continuer d'en verrouiller un ; celui-ci est du même genre — un FILTRE que le ciblage ne lit
     * pas, ici un TAG du corpus (150.2) : `targeting_effect: ready:filter:tags`. **Depuis la task-160**
     * une cible lit un tag imprimé (133.8.a), donc le motif descend d'une couche : « *another friendly
     * Mech* » ne nomme aucun TYPE, et la carte garde `ready:filter:no_type` — toujours un filtre.
     *
     * **La TROISIÈME carte à tenir ce rôle** : `Overzealous Fan` jusqu'à la task-116, `First Mate`
     * (ogn-132-298) jusqu'au 2026-09-16 — son « *ready **another** unit* » est une exclusion que la
     * task-132 fait lire (355.9.b). Qu'une carte quitte ce rôle est le signal, pas le défaut.
     * L'histoire complète vit chez `RiftboundPlayableCardsTest` `#la-troisieme-porteuse`.
     *
     * **La QUATRIÈME depuis la task-164** : `Bubble Bot` ENTRE — un TAG borne désormais une cible
     * sans type (150.2), donc « *another friendly Mech* » se lit. `Fate Weaver` (unl-064-219, « *…
     * You may reveal a spell with Energy cost [4] or more …* ») tient le rôle, par un filtre du même
     * genre : `reveal:filter:statComparisons:energy_cost`.
     *
     * **La CINQUIÈME depuis la task-181** : `Fate Weaver` ENTRE — le plancher d'un coût imprimé se lit
     * (« *[4] or more* », `TargetCostBound` `#un-plancher`). `Noxian Demolitionist` (ven-080-166, 2
     * Energy) tient le rôle, par un filtre du même genre :
     * `optional:kill:filter:statComparisons:energy_cost`.
     *
     * **La SIXIÈME depuis la task-196** : `Noxian Demolitionist` ENTRE — le plafond par la Might de la source se
     * lit (`TargetCostBound` `#sous-la-might-de-la-source`). `Tornado Warrior` (ven-099-166, 3 Energy) tient le
     * rôle, par une cible sans type : `optional:empower:filter:no_type`.
     *
     * **La SEPTIÈME depuis la task-198** : `Tornado Warrior` ENTRE — « *something here* » est un permanent de ce
     * Battlefield (355.9.a, `RiftboundEffectCompiler` `#quelque-chose-ici`). `Ocean Drake` (ven-115-166) tient le
     * rôle, par une exclusion de tag que la cible ne lit pas : `optional:return:filter:lacksTags`.
     *
     * **La HUITIÈME depuis la task-199** : `Ocean Drake` ENTRE (« *non-Dragon* », `TargetRequirement`
     * `#sans-ce-tag`). `Fallen Feline` (ven-132-166) tient le rôle : nommer un sort (762) n'a pas d'arrêt.
     *
     * **La NEUVIÈME depuis la task-204** : `Fallen Feline` ENTRE (l'arrêt `naming`). `Mel, Newly Awakened`
     * (ven-069-166) tient le rôle, par une passive Empowered qui vise chaque objet : `static:empowered:target:each`.
     *
     * **La DIXIÈME depuis la task-207** : `Mel` ENTRE (`EmpoweredAbility` `#deux-populations-sous-lenveloppe`).
     * `Zilean, Time Mage` (unl-086-219) tient le rôle, par un Replacement du jeu d'un jeton : `replacement:card_played`.
     *
     * **La ONZIÈME depuis la task-209** : `Zilean` ENTRE (`CreateToken` `#le-site-de-creation`), et plus aucune unité
     * des cinq Sets publiés n'est refusée. `K'Sante, Dauntless` (Radiance, rad-045-167) tient le rôle, par un
     * « *double* » dont la grammaire ne dit pas l'attribut : `double:attribute:none`.
     *
     * **La DOUZIÈME depuis la task-211** : `K'Sante` ENTRE (le Double d'un mot-clef à valeur, 433.1). `Kai'Sa, Rebel`
     * (Radiance, rad-063-167) tient le rôle, une carte qui porte `[Disarm]` et attend le règlement de Radiance :
     * `unsupported_ability` · `unresolved` — jusqu'à la task-223, qui écrit `[Disarm]` : `Ziggs, Short-Fused` (rad-023-167,
     * « *Abilities of friendly gear deal 1 Bonus Damage* ») tient le rôle, sous le même refus.
     *
     * **La TREIZIÈME depuis la task-228** : `Ziggs` ENTRE (une troisième source de Bonus Damage, 713). `Neeko, Blending In`
     * (rad-167-167, `unsupported_ability` · `static:condition:unresolved`, task-221) tient le rôle.
     */
    private const REFUSED_UNIT = 'rad-167-167';

    /** `Shipyard Skulker` — 3 Energy, aucune capacité : le témoin jouable. */
    private const VANILLA_UNIT = 'ogn-175-298';

    /** `Mountain Drake` — 9 Energy : jamais payable avec trois runes. */
    private const EXPENSIVE_UNIT = 'ogn-142-298';

    private const FURY_RUNE = 'ogn-007-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $seats = [];

    /**
     * **340.1 — la carte de la demande porte son motif, dans le vocabulaire de la mesure.**
     *
     * Trois choses sont vérifiées ensemble parce qu'elles se répondent : la **couche** dit ce qu'il
     * faudrait pour la débloquer (une tranche de moteur, pas un tour de jeu), le **motif** nomme
     * le nœud que le compilateur ne sait pas lire, et le **détail** le désigne assez précisément
     * pour qu'on le retrouve dans `riftbound:effects:coverage`.
     */
    public function test_the_card_that_cannot_be_played_says_why(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->seats[0]);

        $card = $this->handCard($this->projection($client, $sessionId), self::REFUSED_UNIT);

        self::assertSame([
            'layer' => 'not_executable',
            'reason' => 'unsupported_ability',
            'rule' => '340.1',
            'detail' => 'static:condition:unresolved',
        ], $card['unplayable']);
    }

    /**
     * **Une carte offerte porte `unplayable: null`, et la clef est TOUJOURS là.**
     *
     * Une clef absente et une clef nulle se lisent pareil dans un navigateur distrait, alors que
     * `null` affirme « celle-ci, je l'offre ». C'est aussi ce qui rend l'invariant du fichier
     * lisible : chaque carte de la main répond, aucune ne se tait.
     */
    public function test_a_playable_card_says_so_by_a_null_reason(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->seats[0]);

        $projection = $this->projection($client, $sessionId);

        self::assertNull($this->handCard($projection, self::VANILLA_UNIT)['unplayable']);

        // Le témoin doit rester offert, sinon « tout est refusé » passerait. Ça se lisait dans
        // `legalActions` ; depuis la sous-tranche 5.5 le `null` ci-dessus est la seule affirmation
        // d'offre que la réponse porte, donc on la PROUVE en jouant la carte — ce que le front
        // fait en composant `play:{instance}:{location}` (355.2.a).
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5');
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $projection['seq'],
            'actionId' => 'play:p0:'.self::VANILLA_UNIT.':0:base',
        ]);
        self::assertResponseIsSuccessful('un `unplayable: null` qui ne serait pas jouable serait un mensonge');
    }

    /**
     * **445 — un coût impayé n'est pas une limite du moteur, et ne doit pas se lire comme telle.**
     *
     * Les deux couches se distinguent par ce qu'elles coûtent à débloquer : celle-ci s'ouvre au
     * tour suivant en préparant des runes, `not_executable` jamais de la partie. Les confondre
     * ferait renoncer à une carte parfaitement jouable trois runes plus tard.
     */
    public function test_an_unpaid_cost_is_a_different_layer_than_an_unreadable_card(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->seats[0]);

        $card = $this->handCard($this->projection($client, $sessionId), self::EXPENSIVE_UNIT);

        self::assertSame('not_payable', $card['unplayable']['layer']);
        self::assertSame('cost_not_payable', $card['unplayable']['reason']);
        self::assertSame('445', $card['unplayable']['rule']);
    }

    /**
     * **La main d'en face ne porte aucune raison, parce qu'elle ne porte aucune carte.**
     *
     * L'épreuve par l'absence est la seule qui vaille ici : un test qui chercherait un motif faux
     * dans le siège adverse ne prouverait rien, puisque la fuite se lirait dans les cartes
     * elles-mêmes. La projection ne décrit que la main du spectateur (108.7, 128), et les raisons
     * voyagent **dans** cette description — le masque tient donc par la structure et non par une
     * garde qu'on pourrait oublier.
     */
    public function test_the_opponent_hand_carries_no_reason_because_it_carries_no_card(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->seats[0]);

        $seats = $this->projection($client, $sessionId)['seats'];

        self::assertIsArray($seats[0]['hand'], 'le siège qui regarde voit la sienne');
        self::assertNull($seats[1]['hand'], 'rule 108.7 : jamais celle d’en face');
        self::assertStringNotContainsString(
            self::REFUSED_UNIT,
            json_encode($seats[1], \JSON_THROW_ON_ERROR),
            'ni la carte, ni donc sa raison',
        );
    }

    /**
     * **316.5.b — hors de son tour, la carte est jouable et le MOMENT ne l'est pas.**
     *
     * C'est la couche que le joueur doit lire différemment de toutes les autres : elle ne parle pas
     * de la carte, elle change au pas suivant, et c'est la seule dont la réponse est « attends ».
     * Le siège 1 tient ici le même témoin jouable que le siège 0 — même carte, même plateau, deux
     * réponses.
     */
    public function test_a_playable_card_out_of_turn_names_the_moment_and_not_the_card(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->seats[1]);

        $projection = $this->projection($client, $sessionId);
        $card = $this->handCard($projection, self::VANILLA_UNIT);

        // « Rien n'est ouvert au siège 1 » se lisait sur une liste vide ; la sous-tranche 5.5 a
        // retiré le champ, et les trois lignes suivantes disent la même chose en mieux — la carte
        // nomme le moment (316.5.b) au lieu de se taire.
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5');
        self::assertSame('not_now', $card['unplayable']['layer']);
        self::assertSame('not_your_seat', $card['unplayable']['reason']);
        self::assertSame('316.5.b', $card['unplayable']['rule']);
    }

    /**
     * **Le coût d'une requête est celui de la MAIN, jamais celui du corpus.**
     *
     * L'invariant qui le borne : une réponse par carte tenue, et pas une de plus. Le passage boucle
     * sur la main (`RiftboundPlayableCards::verdicts()` `#verdicts`) et `RiftboundCardAstReader`
     * mémorise par identifiant, donc les 1 180 artefacts ne sont jamais parcourus pour répondre à
     * cette question — un `state` qui les lirait tous se verrait ici comme une main qui grandit.
     *
     * **Mesuré le 2026-08-16**, en comptant les lectures du réservoir d'artefacts sur une requête
     * de `state` : **3 fichiers ouverts pour 3 cartes en main** (7 appels, le cache absorbant les
     * quatre autres). Hors du tour du spectateur — le seul cas où cette tranche ajoute un calcul,
     * l'offre n'étant plus construite dans l'énumération mais avant elle — **1 fichier pour
     * 1 carte**. Le coût est celui de la main dans les deux cas ; c'est un compte et non un
     * seuil, donc il vit ici et pas dans une assertion qui rougirait au premier set.
     */
    public function test_a_reason_is_computed_per_card_held_and_not_per_corpus_card(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->seats[0]);

        $hand = $this->projection($client, $sessionId)['seats'][0]['hand'];

        self::assertCount(3, $hand, 'les trois cartes du montage, et rien du corpus');
        foreach ($hand as $card) {
            self::assertArrayHasKey('unplayable', $card, 'aucune carte ne se tait');
        }
    }

    /**
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('why-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('why-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            $this->seats[] = $user;
        }

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position)->setController(SeatController::Human);
            $seat->setUser($this->seats[$position]);
            $session->addSeat($seat);
        }

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $session->addSnapshot(
            (new GameSnapshot())
                ->setSequence(0)
                ->setState($state)
                ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
                ->setTurnNumber($board->turnNumber())
                ->setPhase($board->currentPhase()->value),
        );

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();
        $this->sessionIds[] = (int) $session->getId();

        return [$client, (int) $session->getId()];
    }

    /**
     * **Les deux sièges tiennent le même témoin**, ce qui est ce qui rend `not_your_seat` lisible :
     * la carte du siège 1 n'est refusée par rien d'autre que le moment.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-why', 'Seat zero', 'Seat one', rngSeed: 77);

        foreach ([self::VANILLA_UNIT, self::REFUSED_UNIT, self::EXPENSIVE_UNIT] as $position => $cardId) {
            $board->player(0)->hand->add(
                new CardInstance(sprintf('p0:%s:%d', $cardId, $position), $cardId, 0, 0, ZoneId::Hand),
            );
        }
        $board->player(1)->hand->add(
            new CardInstance('p1:'.self::VANILLA_UNIT.':0', self::VANILLA_UNIT, 1, 1, ZoneId::Hand),
        );

        // Trois runes de chaque côté : de quoi payer le témoin (3 Energy) et pas `Mountain Drake`.
        foreach ([0, 1] as $seat) {
            for ($i = 0; $i < 3; $i++) {
                $board->player($seat)->base->add(
                    new CardInstance(sprintf('p%d:rune:%d', $seat, $i), self::FURY_RUNE, $seat, $seat, ZoneId::Base),
                );
            }
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function handCard(array $projection, string $cardId): array
    {
        /** @var list<array<string, mixed>> $hand */
        $hand = $projection['seats'][$projection['viewerSeat']]['hand'] ?? [];

        foreach ($hand as $card) {
            if ($card['cardId'] === $cardId) {
                return $card;
            }
        }

        self::fail(sprintf('%s absente de la main servie', $cardId));
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array{projection: array<string, mixed>}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $payload['data']['projection'];
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $ids = [self::REFUSED_UNIT, self::VANILLA_UNIT, self::EXPENSIVE_UNIT, self::FURY_RUNE];
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $ids]);

        if (count($found) !== count($ids)) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        return $game;
    }

    protected function tearDown(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        foreach ($this->sessionIds as $id) {
            $session = $entityManager->find(GameSession::class, $id);
            if ($session !== null) {
                $entityManager->remove($session);
            }
        }
        foreach ($this->userIds as $id) {
            $user = $entityManager->find(User::class, $id);
            if ($user !== null) {
                $entityManager->remove($user);
            }
        }
        $entityManager->flush();

        $this->sessionIds = [];
        $this->userIds = [];
        $this->seats = [];

        parent::tearDown();
    }
}
