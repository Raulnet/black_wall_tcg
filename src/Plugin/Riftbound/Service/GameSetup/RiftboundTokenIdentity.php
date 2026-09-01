<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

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
     * Soldier, ni le Shadow Clone, ni la Tentacle, et le compilateur refuse alors la carte par son
     * nom (`create_token:no_corpus_card:{nom}`) plutôt que de poser un objet que rien ne saurait
     * décrire — `RiftboundCardLocator` et les décrivants de projection résolvent un `cardId` pour
     * rendre `{name, image, cost}`, donc une instance sans carte serait servie **vide** à l'écran.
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
