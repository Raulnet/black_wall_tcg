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
 * **Un JOUEUR tape ses runes pour payer la carte qu'il vient de poser** — la 445.2.c sur le chemin
 * HTTP, sous-tranche 5.1.2 de la task-19.
 *
 * <a id="la-sequence"></a>
 * ## La séquence décidée par Raulnet, et sa règle
 *
 * ```
 * 357.1.a. During this step, the card's controller can use activated abilities with the Reaction
 *          tag that Add resources to add Energy and Power to pay the card's costs.
 * 445.2.c. Players may activate abilities that Add resources with the Reaction keyword at any time
 *          that they are instructed to Pay resources. Those abilities finalize and resolve
 *          immediately, ignoring normal restrictions.
 * ```
 *
 * Le joueur pose sa carte, l'item reste **Pending** (354.2), l'état est Closed (354.1) — et sa
 * réponse est de **taper ses runes**. Quand le Rune Pool couvre le coût, le play s'achève **dans le
 * même pas** : il a déclaré en posant, payer est l'achèvement et non un second choix
 * (`RiftboundPaymentAction` `#achevement`).
 *
 * <a id="plus-de-rangs"></a>
 * **Les rangs `pay:{n}` ont disparu (sous-tranche 5.1.3)**, et ce fichier en porte la preuve dans
 * les deux sens : aucune réponse d'API ne contient plus un identifiant qui commence par `pay:`, et
 * ce que l'attente sert à la place est **ce qui reste à payer** (`awaiting.detail`). Un rang était
 * une combinaison de runes que le serveur composait pour que le navigateur en rejoue une — un choix
 * pré-fait, ce que le ⚖️ de 5.1 refuse.
 *
 * <a id="corpus"></a>
 * **Le Rune Pool est VIDE au montage, et c'est ce qui pose la question.** `Shipyard Skulker` coûte
 * 3 Energy et rien n'est encore tapé, donc la 445 attend — quel que soit le nombre de façons de
 * payer, ce qui est précisément le critère que la 5.1.3 a substitué à « plus d'une option »
 * (`RiftboundPlayCardAction` `#pool-et-pas-le-nombre`). Le plateau reste à **deux domaines** parce
 * qu'il fait apparaître les huit `add:` que la 445.2.c ouvre, et le détail du reste dû par domaine.
 */
final class GameSessionPaymentTapTest extends WebTestCase
{
    /** Une unité sans aucune capacité dans son artefact CardAst, 3 Energy — voir `#corpus`. */
    private const UNIT = 'ogn-175-298';

    /** `Consult the Past` — 4 Energy, « Draw 2 ». Un **sort**, donc il *lingers* (359.3). */
    private const SPELL = 'ogn-083-298';

    private const FURY_RUNE = 'ogn-007-298';

    private const CALM_RUNE = 'ogn-042-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $users = [];

    /**
     * **Un seul navigateur pour tout le test**, parce que le noyau ne se démarre qu'une fois : le
     * contrôle de `#coexistence` monte DEUX parties et les déroule par les deux portes, et un
     * second `createClient()` lèverait. Le siège se choisit par `loginUser()`, comme partout.
     */
    private ?KernelBrowser $client = null;

    /**
     * **(a) L'attente `pay` dit qui elle attend et ce qu'il RESTE à payer** — et rien d'autre ne
     * sort de la réponse.
     *
     * <a id="offre-descendue"></a>
     * Ce test lisait la liste offerte : les deux `add:` de chaque rune (445.2.c / 164.2), l'absence
     * de `play:` (331.1.a, jouer une seconde carte en Closed State est interdit), l'absence de rang
     * `pay:{n}` (parti avec la sous-tranche 5.1.3), le `type` et la `rule` d'un tap. La sous-tranche
     * 5.5 a retiré `legalActions` de la réponse, et **l'objet de ces cinq assertions est l'offre**,
     * pas le transport : elles vivent désormais dans `RiftboundSeatOfferTest`, sur la même carte
     * (`Shipyard Skulker`) et au même moment de règle. Ce que le chemin HTTP garde est ce qu'il est
     * seul à pouvoir dire — l'attente servie au bout d'un vrai `POST /action`.
     *
     * Que les identifiants **composés** par un client soient bien ceux que le moteur accepte est
     * éprouvé par (b), qui les poste, et par (c bis), qui en poste un que l'offre ne portait pas.
     */
    public function test_a_pending_payment_says_who_it_awaits_and_what_is_left_to_pay(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 445');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.1 : le contrôleur de l’item');

        self::assertArrayNotHasKey(
            'legalActions',
            $projection,
            'sous-tranche 5.5 : le serveur ne compose plus aucune façon de payer',
        );

        // 445 — le reste à payer, et jamais une façon de le payer. Le pool est vide au montage
        // (`#corpus`), donc les 3 Energy de `Shipyard Skulker` sont dues en entier.
        self::assertSame(
            ['energy' => 3, 'power' => []],
            $projection['awaiting']['detail'],
            'rule 357.1 : le Total Cost moins le pool',
        );
    }

    /**
     * **(b) Taper ne suffit pas, puis ça suffit — et le play s'achève dans CE pas.**
     *
     * Trois Energy à couvrir, quatre runes à un Energy chacune : deux taps laissent l'item Pending
     * (le pool ne couvre pas), le troisième l'achève. C'est le cœur de la sous-tranche, et il est
     * éprouvé par la marche complète plutôt que par son dernier pas — un test qui ne taperait
     * qu'une fois ne montrerait pas que l'attente **continue**.
     */
    public function test_the_taps_that_cover_the_cost_finish_the_play_in_the_same_step(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        [$first, $second, $third] = $this->runeInstances();

        $this->act($client, $sessionId, 'add:exhaust:'.$first);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], '1 Energy sur 3');
        self::assertSame(1, $projection['seats'][0]['energy'], 'rule 164.2.a : le pool a grossi');
        self::assertSame(
            ['energy' => 2, 'power' => []],
            $projection['awaiting']['detail'],
            'et le reste à payer a baissé d’autant',
        );

        $this->act($client, $sessionId, 'add:exhaust:'.$second);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], '2 Energy sur 3 : Pending');
        self::assertSame(['energy' => 1, 'power' => []], $projection['awaiting']['detail']);

        $before = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, 'add:exhaust:'.$third);
        $projection = $this->projection($client, $sessionId);

        self::assertSame($before + 1, $projection['seq'], 'UN pas et un seul, comme un `pay:{n}`');
        self::assertSame([], $projection['chain']['items'], 'rules 337.2 / 340.1 : l’item a résolu');
        self::assertFalse($projection['state']['closed'], 'rule 340.2 : on repart en Open State');
        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'rule 411.1');

        $unit = $this->permanentOf($projection['seats'][0], self::UNIT);
        self::assertNotNull($unit, 'rule 359.2.c : l’unité est entrée sur le plateau');
        self::assertSame(0, $projection['seats'][0]['energy'], 'rule 445.1 : les 3 Energy sont retirées');
        self::assertArrayNotHasKey(
            'detail',
            $projection['awaiting'],
            'le couple `{energy: 0, power: {}}` ne se sert jamais : le play s’est achevé dans le pas',
        );
    }

    /**
     * **(b ter) La forme du `detail` est fermée** — exactement `energy` et `power`, et `power` ne
     * porte que les domaines réellement dus.
     *
     * <a id="forme-detail"></a>
     * Elle est fermée **aujourd'hui** et ouverte demain : la 357.2 fait payer « *any non-standard
     * Cost … in any order* », donc un `discard` ou un `kill` de coût additionnel entrera à côté de
     * ces deux clefs (356.2). Ce test verrouille les clefs pour qu'une troisième soit un geste
     * délibéré et pas une dérive — et il tient l'autre moitié du contrat : un domaine à 0 est
     * **absent**, jamais servi à zéro.
     */
    public function test_the_remaining_cost_names_exactly_energy_and_power(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $detail = $this->projection($client, $sessionId)['awaiting']['detail'];

        self::assertSame(['energy', 'power'], array_keys($detail), 'rule 357.1 : deux clefs, pas trois');
        self::assertIsInt($detail['energy']);
        self::assertSame(
            [],
            $detail['power'],
            'rule 163.2 : `Shipyard Skulker` ne demande aucun Power, donc aucun domaine n’est servi',
        );
    }

    /**
     * **(b bis) Le journal dit que c'est un TAP qui a payé** — et il le dit sous l'attente à
     * laquelle le siège répondait.
     *
     * `kind` vaut `pay` (445, l'attente), `rule` porte le mot du **geste** (430.2 — le même que
     * la Main Phase écrit, `PaymentMode` exigeant qu'un journal n'ait pas deux mots pour un même
     * geste), `actionId` est le tap, et `decidedBy` est nul : un humain a répondu lui-même.
     *
     * Le paiement ne disparaît pas pour autant — `detail.played` porte ce que la carte a coûté et
     * où elle est entrée, exactement comme un choix de cible qui achève une carte
     * (`RiftboundPlayCardAction` `#quel-outcome`).
     */
    public function test_the_journal_carries_the_tap_and_what_it_paid_for(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        foreach (array_slice($this->runeInstances(), 0, 3) as $instanceId) {
            $this->act($client, $sessionId, 'add:exhaust:'.$instanceId);
        }

        $journal = $this->journal($client, $sessionId);
        $last = $journal[count($journal) - 1];

        self::assertSame(AwaitingKind::Pay->value, $last['kind'], 'rule 445 : l’attente à laquelle il répond');
        self::assertSame('430.2', $last['rule'], 'le mot du GESTE, celui qu’une Main Phase écrit déjà');
        self::assertSame('add:exhaust:'.$this->runeInstances()[2], $last['actionId']);
        self::assertNull($last['decidedBy'], 'un humain a répondu lui-même');

        self::assertContains(
            'add:exhaust:'.$this->runeInstances()[3],
            array_column($last['alternatives'], 'id'),
            'rule 445.2.c : ce parmi quoi il pouvait choisir',
        );

        self::assertNoPaymentRankIn(
            array_column($last['alternatives'], 'id'),
            'sous-tranche 5.1.3 : le journal ne consigne plus un choix parmi des rangs',
        );

        self::assertArrayHasKey('played', $last['detail'], 'le tap a ACHEVÉ le jeu de la carte');
        self::assertSame(self::UNIT, $last['detail']['played']['cardId']);
        self::assertSame('base', $last['detail']['played']['location'], 'rule 355.2');
        self::assertTrue(
            $last['detail']['played']['paid'],
            'rule 445.1 : le coût a été retiré du Rune Pool, que les taps venaient de remplir',
        );
    }

    /**
     * **(c) L'adversaire ne tape rien** — 312.1.b, et c'est le refus qui existait déjà.
     *
     * Pendant une finalisation, **personne** ne détient Priority : le siège d'en face n'a aucun
     * droit d'agir, et la 312.1.b.1 ne l'ouvre pas non plus — son exception vise les Limited
     * Actions « *when instructed* », et personne ne l'instruit de payer quoi que ce soit. Le code
     * est celui du refus inter-sièges, et la règle citée est la 337.1 : c'est un DEVOIR du
     * contrôleur de l'item.
     */
    public function test_the_other_seat_cannot_tap_during_a_payment(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        // 312.1.b — « rien ne lui est offert » se lisait sur une liste vide ; depuis la sous-tranche
        // 5.5 il n'y a plus de liste, et le champ qui reste le dit mieux : l'attente ne le nomme
        // pas. C'est ce que l'écran affiche, et c'est ce qui doit rester vrai.
        $client->loginUser($this->users[1]);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.1 : ce n’est pas lui qu’on attend');
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'add:exhaust:p1:'.self::FURY_RUNE.':0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('not_your_seat', $error['code'], 'rule 337.1');
    }

    /**
     * **(c bis) Un identifiant qui ne désigne rien du plateau de ce siège est refusé aussi**, et
     * par l'appartenance : `RiftboundSeatOffer::assertLegalPayment()` est le seul garde, donc il
     * doit refuser ce que la liste ne portait pas.
     */
    public function test_a_tap_on_something_the_seat_does_not_hold_is_refused(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'add:exhaust:p1:'.self::FURY_RUNE.':0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('action_not_offered', $error['code'], 'rule 445 : ce n’était pas dans la liste');
    }

    /**
     * **(d) Un SORT payé en tapant *lingers*** — 359.3, et la fenêtre de la 359.3.c s'ouvre.
     *
     * C'était le contrôle des DEUX portes jusqu'à la sous-tranche 5.1.3 : le même plateau était
     * monté deux fois et déroulé par un tap puis par un rang, pour montrer qu'elles menaient au
     * même état. Il n'en reste qu'une, donc il n'y a plus rien à comparer — ce qui est le résultat
     * recherché plutôt qu'une perte : la 445.2.c n'a jamais créé de seconde façon de jouer une
     * carte, et il n'en existe désormais plus qu'une seule tout court.
     *
     * ```
     * 359.3.  A Spell lingers on the Chain.
     * 359.3.c Other players have an opportunity to play Reactions before the resolution of spells.
     * ```
     */
    public function test_a_spell_paid_by_tapping_lingers_on_the_chain(): void
    {
        [$client, $sessionId] = $this->game(spell: true);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::SPELL.':0');
        self::assertSame(
            ['energy' => 4, 'power' => []],
            $this->projection($client, $sessionId)['awaiting']['detail'],
            'rule 357.1 : `Consult the Past` coûte 4 Energy, et rien n’est tapé',
        );

        foreach (array_slice($this->runeInstances(spell: true), 0, 4) as $instanceId) {
            $this->act($client, $sessionId, 'add:exhaust:'.$instanceId);
        }

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 359.3.c');
        self::assertTrue($projection['state']['closed'], 'rule 354.1');
        self::assertSame(
            ['finalized'],
            array_column($projection['chain']['items'], 'status'),
            'rule 359.3 : le sort *lingers*, Finalized',
        );

        // <a id="aucun-rang"></a>
        // **Le garde d'absence a changé d'objet, pas de nature.** Il balayait `legalActions` à la
        // recherche d'un `pay:{n}` survivant ; la clef entière a disparu avec la sous-tranche 5.5,
        // donc l'absence à vérifier est celle de la clef — plus forte, puisqu'elle ne dépend plus
        // de ce que la liste se trouvait porter. Le garde exhaustif sur les identifiants vit chez
        // `RiftboundSeatOfferTest`, où la liste existe encore.
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5 : plus aucune liste');
    }

    /**
     * <a id="lannulation-disparait-quand-lenergie-a-servi"></a>
     * **164.2.a / 430.1 — l'écran cesse de proposer une annulation que le moteur refuse**
     * (task-33, 2026-08-26).
     *
     * Le défaut se lisait en trois clics : taper trois runes finit le play (445.1 retire les
     * 3 Energy), et les trois runes gardaient une entrée « Redresser » que `AddAbilities` `#undo`
     * refuse — un `422` au clic, dans le menu qui existe précisément pour n'en jamais rendre un
     * (`RiftboundSeatGestures` `#pourquoi`).
     *
     * **Les deux moitiés sont dans la MÊME projection**, et c'est ce qui rend le test concluant :
     * la quatrième rune est tapée **après** que le coût est payé, donc son Energy est encore au
     * pool. Trois runes sans annulation et une avec, sur un état unique — l'assertion porte sur la
     * ressource et jamais sur le drapeau d'épuisement, que les quatre partagent.
     *
     * **Ce qui reste offert est nommé** : les quatre gardent leur `recycle` (164.2.b), dont le coût
     * est la carte elle-même et qui n'annule rien. La garde retire une entrée, pas une carte.
     */
    public function test_a_rune_whose_energy_paid_a_card_offers_no_undo(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        [$first, $second, $third, $spare] = $this->runeInstances();

        foreach ([$first, $second, $third] as $instanceId) {
            $this->act($client, $sessionId, 'add:exhaust:'.$instanceId);
        }

        // 445.1 — le play s'est achevé dans le pas du troisième tap, donc le pool est vide.
        $seat = $this->projection($client, $sessionId)['seats'][0];
        self::assertSame(0, $seat['energy'], 'rule 445.1 : les 3 Energy ont payé la carte');

        foreach ([$first, $second, $third] as $instanceId) {
            self::assertSame(
                ['recycle'],
                $this->runeGestures($seat, $instanceId),
                'rule 430.1 — son Energy a servi, donc aucune annulation ; 164.2.b reste',
            );
        }

        // La quatrième est tapée POUR RIEN : son Energy est encore au pool, donc le clic est
        // réversible et l'entrée doit être là.
        $this->act($client, $sessionId, 'add:exhaust:'.$spare);
        $seat = $this->projection($client, $sessionId)['seats'][0];

        self::assertSame(1, $seat['energy'], 'rule 164.2.a : le pool a grossi et rien ne l’a dépensé');
        self::assertSame(
            ['ready', 'recycle'],
            $this->runeGestures($seat, $spare),
            'rule 164.2.a — celle-ci se redresse : la garde suit la RESSOURCE, pas l’épuisement',
        );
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
        $this->users = [];
        $this->client = null;

        parent::tearDown();
    }

    /**
     * Les runes de la Base du siège 0, dans l'ordre où le montage les pose — Fury d'abord.
     *
     * @return list<string>
     */
    private function runeInstances(bool $spell = false): array
    {
        $instances = [];
        $count = $spell ? 3 : 2;

        for ($i = 0; $i < $count; $i++) {
            $instances[] = sprintf('p0:%s:%d', self::FURY_RUNE, $i);
        }
        for ($i = 0; $i < $count; $i++) {
            $instances[] = sprintf('p0:%s:%d', self::CALM_RUNE, $count + $i);
        }

        return $instances;
    }

    /**
     * **Le garde d'absence** — aucun identifiant `pay:` ne survit dans ce que le journal consigne.
     *
     * <a id="aucun-rang"></a>
     * Il balaie **toute** la liste et pas deux entrées choisies : le retrait d'un identifiant se
     * vérifie par son absence, et une absence ne se prouve qu'exhaustivement.
     *
     * **Son seul appelant est désormais le journal**, et c'est le renseignement : la sous-tranche
     * 5.5 a retiré `legalActions` de la réponse, mais `session_decisions.alternatives` publie
     * toujours l'énumération du moteur — « parmi quoi ce siège a choisi » reste une question à
     * laquelle une partie doit savoir répondre après coup (`.agent/database.md`). Ce que 5.5 a
     * fermé est l'offre **avant** le geste, jamais la trace d'après.
     *
     * @param list<string> $ids
     */
    private static function assertNoPaymentRankIn(array $ids, string $message): void
    {
        self::assertSame(
            [],
            array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'pay:'))),
            $message,
        );
    }

    /**
     * Les genres de gestes que la projection sert pour CETTE rune, dans l'ordre de l'offre.
     *
     * @param array<string, mixed> $seat
     *
     * @return list<string>
     */
    private function runeGestures(array $seat, string $instanceId): array
    {
        foreach ($seat['runes'] as $rune) {
            if ($rune['instanceId'] === $instanceId) {
                return array_column($rune['gestures'], 'kind');
            }
        }

        self::fail(sprintf('la rune "%s" n’est pas décrite dans la Base de ce siège', $instanceId));
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>|null
     */
    private function permanentOf(array $seat, string $cardId): ?array
    {
        foreach ($seat['permanents'] as $permanent) {
            if ($permanent['cardId'] === $cardId) {
                return $permanent;
            }
        }

        return null;
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);
        self::assertResponseIsSuccessful();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function journal(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)
            ['data']['projection'];
    }

    /**
     * Une partie à sa Main Phase ouverte, **deux sièges humains** : la fenêtre de la 359.3.c doit
     * s'ouvrir plutôt qu'être refermée par une politique.
     *
     * @return array{KernelBrowser, int}
     */
    private function game(bool $spell = false): array
    {
        $client = $this->client ??= static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('tap-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('tap-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            $this->users[] = $user;
        }

        $board = $this->board($spell);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        $seatUsers = array_slice($this->users, -2);
        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())
                ->setPosition($position)
                ->setController(SeatController::Human)
                ->setUser($seatUsers[$position])
            ;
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
     * Le plateau à deux domaines de `#corpus`, et le **Rune Pool est vide** : c'est ce qui fait de
     * la 445 une vraie question et du tap une vraie réponse.
     *
     * Le siège 1 tient une rune Fury pour le test (c) — sans elle, son `add:` serait refusé parce
     * qu'il ne possède rien, et on ne saurait pas si c'est le siège ou la carte qui l'a fait
     * refuser.
     */
    private function board(bool $spell): Boardgame
    {
        $board = Boardgame::newDuel('m-tap-http', 'Seat zero', 'Seat one', rngSeed: 777);
        $count = $spell ? 3 : 2;

        $board->player(0)->hand->add(
            $this->instance(0, $spell ? self::SPELL : self::UNIT, ZoneId::Hand),
        );

        for ($i = 0; $i < $count; $i++) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $i));
        }
        for ($i = 0; $i < $count; $i++) {
            $board->player(0)->base->add($this->instance(0, self::CALM_RUNE, ZoneId::Base, $count + $i));
        }

        $board->player(1)->base->add($this->instance(1, self::FURY_RUNE, ZoneId::Base));

        // 414.1.a — « Draw 2 » prend du dessus du Main Deck : sans cartes dedans, le sort ferait un
        // Burn Out (414.4) et ce test mesurerait autre chose que ce qu'il annonce.
        for ($i = 0; $i < 6; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::UNIT, ZoneId::MainDeck, 10 + $i));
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
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::UNIT, self::SPELL, self::FURY_RUNE, self::CALM_RUNE]]);

        if (count($found) !== 4) {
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
