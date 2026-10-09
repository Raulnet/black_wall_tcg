<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatGestures;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableHandCard;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableReason;
use PHPUnit\Framework\TestCase;

/**
 * **`gestures` — ce qu'un siège peut faire de CETTE carte** (task-32, ⚖️ n°2 option A).
 *
 * <a id="contre-le-vrai-emetteur"></a>
 * ## Ce fichier n'écrit AUCUNE offre à la main, et c'est ce qui le rend probant
 *
 * Les actions passées au service viennent de `RiftboundTurnActions`, l'émetteur **réel** — celui
 * que la projection sert, que `POST /action` vérifie et que le journal consigne en `alternatives`.
 * Une offre recopiée à la main dans ce fichier aurait éprouvé que le service sait relire ce que le
 * test vient d'écrire, ce qui est vrai de n'importe quelle forme ; ce qui compte est qu'il relise
 * **celle qui circule**.
 *
 * C'est la moitié « projection de la MÊME offre » du ⚖️ : elle ne se promet pas en prose, elle se
 * vérifie en comparant les deux listes.
 */
final class RiftboundSeatGesturesTest extends TestCase
{
    /**
     * **Chaque action porteuse d'une instance donne UN geste, et rien d'autre n'en donne.**
     *
     * Les deux sens comptent, et ils échouent pour des raisons opposées : une action perdue est un
     * geste que le menu n'offrira pas (un joueur bloqué devant une carte qu'il peut jouer), un
     * geste de trop est une entrée qui rendrait un `422` au clic — précisément ce que le ⚖️ n°2
     * existe pour éviter.
     */
    public function test_every_offered_action_that_names_an_instance_becomes_exactly_one_gesture(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(
            $this->base(),
            [],
            [$this->move()],
            [$this->activation()],
        );

        $gestures = (new RiftboundSeatGestures())->of($offered, []);

        $named = array_values(array_filter(
            $offered,
            static fn (array $action): bool => is_string($action['instanceId'] ?? null),
        ));

        self::assertNotSame([], $named, 'le montage offre bien des gestes de carte');

        $served = 0;
        foreach ($gestures as $list) {
            $served += count($list);
        }

        self::assertSame(count($named), $served, 'autant de gestes que d’actions nommant une instance');

        // `pass` (305) n'a pas d'instance et ne doit donc apparaître nulle part : c'est un geste de
        // PARTIE que le bouton unique porte déjà, et l'offrir sur une carte le ferait exister deux
        // fois sous deux noms.
        foreach ($offered as $action) {
            if (!is_string($action['instanceId'] ?? null)) {
                continue;
            }

            self::assertArrayHasKey((string) $action['instanceId'], $gestures);
        }
    }

    /**
     * **La forme d'une entrée, verrouillée — et surtout l'ABSENCE d'un identifiant composé.**
     *
     * C'est le précédent de la 7a mot pour mot (`awaiting.detail.candidates` ne porte pas d'`id`) :
     * servir `play:p0:carte:0:base` tout fait ramènerait `legalActions` sous un autre nom, pour un
     * seul genre de lecteur. Le navigateur compose depuis `kind` + `destination`, comme il compose
     * déjà le glissé.
     */
    public function test_a_gesture_carries_what_composes_it_and_never_a_ready_made_identifier(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(RiftboundTurnActions::NOTHING, [], [$this->move()], []);
        $gestures = (new RiftboundSeatGestures())->of($offered, []);

        $move = $gestures['p0:unite:0'][0];

        self::assertSame(
            ['kind', 'rule', 'unavailable', 'destination'],
            array_keys($move),
            'quatre clefs, et « id » n’en est pas une',
        );
        self::assertSame('move', $move['kind']);
        self::assertSame('144', $move['rule'], 'la règle du GESTE, celle que la puce affiche');
        self::assertSame('battlefield:1', $move['destination']);
        self::assertNull($move['unavailable'], 'le moteur l’offre');
    }

    /**
     * **Une capacité par entrée, avec son rang** — la 377.1 en autorise plusieurs sur un carton et
     * la 378 laisse le contrôleur choisir laquelle.
     *
     * C'est la raison d'être du menu plutôt que d'un bouton : un rang deviné serait une capacité
     * jouée à la place d'une autre, en silence.
     */
    public function test_an_activation_carries_its_ability_index(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(RiftboundTurnActions::NOTHING, [], [], [
            $this->activation(abilityIndex: 0),
            $this->activation(abilityIndex: 2),
        ]);

        $gestures = (new RiftboundSeatGestures())->of($offered, []);

        self::assertCount(2, $gestures['p0:legend:0'], 'rule 377.1 — deux capacités, deux entrées');
        self::assertSame([0, 2], array_column($gestures['p0:legend:0'], 'abilityIndex'));
        self::assertSame(['activate', 'activate'], array_column($gestures['p0:legend:0'], 'kind'));
    }

    /**
     * **Un verdict devient un geste GRISÉ, pas un geste absent** — et c'est la moitié qui justifie
     * le champ.
     *
     * Une liste ne dit jamais pourquoi quelque chose n'y figure pas
     * (`src/Plugin/Riftbound/.agent/plateau.md#pourquoi-pas-jouable`). Le menu, lui, peut le dire : il liste « Jouer »
     * inactif avec le motif du moteur à côté. Le verdict servi est celui d'`UnplayableHandCard`,
     * donc **le même vocabulaire fermé** que `unplayable` — un joueur qui lit `cost_not_payable`
     * peut le chercher.
     */
    public function test_a_verdict_greys_the_gesture_rather_than_removing_it(): void
    {
        $blocked = UnplayableHandCard::because('p0:sort:0', UnplayableReason::CostNotPayable);

        $gestures = (new RiftboundSeatGestures())->of([], ['p0:sort:0' => $blocked->describe()]);

        self::assertCount(1, $gestures['p0:sort:0']);
        self::assertSame('play', $gestures['p0:sort:0'][0]['kind']);
        self::assertSame('353', $gestures['p0:sort:0'][0]['rule'], 'ce que ce clic FERAIT');

        $verdict = $gestures['p0:sort:0'][0]['unavailable'];
        self::assertIsArray($verdict);
        self::assertSame(UnplayableReason::CostNotPayable->value, $verdict['reason']);
        self::assertSame(
            UnplayableReason::CostNotPayable->rule(),
            $verdict['rule'],
            'la règle du REFUS, distincte de celle du geste',
        );
    }

    /**
     * **Une carte offerte ne reçoit pas en plus son verdict**, même quand le moteur en porte un.
     *
     * Le cas est réel et pas théorique : une unité à deux Locations dont une seule est légale est
     * **offerte**, et un verdict peut coexister pour l'autre moment. Servir les deux ferait lire
     * « offert » et « refusé » côte à côte sur la même carte, ce qui est la seule chose qu'un menu
     * ne doit jamais faire.
     */
    public function test_an_offered_card_is_not_greyed_by_a_verdict_it_also_carries(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(RiftboundTurnActions::NOTHING, [$this->play()], [], []);
        $verdict = UnplayableHandCard::because('p0:carte:0', UnplayableReason::NotYourSeat);

        $gestures = (new RiftboundSeatGestures())->of($offered, ['p0:carte:0' => $verdict->describe()]);

        self::assertSame(['play'], array_column($gestures['p0:carte:0'], 'kind'), 'un seul « Jouer »');
        self::assertNull($gestures['p0:carte:0'][0]['unavailable'], 'offert, donc jamais grisé');
    }

    /**
     * **Les quatre verbes de la 164.2 ne se confondent pas** — voir
     * `RiftboundSeatGestures` `#vocabulaire`.
     *
     * « Épuiser » et « redresser » sont deux mots opposés à l'écran, et le préfixe qui les
     * distingue partage ses quatre premiers caractères (`add:`). Un menu qui les confondrait
     * proposerait une action pour son contraire.
     */
    public function test_the_four_rune_verbs_keep_their_own_names(): void
    {
        $gestures = (new RiftboundSeatGestures())->of(
            (new RiftboundTurnActions())->forMainPhase($this->base()),
            [],
        );

        // Une rune PRÊTE porte les deux capacités de la 164.2 — l'épuiser pour 1 Energy (164.2.a)
        // ou la recycler pour 1 Power de son domaine (164.2.b) —, donc le menu d'une rune a
        // réellement deux entrées. C'est ce que le ⚖️ n°1 décrit (« épuiser / recycler sur une
        // rune ») et ce qu'aucun clic gauche ne pouvait offrir : le clic droit était pris par le
        // seul recyclage, et l'autre verbe n'avait qu'une porte.
        self::assertSame(
            ['exhaust', 'recycle'],
            array_column($gestures['p0:rune:0'], 'kind'),
            'rule 164.2 — deux capacités sur une rune prête',
        );

        // Une rune ÉPUISÉE offre l'annulation de la 164.2.a et garde son recyclage.
        self::assertSame(
            ['ready', 'recycle'],
            array_column($gestures['p0:rune:1'], 'kind'),
            'son annulation, et le recyclage qui reste ouvert',
        );
    }

    /**
     * **Un identifiant porteur d'instance dont le verbe est inconnu LÈVE.**
     *
     * Un `default` silencieux ferait disparaître un geste d'un menu sans que rien ne le dise, ce
     * qui est exactement le défaut qu'un menu existe pour éviter. C'est la stance de
     * `GrantableKeywords::from()` et du `match` de `performEngineStep()` : une valeur qu'on ne sait
     * pas nommer s'annonce, elle ne se tait pas.
     */
    public function test_an_unknown_verb_that_names_an_instance_is_noisy(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/banish:p0:carte:0/');

        (new RiftboundSeatGestures())->of(
            [['id' => 'banish:p0:carte:0', 'type' => 'discretionary', 'rule' => '000', 'instanceId' => 'p0:carte:0']],
            [],
        );
    }

    /**
     * <a id="lenergie-a-servi"></a>
     * **Le menu d'une rune épuisée ne propose PLUS son annulation quand l'Energy a servi**
     * (task-33, 2026-08-26).
     *
     * C'est le ⚖️ de la 5.1.5 lu depuis le menu : `AddAbilities` `#undo` refuse un `add:ready:`
     * dès que ce que la rune a ajouté a payé quelque chose, donc une entrée « Redresser » y
     * rendrait un `422` au clic. Ce service ne décide rien — il **projette** l'offre
     * (`#pourquoi`) —, donc l'assertion porte sur ce que l'offre a cessé d'énumérer.
     *
     * **Ce n'est pas non plus une entrée GRISÉE**, et la nuance est celle de
     * `#jamais-un-verdict-invente` : un geste figure ici parce que le moteur l'offre ou parce
     * qu'il a produit un verdict qui dit pourquoi il ne l'offre pas. Une rune n'a **aucun**
     * verdict — `RiftboundPlayableCards::verdicts()` n'en calcule que pour la main et le Chosen
     * Champion —, donc son annulation impossible est **absente** plutôt que grisée sous un motif
     * fabriqué.
     *
     * **Le recyclage RESTE, et c'est ce qui rend le test lisible** : `takeBack()` et `readyBack()`
     * gardent chacun sa ressource (`AddAbilities` `#exhausted`), donc l'Energy dépensée ne dit
     * rien du Power que la 164.2.b produirait. Une rune dont l'Energy a servi se recycle encore.
     */
    public function test_a_rune_whose_energy_has_been_spent_offers_no_undo(): void
    {
        $gestures = (new RiftboundSeatGestures())->of(
            (new RiftboundTurnActions())->forMainPhase($this->base(undoable: false)),
            [],
        );

        self::assertSame(
            ['exhaust', 'recycle'],
            array_column($gestures['p0:rune:0'], 'kind'),
            'la rune prête ne change pas — elle n’a rien à défaire',
        );

        self::assertSame(
            ['recycle'],
            array_column($gestures['p0:rune:1'], 'kind'),
            '164.2.b reste ouvert, l’annulation de la 164.2.a a disparu',
        );
    }

    /**
     * Deux runes de Base — l'une prête (164.2.a l'épuise), l'autre déjà épuisée (son annulation).
     *
     * <a id="undoable-est-requis"></a>
     * **`undoable` est REQUIS sur chaque entrée d'`adds` et de `floating`**, et l'omettre fait
     * **lever** l'énumérateur (`RiftboundTurnActions` `#undoable-requis`) — c'est ce qui est arrivé
     * à ce montage le jour de la task-33, et c'est le comportement voulu : un plateau monté à la
     * main qui oublierait le verdict rendrait une offre fausse en silence.
     *
     * @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function base(bool $undoable = true): array
    {
        $ready = ['instanceId' => 'p0:rune:0', 'cardId' => 'rune', 'exhausted' => false, 'undoable' => false];
        $spent = ['instanceId' => 'p0:rune:1', 'cardId' => 'rune', 'exhausted' => true, 'undoable' => $undoable];

        // `adds` porte ce qui peut être ÉPUISÉ (430.2 — toute source d'`[Add]`, rune ou non) et
        // `runes` ce qui peut être RECYCLÉ (164.2.b, propre aux runes de base). Une rune est donc
        // dans les deux listes, et c'est pour ça qu'elle porte deux gestes. Seule `adds` porte le
        // verdict d'annulation : `runes` n'offre que le recyclage, qui n'en défait aucun.
        return ['runes' => [$ready, $spent], 'floating' => [], 'adds' => [$ready, $spent]];
    }

    /**
     * **149.2 — un Gear de main offre UN geste, « jouer à la Base », et ce service n'a pas bougé
     * d'une ligne pour ça (task-38, 2026-08-26).**
     *
     * <a id="le-gear-na-rien-coute"></a>
     * C'est la vérification qui compte pour cette task côté menu : `RiftboundSeatGestures` recopie
     * la `destination` que l'offre porte **quand elle la porte**, sans jamais la fabriquer
     * (`#jamais-un-verdict-invente`). Un Gear a exactement une Location (359.2.d), donc il traverse
     * le même chemin qu'une unité à une destination — et l'entrée du menu se compose toute seule.
     *
     * **Le contraste avec un SORT est l'assertion**, pas la valeur : le même service, la même
     * méthode, deux cartes, et la clef `destination` est présente pour l'un et absente pour l'autre.
     * C'est la distinction que `RiftboundTurnActions::playActionId()` écrit depuis toujours —
     * « *cette carte n'entre nulle part* » et « *elle entre à la Base* » —, et qu'un Gear rangé du
     * côté du sort aurait effacée : le menu aurait proposé « Jouer » sans destination, donc
     * `play:{instance}` tout court, que `POST /action` aurait refusé.
     */
    public function test_a_gear_offers_one_gesture_and_it_names_the_base(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(
            RiftboundTurnActions::NOTHING,
            [$this->gear(), $this->play()],
            [],
            [],
        );
        $gestures = (new RiftboundSeatGestures())->of($offered, []);

        self::assertCount(1, $gestures['p0:gear:0'], '149.2 : une Location, donc un geste');
        $gear = $gestures['p0:gear:0'][0];

        self::assertSame(['kind', 'rule', 'unavailable', 'destination'], array_keys($gear));
        self::assertSame('play', $gear['kind']);
        self::assertSame('353', $gear['rule'], 'la règle du geste — c’est le Process of Play comme pour tous');
        self::assertSame('base', $gear['destination'], '359.2.d : et le menu peut l’écrire');
        self::assertNull($gear['unavailable']);

        // Le témoin : un sort n'entre nulle part (359.3.d), donc pas de `destination` du tout.
        self::assertSame(
            ['kind', 'rule', 'unavailable'],
            array_keys($gestures['p0:carte:0'][0]),
            '359.3.d : un sort n’a aucune destination à nommer',
        );
    }

    /**
     * **356.2.b.1 / 805.1.b — une unité à `[Accelerate]` offre DEUX gestes, et un seul le dit.**
     *
     * <a id="deux-formes-un-menu"></a>
     * Les deux visent la **même carte** et la **même Location** : `kind` et `destination` sont donc
     * identiques, et sans la clef du coût le menu afficherait deux entrées indiscernables dont l'une
     * coûte 1 Energy et 1 Power de plus. C'est le seul cas de ce service où deux gestes d'une carte
     * ne se distinguent par rien de ce qui existait avant la task-42.
     *
     * **La forme NUE est la première**, et ce n'est pas un détail d'affichage : `RiftboundTurnActions`
     * `#troisieme-segment` en fait l'aveu de la politique CPU — `first_play_then_first_move` prend la
     * première offerte, donc elle ne déclare jamais.
     *
     * **L'aller-retour est vérifié dans le même test**, parce que c'est là qu'il se casserait :
     * l'identifiant que l'offre émet est relu par `parsePlay()`, et l'instance comme la Location
     * comme le coût en ressortent tels quels. Un identifiant d'instance porte lui-même des
     * deux-points, donc une découpe naïve rendrait « `p0` » et « `accel` » plutôt que le couple.
     */
    public function test_an_accelerate_unit_offers_both_forms_and_the_identifier_survives_the_round_trip(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(
            RiftboundTurnActions::NOTHING,
            [$this->accelerating()],
            [],
            [],
        );
        $gestures = (new RiftboundSeatGestures())->of($offered, []);

        self::assertCount(2, $gestures['p0:accel:0'], '805.2 : le coût est OPTIONNEL, donc deux coups légaux');
        [$bare, $accelerated] = $gestures['p0:accel:0'];

        self::assertSame(['kind', 'rule', 'unavailable', 'destination'], array_keys($bare));
        self::assertSame('base', $bare['destination']);

        self::assertSame(
            ['kind', 'rule', 'unavailable', 'destination', 'accelerate'],
            array_keys($accelerated),
            '356.2.b.1 : la clef du coût, à côté de la destination et pour la même raison',
        );
        self::assertTrue($accelerated['accelerate']);
        self::assertSame('base', $accelerated['destination'], 'et la même Location que la forme nue');
        self::assertSame($bare['kind'], $accelerated['kind'], '338.1.a.4 : c’est le même Process of Play');

        // L'aller-retour, sur l'identifiant que l'offre a réellement émis.
        $ids = array_column(
            array_values(array_filter(
                $offered,
                static fn (array $action): bool => ($action['instanceId'] ?? null) === 'p0:accel:0',
            )),
            'id',
        );

        self::assertSame(['play:p0:accel:0:base', 'play:p0:accel:0:base:accelerate'], $ids);

        self::assertSame(
            ['instanceId' => 'p0:accel:0', 'destination' => 'base', 'additionalCost' => null, 'provenances' => []],
            RiftboundTurnActions::parsePlay($ids[0]),
        );
        self::assertSame(
            ['instanceId' => 'p0:accel:0', 'destination' => 'base', 'additionalCost' => 'accelerate', 'provenances' => []],
            RiftboundTurnActions::parsePlay($ids[1]),
        );
    }

    /**
     * Une unité à `[Accelerate]` dont le pool peut payer les DEUX formes (805.1.b.1).
     *
     * `additionalOptions` porte une façon de payer le total accéléré : c'est ce que
     * `RiftboundPlayableCards` `#accelerate` n'énumère que lorsque `PaymentSolver` en trouve une,
     * donc une carte qui arrive ici avec cette clef est une carte dont la seconde forme est payable.
     */
    private function accelerating(): RiftboundPlayableCard
    {
        return new RiftboundPlayableCard(
            'p0:accel:0',
            'accel',
            ['instanceId' => 'p0:accel:0', 'cardId' => 'accel'],
            new CardCost(1, 0, ['fury']),
            ChainItemKind::Permanent,
            [new PaymentOption()],
            locations: [PlayLocation::base()],
            additionalCosts: [AdditionalCost::Accelerate],
            additionalOptions: ['accelerate' => [new PaymentOption()]],
        );
    }

    /**
     * Une carte de main offerte, dans la forme que `playActions()` consomme.
     */
    private function play(): RiftboundPlayableCard
    {
        return new RiftboundPlayableCard(
            'p0:carte:0',
            'carte',
            ['instanceId' => 'p0:carte:0', 'cardId' => 'carte'],
            new CardCost(1, 0),
            ChainItemKind::Spell,
            // 445 — une façon de payer, et une suffit : le Rune Pool couvrait déjà le coût.
            [new PaymentOption()],
        );
    }

    /**
     * Un Gear de main, offert par la 149.2 : `ChainItemKind::Permanent` (337.2) et **une** Location.
     */
    private function gear(): RiftboundPlayableCard
    {
        return new RiftboundPlayableCard(
            'p0:gear:0',
            'gear',
            ['instanceId' => 'p0:gear:0', 'cardId' => 'gear'],
            new CardCost(1, 0),
            ChainItemKind::Permanent,
            [new PaymentOption()],
            locations: [PlayLocation::base()],
            isNonUnitGear: true,
        );
    }

    /**
     * **422 / 811.1.b — un `hide:` offert devient un geste de CARTE, avec sa destination** (task-174).
     *
     * Le verbe manquait au vocabulaire fermé : `kindOf()` levait, donc la projection d'un siège
     * HUMAIN qui pouvait cacher rendait une erreur au lieu d'un plateau. Aucun siège CPU ne cache
     * (ADR 0065), et c'est pourquoi aucune partie mesurée ne l'avait vu. Le geste porte ce qu'il
     * faut pour composer `hide:{instance}:battlefield:{n}` — l'instance et la destination —, un par
     * couple (carte, lieu), et jamais un identifiant tout fait.
     */
    public function test_a_hide_becomes_a_card_gesture_that_names_its_battlefield(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(RiftboundTurnActions::NOTHING, [], [], [], [
            ['instanceId' => 'p0:cachee:0', 'cardId' => 'cachee', 'battlefieldIndex' => 0],
            ['instanceId' => 'p0:cachee:0', 'cardId' => 'cachee', 'battlefieldIndex' => 1],
        ]);

        $gestures = (new RiftboundSeatGestures())->of($offered, []);

        self::assertCount(2, $gestures['p0:cachee:0'], 'rule 811.1.b — un geste par Battlefield libre');
        self::assertSame(['hide', 'hide'], array_column($gestures['p0:cachee:0'], 'kind'));
        self::assertSame(['421', '421'], array_column($gestures['p0:cachee:0'], 'rule'));
        self::assertSame(
            ['battlefield:0', 'battlefield:1'],
            array_column($gestures['p0:cachee:0'], 'destination'),
        );
        self::assertSame(['kind', 'rule', 'unavailable', 'destination'], array_keys($gestures['p0:cachee:0'][0]));
    }

    /**
     * @return array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>}
     */
    private function move(): array
    {
        return [
            'instanceId' => 'p0:unite:0',
            'cardId' => 'unite',
            'name' => 'Une unité',
            'origin' => 'base',
            'destinations' => ['battlefield:1'],
        ];
    }

    private function activation(int $abilityIndex = 0): RiftboundActivation
    {
        return new RiftboundActivation(
            'p0:legend:0',
            'legend',
            $abilityIndex,
            new ActivationCosts(new CardCost(1, 0)),
        );
    }
}
