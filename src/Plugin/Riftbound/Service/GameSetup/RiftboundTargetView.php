<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\AffectedObjects;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\DeflectBudget;
use App\Plugin\Riftbound\Game\Play\PlayerTarget;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\TargetClause;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRelation;
use App\Plugin\Riftbound\Game\Play\TargetRelationKind;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetTag;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **355.9** — quelles cibles du plateau une contrainte admet, décrites pour qu'on puisse les
 * montrer et les choisir.
 *
 * La frontière habituelle, à la place habituelle : `TargetRequirement` est une valeur pure de
 * `Game/Play/` et ne sait pas ce qu'est une unité ; `CardInstance` ne porte qu'un `cardId`. C'est
 * ici, comme dans `RiftboundBaseView` et `RiftboundPlayableCards`, que le corpus répond — et donc
 * ici que la classification d'une carte est lue.
 *
 * <a id="ou"></a>
 * ## Où l'on cherche, et pourquoi les deux endroits
 *
 * ```
 * 355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified otherwise.
 * 141.1.a.1. [une unité est à sa Base ou à un Battlefield]
 * ```
 *
 * Une contrainte sans zone balaie donc **tout le Board** — les deux Bases et tous les
 * Battlefields — et une contrainte `atBattlefield` (355.10.b) ne garde que les seconds. Ne
 * chercher qu'à la Base aurait rendu injouable, en silence, exactement la moitié du corpus visé,
 * puisque la task-06 y a mis des unités.
 *
 * **Les deux Bases et pas seulement la sienne** : la 355.9.b fait de « friendly » et « enemy » des
 * *restrictions*, ce qui suppose que les deux camps soient candidats avant filtrage. Restreindre la
 * recherche au siège qui joue ferait de « Kill an enemy unit » une clause sans cible.
 *
 * <a id="deflect"></a>
 * ## `[Deflect]` (809) — la cible est ÉCARTÉE, et c'est un aveu qui se compte
 *
 * ```
 * 356.2.a.2.  The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
 * 809.1.c.    "Spells and abilities an opponent controls that target [me] cost an amount of Power
 *             equal to [Deflect Value] more to play as an additional cost for each time they
 *             choose [me]."
 * ```
 *
 * Deflect ne rend pas intargetable : il rend **plus cher**. Et il le rend plus cher à l'étape 3
 * (356), c'est-à-dire *après* que la 355 a choisi la cible — ce qui est précisément l'ordre du
 * Process of Play que cette tranche a mis en place, et précisément ce qui rend l'oubli dangereux :
 * une cible à Deflect choisie sans surcoût serait une carte **jouée au mauvais prix**, ce qui ne
 * planterait rien et fausserait la partie.
 *
 * **⚠️ CETTE SECTION DISAIT « la contrainte n'admet PAS une cible qui porte le mot-clef », et c'est
 * la task-42 (tranche 2) qui l'a payé.** Le paragraphe d'origine annonçait sa propre levée mot pour
 * mot — « *ce qui le débloque est la 356.2, le calcul du Total Cost après le choix des cibles* » —
 * et c'est exactement ce qui est arrivé : le prix se calcule, donc la cible **est** offerte, à son
 * prix.
 *
 * <a id="trop-chere"></a>
 * ## Ce qui l'écarte désormais n'est plus le mot-clef mais le POOL — ⚖️ n°2 (option A)
 *
 * Une cible dont le surcoût rendrait la carte impayable **n'est pas offerte** : l'offre doit être
 * vraie (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`), donc elle pose la même question que le
 * paiement, par le même `PaymentSolver` (`DeflectBudget` `#pourquoi`). L'autre issue — l'offrir et
 * refuser ensuite — donnerait un `422` là où l'offre aurait dû se taire, et laisserait un joueur
 * reprendre (445.2.a) une carte qu'on l'a laissé poser.
 *
 * **Ce n'est pas une restriction de la 355.9**, et c'est ce qui explique où le filtre est posé : la
 * validité d'une cible et la payabilité d'un coût sont deux questions (355.9 contre 358.2). Le
 * filtre de prix vit donc **à côté** d'`admits()` et non dedans, et il ne s'applique que si
 * l'appelant a un coût à renchérir.
 *
 * <a id="sans-budget"></a>
 * ## Sans budget, la cible est ÉCARTÉE — et c'est la borne de la tranche
 *
 * `$budget === null` veut dire « *aucun coût à renchérir n'est connu ici* », et la réponse reste
 * celle d'avant : la cible est écartée. C'est le chemin des **capacités** (400, 402-407), que cette
 * tranche laisse dehors — un surcoût sur une capacité déclenchée demanderait l'étape 4 de la 405 et
 * le renoncement de la 405.2, que ce moteur ne pose pour aucune capacité. Offrir *moins* que la
 * règle est sûr ; faire résoudre une capacité qui n'a pas payé son surcoût ne l'est pas.
 *
 * **Il n'est écarté que pour un adversaire**, ce que la 809.1.c écrit : « *spells and abilities an
 * **opponent** controls* ». Viser sa propre unité à Deflect ne coûte rien de plus, donc rien ne
 * justifierait de l'écarter — ni de la taxer.
 *
 * <a id="untargetable"></a>
 * ## L'Untargetability (757-758) A un producteur depuis la task-89
 *
 * ```
 * 757.   Some Game Effects declare that a Game Object can't be chosen by a certain set of spells
 *        and abilities. Those effects designate the Game Object as Untargetable.
 * 758.   Untargetable Game Objects are not legal targets for the indicated spells and abilities.
 * 758.1. If a Game Object becomes untargetable for a spell or ability after becoming its target
 *        and before it resolves, the spell or ability will mistarget on resolution.
 * ```
 *
 * « *Game Effects* » : dans ce corpus, ce sont des capacités **statiques** (« *I can't be chosen by
 * enemy spells or abilities* »), et elles arrivent sur le plateau depuis que la 363 sait lire une
 * passive qui INTERDIT ({@see PassivePermission}). Le filtre vit dans `admits()`, en dernier
 * critère (`#untargetable-se-lit-en-dernier`), et il interroge le plateau par
 * {@see PermissionRestrictions} — une passive n'est stockée nulle part, donc « ce Ruin Runner
 * est-il intouchable ? » est une question et jamais un champ.
 *
 * **La 758.1 n'a AUCUN occupant, et ce n'est pas un oubli** : elle décrit un objet qui DEVIENT
 * intouchable entre le choix (355.15) et la résolution, or les deux seules sources de ce corpus
 * sont des passives permanentes dont la condition ne bouge qu'avec un Combat. Ce qui la rendrait
 * observable est une relecture de la légalité **à la résolution**, que la 359.3.e.2 décrit déjà
 * pour une cible disparue et qu'aucun pas ne fait aujourd'hui pour une cible devenue illégale.
 */
final readonly class RiftboundTargetView implements AffectedObjects
{
    public function __construct(
        private RiftboundHandView $cards,
        // 809 — la Deflect Value d'une candidate et le camp qui la contrôle, lus au même endroit
        // (`RiftboundDeflectCost` `#opponent`) que le surcoût réellement payé. Deux lectures
        // divergeraient sur la seule carte qu'un joueur regarde de près : celle qu'il vise.
        //
        // **Il a REMPLACÉ le compilateur ici**, et pas seulement pour la valeur : lire un artefact
        // reste le travail de `RiftboundEffectCompiler`, mais décider si la cible est *taxée*
        // demande aussi de savoir qui la contrôle (809.1.c). Les deux moitiés vivent donc ensemble,
        // et cette vue n'a plus rien à demander au corpus.
        private RiftboundDeflectCost $deflect,
        // 150.2 / 821.1.c — le TAG d'une candidate, lu **ici et pas dans la description** : la
        // ligne décrite par `RiftboundHandView` est recopiée dans la projection, donc y poser les
        // tags servirait au navigateur un champ que rien ne lui demande. Cette lecture est faite
        // seulement quand la contrainte en porte un (`#le-tag-ne-se-lit-que-s-il-est-demande`).
        private PrintedCharacteristics $printed,
        // 757-758 — l'Untargetability, lue au SEUL endroit qui décide d'une cible légale
        // (`#untargetable`). Elle n'a pas de champ sur la contrainte : ce n'est pas la carte qui
        // cible qui la porte, c'est la carte VISÉE, donc elle se lit sur le plateau et jamais sur
        // le `TargetRequirement`.
        private PermissionRestrictions $restrictions,
        // 355.9.b / 710 — la Might COURANTE d'une candidate et celle du référent d'une borne
        // ({@see \App\Plugin\Riftbound\Game\Play\MightBound} `#pourquoi`). Elle traverse
        // `UnitMight` — donc le `LayersResolver` — plutôt qu'un calcul local, pour la raison qui l'y
        // fait passer chez `EffectExecutor` `#snapshot` : deux définitions de « la Might de cette
        // unité » cohabiteraient dans le même moteur. Aucun cycle — le résolveur de couches ne
        // connaît ni cette vue ni les permissions.
        private UnitMight $might,
        // 479.3.a / 816.3 (task-185) — « *without [Temporary]* » : un mot-clef imprimé OU accordé, lu
        // par le lecteur unique de la couche 2 (`TargetRequirement` `#sans-ce-mot-clef`).
        private KeywordsResolver $keywords,
    ) {
    }

    /**
     * Les cibles que cette contrainte admet, décrites, **dans un ordre stable**.
     *
     * L'ordre est celui du plateau — la Base du siège 0, celle du siège 1, puis les Battlefields
     * dans l'ordre de la 190 — et il est un engagement, exactement comme celui de
     * `RiftboundTurnActions::forMainPhase()` : une politique qui prend « la première » doit prendre
     * la même sur deux parties de même graine, sinon deux mesures cessent d'être comparables.
     *
     * <a id="ici"></a>
     * ## « *here* » filtre la COLLECTE, comme `atBattlefield`, et pas `admits()`
     *
     * ```
     * 359.3.f.1. Some information used by abilities is referenced from the source of those
     *            abilities … words like "here," "my," or "its."
     * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
     *            Base.
     * ```
     *
     * `atSourceLocation` ne se lit sur aucune candidate — il compare **deux** Locations —, donc il
     * est appliqué là où les Locations existent : dans la collecte, à côté du `atBattlefield` de la
     * 355.10.b, et jamais dans `admits()` qui ne voit qu'une carte à la fois. Le `location` que
     * `RiftboundCardLocator` compose (`{zone}:{index}`) **est** l'identité d'une Location, donc la
     * comparaison est une égalité de chaînes et non une seconde notion de lieu.
     *
     * <a id="source-introuvable"></a>
     * **Une source qui n'est à aucune Location n'admet AUCUNE candidate**, et c'est un aveu et non
     * un repli : la 359.3.f.2.a dit qu'un référent qui ne trouve rien « *will return "null" and all
     * instructions related to it will be ignored* ». Rendre la liste entière ferait viser n'importe
     * où une capacité qui dit « ici » ; rendre `[]` la fait refuser par la 355.8, ce qui est
     * exactement ce que la règle demande. Le cas est atteignable — la source d'une capacité peut
     * mourir avant que son item ne soit finalisé (468.1) — et il n'est pas hypothétique.
     *
     * @param int         $chooserIndex     le **contrôleur de l'item**, jamais le joueur du tour —
     *                                      voir `TargetController` `#relatif`
     * @param string|null      $sourceInstanceId l'objet dont « *here* » parle (359.3.f.1). `null`
     *                                           quand l'appelant n'en a pas — une carte joue depuis
     *                                           la Chain (328), qui n'est pas une Location du Board
     * @param DeflectBudget|null $budget         809.1.c — de quoi dire si le surcoût d'une candidate
     *                                           est payable. `null` écarte toute cible à Deflect
     *                                           (`#sans-budget`)
     * @param int                $committed      809.1.c — le surcoût que les cibles DÉJÀ choisies de
     *                                           cette même pose imposent (`#trop-chere`), et celui
     *                                           que les instructions suivantes imposeront au minimum
     * @param array<int, string> $chosen         355.15 — les cibles déjà figées de cette pose,
     *                                           clefées par le rang du pas. Elles ne servent qu'à
     *                                           une borne de Might qui compare à un objet désigné
     *                                           plus tôt (`#le-referent-dune-borne`) et à
     *                                           l'exclusion d'un « *another* » lié à un rang
     *                                           (355.9.b) ; `[]` est le cas de tous les autres
     *                                           appelants
     * @param list<string>       $designated     355.13 / 355.11 — les objets DÉJÀ retenus à CE
     *                                           rang, quand la clause en fait désigner plusieurs.
     *                                           Ils sont retirés de l'offre (on ne désigne pas
     *                                           deux fois le même) et le premier pose la Location
     *                                           du groupe (`#le-groupe-dune-designation-multiple`) ;
     *                                           `[]` est le cas de toute clause à cible unique
     *
     * @param list<string>|null  $eventLocations 421.1 — les Locations du fait (`#au-lieu-dun-designe`)
     * @param list<string>|null  $eventLot       383.4.e.2.a — les objets du lot (`#parmi-les-objets-du-fait`)
     *
     * @return list<array<string, mixed>> la carte décrite, avec son `instanceId` et son `location`
     */
    public function legalFor(
        Boardgame $board,
        int $chooserIndex,
        TargetRequirement $requirement,
        ?string $sourceInstanceId = null,
        ?DeflectBudget $budget = null,
        int $committed = 0,
        array $chosen = [],
        array $designated = [],
        ?string $boundLocation = null,
        // 421.1 / 383.4.a — les Locations que le FAIT nomme, lues sur l'item par l'appelant
        // (`TargetRequirement` `#la-ou-le-fait-a-eu-lieu`) ; `null` partout où l'item n'en a pas.
        ?array $eventLocations = null,
        // `RiftboundDeflectCost` `#ignorer-en-payant` (task-196) — la carte EN MAIN dont on paie le coût,
        // quand aucune source n'est encore passée.
        ?string $payingCardId = null,
        // 808.1.d.3 (task-222) — `#ici-apres-la-mort` : la Location que la mort de la source a NOTÉE, lue sur l'item.
        ?string $notedSourceLocation = null,
        // 383.4.e.2.a (task-227) — les objets du LOT que l'acte a fait partir, lus sur l'item par l'appelant
        // (`TargetRequirement` `#parmi-les-objets-du-fait`) ; `null` partout où l'item n'en a pas.
        ?array $eventLot = null,
    ): array {
        // 355.9.a — une cible de JOUEUR n'a aucune candidate du Board : ce que la contrainte
        // remplace n'est pas un filtre mais la population entière (`#les-sieges`).
        if ($requirement->isPlayer()) {
            return $this->seats($board, $chooserIndex, $requirement);
        }

        $legal = $this->admitted(
            $this->boundedToTheirLocations(
                $this->boundedToOneLocation(
                    $this->collect($board, $requirement, $sourceInstanceId, $chooserIndex, $chosen, $notedSourceLocation),
                    $requirement,
                    $boundLocation,
                ),
                $requirement,
                $board,
                $chosen,
                $eventLocations,
            ),
            $chooserIndex,
            $requirement,
            $board,
            $budget,
            $committed,
            $sourceInstanceId,
            $chosen,
            $designated,
            // `RiftboundDeflectCost` `#ignorer-en-payant` (task-196) — la carte dont on paie le coût :
            // nommée par l'appelant, ou celle de la source.
            $payingCardId ?? ($sourceInstanceId === null ? null : $board->findCard($sourceInstanceId)?->cardId),
        );

        // <a id="parmi-les-objets-du-fait"></a>
        // 383.4.e.2.a (task-227) — « *one of them* » : la candidate est un objet du lot, et rien d'autre ; sans lot lu
        // (une carte en main, un item qui n'en porte pas), aucune — moins que la carte, jamais plus.
        if ($requirement->amongEventLot) {
            $legal = array_values(array_filter(
                $legal,
                static fn (array $candidate): bool => in_array((string) $candidate['instanceId'], $eventLot ?? [], true),
            ));
        }

        $rankOfController = $requirement->controllerOfStep;

        if ($rankOfController !== null && isset($chosen[$rankOfController])) {
            // `TargetRequirement` `#le-meme-controleur` — 740.1, lu sur la table figée (355.15).
            $controller = $board->findCard($chosen[$rankOfController])?->controllerIndex();
            $legal = array_values(array_filter(
                $legal,
                static fn (array $candidate): bool => $controller !== null
                    && $board->findCard((string) $candidate['instanceId'])?->controllerIndex() === $controller,
            ));
        }

        // 206 / 355.16 (task-191) — `TargetRequirement` `#au-plus-le-cout-du-designe` et son miroir,
        // lus sur la table figée (le rang du coût compris, `StepBinding` `#le-rang-du-cout`).
        $legal = $this->boundedByADesignatedCost($board, $requirement, $legal, $chosen);

        $attachedTo = $requirement->attachedToStep;

        if ($attachedTo !== null) {
            // `TargetRequirement` `#attache-au-designe` — 718, lu sur la table figée (355.15).
            $topMost = $chosen[$attachedTo] ?? null;
            $legal = array_values(array_filter(
                $legal,
                static fn (array $candidate): bool => $topMost !== null
                    && $board->findCard((string) $candidate['instanceId'])?->attachedToInstanceId() === $topMost,
            ));
        }

        $later = $requirement->colocated;

        if ($later === null || $later->boundRank() === null) {
            return $legal;
        }

        // 357.2 (task-191) — `TargetRequirement` `#la-population-dun-cout` : le coût est payé, la
        // 355.16 a eu sa réponse (l'objet tué n'est plus là pour la redonner).
        if ($later->boundsAPaidCost && $board->chain()->oldestPending()?->paidDesignation() !== null) {
            return $legal;
        }

        // <a id="la-suite-doit-pouvoir-repondre"></a>
        // 355.16 — une candidate n'est offerte que si la clause qui se bornera à SA Location y a
        // encore une réponse ({@see TargetRequirement} `#le-lieu-que-la-suite-exige`). La question
        // est posée au MÊME énumérateur, la désignée supposée figée à son rang : ce qui est promis
        // ici est ce que le rang suivant offrira.
        $rank = $later->boundRank();

        return array_values(array_filter(
            $legal,
            fn (array $candidate): bool => $this->legalFor(
                $board,
                $chooserIndex,
                $later,
                $sourceInstanceId,
                $budget,
                $committed,
                array_replace($chosen, [$rank => (string) $candidate['instanceId']]),
                boundLocation: $boundLocation,
                eventLocations: $eventLocations,
                eventLot: $eventLot,
            ) !== [],
        ));
    }

    /**
     * `TargetRequirement` `#au-plus-le-cout-du-designe` — les candidates dont le coût IMPRIMÉ (206) est
     * au plus (ou au moins) celui de l'objet désigné au rang cité. Un rang pas encore désigné ne borne
     * rien.
     *
     * @param list<array<string, mixed>> $legal
     * @param array<int, string>         $chosen
     *
     * @return list<array<string, mixed>>
     */
    private function boundedByADesignatedCost(Boardgame $board, TargetRequirement $requirement, array $legal, array $chosen): array
    {
        foreach ([[$requirement->printedCostAtMostOfStep, true], [$requirement->printedCostAtLeastOfStep, false]] as [$rank, $atMost]) {
            $designated = $rank === null || !isset($chosen[$rank]) ? null : $board->findCard($chosen[$rank]);

            if ($designated === null) {
                continue;
            }

            $bound = $this->printed->printedCostOf($designated);
            $legal = array_values(array_filter($legal, function (array $candidate) use ($board, $bound, $atMost): bool {
                $card = $board->findCard((string) $candidate['instanceId']);

                if ($card === null) {
                    return false;
                }

                $cost = $this->printed->printedCostOf($card);

                return $atMost
                    ? $cost->energy <= $bound->energy && $cost->power <= $bound->power
                    : $cost->energy >= $bound->energy && $cost->power >= $bound->power;
            }));
        }

        return $legal;
    }

    /**
     * <a id="au-lieu-dun-designe"></a>
     * **198.2 / 421.1 — les candidates bornées aux Locations que la clause NOMME par un autre objet**
     * (task-157) : celle de l'objet désigné à un rang antérieur (`#au-lieu-dun-designe` de
     * {@see TargetRequirement}, 199.1 pour un Battlefield désigné), ou celles du fait qui a fait
     * partir la capacité (`#la-ou-le-fait-a-eu-lieu`).
     *
     * **Un rang pas encore désigné ne borne rien** : c'est l'offre d'une carte en main, et la 355.16
     * est tenue par la clause du rang cité (`#la-suite-doit-pouvoir-repondre`). **Un désigné qui a
     * quitté le Board ne laisse aucune candidate** — sa Location est `null` (359.3.e.12), et rien
     * n'est « au même endroit » que rien.
     *
     * @param list<array{0: CardInstance, 1: string}> $candidates
     * @param array<int, string>                      $chosen
     * @param list<string>|null                       $eventLocations
     *
     * @return list<array{0: CardInstance, 1: string}>
     */
    private function boundedToTheirLocations(
        array $candidates,
        TargetRequirement $requirement,
        Boardgame $board,
        array $chosen,
        ?array $eventLocations,
    ): array {
        $bounds = null;
        $rank = $requirement->atLocationOfStep;

        if ($rank !== null && isset($chosen[$rank])) {
            $location = $board->locationOfDesignated($chosen[$rank]);
            $bounds = $location === null ? [] : [$location];
        }

        if ($requirement->atEventLocations) {
            $bounds = $eventLocations ?? [];
        }

        // 355.5 / 355.16 (task-192) — `TargetRequirement` `#ailleurs-que-le-designe` : « *at a different
        // location* » que l'objet de ce rang ; un désigné parti du Board ne borne plus rien.
        $other = $requirement->notAtLocationOfStep;
        $elsewhere = $other !== null && isset($chosen[$other]) ? $board->locationOfDesignated($chosen[$other]) : null;

        return array_values(array_filter(
            $candidates,
            static fn (array $candidate): bool => $requirement->admitsLocation($candidate[1], $bounds)
                && ($elsewhere === null || $candidate[1] !== $elsewhere),
        ));
    }

    /**
     * <a id="les-sieges"></a>
     * **355.9.a — les JOUEURS qu'une cible de joueur admet**, dans la forme d'une candidate.
     *
     * ```
     * 355.9.a.  … It is a permanent or rune on the board, a spell or ability on the chain, A PLAYER
     *           or zone…
     * 740.2.a.  An opponent is any player that is not you or your teammate.
     * ```
     *
     * **Trois `null` ENSEMBLE, et c'est un aveu et non un manque** : un joueur n'a ni carte, ni nom
     * de corpus, ni Location, donc `cardId`, `name` et `location` valent `null` tous les trois — la
     * forme exacte que `chain.items[].source` sert déjà pour une capacité retardée (393). Y recopier
     * « Joueur 2 » fabriquerait une étiquette que le moteur invente, ce que
     * `.agent/plateau.md` refuse pour la Base d'un `location:`.
     *
     * **`instanceId` porte `player:{siège}`**, ce qui est ce que la 355.15 figera dans les `choices`
     * de l'item : un identifiant d'instance ne peut pas valoir un entier nu (les deux se lisent au
     * même endroit), et le préfixe est ce qui les sépare sans une seconde clef.
     *
     * **L'ordre met l'ADVERSAIRE en tête**, et c'est un aveu assumé : la politique CPU du genre
     * `target` prend la première offerte (`FirstLegalTargetPolicy`), donc un « *choose a player* »
     * joué par un siège CPU vise l'autre — ce qu'un joueur ferait, mais que rien n'a mesuré.
     *
     * @return list<array<string, mixed>>
     */
    private function seats(Boardgame $board, int $chooserIndex, TargetRequirement $requirement): array
    {
        $role = $requirement->playerRole;
        $seats = [];

        foreach ($board->players() as $seatIndex => $player) {
            if ($role !== null && !$role->admits($seatIndex, $chooserIndex)) {
                continue;
            }

            $seats[$seatIndex] = [
                'instanceId' => PlayerTarget::of($seatIndex),
                'cardId' => null,
                'name' => null,
                'location' => null,
                'seatIndex' => $seatIndex,
            ];
        }

        // 740.2.a — l'adversaire d'abord, voir ci-dessus.
        uksort($seats, static fn (int $a, int $b): int => ($a === $chooserIndex ? 1 : 0) <=> ($b === $chooserIndex ? 1 : 0));

        return array_values($seats);
    }

    /**
     * **355.10.d — les objets qu'un `each` affecte** ({@see AffectedObjects}), c'est-à-dire les
     * mêmes candidats que ci-dessus, sans la question du prix.
     *
     * <a id="pas-taxe"></a>
     * ## Pourquoi le filtre de Deflect ne s'applique PAS ici, et c'est une règle
     *
     * ```
     * 809.1.c. "Spells and abilities an opponent controls THAT TARGET [me] cost an amount of Power
     *          equal to [Deflect Value] more to play…"
     * ```
     *
     * Le surcoût de la 809 se déclenche sur un **ciblage**, et un `each` n'en est pas un (355.10.d).
     * Une unité à `[Deflect]` prise dans un « *deal 1 to each enemy unit* » ne renchérit donc rien,
     * et l'écarter faute de budget — ce que `#sans-budget` fait pour une cible — retirerait de
     * l'ensemble un objet que la carte affecte. Le moteur appliquerait **moins** que la carte.
     *
     * **C'est la SEULE différence avec `legalFor()`**, et elle est de règle et non de commodité : la
     * collecte (141.1.a.1), le filtre de Location (359.3.f.1) et l'admission (355.9.b) sont la
     * **même** méthode pour les deux, parce que « quelles unités ennemies sont ici » n'a qu'une
     * réponse ({@see AffectedObjects} `#le-meme-evaluateur`).
     *
     * **Il rend des instances et non des cartes décrites** : personne ne montre cet ensemble à un
     * joueur — il n'y a rien à choisir —, donc la description du corpus est une lecture de plus
     * pour rien. Ce que l'exécuteur veut est l'objet sur lequel agir.
     *
     * @return list<CardInstance>
     */
    public function matching(
        Boardgame $board,
        int $seatIndex,
        TargetRequirement $requirement,
        ?string $sourceInstanceId = null,
        array $chosen = [],
    ): array {
        $candidates = $this->collect($board, $requirement, $sourceInstanceId, $seatIndex);
        $positions = $this->admittedPositions(
            $candidates,
            $this->describe($candidates),
            $seatIndex,
            $requirement,
            $board,
            $sourceInstanceId,
            // 355.9.b / 355.15 (task-157) — la borne qui compare à un objet DÉSIGNÉ se lit sur la
            // table figée, comme pour une cible (`#le-referent-dune-borne`).
            $chosen,
        );

        return array_map(
            static fn (int $position): CardInstance => $candidates[$position][0],
            $positions,
        );
    }

    /**
     * Les objets du Board que la contrainte peut concerner, **avant** tout filtre de carte.
     *
     * Extraite pour que `legalFor()` et `matching()` balaient les mêmes zones dans le même ordre :
     * c'est la moitié de `#le-meme-evaluateur` qui ne dépend pas du corpus.
     *
     * @param array<int, string> $chosen 355.15 — la table figée, que seule la Chain lit (`#lui-et-aucun-autre`)
     *
     * @return list<array{0: CardInstance, 1: string}>
     */
    private function collect(
        Boardgame $board,
        TargetRequirement $requirement,
        ?string $sourceInstanceId,
        int $chooserIndex = 0,
        array $chosen = [],
        ?string $notedSourceLocation = null,
    ): array {
        $candidates = [];

        // 355.9.a.2 — « *"Spell" and "ability" refer to objects on the Chain* ». Aucune candidate
        // du Board dans ce cas : ce n'est pas un filtre de plus, c'est une autre zone
        // (`TargetRequirement` `#sur-la-chain`).
        if ($requirement->onChain) {
            return $this->onTheChain($board, $sourceInstanceId, $requirement, $chooserIndex, $chosen);
        }

        // <a id="dans-une-zone"></a>
        // 355.9.a — « *a card in a zone other than the Board* », la TROISIÈME famille de cette
        // règle et le second champ qui remplace le balayage au lieu de le restreindre
        // ({@see TargetZone} `#pourquoi-ici`). La zone est celle du CHOISISSEUR (740.1.a), et
        // c'est la seule raison pour laquelle cette méthode reçoit son siège.
        if ($requirement->zone !== null) {
            // 108.2 / 417.1.c (task-156) — « *from trashes* » : la zone de CHAQUE joueur
            // ({@see TargetRequirement} `#toutes-les-zones`), dans l'ordre des sièges.
            if ($requirement->everyOwner) {
                return [
                    ...$this->inTheZone($board, $requirement->zone, $chooserIndex),
                    ...$this->inTheZone($board, $requirement->zone, $chooserIndex, TargetController::Enemy),
                ];
            }

            $inTheZone = $this->inTheZone($board, $requirement->zone, $chooserIndex, $requirement->zoneOwner);

            // 428.3 (task-193) — « *a unit banished WITH THIS* » : la marque `banishedBy` de la source
            // ({@see TargetRequirement} `#bannie-par-la-source`).
            if ($requirement->banishedBySource) {
                $inTheZone = array_values(array_filter(
                    $inTheZone,
                    static fn (array $candidate): bool => $sourceInstanceId !== null
                        && $candidate[0]->banishedBy() === $sourceInstanceId,
                ));
            }

            // 108.3.e / 107.1.d (task-160) — « *from your Champion Zone or the board* » : l'union avec
            // le Board, deux zones publiques ({@see TargetRequirement} `#la-zone-ou-le-board`).
            return $requirement->alsoOnBoard ? [...$inTheZone, ...$this->unitsOnTheBoard($board)] : $inTheZone;
        }

        // <a id="un-battlefield-designe"></a>
        // 355.9.a / 199.1 — « *Choose a battlefield* » (task-157) : une zone est une cible possible,
        // et un Battlefield est « *both a location and also a Game Object at that location* ». Il
        // est balayé seulement quand la clause admet cette classification, donc aucune population
        // d'unités ne s'en trouve élargie.
        if (in_array('battlefield', $requirement->cardTypeIds, true) && !$requirement->atBase) {
            foreach ($board->battlefields() as $index => $battlefield) {
                // 355.5 / 170.11.a (task-192) — « *a battlefield where you have units* » (`Moonfall`) :
                // {@see \App\Plugin\Riftbound\Game\Effect\LocationFilter}, lu pour le siège qui choisit.
                if ($requirement->battlefieldIs?->admits($board, $index, $chooserIndex) === false) {
                    continue;
                }

                $candidates[] = [$battlefield->card, RiftboundCardLocator::at(ZoneId::Battlefield, $index)];
            }
        }

        if (!$requirement->atBattlefield) {
            // 141.1.a.1 — l'autre Location d'une unité sur le Board. Les deux Bases, pour la raison
            // que `#ou` donne : « enemy » est une restriction, pas un périmètre de recherche.
            foreach ($board->players() as $seatIndex => $player) {
                // 198.1 — « *in YOUR base* » (`TargetRequirement` `#dans-une-base`) : la Base du
                // siège que la clause nomme, relatif au choisisseur (740.1.a).
                if ($requirement->baseOwner?->admits($chooserIndex, $seatIndex) === false) {
                    continue;
                }

                foreach ($player->base->cards() as $card) {
                    $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::Base, $seatIndex)];
                }
            }
        }

        // 198.1 — « *in a base* » ne balaie aucun Battlefield (`#dans-une-base`).
        foreach ($requirement->atBase ? [] : $board->battlefields() as $index => $battlefield) {
            foreach ($battlefield->units->cards() as $card) {
                $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::Battlefield, $index)];
            }
        }

        // <a id="la-carte-face-cachee"></a>
        // 107.3 / 811.5 — « *or [Hidden] card* » (`Pack of Wonders`, task-155) : la population
        // alternative atteint les Facedown Zones, que le balayage du Board ne regarde pas
        // ({@see TargetRequirement} `#la-population-alternative`). La carte cachée est contrôlée par
        // le contrôleur du Battlefield (107.3.c), donc la restriction « *friendly* » s'y lit comme
        // ailleurs ; son identité reste celle que la projection masque à l'autre siège (128.6).
        if ($requirement->alternativeKeyword !== null && !$requirement->atSourceLocation) {
            foreach ($board->battlefields() as $index => $battlefield) {
                foreach ($battlefield->facedownZone->cards() as $card) {
                    $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::FacedownZone, $index)];
                }
            }
        }

        // 355.9.a.4 / 107.4 — « *"Legend" refers to a legend in the Legend Zone* », et la Legend
        // Zone est du Board (107.4.c : la Champion Legend y est un Game Object). Balayée seulement
        // quand la clause admet une légende — « *something … exhausted* », task-154
        // (`RiftboundEffectCompiler` `#quelque-chose-dexhausted`) — et jamais « *at a
        // battlefield* » ni « *here* » : la 107.4.b en fait une zone qui n'est pas une Location.
        if (!$requirement->atBattlefield && !$requirement->atSourceLocation
            && in_array('legend', $requirement->cardTypeIds, true)
        ) {
            foreach ($board->players() as $seatIndex => $player) {
                foreach ($player->legendZone->cards() as $card) {
                    $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::LegendZone, $seatIndex)];
                }
            }
        }

        if ($requirement->attachedToSource) {
            // 718 — « *attached to me* » ({@see TargetRequirement} `#attache-a-la-source`).
            $candidates = array_values(array_filter(
                $candidates,
                static fn (array $candidate): bool => $requirement->admitsAttachment($candidate[0], $sourceInstanceId),
            ));
        }

        // 132.1 (task-194) — « *a card with my name* » ({@see TargetRequirement} `#du-nom-de-la-source`).
        if ($requirement->sharesNameWithSource) {
            $source = $sourceInstanceId === null ? null : $board->findCard($sourceInstanceId);
            $name = $source === null ? null : $this->printed->nameOf($source);
            $candidates = $name === null ? [] : array_values(array_filter(
                $candidates,
                fn (array $candidate): bool => $this->printed->nameOf($candidate[0]) === $name,
            ));
        }

        // 763 (task-204) — « *with the named tag* » ({@see TargetRequirement} `#du-tag-nomme`).
        if ($requirement->hasNamedTag) {
            $source = $sourceInstanceId === null ? null : $board->findCard($sourceInstanceId);
            $tag = $source?->namedValue(NamingVocabulary::Tag);
            $candidates = $tag === null ? [] : array_values(array_filter(
                $candidates,
                fn (array $candidate): bool => in_array($tag, $this->printed->tagsOf($candidate[0]), true),
            ));
        }

        // 359.3.f.1 (task-183) — « *at a different location* » : l'autre moitié de la même comparaison
        // ({@see TargetRequirement} `#ailleurs-que-la-source`).
        if ($requirement->awayFromSource) {
            $here = $this->locationOf($board, $sourceInstanceId);

            $candidates = $here === null
                ? []
                : array_values(array_filter(
                    $candidates,
                    static fn (array $candidate): bool => $candidate[1] !== $here,
                ));
        }

        if ($requirement->atSourceLocation) {
            // <a id="ici-apres-la-mort"></a>
            // 808.1.d.3 (task-222) — « *Before the card is moved to the Trash, note its location … to process the
            // trigger* » : une source qui a quitté le Board (le `[Deathknell]` du Bomb, 187.12) a pour « *here* » la
            // Location que sa mort a notée (la clef `at` du fait), et jamais aucune — ce que `locationOf()` rendrait.
            $here = $this->locationOf($board, $sourceInstanceId) ?? $notedSourceLocation;

            $candidates = $here === null
                ? []
                : array_values(array_filter(
                    $candidates,
                    static fn (array $candidate): bool => $candidate[1] === $here,
                ));
        }

        return $candidates;
    }

    /**
     * <a id="la-borne-dune-carte-cachee"></a>
     * **811.1.d.2 — les candidates d'une carte jouée depuis la FACE CACHÉE sont celles du
     * Battlefield où elle était cachée.**
     *
     * ```
     * 811.1.d.   Some choices made while playing a card from Hidden are restricted to the
     *            battlefield where it was hidden. A card cannot be played from Hidden if it is a
     *            spell with no valid targets under these restrictions.
     * 811.1.d.2. If a hidden spell or a play effect of a hidden permanent chooses any targets,
     *            those targets must be chosen from among options at that battlefield, UNLESS the
     *            ability explicitly restricts targeting in a way that makes this impossible.
     * 811.1.d.4. Each target is treated separately and individually when processing this rule.
     * ```
     *
     * **C'est un filtre de LOCATION posé par l'ORIGINE, jamais un champ de la contrainte** : ce qui
     * borne ne vient pas de la carte (que `TargetRequirement` décrit) mais de l'ACTE de jeu, donc
     * il s'applique en sortie du balayage — au même endroit et de la même façon que le « *here* »
     * d'`atSourceLocation`, sur la chaîne de `RiftboundCardLocator`.
     *
     * <a id="la-clause-qui-lexclut"></a>
     * **La clause « *unless … makes this impossible* » est STRUCTURELLE et se lit sur la
     * contrainte** ({@see TargetRequirement::admitsALocationBound()}) : un Chain Item (355.9.a.2),
     * une carte d'une zone hors Board (355.9.a) et un JOUEUR n'ont **aucune Location**, donc les
     * borner ne laisserait aucune candidate à des clauses que la règle ne veut pas fermer. Les
     * trois sont lues sur la contrainte elle-même plutôt que devinées d'un texte.
     *
     * **La 811.1.d.4 est vraie par construction** : chaque rang appelle `legalFor()` séparément,
     * donc chaque cible est bornée pour son propre compte.
     *
     * @param list<array{0: CardInstance, 1: string}> $candidates
     *
     * @return list<array{0: CardInstance, 1: string}>
     */
    private function boundedToOneLocation(
        array $candidates,
        TargetRequirement $requirement,
        ?string $boundLocation,
    ): array {
        if ($boundLocation === null || !$requirement->admitsALocationBound()) {
            return $candidates;
        }

        return array_values(array_filter(
            $candidates,
            static fn (array $candidate): bool => $candidate[1] === $boundLocation,
        ));
    }

    /**
     * <a id="dans-une-zone-du-controleur"></a>
     * **355.9.a / 420.3 — les cartes d'une zone HORS Board que la clause peut viser.**
     *
     * ```
     * 355.9.a.  … or a card in a zone other than the Board.
     * 108.2.d.  The Trash is a public zone.
     * 108.7.    A player's hand is private information.
     * ```
     *
     * Le pendant de `#sur-la-chain` pour la troisième famille de la 355.9.a, et il en partage la
     * forme : une liste `{instance, location}` que le filtre ordinaire traverse ensuite. Ce qui
     * change est **seulement** où l'on regarde — la 420.1.a nomme les deux zones d'où une carte
     * peut partir, et la 420.3.b ne change rien à ce que la 355.9 admet une fois la zone ouverte.
     *
     * **La `location` est composée par le MÊME {@see RiftboundCardLocator} que partout ailleurs** :
     * `trash:{siège}` et `hand:{siège}`, deux valeurs du vocabulaire fermé de `ZoneId` que la
     * projection sait déjà imprimer. En inventer une seconde forme ferait deux façons de nommer un
     * endroit, ce que `#jamais-deux-listes` refuse d'une liste comme d'un nom.
     *
     * @return list<array{0: CardInstance, 1: string}>
     */
    private function inTheZone(
        Boardgame $board,
        TargetZone $zone,
        int $chooserIndex,
        ?TargetController $owner = null,
    ): array {
        // 425.3.a — À QUI est cette zone. Le choisisseur par défaut (740.1.a) ; le siège d'en face
        // quand une révélation vient de rendre sa main publique pour la durée de la résolution
        // ({@see TargetZone} `#le-controleur`). La résolution du siège est celle de
        // `TargetController` lu sur une candidate, à l'envers : ici c'est la ZONE qu'on situe.
        $ownerIndex = $owner === TargetController::Enemy ? 1 - $chooserIndex : $chooserIndex;

        $player = $board->player($ownerIndex);

        $cards = match ($zone) {
            TargetZone::Trash => $player->trash->cards(),
            TargetZone::Hand => $player->hand->cards(),
            TargetZone::ChampionZone => $player->championZone->cards(),
            TargetZone::Banishment => $player->banishment->cards(),
        };

        $location = RiftboundCardLocator::at(
            match ($zone) {
                TargetZone::Trash => ZoneId::Trash,
                TargetZone::Hand => ZoneId::Hand,
                TargetZone::ChampionZone => ZoneId::ChampionZone,
                TargetZone::Banishment => ZoneId::Banishment,
            },
            $ownerIndex,
        );

        $candidates = [];
        foreach ($cards as $card) {
            $candidates[] = [$card, $location];
        }

        return $candidates;
    }

    /**
     * **107.1.d — les objets des deux Bases et des Battlefields**, sans aucune borne de lieu : la
     * moitié Board de `#la-zone-ou-le-board` (task-160), que le filtre ordinaire traverse ensuite.
     *
     * @return list<array{0: CardInstance, 1: string}>
     */
    private function unitsOnTheBoard(Boardgame $board): array
    {
        $candidates = [];

        foreach ($board->players() as $seatIndex => $player) {
            foreach ($player->base->cards() as $card) {
                $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::Base, $seatIndex)];
            }
        }

        foreach ($board->battlefields() as $index => $battlefield) {
            foreach ($battlefield->units->cards() as $card) {
                $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::Battlefield, $index)];
            }
        }

        return $candidates;
    }

    /**
     * <a id="sur-la-chain"></a>
     * **355.9.a.2 / 355.9.c — les Chain Items qu'un « *Counter a spell* » peut viser.**
     *
     * ```
     * 329.       A Chain Item is either Pending or Finalized.
     * 337.1.     The oldest Pending Chain Item must be finished being played by its controller.
     * 355.9.a.2. "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
     * 355.9.c.   It is not the spell or ability itself.
     * ```
     *
     * **Trois bornes, et chacune retire quelque chose que la précédente laissait passer** :
     *
     * - **finalisés seulement** (329) : un item **Pending** est encore en train d'être joué par son
     *   contrôleur (337.1), donc il n'a pas fini d'être posé — et le sort qui contre est lui-même
     *   Pending pendant qu'il choisit sa cible. Les prendre rendrait la source candidate à
     *   elle-même par un autre chemin que celui que la 355.9.c ferme ;
     * - **des CARTES, jamais une capacité** : le corpus n'écrit `counter` qu'avec
     *   `cardTypeIds: ['spell']`, et une capacité n'a pas de carte à décrire — son item porte le
     *   `instanceId` de sa **source**, qui n'a pas quitté sa zone (377.3.a.1). « *Counter an
     *   ability* » demanderait de nommer un item plutôt qu'une carte, ce qu'aucun identifiant de ce
     *   moteur ne sait faire ;
     * - **jamais la source** (355.9.c), l'exemple que la règle donne elle-même.
     *
     * **La Location servie est `chain`, sans index** (330.1 : il n'y a qu'une Chain), ce que le
     * vocabulaire fermé de `RiftboundCardLocator` sait déjà écrire — donc `awaiting.detail` d'une
     * cible sert cette valeur sans qu'une ligne de projection ait à être écrite.
     *
     * @param array<int, string> $chosen
     *
     * @return list<array{0: CardInstance, 1: string}>
     */
    private function onTheChain(
        Boardgame $board,
        ?string $sourceInstanceId,
        TargetRequirement $requirement,
        int $chooserIndex,
        array $chosen = [],
    ): array {
        $candidates = [];

        foreach ($board->chain()->items() as $item) {
            $isAbility = $item->kind === ChainItemKind::Ability;

            if ($item->status() !== ChainItemStatus::Finalized || ($isAbility && !$requirement->includesAbilities)) {
                continue;
            }

            if ($item->instanceId === $sourceInstanceId) {
                // 355.9.c — « *A spell that says "Counter a spell" cannot target itself.* »
                continue;
            }

            // 383.4.b.3 (task-165) — « *… that chooses a friendly unit or gear* »
            // ({@see TargetRequirement} `#ce-que-litem-a-choisi`).
            if ($requirement->chooses !== null && !$this->choseAmong($board, $item, $requirement->chooses, $chooserIndex)) {
                continue;
            }

            // 359.3.e.9.a (task-182) — « *that chooses IT and no other friendly unit* »
            // ({@see TargetRequirement} `#lui-et-aucun-autre`), lu sur la table figée (355.15).
            $only = $requirement->choosesOnlyStep;

            if ($only !== null && $requirement->chooses !== null && isset($chosen[$only])
                && $this->choseAmongOnly($board, $item, $requirement->chooses, $chooserIndex) !== [$chosen[$only]]
            ) {
                continue;
            }

            // 377.3.a.1 (task-165) — une CAPACITÉ n'a aucune carte sur la Chain : la candidate est sa
            // SOURCE, là où elle est ({@see TargetRequirement} `#un-sort-ou-une-capacite`).
            $card = $isAbility
                ? ($item->instanceId === null ? null : $board->findCard($item->instanceId))
                : $board->chain()->zone->find($item->sourceInstanceId());

            if ($card !== null) {
                $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::Chain)];
            }
        }

        return $candidates;
    }

    /**
     * **383.4.b.3 / 355.6 — cet item a-t-il désigné un objet que la contrainte admet ?** Les cibles
     * figées (355.15), lues sur le plateau de l'instant : un objet parti n'est plus « *a friendly
     * unit* » (359.3.e.12).
     */
    private function choseAmong(Boardgame $board, ChainItem $item, TargetRequirement $chooses, int $chooserIndex): bool
    {
        return $this->choseAmongOnly($board, $item, $chooses, $chooserIndex) !== [];
    }

    /**
     * **359.3.e.9.a — les objets que cet item a désignés et que la contrainte admet**, sans doublon :
     * un objet resté sur le Board compte même s'il est devenu invalide, un objet parti hors du Board
     * ne compte plus (`TargetRequirement` `#lui-et-aucun-autre`).
     *
     * @return list<string>
     */
    private function choseAmongOnly(Boardgame $board, ChainItem $item, TargetRequirement $chooses, int $chooserIndex): array
    {
        $admitted = [];

        foreach ($item->chosenTargets() as $instanceId) {
            $card = $board->findCard($instanceId);

            if ($card === null || !$card->zone()->isOnBoard()) {
                continue;
            }

            $types = array_values(array_map(strval(...), $this->cards->describe([$card])[0]['types'] ?? []));

            if ($chooses->admitsTypes($types)
                && $chooses->controller?->admits($chooserIndex, $card->controllerIndex()) !== false
            ) {
                $admitted[$instanceId] = $instanceId;
            }
        }

        return array_values($admitted);
    }

    /**
     * <a id="une-relation-tient"></a>
     * **355.9.b (task-208) — une des relations de la clause tient-elle pour cette candidate ?** ({@see TargetRelation})
     *
     * - **461 / 466.2.c.3 — « *in combat with* »** : la candidate est dans le Combat en cours (désignée Attacker ou
     *   Defender au Battlefield du Combat, `TargetRequirement` `#en-combat`), et une unité de l'AUTRE désignation au
     *   même Battlefield — le camp opposé, la 464 n'en admettant que deux — est décrite par la relation ;
     * - **355.6 / 355.15 — « *being chosen by* »** : un sort sur la Chain, décrit par la relation, a la candidate parmi
     *   ses cibles figées (`ChainItem::chosenTargets()`).
     *
     * L'autre objet se lit sur ses caractéristiques IMPRIMÉES (sa classification, ses domaines) et son camp relatif au
     * siège qui choisit (740.1.a).
     *
     * @param list<TargetRelation> $relations
     */
    private function holdsARelation(Boardgame $board, array $relations, CardInstance $instance, int $chooserIndex): bool
    {
        foreach ($relations as $relation) {
            $holds = match ($relation->kind) {
                TargetRelationKind::InCombatWith => $this->inCombatWith($board, $relation, $instance, $chooserIndex),
                TargetRelationKind::ChosenBy => $this->chosenBy($board, $relation, $instance, $chooserIndex),
            };

            if ($holds) {
                return true;
            }
        }

        return false;
    }

    /** `#une-relation-tient` — 461 / 466.2.c.3 : une unité du camp opposé du Combat en cours, décrite par la relation. */
    private function inCombatWith(Boardgame $board, TargetRelation $relation, CardInstance $instance, int $chooserIndex): bool
    {
        $side = self::combatSide($board, $instance);
        $location = $side === null ? null : $board->locationOf($instance->instanceId);
        $index = $location === null ? null : PlayLocation::fromId($location)->battlefieldIndex;

        foreach ($index === null ? [] : $board->battlefieldAt($index)->units->cards() as $other) {
            $otherSide = self::combatSide($board, $other);

            if ($otherSide !== null && $otherSide !== $side && $relation->admitsOther(
                $chooserIndex,
                $other->controllerIndex(),
                $this->printed->cardTypesOf($other),
                $this->printed->domainsOf($other),
            )) {
                return true;
            }
        }

        return false;
    }

    /** 466.2.c.3 — la désignation de Combat de cette unité, `null` hors du Combat en cours (`TargetRequirement` `#en-combat`). */
    private static function combatSide(Boardgame $board, CardInstance $unit): ?string
    {
        if (!(new TargetRequirement(['unit'], inCombat: true))->admitsCombat($board, $unit)) {
            return null;
        }

        return in_array(Showdown::ATTACKER, $unit->statusMarkers(), true) ? Showdown::ATTACKER : Showdown::DEFENDER;
    }

    /** `#une-relation-tient` — 355.6 / 355.15 : un sort de la Chain, décrit par la relation, a désigné la candidate. */
    private function chosenBy(Boardgame $board, TargetRelation $relation, CardInstance $instance, int $chooserIndex): bool
    {
        foreach ($board->chain()->items() as $item) {
            if ($item->kind !== ChainItemKind::Spell || !in_array($instance->instanceId, $item->chosenTargets(), true)) {
                continue;
            }

            $card = $board->chain()->zone->find($item->sourceInstanceId());

            if ($card !== null && $relation->admitsOther(
                $chooserIndex,
                $item->controllerIndex,
                $this->printed->cardTypesOf($card),
                $this->printed->domainsOf($card),
            )) {
                return true;
            }
        }

        return false;
    }

    /**
     * **141.1.a.1** — la Location de cet objet sur le Board, ou `null` s'il n'y en a pas
     * (`#source-introuvable`).
     *
     * Elle balaie les MÊMES zones que la collecte ci-dessus et compose le lieu par le MÊME
     * `RiftboundCardLocator` : une seconde façon de nommer une Location finirait par ne plus
     * coïncider avec la première, et le désaccord se lirait comme « aucune cible légale ».
     */
    private function locationOf(Boardgame $board, ?string $sourceInstanceId): ?string
    {
        if ($sourceInstanceId === null) {
            return null;
        }

        foreach ($board->players() as $seatIndex => $player) {
            if ($player->base->find($sourceInstanceId) !== null) {
                return RiftboundCardLocator::at(ZoneId::Base, $seatIndex);
            }
        }

        foreach ($board->battlefields() as $index => $battlefield) {
            // <a id="la-carte-dun-lieu-est-le-lieu"></a>
            // 141.1.a.1 / 359.3.f.1 — **la carte d'un Battlefield n'est pas dans sa garnison, elle
            // EST le lieu**, donc son « *here* » se résout à son PROPRE index. `Boardgame::
            // locationOf()` ne saurait pas le dire (il ne cherche que les occupants), et c'est
            // exactement la lecture que {@see \App\Plugin\Riftbound\Game\Layers\
            // PermissionRestrictions} `sources()` fait depuis la task-89 pour `Vilemaw's Lair` :
            // la même règle, côté CIBLAGE au lieu du côté PASSIVES.
            //
            // **Sans elle, une capacité de LIEU qui cible « ici » n'a AUCUNE candidate** et part
            // pour être retirée aussitôt (383.3.a.2) — mesuré sur `Dusk Rose Lab` (unl-209-219),
            // dont le « *Kill a friendly unit here* » partait 45 fois et était retiré 45 fois.
            if ($battlefield->card->instanceId === $sourceInstanceId) {
                return RiftboundCardLocator::at(ZoneId::Battlefield, $index);
            }

            if ($battlefield->units->find($sourceInstanceId) !== null) {
                return RiftboundCardLocator::at(ZoneId::Battlefield, $index);
            }
        }

        return null;
    }

    /**
     * Le filtre proprement dit, une fois les candidats rassemblés.
     *
     * @param list<array{0: CardInstance, 1: string}> $candidates
     * @param array<int, string>                      $chosen
     * @param list<string>                            $designated
     *
     * @return list<array<string, mixed>>
     */
    private function admitted(
        array $candidates,
        int $chooserIndex,
        TargetRequirement $requirement,
        Boardgame $board,
        ?DeflectBudget $budget,
        int $committed,
        ?string $sourceInstanceId = null,
        array $chosen = [],
        array $designated = [],
        ?string $payingCardId = null,
    ): array {
        $described = $this->describe($candidates);

        $legal = [];
        $positions = $this->admittedPositions(
            $candidates,
            $described,
            $chooserIndex,
            $requirement,
            $board,
            $sourceInstanceId,
            $chosen,
            $designated,
        );

        foreach ($positions as $position) {
            [$instance, $location] = $candidates[$position];

            // 809.1.c / 355.9.a.2 (task-165) — viser une CAPACITÉ n'est pas choisir sa source : le
            // `[Deflect]` de celle-ci ne renchérit rien (`TargetRequirement` `#un-sort-ou-une-capacite`).
            $choosesTheObject = !($requirement->onChain && $instance->zone() !== ZoneId::Chain);

            if ($choosesTheObject && !$this->affordable($board, $chooserIndex, $instance, $budget, $committed, $payingCardId)) {
                continue;
            }

            $card = $described[$position];
            $card['instanceId'] = $instance->instanceId;
            $card['location'] = $location;
            $legal[] = $card;
        }

        return $legal;
    }

    /**
     * Le corpus, demandé **une fois** pour tout un lot (`RiftboundHandView::describe()`).
     *
     * @param list<array{0: CardInstance, 1: string}> $candidates
     *
     * @return list<array<string, mixed>>
     */
    private function describe(array $candidates): array
    {
        return $this->cards->describe(array_map(
            static fn (array $candidate): CardInstance => $candidate[0],
            $candidates,
        ));
    }

    /**
     * **355.9.b** — les RANGS des candidats que la contrainte admet.
     *
     * Le prédicat d'admission est **commun** aux deux lectures : une cible (355.8) et un ensemble
     * (355.10.d) ne sont pas admis différemment — seul ce qu'on en fait ensuite diffère
     * ({@see matching()} `#pas-taxe`). Il rend des **rangs** parce que ses deux appelants veulent
     * deux choses du même candidat : la description pour l'un, l'instance pour l'autre.
     *
     * @param list<array{0: CardInstance, 1: string}> $candidates
     * @param list<array<string, mixed>>              $described
     * @param array<int, string>                      $chosen
     * @param list<string>                            $designated
     *
     * @return list<int>
     */
    private function admittedPositions(
        array $candidates,
        array $described,
        int $chooserIndex,
        TargetRequirement $requirement,
        Boardgame $board,
        ?string $sourceInstanceId = null,
        array $chosen = [],
        array $designated = [],
    ): array {
        // 355.9.b — la Might du RÉFÉRENT, lue une fois pour tout le lot : elle ne dépend pas de la
        // candidate, donc la relire par candidate serait la même question posée N fois.
        $bounded = $this->boundedMight($board, $requirement, $sourceInstanceId, $chosen);
        // `TargetCostBound` `#sous-la-might-de-la-source` (task-196) — la Might courante de la source, une
        // fois pour le lot.
        $sourceMight = $this->sourceMightForCost($board, $requirement, $sourceInstanceId);

        // 355.9.b — l'objet que « *another* » met dehors, lu une fois pour la même raison
        // ({@see \App\Plugin\Riftbound\Game\Play\TargetExclusion} `#un-rang-jamais-une-instance`).
        $excluded = $requirement->excludes?->excluded($sourceInstanceId, $chosen);

        // <a id="le-groupe-dune-designation-multiple"></a>
        // 355.11 — la Location que la PREMIÈRE désignation a posée, quand la clause veut un groupe.
        // `null` tant que rien n'a été désigné : la première candidate est alors libre, et c'est
        // elle qui bornera les suivantes ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement}
        // `#le-quatorzieme`).
        $group = $requirement->sameLocation && $designated !== []
            ? $board->locationOf($designated[0])
            : null;

        // 355.13 / 141.1.a.1 (task-193) — les Locations où ce rang a déjà désigné (`TargetRequirement`
        // `#un-par-lieu`) : une candidate là n'est plus offerte.
        $takenLocations = $requirement->onePerLocation
            ? array_map(static fn (string $designatedId): ?string => $board->locationOf($designatedId), $designated)
            : [];

        // 355.11 / 740 (task-181) — le contrôleur que la première désignation a posé
        // (`TargetRequirement` `#le-meme-controleur-du-groupe`).
        $sharedController = $requirement->sameController && $designated !== []
            ? $board->findCard($designated[0])?->controllerIndex()
            : null;

        // <a id="la-somme-du-groupe"></a>
        // 355.11.a / 355.16 (task-161) — « *total Might 4 or less* » : la Might COURANTE (710) déjà
        // retenue à ce rang, pour qu'une candidate qui ferait dépasser la somme ne soit pas offerte.
        $headroom = $requirement->totalMightAtMost === null
            ? null
            : $requirement->totalMightAtMost - $this->committedMight($board, $designated);

        $positions = [];
        foreach ($described as $position => $card) {
            $instance = $candidates[$position][0];

            // 355.13 — « *up to three **units*** » désigne trois objets DIFFÉRENTS : une candidate
            // déjà retenue à ce rang n'est plus offerte. C'est le même refus que la 355.9.c pose
            // sur la source d'un contre, appliqué aux réponses déjà données.
            if (in_array($instance->instanceId, $designated, true)) {
                continue;
            }

            if ($group !== null && $board->locationOf($instance->instanceId) !== $group) {
                continue;
            }

            if ($takenLocations !== [] && in_array($board->locationOf($instance->instanceId), $takenLocations, true)) {
                continue;
            }

            if ($sharedController !== null && $instance->controllerIndex() !== $sharedController) {
                continue;
            }

            if ($headroom !== null && $this->might->of($board, $instance) > $headroom) {
                continue;
            }

            if ($this->admits($requirement, $card, $instance, $chooserIndex, $board, $bounded, $excluded, $sourceMight)) {
                $positions[] = $position;
            }
        }

        return $positions;
    }

    /**
     * `#la-somme-du-groupe` — la Might courante des objets déjà désignés à ce rang ; un désigné qui
     * a quitté le Board ne compte plus (359.3.e.2).
     *
     * @param list<string> $designated
     */
    private function committedMight(Boardgame $board, array $designated): int
    {
        $total = 0;

        foreach ($designated as $instanceId) {
            $card = $board->findCard($instanceId);

            if ($card !== null && $card->zone()->isOnBoard()) {
                $total += $this->might->of($board, $card);
            }
        }

        return $total;
    }

    /**
     * `TargetCostBound` `#sous-la-might-de-la-source` — la Might courante de la source quand la clause
     * plafonne le coût par elle, `null` sinon (ou quand la source n'est plus une Unit du Board).
     */
    private function sourceMightForCost(Boardgame $board, TargetRequirement $requirement, ?string $sourceInstanceId): ?int
    {
        if ($requirement->costBound?->energyAtMostSourceMight !== true || $sourceInstanceId === null) {
            return null;
        }

        $card = $board->findCard($sourceInstanceId);

        return $card === null ? null : $this->might->of($board, $card);
    }

    /**
     * <a id="le-referent-dune-borne"></a>
     * **355.9.b / 359.3.f.1 — la Might de l'objet auquel la clause COMPARE**, ou `null`.
     *
     * `null` recouvre trois choses que {@see \App\Plugin\Riftbound\Game\Play\MightBound}
     * `#un-referent-absent` traite pareil — la clause ne compare à aucun objet (elle porte une
     * constante), le référent est introuvable (359.3.f.2.a), ou il n'est pas une Unit — et la
     * borne en tire une clause insatisfaisable plutôt qu'une comparaison devinée.
     *
     * @param array<int, string> $chosen 355.15 — les cibles déjà figées, clefées par le rang du pas
     */
    private function boundedMight(
        Boardgame $board,
        TargetRequirement $requirement,
        ?string $sourceInstanceId,
        array $chosen,
    ): ?int {
        $bound = $requirement->mightBound;

        if ($bound === null || $bound->constant !== null) {
            return null;
        }

        // 711 / 808.1.d.3 (task-218) — `MightBound` `#la-might-notee` : la Might que l'objet avait, notée sur l'item
        // qui résout avant son départ.
        if ($bound->ofNotedStep !== null) {
            return $board->topChainItem()?->notedMight($bound->ofNotedStep);
        }

        $referent = $bound->ofSource ? $sourceInstanceId : ($chosen[$bound->ofStep] ?? null);
        $card = $referent === null ? null : $board->findCard($referent);

        return $card === null ? null : $this->might->of($board, $card);
    }

    /**
     * **809.1.c / 358.2** — le surcoût de cette candidate laisse-t-il la pose payable ?
     *
     * Séparée d'`admits()` **et pas fondue dedans**, parce que ce n'est pas la même règle : la 355.9
     * dit ce qu'une cible peut être, la 358.2 ce qu'un coût doit couvrir (`#trop-chere`). Une
     * candidate qui ne taxe rien n'y perd rien — le prédicat rend `true` sans consulter le solveur.
     */
    private function affordable(
        Boardgame $board,
        int $chooserIndex,
        CardInstance $instance,
        ?DeflectBudget $budget,
        int $committed,
        ?string $payingCardId = null,
    ): bool {
        $value = $this->deflect->valueOf($board, $chooserIndex, $instance, $payingCardId);

        if ($value === 0) {
            return true;
        }

        // `#sans-budget` — aucun coût à renchérir ici, donc aucun prix calculable : la cible est
        // écartée, comme elle l'était pour tout le monde avant cette tranche.
        return $budget !== null && $budget->affords($committed + $value);
    }

    /**
     * @param array<string, mixed> $card la carte décrite par le corpus
     */
    private function admits(
        TargetRequirement $requirement,
        array $card,
        CardInstance $instance,
        int $chooserIndex,
        Boardgame $board,
        ?int $bounded = null,
        ?string $excluded = null,
        ?int $sourceMight = null,
    ): bool {
        // 355.9.a.2 (task-165) — la SOURCE d'une capacité sur la Chain n'est pas un sort : sa
        // classification ne dit rien de l'item visé ({@see TargetRequirement} `#un-sort-ou-une-capacite`).
        $isAnAbilitySource = $requirement->includesAbilities && $instance->zone() !== ZoneId::Chain;

        // 355.9 — une classification admise et aucune niée (`TargetRequirement` `#le-type-exclu`),
        // OU la population alternative d'un mot-clef imprimé (`#la-carte-face-cachee`).
        if (!$isAnAbilitySource && !$requirement->admitsTypes(array_values(array_map(strval(...), $card['types'] ?? [])))
            && ($requirement->alternativeKeyword === null
                || !$this->printed->hasKeyword($instance, $requirement->alternativeKeyword))
        ) {
            return false;
        }

        // <a id="le-tag-ne-se-lit-que-s-il-est-demande"></a>
        // 150.2 / 821.1.c — le tag, quand la clause en nomme un. La lecture est derrière le test
        // parce qu'elle coûte une entité de plus par candidate et qu'une contrainte sur cinq n'en
        // demande aucun : `admitsTags([])` rendrait déjà `true` sans elle, mais en la payant.
        // 150.2 — le tag NOMMÉ par le règlement (821.1.c) et ceux que le corpus imprime
        // ({@see TargetRequirement} `#le-onzieme`) passent par le MÊME prédicat : aucune clause de
        // ciblage n'écrit les seconds aujourd'hui, et les lire ici est ce qui empêche qu'une
        // population décrite par étiquette soit un jour désignée sans son critère.
        if ($requirement->readsTags()
            && !$requirement->admitsTags($this->printed->tagsOf($instance))
        ) {
            return false;
        }

        // 164.1 (task-194) — `TargetRequirement` `#lun-de-ces-domaines`, la même garde que le tag.
        if ($requirement->readsDomains() && !$requirement->admitsDomains($this->printed->domainsOf($instance))) {
            return false;
        }

        // 355.9.b — la restriction de contrôleur, relative au siège qui choisit.
        if ($requirement->controller?->admits($chooserIndex, $instance->controllerIndex()) === false) {
            return false;
        }

        // 127.1 (task-160) — « *you own* » : le PROPRIÉTAIRE, jamais le contrôleur
        // ({@see TargetRequirement} `#que-tu-possedes`).
        if ($requirement->ownedByChooser && $instance->ownerIndex() !== $chooserIndex) {
            return false;
        }

        // <a id="letat-se-lit-maintenant"></a>
        // 424.1.a / 415.1 — l'état binaire, quand la clause en nomme un (`TargetRequirement`
        // `#le-sixieme`). Il se lit sur l'INSTANCE et non sur la carte décrite, donc il n'a rien à
        // demander au corpus — c'est le seul des quatre critères de cette méthode qui interroge ce
        // que la PARTIE a écrit. Il vient en dernier pour la raison qui met le tag derrière son
        // test : les trois au-dessus écartent plus large et coûtent moins.
        if (!$requirement->admitsState($instance)) {
            return false;
        }

        // 466.2.c.3 — « *in combat* » ({@see TargetRequirement} `#en-combat`), le même prédicat que
        // la condition de source `is_in_combat`, appliqué à la candidate.
        if (!$requirement->admitsCombat($board, $instance)) {
            return false;
        }

        // 355.9.b (task-208) — `TargetRequirement` `#une-des-relations` : au moins une relation tient (`#une-relation-tient`).
        if ($requirement->anyOfRelations !== []
            && !$this->holdsARelation($board, $requirement->anyOfRelations, $instance, $chooserIndex)
        ) {
            return false;
        }

        // <a id="une-clause-tient"></a>
        // 355.9.b (task-231) — `TargetRequirement` `#une-des-clauses` : au moins une alternative admet la candidate, sa
        // Might COURANTE (710) lue seulement quand une alternative en borne une.
        if ($requirement->anyOfClauses !== []) {
            $types = array_values(array_map(strval(...), $card['types'] ?? []));
            $bounds = array_filter($requirement->anyOfClauses, static fn (TargetClause $clause): bool => $clause->mightBound !== null);
            $might = $bounds === [] ? null : $this->might->of($board, $instance);
            $atABattlefield = $instance->zone() === ZoneId::Battlefield;
            $admitted = array_filter(
                $requirement->anyOfClauses,
                static fn (TargetClause $clause): bool => $clause->admits($types, $might, $atABattlefield),
            );

            if ($admitted === []) {
                return false;
            }
        }

        // Le mot-clef IMPRIMÉ ({@see TargetRequirement} `#le-dixieme`), derrière son test pour la
        // raison qui met déjà le tag derrière le sien : la lecture coûte, et aucune contrainte de
        // cible du corpus n'en demande — la seule population qui le fasse est un COMPTE.
        if ($requirement->keyword !== null
            && !$requirement->admitsKeyword($requirement->keyword instanceof TriggeredKeyword
                // 830.3 (task-222) — une caractéristique du Board, à travers les couches (`BoardPopulation`).
                ? $this->keywords->has($board, $instance, $requirement->keyword)
                : $this->printed->hasKeyword($instance, $requirement->keyword))
        ) {
            return false;
        }

        // 479.3.a / 816.3 (task-185) — `TargetRequirement` `#sans-ce-mot-clef`.
        if ($requirement->lacksKeyword !== null && $this->keywords->has($board, $instance, $requirement->lacksKeyword)) {
            return false;
        }

        // <a id="le-cout-imprime"></a>
        // 355.9 — le coût IMPRIMÉ que la clause plafonne ({@see TargetCostBound} `#imprime`). Il
        // se lit sur la carte DÉCRITE, comme le type et à la différence de l'état : c'est du
        // corpus, donc il répond pour une carte au Trash aussi bien que pour une unité du Board.
        if (!$requirement->admitsPrintedCost(
            isset($card['energy']) ? (int) $card['energy'] : null,
            isset($card['power']) ? (int) $card['power'] : null,
            // `TargetCostBound` `#sous-les-points` (task-161) — les points du choisisseur (194).
            $board->player($chooserIndex)->points(),
            $sourceMight,
        )) {
            return false;
        }

        // <a id="lexclusion-se-lit-en-dernier"></a>
        // 355.9.b — « *another* » ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement}
        // `#le-douzieme-predicat`). Elle vient en DERNIER des critères de la contrainte, avec
        // l'état binaire et pour la même raison : ce qu'elle compare n'est pas une caractéristique
        // du corpus mais un fait que la PARTIE a écrit — la source de l'item, ou la table figée de
        // la 355.15. Les critères au-dessus écartent plus large et se répondent sans elle.
        if (!$requirement->admitsAgainstExclusion($excluded, $instance->instanceId)) {
            return false;
        }

        // <a id="la-might-se-lit-avant-untargetable"></a>
        // 355.9.b / 710 — la Might COURANTE, quand la clause en exige une ({@see
        // \App\Plugin\Riftbound\Game\Play\MightBound} `#pourquoi`). Elle vient après le coût
        // imprimé et avant l'Untargetability, dans l'ordre que cette méthode suit depuis toujours :
        // du critère le moins cher au plus cher. Celui-ci traverse les couches de la 478 pour UNE
        // carte ; celui d'en dessous balaie les deux Boards.
        if ($requirement->mightBound !== null
            && !$requirement->admitsMight($this->might->of($board, $instance), $bounded)
        ) {
            return false;
        }

        // 818.3 (task-167) — `TargetRequirement` `#equipee` : un Equipment attaché, lu à l'instant.
        if ($requirement->equipped && !$this->isEquipped($board, $instance)) {
            return false;
        }

        // <a id="untargetable-se-lit-en-dernier"></a>
        // 757-758 — l'Untargetability, en DERNIER et pour la raison qui met l'état binaire avant
        // elle : c'est le seul critère de cette méthode qui balaie le PLATEAU ENTIER (une passive
        // peut venir de n'importe quel objet, y compris d'en face), donc il coûte plus que les
        // cinq au-dessus, qui écartent plus large.
        //
        // « *enemy* » se lit relativement à la carte VISÉE et jamais à la source de la passive :
        // la 355.9.b écrit « *A unit that reads "I can't be chosen by enemy spells or abilities."
        // is not a valid target for any enemy spell or ability* », et `Alpha Wildclaw` protège des
        // unités AMIES contre les sorts de l'adversaire — c'est le contrôleur de la protégée qui
        // décide qui est ennemi.
        if ($chooserIndex !== $instance->controllerIndex()
            && $this->restrictions->forbid($board, $instance, PassivePermission::ChosenByEnemySpells)
        ) {
            return false;
        }

        // 809 a quitté cette méthode avec la task-42 (tranche 2) : ce n'est pas une restriction de
        // ciblage (355.9) mais un coût (358.2), donc il se lit dans `affordable()` (`#trop-chere`).
        return true;
    }

    /** **818.3.b** — au moins une carte attachée à cette instance porte le tag `Equipment` (133.8.a). */
    private function isEquipped(Boardgame $board, CardInstance $instance): bool
    {
        foreach ($board->attachedTo($instance->instanceId) as $attached) {
            if (in_array(TargetTag::Equipment->value, $this->printed->tagsOf($attached), true)) {
                return true;
            }
        }

        return false;
    }
}
