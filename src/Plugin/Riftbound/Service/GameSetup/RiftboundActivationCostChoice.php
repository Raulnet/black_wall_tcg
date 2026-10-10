<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\ActivationCostComponent;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **La question qu'un COÛT D'ACTIVATION pose** (417.3, 423) — quelles cartes le contrôleur peut
 * désigner pour payer sa capacité activée, dans quelle ZONE, et combien il en reste à désigner.
 *
 * Le TROISIÈME énumérateur du genre `choice` à décrire des cartes, après {@see
 * RiftboundDiscardChoice} (la main pendant une RÉSOLUTION, 423.1.a) et {@see
 * RiftboundPredictChoice} (le dessus du Main Deck, 437.1) — et le seul dont la zone ne soit pas
 * décidée par le `stage` :
 *
 * | | 423.1.a — la défausse | 437.1 — la prédiction | **417.3 / 423 — le coût** |
 * |---|---|---|---|
 * | la zone | la main (108.7) | le dessus du deck (108.2.a) | le **Trash** (108.2.d) **ou la main** |
 * | privée ? | oui | oui | **selon la composante** |
 * | quand | pendant une résolution (340.1) | idem | **avant** : l'item est Pending (329) |
 * | ce que la réponse fait | la carte part au Trash | elle part sous le deck | elle part sous le deck **ou au Trash** |
 *
 * <a id="la-composante"></a>
 * ## Ce qui décide de la zone est la COMPOSANTE IMPAYÉE, jamais le `stage`
 *
 * C'est le ⚖️ n°1 de la task-114 (option A, Raulnet 2026-09-14). Un coût d'activation peut demander
 * une **défausse** (423, la main) et un **recyclage** (417.6, le Trash) ; le `stage` ne porte qu'une
 * valeur ({@see SuspensionStage::ActivationCost}, schéma 1.44) et un dixième `case` n'aurait fait
 * que redire ce que le COÛT dit déjà. Ce qui reste à savoir se **DÉRIVE**, et il n'a fallu stocker
 * **aucun champ de plus** — donc **aucun schéma ne monte** :
 *
 * ```
 * remaining = questions encore dues  (SuspendedResolution, déjà porté depuis le schéma 1.15)
 * si remaining > recycle.amount  →  la DÉFAUSSE  (elle est demandée en premier)
 * sinon                          →  le RECYCLAGE
 * ```
 *
 * L'arrêt s'ouvre avec `discard.amount + recycle.amount` ({@see ActivationCosts::questionCount()}),
 * donc un coût à une seule composante dégénère exactement sur elle : `remaining > 0` avec un
 * recyclage `null` rend la défausse, et l'inverse rend le recyclage. **Une compilation reste une
 * fonction pure de (`cardId`, rang de capacité)** (`RiftboundDiscardChoice` `#recompile`), donc
 * recalculer le coût rend la même réponse à chaque question.
 *
 * <a id="lordre-des-composantes"></a>
 * ## La DÉFAUSSE est demandée en premier, et c'est une convention NOMMÉE
 *
 * **Zéro occupant au corpus** — aucune capacité n'écrit les deux —, donc l'ordre ne décide de rien
 * aujourd'hui et il est écrit plutôt que laissé au hasard d'une lecture. Ce qu'un texte réel
 * imposerait est son propre ordre (359.3.d par analogie), que `ActivationCosts` ne porte pas : ses
 * deux composantes sont des CHAMPS et non une liste ordonnée, donc l'ordre du texte n'est pas
 * enregistré. Le jour où une carte écrira les deux, c'est cette phrase qu'il faudra relire — et ce
 * qu'il faudrait est un rang sur chaque composante, pas un arrêt de plus.
 *
 * <a id="le-masquage-suit-la-zone"></a>
 * ## Le MASQUAGE suit la composante, donc il se demande ici
 *
 * Le Trash est de l'Information Publique (108.2.d) et son `detail` voyage aux deux sièges ; une
 * main ne l'est pas (108.7) et le sien est **ABSENT** pour l'autre siège, la forme de la 423.1.a
 * mot pour mot. {@see RiftboundSessionProjection} pose donc la question à `isPublic()` là où elle
 * lisait un prédicat du `stage` — un seul lecteur, comme partout ailleurs dans ce dossier.
 *
 * <a id="la-contrainte-se-recompile"></a>
 * ## La contrainte est RECOMPILÉE, et la zone est balayée par le lecteur des cibles
 *
 * Ce que le plateau porte est le seul morceau qu'aucun calcul ne retrouve — l'item qui attend, le
 * siège, et combien de désignations restent dues. La **population**, elle, se recompile.
 *
 * Le balayage passe par {@see RiftboundTargetView::legalFor()}, qui sait lire une zone hors Board
 * depuis la task-88 — le Trash et la main par le **même** chemin. **Ce n'est un ciblage ni dans un
 * cas ni dans l'autre** : la 417.6 écrit « *does not target the recycled cards* » et la 423.1.a
 * parle d'un joueur qui « *chooses which card(s) are discarded* », donc rien n'entre dans la table
 * de la 355.15. Ce qui est réemployé est le **balayage**, jamais la table — `#jamais-deux-listes`
 * posé sur une population plutôt que sur une liste.
 *
 * <a id="lordre-de-la-zone"></a>
 * **L'ordre servi est celui de la ZONE**, et il ne dit rien : ni la 417.6 ni la 423.1.a n'empilent
 * ce qu'elles font désigner. C'est ce qui les distingue de la prédiction, dont l'ordre EST la
 * question (la carte du dessus d'abord).
 */
final readonly class RiftboundActivationCostChoice
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundTargetView $targets,
        private RiftboundChoiceActions $actions,
    ) {
    }

    /**
     * **417.6 / 423.1.a** — ce que le siège attendu doit désigner, ou `null` quand rien n'attend.
     *
     * Trois façons de rendre `null`, et aucune n'est une erreur : aucun arrêt n'est ouvert, il l'est
     * mais toutes les désignations sont faites (c'est alors le moteur qui referme), ou l'arrêt
     * ouvert n'est pas celui-ci. La quatrième que l'on attendrait — « la zone est trop courte » —
     * n'existe pas : la 417.3 et la 403.3 l'ont écartée de l'offre avant que l'item soit déclaré
     * ({@see RiftboundActivations} `#completable`).
     *
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->paysAnActivationCost()) {
            return null;
        }

        $requirement = $this->requirementFor($board, $suspended);

        if ($requirement === null) {
            return null;
        }

        // 429.1.a (task-149) — la SOURCE est passée : un Kill qui désigne l'exclut de sa population
        // ({@see \App\Plugin\Riftbound\Game\Play\ActivationKill} `#pas-la-source`). Les deux autres
        // composantes n'excluent rien, donc la lire ne change rien pour elles.
        // 355.16 / 357.2 (task-191) — la population du coût peut exclure la cible d'un rang
        // (`RiftboundEffectCompiler` `#la-cible-et-le-cout`) : la table figée de l'item la lui donne.
        $candidates = $this->targets->legalFor(
            $board,
            $suspended->seatIndex,
            $requirement,
            $suspended->sourceInstanceId(),
            chosen: $board->chain()->oldestPending()?->firstDesignationByRank() ?? [],
        );

        $actions = $this->actions->forHand($suspended->stepIndex, $candidates);

        // 355.13 (task-156) — « *any number* » : s'arrêter est une réponse, l'entrée `keep` de la
        // 437.1.a réemployée telle quelle ({@see RiftboundChoiceActions} `#keep`). Offerte dès la
        // première question — zéro mort est permis — et jamais pour un coût à nombre fixe.
        if ($this->killsAnyNumber($board, $suspended)) {
            $actions[] = $this->actions->keepAction($suspended->stepIndex, '355.13');
        }

        return [
            'suspended' => $suspended,
            'actions' => $actions,
        ];
    }

    /**
     * **355.13 — la composante due est-elle un Kill « *any number* »** ? (task-156,
     * {@see \App\Plugin\Riftbound\Game\Play\ActivationKill} `#any-number`). C'est ce qui décide de
     * l'entrée `keep` et de l'inscription de chaque mort sur l'item.
     */
    /**
     * **356.4 — la mort de l'objet désigné doit-elle s'inscrire sur l'item ?** — pour un Kill « *any
     * number* » (`#tues-pour-payer`), et pour un coût de CARTE dont la remise lit le coût de l'objet tué
     * (task-185, `CardAdditionalCost` `#le-cout-de-lobjet-tue`).
     */
    public function recordsTheKill(Boardgame $board, SuspendedResolution $suspended): bool
    {
        if ($this->killsAnyNumber($board, $suspended)) {
            return true;
        }

        $item = $board->chain()->oldestPending();
        $source = $board->findCard($suspended->sourceInstanceId());

        return $item !== null && $source !== null && $item->sourceAbilityIndex === null
            && $this->costsOf($board, $suspended)?->componentDueAt($suspended->remaining) === ActivationCostComponent::Kill
            && $this->effects->cardAdditionalCostOf($source->cardId)?->reducesByKilledCost === true;
    }

    /**
     * **355.2.b / 822.3.a — la Location de l'objet tué doit-elle s'inscrire sur l'item ?** (task-185,
     * `CardAdditionalCost` `#vers-le-lieu-du-tue`).
     */
    public function notesTheKilledLocation(Boardgame $board, SuspendedResolution $suspended): bool
    {
        $item = $board->chain()->oldestPending();
        $source = $board->findCard($suspended->sourceInstanceId());

        return $item !== null && $source !== null && $item->sourceAbilityIndex === null
            && $this->costsOf($board, $suspended)?->componentDueAt($suspended->remaining) === ActivationCostComponent::Kill
            && $this->effects->cardAdditionalCostOf($source->cardId)?->permitsTheKilledLocation === true;
    }

    public function killsAnyNumber(Boardgame $board, SuspendedResolution $suspended): bool
    {
        $costs = $this->costsOf($board, $suspended);

        if ($costs === null) {
            return false;
        }

        $due = $costs->componentDueAt($suspended->remaining);

        // 355.13 (task-160) — le buff dépensé « *any number* » (`Kraken Hunter`) pose la même question,
        // avec la même entrée `keep` et la même inscription sur l'item.
        return ($due === ActivationCostComponent::Kill && $costs->kill?->anyNumber === true)
            || ($due === ActivationCostComponent::SpendBuff && $costs->spendBuff?->anyNumber === true);
    }

    /**
     * **355.13 — combien de questions un Kill « *any number* » pose en s'ouvrant** : une par candidate
     * du moment, `null` pour tout autre coût (le nombre est alors celui du coût,
     * `ActivationCosts::questionCount()`). Le MÊME lecteur que l'énumérateur.
     */
    public function openingQuestions(Boardgame $board, int $seatIndex, ActivationCosts $costs, ?string $sourceInstanceId): ?int
    {
        // 355.13 / 702.3 (task-160) — un buff par unité : autant de questions que d'unités buffées amies.
        if ($costs->spendBuff?->anyNumber === true) {
            return count($this->targets->legalFor($board, $seatIndex, $costs->spendBuff->requirement, $sourceInstanceId));
        }

        if ($costs->kill?->anyNumber !== true) {
            return null;
        }

        return count($this->targets->legalFor($board, $seatIndex, $costs->kill->requirement, $sourceInstanceId));
    }

    /**
     * **108.2.d / 108.7 — le `detail` de cette attente voyage-t-il aux DEUX sièges ?**
     *
     * `true` pour un recyclage (le Trash est public), `false` pour une défausse (une main ne l'est
     * pas) — et `false` aussi quand rien de tel n'attend, ce qui ne coûte rien : la projection ne
     * consulte ce prédicat que sous une attente `choice` dont un arrêt est ouvert, et le siège
     * attendu voit son propre `detail` par l'autre moitié de la condition
     * (`#le-masquage-suit-la-zone`).
     */
    public function isPublic(Boardgame $board): bool
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || !$suspended->stage->paysAnActivationCost()) {
            return false;
        }

        return $this->componentFor($board, $suspended)?->isPublicInformation() === true;
    }

    /**
     * **423 / 417.6 — la composante que la PROCHAINE réponse paie** (`#la-composante`), ou `null`.
     *
     * Le lecteur UNIQUE de la dérivation : l'énumérateur, le masquage et le répondeur descendent
     * tous de cet appel, donc l'écran ne peut pas voir des candidates que `POST /action` enverrait
     * dans l'autre zone. Ce qu'il fait par-dessus {@see ActivationCosts::componentDueAt()} est de
     * **retrouver le coût** — la dérivation elle-même est une fonction pure du coût et du
     * `remaining`, et elle vit là où le coût vit.
     */
    public function componentFor(Boardgame $board, SuspendedResolution $suspended): ?ActivationCostComponent
    {
        return $this->costsOf($board, $suspended)?->componentDueAt($suspended->remaining);
    }

    /**
     * La population que la composante courante fait désigner, ou `null` quand il n'y en a pas.
     */
    private function requirementFor(Boardgame $board, SuspendedResolution $suspended): ?TargetRequirement
    {
        $costs = $this->costsOf($board, $suspended);

        if ($costs === null) {
            return null;
        }

        $component = $costs->componentDueAt($suspended->remaining);

        return $component === null ? null : $costs->requirementOf($component);
    }

    /**
     * **404.1.a — le coût d'activation que l'item suspendu porte**, recompilé
     * (`#la-contrainte-se-recompile`).
     *
     * `null` dit « cet item n'a pas de coût », ce qui ne peut arriver que si le corpus a bougé sous
     * la partie — la même compilation a autorisé la déclaration quelques pas plus tôt. L'appelant
     * se tait alors plutôt que de lever : une attente sans candidate se lit à `awaiting`, et lever
     * ici tuerait une partie pour un artefact réécrit.
     */
    private function costsOf(Boardgame $board, SuspendedResolution $suspended): ?ActivationCosts
    {
        $item = $board->chain()->oldestPending();

        if ($item === null) {
            return null;
        }

        $source = $board->findCard($suspended->sourceInstanceId());

        if ($source === null) {
            return null;
        }

        // <a id="une-carte-aussi"></a>
        // 356.2 / 357.2 — un item de CARTE porte le coût additionnel que la carte écrit (task-143),
        // là où un item de capacité porte celui de son texte (404.1.a). Les deux posent la MÊME
        // question au même moment, donc le même arrêt les sert — ce qui change est où le coût se
        // lit ({@see \App\Plugin\Riftbound\Game\Play\CardAdditionalCost}).
        if ($item->sourceAbilityIndex === null) {
            // 204.2 / 357.2 (task-219) — la remise DÉCLARÉE fait désigner ce que sa source demande
            // (`AdditionalCostShape` `#une-remise-qui-se-paie`).
            if ($item->choice(AdditionalCost::Discount->value) === true) {
                foreach ($item->provenances as $provenance) {
                    $offering = $provenance->sourceInstanceId === null ? null : $board->findCard($provenance->sourceInstanceId);

                    if ($offering !== null) {
                        return $this->effects->offeredDiscountCostsOf($offering->cardId);
                    }
                }
            }

            $cost = $this->effects->cardAdditionalCostOf($source->cardId);

            if ($cost === null) {
                return null;
            }

            // 356.2.b.1 — un OPTIONNEL n'est dû que si l'étape 2 l'a déclaré (355.15) ; un
            // obligatoire (356.2.a.1) l'est toujours.
            $applies = !$cost->optional || $item->choice(AdditionalCost::Card->value) === true;

            return $applies ? $cost->costs : null;
        }

        foreach ($this->effects->addressedActivations($item->borrowedCardId ?? $source->cardId, $source->instanceId) as $activation) {
            if ($activation->abilityIndex === $item->sourceAbilityIndex) {
                // 818.1.c.3 (task-219) — la forme que l'item a déclarée (`RiftboundActivation` `#la-forme-retenue`).
                return $activation->forItem($item)->costs;
            }
        }

        return null;
    }
}
