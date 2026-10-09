<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Command\RiftboundDiscoverKeywordsCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * La commande qui empêche une extension d'apporter un mot-clé que personne ne remarque.
 *
 * **Sur le corpus réel elle n'a aujourd'hui rien à dire** — 32 termes entre crochets, tous
 * déclarés — donc son chemin d'écriture n'y est exercé par rien. C'est exactement la
 * situation où un test sur fixtures n'est pas un confort : le jour où une extension apporte
 * un terme inconnu, ce chemin s'exécutera pour la première fois en production sur un fichier
 * que personne ne veut voir abîmé.
 *
 * Le test le plus important de ce fichier est donc celui qui vérifie une **non-action** :
 * `test_it_never_touches_an_existing_entry`. Une passe générée peut ajouter, jamais réécrire
 * ce qu'un humain a décidé — la même règle que `Card::$banned` et `card_legality`.
 */
final class RiftboundDiscoverKeywordsCommandTest extends TestCase
{
    private string $projectDir = '';

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/keywords-' . bin2hex(random_bytes(6));
        mkdir($this->projectDir . '/src/Plugin/Riftbound/Resources/Cards', 0o775, true);
        mkdir($this->projectDir . '/src/Plugin/Riftbound/Resources/Knowledge', 0o775, true);
        mkdir($this->projectDir . '/src/Plugin/Riftbound/document', 0o775, true);
    }

    /**
     * Un règlement minimal à la forme du vrai : un titre en gras définit, un renvoi cite.
     */
    private function rulebook(string $content): void
    {
        file_put_contents(
            $this->projectDir . '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md',
            $content,
        );
    }

    protected function tearDown(): void
    {
        foreach (['Cards/cards.normalized.json', 'Knowledge/KeywordDictionary.json',
            'Knowledge/EffectDictionary.json', 'Knowledge/EventDictionary.json'] as $file) {
            $path = $this->projectDir . '/src/Plugin/Riftbound/Resources/' . $file;
            if (is_file($path)) {
                unlink($path);
            }
        }

        foreach ([
            '/src/Plugin/Riftbound/Resources/Cards',
            '/src/Plugin/Riftbound/Resources/Knowledge',
            '/src/Plugin/Riftbound/Resources',
            '/src/Plugin/Riftbound',
            '/src/Plugin',
            '/src',
            '',
        ] as $directory) {
            @rmdir($this->projectDir . $directory);
        }
    }

    public function test_it_reports_a_term_no_dictionary_declares(): void
    {
        $this->corpus(['c1' => 'When I attack, [Sunder] a unit.']);
        $this->dictionaries();

        $tester = $this->discover([]);

        self::assertStringContainsString('Sunder', $tester->getDisplay());
        self::assertStringContainsString('déclaré(s) nulle part', $tester->getDisplay());
    }

    /**
     * `[Burn 1]` est une **action de jeu** (règle 441), pas un mot-clé, et elle vit dans
     * `EffectDictionary`. La signaler comme mot-clé manquant enverrait quelqu'un ajouter un
     * doublon sous la mauvaise catégorie — la faute que `riftbound:kpi:coverage` a commise
     * dans sa propre première version en n'auditant qu'un dictionnaire sur trois.
     */
    public function test_a_term_declared_in_another_vocabulary_is_not_missing(): void
    {
        $this->corpus(['c1' => 'They [Burn 1].', 'c2' => '[Stun] a unit.']);
        $this->dictionaries(effects: ['burn' => 'Burn'], events: ['stun' => 'Stun']);

        $tester = $this->discover([]);

        self::assertStringContainsString('tous déclarés', $tester->getDisplay());
    }

    /** `[Shield 2]` et `[Shield 4]` sont **un** mot-clé, pas deux : le nombre est son paramètre. */
    public function test_the_numeric_parameter_is_stripped_and_recorded(): void
    {
        $this->corpus(['c1' => '[Shield 2]', 'c2' => '[Shield 4]']);
        $this->dictionaries();

        $this->discover(['--write' => true]);
        $entry = $this->entry('shield');

        self::assertNotNull($entry);
        self::assertSame('Shield', $entry['name']);
        self::assertSame(['number'], $entry['parameters']);
    }

    /** `[>]` est le marqueur de capacité dépendante (828.1.a), `[NO TEXT]` un remplissage. */
    public function test_layout_markers_are_not_terms(): void
    {
        $this->corpus(['c1' => '[Deathknell][>] Draw 1.', 'c2' => '[NO TEXT]', 'c3' => '[Foo][>>] x']);
        $this->dictionaries(keywords: ['deathknell' => 'Deathknell']);

        $this->discover(['--write' => true]);

        self::assertNull($this->entry('>'));
        self::assertNull($this->entry('no_text'));
        self::assertNotNull($this->entry('foo'), 'Le vrai terme voisin doit rester découvert.');
    }

    public function test_a_discovered_term_lands_unresolved_and_undefined(): void
    {
        $this->corpus(['ven-001' => '[Sunder] it.', 'ven-002' => '[Sunder] it.']);
        $this->dictionaries();

        $this->discover(['--write' => true]);
        $entry = $this->entry('sunder');

        self::assertNotNull($entry);
        self::assertFalse($entry['defined'], 'Personne ne l’a encore lu contre le règlement.');
        self::assertSame('UNRESOLVED', $entry['category']);
        self::assertStringContainsString('ven-001', $entry['description'], 'La preuve voyage avec le terme.');
        self::assertStringContainsString('2 carte(s)', $entry['description']);
    }

    /**
     * Le rappel de règle est **la définition que la carte donne d'elle-même**, et c'est tout ce
     * dont dispose celui qui classera un terme inconnu. `+2` devient `+N` quand le terme porte
     * un paramètre, comme la carte le fait déjà implicitement.
     */
    public function test_the_printed_reminder_becomes_the_description(): void
    {
        $this->corpus(['c1' => "Give it [Assault 2] this turn. (+2 :rb_might: while it's an attacker.)"]);
        $this->dictionaries();

        $this->discover(['--write' => true]);
        $entry = $this->entry('assault');

        self::assertNotNull($entry);
        self::assertStringContainsString("+N :rb_might: while it's an attacker.", $entry['description']);
        self::assertSame(['number'], $entry['parameters']);
    }

    /**
     * **La parenthèse d'un autre mot-clé ne lui est pas attribuée.** 141 cartes du corpus
     * portent plusieurs termes et plusieurs parenthèses ; une association large y donnerait à
     * chaque terme la définition de son voisin.
     */
    public function test_a_reminder_behind_another_bracket_is_not_stolen(): void
    {
        $this->corpus(['c1' => '[Sunder] then [Assault] (+1 Might while I am an attacker.)']);
        $this->dictionaries(keywords: ['assault' => 'Assault']);

        $this->discover(['--write' => true]);
        $entry = $this->entry('sunder');

        self::assertNotNull($entry);
        self::assertStringContainsString('Aucun rappel', $entry['description']);
        self::assertStringNotContainsString('attacker', $entry['description']);
    }

    /** Plusieurs formulations : la plus fréquente gagne, et le payload dit qu'il y en avait d'autres. */
    public function test_the_number_of_variants_travels_with_the_description(): void
    {
        $this->corpus([
            'c1' => '[Sunder] (Break it.)',
            'c2' => '[Sunder] (Break it.)',
            'c3' => '[Sunder] (Shatter it.)',
        ]);
        $this->dictionaries();

        $this->discover(['--write' => true]);
        $entry = $this->entry('sunder');

        self::assertNotNull($entry);
        self::assertStringContainsString('Break it.', $entry['description']);
        self::assertStringContainsString('2 formulations', $entry['description']);
    }

    /**
     * **La garantie qui compte.** Une passe générée peut ajouter, jamais réécrire ce qu'un
     * humain a décidé — même règle que `Card::$banned` et `card_legality`, et pour la même
     * raison : ces commandes sont rejouées, et une réécriture réinitialiserait un classement
     * en silence au prochain passage.
     */
    public function test_it_never_touches_a_curated_field(): void
    {
        $this->corpus(['c1' => '[Assault 2] and [Sunder]']);
        $this->dictionaries(keywords: ['assault' => 'Assault']);
        $this->rulebook('');

        $before = $this->entry('assault');
        $this->discover(['--write' => true]);
        $after = $this->entry('assault');

        // La garantie s'est resserrée avec l'arrivée des champs dérivés : ce n'est plus
        // « l'entrée ne bouge pas » mais « le jugement humain ne bouge pas ». Comparer
        // l'entrée entière rendrait ce test rouge à chaque rafraîchissement légitime, et
        // le relâcher pour cette raison-là ferait perdre la garantie qui compte.
        foreach (['id', 'name', 'defined', 'category', 'aliases'] as $curated) {
            self::assertSame($before[$curated], $after[$curated], $curated);
        }

        self::assertNotNull($this->entry('sunder'), 'Et la nouvelle est bien arrivée.');
    }

    public function test_running_twice_adds_nothing_the_second_time(): void
    {
        $this->corpus(['c1' => '[Sunder]']);
        $this->dictionaries();

        $this->discover(['--write' => true]);
        $first = $this->dictionary()['keywords'];
        $this->discover(['--write' => true]);

        self::assertSame($first, $this->dictionary()['keywords'], 'Idempotent, comme tous les imports.');
    }

    public function test_it_can_fail_for_ci_when_a_term_is_unknown(): void
    {
        $this->corpus(['c1' => '[Sunder]']);
        $this->dictionaries();

        self::assertSame(1, $this->discover(['--fail-on-unknown' => true])->getStatusCode());
    }

    /**
     * Les numéros de règle évitent l'aller-retour avec un règlement de 2 484 lignes : celle
     * qui **définit** le terme, et celles qui la **citent**.
     */
    public function test_it_indexes_the_defining_and_citing_rules(): void
    {
        $this->corpus(['c1' => '[Sunder] it.']);
        $this->dictionaries();
        $this->rulebook(
            "807. **Sunder**\n"
            . "807.1. Sunder is a Passive Ability keyword.\n"
            . "187.11. A token that says \"give me [Sunder]\". _See_ **_rule 807. Sunder_** _for more._\n",
        );

        $this->discover(['--write' => true]);
        $entry = $this->entry('sunder');

        self::assertNotNull($entry);
        self::assertSame(['807'], $entry['rules']['defines']);
        self::assertSame(['187.11'], $entry['rules']['citedBy'], 'Le renvoi numéroté est suivi, pas le mot dans la prose.');
    }

    /**
     * **Le règlement définit `Empower` deux fois** — l'action de jeu (442) et le mot-clé (827).
     * N'en garder qu'un ferait pointer le dictionnaire des mots-clés vers l'action.
     */
    public function test_a_term_defined_twice_keeps_both_numbers(): void
    {
        $this->corpus(['c1' => '[Sunder]']);
        $this->dictionaries();
        $this->rulebook("441. **Sunder**\n827. **Sunder**\n");

        $this->discover(['--write' => true]);

        self::assertSame(['442', '827'], $this->entry('sunder')['rules']['defines']);
    }

    /**
     * La ligne que la première version de cette commande ne traçait pas : les champs
     * **dérivés** se rafraîchissent, ceux qu'un humain a jugés ne bougent jamais.
     */
    public function test_derived_fields_refresh_while_curated_ones_never_move(): void
    {
        $this->corpus(['c1' => '[Assault 2] (+2 Might while attacking.)']);
        $this->dictionaries(keywords: ['assault' => 'Assault']);
        $this->rulebook("807. **Assault**\n");

        $this->discover(['--write' => true]);
        $entry = $this->entry('assault');

        self::assertNotNull($entry);
        self::assertSame('COMBAT', $entry['category'], 'Le jugement humain est intact.');
        self::assertTrue($entry['defined']);
        self::assertStringContainsString('+N Might while attacking.', (string) $entry['printedReminder']);
        self::assertSame(['807'], $entry['rules']['defines']);
    }

    /** Un terme que le corpus ne porte plus perd son rappel plutôt que de le figer. */
    public function test_a_term_gone_from_the_corpus_loses_its_reminder(): void
    {
        $this->corpus(['c1' => 'Plain text, no bracket at all… except [Other].']);
        $this->dictionaries(keywords: ['assault' => 'Assault']);
        $this->rulebook('');

        $this->discover(['--write' => true]);

        self::assertNull($this->entry('assault')['printedReminder']);
        self::assertSame(0, $this->entry('assault')['reminderVariants']);
    }

    /**
     * @param array<string, string> $texts id de carte => texte de règles
     */
    private function corpus(array $texts): void
    {
        $cards = [];
        foreach ($texts as $id => $text) {
            $cards[] = ['id' => $id, 'rules' => ['format' => 'plain_text', 'text' => $text]];
        }

        file_put_contents(
            $this->projectDir . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
            (string) json_encode($cards),
        );
    }

    /**
     * @param array<string, string> $keywords id => nom
     * @param array<string, string> $effects
     * @param array<string, string> $events
     */
    private function dictionaries(array $keywords = [], array $effects = [], array $events = []): void
    {
        foreach ([
            ['KeywordDictionary', 'keywords', $keywords],
            ['EffectDictionary', 'effects', $effects],
            ['EventDictionary', 'events', $events],
        ] as [$file, $key, $entries]) {
            $list = [];
            foreach ($entries as $id => $name) {
                $list[] = ['id' => $id, 'name' => $name, 'defined' => true, 'category' => 'COMBAT', 'aliases' => []];
            }

            file_put_contents(
                sprintf('%s/src/Plugin/Riftbound/Resources/Knowledge/%s.json', $this->projectDir, $file),
                (string) json_encode(['version' => '1.1', $key => $list]),
            );
        }
    }

    /**
     * @param array<string, bool|string> $options
     */
    private function discover(array $options): CommandTester
    {
        // `CommandTester` a besoin d'une application pour résoudre le helper set ; `add()`
        // est déprécié depuis Symfony 7.4 au profit d'`addCommand()`.
        $command = new RiftboundDiscoverKeywordsCommand($this->projectDir);
        (new Application())->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute($options);

        return $tester;
    }

    /**
     * @return array<string, mixed>
     */
    private function dictionary(): array
    {
        $payload = json_decode(
            (string) file_get_contents($this->projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json'),
            true,
        );
        \assert(\is_array($payload));

        return $payload;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function entry(string $id): ?array
    {
        foreach ($this->dictionary()['keywords'] as $entry) {
            if (\is_array($entry) && ($entry['id'] ?? null) === $id) {
                return $entry;
            }
        }

        return null;
    }
}
