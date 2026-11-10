<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **Ce qu'un terme a le droit de lire** — la matière d'un terme de l'évaluateur, une entrée par source
 * ({@see EvaluationTerm::inputs()}).
 *
 * <a id="aucun-poids"></a>
 * ## Aucun cas pour les poids, par construction
 *
 * `heuristic_weights` n'est pas une entrée : « *une feature est une lecture, un poids est une opinion* » (guideline
 * §6.1, RFT-IA-004). Un terme qui lirait un poids rendrait une opinion déguisée en lecture ; ce type ne sait donc pas
 * le nommer, et aucun terme ne peut le déclarer. Le profil d'IA n'arrive qu'à l'étage 4 de la comparaison, sur des
 * termes déjà calculés — jamais en amont d'un terme.
 */
enum TermInput: string
{
    /**
     * Les lectures d'état de {@see \App\Plugin\Riftbound\Game\Decision\Scoring\StateReading}, sur ce que les cases du
     * siège lui montrent (`PublicFacts`, et sa propre main sous `own_hand`) — la seule entrée d'un stock.
     */
    case Readings = 'readings';

    /** Les pas successifs de {@see \App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory} — la matière d'un flux. */
    case PublicHistory = 'public_history';

    /**
     * Ce que le siège sait au-delà des faits : la {@see \App\Plugin\Riftbound\Game\Decision\Belief\Knowledge} (les
     * hypothèses de plans adverses, la plage) et la classification des cartes publiques que porte le contexte.
     */
    case Knowledge = 'knowledge';

    /** L'index compilé du deck du siège : les usages de chaque carte, Play et étape servis (guideline §5.3). */
    case DeckIndex = 'deck_index';

    /** Le Playbook v2 du deck du siège : les Plays épinglés, leurs étapes et leurs tours clés (guideline §5.2). */
    case Playbook = 'playbook';

    /**
     * Les paramètres du mode ({@see \App\Plugin\Riftbound\Game\ModeParameters}) et son horloge
     * ({@see \App\Plugin\Riftbound\Game\Clock\ModeClock}).
     */
    case Mode = 'mode';

    /** L'espace de décision `D(S)` et les lignes que l'arbitre a jouées sur copie — ce que l'évaluateur seul ignore. */
    case DecisionSpace = 'decision_space';

    /** L'audit de réponse de la porte 4, sur les ressources publiques adverses (guideline §7.1). */
    case ResponseAudit = 'response_audit';
}
