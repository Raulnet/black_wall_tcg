<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Analyzer;

use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * Le type imprimé sur la carte fait foi quand le champ structuré le contredit.
 *
 * `cardType.type` est faux dans la source pour VEN-058/166 (Patched Porobot) : la carte est
 * imprimée « Unit, Gear » et ne déclare que `unit`. L'erreur ne s'arrête pas au
 * normalizer — un équipement qui n'en est pas un pour le pipeline, c'est un CardAst, un KPI
 * qui compte les gear et un filtre de type qui se trompent tous les trois, sans rien dire.
 *
 * Le normalizer complète donc `cardType.type` depuis `cardImage.accessibilityText`, qui
 * porte la ligne de type imprimée (« Riftbound Unit, Gear: Patched Porobot. ») et qui est
 * juste là où le champ structuré est faux, sur cette carte comme sur les 1 180 autres.
 *
 * Ce test tourne sur le **corpus réel** et non sur une fixture, délibérément : la réparation
 * n'existe que parce que la donnée du fournisseur est fausse, donc c'est cette donnée-là
 * qu'il faut mesurer. Il vérifie les deux directions —
 *
 * - aucune carte du corpus ne perd un type imprimé (la carte réparée en fait partie) ;
 * - aucune carte n'en gagne un que sa ligne imprimée ne mentionne pas.
 *
 * Le jour où le fournisseur corrige `cards.json`, ce test reste vert : la réparation devient
 * un no-op, elle n'ajoute que ce qui manque.
 */
final class RiftboundCardTypeRepairTest extends TestCase
{
    private mixed $corpus = null;

    /**
     * Les six types imprimés. Tout autre mot de la ligne imprimée — le « None » des jetons —
     * n'est pas un type et ne doit rien produire.
     */
    private const PRINTED_TYPES = ['unit', 'gear', 'spell', 'rune', 'legend', 'battlefield'];

    public function testPatchedPorobotIsUnitAndGear(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize($this->sourceCard('ven-058-166'));

        $ids = array_column($normalized['classification']['cardTypes'], 'id');

        // L'ordre compte : `unit` vient du champ structuré, `gear` est ajouté derrière.
        // Un type réparé ne doit jamais se glisser devant un type déclaré.
        self::assertSame(['unit', 'gear'], $ids);
    }

    public function testEveryPrintedTypeSurvivesNormalisationOnTheWholeCorpus(): void
    {
        $normalizer = new RiftboundCardNormalizer();

        $missing = [];
        $invented = [];

        foreach ($this->corpus() as $card) {
            $printed = $this->printedTypes($card);

            if ($printed === null) {
                continue;
            }

            $ids = array_column($normalizer->normalize($card)['classification']['cardTypes'], 'id');

            foreach (array_diff($printed, $ids) as $type) {
                $missing[] = $card['id'] . ' : ' . $type;
            }

            foreach (array_diff($ids, $printed) as $type) {
                $invented[] = $card['id'] . ' : ' . $type;
            }
        }

        self::assertSame([], $missing, 'Types imprimés perdus par la normalisation.');
        self::assertSame([], $invented, 'Types absents de la ligne imprimée.');
    }

    /**
     * `RiftboundCardNormalizer#un-type-que-la-carte-dement` (task-188) — la galerie de Radiance déclare
     * `Supernova` `unit` quand la carte imprime « *Riftbound Spell* » : le type démenti est retiré, pas
     * gardé à côté du bon.
     */
    public function testADeclaredTypeThePrintedLineContradictsIsRemoved(): void
    {
        $normalizer = new RiftboundCardNormalizer();
        $normalized = $normalizer->normalize($this->sourceCard('rad-059-167'));

        self::assertSame(['spell'], array_column($normalized['classification']['cardTypes'], 'id'));
        self::assertSame(['rad-059-167' => ['unit']], $normalizer->contradictedCardTypes());
    }

    public function testRepairAddsNothingWhenThePrintedLineNamesNoType(): void
    {
        // `unl-t08` porte « Riftbound None: … » : un jeton, dont la ligne imprimée n'annonce
        // aucun type. La réparation lit de la prose, elle doit donc laisser passer sans rien
        // fabriquer tout ce qui n'est pas un des six types.
        $normalized = (new RiftboundCardNormalizer())->normalize($this->sourceCard('unl-t08'));

        self::assertSame([], $normalized['classification']['cardTypes']);
    }

    /**
     * Les types de la ligne imprimée, ou `null` si la carte n'en porte pas de lisible.
     *
     * @param array<string, mixed> $card
     *
     * @return list<string>|null
     */
    private function printedTypes(array $card): ?array
    {
        $text = $card['cardImage']['accessibilityText'] ?? null;

        if (!is_string($text) || !preg_match('/^Riftbound\s+([^:]+):/u', $text, $matches)) {
            return null;
        }

        $types = array_map(
            static fn (string $name): string => strtolower(trim($name)),
            explode(',', $matches[1]),
        );

        return array_values(array_intersect($types, self::PRINTED_TYPES));
    }

    /**
     * @return array<string, mixed>
     */
    private function sourceCard(string $id): array
    {
        foreach ($this->corpus() as $card) {
            if (($card['id'] ?? null) === $id) {
                return $card;
            }
        }

        self::fail(sprintf('Carte "%s" absente de cards.json.', $id));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function corpus(): array
    {

        if ($this->corpus === null) {
            $path = \dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Resources/Cards/cards.json';
            $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

            $normalizer = new RiftboundCardNormalizer();
            $this->corpus = array_values(array_filter(
                $data['cards'] ?? [],
                static fn (mixed $card): bool => $normalizer->isCorpusCard($card),
            ));
        }

        return $this->corpus;
    }
}
