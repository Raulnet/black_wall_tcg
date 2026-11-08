<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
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
 * **`projection.battlefields`, servi depuis la task-23 (tranche 0, ⚖️ n°3)** — le champ que
 * `.agent/moteur.md` réclamait depuis le 2026-08-16, et qui fait tomber la dernière lecture de
 * `state` du plateau.
 *
 * <a id="pourquoi-ici"></a>
 * ## Pourquoi une session réelle et pas un test de service
 *
 * Le contrat qu'on éprouve est celui d'une **réponse HTTP** — quelles clefs un navigateur reçoit,
 * et si les deux sièges reçoivent la même chose. Un test sur `RiftboundBattlefieldView` seule
 * prouverait la forme d'un tableau ; il ne dirait pas que la projection le sert, ni qu'aucune
 * branche par siège ne s'est glissée entre les deux. C'est la stance de
 * `GameSessionTargetTest` `#detail-verrouille`, appliquée à un champ public.
 *
 * <a id="might-couche-zero"></a>
 * ## La Might servie est celle du RÉSOLVEUR, et la tranche 0 la veut ÉGALE à l'imprimée
 *
 * `might` sort de `UnitMight`, donc de `LayersResolver`, qui ne connaît aujourd'hui que la
 * couche 0 (`LayersResolver` `#vide`). Le test compare donc la valeur servie au Might **du
 * corpus**, lu ici en base : c'est la preuve de la couture, et c'est **exactement** l'assertion
 * qui devra changer à la tranche 1 — le jour où un `[Assault 2]` s'applique, une unité désignée
 * Attacker servira 5 là où son carton imprime 3, et cette ligne rougira comme il faut.
 */
final class GameSessionBattlefieldsTest extends WebTestCase
{
    /** `Grove of the God-Willow` — un vrai Battlefield du corpus, donc une carte réellement décrite. */
    private const BATTLEFIELD = 'ogn-280-298';

    /** `Shipyard Skulker` — Might imprimé 3, aucune capacité. La garnison du siège 0. */
    private const HOST_UNIT = 'ogn-175-298';

    /** `Traveling Merchant` — Might imprimé 2. La garnison du siège 1, celle qui conteste. */
    private const GUEST_UNIT = 'ogn-185-298';

    /** Les dégâts marqués sur l'unité du siège 0 (143.1) — non létaux, donc le Cleanup la laisse. */
    private const MARKED_DAMAGE = 1;

    /**
     * `B.F. Sword` — un Equipment du corpus (150.2), Might Bonus **+3** et aucun Effect Text.
     *
     * Choisie pour ce qu'elle N'A pas : son `effectTextAbilities` est vide, donc ce test décrit une
     * attache et rien d'autre — une Equipment à capacité y ferait passer la tranche 3 pour un
     * effet de la tranche 1.
     */
    private const GEAR = 'sfd-161-221';

    /** 137 — le Might Bonus imprimé de la carte ci-dessus, relu en base plutôt que recopié. */
    private const GEAR_BONUS = 3;

    /**
     * `Garen, Commander` — « *Other friendly units have +1 [M] **here*** » (363, 740.1.a, 359.3.f.1).
     *
     * La seule carte que la tranche 2 de la task-43 fasse entrer, et la seule du corpus dont une
     * passive amie soit **appliquée** : une carte inventée aurait éprouvé la forme qu'on croit.
     */
    private const COMMANDER = 'ogs-013-024';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /**
     * <a id="clefs-verrouillees"></a>
     * **Les SIX clefs d'un Battlefield, exactement**, et les quatre d'une unité par-dessus la
     * carte décrite.
     *
     * La sixième est `facedown` (107.3.a, task-134) : une Facedown Zone est associée à **chaque**
     * Battlefield, donc la clef est TOUJOURS présente — `{count: 0}` dit « on a regardé, elle est
     * vide », là qu'une clef absente dirait « pas ta question »
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundBattlefieldView}
     * `#la-facedown-zone`).
     *
     * Un `assertSame` sur la liste des clefs et pas un `assertArrayHasKey` : ce qui protège un
     * contrat de payload est autant ce qu'il ne porte **pas** — c'est la stance de la 7a sur
     * l'absence d'`id`, et celle du `{energy, power}` de la 5.1.3.
     */
    public function test_a_battlefield_is_served_with_exactly_these_keys(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $battlefields = $this->projection($client, $sessionId)['battlefields'];

        self::assertCount(1, $battlefields, 'le montage n’en pose qu’un');
        self::assertSame(
            ['index', 'card', 'controller', 'contestedBy', 'units', 'facedown'],
            array_keys($battlefields[0]),
            'les six clefs du champ, et aucune septième',
        );

        // 107.3.f — la ZONE est publique, donc le compte voyage aux deux sièges ; `card` est
        // ABSENTE tant que rien n'y est caché, et personne ne peut l'être dans ce montage.
        self::assertSame(['count' => 0], $battlefields[0]['facedown']);

        // 190.2.b / 190.3.a.1 — l'état du lieu, et QUI le conteste : la 466.2.c.1 en fait
        // l'Attacker, donc l'index et pas un booléen.
        self::assertSame(0, $battlefields[0]['controller']);
        self::assertSame(1, $battlefields[0]['contestedBy']);
        // Le rang, servi et non compté par l'écran — c'est lui que `PlayLocation` écrit.
        self::assertSame(0, $battlefields[0]['index']);
    }

    /**
     * <a id="la-carte-cachee-est-privee"></a>
     * **107.3.f — « *Facedown Zones are Public Zones, though facedown cards located there are
     * Private* »**, et la phrase se coupe en deux dans le payload (task-134, ⚖️ n°3).
     *
     * Le **compte** voyage aux deux sièges — `count: 1` est un fait qu'un adversaire a le droit de
     * lire, la zone étant publique — et la **carte** n'est posée que pour le siège qui contrôle le
     * lieu (107.3.c le rend seul capable d'y cacher quoi que ce soit). Pour l'autre, la clef `cards`
     * est **ABSENTE** : « pas ta question », et jamais un `null`, qui se lirait « on a regardé, il
     * n'y a rien ».
     *
     * C'est la SEULE branche par siège de tout ce champ (`RiftboundBattlefieldView` `#public`), et
     * c'est la règle qui la porte plutôt qu'une garde — sans elle, un adversaire lirait dans la
     * projection ce que le plateau lui cache.
     */
    public function test_the_facedown_card_is_served_to_the_controller_only(): void
    {
        [$client, $sessionId] = $this->game($this->boardWithAHiddenCard());

        $client->loginUser($this->userAt(0));
        $mine = $this->projection($client, $sessionId)['battlefields'][0]['facedown'];

        self::assertSame(1, $mine['count'], '107.3.f : la ZONE est publique');
        self::assertArrayHasKey('cards', $mine, '107.3.c : je contrôle le lieu');
        self::assertSame(
            [[
                'instanceId' => 'p0:' . self::HOST_UNIT . ':9',
                'cardId' => self::HOST_UNIT,
                'hiddenAtTurn' => 1,
                // `pose()` met `gestures` sur TOUT nœud à `instanceId`, sans qu'une ligne ait été
                // écrite pour celui-ci (`.agent/routing.md`). Il vaut `[]` ici parce que la carte
                // a été cachée CE tour-ci : jouer depuis la face cachée (811.1.b, seconde phrase)
                // n'est offert qu'à un tour ultérieur, et c'est cette clef qui porte alors le `play:`.
                'gestures' => [],
            ]],
            $mine['cards'],
            'une entrée par carte (107.3.b.1) : l’identifiant de corpus, le tour d’arrivée (811.1.b)',
        );

        $client->loginUser($this->userAt(1));
        $theirs = $this->projection($client, $sessionId)['battlefields'][0]['facedown'];

        self::assertSame(1, $theirs['count'], 'le compte voyage quand même');
        self::assertArrayNotHasKey('cards', $theirs, '107.3.f : la carte est PRIVÉE');
        self::assertSame(['count'], array_keys($theirs), 'rien d’autre que le compte ne voyage');
    }

    /**
     * **La carte du lieu est DÉCRITE, et ses `damage` / `might` valent `null`** — la 142.4.b ne
     * parle que des Units, la 143.1 ne marque de dégâts que sur elles.
     *
     * `damage: 0` affirmerait qu'un lieu peut être blessé ; `null` dit que la question ne se pose
     * pas, le sens exact qu'`UnitMight` `#null` donne déjà au sien.
     */
    public function test_the_battlefield_card_is_described_and_carries_two_nulls(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $card = $this->projection($client, $sessionId)['battlefields'][0]['card'];

        self::assertSame(self::BATTLEFIELD, $card['cardId']);
        self::assertSame('Grove of the God-Willow', $card['name'], 'le corpus, pas l’identifiant recopié');
        self::assertArrayHasKey('damage', $card);
        self::assertArrayHasKey('might', $card);
        self::assertNull($card['damage'], '143.1 — un lieu ne porte pas de dégâts marqués');
        self::assertNull($card['might'], '142.4.b — un lieu n’est pas une Unit');
    }

    /**
     * **La garnison des DEUX sièges au même endroit** (141.1.a.1), chacune avec son contrôleur,
     * son épuisement, ses dégâts, sa Might courante et son compteur de Buff.
     *
     * L'ordre du test suit celui de la zone, mais le **côté** d'une unité se lit sur `controller`
     * et jamais sur sa position — c'est ce que `board.js` fait, et une convention de position
     * serait juste jusqu'au premier Combat.
     */
    public function test_each_unit_carries_its_controller_its_damage_and_its_current_might(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];
        self::assertCount(2, $units);

        $byCard = [];
        foreach ($units as $unit) {
            $byCard[(string) $unit['cardId']] = $unit;
        }

        $host = $byCard[self::HOST_UNIT];
        self::assertSame(0, $host['controller']);
        self::assertSame(self::MARKED_DAMAGE, $host['damage'], '143.1 — les dégâts marqués');
        self::assertFalse($host['exhausted'], '416.1.a — l’épuisement vit sur l’instance');
        // 137.3 / 718.4 — l'imprimée PLUS le Might Bonus de son gear : la valeur servie est celle
        // que le Cleanup compare aux dégâts (142.4.b), jamais celle du corpus.
        self::assertSame(
            $this->printedMight(self::HOST_UNIT) + self::GEAR_BONUS,
            $host['might'],
            '137.3 — le bonus de l’attaché est dans la Might servie',
        );
        self::assertFalse($host['buffed'], '427 — aucun compteur sur celle-ci');

        $guest = $byCard[self::GUEST_UNIT];
        self::assertSame(1, $guest['controller'], '141.1.a.1 — les deux joueurs au même lieu');
        self::assertSame(0, $guest['damage'], '0 est un FAIT, jamais une absence de réponse');
        self::assertTrue($guest['exhausted']);
        self::assertTrue($guest['buffed'], '427 / 704 — l’objet posé sur elle');
    }

    /**
     * **442.1.a / 442.2 — le statut Empowered est servi, et ce n'est PAS le compteur de Buff.**
     *
     * <a id="empowered-nest-pas-le-buff"></a>
     * Le montage pose les deux marques sur des unités **différentes** exprès : la 442 rend un
     * objet Empowered sans rien poser dessus, la 427 pose un Game Object (704) qui vaut +1 Might
     * (703). Servir les deux au même endroit rendrait le test vert quelle que soit celle qu'on
     * lit — et un écran qui les confondrait dessinerait un compteur là où il n'y en a pas.
     *
     * **La clef est TOUJOURS présente**, `false` compris : la 442.1.a ne connaît que deux états,
     * donc « il ne l'est pas » et « la question ne se pose pas » sont la même chose.
     */
    public function test_each_unit_carries_its_empowered_status_and_it_is_not_the_buff(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];

        $byCard = [];
        foreach ($units as $unit) {
            $byCard[(string) $unit['cardId']] = $unit;
        }

        self::assertTrue($byCard[self::HOST_UNIT]['empowered'], '442.1.a — le statut posé');
        self::assertFalse($byCard[self::HOST_UNIT]['buffed'], '427 — et aucun compteur');

        self::assertFalse($byCard[self::GUEST_UNIT]['empowered'], 'servie même à `false`');
        self::assertTrue($byCard[self::GUEST_UNIT]['buffed'], '427 / 704 — l’objet posé sur elle');
    }

    /**
     * **424.1.a — le statut Stunned est servi, et la `might` à côté reste ENTIÈRE.**
     *
     * <a id="stunned-nest-pas-un-zero"></a>
     * Les deux moitiés de la règle sont dans le même test, parce que la seconde est le seul piège
     * de ce champ : la 424.1.b retire une contribution à la **somme** de Combat (467.2.a/b), et la
     * 424.1.c garde « *its full might value* » pour mourir. Un écran qui lirait `stunned` comme un
     * « 0 » dessinerait une unité qu'un dégât tue, ce que le règlement interdit — d'où l'assertion
     * sur `might`, servie ici avec son compteur de Buff (703) comme si de rien n'était.
     *
     * **La clef est TOUJOURS présente**, `false` compris : la 424.1.a ne connaît que deux états.
     */
    public function test_each_unit_carries_its_stunned_status_and_its_might_stays_whole(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];

        $byCard = [];
        foreach ($units as $unit) {
            $byCard[(string) $unit['cardId']] = $unit;
        }

        self::assertTrue($byCard[self::GUEST_UNIT]['stunned'], '424.1.a — le statut posé');
        self::assertFalse($byCard[self::HOST_UNIT]['stunned'], 'servie même à `false`');

        $printed = $this->printedMight(self::GUEST_UNIT);
        self::assertNotNull($printed, 'le montage choisit une Unit du corpus');
        self::assertSame($printed + 1, $byCard[self::GUEST_UNIT]['might'], 'rule 424.1.c');
    }

    /**
     * **442.2 — le statut est servi à la BASE aussi**, parce que la règle le borne au *Board* et
     * que la Base en fait partie (107).
     *
     * La 827.1.a met `[Empower]` « *on permanents and legends* », c'est-à-dire là où ils sont le
     * plus souvent posés : le servir au seul Battlefield ferait un écran muet sur le cas le plus
     * fréquent — le défaut exact que `#might-a-la-base` a coûté une fois à la task-30.
     */
    public function test_a_unit_at_its_base_carries_the_empowered_status_too(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $permanents = $this->projection($client, $sessionId)['seats'][0]['permanents'];
        self::assertNotSame([], $permanents, 'le montage pose une unité à la Base');

        foreach ($permanents as $card) {
            self::assertArrayHasKey('empowered', $card, '442.2 — la Base est sur le Board');
            self::assertTrue($card['empowered']);
            // 424.1 — la Base est sur le Board, donc le statut Stunned y est servi aussi
            // (`RiftboundBaseView` `#stunned-a-la-base`). Le montage n'en stunne aucune, et c'est
            // le `false` servi qui compte : la clef est toujours là.
            self::assertArrayHasKey('stunned', $card, '424.1 — « *Units on the Board* »');
            self::assertFalse($card['stunned']);
        }
    }

    /**
     * **703 — un compteur de Buff est DÉJÀ dans la `might` servie, et `buffed` ne la répète pas.**
     *
     * Les deux clefs répondent à deux questions : « combien de Might » (142.4.b, la valeur que le
     * Cleanup compare aux dégâts) et « un objet est-il posé sur elle » (704, ce qu'un `spend_buff`
     * de la 702.2.b et la 705 manipulent). Ce test tient les deux ensemble sur la même unité —
     * l'imprimée **plus un** —, parce que servir l'une sans l'autre laisserait un écran recomposer
     * un total que le résolveur a déjà calculé.
     */
    public function test_a_buffed_unit_is_served_one_might_above_its_printed_value(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];

        $byCard = [];
        foreach ($units as $unit) {
            $byCard[(string) $unit['cardId']] = $unit;
        }

        $printed = $this->printedMight(self::GUEST_UNIT);
        self::assertNotNull($printed, 'le montage choisit une Unit du corpus');
        self::assertSame($printed + 1, $byCard[self::GUEST_UNIT]['might'], 'rule 703');
    }

    /**
     * **435.1.b / 719.3 — un gear attaché n'est pas une TROISIÈME unité, il est NICHÉ.**
     *
     * ```
     * 719.3.   A Top-Most Card and all cards Attached to it are at the same location.
     * 435.1.b. …physically laying the Top-Most card on top of the other or others such that all
     *          Effect Texts and Might Bonuses are showing, but nothing else.
     * ```
     *
     * Le montage pose **trois** cartes dans la zone du Battlefield et la projection en sert
     * **deux** : c'est la 719.3 qui met le gear là et la 435.1.b qui interdit de le dessiner à
     * côté. Sans ce démêlage, l'écran montrerait un gear posé en garnison comme une unité — avec un
     * `might: null` et un `damage: null` qu'aucun composant ne sait rendre.
     *
     * `attachments: []` sur l'unité d'en face est la seconde moitié : la clef est **toujours
     * servie**, donc « rien n'est attaché » se distingue de « la question ne se pose pas » — le
     * même contrat que `chain.items[].suspended`.
     */
    public function test_an_attached_gear_is_nested_rather_than_served_as_a_unit(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];

        self::assertCount(2, $units, '719.3 — trois cartes dans la zone, deux unités servies');

        $byCard = [];
        foreach ($units as $unit) {
            $byCard[(string) $unit['cardId']] = $unit;
        }

        self::assertArrayNotHasKey(self::GEAR, $byCard, '435.1.b — le gear n’est pas une garnison');
        self::assertCount(1, $byCard[self::HOST_UNIT]['attachments']);
        self::assertSame([], $byCard[self::GUEST_UNIT]['attachments'], 'servie même vide');
    }

    /**
     * **137 — un attaché porte son `mightBonus`, et sa `might` à lui vaut `null`.**
     *
     * Les deux clefs ne parlent pas du même objet, et c'est tout ce qu'il faut retenir : `might`
     * est celle de **cette carte-ci** — `null`, puisqu'un Equipment est un Gear (150.4) et que la
     * 718.5 lui laisse ses Types en étant attaché —, `mightBonus` est ce qu'elle **donne** au
     * porteur (137.3). Le second est déjà compté dans la `might` du porteur, donc il est servi pour
     * dire d'où vient l'écart et jamais pour être additionné par l'écran
     * (`RiftboundBattlefieldView` `#pas-de-might`). C'est le précédent de `buffed`, mot pour mot.
     *
     * La clef `might` n'est pas écrasée ici, à la différence de la carte du **lieu**
     * (`#pas-une-unite`) : un lieu ne peut pas avoir de Might, un attaché le pourrait — la 435 ne
     * borne pas ce qu'on attache, et une carte à Might attachée garderait la sienne (718.5.a).
     *
     * **`controller` et `exhausted` sont les siens** (718.5.e, 719.4) : la 718.5.e autorise un
     * attaché dont le contrôleur diffère de celui du porteur, et la 719.4 fait des deux états
     * d'épuisement deux états distincts. Les déduire du porteur serait faux dans le seul cas où la
     * question se pose.
     */
    public function test_an_attached_gear_carries_its_might_bonus_and_no_might(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];

        $host = null;
        foreach ($units as $unit) {
            if ($unit['cardId'] === self::HOST_UNIT) {
                $host = $unit;
            }
        }

        self::assertNotNull($host);
        $gear = $host['attachments'][0];

        self::assertSame(self::GEAR, $gear['cardId'], 'décrit par le même décrivant que le reste');
        self::assertSame(self::GEAR_BONUS, $gear['mightBonus'], '137 — ce qu’il ajoute au porteur');
        self::assertNull($gear['might'], '150.4 — un Gear n’a pas de Might à lui');
        self::assertSame(0, $gear['controller'], '718.5.e — le sien, jamais celui du porteur');
        self::assertFalse($gear['exhausted'], '719.4 — deux états d’épuisement distincts');
    }

    /**
     * **Servi IDENTIQUE aux deux sièges**, et sans une garde à écrire : 107.1.d met les
     * Battlefields sur le Board, zone publique, et la 141.1.a.1 y met les unités des deux joueurs.
     *
     * C'est le contraire du `detail` de la 423.1.a, qui se **tait** devant un siège parce que ses
     * candidates sont une main (108.7). Un test qui compare les deux réponses est ce qui empêche
     * qu'une branche par siège s'y glisse plus tard « par prudence ».
     */
    public function test_the_field_is_public_and_identical_for_both_seats(): void
    {
        [$client, $sessionId] = $this->game();

        $client->loginUser($this->userAt(0));
        $seen = $this->projection($client, $sessionId)['battlefields'];

        $client->loginUser($this->userAt(1));
        $opposite = $this->projection($client, $sessionId)['battlefields'];

        // <a id="gestures-est-la-seule-difference"></a>
        // **La DESCRIPTION reste identique, et `gestures` est la seule clef qui ne le soit pas
        // (task-32).** L'assertion était un `assertSame` sur le champ entier jusqu'au 2026-08-25,
        // et ce qu'elle protégeait est intact : 107.1.d met les Battlefields sur le Board, donc il
        // n'y a **rien à masquer** — carte, contrôleur, `contestedBy`, garnison, Might, dégâts,
        // compteurs et attachés sortent identiques aux deux sièges.
        //
        // `gestures` n'est pas un masquage, c'est **l'autre question** : « que peux-TU faire de
        // cette carte » n'a pas la même réponse des deux côtés d'une zone publique, et c'est la
        // règle qui le veut — la 144 ne laisse bouger que ses propres unités. Le comparer aurait
        // demandé qu'un joueur puisse déplacer celles d'en face.
        //
        // Le test est donc plus PRÉCIS qu'avant plutôt qu'affaibli : il nomme la seule clef
        // dépendante du spectateur, donc une seconde qui apparaîtrait le ferait rougir.
        self::assertSame(
            $this->withoutGestures($seen),
            $this->withoutGestures($opposite),
            '107.1.d — rien à masquer, donc rien à oublier de masquer',
        );

        self::assertNotSame(
            $seen,
            $opposite,
            '144 — `gestures` répond au spectateur, donc il diffère : seul un siège peut bouger ses unités',
        );
    }

    /**
     * **363 — une passive AMIE monte la Might SERVIE, aux deux Locations du Board** (task-43,
     * tranche 2).
     *
     * <a id="la-passive-suit-sans-quon-ecrive-rien"></a>
     * Rien n'a été écrit pour ce champ : les deux vues lisent `UnitMight::of()` — la Battlefield
     * depuis la task-23, la Base depuis `#might-a-la-base` (task-30) —, donc une sixième source du
     * résolveur les traverse sans qu'une ligne de projection bouge. Ce test l'**observe** plutôt
     * que de le promettre, et il le fait aux **deux** endroits parce que la 141.1.a.1 en fait deux
     * Locations et que la Base a déjà servi une Might fausse une fois.
     *
     * **Le commandant lui-même reste à son imprimée** : sa passive dit « *Other* » (355.9), donc un
     * écran qui l'aurait vu monter aurait affiché un bonus que sa carte ne se donne pas.
     */
    public function test_a_friendly_passive_raises_the_served_might_at_both_locations(): void
    {
        [$client, $sessionId] = $this->game($this->boardWithCommander());
        $client->loginUser($this->userAt(0));

        $projection = $this->projection($client, $sessionId);

        $atBattlefield = [];
        foreach ($projection['battlefields'][0]['units'] as $unit) {
            $atBattlefield[(string) $unit['cardId']] = $unit;
        }

        self::assertSame(
            $this->printedMight(self::HOST_UNIT) + 1,
            $atBattlefield[self::HOST_UNIT]['might'],
            'rule 363 — la garnison, `#la-passive-suit-sans-quon-ecrive-rien`',
        );
        self::assertSame(
            $this->printedMight(self::COMMANDER),
            $atBattlefield[self::COMMANDER]['might'],
            'rule 355.9 : « *Other* » — le commandant ne se renforce pas lui-même',
        );

        // 141.1.a.1 — l'autre Location, et la seule que la task-30 a dû corriger.
        $atBase = [];
        foreach ($projection['seats'][0]['permanents'] as $card) {
            $atBase[(string) $card['cardId']] = $card;
        }

        self::assertSame(
            $this->printedMight(self::GUEST_UNIT) + 1,
            $atBase[self::GUEST_UNIT]['might'],
            'rule 363 / `#might-a-la-base` — la Base sert la MÊME réponse',
        );
    }

    /**
     * Le champ privé de sa seule clef dépendante du spectateur — voir
     * `#gestures-est-la-seule-difference`.
     *
     * @param array<int|string, mixed> $battlefields
     *
     * @return array<int|string, mixed>
     */
    private function withoutGestures(array $battlefields): array
    {
        $stripped = [];

        foreach ($battlefields as $key => $value) {
            if ($key === 'gestures') {
                continue;
            }

            /** @var mixed $value */
            $stripped[$key] = is_array($value) ? $this->withoutGestures($value) : $value;
        }

        return $stripped;
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array{projection: array<string, mixed>}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['projection'];
    }

    /**
     * Le Might **imprimé** du corpus, lu en base — l'attendu de `#might-couche-zero`.
     */
    private function printedMight(string $cardId): ?int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $card = $entityManager->getRepository(CardRiftbound::class)->findOneBy(['originId' => $cardId]);
        \assert($card instanceof CardRiftbound);

        return $card->getMight();
    }

    private function userAt(int $position): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $user = $entityManager->find(User::class, $this->userIds[$position]);
        \assert($user instanceof User);

        return $user;
    }

    /**
     * Une partie à Main Phase ouverte, un Battlefield contrôlé par le siège 0 et contesté par le
     * siège 1, avec une unité de chacun — dont une blessée.
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(?Boardgame $board = null): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('bf-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('bf-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
        }

        $board ??= $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position)->setController(SeatController::Human);
            $seat->setUser($this->userAt($position));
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
     * Le même plateau, plus **deux commandants** — un à chaque Location de la 141.1.a.1.
     *
     * Il est monté à part plutôt qu'ajouté au précédent : celui-ci verrouille une garnison de deux
     * unités et des Might imprimées, et une troisième carte y aurait fait rougir quatre tests pour
     * une raison qui n'a rien à voir avec ce qu'ils mesurent.
     *
     * **Les allié·es sont d'un même contrôleur** (740.1.a) et **au même endroit** que leur
     * commandant (359.3.f.1) : la seconde unité est posée à la Base du siège 0, ce qui est le seul
     * montage qui donne au « *here* » d'une Base une unité à renforcer.
     */
    private function boardWithCommander(): Boardgame
    {
        $board = Boardgame::newDuel('m-passive', 'Seat zero', 'Seat one', rngSeed: 4243);

        $battlefield = new Battlefield($this->instance(0, self::BATTLEFIELD, ZoneId::Battlefield));
        $battlefield->setController(0);
        $battlefield->units->add($this->instance(0, self::HOST_UNIT, ZoneId::Battlefield));
        $battlefield->units->add($this->instance(0, self::COMMANDER, ZoneId::Battlefield));

        // 141.1.a.1 — la seconde Location : un commandant et une alliée à la Base du siège 0.
        $board->player(0)->base->add($this->instance(0, self::COMMANDER, ZoneId::Base, copy: 1));
        $board->player(0)->base->add($this->instance(0, self::GUEST_UNIT, ZoneId::Base));

        $board->setBattlefields([$battlefield]);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    /**
     * **107.3 — un lieu que le siège 0 contrôle, avec UNE carte cachée dans sa Facedown Zone.**
     *
     * Monté à la main pour la raison qui monte déjà le gear attaché : la Game Action Hide (422)
     * existe, mais l'atteindre depuis une session HTTP demanderait un `[Hidden]` en main, un Power
     * au pool et un tour joué — trois choses qui n'ont rien à voir avec ce que ce test mesure.
     *
     * `hiddenAtTurn` est posé parce que la relecture **LÈVE** sans lui (schéma 1.50,
     * `CardInstance` `#une-carte-cachee-muette-leve`), et la session passe par un snapshot.
     */
    /**
     * <a id="deux-cartes-cachees"></a>
     * **107.3.b.1 — une zone qui porte DEUX cartes les décrit toutes deux, dans l'ordre de la zone**
     * (task-174). `card` ne décrivait que la première : la seconde, sans instance, n'avait aucun
     * geste servi et restait injouable depuis l'écran alors que le moteur l'offre.
     */
    public function test_every_facedown_card_is_described_in_zone_order(): void
    {
        [$client, $sessionId] = $this->game($this->boardWithAHiddenCard(second: true));

        $client->loginUser($this->userAt(0));
        $mine = $this->projection($client, $sessionId)['battlefields'][0]['facedown'];

        self::assertSame(2, $mine['count']);
        self::assertSame(
            ['p0:' . self::HOST_UNIT . ':9', 'p0:' . self::HOST_UNIT . ':8'],
            array_column($mine['cards'], 'instanceId'),
            'une entrée par carte comptée, jamais un tri',
        );

        $client->loginUser($this->userAt(1));
        self::assertSame(['count' => 2], $this->projection($client, $sessionId)['battlefields'][0]['facedown']);
    }

    private function boardWithAHiddenCard(bool $second = false): Boardgame
    {
        $board = Boardgame::newDuel('m-facedown', 'Seat zero', 'Seat one', rngSeed: 4244);

        $battlefield = new Battlefield($this->instance(0, self::BATTLEFIELD, ZoneId::Battlefield));
        $battlefield->setController(0);

        $hidden = $this->instance(0, self::HOST_UNIT, ZoneId::FacedownZone, copy: 9);
        $hidden->markHiddenAt(1);
        $battlefield->facedownZone->add($hidden);
        if ($second) {
            $other = $this->instance(0, self::HOST_UNIT, ZoneId::FacedownZone, copy: 8);
            $other->markHiddenAt(1);
            $battlefield->facedownZone->add($other);
        }

        $board->setBattlefields([$battlefield]);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-battlefields', 'Seat zero', 'Seat one', rngSeed: 4242);

        $battlefield = new Battlefield($this->instance(0, self::BATTLEFIELD, ZoneId::Battlefield));
        $battlefield->setController(0);

        $host = $this->instance(0, self::HOST_UNIT, ZoneId::Battlefield);
        $host->markDamage(self::MARKED_DAMAGE);
        // 442.1.a — une seule des deux unités porte le statut, et ce n'est PAS celle qui porte le
        // compteur : les deux clefs disent des choses différentes (`#empowered-nest-pas-le-buff`).
        $host->empower();
        $battlefield->units->add($host);

        // 718 / 719.3 — l'Equipment est ATTACHÉ à l'unité du siège 0, donc il est *à* la même
        // Location : il vit dans la même zone qu'elle. C'est ce que la projection doit démêler
        // (`RiftboundBattlefieldView` `#attachments`), et le monter à la main est le seul moyen —
        // le handler `attach` (435) n'arrive qu'à la tranche 2.
        $gear = $this->instance(0, self::GEAR, ZoneId::Battlefield);
        $gear->attachTo($host->instanceId);
        $battlefield->units->add($gear);

        $guest = $this->instance(1, self::GUEST_UNIT, ZoneId::Battlefield);
        $guest->setExhausted(true);
        // 427 / 703 — une seule des deux unités porte un compteur, pour que le test distingue
        // « servi » de « servi à `true` partout ».
        $guest->placeBuff();
        // 424.1.a — et une seule des deux porte le statut Stunned, pour la raison qui met déjà
        // `empowered` et `buffed` sur des unités différentes (`#stunned-nest-pas-un-zero`).
        $guest->stun();
        $battlefield->units->add($guest);

        // 190.3.a.1 — l'unité d'en face applique Contested : le siège 1 ne contrôle pas le lieu.
        $battlefield->applyContested(1);

        // 442.2 / 827.1.a — une unité Empowered **à sa Base**, la Location où un permanent est le
        // plus souvent posé (`RiftboundBaseView` `#empowered-a-la-base`).
        $atBase = $this->instance(0, self::HOST_UNIT, ZoneId::Base, copy: 1);
        $atBase->empower();
        $board->player(0)->base->add($atBase);

        $board->setBattlefields([$battlefield]);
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
            ->findBy(['originId' => [
                self::BATTLEFIELD, self::HOST_UNIT, self::GUEST_UNIT, self::GEAR, self::COMMANDER,
            ]]);

        if (count($found) !== 5) {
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

        parent::tearDown();
    }
}
