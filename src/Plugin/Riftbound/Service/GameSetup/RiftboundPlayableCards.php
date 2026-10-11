<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\Condition\AnotherCardFinalizedThisTurn;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\CardAdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\DeflectBudget;
use App\Plugin\Riftbound\Game\Play\FormProvenance;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Ce que ce siège peut jouer — de sa main **et de sa Champion Zone** (420.1.a) —, et avec quoi le
 * payer : **la frontière entre le corpus et le moteur**, exactement là où `RiftboundBaseView` la
 * tient déjà pour les capacités `[Add]`.
 *
 * Le moteur (`Game/Play/`) est une fonction pure d'un plateau et ne connaît aucun corpus : il
 * reçoit un `CardCost` et une `PaymentOption` en arguments. Cette classe est ce qui les résout —
 * le coût dans l'entité `CardRiftbound` (`CardCost` `#source`), la nature de la carte dans sa
 * classification, et l'absence de capacité dans son artefact CardAst.
 *
 * <a id="jouable"></a>
 * ## Ce qu'« une carte jouable » veut dire, mesuré sur le corpus
 *
 * Trois conditions, et la troisième est celle qui compte :
 *
 * 1. la carte est classée `unit` (140), `gear` (148.2) ou `spell` (351.2) et n'est pas un `token` —
 *    un token n'est jamais dans un deck (179), donc jamais en main, mais l'écrire coûte une ligne.
 *    **Le `gear` est entré le 2026-08-26 (task-38)** : la 337.2 le met dans la même phrase que
 *    l'unité et la 359.2.d dit où il arrive, donc rien ne le tenait dehors qu'un `case` manquant ;
 * 2. son Total Cost est représentable (`CardCost` `#domaine`) et payable ici et maintenant ;
 * 3. **tout son texte est exécutable** (`RiftboundEffectCompiler`). La 340.1 demande d'exécuter les
 *    effets « *in their entirety* » : une carte à moitié comprise n'est pas offerte, plutôt que
 *    jouable et résolue à moitié.
 *
 * La troisième condition **remplace** la définition de la task-03, qui était « l'artefact ne porte
 * aucune capacité » (`abilities: []`). C'était le seul critère mesurable tant qu'aucun effet ne
 * s'exécutait ; maintenant qu'un compilateur sait dire *ce que* la carte fait, une carte sans
 * capacité et une carte dont les capacités sont toutes compilées sont la même réponse.
 *
 * Sur le corpus d'aujourd'hui la liste retient :
 *
 * | Sorte | Combien | Lesquelles |
 * |---|---|---|
 * | Unités | **8** | `Shipyard Skulker`, `Vanguard Sergeant`, `Playful Phantom`, `Mega-Mech`, `Mountain Drake` (aucune capacité), `Pakaa Cub` (`[Hidden]` seul), `Cloud Drake` et `Yordle Explorer` (une capacité **déclenchée**) |
 * | Sorts | **3** | `Progress Day` (« Draw 4 »), `Premonition` (« Draw 3 »), `Consult the Past` (« Draw 2 ») |
 *
 * `Pakaa Cub` est la carte que le changement de critère a fait entrer, et c'est une conséquence
 * voulue : son seul texte est `[Hidden]`, que la 811.3 déclare sans effet sur le fait de la jouer
 * normalement (`RiftboundEffectCompiler` `#permissifs`). Les trente-six autres unités à mots-clefs
 * restent dehors, parce que les leurs agissent bel et bien à l'entrée — `accelerate` est un coût
 * additionnel optionnel (355.1.a), `shield`, `temporary` et `ambush` changent ce qui arrive sur le
 * plateau.
 *
 * <a id="declenchees"></a>
 * **`Cloud Drake` et `Yordle Explorer` sont ce que la tranche 2 a fait entrer, et leur `effect` est
 * `null`.** Une capacité déclenchée ne s'exécute pas quand sa carte résout (383.3) : `compile()`
 * répond donc « exécutable, rien à exécuter », exactement comme pour une unité vanilla, et ce que
 * la capacité fait vit dans `RiftboundEffectCompiler::compileAbility()`. Les additionner ferait
 * piocher deux fois pour une seule ligne de texte.
 *
 * **Une carte peut écouter sans jamais être ici**, et c'est le cas de deux autres :
 * `Grove of the God-Willow` (un battlefield) et `Lady of Luminosity - Starter` (une Legend) ne se
 * jouent pas depuis une main. Le garde qui les tient n'est donc pas cette classe mais
 * `RiftboundEffectCompiler::listeners()` `#ecoute`.
 *
 * **Ces nombres sont mesurés, pas déclarés** : `riftbound:effects:coverage` les recalcule sur tout
 * le corpus, et `RiftboundPlayableCardsTest` les verrouille. Ils doivent bouger visiblement au
 * prochain set.
 *
 * <a id="pourquoi-pas"></a>
 * ## Elle dit aussi ce qu'elle ÉCARTE, et depuis le même passage
 *
 * Les quatre conditions ci-dessus étaient des `continue` muets : une carte absente de la liste
 * l'était sans qu'on sache laquelle avait refusé. `verdicts()` `#verdicts` rend les deux moitiés —
 * ce qui est offert, et ce qui ne l'est pas **avec sa raison** (`UnplayableHandCard`) —, ce qui est
 * ce qu'il fallait pour répondre à « je ne peux pas jouer cette carte et rien ne me dit pourquoi ».
 * `of()` n'est plus qu'une moitié de `verdicts()`, et pas un second calcul.
 *
 * **Un artefact absent ne rend rien de jouable**, même stance que `RiftboundActivatedAdds` : les
 * artefacts sont gitignorés et une copie fraîche du dépôt n'en a aucun tant que
 * `riftbound:ast:generate` n'a pas tourné (`EffectCompilationRefusal::NoArtifact`). Une carte dont
 * on ne sait pas ce qu'elle fait n'est pas une carte qui ne fait rien.
 */
final readonly class RiftboundPlayableCards
{
    /** 140 — la classification du corpus qui fait d'une carte une unité. */
    public const UNIT_TYPE = 'unit';

    /** 351.2 — la classification du corpus qui fait d'une carte un sort. */
    public const SPELL_TYPE = 'spell';

    /**
     * <a id="gear-type"></a>
     * 148.2 — la classification du corpus qui fait d'une carte un Gear (« *A Card Type … relevant
     * in all zones* »), et la task-38 est ce qui lui donne enfin un lecteur.
     *
     * **Elle ne se lit JAMAIS seule**, et c'est la seule chose à retenir de cette constante : la
     * 359.2.d dit « *If it is a **Non-Unit** Gear* » et la 149.3 répète le mot. Le corpus porte
     * exactement une carte à double classification — `Patched Porobot` (ven-058-166, `unit` **et**
     * `gear`) — et le règlement tranche son cas dans l'ordre de ses propres alinéas : la 359.2.c
     * (« *If it is a Unit* ») passe avant la 359.2.d. Les deux lecteurs ci-dessous demandent donc
     * `UNIT_TYPE` d'abord et `GEAR_TYPE` ensuite, jamais l'inverse.
     */
    public const GEAR_TYPE = 'gear';

    /** 179 — un token n'est pas une carte, et n'est jamais en main. */
    private const TOKEN_TYPE = 'token';

    public function __construct(
        private RiftboundHandView $hands,
        private RiftboundEffectCompiler $effects,
        private PaymentSolver $solver,
        private RiftboundTargetChoice $targets,
        private AmbushPermission $ambush,
        private RiftboundPaymentSources $paymentSources,
        // 809.1.c — la Base d'un siège, pour construire le budget d'un item DÉJÀ posé
        // (`pendingDeflectBudget()`). Les chemins de lecture — la projection, l'avance d'un pas —
        // n'ont pas le `$base` que `of()` reçoit, et deux façons de le résoudre finiraient par ne
        // pas offrir la même chose (`RiftboundPaymentSources` `#pourquoi-extrait`).
        private RiftboundBaseView $baseView,
        // 356 — l'étape 3 en entier, et le MÊME site que `PlayCard::complete()` interroge
        // ({@see CostResolver} `#un-seul-site`) : une remise lue par l'offre et pas par le
        // paiement offrirait une carte que le paiement refuserait.
        private CostResolver $costs,
        // 355.2.b / 363 — les Locations qu'une PASSIVE rend valides, à côté de celles d'`[Ambush]`
        // et lues par le MÊME service que `PlayCard::assertLocation()` interroge
        // ({@see PlayPermissions} `#un-seul-lecteur`).
        private PlayPermissions $playPermissions,
        // 356.4.a / 403.2 — ce qu'une remise d'ACTIVATION vaut sur ce plateau, pour que le
        // reste-à-payer servi soit celui que le paiement repaiera ({@see RiftboundActivationDiscount}).
        // La DIXIÈME dépendance, et c'est la borne de `.agent/conventions.md` : la prochaine
        // demandera de scinder cette classe plutôt que de l'étendre.
        private RiftboundActivationDiscount $discounts,
    ) {
    }

    /**
     * Les cartes que ce siège peut jouer, dans l'ordre de `verdicts()` `#deux-origines` — la main,
     * puis la Champion Zone.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundPlayableCard>
     */
    public function of(Boardgame $board, int $seatIndex, array $base): array
    {
        return $this->verdicts($board, $seatIndex, $base)['plays'];
    }

    /**
     * Ce que ce siège peut jouer, **avec ce qui n'est pas offert et pourquoi**.
     *
     * <a id="verdicts"></a>
     * Demande de Raulnet (2026-08-16) : « je ne peux pas jouer `Overzealous Fan` et rien ne me dit
     * pourquoi ». Les quatre `continue` d'`among()` sont exactement cette réponse, et ils la
     * jetaient — `of()` ne rendait que ce qui avait survécu. Ils la rendent désormais
     * (`UnplayableHandCard`), et `of()` est ce même passage dont on ne garde qu'une moitié.
     *
     * **Un seul passage pour les deux moitiés, et c'est le point** : compter « pourquoi » ailleurs
     * qu'où l'on décide « quoi » ferait deux lectures de la même main, qui divergeraient sur la
     * carte qu'un joueur regarde justement de près.
     *
     * <a id="deux-origines"></a>
     * ## Deux zones balayées, la main PUIS la Champion Zone (420.1.a)
     *
     * ```
     * 420.1.a. By default, a player can only Play cards from their hand or their Chosen Champion
     *          zone.
     * ```
     *
     * Le Chosen Champion est une **unité** (103.3.a.2) : il a donc une sorte de Chain Item (351.1),
     * un texte à compiler (340.1), un coût à couvrir (445) et ses Locations (355.2.a) — la cascade
     * d'`among()` s'applique telle quelle, et c'est le point d'avoir un seul passage.
     *
     * **L'ORDRE est une décision nommée et arbitraire** (cadrage de la sous-tranche 5.1.4, task-19,
     * 2026-08-19) : la main d'abord, ce qui fait de la liste d'avant un **préfixe** de celle-ci et
     * donne à `FirstPlayThenFirstMovePolicy` (« la première offerte », `#aveu`) le comportement de
     * vider sa main avant de jouer son champion. C'est un aveu de plus dans un nom qui en porte
     * déjà trois, jamais une stratégie — et l'inverser ne demanderait qu'une ligne le jour où une
     * mesure le justifierait.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return array{plays: list<RiftboundPlayableCard>, unplayable: list<UnplayableHandCard>}
     */
    public function verdicts(Boardgame $board, int $seatIndex, array $base): array
    {
        $player = $board->player($seatIndex);

        $verdicts = $this->among($board, $seatIndex, $base, [
            ...$player->hand->cards(),
            // 108.3.d — « *The Chosen Champion can be played from here as normal, following the
            // rules of Playing a Card.* » Voir `#deux-origines` pour l'ordre.
            ...$player->championZone->cards(),
        ]);

        // 356.1.a / 366.2.a (task-206) — la SECONDE forme d'une carte de la main ou de la Champion Zone, sous un coût
        // qu'un fait du tour ouvre (`#une-forme-ouverte-par-le-tour`).
        $opened = $this->underAnOpenedCost($board, $seatIndex, $base, [...$player->hand->cards(), ...$player->championZone->cards()]);
        $openedIds = array_map(static fn (RiftboundPlayableCard $play): string => $play->instanceId, $opened);

        return [
            // 829.1.b — le Trash vient EN DERNIER, pour la raison qui met déjà la Champion Zone
            // après la main (`#deux-origines`) : la liste d'avant reste un **préfixe** de celle-ci,
            // donc `FirstPlayThenFirstMovePolicy` (« la première offerte ») garde exactement le
            // comportement qu'elle avait.
            // 811.1.b — la face cachée vient EN DERNIER, pour la raison qui met déjà le Trash
            // après la Champion Zone (`#deux-origines`) : la liste d'avant reste un **préfixe** de
            // celle-ci, donc `FirstPlayThenFirstMovePolicy` garde exactement son comportement.
            'plays' => [
                ...$verdicts['plays'],
                ...$this->fromTrash($board, $seatIndex, $base),
                ...$this->fromFacedown($board, $seatIndex, $base),
                // 420.1.a / 317 (task-210) — le Bannissement, EN DERNIER pour la raison du Trash (`#le-bannissement-ouvert`).
                ...$this->fromBanishment($board, $seatIndex, $base),
                // `#une-forme-ouverte-par-le-tour` — EN DERNIER, pour la raison qui y met déjà le Trash : la liste
                // d'avant reste un préfixe de celle-ci.
                ...$opened,
            ],
            // 420.1.a / `.agent/routing.md` — **AUCUN verdict pour le Trash**, et c'est une
            // décision et non un oubli (`#pas-de-verdict-au-trash`). Une carte qu'une forme OUVERTE rend jouable
            // n'est pas « injouable » : son verdict de forme imprimée est retiré.
            'unplayable' => array_values(array_filter(
                $verdicts['unplayable'],
                static fn (UnplayableHandCard $card): bool => !in_array($card->instanceId, $openedIds, true),
            )),
        ];
    }

    /**
     * <a id="une-forme-ouverte-par-le-tour"></a>
     * **356.1.a / 366.2.a — les cartes de la main et de la Champion Zone qu'un fait du tour rend jouables sous un
     * AUTRE coût** (task-206, `Jhin, Meticulous Killer` : « *If you've spent [4] or more to play a spell this
     * turn, you may play me for [Mind]* »).
     *
     * Une SECONDE forme de la même instance, à côté de l'imprimée : sa provenance est le registre du tour
     * ({@see FormProvenance} `#trois-provenances`), et c'est elle que l'identifiant écrit (`play:{id}@turn`) et
     * que `find()` reconnaît. La condition est relue à chaque offre ; une condition fausse n'est pas un verdict,
     * c'est l'absence de question (`#pas-de-verdict-au-trash`). La cascade d'`among()` s'applique telle quelle sur
     * le coût qui remplace l'imprimé (356.1.a, puis la 356.3 et la 356.4 dessus).
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param list<CardInstance> $candidates
     *
     * @return list<RiftboundPlayableCard>
     */
    private function underAnOpenedCost(Boardgame $board, int $seatIndex, array $base, array $candidates): array
    {
        [$cards, $costs, $kinds, $provenances] = [[], [], [], []];

        foreach ($candidates as $card) {
            $opened = $this->effects->openedAlternateCostOf($card->cardId);

            if ($opened === null || !$opened->condition->isSatisfiedBy($board, $seatIndex, $card->instanceId)) {
                continue;
            }

            $cards[] = $card;
            $costs[$card->instanceId] = $opened->cost;
            $kinds[$card->instanceId] = AlternatePlayCost::OpenedThisTurn;
            $provenances[$card->instanceId] = FormProvenance::turn();
        }

        return $cards === []
            ? []
            : $this->among($board, $seatIndex, $base, $cards, $costs, alternateKinds: $kinds, provenances: $provenances)['plays'];
    }

    /**
     * **829.1.b — les sorts du Trash que ce siège peut jouer pour leur `[Flow]`.**
     *
     * <a id="troisieme-origine"></a>
     * ## Pourquoi ce n'est PAS une troisième zone dans le balayage de `verdicts()`
     *
     * ```
     * 829.1.b.  "You may play this from your trash for its flow cost. Then banish it."
     * 108.2.d.  Cards in a player's Trash are Public Information.
     * ```
     *
     * Une carte de la main ou de la Champion Zone est **candidate parce qu'elle y est** : la 420.1.a
     * l'autorise par défaut, et tout ce que la cascade d'`among()` écarte est un obstacle qu'un
     * joueur peut vouloir lire. Une carte du Trash n'est candidate que si un **texte** l'autorise,
     * donc la boucle commence par écarter les 1 165 cartes du corpus qui n'ont pas de `[Flow]` — et
     * les écarter n'est pas un verdict, c'est l'absence de question.
     *
     * <a id="pas-de-verdict-au-trash"></a>
     * **AUCUNE carte du Trash ne porte d'`unplayable`**, et c'est la stance de `.agent/routing.md`
     * (« *un geste sans verdict est absent, jamais grisé sous un motif fabriqué* ») : il n'existe de
     * verdicts que pour la main, le Chosen Champion et une activation restreinte. Une carte à
     * `[Flow]` que le pool ne couvre pas a donc ses `gestures` **vides**, comme n'importe quelle
     * autre carte du Trash — ce que ça coûte à l'écran est une remontée au design
     * (`src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash`), pas un champ fabriqué ici.
     *
     * **Le coût est ALTERNATIF et non additionnel** (829.1.c.1) : il remplace l'imprimé, puis la
     * 356.3 et la 356.4 s'appliquent **dessus** — un seul site les applique (`CostResolver`
     * `#un-seul-site`), et c'est ce qui garde `#jamais-deux-listes` vrai sur un nombre.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundPlayableCard>
     */
    private function fromTrash(Boardgame $board, int $seatIndex, array $base): array
    {
        $cards = [];
        $costs = [];

        foreach ($board->player($seatIndex)->trash->cards() as $card) {
            $cost = $this->effects->flowCostOf($card->cardId)
                ?? $this->grantedFlowCostOf($board, $card)
                ?? $this->legionCostOf($board, $seatIndex, $card)
                ?? $this->permittedCostOf($board, $seatIndex, $card);

            if ($cost === null) {
                continue;
            }

            $cards[] = $card;
            $costs[$card->instanceId] = $cost;
        }

        return $cards === []
            ? []
            : $this->among($board, $seatIndex, $base, $cards, $costs)['plays'];
    }

    /**
     * <a id="un-flow-accorde"></a>
     * **829 / 479.3 — le `[Flow]` qu'un effet a ACCORDÉ à cette carte du Trash** (`Kennen, Storm of
     * Shuriken`, task-198), ou `null`. Le coût est « *equal to its cost* » : le coût IMPRIMÉ de la carte,
     * relu ici par le site qui lit déjà l'imprimé (`baseCostOf()`), et qui REMPLACE le coût de base comme
     * un Flow imprimé (829.1.c.1).
     */
    private function grantedFlowCostOf(Boardgame $board, CardInstance $card): ?CardCost
    {
        if (!$this->hasGrantedFlow($board, $card->instanceId)) {
            return null;
        }

        return $this->baseCostOf($this->hands->describe([$card])[0], null);
    }

    /** `#un-flow-accorde` — un effet actif accorde-t-il `[Flow]` à cette instance ? */
    private function hasGrantedFlow(Boardgame $board, string $instanceId): bool
    {
        foreach ($board->activeEffectsOn($instanceId) as $effect) {
            if ($effect->keyword === AlternateCostKeyword::Flow) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="le-trash-ouvert"></a>
     * **420.1.a / 366.1 — le coût IMPRIMÉ d'une carte du Trash qu'un objet du Board ouvre au jeu** (« *You may play
     * cards from your trash* », `Endless Riches`, task-202), ou `null` quand aucun objet que ce siège contrôle ne
     * porte la permission. Le coût est l'imprimé (`baseCostOf()`, le site qui le lit déjà), et la 356 s'applique
     * dessus comme depuis la main. Le Flow et la Legion passent AVANT : une carte qui porte son propre coût du
     * Trash est offerte pour lui — un geste par carte (`#pas-de-verdict-au-trash`).
     */
    private function permittedCostOf(Boardgame $board, int $seatIndex, CardInstance $card): ?CardCost
    {
        return $this->trashOpened($board, $seatIndex)
            ? $this->baseCostOf($this->hands->describe([$card])[0], null)
            : null;
    }

    /** `#le-trash-ouvert` — un objet du Board que ce siège contrôle porte-t-il la permission ? */
    private function trashOpened(Boardgame $board, int $seatIndex): bool
    {
        $player = $board->player($seatIndex);
        $objects = [...$player->base->cards(), ...$player->legendZone->cards()];

        foreach ($board->battlefields() as $battlefield) {
            $objects = [...$objects, ...$battlefield->units->cards()];
        }

        foreach ($objects as $object) {
            if ($object->controllerIndex() === $seatIndex && $this->effects->opensTrashToPlay($object->cardId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * **366.1 / 812.1.c — le coût d'une Legion Ability qui ouvre le Trash** (`Undying Legion`,
     * task-179), ou `null` quand la carte n'en porte pas ou que la condition ne tient pas : une
     * AUTRE carte finalisée par ce siège ce tour, relue au registre du tour
     * ({@see AlternatePlayCost} `#legion`). Une condition fausse n'est pas un verdict — c'est
     * l'absence de question, `#pas-de-verdict-au-trash`.
     */
    private function legionCostOf(Boardgame $board, int $seatIndex, CardInstance $card): ?CardCost
    {
        $cost = $this->effects->legionTrashCostOf($card->cardId);

        return $cost !== null && (new AnotherCardFinalizedThisTurn())->isSatisfiedBy($board, $seatIndex, $card->instanceId)
            ? $cost
            : null;
    }

    /**
     * **811.1.b — les cartes CACHÉES que ce siège peut jouer.**
     *
     * ```
     * 811.1.b. … Beginning on the next turn, this gains [Reaction] and you may play this, ignoring
     *          its base cost.
     * 811.1.d.1. A hidden permanent must be played to that battlefield.
     * 811.1.d.1.a. This includes hidden gear, and overrides the normal restriction that gear have
     *          in only being allowed to be played to base.
     * 107.3.c. Cards can only be placed in or occupy the Facedown Zone if the controller of the
     *          card also controls the associated Battlefield.
     * ```
     *
     * <a id="cinquieme-origine"></a>
     * ## La CINQUIÈME origine, et elle est conditionnelle comme les deux précédentes
     *
     * Une carte de la main ou de la Champion Zone est candidate **parce qu'elle y est** (420.1.a) ;
     * une carte cachée ne l'est que si **deux** faits tiennent, et c'est la 811.1.b qui les écrit :
     * le lieu est contrôlé (107.3.c, sans quoi le Cleanup l'aurait retirée — 107.3.d) et le tour
     * d'arrivée est **antérieur** au tour courant (« *beginning on the next turn* », schéma 1.50).
     * Une carte cachée ce tour-ci n'est donc pas offerte, et ce n'est pas un verdict — c'est
     * l'absence de question, la stance de `#pas-de-verdict-au-trash`.
     *
     * <a id="la-destination-est-forcee"></a>
     * ## La destination est FORCÉE, et c'est l'ORIGINE qui la pose
     *
     * `locations` vaut **exactement** `[battlefield:{n}]` — le lieu où la carte était cachée —, pour
     * un gear (811.1.d.1.a) comme pour une unité, et **même pour un sort**. La 355.2.a n'entre pas :
     * ce n'est ni un accord de passive (task-93) ni une permission de mot-clef (822.1.b) mais une
     * borne que la règle pose sur l'ACTE, donc `locationsFor()` n'est pas appelée du tout.
     *
     * **Un sort la porte aussi, et ce n'est pas un abus** : la 811.1.d borne les choix faits en
     * jouant depuis Hidden, et l'item doit se souvenir d'où il vient pour qu'une reprise (445.2.a)
     * le rende à la bonne Facedown Zone — la 107.3.a en associe une à **chaque** Battlefield.
     * `PlayCard::begin()` inscrit déjà une Location sur tout item, sort compris.
     *
     * **La 054.1 s'applique quand même** : « *Can't beats Can* » précède tout accord, donc une
     * passive qui interdit ce lieu à cette carte retire la seule case et rien n'est offert.
     *
     * <a id="le-cout-est-derive"></a>
     * ## Le coût n'est pas passé, il se DÉRIVE de l'origine
     *
     * `costOf()` lit `playedFrom` (420.1.a) et le site unique du Total Cost applique la 356.1.b sur
     * une origine `facedown_zone` ({@see CostResolver} `#le-cout-dune-cachee`). C'est ce qui fait
     * qu'un item resté **Pending** le temps d'une cible se relit au bon prix par `pending()`, qui
     * rebâtit le coût depuis la CARTE — le trou que {@see \App\Plugin\Riftbound\Game\Play\LimitedPlay}
     * `#le-perimetre` nomme pour la 420.3.b et que l'origine referme ici.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundPlayableCard>
     */
    private function fromFacedown(Boardgame $board, int $seatIndex, array $base): array
    {
        $cards = [];
        $at = [];

        foreach ($board->battlefields() as $index => $battlefield) {
            // 107.3.c — une carte de ce siège n'occupe que la zone d'un lieu qu'il contrôle.
            if ($battlefield->controllerIndex() !== $seatIndex) {
                continue;
            }

            foreach ($battlefield->facedownZone->cards() as $card) {
                // 811.1.b — « *beginning on the NEXT turn* ». `null` ne passe pas : une carte d'une
                // Facedown Zone porte toujours son tour (schéma 1.50, la relecture LÈVE sinon).
                if ($card->hiddenAtTurn() === null || $card->hiddenAtTurn() >= $board->turnNumber()) {
                    continue;
                }

                // 054.1 — « *Your opponents' [Hidden] cards can't be revealed here* » (`Noxus
                // Saboteur`, task-144) : un geste retiré n'est pas offert, et il n'a aucun verdict —
                // la stance d'une carte cachée ce tour-ci (`PlayPermissions`
                // `#jouer-depuis-la-face-cachee-ici`).
                if ($this->playPermissions->forbidsFromFacedown($board, $seatIndex, $card, $index)) {
                    continue;
                }

                $cards[] = $card;
                $at[$card->instanceId] = $index;
            }
        }

        return $cards === []
            ? []
            : $this->among($board, $seatIndex, $base, $cards, facedownAt: $at)['plays'];
    }

    /**
     * <a id="le-bannissement-ouvert"></a>
     * **420.1.a / 317 — les cartes du Bannissement que ce siège peut jouer** (task-210 — « *banish the top card of
     * your Main Deck. Until your next Ending Phase, you may play that card. (You still pay its costs.)* »,
     * `Runeblade Anvil`, `Akali, Brash`).
     *
     * La 428.4.a ne fait du Bannissement l'origine de personne ; ce qui l'ouvre ici est la permission qu'un effet a
     * posée sur UNE carte, pour UN siège ({@see CardInstance} `#jouable-depuis-le-bannissement`), et qui tombe au
     * début de l'Ending Phase de ce siège (`RiftboundTurnEngine` `#la-fenetre-se-ferme`). Le coût est l'imprimé — la
     * cascade d'`among()` s'y applique comme depuis la main (356) —, et une carte sans permission n'est pas un
     * verdict : c'est l'absence de question (`#pas-de-verdict-au-trash`). Tous les Bannissements sont lus, parce que
     * la carte est dans celui de son PROPRIÉTAIRE (428.1, 108.6.a) et la permission nomme celui qui joue.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<RiftboundPlayableCard>
     */
    private function fromBanishment(Boardgame $board, int $seatIndex, array $base): array
    {
        [$cards, $banished] = [[], []];

        foreach ($board->players() as $owner) {
            foreach ($owner->banishment->cards() as $card) {
                if ($card->playableFromBanishmentBy() === $seatIndex) {
                    $cards[] = $card;
                    $banished[$card->instanceId] = true;
                }
            }
        }

        return $cards === []
            ? []
            : $this->among($board, $seatIndex, $base, $cards, banished: $banished)['plays'];
    }

    /**
     * `pending()` lu pour le CONTRÔLEUR de l'item, avec SA Base — ce qu'un appelant qui répond pour
     * un autre siège n'a pas sous la main (`RiftboundPlayCardAction` `#un-mode-a-un-autre-siege`).
     */
    public function pendingForItsController(Boardgame $board): ?RiftboundPlayableCard
    {
        $item = $board->chain()->oldestPending();

        if ($item === null) {
            return null;
        }

        return $this->pending($board, $item->controllerIndex, $this->baseView->of($board, $item->controllerIndex));
    }

    /**
     * La carte que le **Pending Chain Item** de ce siège est en train de jouer, avec les façons de
     * payer son coût telles qu'elles sont *maintenant*.
     *
     * Elle est relue plutôt que mémorisée dans l'item, et c'est le même choix qu'ailleurs : le coût
     * vient du corpus et les options sont une fonction pure du plateau, donc les recalculer rend la
     * même réponse et ne peut pas se désynchroniser d'un snapshot. Ce que l'item garde, c'est ce
     * qu'aucun calcul ne retrouve — le choix déjà fait (355.15).
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     */
    public function pending(Boardgame $board, int $seatIndex, array $base): ?RiftboundPlayableCard
    {
        $item = $board->chain()->oldestPending();

        if ($item === null || $item->controllerIndex !== $seatIndex) {
            return null;
        }

        // 393 — un item RETARDÉ est Pending comme un autre et n'a AUCUNE carte sur la Chain :
        // `null` y est la réponse que la suite traite déjà ({@see ChainItem} `#sans-source`).
        $card = $item->instanceId === null ? null : $board->chain()->zone->find($item->instanceId);

        if ($card === null) {
            return null;
        }

        $limited = $this->limitedTermsOf($board, $item);
        $limitedCosts = $limited === null ? [] : [$card->instanceId => $limited];
        // <a id="la-pendante-cachee"></a>
        // 811.1.b / 811.6 (task-176) — une carte jouée depuis sa Facedown Zone se RELIT comme elle a été offerte :
        // depuis ce Battlefield, avec `[Reaction]` et pour [0]. Relue comme depuis la main, une cachée qui cible
        // cessait d'être jouable dès sa cible désignée (« *stopped being playable mid-choice* ») — trouvé par la
        // mesure de sortie de la task-176, le premier siège CPU qui cache (`Rumble Champion Deck`, graine 5).
        $hiddenAt = $item->hiddenAt();
        $battlefield = $item->origin === ZoneId::FacedownZone && $hiddenAt !== null
            ? PlayLocation::fromId($hiddenAt)->battlefieldIndex()
            : null;
        $facedownAt = $battlefield === null ? [] : [$card->instanceId => $battlefield];
        // 356.1.a / 355.15 (task-206) — une carte jouée sous un coût que le tour OUVRAIT se relit sous ce coût, sans
        // reposer la condition : la forme est un choix de l'étape 2 (`#une-forme-ouverte-par-le-tour`).
        $opened = $this->openedCostOfItem($item, $card->cardId);
        $playable = $this->among(
            $board,
            $seatIndex,
            $base,
            [$card],
            $opened === null ? [] : [$card->instanceId => $opened],
            facedownAt: $facedownAt,
            limitedCosts: $limitedCosts,
            alternateKinds: $opened === null ? [] : [$card->instanceId => AlternatePlayCost::OpenedThisTurn],
            provenances: $opened === null ? [] : [$card->instanceId => FormProvenance::turn()],
        )['plays'][0] ?? null;

        // 356.2.b.1 — ce que l'étape 2 a DÉCLARÉ, relu sur l'item et jamais redérivé : une
        // déclaration est un choix (355.15), donc rien du plateau ne la retrouve. Sans elle, un
        // paiement en deux temps (445) repaierait l'imprimé et l'unité entrerait épuisée
        // ({@see AdditionalCost} `#declare-jamais-derive`).
        $declared = AdditionalCost::declaredOn($item)[0] ?? null;
        $instances = $item->choice(ChainItem::REPEAT_INSTANCES);
        $amount = $item->choice(ChainItem::CHOSEN_AMOUNT);

        // 820.1.c.2 (task-206) — une combinaison d'instances se relit par sa clef (`#les-combinaisons-de-repeat`).
        // 204.2 (task-220) — un montant déclaré aussi (`#un-montant-par-forme`).
        return $playable?->withDeclared(
            $declared,
            match (true) {
                $declared === AdditionalCost::Repeat && is_array($instances) && $instances !== [] => AdditionalCost::repeatForm(array_values(array_map(intval(...), $instances))),
                $declared === AdditionalCost::Amount && is_int($amount) => AdditionalCost::amountForm($amount),
                default => null,
            },
        );
    }

    /** `#une-forme-ouverte-par-le-tour` — le coût OUVERT sous lequel cet item a été joué, ou `null`. */
    private function openedCostOfItem(?ChainItem $item, string $cardId): ?CardCost
    {
        return $item?->alternateCost === AlternatePlayCost::OpenedThisTurn
            ? $this->effects->openedAlternateCostOf($cardId)?->cost
            : null;
    }

    /**
     * <a id="les-termes-dune-frame"></a>
     * **420.3.b — les termes qu'une résolution PARQUÉE impose au sort qu'elle a joué** (task-161,
     * `PlayCard` `#un-sort-joue-en-resolution`), ou `null`.
     *
     * Rien ne les stocke : la frame en tête nomme ce sort (`awaitsChainItem`) et le rang du pas qui
     * l'a joué, l'item extérieur est encore sur la Chain, et son effet se RECOMPILE — le `play` de
     * ce rang porte le prix (« *without paying its Energy cost* », 356.1.b.2). Sans frame, la carte
     * est jouée par son contrôleur et paie son imprimé.
     */
    private function limitedTermsOf(Boardgame $board, ChainItem $item): ?\App\Plugin\Riftbound\Game\Play\LimitedPlayCost
    {
        $head = $board->suspendedResolution();

        if ($head === null || $item->instanceId === null || $head->awaitsChainItem !== $item->instanceId) {
            return null;
        }

        foreach ($board->chain()->items() as $outer) {
            $address = $outer->instanceId === $head->instanceId ? $outer->effectAddress($board) : null;

            if ($address === null) {
                continue;
            }

            $effect = $this->effects->compileAt($address, $outer->delayedStepIndex)->effect;

            $terms = ($effect?->steps[$head->stepIndex] ?? null)?->limitedPlayStep()?->play?->cost;

            // 808.1.d.3 (task-165) — une remise égale à la Might NOTÉE au paiement se lit sur l'item
            // qui résout (`LimitedPlayCost` `#une-remise-notee`).
            return $terms?->reductionNotedAt === null ? $terms : $terms->withNotedMight($outer->notedMight($terms->reductionNotedAt));
        }

        return null;
    }

    /**
     * Le cascade qui décide **et** qui explique — chaque sortie est nommée plutôt que muette.
     *
     * L'ordre des quatre refus est celui du Process of Play et pas une préférence : la sorte de
     * Chain Item (351), le texte (340.1), le coût (445), les cibles (355.8). C'est aussi l'ordre
     * dans lequel `UnplayableLayer` les publie (`#ordre`) — une carte bloquée à plusieurs couches
     * porte la **première** que le moteur rencontre, jamais la « plus importante ».
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param list<CardInstance> $cards
     * @param array<string, CardCost> $alternateCosts 829.1.c.1 — par instance, le coût qui REMPLACE
     *                                                l'imprimé ; vide pour la main et la Champion Zone
     * @param array<string, int> $facedownAt 811.1.b — par instance, le Battlefield où la carte est
     *                                                CACHÉE ; vide pour toutes les autres origines
     * @param array<string, \App\Plugin\Riftbound\Game\Play\LimitedPlayCost> $limitedCosts 420.3.b —
     *                                                par instance, `#les-termes-dune-frame`
     * @param array<string, AlternatePlayCost> $alternateKinds 356.1.a (task-206) — par instance, POUR QUOI un coût
     *                                                alternatif est offert quand l'appelant le sait déjà
     * @param array<string, FormProvenance> $provenances 356.1.a (task-206) — par instance, la provenance de la
     *                                                forme (`RiftboundPlayableCard` `#la-provenance`)
     * @param array<string, true> $banished 420.1.a (task-210) — les instances offertes depuis le Bannissement
     *                                                (`#le-bannissement-ouvert`) ; vide pour toute autre origine
     *
     * @return array{plays: list<RiftboundPlayableCard>, unplayable: list<UnplayableHandCard>}
     */
    private function among(
        Boardgame $board,
        int $seatIndex,
        array $base,
        array $cards,
        array $alternateCosts = [],
        array $facedownAt = [],
        array $limitedCosts = [],
        array $alternateKinds = [],
        array $provenances = [],
        array $banished = [],
    ): array {
        $player = $board->player($seatIndex);
        $sources = $this->sourcesOn($base);

        $playable = [];
        $unplayable = [];
        foreach ($this->hands->describe($cards) as $card) {
            $instanceId = (string) $card['instanceId'];
            $kind = $this->kindOf($card);
            if ($kind === null) {
                // 351 — aucune sorte de Chain Item : un Gear (148.1.a.1), un token (179). Le détail
                // porte les classifications du corpus, seule chose qui distingue les deux cas.
                $unplayable[] = UnplayableHandCard::because(
                    $instanceId,
                    UnplayableReason::NotPlayableFromHand,
                    implode(',', array_map(strval(...), $card['types'] ?? [])) ?: null,
                );

                continue;
            }

            // <a id="un-droit-retire"></a>
            // 054.1 (schéma 1.54, task-145) — ce JOUEUR s'est vu retirer le droit de jouer cette
            // carte ce tour-ci (`Player::forbiddenToPlay()`, le lecteur unique). Lu ici, dans la
            // cascade commune à la main, à la Champion Zone, au Trash et à la face cachée : « *can't
            // play cards* » ne distingue aucune zone.
            $forbidden = $player->forbiddenToPlay(array_values(array_map(strval(...), $card['types'] ?? [])));
            if ($forbidden !== null) {
                $unplayable[] = UnplayableHandCard::because($instanceId, UnplayableReason::PlayForbidden, $forbidden->value);

                continue;
            }

            // <a id="le-sort-nomme"></a>
            // 054.1 / 762 (task-204) — « *opponents can't play spells with that name* » : le lecteur unique
            // (`PermissionRestrictions` `#le-sort-nomme`), la même cascade pour toute zone d'où l'on joue.
            $instance = $board->findCard($instanceId);
            if ($instance !== null && $this->playPermissions->forbidsTheNamedSpell($board, $seatIndex, $instance)) {
                $unplayable[] = UnplayableHandCard::because($instanceId, UnplayableReason::PlayForbidden, PassivePermission::PlayNamedSpells->value);

                continue;
            }

            // 340.1 — tout le texte doit être exécutable, sinon la carte n'est pas offerte du tout
            // (`RefusalCode::EffectNotExecutable` `#tout-ou-rien`).
            $compilation = $this->effects->compile((string) $card['cardId']);
            if (!$compilation->isExecutable) {
                $unplayable[] = UnplayableHandCard::notExecutable($instanceId, $compilation);

                continue;
            }

            // 356.2.a.1 — un coût additionnel OBLIGATOIRE entre dans le prix OFFERT : il ne se
            // déclare pas, donc la forme nue EST la forme qui le paie.
            $cardAdditional = $this->effects->cardAdditionalCostOf((string) $card['cardId']);
            $mandatory = $cardAdditional !== null && !$cardAdditional->optional;

            // 204.2.a / 403.3 (task-156) — « *must be paid to finalize* » : un coût OBLIGATOIRE dont
            // la désignation n'a aucune candidate (`Cruel Patron` sans unité amie) rend la carte
            // injouable, exactement comme un pool qui ne couvre pas. Une carte déjà sur la Chain a
            // PAYÉ sa désignation (`pending()` la relit ici) : l'objet tué n'est plus là, et la
            // question ne se repose pas.
            if ($mandatory && $board->chain()->zone->find($instanceId) === null
                && !$this->targets->costDesignations($board, $seatIndex, $cardAdditional->costs)
            ) {
                $unplayable[] = UnplayableHandCard::because($instanceId, UnplayableReason::CostNotPayable);

                continue;
            }
            $cost = $this->costOf(
                $board,
                $seatIndex,
                $card,
                alternate: $alternateCosts[$instanceId] ?? null,
                declaresAdditional: $mandatory,
                limited: $limitedCosts[$instanceId] ?? null,
            );

            // 377.2.b — CE que ce paiement paie, pour que les poches fléchées du pool comptent ou
            // non ({@see Payable} `#ce-quon-paie`). Une poche « *only to play spells* » entre dans
            // la couverture d'un sort et pas dans celle d'une unité.
            $payable = $this->playingPayable($board, $card);

            $options = $this->solver->options(
                $cost,
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
            );
            // <a id="la-forme-declaree-seule"></a>
            // 356.1.b / 356.4.f (task-151) — une carte dont SEULE la forme déclarée est payable :
            // « *spend a buff … If you do, ignore this spell's cost* » (`Wallop`) coûte 0 quand la
            // forme nue en coûte 2. La carte reste offerte, sa forme nue non (`options` vide,
            // {@see RiftboundTurnActions} ne l'énumère pas), et le budget de ciblage lit le total
            // de la forme qu'on peut réellement payer.
            $budgetCost = $cost;
            $declaredOnly = $options === []
                ? $this->declaredOnlyTotal($board, $seatIndex, $card, $cardAdditional, $alternateCosts[$instanceId] ?? null, $payable, $sources)
                : null;
            // 356.4.a (task-219) — la remise qu'un objet du Board OFFRE à cette carte (`#une-remise-offerte`) : une
            // forme déclarée de plus, qui peut être la seule payable.
            $discount = $this->offeredDiscount(
                $board,
                $seatIndex,
                $card,
                $alternateCosts[$instanceId] ?? null,
                $limitedCosts[$instanceId] ?? null,
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
            );
            $declaredOnly ??= $options === [] ? $discount['total'] ?? null : null;

            if ($declaredOnly !== null) {
                $budgetCost = $declaredOnly;
            }

            if ($options === [] && $declaredOnly === null) {
                // Le solveur rend la liste vide dans DEUX cas que rien ne distinguait, et le joueur
                // n'en tire pas la même conséquence : un coût illisible (163.2, `CardCost`
                // `#domaine`) ne s'ouvrira jamais de la partie, un coût simplement impayé s'ouvre
                // en préparant une rune. C'est le seul endroit qui tient les deux.
                $unplayable[] = UnplayableHandCard::because($instanceId, $cost->isRepresentable()
                    ? UnplayableReason::CostNotPayable
                    : UnplayableReason::CostNotRepresentable);

                continue;
            }

            // 355.8 — « *valid choices must be made for all targets* » : une instruction sans cible
            // légale rend la carte injouable **maintenant**, et ce refus-là s'ouvrira dès qu'une
            // unité arrivera sur le plateau. Lu ici plutôt qu'après avoir posé l'item, pour la
            // raison de `PlayCard` `#avant` — la 358.5 dit « défaire », ce moteur préfère ne pas
            // faire (`RiftboundTargetChoice` `#aucune`).
            // 809.1.c / ⚖️ n°2 — le budget dit ce qu'un surcoût de Deflect laisse payable, donc une
            // cible trop chère n'est pas une cible (`RiftboundTargetView` `#trop-chere`). Une carte
            // dont **aucune** combinaison de cibles n'est payable tombe donc ici, sous la 355.8 :
            // c'est la 358.2 qui la refuse, mais c'est le ciblage qui n'a plus de réponse.
            $budget = new DeflectBudget(
                $this->solver,
                $budgetCost,
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
            );

            $hiddenAt = $facedownAt[$instanceId] ?? null;

            // 811.1.d — « *A card cannot be played from Hidden if it is a spell with no valid
            // targets under these restrictions* » : la 355.8 est lue SOUS la borne du Battlefield
            // ({@see RiftboundTargetView} `#la-borne-dune-carte-cachee`), donc une carte cachée
            // dont aucune cible n'est à ce lieu n'est pas offerte.
            $bound = $hiddenAt === null ? null : RiftboundCardLocator::at(ZoneId::Battlefield, $hiddenAt);

            if (!$this->targets->satisfiable($board, $seatIndex, (string) $card['cardId'], $budget, $bound)) {
                $unplayable[] = UnplayableHandCard::because($instanceId, UnplayableReason::NoLegalTarget);

                continue;
            }

            $types = $card['types'] ?? [];
            // 811.1.d.1 / 811.1.d.1.a — la destination d'une carte jouée depuis la face cachée est
            // FORCÉE au lieu où elle était cachée, et `locationsFor()` n'est pas appelée du tout
            // (`#la-destination-est-forcee`). La 054.1 reste lue : `allowed()` filtre en sortie.
            // 811.1.d.1 levée (task-218) — « *(even from face down)* » (`PlayPermissions::liftsFacedownLocation()`).
            $instance = $board->findCard($instanceId);
            $locations = $hiddenAt === null
                || ($instance !== null && $this->playPermissions->liftsFacedownLocation($board, $seatIndex, $instance))
                ? $this->locationsFor($board, $seatIndex, $card)
                : $this->allowed(
                    $board,
                    $seatIndex,
                    (string) $card['cardId'],
                    in_array(self::UNIT_TYPE, $types, true),
                    [PlayLocation::battlefield($hiddenAt)],
                );

            // 355.2 / 054.1 — « *choose a valid Location* » : une carte qui ENTRE sur le Board et
            // dont une passive a retiré toutes les cases n'a pas de coup, et l'offrir produirait la
            // « carte cliquable et refusée » que `RiftboundSeatOffer` `#filtre` existe pour
            // empêcher. Un SORT n'entre nulle part (359.3.d) et sa liste vide est sa réponse
            // normale : la question ne se pose que pour une unité ou un Gear
            // (`#le-gear-a-change-de-cote`).
            // 811.1.b — une carte CACHÉE dont la 054.1 a retiré la seule case n'est pas offerte et
            // ne porte **aucun verdict**, la stance de `#pas-de-verdict-au-trash` : il n'existe de
            // verdicts que pour la main, le Chosen Champion et une activation restreinte.
            if ($locations === [] && $hiddenAt !== null) {
                continue;
            }

            if ($locations === [] && (in_array(self::UNIT_TYPE, $types, true) || in_array(self::GEAR_TYPE, $types, true))) {
                $unplayable[] = UnplayableHandCard::because($instanceId, UnplayableReason::NoLegalLocation);

                continue;
            }

            $additional = $this->declarableAdditionalCosts(
                $card,
                // 805 / 420.1.a (task-164) — l'origine du jeu, pour un `[Accelerate]` ACCORDÉ
                // (`PlayPermissions` `#accelerer-hors-de-la-main`).
                $this->playPermissions->grantsAccelerate($board, $seatIndex, $this->originOfPlay($board, $seatIndex, $instanceId))
                    // 805 / 391.4 (task-215) — ou par une fenêtre du tour (`CostResolver` `#un-accelerate-accorde`).
                    || $this->costs->grantsDelayedAccelerate($board, $seatIndex, $board->findCard($instanceId)),
                $cost,
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
                // 356.2.b — le TOTAL de la forme déclarée, chiffré par le site unique du Total Cost
                // et jamais par une seconde addition ici (`CostResolver`
                // `#le-cout-additionnel-dune-carte`) : un coût de CARTE écrase parfois la
                // composante de base (356.1.b) et remise parfois le reste (356.4.f).
                $this->costOf($board, $seatIndex, $card, alternate: $alternateCosts[$instanceId] ?? null, declaresAdditional: true),
                $player->xp(),
                // 423.1 / 403.3 — combien de cartes la MAIN peut défausser pour payer : la carte
                // jouée quitte la main en entrant sur la Chain (354), donc elle ne se défausse pas
                // elle-même. Une offre doit être vraie.
                max(0, $player->hand->count() - ($player->hand->find($instanceId) === null ? 0 : 1)),
                // 702.2.b — combien d'unités amies portent un buff à dépenser.
                $this->buffedUnitsOf($board, $seatIndex),
                // 429.1.a / 415.4 (task-156) — les désignations du coût de CARTE ont-elles une
                // candidate (`RiftboundTargetChoice` `#un-cout-qui-designe-a-de-quoi`).
                $cardAdditional === null || ($this->targets->costDesignations($board, $seatIndex, $cardAdditional->costs)
                    // 356.2.b.1 / 363 (task-183) — un coût OFFERT sous condition, relue à chaque offre
                    // ({@see CardAdditionalCost} `#sous-condition`).
                    && ($cardAdditional->condition?->isSatisfiedBy($board, $seatIndex, null) ?? true)),
                $this->costs->grantedRepeatCost($board, $seatIndex, $board->findCard($instanceId)),
            );

            // 820.1.c.2 / 820.3 (task-206) — plusieurs instances de `[Repeat]`, ou une qu'un objet du Board accorde :
            // l'offre les énumère en combinaisons (`#les-combinaisons-de-repeat`) à la place de la forme `repeat`.
            $repeats = $this->repeatCombinations(
                $board,
                $seatIndex,
                $card,
                $cost,
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
            );

            if ($repeats !== null) {
                $additional = [
                    'options' => [...array_diff_key($additional['options'], [AdditionalCost::Repeat->value => true]), ...$repeats['options']],
                    'written' => [...array_diff_key($additional['written'], [AdditionalCost::Repeat->value => true]), ...$repeats['written']],
                    'totals' => [...array_diff_key($additional['totals'], [AdditionalCost::Repeat->value => true]), ...$repeats['totals']],
                ];
            }

            // 204.2 / 355.16 (task-220) — « *pay any amount of Power* » : une forme par X payable (`#un-montant-choisi`).
            $amounts = $this->chosenAmounts(
                $board,
                $seatIndex,
                $cardAdditional,
                $cost,
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
            );

            if ($amounts !== null) {
                $additional = [
                    'options' => [...$additional['options'], ...$amounts['options']],
                    'written' => [...$additional['written'], ...$amounts['written']],
                    'totals' => [...$additional['totals'], ...$amounts['totals']],
                ];
            }

            // 356.2.b.1 / 355.2.b (task-206) — le coût qu'un LIEU offre à cette carte (`#le-cout-dun-lieu`).
            $offered = $this->offeredByABattlefield(
                $board,
                $seatIndex,
                $card,
                $cost,
                $sources,
                $player->spendableEnergy($payable),
                $player->spendablePower($payable),
            );

            $playable[] = new RiftboundPlayableCard(
                instanceId: (string) $card['instanceId'],
                cardId: (string) $card['cardId'],
                card: $card,
                cost: $cost,
                kind: $kind,
                options: $options,
                effect: $compilation->effect,
                // 813.1.c.1 — porté par la carte offerte plutôt que redemandé au corpus par
                // chaque lecteur : trois d'entre eux posent la question (l'énumération de la
                // fenêtre, le Process of Play qui vérifie le timing, le journal), et c'est
                // exactement le raisonnement qui fait déjà vivre `cost` et `options` ici.
                // 811.6 — « *A card that is Hidden gains Reaction **the turn after it is hidden** while
                // facedown or played from facedown* ». La lecture est SURCHARGÉE et jamais doublée (⚖️ n°2
                // de la task-28, `wouldHaveReaction()` `#reaction-conditionnelle`) : rien n'est stocké, la
                // permission se dérive de l'ÉTAT « être dans une Facedown Zone » et du tour où la carte y
                // est arrivée (schéma 1.50, task-225) — et la 811.6.a la rend PRIVÉE (ADR 0012).
                isReaction: $this->effects->wouldHaveReaction(
                    (string) $card['cardId'],
                    $board,
                    $seatIndex,
                    null,
                    hiddenAtTurn: $hiddenAt === null ? null : $board->findCard($instanceId)?->hiddenAtTurn(),
                    quickDrawnInHand: $this->playPermissions->grantsQuickDraw($board, $seatIndex, $instanceId),
                )
                    // 813.4 (task-223) — `[Reaction]` accordé en main sous une condition de source (`ReactionGrantShape`).
                    || $this->playPermissions->grantsReaction($board, $seatIndex, $instanceId),
                // 308.1.a — la même logique, pour l'autre état : un Showdown ouvre `[Action]` et
                // `[Reaction]`, un Closed State la seconde seule.
                // 308.1.a / 813.1 — la 811.6 donne `[Reaction]`, et la 813.1 l'emboîte dans
                // `[Action]` : une carte jouable en Closed State l'est dans un Showdown.
                isAction: $hiddenAt !== null || $this->effects->isAction((string) $card['cardId'])
                    // 806.4 (task-222) — `[Action]` accordé en main par une passive amie (`ActionGrantShape`).
                    || $this->playPermissions->grantsAction($board, $seatIndex, $instanceId),
                // 355.2 — porté par la carte offerte comme le coût, et pour la même raison :
                // l'énumération, le Process of Play et le journal posent tous les trois la question
                // (`RiftboundPlayableCard` `#locations`).
                locations: $locations,
                // 822.1.b — les Locations où CETTE carte aurait `[Reaction]`, et vide partout
                // ailleurs. Portée à côté de `locations` et jamais recalculée par un lecteur, pour
                // la raison qui met déjà `isReaction` ici : la fenêtre de la 338.1, le Process of
                // Play et le journal posent la même question, et deux réponses divergeraient sur
                // exactement le clic qu'un joueur remarque.
                reactionLocations: $this->reactionLocationsFor($board, $seatIndex, $card, $locations),
                // 822.1.a — ce que `PlayCard` recevra pour appliquer la 355.2.b et relire la 822.3.
                carriesAmbush: $this->ambushes($board, $seatIndex, $card),
                // 359.2.d — porté à côté de `locations` et pour la même raison qu'`isReaction` :
                // le moteur (`Game/`) est une fonction pure d'un plateau et ne lit aucun corpus,
                // donc ce que la CARTE est lui arrive en argument, comme le `CardCost` et
                // `carriesAmbush` avant lui (`RiftboundPlayableCard` `#enters-ready`).
                isNonUnitGear: $this->isNonUnitGear($card),
                // 356.2.b / 805.2 — les coûts additionnels OPTIONNELS déclarables ici et maintenant
                // (`#accelerate`), et les façons de payer chaque total.
                additionalCosts: [
                    ...array_values(array_unique(
                        array_map(static fn (string|int $form): AdditionalCost => AdditionalCost::ofForm((string) $form) ?? AdditionalCost::from((string) $form), array_keys($additional['options'])),
                        SORT_REGULAR,
                    )),
                    // 356.4.a (task-219) — `#une-remise-offerte`, déclarable à toute Location.
                    ...($discount === null ? [] : [AdditionalCost::Discount]),
                ],
                additionalOptions: [
                    ...($offered === null ? $additional['options'] : [...$additional['options'], AdditionalCost::Offered->value => $offered['options']]),
                    ...($discount === null ? [] : [AdditionalCost::Discount->value => $discount['options']]),
                ],
                // 820.1.c — le montant que la CARTE écrit, porté ici comme `cost` et `isReaction`
                // le sont : `PlayCard` est une fonction pure d'un plateau et ne lit aucun corpus,
                // donc ce que la carte dit lui arrive en argument.
                additionalWritten: $offered === null ? $additional['written'] : [...$additional['written'], AdditionalCost::Offered->value => $offered['written']],
                // 356.2 — le total chiffré par le site unique pour chaque forme déclarable
                // ({@see RiftboundPlayableCard} `#au-plus-un`).
                additionalTotals: [
                    ...($offered === null ? $additional['totals'] : [...$additional['totals'], AdditionalCost::Offered->value => $offered['total']]),
                    ...($discount === null ? [] : [AdditionalCost::Discount->value => $discount['total']]),
                ],
                // 356.2 — le coût additionnel COMPILÉ de cette carte, porté ici comme `cost` et
                // `isReaction` le sont : `PlayCard` est une fonction pure d'un plateau et ne lit
                // aucun corpus (§7.3), donc ce que la carte écrit lui arrive en argument.
                cardAdditional: $cardAdditional,
                // 829.1.c.1 — POUR QUOI cette carte est offerte. `null` partout ailleurs, et c'est
                // ce champ que `PlayCard::begin()` inscrira sur l'item pour décider de sa sortie de
                // Chain (829.1.b.1) — jamais l'origine, que trois familles partagent.
                alternateCost: match (true) {
                    !isset($alternateCosts[$instanceId]) => null,
                    isset($alternateKinds[$instanceId]) => $alternateKinds[$instanceId],
                    $this->effects->flowCostOf((string) $card['cardId']) !== null,
                    $this->hasGrantedFlow($board, $instanceId) => AlternatePlayCost::Flow,
                    $this->effects->legionTrashCostOf((string) $card['cardId']) !== null
                        && $alternateCosts[$instanceId] == $this->effects->legionTrashCostOf((string) $card['cardId'])
                        => AlternatePlayCost::Legion,
                    // 420.1.a (task-202) — `#le-trash-ouvert` : l'imprimé, sous une permission du Board.
                    default => AlternatePlayCost::TrashPermission,
                },
                // 811.1.b / 420.1.a — D'OÙ cette carte est offerte, et c'est ce champ seul que
                // `PlayCard::begin()` lira pour ouvrir la CINQUIÈME zone (`#cinquieme-origine`).
                fromFacedown: $hiddenAt !== null,
                fromBanishment: isset($banished[$instanceId]),
                // 356 — l'ENTRÉE du calcul, que `PlayCard::complete()` rechiffrera au site unique
                // ({@see RiftboundPlayableCard} `#lentree-du-calcul`).
                baseCost: $this->baseCostOf($card, $alternateCosts[$instanceId] ?? null),
                // 420.3.b (task-161) — `#les-termes-dune-frame`.
                limitedCost: $limitedCosts[$instanceId] ?? null,
                // 356.1.a (task-206) — `RiftboundPlayableCard` `#la-provenance`.
                provenance: $provenances[$instanceId] ?? null,
                // 356.2.b.1 / 355.2.b (task-206) — `#le-cout-dun-lieu`.
                offeredAt: $offered['at'] ?? [],
                // 820.1.c.2 / 366.2.a (task-206) — la provenance d'une instance qu'un objet du Board accorde.
                declaredProvenances: [
                    ...($repeats['provenances'] ?? []),
                    // 356.4.a (task-219) — la source qui offre la remise (`#une-remise-offerte`).
                    ...($discount === null ? [] : [AdditionalCost::Discount->value => [$discount['provenance']]]),
                ],
            );
        }

        return ['plays' => $playable, 'unplayable' => $unplayable];
    }

    /**
     * Une carte jouable de la main, retrouvée par son instance — `null` si elle ne l'est pas.
     *
     * **Le même calcul que `of()` et pas un raccourci**, ce qui est le point : le chemin qui
     * exécute et celui qui énumère doivent répondre à la même question par le même code, sinon la
     * liste offerte et ce que le serveur accepte finissent par diverger.
     *
     * **356.1.a (task-206) — la FORME que l'identifiant nomme**, quand une instance en a deux : celle dont la
     * provenance propre est écrite (`play:{id}@turn`), et la forme imprimée sinon
     * ({@see RiftboundPlayableCard::isTheForm()}).
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param list<string> $provenanceIds ce que l'identifiant écrit après ses `@`
     */
    public function find(Boardgame $board, int $seatIndex, array $base, string $instanceId, array $provenanceIds = []): ?RiftboundPlayableCard
    {
        foreach ($this->of($board, $seatIndex, $base) as $playable) {
            if ($playable->instanceId === $instanceId && $playable->isTheForm($provenanceIds)) {
                return $playable;
            }
        }

        return null;
    }

    /**
     * **355.2** — où cette carte peut entrer, sur CE plateau.
     *
     * ```
     * 355.2.   For Units, choose a valid Location where that Unit will enter upon being Played.
     * 355.2.a. By default, Valid locations include the controller's Base or a Battlefield the
     *          controller controls.
     * ```
     *
     * <a id="pour-les-unites"></a>
     * **« For Units » est lu à la lettre, et c'est ce qui décide de la forme de l'action.** Un sort
     * n'entre nulle part — la 359.3.d l'envoie au Trash en résolvant — donc il n'a aucune Location à
     * choisir et son action reste `play:{instance}` tout court. Lui en offrir une nommerait un choix
     * que la règle ne lui donne pas, et le journal porterait une destination pour une carte qui n'y
     * est jamais allée.
     *
     * <a id="le-gear-a-change-de-cote"></a>
     * **⚠️ LE GEAR ÉTAIT RANGÉ DU CÔTÉ DU SORT ICI, ET C'ÉTAIT FAUX — corrigé le 2026-08-26
     * (task-38).** Ce paragraphe disait « *Le Gear est du côté du sort ici … donc il n'a pas de
     * choix non plus* », et il confondait **deux questions** que
     * `RiftboundTurnActions::playActionId()` avait déjà séparées mot pour mot : « *cette carte
     * n'entre nulle part* » et « *elle entre à la Base* » sont deux choses différentes.
     *
     * Cette liste dit **où la carte ENTRE**, jamais ce que le joueur CHOISIT :
     *
     * | | ce que la règle en dit | ici |
     * |---|---|---|
     * | une unité | 359.2.c — « *enters the Board … at the Location that was chosen* » | la Base, plus les Battlefields qu'elle contrôle |
     * | un **Gear non-Unit** | 359.2.d — « *enters the Board Ready at the player's Base* » | **la Base, seule** (149.2) |
     * | un sort | 359.3.d — le Trash en résolvant | **vide** : il n'entre nulle part |
     *
     * Le Gear n'a donc **aucun choix** — la 149.2 lui laisse une seule Location — et il a bel et
     * bien une **destination**, que l'action doit nommer (`play:{instance}:base`). L'omettre aurait
     * eu un coût immédiat et invisible en lecture : le glissé main → Base compose
     * `play:{instance}:base` (`public/js/session/drag.js`), donc un Gear sans destination servie
     * aurait été **lâchable et refusé** (`action_not_offered`) — la « carte cliquable et refusée »
     * que `RiftboundSeatOffer` `#filtre` existe pour empêcher.
     *
     * Une seule Location n'insère aucune attente, même arbitrage que la 445 à solution unique et
     * que la 355.10.d.2 pour une cible : il n'y a rien à demander.
     *
     * **L'ordre des deux `in_array` est celui du règlement** (`#gear-type`) : `Patched Porobot`
     * (ven-058-166) est `unit` **et** `gear`, la 359.2.c le prend en premier, donc il choisit sa
     * Location comme n'importe quelle unité.
     *
     * **L'ordre est stable et la Base est première** : c'est celui que `legalActions` publiera, donc
     * celui qu'une politique CPU lira comme « la première offerte » (`RiftboundPlayableCard`
     * `#locations`).
     *
     * @param array<string, mixed> $card
     *
     * @return list<PlayLocation>
     */
    private function locationsFor(Boardgame $board, int $seatIndex, array $card): array
    {
        $types = $card['types'] ?? [];
        $cardId = (string) $card['cardId'];

        if (!in_array(self::UNIT_TYPE, $types, true)) {
            // 830.1.b.1 (task-222) — « *This may be played … to any battlefield* » et « *Play … this only to a
            // battlefield* » : un gear `[Deploy]` n'a QUE les Battlefields, « *including enemy occupied and open* »
            // (`PlayCard` `#le-gear-deploye`). L'exception que la 149.2 écrit (« *unless an effect specifies
            // otherwise* »), lue sur le mot-clef imprimé.
            if (in_array(self::GEAR_TYPE, $types, true) && $this->effects->carriesDeploy($cardId)) {
                return $this->allowed($board, $seatIndex, $cardId, false, array_map(
                    static fn (int $index): PlayLocation => PlayLocation::battlefield($index),
                    array_keys($board->battlefields()),
                ));
            }

            // 359.2.d / 149.2 — un Gear non-Unit entre à la Base et nulle part ailleurs. Un sort,
            // lui, n'entre nulle part : la liste vide reste sa réponse (`#le-gear-a-change-de-cote`).
            return $this->allowed($board, $seatIndex, $cardId, false, in_array(self::GEAR_TYPE, $types, true)
                ? [PlayLocation::base()]
                : []);
        }

        // 355.2.a — la Base du contrôleur, toujours valide et sans condition.
        $locations = [PlayLocation::base()];

        foreach ($board->battlefields() as $index => $battlefield) {
            // 355.2.a — « *a Battlefield the controller **controls*** ». Le contrôle et rien
            // d'autre : un Battlefield simplement occupé, ou Contested, n'en est pas un (190.4).
            if ($battlefield->controllerIndex() === $seatIndex) {
                $locations[] = PlayLocation::battlefield($index);
            }
        }

        // 355.2.b / 822.1.b — les Locations qu'un mot-clef rend valides, en plus et jamais à la
        // place : « *Such locations become Valid for the purposes of Playing the Unit.* » La 822.1.c
        // le redit du côté du mot-clef — « *adds options to locations that are valid* ».
        //
        // **Le dédoublonnage est nécessaire et il est fait par identifiant** : les deux ensembles se
        // recoupent sans s'inclure (on peut contrôler un Battlefield où l'on a des unités), et une
        // Location offerte deux fois produirait deux actions au même identifiant — donc une ligne de
        // journal en double sur un `alternatives` qui compte ce parmi quoi le siège a choisi.
        $granted = $this->ambushes($board, $seatIndex, $card)
            ? $this->ambush->locationsFor($board, $seatIndex)
            : [];

        // 355.2.b / 363 — la TROISIÈME source de Locations valides, et le même alinéa que celui
        // d'Ambush : une PASSIVE, portée par la carte jouée elle-même (002) ou par une carte du
        // Board (`PlayPermissions` `#deux-origines`). La 822.1.d dit « *expands the normal
        // permissions of the Ambush keyword* » — donc elle s'ajoute à ce qui précède, et
        // `Rengar, Trophy Hunter`, qui porte les deux, obtient l'union.
        //
        // 054.1 — « *Can't beats Can* » : l'ordre est accord PUIS restriction, et la restriction
        // est le FILTRE que `allowed()` applique en sortie (`PlayPermissions` `#la-054`) — elle
        // retire aussi bien une case accordée ici que la Base de la 355.2.a.
        $instance = is_string($card['instanceId'] ?? null) ? $board->findCard($card['instanceId']) : null;

        foreach ($this->playPermissions->locationsFor($board, $seatIndex, $cardId, $instance) as $location) {
            $granted[] = $location;
        }

        // Le dédoublonnage est nécessaire et il est fait par identifiant : les ensembles se
        // recoupent sans s'inclure (on peut contrôler un Battlefield où l'on a des unités, et deux
        // permissions peuvent ouvrir la même case), et une Location offerte deux fois produirait
        // deux actions au même identifiant — donc une ligne de journal en double sur un
        // `alternatives` qui compte ce parmi quoi le siège a choisi.
        foreach ($granted as $location) {
            if (!in_array($location->id(), array_map(
                static fn (PlayLocation $known): string => $known->id(),
                $locations,
            ), true)) {
                $locations[] = $location;
            }
        }

        return $this->allowed($board, $seatIndex, $cardId, true, $locations);
    }

    /**
     * <a id="le-filtre-de-la-054"></a>
     * **054.1 / 054.2 — ce qu'une passive RETIRE de la liste**, appliqué en dernier et à la liste
     * entière.
     *
     * « *Can't beats Can* » ne se lit pas comme un accord : un accord ajoute des cases, celle-ci
     * en retire — y compris la Base, que la 355.2.a donnait sans condition, quand une carte écrit
     * « *only to a battlefield you conquered this turn* » (054.2). C'est pour ça que le filtre est
     * ici plutôt que dans la boucle des accords, et qu'il porte aussi sur la branche du Gear.
     *
     * **Une case retirée est ABSENTE et jamais grisée** : ce n'est pas un verdict d'`unplayable`
     * mais un coup qui n'existe pas, la stance d'une seconde forme de coût additionnel impayable
     * (`.agent/routing.md`). `PlayCard::assertLocation()` pose le même refus pour qui contourne la
     * liste — {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} `#un-seul-lecteur`.
     *
     * @param list<PlayLocation> $locations
     *
     * @return list<PlayLocation>
     */
    private function allowed(
        Boardgame $board,
        int $seatIndex,
        string $cardId,
        bool $isUnit,
        array $locations,
    ): array {
        return array_values(array_filter(
            $locations,
            fn (PlayLocation $location): bool => !$this->playPermissions->forbids(
                $board,
                $seatIndex,
                $cardId,
                $isUnit,
                $location,
            ),
        ));
    }

    /**
     * **822.1.b** — parmi les Locations offertes, celles qui donneraient `[Reaction]` à cette carte.
     *
     * <a id="reaction-par-location"></a>
     * ## Vide pour tout le reste, et **vide aussi pour une carte qui IMPRIME `[Reaction]`**
     *
     * La seconde moitié est la subtilité : une carte imprimée `[Reaction]` l'a **partout** (813.1.c.1
     * ne connaît aucune condition), donc son `isReaction` suffit et la lister ici ferait deux façons
     * de dire la même chose. Ce champ répond à une question que `isReaction` ne peut pas poser —
     * « *à quelles Locations, et à celles-là seulement* » —, et il est vide quand la question ne se
     * pose pas.
     *
     * **Un sort n'en a aucune** parce qu'il n'a aucune Location (`#pour-les-unites`), ce qui tombe
     * juste sans une garde : la 822.1.a met Ambush sur des Units.
     *
     * @param array<string, mixed> $card
     * @param list<PlayLocation>   $locations les Locations déjà offertes, dont ceci est un SOUS-ENSEMBLE
     *
     * @return list<PlayLocation>
     */
    private function reactionLocationsFor(Boardgame $board, int $seatIndex, array $card, array $locations): array
    {
        if ($this->effects->isReaction((string) $card['cardId']) || !$this->ambushes($board, $seatIndex, $card)) {
            return [];
        }

        return array_values(array_filter(
            $locations,
            fn (PlayLocation $location): bool => $this->ambush->grants($board, $seatIndex, $location),
        ));
    }

    /**
     * <a id="les-combinaisons-de-repeat"></a>
     * **820.1.c.2 / 820.3 — les instances de `[Repeat]` de cette carte, offertes en COMBINAISONS** (task-206), ou
     * `null` quand il n'y en a qu'une, imprimée ou accordée par une fenêtre du tour — la forme `repeat` d'avant
     * reste alors seule.
     *
     * ```
     * 820.1.c.2. If a spell or ability has more than one instance of Repeat, each Cost may be paid or not paid
     *            individually.
     * 820.3.     Multiple instances of Repeat can be paid for separately. The spell or ability's instructions will be
     *            executed an additional time on resolution for each instance of Repeat that is paid for.
     * ```
     *
     * Les instances sont celles que la carte IMPRIME (`Curtain Call` : trois), puis celles qu'une passive du Board
     * ACCORDE (`Syndra, Transcendent` en showdown : une de plus, de provenance Syndra). Chaque sous-ensemble non vide
     * dont le pool couvre le total est une forme, clefée `repeat.{rangs}` (`AdditionalCost` `#les-combinaisons`) ;
     * une seule instance accordée garde la clef `repeat`, sa provenance dans l'identifiant. **N instances font
     * 2^N − 1 formes déclarées** : c'est une mesure, jamais un seuil (le cadrage de la task-206 le nomme).
     *
     * @param array<string, mixed> $card
     * @param list<PaymentSource>  $sources
     * @param array<string, int>   $poolPower
     *
     * @return array{options: array<string, non-empty-list<PaymentOption>>, written: array<string, CardCost>, totals: array<string, CardCost>, provenances: array<string, list<FormProvenance>>}|null
     */
    private function repeatCombinations(
        Boardgame $board,
        int $seatIndex,
        array $card,
        CardCost $printed,
        array $sources,
        int $poolEnergy,
        array $poolPower,
    ): ?array {
        $instances = $this->repeatInstances($board, $seatIndex, $card);
        $granted = array_filter($instances, static fn (array $instance): bool => $instance[1] !== null);

        if (count($instances) < 2 && $granted === []) {
            return null;
        }

        $forms = ['options' => [], 'written' => [], 'totals' => [], 'provenances' => []];
        $count = count($instances);
        // 820.2 / 355.3 / 355.8 — « *one you haven't already chosen* » : une exécution de plus demande un mode JOUABLE
        // de plus. Une combinaison qui ferait exécuter plus de fois qu'il n'y a de modes jouables poserait une question
        // sans réponse ; elle n'est pas offerte.
        $playableModes = $this->exclusivePlayableModes($board, $seatIndex, $card, $printed, $sources, $poolEnergy, $poolPower);

        for ($mask = 1; $mask < (1 << $count); ++$mask) {
            $ranks = array_values(array_filter(range(0, $count - 1), static fn (int $rank): bool => ($mask & (1 << $rank)) !== 0));

            if ($playableModes !== null && count($ranks) + 1 > $playableModes) {
                continue;
            }
            $key = $count === 1 ? AdditionalCost::Repeat->value : AdditionalCost::repeatForm($ranks);
            $written = $this->writtenFor($instances, $ranks);
            $total = AdditionalCost::Repeat->appliedTo($printed, $written);
            $forms['totals'][$key] = $total;
            $options = $this->solver->options($total, $sources, $poolEnergy, $poolPower);

            if ($options === []) {
                continue;
            }

            $forms['options'][$key] = $options;
            $forms['written'][$key] = $written;
            $provenances = array_values(array_filter(array_map(static fn (int $rank): ?FormProvenance => $instances[$rank][1], $ranks)));

            if ($provenances !== []) {
                $forms['provenances'][$key] = $provenances;
            }
        }

        return $forms;
    }

    /**
     * `#les-combinaisons-de-repeat` — combien de modes de cette carte sont jouables maintenant (355.8), quand chaque
     * exécution en prend un différent ; `null` quand la carte ne borne pas ainsi ses modes.
     *
     * @param array<string, mixed> $card
     * @param list<PaymentSource>  $sources
     * @param array<string, int>   $poolPower
     */
    private function exclusivePlayableModes(
        Boardgame $board,
        int $seatIndex,
        array $card,
        CardCost $printed,
        array $sources,
        int $poolEnergy,
        array $poolPower,
    ): ?int {
        $modes = $this->effects->exclusiveModeCountOf((string) $card['cardId']);

        if ($modes === null) {
            return null;
        }

        $budget = new DeflectBudget($this->solver, $printed, $sources, $poolEnergy, $poolPower);

        return count(array_filter(
            range(0, $modes - 1),
            fn (int $rank): bool => $this->targets->satisfiableWithMode($board, $seatIndex, (string) $card['cardId'], $rank, $budget),
        ));
    }

    /**
     * `#les-combinaisons-de-repeat` — les instances de `[Repeat]` de cette carte : imprimées, ou celle d'une fenêtre
     * du tour quand la carte n'en imprime aucune (`CostResolver` `#un-repeat-accorde`), puis celles que les passives
     * du Board que ce siège contrôle accordent (`RiftboundEffectCompiler` `#un-repeat-accorde-par-une-passive`).
     *
     * @param array<string, mixed> $card
     *
     * @return list<array{0: CardCost, 1: FormProvenance|null}>
     */
    private function repeatInstances(Boardgame $board, int $seatIndex, array $card): array
    {
        $instanceId = is_string($card['instanceId'] ?? null) ? $card['instanceId'] : null;
        $instance = $instanceId === null ? null : $board->findCard($instanceId);
        $instances = array_map(
            static fn (CardCost $cost): array => [$cost, null],
            $this->effects->repeatInstancesOf((string) $card['cardId']),
        );

        $window = $instances === [] ? $this->costs->grantedRepeatCost($board, $seatIndex, $instance) : null;

        if ($window !== null) {
            $instances[] = [$window, null];
        }

        if (!in_array(self::SPELL_TYPE, is_array($card['types'] ?? null) ? $card['types'] : [], true)) {
            return $instances;
        }

        foreach ($this->boardObjectsOf($board, $seatIndex) as $object) {
            $grant = $this->effects->grantedRepeatOf($object->cardId);

            if ($grant !== null && ($grant->condition?->isSatisfiedBy($board, $seatIndex, $object->instanceId) ?? true)) {
                $instances[] = [$grant->cost, FormProvenance::board($object->instanceId)];
            }
        }

        return $instances;
    }

    /**
     * 363 — les objets du Board que ce siège contrôle : sa Base, sa Legend Zone, ses unités aux Battlefields.
     *
     * @return list<CardInstance>
     */
    private function boardObjectsOf(Boardgame $board, int $seatIndex): array
    {
        $player = $board->player($seatIndex);
        $objects = [...$player->base->cards(), ...$player->legendZone->cards()];

        foreach ($board->battlefields() as $battlefield) {
            $objects = [...$objects, ...$battlefield->units->cards()];
        }

        return array_values(array_filter($objects, static fn (CardInstance $object): bool => $object->controllerIndex() === $seatIndex));
    }

    /**
     * 820.3 — la somme des instances retenues : ce que la forme ajoute au coût (356.2).
     *
     * @param list<array{0: CardCost, 1: FormProvenance|null}> $instances
     * @param list<int>                                         $ranks
     */
    private function writtenFor(array $instances, array $ranks): CardCost
    {
        $written = new CardCost(0, 0);

        foreach ($ranks as $rank) {
            $written = $written->plus($instances[$rank][0]);
        }

        return $written;
    }

    /**
     * `#les-combinaisons-de-repeat` — le montant `[Repeat]` qu'un item a DÉCLARÉ, relu sur ses instances (355.15), ou
     * `null` quand ce chiffrage ne porte pas d'item ou que la carte n'a pas de `[Repeat]`.
     *
     * @param array<string, mixed> $card
     */
    private function declaredRepeatOf(Boardgame $board, int $seatIndex, array $card, ?ChainItem $item): ?CardCost
    {
        $instances = $this->repeatInstances($board, $seatIndex, $card);

        if ($instances === []) {
            return null;
        }

        $ranks = $item?->choice(ChainItem::REPEAT_INSTANCES);
        $ranks = is_array($ranks) ? array_values(array_filter($ranks, static fn (mixed $rank): bool => is_int($rank) && isset($instances[$rank]))) : [0];

        return $this->writtenFor($instances, $ranks);
    }

    /**
     * <a id="une-remise-offerte"></a>
     * **356.4.a « *by any other card* » — la remise qu'un objet du Board OFFRE à cette carte, chiffrée comme une
     * SECONDE forme du geste** (task-219, `Orianna, Mechanical Marvel` : « *Once each turn, while I'm at a
     * battlefield, you may pay [1][A] less to play a gear* »), ou `null`.
     *
     * La forme est `AdditionalCost::Discount`, sa provenance la source ({@see FormProvenance} `#trois-provenances`) :
     * `play:{id}:discount@{source}`. Son total est celui du site unique, remise COMPRISE
     * ({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#la-remise-declaree`), et une forme que le pool ne
     * couvre pas n'est pas offerte. **Une source par forme** : deux sources qui offriraient une remise à la même
     * carte ne tiennent pas sous une clef, et la première du balayage est retenue — aucun corpus ne les réunit
     * (deux impressions d'`Orianna` ne se jouent pas ensemble sous la limite de copies d'une même carte), borne
     * nommée.
     *
     * @param array<string, mixed> $card
     * @param list<PaymentSource>  $sources
     * @param array<string, int>   $poolPower
     *
     * @return array{options: non-empty-list<PaymentOption>, total: CardCost, provenance: FormProvenance}|null
     */
    private function offeredDiscount(
        Boardgame $board,
        int $seatIndex,
        array $card,
        ?CardCost $alternate,
        ?\App\Plugin\Riftbound\Game\Play\LimitedPlayCost $limited,
        array $sources,
        int $poolEnergy,
        array $poolPower,
    ): ?array {
        $instanceId = (string) $card['instanceId'];
        $instance = $board->findCard($instanceId);
        // 355.15 / 357.2 (task-219) — une carte déjà sur la Chain a DÉCLARÉ sa remise et en a payé les désignations :
        // la source se relit sur l'item, sans reposer la question de ce qui reste payable.
        $item = $board->chain()->oldestPending();
        $declared = $item !== null && $item->instanceId === $instanceId
            && $item->choice(AdditionalCost::Discount->value) === true
            ? array_values(array_filter(array_map(static fn (FormProvenance $provenance): ?string => $provenance->sourceInstanceId, $item->provenances)))
            : null;
        $from = $declared ?? ($instance === null ? [] : $this->costs->offeredDiscountSources(
            $board,
            $seatIndex,
            $instance,
            self::originOf($board, $seatIndex, $instanceId) ?? self::pendingFromFacedown($board, $instanceId),
        ));

        if ($from === []) {
            return null;
        }

        $total = $this->costOf($board, $seatIndex, $card, alternate: $alternate, limited: $limited, discountFrom: $from[0]);
        $options = $this->solver->options($total, $sources, $poolEnergy, $poolPower);

        return $options === [] ? null : ['options' => $options, 'total' => $total, 'provenance' => FormProvenance::board($from[0])];
    }

    /**
     * <a id="le-cout-dun-lieu"></a>
     * **356.2.b.1 « *or another card* » / 355.2.b — le coût optionnel qu'un BATTLEFIELD offre à cette carte, et la
     * Location qu'il impose** (task-206, `Dragon Roost` : « *Any player may pay [A][A] as an additional cost to play
     * a Dragon. If they do, they play it to this battlefield.* »), ou `null`.
     *
     * - **pour tout joueur** : ni le contrôle du lieu ni le siège ne bornent l'offre (190.6.a, la capacité nomme
     *   « *Any player* ») ;
     * - **pour X lieu, X tag** : la population est lue par `OfferedAdditionalCost::admits()`, sur les tags
     *   IMPRIMÉS (133.8) ;
     * - **la Location est imposée** (355.2.b) : la forme n'existe qu'à ce lieu, clefée par lui (`at`), avec la
     *   provenance du lieu ; un lieu que la 054.1 ferme à cette carte n'offre rien (« *Can't beats Can* ») ;
     * - **une unité seulement** : « *play it to this battlefield* » donne une Location, ce que la 355.2 réserve aux
     *   unités — le corpus n'a aucun Dragon d'une autre sorte (21 cartes, toutes des unités).
     *
     * **Un seul montant par forme** : deux lieux qui offriraient deux montants différents à la même carte ne
     * tiennent pas sous une clef, et le second est écarté — aucun occupant (`Dragon Roost` est le seul lieu de la
     * forme), borne nommée.
     *
     * @param array<string, mixed> $card
     * @param list<PaymentSource>  $sources
     * @param array<string, int>   $poolPower
     *
     * @return array{at: non-empty-array<string, FormProvenance>, options: non-empty-list<PaymentOption>, written: CardCost, total: CardCost}|null
     */
    private function offeredByABattlefield(
        Boardgame $board,
        int $seatIndex,
        array $card,
        CardCost $printed,
        array $sources,
        int $poolEnergy,
        array $poolPower,
    ): ?array {
        $types = array_values(array_map(strval(...), is_array($card['types'] ?? null) ? $card['types'] : []));
        $instance = $board->findCard((string) $card['instanceId']);

        if (!in_array(self::UNIT_TYPE, $types, true) || $instance === null) {
            return null;
        }

        $tags = $this->effects->printedTagsOf($instance);
        [$at, $written] = [[], null];

        foreach ($board->battlefields() as $index => $battlefield) {
            $offer = $this->effects->offeredAdditionalCostOf($battlefield->card->cardId);
            $location = PlayLocation::battlefield($index);

            if ($offer === null || !$offer->toItsBattlefield || !$offer->admits($types, $tags)
                || ($written !== null && $written != $offer->cost)
                || $this->allowed($board, $seatIndex, (string) $card['cardId'], true, [$location]) === []
            ) {
                continue;
            }

            $written = $offer->cost;
            $at[$location->id()] = FormProvenance::board($battlefield->card->instanceId);
        }

        if ($at === [] || $written === null) {
            return null;
        }

        $total = AdditionalCost::Offered->appliedTo($printed, $written);
        $options = $this->solver->options($total, $sources, $poolEnergy, $poolPower);

        return $options === [] ? null : ['at' => $at, 'options' => $options, 'written' => $written, 'total' => $total];
    }

    /**
     * **356.2.b / 805.2 — les coûts additionnels OPTIONNELS que ce siège peut déclarer sur cette
     * carte, ici et maintenant**, avec les façons de payer chaque total.
     *
     * <a id="accelerate"></a>
     * ## Trois conditions, et chacune écarte quelque chose de différent
     *
     * | La condition | Ce qu'elle écarte | Règle |
     * |---|---|---|
     * | la carte est une **Unit** | un sort, un Gear — même s'ils portaient le mot-clef | 805.1.a : « *Accelerate is a **Unit** ability* » |
     * | la carte **imprime** le mot-clef | les 1 141 autres | 805.5, lu par `carriesAccelerate()` |
     * | le pool **peut** couvrir le total | une forme qu'on offrirait sans pouvoir la payer | 356 + 358.2 |
     *
     * **La troisième est celle qui rend l'offre VRAIE**, et c'est la doctrine
     * `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource` : « *`POST /action` vérifie l'appartenance à
     * l'offre* » suppose que l'offre soit vraie. Énumérer `play:…:accelerate` sans que le surcoût
     * soit payable ferait lire un `422` à un humain et consigner comme « déclinée » une forme que
     * rien n'autorisait.
     *
     * <a id="deux-formes-que-le-corpus-na-pas"></a>
     * **Les deux formes inexprimables de la 805.1.b tombent sur `PaymentSolver`**, sans garde
     * écrite ici : un coût accéléré à **plusieurs** domaines ou à **aucun** n'est pas représentable
     * ({@see AdditionalCost} `#deux-formes-inexprimables`), donc `options()` rend la liste vide et
     * la seconde forme n'est pas offerte. Aucune des deux n'a d'occupant — les **39** cartes à
     * `[Accelerate]` du corpus sont des unités à **exactement un** domaine, mesuré.
     *
     * @param array<string, mixed>  $card
     * @param list<PaymentSource>   $sources
     * @param array<string, int>    $poolPower
     *
     * @return array{options: array<string, non-empty-list<PaymentOption>>, written: array<string, CardCost>, totals: array<string, CardCost>}
     *         les façons de payer chaque total, et le montant que la CARTE écrit pour ceux qui en
     *         écrivent un (`AdditionalCost` `#qui-ecrit-le-montant`) — les deux clefés par
     *         l'identifiant du coût
     */
    private function declarableAdditionalCosts(
        array $card,
        bool $acceleratesByGrant,
        CardCost $printed,
        array $sources,
        int $poolEnergy,
        array $poolPower,
        ?CardCost $declaredCardTotal = null,
        int $xp = 0,
        int $discardable = 0,
        int $buffed = 0,
        bool $designatable = true,
        ?CardCost $grantedRepeat = null,
    ): array {
        $isUnit = in_array(self::UNIT_TYPE, $card['types'] ?? [], true);
        $cardId = (string) $card['cardId'];
        $declarable = [];
        $written = [];
        $totals = [];

        foreach (AdditionalCost::cases() as $cost) {
            // 805.1.a — « *Accelerate is a Unit ability* », et la 820 ne dit rien de tel : la borne
            // est portée par le COÛT (`AdditionalCost::unitsOnly()`) et non par une garde en tête
            // de méthode, qui aurait fait d'une règle d'`[Accelerate]` la règle de la famille.
            if ($cost->unitsOnly() && !$isUnit) {
                continue;
            }

            // Un `match` SANS `default`, la stance d'`ActivationRestriction` `#le-code-est-au-site` :
            // un troisième coût additionnel devra dire ici comment une carte le porte, plutôt que
            // de n'être offert nulle part en silence.
            $amount = match ($cost) {
                // 805.5 — « *whether or not a unit has Accelerate is a characteristic of the Unit* ».
                // Le montant vient de la RÈGLE, donc rien à lire : `null` dit « pas de montant écrit ».
                // 805 (task-164) — ou ACCORDÉ par une passive à l'origine de ce jeu
                // (`PlayPermissions` `#accelerer-hors-de-la-main`).
                AdditionalCost::Accelerate => $this->effects->carriesAccelerate($cardId) || $acceleratesByGrant ? false : null,
                // 820.1.c — le montant vient de la CARTE, et `null` dit ici les DEUX absences que
                // l'offre traite pareil : la carte n'a pas de `[Repeat]`, ou son nœud n'est pas
                // chiffrable (`RiftboundEffectCompiler` `#repeat-cost`).
                // 820.1.c / 206 (task-166) — ou ACCORDÉ par une fenêtre du tour (`CostResolver`
                // `#un-repeat-accorde`), au coût imprimé de la carte.
                AdditionalCost::Repeat => $this->effects->repeatCostOf($cardId) ?? $grantedRepeat,
                // 356.2.b.1 — la carte écrit son coût ET sa conséquence, donc ce qui est lu n'est
                // pas un montant mais le coût ENTIER ({@see CardAdditionalCost} `#deux-moities`).
                // Un OBLIGATOIRE (356.2.a.1) n'est pas déclarable : il est déjà dans `$printed`,
                // que `costOf()` a chiffré avec lui.
                AdditionalCost::Card => $this->effects->cardAdditionalCostOf($cardId),
                // 356.2.b.1 (task-206) — offert par un LIEU et à ce lieu seulement (`#le-cout-dun-lieu`) : il n'est
                // pas une forme de toutes les Locations, donc pas de cette liste.
                AdditionalCost::Offered => null,
                // 356.4.a (task-219) — offerte par un objet du Board et chiffrée par `#une-remise-offerte`.
                AdditionalCost::Discount => null,
                // 204.2 (task-220) — un montant par forme, énuméré par `#un-montant-choisi`.
                AdditionalCost::Amount => null,
            };

            // 356.2.a.1 — un coût additionnel OBLIGATOIRE ne se déclare pas, il s'applique : il n'a
            // rien à faire dans une liste de formes offertes.
            if ($amount === null || !$cost->isOptional()) {
                continue;
            }

            $payableNonStandard = true;

            if ($amount instanceof CardAdditionalCost) {
                // 356.2.a.1 — un obligatoire n'est pas une forme offerte : `costOf()` l'a déjà
                // chiffré dans `$printed`, et une seconde entrée d'offre ferait croire à un choix.
                if (!$amount->optional || $declaredCardTotal === null) {
                    continue;
                }

                // 730.2 / 423.1 / 403.3 — une offre doit être VRAIE : un coût que le siège ne peut
                // pas payer n'est pas offert, exactement comme une forme dont le pool ne couvre pas
                // le total (`#accelerate`, troisième condition).
                $payableNonStandard = $amount->costs->xp <= $xp
                    && ($amount->costs->discard === null ? 0 : $amount->costs->discard->amount) <= $discardable
                    // 702.2.b / 403.3 (task-151) — un buff ne se dépense que d'une unité amie
                    // buffée : sans elle, la forme déclarée n'est pas offerte.
                    && ($amount->costs->spendBuff === null || $buffed > 0)
                    // 429.1.a / 415.4 (task-156) — un Kill ou un épuisement désigné demande une
                    // candidate, la stance du buff juste au-dessus ({@see RiftboundTargetChoice}
                    // `#un-cout-qui-designe-a-de-quoi`).
                    && $designatable;

                $total = $declaredCardTotal;
            } else {
                $total = $cost->appliedTo($printed, $amount instanceof CardCost ? $amount : null);
            }

            // <a id="le-total-survit-a-l-offre"></a>
            // 356 — le TOTAL est porté même quand la forme n'est plus offerte, et il le FAUT : un
            // item Pending dont le coût additionnel vient d'être PAYÉ (423.1) est relu par
            // `pending()`, et la main qui a payé ne peut plus le payer une seconde fois. Sans ce
            // total, `totalCost()` n'aurait plus le prix de ce que le joueur est en train de payer.
            $totals[$cost->value] = $total;

            $options = $this->solver->options($total, $sources, $poolEnergy, $poolPower);

            if ($options !== [] && $payableNonStandard) {
                $declarable[$cost->value] = $options;

                if ($amount instanceof CardCost) {
                    $written[$cost->value] = $amount;
                }
            }
        }

        return ['options' => $declarable, 'written' => $written, 'totals' => $totals];
    }

    /**
     * `#la-forme-declaree-seule` — le Total Cost de la forme DÉCLARÉE d'un coût additionnel de
     * carte, quand elle est payable maintenant et la forme nue non ; `null` sinon.
     *
     * Les mêmes trois conditions que `declarableAdditionalCosts()` pose à la forme déclarée — le
     * pool couvre, l'XP suffit, la défausse et le buff ont de quoi désigner —, lues par le même site
     * de chiffrage : une carte qui passerait ici sans y passer serait offerte sans forme.
     *
     * @param array<string, mixed> $card
     * @param list<PaymentSource>  $sources
     */
    private function declaredOnlyTotal(
        Boardgame $board,
        int $seatIndex,
        array $card,
        ?CardAdditionalCost $additional,
        ?CardCost $alternate,
        Payable $payable,
        array $sources,
    ): ?CardCost {
        if ($additional === null || !$additional->optional) {
            return null;
        }

        $player = $board->player($seatIndex);
        $instanceId = (string) $card['instanceId'];
        $discardable = max(0, $player->hand->count() - ($player->hand->find($instanceId) === null ? 0 : 1));

        // <a id="un-cout-deja-paye"></a>
        // 356.4.f.1 (task-178, entrée 5) — « *An optional additional cost was "paid" if the player
        // made the decision to pay it* » : l'item Pending qui l'a DÉCLARÉ ne se voit pas redemander
        // ce qu'il a payé. Sans cette garde, une défausse qui a vidé la main (357.2, 423.1) rendait
        // la carte injouable à sa relecture par `pending()` — l'item restait Pending sur un pool qui
        // le couvre (`Lux Proving Grounds` / `Jinx Champion Deck Origin`, graine 18). C'est la garde
        // que le coût OBLIGATOIRE porte dans `among()` depuis la task-156, posée sur la forme déclarée.
        $paid = $this->declaredOnItsPendingItem($board, $instanceId);

        if (!$paid && ($additional->costs->xp > $player->xp()
            || ($additional->costs->discard === null ? 0 : $additional->costs->discard->amount) > $discardable
            || ($additional->costs->spendBuff !== null && $this->buffedUnitsOf($board, $seatIndex) === 0)
            || !$this->targets->costDesignations($board, $seatIndex, $additional->costs))
        ) {
            return null;
        }

        $total = $this->costOf($board, $seatIndex, $card, alternate: $alternate, declaresAdditional: true);
        $options = $this->solver->options($total, $sources, $player->spendableEnergy($payable), $player->spendablePower($payable));

        return $options === [] ? null : $total;
    }

    /**
     * `#un-cout-deja-paye` — cette carte est-elle l'item Pending de la Chain, qui a DÉCLARÉ son coût
     * additionnel de carte à l'étape 2 (356.2.b.1) ? La déclaration se relit sur l'item et jamais sur
     * le plateau (`AdditionalCost` `#declare-jamais-derive`).
     */
    private function declaredOnItsPendingItem(Boardgame $board, string $instanceId): bool
    {
        $item = $board->chain()->oldestPending();

        return $item !== null
            && $item->instanceId === $instanceId
            && in_array(AdditionalCost::Card, AdditionalCost::declaredOn($item), true);
    }

    /**
     * **702.2.b — les unités amies qui portent un buff**, sur le Board (la Base et les Battlefields,
     * 107.1.d) : ce qu'un coût additionnel « *spend a buff* » peut désigner (task-151).
     */
    /**
     * <a id="un-montant-choisi"></a>
     * **204.2 / 355.16 — « *As an additional cost to play this, pay ANY AMOUNT of Power* » : une forme par X**
     * (task-220, `Chronobreak`, {@see AdditionalCost} `#un-montant-choisi`). X = 0 est la forme nue ; chaque X ≥ 1 est
     * la forme `amount.{X}`, chiffrée `[A]` × X de plus que la nue, et offerte tant que le pool la couvre. La 355.16
     * (« *may not make choices … that will deterministically result in illegal choices … later* ») la borne aussi par
     * ce que « *that many units you control* » pourra désigner : pas plus de X que d'unités que ce siège contrôle.
     * `null` pour toute carte qui n'écrit pas ce coût.
     *
     * @param list<PaymentSource> $sources
     * @param array<string, int>  $poolPower
     *
     * @return array{options: array<string, mixed>, written: array<string, CardCost>, totals: array<string, CardCost>}|null
     */
    private function chosenAmounts(
        Boardgame $board,
        int $seatIndex,
        ?CardAdditionalCost $cardAdditional,
        CardCost $bare,
        array $sources,
        int $poolEnergy,
        array $poolPower,
    ): ?array {
        if ($cardAdditional?->chosenAmount !== true) {
            return null;
        }

        $forms = ['options' => [], 'written' => [], 'totals' => []];
        $bound = $this->unitsControlledBy($board, $seatIndex);

        for ($amount = 1; $amount <= $bound; ++$amount) {
            $key = AdditionalCost::amountForm($amount);
            $written = new CardCost(0, 0, [], anyPower: $amount);
            $total = AdditionalCost::Amount->appliedTo($bare, $written);
            $options = $this->solver->options($total, $sources, $poolEnergy, $poolPower);

            if ($options === []) {
                break;
            }

            $forms['options'][$key] = $options;
            $forms['written'][$key] = $written;
            $forms['totals'][$key] = $total;
        }

        return $forms;
    }

    /** `#un-montant-choisi` — le `[A]` × X qu'un item a DÉCLARÉ (355.15), ou `null` sans item ni montant. */
    private function declaredAmountOf(?ChainItem $item): ?CardCost
    {
        $amount = $item !== null && $item->choice(AdditionalCost::Amount->value) === true ? $item->choice(ChainItem::CHOSEN_AMOUNT) : null;

        return is_int($amount) ? new CardCost(0, 0, [], anyPower: $amount) : null;
    }

    /** 355.16 (task-220) — combien d'unités ce siège contrôle sur le Board, lues par leurs types COURANTS. */
    private function unitsControlledBy(Boardgame $board, int $seatIndex): int
    {
        $objects = $board->player($seatIndex)->base->cards();

        foreach ($board->battlefields() as $battlefield) {
            $objects = [...$objects, ...$battlefield->unitsOf($seatIndex)];
        }

        $objects = array_values(array_filter(
            $objects,
            static fn (CardInstance $object): bool => $object->controllerIndex() === $seatIndex,
        ));

        return count(array_filter(
            $this->hands->describe($objects),
            static fn (array $object): bool => in_array(self::UNIT_TYPE, $object['types'] ?? [], true),
        ));
    }

    private function buffedUnitsOf(Boardgame $board, int $seatIndex): int
    {
        $units = $board->player($seatIndex)->base->cards();

        foreach ($board->battlefields() as $battlefield) {
            $units = [...$units, ...$battlefield->unitsOf($seatIndex)];
        }

        return count(array_filter(
            $units,
            static fn (CardInstance $unit): bool => $unit->controllerIndex() === $seatIndex && $unit->isBuffed(),
        ));
    }

    /**
     * **822.1.a / 822.4** — cette carte porte-t-elle Ambush ?
     *
     * <a id="par-le-cardid"></a>
     * La question est posée au **corpus** et pas au plateau, à la différence de
     * `KeywordsResolver::has()` : la carte est encore **en main** (ou en Champion Zone) au moment où
     * l'offre se construit, donc aucun effet actif ne peut la viser — la 479.3 modifie des Game
     * Objects du Board, et une carte en main n'en est pas un (401, 108.7).
     *
     * C'est ce qui rend la lecture ici plus simple qu'ailleurs, et c'est **une borne plutôt qu'un
     * raccourci** : le jour où un effet accorderait Ambush à une carte de la main, c'est cette
     * méthode qui devrait passer par le résolveur — et rien du corpus ne le fait
     * (`PlayKeyword` `#rien-ne-l-accorde` : zéro nœud `grant_keyword:ambush` sur 1 180 artefacts).
     *
     * @param array<string, mixed> $card
     */
    private function ambushes(Boardgame $board, int $seatIndex, array $card): bool
    {
        return $this->effects->carriesAmbush((string) $card['cardId']);
    }

    /**
     * Tout ce que ce plateau peut activer pour payer (357.1.a).
     *
     * <a id="sources-partagees"></a>
     * **Le corps a déménagé dans `RiftboundPaymentSources` (task-29)** et cette méthode n'est plus
     * qu'un renvoi : la 377 a donné à cette énumération un **second** lecteur — quelles capacités
     * activées du plateau sont payables (404, 405) — et deux copies d'une même liste finissent par
     * se contredire. Rien n'a changé de comportement ; voir `RiftboundPaymentSources`
     * `#pourquoi-extrait`.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<PaymentSource>
     */
    private function sourcesOn(array $base): array
    {
        return $this->paymentSources->on($base);
    }

    /**
     * **356 — le Total Cost de la carte que le Pending Chain Item joue**, ou `null` s'il n'y en a
     * pas, ou s'il n'appartient pas à ce siège.
     *
     * <a id="cout-sans-payabilite"></a>
     * **Elle ne passe pas par `pending()`, et l'écart est le point** : `pending()` traverse
     * `among()`, donc elle rend `null` dès que la carte cesse d'être **payable** — ce qu'un
     * recyclage mal placé peut produire au milieu d'un paiement (445.2.c). Or le reste-à-payer que
     * la 445 sert doit rester lisible **précisément** dans cet état-là : c'est le seul moment où
     * un joueur en a besoin. La question posée ici est le coût, pas la jouabilité.
     *
     * Le `CardCost` reste construit par `costOf()`, le **seul** site qui le lise du corpus : deux
     * lectures divergeraient sur la carte qu'un joueur regarde justement de près.
     */
    /**
     * <a id="ce-que-ce-paiement-paie"></a>
     * **377.2.b — CE QU'UN PAIEMENT PAIE**, pour que les poches fléchées du Rune Pool comptent ou
     * non ({@see Payable} `#ce-quon-paie`).
     *
     * Une carte DÉCRITE porte ses classifications, donc jouer une carte de la main se dit en une
     * ligne. C'est ici et pas chez `Player` parce que le corpus n'est lisible que de ce côté (§7.3).
     *
     * @param array<string, mixed> $card une carte décrite
     */
    public function playingPayable(Boardgame $board, array $card): Payable
    {
        /** @var list<string> $types */
        $types = array_values(array_map(strval(...), is_array($card['types'] ?? null) ? $card['types'] : []));

        return Payable::playing($types, $board->showdown() !== null);
    }

    /**
     * **Ce que l'item Pending de ce siège paie** — jouer une carte, ou activer une capacité.
     *
     * Le MÊME aiguillage que `pendingCost()`, et pour la même raison : une capacité paie « pour
     * activer » (400) et une carte « pour jouer » (353), donc une poche « *only to play spells* »
     * n'admet pas la première. Un item qu'on ne sait pas décrire rend `Payable::other()` — le côté
     * sûr, aucune poche d'action ne l'admettant.
     */
    public function pendingPayable(Boardgame $board, int $seatIndex): Payable
    {
        $item = $board->chain()->oldestPending();
        $inShowdown = $board->showdown() !== null;

        if ($item === null || $item->controllerIndex !== $seatIndex) {
            return Payable::other($inShowdown);
        }

        // 400 / 818.1 — c'est la SOURCE qui porte la capacité, donc ce sont ses types que
        // « *activated abilities of units* » nomme.
        if ($item->sourceAbilityIndex !== null) {
            $source = $board->findCard($item->sourceInstanceId());

            return $source === null
                ? Payable::other($inShowdown)
                : Payable::activating($this->typesOf($source), $inShowdown);
        }

        $card = $item->instanceId === null ? null : $board->chain()->zone->find($item->instanceId);

        return $card === null
            ? Payable::other($inShowdown)
            : Payable::playing($this->typesOf($card), $inShowdown);
    }

    /**
     * Les classifications d'une carte du plateau ou de la Chain, par le **même** décrivant que
     * `pendingCost()` emploie déjà — aucune seconde lecture du corpus.
     *
     * @return list<string>
     */
    private function typesOf(CardInstance $card): array
    {
        $described = $this->hands->describe([$card])[0] ?? null;
        $types = is_array($described['types'] ?? null) ? $described['types'] : [];

        return array_values(array_map(strval(...), $types));
    }

    public function pendingCost(Boardgame $board, int $seatIndex): ?CardCost
    {
        $item = $board->chain()->oldestPending();

        if ($item === null || $item->controllerIndex !== $seatIndex) {
            return null;
        }

        // <a id="le-cout-d-une-activation"></a>
        // **404.1.a — le coût d'une capacité est dans son TEXTE**, donc il ne se lit pas du même
        // endroit que celui d'une carte (`RiftboundActivation` `#le-cout-est-lu-du-texte`). Sans
        // cette branche, l'attente `pay` d'une activation servirait `detail: null` — « je ne sais
        // pas ce qu'il reste à payer » — sur la seule attente dont c'est toute la charge utile.
        //
        // La source est cherchée **sur le plateau** et non dans la zone de la Chain : elle n'y est
        // pas, puisque la 377.3.a.1 ne l'a fait bouger de nulle part.
        if ($item->sourceAbilityIndex !== null) {
            $source = $board->findCard($item->sourceInstanceId());

            if ($source === null) {
                return null;
            }

            foreach ($this->effects->addressedActivations($item->borrowedCardId ?? $source->cardId, $item->sourceInstanceId()) as $activation) {
                if ($activation->abilityIndex !== $item->sourceAbilityIndex) {
                    continue;
                }

                // 818.1.c.3 (task-219) — la forme que l'item a déclarée (`RiftboundActivation` `#la-forme-retenue`).
                $activation = $activation->forItem($item);

                // 356.4.a — le reste-à-payer servi est celui que le paiement repaiera, donc la
                // remise imprimée passe par le MÊME site que partout ailleurs ({@see CostResolver}
                // `#la-remise-imprimee`). Sans elle, l'attente `pay` d'une capacité à remise
                // demanderait une rune de trop.
                // 206.1 (task-201) — une remise d'activation du Board atteint aussi une capacité sans remise
                // imprimée (`CostResolver` `#les-remises-dactivation`) : le même appel que l'offre.
                return $this->costs->totalForAbility(
                    $board,
                    $seatIndex,
                    $activation->costs,
                    $source,
                    printedDiscount: $this->discounts->resolve($board, $seatIndex, $source, $activation, $item),
                    empower: $activation->restriction === ActivationRestriction::NotEmpowered,
                );
            }

            return null;
        }

        // 393 — un item RETARDÉ est Pending comme un autre et n'a AUCUNE carte sur la Chain :
        // `null` y est la réponse que la suite traite déjà ({@see ChainItem} `#sans-source`).
        $card = $item->instanceId === null ? null : $board->chain()->zone->find($item->instanceId);

        if ($card === null) {
            return null;
        }

        $described = $this->hands->describe([$card])[0] ?? null;

        // 356 — le TOTAL et non l'imprimé : l'attente `pay` publie le reste dû, donc elle doit
        // compter ce que l'étape 2 a déclaré. L'addition est celle de `PlayCard::complete()` au
        // sens strict — la même fonction ({@see AdditionalCost} `#un-seul-calcul`) —, sans quoi un
        // joueur lirait un reste-à-payer qu'un paiement refuserait ensuite.
        return $described === null ? null : $this->costOf($board, $seatIndex, $described, $item);
    }

    /**
     * **809.1.c — le budget d'une carte qu'on est en train de poser**, avant que son item n'existe.
     *
     * Le pendant de `pendingDeflectBudget()` pour le seul appelant qui ne peut pas s'en servir : au
     * moment où `play()` vérifie la 355.8, rien n'est encore sur la Chain. Les deux construisent la
     * **même** valeur — le coût total, les sources du `$base`, le pool —, et c'est ce qui rend le
     * filet de `assertSatisfiable()` aussi strict que l'offre d'`among()`, ni plus ni moins.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     */
    public function budgetFor(
        Boardgame $board,
        int $seatIndex,
        array $base,
        RiftboundPlayableCard $playable,
    ): DeflectBudget {
        $player = $board->player($seatIndex);

        $payable = $this->playingPayable($board, $playable->card);

        return new DeflectBudget(
            $this->solver,
            $playable->totalCost(),
            $this->sourcesOn($base),
            $player->spendableEnergy($payable),
            $player->spendablePower($payable),
        );
    }

    /**
     * **445.1 — le Rune Pool couvre-t-il la pose EN COURS, surcoût de Deflect compris ?**
     *
     * <a id="pas-coveredbypool"></a>
     * ## Pourquoi `RiftboundPlayableCard::coveredByPool()` ne suffit plus
     *
     * Cette carte-là porte les façons de payer que `among()` a énumérées **avant** qu'aucune cible
     * ne soit choisie : elle ne peut pas connaître un surcoût que la 355.8 vient d'imposer
     * (809.1.c). L'interroger seule ferait aller le pas jusqu'au bout sur un pool qui ne couvre pas,
     * et `PlayCard::assertCovers()` refuserait **au milieu** d'une pose que l'offre venait
     * d'autoriser — le refus tardif que `PlayCard` `#avant` existe pour éviter.
     *
     * Elle pose donc la question au coût TOTAL, par la même arithmétique que le paiement
     * (`CardCost` `#un-seul-lecteur`), et redevient exactement `coveredByPool()` quand rien ne taxe.
     */
    public function poolCoversPending(Boardgame $board, int $seatIndex, RiftboundPlayableCard $playable): bool
    {
        $item = $board->chain()->oldestPending();
        $surcharge = $item === null ? 0 : $this->targets->committedSurchargeOn($board, $item);
        $player = $board->player($seatIndex);

        $payable = $this->playingPayable($board, $playable->card);

        return $playable->totalCost()->withAnyPower($surcharge)
            ->coveredBy($player->spendableEnergy($payable), $player->spendablePower($payable));
    }

    /**
     * **445.2.c — les façons d'ACHEVER le paiement d'un item Pending**, surcoût de Deflect compris.
     *
     * <a id="le-meme-solveur"></a>
     * ## Le même solveur que l'offre, sur un coût que l'offre ne pouvait pas connaître
     *
     * `RiftboundPlayableCard::optionsFor()` porte ce qu'`among()` a énuméré **avant** la 355.8 :
     * l'imprimé plus ce que l'étape 2 a déclaré (356.2.b.1). Un Mandatory ne se déclare pas
     * (`AdditionalCost` `#pourquoi-pas-grantable`), donc le surcoût de la 809.1.c n'y est pas — et
     * une carte dont il ne reste que lui à payer y répondrait « le pool couvre », ce qui est faux.
     *
     * Elle re-solve donc au coût **total**, par la même arithmétique et le même solveur : ce n'est
     * pas une seconde énumération mais la première, posée une étape plus tard du Process of Play.
     *
     * <a id="pourquoi-cette-liste-existe"></a>
     * ## Ce qu'elle sert, et pourquoi elle ne pouvait pas ne pas exister
     *
     * `RiftboundAdvanceSession` `#inatteignable` tenait un invariant que cette tranche **casse** :
     * « *un siège CPU tape ses runes AVANT de poser sa carte, donc le pool couvre au `play:`* ».
     * C'était exact tant que le Total Cost était connu à l'annonce ; la 356.2.a.2 le fait dépendre
     * d'une cible choisie **après** (355 est l'étape 2, la 356 l'étape 3), donc un siège CPU peut
     * désormais se retrouver devant un reste à payer qu'il n'avait aucun moyen de prévoir.
     *
     * La 445.2.c décrit exactement la réponse — « *Players may activate abilities that Add
     * resources … **at any time that they are instructed to Pay resources*** » —, et c'est celle
     * qu'un humain emprunte depuis la sous-tranche 5.1.2. Le siège CPU emprunte la **même**, avec
     * la même politique (`most_runes_ready`) et les mêmes Commands de la 164.2.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return list<PaymentOption> vide quand rien n'attend ce siège **ou** quand le pool couvre
     *                             déjà — les deux se distinguent par `pendingCost()`, pas ici
     */
    public function pendingPaymentOptions(Boardgame $board, int $seatIndex, array $base): array
    {
        $cost = $this->pendingCost($board, $seatIndex);

        if ($cost === null) {
            return [];
        }

        $item = $board->chain()->oldestPending();
        $cost = $cost->withAnyPower(
            $item === null ? 0 : $this->targets->committedSurchargeOn($board, $item),
        );

        $player = $board->player($seatIndex);
        $payable = $this->pendingPayable($board, $seatIndex);

        return $this->solver->options(
            $cost,
            $this->sourcesOn($base),
            $player->spendableEnergy($payable),
            $player->spendablePower($payable),
        );
    }

    /**
     * **809.1.c — de quoi dire si le surcoût d'une cible laisse la pose payable**, ou `null` quand
     * aucun item Pending n'attend ce siège.
     *
     * <a id="un-seul-budget"></a>
     * ## Pourquoi il se construit ICI et pas chez celui qui l'utilise
     *
     * Les trois lecteurs de l'offre de cibles — le Process of Play (`play()`, `chooseTarget()`), la
     * projection et l'avance d'un pas — n'ont pas tous le `$base` que `of()` reçoit : les deux
     * derniers ne connaissent que le plateau. Le résoudre chacun de son côté ferait deux offres
     * différentes pour la même question, et l'une d'elles serait fausse
     * (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`).
     *
     * **Le coût engagé est le TOTAL et jamais l'imprimé** : `pendingCost()` compte déjà ce que
     * l'étape 2 a déclaré (356.2.b.1), donc un `[Accelerate]` payé rétrécit le budget d'un Deflect,
     * ce qui est exactement ce que la 356.2 décrit — les coûts additionnels s'additionnent.
     *
     * **Il ne compte PAS le surcoût des cibles déjà choisies**, et c'est une répartition et non un
     * oubli : celui-là est relu à chaque pas par `RiftboundTargetChoice` `#le-surcout-court`, qui
     * est le seul à savoir quels rangs sont déjà tranchés.
     */
    public function pendingDeflectBudget(Boardgame $board): ?DeflectBudget
    {
        $item = $board->chain()->oldestPending();

        // <a id="pas-pour-une-capacite"></a>
        // **404 / 405 — une CAPACITÉ n'a pas de budget, et c'est la borne de la tranche.** Son coût
        // se paie à l'étape 4 de la 405, que ce moteur ne pose pour aucune capacité — et la 405.2
        // laisse même son contrôleur y renoncer, ce qu'aucune attente ne sait demander. Rendre un
        // budget ici ferait offrir une cible taxée à une capacité qui ne paierait jamais ; rendre
        // `null` la laisse écartée, ce qu'elle était déjà (`RiftboundTargetView` `#sans-budget`).
        if ($item === null || $item->sourceAbilityIndex !== null) {
            return null;
        }

        // Le contrôleur de l'ITEM et jamais le siège du tour : une Reaction se joue sur le tour
        // d'en face, et c'est celui qui l'a posée qui paiera (`RiftboundDeflectCost` `#opponent`).
        $seatIndex = $item->controllerIndex;
        $cost = $this->pendingCost($board, $seatIndex);

        if ($cost === null) {
            return null;
        }

        $player = $board->player($seatIndex);
        $payable = $this->pendingPayable($board, $seatIndex);

        return new DeflectBudget(
            $this->solver,
            $cost,
            $this->sourcesOn($this->baseView->of($board, $seatIndex)),
            $player->spendableEnergy($payable),
            $player->spendablePower($payable),
        );
    }

    /**
     * **357.2 — ce que la source du Pending Chain Item paie AVEC ELLE-MÊME**, en identifiants.
     *
     * <a id="paidwith"></a>
     * Le pendant de `pendingCost()` pour la seconde famille de la 356.7, et il rend une **liste de
     * chaînes** plutôt que des `ActivationCost` : son unique lecteur est `awaiting.detail`, donc ce
     * qui en sort est du payload. Vide pour une carte, dont le coût n'a que des ressources.
     *
     * @return list<string>
     */
    public function pendingNonStandardCosts(Boardgame $board, int $seatIndex): array
    {
        $item = $board->chain()->oldestPending();

        if ($item === null || $item->controllerIndex !== $seatIndex || $item->sourceAbilityIndex === null) {
            return [];
        }

        $source = $board->findCard($item->sourceInstanceId());

        if ($source === null) {
            return [];
        }

        foreach ($this->effects->addressedActivations($item->borrowedCardId ?? $source->cardId, $item->sourceInstanceId()) as $activation) {
            if ($activation->abilityIndex === $item->sourceAbilityIndex) {
                $activation = $activation->forItem($item);
                $paid = array_map(
                    static fn (ActivationCost $cost): string => $cost->value,
                    $activation->nonStandardCosts(),
                );

                // 730.2 — l'XP voyage dans la MÊME liste et avec son montant : l'attente `pay`
                // publie un reste-à-payer de POOL (357.1), donc le seul endroit où cette dépense
                // se lise est `paidWith` (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`).
                return $activation->xpCost() > 0 ? [...$paid, 'xp:' . $activation->xpCost()] : $paid;
            }
        }

        return [];
    }

    /**
     * **420.1.a / 420.3 — l'origine d'un jeu** : la zone qui tient la carte, ou celle que l'item
     * PENDING qui la joue a retenue (une carte déjà sur la Chain n'est plus dans sa zone).
     */
    private function originOfPlay(Boardgame $board, int $seatIndex, string $instanceId): ?ZoneId
    {
        $item = $board->chain()->oldestPending();

        return self::originOf($board, $seatIndex, $instanceId)
            ?? ($item !== null && $item->instanceId === $instanceId ? $item->origin : null);
    }

    /**
     * **420.1.a — la zone d'où cette instance partirait**, ou `null` si aucune des trois ne la
     * tient.
     *
     * Elle est lue sur le plateau plutôt que passée par l'appelant parce qu'`among()` traverse la
     * main ET la Champion Zone dans le même passage (`#deux-origines`) : un paramètre unique
     * aurait menti pour l'une des deux. `null` est un aveu — une carte qu'aucune zone de jeu ne
     * tient ne satisfait aucune clause d'origine, donc elle applique MOINS que la carte.
     */
    /**
     * 811.1.b / 422.3 (task-176) — la carte PENDANTE partie de sa Facedown Zone : elle est sur la Chain et n'est plus
     * dans aucune zone qu'{@see self::originOf()} balaie, mais son coût reste celui d'une cachée ([0]) —
     * `#la-pendante-cachee`. Restreint à cette origine : relire l'origine de toute pendante changerait le coût d'une
     * carte partie de la main, ce que rien ici ne demande.
     */
    private static function pendingFromFacedown(Boardgame $board, mixed $instanceId): ?ZoneId
    {
        $item = $board->chain()->oldestPending();

        return is_string($instanceId) && $item !== null && $item->instanceId === $instanceId
            && $item->origin === ZoneId::FacedownZone
            ? ZoneId::FacedownZone
            : null;
    }

    private static function originOf(Boardgame $board, int $seatIndex, mixed $instanceId): ?ZoneId
    {
        if (!is_string($instanceId)) {
            return null;
        }

        $player = $board->player($seatIndex);

        return match (true) {
            $player->hand->find($instanceId) !== null => ZoneId::Hand,
            $player->championZone->find($instanceId) !== null => ZoneId::ChampionZone,
            $player->trash->find($instanceId) !== null => ZoneId::Trash,
            // 811.1.b — la CINQUIÈME origine, et la seule qu'un balayage doive chercher case par
            // case : la 107.3.a associe une Facedown Zone à CHAQUE Battlefield. Le contrôle n'est
            // pas revérifié ici — la 107.3.c fait qu'une carte de ce siège ne peut occuper que la
            // zone d'un lieu qu'il contrôle, et l'offre ({@see self::fromFacedown()}) l'a déjà lu.
            self::facedownOrigin($board, $instanceId) => ZoneId::FacedownZone,
            default => null,
        };
    }

    /**
     * 107.3.a — cette instance est-elle dans la Facedown Zone d'un Battlefield quelconque ?
     */
    private static function facedownOrigin(Boardgame $board, string $instanceId): bool
    {
        foreach ($board->battlefields() as $battlefield) {
            if ($battlefield->facedownZone->find($instanceId) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * 356 / 829.1.c.1 — l'ENTRÉE du Total Cost : l'imprimé, ou le coût alternatif qui le remplace.
     *
     * @param array<string, mixed> $card
     */
    private function baseCostOf(array $card, ?CardCost $alternate): CardCost
    {
        return $alternate ?? CardCost::printed(
            is_int($card['energy'] ?? null) ? $card['energy'] : null,
            is_int($card['power'] ?? null) ? $card['power'] : null,
            array_values(array_map(strval(...), $card['domains'] ?? [])),
        );
    }

    /**
     * 356 — le Total Cost imprimé, lu du corpus et de nulle part ailleurs (`CardCost` `#source`).
     *
     * <a id="un-seul-site"></a>
     * Un seul site, parce que trois lecteurs le veulent identique : l'offre (`among()`), le Process
     * of Play qui le repaie, et l'attente `pay` qui en publie le reste dû.
     *
     * @param array<string, mixed> $card
     */
    private function costOf(
        Boardgame $board,
        int $seatIndex,
        array $card,
        ?ChainItem $item = null,
        ?CardCost $alternate = null,
        bool $declaresAdditional = false,
        ?\App\Plugin\Riftbound\Game\Play\LimitedPlayCost $limited = null,
        // 356.4.a (task-219) — la source dont l'offre chiffre la remise déclarable (`#une-remise-offerte`).
        ?string $discountFrom = null,
    ): CardCost {
        // 829.1.c.1 — « *an alternative cost, **replacing** the base cost of the card* ». L'entrée
        // du calcul change, la suite ne bouge pas d'une ligne : la 356.3, la 356.4 et le plancher
        // de la 356.6 s'appliquent sur ce montant-là, par le même site que sur un imprimé.
        $printed = $this->baseCostOf($card, $alternate ?? $this->openedCostOfItem($item, (string) $card['cardId']));

        $instanceId = $card['instanceId'] ?? null;

        // 356.3 / 356.4 — l'imprimé n'est plus que l'ENTRÉE du calcul : ce qui est offert est le
        // Total Cost que `PlayCard::complete()` repaiera, remises et surtaxes comprises.
        return $this->costs->totalFor(
            $board,
            $seatIndex,
            $printed,
            is_string($instanceId) ? $board->findCard($instanceId) : null,
            $item,
            // 820.1.c — le montant écrit sur la carte, lu ici parce que ce site EST le seul qui
            // tienne à la fois le corpus et le plateau. `null` quand la carte n'a pas de `[Repeat]`
            // chiffrable, et `totalOn()` ne le lit que si l'item en a déclaré un.
            // 820.1.c.2 (task-206) — la somme des instances DÉCLARÉES, imprimées ou accordées
            // (`#les-combinaisons-de-repeat`).
            // 204.2 (task-220) — ou le X qu'un item a DÉCLARÉ, `[A]` × X (`#un-montant-choisi`).
            writtenAdditional: $this->declaredAmountOf($item) ?? $this->declaredRepeatOf($board, $seatIndex, $card, $item),
            // 420.1.a — d'OÙ cette carte partirait, pour que l'offre chiffre exactement ce que
            // `PlayCard::complete()` repaiera ({@see PlayOriginRequirement}). Elle est DÉRIVÉE de
            // la zone qui tient l'instance, et jamais supposée : l'offre traverse la main, la
            // Champion Zone et le Trash dans le même passage (`#deux-origines`).
            playedFrom: $item->origin
                ?? self::originOf($board, $seatIndex, $instanceId)
                ?? self::pendingFromFacedown($board, $instanceId),
            // 356.2 — le coût additionnel que la CARTE écrit, appliqué **en entier** par le site
            // unique (`CostResolver` `#le-cout-additionnel-dune-carte`). L'applicabilité se décide
            // ICI parce que c'est le seul endroit qui tienne les trois faits : la carte le porte,
            // la 356.2.a.1 le rend obligatoire, et l'item dit s'il a été déclaré (355.15).
            cardAdditional: $this->appliedAdditionalCost((string) $card['cardId'], $item, $declaresAdditional),
            limited: $limited,
            discountFrom: $discountFrom,
        );
    }

    /**
     * <a id="quand-un-cout-additionnel-sapplique"></a>
     * **356.2.a.1 / 356.2.b.1 — ce coût additionnel s'applique-t-il à CE chiffrage ?**
     *
     * Trois réponses et une seule raison chacune : un coût **obligatoire** s'applique toujours (il
     * ne se déclare pas), un **optionnel** s'applique quand l'item l'a déclaré à l'étape 2 (355.15),
     * et l'offre en demande le chiffrage explicitement pour publier sa **seconde forme**
     * (`#accelerate`). `null` partout ailleurs, y compris pour la forme NUE d'une carte qui en
     * porte un — offrir le prix de la forme déclarée sous l'identifiant de la nue ferait payer un
     * coût que personne n'a choisi.
     */
    private function appliedAdditionalCost(string $cardId, ?ChainItem $item, bool $declares): ?CardAdditionalCost
    {
        $cost = $this->effects->cardAdditionalCostOf($cardId);

        if ($cost === null) {
            return null;
        }

        // L'appelant CHIFFRE la forme déclarée — l'offre pour publier sa seconde entrée, ou la
        // forme nue d'une carte à coût OBLIGATOIRE, qui n'en a qu'une.
        if ($declares) {
            return $cost;
        }

        // 356.2.a.1 — un obligatoire s'applique sans être déclaré, donc dès qu'un item existe.
        if (!$cost->optional) {
            return $item !== null ? $cost : null;
        }

        // 356.2.b.1 / 355.15 — un optionnel ne s'applique que si l'étape 2 l'a inscrit sur l'item.
        return $item !== null && $item->choice(AdditionalCost::Card->value) === true ? $cost : null;
    }

    /**
     * **359.2.d / 149.3 — cette carte est-elle un « *Non-Unit Gear* » ?**
     *
     * <a id="non-unit-gear"></a>
     * Le nom est celui des DEUX règles qui posent la question, et il est écrit en toutes lettres
     * dans chacune : « *If it is a Non-Unit Gear, it enters the Board Ready at the player's Base* »
     * (359.2.d), « *If an unattached **non-Unit Gear** is at a Battlefield … it is recalled* »
     * (149.3). Le corpus en compte **114** sur 115 Gear ; la 115e est `Patched Porobot`
     * (ven-058-166), qui est aussi une unité et que les deux règles excluent donc nommément.
     *
     * C'est la seule chose que le moteur ait besoin de savoir d'un Gear, et elle lui est **passée
     * en argument** plutôt que redemandée : voir `PlayCard::complete()` `#gear`.
     *
     * @param array<string, mixed> $card
     */
    private function isNonUnitGear(array $card): bool
    {
        $types = $card['types'] ?? [];

        return in_array(self::GEAR_TYPE, $types, true)
            && !in_array(self::UNIT_TYPE, $types, true);
    }

    /**
     * Quelle **sorte de Chain Item** cette carte deviendra (351), ou `null` si ce moteur ne sait pas
     * la jouer du tout.
     *
     * La sorte est lue dans la classification du corpus, et pas dans l'artefact : c'est ce qui
     * décide si la carte résout dès sa finalisation (337.2, un permanent) ou si elle *lingers* en
     * ouvrant une fenêtre de Reactions (359.3, un sort). Les autres classifications — Battlefield,
     * Rune, Legend — ne se jouent pas depuis la main et n'ont donc pas de sorte ici.
     *
     * @param array<string, mixed> $card
     */
    private function kindOf(array $card): ?ChainItemKind
    {
        $types = $card['types'] ?? [];

        // 179 — un token n'est jamais dans un deck, donc jamais en main. Écrit quand même, pour le
        // jour où un effet en fabriquera un.
        if (in_array(self::TOKEN_TYPE, $types, true)) {
            return null;
        }

        return match (true) {
            // 351.1 — une unité est un permanent : elle résout dès sa finalisation (337.2).
            in_array(self::UNIT_TYPE, $types, true) => ChainItemKind::Permanent,
            // 337.2 — « *If … that item is a **Unit, Gear,** or an ability that Adds resources, it
            // resolves immediately* ». La règle met les deux dans la MÊME phrase, donc le Gear
            // rend le même `case` et pour la même raison : pas de fenêtre de Reaction (359.3.c),
            // un seul pas. Ce que le `kind` ne dit toujours pas est *quelle sorte* de permanent —
            // 359.2.c contre 359.2.d — et `ChainItemKind` `#permanent` explique pourquoi ce n'est
            // pas à lui de le dire : c'est une propriété de la CARTE, résolue par le corpus au
            // moment de jouer, que `RiftboundPlayableCard::$isNonUnitGear` porte.
            in_array(self::GEAR_TYPE, $types, true) => ChainItemKind::Permanent,
            // 351.2 / 359.3 — un sort reste sur la Chain et sa résolution EST un effet.
            in_array(self::SPELL_TYPE, $types, true) => ChainItemKind::Spell,
            default => null,
        };
    }
}
