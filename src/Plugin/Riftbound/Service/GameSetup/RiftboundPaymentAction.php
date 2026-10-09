<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **Répondre à la 445** — ce qu'un siège fait quand une carte qu'il joue attend son coût.
 *
 * <a id="deux-reponses"></a>
 * ## Deux réponses — une pour finir, une pour renoncer
 *
 * | Ce que le siège poste | Ce qui se passe | Règle |
 * |---|---|---|
 * | `add:exhaust:{rune}`, `add:recycle:{rune}` (et leurs annulations) | la capacité `[Add]` résout hors Chain, le Rune Pool grossit, et **le play s'achève dans le même pas** dès que le pool couvre | 445.2.c, 357.1.a, 164.2 |
 * | `unplay:{instance}` | le siège **renonce à payer** : la carte quitte la Chain et revient à sa zone d'origine, et les runes au produit intact reviennent avec elle | 445.2.a → 358.5 |
 *
 * **Ces deux-là ne sont pas les deux d'avant.** La première ligne du tableau était accompagnée de
 * `pay:{n}`, un rang qui appliquait une combinaison de runes que le serveur avait énumérée ; il est
 * parti avec `RiftboundPaymentActions` (5.1.3), parce qu'un rang est un choix pré-fait — le ⚖️ de
 * 5.1 dit « *rien n'est énuméré, rien n'est choisi pour lui* ». Reste le chemin que Raulnet a
 * tranché le 2026-08-17 : **le joueur tape ses runes**, et s'il a posé trop tôt, il tape encore.
 * C'est exactement la séquence qu'un siège CPU emprunte depuis la sous-tranche 5.1.1
 * (`RiftboundDiscretionaryAction` `#tape-puis-pose`), à ceci près qu'une machine tape **avant** de
 * poser et qu'un humain peut poser d'abord.
 *
 * La seconde ligne est arrivée en 5.1.5 et n'est pas une façon de payer : c'est la **sortie** que la
 * 445.2 réservait en disant « *may* ». Une machine ne l'emprunte jamais — elle tape avant de poser,
 * donc rien ne l'amène devant une carte qu'elle ne veut plus.
 *
 * <a id="achevement"></a>
 * ## L'achèvement est automatique, et ce n'est pas une seconde décision
 *
 * La 445.2 dit « *may* », donc ne pas payer est un droit — mais ce droit a **sa propre porte** : la
 * 445.2.a fait de « choisir de ne pas payer » une **reprise** du jeu de la carte (« *will cause the
 * act of playing the card … to be undone* », 358), écrite en sous-tranche 5.1.5 et servie par
 * `withdraw()` ci-dessous. Le joueur a déclaré en posant sa carte ; payer est l'achèvement de ce
 * qu'il a déclaré, pas un second choix. Demander une confirmation serait le clic de trop que la tranche 4 avait précisément
 * supprimé (« pas de modale, la carte se joue en la posant »).
 *
 * <a id="pool-seul"></a>
 * **Le critère est « le pool couvre », jamais « il ne reste qu'une façon ».** Après un tap, la
 * carte s'achève seulement si `PaymentSolver` rend **une option sans aucune source** — ce qui est
 * exactement ce que « le Rune Pool suffit » produit (`PaymentSolver` `#pool-dabord` déduit le pool
 * avant d'énumérer, donc un coût couvert rend le plan vide). Le critère plus large — « une seule
 * option, quelle qu'elle soit » — dépenserait une rune que le joueur n'a pas cliquée, ce que la
 * séquence décidée refuse : c'est LUI qui tape.
 *
 * **Et c'est désormais le critère des DEUX portes** : la sous-tranche 5.1.3 l'a appliqué au
 * `play:` lui-même (`RiftboundPlayCardAction` `#pool-et-pas-le-nombre`), qui achevait une carte
 * dès qu'une seule façon de payer existait — le même rang sous un autre nom.
 *
 * **Et ça converge toujours** : les sources de l'option restante sont toutes des `add:` de la même
 * offre, donc taper les unes après les autres finit par couvrir le coût. Un joueur ne peut pas
 * s'enfermer en tapant.
 *
 * <a id="base-relue"></a>
 * **La Base est RELUE après le tap, jamais réutilisée.** Épuiser une rune la retire des sources
 * disponibles et met son Energy dans le pool ; réinterroger `PaymentSolver` avec la Base d'avant
 * lui ferait compter la même rune deux fois — une fois en pool, une fois comme source — et il
 * rendrait alors plusieurs options là où il n'en reste qu'une. La carte ne s'achèverait jamais.
 */
final readonly class RiftboundPaymentAction
{
    public function __construct(
        private RiftboundAddAbilityAction $addAbility,
        private RiftboundPlayCardAction $playCard,
        private RiftboundPlayableCards $playables,
        private RiftboundOptionalBaseCost $optionalCosts,
        private RiftboundBaseView $baseView,
        private RiftboundActivations $activations,
        private RiftboundActivateAction $activateAction,
    ) {
    }

    /**
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function perform(Boardgame $board, int $seat, string $actionId, array $base): TurnTaskOutcome
    {
        // 445.2.a — la seconde réponse, et elle se lit en premier : `unplay:` et `add:` sont deux
        // préfixes disjoints, donc l'ordre n'arbitre rien, mais la reprise **sort** du processus
        // là où le tap le poursuit.
        $withdrawn = RiftboundTurnActions::parseUnplay($actionId);
        if ($withdrawn !== null) {
            return $this->withdraw($board, $seat, $withdrawn);
        }

        // <a id="troisieme-et-quatrieme"></a>
        // **383.3.a — les deux réponses au « *you may* » d'une capacité déclenchée** (task-52).
        // Elles sortent du processus comme la reprise, et pour la raison inverse : celle-là défait
        // un acte de jeu, celles-ci **décident** si la capacité en aura un. Le préfixe est disjoint
        // des deux autres, donc l'ordre de lecture n'arbitre rien ici non plus.
        $baseCost = RiftboundTurnActions::parseBaseCost($actionId);
        if ($baseCost !== null) {
            return $this->decideOptionalCost($board, $seat, $baseCost['verb']);
        }

        $add = RiftboundTurnActions::parse($actionId)
            // L'appartenance a été contrôlée en amont par `RiftboundSeatOffer::assertLegalPayment()`,
            // et cette offre ne porte que des `add:` et la reprise (`#deux-reponses`) : un
            // identifiant d'une autre forme est du code moteur qui a perdu le fil, pas un joueur qui
            // a mal cliqué.
            ?? throw new \LogicException(sprintf(
                'Rule 444.2.c: "%s" is not one of the Add abilities this payment offers.',
                $actionId,
            ));

        return $this->tap($board, $seat, $add['verb'], $add['instanceId'], $base);
    }

    /**
     * <a id="oui-ou-non"></a>
     * **383.3.a / 383.3.a.2 — le contrôleur dit s'il paie, et la capacité vit ou n'a pas déclenché.**
     *
     * <a id="le-cout-est-relu"></a>
     * ## Le coût est RELU du corpus et jamais du geste
     *
     * L'identifiant ne porte qu'un verbe et une instance ({@see RiftboundTurnActions}
     * `#ni-play-ni-unplay`) : ce qu'il en coûte se recompile ({@see RiftboundOptionalBaseCost}
     * `#recompile`), exactement comme le Total Cost d'une carte ne voyage pas dans `play:`. Un
     * montant dans l'identifiant obligerait le navigateur à connaître le coût, donc à en tenir une
     * seconde définition — ce que `#deux-formes` refuse déjà pour la pose.
     *
     * **Ce service est le SEUL des trois lecteurs à écrire**, et c'est ce qui rend le doublon
     * inoffensif : `pendingOn()` répond de la même question à l'offre et à la projection, donc un
     * geste offert est un geste que ce pas peut exécuter. Ce que le moteur revérifie derrière est
     * autre chose — que le pool porte encore ce que l'offre a promis (`PlayCard` `#oui`).
     *
     * @param 'pay'|'decline' $verb
     *
     * @throws TurnRuleViolationException
     */
    private function decideOptionalCost(Boardgame $board, int $seat, string $verb): TurnTaskOutcome
    {
        $pending = $this->optionalCosts->pendingOn($board, $seat)
            // L'appartenance a été contrôlée en amont par `RiftboundSeatOffer::assertLegalPayment()`,
            // et cette offre ne porte ces deux gestes que si la question est ouverte : y arriver
            // sans elle est du code moteur qui a perdu le fil.
            ?? throw new \LogicException(sprintf(
                'Rule 383.3.a: seat %d has no optional cost to decide.',
                $seat,
            ));

        $item = $pending->item;

        if ($verb === 'decline') {
            $this->playCard->declineOptionalBaseCost($board, $seat);

            return new TurnTaskOutcome(
                actionId: RiftboundTurnActions::declineBaseCostActionId($item->sourceInstanceId()),
                // La règle du GESTE : la 383.3.a.2 dit ce que devient la capacité déclinée.
                rule: '383.3.a.2',
                seatIndex: $seat,
                phase: $board->currentPhase(),
                step: $board->currentStep(),
                detail: [
                    'instanceId' => $item->instanceId,
                    'abilityIndex' => $item->sourceAbilityIndex,
                    // 383.3.a.2 — « *considered to have not triggered* » : le pas dit que la
                    // capacité a QUITTÉ la Chain, ce qu'aucune lecture d'après ne retrouverait.
                    'withdrawn' => true,
                ],
            );
        }

        $this->playCard->payOptionalBaseCost($board, $seat, $pending->cost);
        $player = $board->player($seat);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::payBaseCostActionId($item->sourceInstanceId()),
            rule: '383.3.a',
            seatIndex: $seat,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'instanceId' => $item->instanceId,
                'abilityIndex' => $item->sourceAbilityIndex,
                // 166.3 — Energy et Power n'ont aucun marqueur physique : les écrire est la seule
                // façon de relire une partie et de savoir ce que ce paiement a coûté.
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
            ],
        );
    }

    /**
     * **445.2.a → 358.5** — la carte revient d'où elle vient, et les runes dont le produit est
     * encore intact reviennent avec elle.
     *
     * <a id="deux-temps"></a>
     * ## Deux temps, et le second est ici plutôt que dans `Game/`
     *
     * `PlayCard::withdraw()` défait la pose ; annuler un tap demande de savoir **ce que la carte
     * avait ajouté** — l'`AddAbility` d'une rune, le domaine d'un recyclage —, ce qui vient du
     * corpus par `RiftboundBaseView` et n'existe pas sous `Game/` (`AddAbilities` : « *the Domain …
     * is therefore an ARGUMENT* »).
     *
     * <a id="runes"></a>
     * ## Ce qui revient : « le produit est ENCORE dans le pool », jamais « ça a été tapé pour elle »
     *
     * ⚖️ tranché (Raulnet, 2026-08-19) — **option A**. Rien n'est daté sur l'item, le schéma reste
     * 1.14, et la garde est la **ressource** : une rune revient si le Rune Pool porte encore ce
     * qu'elle avait ajouté. Ce que ça coûte est dit et accepté — une rune tapée *avant* la pose pour
     * rien revient aussi (son produit est là), une rune tapée *pour* cette carte dont l'Energy a
     * servi entre-temps ne revient pas. L'option B (dater les taps) reste nommée pour le jour où une
     * mesure montrerait que A trompe un joueur.
     *
     * **La garde est posée AVANT chaque annulation, jamais en attrapant `AddedResourcesSpent`** : un
     * `try` qui avale un refus de règle est ce que ce dépôt refuse partout. Deux runes épuisées pour
     * 1 Energy restante : la **première** dans l'ordre de la Base revient, l'autre reste épuisée —
     * déterministe et arbitraire, et dit plutôt que subi.
     *
     * <a id="deux-passes"></a>
     * **Deux passes et une relecture entre les deux** (`#base-relue`, le piège de 5.1.2). Les
     * flottantes d'abord (164.2.b), les épuisées ensuite (164.2.a) : une rune recyclée **alors
     * qu'elle était déjà épuisée** revient sur la Base épuisée (`AddAbilities` `#exhausted`), donc
     * elle n'entre dans `adds` qu'après la première passe. L'ordre inverse lui aurait rendu son
     * Power sans jamais lui rendre son Energy.
     *
     * @throws TurnRuleViolationException
     */
    private function withdraw(Boardgame $board, int $seat, string $instanceId): TurnTaskOutcome
    {
        $undone = $this->playCard->withdraw($board, $seat, $instanceId);

        $takenBack = $this->takeBackFloating($board, $seat);
        $readied = $this->readyBackExhausted($board, $seat);

        $player = $board->player($seat);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::unplayActionId($instanceId),
            rule: '444.2.a',
            seatIndex: $seat,
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: [
                'cardId' => $undone->card->cardId,
                'instanceId' => $instanceId,
                // 420.1.a — **où** elle est revenue, ce qu'aucune autre lecture ne dirait après coup.
                'origin' => $undone->origin->value,
                'returned' => ['readied' => $readied, 'takenBack' => $takenBack],
                // 358.5 — ce qui est parti AVEC elle (`PlayCard` `#au-dessus`), pour que le pas
                // raconte tout ce qu'il a défait plutôt que la moitié qu'on avait demandée.
                'undone' => array_map(static fn (ChainItem $item): array => [
                    'instanceId' => $item->instanceId,
                    'abilityIndex' => $item->sourceAbilityIndex,
                ], $undone->undone),
                // 166.3 — Energy et Power n'ont aucun marqueur physique : l'écrire est la seule
                // façon de relire une partie et de savoir ce qui était payable après la reprise.
                'energy' => $player->energy(),
                'power' => $player->powerPool(),
            ],
        );
    }

    /**
     * 164.2.b annulée — les runes **flottantes** dont le Power est encore au pool. Voir `#runes`.
     *
     * @return list<string> les instances reprises, dans l'ordre de la vue
     *
     * @throws TurnRuleViolationException
     */
    private function takeBackFloating(Boardgame $board, int $seat): array
    {
        $base = $this->baseView->of($board, $seat);
        $taken = [];

        foreach ($base['floating'] as $rune) {
            $domain = $this->baseView->domainOf($rune);
            // Un domaine que le corpus ne connaît pas ne peut pas être repris : `takeBack()`
            // refuserait, et deviner en inventerait un (`RiftboundAddAbilityAction::domain()`).
            if ($domain === null || !$this->poolHolds($board, $seat, AddAbility::recycledRunePower($domain))) {
                continue;
            }

            $instanceId = (string) $rune['instanceId'];
            $this->addAbility->perform($board, $seat, 'takeback', $instanceId, $base);
            $taken[] = $instanceId;
        }

        return $taken;
    }

    /**
     * 164.2.a / 430.2 annulées — les cartes **épuisées** dont ce qu'elles ont ajouté est encore au
     * pool. Voir `#runes` et `#deux-passes`.
     *
     * @return list<string> les instances rendues prêtes, dans l'ordre de la Base
     *
     * @throws TurnRuleViolationException
     */
    private function readyBackExhausted(Boardgame $board, int $seat): array
    {
        // `#base-relue` — la passe précédente a remis des runes sur la Base, donc la vue d'avant
        // ne les porterait pas.
        $base = $this->baseView->of($board, $seat);
        $readied = [];

        foreach ($base['adds'] as $card) {
            $adds = is_array($card['adds'] ?? null) ? $card['adds'] : null;

            if ($card['exhausted'] !== true || $adds === null) {
                continue;
            }

            $ability = new AddAbility($adds['resource'], $adds['domain'], $adds['amount']);
            if (!$this->poolHolds($board, $seat, $ability)) {
                continue;
            }

            $instanceId = (string) $card['instanceId'];
            $this->addAbility->perform($board, $seat, 'ready', $instanceId, $base);
            $readied[] = $instanceId;
        }

        return $readied;
    }

    /**
     * La garde de `#runes` — le Rune Pool porte-t-il encore ce que cette capacité a ajouté ?
     *
     * Elle pose **avant** la question qu'`AddAbilities` reposerait **pendant**, et c'est ce qui
     * évite d'attraper un refus de règle pour en faire une boucle de contrôle.
     *
     * **Elle la pose désormais par la MÊME fonction** (task-33, 2026-08-26) : ce corps recopiait
     * la lecture du pool d'`AddAbilities::takeBackResources()`, donc deux comparaisons devaient
     * rendre le même verdict à l'octet près pour que « poser avant » veuille dire quelque chose.
     * `AddAbility::stillInPool()` `#encore-la` est la seule, et l'offre la lit aussi
     * (`RiftboundSeatOffer` `#annulation-offerte`).
     */
    private function poolHolds(Boardgame $board, int $seat, AddAbility $adds): bool
    {
        return $adds->stillInPool($board->player($seat));
    }

    /**
     * <a id="le-cout-designe-est-paye"></a>
     * **417.3 / 405 — le coût de recyclage a été désigné en entier ; l'activation continue.**
     *
     * C'est un **pas du moteur** et jamais une décision (`.agent/moteur.md`, le critère de l'ADR
     * 0008) : le contrôleur a répondu à toutes les questions que la 417.6 lui posait, donc ce qui
     * reste — refermer l'arrêt, puis finaliser si le pool couvre — ne demande plus rien à personne.
     * L'écrire dans le répondeur aurait fait qu'un seul `POST /action` exécute la suite d'un texte
     * de carte, ce que `RiftboundAdvanceSession` doit rythmer (`PlayCard` `#reprendre`, même
     * stance).
     *
     * **Il est ici et pas dans `RiftboundActivateAction`** parce que c'est le geste de
     * {@see self::tap()} à la lettre : relire la base, redemander l'activation Pending, et achever
     * ce que le pool couvre. Deux sites auraient divergé sur exactement cette question.
     *
     * **Deux issues, et la seconde n'est pas un échec** : le pool couvre et l'activation
     * s'achève (407.2), ou il ne couvre pas et l'item reste Pending — le siège reçoit alors
     * l'attente `pay` (445) et pourra taper ses runes (445.2.c) ou renoncer (445.2.a). Le coût
     * non standard, lui, est payé dans les deux cas : la 357.2 ne le rend jamais.
     */
    public function completeActivationCost(Boardgame $board): TurnTaskOutcome
    {
        $seat = $this->playCard->closeActivationCost($board);
        $fresh = $this->baseView->of($board, $seat);
        $activation = $this->activations->pendingOn($board, $seat, $fresh);

        // <a id="une-carte-aussi"></a>
        // 356.2 / 357.2 — l'arrêt de la 1.44 sert désormais un item de CARTE (task-143) : « *you
        // may discard 1 as an additional cost* » pose la même question que le coût d'une capacité
        // activée, au même moment du Process of Play (étape 4). Ce qui change est ce qu'il faut
        // ACHEVER — une carte se finit par `RiftboundPlayCardAction::pay()` —, donc la branche est
        // ici et pas une seconde façon de refermer l'arrêt.
        if ($activation === null) {
            $pending = $this->playables->pending($board, $seat, $fresh);

            if ($pending !== null && $this->playables->poolCoversPending($board, $seat, $pending)) {
                return $this->playCard->pay($board, $seat, $fresh);
            }
        }

        if ($activation === null || !$activation->coveredByPool()) {
            // 445 — le pool ne couvre pas encore. Le pas est quand même un pas : l'arrêt s'est
            // refermé, donc l'état a changé et le snapshot doit le porter.
            return new TurnTaskOutcome(
                actionId: 'chain:activation_cost_paid',
                rule: '416.3',
                seatIndex: $seat,
                phase: $board->currentPhase(),
                step: $board->currentStep(),
                detail: ['instanceId' => $board->chain()->oldestPending()?->instanceId],
            );
        }

        return $this->activateAction->pay($board, $seat, $activation);
    }

    /**
     * **445.2.c** — le siège active une capacité `[Add]` pour payer, et la carte finit si le pool
     * couvre désormais son coût (`#achevement`).
     *
     * Le tap traverse **le chemin d'une Main Phase** — `RiftboundAddAbilityAction` puis
     * `AddAbilities` — et c'est ce qui rend le geste identique des deux côtés : le plateau ne sait
     * pas dire par où une rune a été activée, et le Cleanup que les 319.6/319.7 imposent est posé
     * là où il l'est toujours (`AddAbilities` `#menage`).
     *
     * **L'`actionId` rendu est celui du TAP**, et la règle citée celle du geste (430.2 / 164.2.b) :
     * une décision nomme ce qui a été choisi, et le siège a cliqué une rune. Ce que le paiement a
     * produit se range à côté, dans `detail.played` — même forme et même argument que
     * `RiftboundPlayCardAction::chooseTarget()` `#quel-outcome`, dont le pas achève lui aussi une
     * carte sous l'identifiant d'un autre choix.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws TurnRuleViolationException
     */
    private function tap(Boardgame $board, int $seat, string $verb, string $instanceId, array $base): TurnTaskOutcome
    {
        $tapped = $this->addAbility->perform($board, $seat, $verb, $instanceId, $base);

        // `#base-relue` — le plateau a changé, donc l'offre de sources aussi.
        $fresh = $this->baseView->of($board, $seat);

        // <a id="deux-choses-a-achever"></a>
        // **405 / 445 — deux natures d'item Pending, un seul moment.** Depuis la task-29, ce que ce
        // paiement achève est soit une CARTE (445, `RiftboundPlayCardAction::pay()`) soit une
        // CAPACITÉ (405, `RiftboundActivateAction::pay()`), et c'est la seule branche que le ⚖️ n°1
        // ait coûtée sur ce chemin. Elle existe parce que les deux coûts ne se lisent pas au même
        // endroit — les colonnes du corpus pour l'une, le texte pour l'autre (404.1.a) — et non
        // parce que le paiement diffère : il est le même retrait de Rune Pool des deux côtés.
        $activation = $this->activations->pendingOn($board, $seat, $fresh);

        if ($activation !== null) {
            if (!$activation->coveredByPool()) {
                return $tapped;
            }

            $played = $this->activateAction->pay($board, $seat, $activation);

            return new TurnTaskOutcome(
                actionId: $tapped->actionId,
                rule: $tapped->rule,
                seatIndex: $tapped->seatIndex,
                phase: $played->phase,
                step: $played->step,
                detail: [...$tapped->detail, 'played' => $played->detail],
            );
        }

        $pending = $this->playables->pending($board, $seat, $fresh);

        // 809.1.c — le TOTAL et pas la forme offerte : une cible à Deflect choisie entre-temps a
        // renchéri la pose, et `coveredByPool()` ne peut pas le savoir
        // (`RiftboundPlayableCards` `#pas-coveredbypool`).
        if ($pending === null || !$this->playables->poolCoversPending($board, $seat, $pending)) {
            // Le pool ne couvre toujours pas — ou le tap a rendu la carte impayable, ce que la
            // reprise de 5.1.5 défera. L'item reste Pending et l'attente `pay` continue, en
            // servant ce qui reste dû (`RiftboundPlayCardAction` `#reste-a-payer`).
            return $tapped;
        }

        $played = $this->playCard->pay($board, $seat, $fresh);

        return new TurnTaskOutcome(
            actionId: $tapped->actionId,
            rule: $tapped->rule,
            seatIndex: $tapped->seatIndex,
            phase: $played->phase,
            step: $played->step,
            detail: [...$tapped->detail, 'played' => $played->detail],
        );
    }
}
