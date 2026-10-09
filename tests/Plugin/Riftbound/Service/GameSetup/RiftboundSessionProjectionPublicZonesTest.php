<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Ce que la projection sert **parce qu'un écran l'affiche enfin** — la task-11.
 *
 * Trois champs, et le premier est le seul qui touche au masquage : le **contenu du Trash**. La
 * task-04 l'avait volontairement rétréci à un compte, en écrivant pourquoi — « le contenu arrivera
 * avec l'écran qui l'affiche ; servir une liste que personne ne rend serait un champ dont rien ne
 * vérifierait la forme ». Ce test est ce qui la vérifie.
 *
 * **Le point qui compte est qu'il sorte pour les DEUX sièges.** 108.2.d fait du Trash de l'information
 * publique : le masquer pour le siège d'en face ne serait pas de la prudence, ce serait une règle
 * inventée. Un test qui n'aurait regardé que le siège du lecteur aurait laissé passer exactement
 * l'erreur qu'on craint ici, puisque `hand` — juste à côté dans la même méthode — est masquée, elle.
 *
 * **Le troisième est le Chosen Champion** (sous-tranche 5.1.4, 2026-08-19), et il est arrivé pour la
 * même raison que le Trash : la 420.1.a en fait une zone d'origine du Process of Play, donc un écran
 * l'affiche enfin comme une carte. Il obéit à la même 108.3.e — public, pour les deux sièges — avec
 * une nuance que le Trash n'a pas : `unplayable` n'a de sens que pour le siège qui regarde.
 *
 * Aucune entité n'est persistée : `project()` lit une session et un instantané, il n'écrit rien.
 */
final class RiftboundSessionProjectionPublicZonesTest extends KernelTestCase
{
    /** 829 — `Dredge Up`, un `[Flow]` que le moteur sait jouer et payer avec des runes Mind. */
    private const A_FLOW_SPELL = 'ven-049-166';

    /** La même zone, sans `[Flow]` : la 420.1.a ne l'ouvre pas, donc aucun geste. */
    private const A_PLAIN_CARD = 'ogn-083-298';

    private const MIND_RUNE = 'ogn-089-298';

    /**
     * 108.2.d — le Trash est public, donc il sort en entier, pour les deux sièges.
     */
    public function test_the_trash_is_served_in_full_for_both_seats(): void
    {
        $card = $this->aCard();

        $board = Boardgame::newDuel('m-trash', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->trash->add($this->instance($card->getOriginId(), 't1'));
        $board->player(1)->trash->add($this->instance($card->getOriginId(), 't2', owner: 1));
        $board->player(1)->trash->add($this->instance($card->getOriginId(), 't3', owner: 1));

        $seats = $this->project($board)['seats'];

        self::assertCount(1, $seats[0]['trash'], 'le sien');
        self::assertCount(2, $seats[1]['trash'], '108.2.d — et celui d’en face, qui est public');

        self::assertSame($card->getOriginId(), $seats[1]['trash'][0]['cardId']);
        self::assertSame(
            $card->getName(),
            $seats[1]['trash'][0]['name'],
            'décrit par le serveur : un nom de carte n’est pas quelque chose que le navigateur assemble',
        );
    }

    /**
     * **829.1.b — une carte du Trash porte un `gestures` NON VIDE quand un `[Flow]` l'autorise.**
     *
     * <a id="le-producteur-de-la-remontee"></a>
     * C'est le producteur que `src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash` attendait pour sa
     * troisième ligne : « *jouer une carte DEPUIS le Trash* » demandait « *une zone d'origine de
     * plus dans `PlayCard::begin()`, et l'offre qui l'énumère — donc `gestures` sur les cartes du
     * Trash* ». Les trois existent depuis la task-65, et **zéro ligne de projection** a été écrite
     * pour ça : `pose()` pose déjà `gestures` sur tout nœud à `instanceId`, donc l'offre a suffi.
     *
     * Deux assertions, et la seconde est la moitié qui pourrait se perdre : la carte SANS Flow du
     * même Trash garde un `gestures` **vide**, ce qui est une réponse (« rien à faire de
     * celle-ci ») et non une absence.
     */
    public function test_a_flow_card_in_the_trash_carries_a_play_gesture(): void
    {
        $board = Boardgame::newDuel('m-flow', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $board->player(0)->trash->add($this->instance(self::A_FLOW_SPELL, 'flow'));
        $board->player(0)->trash->add($this->instance(self::A_PLAIN_CARD, 'plain'));

        for ($i = 0; $i < 4; $i++) {
            $board->player(0)->base->add($this->instance(self::MIND_RUNE, 'rune:'.$i, zone: ZoneId::Base));
        }

        $trash = $this->project($board)['seats'][0]['trash'];
        $gestures = [];

        foreach ($trash as $card) {
            $gestures[(string) $card['cardId']] = $card['gestures'];
        }

        self::assertNotSame([], $gestures[self::A_FLOW_SPELL] ?? [], '829.1.b — le geste est servi');
        self::assertSame(
            'play',
            $gestures[self::A_FLOW_SPELL][0]['kind'] ?? null,
            '353 — le MÊME geste que depuis la main : c’est l’origine qui change',
        );
        self::assertSame([], $gestures[self::A_PLAIN_CARD] ?? null, 'et « rien » est une réponse');
    }

    /**
     * `trashCount` reste, à côté du contenu.
     *
     * Ce n'est pas une redondance : la case du plateau affiche un compte sans jamais ouvrir la
     * liste, et le jour où le contenu serait paginé, le compte resterait la seule réponse exacte à
     * « combien ». Les deux doivent s'accorder, et rien d'autre ne le dirait.
     */
    public function test_the_count_and_the_content_agree(): void
    {
        $card = $this->aCard();

        $board = Boardgame::newDuel('m-count', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->trash->add($this->instance($card->getOriginId(), 't1'));
        $board->player(0)->trash->add($this->instance($card->getOriginId(), 't2'));

        $seat = $this->project($board)['seats'][0];

        self::assertSame(2, $seat['trashCount']);
        self::assertCount($seat['trashCount'], $seat['trash']);
    }

    /**
     * Un Trash vide est une liste vide, jamais `null`.
     *
     * Même distinction que le Rune Pool qui « affiche 0, jamais — » (§12.9) : `null` dirait
     * « inconnu » là où la réponse est connue et vaut « rien ».
     */
    public function test_an_empty_trash_is_an_empty_list(): void
    {
        $board = Boardgame::newDuel('m-empty', 'Alice', 'Bo', rngSeed: 7);

        self::assertSame([], $this->project($board)['seats'][0]['trash']);
        self::assertSame(0, $this->project($board)['seats'][0]['trashCount']);
    }

    /**
     * **108.3.e — le Chosen Champion est une carte DÉCRITE, et pour les deux sièges.**
     *
     * ```
     * 108.3.e. Cards in a player's Champion Zone are Public Information.
     * ```
     *
     * Il servait un identifiant de corpus nu, ce qui suffisait tant que personne ne pouvait le
     * jouer ; la 420.1.a en fait une seconde zone d'origine (sous-tranche 5.1.4), donc l'écran a
     * besoin de l'**instance** que l'action nommera, du nom et de l'illustration — comme pour
     * n'importe quelle carte jouable.
     *
     * **`legend` a suivi le 2026-08-25 (task-32), et deux ans de raison séparent les deux
     * mouvements** : le champion a été décrit parce qu'on le *joue* (420.1.a), la Legend l'est
     * parce qu'on l'*active* (107.4, 380). Voir `#legend-decrite` plus bas — l'assertion qui disait
     * le contraire est gardée, démentie et datée, plutôt que remplacée en silence.
     */
    public function test_the_chosen_champion_is_a_described_card_for_both_seats(): void
    {
        $card = $this->aCard();

        $board = Boardgame::newDuel('m-champion', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->championZone->add(
            $this->instance($card->getOriginId(), 'champ-0', zone: ZoneId::ChampionZone),
        );
        $board->player(1)->championZone->add(
            $this->instance($card->getOriginId(), 'champ-1', owner: 1, zone: ZoneId::ChampionZone),
        );
        $board->player(1)->legendZone->add(
            $this->instance($card->getOriginId(), 'legend-1', owner: 1, zone: ZoneId::LegendZone),
        );

        $seats = $this->project($board)['seats'];

        self::assertIsArray($seats[0]['champion']);
        self::assertSame('p0:champ-0', $seats[0]['champion']['instanceId']);
        self::assertSame($card->getOriginId(), $seats[0]['champion']['cardId']);
        self::assertSame($card->getName(), $seats[0]['champion']['name'], 'décrit par le serveur');

        self::assertIsArray($seats[1]['champion'], '108.3.e — celui d’en face aussi, il est public');
        self::assertSame('p1:champ-1', $seats[1]['champion']['instanceId']);

        // <a id="legend-decrite"></a>
        // **107.4 — la Legend est DÉCRITE depuis la task-32, et cette assertion disait le
        // contraire jusqu'au 2026-08-25.** Elle affirmait « un identifiant de corpus : elle ne se
        // joue pas », en citant la 108.3.d. La règle citée n'a pas bougé et reste vraie de
        // *jouer* — ce qui a bougé est que *jouer* a cessé d'être la seule chose qu'on fasse d'une
        // carte : la 107.4 met la Legend Zone sur le Board, la 107.4.c en fait un Game Object, et
        // la 380 y vise ses capacités activées depuis la task-29.
        //
        // C'est une **affirmation de vacuité qui a expiré**, exactement le genre que
        // `EventProducer` `#vacuite` demande de re-mesurer à chaque chantier : « elle ne se joue
        // pas » restait vrai pendant que « on ne peut rien en faire » devenait faux.
        self::assertIsArray($seats[1]['legend'], '107.4 — décrite, comme le champion');
        self::assertSame('p1:legend-1', $seats[1]['legend']['instanceId']);
        self::assertSame(
            $card->getOriginId(),
            $seats[1]['legend']['cardId'],
            'l’identifiant de corpus est toujours là, il n’est simplement plus seul',
        );
        self::assertSame($card->getName(), $seats[1]['legend']['name'], 'décrite par le serveur');
    }

    /**
     * **`unplayable` est posé pour le spectateur et sa clef est ABSENTE pour l'autre.**
     *
     * Trois formes et trois sens : clef absente = « pas ta question », `null` = « le moteur
     * l'offre », objet = « refusé, et voici pourquoi ». Servir `unplayable: null` sur le champion
     * d'en face **affirmerait** qu'on peut le jouer, alors que les verdicts n'ont été calculés que
     * pour le siège qui regarde.
     */
    public function test_only_the_watching_seat_learns_whether_its_champion_is_playable(): void
    {
        $card = $this->aCard();

        $board = Boardgame::newDuel('m-champion-why', 'Alice', 'Bo', rngSeed: 7);
        $board->player(0)->championZone->add(
            $this->instance($card->getOriginId(), 'champ-0', zone: ZoneId::ChampionZone),
        );
        $board->player(1)->championZone->add(
            $this->instance($card->getOriginId(), 'champ-1', owner: 1, zone: ZoneId::ChampionZone),
        );

        $seats = $this->project($board)['seats'];

        self::assertArrayHasKey('unplayable', $seats[0]['champion'], 'le sien porte la réponse');
        self::assertArrayNotHasKey(
            'unplayable',
            $seats[1]['champion'],
            'celui d’en face n’en porte AUCUNE — la question n’a pas été posée',
        );
    }

    /** Une Champion Zone vide rend `null`, jamais un objet à moitié rempli. */
    public function test_an_empty_champion_zone_is_null(): void
    {
        $board = Boardgame::newDuel('m-no-champion', 'Alice', 'Bo', rngSeed: 7);

        self::assertNull($this->project($board)['seats'][0]['champion']);
        self::assertNull($this->project($board)['seats'][1]['champion']);
    }

    /**
     * 194.3 — le seuil de victoire, servi par la projection.
     *
     * L'écran en tire la longueur de la piste de score. Il vit aussi dans le snapshot, et c'est
     * exactement la raison de ce champ : ce que la projection sait dire, l'écran ne le lit plus
     * dans `state` (`.agent/roadmap.md`, « le masquage s'arrête à projection »). 194.3.a le rend
     * altérable, donc la valeur est **lue** et jamais écrite en dur côté navigateur.
     */
    public function test_the_victory_score_is_served(): void
    {
        $board = Boardgame::newDuel('m-victory', 'Alice', 'Bo', rngSeed: 7);

        self::assertSame(
            $board->victoryScore,
            $this->project($board)['victoryScore'],
            'la valeur du plateau, pas une constante recopiée',
        );
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * <a id="gestures-toujours-servi"></a>
     * **`gestures` est TOUJOURS servi sur une carte décrite, `[]` compris** (task-32, ⚖️ n°2).
     *
     * C'est ce qui le distingue d'`unplayable`, deux lignes plus haut dans le même payload, et la
     * nuance décide de ce qu'un écran a le droit d'en conclure :
     *
     * | Champ | Absent veut dire | `null` / `[]` veut dire |
     * |---|---|---|
     * | `unplayable` | « pas ta question » — le verdict n'est calculé que pour le spectateur | le moteur l'offre |
     * | `gestures` | *n'arrive jamais* | « tu ne peux rien faire de cette carte » |
     *
     * Un `gestures` absent se lirait « rien à faire de celle-ci », qui est une **réponse** — et une
     * réponse fausse dès qu'une surface oublie de le poser. Le servir partout est ce qui rend
     * l'oubli impossible plutôt qu'improbable (`RiftboundSessionProjection` `#un-seul-poseur`).
     */
    public function test_gestures_is_served_on_every_described_card_including_the_ones_with_nothing_to_do(): void
    {
        $card = $this->aCard();

        $board = Boardgame::newDuel('m-gestures', 'Alice', 'Bo', rngSeed: 11);
        $board->player(0)->trash->add($this->instance($card->getOriginId(), 'trash-0'));
        $board->player(1)->trash->add($this->instance($card->getOriginId(), 'trash-1', owner: 1));

        $seats = $this->project($board)['seats'];

        // Le Trash est public et sort pour les deux sièges (108.2.d) ; rien ne s'y joue, donc les
        // deux listes sont vides — et elles EXISTENT, ce qui est tout l'objet de ce test.
        self::assertSame([], $seats[0]['trash'][0]['gestures'], 'servie même vide, sur la sienne');
        self::assertSame([], $seats[1]['trash'][0]['gestures'], 'et sur celle d’en face');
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

    private function instance(
        ?string $cardId,
        string $suffix,
        int $owner = 0,
        ZoneId $zone = ZoneId::Trash,
    ): CardInstance {
        return new CardInstance(
            sprintf('p%d:%s', $owner, $suffix),
            (string) $cardId,
            $owner,
            $owner,
            $zone,
        );
    }

    /**
     * Une carte réelle du corpus, lue en base : une carte inventée ne prouverait que ce que le
     * test a inventé, et c'est justement la résolution par le corpus qu'on vérifie ici.
     */
    private function aCard(): CardRiftbound
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $card = $entityManager->getRepository(CardRiftbound::class)
            ->createQueryBuilder('c')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        self::assertInstanceOf(CardRiftbound::class, $card, 'le corpus doit être chargé (make db-test)');

        return $card;
    }
}
