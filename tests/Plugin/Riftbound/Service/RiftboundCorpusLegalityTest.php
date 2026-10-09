<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\RiftboundDeckLegality;
use App\Repository\CardLegalityRepository;
use PHPUnit\Framework\TestCase;

/**
 * Les 20 listes de `Resources/Decks/*.txt` passent la checklist de construction.
 *
 * **C'est le contrôle de faux positif, et c'est sa seule raison d'être.** Une checklist qui
 * déclare illégal un deck préconstruit du jeu est pire qu'aucune checklist : elle fait
 * corriger ce qui était juste. Les cas unitaires de `RiftboundDeckLegalityTest` prouvent que
 * chaque règle attrape ce qu'elle vise ; celui-ci prouve qu'elles n'attrapent rien d'autre,
 * sur les seules listes dont on sait par construction qu'elles sont légales.
 *
 * **Il balaie les fichiers, pas la base**, et cette limite est délibérée dans les deux sens.
 * `make db-test` n'importe pas les listes de decks (« un jeu de données que personne ne lit
 * est un jeu de données que personne ne maintient »), donc un test qui exigerait la base ne
 * tournerait nulle part. Ce qu'une liste porte seule — les tailles, les copies par nom, les
 * noms de battlefields — se vérifie sans elle ; ce qui demande la carte — l'identité de
 * domaine, `Unique`, la banlist, **et 103.3.a.2 depuis le 2026-08-05** — ne peut pas et n'est
 * pas prétendu ici.
 *
 * Le dernier mérite une note, parce qu'il a fait échouer ce balayage sur ses 33 listes d'un
 * coup avant d'être corrigé : les cartes construites ici n'ont **aucune classification**, donc
 * `chosenChampion()` ne peut ni lire un supertype ni comparer un tag. Le contrôle s'efface
 * plutôt que d'accuser — la distinction entre « ne correspond pas » et « pas chargé », que
 * `RiftboundDeckLegalityTest` verrouille de son côté. Le corpus a été mesuré à la main contre
 * la base le jour où le contrôle a été écrit : **0 des 33 listes importées échoue à
 * 103.3.a.2**, ce que ce fichier-ci ne peut pas réaffirmer tout seul.
 *
 * Conséquence à ne pas confondre avec un échec : **`Yi Proving Grounds` est légal ici et
 * illégal une fois importé**, parce que 4 de ses lignes ne correspondent à aucune carte du
 * corpus (`Master Yi, Wuju Bladesman`, `Master Yi, Honed` ×2, `Master Yi, Meditative`) et que
 * `riftbound:decks:import` les signale depuis toujours. La liste est bonne, l'import est
 * incomplet, et ce sont deux affirmations différentes — voir
 * `document/deck-analyse/roadmap.md#etape-1`.
 *
 * Le balayage compare une **liste complète** de violations à une liste vide, plutôt que
 * d'énumérer des decks connus : une 21ᵉ liste ajoutée demain est couverte sans que personne
 * y pense, et c'est la discipline que `RiftboundRecursionProfilerTest` a payée une fois.
 */
final class RiftboundCorpusLegalityTest extends TestCase
{
    private const DECKS = '/src/Plugin/Riftbound/Resources/Decks';

    /** 103.3 — « at least 40 », Chosen Champion compris (103.3.a.1 le met en Champion Zone). */
    private const MAIN_DECK_MINIMUM = 40;

    /** 103.4.a — 12 runes. 487.4.a — 3 battlefields en Duel. 103.2 — 1 Champion Legend. */
    private const EXPECTED = ['rune' => 12, 'battlefield' => 3, 'legend' => 1, 'champion' => 1];

    /** 103.3.b — 3 exemplaires d'un même nom, Chosen Champion inclus (103.3.b.1). */
    private const MAX_COPIES = 3;

    /** Le corpus de cartes normalisé, seule source de texte imprimé lisible sans base. */
    private const CARDS = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

    /** @var list<string>|null noms que leur propre texte dispense de 103.3.b (règle 002) */
    private ?array $unlimited = null;

    /** @var array<string, string>|null nom de carte => texte de règles imprimé */
    private ?array $printed = null;

    public function test_every_corpus_list_meets_the_sizes_the_rules_impose(): void
    {
        $violations = [];
        foreach ($this->lists() as $name => $sections) {
            $main = $this->copies($sections, 'main') + $this->copies($sections, 'champion');
            if ($main < self::MAIN_DECK_MINIMUM) {
                $violations[] = sprintf('%s: main deck %d < %d (103.3)', $name, $main, self::MAIN_DECK_MINIMUM);
            }

            foreach (self::EXPECTED as $section => $expected) {
                $actual = $this->copies($sections, $section);
                if ($actual !== $expected) {
                    $violations[] = sprintf('%s: %s %d ≠ %d', $name, $section, $actual, $expected);
                }
            }
        }

        self::assertSame([], $violations);
    }

    /**
     * 103.3.b compte les **noms**, et le Chosen Champion en fait partie (103.3.b.1) : un deck
     * jouant Volibear comme champion ne peut en garder que 2 de plus, pas 3.
     */
    public function test_no_corpus_list_exceeds_three_copies_of_a_name(): void
    {
        $violations = [];
        foreach ($this->lists() as $name => $sections) {
            $byName = [];
            foreach (['main', 'champion'] as $section) {
                foreach ($sections[$section] ?? [] as $line) {
                    $byName[$line['name']] = ($byName[$line['name']] ?? 0) + $line['quantity'];
                }
            }

            foreach ($byName as $card => $copies) {
                if ($copies > self::MAX_COPIES && !\in_array($card, $this->unlimitedNames(), true)) {
                    $violations[] = sprintf('%s: %s ×%d (103.3.b)', $name, $card, $copies);
                }
            }
        }

        self::assertSame([], $violations);
    }

    /**
     * **103.3.b n'est pas décidable depuis une liste seule**, et c'est `Spiderling` qui l'a
     * appris à ce test : la règle **002** laisse le texte d'une carte l'emporter sur le
     * règlement, et cette carte-là écrit « Your deck can have any number of cards named
     * Spiderling. » Une liste tournoi parfaitement légale sortait donc en violation.
     *
     * Le test lit désormais le **texte imprimé** depuis `cards.normalized.json` — sur disque,
     * suivi, aucune base requise, donc la contrainte reste vérifiable ici. Il n'en refait pas
     * la lecture : c'est `RiftboundDeckLegality::allowsAnyNumber()` qui tranche, sinon ce
     * fichier deviendrait une seconde implémentation de la règle et les deux dériveraient.
     *
     * @return list<string>
     */
    private function unlimitedNames(): array
    {
        if ($this->unlimited !== null) {
            return $this->unlimited;
        }

        $names = [];
        foreach ($this->printedText() as $name => $rules) {
            if (RiftboundDeckLegality::allowsAnyNumber($rules)) {
                $names[$name] = true;
            }
        }

        return $this->unlimited = array_keys($names);
    }

    private function rulesTextOf(string $name): string
    {
        return $this->printedText()[$name] ?? '';
    }

    /**
     * Nom => texte de règles imprimé, depuis le corpus normalisé.
     *
     * Une réimpression partage le nom : la dernière écrase la précédente, ce qui est sans
     * conséquence ici — 103.3.b compte les **noms** (103.3.b.2), donc deux impressions d'un
     * même nom disent nécessairement la même chose sur la limite de copies de ce nom.
     *
     * @return array<string, string>
     */
    private function printedText(): array
    {
        if ($this->printed !== null) {
            return $this->printed;
        }

        $payload = json_decode((string) file_get_contents(\dirname(__DIR__, 4) . self::CARDS), true);
        \assert(\is_array($payload));

        $printed = [];
        foreach ($payload as $card) {
            if (\is_array($card)) {
                $rules = \is_array($card['rules'] ?? null) ? $card['rules'] : [];
                $printed[(string) ($card['name'] ?? '')] = (string) ($rules['text'] ?? '');
            }
        }

        return $this->printed = $printed;
    }

    /** 103.5.c — pas deux Battlefields du même nom quand le mode en demande plusieurs. */
    public function test_no_corpus_list_repeats_a_battlefield_name(): void
    {
        $violations = [];
        foreach ($this->lists() as $name => $sections) {
            $byName = [];
            foreach ($sections['battlefield'] ?? [] as $line) {
                $byName[$line['name']] = ($byName[$line['name']] ?? 0) + $line['quantity'];
            }

            foreach ($byName as $card => $copies) {
                if ($copies > 1) {
                    $violations[] = sprintf('%s: %s ×%d (103.5.c)', $name, $card, $copies);
                }
            }
        }

        self::assertSame([], $violations);
    }

    /**
     * Le même balayage, mais à travers le service plutôt qu'à travers des compteurs écrits
     * ici : c'est ce qui rend le test un contrôle du **code** et pas une seconde
     * implémentation des règles. Les cartes sont reconstituées depuis les noms de la liste —
     * sans domaine, sans texte, sans drapeau — donc seules les contraintes que ces
     * caractéristiques n'intéressent pas sont exercées, et les autres se taisent d'elles-mêmes
     * (identité absente, aucune carte `Unique`, aucune interdite).
     */
    public function test_the_service_finds_no_failure_on_any_corpus_list(): void
    {
        $legality = $this->legality();

        $failures = [];
        foreach ($this->lists() as $name => $sections) {
            foreach ($legality->checks(new Deck(), $this->deckCards($sections)) as $check) {
                if ($check->status === LegalityCheck::FAIL) {
                    $failures[] = sprintf('%s: %s (%s)', $name, $check->label, $check->rule ?? '§20');
                }
            }
        }

        self::assertSame([], $failures);
    }

    /**
     * Le sideboard sort en `OPEN` partout où il existe, jamais en `PASS` : aucune règle de
     * base ne fixe sa taille, et 6 listes du corpus en portent un.
     */
    public function test_the_sideboard_is_open_wherever_the_corpus_has_one(): void
    {
        $legality = $this->legality();

        $withSideboard = [];
        foreach ($this->lists() as $name => $sections) {
            if ($this->copies($sections, 'sideboard') === 0) {
                continue;
            }

            $withSideboard[] = $name;
            foreach ($legality->checks(new Deck(), $this->deckCards($sections)) as $check) {
                if ($check->subject === 'sideboard') {
                    self::assertSame(LegalityCheck::OPEN, $check->status, $name);
                    self::assertNull($check->rule, $name);
                    self::assertNull($check->expected, $name . ' — rien à comparer, donc rien d\'attendu');
                }
            }
        }

        self::assertNotSame([], $withSideboard, 'Aucune liste avec sideboard : le cas n\'est plus couvert.');
    }

    /**
     * Le service, avec un dépôt bouchon : les decks reconstitués ici n'ont pas de `Game`,
     * donc aucun format n'est atteignable et la banlist retombe sur `Card::$banned` — que ces
     * cartes reconstituées ne portent pas non plus. La ligne 103.3.e passe, et c'est correct :
     * elle n'a rien à signaler sur des cartes sans caractéristiques.
     */
    private function legality(): RiftboundDeckLegality
    {
        return new RiftboundDeckLegality(
            new RiftboundDomainIdentity(),
            new CardLegalityResolver($this->createStub(CardLegalityRepository::class)),
        );
    }

    /**
     * @param array<string, list<array{name: string, quantity: int}>> $sections
     *
     * @return array<string, DeckCard[]>
     */
    private function deckCards(array $sections): array
    {
        $deckCards = [];
        foreach ($sections as $section => $lines) {
            $deckCards[$section] = [];
            foreach ($lines as $line) {
                $card = (new CardRiftbound())->setName($line['name']);
                $card->setOriginId($line['name']);
                // Le seul trait de la carte que la checklist doit voir sans base : le texte
                // imprimé, parce que la règle 002 lui laisse contredire 103.3.b. Sans lui, ce
                // test déclarait illégale une liste tournoi légale.
                $card->setRulesText($this->rulesTextOf($line['name']));

                $deckCards[$section][] = (new DeckCard())
                    ->setCard($card)
                    ->setQuantity($line['quantity'])
                    ->setSection($section)
                ;
            }
        }

        return $deckCards;
    }

    /**
     * @param array<string, list<array{name: string, quantity: int}>> $sections
     */
    private function copies(array $sections, string $section): int
    {
        return array_sum(array_column($sections[$section] ?? [], 'quantity'));
    }

    /**
     * Les 20 listes, groupées par section. Le fichier est lu par **le parseur de production**
     * — refaire ici une lecture du format donnerait un test vert sur un format que l'import ne
     * comprend pas.
     *
     * @return array<string, array<string, list<array{name: string, quantity: int}>>>
     */
    private function lists(): array
    {
        $directory = \dirname(__DIR__, 4) . self::DECKS;
        $files = glob($directory . '/*.txt') ?: [];
        self::assertGreaterThanOrEqual(20, \count($files), 'Le corpus de listes a rétréci.');

        $parser = new RiftboundDeckListParser();

        $lists = [];
        foreach ($files as $file) {
            $contents = file_get_contents($file);
            self::assertIsString($contents, $file);

            $sections = [];
            foreach ($parser->parse($contents) as $line) {
                $sections[$line['section']][] = ['name' => $line['name'], 'quantity' => $line['quantity']];
            }

            $lists[basename($file, '.txt')] = $sections;
        }

        return $lists;
    }
}
