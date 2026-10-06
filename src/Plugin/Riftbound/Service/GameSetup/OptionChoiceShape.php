<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **355.3 posée à un AUTRE siège — « *Each other player chooses Cards or Runes* »** (`Party
 * Favors`, ogn-071-298, task-148, ⚖️ n°3 option A).
 *
 * ```
 * 355.3.     For Spells and Abilities with a bulleted list of modes to choose from, make the
 *            appropriate choices now.
 * 355.10.d.2 … if there is only one valid choice, that choice is made.
 * ```
 *
 * <a id="un-mode-a-un-autre-siege"></a>
 * ## Une option nommée est un MODE, et « chaque autre joueur » est l'adversaire
 *
 * La grammaire écrit un nœud `choose_option` (un `chooser`, des `options`, un `bindingId`) suivi
 * de `for_each_choice` gardés chacun par UNE option. C'est une liste de branches que quelqu'un
 * tranche — la 355.3 —, donc le compilateur la SYNTHÉTISE en nœud `choice` à N modes avant tout
 * aplatissement, la stance de {@see PlacementShape} `#le-dessus-ou-le-dessous-est-un-mode` pour
 * « *top or bottom* » : l'arrêt `SuspensionStage::Mode` (schéma 1.30), l'identifiant
 * `mode:{rang}:{k}` et la politique `first_mode` servent tels quels. **Aucun schéma ne monte.**
 *
 * **Le `chooser` décide à QUI la question se pose** : `controller` la laisse au contrôleur
 * (337.1), `all_opponents` la pose à l'adversaire — la 485 n'en met qu'un en face, donc « *each
 * other player* » est UN siège (355.10.d.2) et « *for each player that chooses X* » est LA
 * branche qu'il a prise. Le nœud synthétisé porte `askedTo: opponent`, que
 * {@see \App\Plugin\Riftbound\Game\Effect\ModeQuestion::$askedToAnOpponent} recopie.
 *
 * <a id="toi-et-ce-joueur"></a>
 * ## « *you and that player each …* » est « *each player …* » en Duel
 *
 * Chaque branche écrit deux pas jumeaux — l'un fait par le contrôleur, l'autre par le joueur
 * CHOISI (`source.role: chosen_player`). En Duel ce sont les deux sièges, donc les deux pas se
 * lisent comme UN pas accompli par CHAQUE joueur (`each_player`, 411.1, 303.2.a) — le lecteur
 * que `The Papertree` et `Invert Timelines` ont écrit. Un `chosen_player` qui n'a pas son jumeau
 * du contrôleur est refusé par son nom : il ne se réduit à rien que ce moteur sache faire
 * accomplir.
 *
 * <a id="le-moment"></a>
 * ## ⚠️ L'ÉCART NOMMÉ : la question se pose à l'étape 2, et la carte la pose à la résolution
 *
 * « *Each other player chooses* » est une instruction du texte, donc un choix fait en
 * RÉSOLUTION ; un mode de la 355.3 se tranche à l'étape 2, pendant que l'item est Pending. Le ⚖️
 * n°3 a retenu le mode — un arrêt de plus pour une carte que deux listes jouent aurait été un
 * dixième arrêt pour la même question —, et ce qui change est un MOMENT : l'adversaire décide
 * avant que le sort ne soit finalisé, donc avant la fenêtre de la 359.3.c. Aucune carte du corpus
 * ne réagit à ce choix ; le jour où une le ferait, c'est ici qu'il faudra regarder.
 *
 * <a id="ivern"></a>
 * ## Une option RÉEMPLOYÉE est une valeur par branche
 *
 * `Ivern, Friend to All` (unl-177-219) choisit un TAG et le RÉEMPLOIE plus loin (« *I gain that
 * tag* », task-185) : chaque branche porte le même pas, écrit avec SA valeur — « choisir Poro, puis
 * gagner le tag choisi » et « gagner Poro » sont la même instruction (477.1.a,
 * {@see \App\Plugin\Riftbound\Game\Effect\GainTagInstruction}). Tout autre réemploi garde son refus
 * nommé par l'usage (`choose_option:chosen_option:{usage}`).
 */
final class OptionChoiceShape
{
    public const KIND = 'choose_option';

    /** La clef que le nœud `choice` synthétisé porte pour dire à qui la question se pose. */
    public const ASKED_TO = 'askedTo';

    public const OPPONENT = 'opponent';

    private const FOR_EACH = 'for_each_choice';

    private const CHOSEN_PLAYER = 'chosen_player';

    /**
     * Le nœud tel quel, ou le `choice` qu'il décrit (`#un-mode-a-un-autre-siege`).
     *
     * @throws EffectNotCompilable
     */
    public static function synthesize(mixed $node): mixed
    {
        if (!is_array($node) || ($node['kind'] ?? null) !== 'sequence' || !is_array($node['steps'] ?? null)) {
            return $node;
        }

        $steps = array_values($node['steps']);
        $first = $steps[0] ?? null;

        if (!is_array($first) || ($first['kind'] ?? null) !== self::KIND) {
            return $node;
        }

        $askedTo = self::askedTo($first);
        $binding = $first['bindingId'] ?? null;
        $options = is_array($first['options'] ?? null) ? array_values($first['options']) : [];

        if (!is_string($binding) || count($options) < 2) {
            throw self::refuse('shape');
        }

        $branches = array_fill_keys(array_map(strval(...), $options), []);

        foreach (array_slice($steps, 1) as $step) {
            if (!is_array($step)) {
                throw self::refuse('shape');
            }

            // 477.1.a (task-185) — « *I gain THAT tag* » (`#ivern`) : le pas qui RÉEMPLOIE l'option
            // choisie devient, dans chaque branche, le même pas écrit avec SA valeur.
            if (self::grantsTheChosenTag($step, $binding)) {
                foreach (array_keys($branches) as $option) {
                    $branches[$option][] = [...$step, 'grantedTag' => (string) $option];
                }

                continue;
            }

            if (($step['kind'] ?? null) !== self::FOR_EACH) {
                throw self::refuse(self::usageOf($step, $binding));
            }

            $option = $step['matchingOption'] ?? null;

            if (($step['choiceBindingId'] ?? null) !== $binding || !is_string($option)
                || !array_key_exists($option, $branches)
            ) {
                throw self::refuse('for_each_choice:binding');
            }

            $branches[$option] = [...$branches[$option], ...self::inner($step['effect'] ?? null, $binding, $askedTo)];
        }

        return [
            'kind' => 'choice',
            'modes' => array_map(
                static fn (array $branch): array => ['kind' => 'sequence', 'steps' => $branch],
                array_values($branches),
            ),
            'modeRestriction' => null,
            self::ASKED_TO => $askedTo,
        ];
    }

    /**
     * @param array<string, mixed> $first
     *
     * @throws EffectNotCompilable
     */
    private static function askedTo(array $first): ?string
    {
        $role = is_array($first['chooser'] ?? null) ? ($first['chooser']['role'] ?? null) : null;

        return match ($role) {
            'controller' => null,
            'all_opponents' => self::OPPONENT,
            default => throw self::refuse('chooser:'.(is_string($role) ? $role : 'shape')),
        };
    }

    /**
     * Les pas d'une branche, jumeaux « toi / ce joueur » fondus en un pas de CHAQUE joueur
     * (`#toi-et-ce-joueur`).
     *
     * @return list<array<string, mixed>>
     *
     * @throws EffectNotCompilable
     */
    private static function inner(mixed $effect, string $binding, ?string $askedTo): array
    {
        if (!is_array($effect)) {
            throw self::refuse('for_each_choice:effect');
        }

        $steps = ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? array_values($effect['steps'])
            : [$effect];
        $kept = [];

        for ($i = 0, $n = count($steps); $i < $n; $i++) {
            $step = $steps[$i];

            if (!is_array($step)) {
                throw self::refuse('for_each_choice:effect');
            }

            $next = $steps[$i + 1] ?? null;

            if ($askedTo === self::OPPONENT && is_array($next) && self::areTwins($step, $next, $binding)) {
                $step['source'] = ['role' => 'each_player'];
                $kept[] = $step;
                $i++;

                continue;
            }

            if (self::isChosenPlayer($step['source'] ?? null, $binding)) {
                throw self::refuse('chosen_player:'.(is_string($step['effectId'] ?? null) ? $step['effectId'] : 'shape'));
            }

            $kept[] = $step;
        }

        return $kept;
    }

    /**
     * Deux pas identiques au champ près, l'un par le contrôleur, l'autre par le joueur choisi.
     *
     * @param array<string, mixed> $mine
     * @param array<string, mixed> $theirs
     */
    private static function areTwins(array $mine, array $theirs, string $binding): bool
    {
        $role = is_array($mine['source'] ?? null) ? ($mine['source']['role'] ?? null) : null;

        if ($role !== 'controller' || !self::isChosenPlayer($theirs['source'] ?? null, $binding)) {
            return false;
        }

        unset($mine['source'], $theirs['source']);

        return $mine == $theirs;
    }

    private static function isChosenPlayer(mixed $source, string $binding): bool
    {
        return is_array($source)
            && ($source['role'] ?? null) === self::CHOSEN_PLAYER
            && ($source['targetBindingId'] ?? null) === $binding;
    }

    /**
     * 477.1.a — `modifier grant_tag` dont le tag est l'option CHOISIE à ce nœud (`#ivern`).
     *
     * @param array<string, mixed> $step
     */
    private static function grantsTheChosenTag(array $step, string $binding): bool
    {
        $granted = is_array($step['grantedTag'] ?? null) ? $step['grantedTag'] : [];

        return ($step['kind'] ?? null) === 'modifier' && ($step['operation'] ?? null) === 'grant_tag'
            && ($granted['role'] ?? null) === 'chosen_option' && ($granted['targetBindingId'] ?? null) === $binding;
    }

    /**
     * Ce qu'un pas qui n'est PAS une branche fait du choix — `#ivern`.
     *
     * @param array<string, mixed> $step
     */
    private static function usageOf(array $step, string $binding): string
    {
        $encoded = json_encode($step);
        $reused = is_string($encoded) && str_contains($encoded, '"'.$binding.'"');

        if (!$reused) {
            return 'sequence';
        }

        $usage = $step['operation'] ?? $step['effectId'] ?? $step['kind'] ?? null;

        return 'chosen_option:'.(is_string($usage) ? $usage : 'shape');
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, self::KIND.':'.$detail);
    }
}
