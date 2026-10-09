<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Segmentation\LongFormNormalizer;
use App\Plugin\Riftbound\Command\RiftboundLongFormKeywordsCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * La normalisation des formes longues, tenue **sur les artefacts** (ADR 0047).
 *
 * Deux moitiés, et la seconde est celle qui rendra service le jour d'un set :
 *
 * - **le nœud produit est celui du mot-clef, par le même code** — `Minefield` contre
 *   `Kennen, Storm of Shuriken`, `The Candlelit Sanctum` contre `Dramatic Visionary`. Ce n'est
 *   pas une ressemblance mais une **égalité**, parce que la grammaire n'a pas gagné de chemin :
 *   elle a reçu un texte qu'elle lisait déjà ;
 * - **le RELEVÉ et la GRAMMAIRE rendent exactement les mêmes cartes**, dans les deux sens.
 *   `riftbound:keywords:long-forms` cherche sans rien déclarer, `LongFormNormalizer` déclare
 *   trois motifs : les deux peuvent diverger le jour où un set imprime une quatrième
 *   formulation, et c'est le SEUL risque de ce dispositif. Ici il devient rouge.
 */
final class LongFormNormalizationTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';

    /** Les six artefacts que la task-78 fait bouger — quatre cartes, `Soraka` en trois tirages. */
    private const NORMALIZED = [
        'ogn-068-298', 'ogn-291-298', 'sfd-173-221', 'sfd-212-221', 'sfd-239-221',
        'sfd-239-star-221',
    ];

    /** @return array<string, mixed> */
    private function artifact(string $cardId): array
    {
        $path = sprintf('%s/src/Plugin/Riftbound/Resources/Knowledge/CardAst/%s.json', self::ROOT, $cardId);
        if (!is_file($path)) {
            self::markTestSkipped('Artefacts absents — lancer `riftbound:ast:generate`.');
        }

        $payload = json_decode((string) file_get_contents($path), true);
        self::assertIsArray($payload);

        return $payload;
    }

    /** @return list<string> */
    private function normalizedArtifacts(): array
    {
        $dir = self::ROOT . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';
        $files = glob($dir . '/*.json') ?: [];
        if ($files === []) {
            self::markTestSkipped('Artefacts absents — lancer `riftbound:ast:generate`.');
        }

        $marked = [];
        foreach ($files as $file) {
            if (str_contains((string) file_get_contents($file), '"normalizedFrom"')) {
                $marked[] = basename($file, '.json');
            }
        }

        sort($marked);

        return $marked;
    }

    public function test_exactly_six_artifacts_carry_the_trace(): void
    {
        self::assertSame(self::NORMALIZED, $this->normalizedArtifacts());
    }

    /**
     * La trace vaut la valeur FERMÉE et se pose sur l'AbilityNode, jamais sur l'effet.
     *
     * Une capacité entière était écrite autrement ; poser la marque sur l'effet ferait croire
     * qu'un `[Backline]` — qui n'a pas d'effet du tout — n'a rien été normalisé.
     */
    public function test_the_trace_sits_on_the_ability_and_carries_the_closed_value(): void
    {
        foreach (self::NORMALIZED as $cardId) {
            $marked = array_filter(
                $this->artifact($cardId)['abilities'],
                static fn (array $ability): bool => isset($ability['normalizedFrom']),
            );

            self::assertCount(1, $marked, $cardId);
            self::assertSame(
                LongFormNormalizer::PROVENANCE,
                reset($marked)['normalizedFrom'],
                $cardId,
            );
        }
    }

    /**
     * 441.1 — `Minefield` produit le nœud de `Kennen, Storm of Shuriken`, effet pour effet.
     *
     * Les deux cartes ont le **même déclencheur** ? Non — l'une écoute `conquered`, l'autre
     * `card_played` —, donc c'est l'EFFET qui se compare, et c'est précisément là que la
     * normalisation joue : « *put the top 2 cards of your Main Deck into your trash* » était un
     * `place_in_zone` à cible positionnelle, il est maintenant un `burn {amount: 2}`.
     */
    public function test_minefield_produces_the_burn_node_of_a_printed_keyword(): void
    {
        self::assertSame(
            $this->artifact('ven-113-166')['abilities'][0]['effect'],
            $this->artifact('sfd-212-221')['abilities'][0]['effect'],
        );
    }

    /**
     * 437.1 — `The Candlelit Sanctum` produit le nœud de `Dramatic Visionary`.
     *
     * C'est le cas le plus fort des trois : trois phrases et une séquence de trois pas
     * (regarder, recycler, reposer) deviennent **un** nœud `predict {amount: 2}`, celui que le
     * moteur exécute depuis la task-61.
     */
    public function test_candlelit_sanctum_produces_the_predict_node_of_a_printed_keyword(): void
    {
        self::assertSame(
            $this->artifact('unl-062-219')['abilities'][0]['effect'],
            $this->artifact('ogn-291-298')['abilities'][0]['effect'],
        );
    }

    /**
     * 826 — `Caitlyn, Patrolling` produit le mot-clef, pas une permission restreinte.
     *
     * `reminderText` reste `null` et c'est un fait : la carte n'imprime aucune parenthèse, et
     * la 135.2.d.3 fait qu'un rappel n'a de toute façon aucune fonction de jeu. Recopier le
     * texte d'origine ici fabriquerait un rappel que la carte ne porte pas.
     */
    public function test_caitlyn_produces_the_backline_keyword_node(): void
    {
        $printed = $this->artifact('unl-043-219')['abilities'][0];
        $normalized = $this->artifact('ogn-068-298')['abilities'][0];

        self::assertSame('keyword', $normalized['kind']);
        self::assertSame($printed['keywordId'], $normalized['keywordId']);
        self::assertSame($printed['value'], $normalized['value']);
        self::assertNull($normalized['reminderText']);
    }

    /**
     * **Le texte n'a pas changé, donc l'empreinte non plus** — c'est la version du schéma qui
     * dit que l'artefact a changé, et rien d'autre. Une empreinte qui bougerait ferait relire
     * comme périmée une carte dont la source est intacte.
     */
    public function test_the_rules_text_hash_is_untouched(): void
    {
        $cards = json_decode(
            (string) file_get_contents(self::ROOT . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            true,
        );
        self::assertIsArray($cards);

        $texts = [];
        foreach ($cards as $card) {
            $texts[(string) $card['id']] = (string) (($card['rules'] ?? [])['text'] ?? '');
        }

        foreach (self::NORMALIZED as $cardId) {
            self::assertSame(
                hash('sha256', $texts[$cardId]),
                $this->artifact($cardId)['computedFromRulesTextHash'],
                $cardId,
            );
        }
    }

    /**
     * LE RELEVÉ ET LA GRAMMAIRE DOIVENT NOMMER LES MÊMES CARTES.
     *
     * L'un cherche depuis les rappels imprimés au corpus, l'autre déclare trois motifs. Une
     * formulation de plus dans un set futur ferait diverger les deux **en silence** : le relevé
     * la trouverait, la grammaire la manquerait, et l'artefact resterait faux sans qu'aucun des
     * trois rapports CardAst ne le voie — le piège que `docs/CARDAST.md` décrit.
     */
    public function test_the_report_and_the_grammar_name_the_same_cards(): void
    {
        $application = new Application();
        // `addCommand()` et non `add()` : ce dernier est déprécié depuis Symfony 7.4.
        $application->addCommand(new RiftboundLongFormKeywordsCommand(self::ROOT));

        $tester = new CommandTester($application->find('riftbound:keywords:long-forms'));
        $tester->execute(['--format' => 'json']);

        $payload = json_decode($tester->getDisplay(), true);
        self::assertIsArray($payload);

        $reported = array_values(array_unique(array_column($payload['longForms'], 'card')));
        sort($reported);

        self::assertSame($this->normalizedArtifacts(), $reported);
    }
}
