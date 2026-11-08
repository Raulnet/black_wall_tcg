<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La forme d'une source de ressources** — ce qu'elle produit : le deuxième des cinq axes de {@see ResourceSource}.
 *
 * <a id="cas"></a>
 * ## Six cas, chacun lu sur un effet `type: RESOURCE` du dictionnaire et ses paramètres
 *
 * Les trois effets que `EffectFamily::Ramp` range (`add_resource` 430, `channel` 431, `gain_xp` 730.1) :
 *
 * - `energy` — `add_resource`, `resource: energy` (163.1 ; 163.1.a : « *Energy has no Domain* ») ;
 * - `power_domain` — `add_resource`, `resource: power`, `domain` non nul (163.2.a) : ne paie que son domaine ;
 * - `power_universal` — `add_resource`, `resource: power`, `domain: null` (163.2.b) : paie tous les domaines ;
 * - `rune_ready` — `channel`, `enterExhausted` absent (431.2.a : « *By default, runes are channeled readied* ») ;
 * - `rune_exhausted` — `channel`, `enterExhausted: true` (431.2) : pas d'Energy ce tour, mais le recyclage reste
 *   ouvert (164.2.b n'exige pas une rune prête) ;
 * - `xp` — `gain_xp` (730.1), une ressource du joueur qui ne vit pas dans la réserve (731).
 *
 * **Le domaine d'un `power_domain` n'est pas recopié**, ni la quantité d'aucune forme : ils vivent dans le nœud
 * d'effet de l'artefact, et la source n'en porte que la forme — les cinq axes de la guideline §4, pas un sixième.
 *
 * **Aucun cas « rune au deck »** : rien ne produit une rune en la mettant dans le Rune Deck. Le recyclage l'y
 * renvoie (161.2.b, 417), mais c'est un **coût** payé pour du Power, jamais une source.
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas est une **montée de version de l'index général** (section `classification`, E2 1.5).
 */
enum ResourceForm: string
{
    /** 163.1 — Energy, sans domaine. */
    case Energy = 'energy';

    /** 163.2.a — Power d'un domaine. */
    case PowerDomain = 'power_domain';

    /** 163.2.b — Power universel. */
    case PowerUniversal = 'power_universal';

    /** 431.2.a — une rune canalisée prête. */
    case RuneReady = 'rune_ready';

    /** 431.2 — une rune canalisée épuisée. */
    case RuneExhausted = 'rune_exhausted';

    /** 730.1 — de l'XP gagnée. */
    case Xp = 'xp';

    /**
     * Ce qui va dans la réserve (165) et s'y perd en fin de tour (316.3, 317.2.d) : Energy et Power. Une rune
     * reste sur le plateau jusqu'à son recyclage (161.1.a) ; l'XP reste marquée sur le joueur (729.1).
     */
    public function isPooled(): bool
    {
        return \in_array($this, [self::Energy, self::PowerDomain, self::PowerUniversal], true);
    }

    /**
     * Les durabilités que cette forme admet — l'autre moitié de `ResourceSource#incoherences`.
     *
     * @return list<ResourceDurability>
     */
    public function durabilities(): array
    {
        return $this->isPooled()
            ? [ResourceDurability::OneShot, ResourceDurability::Recurring]
            : [ResourceDurability::Recurring, ResourceDurability::Permanent];
    }

    /** La règle qui définit la forme — une ligne de règle du document. */
    public function rule(): string
    {
        return match ($this) {
            self::Energy => '163.1',
            self::PowerDomain => '163.2.a',
            self::PowerUniversal => '163.2.b',
            self::RuneReady => '431.2.a',
            self::RuneExhausted => '431.2',
            self::Xp => '730.1',
        };
    }
}
