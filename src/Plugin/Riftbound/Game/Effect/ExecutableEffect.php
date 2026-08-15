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
 * **41** entrées. Cet enum en porte sept. La différence n'est pas un oubli, c'est la mesure que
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
enum ExecutableEffect: string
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
            self::Draw, self::Channel => false,
            self::Exhaust, self::Ready, self::DealDamage, self::Heal, self::Kill => true,
        };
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
            self::Exhaust, self::Ready, self::Kill => false,
            self::Draw, self::Channel, self::DealDamage, self::Heal => true,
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
            self::Draw, self::Channel, self::DealDamage => true,
            self::Exhaust, self::Ready, self::Heal, self::Kill => false,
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
