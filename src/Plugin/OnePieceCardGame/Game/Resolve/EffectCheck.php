<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Cost\FieldCosts;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * E5-8 — BEFORE the state is touched, everything the effect names is checked to be known to this engine: the
 * artefact read (`resolved: true` at every node, no `_unparsed`), the window, its category, its restrictions, its
 * cost in a form `Cost/CostReading` pays, no duration, each instruction — its link, its verb and the form of it, its
 * selector, its condition. The first thing missing is the gap; none, and the effect is executed in full.
 *
 * <a id="l-ordre-des-causes"></a>
 * **The order of the causes**: what the artefact did not read comes first (`ast`), then what the artefact writes but
 * an executor cannot use (`ast` too: a `reveal` after a `look_at` with no source, an `add` with no `from` —
 * `decks.md`, questions 2 and 3), then what the engine does not execute yet
 * (`moteur`). An effect the compiler did not read is the compiler's gap, whatever its verbs.
 *
 * <a id="l-origine"></a>
 * **The origin the artefact already says** (fiche E5/3.6.27, E4/5.1.30): an `add` or a `play` with no `from` is no
 * `ast` gap when the artefact says where the card is by another field — a `character` added is a card of the field
 * (`LifeVerbForms#ajouter-a-la-vie`, the convention of `return`, `place` and `trash`), « this card » is the card
 * itself where it is (`ThisCardToHand#cette-carte`, `PlayForms`), and a prohibition (`cannot`) moves nothing, so it has
 * no origin to read.
 *
 * <a id="la-portee-d-un-si"></a>
 * **The reach of a « si »** (4.10.1, 4.10.2) is counted in CLAUSES, and a clause is read on the links of the
 * artefact: the instruction carrying the « si » and every instruction after it linked by `and` are ONE clause (ADR
 * 0259: « If …, add … and set it as active, and add … and rest it » — the condition failed, none of them happens);
 * any other link (`then`, a new sentence) starts the next clause. A condition that fails blocks its clause and the
 * clause after it, even a « puis » one (4.10.2, second sentence: « si 4.10.1 n'est pas résolu, la clause suivante ne
 * peut pas être appliquée »). Beyond that clause the rulebook says nothing (does a second « puis » apply?): an effect
 * whose condition has more than one clause after it is a gap, named, until the question is settled — UNLESS every
 * instruction beyond designates only by an anaphora what a blocked clause designated (« … negate the effect of up to 1
 * of your opponent's Characters and that Character cannot attack … »: « that Character », the actor of the
 * prohibition, is the Character the blocked « Then » clause did not designate). Both readings then give the same
 * state, and the engine, which blocks the rest, writes it (`moot()`).
 *
 * <a id="la-duree-partagee"></a>
 * **A duration printed once after « … and … »** (« negate the effect of up to 1 … and that Character cannot attack
 * until the end of your opponent's next turn »): when the artefact carries it on the LAST instruction only, an
 * invalidation of a card left without a duration (`Negations::ofCard()`) is an `ast` gap — what it lasts is printed,
 * and not where the executor reads it.
 *
 * <a id="l-alternative"></a>
 * **An alternative** (`choices`, « reveal up to 1 [X] or up to 1 card with … », 8.4.4 « effectuez l'un des choix »,
 * `Alternative`): an instruction with no verb whose branches are lists of instructions. The player of the effect
 * chooses a branch DURING the resolution, so before the state is touched EVERY branch must be executable — offering
 * only the ones the engine executes would make the choice for the player. The branches are read like the
 * instructions around them, the `ast` causes first (`astGap()` walks into them), the link that coordinates a branch
 * with the one before it (« or ») being the alternative's own; the first branch that has a gap gives it. A branch of
 * more than one instruction is a gap: where the resolution stands inside a branch is not written.
 */
#[Draft]
final readonly class EffectCheck
{
    private const array EFFECT = ['id', 'resolved', 'source', 'category', 'windows', 'restrictions', 'instructions',
        'cost'];
    private const array ACTIVATED = ['activate_main', 'main', 'counter'];
    /** What a card returned from the field does (`verbs()`). */
    public const string LEAVE = 'leave';
    /** `Cost/FieldCosts#mettre-ko` — the effect's COST K.O.s one of its player's Characters. */
    public const string KO_COST = 'ko_cost';

    public function __construct(private Conditions $conditions, private EffectActivation $activation)
    {
    }

    public function gap(CompiledEffect $effect): ?Gap
    {
        $node = $effect->node;
        $unread = $node->firstUnread();
        if (null !== $unread) {
            return Gap::ast('texte non lu par l\'AST', $unread);
        }

        $trigger = CompiledEffect::TRIGGER === $effect->section;

        return $this->astGap($effect) ?? self::sharedDuration($effect->instructions())
            ?? $this->effectGap($node, $trigger) ?? $this->instructionsGap($effect);
    }

    /**
     * The verbs the effect performs, in order — what another effect in play could prohibit or replace; a `return` of
     * a card of the field is followed by `leave`, what it makes that card do (`FieldVerbs#renvoyer`); a `ko` of a
     * Stage is that `leave` alone (`FieldVerbForms#ko-d-un-lieu`).
     *
     * @return list<string>
     */
    public static function verbs(CompiledEffect $effect): array
    {
        $verbs = [];
        foreach (self::flattened($effect->instructions()) as $instruction) {
            $verb = $instruction->string('verb');
            if (FieldVerbForms::stageKnockedOut($instruction)) { // ADR 0346: placed in the trash, nothing of a K.O.
                $verbs[] = self::LEAVE;
                continue;
            }
            if (null !== $verb) {
                $verbs[] = $verb;
            }
            $leaves = in_array($verb, [FieldVerbForms::RETURN, FieldVerbForms::PLACE, FieldVerbForms::TRASH,
                FieldVerbForms::ADD], true);
            if ($leaves && VerbForms::onField($instruction)) {
                $verbs[] = self::LEAVE;
            }
        }
        $cost = $effect->node->node('cost');
        $parts = null === $cost ? [] : CostReading::parts($cost);
        foreach (is_array($parts) ? $parts : [] as $part) {
            if (FieldCosts::KO_FIELD === $part->kind) { // Cost/FieldCosts#mettre-ko
                $verbs[] = self::KO_COST;
            }
        }

        return $verbs;
    }

    private function astGap(CompiledEffect $effect): ?Gap
    {
        $looked = false;
        foreach (self::flattened($effect->instructions()) as $instruction) {
            $verb = $instruction->string('verb');
            $target = $instruction->node('target');
            $anaphora = null !== $target?->string('refersTo');
            if ('reveal' === $verb && $looked && !$anaphora && null === $instruction->node('from')) {
                return Gap::ast('source d\'un `reveal` après un `look_at`', $instruction->id());
            }
            $placed = $anaphora || null !== $instruction->node('from') || self::originless($instruction);
            $don = in_array('don_card', $target?->strings('categories') ?? [], true);
            if ('add' === $verb && !$placed && !$don && !LifeVerbForms::fromField($instruction)) {
                return Gap::ast('`from` absent sur `add`', $instruction->id());
            }
            if (PlayForms::VERB === $verb && !$placed) {
                return Gap::ast('`from` absent sur `play`', $instruction->id());
            }
            $looked = $looked || 'look_at' === $verb;
        }

        return null;
    }

    /**
     * [L'origine](#l-origine) — an instruction that needs no `from`: « this card » (the card itself, where it is), or a
     * prohibition (`cannot`, which moves nothing).
     */
    private static function originless(Node $instruction): bool
    {
        return 'this' === $instruction->node('target')?->string('owner')
            || 'cannot' === $instruction->string('predicate');
    }

    /**
     * [La durée partagée](#la-duree-partagee) — an invalidation of a card with no duration followed by an instruction
     * that carries one: the duration printed once was not distributed.
     *
     * @param list<Node> $instructions
     */
    private static function sharedDuration(array $instructions): ?Gap
    {
        foreach ($instructions as $index => $instruction) {
            $next = $instructions[$index + 1] ?? null;
            if (Negations::ofCard($instruction) && null === $instruction->string('duration')
                && null !== $next?->string('duration')) {
                return Gap::ast('durée d\'un `negate` imprimée une fois après « … and … », portée par la seule '
                    . 'instruction suivante', $instruction->id());
            }
        }

        return null;
    }

    /**
     * The instructions in order, each alternative followed by the instructions of its branches, in order.
     *
     * @param list<Node> $instructions
     *
     * @return list<Node>
     */
    private static function flattened(array $instructions): array
    {
        $flat = [];
        foreach ($instructions as $instruction) {
            $flat[] = $instruction;
            foreach (Alternative::branches($instruction) as $branch) {
                array_push($flat, ...self::flattened($branch));
            }
        }

        return $flat;
    }

    /** `$trigger`: an effect of the `trigger` section, whose head keyword is not a keyword carried (10.1.5.1). */
    private function effectGap(Node $node, bool $trigger): ?Gap
    {
        $id = $node->id();
        $category = $node->string('category');
        if (!self::categoryKnown($node, $category)) {
            return Gap::engine(sprintf('effet de catégorie `%s`', $category ?? '?'), $id);
        }
        $keywords = array_map(
            static fn (Node $keyword): ?string => $keyword->string('keyword'),
            $node->nodes('effectKeywords'),
        );
        if ([] !== array_diff($keywords, $trigger ? ['trigger'] : [])) {
            return Gap::engine('mot-clef d\'effet porté par l\'effet', $id);
        }
        $cost = CostReading::gap($node);
        if (null !== $cost) {
            return $cost;
        }
        if (null !== $node->string('duration')) {
            return Gap::engine(sprintf('durée `%s` de l\'effet', $node->string('duration')), $id);
        }
        foreach ($node->nodes('restrictions') as $restriction) {
            $keyword = (string) $restriction->string('keyword');
            if (!in_array($keyword, Restrictions::KEYWORDS, true)) {
                return Gap::engine(sprintf('restriction `%s`', $keyword), $id);
            }
        }
        $extra = array_values(array_diff($node->filled(), [...self::EFFECT, 'effectKeywords']));

        return [] === $extra ? null : Gap::engine(sprintf('champ d\'effet `%s`', implode('`, `', $extra)), $id);
    }

    /**
     * `automatic`, and `activated` in the windows of 6.5.4.1 (`[Activation : Principale]`, an Event's `[Principale]`)
     * and of 7.1.3.1.2 (an Event's `[Contre]`).
     */
    private static function categoryKnown(Node $node, ?string $category): bool
    {
        if ('activated' !== $category) {
            return 'automatic' === $category;
        }
        $windows = array_map(static fn (Node $window): ?string => $window->string('keyword'), $node->nodes('windows'));

        return [] !== $windows && [] === array_diff($windows, self::ACTIVATED);
    }

    private function instructionsGap(CompiledEffect $effect): ?Gap
    {
        $instructions = $effect->instructions();
        if ([] === $instructions) {
            return Gap::engine('effet sans instruction', $effect->id());
        }
        $targets = [];
        foreach ($instructions as $index => $instruction) {
            $earlier = array_slice($instructions, 0, $index);
            $last = $index === count($instructions) - 1;
            $alternative = Alternative::is($instruction);
            $gap = $alternative ? $this->alternativeGap($instruction, $earlier) : match ($instruction->string('verb')) {
                EffectActivation::VERB => BlockProhibitions::handles($instruction)
                    ? $this->instructionGap($instruction, $earlier)
                    : $this->activationGap($effect, $instruction, $last),
                PlayForms::VERB => PlayerProhibitions::handles($instruction)
                    ? $this->instructionGap($instruction, $earlier)
                    : $this->playGap($instruction, CompiledEffect::TRIGGER === $effect->section, $earlier),
                default => $this->instructionGap($instruction, $earlier) ?? self::referentGap($instruction, $targets),
            };
            $own = ThisCardToHand::handles($instruction) ? ThisCardToHand::windowGap($effect) : null;
            $gap ??= null === $own ? null : Gap::engine($own, $instruction->id());
            $targets[] = $alternative ? (string) $instruction->id() : Verbs::selector($instruction);
            if (null !== $gap) {
                return $gap;
            }
            if (null !== $instruction->node('condition') && !self::moot($instructions, $index)) {
                return Gap::engine('portée d\'un « si » au-delà de la clause suivante (4.10.2)', $instruction->id());
            }
        }

        return null;
    }

    /**
     * [La portée d'un « si »](#la-portee-d-un-si) — whether the reach of the condition of `$instructions[$index]`
     * beyond the clause after it changes nothing: its own clause (the instructions linked to it by `and`, ADR 0259)
     * and at most one clause after it (4.10.1, 4.10.2), or every instruction beyond an anaphora of what a blocked
     * clause designated.
     *
     * @param list<Node> $instructions
     */
    private static function moot(array $instructions, int $index): bool
    {
        $blocked = [];
        $clause = 0;
        foreach (array_slice($instructions, $index) as $offset => $instruction) {
            if ($offset > 0 && 'and' !== $instruction->string('link')) {
                ++$clause;
            }
            if ($clause > 1 && !in_array(self::referent($instruction), $blocked, true)) {
                return false;
            }
            $blocked[] = Verbs::selector($instruction);
        }

        return true;
    }

    /**
     * The selector an anaphora of `$instruction` refers to: its target's, or the actor's of a prohibition (« that
     * Character cannot attack », the actor designating what an earlier instruction designated — `Verbs::selector()`).
     */
    private static function referent(Node $instruction): ?string
    {
        $field = Prohibitions::handles($instruction) ? Prohibitions::designating($instruction) : 'target';

        return $instruction->node($field)?->string('refersTo');
    }

    /**
     * An anaphora (`refersTo`) designates what an EARLIER instruction of the same effect designated — the only
     * designations a resolution keeps (`ResolvingEffect::$designated`); one that names anything else (a cost's target,
     * a selector of a condition) is a gap.
     *
     * @param list<string> $earlier the targets of the instructions before this one
     */
    private static function referentGap(Node $instruction, array $earlier): ?Gap
    {
        $referent = self::referent($instruction);

        return null === $referent || in_array($referent, $earlier, true)
            ? null
            : Gap::engine(sprintf('anaphore vers `%s`', $referent), $instruction->id());
    }

    /**
     * 8.4.4 — an alternative ([L'alternative](#l-alternative)): its own link, condition and fields, then every branch
     * — one instruction, read like any other, its coordinating link set aside.
     *
     * @param list<Node> $earlier the instructions of the same effect before this one
     */
    private function alternativeGap(Node $instruction, array $earlier): ?Gap
    {
        $id = $instruction->id();
        $link = $instruction->string('link');
        $extra = array_diff($instruction->filled(), ['id', 'resolved', 'source', 'link', 'optional', 'condition',
            'choices', 'verb', ...(VerbForms::opponentActs($instruction) ? ['actor'] : [])]); // Alternative#qui-choisit
        if (!in_array($link, [null, 'and', 'then', 'if'], true) || [] !== $extra) {
            return Gap::engine(sprintf('lien `%s` ou champ d\'une alternative', $link ?? implode('`, `', $extra)), $id);
        }
        $condition = $instruction->node('condition');
        $own = null === $condition ? null : $this->conditions->gap($condition);
        if (null !== $own) {
            return $own;
        }
        foreach (Alternative::branches($instruction) as $branch) {
            if (1 !== count($branch)) { // where the resolution stands INSIDE a branch is not written
                return Gap::engine(sprintf(
                    'branche d\'une alternative de %d instructions, liées par `%s` (8.4.4)',
                    count($branch),
                    implode('`, `', array_map(
                        static fn (Node $node): string => $node->string('link') ?? '—',
                        $branch,
                    )),
                ), $id);
            }
            $gap = $this->instructionGap(new Node(['link' => null] + $branch[0]->data), $earlier);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * « Activate this card's [On Play] effect » (`EffectActivation`): from a `[Déclenchement]`, as its last instruction,
     * and the designated effect executable in full — its own gap, if any, is the gap of the `activate`, naming both.
     */
    private function activationGap(CompiledEffect $effect, Node $instruction, bool $last): ?Gap
    {
        $id = $instruction->id();
        if (CompiledEffect::TRIGGER !== $effect->section || !$last) {
            return Gap::engine('`activate` hors de la dernière instruction d\'un `[Déclenchement]`', $id);
        }
        $extra = array_diff($instruction->filled(), ['id', 'resolved', 'source', 'verb', 'target']);
        if ([] !== $extra) {
            return Gap::engine(sprintf('champ `%s` sur `activate`', implode('`, `', $extra)), $id);
        }
        $designated = $this->activation->designated($effect->number, $instruction);
        if (!$designated instanceof CompiledEffect) {
            return Gap::engine($designated, $id);
        }

        return $this->gap($designated)?->within($designated->id());
    }

    /**
     * « If you do » (`DesignatedConditions#si-vous-le-faites`) reads the instruction just before: it must be a « you
     * may » — of the player, or of the opponent who performs it (`actorOptional`) —, or « up to N ».
     *
     * @param list<Node> $earlier
     */
    private static function didGap(Node $instruction, array $earlier): ?Gap
    {
        $condition = $instruction->node('condition');
        if (null === $condition || !DesignatedConditions::did($condition)) {
            return null;
        }
        $previous = $earlier[count($earlier) - 1] ?? null;
        $optional = true === ($previous?->data['optional'] ?? false)
            || true === ($previous?->data['actorOptional'] ?? false)
            || 'up_to_n' === $previous?->node('target')?->node('quantity')?->string('quantity');

        return $optional
            ? null
            : Gap::engine('« if you do » après une instruction qui n\'est pas facultative', $condition->id());
    }

    /** `play` (`PlayForms`): its condition, then its form — the card played without paying its cost (ADR 0252). */
    /** @param list<Node> $earlier */
    private function playGap(Node $instruction, bool $trigger, array $earlier): ?Gap
    {
        $condition = $instruction->node('condition');
        $form = PlayForms::gap($instruction, $trigger, $earlier);

        return (null === $condition ? null : $this->conditions->gap($condition))
            ?? (null === $form ? null : Gap::engine($form, $instruction->id()));
    }

    /** @param list<Node> $earlier the instructions of the same effect before this one */
    private function instructionGap(Node $instruction, array $earlier): ?Gap
    {
        $id = $instruction->id();
        if (DeferredInstructions::deferred($instruction)) { // 6.6.1.1: read as it applies at its window
            $window = DeferredInstructions::gap($instruction);

            return null === $window
                ? $this->instructionGap(DeferredInstructions::now($instruction), $earlier)
                : Gap::engine($window, $id);
        }
        $link = $instruction->string('link');
        if (!in_array($link, [null, 'and', 'then', 'if'], true)) { // `if`: a new clause opened by its « si »
            return Gap::engine(sprintf('lien `%s`', $link), $id);
        }
        $did = self::didGap($instruction, $earlier);
        if (null !== $did) {
            return $did;
        }
        if (ChosenValues::handles($instruction)) { // « Choose a cost », ADR 0327
            $form = ChosenValues::gap($instruction);

            return null === $form ? null : Gap::engine($form, $id);
        }
        $prohibition = Prohibitions::handles($instruction) || BlockProhibitions::handles($instruction)
            || PlayerProhibitions::handles($instruction);
        if ($prohibition || Negations::VERB === $instruction->string('verb')) {
            $condition = $instruction->node('condition');
            $form = match (true) {
                BlockProhibitions::handles($instruction) => BlockProhibitions::gap($instruction),
                PlayerProhibitions::handles($instruction) => PlayerProhibitions::gap($instruction),
                Prohibitions::handles($instruction) => Prohibitions::gap($instruction),
                default => Negations::gap($instruction),
            };

            return (null === $condition ? null : $this->conditions->gap($condition))
                ?? (null === $form ? null : Gap::engine($form, $id));
        }
        if (EachActor::handles($instruction)) { // EachActor#chacun: read as the effect player's, then the opponent's
            $actors = EachActor::gap($instruction);

            return null === $actors
                ? $this->instructionGap(EachActor::alone($instruction), $earlier)
                : Gap::engine($actors, $id);
        }
        if (Actor::opponent($instruction)) { // Actor#l-acteur: read as its performer reads it
            return $this->instructionGap(Actor::transposed($instruction), $earlier);
        }
        if (null !== $instruction->node('actor') && !LifeVerbForms::fromOpponentsLife($instruction)) {
            $actor = implode('`, `', $instruction->node('actor')->strings('categories'));

            return Gap::engine(sprintf('acteur `%s` d\'une instruction', $actor), $id); // not `Actor`'s
        }
        $predicate = $instruction->string('predicate');
        $verb = $instruction->string('verb');
        if (null !== $predicate && (null !== $verb || !in_array($predicate, FieldVerbForms::PREDICATES, true))) {
            return Gap::engine(sprintf('prédicat `%s`', $predicate), $id);
        }
        if (null === $verb && null !== $predicate) {
            $condition = $instruction->node('condition');

            return (null === $condition ? null : $this->conditions->gap($condition)) ?? VerbForms::gap($instruction);
        }
        if (SearchForms::handles($instruction)) {
            $condition = $instruction->node('condition');
            $search = SearchForms::gap($instruction, $earlier);

            return (null === $condition ? null : $this->conditions->gap($condition))
                ?? (null === $search ? null : Gap::engine($search, $instruction->id()));
        }
        if (DonReturns::handles($instruction)) {
            return (new DonReturns($this->conditions))->gap($instruction);
        }
        if (Shuffles::handles($instruction)) { // Shuffles#melanger
            $shuffle = Shuffles::gap($instruction);

            return null === $shuffle ? null : Gap::engine($shuffle, $id);
        }
        if (!in_array($verb, VerbForms::VERBS, true)) {
            $missing = null === $verb ? 'instruction sans verbe' : sprintf('verbe `%s`', $verb);

            return Gap::engine($missing, $id);
        }
        $condition = $instruction->node('condition');
        $gap = null === $condition ? null : $this->conditions->gap($condition);

        return $gap ?? VerbForms::gap($instruction);
    }
}
