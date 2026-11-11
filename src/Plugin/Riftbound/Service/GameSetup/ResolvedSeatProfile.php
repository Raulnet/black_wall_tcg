<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\Choice\ChoicePolicy;
use App\Plugin\Riftbound\Game\Decision\Location\LocationPolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Mode\ModePolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\NamedPolicy;
use App\Plugin\Riftbound\Game\Decision\Naming\MostReadNamingPolicy;
use App\Plugin\Riftbound\Game\Decision\Naming\NamingPolicy;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\OptionalCostPolicy;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OrderTriggersPolicy;
use App\Plugin\Riftbound\Game\Decision\Payment\PaymentPolicy;
use App\Plugin\Riftbound\Game\Decision\Predict\PredictPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\BestAfterStatePolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicy;
use App\Plugin\Riftbound\Game\Decision\Split\LethalInOrderSplitPolicy;
use App\Plugin\Riftbound\Game\Decision\Split\SplitPolicy;
use App\Plugin\Riftbound\Game\Decision\Target\TargetPolicy;

/**
 * Ce qui répondra pour un siège **à chaque genre d'attente**, et le plan d'où ça vient quand il y
 * en a un.
 *
 * <a id="un-profil"></a>
 * ## Un `behaviour` = un profil complet (⚖️ task-07, Raulnet, 2026-08-15)
 *
 * La colonne `game_session_seats.behaviour` ne bouge pas : elle reste **une chaîne opaque** que le
 * Core stocke sans la lire (`.agent/database.md`). Ce qui change est ce qu'elle désigne — non plus
 * « la politique de mulligan de ce siège » mais « le **profil** de ce siège », dont ce résolveur
 * tire une politique **par genre d'attente**. Un siège mesuré se nomme toujours d'un mot, et les
 * profils d'IA de la phase 3 s'insèreront derrière ces mêmes interfaces.
 *
 * L'alternative — une colonne par genre, ou une chaîne composite — a été écartée par l'arbitrage :
 * elle ferait porter au Core la liste des genres d'un jeu, et rendrait deux parties incomparables
 * dès qu'un genre gagnerait un producteur.
 *
 * <a id="ensemble"></a>
 * **Les ONZE champs voyagent ensemble parce qu'ils viennent d'une seule lecture.** Le résolveur
 * pourrait exposer une méthode par genre, et deux lectures répondant à « qui décide pour ce siège »
 * finiraient un jour par ne pas dire la même chose — un playbook rechargé entre deux appels, un
 * repli pris d'un côté et pas de l'autre. Un objet unique rend la divergence **impossible à
 * écrire** plutôt qu'interdite par un commentaire.
 *
 * <a id="absence"></a>
 * **`planSlug` et `planVersion` sont nuls ensemble ou remplis ensemble, et leur absence EST
 * l'information** : ce siège n'a suivi aucun plan dérivé — le deck n'en porte pas, ou il en porte
 * un dont ce résolveur ne sait pas construire le critère. C'est la discipline appliquée partout ici
 * (`.agent/database.md`) : un champ vide se lit, un champ inventé ment. Le journal ne porte donc
 * rien à cet endroit-là plutôt qu'un `plan: null` qui se lirait comme un plan sans nom.
 *
 * **Le plan ne concerne que le mulligan aujourd'hui**, et c'est mesuré plutôt que décidé : le
 * dériveur de la task-14 ne produit que la section mulligan d'un playbook, seule section
 * confrontable tant que le moteur ne sait jouer que douze cartes. Les quatre autres politiques sont
 * donc celles du profil et non du plan — le jour où un playbook nommera une politique de Main
 * Phase, c'est {@see RiftboundSeatPolicyResolver::fromPlan()} qui la lira, pas cette classe.
 */
final readonly class ResolvedSeatProfile
{
    public function __construct(
        public MulliganPolicy $mulligan,
        public MainPhasePolicy $mainPhase,
        public PaymentPolicy $payment,
        public ReactionPolicy $reaction,
        public ShowdownPolicy $showdown,
        public TargetPolicy $target,
        public ChoicePolicy $choice,
        public OrderTriggersPolicy $orderTriggers,
        // <a id="hors-policyfor"></a>
        // **383.3.a (task-52) — la SEULE politique de ce profil que `policyFor()` ne rende pas**,
        // et c'est une propriété de la fonction plutôt qu'une exception : elle associe UNE politique
        // à un genre d'attente, et `AwaitingKind::Pay` en a déjà une (445, `$payment`). Les deux
        // répondent sous ce genre-là sans répondre à la même question — « quelles runes taper »
        // contre « veux-tu payer celui-ci » — et {@see OptionalCostPolicy}
        // `#une-seconde-question-sous-pay` dit pourquoi les fondre ferait consigner
        // `most_runes_ready` pour une décision qu'elle n'a pas prise.
        //
        // Elle reste un champ du PROFIL — donc nommée, donc consignée, donc comparable — et
        // `SeatDecisionContractTest` l'exige comme les huit autres.
        public OptionalCostPolicy $optionalCost,
        // 355.3 — **la SECONDE hors de `policyFor()`**, et pour la raison de la précédente lue sous
        // un autre genre : `AwaitingKind::Choice` a déjà une politique (423.1.a, `$choice`), et les
        // deux répondent sous ce genre sans répondre à la même question — « quelle carte je
        // défausse » contre « quel mode je prends » ({@see ModePolicy}
        // `#une-seconde-question-sous-choice`). Les fondre ferait consigner `first_card_in_hand`
        // pour une décision qu'elle n'a pas prise.
        public ModePolicy $mode,
        // 437.1 — **la TROISIÈME hors de `policyFor()`**, sous le même genre que les deux
        // précédentes et pour la même raison : `AwaitingKind::Choice` porte désormais trois
        // questions — quelle carte je défausse (423.1.a), quel mode je prends (355.3), et que je
        // garde du dessus de mon deck ({@see PredictPolicy} `#une-troisieme-question-sous-choice`).
        public PredictPolicy $predict,
        // 451.1 — **la QUATRIÈME hors de `policyFor()`**, sous le même genre que les trois
        // précédentes et pour la même raison : `AwaitingKind::Choice` porte désormais quatre
        // questions, et celle-ci est la seule qui ne désigne aucune carte — où j'envoie une unité
        // qu'un effet déplace ({@see LocationPolicy} `#une-quatrieme-question-sous-choice`).
        public LocationPolicy $location,
        public ?string $planSlug = null,
        public ?string $planVersion = null,
        // 355.14.e — **la CINQUIÈME hors de `policyFor()`** (task-145), sous le même genre que les
        // quatre précédentes : combien de dégâts à chaque cible d'un split ({@see SplitPolicy}).
        // Un défaut plutôt qu'un argument de plus à chaque construction, et aucun `behaviour` ne le
        // nomme ([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
        // `lethal_in_order` depuis la task-186 (⚖️ n°1 en A), qui tue le plus d'unités dans l'ordre
        // des cibles et retombe sur l'aveu `first_legal_target` quand aucune part ne tue.
        public SplitPolicy $split = new LethalInOrderSplitPolicy(),
        // task-176 — **regarder un pas plus loin** : quand elle est posée, l'arbitre joue chaque
        // réponse offerte sur une copie et lui tend l'état qui suit, pour le coût optionnel, la
        // porte de résolution, le remplacement, la forme d'un jeu, la fenêtre de Reactions, la
        // prédiction, le choix de carte, la cible, le mode et la case ({@see BestAfterStatePolicy}
        // `#une-politique-pour-tous-les-genres`). `null` pour tout profil sauf `plays_everything` :
        // le défaut ne regarde pas plus loin.
        public ?BestAfterStatePolicy $lookahead = null,
        // 762 / 763 — **la SIXIÈME hors de `policyFor()`** (task-204), sous le même genre que les
        // cinq précédentes : quelle valeur je nomme ({@see NamingPolicy} `#une-septieme-question-sous-choice`).
        // Un défaut que tout profil reçoit, et aucun `behaviour` ne le nomme (ADR 0065).
        public NamingPolicy $naming = new MostReadNamingPolicy(),
        // E3/3.7 — **un siège `chain:{profil}`** : ses poids et son repli nommé, que l'arbitre lit quand la Main
        // Phase est la chaîne ({@see ChainSeat}). `null` pour tout autre profil : rien n'y est lu.
        public ?ChainSeat $chain = null,
    ) {
    }

    /**
     * **La fonction profil × genre → politique**, c'est-à-dire le ⚖️ écrit plutôt que raconté.
     *
     * <a id="deux-sens"></a>
     * Elle rend `null` exactement pour les genres qu'aucun producteur n'atteint, et
     * `SeatDecisionContractTest` s'en sert **dans les deux sens** — comme `RefusalCodeTest` le fait
     * des codes et `AwaitingKindProducerTest` des attentes :
     *
     * - tout genre déclaré dans `AwaitingKind::producers()` (hors `None`, qui n'attend personne) a
     *   ici une politique nommée, sans quoi la première partie CPU qui l'atteint se bloque ;
     * - tout genre qui a ici une politique figure dans `producers()`, sans quoi on entretiendrait
     *   un répondeur pour une attente que rien ne pose — une promesse que personne n'appelle.
     */
    public function policyFor(AwaitingKind $kind): ?NamedPolicy
    {
        return match ($kind) {
            AwaitingKind::Mulligan => $this->mulligan,
            AwaitingKind::Discretionary => $this->mainPhase,
            AwaitingKind::Pay => $this->payment,
            AwaitingKind::Reaction => $this->reaction,
            AwaitingKind::Showdown => $this->showdown,
            // 355.8 — depuis la task-16, l'attente a un producteur ET un répondeur, écrits dans le
            // même commit comme le contrat des deux moitiés l'exige.
            AwaitingKind::Target => $this->target,
            // 423.1.a — depuis la tranche 7b de la task-19 : une résolution qui se suspend sur une
            // défausse attend son contrôleur, et une machine doit savoir répondre — sans quoi la
            // Chain ne se viderait jamais.
            AwaitingKind::Choice => $this->choice,
            // 383.3.d — depuis la tranche 2b de la task-40 : plusieurs capacités d'un même siège
            // partent sur un même fait, et c'est le joueur qui dit dans quel ordre elles gagnent la
            // Chain. Sans répondeur, la file ne serait jamais placée et le tour ne repartirait pas.
            AwaitingKind::OrderTriggers => $this->orderTriggers,
            // `None` n'attend personne par définition.
            AwaitingKind::None => null,
        };
    }

    /**
     * Le lien au plan, dans la forme que `session_decisions.detail` porte.
     *
     * **Le critère n'y figure pas**, et c'est un arbitrage (⚖️ B, Raulnet 2026-08-15) :
     * `decided_by` porte déjà `keeps_for:{critère}`, donc le répéter ici donnerait deux vérités à
     * tenir d'accord pour aucune question de plus. Ce que ce champ ajoute est ce que `decided_by`
     * ne peut pas dire — **quel fichier**, et **quelle version de ce fichier**.
     *
     * @return array<string, mixed> vide quand aucun plan n'a décidé
     */
    public function planDetail(): array
    {
        if ($this->planSlug === null) {
            return [];
        }

        return ['plan' => ['slug' => $this->planSlug, 'version' => $this->planVersion]];
    }
}
