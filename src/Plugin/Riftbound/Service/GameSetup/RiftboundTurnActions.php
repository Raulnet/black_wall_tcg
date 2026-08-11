<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;

/**
 * Les actions qu'une phase du tour ouvre à un siège — le pendant de `RiftboundMulliganActions`
 * pour la seule attente que le tour produise aujourd'hui, la 410.1.
 *
 * **Une seule action, et c'est une mesure, pas un raccourci.** La Main Phase (316.5) n'a aucune
 * structure définie : un joueur y prend autant d'actions discrétionnaires qu'il en est capable.
 * Ce moteur n'en rend aucune possible — jouer une carte suppose un coût à payer (444), une pile
 * pour l'y poser (325) et un exécuteur d'effets, dont aucun n'existe — donc « ce dont il est
 * capable » vaut exactement la règle 305 : ne rien faire, et finir la phase.
 *
 * La liste s'allongera par le bas, jamais par une réécriture d'ici : le jour où jouer une carte
 * est une action, elle s'ajoute à côté de `pass`, qui reste ce qu'il est. C'est pour ça que la
 * classe énumère au lieu de rendre un booléen « le joueur peut passer » — le front rejoue une
 * action par son identifiant (`docs/getdesign.md` §12.12), et un booléen l'obligerait à connaître
 * le nom de l'action qu'il déclenche.
 *
 * **`pass` et non `main:pass`.** 305 termine « the current phase or step of the turn » : le jour
 * où un Closed State ou un Showdown offre le même geste, c'est la même action à une autre
 * position, pas une seconde. `RiftboundTurnEngine::PASS` porte l'identifiant.
 */
final readonly class RiftboundTurnActions
{
    public const TYPE = AwaitingKind::Discretionary->value;

    /**
     * Ce qu'on inscrit dans `decided_by` quand un siège CPU passe sa Main Phase.
     *
     * **Ce n'est pas le nom d'une stratégie, et c'est délibéré.** La colonne dit « ce qui a
     * répondu » (`.agent/database.md`) ; avec une seule action légale, rien n'a répondu — il n'y
     * avait pas de choix à faire. Y écrire un nom de politique laisserait croire qu'une décision a
     * été prise, et une mesure comparerait des stratégies là où elle ne compare rien. Le jour où la
     * Main Phase ouvrira une deuxième action, c'est le profil d'IA qui remplira ce champ, et cette
     * valeur disparaîtra d'elle-même du corpus des parties.
     */
    public const FORCED = 'only_legal_action';

    /**
     * Ce que le siège attendu peut faire, dans l'ordre stable que le journal et l'écran lisent.
     *
     * @return list<array{id: string, type: string, rule: string}>
     */
    public function forMainPhase(): array
    {
        return [[
            'id' => RiftboundTurnEngine::PASS,
            'type' => self::TYPE,
            // Portée par l'action et pas seulement par l'attente : l'écran affiche une puce
            // `.rb-ruleref` à côté du bouton, donc ce que la règle 305 autorise doit être lisible
            // sur le bouton lui-même et pas seulement sur l'en-tête de la phase.
            'rule' => '305',
        ]];
    }

    /**
     * Vérifie qu'un identifiant figure dans l'énumération — **appartenance, pas revalidation**.
     *
     * Même stance que `RiftboundMulliganActions::decisionFor()` : la légalité a été établie une
     * fois en construisant la liste, et la recontrôler ici produirait une seconde implémentation
     * de la 305 qui finirait par diverger. Le moteur revérifie derrière, mais il vérifie autre
     * chose — que le tour est bien à cette position-là.
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegal(string $actionId): void
    {
        foreach ($this->forMainPhase() as $action) {
            if ($action['id'] === $actionId) {
                return;
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal action in a Main Phase.', $actionId),
            '316.5.a',
        );
    }
}
