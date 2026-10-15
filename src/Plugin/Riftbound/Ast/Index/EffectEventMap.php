<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Lecture de `Resources/Knowledge/EffectEventMap.json` — la table effet → événement de
 * l'étape 12, dont chaque ligne porte son numéro de règle.
 *
 * Le lecteur ne juge rien : il rend ce que la table dit. Ce qu'elle ne dit pas — `relation:
 * none` — sort comme une liste vide, ce qui est la réponse citée et non un trou.
 *
 * `suppresses` n'est pas rendu par `produces()` et c'est le point : une carte qui contre ne
 * fournit pas `card_played`, elle l'empêche. Confondre les deux ferait d'un `Counter` un
 * fournisseur pour toutes les cartes qui se déclenchent sur un jeu de carte, soit l'inverse
 * exact de ce que la règle 426.1.b énonce.
 */
final readonly class EffectEventMap
{
    /** La valeur du champ `origin` d'un lien : l'événement ne survient que pour un objet SUR le plateau. */
    public const ORIGIN_BOARD = 'board';

    /** Les zones du plateau — la Base et les Battlefields ; toute autre origine ÉCRITE est hors plateau. */
    public const BOARD_ZONES = ['base', 'battlefield'];

    /** @var array<string, list<string>> effectId => événements produits */
    private array $produces;

    /** @var array<string, list<string>> effectId => événements supprimés */
    private array $suppresses;

    /** @var array<string, true> `effectId|eventId` des liens qui ne valent que pour un objet SUR le plateau */
    private array $boardOnly;

    public function __construct(string $path)
    {
        $payload = json_decode((string) file_get_contents($path), true);
        $links = \is_array($payload) && \is_array($payload['links'] ?? null) ? $payload['links'] : [];

        $produces = [];
        $suppresses = [];
        $boardOnly = [];
        foreach ($links as $link) {
            if (!\is_array($link) || !\is_string($link['effectId'] ?? null) || !\is_string($link['eventId'] ?? null)) {
                continue;
            }

            if ($link['relation'] === 'produces') {
                $produces[$link['effectId']][] = $link['eventId'];
                if (($link['origin'] ?? null) === self::ORIGIN_BOARD) {
                    $boardOnly[$link['effectId'] . '|' . $link['eventId']] = true;
                }
            } elseif ($link['relation'] === 'suppresses') {
                $suppresses[$link['effectId']][] = $link['eventId'];
            }
        }

        $this->produces = $produces;
        $this->suppresses = $suppresses;
        $this->boardOnly = $boardOnly;
    }

    /** @return list<string> ce que le VERBE produit, toutes origines confondues */
    public function produces(string $effectId): array
    {
        return $this->produces[$effectId] ?? [];
    }

    /**
     * <a id="origine"></a>
     * **Ce qu'un NŒUD produit, et pas seulement son verbe** — la réponse à « *qu'est-ce qui produit cet
     * événement ?* » que l'index et le plafond lisent tous deux (task-233).
     *
     * ```
     * 383.2.c.3. If a Game Object has a Triggered Ability whose condition is the Game Object leaving the
     *            board, such a Triggered Ability is processed immediately before the Game Object changes zones.
     * ```
     *
     * `left_board` est le premier événement qui dépend de l'ORIGINE de l'objet et non du seul verbe : un
     * `return` depuis le plateau le produit, un `return` depuis la trash non ; un `kill` toujours (429.1 : un
     * permanent va du plateau à la trash) ; le `banish` d'une unité oui, celui du dessus du Main Deck de
     * `Runeblade Anvil` non. La table le dit par `origin: board` sur la ligne ; ce lecteur lit l'origine
     * écrite sur le nœud — `fromZone`, sinon `target.zone`, la précédence de `InteractionIndexBuilder#fromzone`
     * — et retire l'événement quand elle nomme une zone hors plateau. Une origine **non écrite** est le
     * plateau : c'est le cas de tous les `kill`, des coûts `return` et de `Pack of Wonders`.
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    public function producedBy(string $effectId, array $node): array
    {
        $origin = self::origin($node);
        if ($origin === null || \in_array($origin, self::BOARD_ZONES, true)) {
            return $this->produces($effectId);
        }

        return array_values(array_filter(
            $this->produces($effectId),
            fn (string $eventId): bool => !isset($this->boardOnly[$effectId . '|' . $eventId]),
        ));
    }

    /** @return list<string> */
    public function suppresses(string $effectId): array
    {
        return $this->suppresses[$effectId] ?? [];
    }

    /**
     * La zone d'où le nœud prend son objet, quand il l'écrit — `fromZone` d'abord, `target.zone` ensuite.
     *
     * @param array<string, mixed> $node
     */
    private static function origin(array $node): ?string
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];

        foreach ([$node['fromZone'] ?? null, $target['zone'] ?? null] as $zone) {
            if (\is_array($zone) && \is_string($zone['zoneId'] ?? null)) {
                return $zone['zoneId'];
            }
        }

        return null;
    }
}
