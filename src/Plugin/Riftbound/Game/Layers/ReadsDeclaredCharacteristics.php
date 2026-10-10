<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **440.2 — l'objet CRÉÉ répond avant le corpus, et un seul endroit le sait** (task-123).
 *
 * <a id="un-seul-lecteur"></a>
 * ## Pourquoi un trait et non six gardes recopiées
 *
 * {@see PrintedCharacteristics} a **deux** implémentations — le corpus en partie réelle
 * (`RiftboundPrintedCharacteristics`), une map déclarée dans le simulateur
 * ({@see DeclaredCharacteristics}) —, et trois de ses questions changent de source pour un token
 * qu'aucune carte ne décrit : la Might (142), les tags (150.2) et les classifications (150).
 * Écrire la garde dans chacune aurait fait **six** sites à tenir d'accord, c'est-à-dire deux
 * façons de répondre à « d'où viennent les caractéristiques de cet objet » — exactement ce que
 * `#jamais-deux-listes` refuse ailleurs.
 *
 * Ce trait est donc le **seul** endroit du dossier qui consulte `CardInstance::$declared` pour
 * répondre à une question de couche 0 : il pose la question, et délègue à `printed*Of()` — ce que
 * chaque implémentation lisait déjà — quand l'objet n'en porte aucune.
 *
 * **Les quatorze autres questions ne passent PAS par ici**, et c'est mesuré plutôt que choisi :
 * un `cardId` synthétique n'a ni Might Bonus (137), ni mot-clef imprimé (807), ni passive (363),
 * ni coût (185.3.a) — chaque implémentation rend donc `null` / `[]` / `false` pour lui, ce qui est
 * la réponse **juste** et non un aveu. Un mot-clef que l'effet accorde (184.3) vit en
 * `ActiveEffect` de la couche Ability et se lit par `KeywordsResolver`
 * ({@see \App\Plugin\Riftbound\Game\Effect\CreatedToken} `#les-mots-clefs-du-token`).
 */
trait ReadsDeclaredCharacteristics
{
    public function mightOf(CardInstance $card): ?int
    {
        // 479.2.a (task-220) — une Base Might POSÉE par un effet remplace l'imprimée (`BecameType` `#sur-lobjet`) : la
        // couche 2 vient après la copie (479.1), donc elle l'emporte aussi sur la Might d'une copie.
        if ($card->becameType() !== null) {
            return $card->becameType()->baseMight;
        }

        // 479.1.b.1 (task-181) — la Might n'est pas un trait copiable : une copie garde la sienne
        // (`CopyOf` `#la-copie-est-une-caracteristique-derivee`). Tout le reste se lit sur le `cardId`
        // de ce qu'elle copie, par le chemin ordinaire.
        if ($card->copyOf !== null) {
            return $card->copyOf->ownMight;
        }

        $declared = $card->declared;

        // 142 — un `null` déclaré dirait « ce n'est pas une unité », et le constructeur du
        // descripteur l'interdit déjà pour une unité : la valeur rendue est donc un FAIT.
        return $declared === null ? $this->printedMightOf($card) : $declared->might;
    }

    /**
     * @return list<string>
     */
    public function cardTypesOf(CardInstance $card): array
    {
        // 479.2.a / 148 (task-220) — des types POSÉS par un effet remplacent ceux de l'objet (`BecameType`).
        if ($card->becameType() !== null) {
            return $card->becameType()->cardTypeIds;
        }

        $declared = $card->declared;

        return $declared === null ? $this->printedCardTypesOf($card) : $declared->cardTypeIds;
    }

    /**
     * @return list<string>
     */
    public function tagsOf(CardInstance $card): array
    {
        $declared = $card->declared;
        $tags = $declared === null ? $this->printedTagsOf($card) : $declared->tags;

        // 479.2.a (task-185) — les tags que l'objet a GAGNÉS (`CardInstance` `#les-tags-gagnes`),
        // après les siens : un trait accordé s'ajoute, il ne remplace rien.
        foreach ($card->gainedTags() as $gained) {
            if (!in_array($gained, $tags, true)) {
                $tags[] = $gained;
            }
        }

        return $tags;
    }

    abstract protected function printedMightOf(CardInstance $card): ?int;

    /**
     * @return list<string>
     */
    abstract protected function printedCardTypesOf(CardInstance $card): array;

    /**
     * @return list<string>
     */
    abstract protected function printedTagsOf(CardInstance $card): array;
}
