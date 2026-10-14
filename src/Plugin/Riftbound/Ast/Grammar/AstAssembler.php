<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\Lexer;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGroup;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGrouper;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGroupKind;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegment;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmenter;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmentKind;
use App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface;

/**
 * Stage 4, the final stage of the CardAst generation pipeline: orchestrates
 * every previously built stage into one call, producing a full CardAst.schema.json
 * -shaped array for a card, plus its diagnostics.
 *
 *   rules.text -> Segmenter -> Grouper -> [per group: Lexer -> Classifier ->
 *   (Trigger|Cost|KeywordResolver) -> SequenceEffectParser] -> abilities[] ->
 *   diagnostics collection -> CardAst
 *
 * Two ability shapes reach this class without a dedicated builder and are
 * surfaced as UnresolvedAbilityNode rather than mis-parsed, consistent with
 * every prior stage's "diagnose, don't guess" discipline:
 *
 *   - Static (bare, non-keyword-granted continuous abilities, e.g. "Other
 *     friendly units have [Deflect].") - needs the "give"/"have" ->
 *     ModifierEffectNode parser flagged since ActionEffectParser was built,
 *     still not implemented.
 *   - Replacement (e.g. "If a unit here would die during combat... instead...")
 *     - AbilityShapeClassifier detects this shape (4/952 cards), but no parser
 *       for its "watchedEvent"/"replacement" fields has been built.
 *
 * Every UnresolvedXNode anywhere in the assembled tree - whatever stage
 * produced it - is walked and mirrored into a DiagnosticNode, so nothing is
 * silently dropped between "the AST has a gap" and "someone finds out about it".
 *
 * As with every prior stage, PHP was not available to execute in the authoring
 * environment; spot-validated in Python against representative corpus cards
 * (Assembly Rig, Abandon, Adaptatron, Deathknell/Legion/Level/Equip/Hunt
 * keyword examples) and transcribed carefully - NOT run end-to-end against the
 * full 952-card corpus the way every earlier stage individually was. Running
 * this class against the full corpus and reviewing the diagnostics it produces
 * is the natural next validation step, not yet done.
 */
final class AstAssembler
{
    // Was '1.8', out of sync with CardAst.schema.json's schemaVersion enum
    // (which had drifted to "2.36" independently, presumably during the
    // design-session's own renumbering) - EVERY generated CardAst file's
    // "schemaVersion" value was therefore invalid against its own schema's
    // enum the whole time. Not caught because JSON Schema validation is
    // currently a no-op (see NoopJsonSchemaValidator) - nothing in the
    // pipeline actually checks generated output against the schema file.
    // Synced here to the schema file's version, bumped once more for the
    // ignoresCost field added alongside this fix.
    // 2.152 (task-39) — `CostGatedEffectNode.optional`, le « *you may* » de la 383.3.a que le
    // parseur consommait et jetait. Requis et non défaut : 71 des 80 `cost_gated` en tête d'une
    // capacité déclenchée le portent, donc une absence lue « obligatoire » mentirait sur la
    // majorité. C'est la première fois qu'un champ de ce schéma sépare deux règles et non deux
    // formes — la 383.3.a (décliner) de la 383.3.b (payer pour finaliser).
    // 2.157 (task-78) — `AbilityNode.normalizedFrom`, la trace d'une forme longue réécrite dans la
    // forme courte de son mot-clef (ADR 0047, « la définition l'emporte sur la forme »). Le champ
    // ne dit rien de ce que la capacité FAIT : le nœud produit est celui du mot-clef, par le même
    // code et au byte près, et c'est exactement pourquoi il faut un champ — sans lui, `Minefield`
    // et `Kennen, Storm of Shuriken` seraient indistinguables, et un chantier ne se suivrait pas
    // au grep. **Le texte n'a pas changé**, donc `computedFromRulesTextHash` ne bouge pas : c'est
    // la version du schéma qui dit que l'artefact a changé.
    // 2.175 (task-200, ADR 0126) — aucun champ ne s'ajoute : « *While I'm [Empowered] three times* »
    // s'écrit en comparaison sur le compte `stat_ref empowered` (442.1.c.1) et non en `is_empowered`, et
    // « *Choose a spell with Energy cost no more than [4]* » relève sa borne en `statComparisons` au lieu
    // de l'aveu `unrecordedRestriction`. Trois artefacts changent.
    // 2.176 (task-201, ADR 0128) — `CostModifierNode.appliesToZone` : la zone d'où la carte remisée est JOUÉE,
    // que la relative « *Spells with [Flow] you play FROM YOUR TRASH* » (`Stargazer`) écrivait sur le sujet et que
    // le nœud jetait (420.1.a). Présent seulement quand le sujet en nomme une ; un artefact change.
    // 2.177 (task-206, ADR 0133) — `ChoiceEffectNode.modeRestriction: not_already_chosen`, l'idiome du `[Repeat]`
    // (« *Choose one you haven't already chosen* », `Curtain Call`, 820.2) que l'aveu `unrecorded` portait ; les
    // entrées de `costChoices` d'un mot-clef sont ses INSTANCES (820.1.c.2), et une instance à deux ressources
    // garde les deux (« *[1][A]* », « *[4][Mind]* ») ; le coût d'un `[Repeat]` ACCORDÉ est relevé en `grantedCost`
    // (« *your spells have [Repeat] [2][Chaos]* », `Syndra, Transcendent`). Aucun champ ne s'ajoute.
    // 2.178 (task-208, ADR 0135) — « *When they do, [Stun] it* » (`Bone Skewer`) s'écrit en `delayed_ability` dont la
    // `triggered` écoute `card_played` et est `linkedTo` la carte jouée (391.5), et non plus en pas ordinaire du sort ;
    // `SelectorFilterNode` gagne `anyOfFilters`, `inCombatWith` et `chosenBy` (`Decree of Focus`, 355.9.b) ; « *you may
    // <coût> and <coût> to …* » est un `cost_gated` au coût composé (`Deceiver`, 383.3.b).
    // 2.179 (task-210, ADR 0137) — « *Until your next Ending Phase, you may play that card* » (`Runeblade Anvil`,
    // `Akali, Brash`) : un `grant_permission` `be_played` sur la carte que « *banish the top card of your Main Deck* »
    // vient de poser (liaison fixe `banish_target_1`), à durée `until_next_ending_phase` (317, une fenêtre qui
    // traverse les tours) ; « *It / I can't move this turn* » est le `restrict_permission` `move` de l'objet sujet ;
    // « *You may have me enter ready. If you do, …* » est un Replacement d'entrée `optional` (371.2).
    // 2.180 (task-211, ADR 0138) — l'`EventId` `unit_exhausted` (« *When I become / is exhausted* », 415.2) ; la clef
    // `times` d'un `delayed` (« *The next three times …* », 391.2, `Fanfare`) ; l'`attribute` d'une action peut nommer la
    // valeur d'un mot-clef à valeur (« *double the [Shield] of …* », 433.1, `K'Sante, Dauntless`) ; un `cost_modifier`
    // porte `useRestriction` et `optional` (« *Once each turn, … you may pay [1][C] less* », `Orianna`). Le tiret
    // demi-cadratin est le signe moins (`High Note`), « *Energy cost* » se replie en `energy_cost` derrière « *equal
    // to its* », et « *have <X>'s base Might become …* » est le `set_trait` de `Dragon Form` (`Piltovan Guidebot`).
    // 2.181 (task-212, ADR 0139) — deux `NamedConditionId` : `was_played_from_facedown` (« *you played this from face
    // down* », 811, `The Waters' Wage`) et `has_moved_this_turn` (« *an enemy unit that moved this turn* », 421,
    // `Siren's Song`). Sans nouveau champ : « *you've played a unit or gear to a battlefield this turn* » est un
    // `event_occurred` dont l'objet porte `is_at_battlefield` ; « *in bases* » est le `allLocations` de « *at
    // battlefields* » ; « *it's not your turn* » un `not` ; « *with Might greater than each other unit* » une comparaison à
    // un `stat_ref` `highest` ; « *You and that player each* » deux pas, l'acteur du second lié au joueur choisi.
    // 2.182 (task-216, ADR 0140) — trois `KeywordId` : `deploy` (830), `disarm` (831) et `show_off` (832), que la
    // révision RUP5 du règlement (2026-10-09) définit et que Radiance imprime. DÉCLARÉS avec leur numéro et leur forme ;
    // aucune mécanique ne les lit, et le compilateur les refuse nommément (`unsupported_keyword:{id}`).
    // 2.183 (task-214, ADR 0141) — `ChoiceEffectNode.count` (« *Choose two —* », 355.3, `Encore`) et le qualifier
    // `was_uncontrolled` (« *a battlefield that was uncontrolled* », 170.11.b, `Yone, Blademaster`). Sans nouveau
    // champ : « *I have [Assault] equal to my [Shield]* » est un `grant_keyword` dont le montant est le `keyword_value`
    // de sa propre cible ; « *[C] or exhaust a friendly unit* » un `cost_choice` ; « *draw 1 and recycle the other* »
    // une sélection du lot.
    // 2.187 (task-223, ADR 0146) — la restriction de déclencheur `reduced_by` (« *When you reduce the Might of an enemy
    // unit here BY 1 OR MORE* », 479.4, `Ahri, Confident`) et l'`EventId` `might_reduced` lu comme VERBE de déclencheur
    // (« *reduce the Might of* »). Sans nouveau champ : « *you control no other units* » est un compte `at_most 0`,
    // « *a facedown card here* » le `is_at_my_battlefield` d'une existence, le rappel fermé par « ). » un rappel.
    // 2.188 (task-224, ADR 0147) — `[Show Off] [Object]` (832.1.b) : le `KeywordAbilityNode` gagne `object`, lu comme
    // l'objet de « *reveal [Object]* » ; le `NamedConditionId` `showed_off` (« *If you showed off a unit* », 832.1.c.1) ;
    // le rôle de référence `shown_off` (« *that unit's Might* », « *its Power cost* », 832.1.d.1, `#lobjet-montre`).
    // Sans nouveau champ : « *play four to your base instead* » est le `create_token` du pas précédent répété.
    // 2.189 (task-227) — `ChoiceEffectNode.modeConditions` : la condition sous laquelle un mode peut être choisi (355.3),
    // une entrée par mode (`Demon Shade` rad-102-167).
    // 2.191 (task-229) — `WouldInsteadEffectNode.useRestriction` (« *Once each turn, if I would die, you may kill a
    // friendly unit to … instead* », 371.1, `Mordekaiser, Twice Slain`) et `AppliedCostNode.costs`, une LISTE à la
    // place de `cost` (« *must pay [1][A] to move one or more units to this battlefield* », `Gravity Field`).
    // 2.192 (task-230) — la restriction de sujet `entry_origin: played` (« *Units YOU PLAY to battlefields you control
    // enter ready* », 420, `The Exile`), lue avec `location: controlled_battlefield` ; et la référence à l'objet d'un
    // coût additionnel PAYÉ depuis une autre capacité de la carte (« *the Energy cost of the gear you returned* »,
    // 355.10.c, `Spirit of the Forge`, `#lobjet-du-cout-paye`) — sans nouveau champ, une `target_binding` vers le
    // `cost_binding` du coût.
    // 2.193 (task-231, ADR 0154) — `SelectorFilterNode.anyOfFilters` porte aussi une disjonction de FILTRES (type, borne de
    // Might, `is_at_battlefield`) : « *a unit with 3 [M] or less OR A GEAR* » (`Burn Away`) et « *a unit at a battlefield
    // or a gear* » (`Fading Memories`, qui cesse de jeter sa Location) ; « *, each with Energy cost no more than [3] AND
    // POWER COST no more than [A]* » sur un `play` « *up to N* » (`Remember the Fallen`) ; « *They MUST move …* » après un
    // joueur choisi est le même nœud que « *They move …* » (`Angler Wyrm`, `Call to Battle`). Sans nouveau champ.
    // 2.194 (task-232, ADR 0155) — la restriction `act` vaut aussi pour `unit_exhausted` : « *when you EXHAUST three or
    // more friendly units AT THE SAME TIME* » (`Seraphine, Inspiring`, 144.3.c, 370.1.a.2), le sujet à `at_least N` ; et
    // `ReplacedAmountValueNode` (`replaced_amount`, « *that many* », 370.1.b) dans le remplacement de « *If you would
    // channel runes, channel that many runes plus 1 exhausted rune instead* » (`Seraphic Wyvern`, 431).
    private const SCHEMA_VERSION = '2.194';

    /**
     * The two lists an artifact carries, and the value `DiagnosticNode.section` takes for each.
     *
     * Rule 136 is what makes them two: the Effect Text is "a separate section of text below the
     * Rules Text" (136.1) whose abilities belong to the card the bearer is Attached to (136.2.c),
     * inactive otherwise (136.2.b). Same grammar, two destinations.
     */
    public const SECTION_RULES_TEXT = 'rules_text';
    public const SECTION_EFFECT_TEXT = 'effect_text';

    /**
     * Separates the two texts inside `computedFromRulesTextHash`.
     *
     * A NUL byte rather than a newline or a blank line: `htmlToPlainText()` can produce both, so
     * either would let a rules text ending in "X" plus an effect text "Y" hash the same as a
     * rules text "X\nY" with no effect text at all. NUL never survives that normalisation, so the
     * concatenation is injective.
     */
    private const HASH_SEPARATOR = "\0";

    public function __construct(
        private readonly AbilitySegmenter $segmenter,
        private readonly AbilityGrouper $grouper,
        private readonly Lexer $lexer,
        private readonly AbilityShapeClassifier $shapeClassifier,
        private readonly TriggerClauseParser $triggerParser,
        private readonly CostClauseParser $costParser,
        private readonly SequenceEffectParser $sequenceParser,
        private readonly KeywordAbilityResolver $keywordResolver,
        private readonly StaticAbilityParser $staticParser,
        private readonly ReplacementAbilityParser $replacementParser,
        private readonly PhaseTriggerParser $phaseTriggerParser,
        private readonly PlayCostAbilityParser $playCostParser,
        private readonly KeywordIdLookupInterface $keywordLookup,
        private readonly FirstTimeTriggerParser $firstTimeTriggerParser,
        private readonly InEffectConditionParser $conditionParser,
        private readonly DynamicCostReductionParser $costReductionParser,
        private readonly SpendRestrictionNormalizer $spendRestrictions = new SpendRestrictionNormalizer(),
    ) {
    }

    /**
     * A whole ability line whose printed content is nothing but parenthetical
     * REMINDER text - "(I enter exhausted.)" (Patched Porobot, ven-058-166),
     * "(Units with 0 [Might] can conquer and hold.)" (Scuttle Crab,
     * unl-053-219), "(I become a copy of something when played...)"
     * (Reflection, unl-t06), plus XP Tracker's three flavour lines (unl-t08).
     *
     * The reminder is stripped upstream, which used to leave a
     * StaticAbilityNode with an EMPTY sequence as its modifier. That node
     * asserts something false to every consumer - "there is a static ability
     * here, and it does nothing" - and it is indistinguishable from a genuine
     * parse that produced no steps. It was also the last structural reason
     * SequenceEffectNode.steps could be empty at all, against its own
     * "minItems": 1.
     *
     * Dropping the node is consistent with this schema's stated design intent
     * (its own header $comment: "CardAst encodes ONLY the semantics of
     * rules.text"): reminder text is non-binding by rule, so a line made
     * entirely of it carries no card-specific semantics to encode. Nothing is
     * lost that was not already lost - the empty node never held the reminder
     * text either. Preserving reminder text for NON-keyword lines is a real,
     * separate gap (KeywordAbilityNode.reminderText covers only keyword
     * segments); see the handoff doc.
     *
     * Deliberately narrow: only an ability that is a Static with an empty
     * sequence modifier and no condition qualifies. A Static with a condition,
     * or any other kind, is never dropped even if it looks thin.
     *
     * @param array<string, mixed> $ability
     */
    private function isContentFree(array $ability): bool
    {
        return ($ability['kind'] ?? null) === 'static'
            && ($ability['condition'] ?? null) === null
            && ($ability['modifier']['kind'] ?? null) === 'sequence'
            && ($ability['modifier']['steps'] ?? null) === [];
    }

    /**
     * @param string|null $effectText the card's Effect Text (rule 136), or null when it has none
     */
    public function assemble(
        string $cardId,
        string $rulesText,
        bool $isSpell,
        ?string $effectText = null,
    ): array {
        $abilities = self::paidCostReferences(self::shownOffReferences($this->parseSection($rulesText, $isSpell)));
        // **Jamais `isSpell` pour l'Effect Text**, quelle que soit la carte qui le porte, et c'est
        // une lecture de règle et non un raccourci : la 136.2.c ajoute ces capacités au Rules Text
        // de la carte à laquelle l'Equipment est ATTACHÉ, et la 716/818 n'attachent un Equipment
        // qu'à une Unit — jamais à un sort, qui ne reste pas en jeu (351.2). Le drapeau décide de
        // la façon dont le regroupeur lit une ligne sans déclencheur ; la lui passer à `true`
        // ferait lire un Effect Text comme l'effet d'un sort qui n'existe pas.
        $effectTextAbilities = $effectText === null || trim($effectText) === ''
            ? []
            : $this->parseSection($effectText, false);

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'cardId' => $cardId,
            'computedFromRulesTextHash' => $this->textHash($rulesText, $effectText),
            'abilities' => $abilities,
            'effectTextAbilities' => $effectTextAbilities,
            'diagnostics' => $this->collectDiagnostics($abilities, $effectTextAbilities),
        ];
    }

    /**
     * <a id="lobjet-montre"></a>
     * **832.1.d / 832.1.d.1 (task-224, schéma 2.188) — « *If you showed off a unit, deal damage equal to THAT
     * UNIT'S Might* », « *[Predict] equal to ITS Power cost* »** : sous une condition `showed_off`, la stat
     * qu'un MONTANT lit sur un possessif (« *its* », « *that unit's* ») est celle de l'objet montré — la
     * condition est la seule phrase qui l'introduit. Les passes d'antécédent ordinaires ont déjà rempli ce
     * possessif avec le seul candidat qu'elles voient (la cible du même pas, l'objet du fait `card_played`),
     * donc la reliaison se fait ICI, une fois toutes les passes faites, et elle est bornée : seul l'`of` d'un
     * `amount` de sorte `stat_ref` sous la branche `then`, jamais une cible.
     *
     * @param list<array<string, mixed>> $abilities
     *
     * @return list<array<string, mixed>>
     */
    private static function shownOffReferences(array $abilities): array
    {
        $walk = static function (mixed $node, bool $underShowOff) use (&$walk): mixed {
            if (!is_array($node)) {
                return $node;
            }

            if (($node['kind'] ?? null) === 'conditional'
                && is_array($node['condition'] ?? null) && ($node['condition']['conditionId'] ?? null) === 'showed_off'
            ) {
                $node['then'] = $walk($node['then'] ?? null, true);

                return $node;
            }

            if ($underShowOff && is_array($node['amount'] ?? null) && ($node['amount']['kind'] ?? null) === 'stat_ref'
                && in_array($node['amount']['of']['reference']['role'] ?? null, ['target_binding', 'event_param'], true)
            ) {
                $node['amount']['of'] = TargetNodeFactory::forReference(['role' => 'shown_off']);
            }

            foreach ($node as $key => $value) {
                $node[$key] = $walk($value, $underShowOff);
            }

            return $node;
        };

        return array_map(static fn (array $ability): array => $walk($ability, false), $abilities);
    }

    /**
     * <a id="lobjet-du-cout-paye"></a>
     * **355.10.c / 356.2.b (task-230, schéma 2.192) — « *… equal to the Energy cost of THE GEAR YOU RETURNED* »**
     * (`Spirit of the Forge`) : l'objet qu'un coût additionnel de la carte a désigné en se payant, nommé par une
     * AUTRE capacité que celle du coût — la déclenchée de pose. Aucune passe d'antécédent d'une capacité ne voit le
     * coût, donc le marqueur {@see TargetPhraseParser::PAID_COST_PREFIX} posé par le lecteur du montant est résolu ICI,
     * une fois toutes les capacités construites : il prend la liaison du choix de coût de MÊME verbe (`return`,
     * `kill`, `exhaust`), et reste pendant (`targetBindingId: null`, visible à `report-gaps`) quand la carte n'en paie
     * aucun.
     *
     * @param list<array<string, mixed>> $abilities
     *
     * @return list<array<string, mixed>>
     */
    private static function paidCostReferences(array $abilities): array
    {
        if (!str_contains((string) json_encode($abilities), TargetPhraseParser::PAID_COST_PREFIX)) {
            return $abilities;
        }

        $bindings = [];
        foreach ($abilities as $ability) {
            $cost = ($ability['kind'] ?? null) === 'additional_cost' ? $ability : ($ability['additionalCost'] ?? null);
            foreach (is_array($cost) && is_array($cost['costChoices'] ?? null) ? $cost['costChoices'] : [] as $choice) {
                if (is_array($choice) && is_string($choice['kind'] ?? null) && is_string($choice['target']['bindingId'] ?? null)) {
                    $bindings[TargetPhraseParser::PAID_COST_PREFIX . $choice['kind']] = $choice['target']['bindingId'];
                }
            }
        }

        $walk = static function (mixed $node) use (&$walk, $bindings): mixed {
            if (!is_array($node)) {
                return $node;
            }

            $marker = $node['targetBindingId'] ?? null;
            if (is_string($marker) && str_starts_with($marker, TargetPhraseParser::PAID_COST_PREFIX)) {
                $node['targetBindingId'] = $bindings[$marker] ?? null;

                return $node;
            }

            foreach ($node as $key => $value) {
                $node[$key] = $walk($value);
            }

            return $node;
        };

        return array_map(static fn (array $ability): array => $walk($ability), $abilities);
    }

    /**
     * L'empreinte de péremption, sur **les deux** textes quand le second existe.
     *
     * Une carte dont seul l'Effect Text bouge doit se lire périmée : sinon la 136 aurait un texte
     * que rien ne surveille. Une carte sans Effect Text garde exactement l'empreinte qu'elle
     * avait — c'est ce qui rend les 1 149 artefacts concernés identiques au byte près avant et
     * après la 2.151, et donc ce qui rend le diff de corpus lisible.
     */
    private function textHash(string $rulesText, ?string $effectText): string
    {
        if ($effectText === null || trim($effectText) === '') {
            return hash('sha256', $rulesText);
        }

        return hash('sha256', $rulesText . self::HASH_SEPARATOR . $effectText);
    }

    /**
     * Une passe de grammaire sur UN texte — le corps que `assemble()` avait en ligne, extrait
     * tel quel pour que les deux sections passent par la même, et non par deux copies qui
     * finiraient par diverger.
     *
     * @return list<array<string, mixed>>
     */
    private function parseSection(string $text, bool $isSpell): array
    {
        $segments = $this->segmenter->segment($text);
        $groups = $this->grouper->group($segments, $isSpell);

        $abilities = [];
        foreach ($groups as $group) {
            foreach ($this->splitOffBoardTriggerSegments($group, $isSpell) as [$subGroup, $effectiveIsSpell]) {
                $built = $this->buildAbilityNode($subGroup, $effectiveIsSpell);
                // "I have +1 Might and enter ready." (Scorchclaw unl-016-219)
                // / "I cost [E]2 less and enter ready." (Monch unl-035-219) -
                // a compound Static grant whose second half is a
                // Replacement-shaped entry-state override that cannot live
                // inside StaticAbilityNode.modifier itself (see
                // ModifierGrantParser/DynamicCostReductionParser/
                // StaticAbilityParser's own comments on '_companionReplacement').
                // buildAbilityNode may attach this internal marker to signal
                // a SECOND top-level AbilityNode is needed - stripped here
                // (never reaches final output) and expanded into the
                // companion ReplacementAbilityNode, sharing the same
                // condition the Static ability itself resolved to.
                $companion = $built['_companionReplacement'] ?? null;
                unset($built['_companionReplacement']);
                // Same second-AbilityNode mechanism as '_companionReplacement'
                // just above, for a genuinely SEPARATE TriggeredAbilityNode
                // (rule 391.5, Delayed Linked Ability - see
                // tryParseAsheFocusedRevealBanishReturn()'s own docblock)
                // rather than a Replacement sharing the primary ability's
                // condition - already a fully-built TriggeredAbilityNode, so
                // no further expansion needed here beyond appending it.
                $companionTriggered = $built['_companionTriggered'] ?? null;
                unset($built['_companionTriggered']);
                if ($this->isContentFree($built)) {
                    continue;
                }
                // LA NORMALISATION SE TRACE, et sur l'AbilityNode plutôt que sur l'effet : ce que
                // la carte imprimait autrement est une **capacité entière** — la forme longue de
                // `[Backline]` EST la ligne, celle de `[Burn N]` est la moitié droite d'un
                // déclencheur. Sans ce champ, `Minefield` et `Kennen, Storm of Shuriken` seraient
                // indistinguables (leurs nœuds sont identiques par construction, c'est le but) et
                // « un chantier ne se suit pas au grep » — la leçon de la task-77.
                $normalizedFrom = $this->normalizedFrom($subGroup);
                if ($normalizedFrom !== null) {
                    $built['normalizedFrom'] = $normalizedFrom;
                }
                $abilities[] = $built;
                if ($companion !== null) {
                    $abilities[] = $this->buildEntryStateReplacement($built['condition'] ?? null, $companion['target'], $companion['effectId']);
                }
                if ($companionTriggered !== null) {
                    $abilities[] = $companionTriggered;
                }
            }
        }

        $abilities = $this->boundSupersededLevelTiers($abilities);

        return $this->linkBonusAbilityPronouns($abilities);
    }

    /**
     * Turns a ladder of Level tiers into DISJOINT XP ranges when a tier says "instead".
     *
     * Rule 824.1.b.1 makes `[Level N][>] <text>` short for "While you have N or more XP, this
     * card gains <text>", so at 11 XP Master Yi's three tiers are all Active and a reader
     * applying every active Static stacks three cost reductions on one card. The word
     * "instead" says the higher tier REPLACES the lower one; dropped, it made the card read
     * far cheaper than it can ever be (step 11 — the loss was found by the discard journal,
     * not by any of the three health reports).
     *
     * The tier that says "instead" keeps the condition the card prints; the one it replaces
     * gains an upper bound. Compiling the exclusion into the condition is deliberate: the
     * alternative — a schema field pointing at the superseded ability — would leave every
     * reader, this project's and any later one, to implement precedence or silently re-stack.
     * A bounded condition is the same statement with nothing left to interpret.
     *
     * Scoped to the nearest lower tier carrying the SAME modifier kind, since a card can mix
     * families across tiers (Master Yi's `[Level 16]` is a permission and takes no part).
     *
     * @param list<array<string, mixed>> $abilities
     * @return list<array<string, mixed>>
     */
    private function boundSupersededLevelTiers(array $abilities): array
    {
        $tiers = [];
        foreach ($abilities as $index => $ability) {
            $threshold = $this->levelTierThreshold($ability);
            if ($threshold !== null) {
                $tiers[$index] = $threshold;
            }
        }

        foreach ($abilities as $index => $ability) {
            $supersedes = $ability['modifier']['_supersedesLowerTier'] ?? null;
            unset($abilities[$index]['modifier']['_supersedesLowerTier']);
            if ($supersedes !== true || !isset($tiers[$index])) {
                continue;
            }

            $replaced = null;
            foreach ($tiers as $otherIndex => $otherThreshold) {
                if ($otherThreshold >= $tiers[$index]
                    || ($abilities[$otherIndex]['modifier']['kind'] ?? null) !== ($ability['modifier']['kind'] ?? null)
                ) {
                    continue;
                }
                if ($replaced === null || $otherThreshold > $tiers[$replaced]) {
                    $replaced = $otherIndex;
                }
            }

            if ($replaced !== null) {
                $abilities[$replaced]['condition'] = [
                    'kind' => 'logical',
                    'op' => 'and',
                    'conditions' => [
                        $abilities[$replaced]['condition'],
                        [
                            'kind' => 'comparison',
                            'operator' => 'less_than',
                            'left' => $abilities[$replaced]['condition']['left'],
                            'right' => ['kind' => 'constant', 'amount' => $tiers[$index]],
                        ],
                    ],
                ];
                unset($tiers[$replaced]);
            }
        }

        return $abilities;
    }

    /**
     * The N of a `[Level N]` tier, read back off the condition KeywordAbilityResolver built for
     * it (`xp >= N`), or null for anything else. Read rather than carried, so a tier keeps the
     * one shape every other consumer already knows.
     *
     * @param array<string, mixed> $ability
     */
    private function levelTierThreshold(array $ability): ?int
    {
        $condition = $ability['condition'] ?? null;
        if (($ability['kind'] ?? null) !== 'static' || !is_array($condition)
            || ($condition['kind'] ?? null) !== 'comparison'
            || ($condition['operator'] ?? null) !== 'greater_than_or_equal'
            || ($condition['left']['stat'] ?? null) !== 'xp'
            || !is_int($condition['right']['amount'] ?? null)
        ) {
            return null;
        }

        return $condition['right']['amount'];
    }

    /**
     * Points a bonus ability's pronoun at the object the card's main effect acts on.
     *
     * "Choose a unit. Kill it the next time it takes damage this turn. / [Legion] — Kill IT
     * now instead." (Noxian Guillotine ogn-254-298), "Give a unit +1 [M] this turn. /
     * [Level 6][>] Give IT +3 [M] this turn instead." (Combat Experience unl-031-219).
     *
     * The referent is in a DIFFERENT AbilityNode, which is why every antecedent pass in the
     * pipeline missed it: each of them works inside one ability, and rightly so. A bonus
     * clause of this shape is not a second, independent ability though - it restates the
     * card's one effect under a condition ("instead"), so its "it" is necessarily the object
     * the base effect names. Both cards read as killing/buffing nothing at all.
     *
     * The mint on the base effect's target is what makes the reference expressible: neither
     * card refers to the object twice within one ability, so nothing had bound it. Restricted
     * to a conditional STATIC ability doing the pointing and a single spell effect being
     * pointed at - with two candidate effects, "it" would not say which, and with no
     * condition the ability is not a bonus clause at all.
     *
     * @param list<array<string, mixed>> $abilities
     *
     * @return list<array<string, mixed>>
     */
    private function linkBonusAbilityPronouns(array $abilities): array
    {
        $bonusIndexes = [];
        foreach ($abilities as $index => $ability) {
            if (($ability['kind'] ?? null) === 'static' && ($ability['condition'] ?? null) !== null
                && $this->hasDanglingTargetReference($ability['modifier'] ?? null)
            ) {
                $bonusIndexes[] = $index;
            }
        }
        if ($bonusIndexes === []) {
            return $abilities;
        }

        $spellIndexes = [];
        foreach ($abilities as $index => $ability) {
            if (($ability['kind'] ?? null) === 'spell_effect') {
                $spellIndexes[] = $index;
            }
        }
        if (count($spellIndexes) !== 1) {
            return $abilities;
        }

        $spellIndex = $spellIndexes[0];
        $bindingId = $this->bindBaseEffectTarget($abilities[$spellIndex]['effect']);
        if ($bindingId === null) {
            return $abilities;
        }

        $reference = ['role' => 'target_binding', 'targetBindingId' => $bindingId];
        foreach ($bonusIndexes as $index) {
            $abilities[$index]['modifier'] = $this->repointDanglingTargetReferences(
                $abilities[$index]['modifier'],
                $reference,
            );
        }

        return $abilities;
    }

    /**
     * Finds the object a card's base effect acts on and gives it a binding, minting one only
     * if it has none.
     *
     * Descends a `sequence` only to its FIRST step, the same one-clause-of-antecedent scope
     * SequenceEffectParser's own search uses: what a bonus clause restates is the effect's
     * opening instruction, not something buried later in it.
     *
     * @param array<string, mixed>|mixed $effect mutated in place
     */
    private function bindBaseEffectTarget(&$effect): ?string
    {
        if (!is_array($effect)) {
            return null;
        }

        if (($effect['kind'] ?? null) === 'sequence' && isset($effect['steps'][0])) {
            return $this->bindBaseEffectTarget($effect['steps'][0]);
        }

        $target = $effect['target'] ?? null;
        if (!is_array($target) || ($target['reference'] ?? null) !== null
            || ($target['filter'] ?? []) === []
        ) {
            return null;
        }
        if (is_string($target['bindingId'] ?? null)) {
            return $target['bindingId'];
        }

        // A fixed literal, not a draw from SequenceEffectParser's counter: that counter runs
        // across the whole corpus, so consuming one id here renumbers the bindings of every
        // card generated afterwards - hundreds of rewritten artifacts around a two-card
        // change, which is the diff-noise trap already recorded for `reveal_target_1` and
        // POOL_SELECTION_BINDING_ID. One per card is enough; there is only ever one base
        // effect.
        $effect['target']['bindingId'] = 'base_effect_target_1';

        return $effect['target']['bindingId'];
    }

    /**
     * @param array<string, mixed>|mixed $node
     */
    private function hasDanglingTargetReference($node): bool
    {
        if (!is_array($node)) {
            return false;
        }
        if (($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return true;
        }
        foreach ($node as $value) {
            if ($this->hasDanglingTargetReference($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed>|mixed $node
     * @param array<string, mixed>       $reference
     *
     * @return array<string, mixed>|mixed
     */
    private function repointDanglingTargetReferences($node, array $reference)
    {
        if (!is_array($node)) {
            return $node;
        }
        if (($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return $reference;
        }
        foreach ($node as $key => $value) {
            $node[$key] = $this->repointDanglingTargetReferences($value, $reference);
        }

        return $node;
    }

    /**
     * Rule 385.2: "Triggered Abilities outside of the Board will self-describe
     * their context. Example: The triggered ability 'When you conquer, you may
     * discard 1 to return this from your trash to your hand.' triggers while
     * the card it's on is in the trash, and not anywhere else." That example is
     * Super Mega Death Rocket! (ogn-252-298) verbatim - a Spell paragraph that
     * is a real TriggeredAbilityNode of the card, NOT part of the spell's
     * one-shot resolution, so AbilityGrouper's rule-351.2 whole-text merge must
     * not swallow it. The discriminator is deliberately narrow: the paragraph
     * starts with "When", self-describes its off-board context ("from your
     * trash"), and carries no "this turn" duration - a "this turn" trigger
     * paragraph on a spell is instead a DelayedEffectNode set up by the
     * resolution (Imperial Decree, Rally the Troops) and stays merged.
     *
     * @return list<array{0: AbilityGroup, 1: bool}> each sub-group paired with
     *     the isSpell flag it should be classified under
     */
    private function splitOffBoardTriggerSegments(AbilityGroup $group, bool $isSpell): array
    {
        if (!$isSpell || $group->kind !== AbilityGroupKind::ContentAbility) {
            return [[$group, $isSpell]];
        }

        $spellSegments = [];
        $result = [];
        foreach ($group->contentSegments as $segment) {
            $text = mb_strtolower($segment->text ?? '');
            if ($segment->kind === AbilitySegmentKind::Content
                && str_starts_with($text, 'when ')
                && str_contains($text, 'from your trash')
                && !str_contains($text, 'this turn')
            ) {
                $result[] = [AbilityGroup::content($group->index, [$segment]), false];
                continue;
            }
            $spellSegments[] = $segment;
        }
        if ($result === [] || $spellSegments === []) {
            return $result === [] ? [[$group, $isSpell]] : $result;
        }

        array_unshift($result, [AbilityGroup::content($group->index, $spellSegments), true]);

        return $result;
    }

    /**
     * La provenance d'un groupe dont la ligne a été réécrite dans la forme courte d'un mot-clef,
     * ou `null`.
     *
     * Elle se lit sur **n'importe quel** segment du groupe : une ligne réécrite marque tous les
     * segments qu'elle produit, et un groupe ne mêle jamais deux lignes dont l'une seulement le
     * serait — un groupe à mot-clef n'a qu'un segment, et un groupe de contenu regroupe des lignes
     * dont la réécriture est décidée ligne par ligne. Le jour où ce serait faux, la marque dirait
     * « une partie de cette capacité était écrite autrement », ce qui reste vrai.
     */
    private function normalizedFrom(AbilityGroup $group): ?string
    {
        foreach ([$group->keywordSegment, ...$group->contentSegments] as $segment) {
            if ($segment?->normalizedFrom !== null) {
                return $segment->normalizedFrom;
            }
        }

        return null;
    }

    private function buildAbilityNode(AbilityGroup $group, bool $isSpell): array
    {
        if ($group->kind === AbilityGroupKind::KeywordAbility) {
            /** @var AbilitySegment $segment */
            $segment = $group->keywordSegment;

            return $this->keywordResolver->resolve($segment);
        }

        $text = implode(' ', array_map(
            static fn (AbilitySegment $s): string => $s->kind === AbilitySegmentKind::Content ? ($s->text ?? '') : ($s->term ?? ''),
            $group->contentSegments,
        ));
        // 190.6.c / 383.1 (task-215) — « *For each player, the first time …, they …* » : un déclencheur
        // ordinaire compté par joueur ({@see ForEachPlayerFirstTime} `#pour-chaque-joueur`).
        $eachPlayersDiscount = $isSpell ? null : ForEachPlayerFirstTime::costStatic($text);
        if ($eachPlayersDiscount !== null) {
            return $eachPlayersDiscount;
        }

        $forEachPlayer = $isSpell ? null : ForEachPlayerFirstTime::rewrite($text);
        if ($forEachPlayer !== null) {
            return ForEachPlayerFirstTime::mark($this->buildTriggeredAbility($this->lexer->tokenize($forEachPlayer)));
        }

        $tokens = $this->lexer->tokenize($text);
        $shape = $this->shapeClassifier->classify($tokens, $isSpell);

        return match ($shape) {
            AbilityShape::SpellEffect => $this->buildSpellEffectAbility($tokens),
            AbilityShape::Triggered => $this->buildTriggeredAbility($tokens),
            AbilityShape::Activated => $this->buildActivatedAbility($tokens),
            AbilityShape::Static => $this->buildStaticAbility($tokens),
            AbilityShape::Replacement => $this->replacementParser->parse($tokens),
        };
    }

    /**
     * "As you play this, you may <cost> as an additional cost[. If you do,
     * <effect>.] <the spell's own remaining effect.>" (Wallop, Call to
     * Glory) - the SAME "As you play ME..." leading clause
     * PlayCostAbilityParser already recognizes for permanents' Static-shape
     * abilities, just reached here because a SPELL has no separate Static
     * slot to hold it in (a spell's whole printed text is ONE
     * SpellEffectAbilityNode). Tried first; when it doesn't match (the
     * overwhelming majority of spells), falls through to the plain
     * sequence-only shape exactly as before.
     */
    private function buildSpellEffectAbility(array $tokens): array
    {
        $withCost = $this->playCostParser->parseWithRemainder($tokens);
        if ($withCost !== null) {
            return [
                'kind' => 'spell_effect',
                'permissiveKeywordIds' => [],
                'effect' => $this->resolveKilledByCost($this->resolveObjectLocationPronouns(
                    $this->sequenceParser->parse($withCost['remainder']),
                ), $withCost['ability']),
                'additionalCost' => $withCost['ability'],
            ];
        }

        return [
            'kind' => 'spell_effect',
            'permissiveKeywordIds' => [],
            'effect' => $this->resolveKilledByCost($this->resolveObjectLocationPronouns($this->sequenceParser->parse($tokens)), null),
            'additionalCost' => null,
        ];
    }

    /**
     * "...than THE KILLED UNIT" (Heedless Resurrection unl-142-219, task-183) - a back-reference to
     * the object the spell's ADDITIONAL COST killed ("As an additional cost to play this, kill a
     * friendly unit", 355.10.c). The sequence leaves the marker when no kill STEP precedes it; it
     * is resolved here to the cost's own binding (359.3.e.14, linked instructions), and to a plain
     * dangling reference when the cost kills nothing - the previous output, visible to report-gaps.
     *
     * @param array<string, mixed>|null $additionalCost
     *
     * @return mixed
     */
    private function resolveKilledByCost(mixed $effect, ?array $additionalCost): mixed
    {
        $killed = null;

        foreach (is_array($additionalCost['costChoices'] ?? null) ? $additionalCost['costChoices'] : [] as $choice) {
            if (is_array($choice) && ($choice['kind'] ?? null) === 'kill' && is_string($choice['target']['bindingId'] ?? null)) {
                $killed = $choice['target']['bindingId'];
            }
        }

        return $this->replaceKilledMarker($effect, $killed);
    }

    private function replaceKilledMarker(mixed $node, ?string $killed): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['targetBindingId'] ?? null) === TargetPhraseParser::KILLED_UNIT) {
            $node['targetBindingId'] = $killed;

            return $node;
        }

        foreach ($node as $key => $value) {
            $node[$key] = $this->replaceKilledMarker($value, $killed);
        }

        return $node;
    }

    /**
     * Reads a place pronoun the effect left dangling as "the location of the object it named".
     *
     * "Banish a unit, then its owner plays it TO THE SAME LOCATION, ignoring its cost."
     * (Temporal Breach ven-066-166) — the place is named by an OBJECT, not by a battlefield:
     * the effect selects no battlefield at all, so every place pass in SequenceEffectParser
     * correctly finds nothing to point at, and the destination stayed null on a card whose
     * whole point is that the unit comes back where it was.
     *
     * The ROLE changes, not just the id: `location_of_binding` is the schema's word for "the
     * place this object occupies", where `target_binding` at the same id would say the
     * destination IS the unit.
     *
     * **Restricted to SPELL effects, and that is the substance of it.** Written first as a
     * general pass in SequenceEffectParser, it pre-empted the event-parameter fill and turned
     * "When I move to a battlefield, you may move an enemy unit to THAT BATTLEFIELD"
     * (Irresistible Faefolk unl-112-219) into the enemy unit's own location —
     * SemanticCompletenessTest failed on it, the same lesson resolveSelfPronouns records. A
     * spell has no trigger and therefore no event parameter that could answer instead, which
     * is what makes the reading safe here and nowhere else.
     *
     * Requires exactly one bound object in the whole effect: with two, "the same location"
     * does not say which, and a guess would be unfalsifiable once written.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function resolveObjectLocationPronouns(array $effect): array
    {
        $bindingIds = [];
        $collect = static function ($node) use (&$collect, &$bindingIds): void {
            if (!is_array($node)) {
                return;
            }
            if (is_string($node['bindingId'] ?? null)) {
                $bindingIds[$node['bindingId']] = true;
            }
            foreach ($node as $value) {
                $collect($value);
            }
        };
        $collect($effect);

        if (count($bindingIds) !== 1) {
            return $effect;
        }

        return $this->fillPlaceWithObjectLocation($effect, array_key_first($bindingIds), false);
    }

    /**
     * Fills a still-dangling LOCATION slot with "the location of <event parameter>".
     *
     * Location slots only - an object slot is answered by the parameter itself, which
     * fillDanglingReferencesWithEventParam has already done by the time this runs.
     *
     * @param array<string, mixed>|mixed $node
     *
     * @return array<string, mixed>|mixed
     */
    private function fillPlaceWithEventParamLocation($node, string $eventParam, bool $inLocationSlot)
    {
        if (!is_array($node)) {
            return $node;
        }

        if ($inLocationSlot && ($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return ['role' => 'location_of_event_param', 'eventParam' => $eventParam];
        }

        $filter = $node['filter'] ?? null;
        $here = $inLocationSlot
            || (is_array($filter) && ($filter['cardTypeIds'] ?? null) === ['battlefield']);

        foreach ($node as $key => $value) {
            $node[$key] = $this->fillPlaceWithEventParamLocation($value, $eventParam, $here || $key === 'location');
        }

        return $node;
    }

    /**
     * @param array<string, mixed>|mixed $node
     *
     * @return array<string, mixed>|mixed
     */
    private function fillPlaceWithObjectLocation($node, string $bindingId, bool $inLocationSlot)
    {
        if (!is_array($node)) {
            return $node;
        }

        if ($inLocationSlot && ($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return ['role' => 'location_of_binding', 'targetBindingId' => $bindingId];
        }

        $filter = $node['filter'] ?? null;
        $here = $inLocationSlot
            || (is_array($filter) && ($filter['cardTypeIds'] ?? null) === ['battlefield']);

        foreach ($node as $key => $value) {
            $node[$key] = $this->fillPlaceWithObjectLocation($value, $bindingId, $here || $key === 'location');
        }

        return $node;
    }

    private function buildTriggeredAbility(array $tokens): array
    {
        $asheFocused = $this->tryParseAsheFocusedRevealBanishReturn($tokens);
        if ($asheFocused !== null) {
            return $asheFocused;
        }

        // "WHILE YOU CONTROL THIS BATTLEFIELD, when you play a spell, if you
        // spent [E]4 or more, [Predict]." (Forgotten Library, unl-211-219,
        // the only corpus card with this shape) - a leading "While <cond>,"
        // clause in front of an entire "When..." trigger, distinct from the
        // ALREADY-handled "when X WHILE Y," (an intervening condition INSIDE
        // the trigger clause, before its own first comma - see $whileIdx
        // below) - here the whole trigger clause comes AFTER a separate,
        // EARLIER comma-terminated clause of its own. Same "strip the leading
        // marker clause, carry it forward as this ability's own condition"
        // idea as the "Once each turn," UseRestriction strip just below, just
        // producing a real ConditionNode (reused as TriggeredAbilityNode
        // .condition, merged with any intervening "while" found later via
        // logical AND - not evidenced together in the corpus, but a single
        // leading condition should not silently discard one found later).
        $leadingWhileCondition = null;
        $leadNonPunctForWhile = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($leadNonPunctForWhile !== []
            && mb_strtolower($leadNonPunctForWhile[0]->canonical ?? $leadNonPunctForWhile[0]->raw) === 'while'
        ) {
            $firstCommaIdx = null;
            foreach ($tokens as $ti => $t) {
                if ($t->type === LexicalTokenType::Punctuation && $t->raw === ',') {
                    $firstCommaIdx = $ti;
                    break;
                }
            }
            if ($firstCommaIdx !== null) {
                $afterComma = array_values(array_filter(
                    array_slice($tokens, $firstCommaIdx + 1),
                    static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
                ));
                if ($afterComma !== [] && $afterComma[0]->type === LexicalTokenType::Condition && $afterComma[0]->canonical === 'when') {
                    $parsedLeadingWhile = $this->conditionParser->parse(array_slice($tokens, 1, $firstCommaIdx - 1));
                    if (($parsedLeadingWhile['kind'] ?? null) !== 'unresolved') {
                        $leadingWhileCondition = $parsedLeadingWhile;
                        $tokens = array_values(array_slice($tokens, $firstCommaIdx + 1));
                    }
                }
            }
        }

        // AbilityShapeClassifier routes BOTH "When <subject> <verb>" and "At
        // the start/end of <owner>'s <phase>" to the Triggered shape (both ARE
        // triggered abilities per the rules), but they are different grammars
        // needing different parsers - dispatch on the leading token's type
        // rather than assuming "When" (see PhaseTriggerParser's docblock for
        // why conflating them was a real, measured bug).
        // "Once each turn, when an enemy unit dies while I'm at a
        // battlefield, ..." (Pyke, Returned unl-145-219/unl-145a-219) - a
        // leading frequency clause on a TRIGGERED ability (rule 383.1). The
        // classifier routed it here (not to Replacement, no would/instead);
        // strip the three literal words plus their trailing comma so the
        // rest parses as an ordinary "when <trigger>" clause, and carry the
        // limit as a UseRestrictionNode (the SAME node ActivatedAbilityNode/
        // ReplacementAbilityNode already use for "Use only once per turn").
        // Attached to the final triggered node below via $useRestriction.
        $useRestriction = null;
        $leadNonPunct = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if (count($leadNonPunct) > 3
            && mb_strtolower($leadNonPunct[0]->canonical ?? $leadNonPunct[0]->raw) === 'once'
            && mb_strtolower($leadNonPunct[1]->canonical ?? $leadNonPunct[1]->raw) === 'each'
            && mb_strtolower($leadNonPunct[2]->canonical ?? $leadNonPunct[2]->raw) === 'turn'
        ) {
            $useRestriction = ['kind' => 'use_restriction', 'purposes' => null, 'frequency' => 'once_per_turn', 'condition' => null];
            // Drop tokens up to and including the third word ("turn") and any
            // punctuation immediately following it (the clause-terminating
            // comma), so $tokens starts at "when".
            $seen = 0;
            $cut = 0;
            foreach ($tokens as $ti => $t) {
                if ($t->type !== LexicalTokenType::Punctuation) {
                    $seen++;
                    if ($seen === 3) {
                        $cut = $ti + 1;
                        break;
                    }
                }
            }
            while (isset($tokens[$cut]) && $tokens[$cut]->type === LexicalTokenType::Punctuation) {
                $cut++;
            }
            $tokens = array_values(array_slice($tokens, $cut));
        }

        $nonPunctuation = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunctuation !== [] && $nonPunctuation[0]->type === LexicalTokenType::Duration) {
            return $this->phaseTriggerParser->parse($tokens);
        }
        if ($nonPunctuation !== [] && $nonPunctuation[0]->type === LexicalTokenType::Determiner
            && mb_strtolower($nonPunctuation[0]->raw) === 'the'
        ) {
            return $this->firstTimeTriggerParser->parse($tokens);
        }

        // "when an enemy unit dies WHILE I'M AT A BATTLEFIELD, ..." (Pyke,
        // Returned unl-145-219/unl-145a-219) - an intervening condition
        // (schema's TriggeredAbilityNode.condition, rule pattern
        // cond_if_then) folded into the trigger clause with "while".
        // Locate it in the pre-comma clause and parse it into a real
        // ConditionNode. Scoped to a "while" INSIDE the trigger clause
        // (before the first comma) so an ordinary effect "while" is untouched.
        //
        // A RECOGNISED condition is then CUT from the tokens the trigger
        // clause parser reads (task-184): rule 383.2.a.1 makes "while I'm at
        // a battlefield" a condition on the SOURCE, not a part of the event,
        // and leaving it in the span made the subject classifier read it as
        // an unreadable place - Pyke's "an enemy unit dies" kept its object
        // but lost its location (`unrecorded`), and Vex, Apathetic's "an
        // opponent plays a unit" lost both (`any/unrecorded`), since the
        // "a unit" object filter below only reads an exact two-word tail.
        $condition = null;
        $firstComma = null;
        foreach ($tokens as $ti => $t) {
            if ($t->type === LexicalTokenType::Punctuation && $t->raw === ',') {
                $firstComma = $ti;
                break;
            }
        }
        $clauseTokens = $firstComma !== null ? array_slice($tokens, 0, $firstComma) : $tokens;
        $whileIdx = null;
        foreach ($clauseTokens as $ti => $t) {
            if (mb_strtolower($t->canonical ?? $t->raw) === 'while') {
                $whileIdx = $ti;
                break;
            }
        }
        $triggerTokens = $tokens;
        if ($whileIdx !== null) {
            $parsedCondition = $this->conditionParser->parse(array_values(array_slice($clauseTokens, $whileIdx + 1)));
            if (($parsedCondition['kind'] ?? null) !== 'unresolved') {
                $condition = $parsedCondition;
                $triggerTokens = array_values([
                    ...array_slice($tokens, 0, (int) $whileIdx),
                    ...($firstComma !== null ? array_slice($tokens, (int) $firstComma) : []),
                ]);
            }
        }

        $result = $this->triggerParser->parse($triggerTokens);
        if (isset($result['failureReason'])) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', $result['words']),
                'reason' => "trigger clause: {$result['failureReason']}",
            ];
        }

        if ($leadingWhileCondition !== null) {
            $condition = $condition !== null
                ? ['kind' => 'logical', 'op' => 'and', 'conditions' => [$leadingWhileCondition, $condition]]
                : $leadingWhileCondition;
        }

        // "When you play A SPELL, ... banish IT." (Virtuoso unl-181-219/
        // unl-226-219/unl-226-star-219 + 14 other corpus cards sharing this
        // "When you play a <TYPE>" shape) - the SUBJECT here is "you" (a
        // player action, correctly resolved to reference=controller), but
        // the OBJECT of the verb ("a spell") was never captured anywhere:
        // TriggerClauseParser leaves it in _unparsedContext, and nothing
        // downstream ever turns it into a filter OR gives it a binding for
        // "it" to resolve against later - a SILENT gap (0 diagnostics on
        // every one of these 17 cards) explicitly flagged by this method's
        // own pre-existing comment on the fillDanglingTargetBindings call
        // below ("ogn-112-298: 'play a spell... then recycle IT' - 'it'
        // means the just-played spell... SequenceEffectParser's own fill
        // pass already tried and, if still null, deliberately declined to
        // guess"). MatchesFilterConditionNode already exists in the schema
        // for exactly this ('when a player plays a spell constrains
        // card_played's card parameter to cardTypeIds=[spell]' - its own
        // $comment, designed but never wired here), placed into
        // TriggerNode.filters; "it" resolves via ReferenceNode(role=
        // 'event_param', eventParam='card') instead of a target_binding,
        // since there is no Choose step to bind to - the object is
        // inherent to the event itself. Scoped narrowly to card_played (the
        // only verb evidenced with this "a TYPE" trailing shape in the
        // corpus) to avoid touching other verbs' own established
        // _unparsedContext conventions (e.g. "with a spell" source-type
        // filtering, a different existing mechanism).
        $eventParamFilter = null;
        $ordinalFilter = null;
        if ($result['triggerNode']['events'] === ['card_played']) {
            $unparsedCanon = array_map(
                static fn (string $w): string => mb_strtolower($w),
                $result['triggerNode']['_unparsedContext'] ?? [],
            );
            // "When you play YOUR FIRST CARD EACH TURN, ..." (Astral Heron,
            // ven-044-166, the only corpus card with this wording) - the
            // same per-turn ordinal restriction FirstTimeTriggerParser
            // builds for the "The first time <subject> <verb> each turn"
            // grammar, here expressed as an ordinal ADJECTIVE on the verb's
            // object instead of a leading "The first time" clause, so that
            // parser is never reached and the whole restriction was landing
            // in _unparsedContext silently (the trigger read as "whenever
            // you play any card"). No card type is named ("card"), so this
            // produces the ordinal filter alone, with no companion
            // matches_filter.
            if ($unparsedCanon === ['your', 'first', 'card', 'each', 'turn']) {
                $ordinalFilter = [
                    'kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn',
                    'eventId' => 'card_played', 'phase' => null,
                ];
            }
            if (in_array($unparsedCanon[0] ?? null, ['a', 'an'], true)
                && in_array($unparsedCanon[1] ?? null, ['spell', 'unit', 'gear', 'rune'], true)
                && !isset($unparsedCanon[2])
            ) {
                $eventParamFilter = [
                    'kind' => 'matches_filter',
                    'of' => ['role' => 'event_param', 'eventParam' => 'card'],
                    'filter' => [
                        'cardTypeIds' => [$unparsedCanon[1]], 'tags' => [], 'lacksTags' => [],
                        'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                    ],
                ];
            }
        }

        $triggerReference = $result['triggerNode']['reference'];
        if (is_array($triggerReference) && array_key_exists('filter', $triggerReference) && ($triggerReference['bindingId'] ?? null) === null) {
            // "When a friendly unit moves from my location, I may be moved
            // WITH IT." (Stealthy Pursuer) - a filtered-object trigger
            // subject (TargetNode shape, unlike a fixed role like 'self')
            // gets a bindingId so the EFFECT can reference the exact object
            // that fired the trigger via "it"/"them", the same way a
            // "Choose" step's target gets one for later sentences in
            // SequenceEffectParser. No corpus card currently needs more than
            // one trigger-subject binding per ability, so a single fixed
            // name (EffectWrapperParser::TRIGGER_SUBJECT_BINDING_ID) is
            // enough rather than a per-ability counter.
            $triggerReference['bindingId'] = EffectWrapperParser::TRIGGER_SUBJECT_BINDING_ID;
        }

        $effectTokens = $this->markMoveOriginLocationWord($result);

        // "When I hold, AT THE START OF YOUR NEXT MAIN PHASE, you may move
        // an enemy unit to this battlefield." (Iascylla unl-050-219) - rule
        // 391.2's own Delayed Trigger family: a trigger's resolution
        // setting up a SECOND, later trigger, "recognized by describing a
        // specific time of the turn". Reuses the SAME nested-phase-trigger
        // delegation KeywordAbilityResolver::buildNestedTriggered() already
        // does for a Legion/Level trailer, just from this top-level
        // trigger's own effect position instead - a leading Duration token
        // here always means the effect IS a nested TriggeredAbilityNode,
        // never a plain action/sequence.
        $effectNonPunct = array_values(array_filter($effectTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($effectNonPunct !== [] && $effectNonPunct[0]->type === LexicalTokenType::Duration) {
            $nestedTrigger = $this->phaseTriggerParser->parse($effectTokens);
            if (($nestedTrigger['kind'] ?? null) === 'triggered') {
                return [
                    'kind' => 'triggered',
                    'permissiveKeywordIds' => [],
                    'trigger' => $this->withAlternatives([
                        'events' => $result['triggerNode']['events'],
                        'logic' => $result['triggerNode']['logic'],
                        'reference' => $triggerReference,
                        'subject' => $result['triggerNode']['subject'],
                        'filters' => [],
                    ], $result),
                    'condition' => null,
                    // Wrapped, not inlined: TriggeredAbilityNode is not a
                    // member of the EffectNode union, and deliberately stays
                    // out of it (see DelayedAbilityEffectNode's own $comment).
                    'effect' => ['kind' => 'delayed_ability', 'ability' => $nestedTrigger],
                ];
            }
        }

        // "When I hold, [Add] Rainbow AT THE START OF YOUR NEXT MAIN
        // PHASE." (Blue Sentinel unl-087-219/unl-087a-219) - the SAME
        // nested-delayed-phase-trigger idea as just above, but the timing
        // clause trails the effect instead of leading it (no comma
        // separating them at all - the whole rest of the sentence IS the
        // timing clause). Was ALREADY silently dropping "at the start of
        // your next Main Phase" into _unparsedContext with zero
        // diagnostics before this fix (the effect still "resolved" as an
        // immediate add_resource, misrepresenting a delayed ability as an
        // instant one). A synthetic trailing comma token lets
        // PhaseTriggerParser::parse() reuse its own clause/effect split
        // unmodified (it always expects one) - fed an EMPTY effect this
        // way, then overwritten with the real head effect afterward.
        $durationIndex = null;
        foreach ($effectTokens as $i => $token) {
            if ($token->type === LexicalTokenType::Duration
                && in_array($token->canonical, ['at the start of', 'at the end of'], true)
            ) {
                $durationIndex = $i;
                break;
            }
        }
        if ($durationIndex !== null) {
            $headTokens = array_slice($effectTokens, 0, $durationIndex);
            $tailTokens = array_slice($effectTokens, $durationIndex);
            $nestedTrigger = $this->phaseTriggerParser->parse([...$tailTokens, new LexicalToken(',', LexicalTokenType::Punctuation)]);
            if (($nestedTrigger['kind'] ?? null) === 'triggered' && $headTokens !== []) {
                $nestedTrigger['effect'] = $this->sequenceParser->parse($headTokens);

                return [
                    'kind' => 'triggered',
                    'permissiveKeywordIds' => [],
                    'trigger' => $this->withAlternatives([
                        'events' => $result['triggerNode']['events'],
                        'logic' => $result['triggerNode']['logic'],
                        'reference' => $triggerReference,
                        'subject' => $result['triggerNode']['subject'],
                        'filters' => [],
                    ], $result),
                    'condition' => null,
                    // Wrapped, not inlined: TriggeredAbilityNode is not a
                    // member of the EffectNode union, and deliberately stays
                    // out of it (see DelayedAbilityEffectNode's own $comment).
                    'effect' => ['kind' => 'delayed_ability', 'ability' => $nestedTrigger],
                ];
            }
        }

        $effect = $this->sequenceParser->parse($effectTokens);
        $effect = self::oneOfTheGroup($effect, $triggerReference);

        if (($triggerReference['bindingId'] ?? null) !== null && ($effect['kind'] ?? null) !== 'sequence') {
            // "When a friendly unit attacks a battlefield you control, give
            // it -1 Might this turn." (ogn-255-298/ogn-303-298) /
            // "When a unit moves from here, give it +1 Might this turn."
            // (ogn-277-298) - a BARE (non-sequence) effect whose only
            // possible "it" antecedent is the trigger's own subject just
            // bound above. Scoped to non-sequence effects deliberately:
            // a multi-step sequence can establish its OWN closer antecedent
            // first (ogn-112-298: "play a spell... then recycle IT" - "it"
            // means the just-played spell, not the conquering unit that
            // triggered this ability at all) which SequenceEffectParser's
            // own fill pass already tried and, if still null, deliberately
            // declined to guess at - blindly filling here too would
            // overwrite an honest "don't know" with a WRONG answer instead
            // of a merely incomplete one.
            // The trigger subject answers a place pronoun only if it IS a place - the same
            // WHERE/WHAT split the event-parameter fill below makes. "When I move to a
            // battlefield, you may move an enemy unit to THAT BATTLEFIELD" (Irresistible
            // Faefolk unl-112-219, Fae Porter sfd-125-221) put the moving unit in the
            // destination slot, so the enemy unit was moved "to" a unit. Both cards have a
            // right answer, supplied a few lines down as `move_completed.to_location`; this
            // guard is what stops the subject claiming the slot before it arrives.
            // is_array guard, not a bare chain: an empty filter is emitted as `(object) []`,
            // and indexing a stdClass is fatal.
            $subjectFilter = $triggerReference['filter'] ?? null;
            $subjectIsPlace = is_array($subjectFilter)
                && ($subjectFilter['cardTypeIds'] ?? null) === ['battlefield'];
            $effect = $this->sequenceParser->fillDanglingTargetBindings(
                $effect,
                $triggerReference['bindingId'],
                $subjectIsPlace,
            );
        } elseif (($triggerReference['bindingId'] ?? null) === null && isset($triggerReference['role']) && ($effect['kind'] ?? null) !== 'sequence') {
            // "When a player plays a spell, they may give a unit THEY CONTROL
            // here +1 Might this turn." (Abandoned Hall, unl-205-219) - the
            // trigger subject here is a FIXED role (any_player), not a
            // filtered TargetNode with a bindingId (Stealthy Pursuer's case
            // just above) - "a player"/"an opponent"/"each player" etc. never
            // get a bindingId (TriggerSubjectParser::ROLE_PATTERNS only ever
            // emits a bare role). "They control" in the effect still needs
            // the SAME antecedent though - filled by replacing the dangling
            // controllerRef wholesale with the trigger's own fixed role (no
            // targetBindingId concept applies to a role like 'any_player',
            // unlike an object binding). Deliberately runs BEFORE the
            // card-eventParam fill just below and uses the CONTROLLER-REF-
            // scoped sibling (not the general fillDanglingReferencesWithFixedRole
            // - see its own docblock for why order/scoping matters here:
            // an unscoped fill running before the card-fill would greedily
            // consume EVERY dangling node, including ones that should
            // resolve to "the played card" instead, e.g. unl-218-219's own
            // still-open "they may pay [E]1 to [Buff] IT" gap).
            $effect = $this->sequenceParser->fillDanglingControllerRefsWithFixedRole($effect, $triggerReference['role']);
        }

        // Any target_binding STILL dangling after SequenceEffectParser's
        // own internal antecedent-fill pass (which already tried every
        // CLOSER antecedent within the effect itself, e.g. a Choose step)
        // can only mean "it"/"them" referring to the event's own object -
        // safe to fill unconditionally, unlike the trigger-subject fill
        // just above (which is deliberately scoped to non-sequence
        // effects for the opposite reason: a closer antecedent might
        // still be found WITHIN a multi-step sequence for that case).
        //
        // That argument was written for `card_played` and then gated behind
        // "did we also build a filter for it", which had nothing to do with
        // it: the reasoning holds for ANY event that names an object. It now
        // runs whenever the trigger's events share one, and the name comes
        // from `EventDictionary.json` rather than the hardcoded 'card' - the
        // dictionary has always declared these parameters (`unit_stunned`
        // carries a `unit`, `card_played` a `card`) and nothing read them.
        //
        // Events that name NO object are the reason this is not
        // unconditional: "When you conquer, ... give it +1 Might" has no
        // conquered *object* in the dictionary - a battlefield and a player,
        // nothing a pronoun points at - so filling would attach "it" to
        // something the event does not carry. Those stay dangling and stay
        // visible in `report-gaps`, which is the honest answer until the
        // dictionary says otherwise.
        // Third guard, and the one that took two readings of the artifacts to find: the
        // trigger's subject must be a PLAYER, not a bound game object.
        //
        // "When YOU play a unit, ... buff it" - the subject is a player, the object is a
        // separate card, and "it" is that card. But "When I ATTACK, you may play an
        // Equipment ... and attach it" (Rell, Magnetic) has `gains_attacker_designation`,
        // whose object is the attacker - which IS the ability's own source, already bound as
        // the trigger subject. The pronouns left dangling in such an effect refer to things
        // established later in the sentence (the Equipment just played, the cards just
        // revealed), never back to the source, which the text would call "me".
        // Rek'Sai filled three references that way, all three wrong.
        //
        // The rule falls straight out of the one the trigger-subject fill above already
        // states: when the subject IS an object, that fill has already offered it as the
        // antecedent, and anything still dangling afterwards means something else.
        $subjectIsPlayer = ($triggerReference['bindingId'] ?? null) === null;

        $eventObjectParam = is_string($result['eventObjectParam'] ?? null) && $subjectIsPlayer
            ? $result['eventObjectParam']
            : null;

        // The third guard is about the OBJECT and applies to it alone. It says that when the
        // trigger's subject is itself a game object, that object has already been offered as
        // an antecedent, so a still-dangling pronoun means something else. That reasoning says
        // nothing about the event's player, which the subject fill never offered - so the
        // actor is taken whenever the dictionary names exactly one.
        $eventActorParam = is_string($result['eventActorParam'] ?? null)
            ? $result['eventActorParam']
            : null;

        // The literal belongs to the `$eventParamFilter` branch and to nothing else: that
        // branch is built only for `events === ['card_played']`, whose declared object is
        // named `card`. Leaving it as a bare `?? 'card'` on the call made it a fallback for
        // the WHOLE gate instead, and opening that gate for the actor immediately proved how
        // sharp it was - ten cards triggered by `conquered`/`held` got their pronouns filled
        // with a `card` parameter those events do not declare ("replace THAT BATTLEFIELD"
        // became a card), straight through the second guard. `PronounAntecedentTest`
        // caught it, which is the whole reason that guard has a test of its own.
        $objectParam = $eventObjectParam ?? ($eventParamFilter !== null ? 'card' : null);

        // The place, taken whenever the dictionary names exactly one - no companion guard,
        // because none of the three above is about it. The subject fill offers the trigger's
        // own object, never its location, so a dangling place reference cannot be something
        // already answered; and a location slot is only ever reached by a pronoun that is
        // grammatically a place ("that battlefield", "there"), which no object or player can
        // satisfy anyway.
        //
        // This is the pair `conquered`/`held` finally answering the pronouns the note above
        // describes them mis-answering: it records ten such cards getting a `card` parameter
        // those events do not declare, and the fix then was to shut the fallback off. Shutting
        // it off left the pronouns dangling, which was right - `battlefield` is what they
        // always meant, and it was declared all along.
        $eventLocationParam = is_string($result['eventLocationParam'] ?? null)
            ? $result['eventLocationParam']
            : null;

        // "When I move TO A BATTLEFIELD, you may move an enemy unit to THAT BATTLEFIELD."
        // (Irresistible Faefolk unl-112-219, Fae Porter sfd-125-221) - `move_completed` is
        // the one event declaring TWO locations (`from_location`, `to_location`), so
        // EventParameterIndex answers null for it by its own single-parameter rule, and
        // rightly: a bare place pronoun after "when X moves" is genuinely ambiguous between
        // origin and destination.
        //
        // The trigger clause resolves it, and it is the only thing that can. The direction
        // word survives in the trigger's own _unparsedContext, which is exactly how
        // markMoveOriginLocationWord already reads the mirror case ("moves FROM a location"
        // -> the origin, Lillia's rule-359.3.f.3 example). Same signal, other preposition;
        // written here rather than as a second sentinel because "that battlefield" is a whole
        // noun phrase with its own filter, not the single word "there" that one rewrites.
        if ($eventLocationParam === null
            && ($result['triggerNode']['events'] ?? []) === ['move_completed']
            && mb_strtolower(($result['triggerNode']['_unparsedContext'] ?? [])[0] ?? '') === 'to'
        ) {
            $eventLocationParam = 'to_location';
        }

        if ($objectParam !== null || $eventActorParam !== null || $eventLocationParam !== null) {
            $effect = $this->sequenceParser->fillDanglingReferencesWithEventParam(
                $effect,
                $objectParam,
                $eventActorParam,
                $eventLocationParam,
            );
        }

        // "When you [Stun] an enemy unit AT A BATTLEFIELD, you may move me to THAT
        // BATTLEFIELD." (Vex, Mocking unl-055-219 and its variant) - the trigger names a
        // place the EVENT does not carry: `unit_stunned` declares `unit` and `source` and no
        // location, correctly, because a Stun happens to a unit rather than to a place. So
        // the pass above has nothing to put in the destination and the card read as "move me
        // to no battlefield in particular".
        //
        // The battlefield the card means is the stunned unit's own, which
        // `location_of_event_param` (schema 2.136) states without inventing a parameter the
        // dictionary does not declare - the alternative considered and rejected was adding a
        // location parameter to `unit_stunned`, which would have made the dictionary lie
        // about the event to make one card parse.
        //
        // Both guards matter: an event that DOES declare a location has already answered
        // (that is the branch above, and it must win), and without an object parameter there
        // is nothing whose location this could be.
        if ($eventLocationParam === null && $objectParam !== null) {
            $effect = $this->fillPlaceWithEventParamLocation($effect, $objectParam, false);
        }

        // AFTER the event parameters, never before: this is the last resort, and it is only
        // last if everything the trigger can answer has already been asked. See
        // resolveSelfPronouns() for what happened when it ran earlier.
        $effect = $this->resolveSelfPronouns($effect);
        $effect = self::foldPaidCostCondition($effect);
        $effect = self::thatMuchIsTheComparedAmount($effect);

        $node = [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => $this->withAlternatives([
                'events' => $result['triggerNode']['events'],
                'logic' => $result['triggerNode']['logic'],
                'reference' => $triggerReference,
                'subject' => $result['triggerNode']['subject'],
                // 383.2.a.1 (task-218) — and the conditional statement the clause itself already read
                // (`TriggerClauseParser::drawAct()`), under its own key.
                'filters' => array_values(array_filter([
                    $eventParamFilter,
                    $ordinalFilter,
                    ...($result['triggerNode']['_actFilters'] ?? []),
                ])),
            ], $result),
            'condition' => $condition,
            'effect' => $effect,
        ];
        // Optional field: only emitted when a leading "Once each turn," was
        // stripped above (unl-145-219/unl-145a-219), so every other triggered
        // node stays byte-for-byte unchanged (the key is absent, not null).
        if ($useRestriction !== null) {
            $node['useRestriction'] = $useRestriction;
        }

        return $node;
    }

    /**
     * <a id="un-des-objets-du-fait"></a>
     * **383.4.e.2.a / 355.5 — « *When one or more friendly units attack here, give ONE OF THEM +2 [M]* »** (`Demacian
     * Standard` rad-156-167, task-227) : quand le sujet du déclencheur est un GROUPE (`at_least 1`, « *one or more* »),
     * « *them* » est ce groupe, et « *one of them* » désigne UN de ses objets — `fromAmong` vers `trigger_subject`, une
     * désignation obligatoire (« *one* », pas « *up to one* »). Le partitif nu, lu ailleurs comme une sélection dans
     * le lot d'un regard (« *draw one* »), restait sans lot et se liait à lui-même. Seul le partitif d'UN objet est
     * relu ; tout autre nœud est rendu intact.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private static function oneOfTheGroup(array $effect, mixed $triggerReference): array
    {
        if (!is_array($triggerReference) || ($triggerReference['determiner'] ?? null) !== 'at_least'
            || ($triggerReference['quantity'] ?? null) !== ['kind' => 'constant', 'amount' => 1]
            || !is_array($effect['target'] ?? null)
        ) {
            return $effect;
        }

        $target = $effect['target'];
        $among = $target['fromAmong'] ?? null;

        if (($target['determiner'] ?? null) !== 'up_to' || ($target['quantity'] ?? null) !== ['kind' => 'constant', 'amount' => 1]
            || !is_array($among) || ($among['role'] ?? null) !== 'target_binding'
            || !in_array($among['targetBindingId'] ?? null, [null, $target['bindingId'] ?? null], true)
        ) {
            return $effect;
        }

        $effect['target']['determiner'] = 'a';
        $effect['target']['quantity'] = null;
        $effect['target']['fromAmong'] = ['role' => 'target_binding', 'targetBindingId' => EffectWrapperParser::TRIGGER_SUBJECT_BINDING_ID];

        return $effect;
    }

    /**
     * "When I move FROM a location, ... there." (Lillia, Fae Fawn - rule
     * 359.3.f.3's own worked example: "her triggered ability will... note the
     * location she moved from") - "there" in the effect means the location
     * self moved AWAY from, which by the time the effect resolves is no
     * longer self's own location, unlike every OTHER "here"/"there" in the
     * corpus (which always means self's CURRENT location - after a "moves
     * TO a battlefield" trigger, after a conquer/hold with no move involved
     * at all). ActionEffectParser's leaf parsers have no visibility into the
     * trigger clause that produced $result, so instead of threading trigger
     * context through every leaf parser's signature, this ONE call site -
     * the only place that already holds both the trigger and the
     * not-yet-parsed effect tokens - rewrites the specific "there" token
     * into ActionEffectParser::MOVE_ORIGIN_SENTINEL before handing the
     * remainder off. Every other trigger shape (including "moves TO a
     * battlefield", "moves" with no direction at all) leaves the tokens
     * untouched, so "here"/"there" keep resolving to self exactly as before.
     *
     * @param array{triggerNode: array, remainderTokens: list<LexicalToken>} $result
     * @return list<LexicalToken>
     */
    private function markMoveOriginLocationWord(array $result): array
    {
        $events = $result['triggerNode']['events'] ?? [];
        $unparsedContext = $result['triggerNode']['_unparsedContext'] ?? [];
        $isMoveFromOrigin = in_array('move_completed', $events, true)
            && mb_strtolower($unparsedContext[0] ?? '') === 'from';

        if (!$isMoveFromOrigin) {
            return $result['remainderTokens'];
        }

        $sawThere = false;

        return array_map(
            static function (LexicalToken $t) use (&$sawThere): LexicalToken {
                if (!$sawThere && $t->type === LexicalTokenType::Word && mb_strtolower($t->raw) === 'there') {
                    $sawThere = true;

                    return new LexicalToken($t->raw, $t->type, ActionEffectParser::MOVE_ORIGIN_SENTINEL, $t->numericValue);
                }

                return $t;
            },
            $result['remainderTokens'],
        );
    }

    /**
     * "As you play me, add the Baron Pit battlefield token to the board if
     * it's not there already. If you do, I enter there." (Baron Nashor -
     * unl-147-219/unl-147a-219/unl-238-219, the only corpus family with this
     * exact paragraph, NAME='Baron Pit' for all three) - a fully custom
     * skeleton matcher (same discipline as tryParseChooseThenSwapMove /
     * tryParseOpponentRevealsHandThenPlayStun): every word outside the token
     * NAME is verified in canonical form, only the name (the words between
     * "add the" and "battlefield") varies. "As you play me" is an entry
     * ability (rule 349/356 area) modeled as a TriggeredAbilityNode on
     * card_played/self, exactly like "As you play this, name a tag" (The List
     * unl-138-219). The effect is a two-step sequence:
     *   1. create_token of a PREDEFINED NAMED battlefield token
     *      (TokenSpecNode.name, schema 2.112) added to the board, guarded by
     *      onlyIfAbsent=true ("if it's not there already" - the token is
     *      unique). bindingId set so step 2 can point at it.
     *   2. self moves to that battlefield ("I enter there").
     * The "If you do," gating of step 2 is a runtime cross-step data
     * dependency the schema has no clean node for (the same class of gap as
     * the pronoun->binding Choose one documented in the handoff): it is
     * folded into the sequence here because the named battlefield token is
     * guaranteed present after step 1 regardless (newly added or already
     * there), so Baron Nashor entering it is the invariant outcome. Named
     * battlefield tokens are otherwise entirely unmodeled today (the "Brush"
     * token of unl-195-219/unl-233-219 still drops into _unparsedContext -
     * this matcher deliberately covers only the exact "As you play me, add"
     * entry shape, not the "replace that battlefield with" shape).
     *
     * SINCE TASK-184 THE NODE IS A ReplacementAbilityNode on entered_board/self and no longer a
     * TriggeredAbilityNode on card_played. Rule 369.3: "Replacement Effects that apply to a unit
     * as it enters the Board can be identified by ... describing a game action that occurs 'as' a
     * unit enters" - "As you play me ... I enter there" is the location the unit ENTERS, not a
     * Play Effect (383.4.a) that would move it after it entered somewhere else. The two steps are
     * unchanged; what "If you do" gates is read by the engine (EntryLocationTokenShape), which
     * takes it literally: the unit enters the token battlefield when THIS play added it.
     *
     * @param list<LexicalToken> $tokens
     */
    private function tryParseAddNamedBattlefieldTokenEntry(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $raw = array_map(static fn (LexicalToken $t): string => $t->raw, $words);

        if (array_slice($canon, 0, 6) !== ['as', 'you', 'play', 'me', 'add', 'the']) {
            return null;
        }
        $bfOffset = array_search('battlefield zone', array_slice($canon, 6), true);
        if ($bfOffset === false || $bfOffset === 0) {
            return null;
        }
        $bfIdx = 6 + $bfOffset;
        $name = implode(' ', array_slice($raw, 6, $bfIdx - 6));
        $tail = array_slice($canon, $bfIdx);
        if ($tail !== ['battlefield zone', 'token', 'to', 'the', 'play area', 'if', "it's", 'not', 'there', 'already', 'if', 'you', 'do', 'i', 'entered_board', 'there']) {
            return null;
        }

        $slug = preg_replace('/[^a-z0-9]+/', '_', mb_strtolower($name));
        $slug = trim((string) $slug, '_');
        $bindingId = ($slug !== '' ? $slug : 'named') . '_battlefield';

        $createToken = [
            'kind' => 'create_token',
            'bindingId' => $bindingId,
            'token' => [
                'cardTypeIds' => ['battlefield'],
                'tags' => [],
                'might' => null,
                'domains' => [],
                'entersReady' => false,
                'grantedKeywordIds' => [],
                'name' => $name,
            ],
            'copySource' => null,
            'destination' => ['zoneId' => 'board', 'owner' => null],
            'onlyIfAbsent' => true,
        ];

        $move = [
            'kind' => 'action', 'effectId' => 'move', 'amount' => null,
            'target' => TargetNodeFactory::forReference(['role' => 'self']),
            'source' => null, 'fromZone' => null,
            'toZone' => [
                'zoneId' => 'battlefield', 'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $bindingId]),
            ],
            'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
            'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];

        return [
            'kind' => 'replacement',
            'watchedEvent' => ['events' => ['entered_board'], 'logic' => null, 'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::self(), 'filters' => []],
            'replacement' => ['kind' => 'sequence', 'steps' => [$createToken, $move]],
            'useRestriction' => null,
        ];
    }

    /**
     * "When you play me, choose an opponent. They reveal their hand. Choose
     * a card revealed this way and banish it. When they hold, return it to
     * their hand (even if I'm no longer on the board)." (Ashe, Focused
     * unl-169-219, the only corpus card with this shape) - a fully custom
     * skeleton matcher (same discipline as tryParseAddNamedBattlefieldTokenEntry
     * / SequenceEffectParser's own tryParseOpponentRevealsHandThenPlayStun),
     * every word verified in canonical form. Two distinct problems bundled
     * into one card, built together on explicit user instruction:
     *
     *   1. "Choose a card revealed this way and banish it." - the "and
     *      banish it" continuation after a Choose step has no existing
     *      grammar path (SequenceEffectParser::isChoose()'s own "and
     *      <second target>" continuation only handles a SECOND filtered
     *      selection, not a following ACTION on the first one). "revealed
     *      this way" means "from the hand just revealed by the chosen
     *      opponent" - resolved directly to that Choose step's own
     *      bindingId (zone=hand, owner=target_binding), the SAME shape
     *      Insightful Investigator (unl-135-219) already uses for "a card
     *      FROM THEIR HAND" - not a generic filter, since nothing else in
     *      the corpus needs "revealed this way" represented on its own.
     *
     *   2. "When they hold, return it to their hand (even if I'm no longer
     *      on the board)." is a SEPARATE Triggered Ability generated by the
     *      first, not a continuation of its effect sequence - rule 391.5
     *      (Delayed Linked Ability): since the generating ability's own
     *      effect (banish) moved the card to a non-board zone, this
     *      second ability's active window is tied to THAT OBJECT's zone
     *      (rule 391.5.a/391.5.c.1), not the source's own board presence
     *      (rule 383.2.c's ordinary default) - exactly what "even if I'm no
     *      longer on the board" states outright. Modeled as a SECOND
     *      top-level TriggeredAbilityNode via TriggeredAbilityNode.linkedTo
     *      (schema 2.116), returned here as '_companionTriggered' and
     *      appended by assemble() - the same second-AbilityNode mechanism
     *      already used for Scorchclaw/Monch's compound Static grant
     *      ('_companionReplacement'), just for a different node kind. Its
     *      trigger.reference and linkedTo both reuse the FIRST ability's own
     *      "Choose an opponent"/"Choose a card" bindingIds directly - a
     *      deliberate cross-ability reference, justified specifically by
     *      rule 391.5 being about a Delayed Linked Ability that outlives and
     *      references the ability that generated it.
     *
     * @param list<LexicalToken> $tokens the WHOLE ability's tokens, checked
     *     from the very start (mirrors tryParseAddNamedBattlefieldTokenEntry)
     */
    private function tryParseAsheFocusedRevealBanishReturn(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $expected = [
            'when', 'you', 'play', 'me', 'chosen', 'a', 'opponent',
            'they', 'reveal', 'their', 'hand',
            'chosen', 'a', 'card', 'reveal', 'this', 'way', 'and', 'banish', 'it',
            'when', 'they', 'hold', 'return', 'it', 'to', 'their', 'hand',
            'even', 'if', "i'm", 'no', 'longer', 'on', 'the', 'play area',
        ];
        if ($canon !== $expected) {
            return null;
        }

        $opponentBindingId = 'chosen_opponent_1';
        $cardBindingId = 'banished_card_1';
        $opponentRef = ['role' => 'target_binding', 'targetBindingId' => $opponentBindingId];
        $cardRef = ['role' => 'target_binding', 'targetBindingId' => $cardBindingId];
        $bareAction = static fn (string $effectId, ?array $target, ?array $source): array => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null, 'target' => $target, 'source' => $source,
            'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];
        $boundTarget = static fn (array $reference): array => TargetNodeFactory::forReference($reference);

        // Rule 355.9.a (schema 2.160, task-185) - "choose an opponent" designates a PLAYER: the same
        // `playerRole` every other "Choose an opponent" of the corpus carries. Without it the node read
        // as an object choice with no classification at all.
        $chooseOpponent = ['kind' => 'choose', 'target' => ['bindingId' => $opponentBindingId, 'determiner' => 'a', 'quantity' => null, 'playerRole' => 'opponent', 'filter' => (object) [], 'zone' => null]];

        $revealAction = $bareAction('reveal', null, $opponentRef);
        $revealAction['fromZone'] = ['zoneId' => 'hand', 'owner' => $opponentRef];

        $chooseCard = ['kind' => 'choose', 'target' => ['bindingId' => $cardBindingId, 'determiner' => 'a', 'quantity' => null, 'filter' => (object) [], 'zone' => ['zoneId' => 'hand', 'owner' => $opponentRef]]];

        $banishAction = $bareAction('banish', $boundTarget($cardRef), null);

        $returnAction = $bareAction('return', $boundTarget($cardRef), null);
        $returnAction['toZone'] = ['zoneId' => 'hand', 'owner' => ['role' => 'owner_of_binding', 'targetBindingId' => $cardBindingId]];

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => ['events' => ['card_played'], 'logic' => null, 'reference' => ['role' => 'controller'],
                'subject' => TriggerSubject::self(), 'filters' => []],
            'condition' => null,
            'effect' => ['kind' => 'sequence', 'steps' => [$chooseOpponent, $revealAction, $chooseCard, $banishAction]],
            '_companionTriggered' => [
                'kind' => 'triggered',
                'permissiveKeywordIds' => [],
                'trigger' => ['events' => ['held'], 'logic' => null, 'reference' => $opponentRef,
                    'subject' => TriggerSubject::any(), 'filters' => []],
                'condition' => null,
                'effect' => $returnAction,
                'linkedTo' => $cardRef,
            ],
        ];
    }

    /**
     * "As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag."
     * (Ivern, Friend to All unl-177-219/unl-177a-219, the only corpus card
     * with this shape) - a fully custom skeleton matcher, checked from
     * buildStaticAbility (like tryParseAddNamedBattlefieldTokenEntry) since
     * AbilityShapeClassifier routes every "As you play me/this, ..." group
     * to Static by default (its narrow Triggered exception only recognizes
     * the literal "As you play THIS" - a SPELL's own self-reference, e.g.
     * The List unl-138-219 - not "As you play ME", a PERMANENT's; widening
     * the classifier itself risks the 3 OTHER "As you play me" families
     * already resolved from within the Static path - Baron Nashor's own
     * token-entry matcher, and PlayCostAbilityParser's "As you play me, you
     * may <cost> as an additional cost" family). Builds a full
     * TriggeredAbilityNode(card_played/self) directly, the same pattern
     * tryParseAddNamedBattlefieldTokenEntry already uses.
     *
     * Rule 133.8/143.1: Tags are real card characteristics (not a separate
     * "named" bookkeeping concept the way NameTagEffectNode's open "name a
     * tag" is for The List) - rule 479.2.a lists Tags among the
     * Trait-Altering Effects layer's own inherent traits, so "I gain that
     * tag" is layer='trait', operation='grant_tag' (schema 2.119, additive -
     * unlike set_trait's Might assignment, this doesn't replace existing
     * tags). The choice itself reuses ChooseOptionEffectNode ('Bird'/'Cat'/
     * '/Dog'/'Poro' are abstract named options here, not game objects -
     * exactly what that node was built for), and grantedTag reads the
     * picked value back via ReferenceNode(role='chosen_option').
     *
     * @param list<LexicalToken> $tokens
     */
    private function tryParseChooseTagThenGainTag(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 5) !== ['as', 'you', 'play', 'me', 'chosen']) {
            return null;
        }

        $pos = 5;
        $count = count($canon);
        $options = [];
        while ($pos < $count && $canon[$pos] !== 'i') {
            if ($canon[$pos] !== 'or') {
                $options[] = mb_strtolower($words[$pos]->raw);
            }
            $pos++;
        }
        if (count($options) < 2 || array_slice($canon, $pos) !== ['i', 'gain', 'that', 'tag']) {
            return null;
        }

        $bindingId = 'chosen_tag_1';

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => ['events' => ['card_played'], 'logic' => null, 'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::self(), 'filters' => []],
            'condition' => null,
            'effect' => [
                'kind' => 'sequence',
                'steps' => [
                    ['kind' => 'choose_option', 'chooser' => ['role' => 'controller'], 'options' => $options, 'bindingId' => $bindingId],
                    [
                        'kind' => 'modifier', 'layer' => 'trait', 'operation' => 'grant_tag',
                        'target' => TargetNodeFactory::forReference(['role' => 'self']),
                        'attribute' => null, 'amount' => null, 'grantedKeywordId' => null, 'grantedCost' => null,
                        'grantedAbility' => null, 'grantedAbilityPool' => null,
                        'grantedTag' => ['role' => 'chosen_option', 'targetBindingId' => $bindingId],
                        'copySource' => null, 'copyScope' => null, 'permissionId' => null,
                        'duration' => ['kind' => 'permanent', 'condition' => null],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param list<LexicalToken> $tokens
     */
    private function buildStaticAbility(array $tokens): array
    {
        $baronNashor = $this->tryParseAddNamedBattlefieldTokenEntry($tokens);
        if ($baronNashor !== null) {
            return $baronNashor;
        }

        $ivern = $this->tryParseChooseTagThenGainTag($tokens);
        if ($ivern !== null) {
            return $ivern;
        }

        $result = $this->playCostParser->parse($tokens) ?? $this->staticParser->parse($tokens);
        if (($result['kind'] ?? null) === 'unresolved') {
            // Bare action, no subject at all ("Add [Energy]2.", "Ready 2
            // runes.") - AbilityShapeClassifier's "static" default catches
            // anything that isn't Triggered/Activated/Replacement, so a real
            // leaf action falls here too, not just declarative have/can/cost
            // sentences. Tried ONLY after both other parsers fail (same
            // ordering already proven safe in KeywordAbilityResolver's
            // buildDependentStatic for Legion/Level trailers) - a naive
            // unconditional fallback here earlier would have broken "As an
            // additional cost to play me, kill a unit." by swallowing the
            // cost-consequence sentence as a bare action - not an issue now
            // since PlayCostAbilityParser already resolves that pattern
            // before this fallback is ever reached.
            $effect = $this->sequenceParser->parse($tokens);
            // 'modifier' added to the list for Bandle Tree (ogn-278-298): "You may hide an
            // additional card here" resolves to a permission, which is a ModifierEffectNode,
            // and this list rejected it - so a sentence the grammar had just read correctly
            // came back UNRESOLVED. StaticAbilityNode.modifier accepts an EffectNode, and a
            // modifier is one; nothing else in the union needed changing.
            if (in_array($effect['kind'] ?? null, ['action', 'sequence', 'conditional', 'for_each', 'optional', 'cost_gated', 'would_instead', 'delayed', 'choose_option', 'choose', 'modifier'], true)) {
                // Wrapped in a StaticAbilityNode (condition=null, modifier=
                // effect) rather than returned bare - AbilityNode's oneOf has
                // no member for a bare EffectNode at the TOP level, only
                // nested inside StaticAbilityNode.modifier (already widened
                // to accept EffectNode directly). Found by validating
                // Zhonya's Hourglass (a GEAR, not a spell, so it never gets
                // buildAbilityNode's is_spell='spell_effect' wrapper) against
                // the schema and seeing "oneOf matched 0 branches" - the bare
                // sequence had been silently schema-invalid here all along,
                // just never noticed because no non-spell card had reached
                // this exact fallback with multi-step content before.
                return ['kind' => 'static', 'condition' => null, 'modifier' => $effect];
            }
        }

        return $result;
    }

    /**
     * Builds the companion ReplacementAbilityNode for a compound "<grant>
     * and enter ready/exhausted" Static ability (Scorchclaw unl-016-219,
     * Monch unl-035-219 - see assemble()'s own comment on
     * '_companionReplacement'). Mirrors ReplacementAbilityParser's own
     * self-subject "I enter ready" construction exactly (same watchedEvent/
     * replacement shape, rule 182.1.d/391.3), just reached from a different
     * caller with the condition already resolved rather than parsed from a
     * leading "if" clause. Narrowed to the self-subject case only (both
     * corpus examples are "I have.../I cost..." - a filtered non-self
     * subject would need the event_param/matches_filter wiring
     * ReplacementAbilityParser's own non-self branch uses, not evidenced
     * here).
     */
    private function buildEntryStateReplacement(?array $condition, array $target, string $effectId): array
    {
        $reference = $target['reference'] ?? ['role' => 'self'];
        $filters = $condition !== null ? [$condition] : [];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['entered_board'],
                'subject' => TriggerSubject::fromReference($reference),
                'logic' => null,
                'reference' => $reference,
                'filters' => $filters,
            ],
            'replacement' => [
                'kind' => 'action',
                'effectId' => $effectId,
                'target' => TargetNodeFactory::forReference($reference),
                'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
                'ignoresCost' => null, 'costReduction' => null,
            ],
            'useRestriction' => null,
        ];
    }

    private function buildActivatedAbility(array $tokens): array
    {
        $colonIndex = null;
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonIndex = $i;
                break;
            }
        }

        $costTokens = $colonIndex !== null ? array_slice($tokens, 0, $colonIndex) : [];
        $effectTokens = $colonIndex !== null ? array_slice($tokens, $colonIndex + 1) : $tokens;

        [$permissiveKeywordIds, $effectTokens] = $this->extractPermissiveKeywords($effectTokens);
        [$useRestriction, $effectTokens] = $this->extractUseRestriction($effectTokens);
        [$costModifiers, $effectTokens] = $this->extractCostModifiers($effectTokens);

        // Schéma 2.161 — « *Spend this Energy only to play spells* » dit ce que « *Use only to play
        // spells* » dit, et `Lux, Crownguard` est imprimée des deux façons : la seconde écriture
        // est ramenée à la première ({@see SpendRestrictionNormalizer} `#la-preuve`). Ici et non
        // dans le parseur de phrase, parce que ce qui se déplace est un pas de l'EFFET vers un
        // champ de la CAPACITÉ — les deux ne sont assemblés qu'à cette ligne.
        // Schema 2.169 (task-191) — {@see PaidCostBinding}.
        [$costs, $effect] = PaidCostBinding::bind(
            $this->costParser->parse($costTokens),
            $this->resolveSelfPronouns($this->sequenceParser->parse($effectTokens)),
        );

        return $this->spendRestrictions->normalize([
            'kind' => 'activated',
            'costs' => $costs,
            'costModifiers' => $costModifiers,
            'permissiveKeywordIds' => $permissiveKeywordIds,
            'effect' => $effect,
            'useRestriction' => $useRestriction,
        ]);
    }

    /**
     * Fills any reference still dangling with `self`, when the effect itself names the
     * ability's own source and nothing else could answer.
     *
     * "Choose a player. They gain control of THIS and recall IT." (Glowstone ven-133-166) —
     * both pronouns mean the source. No earlier pass can say so: the sequence antecedent
     * search wants a filtered target and finds a bare self-reference, and the sequence's only
     * Choose picks a PLAYER, so "it" stayed null on a card whose whole ability is about it.
     *
     * **Placement is the substance of this method.** The same fallback was first written
     * inside SequenceEffectParser, where it looked natural and was wrong: that parser runs
     * BEFORE the event-parameter fill, so a "last resort" there pre-empts it. "When you buff
     * a friendly unit, … ready IT" (Mistfall) became the source instead of `unit_buffed.unit`,
     * and "replace THAT BATTLEFIELD" (Green Father) became the source instead of
     * `conquered.battlefield`. The dangling count fell by eight while two verified meanings
     * broke — caught by PronounAntecedentTest and SemanticCompletenessTest, not by the count.
     * Whoever fills last must be whoever knows the trigger, which is this class.
     *
     * The guard is a target whose reference is exactly `{role: 'self'}` with an EMPTY filter.
     * A self-reference carrying a filter describes a category that merely includes the source,
     * which does not license reading a later pronoun as the source itself.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function resolveSelfPronouns(array $effect): array
    {
        if (!$this->namesSourceDirectly($effect)) {
            return $effect;
        }

        return $this->fillWithSelf($effect, false);
    }

    /**
     * Fills dangling references with `self`, skipping every LOCATION slot.
     *
     * The exclusion is not caution, it is a correction: without it, "When you [Stun] an enemy
     * unit at a battlefield, you may move me to THAT BATTLEFIELD" (Vex, Mocking unl-055-219)
     * resolved its destination to the source's own location — "move me to where I already
     * am", when the card means the battlefield the stun happened at. `self` IS a legitimate
     * reading of a place elsewhere ("here" is the source's own battlefield), which is exactly
     * why it cannot be the fallback: the two are indistinguishable once written, so a wrong
     * one is unfalsifiable.
     *
     * Same two signals for a place that the sequence parser's own fill uses — the `location`
     * key, and a target whose filter admits battlefields and nothing else.
     *
     * @param array<string, mixed>|mixed $node
     *
     * @return array<string, mixed>|mixed
     */
    private function fillWithSelf($node, bool $inLocationSlot)
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return $inLocationSlot ? $node : ['role' => 'self'];
        }

        $filter = $node['filter'] ?? null;
        $here = $inLocationSlot
            || (is_array($filter) && ($filter['cardTypeIds'] ?? null) === ['battlefield']);

        foreach ($node as $key => $value) {
            $node[$key] = $this->fillWithSelf($value, $here || $key === 'location');
        }

        return $node;
    }

    /**
     * Whether a STEP of this effect acts on the ability's source directly.
     *
     * Walks only step positions — the effect itself, a sequence's steps, a cost_gated's
     * `then` — and reads only their own `target`. It does NOT descend into costs, token
     * destinations or nested filters, and that restriction is the whole guard.
     *
     * A first version recursed freely and accepted a `self` anywhere. "When you conquer or
     * hold, you may discard 1 and EXHAUST ME to play a ready Reflection unit token there. IT
     * becomes a copy… Give IT [Temporary]" (Deceiver unl-199-219 and two reprints) then read
     * both pronouns as Deceiver, because "exhaust me" — a COST — was taken as evidence that
     * the ability is about its source. Both pronouns mean the token it just made. Paying with
     * yourself is not talking about yourself.
     *
     * @param array<string, mixed>|mixed $node
     */
    private function namesSourceDirectly($node): bool
    {
        if (!is_array($node)) {
            return false;
        }

        $target = $node['target'] ?? null;
        if (is_array($target)
            && ($target['reference']['role'] ?? null) === 'self'
            && ($target['filter'] ?? null) == (object) []
        ) {
            return true;
        }

        foreach ($node['steps'] ?? [] as $step) {
            if ($this->namesSourceDirectly($step)) {
                return true;
            }
        }

        return isset($node['then']) && $this->namesSourceDirectly($node['then']);
    }

    /**
     * "[A][A]: Draw 1. EACH PLAYER MAY USE THIS ABILITY ONCE ON THEIR TURN (EVEN IF THEY DON'T CONTROL THIS
     * BATTLEFIELD)." (Black Market rad-158-167, task-215) - rule 190.6.c: the ability names who may use it, so each
     * player controls it when they activate it, whoever controls the battlefield; rule 377.2.b: "once on their
     * turn" is a condition on using it - on the activating player's own turn (304), once. The SAME
     * UseRestrictionNode Azir's "Use only once per turn" writes (`frequency: once_per_turn`), with two keys of
     * schema 2.184 emitted only here: `byEachPlayer` (any player may activate it, control aside) and `onOwnTurn`
     * (only during the activating player's turn).
     *
     * @param list<LexicalToken> $tokens
     * @param list<string>       $canon the words after "use", punctuation stripped
     * @return array{0: array<string, mixed>, 1: list<LexicalToken>}|null
     */
    private function eachPlayerMayUseOnTheirTurn(array $tokens, int $useIndex, array $canon): ?array
    {
        $head = [];
        for ($j = $useIndex - 1; $j >= 0 && count($head) < 3; $j--) {
            if ($tokens[$j]->type !== LexicalTokenType::Punctuation) {
                array_unshift($head, mb_strtolower($tokens[$j]->canonical ?? $tokens[$j]->raw));
            }
        }

        if ($head !== ['each', 'player', 'may']
            || array_slice($canon, 0, 6) !== ['this', 'ability', 'once', 'on', 'their', 'turn']
            || (array_slice($canon, 6) !== [] && array_slice($canon, 6) !== ['even', 'if', 'they', "don't", 'control', 'this', 'battlefield zone'])
        ) {
            return null;
        }

        $restriction = [
            'kind' => 'use_restriction', 'purposes' => null, 'frequency' => 'once_per_turn', 'condition' => null,
            'byEachPlayer' => true, 'onOwnTurn' => true,
        ];

        return [$restriction, array_slice($tokens, 0, $j + 1)];
    }

    /**
     * "Use only to play spells." (Daughter of the Void, Lux, Crownguard) -
     * rule 377.2.b: a condition on "using" an Activated Ability gates its
     * activation; rule 430.3 places Add Reactions inside the paying of
     * another card's costs, so the restriction names what that card may be.
     * The trailing sentence becomes ActivatedAbilityNode.useRestriction
     * instead of leaking into the effect as an unresolved step. "Use only
     * once per turn." (Azir, Ascendant) is ALSO matched here now (schema
     * 2.70's frequency field). Sibling shapes ("or use gear abilities",
     * "Use only if ...") do NOT match either skeleton required here and
     * keep their current honest unresolved handling.
     *
     * @param list<LexicalToken> $tokens
     * @return array{0: ?array, 1: list<LexicalToken>}
     */
    private function extractUseRestriction(array $tokens): array
    {
        $cardTypeIds = ['unit', 'gear', 'spell', 'rune', 'legend', 'battlefield'];
        foreach ($tokens as $i => $token) {
            if ($token->type !== LexicalTokenType::Word || mb_strtolower($token->raw) !== 'use') {
                continue;
            }
            $tail = array_values(array_filter(
                array_slice($tokens, $i + 1),
                static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
            ));
            $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $tail);

            $eachPlayer = $this->eachPlayerMayUseOnTheirTurn($tokens, $i, $canon);
            if ($eachPlayer !== null) {
                return $eachPlayer;
            }

            // "Use only to play gear or use gear abilities." (Fire Below
            // the Mountain, sfd-189-221/sfd-244-221, the only corpus cards
            // with this compound shape) - TWO purposes at once: playing an
            // object of the given type, OR activating one of its
            // ALREADY-PRINTED Activated Abilities (rule 430.3's Add
            // Reaction gating extended to cover using another card's own
            // ability, not just paying to play it). New 'activate_ability'
            // UseRestrictionNode purpose action (schema 2.85). Checked
            // before the single-purpose "only to play X" branch below
            // (count(canon)===4 there never collides with this 8-word
            // shape, but checking the more specific compound form first
            // keeps the two readable as alternatives rather than an
            // accidental fallthrough).
            if (count($canon) === 8
                && array_slice($canon, 0, 3) === ['only', 'to', 'play']
                && in_array($canon[3], $cardTypeIds, true)
                && array_slice($canon, 4, 2) === ['or', 'use']
                && $canon[6] === $canon[3]
                && $canon[7] === 'ability'
            ) {
                $restriction = [
                    'kind' => 'use_restriction',
                    'purposes' => [
                        ['action' => 'play', 'cardTypeIds' => [$canon[3]]],
                        ['action' => 'activate_ability', 'cardTypeIds' => [$canon[3]]],
                    ],
                    'frequency' => null,
                    'condition' => null,
                ];

                return [$restriction, array_slice($tokens, 0, $i)];
            }

            if (count($canon) === 4
                && array_slice($canon, 0, 3) === ['only', 'to', 'play']
                && in_array($canon[3], $cardTypeIds, true)
            ) {
                $restriction = [
                    'kind' => 'use_restriction',
                    'purposes' => [['action' => 'play', 'cardTypeIds' => [$canon[3]]]],
                    'frequency' => null,
                    'condition' => null,
                ];

                return [$restriction, array_slice($tokens, 0, $i)];
            }

            // "Use only once per turn." (Azir, Ascendant - sfd-050-221/
            // sfd-050a-221, the only corpus cards with this exact phrasing)
            // - a FREQUENCY restriction rather than a purpose one (schema
            // 2.70's UseRestrictionNode.frequency, added specifically for
            // this card per the node's own original $comment flagging it as
            // a deliberately-unmodeled sibling gap).
            // "Exhaust a friendly unit: Ready a unit. Use THIS ABILITY only once EACH turn." (Riven, Deserter
            // rad-114-167, task-213) - the same frequency (377.2.b, a condition on using an Activated Ability), the ability named and
            // "each" for "per": two impressions of one restriction.
            if (array_slice($canon, 0, 2) === ['this', 'ability']) {
                $canon = array_slice($canon, 2);
            }
            if ($canon === ['only', 'once', 'per', 'turn'] || $canon === ['only', 'once', 'each', 'turn']) {
                $restriction = ['kind' => 'use_restriction', 'purposes' => null, 'frequency' => 'once_per_turn', 'condition' => null];

                return [$restriction, array_slice($tokens, 0, $i)];
            }

            // "Use only if you've played an Equipment this turn." (Emperor
            // of the Sands, sfd-197-221/sfd-247-221) - the condition-shaped
            // sibling this node's own $comment had flagged as unmodeled
            // (schema 2.86's 'condition' field). Reuses EventOccurredConditionNode
            // (schema 2.44, "if an enemy unit has died this turn") rather
            // than a new node - "you've played a/an TYPE this turn" is
            // exactly that shape (eventId='card_played', filtered by TYPE,
            // scope='this_turn'), just never checked from THIS position
            // before. "Equipment" is a TAG (not a CardTypeId - Equipment is
            // a Gear subtype, same reading sfd-011-221/sfd-184-221 already
            // use), hardcoded as the one evidenced case rather than a
            // general tag lookup (AstAssembler has no TagIdLookupInterface
            // injected). Only THIS plain skeleton is recognized - Prodigal
            // Explorer's "chosen enemy units and/or gear twice this turn
            // with spells or unit abilities" and The Zero Drive's bare "if
            // unattached" are structurally different and stay unresolved
            // (see HANDOFF.md known-gaps).
            if (count($canon) === 7
                && $canon[0] === 'only' && $canon[1] === 'if' && $canon[2] === "you've" && $canon[3] === 'play'
                && in_array($canon[4], ['a', 'an'], true)
                && $canon[6] === 'this turn'
            ) {
                $typeWord = $canon[5];
                $filter = $typeWord === 'equipment'
                    ? ['cardTypeIds' => [], 'tags' => ['Equipment'], 'lacksTags' => [], 'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null]
                    : (in_array($typeWord, $cardTypeIds, true)
                        ? ['cardTypeIds' => [$typeWord], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null]
                        : null);
                if ($filter !== null) {
                    $restriction = [
                        'kind' => 'use_restriction',
                        'purposes' => null,
                        'frequency' => null,
                        'condition' => ['kind' => 'event_occurred', 'eventId' => 'card_played', 'filter' => $filter, 'scope' => 'this_turn', 'count' => null, 'sourceCardTypeIds' => null],
                    ];

                    return [$restriction, array_slice($tokens, 0, $i)];
                }
            }

            // "Use only if you've chosen enemy units and/or gear twice this
            // turn with spells or unit abilities." (Prodigal Explorer,
            // sfd-199-221/sfd-248-221, the only corpus card with this
            // shape) - rule 355.10's 'choose' verb again (same as
            // 'targets_me', schema 2.78), this time as a COUNTED historical
            // event rather than a live filter: "chosen enemy units and/or
            // gear" -> filter cardTypeIds=['unit','gear'] (an inclusive
            // reading, matching "and/or" - either type, or both, satisfies
            // it), "twice" -> count=2 (schema 2.89's new field, "at least
            // this many" rather than the node's original "at least one"),
            // "with spells or unit abilities" -> sourceCardTypeIds=
            // ['spell','unit'] (schema 2.89's new field - WHAT did the
            // choosing, not what was chosen). Exact literal skeleton match
            // (same discipline as every other single-card shape in this
            // file) - "and/or" tokenizes as two separate Connector tokens
            // ('and' then 'or', the slash carries no token of its own).
            if ($canon === [
                'only', 'if', "you've", 'chosen', 'opponent', 'unit', 'and', 'or', 'gear',
                'twice', 'this turn', 'with', 'spell', 'or', 'unit', 'ability',
            ]) {
                $restriction = [
                    'kind' => 'use_restriction',
                    'purposes' => null,
                    'frequency' => null,
                    'condition' => [
                        'kind' => 'event_occurred',
                        'eventId' => 'chosen',
                        'filter' => [
                            'cardTypeIds' => ['unit', 'gear'], 'tags' => [], 'lacksTags' => [],
                            'controller' => 'enemy', 'namedConditions' => [], 'lacksNamedConditions' => [],
                            'hasKeywordIds' => [], 'excludes' => null,
                        ],
                        'scope' => 'this_turn',
                        'count' => ['kind' => 'constant', 'amount' => 2],
                        'sourceCardTypeIds' => ['spell', 'unit'],
                    ],
                ];

                return [$restriction, array_slice($tokens, 0, $i)];
            }

            $restriction = $this->chosenThisTurnRestriction($canon, $cardTypeIds);
            if ($restriction !== null) {
                return [$restriction, array_slice($tokens, 0, $i)];
            }
        }

        return [null, $tokens];
    }

    /**
     * "Use only if you've chosen an enemy unit this turn AND ONLY ONCE EACH TURN." (Hungry Wolf
     * ven-125-166, task-199) - rule 377.2.b: TWO conditions on using one Activated Ability, both of
     * which must hold. The first is the counted-event sibling of Prodigal Explorer's skeleton just
     * above (rule 355.10's 'choose', `eventId: chosen`, scope this_turn, at least once); the second
     * is Azir's frequency (`once_per_turn`, rule 383.3.e's "once each turn" said of an activation).
     * Both land on the ONE UseRestrictionNode, whose two fields are independent - until now the
     * sentence was read by the effect grammar as a third instruction ("restrict_permission
     * activate_this_ability" while the event held), which a reader refused by name.
     *
     * Written for X object ("a/an", an optional "opponent", one card type) and with or without the
     * trailing frequency; anything else keeps its current handling.
     *
     * @param list<string> $canon the sentence after "Use", punctuation stripped
     * @param list<string> $cardTypeIds the closed card-type words
     * @return array<string, mixed>|null a UseRestrictionNode-shaped array
     */
    private function chosenThisTurnRestriction(array $canon, array $cardTypeIds): ?array
    {
        $frequency = null;
        $tail = array_slice($canon, -5);
        if ($tail === ['and', 'only', 'once', 'each', 'turn'] || $tail === ['and', 'only', 'once', 'per', 'turn']) {
            $frequency = 'once_per_turn';
            $canon = array_slice($canon, 0, -5);
        }

        if (array_slice($canon, 0, 4) !== ['only', 'if', "you've", 'chosen'] || end($canon) !== 'this turn') {
            return null;
        }

        $object = array_slice($canon, 4, -1);
        if (in_array($object[0] ?? null, ['a', 'an'], true)) {
            $object = array_slice($object, 1);
        }

        $controller = null;
        if (($object[0] ?? null) === 'opponent') {
            $controller = 'enemy';
            $object = array_slice($object, 1);
        }

        if (count($object) !== 1 || !in_array($object[0], $cardTypeIds, true)) {
            return null;
        }

        return [
            'kind' => 'use_restriction',
            'purposes' => null,
            'frequency' => $frequency,
            'condition' => [
                'kind' => 'event_occurred',
                'eventId' => 'chosen',
                'filter' => [
                    'cardTypeIds' => [$object[0]], 'tags' => [], 'lacksTags' => [],
                    'controller' => $controller, 'namedConditions' => [], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null,
                ],
                'scope' => 'this_turn',
                'count' => null,
                'sourceCardTypeIds' => null,
            ],
        ];
    }

    /**
     * "Play a ready 3 Might Sprite unit token with [Temporary]. THIS
     * ABILITY COSTS [E]1 LESS FOR EACH FRIENDLY UNIT WITH [Temporary]."
     * (Bashful Bloom, unl-189-219/unl-230-219/unl-230-star-219, the only
     * corpus cards with this shape) - a trailing sentence on an Activated
     * Ability's own effect text, reducing THIS SAME ability's activation
     * cost. Reuses DynamicCostReductionParser's "I/This cost(s) X less..."
     * grammar (normally reached only for a top-level Static ability's own
     * PLAY cost) with the subject "This ability" stripped instead of "I"/
     * "This", and appliesTo overridden to 'ability_activation_cost' (just
     * wired for Hextech Gauntlets, unl-188-219) rather than the parser's own
     * default 'own_play_cost'. Same "extract a trailing sentence into a
     * dedicated field" pattern as extractUseRestriction just above.
     *
     * @param list<LexicalToken> $tokens
     * @return array{0: list<array>, 1: list<LexicalToken>}
     */
    private function extractCostModifiers(array $tokens): array
    {
        $sentences = [];
        $current = [];
        foreach ($tokens as $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '.') {
                if ($current !== []) {
                    $sentences[] = $current;
                }
                $current = [];
                continue;
            }
            $current[] = $token;
        }
        if ($current !== []) {
            $sentences[] = $current;
        }
        if (count($sentences) < 2) {
            return [[], $tokens];
        }

        $lastSentence = $sentences[count($sentences) - 1];
        $words = array_values(array_filter($lastSentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 2) !== ['this', 'ability']) {
            return [[], $tokens];
        }

        $modifier = $this->costReductionParser->parse(array_slice($words, 2));
        if (!is_array($modifier) || ($modifier['kind'] ?? null) !== 'cost_modifier') {
            return [[], $tokens];
        }
        $modifier['appliesTo'] = 'ability_activation_cost';

        array_pop($sentences);
        $remainingTokens = [];
        foreach ($sentences as $sentence) {
            $remainingTokens = [...$remainingTokens, ...$sentence, new LexicalToken('.', LexicalTokenType::Punctuation)];
        }

        return [[$modifier], $remainingTokens];
    }

    /**
     * "[Reaction], [Legion] — Add 1 Energy." - the source text brackets these
     * as if they were the ability's own leading keyword (AbilitySegmenter's
     * territory), but they are actually appearing INSIDE an already-colon-
     * prefixed Activated ability's effect, granting it the Reaction/Legion
     * permissive keyword rather than describing a separate ability. Found via
     * corpus validation: brackets are silently dropped by the Lexer (same
     * fate as the "+" sign was, before that was fixed), so "[Reaction]"
     * arrives here as the bare word "reaction" with no marker at all - the
     * only signal left that it is NOT a normal effect verb is that it is
     * followed (after an optional ", <keyword>" repeat) by an em-dash, and
     * that the word itself is a real KeywordDictionary id. ~17 corpus cards
     * (Seal of Rage/Focus/Insight/Strength/Discord/Unity, Energy Conduit,
     * Hand of Noxus, Prodigal Explorer, Ezreal Dashing, Azir Ascendant...).
     * The bracket around the FOLLOWING effect verb itself ("[Add]") needs no
     * special handling - it already tokenizes correctly as a plain ACTION
     * token regardless of the (dropped) brackets around it.
     *
     * @param list<LexicalToken> $effectTokens
     * @return array{0: list<string>, 1: list<LexicalToken>}
     */
    private function extractPermissiveKeywords(array $effectTokens): array
    {
        $keywordIds = [];
        $i = 0;
        $count = count($effectTokens);
        $expectingKeyword = true;

        while ($i < $count) {
            $token = $effectTokens[$i];

            if ($expectingKeyword) {
                if ($token->type === LexicalTokenType::Punctuation) {
                    break; // a keyword word was expected here, not punctuation
                }
                $candidate = mb_strtolower($token->canonical ?? $token->raw);
                if (!$this->keywordLookup->isKnownKeywordId($candidate)) {
                    break;
                }
                $keywordIds[] = $candidate;
                $i++;
                $expectingKeyword = false;
                continue;
            }

            // After a keyword word: a comma means another keyword word
            // follows ("[Reaction], [Legion] —"); an em-dash ends the
            // permissive-keyword prefix and starts the real effect; anything
            // else means this wasn't a permissive-keyword prefix at all.
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $i++;
                $expectingKeyword = true;
                continue;
            }
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '—') {
                return [$keywordIds, array_slice($effectTokens, $i + 1)];
            }
            break;
        }

        return [[], $effectTokens];
    }

    /**
     * The one diagnostics list, walked over BOTH sections.
     *
     * A single list rather than one per section, because every reader of an artifact reads
     * `diagnostics` and would otherwise have to learn there are two — the exact way
     * `report-unparsed` once went blind (it read a field the assembler never wrote, and
     * announced zero on a corpus dropping ~300 restrictions). Each entry says WHICH section it
     * belongs to instead, since `abilityIndex` alone stopped being an address the moment there
     * were two lists to index.
     *
     * @param list<array> $abilities
     * @param list<array> $effectTextAbilities
     * @return list<array>
     */
    private function collectDiagnostics(array $abilities, array $effectTextAbilities): array
    {
        $diagnostics = [];
        foreach ($abilities as $index => $ability) {
            $this->walkForUnresolved($ability, self::SECTION_RULES_TEXT, $index, '', $diagnostics);
        }

        foreach ($effectTextAbilities as $index => $ability) {
            $this->walkForUnresolved($ability, self::SECTION_EFFECT_TEXT, $index, '', $diagnostics);
        }

        return $diagnostics;
    }

    /**
     * @param list<array> $diagnostics
     */
    private function walkForUnresolved(
        mixed $node,
        string $section,
        int $abilityIndex,
        string $path,
        array &$diagnostics,
    ): void {
        if (!is_array($node)) {
            return;
        }

        if (($node['kind'] ?? null) === 'unresolved') {
            $diagnostics[] = [
                'code' => 'UNRESOLVED_NODE',
                'severity' => 'warning',
                'stage' => 'vocabulary_resolution',
                'message' => $node['reason'] ?? 'unresolved node',
                'section' => $section,
                'abilityIndex' => $abilityIndex,
                'path' => $path !== '' ? $path : null,
                'recoverable' => true,
            ];
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $this->walkForUnresolved($value, $section, $abilityIndex, $path . '/' . $key, $diagnostics);
            }
        }
    }

    /**
     * **383.2.a - la seconde condition d'une meme Condition**, recopiee du resultat du parseur de
     * clause sur le noeud emis (schema 2.159, {@see TriggerClauseParser::splitAlternatives()}).
     *
     * Elle passe par ici et non par le parseur lui-meme pour la raison qui fait deja reconstruire
     * les quatre autres clefs a trois endroits : c'est cet assembleur qui decide de la REFERENCE
     * finale du noeud (`$triggerReference`), donc lui seul peut composer le noeud complet. La clef
     * reste ABSENTE quand la clause n'ecrit qu'une condition.
     *
     * @param array<string, mixed> $trigger
     * @param array{triggerNode: array<string, mixed>, ...} $result
     * @return array<string, mixed>
     */
    private function withAlternatives(array $trigger, array $result): array
    {
        $alternatives = $result['triggerNode']['alternatives'] ?? [];
        if (is_array($alternatives) && $alternatives !== []) {
            $trigger['alternatives'] = $alternatives;
        }

        return $trigger;
    }

    /**
     * Rule 383.2.a.1 (task-169) - "When you play me, IF YOU PAID THE ADDITIONAL COST, move an enemy
     * gear to your base. You control it until I leave the board. If it's an Equipment, attach it to
     * me." (Akshan, Mischievous): a conditional statement immediately after the Condition "is part
     * of the Trigger Condition and not the Effect", so it governs EVERY instruction of the effect,
     * not only the sentence it is printed in. The sequence parser wraps the first sentence alone
     * (it knows nothing of the trigger); this folds the sentences that follow into that branch.
     *
     * Restricted to `paid_additional_cost` - the only leading condition the corpus prints in front
     * of more than one sentence (measured: Akshan alone) - so no other card's artifact moves.
     *
     * @param mixed $effect
     *
     * @return mixed
     */
    private static function foldPaidCostCondition(mixed $effect): mixed
    {
        if (!is_array($effect) || ($effect['kind'] ?? null) !== 'sequence' || !is_array($effect['steps'] ?? null)) {
            return $effect;
        }

        $steps = array_values($effect['steps']);
        $head = $steps[0] ?? null;

        if (count($steps) < 2 || !is_array($head) || ($head['kind'] ?? null) !== 'conditional'
            || ($head['else'] ?? null) !== null
            || ($head['condition']['kind'] ?? null) !== 'named'
            || ($head['condition']['conditionId'] ?? null) !== 'paid_additional_cost'
        ) {
            return $effect;
        }

        $then = $head['then'] ?? null;
        $folded = is_array($then) && ($then['kind'] ?? null) === 'sequence' ? array_values($then['steps'] ?? []) : [$then];
        $head['then'] = ['kind' => 'sequence', 'steps' => [...$folded, ...array_slice($steps, 1)]];

        return $head;
    }

    /**
     * Rule 467.2.c.4 / 359.3.e.14 (task-170) - "if you assigned 5 or more EXCESS DAMAGE to enemy units,
     * you may deal THAT MUCH to an enemy unit" (Sivir, Ambitious): "that much" is the quantity the
     * condition has just compared, not the ChosenAmountValueNode of a "pay any amount" cost - there is
     * no such cost on the card. ActionEffectParser writes `chosen_amount` for every "that much" (Bullet
     * Time is its first occupant); this replaces it, inside the conditional's branch, by the compared
     * value node itself.
     *
     * Restricted to `excess_damage_assigned` - the only compared quantity a "that much" follows in the
     * corpus (measured: Sivir, Ambitious x2) - and to a branch with no cost_gated, so Bullet Time's
     * chosen amount can never be reached.
     *
     * @param mixed $effect
     *
     * @return mixed
     */
    private static function thatMuchIsTheComparedAmount(mixed $effect): mixed
    {
        $left = is_array($effect) && ($effect['kind'] ?? null) === 'conditional'
            && ($effect['condition']['kind'] ?? null) === 'comparison'
            ? ($effect['condition']['left'] ?? null)
            : null;

        if (!is_array($left) || ($left['kind'] ?? null) !== 'excess_damage_assigned'
            || str_contains((string) json_encode($effect['then'] ?? null), '"cost_gated"')
        ) {
            return $effect;
        }

        $effect['then'] = self::replaceChosenAmount($effect['then'] ?? null, $left);

        return $effect;
    }

    /**
     * @param mixed                $node
     * @param array<string, mixed> $value
     *
     * @return mixed
     */
    private static function replaceChosenAmount(mixed $node, array $value): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['amount']['kind'] ?? null) === 'chosen_amount') {
            $node['amount'] = $value;
        }

        foreach ($node as $key => $child) {
            if ($key !== 'amount' && is_array($child)) {
                $node[$key] = self::replaceChosenAmount($child, $value);
            }
        }

        return $node;
    }
}
