<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface;

/**
 * Parses the "grant" part of a modifier sentence - everything AFTER the target
 * is already resolved, shared by both surface forms found in the corpus:
 *
 *   - Imperative, verb-first: "Give <target> <GRANT>" (40 corpus sentences)
 *   - Declarative, subject-first: "<target> have/has/becomes <GRANT>" (the
 *     entire content of most Static-shape abilities)
 *
 * Two grant shapes, both validated against the corpus:
 *
 *   - Arithmetic: "[+|-]N <stat>[, to a minimum/maximum of M <stat>]" e.g.
 *     "+2 Might this turn", "-4 Might this turn, to a minimum of 1 Might".
 *     The sign is a separate Punctuation token ("-4" tokenizes as PUNCT('-'),
 *     NUMBER('4')), not part of the number itself - checked explicitly.
 *   - Keyword grant(s): one or more KeywordDictionary names, joined by "and"
 *     (e.g. "Shield 3 and Tank"), each optionally carrying its own numeric
 *     parameter (Assault 2, Shield 3). Keyword names are NOT in Lexicon.json
 *     (that vocabulary lives in KeywordDictionary only) so this class does its
 *     own case-insensitive KeywordDictionary lookup via KeywordIdLookupInterface,
 *     the same interface AbilitySegmenter already depends on.
 *
 * Returns a LIST because "Shield 3 and Tank" grants two separate keywords -
 * two ModifierEffectNode entries, not one node with two keyword ids.
 */
final class ModifierGrantParser
{
    /** Kato the Arm's chosen unit, named by both halves of its grant (task-167). */
    private const GRANTED_UNIT_BINDING = 'granted_unit_1';

    /**
     * Identifiant LITTÉRAL et fixe du premier `+N` d'une phrase « *…, then an additional…* »,
     * pour que la seconde instruction puisse le désigner. Jamais tiré de `$nextBindingId` :
     * ce compteur court sur toute la génération du corpus, donc en consommer un de plus
     * renumérote les bindings de chaque carte analysée ensuite — 245 artefacts réécrits pour
     * deux changements réels, la fois où ça a été fait (`docs/CARDAST.md` §4 et §7).
     */
    private const ADDITIONAL_GRANT_BINDING = 'additional_grant_target_1';

    /**
     * « *it is the only unit you control there* » — la forme canonique EXACTE, relevée sur la
     * sortie du tokenizer et non retapée depuis la carte.
     */
    private const ONLY_UNIT_YOU_CONTROL_THERE = ['it', 'is', 'the', 'only', 'unit', 'you', 'control', 'there'];

    /**
     * The standard strip-all-punctuation filter every caller applies to a
     * sentence, EXCEPT that a '-' sign sitting immediately before a Number
     * token is kept. parse() below has always checked for that PUNCT('-')
     * to emit operation='decrease' (see the class docblock), but every
     * caller was stripping ALL punctuation first, so the check never fired:
     * all 25 corpus "-N <stat>" debuffs (Give a unit -4 Might..., Stunned
     * enemy units here have -8 Might...) were silently recorded as
     * operation='increase' - a full semantic inversion with zero
     * diagnostics. ('+' needs no such treatment: the Lexer drops it before
     * tokens exist, so a signless number was already correctly 'increase'.)
     *
     * @param list<LexicalToken> $tokens
     * @return list<LexicalToken>
     */
    public static function stripPunctuationKeepSigns(array $tokens): array
    {
        $tokens = array_values($tokens);
        $result = [];
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation
                && !($token->raw === '-' && isset($tokens[$i + 1]) && self::isSignedAmount($tokens, $i + 1))
            ) {
                continue;
            }
            $result[] = $token;
        }

        return $result;
    }

    /**
     * What a '-' sign may stand in front of: a Number ("-2 [M]"), or - since task-211 - the Might
     * symbol of a grant whose number is what an "equal to" phrase computes ("–[M] this turn equal to
     * the number of exhausted units you control", High Note rad-048-167). The second form requires
     * the "equal" that makes it an amount: "give me -[M]" in a list of effects (Sona, Harmonious,
     * Spirit's Refuge) names a CATEGORY of effect, not a grant, and keeps its sign stripped.
     *
     * @param list<LexicalToken> $tokens
     */
    private static function isSignedAmount(array $tokens, int $at): bool
    {
        if ($tokens[$at]->type === LexicalTokenType::Number) {
            return true;
        }

        if ($tokens[$at]->type !== LexicalTokenType::Symbol || $tokens[$at]->canonical !== 'might') {
            return false;
        }

        for ($i = $at + 1, $n = count($tokens); $i < $n; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Duration) {
                continue;
            }

            return $tokens[$i]->type === LexicalTokenType::Operator && $tokens[$i]->canonical === 'equal';
        }

        return false;
    }

    public function __construct(
        private readonly KeywordIdLookupInterface $keywordLookup,
        private readonly TargetPhraseParser $targetParser,
        /** Null hors du générateur ; voir AstDiscardJournal. */
        private readonly ?AstDiscardJournal $discardJournal = null,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens tokens after the target has already
     *     been consumed by the caller
     * @param array $target the already-resolved TargetNode-shaped array
     * @return list<array> one or more ModifierEffectNode-shaped arrays, or a
     *     single UnresolvedEffectNode-shaped array if nothing recognized
     */
    public function parse(array $tokens, array $target): array
    {
        $duration = $this->extractTrailingDuration($tokens);
        $tokens = $duration['remaining'];

        // « *Other friendly units have +1 [M] **here**.* » (`Darius, Executioner` ×4,
        // `Garen, Commander`) — le « here » qualifie la CIBLE et non le montant, et il était
        // consommé sans être représenté : le nœud sortait `zone: null`, c'est-à-dire un bonus
        // GLOBAL là où la carte le borne à une Location. Le moteur appliquerait donc PLUS que
        // la carte, le sens NON SÛR que `.agent/mesures.md#trailing-clause-tarife` distingue de
        // celui d'`En Garde` — deux pertes de sens opposé sous un même site de tarif.
        //
        // Il est retiré ICI, avant tout le reste, parce qu'il n'appartient à aucune des trois
        // traînes qui suivent : ce n'est ni un second grant, ni un état d'entrée, ni une
        // seconde instruction, c'est une restriction sur les objets que le grant vise. Le
        // retirer d'abord garde donc les trois détections suivantes sur des tokens propres.
        $narrowedToSourceLocation = $this->stripTrailingHereQualifier($tokens, $target);
        if ($narrowedToSourceLocation !== null) {
            $tokens = $narrowedToSourceLocation['remaining'];
            $target = $narrowedToSourceLocation['target'];
        }

        $keywordsCopyGrant = $this->tryParseMyKeywordsAndMightGrant($tokens, $target, $duration['duration']);
        if ($keywordsCopyGrant !== null) {
            return $keywordsCopyGrant;
        }

        $keywordFromKeyword = $this->tryParseKeywordEqualToMyKeyword($tokens, $target, $duration['duration']);
        if ($keywordFromKeyword !== null) {
            return $keywordFromKeyword;
        }

        // "I have +2 Might and [Ganking]." (Sivir, Mercenary sfd-143-221/
        // sfd-143a-221; Level-dependent unl-075-219/unl-047-219; unl-108-219
        // - 5 corpus cards, 3 of them already counted "resolved" before this
        // fix) - tryParseArithmetic has no concept of a trailing "and
        // KEYWORD" continuation (only "to a minimum/maximum of..."/"for
        // each..."), so it silently ignored everything after the Might
        // amount and the keyword grant vanished with ZERO diagnostics - the
        // same "0 diagnostic but semantically wrong" bug class found
        // repeatedly in this pipeline. Stripped here, before arithmetic
        // parsing, so tryParseArithmetic never even sees the trailing words
        // it would have silently dropped.
        $wordsForTrailer = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $trailingKeywordGrant = null;
        $arithmeticTokens = $tokens;
        if (count($wordsForTrailer) >= 2) {
            $lastWord = $wordsForTrailer[count($wordsForTrailer) - 1];
            $secondLastWord = $wordsForTrailer[count($wordsForTrailer) - 2];
            $lastNormalized = mb_strtolower(str_replace('-', '_', $lastWord->raw));
            if (mb_strtolower($secondLastWord->canonical ?? $secondLastWord->raw) === 'and'
                && $this->keywordLookup->isKnownKeywordId($lastNormalized)
            ) {
                $trailingKeywordGrant = [
                    'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_keyword',
                    'target' => $target, 'attribute' => null, 'amount' => null,
                    'grantedKeywordId' => $lastNormalized, 'duration' => $duration['duration'],
                ];
                // Drop the trailing "and KEYWORD" from what arithmetic
                // parsing sees - locate it by TOKEN identity (not just word
                // count) so any punctuation between/around it is dropped too.
                foreach ($tokens as $ti => $t) {
                    if ($t === $secondLastWord) {
                        $arithmeticTokens = array_slice($tokens, 0, $ti);
                        break;
                    }
                }
            }
        }

        // "I have +1 Might AND ENTER READY." (Scorchclaw unl-016-219, Monch
        // unl-035-219 - the latter reaches an identical bail-out in
        // DynamicCostReductionParser instead, for its "cost X less" variant)
        // - the trailing clause is a Replacement-shaped entry-state override
        // (rule 182.1.d/391.3: a unit's default entry state), not a second
        // arithmetic/keyword grant ModifierEffectNode has any operation for.
        // Stripped the same way the trailing "and KEYWORD" case above is
        // (mutually exclusive with it in the corpus - never both), but
        // instead of producing a second 'modifier' grant entry, this appends
        // a marker entry (kind='entry_state') StaticAbilityParser recognizes
        // and pulls out to signal a companion top-level ReplacementAbilityNode
        // is needed - ReplacementAbilityNode's own watchedEvent/replacement
        // structure cannot be embedded as a Sequence step alongside a
        // ModifierEffectNode, so it has to become a SECOND AbilityNode
        // (built by AstAssembler, which owns the ability list) rather than
        // living inside this one's 'modifier'.
        $entryStateEffectId = null;
        if ($trailingKeywordGrant === null && count($wordsForTrailer) >= 3) {
            $tailWords = array_slice($wordsForTrailer, -3);
            $tailCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $tailWords);
            if ($tailCanon === ['and', 'entered_board', 'ready'] || $tailCanon === ['and', 'entered_board', 'exhaust']) {
                $entryStateEffectId = $tailCanon[2];
                foreach ($tokens as $ti => $t) {
                    if ($t === $tailWords[0]) {
                        $arithmeticTokens = array_slice($tokens, 0, $ti);
                        break;
                    }
                }
            }
        }

        // "…+1 [M] this turn, THEN AN ADDITIONAL +1 [M] this turn IF IT IS THE ONLY UNIT YOU
        // CONTROL THERE." (`En Garde` ogn-046-298) — une SECONDE instruction, liée à la
        // première (359.3.e.14 : « *it* » désigne l'objet que l'instruction précédente a
        // affecté), sous une condition que le règlement NOMME (740.2.a). Coupée ici, comme les
        // deux traînes ci-dessus et pour la même raison : `tryParseArithmetic` n'a aucun
        // concept de queue et rendait le nœud du premier `+1` en jetant tout le reste.
        $additionalGrant = null;
        if ($trailingKeywordGrant === null && $entryStateEffectId === null) {
            $additionalGrant = $this->tryStripAdditionalConditionalGrant($arithmeticTokens);
            if ($additionalGrant !== null) {
                $arithmeticTokens = $additionalGrant['head'];
                // Le premier `+1` doit être NOMMABLE pour que le second puisse le désigner :
                // sans binding, « *it* » et « *there* » n'ont pas d'antécédent et la seconde
                // instruction porterait une référence qui ne résoudrait jamais. Identifiant
                // LITTÉRAL et non tiré du compteur partagé — `docs/CARDAST.md` §4 : ce
                // compteur court sur toute la génération, donc en consommer un de plus
                // renumérote les bindings de toutes les cartes analysées ensuite.
                $target['bindingId'] = self::ADDITIONAL_GRANT_BINDING;
            }
        }

        $arithmetic = $this->tryParseArithmetic($arithmeticTokens, $target, $duration['duration']);
        if ($arithmetic !== null) {
            if ($entryStateEffectId !== null) {
                return [$arithmetic, ['kind' => 'entry_state', 'effectId' => $entryStateEffectId]];
            }

            if ($additionalGrant !== null) {
                return [$arithmetic, $this->buildAdditionalConditionalGrant($additionalGrant)];
            }

            return $trailingKeywordGrant !== null ? [$arithmetic, $trailingKeywordGrant] : [$arithmetic];
        }

        $keywordGrants = $this->tryParseKeywordGrants($tokens, $target, $duration['duration']);
        if ($keywordGrants !== []) {
            return $keywordGrants;
        }

        return [[
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $tokens)),
            'reason' => 'grant did not match a recognized arithmetic or keyword-grant shape',
        ]];
    }

    /**
     * « *…+1 [M] **here**.* » — le lieu que le grant vise, rendu à la CIBLE.
     *
     * **`is_at_my_battlefield` et non un `zone`, et c'est la mesure qui tranche.** Le cadrage
     * de la task-43 annonçait la forme d'`Heroic Charge` et d'`En Garde` — un `zone` dont la
     * `location` porte une `reference` `location_of_binding`. Cette forme dit « *là où CET
     * objet-là se trouve* » et demande donc un **binding** à désigner ; ici il n'y en a aucun,
     * parce que « here » ne renvoie pas à un autre objet de la phrase mais à la **source** de
     * la capacité elle-même. La désigner par un binding demanderait d'en frapper un pour la
     * source d'une `static`, c'est-à-dire une seconde façon d'écrire « là où je suis ».
     *
     * Le schéma en a déjà une, et son propre `$comment` la définit mot pour mot : « *checks
     * whether the object shares the SAME battlefield location as the ability's own source* ».
     * `TargetPhraseParser` y envoie déjà tout « here » **postnominal** (« *an enemy unit
     * here* », 102 artefacts du corpus), et le moteur le lit depuis la task-40 tranche 3
     * (`.agent/mesures.md#ici-lit-une-location`, où la 141.1.a.1 lui fait lire une **Location**
     * — Battlefield ou Base — plutôt que le seul battlefield que son nom dit).
     *
     * **Ce qui restait ouvert n'était donc pas la forme mais la POSITION du mot.** Sur ces cinq
     * cartes le « here » ne suit pas le nom (« *units here* ») mais le **montant** (« *units
     * have +1 [M] here* »), donc il tombe après la cible déjà consommée et aucun des deux
     * parseurs ne le voyait : `TargetPhraseParser` avait fini, `tryParseArithmetic` n'a aucun
     * concept de queue. Cette méthode est le pont entre les deux, et elle n'invente rien.
     *
     * **Elle ne coupe que si la cible peut PORTER la restriction** — un filtre qui n'a pas de
     * `namedConditions` (la forme réduite qu'un nœud de lieu porte) laisse la queue au tarif
     * plutôt que de la faire disparaître : un site doit continuer de compter ce qu'il perd
     * encore. `array_key_exists` et non `??`, pour la raison de `docs/CARDAST.md` §6 — une
     * clef présente à `null` et une clef absente ne disent pas la même chose.
     *
     * @param list<LexicalToken>      $tokens
     * @param array<array-key, mixed> $target la cible déjà résolue, rendue avec sa restriction de lieu
     *
     * @return array{remaining: list<LexicalToken>, target: array<array-key, mixed>}|null
     */
    private function stripTrailingHereQualifier(array $tokens, array $target): ?array
    {
        if (!is_array($target['filter'] ?? null) || !array_key_exists('namedConditions', $target['filter'])) {
            return null;
        }
        if (!is_array($target['filter']['namedConditions'])) {
            return null;
        }

        $words = array_values(array_filter(
            $tokens,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        if ($words === []) {
            return null;
        }

        $last = $words[count($words) - 1];
        if (mb_strtolower($last->canonical ?? $last->raw) !== 'here') {
            return null;
        }

        $remaining = null;
        foreach ($tokens as $i => $token) {
            if ($token === $last) {
                $remaining = array_slice($tokens, 0, $i);
                break;
            }
        }

        // « here » seul ne grante rien : sans montant devant lui il ne reste aucune
        // instruction à qualifier, et couper produirait un `unresolved` là où le tarif disait
        // au moins ce qui était perdu.
        if ($remaining === null || $remaining === []) {
            return null;
        }

        $namedConditions = $target['filter']['namedConditions'];
        if (!in_array('is_at_my_battlefield', $namedConditions, true)) {
            $namedConditions[] = 'is_at_my_battlefield';
        }
        $target['filter']['namedConditions'] = $namedConditions;

        return ['remaining' => $remaining, 'target' => $target];
    }

    /**
     * « *, then an additional +N [M] this turn if it is the only unit you control there* »
     * — la seconde moitié d'`En Garde` (ogn-046-298), coupée du reste de la phrase.
     *
     * **La clause est ELLIPTIQUE, et c'est ce qui la rendait invisible.** Elle n'a ni sujet ni
     * verbe : « *[give it] an additional +1 [M]* » ne répète que le cadre d'arguments, la
     * forme que `docs/CARDAST.md` §6 nomme comme le trou principal de la coordination. Les
     * deux découpeurs généraux la refusent donc chacun pour une raison propre —
     * `SequenceEffectParser::splitVerbClausesAfterSubject()` exige un sujet en tête (l'impératif
     * « *Give* » n'en a pas) **et** une Action ou un Modifier en tête de chaque clause suivante
     * (celle-ci ouvre sur « *an* »). Rien ne restait pour la lire, et `tryParseArithmetic` la
     * consommait en silence : artefact structurellement parfait, `_unparsedContext` vide, les
     * trois rapports muets. Le site `ModifierGrantParser::trailingClause` la tarife désormais,
     * et cette méthode est ce qui la fait sortir du tarif.
     *
     * **Elle est reconnue ICI et pas dans `InEffectConditionParser`, délibérément.** La
     * condition passerait volontiers par lui — c'est la maison de ses six sœurs (`alone`) —
     * mais `SequenceEffectParser::tryParseTrailingIf()` interroge ce parseur sur le « *if* »
     * final de la phrase ENTIÈRE, avant que cette classe ne voie quoi que ce soit. Lui
     * apprendre la condition sans la coupure produirait un artefact plus faux qu'aujourd'hui :
     * un `conditional` enveloppant tout le « *Give …* », donc le PREMIER `+1` rendu
     * conditionnel, et le second toujours perdu. La coupure et la condition doivent donc
     * naître au même endroit et dans le même commit ; c'est ici.
     *
     * @param list<LexicalToken> $tokens
     * @return array{head: list<LexicalToken>, amount: int, attribute: string, duration: array{kind: string, condition: null}}|null
     */
    private function tryStripAdditionalConditionalGrant(array $tokens): ?array
    {
        $words = [];
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            $words[] = ['index' => $i, 'canon' => mb_strtolower($token->canonical ?? $token->raw), 'token' => $token];
        }

        // « an » se canonicalise en « a » — vérifié au tokenizer et jamais supposé (la règle
        // n°1 de `docs/CARDAST.md` §2, payée trois fois par ce dépôt).
        $start = null;
        foreach ($words as $k => $word) {
            if ($word['canon'] === 'then'
                && ($words[$k + 1]['canon'] ?? null) === 'a'
                && ($words[$k + 2]['canon'] ?? null) === 'additional'
            ) {
                $start = $k;
                break;
            }
        }

        if ($start === null) {
            return null;
        }

        $tail = array_slice($words, $start + 3);
        if (($tail[0]['token']->type ?? null) !== LexicalTokenType::Number) {
            return null;
        }
        $amount = $tail[0]['token']->numericValue ?? 1;

        $attributeToken = $tail[1]['token'] ?? null;
        if ($attributeToken === null) {
            return null;
        }
        // Le Might s'écrit aussi bien en Stat qu'en SYMBOLE (`:rb_might:`), et n'accepter que
        // le premier est le défaut que `tryParseArithmetic` a déjà payé une fois.
        $isStat = $attributeToken->type === LexicalTokenType::Stat;
        $isSymbolStat = $attributeToken->type === LexicalTokenType::Symbol && $attributeToken->canonical === 'might';
        if (!$isStat && !$isSymbolStat) {
            return null;
        }
        // Un Stat sans forme canonique ne nomme aucun attribut : refuser plutôt que d'écrire
        // `attribute: null`, que le schéma ne connaît pas sur un `modifier` arithmétique.
        $attribute = $attributeToken->canonical;
        if ($attribute === null) {
            return null;
        }

        $position = 2;
        // `extractTrailingDuration()` a retiré la PREMIÈRE « this turn » — celle du premier
        // `+1`. La seconde est encore là, et elle appartient à cette instruction-ci.
        $duration = ['kind' => 'permanent', 'condition' => null];
        if (($tail[$position]['token']->type ?? null) === LexicalTokenType::Duration
            && ($tail[$position]['canon'] ?? null) === 'this turn'
        ) {
            $duration = ['kind' => 'this_turn', 'condition' => null];
            ++$position;
        }

        if (($tail[$position]['canon'] ?? null) !== 'if') {
            return null;
        }

        $conditionWords = array_map(static fn (array $w): string => $w['canon'], array_slice($tail, $position + 1));
        if ($conditionWords !== self::ONLY_UNIT_YOU_CONTROL_THERE) {
            return null;
        }

        return [
            'head' => array_slice($tokens, 0, $words[$start]['index']),
            'amount' => $amount,
            'attribute' => $attribute,
            'duration' => $duration,
        ];
    }

    /**
     * Le second `+1` d'`En Garde`, sous sa condition.
     *
     * **La condition est fondée sur une règle qui NOMME le terme** : la 740.2.a, « *A unit is
     * **alone** when there are no other friendly units at the same location* ». « *le seul que
     * vous contrôliez là* » et « *alone* » sont donc la même phrase, ce qui vaut d'être écrit
     * parce que c'est ce qui autorise à la représenter : sans elle, lire « *the only unit you
     * control there* » comme une absence d'autres unités amies serait une interprétation.
     *
     * **Aucun champ de schéma ne monte, et c'est le résultat de la mesure qui a tranché le
     * ⚖️ n°1.** La forme est celle que les SIX matcheurs `alone` d'`InEffectConditionParser` et
     * de `StaticAbilityParser` construisent déjà — une `existence` NIÉE sur les unités amies,
     * `excludes` retirant l'unité concernée — et le lieu est celui qu'`Heroic Charge`
     * (unl-155-219) écrit pour « *at its location* » : `location_of_binding`, la place qu'un
     * AUTRE objet occupe, et non un battlefield que la phrase aurait nommé.
     *
     * **Deux approximations sont reconduites plutôt que découvertes**, toutes deux héritées de
     * l'idiome existant, et les nommer est moins cher que les reperdre :
     *
     *   - `zoneId: 'battlefield'` alors qu'une Location peut être une **Base** (141.1.a.1).
     *     `Heroic Charge` porte exactement le même écart depuis la 2.135 ; s'en écarter ici
     *     inventerait une seconde façon d'écrire « là où il est » pour une carte, ce que ce
     *     dépôt refuse. Le jour où un `ZoneId` de Location générique existera, les deux sites
     *     se corrigent ensemble ;
     *   - le `controller` du filtre est `friendly`, c'est-à-dire relatif au contrôleur de
     *     l'effet. La 740.1.a le fonde (« *Two Game Objects are friendly if they share a
     *     controller* ») et l'unité visée est elle-même « *a friendly unit* », donc « *you* »
     *     et « *friendly* » désignent bien le même joueur ici.
     *
     * @param array{head: list<LexicalToken>, amount: int, attribute: string, duration: array{kind: string, condition: null}} $grant
     *
     * @return array<string, mixed>
     */
    private function buildAdditionalConditionalGrant(array $grant): array
    {
        $grantedTo = TargetNodeFactory::forReference([
            'role' => 'target_binding',
            'targetBindingId' => self::ADDITIONAL_GRANT_BINDING,
        ]);

        return [
            'kind' => 'conditional',
            'condition' => [
                'kind' => 'existence',
                'negated' => true,
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'each',
                    'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'],
                        'tags' => [],
                        'lacksTags' => [],
                        'controller' => 'friendly',
                        'namedConditions' => [],
                        'lacksNamedConditions' => [],
                        'hasKeywordIds' => [],
                        'excludes' => [
                            'role' => 'target_binding',
                            'targetBindingId' => self::ADDITIONAL_GRANT_BINDING,
                        ],
                        'statComparisons' => [],
                        'hasNamedTag' => null,
                    ],
                    'zone' => [
                        'zoneId' => 'battlefield',
                        'owner' => null,
                        'location' => TargetNodeFactory::forReference([
                            'role' => 'location_of_binding',
                            'targetBindingId' => self::ADDITIONAL_GRANT_BINDING,
                        ]),
                    ],
                    'reference' => null,
                ],
            ],
            'then' => [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => 'increase',
                'target' => $grantedTo,
                'attribute' => $grant['attribute'],
                'amount' => ['kind' => 'constant', 'amount' => $grant['amount']],
                'grantedKeywordId' => null,
                'duration' => $grant['duration'],
            ],
            // `else` est REQUIS par le schéma et vaut `null` : la carte ne dit rien du cas
            // contraire, et un `else` absent serait un payload invalide plutôt qu'un silence.
            'else' => null,
        ];
    }

    /**
     * "give a friendly unit my keywords and +[Might] equal to my Might this
     * turn." (Kato the Arm, sfd-112-221, the only corpus card with this
     * shape) - a COMPOUND grant joining two entirely different mechanisms
     * with "and": granting all of the source's currently-active KEYWORDS
     * (grant_keywords_of, schema 2.167 - rule 479.3.a, a layer-2 grant and
     * NOT a copy: rule 479.1 makes "becomes a copy" a layer-1 change of
     * every trait, which is what the earlier become_copy_of/keywords_only
     * reading claimed (task-167); distinct from grant_ability_pool, which is
     * scoped to Exhaust-cost Activated Abilities) and a dynamic Might
     * buff sized by the source's OWN current Might (a StatRefValueNode, not
     * a printed number). Neither tryParseArithmetic (expects a leading
     * sign/number) nor tryParseKeywordGrants (expects a leading known
     * KeywordId token) can even start matching "my keywords...", so this is
     * checked first as its own exact skeleton rather than folded into
     * either.
     *
     * @param list<LexicalToken> $tokens
     * @return list<array>|null
     */
    private function tryParseMyKeywordsAndMightGrant(array $tokens, array $target, array $duration): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== ['my', 'keywords', 'and', 'might', 'equal', 'to', 'my', 'might']) {
            return null;
        }

        $selfTarget = TargetNodeFactory::forReference(['role' => 'self']);
        // ONE unit receives both halves ("give A friendly unit my keywords AND +[M]"): the second
        // node names the first one's choice instead of describing a second "a friendly unit",
        // which a reader would offer as a second, independent target. A fixed literal id, never
        // the shared binding counter (docs/CARDAST.md#discipline-schema).
        $chosen = $target;
        $chosen['bindingId'] = self::GRANTED_UNIT_BINDING;
        $sameUnit = TargetNodeFactory::forReference([
            'role' => 'target_binding',
            'targetBindingId' => self::GRANTED_UNIT_BINDING,
        ]);

        return [
            [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_keywords_of',
                'target' => $chosen, 'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                'copySource' => $selfTarget,
                'duration' => $duration,
            ],
            [
                'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => 'increase',
                'target' => $sameUnit, 'attribute' => 'might',
                'amount' => ['kind' => 'stat_ref', 'stat' => 'might', 'of' => $selfTarget, 'aggregation' => null],
                'grantedKeywordId' => null,
                'duration' => $duration,
            ],
        ];
    }

    /**
     * <a id="un-mot-clef-egal-a-un-autre"></a>
     * « *Give a friendly unit "I have [Assault] equal to my [Shield]" this turn.* » (`Pride of Nazumah`, task-214) —
     * rule 479.3.b: "have" a keyword is an Ability-Altering Effect, and 807.1.b / 814.1.b.2 name the X of each
     * keyword its Value. The granted text's "my" is the unit that RECEIVES it, so the amount reads the second
     * keyword's value on the modifier's own target, through a literal binding (docs/CARDAST.md#discipline-schema).
     * Written for X: any "I have [Kw] equal to my [Kw2]" with two different keywords.
     *
     * @param list<LexicalToken>   $tokens
     * @param array<string, mixed> $target
     * @param array<string, mixed> $duration
     *
     * @return list<array<string, mixed>>|null
     */
    private function tryParseKeywordEqualToMyKeyword(array $tokens, array $target, array $duration): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $raw = array_map(static fn (LexicalToken $t): string => mb_strtolower(str_replace('-', '_', $t->raw)), $words);

        if (count($raw) !== 7 || $raw[0] !== 'i' || $raw[1] !== 'have' || array_slice($raw, 3, 3) !== ['equal', 'to', 'my']
            || !$this->keywordLookup->isKnownKeywordId($raw[2]) || !$this->keywordLookup->isKnownKeywordId($raw[6])
            || $raw[2] === $raw[6]
        ) {
            return null;
        }

        $chosen = $target;
        $chosen['bindingId'] ??= self::GRANTED_UNIT_BINDING;

        return [[
            'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_keyword',
            'target' => $chosen, 'attribute' => null,
            'amount' => [
                'kind' => 'keyword_value',
                'keywordId' => $raw[6],
                'of' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $chosen['bindingId']]),
            ],
            'grantedKeywordId' => $raw[2],
            'duration' => $duration,
        ]];
    }

    /**
     * @param list<LexicalToken> $tokens
     */
    private function tryParseArithmetic(array $tokens, array $target, array $duration): ?array
    {
        $i = 0;
        $count = count($tokens);
        $isDecrease = false;

        if ($i < $count && $tokens[$i]->type !== LexicalTokenType::Punctuation
            && mb_strtolower($tokens[$i]->canonical ?? $tokens[$i]->raw) === 'each'
        ) {
            // "Give two friendly units EACH 2 Might" - redundant emphasis
            // (the target already carries the "exactly two" count), not a
            // second determiner or part of the amount itself.
            $i++;
        }

        if ($i + 1 < $count && $tokens[$i]->type !== LexicalTokenType::Punctuation
            && mb_strtolower($tokens[$i]->canonical ?? $tokens[$i]->raw) === 'a'
            && $tokens[$i + 1]->type !== LexicalTokenType::Punctuation
            && mb_strtolower($tokens[$i + 1]->canonical ?? $tokens[$i + 1]->raw) === 'additional'
        ) {
            // "I have AN ADDITIONAL +1 Might." (Wizened Elder) - redundant
            // emphasis (this modifier is on top of the unit's base stat),
            // not a separate quantity or part of the amount itself, the
            // SAME idea as "each" above.
            $i += 2;
        }

        if ($i < $count && $tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === '-') {
            $isDecrease = true;
            $i++;
        } elseif ($i < $count && $tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === '+') {
            $i++;
        }

        // "give that unit +[Might] EQUAL TO THAT SPELL'S ENERGY COST this turn." (Riposte
        // sfd-206-221) - a stat grant with NO number at all, because the number is what the
        // trailing phrase computes. This check used to demand one and bail, so the whole
        // second half of the card's only sentence was dropped and the "that unit" it grants
        // to was never bound to anything.
        //
        // Left null here and required below: a missing count is only acceptable when the
        // dynamic amount is actually found, so a genuinely malformed grant still fails.
        $amount = null;
        if ($i < $count && $tokens[$i]->type === LexicalTokenType::Number) {
            $amount = $tokens[$i]->numericValue ?? 1;
            $i++;
        }

        if ($i >= $count) {
            return null;
        }
        $isStatToken = $tokens[$i]->type === LexicalTokenType::Stat;
        // "Might" is frequently written as the :rb_might: SYMBOL rather than
        // the plain word - found while tracing why "2 :rb_might: for each
        // enemy unit there" (Against the Odds) failed entirely: this check
        // only ever accepted the Stat token type, silently rejecting the far
        // more common symbol-encoded form.
        $isSymbolStat = $tokens[$i]->type === LexicalTokenType::Symbol && $tokens[$i]->canonical === 'might';
        if (!$isStatToken && !$isSymbolStat) {
            return null;
        }
        $attribute = $tokens[$i]->canonical;
        $i++;

        $minimum = null;
        $maximum = null;
        // ", to a minimum of M <stat>" / ", to a maximum of M <stat>"
        $rest = array_slice($tokens, $i);
        $restWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_values(array_filter($rest, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation)),
        );
        if (($restWords[0] ?? null) === 'to' && ($restWords[1] ?? null) === 'a'
            && in_array($restWords[2] ?? null, ['minimum', 'maximum'], true) && ($restWords[3] ?? null) === 'of'
        ) {
            $boundKind = $restWords[2];
            $boundValue = isset($restWords[4]) && ctype_digit($restWords[4]) ? (int) $restWords[4] : null;
            if ($boundValue !== null) {
                if ($boundKind === 'minimum') {
                    $minimum = ['kind' => 'constant', 'amount' => $boundValue];
                } else {
                    $maximum = ['kind' => 'constant', 'amount' => $boundValue];
                }
            }
        }

        $forEachScale = null;
        if (($restWords[0] ?? null) === 'for' && ($restWords[1] ?? null) === 'each') {
            // "for each time I'm [Empowered]" is tried FIRST, because what follows "for each"
            // is not an object here and the target parser answers null on it - which used to
            // leave the scale null and flatten the whole clause into a bare constant. See
            // `matchEmpoweredCountScale()` for why that silence was worse than a failure.
            $forEachScale = $this->matchEmpoweredCountScale(array_slice($restWords, 2));

            // "for each OF THE FOLLOWING TAGS AMONG YOUR UNITS - Bird, Cat, Dog, and Poro"
            // (`Friendship`, unl-046-219) - tried before the generic object parse for the same
            // reason as the Empowered scale above: what follows "for each" is not an OBJECT, so
            // the target parser answers null, the scale stays null, and the whole clause was
            // tarifed at `trailingClause` while the modifier flattened to a bare `+1`. The node
            // it produces is not new - `tag_coverage_count` is at the schema since 2.124, written
            // for `Daisy!` (unl-196-219), whose text carries this clause WORD FOR WORD on a cost
            // reduction instead of a Might grant. Two sites, one idiom, one node kind.
            $forEachScale ??= $this->matchTagCoverageScale(array_slice($restWords, 2), $rest);

            if ($forEachScale === null) {
                $scaleMatch = $this->targetParser->parse(array_slice($restWords, 2));
                if ($scaleMatch !== null) {
                    $forEachScale = ['kind' => 'count', 'of' => $scaleMatch['target']];
                }
            }
        }

        // "I have +1 Might AND ENTER READY." (Scorchclaw unl-016-219, Monch
        // unl-035-219) - the trailing "and enter ready/exhausted" clause is
        // now stripped by parse() BEFORE this method ever sees it (see that
        // method's own $entryStateEffectId handling), which builds a
        // companion top-level ReplacementAbilityNode instead. No bail-out
        // needed here anymore; kept as a historical note since this was
        // previously where the compound silently would have gone wrong.

        if ($amount === null) {
            // "–[M] this turn EQUAL TO THE NUMBER OF exhausted units you control" (High Note
            // rad-048-167, task-211) - a grant whose number is a COUNT of a population (rule 415.2:
            // "Exhausted" is a state effects reference), the counted twin of the possessed stat
            // below. The CountValueNode is the one "[Assault] equal to the number of …" already
            // writes (`matchEqualToTheNumberOf()`), read here for a Might grant.
            $dynamic = $this->matchEqualToPossessedStat($restWords)
                ?? $this->matchEqualToTheNumberOf(array_values(array_filter(
                    $rest,
                    static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
                )), 0);
            if ($dynamic === null) {
                return null;
            }

            return [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => $isDecrease ? 'decrease' : 'increase',
                'target' => $target,
                'attribute' => $attribute,
                'amount' => $dynamic,
                'grantedKeywordId' => null,
                'duration' => $duration,
            ];
        }

        // Ce qui suit le montant et que RIEN n'a lu ci-dessus est perdu sans laisser de trace :
        // le nœud est structurellement parfait, `_unparsedContext` reste vide, et les trois
        // rapports se taisent — le piège que `docs/CARDAST.md` §2 décrit en toutes lettres. Le
        // cas qui a fait écrire ce site est `En Garde` (ogn-046-298), « *Give a friendly unit
        // +1 [M] this turn, **then an additional +1 [M] this turn if it is the only unit you
        // control there***  » : la seconde moitié de la phrase — une SECONDE instruction liée
        // (359.3.e.14, « *it* » désigne l'unité de la première) sous une condition que le
        // règlement nomme (740.2.a, « *A unit is **alone** when there are no other friendly
        // units at the same location* ») — disparaît en entier. Le moteur applique donc MOINS
        // que la carte, ce qui est le côté sûr, et rien ne le disait.
        //
        // La garde est « personne n'a lu » et non « il reste des mots » : les deux branches
        // au-dessus (`to a minimum/maximum of N`, `for each …`) consomment leur propre queue,
        // donc les compter ici confondrait une représentation partielle avec une perte
        // totale — ce que `DynamicCostReductionParser::countedSet` avait déjà appris en
        // gonflant deux sites du même texte.
        //
        // `(including me)` est écarté pour la raison INVERSE, et c'est le seul cas mesuré où
        // la queue ne coûte rien : la parenthèse lève une ambiguïté de LECTURE (« *your Mechs*
        // vous compte-t-il ? »), et le modèle répond déjà oui par l'ABSENCE d'`excludes` sur
        // le filtre. Trois cartes la portent (`Rumble, Scrapper` ×2, `Aurok General`) ; les
        // compter ferait dire au site qu'il perd 17 cartes là où il en perd 14, et un tarif
        // faux est exactement ce que ce journal existe pour ne pas produire. La forme
        // canonique est VÉRIFIÉE au tokenizer (`including me`, pas `include me`) et non
        // devinée — la règle n°1 de `docs/CARDAST.md` §2.
        $tailIsIncludingMe = $restWords === ['including', 'me'];

        // "[Level 6][>] Give it +3 [M] this turn INSTEAD." (Combat Experience unl-031-219) - rule
        // 158.2: a later part of a spell that REPLACES an earlier instruction rather than adding
        // to it. The word used to be the whole tail this journal recorded, so the node read "+1
        // and +3" (4) where the card gives 3. It is RECORDED (schema 2.168) on the model of
        // ActionEffectNode.replacesPrevious (2.137, "[Legion] - Kill it now instead"), claimed
        // only as the WHOLE remaining tail for the same reason that site gives: an "instead"
        // mid-clause belongs to a replacement construct with its own parsers. The conditional
        // shape ("If X, give it +3 instead") never reaches here - SequenceEffectParser strips the
        // word and flags the ConditionalEffectNode itself.
        $replacesPrevious = $restWords === ['instead'];

        if ($restWords !== [] && !$tailIsIncludingMe && !$replacesPrevious
            && $minimum === null && $maximum === null && $forEachScale === null
        ) {
            $this->discardJournal?->record(
                'ModifierGrantParser::trailingClause',
                'a clause after the arithmetic grant is consumed without being represented, so the modifier reads as if the card said only its first half',
                implode(' ', $restWords),
            );
        }

        $amountValue = $minimum !== null || $maximum !== null
            ? ['kind' => 'range', 'amount' => ['kind' => 'constant', 'amount' => $amount], 'minimum' => $minimum, 'maximum' => $maximum]
            : ($forEachScale !== null
                ? ['kind' => 'binary', 'op' => 'multiply', 'left' => ['kind' => 'constant', 'amount' => $amount], 'right' => $forEachScale]
                : ['kind' => 'constant', 'amount' => $amount]);

        $node = [
            'kind' => 'modifier',
            'layer' => 'arithmetic',
            'operation' => $isDecrease ? 'decrease' : 'increase',
            'target' => $target,
            'attribute' => $attribute,
            'amount' => $amountValue,
            'grantedKeywordId' => null,
            'duration' => $duration,
        ];

        // Optional-key discipline of ActionEffectNode.replacesPrevious: only a grant that says
        // "instead" carries it, so every other modifier node stays byte-for-byte unchanged.
        if ($replacesPrevious) {
            $node['replacesPrevious'] = true;
        }

        return $node;
    }

    /**
     * "for each time I'm [Empowered]" - how many times this object has been Empowered.
     *
     * **The branch exists because its absence produced a wrong node, not a missing one.**
     * Everything after "for each" was handed to the target parser, which reads *objects*;
     * "time I'm Empowered" is not one, so it answered null, the scale stayed null, and the
     * modifier came out as a plain permanent `+2 Might` with no condition. `Kayle, Justified`
     * was therefore asserted to have a bonus she does not have while un-Empowered — and
     * nothing could contradict it, because no KPI reads Empower at all
     * (`document/deck-analyse/limits.md#mecaniques-ecartees`). It was found by a player's deck
     * guide describing the card's engine while the analysis answered 0,000.
     *
     * The value is a `stat_ref` on `empowered` rather than a `count` of objects: rule **827.4**
     * makes Empower "a characteristic of those Game Objects … may be checked or referenced by
     * other Game Effects", which is exactly how `xp` is already read for `[Level]`. It is *not*
     * the `is_empowered` predicate — that one is the boolean status gating an Empowered Ability
     * (828.1.b.1), and it differs from this count only on cards carrying the
     * `be_empowered_again` permission, since **827.1.c.1** otherwise caps Empower at one
     * ("Play only if not Empowered").
     *
     * The words are matched on the **verified** tokenisation, never a guessed one — and
     * verifying is what caught the trap. The two printings of this one card differ by a single
     * glyph, and the lexer treats them differently:
     *
     * | Texte imprimé | Tokens |
     * |---|---|
     * | `I’m` (apostrophe **courbe**, ven-185-166) | deux mots, `I` puis `m` |
     * | `I'm` (apostrophe **droite**, ven-134-166) | **un seul** mot, `I'm` |
     *
     * Matching only the first form fixed one printing and left the other flattened — the same
     * card, half corrected, which is worse than not corrected at all. All three spellings are
     * therefore dropped, plus the spelled-out "I am" that no corpus card uses yet but a
     * reprint may.
     *
     * @param list<string> $words lowercased canonical words following "for each"
     *
     * @return array<string, mixed>|null
     */
    private function matchEmpoweredCountScale(array $words): ?array
    {
        if (($words[0] ?? null) !== 'time') {
            return null;
        }

        $rest = array_values(array_filter(
            array_slice($words, 1),
            static fn (string $word): bool => !in_array($word, ['i', 'm', 'am', "i'm", 'i’m'], true),
        ));

        if ($rest !== ['empowered']) {
            return null;
        }

        return [
            'kind' => 'stat_ref',
            'stat' => 'empowered',
            'of' => TargetNodeFactory::forReference(['role' => 'self']),
            'aggregation' => null,
        ];
    }

    /**
     * The cost a granted COST-typed keyword prints right after itself - a run of resource symbols (rule
     * 820.1.c, "[Repeat] [2][Chaos]") - as one ResourceCostNode or an AND-joined list of 2+, with the number
     * of symbol tokens it consumed; `[null, 0]` when no symbol follows.
     *
     * @param list<LexicalToken> $words
     *
     * @return array{0: array<mixed>|null, 1: int}
     */
    private function printedKeywordCost(array $words, int $from): array
    {
        $symbols = [];

        for ($j = $from; $j < count($words) && $words[$j]->type === LexicalTokenType::Symbol; $j++) {
            $symbols[] = $words[$j];
        }

        if ($symbols === []) {
            return [null, 0];
        }

        $costs = array_values(array_filter(
            (new CostClauseParser($this->targetParser))->parseSegment($symbols),
            static fn (array $cost): bool => ($cost['kind'] ?? null) === 'resource',
        ));

        return match (count($costs)) {
            0 => [null, 0],
            1 => [$costs[0], count($symbols)],
            default => [$costs, count($symbols)],
        };
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return list<array>
     */
    private function tryParseKeywordGrants(array $tokens, array $target, array $duration): array
    {
        $tokens = $this->mergeHyphenatedKeywordTokens($tokens);
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $grants = [];
        $i = 0;
        $count = count($words);

        while ($i < $count) {
            $normalized = mb_strtolower(str_replace('-', '_', $words[$i]->raw));
            if (!$this->keywordLookup->isKnownKeywordId($normalized)) {
                break;
            }
            $i++;
            $value = null;
            $grantedCost = null;
            // "[Repeat] equal to its cost" (Temporal Portal sfd-078-221) /
            // "[Repeat] equal to its base cost" (unl-216-219) - unlike
            // Shield/Deflect/Predict's plain NUMBER parameter (the
            // ctype_digit check just below), 'repeat'/'accelerate' declare a
            // COST-typed parameter in KeywordDictionary.json - checked only
            // for these two ids so a hypothetical future "[Shield] equal
            // to..." (not evidenced) would never be silently misread.
            //
            // "give a spell in your trash [FLOW] equal to its cost this turn" (Kennen, Storm of
            // Shuriken ven-113-166) - rule 829.1.c: "Flow is formatted 'Flow [Cost]'", the third
            // COST-parameter keyword. The phrase was dropped here without trace (schema 2.173).
            if (in_array($normalized, ['repeat', 'accelerate', 'flow'], true)) {
                $costPhraseLen = $this->matchEqualToItsCost($words, $i);
                if ($costPhraseLen > 0) {
                    $grantedCost = $target['reference'] ?? ['role' => 'self'];
                    $i += $costPhraseLen;
                }
            }
            // "your spells have [Repeat] [2][Chaos]" (Syndra, Transcendent unl-146-219, task-206) - rule
            // 820.1.c: "Repeat is formatted 'Repeat [Cost]'", and the granted keyword PRINTS its cost as a
            // symbol run. The run was dropped here without trace, so the grant read as a [Repeat] of no
            // cost at all. Same COST-typed keywords as the "equal to its cost" branch above.
            if ($grantedCost === null && $normalized === 'repeat') {
                [$printedCost, $symbols] = $this->printedKeywordCost($words, $i);
                if ($printedCost !== null) {
                    $grantedCost = $printedCost;
                    $i += $symbols;
                }
            }
            if ($grantedCost === null && $i < $count && ctype_digit($words[$i]->raw)) {
                $value = (int) $words[$i]->raw;
                $i++;
            }
            // "I have [Assault] EQUAL TO THE NUMBER OF enemy units here" (Ancient Warmonger
            // sfd-131-221, Repair Specialist ven-076-166, task-168) - the keyword's X (807.1.b) is
            // a COUNT, read off the board on every read. The whole rest of the sentence is the
            // counted population; before this branch it was dropped with no trace, and the grant
            // read as a plain [Assault] (X = 1, 807.1.b.3) - less than the card on a crowded
            // battlefield, more than it on an empty one.
            $countedValue = null;
            if ($grantedCost === null && $value === null) {
                $countedValue = $this->matchEqualToTheNumberOf($words, $i);
                if ($countedValue !== null) {
                    $i = $count;
                }
            }
            $grants[] = [
                'kind' => 'modifier',
                'layer' => 'ability',
                'operation' => 'grant_keyword',
                'target' => $target,
                'attribute' => null,
                'amount' => $value !== null ? ['kind' => 'constant', 'amount' => $value] : $countedValue,
                'grantedKeywordId' => $normalized,
                'grantedCost' => $grantedCost,
                'duration' => $duration,
            ];

            if ($i < $count) {
                // "I have [Deflect], [Ganking], and [Shield]." (Fiora,
                // Victorious) - a 3+-item Oxford-comma list, the SAME shape
                // ModifierGrantParser's own arithmetic sibling and
                // SequenceEffectParser's Choose step already had to handle
                // for type/target lists (Heimerdinger, Inventor: "legends,
                // units, and gear"). Commas are already stripped by the
                // caller before these tokens arrive, so list items sit
                // ADJACENT with no connector at all except right before the
                // LAST one - checked BEFORE the "and" check below, which
                // only ever matched a plain 2-item "X and Y" list and
                // silently dropped every keyword after the first past that.
                $nextNormalized = mb_strtolower(str_replace('-', '_', $words[$i]->raw));
                if ($this->keywordLookup->isKnownKeywordId($nextNormalized)) {
                    continue;
                }
                if (mb_strtolower($words[$i]->canonical ?? $words[$i]->raw) === 'and') {
                    $i++;
                    continue;
                }
            }
            break;
        }

        return $grants;
    }

    /**
     * "for each of the following tags among your units - Bird, Cat, Dog, and Poro".
     *
     * The COLLECTIVE coverage count of card text: how many of a NAMED list of tags appear on
     * at least one object matching "among", never how many objects match a filter (that is
     * `CountValueNode`, and it answers a different question - four Birds would count four
     * there and one here). `TagCoverageCountValueNode` is at the schema since 2.124, written
     * for `Daisy!` (unl-196-219), whose text carries this clause WORD FOR WORD on a cost
     * reduction instead of a Might grant; this is its second occupant, and no schema moves.
     *
     * The tags are read from the RAW tokens and not from the canonicals: a tag is an OPEN
     * vocabulary validated against `TagDictionary.json`, the same exception
     * `SelectorFilterNode.tags` takes, so lowercasing them here would produce a tag no
     * dictionary carries.
     *
     * @param list<string>       $phrase canonicals after "for each", punctuation removed
     * @param list<LexicalToken> $rest   the same span as tokens, punctuation INCLUDED
     *
     * @return array<string, mixed>|null a ValueNode, or null if this is not that phrase
     */
    private function matchTagCoverageScale(array $phrase, array $rest): ?array
    {
        if (array_slice($phrase, 0, 7) !== ['of', 'the', 'following', 'tags', 'among', 'your', 'unit']) {
            return null;
        }

        $words = array_values(array_filter(
            $rest,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));

        // 2 for "for each" (which $phrase does not carry), then the seven words matched above.
        $tags = [];
        foreach (array_slice($words, 9) as $idx => $token) {
            if (($phrase[7 + $idx] ?? null) === 'and') {
                continue;
            }
            $tags[] = $token->raw;
        }

        if (count($tags) < 2) {
            return null;
        }

        return [
            'kind' => 'tag_coverage_count',
            'tags' => $tags,
            'among' => [
                'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                    'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                ],
                'zone' => null, 'reference' => null,
            ],
        ];
    }

    /**
     * "EQUAL TO THAT SPELL'S ENERGY COST" - a grant amount read off another object's stat.
     *
     * The possessor is parsed by TargetPhraseParser like any other phrase, so "that spell"
     * arrives as a dangling reference the sequence's antecedent pass binds to the Choose that
     * named it - the amount and the counter on Riposte (sfd-206-221) then point at the same
     * spell, which is what makes the card's two halves one sentence.
     *
     * "Energy cost"/"Power cost" are two tokens (a Resource and the plain word "cost") and
     * fold onto the single stat names `energy_cost`/`power_cost` that `stat_ref` already uses
     * everywhere else; "Might" is one token and needs no folding.
     *
     * @param list<string> $restWords canonicals after the granted stat, punctuation removed
     *
     * @return array<string, mixed>|null a ValueNode, or null if this is not that phrase
     */
    private function matchEqualToPossessedStat(array $restWords): ?array
    {
        if (array_slice($restWords, 0, 2) !== ['equal', 'to']) {
            return null;
        }

        $phrase = array_slice($restWords, 2);
        // A trailing window belongs to the grant, not to the amount; the caller has already
        // read it into $duration.
        if (in_array(end($phrase), ['this turn', 'this combat'], true)) {
            array_pop($phrase);
        }

        $periphrastic = $this->matchTheCostOf($phrase);
        if ($periphrastic !== null) {
            return $periphrastic;
        }

        $stat = null;
        if (end($phrase) === 'cost' && in_array(prev($phrase), ['energy', 'power'], true)) {
            $stat = current($phrase) . '_cost';
            $phrase = array_slice($phrase, 0, count($phrase) - 2);
        } elseif (end($phrase) === 'might') {
            $stat = 'might';
            $phrase = array_slice($phrase, 0, count($phrase) - 1);
        }
        if ($stat === null || $phrase === []) {
            return null;
        }

        $last = count($phrase) - 1;
        $phrase[$last] = preg_replace("/(?:'s|’s)$/u", '', $phrase[$last]) ?? $phrase[$last];
        $match = $this->targetParser->parse($phrase);
        if ($match === null || $match['consumed'] !== count($phrase)) {
            return null;
        }

        return ['kind' => 'stat_ref', 'stat' => $stat, 'of' => $match['target'], 'aggregation' => null];
    }

    /**
     * "equal to THE ENERGY COST OF the gear you returned" (Spirit of the Forge rad-066-167, task-230) - the
     * periphrastic twin of the genitive above ("that spell's Energy cost"): the stat first, then its possessor.
     *
     * A possessor ending in "you <verb>" for a COST verb ("the gear you RETURNED", "the unit you KILLED") names the
     * object an additional cost of the same card designated in being paid (rule 355.10.c: it is not a target). No
     * clause of this ability introduces it - the cost is another ability of the card - so the reference is left as
     * the marker {@see TargetPhraseParser::PAID_COST_PREFIX}<verb>, resolved by the assembler once every ability is
     * built (`AstAssembler::paidCostReferences()`), and left dangling when the card pays no such cost.
     *
     * @param list<string> $phrase the canonicals after "equal to", any trailing window removed
     *
     * @return array<string, mixed>|null a StatRefValueNode, or null if this is not that phrase
     */
    private function matchTheCostOf(array $phrase): ?array
    {
        if (($phrase[0] ?? null) !== 'the' || !in_array($phrase[1] ?? null, ['energy', 'power'], true)
            || ($phrase[2] ?? null) !== 'cost' || ($phrase[3] ?? null) !== 'of'
        ) {
            return null;
        }

        $stat = $phrase[1] . '_cost';
        $possessor = array_slice($phrase, 4);
        $count = count($possessor);
        $verb = $possessor[$count - 1] ?? null;

        if ($count >= 3 && ($possessor[$count - 2] ?? null) === 'you'
            && in_array($verb, TargetPhraseParser::PAID_COST_VERBS, true)
        ) {
            $match = $this->targetParser->parse(array_slice($possessor, 0, $count - 2));
            if ($match === null || $match['consumed'] !== $count - 2) {
                return null;
            }

            $of = $match['target'];
            $of['determiner'] = 'self';
            $of['reference'] = ['role' => 'target_binding', 'targetBindingId' => TargetPhraseParser::PAID_COST_PREFIX . $verb];

            return ['kind' => 'stat_ref', 'stat' => $stat, 'of' => $of, 'aggregation' => null];
        }

        $match = $this->targetParser->parse($possessor);
        if ($match === null || $match['consumed'] !== $count) {
            return null;
        }

        return ['kind' => 'stat_ref', 'stat' => $stat, 'of' => $match['target'], 'aggregation' => null];
    }

    /**
     * "equal to its cost" (Temporal Portal sfd-078-221) / "equal to its
     * base cost" (unl-216-219) - the granted Repeat/Accelerate's own cost
     * parameter, copied wholesale from whatever object is being granted the
     * keyword (see ModifierEffectNode.grantedCost's own $comment for why
     * this is a ReferenceNode rather than a decomposed ResourceCostNode:
     * the domain of "its cost" isn't known until the referenced object is
     * actually played). "base" canonicalizes as a Zone token ('base', the
     * board zone) here - a coincidental collision with the adjective
     * meaning "printed/original", resolved positionally (checked only
     * immediately before the literal word "cost").
     *
     * @param list<LexicalToken> $words
     * @return int words consumed, 0 if no match
     */
    private function matchEqualToItsCost(array $words, int $start): int
    {
        $canon = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_slice($words, $start, 5),
        );
        if (array_slice($canon, 0, 3) !== ['equal', 'to', 'its']) {
            return 0;
        }
        if (($canon[3] ?? null) === 'cost') {
            return 4;
        }
        if (($canon[3] ?? null) === 'base' && ($canon[4] ?? null) === 'cost') {
            return 5;
        }

        return 0;
    }

    /**
     * "[Assault] EQUAL TO THE NUMBER OF enemy units here" - the rest of the sentence, from
     * $start, read as a CountValueNode over the population the target parser describes, or null
     * when it is not exactly that phrase (the whole remainder must be consumed).
     *
     * @param list<LexicalToken> $words
     *
     * @return array<string, mixed>|null
     */
    private function matchEqualToTheNumberOf(array $words, int $start): ?array
    {
        $canon = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_slice($words, $start),
        );

        if (array_slice($canon, 0, 5) !== ['equal', 'to', 'the', 'number', 'of']) {
            return null;
        }

        $phrase = array_slice($canon, 5);
        $match = $phrase === [] ? null : $this->targetParser->parse($phrase);

        if ($match === null || $match['consumed'] !== count($phrase)) {
            return null;
        }

        return ['kind' => 'count', 'of' => $match['target']];
    }

    /**
     * "has [Quick-Draw]." (Jax, Unmatched - sfd-054-221/sfd-054a-221, the
     * only corpus cards granting this keyword via a "SUBJECT have KEYWORD"
     * sentence rather than as the card's own bracketed ability) - by the
     * time tokens reach this parser, StaticAbilityParser's caller has
     * already run stripPunctuationKeepSigns on the whole sentence, so
     * "Quick-Draw"'s hyphen is long gone; the Lexer itself splits it into
     * TWO separate tokens either side of that hyphen (Word "Quick", Action
     * "draw" - "Draw" alone happens to match the ordinary draw-a-card verb)
     * rather than one hyphenated token, unlike whatever path handles this
     * same text when "[Quick-Draw]" is a card's OWN standalone keyword
     * ability (AbilitySegmenter's territory, never reaching this parser at
     * all). 'quick_draw' is the only hyphenated id in KeywordDictionary.json,
     * so merging any two adjacent word-like tokens this way only ever
     * matches on this exact pair.
     *
     * @param list<LexicalToken> $tokens
     * @return list<LexicalToken>
     */
    private function mergeHyphenatedKeywordTokens(array $tokens): array
    {
        $merged = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if ($i + 1 < $count
                && $tokens[$i]->type !== LexicalTokenType::Punctuation
                && $tokens[$i + 1]->type !== LexicalTokenType::Punctuation
                && $this->keywordLookup->isKnownKeywordId(mb_strtolower($tokens[$i]->raw . '_' . $tokens[$i + 1]->raw))
            ) {
                $merged[] = new LexicalToken($tokens[$i]->raw . '-' . $tokens[$i + 1]->raw, LexicalTokenType::Word);
                $i++;
                continue;
            }
            $merged[] = $tokens[$i];
        }

        return $merged;
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return array{duration: array, remaining: list<LexicalToken>}
     */
    private function extractTrailingDuration(array $tokens): array
    {
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Duration && $token->canonical === 'this turn') {
                $remaining = $tokens;
                unset($remaining[$i]);

                return ['duration' => ['kind' => 'this_turn', 'condition' => null], 'remaining' => array_values($remaining)];
            }
            if ($token->type === LexicalTokenType::Duration && $token->canonical === 'this combat') {
                // "It gains [Shield 2] this combat." (Fortified Position) -
                // distinct from 'this turn' (a combat can be shorter than a
                // turn).
                $remaining = $tokens;
                unset($remaining[$i]);

                return ['duration' => ['kind' => 'this_combat', 'condition' => null], 'remaining' => array_values($remaining)];
            }
        }

        // Rule 801.3.a.3: a keyword grant with no stated duration lasts as long
        // as the object remains on the board - closest existing DurationNode
        // kind is 'permanent' (an approximation; a dedicated 'while_on_board'
        // kind would be more precise but does not exist in the schema yet).
        return ['duration' => ['kind' => 'permanent', 'condition' => null], 'remaining' => $tokens];
    }
}
