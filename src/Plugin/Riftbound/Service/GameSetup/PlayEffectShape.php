<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\BaseCostWaiver;
use App\Plugin\Riftbound\Game\Play\LimitedPlay;
use App\Plugin\Riftbound\Game\Play\LimitedPlayCost;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **419.3 / 353 — la forme d'une instruction `play`**, lue jusqu'à ce qu'elle soit exécutable ou
 * refusée par son nom.
 *
 * ```
 * 353.      Playing a Card is a Discretionary Action …
 * 419.1.a.  By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 419.3.    A player may be instructed to play a card during the resolution of an effect. This is a
 *           Limited Action.
 * 419.3.b.  Treat all steps of Play as normal, except as noted by the game effect creating this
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
 * **quelle carte** (355.9.a), **depuis où** (419.1.a), **vers où** (355.2.a), à **quel prix**
 * (356.1). Nommer une question déjà répondue ferait porter à une carte le travail d'une autre.
 *
 * <a id="le-perimetre"></a>
 * ## Ce qui reste dehors est nommé, jamais deviné
 *
 * | Refus | Ce qu'il attend |
 * |---|---|
 * | `play:pool_selection` | une carte choisie parmi un lot que `reveal` (424) vient de montrer |
 * | `play:spell` | la **pile de continuations** : un sort *lingers* (359.3) et rend la parole au milieu d'un pas ({@see LimitedPlay} `#le-perimetre`) |
 * | `play:from:unrecorded` | la grammaire n'a enregistré aucune zone, et rien ne peut en ouvrir une |
 * | `play:from:{zone}` | une zone que la 419.1.a n'ouvre pas |
 * | `play:to:{forme}` | une destination que la 355.2.a ne décrit pas (« *play it here* ») |
 * | `play:ignores_cost:{v}` | la 356.5, qui emporterait aussi les coûts NON standard de la 357.2 |
 * | `play:cost_reduction:{kind}` | une remise dont le montant se lit au plateau |
 */
final class PlayEffectShape
{
    /** Le préfixe que `riftbound:effects:coverage` groupe — l'`effectId` du nœud, comme partout. */
    private const PREFIX = 'play';

    /** 337.2 / 351 — les deux sortes de carte qui résolvent dès leur finalisation. */
    private const PERMANENT_TYPES = ['unit', 'gear'];

    /**
     * **419.3.b — les termes que cette instruction impose au Process of Play**, ou un refus nommé.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $node): LimitedPlay
    {
        self::assertPlayableCard($node);
        self::assertOrigin($node);

        return new LimitedPlay(
            new LimitedPlayCost(self::waiverOf($node), self::reductionOf($node)),
            self::friendlyBattlefieldOnly($node),
        );
    }

    /**
     * **355.9.a / 419.3 — la ZONE où la clause cherche la carte**, ou `null` quand elle nomme la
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
    private static function assertPlayableCard(array $node): void
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        if (($target['fromAmong'] ?? null) !== null || ($reference['role'] ?? null) === 'target_binding') {
            // 424 — la carte se choisit EN RÉSOLUTION, parmi ce qu'une révélation vient de montrer.
            // C'est le régime de `#predire-au-navigateur`, et il n'a aucun énumérateur.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, self::PREFIX . ':pool_selection');
        }

        if (($reference['role'] ?? null) === 'self') {
            return;
        }

        $types = is_array($target['filter']['cardTypeIds'] ?? null) ? $target['filter']['cardTypeIds'] : [];

        foreach ($types as $type) {
            if (!in_array($type, self::PERMANENT_TYPES, true)) {
                // 359.3 — un sort « *lingers on the Chain* » et ouvre la fenêtre de la 359.3.c au
                // milieu d'un pas de la résolution extérieure : c'est la pile de continuations que
                // `SuspendedResolution` nomme depuis la task-04, et le ⚖️ n°1 de la task-88 la
                // laisse dehors.
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedEffect,
                    self::PREFIX . ':' . (is_string($type) ? $type : 'malformed'),
                );
            }
        }
    }

    /**
     * **419.1.a — d'où la carte part**, et la 355.2.a — où elle entre.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function assertOrigin(array $node): void
    {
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

        if ($zone === null) {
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
        if ($role !== null && $role !== 'controller') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':from:' . $zone->value . ':' . (is_string($role) ? $role : 'malformed'),
            );
        }
    }

    /**
     * **355.2.a — « *to a battlefield you control* »**, ou rien du tout.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function friendlyBattlefieldOnly(array $node): bool
    {
        $toZone = $node['toZone'] ?? null;

        if ($toZone === null) {
            return false;
        }

        $zoneId = is_array($toZone) && is_string($toZone['zoneId'] ?? null) ? $toZone['zoneId'] : 'malformed';
        $location = is_array($toZone['location'] ?? null) ? $toZone['location'] : [];
        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];

        if ($zoneId !== ZoneId::Battlefield->value) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, self::PREFIX . ':to:' . $zoneId);
        }

        if (($location['determiner'] ?? null) !== 'a' || ($filter['controller'] ?? null) !== 'friendly') {
            // 359.3.f.1 — « *play it HERE* » (`Rek'Sai`) dérive la Location d'une source, ce que la
            // 355.2.a ne décrit pas : la case d'entrée d'une carte n'est pas un Move.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::PREFIX . ':to:battlefield:' . (is_string($location['reference']['role'] ?? null)
                    ? $location['reference']['role']
                    : 'unrecorded'),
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
