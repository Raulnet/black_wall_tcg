<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * **439.2 — les caractéristiques qu'un EFFET écrit pour l'objet qu'il crée** (task-123).
 *
 * ```
 * 187.    (les tokens — des Game Objects sans carte imprimée)
 * 439.2.  Created objects have the characteristics specified by the Game Effect that created them.
 * 185.2.b. (un token est *domainless*)
 * ```
 *
 * <a id="pourquoi-sur-linstance"></a>
 * ## Pourquoi ces trois-là voyagent sur l'INSTANCE, et pas les quatorze autres
 *
 * La task-55 a posé qu'un token prend son identité dans le **corpus** ({@see \App\Plugin\Riftbound\Game\Effect\CreatedToken}
 * `#lidentite-vient-du-corpus-les-stats-de-la-regle`), et c'est encore vrai des quatorze cartes
 * token que le corpus illustre. Il ne l'est plus des cinq familles qu'il n'illustre pas — le Mech,
 * le Sand Soldier, le Shadow Clone, la Tentacle, la Reflection — dont la 439.2 dit que les
 * caractéristiques sont **dans l'effet**. Le ⚖️ n°1 de la task-123 en tire un `cardId` synthétique
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity} `#lidentite-synthetique`),
 * et ce `cardId` ne décrit **aucune ligne de corpus** : personne ne peut donc répondre « combien de
 * Might » ni « quels tags » en interrogeant la base.
 *
 * **Le ⚖️ n°2 (option A) les fait donc porter par le SNAPSHOT**, et la raison est le contrat de
 * `.agent/database.md` : « *un snapshot est suffisamment complet pour reconstituer une partie
 * depuis ce point sans aucune autre donnée* ». Les reconstruire à la relecture depuis le nœud de la
 * carte créatrice aurait été une **seconde dérivation** — et un snapshot qui ne serait plus complet
 * par contrat, puisqu'il faudrait la carte qui a créé le token, laquelle est au Trash, peut-être
 * bannie, peut-être plus là du tout (392 lue pour un objet).
 *
 * <a id="trois-et-pas-quatre"></a>
 * ## Trois champs, et le DOMAINE n'en est pas un — mesuré
 *
 * Le descripteur porte `domains` et il vaut `[]` sur les **100** nœuds `create_token` du corpus,
 * parce que la 185.2.b dit qu'un token n'en a pas. Ce n'est donc pas une caractéristique que
 * l'effet *écrit* mais une réponse que la **règle** donne, et la recopier ici serait un champ que
 * personne ne lit — ce que {@see \App\Plugin\Riftbound\Game\Effect\CreatedToken} refusait déjà pour
 * la destination (« *ce qui n'a qu'une valeur ne s'écrit pas* »). Le jour où un descripteur en
 * écrira un, ce sera une clef de plus et une montée de version.
 *
 * **Les trois retenus ont chacun un lecteur écrit**, ce qui est le critère d'entrée :
 *
 * | Champ | Règle | Qui le lit |
 * |---|---|---|
 * | `might` | 142.4.b | la couche 0 du {@see \App\Plugin\Riftbound\Game\Layers\LayersResolver}, puis la 323.5 |
 * | `tags` | 150.2 | la passive de `Rumble, Scrapper` (« *Your **Mechs** have +1 [M]* »), les filtres de cible |
 * | `cardTypeIds` | 150 | la population d'un compte (708), les filtres de cible |
 *
 * <a id="le-nom-nest-pas-un-champ"></a>
 * ## Le NOM n'est pas un champ non plus, et il n'est pas toujours un tag
 *
 * Le champ `tags` du descripteur porte **le nom que la 187 écrit en tête**, puis les tags réels
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#le-nom-est-peut-etre-un-tag`)
 * — `['Mech']`, `['Sand Soldier']`, `['Tentacle', 'Bilgewater']`. Le nom coïncide **parfois** avec
 * un tag et parfois pas : « Mech » est le nom *et* le tag que `Rumble, Scrapper` compte (187.1,
 * « *with the Recruit tag* »), « Tentacle » n'est qu'un nom. Ce qui arrive ici est donc ce que le
 * dictionnaire a reconnu, en `originId` du plateau, et rien d'autre.
 *
 * Recopier le nom dans un champ à lui en ferait deux vérités à tenir d'accord, pour un lecteur qui
 * n'existe pas — la projection décrit une carte depuis la base (`RiftboundCardLocator`), et un
 * token sans ligne y est servi **sans nom** : un écart nommé dans le dossier de la task-123, pas un
 * champ posé d'avance.
 */
final readonly class DeclaredTokenCharacteristics implements \JsonSerializable
{
    /**
     * Le préfixe d'un `cardId` **synthétique**, celui qu'aucune ligne de corpus ne porte.
     *
     * Il vit ici et non chez {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity}
     * qui l'écrit, pour la raison de `PrintedCharacteristics` `#frontiere` : la relecture d'un
     * snapshot est dans `Game/`, elle doit savoir reconnaître un identifiant synthétique pour
     * **lever** sur un `declared` manquant, et `Game/` ne dépend jamais de `Service/`.
     */
    public const CARD_ID_PREFIX = 'token:';

    /** Ce `cardId` est-il celui d'un objet que le corpus ne décrit pas ? */
    public static function namesADeclaredObject(string $cardId): bool
    {
        return str_starts_with($cardId, self::CARD_ID_PREFIX);
    }

    /**
     * @param list<string> $cardTypeIds 150 — les classifications que l'effet écrit (`unit`, `gear`)
     * @param int|null     $might       142 — la Might que l'effet écrit, `null` pour ce qui n'est
     *                                  pas une unité. Un `0` est un FAIT (le Shadow Clone en est un)
     *                                  et jamais un aveu, la stance de `UnitMight` `#null`
     * @param list<string> $tags        150.2 — les tags que l'effet écrit, en `originId` du
     *                                  plateau (`#le-nom-nest-pas-un-champ`)
     */
    public function __construct(
        public array $cardTypeIds,
        public ?int $might,
        public array $tags = [],
    ) {
        if ($cardTypeIds === []) {
            // 439.2 — « *the characteristics specified by the Game Effect* » : un objet sans
            // classification n'est décrit par rien, et le compilateur le refuse par son nom
            // (`create_token:undescribed_types:{nom}`) bien avant d'arriver ici.
            throw new \LogicException('Rule 439.2: a created object declares at least one card type.');
        }

        if (in_array('unit', $cardTypeIds, true) && $might === null) {
            // 142 — une Unit A une Might, donc un descripteur qui n'en écrit aucune ne décrit pas
            // l'objet. Refusé au compilateur (`create_token:undescribed_might:{nom}`), et doublé
            // ici : une liste peut être contournée, une règle non.
            throw new \LogicException('Rule 142: a created unit declares a Might.');
        }
    }

    /**
     * @return array{cardTypeIds: list<string>, might: int|null, tags: list<string>}
     */
    public function jsonSerialize(): array
    {
        return [
            'cardTypeIds' => $this->cardTypeIds,
            // 142 — `null` dit « ce n'est pas une unité », jamais « je ne sais pas » : le
            // constructeur refuse la seconde lecture.
            'might' => $this->might,
            'tags' => $this->tags,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $types = [];
        foreach (is_array($data['cardTypeIds'] ?? null) ? $data['cardTypeIds'] : [] as $type) {
            if (is_string($type)) {
                $types[] = $type;
            }
        }

        $tags = [];
        foreach (is_array($data['tags'] ?? null) ? $data['tags'] : [] as $tag) {
            if (is_string($tag)) {
                $tags[] = $tag;
            }
        }

        $might = $data['might'] ?? null;

        return new self($types, is_int($might) ? $might : null, $tags);
    }
}
