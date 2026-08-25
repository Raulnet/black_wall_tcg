<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * Les `effectId` que ce moteur sait **exécuter** — un `case` par handler d'`EffectExecutor`, et
 * jamais un par carte.
 *
 * <a id="pas-le-vocabulaire"></a>
 * ## Ce n'est pas le vocabulaire fermé, c'en est la part écrite
 *
 * Le vocabulaire fermé des effets est `Resources/Knowledge/EffectDictionary.json`, et il compte
 * **41** entrées. Cet enum en porte neuf. La différence n'est pas un oubli, c'est la mesure que
 * `riftbound:effects:coverage` publie : chaque `effectId` du dictionnaire est *exécutable* ou
 * *écarté nommément*, et un effet sans handler fait **refuser la carte** plutôt que la résoudre à
 * moitié (`RefusalCode::EffectNotExecutable`).
 *
 * C'est la même discipline que `AwaitingKind::producers()` et que `RefusalCode` : un vocabulaire de
 * ce projet est dérivé de ce que le code fait, jamais annoncé d'avance.
 *
 * <a id="cible"></a>
 * ## `needsTarget()` est recopié du dictionnaire, et un test le vérifie
 *
 * `EffectDictionary.json` porte déjà `targeting.required` par effet, et c'est lui qui fait
 * autorité — mais `Game/` ne lit aucun corpus (`RiftboundActivatedAdds` `#thesis` tient la même
 * frontière). La réponse est donc **recopiée ici** et `ExecutableEffectTest` la confronte au
 * dictionnaire, exactement comme `RefusalCodeTest` confronte l'enum aux sites de `throw` : deux
 * lectures qui doivent s'accorder, et un test qui rougit si elles cessent.
 *
 * La conséquence pratique est la liste des sorts jouables : la 355.8 (choisir une cible) n'a aucun
 * producteur dans cette tranche, donc **un effet qui cible n'est jamais compilé** depuis le corpus.
 * `Exhaust`, `Ready`, `DealDamage` et `Heal` sont donc écrits, testés, et **inatteignables par un
 * sort d'aujourd'hui** — ce que la commande de couverture dit noir sur blanc. Ils existent parce
 * que la task-05 (les morts) et la task-06 (le combat) consomment le suivi des dégâts que
 * `DealDamage` pose, et parce qu'un handler écrit au moment où sa Game Action est écrite est un
 * handler dont personne n'a à retrouver la règle plus tard.
 */
enum ExecutableEffect: string implements CompiledInstruction
{
    /** 413 — « *Drawing a card takes a single card from a zone and adds it to the player's Hand.* » */
    case Draw = 'draw';

    /** 430 — « *taking one or more Runes from the top of a player's Rune Deck and putting them on the board* ». */
    case Channel = 'channel';

    /** 414 — marquer un Game Object du plateau comme « dépensé ». */
    case Exhaust = 'exhaust';

    /** 415 — marquer un Game Object du plateau comme disponible. */
    case Ready = 'ready';

    /** 417 — marquer des dégâts sur une unité. Voir `Damage` pour ce que « marquer » veut dire. */
    case DealDamage = 'deal_damage';

    /** 418 — effacer les dégâts d'une unité. */
    case Heal = 'heal';

    /**
     * 428.1.a.1 — l'**Active Kill** : un texte de carte ordonne d'emmener un permanent au Trash.
     *
     * <a id="actif"></a>
     * **Distinct du Kill passif, qui n'est pas un effet.** La 428.1.a.2 (une unité à Lethal Damage)
     * est constatée par la routine de fin de geste (323.5) et n'a jamais eu besoin d'un handler ;
     * celui-ci est l'autre moitié de la 428.1.a, et les deux partagent une seule implémentation
     * (`Kill` `#deux-appelants`) précisément pour qu'elles ne divergent pas sur l'annonce que la
     * 428.1.a.1.b impose.
     */
    case Kill = 'kill';

    /**
     * 422 — **Discard** : une carte passe de la main directement au Trash, « *without activating or
     * executing its normal rules text* » (422.1).
     *
     * <a id="pas-une-cible"></a>
     * ## Il ne CIBLE pas, et il demande quand même un choix
     *
     * `targeting.required` vaut `false` au dictionnaire, et c'est juste : une carte de main n'est
     * pas un Game Object du Board que la 355.9 rendrait visable — le mot « cible » a un sens précis
     * (355.8) et une défausse n'en emploie aucun. Ce que la 422.1.a demande est autre chose :
     * « *The player who is performing the action chooses which cards to send to their **Trash**, and
     * may use **Private Information** to do so.* »
     *
     * D'où {@see self::choosesFromHand()}, un **second axe** et pas un synonyme de
     * `needsTarget()` : l'un dit « on désigne un objet public à l'étape 2 du Process of Play »,
     * l'autre « on désigne une carte de sa propre main **à la résolution** ». Les confondre ferait
     * poser la question au mauvais moment et devant tout le monde.
     */
    case Discard = 'discard';

    /**
     * **426 — Buff** : poser un compteur de Buff sur une unité, « *if it does not have one
     * already* » (426.1.b).
     *
     * <a id="pas-un-modificateur"></a>
     * ## C'est une Game Action, et pas un `modifier` de la 477.3
     *
     * Un Buff **vaut** +1 Might (703), donc la tentation est de le ranger avec les effets de couche
     * que la tranche 2 a écrits. La règle dit l'inverse, et de trois façons : la 426.2 en fait une
     * **Limited Action** (« *Buffing is a Limited Action* »), la 426.1.b décrit un **geste** — poser
     * un compteur —, et la 704 fait de ce compteur un **Game Object**. Ce que l'exécution laisse
     * derrière elle n'est donc pas un effet à durée mais un objet posé sur l'unité, que la 705
     * retire quand elle quitte le jeu et que la 317.2.c ne regarde pas.
     *
     * La conséquence pratique est celle qui compte : ce `case` est ici parce que `buff` est un
     * `effectId` réel du vocabulaire fermé **et** que sa règle est une Game Action `4xx` — les deux
     * contrats qu'`ExecutableEffectTest` confronte, et que `modifier` ne pouvait tenir ni l'un ni
     * l'autre (`CompiledInstruction` `#pourquoi-deux`).
     *
     * **Il cible** (`targeting.required: true` au dictionnaire, 426.3 : « *Buff [one or more
     * units]* »), et il ne prend **aucun nombre** : « *Buff 2* » n'existe pas — la quantité est
     * portée par la cible, comme pour `Kill`, et la 702.3 borne à un ce qu'une unité peut porter.
     */
    case Buff = 'buff';

    /**
     * **434 — Attach**, la Game Action qui lie deux cartes du Board (task-30, tranche 2).
     *
     * ```
     * 434.2.     Attaching is a Limited Action.
     * 434.2.a.   Players may only Attach cards when directed to by Game Effects.
     * 818.1.b.   Equip has a cost to activate and Attaches the card with Equip to a chosen Unit
     *            when the cost is paid.
     * 818.1.b.1. Equip's choice is a Target.
     * 818.1.c.2. Equip is functionally short for "[Cost]: Attach this gear to a unit you control."
     * ```
     *
     * Les deux contrats d'`ExecutableEffectTest` sont tenus sans discussion : `attach` est un
     * `effectId` réel du vocabulaire fermé (`EffectDictionary.json`, `targeting.required: true`,
     * aucun paramètre) **et** sa règle est une Game Action `4xx`.
     *
     * <a id="deux-selecteurs"></a>
     * ## Le SEUL effet de ce moteur dont la cible ne se lise pas dans `target`
     *
     * Un nœud `attach` porte **deux** sélecteurs, et ils ne disent pas la même chose :
     * `target` désigne la carte **qu'on attache** — `determiner: self` sur les 40 Equipment du
     * corpus, la 818.1.b l'écrivant ainsi (« *Attaches the card with Equip* ») — et `attachTo`
     * désigne le **porteur**, qui est la Target de la 818.1.b.1. C'est donc `attachTo` que la
     * 355.8 met en question, et `targetField()` est ce qui le dit au compilateur.
     *
     * Les confondre aurait deux conséquences opposées et toutes deux fausses : lire `target`
     * demanderait au joueur de désigner le gear qu'il vient d'activer, et **ignorer** `attachTo`
     * attacherait à n'importe quoi — le piège du « structurellement valide, sémantiquement faux »
     * que `docs/CARDAST.md` décrit, dans sa forme la plus coûteuse.
     *
     * **Il ne prend AUCUN nombre** : on attache une carte à une autre, et la 434.1.b.1 traite le
     * cas de plusieurs attachés comme plusieurs attaches, pas comme une quantité.
     */
    case Attach = 'attach';

    /**
     * **`CompiledInstruction::label()`** — et c'est l'`effectId` lui-même, jamais autre chose.
     *
     * Le nom d'une Game Action est le mot du vocabulaire fermé qui la désigne ; le journal, la
     * couverture et les refus l'imprimaient déjà en lisant `->value` directement, et cette méthode
     * n'a fait que leur donner un nom commun avec l'autre implémentation
     * (`ModifierInstruction` `#pas-un-effet`).
     */
    public function label(): string
    {
        return $this->value;
    }

    /** Le numéro de la Game Action (408-444) que ce handler effectue. */
    public function rule(): string
    {
        return match ($this) {
            self::Draw => '413',
            self::Channel => '430',
            self::Exhaust => '414',
            self::Ready => '415',
            self::DealDamage => '417',
            self::Heal => '418',
            self::Kill => '428',
            self::Discard => '422',
            self::Buff => '426',
            self::Attach => '434',
        };
    }

    /**
     * L'effet demande-t-il une **cible** au sens de la 355.8 ?
     *
     * Voir `#cible` : la réponse fait autorité dans `EffectDictionary.json` et n'est recopiée ici
     * que parce que cette couche ne lit aucun corpus. Un `true` veut dire qu'aucun sort ne peut
     * être compilé sur cet effet tant que `AwaitingKind::Target` n'a pas de producteur.
     */
    public function needsTarget(): bool
    {
        return match ($this) {
            // 422.1.a — une défausse fait choisir, mais pas une CIBLE (`Discard` `#pas-une-cible`) :
            // le dictionnaire dit `targeting.required: false` et `choosesFromHand()` porte l'autre
            // axe.
            self::Draw, self::Channel, self::Discard => false,
            // 426.3 — « *Buff [one or more units]* » : le dictionnaire dit `targeting.required:
            // true`, et le compilateur n'accepte que la forme à cible unique (355.9).
            // 818.1.b.1 — « *Equip's choice is a Target.* » La cible d'un `attach` est le PORTEUR
            // et se lit dans `attachTo` (`#deux-selecteurs`), jamais dans `target`.
            self::Exhaust, self::Ready, self::DealDamage, self::Heal, self::Kill, self::Buff,
            self::Attach => true,
        };
    }

    /**
     * **Le champ du nœud `action` où se lit la cible de la 355.8.**
     *
     * `target` pour les six effets qui n'en ont qu'un, `attachTo` pour l'`attach` (`#deux-selecteurs`).
     * La question est posée à l'EFFET et pas devinée par le compilateur, pour la raison qui met déjà
     * `needsTarget()` ici : la forme d'un nœud est une propriété du vocabulaire fermé, et un
     * compilateur qui essaierait les deux champs à la suite accepterait un artefact où les deux sont
     * remplis — c'est-à-dire deux cibles pour une instruction qui n'en demande qu'une.
     *
     * **Elle n'a de sens que si `needsTarget()` répond `true`**, et rien ne l'appelle autrement :
     * la valeur rendue pour un effet qui ne cible pas est celle du cas commun, jamais un aveu.
     */
    public function targetField(): string
    {
        return match ($this) {
            self::Attach => 'attachTo',
            self::Draw, self::Channel, self::Discard, self::Exhaust, self::Ready,
            self::DealDamage, self::Heal, self::Kill, self::Buff => 'target',
        };
    }

    /**
     * **422.1.a — l'effet fait-il choisir des cartes dans la MAIN de celui qui l'exécute ?**
     *
     * <a id="second-axe"></a>
     * Le second axe de `#pas-une-cible`, et le seul champ de cette classe qui ne soit pas recopié du
     * dictionnaire : `EffectDictionary.json` ne modélise que le ciblage de la 355, et la 422.1.a
     * décrit une désignation d'une autre nature — dans une zone **privée** (108.7), **pendant** la
     * résolution et non à l'étape 2 du Process of Play.
     *
     * Ce que la réponse `true` déclenche, et c'est la tranche 7b entière : `EffectExecutor`
     * **s'arrête** sur un tel pas et rend son rang, la résolution est suspendue, et
     * `AwaitingKind::Choice` demande. Un `false` de trop ferait défausser une carte que le serveur
     * aurait choisie à la place du joueur — exactement ce que le ⚖️ de la sous-tranche 5.1 refuse.
     */
    public function choosesFromHand(): bool
    {
        return $this === self::Discard;
    }

    /**
     * L'effet accepte-t-il un nombre ?
     *
     * Recopié du paramètre `amount` du dictionnaire, même contrat que `needsTarget()` (`#cible`) :
     * `Exhaust` et `Ready` marquent un statut et n'ont aucun paramètre, les quatre autres portent
     * un nombre.
     */
    public function takesAmount(): bool
    {
        return match ($this) {
            // 428.6 — « *Kill [one or more permanents]* » : la quantité est portée par la CIBLE
            // (« kill a unit », « kill all gear »), jamais par un paramètre de l'action.
            // 426.1.b / 702.3 — un Buff n'a pas de quantité : on en pose UN, ou aucun. « *Buff two
            // friendly units* » (426.3) est un nombre de CIBLES, pas un paramètre de l'action.
            // 434.1.b.1 — plusieurs attachés sont plusieurs attaches, jamais une quantité.
            self::Exhaust, self::Ready, self::Kill, self::Buff, self::Attach => false,
            // 422.5 — « *This action is formatted as "Discard X."* » : le nombre EST le paramètre.
            self::Draw, self::Channel, self::DealDamage, self::Heal, self::Discard => true,
        };
    }

    /**
     * Le nombre est-il **obligatoire** ?
     *
     * `Heal` est le seul à l'avoir optionnel, et l'absence y a un sens que le règlement donne :
     * la 418.1 fait du Heal l'effacement des dégâts, sans quantité — « Heal a unit » les efface
     * tous, « Heal 2 » en efface deux. Un `null` est donc une instruction, pas une donnée manquante.
     */
    public function needsAmount(): bool
    {
        return match ($this) {
            self::Draw, self::Channel, self::DealDamage, self::Discard => true,
            self::Exhaust, self::Ready, self::Heal, self::Kill, self::Buff, self::Attach => false,
        };
    }

    /**
     * L'effet, ou `null` si ce moteur n'a pas de handler pour cet identifiant.
     *
     * `tryFrom()` sous un autre nom, et il porte le sens : « pas de handler » est une réponse
     * normale que la couverture compte, pas une erreur à lever.
     */
    public static function handlerFor(string $effectId): ?self
    {
        return self::tryFrom($effectId);
    }
}
