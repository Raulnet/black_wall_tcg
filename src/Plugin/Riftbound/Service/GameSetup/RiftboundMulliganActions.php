<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * Les actions que la règle 117 ouvre à un siège — **énumérées**, et non validées après coup.
 *
 * C'est `docs/getdesign.md` §12.12 pris au mot pour la seule attente qui ait un producteur : le
 * front ne reçoit pas « tu peux écarter jusqu'à deux cartes » à interpréter, il reçoit la liste
 * des décisions possibles et en rejoue une par son identifiant. Une main de quatre cartes en ouvre
 * onze — un keep, quatre singletons, six paires — ce qui est exactement ce que
 * `riftbound:mulligan:oracle` rejoue pour mesurer l'écart d'une politique à son plafond. La même
 * énumération sert donc à jouer et à mesurer, ce qui est la seule façon que les deux restent
 * comparables.
 *
 * **L'identifiant d'une action est le nom de la politique qui l'aurait prise** — `declared:0,2`,
 * `declared:none` — et cela n'est pas une coquetterie : une partie mesurée doit pouvoir nommer la
 * stratégie qui l'a jouée, et `MulliganPolicyCatalog` sait relire ce nom. Un siège humain produit
 * donc une trace de la même forme qu'un siège CPU, comparable à lui.
 *
 * Onze est un maximum plutôt qu'un nombre : 117.1 dit « up to two cards **in their hand** », donc
 * une main plus courte en ouvre moins. Rien ne peut réduire une main d'ouverture aujourd'hui, ce
 * qui est précisément pourquoi le calcul est écrit au lieu d'être constant — un jour où quelque
 * chose le fera, personne ne pensera à revenir ici.
 */
final readonly class RiftboundMulliganActions
{
    public const TYPE = 'mulligan';

    /**
     * Toutes les décisions que 117.1 autorise sur une main de cette taille, dans un ordre stable :
     * garder d'abord, puis les cartes seules, puis les paires.
     *
     * L'ordre compte pour une raison sans rapport avec les règles : deux exécutions de la même
     * graine doivent produire le même document, sans quoi un diff de snapshot montrerait ce qu'un
     * générateur a ordonné plutôt que ce que la partie a fait.
     *
     * @return list<array{id: string, type: string, setAside: list<int>}>
     */
    public function forHandSize(int $handSize): array
    {
        $actions = [$this->describe([])];

        for ($first = 0; $first < $handSize; $first++) {
            $actions[] = $this->describe([$first]);
        }

        for ($first = 0; $first < $handSize; $first++) {
            for ($second = $first + 1; $second < $handSize; $second++) {
                $actions[] = $this->describe([$first, $second]);
            }
        }

        return $actions;
    }

    /**
     * La décision que désigne un identifiant — **refusée s'il ne figure pas dans la liste**.
     *
     * La vérification est une appartenance à l'énumération et non une revalidation de la règle, et
     * c'est le point : la légalité a été établie une fois, en construisant la liste. Reparser les
     * positions pour les recontrôler ici produirait une seconde implémentation de 117.1, qui
     * finirait par diverger de la première.
     *
     * @throws SessionActionRefusedException
     */
    public function decisionFor(string $actionId, int $handSize): MulliganDecision
    {
        foreach ($this->forHandSize($handSize) as $action) {
            if ($action['id'] === $actionId) {
                return new MulliganDecision($actionId, $action['setAside']);
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal action for this seat right now.', $actionId),
            '117.1',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * L'identifiant canonique d'une mise à l'écart — **le même pour un humain et pour une IA**.
     *
     * C'est ce qui rend le journal comparable, et il a fallu une ligne fausse à l'écran pour le
     * voir : le chemin CPU consignait le *nom de sa politique* comme action, si bien qu'une
     * décision de machine et une décision de joueur ne parlaient pas le même vocabulaire — et que
     * la ligne se lisait « unplayable_first_turn par unplayable_first_turn ». Une action est ce
     * qui a été fait ; la stratégie qui l'a choisie se dit ailleurs.
     *
     * @param list<int> $setAside
     */
    public function idFor(array $setAside): string
    {
        return (new DeclaredMulliganPolicy($setAside))->name();
    }

    /**
     * @param list<int> $setAside
     *
     * @return array{id: string, type: string, setAside: list<int>}
     */
    private function describe(array $setAside): array
    {
        return [
            'id' => $this->idFor($setAside),
            'type' => self::TYPE,
            'setAside' => $setAside,
        ];
    }
}
