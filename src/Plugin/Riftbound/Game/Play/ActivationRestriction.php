<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **377.2.b — les conditions d'USAGE qu'une capacité activée porte**, et que ce moteur sait tenir.
 *
 * ```
 * 377.2.b.   If an Activated Ability has a condition on "using" or "playing" it, that condition
 *            must be true in order to activate the ability in question.
 * 827.1.c.1. Empower is functionally short for "[Cost]: Empower this. Play only if not Empowered."
 * ```
 *
 * <a id="pas-un-cout"></a>
 * ## Ce n'est PAS un coût, et les ranger ensemble aurait été le premier réflexe
 *
 * {@see ActivationCost} et cet enum se ressemblent — deux vocabulaires fermés que le compilateur
 * nomme et que `Game/` applique — et ils répondent à deux questions que la 356.7 sépare. Un coût
 * est ce qu'on **paie** (357.2, à l'étape 4, et il peut échouer *pendant* qu'on le paie) ; une
 * restriction est ce qui décide si le geste **existe** (377.2.b, avant la 402.1). Les fondre aurait
 * fait apparaître « déjà Empowered » dans le `paidWith` du journal (`.agent/routing.md`), c'est-à-
 * dire dire d'un état qu'il a été dépensé.
 *
 * La conséquence est visible dans l'offre : un coût non standard incomplétable et une restriction
 * non satisfaite retirent tous deux la capacité (`RiftboundActivations` `#completable`), mais seule
 * la seconde produit un **verdict** que la projection sert grisé — parce qu'elle seule dit quelque
 * chose du jeu que le joueur ne peut pas lire ailleurs (`RiftboundSeatGestures` `#restriction`).
 *
 * <a id="une-seule-case"></a>
 * ## Une case, et les QUATRE autres formes du corpus sont refusées par leur nom
 *
 * Mesuré sur les 62 `useRestriction` d'activated du corpus (task-41, tranche 2) :
 *
 * | Forme de l'artefact | Nœuds | Ici ? | Ce qu'elle demanderait |
 * |---|---|---|---|
 * | `logical:not` sur `named:is_empowered` de `self` | **50** | **oui** | rien — la 442.1.a est un état du plateau |
 * | `purposes` (« *use only to play spells* ») | 6 | non | la 430.2 généralisée : un usage FLÉCHÉ de la ressource produite |
 * | `condition: event_occurred` | 4 | non | un journal de tour (⚖️ n°2 de la task-35, sans producteur) |
 * | `frequency: once_per_turn` | 2 | non | une mémoire de tour sur l'objet |
 *
 * Les trois absentes ne sont pas « hors périmètre » au même titre : `once_per_turn` et
 * `event_occurred` demandent une **donnée** que le plateau ne porte pas, `purposes` demande un
 * **mécanisme** (la 430.2). Aucune ne se devine, et c'est pour ça qu'elles sont comptées une par
 * une dans `riftbound:effects:coverage` plutôt que groupées sous un motif unique.
 *
 * <a id="lue-sur-la-source"></a>
 * ## Elle se lit sur la SOURCE, et c'est ce qui la rend applicable sans plateau
 *
 * La 827.1.c.1 dit « *if not Empowered* » d'un objet que la 827.1.b nomme — « *Empowers the source
 * of the ability* » —, donc la question ne porte sur rien d'autre que l'objet qui porte la capacité.
 * **Elle prend le plateau depuis la task-144**, parce que la seconde case en demande un : la
 * 812.1.c (`[Legion]`) interroge le registre du TOUR du contrôleur, pas l'objet. Les **trois**
 * lecteurs l'avaient déjà sous la main — l'offre
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations}), le refus
 * ({@see PlayCard::activate()}) et le verdict grisé de la projection.
 *
 * **C'est `AddAbility::stillInPool()` `#encore-la` appliqué une seconde fois** (task-33) : une
 * seule fonction, trois appelants, plutôt que trois lectures d'un même état qui devraient rendre le
 * même verdict à l'octet près.
 *
 * <a id="le-code-est-au-site"></a>
 * ## Le CODE du refus n'est pas ici, et c'est une contrainte de recensement
 *
 * `rule()` est rendue par cet enum et son {@see RefusalCode} ne l'est pas, ce qui se lit comme une
 * asymétrie et n'en est pas une : `RefusalCodeTest` lit les `throw` du dépôt et n'y reconnaît un
 * code que s'il y figure **littéralement**. Un site qui l'obtiendrait d'un appel se recenserait
 * `ANONYMOUS`, c'est-à-dire hors du vocabulaire fermé que ce test existe pour tenir.
 *
 * Le code vit donc au seul endroit qui lève ({@see PlayCard::assertUseRestriction()}), **un `throw`
 * par case** depuis la seconde (task-144) : le recensement ne lit que le PREMIER code littéral
 * d'un `throw`, donc un `match` à deux codes en aurait caché un.
 */
enum ActivationRestriction: string
{
    /**
     * **827.1.c.1** — « *Play only if not Empowered* », la restriction que le mot-clef `[Empower]`
     * porte **intrinsèquement**.
     *
     * Elle n'est pas imprimée sur la carte : la 827.1.c.1 la donne au mot-clef, et
     * `KeywordAbilityResolver::buildEmpower()` l'écrit sur chaque `[Empower]` du corpus — y compris
     * sur les deux `Kayle, Justified` dont le rappel l'abrège, parce qu'un texte de rappel « *n'est
     * jamais analysé pour son sens* ». C'est la 818.1.c.2 lue une seconde fois : un mot-clef
     * d'activation est un raccourci d'écriture, et ce qu'il abrège se déplie à la grammaire.
     *
     * **Elle n'est pas la 442.1.b non plus**, et les deux se ressemblent assez pour qu'on les
     * confonde : la 442.1.b interdit à un objet Empowered de le **devenir** (une issue silencieuse,
     * `CardInstance::empower()` rend `false`), celle-ci interdit d'**activer** la capacité. La
     * première est un fait de la Game Action, la seconde une borne de l'offre — et c'est la seconde
     * qui évite qu'un joueur paie 5 Energy pour un geste qui ne ferait rien.
     */
    case NotEmpowered = 'not_empowered';

    /**
     * **812.1.c** — « *[Exhaust]: [Legion] — …* » (`Sun Disc`, les trois `Hand of Noxus`,
     * task-144) : la capacité n'est ACTIVE que si son contrôleur a Finalized une AUTRE carte ce
     * tour-ci.
     *
     * La grammaire range `legion` parmi les `permissiveKeywordIds` d'une activée, et ce n'est pas
     * une permission (812.1, « *a Dependent Keyword* ») : c'est la condition d'usage de la 377.2.b,
     * lue par le prédicat que la task-111 a écrit pour une déclenchée
     * ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#la-812-1-c-hors-detection`).
     * Une Legend ne se finalise jamais, donc l'exclusion de la source ne retire rien pour elle.
     */
    case Legion = 'legion';

    /**
     * <a id="a-un-battlefield"></a>
     * **377.2.b — « *Use this ability only while I'm at a battlefield* »** (`Caitlyn,
     * Patrolling`, `Xerath, Freed`, `Ultrasoft Poro` — task-148) : la source doit être à un
     * Battlefield (141.1.a.1), relu sur le plateau au moment de l'offre et de l'exécution. La
     * grammaire l'écrit en QUEUE d'effet (`RiftboundEffectCompiler` `#la-borne-en-queue-deffet`).
     */
    case AtABattlefield = 'at_a_battlefield';

    /**
     * <a id="une-fois-par-tour"></a>
     * **377.2.b — « *Use only once per turn* »** (`Azir, Ascendant`, task-165) : une mémoire de TOUR
     * sur la capacité, tenue par le registre du tour ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger}
     * `#les-capacites-utilisees`, schéma 1.69) et inscrite à l'activation (`PlayCard::activate()`).
     * Elle tombe avec le registre à la fin du tour ; une source qui change de zone est un nouvel
     * objet (124), donc un nouvel identifiant d'instance qui n'a rien utilisé.
     */
    case OncePerTurn = 'once_per_turn';

    /**
     * <a id="chaque-joueur-a-son-tour"></a>
     * **190.6.c / 377.2.b — « *Each player may use this ability once on their turn (even if they don't control
     * this battlefield)* »** (`Black Market`, task-215) : la capacité NOMME qui l'utilise — chaque joueur, à son
     * propre tour (304), qu'il contrôle le lieu ou non —, et celui qui l'active la contrôle (190.6.c). La
     * condition d'usage est celle d'`#une-fois-par-tour`, au même registre : un seul joueur a un tour à la fois,
     * donc « une fois par tour et par source » EST « une fois par joueur à son tour ». Le « *on their turn* » et
     * le contrôle se lisent sur le SIÈGE, que cette condition ne voit pas : l'offre ne la présente qu'au joueur
     * du tour (`RiftboundActivations` `#chaque-joueur-a-son-tour`), et l'activation le revérifie
     * (`PlayCard` `#la-capacite-dun-lieu`).
     */
    case OncePerOwnTurn = 'once_per_own_turn';

    /**
     * <a id="un-fait-du-tour"></a>
     * **377.2.b / 420.4.b — « *Use only if you've played an Equipment this turn* »** (`Emperor of the
     * Sands`), « *… if you've chosen enemy units and/or gear twice this turn* » (`Prodigal Explorer`,
     * task-170) : une condition sur le registre du tour dont le FILTRE est un fait du corpus — un
     * tag, une sorte d'item — que `Game/` ne lit pas (§7.3). Le prédicat voyage donc avec la capacité
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation} `$condition`), qui le pose
     * à l'offre ; `satisfiedBy()` répond `true` parce que la question n'est pas la sienne, et la
     * revérification de l'activation est l'offre elle-même (`RiftboundActivateAction::among()` ne
     * trouve pas une activation retenue).
     */
    case TurnHistory = 'turn_history';

    /** La règle qui fonde la restriction, pour le refus et le verdict qui la citent. */
    public function rule(): string
    {
        return match ($this) {
            self::NotEmpowered => '827.1.c.1',
            self::Legion => '812.1.c',
            self::AtABattlefield => '377.2.b',
            self::OncePerTurn => '377.2.b',
            self::OncePerOwnTurn => '190.6.c',
            self::TurnHistory => '377.2.b',
        };
    }

    /**
     * **La source satisfait-elle cette condition ?** (`#lue-sur-la-source`)
     *
     * Un `true` ne veut pas dire « ce geste est légal » — le moment (381), le coût (404) et la
     * permission (806.2 / 813.2) restent à vérifier ailleurs. Il ne dit que ce que la 377.2.b
     * demande : la condition d'usage est vraie.
     */
    public function satisfiedBy(
        Boardgame $game,
        CardInstance $source,
        int $abilityIndex = 0,
        int $copies = 1,
        // 442.1.c.1 (task-200) — combien de fois la source peut être Empowered, une VALEUR que
        // l'appelant lit (`PermissionGrants` `#la-borne`) comme `$copies` (§7.3).
        int $empowerBound = 1,
    ): bool {
        return match ($this) {
            // 377.2.b / 136.2.c (task-190) — « *Use only once per turn* » borne CHAQUE exemplaire : une
            // source qui porte la capacité N fois l'utilise N fois par tour (`RiftboundActivation`
            // `#les-exemplaires`). Le registre compte les usages, il ne dit pas lequel a servi — les
            // exemplaires sont identiques.
            self::OncePerTurn, self::OncePerOwnTurn => $game->turnLedger()->abilityUses($source->instanceId, $abilityIndex) < $copies,
            // 827.1.c.1 / 442.1.c.1 — « *Play only if not Empowered* », que la permission de l'être
            // plusieurs fois repousse jusqu'à sa borne (`Kayle, Justified`).
            self::NotEmpowered => $source->empowermentCount() < $empowerBound,
            self::Legion => $game->turnLedger()->anotherCardFinalized($source->controllerIndex(), $source->instanceId),
            self::AtABattlefield => str_starts_with((string) $game->locationOf($source->instanceId), ZoneId::Battlefield->value.':'),
            // `#un-fait-du-tour` — posée par le prédicat que la capacité porte, jamais ici.
            self::TurnHistory => true,
        };
    }
}
