<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\AI\Scoring\LinearFeatureScorer;
use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainDecision;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionDraw;
use App\Plugin\Riftbound\Game\Decision\Choice\BestScoreChoicePolicy;
use App\Plugin\Riftbound\Game\Decision\Choice\FirstCardInHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredChoicePolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredOrderTriggersPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredPaymentPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredShowdownPolicy;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredTargetPolicy;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Location\FirstLocationPolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\BestScoreMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainFallbackMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\HidesWhatItCannotPlayPolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OrderedMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Mode\FirstModePolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\DeclinesOptionalCostsPolicy;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OfferOrderPolicy;
use App\Plugin\Riftbound\Game\Decision\Payment\MostRunesReadyPolicy;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookEntry;
use App\Plugin\Riftbound\Game\Decision\Predict\KeepsTopCardPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\BestScoreReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\PassAlwaysPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring;
use App\Plugin\Riftbound\Game\Decision\Scoring\BestAfterStatePolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeightsCatalog;
use App\Plugin\Riftbound\Game\Decision\Showdown\PassFocusAlwaysPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Target\BestScoreTargetPolicy;
use App\Plugin\Riftbound\Game\Decision\Target\FirstLegalTargetPolicy;
use App\Plugin\Riftbound\Game\Random\RandomOperations;
use App\Plugin\Riftbound\Game\Random\SeededRandomOperations;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Simulation\ChainCriteriaFactory;

/**
 * Ce qu'un siège CPU **décide** quand personne ne le lui a dit — le comportement par défaut, et
 * la seule chose qui relie une partie jouée au plan de son deck.
 *
 * <a id="deck-plan"></a>
 * **`deck_plan` ne choisit pas un plan, il en lit un.** C'est la distinction que
 * `ChainCriteriaFactory` pose et qu'il ne faut pas éroder ici : une chaîne est un fait dérivé de
 * deux cartes, *laquelle un deck joue* est une déclaration. « La chaîne au plus haut plafond »
 * serait commode et serait un verdict — le premier interdit de l'étape 10. Ce résolveur va donc
 * chercher le `.playbook.json` du deck, et rien d'autre.
 *
 * <a id="repli"></a>
 * **Le repli n'est plus le chemin majoritaire : 25 decks sur 34 portent un playbook dérivé**
 * depuis la task-14 (`riftbound:playbook:derive`, 2026-08-15). Les 9 restants n'ont aucune chaîne
 * `trigger_enabling` et n'en obtiennent donc pas — un aveu nommé, pas un plan par défaut. Sur
 * ceux-là, `deck_plan` se comporte exactement comme `unplayable_first_turn`, qui est la politique
 * mesurée optimale a posteriori sur 100 % des mains d'un deck du corpus — un repli adossé à une
 * mesure, pas à un goût.
 *
 * <a id="visible"></a>
 * **Et le repli SE VOIT dans la partie** — ce paragraphe affirmait le contraire jusqu'à la
 * task-15, à tort. Les deux chemins HTTP consignent le `MulliganOutcome` que `PerformMulligan`
 * rend : `session_decisions.detail` porte les cartes écartées et repiochées, et `decided_by` porte
 * la politique qui a **réellement** répondu — `keeps_for:{critère}` quand un plan a décidé,
 * `unplayable_first_turn` quand il n'y en avait pas. La colonne `behaviour` dit `deck_plan` dans
 * les deux cas ; c'est le journal qui les sépare, et il le fait depuis plus longtemps que la
 * roadmap ne le croyait.
 *
 * Ce que la task-15 a réellement ajouté est ce qu'aucun de ces champs ne pouvait dire : **quelle
 * version du plan** a décidé. Un critère nommé se compare au playbook *courant*, ce qui est juste
 * tant qu'il n'a pas bougé — et il bouge (le bornage du ⚖️ n°1 a déplacé quatre plans). D'où
 * {@see ResolvedSeatProfile}, qui rend les politiques **et** l'identité du plan d'une seule
 * lecture.
 *
 * <a id="profil"></a>
 * **Depuis la task-07, ce résolveur rend un profil COMPLET et non une politique de mulligan.** Le
 * ⚖️ (Raulnet, 2026-08-15) a tranché : un `behaviour` désigne un profil, et c'est ici que le
 * mapping profil × genre d'attente vit — six politiques nommées pour les six genres qui ont un
 * producteur ({@see ResolvedSeatProfile::policyFor()}). Le contrat en base n'a pas bougé d'un
 * caractère : la colonne reste une chaîne opaque.
 *
 * **Cinq des six sont les mêmes pour tous les profils d'aujourd'hui, et c'est un fait à ne pas
 * lire comme un défaut de conception** : il n'existe qu'un profil (`deck_plan`), plus des
 * `behaviour` qui **nomment une politique de mulligan** pour les besoins de la mesure
 * (`riftbound:mulligan:measure` compare des mulligans, pas des joueurs). Ces derniers sont donc des
 * profils dont seul le mulligan est nommé, et dont les quatre autres genres prennent le défaut —
 * ce qui est exactement ce que la mesure demande : faire varier une chose à la fois.
 *
 * **Le playbook d'un siège, jamais celui d'en face.** `DeckPlaybookLoader` sait charger n'importe
 * quel deck, et c'est justement pourquoi la règle est écrite : une décision prise pour un siège
 * lit le playbook de ce siège. Aucun plan adverse n'est demandé à un playbook : le plan affronté
 * est une hypothèse de la Connaissance, jamais un champ du playbook (`PlaybookEntry` `#hypothese`,
 * task E2/1.12) — et le lire de la liste d'en face reviendrait à regarder sa liste.
 */
final readonly class RiftboundSeatPolicyResolver
{
    /**
     * Le comportement qu'un siège CPU reçoit quand le formulaire n'en demande aucun.
     *
     * Une valeur nommée et non `null` : `.agent/database.md` exige qu'une partie mesurée puisse
     * nommer la stratégie qui l'a jouée, et un siège CPU n'a toujours pas le droit d'avoir une
     * colonne vide. Ce qui change avec ce défaut, c'est que le **client** n'a plus à la fournir.
     */
    public const DEFAULT = 'deck_plan';

    /**
     * Le préfixe d'un profil qui **note** — `best_score:uniform` aujourd'hui (task-31).
     *
     * <a id="pas-le-defaut"></a>
     * **Ce n'est PAS le défaut, et ⚖️ n°1 (Raulnet, 2026-08-25, option A) l'a tranché ainsi** :
     * `deck_plan` garde `first_play_then_first_move` tant qu'aucune mesure ne dit que le score fait
     * mieux. Ce dépôt change un défaut sur un chiffre, jamais sur une intuition — et le chiffre est
     * ce que `riftbound:game:measure --behaviour1/2` produit.
     *
     * **Un profil et non une politique de mulligan**, à la différence de `keep` et
     * d'`unplayable_first_turn` : il nomme quatre genres à la fois (411.1, 355.8, 423.1.a et,
     * depuis la task-74, 338.1), donc il est intercepté **avant**
     * `MulliganPolicyCatalog::fromSpec()`, qui ne saurait qu'en faire.
     */
    public const SCORED = 'best_score:';

    /**
     * Le préfixe d'un profil `deck_plan` dont la **politique de Main Phase** est nommée — task-69,
     * ⚖️ n°2 (Raulnet, 2026-09-05).
     *
     * <a id="pourquoi-un-prefixe"></a>
     * **C'est la forme de `best_score:{profil}` lue à l'endroit** : un préfixe qui dit le PROFIL, un
     * suffixe qui nomme ce qui VARIE. `deck_plan:first_play_activate_move` est donc le profil
     * `deck_plan` — mulligan du playbook, repli `unplayable_first_turn`, les neuf autres genres au
     * défaut — avec **cette** politique de 411.1, et `deck_plan:first_play_then_first_move` est le
     * défaut d'aujourd'hui écrit en toutes lettres.
     *
     * **Deux formes ont été écartées, et chacune pour ce qu'elle coûterait** : un mot nouveau par
     * ordre (`deck_plan_activating`) devient illisible dès le troisième et ne dit plus quel profil
     * il modifie ; un `--main-phase=` séparé sur la ligne de commande donnerait **deux** colonnes
     * pour un profil, donc deux choses à recopier dans `game_session_seats.behaviour`, qui n'en
     * porte qu'une.
     *
     * **La liste est FERMÉE** ({@see MainPhasePolicyCatalog} `#jamais-deux-listes`) : un nom inconnu
     * derrière le préfixe n'est pas un repli silencieux mais un refus, et il tombe à la création de
     * la partie (`GameSessionController::assertBehavioursExist()`, `422`).
     */
    public const PLAN = self::DEFAULT.':';

    /**
     * <a id="plays-everything"></a>
     * **Le profil qui prend ce qu'on lui offre** (task-176, ⚖️ n°1 option A) : le défaut `deck_plan`, plus une
     * politique qui regarde un pas plus loin ({@see BestAfterStatePolicy}) sur chaque question où le moteur offre
     * plus d'une réponse, et qui cache ce qu'elle ne peut pas jouer ({@see HidesWhatItCannotPlayPolicy}). Un
     * profil de PLUS, jamais le défaut : en faire le défaut est un ⚖️ posé à Raulnet avec la mesure de la task.
     */
    public const PLAYS_EVERYTHING = 'plays_everything';

    /**
     * <a id="chain"></a>
     * **La chaîne à quatre étages** (E3/3.7, guideline §7.5, ADR 0163) : `chain:{profil}`, un profil de
     * `heuristic_weights` (`uniform` d'abord). Sa Main Phase est {@see ChainMainPhasePolicy}, que l'arbitre joue par
     * `ChainViewFactory` et `decide()` ; les autres genres d'attente gardent ceux de `deck_plan`. Un deck sans
     * Playbook v2 ou sans index du deck se replie sur la Main Phase de `deck_plan` sous un nom
     * ({@see ChainFallbackMainPhasePolicy} `#repli-nomme`, RFT-IA-012). **Pas le défaut** (⚖️ E3-1) ; un profil
     * inconnu derrière le préfixe tombe dans le catalogue des politiques nommées, qui lève — et l'écran le refuse en
     * `422` avant (ADR 0105).
     */
    public const CHAIN = ChainMainPhasePolicy::PREFIX;

    public function __construct(
        private DeckPlaybookLoader $playbooks,
        private ChainCriteriaFactory $chains,
        private MulliganPolicyCatalog $catalog,
        private RiftboundDeckListParser $decks,
        // task-31, tranche 2 — les poids viennent de `heuristic_weights`, lus une fois et gardés
        // pour la session (`RiftboundSeatWeights` `#pourquoi-un-cache`).
        private SeatWeightsCatalog $weights,
        // task-69 — ce qu'un nom de politique de Main Phase veut dire, décidé par une seule classe
        // que `RiftboundSessionSetup::seatBehaviours()` lit aussi (`#pourquoi-un-prefixe`).
        private MainPhasePolicyCatalog $mainPhases,
        // task-74 — ce qu'un nom de politique de Reaction veut dire, décidé par une seule classe
        // que `RiftboundSessionSetup::seatBehaviours()` lit aussi (`#un-prefixe-trois-genres`).
        private ReactionPolicyCatalog $reactions,
        // task-115 — ce qu'un nom de politique de Showdown veut dire, décidé par une seule classe
        // que `RiftboundSessionSetup::seatBehaviours()` lit aussi (`#un-prefixe-trois-genres`).
        private ShowdownPolicyCatalog $showdowns,
        // E3/3.7 — ce qu'un siège `chain:` lit hors ligne (Playbook v2, index du deck), consulté pour décider du
        // repli à la résolution (`#chain`). `null` hors du conteneur : la chaîne se replie alors toujours, et le dit.
        private ?SeatOfflineReadings $offline = null,
    ) {
    }

    /**
     * @param string      $behaviour   la valeur de `game_session_seats.behaviour`
     * @param Deck|null   $deck        la liste du siège, `null` si elle a été supprimée depuis
     * @param bool        $onThePlay   115/487.7 — le playbook s'indexe dessus, donc il faut le
     *                                 connaître avant de résoudre, pas après
     * @param int|null    $seed        la graine de la partie, que le recours d'un siège `chain:` tire
     *                                 (`#le-tirage`) ; `null` sous une partie déclarée
     */
    public function resolve(
        string $behaviour,
        ?Deck $deck,
        int $seatIndex,
        bool $onThePlay,
        ?int $seed = null,
    ): ResolvedSeatProfile {
        $chain = $this->chainIn($behaviour);
        if ($chain !== null) {
            return $this->chained($chain, $deck, $onThePlay, $seed);
        }

        $weights = $this->weightsIn($behaviour);
        if ($weights !== null) {
            // Le mulligan reste celui de `deck_plan`, et c'est ce qui rend la mesure lisible : un
            // profil qui note fait varier **les quatre genres notés** et rien d'autre, donc l'écart
            // mesuré est imputable au score et pas à une main d'ouverture différente.
            return $this->scored($weights, $deck, $onThePlay);
        }

        $mainPhase = $this->mainPhaseIn($behaviour);
        if ($mainPhase !== null) {
            // Le PROFIL est celui de `deck_plan` — même mulligan, même repli, mêmes neuf autres
            // genres —, et seule la 411.1 change. C'est ce qui rend l'écart mesuré imputable à
            // l'ordre et à rien d'autre, la discipline de `scored()` juste en dessous.
            return $this->fromPlan($deck, $onThePlay, $mainPhase)
                ?? $this->profile(new UnplayableFirstTurnPolicy(), mainPhase: $mainPhase);
        }

        $reaction = $this->reactionIn($behaviour);
        if ($reaction !== null) {
            // task-74 — le MÊME préfixe, un second genre qui varie (`#un-prefixe-trois-genres`).
            return $this->fromPlan($deck, $onThePlay, reaction: $reaction)
                ?? $this->profile(new UnplayableFirstTurnPolicy(), reaction: $reaction);
        }

        $showdown = $this->showdownIn($behaviour);
        if ($showdown !== null) {
            // task-115 — le MÊME préfixe, un troisième genre qui varie.
            return $this->fromPlan($deck, $onThePlay, showdown: $showdown)
                ?? $this->profile(new UnplayableFirstTurnPolicy(), showdown: $showdown);
        }

        if ($behaviour === self::PLAYS_EVERYTHING) {
            return $this->playsEverything($deck, $onThePlay);
        }

        if ($behaviour !== self::DEFAULT) {
            // Tout le reste est une politique nommée, et une seule classe décide de ce qu'un nom
            // veut dire — sans quoi une mesure stockée et une ligne de commande pourraient ne pas
            // s'accorder sur la même chaîne. Aucun plan n'est en jeu : le siège a reçu un ordre.
            return $this->profile($this->catalog->fromSpec($behaviour, $seatIndex));
        }

        return $this->fromPlan($deck, $onThePlay) ?? $this->profile(new UnplayableFirstTurnPolicy());
    }

    /**
     * Le profil d'un siège autour de sa politique de mulligan — **les cinq autres genres prennent
     * le défaut** (`#profil`).
     *
     * Elles sont construites ici plutôt qu'injectées, et c'est le même choix que
     * `UnplayableFirstTurnPolicy` juste au-dessus : une politique est un objet **sans état ni
     * dépendance**, donc en faire des services donnerait à la configuration un pouvoir sur ce
     * qu'une partie mesurée a joué. Ce qui décide, c'est le `behaviour` consigné dans la partie —
     * pas un `services.yaml` qu'aucun snapshot ne cite.
     */
    private function profile(
        MulliganPolicy $mulligan,
        ?string $planSlug = null,
        ?string $planVersion = null,
        ?MainPhasePolicy $mainPhase = null,
        ?ReactionPolicy $reaction = null,
        ?ShowdownPolicy $showdown = null,
    ): ResolvedSeatProfile {
        return new ResolvedSeatProfile(
            mulligan: $mulligan,
            // `null` **est** le défaut, et il est écrit ici plutôt que chez l'appelant : un
            // `deck_plan` nu et le `deck_plan:{politique}` qui nomme la même doivent rendre
            // exactement le même profil, sans quoi les deux relevés ne seraient pas comparables.
            //
            // **Le défaut est `first_play_activate_move` depuis la task-69 (⚖️ n°3)**, et il a
            // bougé sur un chiffre : voir `docs/tasks/task-69-un-siege-cpu-qui-active.md#mesures`
            // et l'[ADR 0044](../../../../../docs/adr/0044-le-defaut-de-main-phase-active.md).
            mainPhase: $mainPhase ?? OrderedMainPhasePolicy::activateBeforeMove(),
            payment: new MostRunesReadyPolicy(),
            // 338.1 — `null` **est** le défaut, écrit ici comme celui de la Main Phase : un
            // `deck_plan` nu et le `deck_plan:pass_always` qui nomme la même doivent rendre
            // exactement le même profil, sans quoi les deux relevés ne seraient pas comparables.
            // Le défaut reste l'aveu ({@see PassAlwaysPolicy} `#aveu`, ⚖️ n°4 de la task-74).
            reaction: $reaction ?? new PassAlwaysPolicy(),
            // 347 — `null` **est** le défaut, écrit ici comme ceux de la Main Phase et de la
            // fenêtre de Reactions : un `deck_plan` nu et le `deck_plan:pass_focus_always` qui
            // nomme la même doivent rendre exactement le même profil, sans quoi les deux relevés
            // ne seraient pas comparables. Le défaut reste l'aveu
            // ({@see PassFocusAlwaysPolicy} `#elle-reste-le-defaut`), et ce que la task-115 livre
            // est que son voisin EXISTE et se nomme.
            showdown: $showdown ?? new PassFocusAlwaysPolicy(),
            target: new FirstLegalTargetPolicy(),
            choice: new FirstCardInHandPolicy(),
            orderTriggers: new OfferOrderPolicy(),
            optionalCost: new DeclinesOptionalCostsPolicy(),
            mode: new FirstModePolicy(),
            predict: new KeepsTopCardPolicy(),
            // 451.1 — l'aveu de la task-73 : la première case offerte, la Base en tête
            // ({@see FirstLocationPolicy} `#aveu`).
            location: new FirstLocationPolicy(),
            planSlug: $planSlug,
            planVersion: $planVersion,
        );
    }

    /**
     * La politique du plan dérivé **et l'identité de ce plan**, ou `null` quand il n'y en a pas
     * d'utilisable.
     *
     * Trois façons de rendre `null`, et aucune n'est une erreur : le deck a disparu, il ne déclare
     * aucun plan, ou le plan qu'il déclare nomme un critère que ce résolveur ne sait pas encore
     * construire. La troisième est nommée dans `.agent/roadmap.md` plutôt que traitée en silence —
     * seul le critère de chaîne est câblé, parce que `DerivedChain` est le seul endroit qui
     * produise le critère **et** la politique depuis une dérivation unique, ce qui est la
     * propriété qui empêche les deux de décrire deux plans différents.
     *
     * **Les trois rendent `null` en entier**, jamais une identité sans politique : un journal qui
     * citerait un plan qu'aucune décision n'a suivi serait pire que muet.
     */
    private function fromPlan(
        ?Deck $deck,
        bool $onThePlay,
        ?MainPhasePolicy $mainPhase = null,
        ?ReactionPolicy $reaction = null,
        ?ShowdownPolicy $showdown = null,
    ): ?ResolvedSeatProfile {
        $name = $deck?->getName();
        if ($deck === null || $name === null) {
            return null;
        }

        // Rien ne stocke le slug d'un deck : il se redérive de son nom, et `RiftboundDeckListParser`
        // porte les deux sens pour qu'ils ne divergent pas.
        $slug = $this->decks->deckSlugFromName($name);
        $playbook = $this->playbooks->load($slug);
        $entry = $playbook?->entryFor($onThePlay);
        if ($playbook === null || $entry === null) {
            return null;
        }

        $policy = $this->chainPolicy($deck, $entry);

        // Le slug et la version viennent du playbook **que cette politique a lu**, pas d'une
        // seconde recherche : voir `ResolvedSeatProfile` `#ensemble`.
        return $policy === null
            ? null
            : $this->profile($policy, $slug, $playbook->version, $mainPhase, $reaction, $showdown);
    }

    /**
     * La politique de Main Phase que ce `behaviour` nomme, ou `null` s'il n'en nomme aucune
     * (`#pourquoi-un-prefixe`).
     *
     * **Un préfixe sans suffixe résoluble rend `null`**, et l'appelant retombe alors sur la branche
     * des politiques nommées, qui **lève** — `deck_plan:bogus` est un refus bruyant et jamais un
     * repli sur le défaut, ce qui serait une partie prétendant avoir joué un ordre qu'elle n'a pas
     * joué.
     */
    private function mainPhaseIn(string $behaviour): ?MainPhasePolicy
    {
        if (!str_starts_with($behaviour, self::PLAN)) {
            return null;
        }

        return $this->mainPhases->fromName(substr($behaviour, strlen(self::PLAN)));
    }

    /**
     * La politique de **Reaction** que ce `behaviour` nomme, ou `null` s'il n'en nomme aucune.
     *
     * <a id="un-prefixe-trois-genres"></a>
     * ## Un seul préfixe, deux genres, et deux listes fermées
     *
     * `deck_plan:{nom}` désignait la politique de Main Phase depuis la task-69 ; il en désigne
     * désormais **deux genres**, chacun avec son catalogue. Ce n'est pas une ambiguïté mais une
     * **union de deux vocabulaires disjoints** : `MainPhasePolicyCatalog` et
     * {@see ReactionPolicyCatalog} ne partagent aucun nom, et `RiftboundSessionSetup::
     * seatBehaviours()` publie les deux listes bout à bout — donc un nom appartient à un genre et à
     * un seul, ce qu'un test tient.
     *
     * **Le préfixe n'est pas dédoublé** (`deck_plan:reaction:{nom}` a été écarté) pour la raison
     * qui l'a fait naître : `game_session_seats.behaviour` porte **une** chaîne, et un second
     * segment obligerait tout lecteur à savoir de quel genre parle un nom avant de le résoudre.
     * L'ordre de lecture — Main Phase puis Reaction — est celui de leur arrivée, et il est sans
     * conséquence tant que les deux listes restent disjointes.
     *
     * **Un préfixe sans suffixe résoluble rend `null`**, et l'appelant retombe alors sur la branche
     * des politiques nommées, qui **lève** — `deck_plan:bogus` est un refus bruyant et jamais un
     * repli sur le défaut.
     */
    private function reactionIn(string $behaviour): ?ReactionPolicy
    {
        if (!str_starts_with($behaviour, self::PLAN)) {
            return null;
        }

        return $this->reactions->fromName(substr($behaviour, strlen(self::PLAN)));
    }

    /**
     * La politique de **Showdown** que ce `behaviour` nomme, ou `null` s'il n'en nomme aucune.
     *
     * Le TROISIÈME genre derrière le même préfixe, et rien du raisonnement de
     * `#un-prefixe-trois-genres` ne change : les trois vocabulaires sont **disjoints**, aucun nom
     * n'appartient à deux catalogues, et un test le tient dans les deux sens. L'ordre de lecture —
     * Main Phase, Reaction, puis Showdown — est celui de leur arrivée, et il est sans conséquence
     * tant que les trois listes restent disjointes.
     */
    private function showdownIn(string $behaviour): ?ShowdownPolicy
    {
        if (!str_starts_with($behaviour, self::PLAN)) {
            return null;
        }

        return $this->showdowns->fromName(substr($behaviour, strlen(self::PLAN)));
    }

    private function chainPolicy(Deck $deck, PlaybookEntry $entry): ?MulliganPolicy
    {
        foreach ($entry->chains as $chainKey) {
            $chain = $this->chains->resolve($deck, $chainKey);
            foreach ($chain->criteria() as $criterion) {
                if ($criterion->name() === $entry->criterion) {
                    return $chain->policyAt($criterion);
                }
            }
        }

        return null;
    }

    /**
     * Les poids que ce `behaviour` nomme, ou `null` s'il ne nomme aucun profil de notation.
     *
     * **La liste est fermée**, comme celle des politiques de mulligan : un `best_score:` suivi d'un
     * nom inconnu n'est pas un repli silencieux mais un refus, et il tombe à la **création** de la
     * partie (`GameSessionController::assertBehavioursExist()`, `422`) plutôt qu'au premier pas —
     * « *pendant que le client est encore devant son formulaire* ».
     *
     * **Depuis la tranche 2, la liste vient de `heuristic_weights`** et non plus d'une constante :
     * `DesignedProfiles` la déclare, `riftbound:ai:profiles:import` l'écrit, et ce résolveur la lit.
     * `uniform` reste le seul **comparable** — les quatre autres portent des poids de conception,
     * étiquetés comme tels ({@see \App\Core\AI\WeightProvenance} `#pourquoi-une-colonne`).
     *
     * **Une base sans profils rend `null` pour tous**, donc `best_score:` n'est offert que quand
     * l'import a tourné. C'est exact : un profil qu'aucune ligne ne décrit n'existe pas.
     */
    private function weightsIn(string $behaviour): ?SeatWeights
    {
        if (!str_starts_with($behaviour, self::SCORED)) {
            return null;
        }

        return $this->weights->named(substr($behaviour, strlen(self::SCORED)));
    }

    /**
     * Le profil de `deck_plan` **avec les quatre genres notés remplacés**.
     *
     * Le scoreur est construit au `new` à côté des politiques, sous la doctrine que `profile()`
     * écrit déjà : `LinearFeatureScorer` est sans état et sans dépendance
     * ({@see LinearFeatureScorer} `#sans-etat`), donc l'injecter donnerait à `services.yaml` un
     * pouvoir sur ce qu'une partie mesurée a joué. Les **poids**, eux, sont bien injectés dans
     * chaque politique — c'est ce que `.agent/ai.md` exige, et aucune des trois ne contient un
     * nombre.
     */
    private function scored(SeatWeights $weights, ?Deck $deck, bool $onThePlay): ResolvedSeatProfile
    {
        $base = $this->fromPlan($deck, $onThePlay) ?? $this->profile(new UnplayableFirstTurnPolicy());
        $scoring = new ActionScoring(new LinearFeatureScorer(), $weights);

        return new ResolvedSeatProfile(
            mulligan: $base->mulligan,
            mainPhase: new BestScoreMainPhasePolicy($scoring, $weights),
            payment: $base->payment,
            // 338.1 — la QUATRIÈME notée depuis la task-74. Elle voit une lecture de plus que les
            // trois autres ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature::AnswersOpponent}),
            // parce que c'est la seule fenêtre dont le vecteur puisse dire quelque chose.
            reaction: new BestScoreReactionPolicy($scoring, $weights),
            showdown: $base->showdown,
            target: new BestScoreTargetPolicy($scoring, $weights),
            choice: new BestScoreChoicePolicy($scoring, $weights),
            // 383.3.d — **l'aveu est gardé même sous un profil qui note**, et ce n'est pas un
            // oubli : les sept lectures d'`ActionFeature` portent sur un objet qu'une action
            // désigne, et un ORDRE n'en désigne aucun (`OfferedOrder`). Un `BestScoreOrderPolicy`
            // devrait donc noter autre chose que ce que ce dépôt sait lire, c'est-à-dire inventer
            // une opinion — ce que le ⚖️ n°3 de la task-31 refuse.
            orderTriggers: $base->orderTriggers,
            // 383.3.a — **l'aveu est gardé sous un profil qui note, pour la seconde fois**, et le
            // motif est celui de la ligne au-dessus lu à l'envers : les huit lectures
            // d'`ActionFeature` notent une ACTION qui désigne un objet, et « payer ou renoncer » ne
            // désigne rien — c'est un OUI ou un NON sur un coût. Un `BestScoreOptionalCostPolicy`
            // devrait donc comparer une ressource à un effet, c'est-à-dire porter l'opinion que le
            // ⚖️ n°3 de la task-31 lui interdit d'inventer.
            //
            // **Cette ligne couvre DEUX moments depuis la task-81** : le coût de base d'une
            // déclenchée (383.3.a) et celui qu'un « you may » demande en résolution (383.3.a.3).
            // La même politique répond aux deux parce que c'est la même question sous le même
            // nom — deux noms dans `decided_by` pour un seul comportement auraient fait croire à
            // une mesure qu'il y avait deux stratégies.
            optionalCost: $base->optionalCost,
            // 355.3 — **l'aveu est gardé sous un profil qui note, pour la troisième fois**, et le
            // motif est celui des deux lignes au-dessus : un mode n'est pas une action qui désigne
            // un objet, c'est une BRANCHE de texte. Les huit lectures d'`ActionFeature` n'ont rien
            // à en dire, donc un `BestScoreModePolicy` devrait comparer deux effets — l'opinion que
            // le ⚖️ n°3 de la task-31 lui interdit d'inventer.
            mode: $base->mode,
            // 437.1 — **l'aveu est gardé sous un profil qui note, pour la quatrième fois** : les
            // huit lectures d'`ActionFeature` portent sur un objet du PLATEAU, et une carte du
            // dessus du Main Deck n'en est pas un. Un `BestScorePredictPolicy` devrait juger le
            // contenu d'un deck, ce que le ⚖️ n°3 de la task-31 lui interdit d'inventer.
            predict: $base->predict,
            location: $base->location,
            planSlug: $base->planSlug,
            planVersion: $base->planVersion,
        );
    }

    /**
     * <a id="entierement-declare"></a>
     * **Le profil d'un siège entièrement déclaré** (task 3.6) — **pour le coureur de scénario seulement**
     * (3.10), et atteint par la seule fabrique {@see DeclaredInputs}, qui refuse tout sauf `APP_ENV=test`.
     *
     * **Il ne passe PAS par la chaîne de catalogues**, et c'est le piège que la 2.7 a établi : `resolve()` lit
     * `deck_plan:{nom}` dans l'ordre Main Phase, Reaction, Showdown, et {@see MainPhasePolicyCatalog} résout toute
     * forme `declared:…` — donc `deck_plan:declared:…` y donnerait toujours une politique de Main Phase, et un
     * nom ne saurait jamais porter les huit genres. Ce profil se construit donc **par genre, depuis UNE
     * `DeclaredAnswers`** que toutes ses politiques partagent : `RiftboundAdvanceSession::profileOf()` rappelle le
     * résolveur à chaque pas (2.5), et une politique reconstruite depuis son nom repartirait au premier rang — c'est
     * à l'appelant de garder CE profil pour toute la partie.
     *
     * **Le mulligan est `DeclaredMulliganPolicy`**, la décision que la 1.9 laissait ici : la file `mulligan` se
     * lit comme les positions de main que la 117 met de côté (`declared:0,2`, le nom des deux classes est le
     * même), et une file vide est le garder déclaré `declared:none` — la déclaration vide que `nameFor()` nomme
     * déjà, pas un défaut inventé. Rien n'y est consommé : la question est posée une fois par partie.
     *
     * **Les interfaces secondaires gardent la politique du profil `deck_plan`** (limite établie par la 2.10) :
     * le coût optionnel (383.3.a), le mode (355.3), la prédiction (437.1), la case (451.1), le split (355.14.e) et
     * le nommage (762) n'ont pas de politique déclarée en 2.5 → 2.11 ; elles répondent donc par les aveux de
     * `profile()`, jamais par une réponse inventée. Une politique déclarée de mode sera une task `2.N` de plus le
     * jour où un scénario en a besoin. Aucun plan n'est cité : le seul genre qu'un plan décide est déclaré.
     */
    public function resolveDeclared(DeclaredAnswers $answers, int $seatIndex): ResolvedSeatProfile
    {
        $base = $this->profile(new UnplayableFirstTurnPolicy());

        return new ResolvedSeatProfile(
            mulligan: $this->catalog->fromSpec($answers->nameFor(AwaitingKind::Mulligan), $seatIndex),
            mainPhase: new DeclaredMainPhasePolicy($answers),
            payment: new DeclaredPaymentPolicy($answers),
            reaction: new DeclaredReactionPolicy($answers),
            showdown: new DeclaredShowdownPolicy($answers),
            target: new DeclaredTargetPolicy($answers),
            choice: new DeclaredChoicePolicy($answers),
            orderTriggers: new DeclaredOrderTriggersPolicy($answers),
            optionalCost: $base->optionalCost,
            mode: $base->mode,
            predict: $base->predict,
            location: $base->location,
        );
    }

    /**
     * Le préfixe qu'un critère de chaîne porte, exposé pour que l'écran puisse dire *pourquoi* un
     * siège a gardé sans réinterpréter un nom.
     */
    /** `#plays-everything` — le défaut, sa Main Phase qui cache, et le regard d'un pas plus loin. */
    private function playsEverything(?Deck $deck, bool $onThePlay): ResolvedSeatProfile
    {
        $base = $this->fromPlan($deck, $onThePlay) ?? $this->profile(new UnplayableFirstTurnPolicy());

        return new ResolvedSeatProfile(
            mulligan: $base->mulligan,
            mainPhase: new HidesWhatItCannotPlayPolicy($base->mainPhase),
            payment: $base->payment,
            reaction: $base->reaction,
            showdown: $base->showdown,
            target: $base->target,
            choice: $base->choice,
            orderTriggers: $base->orderTriggers,
            optionalCost: $base->optionalCost,
            mode: $base->mode,
            predict: $base->predict,
            location: $base->location,
            planSlug: $base->planSlug,
            planVersion: $base->planVersion,
            lookahead: BestAfterStatePolicy::uniform(),
        );
    }

    /** Les poids que `chain:{profil}` nomme, ou `null` (`#chain`) — la liste fermée de `weightsIn()`. */
    private function chainIn(string $behaviour): ?SeatWeights
    {
        if (!str_starts_with($behaviour, self::CHAIN)) {
            return null;
        }

        return $this->weights->named(substr($behaviour, strlen(self::CHAIN)));
    }

    /**
     * `#chain` — le profil de `deck_plan` dont la Main Phase est la chaîne, ou son repli nommé.
     *
     * <a id="le-tirage"></a>
     * **Le recours tire sous une `SeededRandomOperations` NEUVE, dérivée de la graine de la partie, hors du
     * plateau** : l'opération `decision_tiebreak:{n}` porte le rang de la décision, donc chaque tirage est
     * l'occurrence 0 d'un flux à lui, fonction pure de (graine, rang). Le plateau n'en sait rien : son
     * `rngOperationCounts` ne bouge pas, le snapshot écrit est celui que `deck_plan` écrirait au même geste, et se
     * rejouer depuis lui redonne le même tirage. Sans graine (une partie déclarée), {@see UnseededDraw}, qui ne
     * déclare rien : le recours prend la première option et le dit (`first_without_seed`, ⚖️ E3-7).
     */
    private function chained(SeatWeights $weights, ?Deck $deck, bool $onThePlay, ?int $seed): ResolvedSeatProfile
    {
        $base = $this->fromPlan($deck, $onThePlay) ?? $this->profile(new UnplayableFirstTurnPolicy());
        $missing = $this->missingReading($deck);
        // Sans manque, la raison n'est lue que si l'arbitre constate un `D(S)` critique, et il la remplace alors.
        $fallback = new ChainFallbackMainPhasePolicy(
            $weights->profile,
            $base->mainPhase,
            $missing ?? ChainDecision::CRITICAL_SPACE,
        );
        $mainPhase = null === $missing
            ? new ChainMainPhasePolicy($weights->profile, new DecisionDraw(self::drawSource($seed)))
            : $fallback;

        return new ResolvedSeatProfile(
            mulligan: $base->mulligan,
            mainPhase: $mainPhase,
            payment: $base->payment,
            reaction: $base->reaction,
            showdown: $base->showdown,
            target: $base->target,
            choice: $base->choice,
            orderTriggers: $base->orderTriggers,
            optionalCost: $base->optionalCost,
            mode: $base->mode,
            predict: $base->predict,
            location: $base->location,
            planSlug: $base->planSlug,
            planVersion: $base->planVersion,
            lookahead: $base->lookahead,
            chain: new ChainSeat($weights, $fallback),
        );
    }

    /** `#chain` — ce qui manque au deck pour que la chaîne lise, ou `null` quand rien ne manque. */
    private function missingReading(?Deck $deck): ?string
    {
        if (null === $deck || null === $this->offline) {
            return ChainFallbackMainPhasePolicy::NO_PLAYBOOK_V2;
        }
        $readings = $this->offline->of($deck, InformationBoxes::fromLevel(InformationLevel::One, true));

        return match (true) {
            null === $readings['playbook'] => ChainFallbackMainPhasePolicy::NO_PLAYBOOK_V2,
            null === $readings['deckIndex'] => ChainFallbackMainPhasePolicy::NO_DECK_INDEX,
            default => null,
        };
    }

    /** `#le-tirage`. */
    private static function drawSource(?int $seed): RandomOperations
    {
        return null === $seed ? new UnseededDraw() : new SeededRandomOperations($seed);
    }

    public function chainCriterionPrefix(): string
    {
        return ChainDistanceCriterion::NAME;
    }
}
