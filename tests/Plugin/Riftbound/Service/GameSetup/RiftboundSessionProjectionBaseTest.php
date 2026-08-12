<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * La Base d'un joueur, telle que la projection la sépare : les runes d'un côté, les permanents
 * de l'autre.
 *
 * **C'est le seul endroit du projet où « cette carte est une rune » est décidé pour le plateau**,
 * et c'est la raison d'être de ce test. 107.1.c met les deux dans la même zone et un
 * `CardInstance` ne porte pas de type : la réponse vient de la classification `rune` du corpus,
 * donc d'une base de données, donc d'un test qui la traverse. Un `filter()` écrit dans le
 * navigateur aurait la même apparence et rien pour le vérifier.
 *
 * Aucune entité n'est persistée : `project()` lit une session et un instantané, il n'écrit rien.
 */
final class RiftboundSessionProjectionBaseTest extends KernelTestCase
{
    public function test_a_channeled_rune_is_served_apart_from_the_permanents(): void
    {
        [$rune, $other] = $this->twoCards();

        $board = Boardgame::newDuel('m-base', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->base->add($this->instance($rune->getOriginId(), 'r1', exhausted: true));
        $board->player(0)->base->add($this->instance($other->getOriginId(), 'p1'));

        $seat = $this->project($board)['seats'][0];

        self::assertCount(1, $seat['runes'], 'la rune, et elle seule');
        self::assertSame($rune->getOriginId(), $seat['runes'][0]['cardId']);
        self::assertTrue($seat['runes'][0]['exhausted'], '415.1.a — l’état est celui de l’instance');
        self::assertNotEmpty($seat['runes'][0]['domains'], 'le domaine, sur quoi le tri s’appuie');

        self::assertCount(1, $seat['permanents'], 'le reste de la Base');
        self::assertSame($other->getOriginId(), $seat['permanents'][0]['cardId']);
    }

    /**
     * **Un Seal sur le plateau offre sa capacité, et il n'est pas une rune.**
     *
     * C'est le test qui prouve que la 429.2 n'a pas été écrite pour les runes : `Seal of Discord`
     * est un **Gear**, il se range donc dans `permanents`, et il figure quand même dans `adds`
     * avec ce que son texte donne — 1 Power Chaos, lu dans le CardAst.
     *
     * **Rien ne peut encore poser un Seal sur un plateau en cours de partie** : jouer une carte
     * suppose un coût (444), une pile (325) et un exécuteur d'effets. Ce test est donc le seul
     * endroit où la capacité s'exerce aujourd'hui, et c'est exactement pour ça qu'il existe.
     */
    public function test_a_gear_offers_its_add_ability_without_being_a_rune(): void
    {
        $seal = $this->cardWithAPrintedAdd();

        $board = Boardgame::newDuel('m-seal', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->base->add($this->instance($seal->getOriginId(), 's1'));

        $seat = $this->project($board)['seats'][0];

        self::assertSame([], $seat['runes'], 'un Gear n’est pas une rune');
        self::assertCount(1, $seat['permanents']);
        self::assertSame(
            ['resource' => 'power', 'domain' => 'chaos', 'amount' => 1],
            $seat['permanents'][0]['adds'],
            'ce que son texte donne, lu dans le CardAst',
        );
    }

    /**
     * Une carte que le corpus ne connaît pas n'est pas une rune : elle n'a aucune
     * classification, et la ranger dans les runes serait deviner. C'est le pendant du choix de
     * `RiftboundHandView`, qui décrit une carte inconnue plutôt que de refuser — l'écran reste
     * jouable, et la carte se voit là où elle est.
     */
    public function test_an_unknown_card_is_not_taken_for_a_rune(): void
    {
        $board = Boardgame::newDuel('m-unknown', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->base->add($this->instance('pas-dans-le-corpus', 'x1'));

        $seat = $this->project($board)['seats'][0];

        self::assertSame([], $seat['runes']);
        self::assertCount(1, $seat['permanents']);
    }

    /**
     * Rule 416 — un compte par domaine, et les domaines sont ceux du Champion Legend.
     *
     * C'est la moitié du test qui compte : la projection ne lit PAS le Rune Deck pour savoir
     * quels domaines montrer (108.5.d, son contenu est secret), elle lit la légende, qui est
     * sur le plateau face visible et dont 103.1.b.2 fait l'identité de domaine du deck.
     */
    public function test_the_recycled_tally_follows_the_legend_domains(): void
    {
        $legend = $this->twoDomainLegend();

        $board = Boardgame::newDuel('m-tally', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->legendZone->add($this->instance($legend->getOriginId(), 'l1'));

        $domains = array_column($this->project($board)['seats'][0]['recycledRunes'], 'domain');
        self::assertCount(2, $domains, '103.1.b.2 — les deux domaines de la légende');
        self::assertSame([0, 0], array_column($this->project($board)['seats'][0]['recycledRunes'], 'count'));

        $board->recordRecycledRunes(0, $domains[1], 3);

        self::assertSame(
            [['domain' => $domains[0], 'count' => 0], ['domain' => $domains[1], 'count' => 3]],
            $this->project($board)['seats'][0]['recycledRunes'],
            'le compte va au domaine recyclé, et l’autre colonne reste à zéro',
        );
    }

    /**
     * Un domaine compté hors de l'identité se voit quand même. Il ne devrait pas exister
     * (103.3.a.1), et c'est exactement pour ça qu'il ne doit pas être caché.
     */
    public function test_a_domain_outside_the_identity_is_still_shown(): void
    {
        $board = Boardgame::newDuel('m-outside', 'Alice', 'Bo', rngSeed: 7);
        $board->recordRecycledRunes(0, 'colorless');

        self::assertSame(
            [['domain' => 'colorless', 'count' => 1]],
            $this->project($board)['seats'][0]['recycledRunes'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function project(Boardgame $board): array
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $snapshot = (new GameSnapshot())->setSequence(0)->setState($state);

        return $projection->project(new GameSession(), $snapshot, 0);
    }

    private function instance(?string $cardId, string $suffix, bool $exhausted = false): CardInstance
    {
        return new CardInstance(
            'p0:'.$suffix,
            (string) $cardId,
            0,
            0,
            ZoneId::Base,
            $exhausted,
        );
    }

    /**
     * Une vraie rune du corpus, et une carte qui n'en est pas une.
     *
     * Les deux sont lues en base plutôt qu'écrites ici : c'est la classification du corpus qui
     * fait foi, et une carte inventée ne prouverait que ce que le test a inventé.
     *
     * @return array{CardRiftbound, CardRiftbound}
     */
    private function twoCards(): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        // `unit` plutôt que « n'importe quoi qui ne soit pas une rune » : une unité EST un
        // permanent (107.1.c), donc le test compare deux cartes réelles et nommées, pas une
        // carte et son complément.
        $rune = $this->oneCard($entityManager, 'rune');
        $other = $this->oneCard($entityManager, 'unit');

        if ($rune === null || $other === null) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }

        return [$rune, $other];
    }

    /**
     * Une légende à DEUX domaines, comme le corpus en compte : c'est la forme que le compteur
     * existe pour servir, et une légende mono-domaine ne prouverait qu'une colonne.
     */
    private function twoDomainLegend(): CardRiftbound
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        // L'identifiant seul, pas l'entité : Postgres impose que tout ce qui est projeté figure
        // dans le `GROUP BY`, ce qu'un `select('c')` ne peut pas satisfaire.
        $found = $entityManager->createQueryBuilder()
            ->select('c.originId')->from(CardRiftbound::class, 'c')
            ->innerJoin('c.classifications', 't')
            ->innerJoin('c.domains', 'd')
            ->where('t.originId = :type')
            ->setParameter('type', 'legend')
            ->groupBy('c.originId')->having('COUNT(d.id) = 2')
            ->orderBy('c.originId', 'ASC')->setMaxResults(1)
            ->getQuery()->getScalarResult();

        if ($found === []) {
            self::markTestSkipped('Aucune légende à deux domaines en base — `make db-test` d’abord.');
        }

        $legend = $entityManager->getRepository(CardRiftbound::class)
            ->findOneBy(['originId' => $found[0]['originId']]);
        \assert($legend instanceof CardRiftbound);

        return $legend;
    }

    /**
     * `Seal of Discord` — nommée plutôt que cherchée par sa forme.
     *
     * Une requête « une carte dont l'artefact porte une capacité `[Add]` » supposerait de lire
     * 1 180 fichiers pour trouver un exemple, et le test ne dirait plus quelle carte il décrit.
     * L'identifiant est stable : c'est celui du corpus.
     */
    private function cardWithAPrintedAdd(): CardRiftbound
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $seal = $entityManager->getRepository(CardRiftbound::class)
            ->findOneBy(['originId' => 'ogn-204-298']);

        if (!$seal instanceof CardRiftbound) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }

        $dir = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';
        if (!is_file($dir . '/ogn-204-298.json')) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }

        return $seal;
    }

    private function oneCard(EntityManagerInterface $entityManager, string $type): ?CardRiftbound
    {
        $cards = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->innerJoin('c.classifications', 't')
            ->where('t.originId = :type')
            ->setParameter('type', $type)
            ->orderBy('c.originId', 'ASC')->setMaxResults(1)
            ->getQuery()->getResult();

        return $cards[0] ?? null;
    }
}
