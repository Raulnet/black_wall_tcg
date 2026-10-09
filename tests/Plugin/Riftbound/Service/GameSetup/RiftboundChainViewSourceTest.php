<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundCardLocator;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChainView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`items[].source` — la carte qui PORTE une capacité posée sur la Chain** (décision Raulnet,
 * 2026-08-25).
 *
 * Un item de sorte `ability` porte `card: null` — aucune carte ne quitte sa zone pour lui (401) —,
 * donc la surimpression de §12.13 n'avait rien à mettre dans son `.rb-chain__name` et y écrivait la
 * **sorte** : « capacité » là où le design écrit un nom. C'était la quatrième remontée de la
 * tranche 8, et il lui manquait un champ à lire, pas une ligne de JS.
 *
 * Ce fichier tient les cinq propriétés du champ, une par méthode :
 *
 *  - `null` sur un item-carte, **clef présente** — `card` la décrit déjà, et deux champs pour une
 *    même carte seraient deux vérités à tenir d'accord ;
 *  - la **forme** est celle de la 7a, aux quatre mêmes clefs que
 *    `RiftboundTargetActions::candidatesOf()` — une seule façon de dire « une carte décrite avec sa
 *    localisation » ;
 *  - la **localisation** couvre les quatre zones d'où une capacité de ce moteur peut partir : la
 *    Legend Zone (`Lady of Luminosity`), un Battlefield (`Grove of the God-Willow`), le Board, et le
 *    Trash après un Deathknell (`Watchful Sentry`, 808.1.d.3) ;
 *  - **rien ne fuit** : la recherche ne visite que des zones publiques, donc une source posée dans
 *    une main n'est pas décrite du tout ;
 *  - une source **introuvable** est un aveu à trois `null`, jamais une clef manquante.
 *
 * **Les cartes sont celles du corpus**, comme dans `GameSessionTriggerTest` : ce qui est éprouvé
 * ici est qu'une vraie carte est retrouvée et nommée, pas qu'un tableau se recopie. Le fichier a
 * donc besoin de la base de test (`make db-test`) et ne tourne pas sur l'hôte.
 */
final class RiftboundChainViewSourceTest extends KernelTestCase
{
    /** `Lady of Luminosity - Starter` — une Legend, donc en Legend Zone (107.4). */
    private const LADY = 'ogs-021-024';

    /** `Grove of the God-Willow` — un battlefield qui écoute (« When you hold here, draw 1 »). */
    private const GROVE = 'ogn-280-298';

    /** `Watchful Sentry` — « [Deathknell] — Draw 1 » : sa capacité part d'une carte déjà au Trash. */
    private const SENTRY = 'ogn-096-298';

    /** `Cloud Drake` — « When you play me, draw 1 » (383.4.a), donc une unité sur le Board. */
    private const DRAKE = 'ven-048-166';

    /**
     * Un item qui EST une carte ne porte aucune source — et la clef est là quand même.
     *
     * Même contrat que `suspended` : ici « il n'a pas de source » et « la question ne se pose pas »
     * sont la même chose, donc deux formes et non trois.
     */
    public function test_a_card_item_carries_a_present_null(): void
    {
        $board = Boardgame::newDuel('m-card-item', 'Alice', 'Bo', rngSeed: 7);
        $instance = new CardInstance('p0:spell:0', self::DRAKE, 0, 0, ZoneId::Chain);
        $board->chain()->zone->add($instance);
        $board->pushChainItem(new ChainItem($instance->instanceId, 0, ChainItemKind::Spell));

        $item = $this->view($board)['items'][0];

        self::assertArrayHasKey('source', $item, 'la clef est TOUJOURS présente');
        self::assertNull($item['source'], '`card` décrit déjà cette carte : deux champs seraient deux vérités');
        self::assertNotNull($item['card'], 'et c’est bien `card` qui la porte');
    }

    /**
     * La forme servie — les quatre clefs de la 7a, et **aucune cinquième**.
     *
     * `location` en fait partie parce qu'une source est *quelque part* (107.4 ici), là où un
     * item-carte est sur la Chain par définition (354). Aucun `id` : le navigateur ne compose aucun
     * geste depuis une source, il n'y a rien à envoyer.
     */
    public function test_the_served_shape_is_exactly_the_one_the_355_8_already_serves(): void
    {
        $board = $this->boardWithLadyAbility();

        $source = $this->view($board)['items'][0]['source'];

        self::assertSame(
            ['instanceId', 'cardId', 'name', 'location'],
            array_keys($source),
            'la forme de `RiftboundTargetActions::candidatesOf()`, mot pour mot',
        );
        self::assertArrayNotHasKey('id', $source, 'rien à composer depuis une source');
        self::assertSame('p0:legend:0', $source['instanceId']);
        self::assertSame(self::LADY, $source['cardId']);
        self::assertSame('Lady of Luminosity - Starter', $source['name'], 'le corpus a répondu');
    }

    /**
     * **Une seule façon de décrire « une carte avec sa localisation »**, et le test la tient dans
     * les deux sens plutôt que de la répéter en prose.
     *
     * Les deux producteurs ne posent pas la même question — la 355.8 énumère ce qu'une contrainte
     * admet, le locator retrouve une instance par son identifiant — mais ils rendent le même objet,
     * et un écran qui lirait deux formes devrait savoir laquelle il tient.
     */
    public function test_a_source_and_a_target_candidate_share_one_shape(): void
    {
        $board = $this->boardWithLadyAbility();

        $actions = static::getContainer()->get(RiftboundTargetActions::class);
        \assert($actions instanceof RiftboundTargetActions);

        $candidate = $actions->candidatesOf($actions->forCandidates(0, [[
            'instanceId' => 'p0:legend:0',
            'cardId' => self::LADY,
            'name' => 'Lady of Luminosity - Starter',
            'location' => RiftboundCardLocator::at(ZoneId::LegendZone, 0),
        ]]))[0];

        self::assertSame(
            array_keys($candidate),
            array_keys($this->view($board)['items'][0]['source']),
            'deux formes pour une même question obligeraient un écran à savoir laquelle il lit',
        );
    }

    /**
     * Les quatre zones d'où une capacité de ce moteur part réellement, et la grammaire
     * `{zone}:{index}` qui les nomme.
     *
     * La Chain est **sans index** — la 330.1 n'en fait exister qu'une —, les autres portent le siège
     * ou le rang du Battlefield. `battlefield` et `battlefield_zone` ne sont pas un doublon : une
     * unité *à* un lieu et le carton du lieu sont deux objets à la même position.
     */
    #[DataProvider('provideSources')]
    public function test_a_source_says_where_it_is(
        string $cardId,
        string $zoneOf,
        int $index,
        string $expected,
    ): void {
        $board = Boardgame::newDuel('m-where', 'Alice', 'Bo', rngSeed: 7);
        $instance = new CardInstance('p0:source:0', $cardId, 0, 0, ZoneId::Base);
        $this->place($board, $instance, $zoneOf, $index);
        $board->pushChainItem($this->ability($instance->instanceId, 0));

        $source = $this->view($board)['items'][0]['source'];

        self::assertSame($expected, $source['location']);
        self::assertSame($cardId, $source['cardId']);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: int, 3: string}>
     */
    public static function provideSources(): iterable
    {
        // 107.4 — une Legend est sur le Board, et c'est de là que `Lady of Luminosity` écoute.
        yield 'legend zone' => [self::LADY, 'legend', 0, 'legend_zone:0'];
        // 107.1.c — une unité à sa Base, l'autre Location de la 141.1.a.1.
        yield 'base' => [self::DRAKE, 'base', 1, 'base:1'];
        // 141.1.a.1 — la même unité, à un Battlefield.
        yield 'at a battlefield' => [self::DRAKE, 'battlefield', 1, 'battlefield:1'];
        // 107.2 — le carton du Battlefield lui-même, qui porte ses propres capacités.
        yield 'the battlefield card itself' => [self::GROVE, 'battlefield_card', 0, 'battlefield_zone:0'];
        // 108.2.d / 808.1.d.3 — le Deathknell part d'une carte déjà morte, voir `#look-back`.
        yield 'trash, after a deathknell' => [self::SENTRY, 'trash', 0, 'trash:0'];
        // 108.1 / 328 — la carte qu'on est en train de jouer, pendant que sa Play Effect résout.
        yield 'still on the chain' => [self::DRAKE, 'chain', 0, 'chain'];
    }

    /**
     * **Rien ne fuit, et sans garde écrite** : la recherche ne visite que des zones publiques
     * (`ZoneId::isPubliclyVisible()`, la 128 relue par zone), donc une source posée dans une main
     * (108.7) n'est pas décrite — pas même son `cardId`.
     *
     * Le montage est artificiel et c'est le point : aucune capacité de ce moteur ne part d'une main.
     * Ce que le test éprouve est que la **structure** l'interdit, plutôt qu'un `if` qu'on pourrait
     * retirer.
     */
    public function test_the_search_never_names_a_card_held_in_a_hand(): void
    {
        $board = Boardgame::newDuel('m-hidden', 'Alice', 'Bo', rngSeed: 7);
        $instance = new CardInstance('p0:hand:0', self::DRAKE, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($instance);
        $board->pushChainItem($this->ability($instance->instanceId, 0));

        $source = $this->view($board)['items'][0]['source'];

        self::assertNull($source['cardId'], '108.7 — une main n’est jamais visitée');
        self::assertNull($source['name']);
        self::assertNull($source['location']);
    }

    /**
     * Une source introuvable est un **aveu à trois `null`**, jamais une clef manquante.
     *
     * `instanceId` reste servi : c'est ce que l'item porte, et le taire ferait disparaître la ligne
     * d'un écran au lieu de dire qu'on ne sait pas.
     */
    public function test_an_unfindable_source_is_an_admission_and_keeps_its_instance(): void
    {
        $board = Boardgame::newDuel('m-lost', 'Alice', 'Bo', rngSeed: 7);
        $board->pushChainItem($this->ability('p0:nowhere:0', 1));

        $source = $this->view($board)['items'][0]['source'];

        self::assertSame(
            ['instanceId' => 'p0:nowhere:0', 'cardId' => null, 'name' => null, 'location' => null],
            $source,
        );
    }

    private function boardWithLadyAbility(): Boardgame
    {
        $board = Boardgame::newDuel('m-lady', 'Alice', 'Bo', rngSeed: 7);
        $instance = new CardInstance('p0:legend:0', self::LADY, 0, 0, ZoneId::LegendZone);
        $board->player(0)->legendZone->add($instance);
        $board->pushChainItem($this->ability($instance->instanceId, 0));

        return $board;
    }

    private function place(Boardgame $board, CardInstance $instance, string $zoneOf, int $index): void
    {
        switch ($zoneOf) {
            case 'legend':
                $board->player($index)->legendZone->add($instance);

                return;
            case 'base':
                $board->player($index)->base->add($instance);

                return;
            case 'trash':
                $board->player($index)->trash->add($instance);

                return;
            case 'chain':
                $board->chain()->zone->add($instance);

                return;
            case 'battlefield':
                $board->setBattlefields($this->battlefields());
                $board->battlefieldAt($index)->units->add($instance);

                return;
            default:
                $board->setBattlefields([new Battlefield($instance), $this->battlefields()[1]]);
        }
    }

    /** @return list<Battlefield> */
    private function battlefields(): array
    {
        return [
            new Battlefield(new CardInstance('bf:0', self::GROVE, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::GROVE, 1, 1, ZoneId::BattlefieldZone)),
        ];
    }

    /** 383.3 — une capacité déclenchée : `sourceAbilityIndex` dit LAQUELLE, `kind` dit que c'en est une. */
    private function ability(string $instanceId, int $controller): ChainItem
    {
        return new ChainItem($instanceId, $controller, ChainItemKind::Ability, sourceAbilityIndex: 0);
    }

    /** @return array{closed: bool, passes: int, items: list<array<string, mixed>>} */
    /**
     * <a id="pas-de-gestes-sur-une-source"></a>
     * **La forme tient jusque dans la PROJECTION, `gestures` compris** (task-32).
     *
     * Les deux tests ci-dessus interrogent `RiftboundChainView` directement, donc ils ne voient pas
     * ce que la projection ajoute après elle. C'est exactement le trou par lequel la task-32 a
     * failli passer : sa passe unique pose `gestures` sur **toute carte décrite qui porte une
     * instance**, et une `source` en porte une — le champ y serait donc arrivé, faisant cinq clefs
     * ici contre quatre pour une candidate de la 355.8, sans qu'aucun des deux tests ne rougisse.
     *
     * La raison de l'exclusion est celle qui a déjà retiré l'`id` : **on ne compose aucun geste
     * depuis une source**, il n'y a rien à envoyer. La carte qui porte la capacité est décrite
     * ailleurs dans le même payload — `seats[i].legend` pour un Champion Legend — et c'est là que
     * ses gestes vivent, une seule fois.
     */
    public function test_the_projection_adds_no_gestures_to_a_source(): void
    {
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        $board = $this->boardWithLadyAbility();

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $snapshot = (new GameSnapshot())->setSequence(0)->setState($state);

        $served = $projection->project(new GameSession(), $snapshot, 0)['chain']['items'][0];

        self::assertSame(
            ['instanceId', 'cardId', 'name', 'location'],
            array_keys($served['source']),
            'quatre clefs jusque dans la réponse HTTP, et « gestures » n’en est pas une',
        );

        // L'item, lui, en porte bien un : c'est une surface de carte, et la reprise (445.2.a) s'y
        // offre quand la règle le permet.
        self::assertArrayHasKey('gestures', $served);
    }

    /**
     * @return array<string, mixed>
     */
    private function view(Boardgame $board): array
    {
        $view = static::getContainer()->get(RiftboundChainView::class);
        \assert($view instanceof RiftboundChainView);

        return $view->of($board);
    }
}
