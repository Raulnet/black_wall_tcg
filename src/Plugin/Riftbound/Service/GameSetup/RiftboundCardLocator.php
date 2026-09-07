<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Où se trouve une instance, et comment on la décrit** — la question que `projection.chain` pose
 * de la **source** d'une capacité (400), et que rien ne savait poser à l'envers.
 *
 * Tout le reste de ce dossier énumère *en avant* : `RiftboundTargetView` balaie le Board et garde
 * ce qu'une contrainte admet, `RiftboundBaseView` décrit une Base entière. Un Chain Item de sorte
 * `ability`, lui, ne porte qu'un `instanceId` (`ChainItem` `#zone` : « *pour une capacité, cet
 * identifiant désigne la **source** — la carte qui la porte, qui elle ne bouge pas* ») : la seule
 * façon de la décrire est de la **retrouver**, ce qui est une recherche par identifiant et pas une
 * énumération.
 *
 * <a id="forme"></a>
 * ## La forme rendue est celle de la 7a, et pas une troisième
 *
 * `{instanceId, cardId, name, location}` — les quatre clefs, dans cet ordre, de
 * `RiftboundTargetActions::candidatesOf()` (⚖️ n°1 de la tranche 7, Raulnet 2026-08-21). « Une
 * carte décrite avec sa localisation » est une question que ce moteur pose désormais à deux
 * endroits, et deux formes pour une même question obligeraient un écran à savoir laquelle il lit.
 * `RiftboundChainViewSourceTest` tient les deux jeux de clefs identiques, dans les deux sens.
 *
 * **Pas d'`id`, pour la raison qui l'a fait tomber en 7a** : le navigateur ne compose aucun geste
 * depuis une source de capacité — il n'y a rien à envoyer —, et servir un identifiant d'action
 * ramènerait la liste globale sous un autre nom.
 *
 * <a id="public"></a>
 * ## Rien ne fuit, et c'est la STRUCTURE qui le garantit
 *
 * La recherche ne visite **que des zones publiques**, et le filtre est
 * `ZoneId::isPubliclyVisible()` — la 128 relue par zone, déjà écrite — plutôt qu'une liste à la
 * main. La main (108.7), les deux decks (108.4.d, 108.5) et une Facedown Zone (107.3) sont donc
 * hors d'atteinte **par construction** : il n'y a pas de masque à oublier, parce qu'il n'y a rien
 * à masquer.
 *
 * Ce n'est pas un excès de prudence pour ce seul appelant — une capacité sur la Chain vient d'un
 * permanent du Board (107.1.d), de la Legend Zone (107.4) ou d'un Battlefield (107.2), tous
 * publics, et la 328 pose le carton de la Chain face visible. C'est ce qui rend l'appelant
 * *suivant* sûr : un jour où l'on demandera « où est cette carte » pour une autre raison, la
 * réponse ne pourra pas nommer une main.
 *
 * <a id="look-back"></a>
 * **Le Trash est dedans, et il le fallait** (108.2.d, publique). La 808.1.d.3 fait partir un
 * Deathknell d'une carte **déjà morte** — `Watchful Sentry` est au Trash au moment où sa capacité
 * est sur la Chain —, et `GameEvent::looksBack()` est le précédent : le détecteur retrouve déjà
 * une source qui n'est plus dans une zone qui écoute. Une recherche qui s'arrêterait au Board
 * rendrait `null` sur le seul Deathknell exécutable du corpus.
 *
 * <a id="aveu"></a>
 * **Une instance introuvable est un AVEU et jamais une clef manquante** : `{instanceId, cardId:
 * null, name: null, location: null}`. Trois `null` disent « je ne sais pas où elle est », là où une
 * clef absente se lirait « la question ne se pose pas » — le partage de sens que
 * `seats[i].champion.unplayable` a installé, appliqué ici à un cran plus bas. Le cas n'a pas de
 * producteur connu ; l'écrire coûte trois lignes et évite qu'un item disparaisse d'un écran le
 * jour où il en aura un.
 *
 * <a id="grammaire"></a>
 * ## `{zone}:{index}`, et l'index n'est pas toujours un siège
 *
 * | Forme | Ce que l'index désigne | Règle |
 * |---|---|---|
 * | `base:0`, `legend_zone:1`, `trash:0`, `champion_zone:1`, `banishment:0` | le **siège** | zones par joueur |
 * | `battlefield:1` | la **position** du Battlefield dans la Battlefield Zone | 172, 190 |
 * | `battlefield_zone:1` | la même position, pour le carton du Battlefield **lui-même** | 107.2 |
 * | `chain` | rien — la Chain est **unique** (330.1) | 328 |
 *
 * Les deux premières lignes sont mot pour mot ce que la 7a sert déjà (`base:{siège}`,
 * `battlefield:{rang}`), et c'est pourquoi `RiftboundTargetView` compose désormais par `at()` :
 * une grammaire, un producteur. Les trois autres sont l'extension que la source d'une capacité
 * demande, chacune dérivée du même `ZoneId` — donc du vocabulaire fermé, jamais d'un littéral
 * inventé ici.
 *
 * **`battlefield` et `battlefield_zone` ne sont pas un doublon** : une unité *à* un Battlefield
 * (141.1.a.1) et le carton du Battlefield lui-même sont deux objets à la même position, et
 * `Grove of the God-Willow` — un battlefield qui écoute — est exactement le second cas. Les
 * confondre ferait dire « une unité » d'un lieu.
 */
final readonly class RiftboundCardLocator
{
    public function __construct(
        private RiftboundHandView $cards,
    ) {
    }

    /**
     * Ces instances, décrites et situées — clefées par `instanceId`, et **une seule requête** pour
     * toutes.
     *
     * Le lot plutôt que l'unité, pour la raison que `RiftboundHandView::resolve()` impose partout
     * dans ce dépôt : une Chain porte rarement plus d'un item de capacité, mais « rarement » n'est
     * pas un contrat, et c'est la boucle qui décide du nombre de requêtes.
     *
     * Une instance introuvable a quand même son entrée — voir `#aveu`.
     *
     * @param list<string> $instanceIds
     *
     * @return array<string, array{instanceId: string|null, cardId: string|null, name: string|null, location: string|null}>
     */
    public function describeAll(Boardgame $board, array $instanceIds): array
    {
        /** @var array<string, string> $locations */
        $locations = [];
        /** @var list<CardInstance> $found */
        $found = [];

        foreach (array_unique($instanceIds) as $instanceId) {
            $located = $this->locate($board, $instanceId);
            if ($located === null) {
                continue;
            }

            [$instance, $location] = $located;
            $locations[$instanceId] = $location;
            $found[] = $instance;
        }

        $described = [];
        foreach ($this->cards->describe($found) as $position => $card) {
            $described[$found[$position]->instanceId] = $card;
        }

        $out = [];
        foreach ($instanceIds as $instanceId) {
            $card = $described[$instanceId] ?? null;
            $out[$instanceId] = [
                'instanceId' => $instanceId,
                'cardId' => $card === null ? null : (string) $card['cardId'],
                'name' => $card === null ? null : (string) $card['name'],
                'location' => $locations[$instanceId] ?? null,
            ];
        }

        return $out;
    }

    /**
     * <a id="la-source-dune-retardee"></a>
     * **392 — la source d'une capacité RETARDÉE**, la seule qui n'ait aucune instance à situer.
     *
     * ```
     * 392. Delayed Abilities are not associated with Units or Gear; they are created by other
     *      Abilities or Spells.
     * ```
     *
     * **Trois `null` et un `cardId`**, et chacun dit quelque chose de différent : pas d'instance
     * (la règle l'écrit), pas de lieu (rien à situer), et **pas de nom** — le décrivain de ce
     * service part d'une {@see CardInstance}, or il n'y en a aucune ; retrouver un nom depuis un
     * seul `cardId` demanderait une requête que rien d'autre de cette couche ne fait. L'écart au
     * cadrage de la task-90 (« un aveu à DEUX `null` ») est nommé ici plutôt que comblé par un
     * identifiant recopié en guise de nom.
     *
     * @return array{instanceId: null, cardId: string, name: null, location: null}
     */
    public static function delayedSource(EffectAddress $address): array
    {
        return ['instanceId' => null, 'cardId' => $address->cardId, 'name' => null, 'location' => null];
    }

    /**
     * La grammaire d'une localisation — voir `#grammaire`.
     *
     * Statique et publique parce qu'elle est **partagée** : `RiftboundTargetView` la compose pour
     * ses candidates, et deux `sprintf` séparés finiraient par diverger d'un caractère le jour où
     * l'un des deux gagnerait une zone.
     */
    public static function at(ZoneId $zone, ?int $index = null): string
    {
        return $index === null ? $zone->value : $zone->value.':'.$index;
    }

    /**
     * L'instance et sa localisation, ou `null`.
     *
     * L'ordre de la recherche n'est pas un classement de vraisemblance mais celui des zones
     * telles que le règlement les range — la Chain (108.1) d'abord parce qu'une carte qu'on est
     * en train de jouer y est *pendant* que sa Play Effect (383.4.a) est posée au-dessus, puis les
     * zones de chaque siège, puis les Battlefields. Une instance n'est que dans une zone à la
     * fois, donc l'ordre ne décide d'aucune réponse ; il décide du coût, et c'est tout.
     *
     * @return array{0: CardInstance, 1: string}|null
     */
    private function locate(Boardgame $board, string $instanceId): ?array
    {
        // 108.1 / 328 — publique, et **sans index** : la 330.1 n'en fait exister qu'une.
        $onChain = $board->chain()->zone->find($instanceId);
        if ($onChain !== null) {
            return [$onChain, self::at(ZoneId::Chain)];
        }

        foreach ($board->players() as $seatIndex => $player) {
            foreach ($player->zones() as $zone) {
                // 128 — voir `#public` : la main et les decks ne sont jamais visités, donc jamais
                // à masquer.
                if (!$zone->id->isPubliclyVisible()) {
                    continue;
                }

                $card = $zone->find($instanceId);
                if ($card !== null) {
                    return [$card, self::at($zone->id, $seatIndex)];
                }
            }
        }

        foreach ($board->battlefields() as $index => $battlefield) {
            // 107.2 — le carton du Battlefield lui-même, qui porte ses propres capacités
            // (`Grove of the God-Willow`). Voir `#grammaire` pour pourquoi ce n'est pas
            // `battlefield:`.
            if ($battlefield->card->instanceId === $instanceId) {
                return [$battlefield->card, self::at(ZoneId::BattlefieldZone, $index)];
            }

            // 141.1.a.1 — l'autre Location d'une unité sur le Board.
            $unit = $battlefield->units->find($instanceId);
            if ($unit !== null) {
                return [$unit, self::at(ZoneId::Battlefield, $index)];
            }
        }

        return null;
    }
}
