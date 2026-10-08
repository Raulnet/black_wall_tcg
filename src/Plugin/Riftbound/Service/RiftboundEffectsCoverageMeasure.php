<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;

/**
 * **Ce que le moteur sait jouer du corpus, MESURÉ une seule fois pour deux lecteurs.**
 *
 * <a id="jamais-deux-listes"></a>
 * ## Pourquoi ce service existe
 *
 * L'énumération du corpus, le classement par famille de refus et le compte des déclencheurs
 * inertes vivaient dans `RiftboundReportEffectCoverageCommand::measure()`, privés à la commande.
 * Le backlog des mécaniques (`app:mechanics:backlog`) doit compter **les mêmes cartes, les mêmes
 * familles et le même « inert »** que `riftbound:effects:coverage`, sinon les deux rapports
 * publieraient deux vérités sur un seul corpus. Les deux passent donc par ce service — c'est
 * `#jamais-deux-listes` posé sur une mesure plutôt que sur une offre.
 *
 * **La sortie de la couverture n'a pas bougé d'un caractère** en l'extrayant, et c'est un test
 * qui le dit plutôt qu'une intention ({@see \App\Tests\Plugin\Riftbound\Service\RiftboundEffectsCoverageMeasureTest}).
 *
 * <a id="deux-grains"></a>
 * ## Deux grains, et le second ne remplace pas le premier
 *
 * - `measure()` — le grain de la **CARTE** : `compile()` s'arrête au premier refus de la première
 *   capacité refusée. C'est ce que la couverture publie, et c'est la seule colonne comparable
 *   d'un rapport à l'autre ;
 * - `abilityVerdicts()` — le grain de la **CAPACITÉ** : chaque capacité de chaque liste
 *   (`abilities` et `effectTextAbilities`, 136) rend son propre verdict par
 *   {@see RiftboundEffectCompiler::inspectAbility()} `#inspecter`. Une carte à trois capacités
 *   rend trois motifs au lieu d'un, ce qui permet de dire « X est le SEUL obstacle de cette
 *   carte » — un **plafond**, jamais une promesse (⚖️ n°1 de la task-77).
 *
 * Rien n'est mis en cache : les deux méthodes relisent les artefacts. Un balayage complet coûte
 * une seconde et une mesure qui se souvient d'un corpus régénéré entre deux appels serait pire
 * qu'un balayage lent.
 */
final readonly class RiftboundEffectsCoverageMeasure
{
    private const CORPUS = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
    private const DICTIONARY = '/src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json';

    public function __construct(
        private RiftboundEffectCompiler $compiler,
        // Le MÊME lecteur que le compilateur, injecté à côté plutôt que traversé : énumérer les
        // capacités d'une carte demande l'artefact, et ouvrir une porte sur celui du compilateur
        // en ferait un passe-plat que tout autre appelant emprunterait ensuite.
        private RiftboundCardAstReader $ast,
        private string $projectDir,
    ) {
    }

    /**
     * Le corpus normalisé, une entrée par carte — vide quand le fichier est illisible, ce dont
     * l'appelant tire un diagnostic plutôt qu'un résultat.
     *
     * @return list<array<string, mixed>>
     */
    public function corpus(): array
    {
        $decoded = json_decode((string) @file_get_contents($this->projectDir . self::CORPUS), true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, is_array(...)));
    }

    /**
     * @param list<array<string, mixed>> $cards
     *
     * @return array{
     *     effects: list<array{id: string, status: string, rule: string|null}>,
     *     playable: list<array{cardId: string, name: string, type: string, steps: list<string>}>,
     *     effectFree: list<string>,
     *     refusals: array<string, array<string, int>>,
     *     refusedCards: array<string, list<string>>,
     *     inert: array<string, array<string, int>>,
     *     inertCards: array<string, list<string>>,
     *     inertInstructions: array<string, list<string>>,
     *     totals: array{corpus: int, playable: int, effectFree: int, refused: int, inert: int, inertInstruction: int}
     * }
     */
    public function measure(array $cards): array
    {
        $playable = [];
        $effectFree = [];
        $refusals = [];
        $refusedCards = [];
        $inert = [];
        $inertCards = [];
        $inertInstructions = [];

        foreach ($cards as $card) {
            $cardId = (string) ($card['id'] ?? '');
            $compilation = $this->compiler->compile($cardId);

            if (!$compilation->isExecutable) {
                $reason = (string) $compilation->refusal?->value;
                $detail = (string) $compilation->detail;
                $refusals[$reason][$detail] = ($refusals[$reason][$detail] ?? 0) + 1;
                $refusedCards[$reason][] = $cardId;

                continue;
            }

            foreach ($compilation->inertTriggers as $neutralised) {
                $case = $neutralised->producer->value;
                $event = $neutralised->event->value;
                $inert[$case][$event] = ($inert[$case][$event] ?? 0) + 1;

                if (!in_array($cardId, $inertCards[$case] ?? [], true)) {
                    $inertCards[$case][] = $cardId;
                }
            }

            // 419.3.c (task-203) — la sœur du déclencheur inerte, à l'échelle d'une INSTRUCTION
            // (`CompiledEffect` `#les-instructions-inertes`) : la carte s'exécute, une de ses phrases ne fait rien.
            $instructions = $compilation->effect?->inertInstructions() ?? [];

            if ($instructions !== []) {
                $inertInstructions[$cardId] = $instructions;
            }

            // 355.3 — une carte MODALE compile un effet ; lequel est une décision de son
            // contrôleur à l'étape 2 (`ModeQuestion`). La compter « exécutable sans rien exécuter »
            // dirait qu'elle n'a rien à faire, ce qui est faux : elle en a plusieurs, et cette
            // colonne compte des COMPILATIONS, qui ne dépendent d'aucun plateau.
            if ($compilation->effect === null && $compilation->mode === null) {
                $effectFree[] = $cardId;

                continue;
            }

            $playable[] = [
                'cardId' => $cardId,
                'name' => (string) ($card['name'] ?? $cardId),
                'type' => implode('+', array_column($card['classification']['cardTypes'] ?? [], 'id')),
                'steps' => $this->stepsOf($compilation),
            ];
        }

        foreach ($refusals as &$details) {
            arsort($details);
        }
        unset($details);
        ksort($refusals);

        foreach ($inert as &$events) {
            arsort($events);
        }
        unset($events);
        ksort($inert);
        ksort($inertCards);

        return [
            'effects' => $this->effectStatuses(),
            'playable' => $playable,
            'effectFree' => $effectFree,
            'refusals' => $refusals,
            'refusedCards' => $refusedCards,
            'inert' => $inert,
            'inertCards' => $inertCards,
            'inertInstructions' => $inertInstructions,
            'totals' => [
                'corpus' => count($cards),
                'playable' => count($playable),
                'effectFree' => count($effectFree),
                'refused' => count($cards) - count($playable) - count($effectFree),
                'inert' => count(array_unique(array_merge(...array_values($inertCards ?: [[]])))),
                'inertInstruction' => count($inertInstructions),
            ],
        ];
    }

    /**
     * **Le grain de la CAPACITÉ** — un verdict par capacité de chaque carte, les deux sections
     * confondues (136 : `abilities` porte le Rules Text, `effectTextAbilities` l'Effect Text, et
     * un lecteur qui n'en nommerait qu'une ne verrait que la moitié de la carte).
     *
     * `refusal` vaut `null` quand la capacité passe. **Une carte sans aucune capacité n'a aucune
     * ligne** : « elle n'a rien à refuser » est une réponse, et lui fabriquer une entrée vide en
     * ferait une carte qui bute sur rien de nommé.
     *
     * @param list<array<string, mixed>> $cards
     *
     * @return array<string, list<array{section: string, index: int, refusal: string|null, detail: string}>>
     *                                  clefé par identifiant de carte
     */
    public function abilityVerdicts(array $cards): array
    {
        $verdicts = [];

        foreach ($cards as $card) {
            $cardId = (string) ($card['id'] ?? '');
            $rows = [];

            foreach (AbilitySection::cases() as $section) {
                foreach ($this->abilitiesIn($cardId, $section) as $index => $_ability) {
                    $compilation = $this->compiler->inspectAbility($cardId, $index, $section);

                    $rows[] = [
                        'section' => $section->value,
                        'index' => $index,
                        'refusal' => $compilation->refusal?->value,
                        'detail' => (string) $compilation->detail,
                    ];
                }
            }

            if ($rows !== []) {
                $verdicts[$cardId] = $rows;
            }
        }

        return $verdicts;
    }

    /**
     * Le vocabulaire fermé des effets croisé avec les handlers écrits.
     *
     * **Trois états et non deux.** « Écrit mais inatteignable » est ce qui distingue un handler
     * manquant d'un producteur manquant : `DealDamage` est écrit et testé, et aucun sort ne peut
     * être compilé dessus tant que la 355.8 n'a pas de producteur. Les fondre ferait croire qu'il
     * reste vingt-quatre handlers à écrire là où il en reste zéro et un choix de cible à offrir.
     *
     * @return list<array{id: string, status: string, rule: string|null}>
     */
    public function effectStatuses(): array
    {
        $rows = [];

        foreach ($this->dictionaryIds() as $effectId) {
            $handler = ExecutableEffect::handlerFor($effectId);

            $rows[] = [
                'id' => $effectId,
                'status' => match (true) {
                    $handler === null => 'sans handler',
                    // 702.2.b (task-151) — un buff ne se dépense qu'en COÛT qui désigne ; un pas nu
                    // reste refusé (`RiftboundEffectCompiler` `#spend-buff-nest-pas-une-instruction`),
                    // et « exécutable » le dirait jouable partout.
                    $handler === ExecutableEffect::SpendBuff => 'écrit, en coût seulement (702.2.b)',
                    $handler->needsTarget() => 'écrit, inatteignable (355.8)',
                    default => 'exécutable',
                },
                'rule' => $handler?->rule(),
            ];
        }

        return $rows;
    }

    /**
     * Les identifiants du dictionnaire d'effets, triés — le vocabulaire fermé lui-même.
     *
     * @return list<string>
     */
    public function dictionaryIds(): array
    {
        $decoded = json_decode((string) @file_get_contents($this->projectDir . self::DICTIONARY), true);
        $effects = is_array($decoded) && is_array($decoded['effects'] ?? null) ? $decoded['effects'] : [];

        $ids = [];
        foreach ($effects as $effect) {
            if (is_array($effect) && is_string($effect['id'] ?? null)) {
                $ids[] = $effect['id'];
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * Les capacités d'une section, lues sur l'artefact — `[]` quand il n'y en a aucune, ce qui est
     * le cas des 460 cartes sans Effect Text.
     *
     * @return array<int, mixed>
     */
    private function abilitiesIn(string $cardId, AbilitySection $section): array
    {
        // 477.2.a (task-169) — une capacité ACCORDÉE n'est pas une section imprimée : elle est
        // écrite dans le pas qui l'accorde, et son verdict est celui de la capacité qui le porte.
        if ($section === AbilitySection::Granted) {
            return [];
        }

        $artifact = $this->ast->read($cardId);
        $key = $section === AbilitySection::EffectText ? 'effectTextAbilities' : 'abilities';
        $abilities = is_array($artifact[$key] ?? null) ? $artifact[$key] : [];

        /** @var array<int, mixed> $indexed */
        $indexed = array_values($abilities);

        return $indexed;
    }

    /**
     * Les modes s'impriment `mode:0(return)`, dans l'ordre où la carte les écrit : ce sont les
     * instructions de CHAQUE branche, et rien n'y est aplati en une seule liste — un lecteur qui
     * sommerait les pas d'une carte modale compterait un effet qu'elle n'exécute jamais en entier.
     *
     * @return list<string>
     */
    private function stepsOf(EffectCompilation $compilation): array
    {
        if ($compilation->mode !== null) {
            return array_map(
                static fn (int $rank, array $labels): string => 'mode:' . $rank . '(' . implode(',', $labels) . ')',
                array_keys($compilation->mode->modes),
                $compilation->mode->modes,
            );
        }

        $effect = $compilation->effect;

        if ($effect === null) {
            return [];
        }

        return array_map(
            // 108.2 — le label du PAS : une destination fait partie de l'instruction, donc de son
            // nom ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#le-label-dun-pas`).
            static fn (object $step): string => $step->label(),
            $effect->steps,
        );
    }
}
