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
 * **La liste s'allonge par le bas, et elle vient de le faire.** La Main Phase (316.5) n'a aucune
 * structure définie : un joueur y prend autant d'actions discrétionnaires qu'il en est capable.
 * Jouer une carte n'en est toujours pas une — il y faut un coût à payer (444), une pile pour l'y
 * poser (325) et un exécuteur d'effets, dont aucun n'existe — mais les **deux capacités de la
 * 164.2** en sont : elles sont portées par une carte déjà sur le plateau, leur coût est la carte
 * elle-même, et ce qu'elles produisent va dans un Rune Pool que `Player` sait déjà tenir.
 *
 * Quatre familles, donc, et deux d'entre elles ne sont **pas des règles** :
 *
 * | Identifiant | Ce que c'est |
 * |---|---|
 * | `pass` | 305 — ne rien faire, et finir la phase |
 * | `rune:exhaust:{id}` | 164.2.a — épuiser une rune, ajouter 1 Energy |
 * | `rune:recycle:{id}` | 164.2.b — la recycler, ajouter 1 Power de son domaine |
 * | `rune:ready:{id}` | l'ANNULATION de la première |
 * | `rune:takeback:{id}` | l'ANNULATION de la seconde |
 *
 * Les deux annulations sont énumérées ici parce que le front ne dérive aucune légalité : il
 * rejoue une action que le serveur a listée (`docs/getdesign.md` §12.12). Elles portent le numéro
 * de la capacité qu'elles défont, jamais un numéro qui les autoriserait — voir
 * `RuneAbilities`, qui explique pourquoi une annulation n'est pas une règle.
 *
 * C'est pour ça que la classe énumère au lieu de rendre un booléen « le joueur peut passer » :
 * un booléen obligerait le navigateur à connaître le nom de l'action qu'il déclenche.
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

    /** Le préfixe des actions portées par une rune. Un identifiant, jamais une phrase. */
    public const RUNE = 'rune';

    /**
     * Ce que le siège attendu peut faire, dans l'ordre stable que le journal et l'écran lisent.
     *
     * `pass` reste **en tête** : c'est la seule action qui existe indépendamment du plateau, et
     * un ordre qui dépendrait du nombre de runes rendrait deux journaux incomparables.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>} $base
     *
     * @return list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string}>
     */
    public function forMainPhase(array $base = ['runes' => [], 'floating' => []]): array
    {
        $actions = [[
            'id' => RiftboundTurnEngine::PASS,
            'type' => self::TYPE,
            // Portée par l'action et pas seulement par l'attente : l'écran affiche une puce
            // `.rb-ruleref` à côté du bouton, donc ce que la règle 305 autorise doit être lisible
            // sur le bouton lui-même et pas seulement sur l'en-tête de la phase.
            'rule' => '305',
        ]];

        foreach ($base['runes'] as $rune) {
            // Une rune prête s'épuise (164.2.a) ; une rune épuisée ne se ré-épuise pas, elle se
            // reprend. Les deux ne sont donc jamais offertes ensemble, ce qui est aussi ce qui
            // rend le clic gauche unique : l'écran n'a pas à choisir laquelle envoyer.
            $actions[] = $this->runeAction($rune, $rune['exhausted'] ? 'ready' : 'exhaust', '164.2.a');
            $actions[] = $this->runeAction($rune, 'recycle', '164.2.b');
        }

        foreach ($base['floating'] as $rune) {
            $actions[] = $this->runeAction($rune, 'takeback', '164.2.b');
        }

        return $actions;
    }

    /**
     * @param array<string, mixed> $rune
     *
     * @return array{id: string, type: string, rule: string, instanceId: string, cardId: string}
     */
    private function runeAction(array $rune, string $verb, string $rule): array
    {
        return [
            'id' => self::actionId($verb, (string) $rune['instanceId']),
            'type' => self::TYPE,
            'rule' => $rule,
            // Servis à côté de l'identifiant plutôt que déduits de lui : l'écran doit pouvoir
            // relier une action à la carte qu'il dessine sans découper une chaîne, et un
            // identifiant d'instance en contient déjà, des deux-points.
            'instanceId' => (string) $rune['instanceId'],
            'cardId' => (string) $rune['cardId'],
        ];
    }

    public static function actionId(string $verb, string $instanceId): string
    {
        return sprintf('%s:%s:%s', self::RUNE, $verb, $instanceId);
    }

    /**
     * Le verbe et l'instance d'une action de rune, ou `null` si ce n'en est pas une.
     *
     * `explode` **borné à trois**, et c'est la raison d'être de cette méthode : un identifiant
     * d'instance vaut `p0:rune-3:0`, il contient lui-même des deux-points, et une découpe non
     * bornée rendrait `p0` en croyant rendre l'instance entière.
     *
     * @return array{verb: string, instanceId: string}|null
     */
    public static function parse(string $actionId): ?array
    {
        $parts = explode(':', $actionId, 3);

        if (count($parts) !== 3 || $parts[0] !== self::RUNE) {
            return null;
        }

        return ['verb' => $parts[1], 'instanceId' => $parts[2]];
    }

    /**
     * Vérifie qu'un identifiant figure dans l'énumération — **appartenance, pas revalidation**.
     *
     * Même stance que `RiftboundMulliganActions::decisionFor()` : la légalité a été établie une
     * fois en construisant la liste, et la recontrôler ici produirait une seconde implémentation
     * de la 305 qui finirait par diverger. Le moteur revérifie derrière, mais il vérifie autre
     * chose — que le tour est bien à cette position-là.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>} $base
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegal(string $actionId, array $base = ['runes' => [], 'floating' => []]): void
    {
        foreach ($this->forMainPhase($base) as $action) {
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
