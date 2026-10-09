<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Plugin\Riftbound\Service\RiftboundDeckLegality;
use PHPUnit\Framework\TestCase;

/**
 * Les cartes que leur propre texte dispense de 103.3.b, vues **deux fois**, doivent donner
 * la même liste.
 *
 * La règle **002** — « Card text supersedes rules text » — laisse une carte contredire la
 * limite de 3 exemplaires, et une seule du corpus le fait : `Spiderling`, « Your deck can
 * have any number of cards named Spiderling. » La checklist de construction l'a appris de la
 * pire façon, en déclarant illégale une liste tournoi qui ne l'était pas.
 *
 * Deux lectures de la même chose coexistent maintenant, et c'est délibéré :
 *
 * | Lecture | Où | Pourquoi elle existe |
 * |---|---|---|
 * | Le **texte imprimé** (`rules_text`) | `RiftboundDeckLegality` | Disponible en base, donc la checklist reste juste sur un clone frais |
 * | La **permission du CardAst** (`any_number_of_copies_in_deck`) | `Resources/Knowledge/CardAst/*.json` | L'index faisant autorité : un vocabulaire fermé, pas de la prose |
 *
 * Le projet interdit les secondes copies parce qu'elles dérivent. Celle-ci est tolérée à une
 * condition, et c'est ce test : **la divergence doit être rouge**. Le jour où la grammaire
 * range une nouvelle carte sous cette permission sans que sa phrase corresponde — ou
 * l'inverse — ce fichier le dit, au lieu de laisser la checklist se tromper en silence sur
 * un deck de plus.
 *
 * Les artefacts sont gitignorés : sans eux le test **skippe** plutôt que d'échouer, comme
 * `CardAstSchemaContractTest` et `RiftboundRecursionProfilerTest`. Un run vert sur un clone
 * frais ne signifie donc pas que ce garde a tourné.
 */
final class RiftboundUnlimitedCopiesTest extends TestCase
{
    private const CARDS = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
    private const ARTIFACTS = '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** Le nom que le CardAst donne à cette permission, dans son vocabulaire fermé. */
    private const PERMISSION = 'any_number_of_copies_in_deck';

    /**
     * Deux **listes complètes** comparées entre elles, jamais une carte nommée : c'est ce qui
     * fait qu'une carte apparue par correction de grammaire est couverte sans que personne
     * l'ajoute ici.
     */
    public function test_the_printed_text_and_the_card_ast_name_the_same_cards(): void
    {
        $fromAst = $this->idsGrantingPermission();
        if ($fromAst === null) {
            self::markTestSkipped('Aucun artefact CardAst — lancer `riftbound:ast:generate`.');
        }

        self::assertSame($fromAst, $this->idsWithThePrintedSentence());
    }

    /**
     * Le corpus n'en porte qu'une, et le chiffre est ici pour que sa disparition se voie :
     * une phrase reformulée par un import ferait passer la liste à zéro sans casser
     * l'égalité ci-dessus, et la checklist redeviendrait fausse sur `vex_spiderlings`.
     */
    public function test_the_corpus_still_carries_the_exception_at_all(): void
    {
        self::assertSame(['ven-097-166'], $this->idsWithThePrintedSentence());
    }

    public function test_an_ordinary_card_is_not_exempt(): void
    {
        self::assertFalse(RiftboundDeckLegality::allowsAnyNumber(
            '[Unique] (Your deck can have only 1 card with this name.)',
        ));
        self::assertFalse(RiftboundDeckLegality::allowsAnyNumber(
            'When I attack, you may move any number of your token units to this battlefield.',
        ));
    }

    /**
     * @return list<string> ids de carte, triés
     */
    private function idsWithThePrintedSentence(): array
    {
        $payload = json_decode((string) file_get_contents(\dirname(__DIR__, 4) . self::CARDS), true);
        \assert(\is_array($payload));

        $ids = [];
        foreach ($payload as $card) {
            if (!\is_array($card)) {
                continue;
            }

            $rules = \is_array($card['rules'] ?? null) ? $card['rules'] : [];
            if (RiftboundDeckLegality::allowsAnyNumber((string) ($rules['text'] ?? ''))) {
                $ids[] = (string) ($card['id'] ?? '');
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * @return list<string>|null null quand les artefacts ne sont pas générés
     */
    private function idsGrantingPermission(): ?array
    {
        $directory = \dirname(__DIR__, 4) . self::ARTIFACTS;
        $files = is_dir($directory) ? glob($directory . '/*.json') : [];
        if ($files === false || $files === []) {
            return null;
        }

        $ids = [];
        foreach ($files as $file) {
            $artifact = json_decode((string) file_get_contents($file), true);
            if (\is_array($artifact) && $this->grantsPermission($artifact)) {
                $ids[] = (string) ($artifact['cardId'] ?? basename($file, '.json'));
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * Le `permissionId` est cherché en profondeur plutôt qu'à un chemin fixe : il est
     * aujourd'hui sous `abilities[].modifier`, et figer ce chemin ferait passer ce garde au
     * vert le jour où la grammaire déplace le nœud — exactement l'inverse de son propos.
     *
     * @param array<mixed> $node
     */
    private function grantsPermission(array $node): bool
    {
        foreach ($node as $key => $value) {
            if ($key === 'permissionId' && $value === self::PERMISSION) {
                return true;
            }

            if (\is_array($value) && $this->grantsPermission($value)) {
                return true;
            }
        }

        return false;
    }
}
