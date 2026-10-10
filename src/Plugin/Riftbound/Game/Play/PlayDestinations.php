<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **355.2.a — où une carte jouée PAR UN EFFET peut entrer**, et de quelle sorte de Chain Item il
 * s'agit.
 *
 * ```
 * 355.2.    If the card being played is a Unit, choose a Location for it.
 * 355.2.a.  Valid locations are the controller's base or a Battlefield the controller controls.
 * 359.2.c.  A Unit enters the board exhausted.
 * 359.2.d.  A Non-Unit Gear enters the board ready, at its controller's base.
 * ```
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Le SECOND énumérateur de destinations, et il ne pouvait pas être le premier
 *
 * `EffectExecutor::destinationsForStep()` dérive ses cases d'un objet **du Board** (448.1, un Move)
 * — or une carte qu'on va jouer est au Trash ou en main, donc elle n'a aucune origine à quitter.
 * Ce sont deux questions et non une : la 448.1 demande « *d'où peut-elle aller où* », la 355.2.a
 * « *où peut-elle entrer* ». Elles ne rendent d'ailleurs pas la même liste — un Move peut viser un
 * Battlefield que l'on ne contrôle pas, un Play non.
 *
 * <a id="rien-nest-stocke"></a>
 * **La liste se relit à chaque question**, la stance de {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundLocationChoice}
 * `#rien-nest-stocke` : trois couches la posent — l'arrêt qui décide s'il y a lieu de demander,
 * l'énumérateur qui offre les cases, la garde qui refuse une case hors liste — et elles passent
 * toutes par ici, donc `#jamais-deux-listes` est vrai par construction.
 *
 * <a id="le-corpus"></a>
 * **Il lit le corpus par {@see PrintedCharacteristics}**, la seule porte que `Game/` ait vers lui
 * (§7.3) : décider qu'une carte est une unité ou un Gear demande sa classification, et
 * `RiftboundPlayableCards::locationsFor()` pose exactement la même question de l'autre côté — pour
 * une carte de la MAIN, avec l'offre et ses `[Ambush]` en plus (822.1.b). Les deux ne fusionnent
 * pas : celle-là construit une offre de Discretionary Action (353), celle-ci répond en pleine
 * résolution à une Limited Action (420.3.a), où aucun mot-clef permissif n'a de sens.
 */
final readonly class PlayDestinations
{
    /** Les deux classifications que la 355.2 et la 359.2.d distinguent. */
    private const UNIT = 'unit';
    private const GEAR = 'gear';

    public function __construct(
        private PrintedCharacteristics $printed,
        // 054.1 — voir `#can-t-beats-can` : ce que la 355.2.a donne, une passive du Board peut le
        // retirer, et l'exécution le refuse déjà (`PlayCard::assertLocation()`).
        private PlayPermissions $playPermissions,
    ) {
    }

    /**
     * **187.9 / 369.3 — la carte du Battlefield-jeton que cette unité ajoute en entrant**, ou `null`
     * (task-184) : le lecteur de `PlayCard` `#le-lieu-ajoute`, par la seule porte de `Game/` vers le
     * corpus ({@see PrintedCharacteristics} `#le-lieu-dentree`).
     */
    public function entryLocationTokenOf(CardInstance $card): ?string
    {
        return $this->printed->entryLocationTokenOf($card);
    }

    /**
     * **355.2.a** — les Locations où cette carte peut entrer, dans l'ordre stable de l'offre.
     *
     * `[]` veut dire « cette carte n'entre nulle part » : un **sort** (359.3.d, il ne se pose pas
     * sur le Board) ou une carte que le corpus ne décrit pas. L'appelant en tire une inaction —
     * la 420.3.c, « *nothing happens and resolution continues* ».
     *
     * **L'ordre des deux tests est celui du règlement** : `Patched Porobot` (ven-058-166) est
     * `unit` **et** `gear`, et la 359.2.c passe avant la 359.2.d ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards}
     * `#gear-type`). Les écrire dans l'autre sens le ferait entrer à la Base sans question.
     *
     * @return list<PlayLocation>
     */
    public function forCard(
        Boardgame $game,
        int $seatIndex,
        CardInstance $card,
        LimitedPlay $play,
        ?string $sourceInstanceId = null,
        ?int $designatedBattlefield = null,
    ): array {
        $types = $this->printed->cardTypesOf($card);
        // 359.2.d / ⚖️ n°2 de la task-136 — `SourceLocation` y figure parce qu'un « *play it here* »
        // qui ne vise pas d'unité RETOMBE sur la 355.2.a : un Gear non-Unit entre à la Base et
        // nulle part ailleurs, donc « ici » n'a rien à lui dire.
        $wantsBase = $play->destination === LimitedPlayDestination::Anywhere
            || $play->destination === LimitedPlayDestination::ControllerBase
            || $play->destination === LimitedPlayDestination::SourceLocation;

        if (!in_array(self::UNIT, $types, true)) {
            // 359.2.d — un Gear non-Unit entre à la Base et nulle part ailleurs, donc il n'y a
            // aucune question à poser. Un « *to a battlefield you control* » posé sur un Gear
            // n'aurait aucune case : la carte ne dit rien de tel au corpus, et l'écrire ainsi rend
            // le cas mesurable plutôt que silencieux.
            if (!in_array(self::GEAR, $types, true)) {
                return [];
            }

            // 830.1.b (task-222) — un gear `[Deploy]` joué par un effet n'entre qu'à un Battlefield, n'importe lequel
            // (`PlayCard` `#le-gear-deploye`) : la destination que l'instruction écrit ne lui ouvre pas la Base.
            if ($this->carriesDeploy($card)) {
                return $this->allowed($game, $seatIndex, $card, false, $this->everyBattlefield($game));
            }

            return $this->allowed($game, $seatIndex, $card, false, $wantsBase ? [PlayLocation::base()] : []);
        }

        // 448.1 — « *to the same location* » : une seule case, celle d'avant le Banish, et rien à
        // demander (`#la-case-davant`). Elle est vérifiée contre la 355.2.a plutôt que servie
        // telle quelle — le moteur offre MOINS que la carte, jamais plus (`#loffre-est-bornee`).
        if ($play->destination === LimitedPlayDestination::BoundOrigin) {
            return $this->allowed($game, $seatIndex, $card, true, $this->sameLocationAsBefore($game, $seatIndex, $card));
        }

        // 448.1 / 141.1 (task-220) — « *to the same location or to their base* » (`LimitedPlayDestination`
        // `#la-meme-case-ou-la-base`) : les deux cases, la Base une seule fois.
        if ($play->destination === LimitedPlayDestination::BoundOriginOrBase) {
            $cells = [];

            foreach ([...$this->sameLocationAsBefore($game, $seatIndex, $card), PlayLocation::base()] as $cell) {
                $cells[$cell->id()] = $cell;
            }

            return $this->allowed($game, $seatIndex, $card, true, array_values($cells));
        }

        // 359.3.f.1 — « *you may play it HERE* » (`Rek'Sai`) : la Location de la source, relue
        // maintenant. Une source qui n'est à aucun Battlefield n'ouvre AUCUNE case — « la Base »
        // sans dire de qui n'est pas ce que la carte a écrit (`EffectExecutor` `#ici-est-la-case`),
        // et la 420.3.c fait alors continuer la résolution.
        if ($play->destination === LimitedPlayDestination::SourceLocation) {
            $here = $sourceInstanceId === null ? null : $game->locationOf($sourceInstanceId);

            if ($here === null || !str_starts_with($here, ZoneId::Battlefield->value . ':')) {
                return [];
            }

            return $this->allowed($game, $seatIndex, $card, true, [PlayLocation::fromId($here)]);
        }

        // 355.2.b (task-208) — « *to that battlefield* » : le Battlefield désigné, valide pour CE jeu même quand le
        // siège qui joue ne le contrôle pas (`LimitedPlayDestination` `#le-battlefield-designe`). Parti du Board
        // entre la finalisation et ce rang, il n'ouvre aucune case (420.3.c).
        if ($play->destination === LimitedPlayDestination::DesignatedBattlefield) {
            return $designatedBattlefield === null
                ? []
                : $this->allowed($game, $seatIndex, $card, true, [PlayLocation::battlefield($designatedBattlefield)]);
        }

        // 141.1 — « *play it to base* » : la Base du contrôleur, une case et aucune question.
        if ($play->destination === LimitedPlayDestination::ControllerBase) {
            return $this->allowed($game, $seatIndex, $card, true, [PlayLocation::base()]);
        }

        // 355.2.a — la Base du contrôleur, sauf quand l'instruction la retire (« *to a battlefield
        // you control* », « *to any battlefield* » — `LimitedPlayDestination` `#lecart-de-any-battlefield`).
        $locations = $wantsBase ? [PlayLocation::base()] : [];

        foreach ($game->battlefields() as $index => $battlefield) {
            // 355.2.a — « *a Battlefield the controller CONTROLS* ». Le contrôle et rien d'autre :
            // un Battlefield occupé, ou Contested, n'en est pas un (190.4).
            if ($battlefield->controllerIndex() === $seatIndex) {
                $locations[] = PlayLocation::battlefield($index);
            }
        }

        return $this->allowed($game, $seatIndex, $card, true, $locations);
    }

    /**
     * <a id="can-t-beats-can"></a>
     * **054.1 / 054.2 — ce que la 355.2.a donne, une passive du Board peut le RETIRER.**
     *
     * ```
     * 054.1. Can't beats Can.
     * ```
     *
     * `RiftboundPlayableCards::allowed()` pose ce filtre depuis la task-100 sur l'offre de la MAIN,
     * et `PlayCard::assertLocation()` pose le refus pour qui contournerait la liste. Cette
     * énumération-ci — celle d'une carte que la 420.3 fait jouer, et de la carte qu'un `banish`
     * vient de rendre — ne le posait pas : elle offrait donc une case que l'exécution refusait, et
     * la 420.3 n'a **aucun** chemin pour un refus (la 420.3.c dit « *nothing happens* », pas
     * « *une exception* »).
     *
     * **Le défaut était LATENT et une mesure l'a levé** (task-132) : il fallait qu'une carte
     * portant une restriction de la 054 soit posée sur le même plateau qu'un « *play* » en
     * résolution, ce qu'aucune paire mesurée ne produisait avant que vingt cartes de plus
     * n'entrent. Mesuré sur `Kai Sa Daughter Of The Void By Prohell` / `Jayce Aurora Blue 1`,
     * 30 parties : le moteur LEVAIT.
     *
     * **`forToken()` ne le lit PAS**, et c'est nommé plutôt qu'oublié : un token est **CRÉÉ** (440)
     * et non joué, donc il ne traverse jamais `assertLocation()` — il n'y a aucun désaccord à
     * empêcher. Le lire là changerait un comportement qu'aucune règle ne demande et qu'aucune carte
     * du corpus n'exerce.
     *
     * @param list<PlayLocation> $locations
     *
     * @return list<PlayLocation>
     */
    private function allowed(
        Boardgame $game,
        int $seatIndex,
        CardInstance $card,
        bool $isUnit,
        array $locations,
    ): array {
        return array_values(array_filter(
            $locations,
            fn (PlayLocation $location): bool => !$this->playPermissions->forbids(
                $game,
                $seatIndex,
                $card->cardId,
                $isUnit,
                $location,
            ),
        ));
    }

    /**
     * <a id="pour-un-token"></a>
     * **440.2.b.1 — les Locations où un token CRÉÉ peut naître**, et c'est la liste de la 355.2.a.
     *
     * ```
     * 440.2.b.1. Permanents will be Created at any location on the Board that they can be played to.
     * 355.2.a.   Valid locations are the controller's base or a Battlefield the controller controls.
     * ```
     *
     * Le TROISIÈME appelant de cet énumérateur, après la carte jouée par effet (420.3, task-88) et
     * la carte rejouée d'où elle venait (task-94). La règle renvoie explicitement à « *any location
     * … they can be played to* », donc c'est la **même** liste et jamais une seconde : en écrire une
     * autre ferait deux définitions de « où une unité entre », que `#jamais-deux-listes` refuse.
     *
     * <a id="aucune-instance-nexiste-encore"></a>
     * ## Pourquoi elle ne prend PAS de carte, là où `forCard()` en prend une
     *
     * Un token n'existe **pas encore** au moment où la question se pose : {@see \App\Plugin\Riftbound\Game\Action\CreateToken} le
     * construit après la réponse, et `PrintedCharacteristics` ne sait lire que des `CardInstance`
     * (§7.3). Il n'y a donc aucun objet à typer — et il n'y a rien à typer non plus : la question
     * n'est posée que pour un token **unité**, ce que le compilateur a déjà tranché sur le
     * descripteur (`RiftboundEffectCompiler::tokenDestination()`). Un Gear non-Unit n'entre qu'à la
     * Base (359.2.d) et ne se voit poser aucune question, exactement comme dans `forCard()`.
     *
     * **La 355.10.d.2 s'applique par la LISTE et pas par une garde** : un contrôleur sans
     * Battlefield n'a que la Base, donc l'unique case referme la question chez l'appelant
     * (`CreateToken` `#une-seule-case`) — la même mécanique que le Gear de `limitedPlay()`.
     *
     * @return list<PlayLocation>
     */
    public function forToken(Boardgame $game, int $seatIndex, bool $deploys = false): array
    {
        // 830.1.b / 440.2.b.1 (task-222) — « *may be … created to any battlefield* », « *create this only to a
        // battlefield* » : un token gear `[Deploy]` (le Bomb de la 187.12) naît à n'importe quel Battlefield, jamais à
        // la Base.
        if ($deploys) {
            return $this->everyBattlefield($game);
        }

        $locations = [PlayLocation::base()];

        foreach ($game->battlefields() as $index => $battlefield) {
            // 355.2.a — « *a Battlefield the controller CONTROLS* », lue à travers la 440.2.b.1.
            if ($battlefield->controllerIndex() === $seatIndex) {
                $locations[] = PlayLocation::battlefield($index);
            }
        }

        return $locations;
    }

    /**
     * 830.1.b.1 — chaque Battlefield du Board, dans l'ordre du plateau.
     *
     * @return list<PlayLocation>
     */
    private function everyBattlefield(Boardgame $game): array
    {
        return array_map(
            static fn (int $index): PlayLocation => PlayLocation::battlefield($index),
            array_keys($game->battlefields()),
        );
    }

    /**
     * <a id="loffre-est-bornee"></a>
     * **448.1 / 355.2.a — la case d'avant, SI la 355.2.a la laisse entrer.**
     *
     * Le souvenir vient de {@see \App\Plugin\Riftbound\Game\Action\Banish} et dit où l'unité
     * était ; ce que la 355.2.a autorise dit où elle peut ENTRER, et les deux peuvent différer —
     * une unité bannie d'un Battlefield que son propriétaire ne contrôle pas n'y rentrerait pas.
     * `[]` fait alors ce que la 420.3.c écrit, « *nothing happens and resolution continues* » : le
     * moteur offre moins que la carte plutôt qu'une case que la règle refuse.
     *
     * **`null` est un aveu et non une Base par défaut** : la carte n'était sur aucune Location du
     * Board quand elle est partie, donc « la même » ne désigne rien.
     *
     * @return list<PlayLocation>
     */
    private function sameLocationAsBefore(Boardgame $game, int $seatIndex, CardInstance $card): array
    {
        $before = $card->boardLocationBeforeLeaving();

        if ($before === null) {
            return [];
        }

        // `Boardgame::locationOf()` écrit `base:{siège}` ou `battlefield:{index}` — le premier
        // porte un SIÈGE là où `PlayLocation` n'en porte aucun (141.1, chaque joueur a sa Base),
        // donc les deux vocabulaires ne se confondent pas et la conversion est explicite.
        [$kind, $suffix] = array_pad(explode(':', $before, 2), 2, null);

        if ($kind === ZoneId::Base->value) {
            // 141.1 — le propriétaire rejoue à la SIENNE : « la même Location » ne peut pas
            // vouloir dire la Base d'en face, où la 355.2.a n'autorise rien.
            return [PlayLocation::base()];
        }

        $index = $kind === ZoneId::Battlefield->value && $suffix !== null && ctype_digit($suffix)
            ? (int) $suffix
            : null;
        $battlefield = $index === null ? null : ($game->battlefields()[$index] ?? null);

        return $battlefield !== null && $battlefield->controllerIndex() === $seatIndex
            ? [PlayLocation::battlefield($index)]
            : [];
    }

    /**
     * **351 / 337.2** — cette carte peut-elle entrer sur le Board comme un permanent ?
     *
     * `false` pour un sort, qui « *lingers on the Chain* » (359.3) et demande la pile de
     * continuations que le ⚖️ n°1 de la task-88 a laissée dehors ({@see LimitedPlay} `#le-perimetre`),
     * et pour une carte que le corpus ne décrit pas.
     *
     * **Le compilateur refuse déjà `play:spell` sur le TYPE écrit dans la clause**, et ce prédicat
     * est le doublon d'exécution de ce refus — la stance d'`assertSatisfiable()` : une liste peut
     * être contournée, une règle non. Il n'a qu'un occupant possible, la forme `self` d'un
     * « *play me* » dont le compilateur ne connaît pas la classification (`#le-corpus`).
     */
    public function isPermanent(Boardgame $game, CardInstance $card): bool
    {
        $types = $this->printed->cardTypesOf($card);

        return in_array(self::UNIT, $types, true) || in_array(self::GEAR, $types, true);
    }

    /**
     * **830.1.a / 830.3 — cette carte porte-t-elle `[Deploy]` ?** (task-222) — lu à l'imprimé par la seule porte de
     * `Game/` vers le corpus (§7.3) : une carte qu'on joue n'est pas encore un objet du Board qu'un accord viserait, et
     * aucun nœud du corpus n'accorde `[Deploy]`.
     */
    public function carriesDeploy(CardInstance $card): bool
    {
        return $this->printed->hasKeyword($card, TriggeredKeyword::Deploy);
    }

    /**
     * **830.1.b / 187.12 — le token que ce pas va créer porte-t-il `[Deploy]` ?** (task-222) — sur une sonde, la stance
     * de `CreateToken::isAUnit()` : l'objet n'existe pas encore, et son identité (synthétique pour le Bomb) suffit à
     * relire ce que son artefact imprime (`RiftboundCardAstReader::RULE_TOKENS`) ; un mot-clef que le pas lui
     * ACCORDE compte aussi.
     */
    public function tokenDeploys(CreatedToken $token, int $seatIndex): bool
    {
        if (in_array(TriggeredKeyword::Deploy, $token->grantedKeywords, true)) {
            return true;
        }

        return $this->carriesDeploy(new CardInstance(
            instanceId: 'probe:' . $token->cardId,
            cardId: $token->cardId,
            ownerIndex: $seatIndex,
            controllerIndex: $seatIndex,
            zone: ZoneId::Base,
            isToken: true,
            declared: $token->declared,
        ));
    }

    /** 359.2.d — cette carte est-elle un Gear qui n'est PAS une unité ? (l'ordre de `forCard()`) */
    public function isNonUnitGear(CardInstance $card): bool
    {
        $types = $this->printed->cardTypesOf($card);

        return !in_array(self::UNIT, $types, true) && in_array(self::GEAR, $types, true);
    }

    /** Le coût IMPRIMÉ de cette carte, tel que la 356.1 le recevra. */
    public function printedCostOf(CardInstance $card): CardCost
    {
        return $this->printed->printedCostOf($card);
    }

    /**
     * **150.1 — les classifications IMPRIMÉES de cette carte**, un passe-plat de plus vers le seul
     * contrat qui interroge le corpus depuis `Game/` (§7.3).
     *
     * Son unique appelant est le PAIEMENT d'une carte jouée par un effet (420.3) : une poche
     * fléchée est bornée par un type (« *only to play spells* »), donc payer demande de savoir ce
     * qu'on joue ({@see Payable} `#ce-quon-paie`).
     *
     * @return list<string>
     */
    public function cardTypesOf(CardInstance $card): array
    {
        return $this->printed->cardTypesOf($card);
    }
}
