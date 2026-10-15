<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * **Le rejeu d'une carte — une TRAJECTOIRE d'entité** : la sixième nature de `PROJECT_GUIDELINES.md` §5.2
 * (task-233, [ADR 0156](../../../../../docs/adr/0156-le-rejeu-d-une-carte-une-trajectoire-d-entite.md)).
 *
 * <a id="trajectoire"></a>
 * « *Ici on a toujours la même carte, qui change de zone* » (Raulnet, 2026-10-15). Une carte quitte une zone jouable
 * — la main, ou le plateau après son jeu — et y revient, donc son effet SE REFAIT : rendue en main puis rejouée, elle
 * est un **nouvel objet** (124) et sa déclenchée d'entrée repart ; rejouée depuis la trash, un sort **exécute** son
 * effet une seconde fois (351.2, 359.3.d). Ce qui varie n'est pas le concept mais **qui la déplace** :
 *
 * - **une AUTRE carte** — `Ekko, Ingenious` rend `Scuttle Crab` en main, `Pack of Wonders` rend `Bewitching Spirit`,
 *   `Fizz, Trickster` rejoue un sort depuis la trash, `Forge of the Future` recycle quatre cartes. Le dériveur ne pose
 *   qu'une question — « *quelles cartes faut-il tenir ensemble pour que ça arrive ?* » — donc il **assemble** : une
 *   clef `replay:`, deux bouts, une chaîne au sens de l'étape 12 ;
 * - **elle-même** — `Ekko, Recurrent` se recycle (« *Recycle me* »), un sort `[Flow]` se rejoue depuis la trash. Rien
 *   n'est à assembler : le fait tient sur **la carte seule** ({@see selfReplaysOf()}, ⚖️ n°5 C), et aucune clef n'est
 *   écrite pour lui — `degenerate` n'a plus à se poser, puisqu'aucune chaîne n'est tentée.
 *
 * <a id="zones-de-passage"></a>
 * **Les trois routes sont trois zones de PASSAGE de la trajectoire, pas trois concepts** — la clef nomme la zone
 * par laquelle la carte transite avant de redevenir jouable :
 *
 * | Clef | Le déplaceur | Ce qui se refait | Règle |
 * |---|---|---|---|
 * | `replay:hand:self` / `:either` | FOURNIT : un `return` vers la main d'un permanent, en effet ou payé en coût | la déclenchée d'entrée de l'écouteur, qui DEMANDE | 124, 108.7 |
 * | `replay:trash:spell` | DEMANDE : un `play` / `return` depuis la trash dont le filtre accepte un sort | l'effet entier du sort, qui FOURNIT par règle | 351.2, 359.3.d, 420.3 |
 * | `replay:trash:{unit,gear}:{discard,kill,burn}` | DEMANDE : le même, filtre unité / gear | ce que le permanent refait — inconnu tant qu'on ne sait pas lequel | 423.1, 429.1, 441.1 |
 * | `replay:deck` | FOURNIT : un `recycle` d'une autre carte depuis la trash ou le plateau ; le « *banish the top card … you may play that card* » de `Runeblade Anvil` | l'effet de la carte revenue, à un rang inconnu | 417.1, 417.5 |
 *
 * **Le côté du déplaceur n'est pas le même sur les trois routes, et c'est la règle qui le fixe** : sur la route main
 * et la route deck, la carte qui DÉPLACE fournit et la carte déplacée demande ; sur la route trash, c'est l'inverse —
 * la carte qui passe par la trash y va **par règle** (un sort, 351.2) ou **par un chemin que le deck écrit** (⚖️ n°3 C :
 * `discard` depuis la main, `kill` depuis le plateau, `burn` depuis le deck — les clefs `fills:*` que l'index portait
 * déjà), et c'est le rejoueur qui la réclame. Trois producteurs ne sont pas un producteur
 * (`InteractionIndexBuilder`) : la clef d'une unité porte son chemin.
 *
 * <a id="either"></a>
 * **Un `return` sans contrôleur se publie `either`, jamais `self`** (⚖️ n°2 A) : `Gust` rend « *a unit at a
 * battlefield* » — une des siennes ou une adverse. La clef existe pour que le tiroir la montre ; le dériveur ne
 * retient que `self`, faute de quoi il relierait deux sièges, ce que l'étape 12 interdit nommément.
 *
 * **Cette classe est la SEULE réponse à « *qui déplace quoi ?* »** — l'index l'écrit, le plafond la compte, le lien
 * la confronte. L'étape 12 a payé deux fois deux dérivations d'un même fait.
 */
final readonly class ReplayRoute
{
    public const PREFIX = 'replay:';

    public const HAND_SELF = 'replay:hand:self';

    public const HAND_EITHER = 'replay:hand:either';

    public const TRASH_SPELL = 'replay:trash:spell';

    public const DECK = 'replay:deck';

    /** Les trois chemins par lesquels un permanent arrive à la trash (⚖️ n°3 C) — l'effet de la clef `fills:`. */
    public const PATHS = ['discard', 'kill', 'burn'];

    /** Le côté DÉPLACEUR d'une clef : `provides` sur la main et le deck, `requires` sur la trash. */
    public const MOVER_PROVIDES = 'provides';

    public const MOVER_REQUIRES = 'requires';

    private const PERMANENTS = ['unit', 'gear'];

    private const REPLAYABLE = ['spell', 'unit', 'gear'];

    private const BOARD = ['base', 'battlefield'];

    public function __construct(private NodeEffect $nodeEffect)
    {
    }

    /** Une clef de la famille ? */
    public static function isReplayKey(string $key): bool
    {
        return str_starts_with($key, self::PREFIX);
    }

    /**
     * Quel bout d'une clef de rejeu porte le DÉPLACEUR — celui dont on compte les gestes pour le plafond.
     */
    public static function moverSide(string $key): string
    {
        return str_starts_with($key, self::PREFIX . 'trash:') ? self::MOVER_REQUIRES : self::MOVER_PROVIDES;
    }

    /**
     * Les clefs d'une unité ou d'un gear rejoué depuis la trash, une par chemin : `replay:trash:unit:kill`…
     *
     * @return list<string>
     */
    public static function trashPermanentKeys(string $type): array
    {
        return array_map(static fn (string $path): string => self::PREFIX . 'trash:' . $type . ':' . $path, self::PATHS);
    }

    /**
     * Chaque GESTE de déplacement que la carte porte : la clef, le bout où il la range, et combien d'objets il déplace.
     *
     * Lu capacité par capacité, parce que deux formes ne se voient qu'à cette maille : le `recycle that spell` de
     * `Fizz` (sa cible est le binding d'un `play` depuis la trash, donc une carte qui revient de la trash) et le
     * « *banish the top card … you may play that card* » de `Runeblade Anvil` (un `banish` et une permission sur son
     * binding, deux nœuds frères).
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<array{key: string, side: string, quantity: int, node: array<string, mixed>}>
     */
    public function movesOf(array $artifact): array
    {
        $moves = [];
        foreach ($this->abilitiesOf($artifact) as $ability) {
            $nodes = iterator_to_array($this->walk($ability), false);
            $origins = $this->bindingOrigins($nodes);
            $playable = $this->playableBindings($nodes);

            foreach ($nodes as $node) {
                foreach ($this->nodeMoves($node, $origins, $playable) as $move) {
                    $moves[] = $move;
                }
            }
        }

        return $moves;
    }

    /**
     * <a id="rejeu-de-soi"></a>
     * **La carte qui se déplace ELLE-MÊME** — un fait de la carte, jamais une chaîne (⚖️ n°5 C) : d'où elle part, par
     * quel geste, et si ce geste est payé en coût. `Ekko, Recurrent` se recycle en coût de son Deathknell (`deck`),
     * un sort `[Flow]` se rejoue depuis la trash (`trash`), `Vayne, Hunter` se rend en main (`hand`).
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<array{route: string, gesture: string, cost: bool}>
     */
    public function selfReplaysOf(array $artifact): array
    {
        $facts = [];
        foreach ($this->abilitiesOf($artifact) as $ability) {
            foreach ($this->walk($ability) as $node) {
                $fact = $this->selfReplay($node);
                if ($fact !== null) {
                    $facts[] = $fact;
                }
            }
        }

        return $facts;
    }

    /**
     * Les clefs qu'une carte porte **par ce qu'elle EST** et non par un geste : un sort passe par la trash par règle
     * (351.2) donc il fournit `replay:trash:spell` ; une unité ou un gear qui écoute sa propre entrée demande la route
     * main ; toute carte jouable demande la route deck (`replay:deck` : n'importe laquelle peut revenir au fond).
     *
     * @param array<string, mixed> $artifact
     * @param list<string>         $types    les types imprimés de la carte ({@see CardTypes})
     *
     * @return array{provides: list<string>, requires: list<string>}
     */
    public function cardKeys(array $artifact, array $types): array
    {
        $provides = \in_array('spell', $types, true) ? [self::TRASH_SPELL] : [];
        $requires = array_intersect($types, self::REPLAYABLE) !== [] ? [self::DECK] : [];

        if (array_intersect($types, self::PERMANENTS) !== [] && $this->listensToOwnEntry($artifact)) {
            $requires = [self::HAND_SELF, self::HAND_EITHER, ...$requires];
        }

        return ['provides' => $provides, 'requires' => $requires];
    }

    /**
     * Les clefs de la route trash qu'un chemin vers la trash FOURNIT (⚖️ n°3 C) — appelé par l'index là où il écrit
     * déjà `fills:{effet}:{côté}`, pour qu'un chemin soit exactement une clef qu'il portait.
     *
     * `discard` et `burn` sont du côté de l'acteur ; `kill` vaut `self` ou `either` (une carte qui tue l'une ou
     * l'autre peut tuer la sienne — mot pour mot le ⚖️ n°3), jamais `opponent`. Le type suit le filtre de la cible
     * quand il en nomme un.
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    public function pathKeys(string $effectId, string $side, array $node): array
    {
        $allowed = $effectId === 'kill' ? ['self', 'either'] : ['self'];
        if (!\in_array($effectId, self::PATHS, true) || !\in_array($side, $allowed, true)) {
            return [];
        }

        $types = array_intersect($this->filterTypes($node), self::PERMANENTS);
        $keys = [];
        foreach ($types === [] ? self::PERMANENTS : $types as $type) {
            $keys[] = self::PREFIX . 'trash:' . $type . ':' . $effectId;
        }

        return $keys;
    }

    /**
     * Ce nœud déplace-t-il la carte qui le porte ? — le déterminant `self` ET la référence `self` (383.4.a), la lecture
     * de `ChainLink::actsOnItself()` : `Temporal Breach` écrit `determiner: self` pour « *la* » carte bannie.
     *
     * @param array<string, mixed> $node
     */
    public static function movesItself(array $node): bool
    {
        $target = $node['target'] ?? null;
        if (!\is_array($target) || ($target['determiner'] ?? null) !== 'self') {
            return false;
        }

        $reference = $target['reference'] ?? null;

        return \is_array($reference) && ($reference['role'] ?? null) === 'self';
    }

    /**
     * Les types que le filtre de la cible du nœud nomme.
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    public function filterTypes(array $node): array
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $ids = \is_array($target['filter'] ?? null) ? ($target['filter']['cardTypeIds'] ?? null) : null;

        return \is_array($ids) ? array_values(array_filter($ids, is_string(...))) : [];
    }

    /**
     * Les gestes d'un nœud, dans son contexte de capacité.
     *
     * @param array<string, mixed>  $node
     * @param array<string, string> $origins  binding => zone d'où l'objet lié a été pris
     * @param array<string, true>   $playable bindings auxquels une permission `be_played` est donnée
     *
     * @return list<array{key: string, side: string, quantity: int, node: array<string, mixed>}>
     */
    private function nodeMoves(array $node, array $origins, array $playable): array
    {
        if (self::movesItself($node)) {
            return [];
        }

        $quantity = $this->quantity($node);
        $keys = match ($this->nodeEffect->of($node)) {
            'return' => $this->isFromTrash($node) ? $this->replayerKeys($node) : $this->handKeys($node),
            'play' => $this->isFromTrash($node) ? $this->replayerKeys($node) : [],
            'recycle' => $this->recyclesBack($node, $origins) ? [self::DECK] : [],
            'banish' => $this->banishesTopToPlay($node, $playable) ? [self::DECK] : [],
            default => [],
        };

        return array_map(
            static fn (string $key): array => [
                'key' => $key,
                'side' => self::moverSide($key),
                'quantity' => $quantity,
                'node' => $node,
            ],
            $keys,
        );
    }

    /**
     * La route main : un permanent rendu en main depuis le plateau — jamais depuis une autre zone, jamais un objet que
     * le filtre interdit d'être un permanent. `enemy` ne rejoue rien chez soi ; sans contrôleur, `either`.
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    private function handKeys(array $node): array
    {
        $origin = $this->origin($node);
        $destination = \is_array($node['toZone'] ?? null) ? ($node['toZone']['zoneId'] ?? null) : null;
        $types = $this->filterTypes($node);

        if (($origin !== null && !\in_array($origin, self::BOARD, true))
            || ($destination !== null && $destination !== 'hand')
            || ($types !== [] && array_intersect($types, self::PERMANENTS) === [])) {
            return [];
        }

        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $controller = \is_array($target['filter'] ?? null) ? ($target['filter']['controller'] ?? null) : null;

        return match ($controller) {
            'friendly' => [self::HAND_SELF],
            'enemy' => [],
            default => [self::HAND_EITHER],
        };
    }

    /**
     * La route trash, côté rejoueur : une clef par type que le filtre accepte — « *a card* » les accepte tous —, et
     * pour un permanent une par chemin. Une trash qui n'est que celle de l'adversaire ne rejoue rien de ce deck.
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    private function replayerKeys(array $node): array
    {
        $owner = $node['fromZone']['owner'] ?? null;
        if (\is_array($owner) && ($owner['role'] ?? null) === 'all_opponents') {
            return [];
        }

        $types = array_intersect($this->filterTypes($node), self::REPLAYABLE);
        $keys = [];
        foreach ($types === [] ? self::REPLAYABLE : $types as $type) {
            $keys = [...$keys, ...($type === 'spell' ? [self::TRASH_SPELL] : self::trashPermanentKeys($type))];
        }

        return $keys;
    }

    /**
     * La route deck par recyclage (417.1) : une AUTRE carte remise au fond de son deck depuis une zone d'où elle
     * revient — la trash ou le plateau. Le dessus du deck revu (« *look at the top 5 … recycle the rest* ») ne revient
     * de nulle part, une rune va au Rune Deck (417.1.b) : ni l'un ni l'autre n'est un rejeu.
     *
     * @param array<string, mixed>  $node
     * @param array<string, string> $origins
     */
    private function recyclesBack(array $node, array $origins): bool
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $types = $this->filterTypes($node);
        if (isset($target['fromAmong']) || ($types !== [] && array_intersect($types, self::REPLAYABLE) === [])) {
            return false;
        }

        $origin = $this->origin($node);
        if ($origin === null) {
            $reference = \is_array($target['reference'] ?? null) ? $target['reference'] : [];
            $binding = $reference['targetBindingId'] ?? null;
            $origin = \is_string($binding) ? ($origins[$binding] ?? null) : null;
        }

        if ($origin === null) {
            // Ni zone ni binding : un permanent nommé par son type ne peut être que sur le plateau.
            return array_intersect($types, self::PERMANENTS) !== [];
        }

        return $origin === 'trash' || \in_array($origin, self::BOARD, true);
    }

    /**
     * `Runeblade Anvil` — « *banish the top card of your Main Deck. Until your next Ending Phase, you may play that
     * card* » : un `banish` du dessus de son propre Main Deck dont le binding reçoit la permission `be_played`.
     *
     * @param array<string, mixed> $node
     * @param array<string, true>  $playable
     */
    private function banishesTopToPlay(array $node, array $playable): bool
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $zone = \is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $binding = $target['bindingId'] ?? null;

        return ($zone['zoneId'] ?? null) === 'main_deck'
            && ($zone['position'] ?? null) === 'top'
            && \is_string($binding)
            && isset($playable[$binding]);
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array{route: string, gesture: string, cost: bool}|null
     */
    private function selfReplay(array $node): ?array
    {
        $effect = $this->nodeEffect->of($node);
        $cost = !\is_string($node['effectId'] ?? null);

        if ($effect === 'alternate_play_cost') {
            return $this->isFromTrash($node) ? ['route' => 'trash', 'gesture' => $effect, 'cost' => true] : null;
        }

        if (!self::movesItself($node)) {
            return null;
        }

        return match ($effect) {
            'recycle' => ['route' => 'deck', 'gesture' => $effect, 'cost' => $cost],
            'return' => ['route' => $this->isFromTrash($node) ? 'trash' : 'hand', 'gesture' => $effect, 'cost' => $cost],
            'play' => $this->isFromTrash($node) ? ['route' => 'trash', 'gesture' => $effect, 'cost' => $cost] : null,
            default => null,
        };
    }

    /** @param array<string, mixed> $artifact */
    private function listensToOwnEntry(array $artifact): bool
    {
        $abilities = \is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($this->walk($abilities) as $node) {
            foreach (TriggerListening::subjectsFor($node['trigger'] ?? null, 'card_played') as $subject) {
                if (($subject['object'] ?? null) === 'self') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * La zone d'où chaque binding a été pris, pour qu'un geste qui le désigne plus loin sache d'où vient la carte —
     * le `recycle that spell` de Fizz vise le sort que son `play` a pris dans la trash.
     *
     * @param list<array<string, mixed>> $nodes
     *
     * @return array<string, string>
     */
    private function bindingOrigins(array $nodes): array
    {
        $origins = [];
        foreach ($nodes as $node) {
            $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
            $binding = $target['bindingId'] ?? null;
            $origin = $this->origin($node);
            if (\is_string($binding) && $origin !== null) {
                $origins[$binding] = $origin;
            }
        }

        return $origins;
    }

    /**
     * @param list<array<string, mixed>> $nodes
     *
     * @return array<string, true>
     */
    private function playableBindings(array $nodes): array
    {
        $bindings = [];
        foreach ($nodes as $node) {
            if (($node['operation'] ?? null) !== 'grant_permission' || ($node['permissionId'] ?? null) !== 'be_played') {
                continue;
            }

            $reference = $node['target']['reference'] ?? null;
            $binding = \is_array($reference) ? ($reference['targetBindingId'] ?? null) : null;
            if (\is_string($binding)) {
                $bindings[$binding] = true;
            }
        }

        return $bindings;
    }

    /** @param array<string, mixed> $node */
    private function isFromTrash(array $node): bool
    {
        return \is_array($node['fromZone'] ?? null) && ($node['fromZone']['zoneId'] ?? null) === 'trash';
    }

    /**
     * L'origine écrite : `fromZone`, sinon `target.zone` — la précédence de `InteractionIndexBuilder#fromzone`.
     *
     * @param array<string, mixed> $node
     */
    private function origin(array $node): ?string
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];

        foreach ([$node['fromZone'] ?? null, $target['zone'] ?? null] as $zone) {
            if (\is_array($zone) && \is_string($zone['zoneId'] ?? null)) {
                return $zone['zoneId'];
            }
        }

        return null;
    }

    /**
     * Combien d'objets le geste déplace : la quantité constante de la cible (« *up to 3* »), sinon un.
     *
     * @param array<string, mixed> $node
     */
    private function quantity(array $node): int
    {
        $quantity = \is_array($node['target'] ?? null) ? ($node['target']['quantity'] ?? null) : null;

        return \is_array($quantity) && ($quantity['kind'] ?? null) === 'constant' && \is_int($quantity['amount'] ?? null)
            ? max(1, $quantity['amount'])
            : 1;
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<mixed>
     */
    private function abilitiesOf(array $artifact): array
    {
        $abilities = \is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
        $effectText = \is_array($artifact['effectTextAbilities'] ?? null) ? $artifact['effectTextAbilities'] : [];

        return [...array_values($abilities), ...array_values($effectText)];
    }

    /**
     * @return \Generator<array<string, mixed>>
     */
    private function walk(mixed $node): \Generator
    {
        if (!\is_array($node)) {
            return;
        }

        if (!array_is_list($node)) {
            /** @var array<string, mixed> $node */
            yield $node;
        }

        foreach ($node as $value) {
            if (\is_array($value)) {
                yield from $this->walk($value);
            }
        }
    }
}
