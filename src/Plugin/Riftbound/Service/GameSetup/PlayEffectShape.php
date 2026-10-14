<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Play\BaseCostWaiver;
use App\Plugin\Riftbound\Game\Play\LimitedPlay;
use App\Plugin\Riftbound\Game\Play\LimitedPlayCost;
use App\Plugin\Riftbound\Game\Play\LimitedPlayDestination;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **420.3 / 353 — la forme d'une instruction `play`**, lue jusqu'à ce qu'elle soit exécutable ou
 * refusée par son nom.
 *
 * ```
 * 353.      Playing a Card is a Discretionary Action …
 * 420.1.a.  By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 420.3.    A player may be instructed to play a card during the resolution of an effect. This is a
 *           Limited Action.
 * 420.3.b.  Treat all steps of Play as normal, except as noted by the game effect creating this
 *           Limited Play Effect.
 * 356.1.b.  If an ability or instruction allows you to "ignore" one or more of a card's costs, set
 *           the appropriate Base Cost(s) of the card to zero.
 * 356.5.    Some effects instruct a player to play a card ignoring any and all costs.
 * ```
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Un namer devenu un LECTEUR, et ce que ça a changé
 *
 * `unsupported_effect: play` comptait trois cartes sans jamais dire laquelle des quatre questions
 * du rejeu — QUELLE carte, DEPUIS où, à QUEL prix, à quel RANG — restait à écrire ; la task-65 en a
 * fait quatre lignes distinctes, et la task-88 en écrit deux. Ce qui reste refusé garde donc son
 * nom, et ce qui entre est lu **au même endroit** : une seconde lecture du même nœud finirait par
 * accepter une forme que le namer refuse, ou l'inverse.
 *
 * <a id="ordre"></a>
 * ## L'ordre des questions est celui du Process of Play, et il a CHANGÉ avec la task-88
 *
 * Le prix venait en premier tant qu'aucun prix n'était lisible (356.1 n'était pas écrite) : une
 * carte dont le coût était ignoré ne pouvait pas être jouée, quelle que soit sa zone. Depuis que
 * `CostResolver` porte la 356.1, le prix ne refuse plus rien, et l'ordre est celui de la règle —
 * **quelle carte** (355.9.a), **depuis où** (420.1.a), **vers où** (355.2.a), à **quel prix**
 * (356.1). Nommer une question déjà répondue ferait porter à une carte le travail d'une autre.
 *
 * <a id="le-perimetre"></a>
 * ## Ce qui reste dehors est nommé, jamais deviné
 *
 * | Refus | Ce qu'il attend |
 * |---|---|
 * | `play:pool_selection` | une carte choisie parmi un lot que `reveal` (425) vient de montrer |
 * | `play:from:unrecorded` | la grammaire n'a enregistré aucune zone, et rien ne peut en ouvrir une |
 * | `play:from:{zone}` | une zone que la 420.1.a n'ouvre pas |
 * | `play:to:{forme}` | une destination que la 355.2.a ne décrit pas (« *play it here* ») |
 * | `play:ignores_cost:{v}` | la 356.5, qui emporterait aussi les coûts NON standard de la 357.2 |
 * | `play:cost_reduction:{kind}` | une remise dont le montant se lit au plateau |
 */
final class PlayEffectShape
{
    // <a id="jusqua-n"></a>
    // 355.13 / 420.3.b (task-231) — « *Play UP TO 3 units and/or gear from your trash, each with …, ignoring their costs* »
    // (`Remember the Fallen`) : rien de plus à lire ICI. La clause nomme sa zone, donc `withDefaultOrigin()` ne la
    // touche pas ; la contrainte de cible porte `maximum: 3` et les deux plafonds (`TargetCostBound`), et les termes
    // (`ignoring their costs`, `BaseCostWaiver::All`) sont ceux d'une carte. Ce qui change est au moteur : chaque carte
    // désignée est jouée à son tour (`PlayCard` `#chaque-carte-designee`).

    /** Le préfixe que `riftbound:effects:coverage` groupe — l'`effectId` du nœud, comme partout. */
    private const PREFIX = 'play';

    /**
     * 337.2 / 351 — les deux sortes de carte qui résolvent dès leur finalisation, et le SORT qui
     * « *lingers* » (359.3) — joué depuis la task-161 par une résolution PARQUÉE
     * ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#le-perimetre`).
     */
    private const PLAYABLE_TYPES = ['unit', 'gear', 'spell'];

    /**
     * **420.3.b — les termes que cette instruction impose au Process of Play**, ou un refus nommé.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings la table des liaisons du compilateur — lue pour la seule
     *                                       remise NOTÉE (`#une-remise-notee`)
     *
     * @throws EffectNotCompilable
     */
    public static function read(
        array $node,
        ?ExecutableEffect $boundEffect = null,
        array $bindings = [],
        bool $boundToADesignation = false,
        // <a id="la-source-bannie"></a>
        // 428.1 / 420.1.a (task-210) — « *Banish me, then play me to your base, ignoring my cost* » (`Ekko,
        // Revolutionary`) : la SOURCE, que le pas d'avant vient de bannir, se joue depuis le Bannissement — la
        // quatrième origine ouverte par le pas qui la précède, comme pour une liaison (`#la-quatrieme-origine`).
        bool $sourceJustBanished = false,
    ): LimitedPlay {
        // 428.3 / 108.6 (task-193) — une carte DÉSIGNÉE au Bannissement (`#bannie-avec-la-source`).
        $fromBanishment = self::assertPlayableCard($node, $boundEffect, $boundToADesignation)
            || self::zoneOf($node) === TargetZone::Banishment
            || $sourceJustBanished;
        self::assertOrigin($node, $fromBanishment);
        $notedAt = self::notedReductionRank($node, $bindings);
        $destination = self::destinationOf($node);

        return new LimitedPlay(
            new LimitedPlayCost(
                self::waiverOf($node),
                $notedAt === null ? self::reductionOf($node) : 0,
                $notedAt,
            ),
            $destination,
            $fromBanishment,
            self::byOwner($node),
            locationOfStep: $destination === LimitedPlayDestination::DesignatedBattlefield
                ? self::designatedLocationRank($node, $bindings)
                : null,
        );
    }

    /**
     * <a id="depuis-un-lot"></a>
     * **425 / 420.3.b — les termes d'un `play` dont la carte se DÉSIGNE dans un lot regardé**
     * (task-136).
     *
     * Le jumeau de `read()` pour la seule forme que celle-ci refuse par son nom
     * (`play:pool_selection`) : la carte n'est pas cherchée dans une zone nommée par la clause
     * (420.1.a) mais sur le **dessus du Main Deck**, où le regard du même rang vient de la montrer
     * ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#le-lot-est-un-prefixe`). Ce qui
     * reste identique est tout le reste, et c'est voulu : le prix passe par les **mêmes** lecteurs
     * (356.1.b, 356.4.a) et la case par le **même** vocabulaire.
     *
     * **La forme de la clause a déjà été vérifiée** par l'idiome qui appelle
     * ({@see RiftboundEffectCompiler} `#choisir-dans-un-lot`) : un `fromAmong` vers la liaison du
     * regard, `up to 1`. Ce qui reste à lire ici sont les TERMES de la 420.3.b.
     *
     * @param array<string, mixed> $node
     * @param bool                 $here 359.3.f.1 — « *you may play it here* » : la clause qui suit
     *                                   dérive la case de la SOURCE (`Rek'Sai`)
     * @param bool                 $banishesFirst 428 — la prise BANNIT la carte avant de la jouer
     *
     * @throws EffectNotCompilable
     */
    public static function readFromPool(array $node, bool $here, bool $banishesFirst = false): LimitedPlay
    {
        if (($node['fromZone'] ?? null) !== null) {
            // 420.1.a — une zone nommée EN PLUS du lot dirait deux endroits pour une carte.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':pool_selection:from_zone',
            );
        }

        return new LimitedPlay(
            new LimitedPlayCost(self::waiverOf($node), self::reductionOf($node)),
            $here ? LimitedPlayDestination::SourceLocation : self::destinationOf($node),
            // 428 / 420.1.a — « *banish a unit from among them, THEN play it* » (`Reinforce`,
            // task-145) : la carte quitte le lot pour le Bannissement, et c'est de LÀ qu'elle est
            // jouée — la QUATRIÈME origine, ouverte par le banish du même rang
            // ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#la-quatrieme-origine`).
            fromBanishment: $banishesFirst,
            fromPool: true,
        );
    }

    /**
     * <a id="la-main-par-defaut"></a>
     * **420.1.a — « *By default, a player can only Play cards from their hand* »** (`Rell,
     * Magnetic`, task-164 : « *you may play an Equipment with Energy cost no more than [2]* ») : une
     * clause qui DÉSIGNE une carte à jouer sans nommer de zone la cherche dans la main de celui qui
     * joue. La main est privée (355.10.a) : ce n'est pas une cible, et la population est celle de la
     * zone. Les formes qui ne désignent pas — « *play me* », une liaison, un lot — gardent leur
     * lecture (`#le-perimetre`).
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    public static function withDefaultOrigin(array $node): array
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];

        if (($node['effectId'] ?? null) !== ExecutableEffect::Play->value || ($node['fromZone'] ?? null) !== null
            || ($target['reference'] ?? null) !== null || ($target['determiner'] ?? null) !== 'a'
            || ($target['fromAmong'] ?? null) !== null || ($target['zone'] ?? null) !== null
        ) {
            return $node;
        }

        // <a id="bannie-avec-la-source"></a>
        // 428.3 / 108.6 (task-193) — « *Play a unit BANISHED WITH THIS* » (`Cursed Sarcophagus`) : la
        // clause nomme sa zone par la condition elle-même — une carte bannie est au Bannissement de son
        // propriétaire (428.2). La population est bornée à ce que la source a banni
        // ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement} `#bannie-par-la-source`).
        $conditions = is_array($target['filter']['namedConditions'] ?? null) ? $target['filter']['namedConditions'] : [];

        if (in_array('is_banished_with_me', $conditions, true)) {
            $node['fromZone'] = ['zoneId' => TargetZone::Banishment->value, 'owner' => ['role' => 'controller']];

            return $node;
        }

        $node['fromZone'] = ['zoneId' => TargetZone::Hand->value, 'owner' => null];

        return $node;
    }

    /**
     * **355.9.a / 420.3 — la ZONE où la clause cherche la carte**, ou `null` quand elle nomme la
     * source elle-même (« *play me* »).
     *
     * Elle est lue une seconde fois par le compilateur pour la poser sur la contrainte de cible
     * ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement} `#le-septieme`) — la même lecture
     * et pas une autre, ce qui est ce qui garde `read()` et la contrainte d'accord.
     *
     * @param array<string, mixed> $node
     */
    public static function zoneOf(array $node): ?TargetZone
    {
        $zone = $node['fromZone']['zoneId'] ?? null;

        return is_string($zone) ? TargetZone::tryFrom($zone) : null;
    }

    /**
     * <a id="quelle-carte"></a>
     * **355.9.a / ⚖️ n°1 — la clause désigne-t-elle une carte que ce moteur sache poser ?**
     *
     * Trois refus, du plus structurel au plus fin : un lot que `reveal` a montré (aucun
     * énumérateur), un SORT (la pile de continuations), un type que la 355.9.a ne décrit pas.
     *
     * **La forme `self` échappe aux trois** et c'est exact : « *play me* » ne désigne rien, sa
     * classification n'est pas dans l'artefact, et c'est {@see \App\Plugin\Riftbound\Game\Play\PlayDestinations::isPermanent()}
     * qui la vérifie à l'exécution — le doublon d'`assertSatisfiable()`, une couche plus bas.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function assertPlayableCard(array $node, ?ExecutableEffect $boundEffect, bool $boundToADesignation = false): bool
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        if (($target['fromAmong'] ?? null) !== null) {
            // 425 — la carte se choisit EN RÉSOLUTION, parmi ce qu'une révélation vient de montrer.
            // C'est le régime de `#predire-au-navigateur`, et il n'a aucun énumérateur.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, self::PREFIX . ':pool_selection');
        }

        if (($reference['role'] ?? null) === 'target_binding') {
            // <a id="la-carte-quun-banish-vient-de-poser"></a>
            // 428.4.a / 420.1.a — « *Banish a friendly unit, THEN play it* » : la carte est celle
            // que le pas LIÉ vient d'envoyer au Bannissement, une zone que la 420.1.a n'ouvre à
            // personne. Le lien est donc vérifié ICI plutôt que supposé — une carte liée à un
            // `kill` se rejouerait sinon depuis le Trash sans que rien ne l'ait dit
            // ({@see LimitedPlay} `#la-quatrieme-origine`).
            // <a id="la-carte-quune-designation-a-nommee"></a>
            // 355.5 / 420.3 (task-166) — « *to play a Mech from your trash* » : la carte a été
            // DÉSIGNÉE au rang lié, dans la zone même d'où elle part (`RiftboundEffectCompiler`
            // `#la-seconde-designation`). Elle se joue de là, comme toute carte que la clause cherche
            // dans une zone nommée ; `assertOrigin()` lit cette zone.
            if ($boundToADesignation && $boundEffect === null) {
                return false;
            }

            if ($boundEffect !== ExecutableEffect::Banish) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedEffect,
                    self::PREFIX . ':binding:' . ($boundEffect === null ? 'unrecorded' : $boundEffect->value),
                );
            }

            return true;
        }

        if (($reference['role'] ?? null) === 'self') {
            return false;
        }

        $types = is_array($target['filter']['cardTypeIds'] ?? null) ? $target['filter']['cardTypeIds'] : [];

        foreach ($types as $type) {
            if (!in_array($type, self::PLAYABLE_TYPES, true)) {
                // 355.9.a — une classification que ce moteur ne sait pas jouer (un sort l'est depuis
                // la task-161, {@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#le-perimetre`).
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedEffect,
                    self::PREFIX . ':' . (is_string($type) ? $type : 'malformed'),
                );
            }
        }

        return false;
    }

    /**
     * **420.1.a — d'où la carte part**, et la 355.2.a — où elle entre.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function assertOrigin(array $node, bool $fromBanishment): void
    {
        if ($fromBanishment) {
            // 428.2 — la carte est au Bannissement, où le `banish` du pas lié vient de la mettre :
            // l'artefact n'a aucune zone à nommer, et l'y exiger refuserait les quatre cartes de la
            // 94 sur un champ que leur texte n'écrit pas (`#la-carte-quun-banish-vient-de-poser`).
            return;
        }

        $reference = is_array($node['target']['reference'] ?? null) ? $node['target']['reference'] : [];
        $fromZone = $node['fromZone'] ?? null;

        if ($fromZone === null) {
            // 354 — « *from its current zone* » : une carte qui se joue ELLE-MÊME est là où elle
            // est, et l'artefact n'a donc rien à nommer. Pour toute autre, l'absence est un trou de
            // grammaire — rien ne dit où chercher, donc rien ne peut ouvrir la zone.
            if (($reference['role'] ?? null) === 'self') {
                return;
            }

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':from:unrecorded',
            );
        }

        $zoneId = is_array($fromZone) && is_string($fromZone['zoneId'] ?? null) ? $fromZone['zoneId'] : null;
        $zone = $zoneId === null ? null : TargetZone::tryFrom($zoneId);

        // 108.3.d (task-160) — la Champion Zone est une origine de DÉSIGNATION (`Swift Scout`), pas
        // une origine de jeu par effet que ce lecteur ait mesurée : elle garde son refus par son nom.
        if ($zone === null || $zone === TargetZone::ChampionZone) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':from:' . ($zoneId ?? 'unrecorded'),
            );
        }

        $owner = is_array($fromZone['owner'] ?? null) ? $fromZone['owner'] : [];
        $role = $owner['role'] ?? null;

        // 740.1.a — « *your trash* », « *hand* » : le contrôleur et personne d'autre. Le corpus
        // écrit `owner: null` pour la main (« *from hand* », le possessif implicite) et
        // `{role: controller}` pour le Trash ; toute autre forme nommerait un siège que rien ne
        // résout, donc elle est refusée plutôt que lue comme « le mien ».
        // 420.3 / 355.10.a (task-199) — le Trash d'EN FACE, quand une désignation l'a borné
        // (`RiftboundEffectCompiler::withDesignatedOrigin()`, `PlayCard` `#le-trash-dun-autre`).
        if ($zone === TargetZone::Trash && $role === 'all_opponents') {
            return;
        }

        // 420.3 / 425.3.a (task-208) — la MAIN d'en face, révélée et désignée par un pas antérieur, que son
        // propriétaire joue (`RiftboundEffectCompiler` `#joue-par-ladversaire`).
        if ($zone === TargetZone::Hand && $role === 'all_opponents' && self::byOwner($node)) {
            return;
        }

        if ($role !== null && $role !== 'controller') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':from:' . $zone->value . ':' . (is_string($role) ? $role : 'malformed'),
            );
        }
    }

    /**
     * **355.2 — ce que la clause dit de la CASE**, ou `Anywhere` quand elle n'en dit rien
     * ({@see LimitedPlayDestination}).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function destinationOf(array $node): LimitedPlayDestination
    {
        $toZone = $node['toZone'] ?? null;

        if ($toZone === null) {
            // 355.2 — la carte ne dit rien : toutes les Locations valides, et une question dès
            // qu'il y en a plusieurs (`Arcane Shift`, sfd-200-221).
            return LimitedPlayDestination::Anywhere;
        }

        $zoneId = is_array($toZone) && is_string($toZone['zoneId'] ?? null) ? $toZone['zoneId'] : 'malformed';
        $location = is_array($toZone['location'] ?? null) ? $toZone['location'] : [];
        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];
        $owner = is_array($toZone['owner'] ?? null) ? $toZone['owner'] : [];

        if ($zoneId === ZoneId::Base->value) {
            // 141.1 — « *play it to base* » (`Portal Rescue`, ogn-102-298). La Base du CONTRÔLEUR
            // et d'aucun autre : le corpus n'écrit que `{role: controller}`, et lire une autre
            // forme comme « la mienne » poserait la carte chez quelqu'un que rien n'a nommé.
            if (($owner['role'] ?? null) !== 'controller') {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedEffect,
                    self::PREFIX . ':to:base:' . (is_string($owner['role'] ?? null) ? $owner['role'] : 'unrecorded'),
                );
            }

            return LimitedPlayDestination::ControllerBase;
        }

        if ($zoneId !== ZoneId::Battlefield->value) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, self::PREFIX . ':to:' . $zoneId);
        }

        if ($location === []) {
            // 355.2.b — « *to any battlefield* » (`Thrill of the Hunt`, unl-184-219) : aucune
            // Location nommée sous un `battlefield`, donc la Base sort de l'offre et les cases
            // restent celles de la 355.2.a ({@see LimitedPlayDestination} `#lecart-de-any-battlefield`).
            return LimitedPlayDestination::FriendlyBattlefield;
        }

        $role = is_string($location['reference']['role'] ?? null) ? $location['reference']['role'] : null;

        if ($role === 'location_of_binding') {
            // 448.1 — « *to the SAME location* » (`Temporal Breach`, ven-066-166) : la case que le
            // pas lié vient de faire quitter, lue sur l'instance ({@see \App\Plugin\Riftbound\Game\CardInstance}
            // `#la-case-davant`).
            return LimitedPlayDestination::BoundOrigin;
        }

        if ($role === 'target_binding' && ($location['determiner'] ?? null) === 'self') {
            // 355.2.b (task-208) — « *to THAT battlefield* » (`Bone Skewer`) : le Battlefield qu'un rang antérieur a
            // désigné ({@see LimitedPlayDestination} `#le-battlefield-designe`).
            return LimitedPlayDestination::DesignatedBattlefield;
        }

        if ($role === 'self' && ($location['determiner'] ?? null) === 'self') {
            // <a id="ici-hors-dun-lot"></a>
            // 359.3.f.1 — « *play a card … from your hand HERE* » (`Ava Achiever`, task-149) : la
            // Location de la SOURCE, la case que la task-136 avait écrite pour une carte d'un LOT
            // (`Rek'Sai`). Elle ne dépend pas de l'origine de la carte, donc un `play` ordinaire
            // l'emprunte telle quelle ({@see PlayDestinations} relit la case à l'exécution).
            return LimitedPlayDestination::SourceLocation;
        }

        if (($location['determiner'] ?? null) !== 'a' || ($filter['controller'] ?? null) !== 'friendly') {
            // 359.3.f.1 — une Location dérivée d'autre chose que la source (un lieu lié, un
            // paramètre de fait) n'a aucun lecteur : la case d'entrée d'une carte n'est pas un Move.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':to:battlefield:' . ($role ?? 'unrecorded'),
            );
        }

        return LimitedPlayDestination::FriendlyBattlefield;
    }

    /**
     * 355.2.b / 359.3.e.14 (task-208) — le rang qui a désigné « *that battlefield* », ou un refus nommé quand la
     * liaison n'a été inscrite par aucun pas de la même liste.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private static function designatedLocationRank(array $node, array $bindings): int
    {
        $binding = $node['toZone']['location']['reference']['targetBindingId'] ?? null;

        return (is_string($binding) ? ($bindings[$binding] ?? null) : null)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':to:battlefield:binding:unrecorded',
            );
    }

    /**
     * **412.1 — QUI accomplit l'acte de jeu** : le propriétaire de la carte, ou le contrôleur de la
     * résolution ({@see LimitedPlay} `#qui-joue`).
     *
     * `null` est le cas courant — la 412 fait du contrôleur de la résolution le responsable. La
     * seule autre forme du corpus est `owner_of_binding`, et elle est vérifiée contre la liaison de
     * la CIBLE : « *its owner* » désigne le propriétaire de la carte qu'on joue, donc un renvoi
     * vers une autre liaison nommerait un joueur que ce moteur ne saurait pas résoudre.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function byOwner(array $node): bool
    {
        $source = $node['source'] ?? null;

        if ($source === null) {
            return false;
        }

        $role = is_array($source) && is_string($source['role'] ?? null) ? $source['role'] : 'malformed';
        $binding = is_array($source) ? ($source['targetBindingId'] ?? null) : null;
        $targetBinding = $node['target']['reference']['targetBindingId'] ?? null;

        if ($role !== 'owner_of_binding' || $binding === null || $binding !== $targetBinding) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':source:' . ($role === 'owner_of_binding' ? 'other_binding' : $role),
            );
        }

        return true;
    }

    /**
     * **356.1.b — le coût de base que la clause fait ignorer**, ou `null`.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function waiverOf(array $node): ?BaseCostWaiver
    {
        $ignores = $node['ignoresCost'] ?? null;

        if ($ignores === null) {
            return null;
        }

        return (is_string($ignores) ? BaseCostWaiver::tryFrom($ignores) : null)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':ignores_cost:' . (is_string($ignores) ? $ignores : 'malformed'),
            );
    }

    /**
     * <a id="une-remise-notee"></a>
     * **356.4.a / 808.1.d.3 — « *Reduce its Energy cost by the Might of the unit you recycled* »**
     * (task-165, `Rumble, Hotheaded`) : le rang dont l'unité payée a laissé sa Might NOTÉE, ou `null`.
     *
     * Une seule forme : `stat_ref might` d'une liaison déjà posée (359.3.e.14), sans agrégation. La
     * valeur se lit à l'item qui résout (`ChainItem` `#la-might-notee`), la note ayant été prise AU
     * paiement ({@see \App\Plugin\Riftbound\Game\Action\DepartureNote}) — l'unité est alors sous
     * le Main Deck, où sa Might ne vaut plus que l'imprimée (711). Toute autre forme garde le refus de
     * `reductionOf()`.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     */
    private static function notedReductionRank(array $node, array $bindings): ?int
    {
        $reduction = is_array($node['costReduction'] ?? null) ? $node['costReduction'] : [];
        $reference = is_array($reduction['of']['reference'] ?? null) ? $reduction['of']['reference'] : [];
        $binding = $reference['targetBindingId'] ?? null;

        if (($reduction['kind'] ?? null) !== 'stat_ref' || ($reduction['stat'] ?? null) !== 'might'
            || ($reduction['aggregation'] ?? null) !== null
            || ($reference['role'] ?? null) !== 'target_binding' || !is_string($binding)
        ) {
            return null;
        }

        return $bindings[$binding] ?? null;
    }

    /**
     * **356.4.a — l'Energy que la clause remise** (« *reducing its cost by [3]* »), ou `0`.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function reductionOf(array $node): int
    {
        $reduction = $node['costReduction'] ?? null;

        if ($reduction === null) {
            return 0;
        }

        if (!is_array($reduction) || ($reduction['kind'] ?? null) !== 'constant' || !is_int($reduction['amount'] ?? null)) {
            $kind = is_array($reduction) && is_string($reduction['kind'] ?? null) ? $reduction['kind'] : 'malformed';

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':cost_reduction:' . $kind,
            );
        }

        return $reduction['amount'];
    }
}
