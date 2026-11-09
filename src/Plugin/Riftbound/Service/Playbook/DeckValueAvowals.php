<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;

/**
 * **Les huit aveux qu'un Playbook v2 porte en E2** (⚖️ E2-7, ADR 0168, task E2/3.3) : `plays` et les
 * sept données du deck de la guideline §5.2, chacune `measure: none` avec la phrase qui dit **ce qui
 * la fonderait** — la fiche de l'étude, l'échelle que E3 définit, les plans de E4.
 *
 * <a id="aveu"></a>
 * **La forme de l'aveu `archetype: underived`**, et pour la même raison : une valeur posée à la main
 * serait le seuil choisi que `PROJECT_GUIDELINES.md` interdit. Chaque phrase est propre à sa donnée —
 * un texte recopié sept fois ne dirait à aucun lecteur quelle task ou quelle fiche fonderait la valeur.
 *
 * Elles vivent ici et non dans {@see RiftboundPlaybookDeriver} parce que le dériveur porte déjà sa
 * provenance v1 sur une méthode au-delà des cinquante lignes : huit phrases de plus y noieraient la
 * sélection de chaîne, qui est son sujet.
 */
final class DeckValueAvowals
{
    public const MEASURE = 'none';

    public const PLAYS = 'Aveu (⚖️ E2-7) : aucun Play n\'est dérivé en E2 : la dérivation d\'un Play demande les '
        . 'Plays dédiés et l\'évaluateur (E3, E4). Le Playbook n\'en référence donc aucun, et le prior de plan, '
        . 'qui en part, reste un aveu lui aussi.';

    public const IMPORTANCE_CLASSES = 'Aveu (⚖️ E2-7) : les classes d\'importance sont la porte de dominance de '
        . 'l\'étage 1 (04-2-1 §8), ordonnées par archétype et objectif de position, sans nombre, à la granularité '
        . 'que 11-9-4 fixe. Elles supposent un archétype que cette dérivation ne fonde pas (voir l\'aveu '
        . 'archetype) : elles se dériveront avec les plans de E4, puis se confronteront aux scénarios scriptés.';

    public const COST_PRIORITY = 'Aveu (⚖️ E2-7) : la priorité des dimensions de coût est l\'étage 3 de la '
        . 'comparaison, en filet (08-6-2 §8) — un rang donné par l\'archétype, jamais des poids, qui ne s\'active '
        . 'que si les scénarios scriptés de E3 le montrent nécessaire. Aucun ne l\'a encore montré, et '
        . 'l\'archétype qui donnerait le rang n\'est pas fondé (voir l\'aveu archetype).';

    public const RIGIDITY = 'Aveu (⚖️ E2-7) : la rigidité du plan (rigide / souple / flexible) règle l\'écart '
        . 'entre les classes haute et basse du frein à l\'oscillation (note snapshot §9 bis, Q18 ; guideline '
        . '§3.3). Ce frein n\'agit que sur un portefeuille de plans, que E4 construit : sans plan dérivé, rien ne '
        . 'la mesure.';

    public const THETA = 'Aveu (⚖️ E2-7) : θ est la frontière de bande de pertinence qui découpe D(S) dans A(S), '
        . 'constante pour un deck en v1 (07-5-1 §8). L\'échelle de pertinence sur laquelle elle se pose est '
        . 'définie par E3 (l\'évaluateur, ses portes et D(S)) : avant elle aucune classe ne porte la frontière, '
        . 'et un nombre écrit ici serait un seuil choisi.';

    public const EPSILON = 'Aveu (⚖️ E2-7) : ε est la frontière de bande de plausibilité, absolue, qui borne la '
        . 'plage de continuations (06-4-3 §10, échelle en classes de 06-4-6). Cette échelle est définie par E3 : '
        . 'avant elle aucune classe ne porte la frontière, et la même forme que θ attend la même étape.';

    public const RISK_ATTITUDE = 'Aveu (⚖️ E2-7) : l\'attitude face au risque est une classe de l\'archétype du '
        . 'deck, jamais un réglage du profil d\'IA (07-5-4 §8). Les lectures du livre (menace au pire cas, '
        . 'premier entrant à l\'espérance) ne sont pas écrites ici à sa place : seul un archétype fondé peut les '
        . 'confirmer ou les déplacer, et cette dérivation n\'en fonde aucun (voir l\'aveu archetype).';

    public const PLAN_PRIOR = 'Aveu (⚖️ E2-7) : le prior de plan est l\'état initial du portefeuille que le '
        . 'mulligan compose — chaque Play de plays avec sa viabilité de départ (guideline §3.3). Il suppose des '
        . 'Plays référencés (aucun en E2, voir l\'aveu plays) et un archétype qui attribue les rôles, que cette '
        . 'dérivation ne fonde pas non plus (voir l\'aveu archetype) : il se dérivera avec les plans de E4.';

    /** La phrase de chaque donnée du deck, par clef de {@see DeckValues::KEYS} et dans son ordre. */
    public const DECK_VALUES = [
        'importanceClasses' => self::IMPORTANCE_CLASSES,
        'costPriority' => self::COST_PRIORITY,
        'rigidity' => self::RIGIDITY,
        'theta' => self::THETA,
        'epsilon' => self::EPSILON,
        'riskAttitude' => self::RISK_ATTITUDE,
        'planPrior' => self::PLAN_PRIOR,
    ];

    /**
     * `deckValues` d'un Playbook v2 en E2 : les sept clefs, toutes `null` — une donnée non fondée
     * s'écrit `null`, jamais absente ni posée par défaut.
     *
     * @return array<string, null>
     */
    public static function deckValues(): array
    {
        return array_fill_keys(DeckValues::KEYS, null);
    }

    /**
     * Les entrées de `derivedFrom.values` que la v2 ajoute : `plays`, puis une par donnée du deck.
     *
     * @return array<string, array{measure: string, derivation: string}>
     */
    public static function provenance(): array
    {
        $values = ['plays' => self::avowal(self::PLAYS)];
        foreach (DeckValues::KEYS as $key) {
            $values[$key] = self::avowal(self::DECK_VALUES[$key]);
        }

        return $values;
    }

    /** @return array{measure: string, derivation: string} */
    private static function avowal(string $derivation): array
    {
        return ['measure' => self::MEASURE, 'derivation' => $derivation];
    }
}
