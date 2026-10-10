<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **Activer une capacité, côté session** — le pendant exact de {@see RiftboundPlayCardAction} pour
 * la seconde porte du Process of Play (400).
 *
 * <a id="meme-processus"></a>
 * ## Ce qu'elle NE fait pas, et c'est tout l'intérêt du ⚖️ n°1
 *
 * Elle ne finalise pas, ne paie pas, n'ouvre aucune fenêtre et ne résout rien. Une fois l'item posé
 * par `PlayCard::activate()`, **tout le reste est le chemin d'une carte** :
 *
 * | Ce qui suit | Qui le fait | Règle |
 * |---|---|---|
 * | attendre le paiement | `RiftboundSeatOffer::of()` rend l'item en `pending` | 337.1, 405 |
 * | payer, ou reprendre | `RiftboundPaymentAction` (`add:*`, `unplay:`) | 405.1, 405.2 |
 * | finaliser puis ouvrir la fenêtre | `PlayCard::complete()` → `ChainProcess::finalize()` | 407.1-406.4 |
 * | résoudre | `RiftboundPlayCardAction::resolve()`, qui lit `sourceAbilityIndex` | 407.5 |
 *
 * Aucune de ces quatre lignes n'a demandé une branche : elles lisaient déjà l'item et non la carte.
 * C'est la mesure de ce que l'option A achète — un `ActivateAbility` parallèle aurait dû les
 * réécrire toutes les quatre, et la 407.4 est précisément celle qui aurait divergé.
 *
 * <a id="un-ou-deux-pas"></a>
 * ## Un pas, ou deux — le même critère que `play:`
 *
 * Le pool couvre le coût (404.1.a) → l'activation s'achève dans le pas qui la déclare, et l'item
 * reste sur la Chain le temps de la fenêtre. Il ne le couvre pas → l'item reste **Pending**, l'état
 * est Closed (402.1) et la partie attend `pay`. C'est `RiftboundPlayableCard` `#pool-couvre` mot
 * pour mot, et surtout pas « une seule façon de payer » — un rang de paiement sous un autre nom.
 */
final readonly class RiftboundActivateAction
{
    public function __construct(
        private PlayCard $playCard,
        private RiftboundTargetChoice $targets,
        // 377.2.b — ce que l'item Pending PAIE, pour que les poches fléchées du Rune Pool comptent
        // ou non ({@see \App\Plugin\Riftbound\Game\Play\Payable} `#ce-quon-paie`). Le MÊME
        // lecteur que l'offre et que le reste-à-payer, jamais une seconde dérivation.
        private RiftboundPlayableCards $playables,
    ) {
    }

    /**
     * **L'activation que cet identifiant désigne**, ou `null` quand il n'en désigne aucune.
     *
     * <a id="une-seule-porte"></a>
     * ## Un seul dispatcheur pour les trois fenêtres
     *
     * La Main Phase (411.1), l'étape Execute (338.1.a) et le Showdown (347.1) offrent toutes les
     * trois « *Play a Card **or Activated Ability*** », et les trois doivent traduire le même
     * `activate:{instance}:{rang}` en le même appel. Le parseur vit donc **à côté de l'exécuteur**
     * plutôt que recopié chez chaque appelant : c'est la stance de `#jamais-deux-listes` appliquée à
     * une traduction — trois découpages du même identifiant finiraient par diverger sur le rang.
     *
     * Rend `null` quand l'identifiant n'est pas une activation — l'appelant enchaîne alors sur son
     * `play:`.
     *
     * @param list<RiftboundActivation> $activations 377/381 — l'offre déjà construite, jamais recalculée
     *
     * @throws TurnRuleViolationException
     */
    public function fromActionId(
        Boardgame $board,
        int $seatIndex,
        string $actionId,
        array $activations,
    ): ?TurnTaskOutcome {
        $activate = RiftboundTurnActions::parseActivate($actionId);

        if ($activate === null) {
            return null;
        }

        return $this->activate(
            $board,
            $seatIndex,
            $activate['instanceId'],
            $activate['abilityIndex'],
            $activations,
            $activate['borrowedCardId'],
            $activate['form'],
        );
    }

    /**
     * @param list<RiftboundActivation> $activations 377/381 — l'offre déjà construite, jamais recalculée
     *
     * @throws TurnRuleViolationException
     */
    public function activate(
        Boardgame $board,
        int $seatIndex,
        string $instanceId,
        int $abilityIndex,
        array $activations,
        // 479.3 (task-149) — la carte du TEXTE quand la source l'emprunte (`RiftboundTurnActions`
        // `#emprunte`), `null` pour une capacité de la source.
        ?string $borrowedCardId = null,
        // 818.1.c.3 (task-219) — la forme du coût que l'identifiant déclare (`RiftboundActivation` `#la-forme-retenue`).
        ?int $form = null,
    ): TurnTaskOutcome {
        $activation = $this->among($activations, $instanceId, $abilityIndex, $borrowedCardId, $form);

        // 403.3 — AVANT de poser l'item, et c'est ce qui distingue ce refus du précédent : `among()`
        // dit que l'offre ne portait pas ce geste, celui-ci dit que la RÈGLE ne l'autorise pas.
        // L'offre l'a déjà écarté (`RiftboundActivations` `#ciblable`), donc il n'est atteignable
        // qu'en contournant la liste — la stance d'`assertSatisfiable()` pour une carte, mot pour
        // mot (`RiftboundTargetChoice` `#la-402-3-a-un-producteur`).
        $this->targets->assertSatisfiableAbility(
            $board,
            $seatIndex,
            $activation->cardId,
            $abilityIndex,
            $instanceId,
        );

        // 402.1 — l'item est posé, rien ne bouge, l'état se ferme.
        //
        // La permission vient de la CAPACITÉ et jamais de la fenêtre appelante (`RiftboundActivation`
        // `#reaction-porte-action`), et c'est ce qui garde un seul appelant pour les trois : le
        // moment est vérifié contre ce que la capacité porte (806.2, 813.2), donc une même
        // activation traverse la Main Phase, la 338.1.a et la 347.1 par la même ligne.
        // 377.2.b — la condition d'usage voyage avec la capacité et se revérifie ici, exactement
        // comme la permission : l'offre l'a déjà écartée (`RiftboundActivations` `#restriction`),
        // donc ce refus n'est atteignable qu'en contournant la liste — et il doit alors citer la
        // règle qui refuse vraiment (`PlayCard` `#un-seul-predicat`).
        $item = $this->playCard->activate(
            $board,
            $seatIndex,
            $instanceId,
            $abilityIndex,
            $activation->permission(),
            $activation->restriction,
            $activation->borrowed ? $activation->cardId : null,
            $activation->copies,
            $activation->empowerBound,
            $activation->section,
            // 206.1 (task-205) — `RiftboundActivation` `#le-cout-de-base`.
            $activation->baseEnergy(),
            // 818.1.c.3 (task-219) — `ChainItem` `#la-forme-du-cout`.
            $activation->form,
        );

        // 403.2 — les choix de l'étape 2, et la 355.10.d.2 pour celles qui n'ont qu'une candidate :
        // une cible unique n'est pas une décision, donc aucun pas n'est inséré. Le même appel que
        // pour une carte, sur le même item.
        $this->targets->resolveObviousChoices($board, $item);

        if ($this->targets->outstanding($board) !== null) {
            return $this->outcome($board, $seatIndex, $activation, paid: false, rule: '377');
        }

        // <a id="le-recyclage-sarrete"></a>
        // **417.3 / 423 — un coût à DÉSIGNATIONS demande, et il demande AVANT le pool.**
        //
        // Deux composantes y entrent depuis la task-114 — le recyclage (417.6, le Trash) et la
        // DÉFAUSSE (423, la main) —, et elles partagent l'arrêt : ce qui décide de la zone est la
        // composante impayée du coût et jamais le `stage` ({@see RiftboundActivationCostChoice}
        // `#la-composante`). Ce site ne branche donc sur aucune des deux, il demande seulement si
        // le coût pose une question (`ActivationCosts::questionCount()`).
        //
        // L'ordre est celui de la 357.2 lue à l'endroit : le coût non standard est sommé à l'étape
        // 3 et payé « *in any order* », mais celui-ci pose une **question** — « *X cards of the
        // instructed player's choice* » —, donc il faut y répondre avant qu'un pas puisse payer
        // quoi que ce soit. Le pool, lui, ne pose aucune question tant qu'il couvre.
        //
        // **Il vient APRÈS le ciblage** et pour la même raison qu'un coût de base vient après :
        // rien ne pose deux arrêts à la fois ({@see \App\Plugin\Riftbound\Game\Play\SuspendedResolution}
        // `#minimal`), et la 355.8 se règle à l'étape 2 quand la 357.2 se paie à l'étape 4.
        //
        // Ce qui referme la question n'est PAS ce chemin : c'est un pas du moteur
        // ({@see RiftboundPaymentAction::completeActivationCost()}), parce que payer un coût déjà
        // désigné n'est plus la décision de personne.
        if ($activation->costs->questionCount() > 0) {
            $this->playCard->openActivationCost($board, $item, $activation->costs);

            return $this->outcome($board, $seatIndex, $activation, paid: false, rule: '417.3');
        }

        if (!$activation->coveredByPool()) {
            return $this->outcome($board, $seatIndex, $activation, paid: false, rule: '377');
        }

        // 405.1 → 407 — payer achève la déclaration : l'item est finalisé et devient un Finalized
        // Chain Item (407.2), puis la 407.4 ouvre la fenêtre — SAUF pour un `[Add]` généralisé
        // (task-51), qui résout dès sa finalisation comme une Unit ou un Gear (`#immediate`).
        $this->playCard->complete(
            $board,
            $seatIndex,
            $activation->cost(),
            nonStandardCosts: $activation->nonStandardCosts(),
            // 730.2 — l'XP se dépense ici, au même moment que les trois autres coûts de la 357.2.
            xpCost: $activation->xpCost(),
            immediateAbilityEffect: $this->immediateEffectOf($activation),
            // 377.2.b — ce paiement ACTIVE une capacité (400) de cette source : une poche
            // « *only to play spells* » ne l'admet pas ({@see Payable} `#ce-quon-paie`).
            payable: $this->playables->pendingPayable($board, $seatIndex),
        );

        return $this->outcome($board, $seatIndex, $activation, paid: true, rule: '407.2');
    }

    /**
     * **405.1 → 407 — le pool couvre enfin, l'activation s'achève.**
     *
     * Le pendant exact de `RiftboundPlayCardAction::pay()`, appelé par le même endroit et au même
     * moment : `RiftboundPaymentAction::tap()` relit le plateau après chaque rune tapée et achève
     * ce qui est couvert. La seule différence est **d'où vient le coût** — le texte de la capacité
     * (404.1.a) et non les colonnes du corpus (`RiftboundActivation` `#le-cout-est-lu-du-texte`).
     */
    public function pay(Boardgame $board, int $seatIndex, RiftboundActivation $activation): TurnTaskOutcome
    {
        $this->playCard->complete(
            $board,
            $seatIndex,
            $activation->cost(),
            nonStandardCosts: $activation->nonStandardCosts(),
            // 730.2 — l'XP se dépense ici, au même moment que les trois autres coûts de la 357.2.
            xpCost: $activation->xpCost(),
            immediateAbilityEffect: $this->immediateEffectOf($activation),
            // 377.2.b — ce paiement ACTIVE une capacité (400) de cette source : une poche
            // « *only to play spells* » ne l'admet pas ({@see Payable} `#ce-quon-paie`).
            payable: $this->playables->pendingPayable($board, $seatIndex),
        );

        return $this->outcome($board, $seatIndex, $activation, paid: true, rule: '407.2');
    }

    /**
     * <a id="immediate"></a>
     * **337.2 / 430.2 (task-51) — cette activation Add-t-elle SEULEMENT des ressources ?**
     *
     * Le seul endroit qui lit le corpus sur ce chemin (`RiftboundActivation::$effect`, déjà
     * compilé par `RiftboundEffectCompiler::activations()`), pour que `PlayCard::complete()`
     * reste une fonction pure d'un plateau (§7.3). `null` couvre les deux cas où la fenêtre
     * ordinaire s'applique : aucun effet compilé, ou un effet qui fait autre chose qu'Add
     * (`CompiledEffect` `#only-adds-resources`).
     */
    private function immediateEffectOf(RiftboundActivation $activation): ?CompiledEffect
    {
        $effect = $activation->effect;

        return $effect !== null && $effect->onlyAddsResources() ? $effect : null;
    }

    /**
     * L'activation offerte que cet identifiant désigne — **appartenance, jamais revalidation**.
     *
     * Même stance que `RiftboundTurnActions::assertLegal()` : la légalité a été établie en
     * construisant la liste. Ce refus n'est atteignable qu'en contournant l'offre, et il rend le
     * code fermé que l'écran imprime.
     *
     * @param list<RiftboundActivation> $activations
     *
     * @throws TurnRuleViolationException
     */
    private function among(
        array $activations,
        string $instanceId,
        int $abilityIndex,
        ?string $borrowedCardId = null,
        ?int $form = null,
    ): RiftboundActivation {
        foreach ($activations as $activation) {
            if ($activation->instanceId === $instanceId
                && $activation->abilityIndex === $abilityIndex
                // 818.1.c.3 (task-219) — une forme ne répond qu'à SON identifiant (`#la-forme-retenue`).
                && $activation->form === $form
                // 479.3 — une capacité empruntée ne répond qu'à SON identifiant, et une capacité de
                // la source qu'au sien : deux rangs égaux sur deux cartes sont deux capacités.
                && ($activation->borrowed ? $activation->cardId : null) === $borrowedCardId
            ) {
                return $activation;
            }
        }

        throw new TurnRuleViolationException(
            sprintf('Rule 377: "%s" has no activatable ability #%d right now.', $instanceId, $abilityIndex),
            '377',
            RefusalCode::ActionNotOffered,
        );
    }

    /**
     * **357.2 — ce que cette activation a payé HORS du Rune Pool**, en identifiants fermés.
     *
     * Les trois coûts de soi rendent leur `case` (`exhaust`, `kill`, `spend_buff`) ; l'XP rend
     * `xp:{n}` — un **montant** y voyage, ce qu'aucun des trois autres ne porte, parce qu'on
     * n'épuise pas une source « deux fois » (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`).
     * Jamais une phrase, et c'est la règle de `.agent/routing.md` : le client IMPRIME
     * l'identifiant.
     *
     * @return list<string>
     */
    private static function paidWith(RiftboundActivation $activation): array
    {
        $paid = array_map(
            static fn (ActivationCost $cost): string => $cost->value,
            $activation->nonStandardCosts(),
        );

        return $activation->xpCost() > 0 ? [...$paid, 'xp:' . $activation->xpCost()] : $paid;
    }

    private function outcome(
        Boardgame $board,
        int $seatIndex,
        RiftboundActivation $activation,
        bool $paid,
        string $rule,
    ): TurnTaskOutcome {
        $player = $board->player($seatIndex);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::activateActionId(
                $activation->instanceId,
                $activation->abilityIndex,
                $activation->borrowed ? $activation->cardId : null,
                $activation->form,
            ),
            rule: $rule,
            seatIndex: $seatIndex,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'cardId' => $activation->cardId,
                'instanceId' => $activation->instanceId,
                // **Ce que `play:` n'a pas** : laquelle des capacités de la source, sans quoi deux
                // lignes de journal de `Renata Glasc` seraient indiscernables (`#activate`).
                'abilityIndex' => $activation->abilityIndex,
                'cost' => ['energy' => $activation->cost()->energy, 'power' => $activation->cost()->power],
                // 357.2 — ce que la source a payé AVEC ELLE-MÊME. La clef est **absente** quand il
                // n'y en a aucun : une liste vide se lirait « on a regardé et il n'y avait rien »,
                // alors que la question ne se pose pas pour une capacité à coût de ressources seul.
                ...(self::paidWith($activation) === [] ? [] : ['paidWith' => self::paidWith($activation)]),
                // **Ce que `play:` a et qui n'a PAS de sens ici** : ni `location` (402.1 ne pose
                // aucune carte, donc la 355.2 n'a pas de sujet) ni `origin` (la source n'a quitté
                // aucune zone, 377.3.a.1). Les écrire à `null` prétendrait que la question se pose.
                'paid' => $paid,
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
            ],
        );
    }
}
