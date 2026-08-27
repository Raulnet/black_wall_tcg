<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\CardInstance;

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
 * restriction est ce qui décide si le geste **existe** (377.2.b, avant la 401.1). Les fondre aurait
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
 * | `logical:not` sur `named:is_empowered` de `self` | **50** | **oui** | rien — la 441.1.a est un état du plateau |
 * | `purposes` (« *use only to play spells* ») | 6 | non | la 429.2 généralisée : un usage FLÉCHÉ de la ressource produite |
 * | `condition: event_occurred` | 4 | non | un journal de tour (⚖️ n°2 de la task-35, sans producteur) |
 * | `frequency: once_per_turn` | 2 | non | une mémoire de tour sur l'objet |
 *
 * Les trois absentes ne sont pas « hors périmètre » au même titre : `once_per_turn` et
 * `event_occurred` demandent une **donnée** que le plateau ne porte pas, `purposes` demande un
 * **mécanisme** (la 429.2). Aucune ne se devine, et c'est pour ça qu'elles sont comptées une par
 * une dans `riftbound:effects:coverage` plutôt que groupées sous un motif unique.
 *
 * <a id="lue-sur-la-source"></a>
 * ## Elle se lit sur la SOURCE, et c'est ce qui la rend applicable sans plateau
 *
 * La 827.1.c.1 dit « *if not Empowered* » d'un objet que la 827.1.b nomme — « *Empowers the source
 * of the ability* » —, donc la question ne porte sur rien d'autre que l'objet qui porte la capacité.
 * `satisfiedBy()` ne prend donc pas de `Boardgame` : un `CardInstance` suffit, ce qui permet aux
 * **trois** lecteurs de l'appeler sans se passer un plateau — l'offre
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
 * Le `match` vit donc au seul endroit qui lève ({@see PlayCard::assertUseRestriction()}), et il est
 * **exhaustif** : une seconde restriction ne compilera pas tant qu'elle n'aura pas son code — la
 * garantie qu'une méthode ici aurait donnée, obtenue sans échapper au recensement.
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
     * **Elle n'est pas la 441.1.b non plus**, et les deux se ressemblent assez pour qu'on les
     * confonde : la 441.1.b interdit à un objet Empowered de le **devenir** (une issue silencieuse,
     * `CardInstance::empower()` rend `false`), celle-ci interdit d'**activer** la capacité. La
     * première est un fait de la Game Action, la seconde une borne de l'offre — et c'est la seconde
     * qui évite qu'un joueur paie 5 Energy pour un geste qui ne ferait rien.
     */
    case NotEmpowered = 'not_empowered';

    /** La règle qui fonde la restriction, pour le refus et le verdict qui la citent. */
    public function rule(): string
    {
        return match ($this) {
            self::NotEmpowered => '827.1.c.1',
        };
    }

    /**
     * **La source satisfait-elle cette condition ?** (`#lue-sur-la-source`)
     *
     * Un `true` ne veut pas dire « ce geste est légal » — le moment (381), le coût (403) et la
     * permission (806.2 / 813.2) restent à vérifier ailleurs. Il ne dit que ce que la 377.2.b
     * demande : la condition d'usage est vraie.
     */
    public function satisfiedBy(CardInstance $source): bool
    {
        return match ($this) {
            self::NotEmpowered => !$source->isEmpowered(),
        };
    }
}
