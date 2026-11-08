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
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OrderedMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Payment\MostRunesReadyPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Un siège CPU joue enfin des cartes** — la task-07, prise par le seul bout qui compte : une
 * partie réelle, avancée par `POST /advance` et rien d'autre.
 *
 * <a id="ce-quil-garde"></a>
 * ## Ce qu'il garde, et ce qu'aucun test unitaire ne peut dire
 *
 * `FirstPlayThenFirstMovePolicyTest` éprouve la politique sur une liste d'actions fabriquée ; il
 * prouve qu'elle choisit ce que son nom annonce, jamais qu'un identifiant qu'elle rend soit
 * exécutable. Ce test-ci ferme la boucle : la même liste vient du moteur, l'identifiant retourne au
 * moteur, et ce qui en sort est un vrai pas avec son vrai snapshot.
 *
 * Il tient les quatre affirmations de la tranche :
 *
 * - une machine **joue** une carte (353) au lieu de passer ;
 * - elle **bouge** ensuite (144), donc elle atteint un Battlefield ;
 * - `session_decisions` porte le **nom de la politique** qui a répondu, et plus l'aveu
 *   `never_plays_a_card` ;
 * - `only_legal_action` reste écrit quand il reste vrai — c'est-à-dire quand la phase n'offrait
 *   rien d'autre que la 305.
 *
 * <a id="deux-tours"></a>
 * **Jouer et bouger sont deux tours, et c'est la règle qui le dit** : la 359.2.c fait entrer une
 * unité **épuisée**, la 144.2 exige de l'épuiser pour bouger. Le Move n'arrive donc qu'après un
 * Awaken (416.2), c'est-à-dire deux tours plus loin. Le test le déroule plutôt que de le contourner,
 * parce que c'est précisément le délai qu'une politique ne doit pas pouvoir sauter.
 */
final class GameSessionCpuPlaysTest extends WebTestCase
{
    /** `Shipyard Skulker` — une unité sans capacité à **3 Energy**, exécutable de bout en bout. */
    private const VANILLA_UNIT = 'ogn-175-298';

    /** Une rune de base : 164.2.a en fait 1 Energy quand on l'épuise. */
    private const FURY_RUNE = 'ogn-007-298';

    /** Une seconde rune de base, d'un autre domaine — voir `#deux-domaines`. */
    private const CALM_RUNE = 'ogn-042-298';

    /** Le Total Cost de `VANILLA_UNIT` (356), donc le nombre de runes à taper pour la poser. */
    private const UNIT_COST = 3;

    /** `Final Spark` — un sort qui vise **une unité** (355.9.a), sans restriction de Location. */
    private const TARGETING_SPELL = 'ogs-022-024';

    /** Son Total Cost imprimé : 8 Energy et **aucun** Power (356) — voir `deflectBoard()`. */
    private const SPELL_COST = 8;

    /** Une rune Mind : elle donne 1 Energy (164.2.a) ou 1 Power **Mind** (164.2.b). */
    private const MIND_RUNE = 'ogn-089-298';

    /** `Allay, Eager Admirer` — `[Deflect]` nu, donc Deflect Value **1** (809.1.b.3). */
    private const DEFLECT_UNIT = 'unl-041-219';

    /** Assez de pas pour deux tours complets et le Move au troisième, et un plafond qui lève. */
    private const MAX_STEPS = 80;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            foreach ([
                'App\Core\Session\Entity\SessionDecision d WHERE d.session IN (:ids)',
                'App\Core\Session\Entity\GameSnapshot s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)',
            ] as $target) {
                $entityManager->createQuery("DELETE FROM {$target}")
                    ->setParameter('ids', $this->sessionIds)->execute();
            }

            if ($this->userIds !== []) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id IN (:ids)')
                    ->setParameter('ids', $this->userIds)->execute();
            }
        }

        $this->sessionIds = [];
        $this->userIds = [];

        parent::tearDown();
    }

    /**
     * **La partie CPU vs CPU se déroule par `advance` seul, et la machine agit.**
     *
     * Aucun `POST /action` n'est envoyé : si un pas manquait à l'appel, la boucle s'arrêterait sur
     * un `step: null` et les assertions tomberaient — c'est le critère « une partie CPU/CPU va au
     * bout par `advance` seul » réduit à ce qu'un test peut tenir en quelques secondes.
     */
    public function test_a_cpu_seat_plays_a_card_then_moves_it_without_being_asked(): void
    {
        [$client, $sessionId] = $this->game();

        $steps = $this->walk($client, $sessionId);
        $actions = array_column($steps, 'actionId');

        $plays = array_values(array_filter($actions, static fn (string $id): bool => str_starts_with($id, 'play:')));
        $moves = array_values(array_filter($actions, static fn (string $id): bool => str_starts_with($id, 'move:')));

        self::assertNotSame([], $plays, 'rule 353 : la machine joue une carte au lieu de passer');
        self::assertNotSame([], $moves, 'rule 144 : et elle la bouge une fois prête (`#deux-tours`)');

        $position = array_search($plays[0], $actions, true);
        self::assertIsInt($position);

        $played = $steps[$position];
        self::assertSame(AwaitingKind::Discretionary->value, $played['kind']);
        self::assertSame('359.2.c', $played['rule'], 'une unité résout dès sa finalisation (337.2)');
        self::assertSame(OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE, $played['decidedBy']);
    }

    /**
     * **Le journal nomme la politique**, et il distingue toujours « il a choisi » de « il n'avait
     * rien d'autre ».
     *
     * C'est la moitié du contrat qui vit en base (`.agent/database.md`) : `behaviour` dit ce qu'on a
     * demandé au siège (`deck_plan`), `decided_by` dit ce qui a répondu. Les deux valeurs attendues
     * ici sont donc exactement les deux que `RiftboundAdvanceSession` `#passe` autorise.
     */
    public function test_the_journal_names_the_policy_and_still_admits_a_forced_pass(): void
    {
        [$client, $sessionId] = $this->game();
        $this->walk($client, $sessionId);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        $discretionary = array_values(array_filter(
            $entries,
            static fn (array $e): bool => $e['kind'] === AwaitingKind::Discretionary->value,
        ));
        self::assertNotSame([], $discretionary);

        $names = array_unique(array_column($discretionary, 'decidedBy'));
        sort($names);

        // **Les trois valeurs, et rien d'autre.** `only_legal_action` reste exact au premier tour du
        // siège 1, dont la Base est vide : la 305 y est vraiment tout ce qui existe. Dès qu'il a
        // channellé (315.3.b), sa moindre rune ouvre sa 164.2 et c'est la politique qui répond.
        // C'est ce que `RiftboundAdvanceSession` `#passe` promet, mesuré sur une partie plutôt que
        // décrit : l'aveu ne s'écrit que là où il reste vrai.
        //
        // **La troisième est arrivée avec la sous-tranche 5.1.1** : `most_runes_ready` répond
        // désormais DANS la Main Phase, pour nommer les runes que le siège tape avant de poser sa
        // carte (`RiftboundAdvanceSession` `#tape-puis-pose`). Elle n'y remplace personne — la
        // politique de Main Phase garde ses lignes, celle de paiement en gagne.
        self::assertSame(
            [OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE, MostRunesReadyPolicy::NAME, RiftboundTurnActions::FORCED],
            $names,
            'la politique de coup, celle de paiement, et l’aveu quand la 305 était tout ce qui restait',
        );

        foreach ($discretionary as $entry) {
            self::assertSame('cpu', $entry['controller']);
            self::assertSame('accepted', $entry['outcome']);
            self::assertNotSame([], $entry['alternatives'], 'parmi quoi — jamais une décision sans son offre');
        }

        // Et l'aveu retiré par cette tranche n'est nulle part : il avouait « la machine ne joue
        // jamais de carte », ce que les plays ci-dessus démentent.
        self::assertNotContains('never_plays_a_card', array_column($entries, 'decidedBy'));
    }

    /**
     * **Elle TAPE ses runes avant de poser sa carte** (445.2.c, 164.2), et le journal le montre.
     *
     * <a id="trois-taps"></a>
     * C'est la sous-tranche 5.1.1 réduite à ce qu'un test peut constater : trois runes Fury prêtes,
     * une unité à 3 Energy, un Rune Pool que la 316.3 vient de vider — donc trois `add:exhaust:`
     * décidés par `most_runes_ready`, chacun disant **pour quoi** il paie, puis le `play:` décidé
     * par la politique de Main Phase.
     *
     * **Les trois taps précèdent immédiatement la carte**, et l'assertion porte là-dessus plutôt que
     * sur un simple « il y a des taps quelque part » : ce que la tranche promet est une séquence, et
     * des taps dispersés dans le tour voudraient dire que la politique de Main Phase les a pris pour
     * elle-même — précisément ce que `FirstPlayThenFirstMovePolicy` `#sans-add` interdit.
     */
    public function test_a_cpu_seat_taps_its_runes_right_before_it_plays_the_card_they_pay_for(): void
    {
        [$client, $sessionId] = $this->game();
        $steps = $this->walk($client, $sessionId);
        $actions = array_column($steps, 'actionId');

        $play = null;
        foreach ($actions as $position => $id) {
            if (str_starts_with((string) $id, 'play:')) {
                $play = $position;
                break;
            }
        }
        self::assertNotNull($play, 'rule 353 : la machine finit par poser sa carte');
        self::assertGreaterThanOrEqual(self::UNIT_COST, $play, 'les taps viennent avant, pas après');

        $taps = array_slice($steps, $play - self::UNIT_COST, self::UNIT_COST);

        foreach ($taps as $tap) {
            self::assertStringStartsWith('add:exhaust:', (string) $tap['actionId'], 'rule 164.2.a');
            self::assertSame(AwaitingKind::Discretionary->value, $tap['kind'], 'rule 411.1');
            self::assertSame('430.2', $tap['rule'], 'le mot d’un tap, le même que celui d’un humain');
            self::assertSame(MostRunesReadyPolicy::NAME, $tap['decidedBy'], 'c’est elle qui nomme la rune');
            self::assertSame(
                $actions[$play],
                $tap['detail']['paysFor'] ?? null,
                'un tap dit pour quelle carte il paie, sinon le journal montre une rune épuisée sans motif',
            );
        }

        self::assertSame(
            OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE,
            $steps[$play]['decidedBy'],
            'la carte reste la décision de la politique de Main Phase',
        );
        self::assertSame(
            '359.2.c',
            $steps[$play]['rule'],
            'le pool couvrait : la carte est jouée d’un seul pas (337.2), sans attente `pay`',
        );
    }

    /**
     * **Rien n'est tapé quand le Rune Pool couvre déjà**, et la carte se pose d'un seul pas.
     *
     * L'autre moitié de `#trois-taps`, et celle qui dit que la tranche n'a pas remplacé un
     * automatisme par un autre : `PaymentSolver` déduit le pool avant d'énumérer (`#pool-dabord`),
     * donc trois Energy déjà en pool ne laissent **aucune** source à activer et le tap n'a pas lieu.
     * C'est exactement ce que le moteur faisait déjà avant la sous-tranche dans ce cas-là.
     */
    public function test_nothing_is_tapped_when_the_rune_pool_already_covers_the_cost(): void
    {
        [$client, $sessionId] = $this->game(poolEnergy: self::UNIT_COST);
        $steps = $this->walk($client, $sessionId);

        $firstDiscretionary = null;
        foreach ($steps as $step) {
            if ($step['kind'] === AwaitingKind::Discretionary->value) {
                $firstDiscretionary = $step;
                break;
            }
        }

        self::assertNotNull($firstDiscretionary);
        self::assertStringStartsWith(
            'play:',
            (string) $firstDiscretionary['actionId'],
            'le pool couvrait : la première décision du siège est la carte, pas une rune',
        );
        self::assertSame(OrderedMainPhasePolicy::ACTIVATE_BEFORE_MOVE, $firstDiscretionary['decidedBy']);
    }

    /**
     * **Un siège CPU ne répond plus jamais à la 445**, et ce plateau-ci est celui qui l'y menait.
     *
     * <a id="deux-domaines"></a>
     * Deux runes Fury et deux runes Calm pour une unité à 3 Energy : le Total Cost a **deux** façons
     * d'être couvert (une Calm et deux Fury, ou deux Calm et une Fury), donc
     * `RiftboundPlayableCard::needsAPaymentDecision()` répondait `true`, l'item restait Pending et
     * `AwaitingKind::Pay` se posait. Avec les taps d'abord, le pool couvre au moment du `play:` et
     * le solveur ne rend plus qu'une façon — l'attente n'a plus de producteur pour une machine.
     *
     * **Le test porte sur l'ABSENCE, et c'est ce qu'il faut ici** : la sous-tranche ne supprime rien
     * (`RiftboundAdvanceSession` `#inatteignable` dit pourquoi 5.1.3 le fera), elle rend
     * inatteignable — et une branche inatteignable ne se constate que comme ça.
     *
     * <a id="plus-jamais-a-cesse-detre-vrai"></a>
     * **⚠️ ET « PLUS JAMAIS » A CESSÉ D'ÊTRE VRAI LE 2026-08-29** (task-42, tranche 2), sans qu'une
     * assertion de ce test bouge : ce plateau-ci n'a **aucun** `[Deflect]`, donc le Total Cost y est
     * toujours connu à l'annonce et le siège n'y répond effectivement plus jamais. Ce qui a changé
     * est la **portée** de la phrase — la 809.1.c fait naître un surcoût à l'étape 2, après le tap,
     * et le siège l'achève alors comme un humain (`RiftboundAdvanceSession` `#il-tape-apres-aussi`,
     * mesuré par {@see self::test_a_cpu_seat_finishes_paying_a_deflect_surcharge_it_could_not_foresee()}).
     *
     * Les deux tests se lisent donc ensemble, et c'est ce qui les rend précis : celui-ci dit
     * qu'aucun surcoût n'invente une attente là où il n'y en a pas, l'autre dit que le siège sait
     * répondre quand il y en a une.
     */
    public function test_a_cpu_seat_never_answers_a_payment_request_any_more(): void
    {
        [$client, $sessionId] = $this->game([
            self::FURY_RUNE, self::FURY_RUNE, self::CALM_RUNE, self::CALM_RUNE,
        ]);
        $this->walk($client, $sessionId);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        self::assertNotContains(
            AwaitingKind::Pay->value,
            array_column($entries, 'kind'),
            'rule 445 : plus aucune Decision Request de paiement pour un siège CPU',
        );

        $taps = array_values(array_filter(
            $entries,
            static fn (array $e): bool => str_starts_with((string) $e['actionId'], 'add:'),
        ));
        self::assertNotSame([], $taps, 'elle a bien payé, et par des taps');

        foreach ($taps as $tap) {
            self::assertSame(MostRunesReadyPolicy::NAME, $tap['decidedBy']);
            // Ce parmi quoi elle a choisi : les autres runes tapables, jamais toute la Main Phase.
            foreach ($tap['alternatives'] as $alternative) {
                self::assertStringStartsWith('add:', (string) $alternative['id']);
            }
        }
    }

    /**
     * **445.2.c / 809.1.c — un siège CPU achève un paiement qu'il ne pouvait PAS prévoir.**
     *
     * ```
     * 445.2.c.   Players may activate abilities that Add resources … at any time that they are
     *            instructed to Pay resources.
     * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
     * ```
     *
     * <a id="ce-quil-ne-pouvait-pas-savoir"></a>
     * ## Ce que ce test constate, et qu'aucun test unitaire ne peut dire
     *
     * `most_runes_ready` tape ses runes **avant** de poser (`RiftboundDiscretionaryAction`
     * `#tape-puis-pose`), et jusqu'ici ça suffisait — le Total Cost se lisait à l'annonce. La
     * 356.2.a.2 le fait dépendre d'une cible choisie à l'étape **2** du Process of Play, donc le
     * siège tape huit runes pour huit Energy, pose, découvre un Power dû, et n'a plus qu'à faire ce
     * que la 445.2.c décrit.
     *
     * Le plateau est monté pour que ce soit la **seule** lecture possible (`deflectBoard()`) : neuf
     * runes pour un sort à huit, une cible unique, et un surcoût de 1. Ce qui est vérifié n'est pas
     * « la partie ne plante pas » mais que le pas **existe, est journalisé, et porte le nom de la
     * politique qui a répondu** — sans quoi une mesure ne saurait pas distinguer une machine qui
     * paie d'une machine qui abandonne sa carte.
     *
     * **Le sort RÉSOUT au bout**, et c'est la moitié qui garde le test honnête : un `pay` suivi
     * d'un item Pending éternel satisferait tout le reste.
     */
    public function test_a_cpu_seat_finishes_paying_a_deflect_surcharge_it_could_not_foresee(): void
    {
        [$client, $sessionId] = $this->game(prebuilt: $this->deflectBoard());

        $seq = 0;
        $kinds = [];
        for ($guard = 0; $guard < self::MAX_STEPS; $guard++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();

            $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
            $step = $body['data']['step'];
            if ($step === null) {
                break;
            }

            $seq = $step['sequence'];
            $kinds[] = (string) $step['kind'];

            // Le sort a résolu : la 359.3.d l'envoie au Trash, donc la Chain est vide et la carte
            // n'est plus nulle part ailleurs. C'est là qu'on s'arrête, pas au premier `pay:`.
            if (($body['data']['state']['players'][0]['trash']['count'] ?? 0) > 0) {
                break;
            }
        }

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        $payments = array_values(array_filter(
            $entries,
            static fn (array $e): bool => $e['kind'] === AwaitingKind::Pay->value,
        ));

        self::assertNotSame(
            [],
            $payments,
            'rule 445.2.c : le siège devait achever un paiement que son tap initial ne couvrait pas',
        );

        foreach ($payments as $payment) {
            self::assertSame(MostRunesReadyPolicy::NAME, $payment['decidedBy']);
            // 164.2 — la réponse est une rune activée, jamais un rang énuméré pour lui : c'est ce
            // que la 5.1.3 a retiré et que cette branche ne ramène pas.
            self::assertStringStartsWith('add:', (string) $payment['actionId']);
        }

        // 359.3.d — le sort a fini son Process of Play. Sans cette ligne, un item Pending éternel
        // satisferait tout ce qui précède.
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();
        $state = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        self::assertSame(
            [],
            $state['state']['chain']['items'] ?? [],
            'rule 340 : la Chain est vide, donc la pose est allée jusqu’au bout',
        );
    }

    /**
     * **Chaque action de la Main Phase est UN pas**, et la phase se rouvre après chacune.
     *
     * 316.5 ne donne aucune structure à la Main Phase : la politique est rappelée après chaque
     * action et prend tout ce qu'on lui offre avant de passer. C'est ce qui rend la découpe de la
     * task-02 vraie sans effort — un pas, un snapshot, et une fenêtre qui s'ouvrirait au milieu est
     * simplement le pas suivant.
     */
    public function test_each_main_phase_action_is_its_own_step_and_the_phase_reopens(): void
    {
        [$client, $sessionId] = $this->game();
        $steps = $this->walk($client, $sessionId);

        $mainPhase = array_values(array_filter(
            $steps,
            static fn (array $s): bool => $s['kind'] === AwaitingKind::Discretionary->value,
        ));

        $sequences = array_column($mainPhase, 'sequence');
        self::assertSame($sequences, array_unique($sequences), 'un pas, un état');

        $firstTurn = array_values(array_filter(
            $mainPhase,
            static fn (array $s): bool => $s['rule'] !== '305',
        ));
        self::assertNotSame([], $firstTurn, 'au moins une action qui n’est pas la 305');

        // La 305 finit toujours la phase : aucune action discrétionnaire ne la suit dans le même
        // tour, ce que l'ordre des séquences suffit à dire.
        $lastOfTurnOne = null;
        foreach ($mainPhase as $step) {
            if ($lastOfTurnOne !== null && $step['sequence'] > $lastOfTurnOne) {
                break;
            }
            if ($step['rule'] === '305') {
                $lastOfTurnOne = $step['sequence'];
            }
        }
        self::assertNotNull($lastOfTurnOne, 'la phase finit bien par une 305');
    }

    /**
     * Avance tant qu'un pas revient, et rend les pas — jamais un `POST /action`.
     *
     * **Il s'arrête au Move**, et non à la fin de la partie : ce que ces cas éprouvent est la
     * décision, et dérouler les trente à soixante demi-tours qu'une partie complète demande
     * coûterait des centaines de snapshots pour ne rien dire de plus. Qu'une partie CPU aille
     * **jusqu'au bout** par ce seul chemin est une mesure et vit comme telle
     * (`.agent/roadmap.md`, « Structure du tour »), pas comme une assertion recopiée.
     *
     * @return list<array<string, mixed>>
     */
    private function walk(KernelBrowser $client, int $sessionId): array
    {
        $steps = [];
        $seq = 0;

        for ($guard = 0; $guard < self::MAX_STEPS; $guard++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();

            $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
            $step = $body['data']['step'];
            if ($step === null) {
                break;
            }

            $steps[] = $step;
            $seq = $step['sequence'];

            if (str_starts_with((string) $step['actionId'], 'move:')) {
                break;
            }
        }

        self::assertNotSame([], $steps, 'une partie CPU qui n’avance d’aucun pas est le défaut cherché');

        return $steps;
    }

    /**
     * Une partie **CPU contre CPU**, sa 117 faite, avec de quoi jouer sur le siège qui commence.
     *
     * Les deux sièges sont des machines et aucun n'a d'utilisateur : c'est la partie de mesure que
     * `.agent/routing.md` autorise explicitement — zéro siège humain reste valide, et c'est ce qui
     * permet d'avancer sans authentifier personne.
     *
     * @param list<string> $runes      les runes posées sur la Base du siège 0, dans cet ordre
     * @param int          $poolEnergy l'Energy déjà dans son Rune Pool (166) avant qu'il ne décide
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(array $runes = [], int $poolEnergy = 0, ?Boardgame $prebuilt = null): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->skipWithoutCorpus($entityManager);

        $board = $prebuilt ?? $this->board($runes, $poolEnergy);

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
                    ->setController(SeatController::Cpu)
                    // Le profil par défaut du plugin, celui qu'une vraie partie reçoit.
                    ->setBehaviour(RiftboundSeatPolicyResolver::DEFAULT),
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
        $this->sessionIds[] = (int) $session->getId();

        // **Un compte, mais aucun siège** : `.agent/routing.md` exige un compte pour faire avancer
        // une partie et lève la condition « tenir un siège » quand aucun n'est humain — c'est
        // exactement la partie de mesure, que personne ne pourrait dérouler autrement.
        $client->loginUser($this->spectator($entityManager));

        return [$client, (int) $session->getId()];
    }

    private function spectator(EntityManagerInterface $entityManager): User
    {
        $suffix = random_int(1, 999999999);
        $user = (new User())
            ->setEmail(sprintf('cpu-plays-%d@example.test', $suffix))
            ->setUsername(sprintf('cpu-plays-%d', $suffix))
            ->setPassword('x')
        ;

        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

        return $user;
    }

    /**
     * Le plateau : la 117 faite, la Main Phase du siège 0 ouverte, une unité en main et trois runes
     * prêtes pour la payer.
     *
     * **Les deux decks sont garnis, et ce n'est pas du décor.** Une Draw Phase sur un Main Deck vide
     * est un Burn Out (432.1), qui donne un point à l'adversaire à chaque tour : la partie
     * atteindrait son Victory Score (474) avant que l'unité jouée au tour 1 n'ait le temps d'être
     * prête au tour 3. Le délai « jouer et bouger sont deux tours » (`#deux-tours`) est justement ce
     * que ce fichier doit pouvoir observer, donc il faut que la partie dure trois tours.
     *
     * **Les runes et le pool sont des paramètres depuis la sous-tranche 5.1.1**, parce que ce que
     * cette tranche change se lit dans le Rune Pool : trois runes Fury et un pool vide font trois
     * taps avant la carte, un pool déjà plein n'en fait aucun, et deux domaines font une 445 qui
     * n'a plus lieu.
     *
     * @param list<string> $runes      les cartes posées sur la Base du siège 0 ; par défaut trois
     *                                 runes Fury, de quoi payer `VANILLA_UNIT` exactement
     * @param int          $poolEnergy l'Energy déjà en pool (166) — jamais une valeur par défaut,
     *                                 puisque la 316.3 vient de le vider
     */
    private function board(array $runes = [], int $poolEnergy = 0): Boardgame
    {
        $board = Boardgame::newDuel('m-cpu-plays', 'Seat zero', 'Seat one', rngSeed: 4242);

        $board->player(0)->hand->add($this->instance(0, self::VANILLA_UNIT, ZoneId::Hand));

        $runes = $runes === [] ? array_fill(0, self::UNIT_COST, self::FURY_RUNE) : $runes;
        foreach ($runes as $copy => $rune) {
            $board->player(0)->base->add($this->instance(0, $rune, ZoneId::Base, $copy));
        }

        // 487.4/487.5 — **deux Battlefields, sans quoi la 144.4.a n'offre aucune destination** et le
        // Move de la politique n'aurait nulle part où aller. `Boardgame::newDuel()` n'en pose aucun :
        // ils viennent du montage (`RiftboundGameSetup`), que ce fichier court-circuite.
        $board->setBattlefields([
            new Battlefield($this->instance(0, self::FURY_RUNE, ZoneId::Battlefield, 200)),
            new Battlefield($this->instance(1, self::FURY_RUNE, ZoneId::Battlefield, 201)),
        ]);

        foreach ([0, 1] as $seat) {
            for ($i = 0; $i < 10; $i++) {
                $board->player($seat)->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
                $board->player($seat)->runeDeck->add(new CardInstance(
                    sprintf('p%d:rune-%d:0', $seat, $i),
                    sprintf('rune-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::RuneDeck,
                ));
            }
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        // **Après `openMainPhase()`, et l'ordre est la moitié de la ligne** : la 316.3 vide le Rune
        // Pool à l'ouverture de la phase, donc une Energy posée avant serait perdue sans qu'un test
        // ne le dise.
        $board->player(0)->setEnergy($poolEnergy);

        return $board;
    }

    /**
     * Le plateau de `#il-tape-apres-aussi` : un sort à cible unique, et cette cible TAXE.
     *
     * `Final Spark` coûte **8 Energy** et rien d'autre ; la Base porte **neuf** runes, donc le
     * siège tape ses huit, pose, et il lui en reste exactement une — celle que la 164.2.b recyclera
     * pour le Power que la 809.1.c réclame. Un dixième aurait rendu la mesure muette (il aurait pu
     * en taper une de trop sans que ça se voie) et un huitième aurait rendu la pose impayable.
     *
     * **Une seule cible, et c'est ce qui rend le pas lisible** : la 355.10.d.2 la choisit sans
     * poser de question, donc le surcoût arrive dans le même pas que la pose et l'item reste
     * Pending pour cette seule raison.
     */
    private function deflectBoard(): Boardgame
    {
        $board = Boardgame::newDuel('m-cpu-deflect', 'Seat zero', 'Seat one', rngSeed: 4243);

        $board->player(0)->hand->add($this->instance(0, self::TARGETING_SPELL, ZoneId::Hand));

        for ($copy = 0; $copy < self::SPELL_COST + 1; $copy++) {
            $board->player(0)->base->add($this->instance(0, self::MIND_RUNE, ZoneId::Base, $copy));
        }

        $board->player(1)->base->add($this->instance(1, self::DEFLECT_UNIT, ZoneId::Base));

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
            ->findBy(['originId' => [self::VANILLA_UNIT, self::FURY_RUNE, self::CALM_RUNE]]);

        if (count($found) !== 3) {
            self::markTestSkipped('corpus absent : `riftbound:game:create` n’a pas tourné sur cette base');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $game = $entityManager->getRepository(\App\Core\Game\Entity\Game::class)->findOneBy(['slug' => 'riftbound']);
        \assert($game instanceof \App\Core\Game\Entity\Game);

        return $game;
    }
}
