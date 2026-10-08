<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **150.2 — le vocabulaire FERMÉ des tags, et la seule traduction entre l'étiquette IMPRIMÉE et
 * l'identifiant que le plateau porte.**
 *
 * ```
 * 150.2. Tags are classifications that carry no rule of their own …
 * ```
 *
 * <a id="deux-ecritures-dun-meme-tag"></a>
 * ## Deux écritures d'un même tag, et c'est ce que cette classe existe pour refermer
 *
 * Un artefact écrit le tag tel que la carte l'**imprime** (`"Mech"`, `"Sand Soldier"`) parce que la
 * grammaire l'a reconnu contre `TagDictionary.json` ; le plateau, lui, ne connaît que l'`originId`
 * que l'importeur a slugifié (`mech`, `sand_soldier`, {@see \App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics}
 * `#les-tags`). Comparer l'un à l'autre rendrait « aucune correspondance » sur **toutes** les
 * cartes, c'est-à-dire une population vide, sans erreur et sans trace — le silence exact que
 * `PassiveAbility` `#le-filtre` refuse pour un champ non lu.
 *
 * <a id="un-tag-inconnu-refuse"></a>
 * ## Un tag hors dictionnaire REFUSE, il ne se slugifie pas quand même
 *
 * `null` veut dire « ce mot n'est pas un tag de ce jeu », et l'appelant en fait un refus nommé
 * (⚖️ n°1 de la task-113, option A, Raulnet 2026-09-14). Le slugifier sans le reconnaître ferait
 * d'une faute de frappe une population **vide** — une passive qui n'accorde rien à personne, ce
 * qu'aucun rapport ne verrait.
 *
 * La grammaire valide déjà l'étiquette contre le même fichier (`ModifierGrantParser`), donc ce
 * refus n'a **aucun occupant au corpus** : il garde la porte du jour où un artefact serait écrit
 * à la main ou où le dictionnaire perdrait une entrée.
 *
 * <a id="pourquoi-statique"></a>
 * ## Pourquoi une lecture statique et pas un service injecté
 *
 * Son unique appelant est {@see PassiveAbility}, que `#un-seul-lecteur` tient **sans aucune
 * dépendance** : ses deux consommateurs l'appellent statiquement, et l'un des deux
 * (`RiftboundPrintedCharacteristics`) ne peut pas traverser le conteneur sans refermer un cycle.
 * Le chemin est résolu depuis `__DIR__`, comme `RiftboundCardNormalizer` le fait déjà pour le
 * corpus, et le fichier est lu **une fois** par processus.
 */
final class TagVocabulary
{
    private const DICTIONARY = '/Resources/Knowledge/TagDictionary.json';

    /**
     * `étiquette imprimée => originId`, chargé à la première question.
     *
     * @var array<string, string>|null
     */
    private static ?array $originIdByLabel = null;

    /**
     * **L'identifiant que le plateau porte pour ce tag imprimé**, ou `null` si le dictionnaire ne
     * le connaît pas (`#un-tag-inconnu-refuse`).
     */
    public static function originIdOf(string $printedTag): ?string
    {
        return self::vocabulary()[$printedTag] ?? null;
    }

    /**
     * **La règle de slug de l'`originId` d'un tag**, et le SEUL endroit où elle est écrite.
     *
     * {@see \App\Plugin\Riftbound\Service\CardImport\RiftboundCardImporter} l'appelle pour écrire
     * la classification en base, et cette classe l'appelle pour relire ce que l'artefact imprime :
     * deux copies de la règle auraient divergé sur le premier tag à espace ou à point
     * (`Sand Soldier`, `Dr. Mundo`) — `#jamais-deux-listes` posé sur une transformation.
     */
    public static function slugify(string $label): string
    {
        $slug = strtolower(trim($label));

        return trim(preg_replace('/[^a-z0-9]+/', '_', $slug) ?? $slug, '_');
    }

    /**
     * **Les `originId` du vocabulaire** (task-185) — ce qu'un tag GAGNÉ a le droit de nommer
     * (`GainTagInstruction`).
     *
     * @return list<string>
     */
    public static function originIds(): array
    {
        return array_values(self::vocabulary());
    }

    /**
     * **763.1 — l'étiquette IMPRIMÉE de chaque tag, par `originId`** (task-204) : ce qu'un écran montre
     * quand une résolution fait nommer un tag (`RiftboundNamingChoice`).
     *
     * @return array<string, string>
     */
    public static function labelsByOriginId(): array
    {
        return array_flip(self::vocabulary());
    }

    /**
     * @return array<string, string>
     */
    private static function vocabulary(): array
    {
        if (self::$originIdByLabel !== null) {
            return self::$originIdByLabel;
        }

        $path = \dirname(__DIR__, 2).self::DICTIONARY;
        $raw = @file_get_contents($path);

        if ($raw === false) {
            throw new \RuntimeException(sprintf('Could not read the tag dictionary at %s.', $path));
        }

        /** @var array{tags?: list<string>} $decoded */
        $decoded = json_decode($raw, true, flags: \JSON_THROW_ON_ERROR);

        $map = [];
        foreach ($decoded['tags'] ?? [] as $tag) {
            $map[$tag] = self::slugify($tag);
        }

        return self::$originIdByLabel = $map;
    }
}
