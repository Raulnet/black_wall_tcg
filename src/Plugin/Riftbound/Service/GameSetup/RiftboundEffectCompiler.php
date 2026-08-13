<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;

/**
 * **L'artefact CardAst d'une carte → ce que le moteur exécutera en résolvant** (340.1, 359.3.d).
 *
 * La frontière entre le corpus et le moteur, exactement là où `RiftboundPlayableCards` tient déjà
 * celle du coût : `Game/` est une fonction pure d'un plateau et ne lit aucun corpus, donc c'est ici
 * que l'arbre compilé devient un `CompiledEffect` que `EffectExecutor` sait dérouler.
 *
 * C'est la décision d'architecture de la task-04, tranchée le 2026-08-12 : **le CardAst est la
 * source unique**, le PHP est le dictionnaire d'exécution — un handler par `effectId`, jamais un
 * par carte, et aucun texte de carte n'est jamais relu à runtime.
 *
 * <a id="tout-ou-rien"></a>
 * ## Compiler, c'est refuser
 *
 * L'essentiel de cette classe n'est pas ce qu'elle construit mais ce qu'elle **rejette**. La 340.1
 * demande d'exécuter les effets « *in their entirety* » : une carte à moitié comprise doit être
 * injouable, pas jouable et à moitié résolue. Chaque refus est donc nommé
 * (`EffectCompilationRefusal`) et compté (`riftbound:effects:coverage`), la contrepartie runtime de
 * la discipline `SILENT_DISCARD` du pipeline hors ligne.
 *
 * La règle qui gouverne tout le reste : **un champ non représenté doit être nul**. Un nœud `action`
 * du CardAst porte onze champs que `EffectStep` ne porte pas ; si l'un d'eux est renseigné, la
 * carte est refusée. Sans ce garde-fou, « channel 1 rune **exhausted** » (`Mobilize`) channelerait
 * une rune prête en prétendant avoir suivi la carte — le défaut exact que le refus rend impossible.
 *
 * <a id="permissifs"></a>
 * ## Les mots-clefs ignorés, et pourquoi ce n'est pas « ceux marqués Permissive »
 *
 * Trois mots-clefs sont ignorés plutôt que de rendre la carte injouable, et le critère n'est pas
 * l'étiquette du règlement mais une garantie qu'il donne : **le mot-clef n'ajoute que des façons ou
 * des moments de jouer la carte, et n'ajoute rien à sa résolution.** Ne pas l'implémenter retire
 * donc des coups légaux, sans jamais rendre une résolution fausse.
 *
 * | Mot-clef | La garantie, mot pour mot |
 * |---|---|
 * | `action` (806.1) | Permissive — « *can be played during showdowns on any player's turn* » |
 * | `reaction` (813.1) | Permissive — 813.3 : « *does not alter the function of any instruction… It is **only** Permission* » |
 * | `hidden` (811) | 811.3 : « *Instead of being hidden, a card with Hidden may be played for its cost as normal, at its normal timing with no restrictions on targeting.* » |
 *
 * **`hidden` n'est pas qualifié de Permissive par le règlement**, et il est quand même ici : la
 * 811.3 donne la même garantie sous une autre forme. Ce qui manque est l'action discrétionnaire
 * **Hide** (811.1.c) et le chemin « joué depuis face cachée » (811.1.d), pas la carte — décision
 * Raulnet du 2026-08-13, écartée nommément dans `.agent/roadmap.md`.
 *
 * **`quick_draw` (819.1) est le contre-exemple qui fixe le critère.** Il est *lui aussi* marqué
 * Permissive, et il n'a rien à faire dans cette liste : la 819.1 en fait également un **Triggered
 * Ability keyword**, donc il ajoute quelque chose à ce qui se passe. « Marqué Permissive » aurait
 * été le mauvais critère ; « n'ajoute rien à la résolution » est le bon.
 *
 * De même `legion` (812.1) est un **Dependent Keyword** — « *If you have played another card this
 * turn, this card gains [Text]* » — donc il conditionne une capacité et ne permet rien.
 */
final readonly class RiftboundEffectCompiler
{
    /**
     * Voir `#permissifs`. Trois valeurs, chacune avec la règle qui la justifie, et le critère écrit
     * à côté pour qu'une quatrième ne s'ajoute pas par ressemblance.
     */
    private const IGNORED_KEYWORDS = ['action', 'reaction', 'hidden'];

    /**
     * Les champs d'un nœud `action` que `EffectStep` ne porte pas, et qui doivent donc être nuls
     * (`#tout-ou-rien`).
     *
     * `target` en fait partie **en plus** du contrôle par `needsTarget()` : un effet qui ne cible
     * pas peut quand même porter un filtre de cible dans l'artefact (le `channel` de `Mobilize`
     * vise « a rune »), et c'est une restriction que rien n'appliquerait.
     */
    private const UNREPRESENTED_FIELDS = [
        'target', 'source', 'fromZone', 'toZone', 'resource', 'domain',
        'attribute', 'attributeB', 'enterExhausted', 'ignoresCost', 'costReduction',
    ];

    public function __construct(
        private RiftboundCardAstReader $ast,
    ) {
    }

    public function compile(string $cardId): EffectCompilation
    {
        $artifact = $this->ast->read($cardId);

        if ($artifact === null || !is_array($artifact['abilities'] ?? null)) {
            return EffectCompilation::refused(EffectCompilationRefusal::NoArtifact, $cardId);
        }

        try {
            return EffectCompilation::executable($this->fromAbilities($artifact['abilities']));
        } catch (EffectNotCompilable $refusal) {
            return EffectCompilation::refused($refusal->refusal, $refusal->detail);
        }
    }

    /**
     * @param array<mixed> $abilities
     *
     * @throws EffectNotCompilable
     */
    private function fromAbilities(array $abilities): ?CompiledEffect
    {
        $steps = [];

        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'malformed');
            }

            $kind = is_string($ability['kind'] ?? null) ? $ability['kind'] : 'malformed';

            if ($kind === 'keyword') {
                $this->assertIgnorableKeyword($ability);

                continue;
            }

            if ($kind !== 'spell_effect') {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $kind);
            }

            $steps = [...$steps, ...$this->fromSpellEffect($ability)];
        }

        // Aucune instruction : la carte est exécutable et n'a rien à exécuter (`EffectCompilation`).
        return $steps === [] ? null : new CompiledEffect($steps);
    }

    /**
     * Voir `#permissifs`.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function assertIgnorableKeyword(array $ability): void
    {
        $keywordId = is_string($ability['keywordId'] ?? null) ? $ability['keywordId'] : 'malformed';

        if (!in_array($keywordId, self::IGNORED_KEYWORDS, true)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, $keywordId);
        }

        // Un mot-clef paramétré (`[Accelerate 2]`, `[Empower 1]`) ne peut pas être « seulement une
        // permission » : sa valeur dit quelque chose que rien n'appliquerait. Aucun des trois n'en
        // prend aujourd'hui, et ce contrôle est ce qui le vérifie plutôt que de le supposer.
        if (($ability['value'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, $keywordId . ':valued');
        }
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @return list<EffectStep>
     *
     * @throws EffectNotCompilable
     */
    private function fromSpellEffect(array $ability): array
    {
        // 356/357 — un coût additionnel change ce qu'il faut payer, pas ce qui résout, et rien dans
        // cette tranche ne sait le demander.
        if (($ability['additionalCost'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'additional_cost');
        }

        // Le champ s'appelle « permissive » mais porte aussi `legion` (812.1), qui est Dependent.
        // Refuser tout ce qui n'est pas vide est donc le choix mesuré : aucun sort du périmètre n'en
        // porte, et supposer que le nom dit la vérité coûterait une capacité conditionnelle ignorée.
        $permissive = $ability['permissiveKeywordIds'] ?? [];
        if (is_array($permissive) && $permissive !== []) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedKeyword,
                implode('+', array_map(strval(...), $permissive)),
            );
        }

        return $this->flatten($ability['effect'] ?? null);
    }

    /**
     * 359.3.d — « *from top to bottom of the rules text* » : un `sequence` s'aplatit dans l'ordre.
     *
     * @return list<EffectStep>
     *
     * @throws EffectNotCompilable
     */
    private function flatten(mixed $node): array
    {
        if (!is_array($node)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'malformed');
        }

        $kind = is_string($node['kind'] ?? null) ? $node['kind'] : 'malformed';

        if ($kind === 'sequence') {
            $steps = [];
            foreach (is_array($node['steps'] ?? null) ? $node['steps'] : [] as $step) {
                $steps = [...$steps, ...$this->flatten($step)];
            }

            return $steps;
        }

        if ($kind !== 'action') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $kind);
        }

        return [$this->step($node)];
    }

    /**
     * Un nœud `action` → un `EffectStep`, ou un refus nommé.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function step(array $node): EffectStep
    {
        $effectId = is_string($node['effectId'] ?? null) ? $node['effectId'] : 'malformed';
        $effect = ExecutableEffect::handlerFor($effectId);

        if ($effect === null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, $effectId);
        }

        // 756 sans producteur : le handler existe, la cible ne peut pas être choisie.
        if ($effect->needsTarget()) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId);
        }

        foreach (self::UNREPRESENTED_FIELDS as $field) {
            if (($node[$field] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.' . $field);
            }
        }

        if (($node['_unparsedContext'] ?? []) !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnparsedContext, $effectId);
        }

        return new EffectStep($effect, $this->amount($node, $effect));
    }

    /**
     * Le nombre, qui doit être une **constante**.
     *
     * Tout le reste — `binary`, `count`, `stat_ref`, `chosen_amount` — est une dérivation du
     * plateau ou du texte, donc un `UnsupportedNode` : `Right of Conquest` (« draw 1 for each
     * battlefield you or allies control ») est refusée ici et pas ailleurs.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function amount(array $node, ExecutableEffect $effect): ?int
    {
        $amount = $node['amount'] ?? null;

        if ($amount === null) {
            if ($effect->needsAmount()) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effect->value . '.amount:null');
            }

            return null;
        }

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                is_array($amount) && is_string($amount['kind'] ?? null) ? $amount['kind'] : 'malformed',
            );
        }

        if (!$effect->takesAmount()) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effect->value . '.amount');
        }

        return $amount['amount'];
    }
}
