<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\TriggerListening;

/**
 * **La puissance remplaçable d'une carte, lue dans son artefact CardAst et ses caractéristiques imprimées** — la
 * propriété que `docs/etude/fiches/08-6-3-moteurs-de-conquete-et-puissance-remplacable.md` §4 point 2 range dans
 * l'index général : « *une carte […] qui crée de la puissance peu chère de façon répétée (effet `create` à faible
 * coût, répétable). Elle se lit dans l'AST (type d'effet, coût, cadence) et se fige au build.* » Pur et sans état :
 * aucun dictionnaire, aucune constante de coût — la borne est un paramètre.
 *
 * <a id="corps-bon-marche"></a>
 * ## Un corps bon marché — `08-6-3` §1
 *
 * « *une partie de la puissance engagée est remplaçable* » : une **unité** dont le coût en énergie est
 * **strictement** sous la médiane du coût en énergie des unités du corpus, que l'appelant mesure et passe
 * (`$corpusMedianEnergy`, publiée par le builder, E2 3.1) — « *sous la médiane du corpus* »
 * (`ReplaceablePower::CheapBody`). L'artefact ne porte pas le type d'une carte (le schéma : « *Printed
 * identity/cost/might/type live in the normalized card record* ») : une unité est ici une carte à **Might imprimée**
 * (`$might !== null`), seule à en porter une (`CardRiftbound::$might` : « *Only units have a printed might* » ; 143).
 * `$power`, la seconde dimension du coût, n'entre pas dans la borne, qui ne mesure que l'énergie.
 *
 * <a id="jetons-repetes"></a>
 * ## Des jetons répétés — `08-6-3` §1 et §4 point 2
 *
 * « *Viktor, qui crée à répétition des recrues à 1 coût* » : un nœud dont l'effet ({@see NodeEffect}) est de
 * {@see self::CREATING_EFFECTS} et dont l'objet créé est une **unité** (`token.cardTypeIds` porte `unit`), sous une
 * capacité dont la cadence ({@see Cadence}) est `repeatable` (376) ou `recurring` (382). Le chemin entre la
 * capacité et le nœud suit la liste fermée de `ResourceSourceReader::EDGES` (`ResourceSourceReader#chemin`) : une
 * arête qui change le sens (un mode, un remplacement, une capacité différée, une capacité accordée à d'autres)
 * ne rend rien.
 *
 * Un `triggered` dont **chaque** événement est de `ResourceSourceReader::ONCE_FOR_ITSELF` sur le sujet `self` ne se
 * répète pas : l'objet qui quitte le plateau en devient un nouveau (124) — « *When you play me, create…* » crée
 * une fois.
 *
 * <a id="priorite"></a>
 * ## Les deux à la fois
 *
 * Une unité bon marché qui produit aussi des jetons répétés rend `repeatable_tokens` : c'est la définition même de
 * la fiche (« *crée de la puissance peu chère de façon répétée* »), dont le corps bon marché n'est que la forme
 * minimale.
 *
 * <a id="illisible"></a>
 * ## Un artefact illisible rend `none`, jamais une levée
 *
 * Un nœud inconnu n'est ni une capacité ni un nœud de création : la descente le traverse sans rien en tirer, et un
 * nœud de création qu'il sépare de sa capacité a une arête hors de la liste. Un objet créé sans type lisible (une
 * copie, `copySource`) n'est pas une unité connue. Aucun de ces cas n'invente une puissance.
 */
final readonly class ReplaceablePowerReader
{
    /**
     * Les effets de `EffectDictionary.json` qui créent un objet — `create_object` (440, le nœud `create_token` de la
     * grammaire sous son alias {@see NodeEffect::ALIASES}). `replace` (type `CREATE_OBJECT` lui aussi) en est
     * écarté : il crée un jeton **à la place** d'un objet qu'il bannit, sans rien ajouter au plateau.
     *
     * @var list<string>
     */
    public const CREATING_EFFECTS = ['create_object'];

    /** Les genres d'`AbilityNode` de tête (`Cadence#genre`, `Cadence#sans-cadence`). */
    private const ABILITY_KINDS = [
        'triggered', 'activated', 'static', 'replacement', 'spell_effect', ...Cadence::WITHOUT_CADENCE,
    ];

    /**
     * @param array<mixed> $artifact           un artefact CardAst entier, tel que `riftbound:ast:generate` l'écrit
     * @param int          $energy             le coût en énergie imprimé de la carte
     * @param int|null     $power              le coût en puissance imprimé — `#corps-bon-marche`, non lu
     * @param int|null     $might              la Might imprimée, `null` hors des unités
     * @param int          $corpusMedianEnergy la médiane du coût en énergie des unités du corpus
     */
    public function read(
        array $artifact,
        int $energy,
        ?int $power,
        ?int $might,
        int $corpusMedianEnergy,
    ): ReplaceablePower {
        $nodeEffect = new NodeEffect();
        $isCreation = static function (array $node) use ($nodeEffect): bool {
            /** @var array<string, mixed> $node */
            return \in_array($nodeEffect->of($node), self::CREATING_EFFECTS, true);
        };

        foreach (ArtifactNodeWalk::targets($artifact, $isCreation) as $hit) {
            if (self::createsUnit($hit['node']) && self::repeats($hit['frames'])) {
                return ReplaceablePower::RepeatableTokens;
            }
        }

        return null !== $might && $energy < $corpusMedianEnergy ? ReplaceablePower::CheapBody : ReplaceablePower::None;
    }

    /** @param array<string, mixed> $node */
    private static function createsUnit(array $node): bool
    {
        $types = \is_array($node['token'] ?? null) ? ($node['token']['cardTypeIds'] ?? null) : null;

        return \is_array($types) && \in_array('unit', $types, true);
    }

    /**
     * `#jetons-repetes` — le chemin suit la liste fermée, et la capacité la plus proche se répète.
     *
     * @param list<array{pointer: string, node: array<string, mixed>, key: string}> $frames
     */
    private static function repeats(array $frames): bool
    {
        $abilities = array_keys(array_filter(
            $frames,
            static fn (array $frame): bool => \in_array($frame['node']['kind'] ?? null, self::ABILITY_KINDS, true),
        ));
        if ([] === $abilities) {
            return false;
        }
        foreach (\array_slice($frames, $abilities[0]) as $frame) {
            $kind = $frame['node']['kind'] ?? null;
            if (!\in_array((\is_string($kind) ? $kind : '') . '.' . $frame['key'], ResourceSourceReader::EDGES, true)) {
                return false;
            }
        }
        $ability = $frames[$abilities[\count($abilities) - 1]]['node'];

        return match (Cadence::ofAbilityKind((string) $ability['kind'])) {
            Cadence::Repeatable => true,
            Cadence::Recurring => !self::onceForItself($ability['trigger'] ?? null),
            default => false,
        };
    }

    /** `#jetons-repetes`, 124 — chaque événement écouté ne survient qu'une fois pour l'objet lui-même. */
    private static function onceForItself(mixed $trigger): bool
    {
        $events = TriggerListening::events($trigger);
        foreach ($events as $event) {
            $subjects = TriggerListening::subjectsFor($trigger, $event);
            $itself = [] !== $subjects && [] === array_filter(
                $subjects,
                static fn (array $subject): bool => 'self' !== ($subject['object'] ?? null),
            );
            if (!\in_array($event, ResourceSourceReader::ONCE_FOR_ITSELF, true) || !$itself) {
                return false;
            }
        }

        return [] !== $events;
    }
}
