<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;

/**
 * **Quelle carte du corpus DÉCRIT le token qu'un effet crée** (187, ⚖️ n°1 de la task-55).
 *
 * <a id="appariement"></a>
 * ## La clef est TYPE + NOM de la 187 + MIGHT, et la Might seulement pour une unité
 *
 * ```
 * 187.1. A 1 [M] Recruit token is a domainless unit token with 1 Might and the Recruit tag.
 * 187.5. A Gold gear token is a domainless gear token with "[Reaction][>] Kill this, [E]: [Add] [A]."
 * 187.7. A 1 [M] Bird token is a domainless unit token with 1 Might, the Bird tag, and Deflect.
 * ```
 *
 * **Le champ `tags` du descripteur porte le NOM que la 187 écrit, et pas toujours un tag.** C'est
 * la mesure qui le dit, et elle a coûté un arbitrage : le descripteur d'un Gold écrit
 * `tags: ['Gold']` alors que les deux cartes Gold du corpus n'ont **aucun tag** — « *A **Gold** gear
 * token* » est le nom que la règle lui donne. La 187.2 le prouve dans l'autre sens : le Sprite
 * s'écrit `tags: ['Sprite']` au descripteur et porte le tag **Fae** au corpus, exactement comme la
 * règle l'écrit. Le nom et le tag ne coïncident que pour Recruit (187.1) et Bird (187.7), donc un
 * appariement par le tag rendrait **zéro** carte pour le Gold.
 *
 * **La Might n'entre dans la clef que là où la 187 en écrit une** (⚖️ n°1, précision de Raulnet) :
 * un Gold est un Gear (150.4) et n'a **pas** de Might, ni au descripteur ni à la carte. Sa
 * « statistique » est sa capacité de ressource, que la 187.5 écrit à la place. Les deux côtés sont
 * donc comparés **nullable à nullable** — `null` y veut dire « ce n'est pas une unité » et jamais
 * « je ne sais pas », la stance de `UnitMight` `#null` — au lieu de faire coïncider deux absences
 * par accident. Et c'est ce qui refuse le Reflection : la 187.6 en fait un token à **0 Might**,
 * la carte `unl-t06` porte bien `0`, et le descripteur écrit `null` — un trou de grammaire, donc
 * une identité que le compilateur ne peut pas confirmer (`create_token:no_corpus_card:Reflection`).
 *
 * **Le DOMAINE n'est pas un critère** : la **185.3.b** dit qu'un token n'en a pas, et les deux
 * côtés l'écrivent dans deux vocabulaires — `[]` sur les 100 descripteurs, `['colorless']` sur les
 * 14 cartes. Le même fait, donc jamais une clef.
 *
 * <a id="le-choix-canonique"></a>
 * ## Deux tirages d'un même token sont deux cartes, et le choix est DÉTERMINISTE
 *
 * ```
 * 119. Each physical copy of a card is a separate Game Object.
 * ```
 *
 * Le corpus porte **quatorze** cartes token, dont **quatre Recruit** (trois tirages régionaux
 * d'Origins — DE, NX, ZN — plus `ven-t04`) et **deux Gold**. Elles sont identiques sur tout ce que
 * la règle nomme (type, nom, Might, domaine, texte) et ne diffèrent que par l'illustration : rien
 * dans le règlement ne permet d'en préférer une.
 *
 * Cette classe retient donc la **première par identifiant de corpus trié**, ce qui est arbitraire
 * et le dit — mais jamais *choisi au cas par cas* : c'est une règle mécanique, écrite une fois, et
 * un test la vérifie contre le corpus plutôt que contre un exemple. La seule chose que ce choix
 * décide est l'illustration qu'un écran affichera.
 *
 * <a id="pourquoi-le-corpus-et-pas-la-base"></a>
 * ## Une lecture de FICHIER, comme les quatre index du pipeline — jamais une requête
 *
 * `RiftboundPrintedCharacteristics` interroge Doctrine parce qu'il répond **pendant une partie**,
 * sur un plateau monté depuis la base. Cet appariement-ci répond **à la compilation**, à côté d'un
 * collaborateur qui lit déjà des fichiers (`RiftboundCardAstReader`), et c'est ce qui décide de sa
 * forme : le corpus normalisé est le fichier que le générateur d'artefacts consomme déjà, donc le
 * lire ici est la stance de `Ast\Index\CardTypes` `#pourquoi-le-corpus` mot pour mot.
 *
 * **Ce que ça évite est plus important que ce que ça économise.** Une implémentation à base aurait
 * demandé un double pour les huit tests unitaires qui construisent le compilateur **sans base** —
 * et ce double aurait dû déclarer les quatorze cartes token à la main. Deux tables pour une
 * question, donc deux réponses possibles : la couverture mesurée par `riftbound:effects:coverage`
 * aurait pu diverger de celle qu'un test unitaire affirme, sans qu'aucune ligne ne plante. Une
 * seule lecture, un seul verdict.
 *
 * <a id="lidentite-synthetique"></a>
 * ## Quand le corpus ne décrit RIEN, l'identité se DÉRIVE du nœud (⚖️ n°1 de la task-123)
 *
 * ```
 * 187.    (les tokens — des Game Objects sans carte imprimée)
 * 440.2.  Created objects have the characteristics specified by the Game Effect that created them.
 * ```
 *
 * Cinq familles du corpus n'ont **aucune carte token** — le Mech, le Sand Soldier, le Shadow
 * Clone, la Tentacle, la Reflection — et la 440.2 dit où sont leurs caractéristiques : dans
 * l'effet. `syntheticIdFor()` en tire un identifiant **fermé et déterministe** —
 * `token:{nom en slug}:{types}:{might}`, donc `token:mech:unit:3` —, et les caractéristiques
 * voyagent avec l'objet ({@see DeclaredTokenCharacteristics} `#pourquoi-sur-linstance`).
 *
 * **Deux cartes qui décrivent le même token produisent le MÊME identifiant**, et c'est la 440.2
 * lue à l'endroit : `Assembly Rig`, `Ferrous Forerunner`, `Hextech Disc`, `Iterative Design` et
 * `Rumble, Scrapper` écrivent toutes « *a 3 [M] Mech unit token* », donc elles créent le même
 * objet. C'est ce qui permet à « *Your Mechs have +1 [M]* » (sfd-089-221) de compter celui qu'une
 * autre carte a posé — un identifiant par carte créatrice aurait fait cinq Mechs différents.
 *
 * **L'option B — une carte token ajoutée à `cards.json`** — est refusée pour la raison qui interdit
 * à un importeur d'écrire `banned` (`.agent/database.md`) : ce serait une donnée **inventée** dans
 * un fichier que l'importeur rejoue, et le corpus est ce que l'éditeur imprime.
 *
 * <a id="ce-que-le-noeud-ne-decrit-pas"></a>
 * ## Un nœud qui ne décrit PAS reste refusé, et par son nom
 *
 * Une identité synthétique n'est pas un passe-droit : elle n'existe que si le nœud écrit
 * réellement ce que la 440.2 promet. Deux formes sont donc rendues `null` ici, et le compilateur
 * les nomme :
 *
 * | Ce que le nœud écrit | Le refus | Pourquoi |
 * |---|---|---|
 * | aucun `cardTypeIds` | `create_token:undescribed_types:{nom}` | un objet sans classification (150) n'est décrit par rien |
 * | `unit` sans `might` | `create_token:undescribed_might:{nom}` | une Unit A une Might (142) — c'est la **Reflection**, dont la 187.6 écrit `0` et dont le descripteur écrit `null` : un trou de grammaire, pas un token sans Might |
 */
final class RiftboundTokenIdentity
{
    /**
     * Les cartes token du corpus, indexées par `nom|types|might` — la clef de `#appariement`.
     *
     * @var array<string, list<string>>|null les identifiants de corpus, TRIÉS (`#le-choix-canonique`)
     */
    private ?array $index = null;

    public function __construct(private readonly string $path)
    {
    }

    /**
     * L'identifiant de corpus de la carte token qui décrit ce descripteur, ou `null`.
     *
     * Un `null` est une **réponse** et pas une erreur : le corpus n'illustre ni le Mech, ni le Sand
     * Soldier, ni le Shadow Clone, ni la Tentacle, ni la Reflection. Depuis la task-123 l'appelant
     * demande alors {@see syntheticIdFor()} (`#lidentite-synthetique`) plutôt que de refuser la
     * carte — ce que la 440.2 autorise, les caractéristiques étant dans l'effet.
     *
     * @param string       $name        le nom que la 187 écrit, tel que le descripteur le porte
     * @param list<string> $cardTypeIds les types du descripteur (`unit`, `gear`…)
     * @param int|null     $might       la Might du descripteur, `null` pour ce qui n'est pas une unité
     */
    public function cardIdFor(string $name, array $cardTypeIds, ?int $might): ?string
    {
        $matches = $this->index()[$this->key($name, $cardTypeIds, $might)] ?? [];

        // `#le-choix-canonique` — quatre Recruit et deux Gold sont identiques sur tout ce que la
        // règle nomme, donc la première du tri est un choix mécanique et non un jugement.
        return $matches[0] ?? null;
    }

    /**
     * <a id="un-jeton-a-poser"></a>
     * **440.2 — le jeton qu'un descripteur sans mot-clef fait poser, en objet** (task-213, le jeton de remplacement de
     * `Heimerdinger, Academy Instructor`) : l'identité du corpus quand il en illustre une, sinon l'identité dérivée et
     * ses caractéristiques déclarées — les deux lectures de `RiftboundEffectCompiler::createTokenStep()`. Il entre
     * épuisé (184.1, un descripteur qui n'écrit pas « *ready* ») ; `null` quand le nœud ne le décrit pas.
     *
     * @param list<string> $cardTypeIds
     */
    public function createdToken(string $name, array $cardTypeIds, ?int $might): ?CreatedToken
    {
        $cardId = $this->cardIdFor($name, $cardTypeIds, $might);

        if ($cardId !== null) {
            return new CreatedToken($cardId, entersReady: false);
        }

        $synthetic = $this->syntheticIdFor($name, $cardTypeIds, $might);
        $origin = TagVocabulary::originIdOf($name);

        return $synthetic === null ? null : new CreatedToken(
            $synthetic,
            entersReady: false,
            declared: new DeclaredTokenCharacteristics($cardTypeIds, $might, $origin === null ? [] : [$origin]),
        );
    }

    /**
     * <a id="la-might-de-la-regle"></a>
     * **187 — la Might que la RÈGLE donne à un token nommé**, quand la carte n'en imprime aucune
     * (task-181) : « *play two Reflection unit tokens* » (`Keeper of Masks`) ne chiffre rien, la 187.6
     * le fait — « *A 0 [M] Reflection token is a domainless unit token with 0 Might* ». La table est
     * celle des unités de la 187, mot pour mot ; `null` pour un nom qu'elle ne définit pas.
     */
    public static function ruleMightOf(string $name): ?int
    {
        return [
            'Recruit' => 1,
            'Sprite' => 3,
            'Sand Soldier' => 2,
            'Mech' => 3,
            'Reflection' => 0,
            'Bird' => 1,
            'Tentacle' => 1,
            'Shadow Clone' => 0,
        ][trim(explode('(', $name, 2)[0])] ?? null;
    }

    /**
     * **440.2 — l'identité DÉRIVÉE d'un descripteur qu'aucune carte du corpus ne décrit**, ou
     * `null` quand le nœud ne décrit pas l'objet (`#ce-que-le-noeud-ne-decrit-pas`).
     *
     * <a id="la-forme"></a>
     * ## `token:{nom}:{types}:{might}` — trois champs, et aucun quatrième
     *
     * Ce sont **exactement** les caractéristiques que la 440.2 fait porter à l'objet et que
     * {@see DeclaredTokenCharacteristics} `#trois-et-pas-quatre` retient — les tags suivants le nom
     * n'entrent pas dans l'identifiant, parce que le NOM les implique : deux tokens nommés
     * « Tentacle » portent le même jeu de tags, la 187 écrivant une définition par nom.
     *
     * **Le séparateur de types est `+`**, le slug d'un nom composé employant déjà `_`
     * (`token:sand_soldier:unit:2`). Un seul type est écrit au corpus, donc la liste n'a **aucun
     * occupant à deux éléments** — elle est triée et jointe quand même, sans quoi `unit,gear` et
     * `gear,unit` seraient deux objets là où la 440.2 n'en décrit qu'un.
     *
     * **Le préfixe `token:` n'est pas décoratif** : c'est lui que la relecture d'un snapshot lit
     * pour **lever** sur des caractéristiques manquantes (`CardInstance` `#un-token-muet-leve`), et
     * aucune ligne du corpus ne peut le porter — les identifiants y sont de la forme `sfd-019-221`.
     *
     * @param string       $name        le nom que la 187 écrit, tel que le descripteur le porte
     * @param list<string> $cardTypeIds les types du descripteur (`unit`, `gear`…)
     * @param int|null     $might       la Might du descripteur, `null` pour ce qui n'est pas une unité
     */
    public function syntheticIdFor(string $name, array $cardTypeIds, ?int $might): ?string
    {
        // 150 — un objet sans classification n'est décrit par rien.
        if ($cardTypeIds === []) {
            return null;
        }

        // 142 — une Unit a une Might. La Reflection est le seul occupant : la 187.6 lui donne 0, le
        // descripteur écrit `null`, donc la grammaire a perdu le nombre et l'inventer serait poser
        // une unité que rien ne sait tuer.
        if (in_array('unit', $cardTypeIds, true) && $might === null) {
            return null;
        }

        sort($cardTypeIds);

        // `#appariement` — le suffixe régional n'est pas le nom du token, et la même coupe sert des
        // deux côtés : un `Recruit (DE)` et un `Recruit` sont le même objet pour la 187.
        $bare = trim(explode('(', $name, 2)[0]);

        // La règle de slug est celle de {@see TagVocabulary::slugify()}, et elle est écrite là-bas :
        // deux copies auraient divergé sur le premier nom à espace (`Sand Soldier`), qui est
        // précisément l'une des cinq familles que cette méthode sert.
        $slug = TagVocabulary::slugify($bare);

        if ($slug === '') {
            return null;
        }

        return DeclaredTokenCharacteristics::CARD_ID_PREFIX
            .$slug.':'.implode('+', $cardTypeIds).':'.($might ?? 'none');
    }

    /**
     * La clef d'appariement, écrite UNE fois pour les deux côtés.
     *
     * Le descripteur et la carte passent par elle, donc ils ne peuvent pas diverger sur la façon de
     * normaliser un nom ou d'ordonner des types — `#jamais-deux-listes` appliqué à une clef.
     *
     * @param list<string> $cardTypeIds
     */
    private function key(string $name, array $cardTypeIds, ?int $might): string
    {
        sort($cardTypeIds);

        // Le suffixe régional d'un tirage n'est pas le nom du token : `Recruit (DE)`, `Recruit (NX)`
        // et `Recruit (ZN)` sont trois illustrations du « *1 [M] Recruit token* » de la 187.1, et la
        // règle n'en connaît qu'un. Le couper ici est ce qui rend les quatre tirages appariables par
        // le seul nom que la règle écrit.
        $bare = trim(explode('(', $name, 2)[0]);

        return strtolower($bare).'|'.implode(',', $cardTypeIds).'|'.($might ?? 'none');
    }

    /**
     * @return array<string, list<string>>
     */
    private function index(): array
    {
        if ($this->index !== null) {
            return $this->index;
        }

        $payload = json_decode((string) @file_get_contents($this->path), true);
        $cards = is_array($payload) ? ($payload['cards'] ?? $payload) : [];

        $index = [];

        foreach (is_array($cards) ? $cards : [] as $card) {
            if (!is_array($card) || !is_string($card['id'] ?? null) || !is_string($card['name'] ?? null)) {
                continue;
            }

            // 185.1 — « *"Token" is an intrinsic category* », que le corpus écrit en super-type.
            if (!in_array('token', $this->classification($card, 'superTypes'), true)) {
                continue;
            }

            $might = $card['might'] ?? null;
            $key = $this->key(
                $card['name'],
                $this->classification($card, 'cardTypes'),
                is_int($might) ? $might : null,
            );

            $index[$key][] = $card['id'];
        }

        foreach ($index as &$ids) {
            sort($ids);
        }

        return $this->index = $index;
    }

    /**
     * Les identifiants d'une catégorie de classification, en chaînes.
     *
     * @param array<string, mixed> $card
     *
     * @return list<string>
     */
    private function classification(array $card, string $category): array
    {
        $declared = $card['classification'][$category] ?? null;
        $ids = [];

        foreach (is_array($declared) ? $declared : [] as $entry) {
            if (is_array($entry) && is_string($entry['id'] ?? null)) {
                $ids[] = $entry['id'];
            } elseif (is_string($entry)) {
                $ids[] = $entry;
            }
        }

        return $ids;
    }
}
