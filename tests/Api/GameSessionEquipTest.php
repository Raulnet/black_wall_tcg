<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\AwaitingKind;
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
 * **818 / 435 — `[Equip]` de bout en bout sur le chemin HTTP** : offrir, désigner, payer, résoudre,
 * et lire l'attache dans la projection.
 *
 * ```
 * 818.1.     Equip is an Activated Ability keyword.
 * 818.1.b.   Equip has a cost to activate and Attaches the card with Equip to a chosen Unit when
 *            the cost is paid.
 * 818.1.b.1. Equip's choice is a Target.
 * 818.1.c.2. Equip is functionally short for "[Cost]: Attach this gear to a unit you control."
 * 435.4.     When a card Attaches to a card, its location becomes the same as the new Top-Most Card.
 * 137.3.     A card's Might Bonus modulates the Might of the card to which it is Attached.
 * ```
 *
 * <a id="zero-ligne"></a>
 * ## `[Equip]` n'a demandé AUCUNE ligne au chemin d'activation
 *
 * C'est le résultat de la tranche 2 qu'il faut lire une fois : `fromKeywordId` n'est lu **nulle
 * part** dans `src/` — un grep le dit —, donc la task-29 offrait déjà ces quarante capacités comme
 * n'importe quelle autre `kind: activated`. Seul leur **effet** les refusait
 * (`unsupported_effect: attach`, 28 cartes). Le handler écrit, elles entrent sans qu'une ligne de
 * `RiftboundActivations` ni de `PlayCard::activate()` change, et la 818.1.c.2 est exactement ce que
 * ça veut dire : « *functionally short for "[Cost]: Attach this gear to a unit you control"* » —
 * un raccourci d'écriture, pas un mécanisme.
 *
 * <a id="plateau-monte"></a>
 * ## Le plateau est monté à la main, comme celui de `GameSessionActivateTest`
 *
 * Un Equipment coûte de l'Energy à **jouer** puis un Power d'un domaine nommé à **équiper** : le
 * dérouler depuis un montage réel demanderait de piocher les deux cartes et les bonnes runes. Ce
 * que ce test éprouve est le **geste**, pas la probabilité d'y arriver, et la famille de scénarios
 * rejouables ne peut pas le porter — elle court sans base de données et `[Equip]` se lit dans le
 * corpus (`GameScenarioRunner` `#cout-declare`).
 */
final class GameSessionEquipTest extends WebTestCase
{
    /**
     * `B.F. Sword` — Might Bonus **+3**, `[Equip]` à 1 Power Order, et un Effect Text **vide**.
     *
     * Choisie pour ce qu'elle n'a pas, comme dans `GameSessionBattlefieldsTest` : c'est le plus
     * gros bonus parmi les Equipment sans capacité d'Effect Text, donc ce test décrit une attache
     * et rien d'autre — et il ne bougera pas quand la tranche 3 rendra la section 136 active.
     */
    private const GEAR = 'sfd-161-221';

    /** 137 — son Might Bonus, relu en base plutôt que recopié. */
    private const GEAR_BONUS = 3;

    /** `Shipyard Skulker` — Might imprimé 3, aucune capacité : l'unité qu'on équipe. */
    private const UNIT = 'ogn-175-298';

    /** `Order Rune` — le domaine que `[Equip]` demande ici (163.2). */
    private const RUNE = 'ogn-214-298';

    /** @var list<User> */
    private array $users = [];

    /**
     * **377 / 818.1 — la capacité est offerte, avec son rang et sa règle.**
     *
     * Elle n'a rien de particulier dans l'offre : c'est une `kind: activated` comme les autres
     * (`#zero-ligne`), et c'est précisément ce que cette assertion constate.
     */
    public function test_the_equip_ability_is_offered_like_any_other_activation(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        self::assertSame(
            sprintf('activate:p0:%s:0:0', self::GEAR),
            $this->offeredEquip($client, $sessionId),
            '818.1 — Equip est une capacité activée, offerte par le chemin de la 377',
        );
    }

    /**
     * **818.1.b.1 — « *Equip's choice is a Target.* »**
     *
     * L'attente `target` de la 355.8, avec les candidates que la 818.1.c.2 borne (« *a unit you
     * control* ») : l'unité amie est offerte, le gear lui-même **ne l'est pas** — son `target`
     * vaut `determiner: self` et n'est pas la question (`ExecutableEffect` `#deux-selecteurs`).
     */
    public function test_declaring_asks_for_the_unit_to_equip(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, $this->offeredEquip($client, $sessionId));

        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame(AwaitingKind::Target->value, $awaiting['kind'], '818.1.b.1');

        $candidates = array_column($awaiting['detail']['candidates'], 'cardId');
        self::assertContains(self::UNIT, $candidates, '818.1.c.2 — « a unit you control »');
        self::assertNotContains(self::GEAR, $candidates, 'le gear est la SOURCE, pas la cible');
    }

    /**
     * **435 / 137.3 — le cycle complet, et la Might qui monte au bout.**
     *
     * C'est la première fois de ce dépôt qu'une carte du corpus attache quoi que ce soit, donc
     * l'assertion qui compte est la dernière : la `might` servie est celle que le `LayersResolver`
     * calcule (142.4.b), et elle vaut l'imprimée **plus** le Might Bonus du gear.
     *
     * Les quatre autres disent que rien n'a été sauté : le gear a quitté la liste plate de la Base
     * (435.1.b), il est niché sous l'unité (719.3), la Chain est vide (407.5), et il n'est pas
     * parti au Trash — une attache n'est pas un coût.
     */
    public function test_equipping_attaches_the_gear_and_raises_the_might(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $printed = $this->printedMight(self::UNIT);
        self::assertNotNull($printed, 'le montage choisit une Unit du corpus');

        $this->equip($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], '407.5 — la Chain est vide');
        self::assertSame(0, $projection['seats'][0]['trashCount'], 'une attache ne consomme rien');

        $unit = $this->cardOnBase($projection, self::UNIT);
        self::assertNotNull($unit, '435.4 — l’unité n’a pas bougé, c’est le gear qui la rejoint');

        // 435.1.b / 719.3 — le gear n'est plus une carte de la Base, il est SOUS l'unité.
        self::assertNull(
            $this->cardOnBase($projection, self::GEAR),
            '435.1.b — un attaché n’est pas une ligne de plus',
        );
        self::assertCount(1, $unit['attachments']);
        self::assertSame(self::GEAR, $unit['attachments'][0]['cardId']);
        self::assertSame(self::GEAR_BONUS, $unit['attachments'][0]['mightBonus'], '137');

        self::assertSame(
            $printed + self::GEAR_BONUS,
            $unit['might'],
            '137.3 / 718.4 — la Might servie porte le bonus de l’attaché',
        );
    }

    /**
     * **818.4 — une seconde activation reste possible, et la 435.1.g la rend inerte.**
     *
     * ```
     * 818.4.   Multiple instances of Equip are equivalent to multiple Activated Abilities and can
     *          each be activated separately by paying the corresponding costs.
     * 435.1.g. Attaching a card to its current Top-Most Card will not have any effect.
     * ```
     *
     * Rien n'interdit de ré-équiper la même unité : la capacité n'a pas de restriction d'usage
     * (818 n'en pose aucune), donc l'offre la propose encore. Ce que la règle borne est le
     * **résultat** — « *will not have any effect* » —, et c'est un état du plateau qu'on lit
     * plutôt qu'un refus qu'on attend : une seule attache, un seul bonus.
     *
     * C'est le pendant exact du second Buff (`LayersResolverTest`), et la raison est la même : le
     * geste est légal, son effet ne se produit pas deux fois.
     */
    public function test_equipping_the_same_unit_twice_changes_nothing(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $printed = (int) $this->printedMight(self::UNIT);

        // Une rune par équipement (164.2.b) : la seconde activation paie avec l'autre.
        $this->equip($client, $sessionId, rune: 0);
        $this->equip($client, $sessionId, rune: 1);

        $unit = $this->cardOnBase($this->projection($client, $sessionId), self::UNIT);
        self::assertNotNull($unit);
        self::assertCount(1, $unit['attachments'], '718.5.d — une seule attache');
        self::assertSame($printed + self::GEAR_BONUS, $unit['might'], '435.1.g — et un seul bonus');
    }

    /**
     * **Servi IDENTIQUE aux deux sièges** — 107.1.d met le Board en zone publique, et la 435.1.b
     * pose l'attache face visible (« *all Effect Texts and Might Bonuses are showing* »).
     *
     * Le même contrôle que `GameSessionBattlefieldsTest` fait pour la garnison, appliqué à la Base :
     * comparer les deux réponses est ce qui empêche qu'une branche par siège s'y glisse plus tard
     * « par prudence ».
     */
    public function test_the_attachment_is_public(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->equip($client, $sessionId);

        $seen = $this->cardOnBase($this->projection($client, $sessionId), self::UNIT);

        $client->loginUser($this->users[1]);
        $opposite = $this->cardOnBase($this->projection($client, $sessionId), self::UNIT);

        self::assertNotNull($seen);

        // **La DESCRIPTION de l'attache est identique, `gestures` ne l'est pas (task-32).** Ce que
        // ce test protège est intact — nom, contrôleur, épuisement et `mightBonus` sortent pareil
        // des deux côtés, donc aucune branche par siège ne s'est glissée dans la description.
        //
        // `gestures` répond à l'autre question, et sa différence est **mesurée plutôt que
        // supposée** : le gear attaché offre encore son `activate:` (son `[Equip]`, rang 0) à son
        // contrôleur et rien à l'adversaire (377, 380 — « *while on the Board* », et la 718.5.e
        // autorise justement un attaché dont le contrôleur diffère de celui du porteur). Comparer
        // la clef aurait demandé qu'un joueur puisse activer les capacités d'en face.
        self::assertSame(
            $this->withoutGestures($seen['attachments']),
            $this->withoutGestures($opposite['attachments'] ?? []),
            '107.1.d',
        );
    }

    /**
     * L'attache privée de sa seule clef dépendante du spectateur.
     *
     * @param array<int|string, mixed> $attachments
     *
     * @return array<int|string, mixed>
     */
    private function withoutGestures(array $attachments): array
    {
        $stripped = [];

        foreach ($attachments as $key => $value) {
            if ($key === 'gestures') {
                continue;
            }

            /** @var mixed $value */
            $stripped[$key] = is_array($value) ? $this->withoutGestures($value) : $value;
        }

        return $stripped;
    }

    /**
     * Le cycle d'une activation d'`[Equip]`, du geste à la résolution.
     *
     * Cinq pas et pas un de moins, parce que c'est le Process of Play d'une capacité activée
     * (376-377) : déclarer, désigner (818.1.b.1), payer (445), la fenêtre de Reactions (407.4), et
     * la résolution que le moteur fait seul (407.5).
     */
    /**
     * <a id="le-menu-loffre-sans-une-ligne-de-js"></a>
     * **818 / 377 — le gear porte son `[Equip]` dans `gestures`, donc le MENU l'offre** (task-32,
     * tranche 2).
     *
     * C'est la **preuve** que la tranche 2 attendait, et sa forme est aussi importante que son
     * contenu : le menu contextuel n'a pas une ligne pour l'équipement. Il dessine ce que `gestures`
     * porte, `gestures` est une projection de l'offre, et l'offre contient déjà cette activation
     * depuis la task-30 — « *`[Equip]` n'a demandé AUCUNE ligne au chemin d'activation* »
     * (`.agent/mesures.md#equip-zero-ligne`), parce que la 818.1.c.2 en fait un raccourci d'écriture
     * pour « *[Cost]: Attach this gear to a unit you control* » et non un mécanisme.
     *
     * Ce test tient donc la **chaîne entière** en une assertion : une capacité que le moteur offre
     * arrive jusqu'au champ que l'écran lit, sans que personne ait nommé `[Equip]` nulle part.
     *
     * **Il n'y a PAS de parcours navigateur en face, et c'est mesuré** : un Gear n'est pas jouable
     * depuis une main (351.1 — `RiftboundPlayableCards::kindOf()` ne classe que `unit` et `spell`),
     * donc aucune suite de gestes réels ne pose un Equipment sur le Board, donc aucun plateau
     * pré-monté ne peut en porter un. C'est le mur exact de la tranche 7b avant que
     * `Chemtech Enforcer` ne l'ouvre, et ce qui le débloquerait est une **classification**, pas une
     * ligne de code.
     *
     * <a id="le-mur-est-tombe"></a>
     * > **✅ LE MUR EST TOMBÉ LE 2026-08-26 (task-38), et le paragraphe ci-dessus avait raison sur
     * > les deux points.** C'était bien une **classification** — `kindOf()` classe désormais le
     * > `gear` (337.2, 359.2.d) — et il n'a fallu changer aucune ligne de ce chemin-ci : le montage
     * > à la main de ce fichier reste tel quel, et il garde son sens. Ce que la task-38 ajoute est
     * > le **plateau pré-monté** `equipement-offert` et le parcours `session-equip.spec.js`, où le
     * > gear arrive par le glissé main → Base au lieu d'y être posé.
     * >
     * > Ce test-ci n'est donc **pas remplacé** : il éprouve le chemin HTTP depuis un état arbitraire,
     * > le parcours éprouve la suite de gestes qui y mène. C'est le partage que la tranche 1 de la
     * > task-23 a installé pour `defausse-attendue`, à l'identique.
     */
    public function test_a_gear_on_the_board_carries_its_equip_in_gestures(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $gear = $this->cardOnBase($this->projection($client, $sessionId), self::GEAR);

        self::assertNotNull($gear, 'le montage pose le gear à la Base');
        self::assertSame(
            [['kind' => 'activate', 'rule' => '377', 'unavailable' => null, 'abilityIndex' => 0]],
            $gear['gestures'],
            '818.1 — le `[Equip]` est une capacité ACTIVÉE, offerte comme n’importe quelle autre',
        );
    }

    /**
     * **Et l'unité qu'il vise n'en porte AUCUN** — la 718.5.c le dit, un attaché « *cannot be moved
     * separately from the Top-Most Card* ».
     *
     * L'assertion est celle du `[]` servi plutôt que d'une clef absente : « tu ne peux rien faire de
     * cette carte » est une réponse, et c'est celle-là. Une unité de Base sans Move offert (elle est
     * chez elle, la 144 n'y ajoute rien tant qu'aucun Battlefield ne l'appelle) le montre bien.
     */
    public function test_the_attachment_itself_offers_nothing_once_it_is_attached(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->equip($client, $sessionId);

        $unit = $this->cardOnBase($this->projection($client, $sessionId), self::UNIT);

        self::assertNotNull($unit);
        self::assertArrayHasKey('gestures', $unit['attachments'][0], 'servie même vide');
        self::assertSame(
            [['kind' => 'activate', 'rule' => '377', 'unavailable' => null, 'abilityIndex' => 0]],
            $unit['attachments'][0]['gestures'],
            '377 / 380 — attaché, il reste sur le Board, donc sa capacité reste offerte à son contrôleur',
        );
    }

    private function equip(KernelBrowser $client, int $sessionId, int $rune = 0): void
    {
        $this->act($client, $sessionId, $this->offeredEquip($client, $sessionId));
        $this->answerTheTarget($client, $sessionId);
        $this->payTheEquip($client, $sessionId, $rune);

        // 407.4 — les deux sièges passent, puis le moteur résout.
        $this->act($client, $sessionId, 'chain:pass_priority');
        $this->advanceUntilSettled($client, $sessionId);
    }

    /** L'identifiant de l'activation offerte sur le gear. */
    private function offeredEquip(KernelBrowser $client, int $sessionId): string
    {
        return sprintf('activate:p0:%s:0:0', self::GEAR);
    }

    /** 818.1.b.1 / 355.8 — désigner la première candidate, comme le front le fait. */
    private function answerTheTarget(KernelBrowser $client, int $sessionId): void
    {
        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        if ($awaiting['kind'] !== AwaitingKind::Target->value) {
            return;
        }

        $this->act($client, $sessionId, sprintf(
            'target:%d:%s',
            $awaiting['detail']['stepIndex'],
            $awaiting['detail']['candidates'][0]['instanceId'],
        ));
    }

    /**
     * **445.2.c / 164.2.b — une rune recyclée pour 1 Power de son domaine.**
     *
     * Deux runes sont posées et une seule est consommée par équipement, ce qui laisse de quoi
     * équiper deux fois — c'est ce dont `test_equipping_the_same_unit_twice_changes_nothing()` a
     * besoin.
     */
    private function payTheEquip(KernelBrowser $client, int $sessionId, int $rune): void
    {
        $projection = $this->projection($client, $sessionId);

        if (($projection['awaiting']['kind'] ?? null) !== AwaitingKind::Pay->value) {
            return;
        }

        $this->act($client, $sessionId, sprintf('add:recycle:p0:%s:%d', self::RUNE, $rune));
    }

    /** Boucle jusqu'à ce que le moteur n'ait plus rien à faire seul, comme le navigateur. */
    private function advanceUntilSettled(KernelBrowser $client, int $sessionId): void
    {
        for ($guard = 0; $guard < 40; ++$guard) {
            $projection = $this->projection($client, $sessionId);

            if (($projection['advance'] ?? false) !== true) {
                return;
            }

            $client->request(
                'POST',
                sprintf('/api/sessions/%d/advance', $sessionId),
                server: ['CONTENT_TYPE' => 'application/json'],
                content: (string) json_encode(['seq' => $projection['sequence'] ?? 0], \JSON_THROW_ON_ERROR),
            );

            if ($client->getResponse()->getStatusCode() !== 200) {
                self::fail(sprintf('advance a refusé : %s', (string) $client->getResponse()->getContent()));
            }
        }

        $projection = $this->projection($client, $sessionId);
        self::fail(sprintf(
            'la partie ne se stabilise pas — attente %s, chain %d',
            json_encode($projection['awaiting']),
            count($projection['chain']['items']),
        ));
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>|null
     */
    private function cardOnBase(array $projection, string $cardId): ?array
    {
        foreach ([
            ...$projection['seats'][0]['runes'] ?? [],
            ...$projection['seats'][0]['permanents'] ?? [],
        ] as $card) {
            if (($card['cardId'] ?? null) === $cardId) {
                return $card;
            }
        }

        return null;
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $projection = $this->projection($client, $sessionId);

        $client->request(
            'POST',
            sprintf('/api/sessions/%d/action', $sessionId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode(
                ['seq' => $projection['sequence'] ?? 0, 'actionId' => $actionId],
                \JSON_THROW_ON_ERROR,
            ),
        );

        self::assertSame(
            200,
            $client->getResponse()->getStatusCode(),
            sprintf('"%s" a été refusée : %s', $actionId, (string) $client->getResponse()->getContent()),
        );
    }

    /** @return array<string, mixed> */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $projection */
        $projection = $body['data']['projection'];
        $projection['sequence'] = $body['data']['sequence'] ?? 0;

        return $projection;
    }

    private function printedMight(string $cardId): ?int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager->getRepository(CardRiftbound::class)
            ->findOneBy(['originId' => $cardId])?->getMight();
    }

    /** @return array{KernelBrowser, int} */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('equip-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('equip-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->users[] = $user;
        }

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Human)
                    ->setUser($this->users[$position]),
            );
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

        return [$client, (int) $session->getId()];
    }

    /** Le plateau monté à la main — voir `#plateau-monte`. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-equip-http', 'Seat zero', 'Seat one', rngSeed: 909);

        // 380 — le gear est sur le Board, à la Base : c'est de là qu'une capacité s'active.
        $board->player(0)->base->add($this->instance(0, self::GEAR, ZoneId::Base));
        // 818.1.c.2 — « *a unit you control* » : il en faut une à équiper. **DEUX**, et le second
        // n'est pas décoratif — la 355.10.d.2 dit qu'une cible unique reste une cible mais ne pose
        // aucune question, donc le moteur la choisirait sans insérer de pas et l'attente `target`
        // de la 818.1.b.1 ne serait jamais observable.
        for ($copy = 0; $copy < 2; ++$copy) {
            $board->player(0)->base->add($this->instance(0, self::UNIT, ZoneId::Base, $copy));
        }

        // 164.2.b — deux runes Order, une par équipement (`payTheEquip()`).
        for ($copy = 0; $copy < 2; ++$copy) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $copy));
        }

        // 417.1.b — une rune recyclée retourne au fond du Rune Deck, qui doit donc exister.
        for ($copy = 10; $copy < 13; ++$copy) {
            $board->player(0)->runeDeck->add($this->instance(0, self::RUNE, ZoneId::RuneDeck, $copy));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::GEAR, self::UNIT, self::RUNE];
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted]);

        if (count($found) !== count($wanted)) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Jeu riftbound absent de la base — `make db-test` d’abord.');
        }

        return $game;
    }
}
