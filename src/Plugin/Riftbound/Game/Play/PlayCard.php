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
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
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
 * | 2. faire les choix | 355 | `begin()` pour la Location (355.2), `RiftboundTargetChoice` pour les cibles (355.5) |
 * | 3. déterminer le Total Cost | 356 | **l'appelant** : c'est du corpus (`CardCost` `#source`) |
 * | 4. payer | 357 | `complete()` |
 * | 5. vérifier la légalité | 358 | `begin()` et `complete()` — voir `#avant` |
 * | 6. finir de finaliser, puis la catégorie de Play | 359 | `complete()`, puis `resolveTopItem()` pour un sort |
 *
 * <a id="un-pas"></a>
 * ## Combien de pas, et pourquoi ça dépend de la carte
 *
 * Le critère tranché de la tranche est qu'**un pas se termine là où une fenêtre d'opportunité
 * s'ouvre**, et c'est la seule chose qui décide du découpage ici :
 *
 * | Ce qu'on joue | Les pas | Pourquoi |
 * |---|---|---|
 * | une **unité** | `begin()` + `complete()` = **un** | 337.1.a (finaliser ne passe pas Priority) et 337.2 (elle résout dès sa finalisation) : aucune fenêtre |
 * | un **sort** | `begin()` + `complete()`, puis N passes, puis `resolveTopItem()` | 359.3 la fait *linger*, et 359.3.c donne aux autres joueurs l'occasion de réagir |
 *
 * `begin()` et `complete()` sont deux méthodes pour une autre raison, qui n'est pas une frontière
 * de pas : la 444 peut demander une décision entre les deux. Quand plusieurs `PaymentOption`
 * couvrent le coût, c'est un choix du joueur (`AwaitingKind::Pay`), le plateau garde un **Pending
 * Chain Item** dans l'intervalle, et l'état est Closed — ce que la 354.1 dit mot pour mot. Une
 * seule option, ou aucune à choisir : les deux appels se suivent sans qu'un snapshot les sépare.
 *
 * <a id="337-2"></a>
 * ## Deux moments qu'il ne faut pas confondre : jouer, et lire ce que ça a déclenché
 *
 * `begin()` **émet** `card_played` (419.1 : jouer une carte, c'est la poser sur la Chain). Rien ne
 * **lit** cet événement ici : c'est la couche session qui draine la file à la fin du pas, une fois
 * que `complete()` a fait entrer le permanent sur le plateau — ce que la 383.4.a.2 exige mot pour
 * mot (« *These Triggered Abilities are put on the Chain as Pending Items **after** the Permanent
 * these effects correspond to is finalized and enters the board* »).
 *
 * **Il reste un cas où les deux moments sont séparés par un snapshot** : quand la 444 demande au
 * joueur *comment* il paie, le pas s'arrête entre `begin()` et `complete()`, et le déclenchement
 * détecté à ce moment-là se pose **au-dessus** de la carte qui attend encore. La Chain porte alors
 * `[carte Pending, capacité Pending]`, et c'est ce qui a rendu la 337.2 observable : elle dit
 * « *that item* resolves immediately », pas « le plus récent ». `complete()` appelle donc
 * `resolveImmediate()` et non `resolve()` — sans quoi une unité payée en deux temps ferait quitter
 * la Chain à la **capacité** en croyant l'y faire quitter à elle-même, sans qu'une ligne ne plante.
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
        private EffectExecutor $effects,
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

        // 419.1 — **jouer une carte, c'est la poser sur la Chain**, et l'événement a donc lieu ici
        // et pas à la résolution : `Lecturing Yordle` dit « when you play a card », pas « when a
        // card resolves », donc un sort contré aura bel et bien été joué. Ce que l'événement
        // déclenche, lui, n'est pas lu avant la fin du pas — voir `#337-2`.
        $game->emit(new EmittedEvent(GameEvent::CardPlayed, $seatIndex, $instanceId));

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::PendingItemAdded);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $item;
    }

    /**
     * **Étapes 4, 5 et 6** (357, 358, 359), puis la 337.2 pour un permanent — la carte est
     * **Played**.
     *
     * <a id="deux-issues"></a>
     * ## Deux issues, et c'est la 337.2 qui décide laquelle
     *
     * | La carte est | Ce qui se passe ici | Ce qui reste |
     * |---|---|---|
     * | un **permanent** (351.1) | 337.2 la fait résoudre dès sa finalisation : elle entre sur le plateau | rien — un seul pas |
     * | un **sort** (351.2) | 359.3 : elle *lingers* sur la Chain, Finalized | la fenêtre de 359.3.c, puis `resolveTopItem()` |
     *
     * D'où le `null` : un sort n'est arrivé **nulle part**, il attend sur la Chain. C'est aussi ce
     * qui fait que jouer un sort prend trois pas là où une unité en prend un — le critère de
     * découpe étant la fenêtre d'opportunité, et un sort en ouvrant une.
     *
     * @return CardInstance|null l'instance telle qu'elle est arrivée sur le plateau — le journal a
     *                           besoin de la carte, pas d'un booléen — ou `null` pour un sort, qui
     *                           n'a encore rien résolu
     *
     * @throws TurnRuleViolationException 358.2 — le paiement ne couvre pas le coût
     */
    public function complete(Boardgame $game, int $seatIndex, CardCost $cost, PaymentOption $payment): ?CardInstance
    {
        $item = $game->chain()->oldestPending()
            ?? throw new \LogicException('Rule 337.1: there is no Pending Chain Item to finish playing.');

        // 358.2 avant 357 — voir `#avant` : ce moteur ne sait pas défaire un paiement à moitié fait.
        $this->assertCovers($game, $seatIndex, $cost, $payment);
        $this->pay($game, $seatIndex, $cost, $payment);

        // 359.1 / 329.3, puis 337.2 : une unité résout dès sa finalisation, sans étape 2.
        $this->chain->finalize($game);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemFinalized);

        if (!$item->kind->resolvesOnFinalize()) {
            // 359.3 / 359.3.c — le sort reste sur la Chain et l'étape 2 s'ouvre : `finalize()` a
            // déjà accordé Priority (337.4). Le pas s'arrête ici, parce que c'est exactement là
            // qu'une fenêtre d'opportunité s'ouvre.
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

            return null;
        }

        // 337.2 — « *that item* resolves immediately » : celui qu'on vient de finaliser, et pas le
        // plus récent. Voir `#337-2`.
        $this->chain->resolveImmediate($game, $item);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemRemoved);

        $card = $this->enterTheBoard($game, $seatIndex, $item);

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);
        // 340.2 — la Chain est vide, on repart en Open State.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $card;
    }

    /**
     * **340 / 359.3.d** — l'item le plus récent résout : ses effets s'exécutent, puis la carte va au
     * **Trash de son propriétaire**.
     *
     * Le pas que la fenêtre de Reactions précède, et le premier endroit de ce moteur où quelque
     * chose du texte d'une carte s'exécute réellement.
     *
     * <a id="ordre-resolution"></a>
     * **L'exécution a lieu avant que l'item ne quitte la Chain**, et l'ordre est celui de la règle :
     * la 340.1 fait de l'exécution *la* résolution (« *the item resolves: execute its game effects
     * in their entirety* »), et la 359.3.d met la carte au Trash « *and then* ». Aujourd'hui les
     * deux ordres seraient indiscernables — rien n'observe la Chain pendant une résolution — et ils
     * cesseront de l'être avec le premier trigger qui écoute « quand un sort résout ».
     *
     * **Le propriétaire, pas le contrôleur** (359.3.d : « *the Trash of the **owning** player* »).
     * La distinction est vide tant que rien ne change de contrôleur (189), et l'écrire juste coûte
     * un appel.
     *
     * <a id="capacite"></a>
     * ## Une capacité résout **sans qu'aucune carte ne bouge**
     *
     * La 383.3 pose une Triggered Ability sur la Chain « *like an Activated Ability* », et la 400
     * en fait un item de plein droit : sa **source** reste où elle est (`ChainItem` `#zone`). Rien
     * ne part au Trash, rien n'entre sur le plateau — seuls ses effets s'exécutent (340.1). D'où le
     * `null` rendu, qui n'est pas un échec mais l'absence de carte déplacée.
     *
     * @param CompiledEffect|null $effect ce que l'item exécute, résolu par le corpus hors de cette
     *                                    couche ; `null` quand il n'a rien à exécuter
     * @param array<int, string> $targets 355.15 — les cibles figées à l'étape 2, telles que
     *                                    `ChainItem::$choices` les porte. Elles arrivent d'à côté
     *                                    plutôt que d'être relues ici pour la raison de
     *                                    `TargetRequirement` `#pourquoi-pas-l-instance` : le format
     *                                    des clefs de choix appartient au Process of Play, pas à
     *                                    l'exécution
     *
     * @return CardInstance|null la carte telle qu'elle est arrivée au Trash, ou `null` quand l'item
     *                           était une capacité et qu'aucune carte n'a changé de zone
     */
    public function resolveTopItem(Boardgame $game, ?CompiledEffect $effect, array $targets = []): ?CardInstance
    {
        $item = $game->topChainItem()
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');

        if ($effect !== null) {
            // 340.1 — « in their entirety » : `EffectExecutor` ne rend jamais la main en route.
            $this->effects->execute($game, $item->controllerIndex, $effect, $targets);
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);
        }

        $this->chain->resolve($game);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemRemoved);

        // 383.3 / 400 — voir `#capacite` : la source ne quitte pas sa zone.
        $card = $item->kind === ChainItemKind::Ability ? null : $this->toTrash($game, $item);

        // 340.2 — la Chain est vide, on repart en Open State.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $card;
    }

    /**
     * 359.3.d — « *place the card in the Trash of the owning player* ».
     */
    private function toTrash(Boardgame $game, ChainItem $item): CardInstance
    {
        $card = $game->chain()->zone->remove($item->instanceId)
            ?? throw new \LogicException(sprintf(
                'Rule 328: card "%s" is not on the Chain it was played to.',
                $item->instanceId,
            ));

        $card->moveTo(ZoneId::Trash);
        $game->player($card->ownerIndex())->trash->add($card);

        return $card;
    }

    /**
     * 359.2 / 359.2.c — le permanent quitte la Chain, devient un Game Object, et **entre épuisé**.
     *
     * « Épuisé » n'est pas une pénalité de cette tranche, c'est la règle : une unité jouée ne peut
     * rien faire du tour où elle arrive, ce qui est ce qui donne sa valeur à l'Awaken Phase.
     *
     * <a id="ou-il-entre"></a>
     * **Il entre où l'étape 2 l'a dit** (355.2), et pas à la Base par défaut. Le choix a été figé
     * dans l'item par `begin()` et la 355.15 interdit de le rejouer ; le relire ici plutôt que de le
     * repasser en argument est ce qui garantit qu'un paiement en deux temps (444) fasse entrer
     * l'unité là où elle avait été annoncée, et non là où le pas suivant la croirait annoncée.
     *
     * Une Location illégale ne peut pas arriver jusqu'ici : `assertLocation()` l'a refusée avant que
     * la carte ne quitte la main, ce que la 358.5 demande dans l'autre sens (`#avant`).
     */
    private function enterTheBoard(Boardgame $game, int $seatIndex, ChainItem $item): CardInstance
    {
        $card = $game->chain()->zone->remove($item->instanceId)
            ?? throw new \LogicException(sprintf(
                'Rule 328: card "%s" is not on the Chain it was played to.',
                $item->instanceId,
            ));

        $location = PlayLocation::fromId(is_string($item->choice('location'))
            ? $item->choice('location')
            : PlayLocation::BASE);

        $card->setExhausted(true);

        if ($location->battlefieldIndex === null) {
            $card->moveTo(ZoneId::Base);
            $game->player($seatIndex)->base->add($card);

            return $card;
        }

        // 141.1.a.1 — l'autre Location d'une unité sur le Board. Même geste que
        // `StandardMove::relocate()`, et c'est la même zone : deux façons d'y arriver, un seul
        // endroit où une unité se trouve.
        $card->moveTo(ZoneId::Battlefield);
        $battlefield = $game->battlefieldAt($location->battlefieldIndex);
        $battlefield->units->add($card);

        // 190.3.a.1 — « *Units moving to or **being played to** a battlefield apply Contested
        // status if … that Unit's controller does not already control that battlefield.* » Écrit
        // alors que la 355.2.a **rend cette condition fausse par construction** — on ne joue qu'à un
        // Battlefield qu'on contrôle déjà, donc `applyContested()` sort par sa propre garde. Trois
        // lignes contre le jour où la 355.2.b accordera une Location qu'on ne contrôle pas, où
        // l'oubli serait silencieux : la 323.9 ne staggerait aucun Combat.
        $battlefield->applyContested($seatIndex);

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
     *
     * <a id="menage-ailleurs"></a>
     * **Le Cleanup de chaque activation N'EST PLUS POSÉ ICI** (sous-tranche 5.1.1 de la task-19), et
     * ce n'est pas un oubli : `AddAbilities` `#menage` le pose lui-même, pour les 319.6 et 319.7 et
     * au bon grain. Il l'était ici et **nulle part sur le chemin d'un joueur** — la même rune
     * épuisée devait un ménage en payant une carte et n'en devait aucun quand on cliquait dessus.
     * Le laisser en plus ferait deux écrivains d'un même fait ; un double appel serait sans danger
     * (le second Cleanup trouve un plateau inchangé et s'arrête au premier tour de la 322), mais
     * « sans danger » n'est pas « à un seul endroit ».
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
     * <a id="deux-gardes"></a>
     * **Le second garde, et il vérifie autre chose que le premier.** `RiftboundPlayableCards`
     * n'énumère que des Locations valides, donc ce refus n'est atteignable que par qui contourne la
     * liste — un client en retard d'un pas, dont le Battlefield vient de changer de mains au
     * Cleanup (190.4.c). C'est exactement la répartition que
     * `RiftboundDiscretionaryAction` `#deux-controles` décrit : une liste peut être contournée, une
     * règle non.
     *
     * Il cite la 355.2.a, qui est bien celle qui refuse, et rend `IllegalLocation` — le même code
     * que `StandardMove` rend pour la 144.4, parce que c'est le même défaut : une destination que
     * la règle n'offre pas.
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
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 355.2.a: seat %d does not control %s, so a Unit cannot enter there.',
            $seatIndex,
            $battlefield === null ? 'that Battlefield' : sprintf('Battlefield "%s"', $battlefield->card->cardId),
        ), '355.2.a', RefusalCode::IllegalLocation);
    }
}
