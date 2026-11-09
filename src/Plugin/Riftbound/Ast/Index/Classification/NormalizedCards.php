<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\GameSetup\TagVocabulary;

/**
 * **Les champs imprimés que {@see CardClassifier} lit, depuis le corpus normalisé et sans base** — la forme de
 * `CardTypes` et `CardCosts` : le fichier est celui que le générateur d'artefacts consomme déjà
 * (`app:riftbound:cards:normalize`), et rien ici ne l'interprète.
 *
 * <a id="sans-base"></a>
 * ## Une `CardRiftbound` non persistée, la recopie de l'importeur
 *
 * Le classeur prend une `CardRiftbound` (énergie, puissance, Might, code public, et les classifications que
 * `RiftboundGroupResolver` lit pour la légende et son tag). L'index général se construit hors base
 * (`InteractionIndexBuilder` ne lit que des fichiers) : cette classe fabrique donc la carte depuis le même
 * enregistrement que `RiftboundCardImporter::fillCard()` et `resolveClassifications()` recopient — `costs.energy`,
 * `costs.power`, `might`, `publicCode`, `classification.cardTypes[].id` et `superTypes[].id` tels quels, et les tags
 * par {@see TagVocabulary::slugify()} de leur libellé, l'`originId` que l'importeur écrit. Aucune entité n'est
 * persistée, aucun gestionnaire d'entités n'est touché ; la signature du classeur n'a pas bougé.
 *
 * Un identifiant que le corpus ne porte pas rend `null` : une réponse, jamais une carte supposée.
 *
 * <a id="nom-et-texte"></a>
 * **Le nom et le texte de règles (`name`, `rules.text`) sont recopiés aussi**, et aucun lecteur du classeur ne les
 * lit : ils servent à `riftbound:index:build --unclassified` (E2 4.1), qui nomme les cartes non classées par cette
 * même lecture du corpus plutôt que par un second chargement du fichier.
 *
 * <a id="mediane"></a>
 * ## La borne de coût médiane du corpus — la méthode de la 2.2
 *
 * Le coût en énergie imprimé (`costs.energy`) de toute carte **à Might imprimée** (`might !== null`, les unités ;
 * 143) **et** à énergie imprimée — un jeton d'unité n'a pas d'énergie et n'entre pas dans la borne. Les valeurs
 * triées, la médiane est la valeur de rang ⌈n/2⌉ (la **médiane basse**) : toujours une valeur du corpus, jamais une
 * moyenne de deux, donc entière sans arrondi. Sur un compte pair dont les deux valeurs centrales sont égales — le
 * corpus d'aujourd'hui, 736 unités, 368e et 369e valeurs à 4 —, les deux définitions coïncident. `null` quand aucune
 * unité n'a d'énergie imprimée.
 */
final readonly class NormalizedCards
{
    /** @var array<string, CardRiftbound> */
    private array $cards;

    private ?int $medianEnergy;

    public function __construct(string $path)
    {
        $payload = json_decode((string) @file_get_contents($path), true);
        $records = \is_array($payload) ? ($payload['cards'] ?? $payload) : [];

        $cards = [];
        $energies = [];
        foreach (\is_array($records) ? $records : [] as $record) {
            if (!\is_array($record) || !\is_string($record['id'] ?? null)) {
                continue;
            }
            $card = self::card($record);
            $cards[$record['id']] = $card;
            if (null !== $card->getMight() && null !== $card->getEnergy()) {
                $energies[] = $card->getEnergy();
            }
        }
        sort($energies);

        $this->cards = $cards;
        $this->medianEnergy = [] === $energies ? null : $energies[intdiv(\count($energies) - 1, 2)];
    }

    /** La carte de cet identifiant, `null` quand le corpus ne la porte pas. */
    public function of(string $cardId): ?CardRiftbound
    {
        return $this->cards[$cardId] ?? null;
    }

    /** `#mediane` — `null` quand aucune unité du corpus n'a d'énergie imprimée. */
    public function medianEnergy(): ?int
    {
        return $this->medianEnergy;
    }

    /** @param array<mixed> $record */
    private static function card(array $record): CardRiftbound
    {
        $costs = \is_array($record['costs'] ?? null) ? $record['costs'] : [];

        $card = new CardRiftbound();
        $card->setOriginId((string) $record['id']);
        $card->setPublicCode(\is_string($record['publicCode'] ?? null) ? $record['publicCode'] : '');
        $card->setEnergy(\is_int($costs['energy'] ?? null) ? $costs['energy'] : null);
        $card->setPower(\is_int($costs['power'] ?? null) ? $costs['power'] : null);
        $card->setMight(\is_int($record['might'] ?? null) ? $record['might'] : null);
        // `#nom-et-texte` — lus par `riftbound:index:build --unclassified`, jamais par le classeur.
        $card->setName(\is_string($record['name'] ?? null) ? $record['name'] : '');
        $rules = \is_array($record['rules'] ?? null) ? $record['rules'] : [];
        $card->setRulesText(\is_string($rules['text'] ?? null) ? $rules['text'] : null);

        $declared = \is_array($record['classification'] ?? null) ? $record['classification'] : [];
        foreach (self::classifications($declared) as [$category, $originId]) {
            $classification = new Classification();
            $classification->setCategory($category);
            $classification->setOriginId($originId);
            $classification->setName($originId);
            $card->addClassification($classification);
        }

        return $card;
    }

    /**
     * Les couples `(catégorie, originId)` que l'importeur écrit — `#sans-base`.
     *
     * @param array<mixed> $declared
     *
     * @return list<array{string, string}>
     */
    private static function classifications(array $declared): array
    {
        $pairs = [];
        $byId = [
            Classification::CATEGORY_CARD_TYPE => $declared['cardTypes'] ?? [],
            Classification::CATEGORY_SUPER_TYPE => $declared['superTypes'] ?? [],
        ];
        foreach ($byId as $category => $values) {
            foreach (\is_array($values) ? $values : [] as $value) {
                if (\is_array($value) && \is_string($value['id'] ?? null) && '' !== trim($value['id'])) {
                    $pairs[] = [$category, trim($value['id'])];
                }
            }
        }
        foreach (\is_array($declared['tags'] ?? null) ? $declared['tags'] : [] as $tag) {
            if (\is_string($tag) && '' !== trim($tag)) {
                $pairs[] = [Classification::CATEGORY_TAG, TagVocabulary::slugify($tag)];
            }
        }

        return $pairs;
    }
}
