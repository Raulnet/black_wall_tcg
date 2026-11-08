<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La famille d'un effet** — le vocabulaire fermé que la guideline §4 nomme « *famille d'effet* » et que
 * `docs/etude/variables.md` (ch. 5) illustre (« *removal, draw, ramp, protect…* »). Il nomme ; il ne classe
 * aucune carte (c'est `CardClassifier`, E2 2.3, qui lit {@see self::ofEffect()} et nulle part ailleurs).
 *
 * <a id="du-dictionnaire"></a>
 * ## La liste sort du dictionnaire
 *
 * Chaque cas est composé d'`id` d'`Resources/Knowledge/EffectDictionary.json` (41 effets), et chaque effet y
 * cite sa règle dans sa `description` : une famille n'a pas de règle à elle, elle a les règles de ses effets.
 * **Chaque effet du dictionnaire est dans exactement une famille, ou dans la liste nommée des non classés**
 * (`#non-classes`) — un test le compte. Le côté d'un effet n'est PAS une famille : « *kill* » est un `removal`
 * qu'il vise mes unités ou les siennes, et c'est {@see Side} qui dit lesquelles.
 *
 * <a id="non-classes"></a>
 * ## Les non classés, et pourquoi
 *
 * Quinze effets ne portent pas de famille par eux-mêmes ; {@see self::ofEffect()} leur répond `unclassified`,
 * jamais une famille par défaut :
 *
 * - `burn_out` (432) — une procédure que le jeu impose, jamais une instruction qu'une carte choisit ;
 * - `attach` (435), `detach` (436) — lient deux objets ; la famille est celle de ce qui s'attache ;
 * - `reveal` (425) — l'information seule, aucun état ne change (425.1.b) ;
 * - `return` — un rebond plateau → main **ou** une récursion défausse → main : la famille dépend de la zone
 *   d'origine, que le nœud porte et que le dictionnaire ne sépare pas ;
 * - `discard` (423), `exhaust` (415), `spend_buff` (702.2.b) — un coût sur soi aussi souvent qu'une
 *   perturbation de l'adversaire (415.3.a, 423.3) ;
 * - `replace` (439) — un jeton à la place d'un objet, ni création nette ni retrait net ;
 * - `play` (420), `hide` (422) — la famille est celle de la carte jouée ou cachée ;
 * - `place_in_zone`, `recycle` (417) — la famille dépend de la zone et de la position ;
 * - `skip` (444) — la famille dépend de l'événement remplacé par rien ;
 * - `swap_values` (434) — un échange de deux valeurs, ni gain ni perte par lui-même.
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas, ou déplacer un effet d'une famille à une autre, change la classification de cartes déjà
 * indexées : c'est une **montée de version de l'index général** (section `classification`, E2 1.5), jamais une
 * retouche. Un effet ajouté au dictionnaire sans être rangé ici fait lever {@see self::ofEffect()}.
 */
enum EffectFamily: string
{
    /** `deal_damage` (418), `kill` (429), `banish` (428) — un objet endommagé ou retiré du plateau. */
    case Removal = 'removal';

    /** `draw` (414) — des cartes du Main Deck vers la main. */
    case Draw = 'draw';

    /** `add_resource` (430), `channel` (431), `gain_xp` (730.1) — les trois `type: RESOURCE` du dictionnaire. */
    case Ramp = 'ramp';

    /** `heal` (419), `prevent_damage` (438) — des dégâts retirés ou empêchés. */
    case Protect = 'protect';

    /** `buff` (427), `double` (433), `empower` (442) — un objet renforcé : compteur, valeur doublée, statut. */
    case Buff = 'buff';

    /** `counter` (426), `stun` (424), `disempower` (443) — une carte, une capacité ou un statut neutralisé. */
    case Disruption = 'disruption';

    /** `create_object` (440) — des objets nouveaux, directement dans leur zone. */
    case BoardPresence = 'board_presence';

    /** `move` (421–448), `recall` (456–460) — une unité ou un permanent déplacé sur le plateau. */
    case Movement = 'movement';

    /** `ready` (416), `take_additional_turn` (734) — le droit d'agir rendu : un objet prêt, un tour de plus. */
    case Tempo = 'tempo';

    /** `gain_control`, `lose_control` (189) — les deux côtés d'un changement de contrôleur. */
    case Control = 'control';

    /** `gain_point` (194.1.c), `win_game` (323.1) — des points, ou la partie. */
    case Score = 'score';

    /** `burn` — des cartes du dessus du Main Deck vers la défausse. */
    case Mill = 'mill';

    /** `predict` (437) — regarder le dessus du Main Deck, recycler et réordonner. */
    case Selection = 'selection';

    /** La réponse d'un effet ou d'une carte qu'aucune famille ne lit — `#non-classes`, comptée, jamais rangée. */
    case Unclassified = 'unclassified';

    /**
     * La table effet → famille, clefée par la valeur du cas — la seule, que {@see self::ofEffect()} lit.
     *
     * @var array<string, list<string>>
     */
    private const EFFECTS = [
        'removal' => ['deal_damage', 'kill', 'banish'],
        'draw' => ['draw'],
        'ramp' => ['add_resource', 'channel', 'gain_xp'],
        'protect' => ['heal', 'prevent_damage'],
        'buff' => ['buff', 'double', 'empower'],
        'disruption' => ['counter', 'stun', 'disempower'],
        'board_presence' => ['create_object'],
        'movement' => ['move', 'recall'],
        'tempo' => ['ready', 'take_additional_turn'],
        'control' => ['gain_control', 'lose_control'],
        'score' => ['gain_point', 'win_game'],
        'mill' => ['burn'],
        'selection' => ['predict'],
        'unclassified' => [
            'burn_out', 'attach', 'detach', 'reveal', 'return', 'discard', 'exhaust', 'spend_buff',
            'replace', 'play', 'hide', 'place_in_zone', 'recycle', 'skip', 'swap_values',
        ],
    ];

    /**
     * La famille d'un `id` d'`EffectDictionary.json` ; `unclassified` pour un effet de `#non-classes`.
     *
     * @throws \InvalidArgumentException un effet que la table ne range pas — le dictionnaire a grandi sans elle
     */
    public static function ofEffect(string $effectId): self
    {
        foreach (self::EFFECTS as $family => $effects) {
            if (\in_array($effectId, $effects, true)) {
                return self::from($family);
            }
        }

        throw new \InvalidArgumentException(sprintf(
            'Effect "%s" is in no EffectFamily: rank it, or name it unclassified (an index version bump).',
            $effectId,
        ));
    }

    /**
     * Les `id` du dictionnaire qui composent ce cas — pour `unclassified`, la liste nommée `#non-classes`.
     *
     * @return list<string>
     */
    public function effects(): array
    {
        return self::EFFECTS[$this->value];
    }
}
