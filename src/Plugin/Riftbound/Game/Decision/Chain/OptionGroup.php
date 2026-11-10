<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;

/**
 * **La clef de regroupement d'une action** — guideline §7.2, Q26 (`docs/etude/fiches/07-bilan.md`) : un niveau
 * ({@see GroupingLevel}) et ce qui, à ce niveau, rend deux actions indiscernables pour la décision.
 *
 * <a id="porte-ne-lit-pas"></a>
 * ## Il porte une clef, il ne la calcule pas
 *
 * Ce type ne lit ni l'index du deck ni la classification : `OptionGrouper` (E3/2.12) les lit et lui **donne** les
 * composantes. Les trois enums de la classification ({@see EffectFamily}, {@see Cadence}, {@see Side}) sont importés
 * comme **types de clef** et rien de plus — une chaîne libre laisserait passer une famille hors vocabulaire, et le
 * refus vivrait alors dans chaque appelant.
 *
 * <a id="clefs"></a>
 * ## La clef de chaque niveau, et sa normalisation
 *
 * | Niveau | Fabrique | Composantes |
 * |---|---|---|
 * | `mechanical_equivalence` | {@see self::mechanicalEquivalence()} | `card`, `paid`, `target` |
 * | `play_step` | {@see self::playStep()} | `play`, `step` |
 * | `classification` | {@see self::classification()} | `family`, `cadence`, `side` |
 * | `unclassified` | {@see self::unclassified()} | `card` |
 * | `pass` | {@see self::pass()} | aucune |
 *
 * <a id="normalisation"></a>
 * La normalisation du niveau (1) est celle de Q26 — « *runes identiques, cibles identiques, ordre indifférent* » :
 *
 * - `card` est l'identifiant de la **carte imprimée** (`ogn-043-298`), jamais celui d'une instance : deux exemplaires
 *   de Charm en main sont la même carte ;
 * - `paid` est le **multiensemble** des runes payées : chaque jeton dit ce qui rend une rune interchangeable avec une
 *   autre (2.12 le choisit — jamais un identifiant d'instance, qui séparerait deux runes identiques), la liste est
 *   **triée** (l'ordre de paiement est indifférent) et **garde ses doublons** (deux runes Calm ne sont pas une), puis
 *   jointe par `+` ; rien de payé est la chaîne vide ;
 * - `target` est la cible telle que l'offre la nomme, ou `null` pour une action sans cible — `null` et une cible
 *   sont deux clefs, et une cible vide se refuse plutôt que de se confondre avec l'absence.
 *
 * <a id="geste"></a>
 * Une quatrième composante, `gesture`, s'ajoute **quand l'appelant la donne** (E3/2.12) : le genre de l'action
 * (`move`, `hide`, `activate`, `add`, `undo`, `move_group`), sans lequel deux gestes différents sur la même carte et
 * le même lieu partageraient une clef. Q26 dit « *même carte, mêmes runes, même cible* » d'un **même geste**.
 *
 * Toute composante textuelle est rognée et refusée vide. Les autres niveaux ne normalisent rien d'autre : un
 * identifiant de Play ou d'étape est déjà un slug (`DeckIndexGuard`), un enum n'a qu'une forme.
 *
 * <a id="egalite"></a>
 * ## L'égalité est celle de `(niveau, clef)`
 *
 * {@see self::equals()} compare le niveau et la clef ; {@see self::id()} en est la forme textuelle stable, pour
 * indexer un tableau. Deux groupes de niveaux différents ne sont jamais égaux, même si leurs composantes coïncident :
 * la carte d'un groupe `unclassified` n'est pas la carte d'une équivalence mécanique.
 */
final readonly class OptionGroup
{
    /**
     * @param array<string, string|null> $key les composantes, dans l'ordre fixé par la fabrique de chaque niveau
     */
    private function __construct(
        public GroupingLevel $level,
        public array $key,
    ) {
    }

    /**
     * Q26 (1) — une même carte imprimée, payée par les mêmes runes, vers la même cible.
     *
     * `$gesture` (E3/2.12, `#geste`) est le **genre** de l'action quand ce niveau groupe autre chose qu'un `play` :
     * déplacer et cacher la même carte vers le même lieu, ou taper et recycler la même rune, sont deux gestes et non
     * une équivalence. Absent (`null`), la clef garde ses trois composantes de la 1.11.
     *
     * @param list<string> $paidRunes un jeton par rune payée, dans n'importe quel ordre (`#normalisation`)
     */
    public static function mechanicalEquivalence(
        string $printedCard,
        array $paidRunes,
        ?string $target,
        ?string $gesture = null,
    ): self {
        $runes = array_map(static fn (string $rune): string => self::component($rune, 'paid rune'), $paidRunes);
        sort($runes, \SORT_STRING);
        $key = [
            'card' => self::component($printedCard, 'printed card'),
            'paid' => implode('+', $runes),
            'target' => null === $target ? null : self::component($target, 'target'),
        ];
        if (null !== $gesture) {
            $key['gesture'] = self::component($gesture, 'gesture');
        }

        return new self(GroupingLevel::MechanicalEquivalence, $key);
    }

    /** Q26 (2) — l'étape `$stepId` du Play `$playId`. */
    public static function playStep(string $playId, string $stepId): self
    {
        return new self(GroupingLevel::PlayStep, [
            'play' => self::component($playId, 'play id'),
            'step' => self::component($stepId, 'step id'),
        ]);
    }

    /** Q26 (3) — la famille, la cadence et le côté d'un effet de l'index général. */
    public static function classification(EffectFamily $family, Cadence $cadence, Side $side): self
    {
        if (EffectFamily::Unclassified === $family) {
            throw new \InvalidArgumentException(
                'An unclassified card is grouped at the "unclassified" level, by card, never as a family.',
            );
        }

        return new self(GroupingLevel::Classification, [
            'family' => $family->value,
            'cadence' => $cadence->value,
            'side' => $side->value,
        ]);
    }

    /** Q26 (3), son reste — une carte que l'index général ne classe pas, seule dans son groupe. */
    public static function unclassified(string $printedCard): self
    {
        return new self(GroupingLevel::Unclassified, ['card' => self::component($printedCard, 'printed card')]);
    }

    /** 305 — passer. */
    public static function pass(): self
    {
        return new self(GroupingLevel::Pass, []);
    }

    /** `#egalite` — même niveau et même clef. */
    public function equals(self $other): bool
    {
        return $this->level === $other->level && $this->key === $other->key;
    }

    /** `#egalite` — la forme textuelle stable de `(niveau, clef)`, pour indexer un tableau. */
    public function id(): string
    {
        return json_encode(
            [$this->level->value, $this->key],
            \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE,
        );
    }

    /** Une ligne lisible : le niveau, puis chaque composante nommée. */
    public function label(): string
    {
        $parts = [];
        foreach ($this->key as $name => $value) {
            $parts[] = sprintf('%s=%s', $name, $value ?? 'none');
        }

        return [] === $parts ? $this->level->value : sprintf('%s (%s)', $this->level->value, implode(', ', $parts));
    }

    /** @throws \InvalidArgumentException une composante vide */
    private static function component(string $value, string $name): string
    {
        $trimmed = trim($value);
        if ('' === $trimmed) {
            throw new \InvalidArgumentException(sprintf('An option group key never has an empty %s.', $name));
        }

        return $trimmed;
    }
}
