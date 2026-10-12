<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **762 / 763 — le vocabulaire FERMÉ dans lequel une résolution fait nommer ou choisir une valeur**
 * (task-204, schéma 1.90, [ADR 0130](../../../../../docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md)).
 *
 * ```
 * 762.   When instructed to name a card, a player must name a card that is legal in the Format being played.
 * 762.1. They cannot name a card that doesn't exist.
 * 762.2. A player cannot choose the name of a token when instructed to name a card.
 * 763.   When instructed to name a tag, a player cannot choose to name a tag that does not exist on cards or
 *        tokens in Riftbound.
 * 763.1. The following tags exist in Riftbound: …
 * ```
 *
 * <a id="trois-vocabulaires"></a>
 * ## Quatre vocabulaires, un seul arrêt
 *
 * La réponse est TOUJOURS une valeur prise dans une liste que le moteur énumère, jamais une saisie
 * libre : les NOMS de sorts du corpus entier (762 — « *a card that is legal in the Format* » est tout
 * le corpus, pas la main ni le deck ; jamais un jeton, 762.2), les TAGS (763.1, `TagVocabulary`), et
 * une AUTRE UNITÉ AMIE du Board (« *As this is attached to a unit, choose another friendly unit* »,
 * le choix d'un Game Object de la 355.5 lu au moment de l'attache), et un TYPE de carte du Main Deck (760 / 103.3,
 * task-228 — « *They guess a card type* »). Les quatre énumérateurs vivent côté
 * service, qui seul lit le corpus (`RiftboundNamingChoice`) ; ce `case` ne dit que le vocabulaire, et
 * la relecture d'un identifiant inconnu LÈVE (`NamingVocabulary::from()`).
 */
enum NamingVocabulary: string
{
    /** 762 — le nom d'une carte de sort du corpus, jamais celui d'un jeton (762.2). */
    case SpellName = 'spell_name';

    /** 763 / 763.1 — un tag qui existe sur une carte ou un jeton (`TagVocabulary`). */
    case Tag = 'tag';

    /**
     * 355.5 (par analogie) — un Game Object : une unité AMIE du Board autre que celle à laquelle la
     * source est attachée (« *another friendly unit* »). La valeur retenue est son `instanceId`.
     */
    case OtherFriendlyUnit = 'other_friendly_unit';

    /**
     * 760 / 103.3 (task-228, schéma 1.104) — un TYPE de carte qu'une carte du Main Deck porte : unité, gear, sort
     * (« *They guess a card type* », `Scrutinizing Scope` ; ⚖️ n°4 de la task-228, option A). La valeur retenue est
     * l'identifiant du type (`unit`, `gear`, `spell`, 141.1).
     */
    case CardType = 'card_type';

    /** La règle qui borne ce que le vocabulaire peut porter. */
    public function rule(): string
    {
        return match ($this) {
            self::SpellName => '762',
            self::Tag => '763',
            self::OtherFriendlyUnit => '355.5',
            self::CardType => '760',
        };
    }
}
