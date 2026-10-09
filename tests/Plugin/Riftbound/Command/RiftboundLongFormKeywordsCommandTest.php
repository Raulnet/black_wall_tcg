<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Command\RiftboundLongFormKeywordsCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Le garde d'entrée qui dit où le corpus écrit la définition d'un mot-clef sans le porter.
 *
 * **Il est tenu sur le CORPUS RÉEL et pas sur des fixtures**, contrairement à son jumeau
 * `keywords:discover` : ce que ce relevé publie est une liste de cartes, et une liste que
 * personne ne confronte au corpus est une liste qui se périme au premier set. Les fixtures ne
 * servent ici qu'aux **trois gardes**, dont chacun doit pouvoir échouer seul.
 *
 * Les deux moitiés comptent autant l'une que l'autre :
 *
 * - **ce que le relevé trouve** — trois mécaniques, quatre cartes, six artefacts ;
 * - **ce qu'il ne trouve PAS** — les onze « *look at the top N cards* » qui piochent,
 *   `Void Hatchling` et `Death from Below`. Un relevé trop large ne dit rien : c'est le refus
 *   qui rend la liste utilisable, et il est vérifié carte par carte.
 */
final class RiftboundLongFormKeywordsCommandTest extends TestCase
{
    /**
     * Les six artefacts, mot-clef et règle compris.
     *
     * **Six et non cinq**, ce que le relevé a corrigé sur son cadrage : `Soraka, Wanderer` est
     * imprimée **trois** fois (`sfd-173`, `sfd-239` et sa variante `-star`), et la passe à la
     * main n'en avait vu que deux. Une carte réimprimée porte le même texte, donc la même
     * forme longue et le même artefact à régénérer.
     */
    private const EXPECTED = [
        ['Backline', '826', 'ogn-068-298'],
        ['Backline', '826', 'sfd-173-221'],
        ['Backline', '826', 'sfd-239-221'],
        ['Backline', '826', 'sfd-239-star-221'],
        ['Burn', '440', 'sfd-212-221'],
        ['Predict', '436', 'ogn-291-298'],
    ];

    /**
     * Ce que le relevé manuel avait relevé à tort, et pourquoi chacune n'en est pas.
     *
     * `Stacked Deck`, `Ivern`, `Rift Herald` et `Lightning Rush` **piochent** ou **révèlent**,
     * et la 437 ne fait ni l'un ni l'autre ; `Void Hatchling` est un Replacement, pas une
     * action ; `Death from Below` joue depuis le trash en cours de résolution (420.3) et n'est
     * pas un `[Flow]` (829).
     */
    private const NEVER = [
        'ogn-183-298', 'unl-051-219', 'unl-051a-219', 'unl-179-219', 'unl-179a-219',
        'ven-156-166', 'sfd-018-221', 'unl-186-219',
    ];

    /** @return list<array{keyword: string, rule: string, card: string, name: string, phrase: string}> */
    private function longForms(string $projectDir): array
    {
        $application = new Application();
        // `addCommand()` et non `add()` : ce dernier est déprécié depuis Symfony 7.4.
        $application->addCommand(new RiftboundLongFormKeywordsCommand($projectDir));

        $tester = new CommandTester($application->find('riftbound:keywords:long-forms'));
        $tester->execute(['--format' => 'json']);

        $payload = json_decode($tester->getDisplay(), true);
        self::assertIsArray($payload);
        self::assertIsArray($payload['longForms']);

        /** @var list<array{keyword: string, rule: string, card: string, name: string, phrase: string}> $longForms */
        $longForms = array_values($payload['longForms']);

        return $longForms;
    }

    public function test_it_reports_exactly_the_three_long_forms_of_the_corpus(): void
    {
        $found = array_map(
            static fn (array $row): array => [$row['keyword'], $row['rule'], $row['card']],
            $this->longForms(\dirname(__DIR__, 4)),
        );

        self::assertSame(self::EXPECTED, $found);
    }

    /**
     * `[Backline]` est défini en **826** et non en 800, qui est la tête de la famille des
     * mots-clefs. Le numéro est dérivé du titre en gras du règlement, jamais recopié.
     */
    public function test_the_rule_number_is_the_one_that_defines_the_keyword(): void
    {
        $rules = [];
        foreach ($this->longForms(\dirname(__DIR__, 4)) as $row) {
            $rules[$row['keyword']] = $row['rule'];
        }

        self::assertSame(['Backline' => '826', 'Burn' => '440', 'Predict' => '436'], $rules);
    }

    /**
     * Le refus vaut autant que la trouvaille : une phrase de rappel qui matche une carte qui
     * n'est pas le mot-clef est un relevé trop large, pas une découverte.
     */
    public function test_it_reports_none_of_the_cards_that_look_alike(): void
    {
        $found = array_column($this->longForms(\dirname(__DIR__, 4)), 'card');

        foreach (self::NEVER as $card) {
            self::assertNotContains($card, $found, sprintf('%s n’est pas une forme longue.', $card));
        }
    }

    /** Le paramètre est en `N` : publier « 2 » affirmerait un nombre que la carte n’écrit pas. */
    public function test_the_published_phrase_carries_the_parameter_as_a_placeholder(): void
    {
        $phrases = [];
        foreach ($this->longForms(\dirname(__DIR__, 4)) as $row) {
            $phrases[$row['keyword']] = $row['phrase'];
        }

        self::assertSame('put the top N cards of your main deck into your trash', $phrases['Burn']);
        self::assertSame('look at the top N cards of your main deck', $phrases['Predict']);
    }

    /** 135.2.d.3 — une phrase trouvée dans un rappel n'est pas un énoncé de règle. */
    public function test_a_match_inside_the_card_own_reminder_is_not_a_long_form(): void
    {
        $dir = $this->fixture([
            ['id' => 'x-1', 'name' => 'Porteur', 'text' => '[Stunny] (It gets nothing at all.)'],
            ['id' => 'x-2', 'name' => 'Rappel seul', 'text' => 'Do a thing. (It gets nothing at all.)'],
        ]);

        self::assertSame([], $this->longForms($dir));
    }

    /** Une carte qui NOMME le mot-clef le porte, crochets ou non. */
    public function test_a_card_that_names_the_keyword_is_not_a_long_form(): void
    {
        $named = $this->fixture([
            ['id' => 'x-1', 'name' => 'Porteur', 'text' => '[Stunny] (It gets nothing at all.)'],
            ['id' => 'x-2', 'name' => 'Sans crochets', 'text' => 'Stunny — it gets nothing at all.'],
        ]);
        self::assertSame([], $this->longForms($named));

        $bare = $this->fixture([
            ['id' => 'x-1', 'name' => 'Porteur', 'text' => '[Stunny] (It gets nothing at all.)'],
            ['id' => 'x-2', 'name' => 'Forme longue', 'text' => 'It gets nothing at all.'],
        ]);
        self::assertSame(['x-2'], array_column($this->longForms($bare), 'card'));
    }

    /**
     * Une définition est CLOSE : une action ou une zone de plus, et ce n'est plus elle.
     *
     * Les deux moitiés sont vérifiées ensemble, parce qu'un garde qui refuserait tout serait
     * vert sur la première seule.
     */
    public function test_an_extra_action_or_zone_disqualifies_the_line(): void
    {
        $dir = $this->fixture([
            ['id' => 'x-1', 'name' => 'Porteur', 'text' => '[Stunny] (Recycle a card from your trash.)'],
            ['id' => 'x-2', 'name' => 'Même acte', 'text' => 'Recycle a card from your trash.'],
            ['id' => 'x-3', 'name' => 'Action en plus', 'text' => 'Recycle a card from your trash. Then draw.'],
            ['id' => 'x-4', 'name' => 'Zone en plus', 'text' => 'Recycle a card from your trash into your hand.'],
        ]);

        self::assertSame(['x-2'], array_column($this->longForms($dir), 'card'));
    }

    /**
     * Un corpus minimal, avec le `Lexicon` réel — c'est lui qui porte les équivalences
     * (`look` => `predict`, `deck` => `main deck`) et le recopier en réduit serait une
     * seconde copie de ce que le pipeline lit.
     *
     * @param list<array{id: string, name: string, text: string}> $cards
     */
    private function fixture(array $cards): string
    {
        $dir = sys_get_temp_dir() . '/long-forms-' . bin2hex(random_bytes(6));
        mkdir($dir . '/src/Plugin/Riftbound/Resources/Cards', 0o775, true);
        mkdir($dir . '/src/Plugin/Riftbound/Resources/Knowledge', 0o775, true);
        mkdir($dir . '/src/Plugin/Riftbound/document', 0o775, true);

        file_put_contents(
            $dir . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
            (string) json_encode(array_map(
                static fn (array $c): array => [
                    'id' => $c['id'],
                    'name' => $c['name'],
                    'rules' => ['text' => $c['text']],
                ],
                $cards,
            )),
        );

        copy(
            \dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json',
            $dir . '/src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json',
        );

        file_put_contents(
            $dir . '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md',
            "999. **Stunny**\n999.1. Stunny does nothing.\n",
        );

        $this->cleanUp[] = $dir;

        return $dir;
    }

    /** @var list<string> */
    private array $cleanUp = [];

    protected function tearDown(): void
    {
        foreach ($this->cleanUp as $dir) {
            foreach (['/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
                '/src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json',
                '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md'] as $file) {
                if (is_file($dir . $file)) {
                    unlink($dir . $file);
                }
            }

            foreach (['/src/Plugin/Riftbound/Resources/Cards', '/src/Plugin/Riftbound/Resources/Knowledge',
                '/src/Plugin/Riftbound/document', '/src/Plugin/Riftbound/Resources',
                '/src/Plugin/Riftbound', '/src/Plugin', '/src', ''] as $sub) {
                if (is_dir($dir . $sub)) {
                    rmdir($dir . $sub);
                }
            }
        }

        $this->cleanUp = [];
    }
}
