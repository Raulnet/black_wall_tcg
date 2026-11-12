<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Payment\PaymentPolicy;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * **Exécuter une action discrétionnaire de Main Phase** (411.1) — la 305, l'une des deux capacités
 * de la 164.2, la 353 ou la 144.
 *
 * <a id="un-seul-site"></a>
 * ## Pourquoi elle est sortie de `RiftboundApplySessionAction`
 *
 * Elle y était une méthode privée, ce qui allait tant qu'**un seul** chemin exécutait ces
 * identifiants : celui d'un humain. Depuis la task-07, un siège CPU en joue aussi — sa politique
 * choisit dans la même liste (`MainPhaseView` `#masquage`), donc il faut bien que quelque chose
 * l'exécute. Les deux chemins qui restaient possibles étaient de la rendre publique là-bas, ou de
 * la recopier ici ; le second aurait donné **deux façons de jouer une carte en Main Phase**, ce
 * que `RiftboundTurnActions` refuse déjà au navigateur et que la stratégie du projet refuse plus
 * fortement encore — analyse, simulation et parties réelles ne se comparent que si elles traversent
 * le même service.
 *
 * L'extraire plutôt que de la rendre publique fait en plus **descendre** le compte de dépendances
 * de son ancienne classe, qui était à treize pour un docblock qui en annonçait douze : `addAbility`
 * et `moveAction` n'y ont plus de raison d'être.
 *
 * <a id="lordre"></a>
 * ## L'ordre de lecture des identifiants n'est pas indifférent
 *
 * `play:` est testé avant `move:` avant `add:` parce que ce sont **trois règles** et que le préfixe
 * le dit : la 353 fait entrer une carte de la main, la 144 déplace un objet déjà sur le plateau
 * (448.3.c, sans toucher la Chain), la 430.2 active une capacité d'une carte du plateau. Ce qui
 * n'est aucun des trois est la 305, la seule action qui n'a pas de carte. `MainPhaseViewFactory`
 * classe dans **le même ordre** — deux ordres différents finiraient par classer une action d'un
 * côté et l'exécuter de l'autre.
 *
 * <a id="deux-controles"></a>
 * ## Deux contrôles et pas un, et ils ne disent pas la même chose
 *
 * **Ils sont redevenus DEUX le 2026-08-25 (task-37)**, après avoir été trois pendant neuf jours :
 * `assertMovable()` a été retirée avec le cas 2 qu'elle payait
 * (`RiftboundMoveAction` `#plus-de-retenue`). Le paragraphe qui la décrivait est gardé plus bas,
 * parce que le raisonnement des trois questions vaut pour la prochaine qu'on ajouterait.
 *
 * `assertExecutable()` (340.1) répond « ce moteur sait-il tout exécuter » **avant** l'appartenance :
 * une carte que le moteur ne sait pas jouer n'est pas dans la liste, donc `assertLegal()` la
 * refuserait déjà — mais par `ActionNotOffered`, qui ne dit que « elle n'y était pas ». Le joueur
 * qui clique une carte parfaitement payable mérite de savoir que c'est le MOTEUR qui ne suit pas,
 * pas son Rune Pool (`RefusalCode::EffectNotExecutable` `#tout-ou-rien`). `assertLegal()` répond
 * ensuite « était-elle offerte ici ».
 *
 * **Le troisième disait ceci, et il est gardé daté plutôt qu'effacé** :
 *
 * > **`assertMovable()` (144) est le troisième, et il est arrivé le 2026-08-16** avec la décision
 * > qui pose un refus sur l'action plutôt que sur la carte (`EventProducer` `#grain`) : une unité
 * > dont la capacité écoute son propre Move est jouable *à condition* que son Move soit retenu, et
 * > le refus doit nommer l'événement qui n'est pas crié plutôt que de se lire comme un
 * > `ActionNotOffered`. Trois contrôles pour trois questions, donc, et aucun ne remplace
 * > l'appartenance.
 *
 * Ce qu'il payait n'existe plus : `move_completed` a son émetteur, donc plus aucun Move n'est
 * retenu et le contrôle refusait par construction pour tout le monde ou pour personne. **Le
 * critère qui l'avait fait naître ne bouge pas** — un refus doit nommer *ce* qui manque plutôt que
 * de se lire « elle n'y était pas » —, et c'est lui qu'il faudra relire le jour d'un quatrième.
 *
 * **Un siège CPU traverse les deux comme un humain**, et c'est voulu : sa politique ne rend qu'un
 * identifiant lu dans la vue, donc les contrôles ne devraient jamais refuser — et le jour où ils
 * refuseraient, ce serait l'énumération et l'exécution qui auraient cessé d'être d'accord, ce qui
 * doit être bruyant plutôt que contourné.
 *
 * <a id="trois-methodes"></a>
 * ## Une troisième méthode depuis le 2026-08-17, et elle appartient bien ici
 *
 * `tapBefore()` (sous-tranche 5.1.1 de la task-19) traduit « la machine veut jouer cette carte » en
 * « voici la rune qu'elle tape d'abord », et c'est **la même liste** qui offre, décide et exécute :
 * l'action rendue est un `add:` de cette offre-ci, rejoué par `perform()` deux lignes plus bas.
 * L'écrire ailleurs aurait donné une seconde façon de payer, exactement ce que `#un-seul-site`
 * refuse pour la 353. Elle ne décide rien elle-même — c'est la `PaymentPolicy` du siège qui choisit,
 * et elle garde son nom.
 */
final readonly class RiftboundDiscretionaryAction
{
    public function __construct(
        private RiftboundSeatOffer $seatOffer,
        private RiftboundPlayCardAction $playCard,
        private RiftboundMoveAction $moveAction,
        private RiftboundAddAbilityAction $addAbility,
        private RiftboundActivateAction $activateAction,
        private RiftboundHideAction $hideAction,
        private RiftboundTurnEngine $engine,
        private MainPhaseViewFactory $views,
    ) {
    }

    /**
     * Ce que la Main Phase offre à ce siège, **dans le vocabulaire d'une décision** — l'entrée
     * d'une `MainPhasePolicy`.
     *
     * Elle est ici plutôt que sur `RiftboundSeatOffer` parce que c'est la même classe qui
     * **exécute** ce qu'elle propose : offrir et jouer sont les deux moitiés d'un même contrat, et
     * les séparer laisserait une politique choisir dans une liste qu'un autre service traduit — la
     * divergence exacte que `#lordre` interdit.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     */
    public function view(int $seat, array $offer, ?Boardgame $scoredOn = null): MainPhaseView
    {
        return $this->views->build($seat, $this->seatOffer->legalActions($offer), $scoredOn, $offer['plays']);
    }

    /**
     * **357.1.a / 445.2.c — la rune qu'il faut taper AVANT de poser cette carte**, ou `null` quand
     * le Rune Pool couvre déjà son coût et qu'il n'y a plus qu'à la jouer.
     *
     * <a id="tape-puis-pose"></a>
     * ## Une machine paie comme un humain paiera, et c'est tout ce qui change
     *
     * La 445.2.c décrit la séquence que les joueurs jouent vraiment : « *Players may activate
     * abilities that Add resources … at any time that they are instructed to Pay* », donc on tape
     * ses runes puis on pose sa carte. Un siège CPU faisait l'inverse — il posait, l'item restait
     * **Pending**, la 445 posait sa Decision Request, et `most_runes_ready` répondait par un rang
     * (`pay:{n}`) que le serveur avait énuméré pour lui. C'est ce rang que la sous-tranche 5.1.1
     * retire du chemin d'une machine, sans toucher au reste : la politique **garde son nom et son
     * classement**, et c'est son APPLICATION qui change — elle nomme désormais des runes, que le
     * siège active par les Commands de la 164.2 (`add:exhaust:`, `add:recycle:`).
     *
     * **Un seul chemin d'application, celui d'un humain.** L'identifiant rendu ici repart dans
     * {@see self::perform()}, donc dans `RiftboundAddAbilityAction` puis `AddAbilities` — exactement
     * ce que `POST /action` traverse. `PlayCard::pay()` appelle d'ailleurs le **même** `AddAbilities`,
     * ce qui est ce qui rend la substitution sûre : le plateau ne sait pas dire par où la rune a été
     * activée.
     *
     * <a id="un-tap-a-la-fois"></a>
     * ## Une rune par pas, et la décision se REPREND à chaque pas
     *
     * Rien n'est mémorisé — ni sur le plateau, ni dans le snapshot, ni ici. À chaque avance, la
     * politique de Main Phase rechoisit, cette méthode redemande une option à la politique de
     * paiement, et le pas est la **première source** de l'option retenue. Le pool grossit d'un tap
     * au suivant, `PaymentSolver` le déduit avant d'énumérer (`#pool-dabord`), et la carte finit par
     * n'avoir plus rien à payer : le play est alors un pas unique, comme il l'est aujourd'hui quand
     * le pool suffit.
     *
     * **La suite est déterministe parce qu'un tap ne rend JAMAIS payable une carte qui ne l'était
     * pas**, et c'est ce qui garantit que la politique de Main Phase redésigne la même carte au pas
     * suivant. Épuiser une rune déplace 1 Energy de la source vers le pool et lui laisse son Recycle
     * (164.2, `PaymentSource` `#deux-par-rune`) : la capacité totale est inchangée. Recycler la
     * retire du plateau (417.1.b) : la capacité **diminue**. Dans les deux cas rien ne s'ouvre, donc
     * aucune carte plus tôt dans la main ne peut passer devant. Et la carte visée, elle, reste
     * payable : les sources restantes de l'option retenue n'ont pas bougé.
     *
     * **L'ordre des sources n'est pas cosmétique** : `PaymentOption` `#ordre` met les épuisements
     * avant les recyclages, donc les taps sortent dans cet ordre-là — recycler d'abord retirerait
     * une rune qu'un épuisement suivant attendait.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     * @param string $actionId ce que la politique de Main Phase a choisi ; tout ce qui n'est pas un
     *                         `play:` rend `null` — un Move (144) et la 305 ne paient rien
     */
    public function tapBefore(array $offer, string $actionId, PaymentPolicy $payment): ?string
    {
        $play = RiftboundTurnActions::parsePlay($actionId);

        if ($play === null) {
            return null;
        }

        foreach ($offer['plays'] as $playable) {
            // 356.1.a (task-206) — une même instance peut être offerte sous deux formes (`Jhin`) : celle que
            // l'identifiant nomme ({@see RiftboundPlayableCard::isTheForm()}).
            if ($playable->instanceId !== $play['instanceId'] || !$playable->isTheForm($play['provenances'])) {
                continue;
            }

            // 356 — les options de la forme DÉCLARÉE et non celles de l'imprimé : une pose
            // accélérée coûte 1 Energy et 1 Power de plus (805.1.b), donc taper le total de
            // l'imprimé laisserait la carte impayable au pas suivant, indéfiniment.
            //
            // La forme déclarée vient de la MÊME offre, énumérée deux lignes plus haut par
            // l'appelant : `declarableCosts()` ne l'a retenue que parce qu'elle est payable, donc
            // une liste vide ici dirait que l'énumération et la décision ne sont plus d'accord —
            // le refus du bas de la méthode, sur un autre champ.
            // 820.1.c.2 (task-206) — par la CLEF de la forme : une combinaison de `[Repeat]` n'est pas une valeur.
            $options = $playable->optionsFor($play['additionalCost']);

            if ($options === []) {
                throw new \LogicException(sprintf(
                    'Rule 356.2.b: "%s" declares an additional cost its own offer cannot pay.',
                    $actionId,
                ));
            }

            // Une option VIDE veut dire « le pool couvrait déjà » — le seul cas où il n'y a rien
            // à taper, et c'est `null` que la politique de Main Phase attend alors.
            $source = $payment->choose($options)->sources[0] ?? null;

            return $source === null
                ? null
                : RiftboundTurnActions::actionId($source->mode->value, $source->instanceId);
        }

        // L'identifiant vient de la même offre, énumérée deux lignes plus haut par l'appelant : s'il
        // n'y figure plus, c'est l'énumération et la décision qui ont cessé d'être d'accord.
        throw new \LogicException(sprintf(
            'Rule 357.1.a: "%s" was chosen from an offer that does not carry it.',
            $actionId,
        ));
    }

    /**
     * Les actions `add:` d'une liste énumérée — **ce parmi quoi une politique de paiement a
     * choisi**, et donc les `alternatives` que le journal doit porter à côté d'un tap.
     *
     * Pas les actions légales entières : la décision consignée est « quelle rune taper », pas
     * « que faire de cette Main Phase ». Y mettre les `play:` et les `move:` ferait lire un choix
     * de paiement comme un choix de coup.
     *
     * @param list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, destination?: string}> $actions
     *
     * @return list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, destination?: string}>
     */
    public function tapsAmong(array $actions): array
    {
        return array_values(array_filter(
            $actions,
            // Par le parseur qui possède le format et jamais par un `substr` — même raison que
            // `MainPhaseViewFactory` `#prefixe` : un identifiant d'instance contient des
            // deux-points.
            static fn (array $action): bool => RiftboundTurnActions::parse($action['id']) !== null,
        ));
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>, moves?: list<array<string, mixed>>, activations?: list<RiftboundActivation>, hides?: list<array{instanceId: string, cardId: string, battlefieldIndex: int}>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    public function perform(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        $play = RiftboundTurnActions::parsePlay($actionId);

        if ($play !== null) {
            $this->playCard->assertExecutable($board, $seat, $play['instanceId']);
        }

        // 144 — lu AVANT l'appartenance comme `parsePlay()` au-dessus, parce que c'est le même
        // identifiant qui sera exécuté plus bas. Il n'y a plus de contrôle à faire entre les deux
        // depuis que `assertMovable()` a disparu (`#deux-controles`) : `assertLegal()` suffit.
        $move = RiftboundTurnActions::parseMove($actionId);

        $this->seatOffer->assertLegal($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        if ($play !== null) {
            // 355.2 — la Location vient de l'identifiant, comme la destination d'un `move:`. Une
            // Location que la 355.2.a n'accorde pas n'a pas pu arriver ici : `assertLegal()` ne
            // trouve pas l'identifiant dans la liste, qui n'a déplié que les Locations valides.
            return $this->playCard->play(
                $board,
                $seat,
                $play['instanceId'],
                $base,
                $play['destination'],
                // 356.2.b.1 — la seconde moitié de l'étape 2, lue du même identifiant que la
                // Location et jamais décidée ici. Une politique d'aveu ne déclare rien : elle prend
                // la PREMIÈRE forme offerte, et l'offre range la nue en tête
                // (`RiftboundTurnActions` `#une-action-par-forme`).
                $play['additionalCost'],
                // 356.2.b.1 / 356.1.a (task-206) — d'OÙ vient la forme (`RiftboundTurnActions` `#la-provenance`).
                $play['provenances'],
            );
        }

        if ($move !== null) {
            return $this->moveAction->perform($board, $seat, $move['instanceId'], $move['destination']);
        }

        // 144.3 (task-232) — le Move SIMULTANÉ, lu APRÈS l'appartenance comme le Move d'une unité
        // (`RiftboundTurnActions` `#moves`).
        $simultaneous = RiftboundTurnActions::parseSimultaneousMove($actionId);

        if ($simultaneous !== null) {
            return $this->moveAction->performSimultaneous($board, $seat, $simultaneous['instanceIds'], $simultaneous['destination']);
        }

        // 422 / 811.1.b — la CINQUIÈME forme de cette Main Phase, lue APRÈS l'appartenance comme le
        // Move : `assertLegal()` a déjà refusé ce qui n'était pas offert, et la Game Action reposera
        // les cinq prérequis pour qui contournerait la liste ({@see \App\Plugin\Riftbound\Game\
        // Action\Hide}). Cacher n'est ni jouer ni activer (811.1.c.1) et n'ouvre aucune Chain
        // (811.1.c.2), d'où un préfixe à elle ({@see RiftboundTurnActions} `#hide`).
        $hide = RiftboundTurnActions::parseHide($actionId);

        if ($hide !== null) {
            return $this->hideAction->perform($board, $seat, $hide['instanceId'], $hide['battlefieldIndex']);
        }

        // 377 / 381 — la QUATRIÈME forme de cette Main Phase, et elle se teste ici plutôt qu'avec
        // les `add:` pour une raison de règle : la 430.2 fait résoudre un `[Add]` hors de la Chain,
        // celle-ci y pose un item (402.1). Ce sont deux gestes que rien ne rapproche à part le mot
        // « activer », et `RiftboundTurnActions` `#activate` dit pourquoi le préfixe diffère.
        $activate = RiftboundTurnActions::parseActivate($actionId);

        if ($activate !== null) {
            /** @var list<RiftboundActivation> $activations */
            $activations = $offer['activations'] ?? [];

            return $this->activateAction->activate(
                $board,
                $seat,
                $activate['instanceId'],
                $activate['abilityIndex'],
                $activations,
                $activate['borrowedCardId'],
            );
        }

        $add = RiftboundTurnActions::parse($actionId);

        return $add === null
            ? $this->engine->pass($board, $seat)
            : $this->addAbility->perform($board, $seat, $add['verb'], $add['instanceId'], $base);
    }
}
