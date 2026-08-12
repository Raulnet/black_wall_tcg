<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le Process of Play** (règle 353) — jouer une carte, du moment où elle quitte la main jusqu'à
 * celui où elle est **Played** (350.1). Fonction pure d'un `Boardgame`, comme tout ce qui vit sous
 * `Game/` : aucun corpus, aucune base, aucune session.
 *
 * <a id="six"></a>
 * ## Les six étapes, et où elles sont écrites
 *
 * | Étape | Règle | Ici |
 * |---|---|---|
 * | 1. la carte va sur la Chain | 354 | `begin()` |
 * | 2. faire les choix | 355 | `begin()` — la Location d'une unité, seul choix qui ait un producteur |
 * | 3. déterminer le Total Cost | 356 | **l'appelant** : c'est du corpus (`CardCost` `#source`) |
 * | 4. payer | 357 | `complete()` |
 * | 5. vérifier la légalité | 358 | `begin()` et `complete()` — voir `#avant` |
 * | 6. finir de finaliser, puis la catégorie de Play | 359 | `complete()` |
 *
 * <a id="un-pas"></a>
 * ## Deux méthodes, et pourtant un seul pas
 *
 * La coupure entre `begin()` et `complete()` **n'est pas une frontière de pas**. Le critère tranché
 * de la tranche est qu'un pas se termine là où une fenêtre d'opportunité s'ouvre, et il ne s'en
 * ouvre aucune ici : la 337.1.a dit que finaliser ne passe pas Priority, et la 337.2 fait résoudre
 * une unité *dès sa finalisation*, sautant l'étape 2 de la FEPR où un adversaire pourrait répondre.
 * Jouer une unité est donc **un pas**, et l'appelant enchaîne les deux méthodes.
 *
 * Elles sont deux parce que la 444 peut demander une décision entre les deux : quand plusieurs
 * `PaymentOption` couvrent le coût, c'est un choix du joueur (`AwaitingKind::Pay`), le plateau
 * garde un **Pending Chain Item** dans l'intervalle, et l'état est Closed — ce que la 354.1 dit
 * mot pour mot. Une seule option, ou aucune à choisir : les deux appels se suivent sans qu'un
 * snapshot les sépare.
 *
 * <a id="avant"></a>
 * ## La 358.5 dit « défaire », et ce moteur vérifie avant
 *
 * « *If any of the above checks fail, the actions taken in this process are undone and the action
 * is cancelled.* » Défaire suppose une transaction sur le plateau que rien ici ne fournit — et
 * qu'il vaudrait mieux ne pas fabriquer pour l'occasion. Les vérifications sont donc faites **avant
 * la mutation qu'elles condamneraient** : le timing (358.4) avant de poser l'item, la couverture du
 * coût (358.2) avant d'activer la moindre carte. Le résultat observable est le même — l'action est
 * refusée et le plateau n'a pas bougé — et le chemin y arrive sans état intermédiaire illégal.
 *
 * <a id="hors"></a>
 * ## Ce que la 353 demande et qui n'est pas écrit
 *
 * - **355.1/355.1.a** (choix « as I am played », coût additionnel optionnel), **355.3** (modes),
 *   **355.5-355.14** (cibles) — aucune carte de la tranche n'en a une, et `AwaitingKind::Target` et
 *   `Choice` restent donc sans producteur, exprès ;
 * - **356.1 à 356.5** — les modificateurs de coût. Ils viennent tous du texte d'une carte, donc du
 *   CardAst, donc de la task-04 ;
 * - **357.2** — les coûts non standard (« kill a friendly unit »). Même dépendance ;
 * - **358.3** — « l'issue ne crée pas d'état illégal ». Le seul état illégal représentable dans ce
 *   moteur suppose des unités **à** un Battlefield, que rien ne sait ranger (task-06) ;
 * - **359.2.a/359.2.b** — les passives deviennent actives, le texte s'exécute de haut en bas. La
 *   tranche joue précisément les unités **sans texte**, ce qui rend ces deux lignes vraies par
 *   vacuité — et fausses le jour où la liste s'allonge. Nommé dans `.agent/roadmap.md`.
 */
final readonly class PlayCard
{
    public function __construct(
        private AddAbilities $adds,
        private ChainProcess $chain,
        private Cleanup $cleanup,
    ) {
    }

    /**
     * **Étapes 1 et 2** (354, 355) — la carte quitte la main pour la Chain et fait ses choix.
     *
     * L'item est **Pending** en sortant d'ici (354.2) : le plateau est en Closed State et la 337.1
     * fait de son contrôleur celui qu'on attend, jusqu'à ce que `complete()` finisse le travail.
     *
     * @throws TurnRuleViolationException 354 (la carte n'est pas en main), 355.2.a (Location
     *                                    invalide), 338.1.a.2 (timing en Closed State)
     */
    public function begin(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        ChainItemKind $kind,
        PlayLocation $location,
        bool $isReaction = false,
    ): ChainItem {
        $card = $this->fromHand($game, $seatIndex, $instanceId);
        $this->assertTiming($game, $isReaction);
        $this->assertLocation($game, $seatIndex, $location);

        // 354.1 — poser l'item ferme l'état ; 328 pose le carton dans la Non-Board Zone qu'est la
        // Chain, et l'item à côté de lui (`Chain` docblock `#deux-collections`).
        $game->player($seatIndex)->hand->remove($instanceId);
        $card->moveTo(ZoneId::Chain);
        $game->chain()->zone->add($card);

        $item = new ChainItem($instanceId, $seatIndex, $kind);
        $item->choose('location', $location->id());
        $game->pushChainItem($item);

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::PendingItemAdded);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $item;
    }

    /**
     * **Étapes 4, 5 et 6** (357, 358, 359), puis la 337.2 et la 340 — la carte est **Played**.
     *
     * Rend l'instance telle qu'elle est arrivée sur le plateau : le journal a besoin de la carte,
     * pas d'un booléen.
     *
     * @throws TurnRuleViolationException 358.2 — le paiement ne couvre pas le coût
     */
    public function complete(Boardgame $game, int $seatIndex, CardCost $cost, PaymentOption $payment): CardInstance
    {
        $item = $game->chain()->oldestPending()
            ?? throw new \LogicException('Rule 337.1: there is no Pending Chain Item to finish playing.');

        // 358.2 avant 357 — voir `#avant` : ce moteur ne sait pas défaire un paiement à moitié fait.
        $this->assertCovers($game, $seatIndex, $cost, $payment);
        $this->pay($game, $seatIndex, $cost, $payment);

        // 359.1 / 329.3, puis 337.2 : une unité résout dès sa finalisation, sans étape 2.
        $this->chain->finalize($game);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemFinalized);

        $this->chain->resolve($game);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemRemoved);

        $card = $this->enterTheBoard($game, $seatIndex, $item);

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);
        // 340.2 — la Chain est vide, on repart en Open State.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $card;
    }

    /**
     * 359.2 / 359.2.c — le permanent quitte la Chain, devient un Game Object, et **entre épuisé**.
     *
     * « Épuisé » n'est pas une pénalité de cette tranche, c'est la règle : une unité jouée ne peut
     * rien faire du tour où elle arrive, ce qui est ce qui donne sa valeur à l'Awaken Phase.
     */
    private function enterTheBoard(Boardgame $game, int $seatIndex, ChainItem $item): CardInstance
    {
        $card = $game->chain()->zone->remove($item->instanceId)
            ?? throw new \LogicException(sprintf(
                'Rule 328: card "%s" is not on the Chain it was played to.',
                $item->instanceId,
            ));

        $card->moveTo(ZoneId::Base);
        $card->setExhausted(true);
        $game->player($seatIndex)->base->add($card);

        return $card;
    }

    /**
     * 357.1 — payer, ce qui veut dire : activer ce que l'option nomme, puis retirer du Rune Pool.
     *
     * **Les deux moitiés sont dans cet ordre et pas dans l'autre.** La 357.1.a autorise à activer
     * des capacités `[Add]` *pendant* cette étape, et la 429.1 les fait ajouter au Rune Pool ; la
     * 444.1 fait ensuite du paiement le retrait de ces ressources-là. Rien n'est donc payé
     * « directement par une rune » : tout transite par le pool, et c'est ce qui rend l'Energy déjà
     * flottante indiscernable de celle qu'on vient de produire.
     *
     * **Aucune fenêtre ne s'ouvre ici**, quelle que soit la carte activée : 429.2 fait résoudre une
     * capacité qui Add dès sa finalisation, sans passage de Priority ni de Focus — y compris quand
     * elle porte le keyword `[Reaction]`, qui ne dit que *quand* on peut l'activer (`Dragonsoul
     * Sage`, unl-093-219). Payer reste donc à l'intérieur du pas en cours.
     */
    private function pay(Boardgame $game, int $seatIndex, CardCost $cost, PaymentOption $payment): void
    {
        foreach ($payment->sources as $source) {
            match ($source->mode) {
                PaymentMode::Exhaust => $this->adds->exhaust($game, $seatIndex, $source->instanceId, $source->adds),
                PaymentMode::Recycle => $this->adds->recycle(
                    $game,
                    $seatIndex,
                    $source->instanceId,
                    (string) $source->domain,
                ),
            };
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);
        }

        $player = $game->player($seatIndex);
        $domain = $cost->powerDomain();

        if (!$player->spendEnergy($cost->energy) || ($domain !== null && !$player->spendPower($domain, $cost->power))) {
            // Interdit d'arriver ici : `assertCovers()` a posé la même question avant la première
            // activation. Bruyant plutôt que poli, comme partout où deux lectures doivent s'accorder.
            throw new \LogicException('Rule 444.1: the Rune Pool did not hold what the payment promised.');
        }
    }

    /**
     * 358.2 — « *Check that all costs were paid* », posée **avant** de payer (voir `#avant`).
     *
     * @throws TurnRuleViolationException
     */
    private function assertCovers(Boardgame $game, int $seatIndex, CardCost $cost, PaymentOption $payment): void
    {
        $player = $game->player($seatIndex);
        $energy = $player->energy();
        $power = $player->powerPool();

        foreach ($payment->sources as $source) {
            $key = $source->poolKey();
            if ($key === null) {
                $energy += $source->adds->amount;

                continue;
            }
            $power[$key] = ($power[$key] ?? 0) + $source->adds->amount;
        }

        $domain = $cost->isRepresentable() ? $cost->powerDomain() : null;

        if (!$cost->isRepresentable() || $energy < $cost->energy || ($domain !== null && ($power[$domain] ?? 0) < $cost->power)) {
            throw new TurnRuleViolationException(
                'Rule 358.2: this payment does not cover the card\'s Total Cost.',
                '358.2',
                RefusalCode::CostNotPayable,
            );
        }
    }

    /**
     * 354 — la carte doit être dans la main de ce siège.
     *
     * @throws TurnRuleViolationException
     */
    private function fromHand(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        return $game->player($seatIndex)->hand->find($instanceId)
            ?? throw new TurnRuleViolationException(
                sprintf('Rule 354: seat %d holds no card "%s" in hand to play.', $seatIndex, $instanceId),
                '354',
                RefusalCode::NotInHand,
            );
    }

    /**
     * 358.4 / 331.1.a / 338.1.a.2 — a-t-on la permission de jouer ça **maintenant** ?
     *
     * En Closed State, seule une carte avec `[Reaction]` (813) peut être jouée. Ce refus est
     * atteignable dès cette tranche : le plateau est Closed pendant qu'un paiement attend une
     * réponse, et un siège qui poste alors « jouer une autre carte » demande exactement ça.
     *
     * @throws TurnRuleViolationException
     */
    private function assertTiming(Boardgame $game, bool $isReaction): void
    {
        if ($game->chainIsEmpty() || $isReaction) {
            return;
        }

        throw new TurnRuleViolationException(
            'Rule 338.1.a.2: a Chain exists, so only a card with Reaction can be played.',
            '338.1.a.2',
            RefusalCode::NotAReaction,
        );
    }

    /**
     * 355.2.a — la Base, ou un Battlefield que ce siège **contrôle**.
     *
     * Le refus cite la règle qui décide, et non l'absence de combat : c'est bien la 355.2.a qui
     * refuse, aujourd'hui comme après. Un Battlefield réellement contrôlé lèverait une
     * `LogicException` plutôt qu'un refus, et la distinction est celle que ce dépôt tient partout —
     * un joueur peut demander une Location illégale, seul du code moteur peut demander une Location
     * légale que rien ne sait ranger (aucune zone ne porte les unités présentes à un Battlefield,
     * task-06). Ni l'une ni l'autre n'est atteignable tant que rien ne contrôle de Battlefield.
     *
     * @throws TurnRuleViolationException
     */
    private function assertLocation(Boardgame $game, int $seatIndex, PlayLocation $location): void
    {
        if ($location->isBase()) {
            return;
        }

        $battlefield = $game->battlefields()[$location->battlefieldIndex] ?? null;

        if ($battlefield !== null && $battlefield->controllerIndex() === $seatIndex) {
            throw new \LogicException(
                'Rule 355.2.a allows this Location, and nothing in this engine holds Units at a Battlefield yet.',
            );
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 355.2.a: seat %d does not control %s, so a Unit cannot enter there.',
            $seatIndex,
            $battlefield === null ? 'that Battlefield' : sprintf('Battlefield "%s"', $battlefield->card->cardId),
        ), '355.2.a', RefusalCode::IllegalLocation);
    }
}
